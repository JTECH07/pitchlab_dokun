<?php

namespace Tests\Feature;

use App\Mail\ArtisanBookingNotification;
use App\Models\Artisan;
use App\Models\PendingPayment;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FedaPayWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function pendingPayment(Artisan $artisan, string $transactionId = 'tx_test_123'): PendingPayment
    {
        return PendingPayment::create([
            'reference' => 'DKN-TEST-123',
            'fedapay_transaction_id' => $transactionId,
            'status' => 'pending',
            'reservation_data' => [
                'artisan_id' => $artisan->id,
                'user_id' => null,
                'experience_id' => null,
                'visitor_name' => 'Aminata K.',
                'visitor_phone' => '+229 97000000',
                'visitor_email' => 'aminata@example.test',
                'requested_date' => now()->addWeek()->toDateString(),
                'guests_count' => 2,
                'experience_type' => 'Visite libre',
                'total_amount' => 15000,
                'service_fee' => 1500,
                'currency' => 'XOF',
                'payment_method' => 'mobile_money',
                'message' => null,
                'reference' => 'DKN-TEST-123',
            ],
        ]);
    }

    private function signedRequest(string $payload, string $secret): array
    {
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FEDAPAY_SIGNATURE' => "t={$timestamp},s={$signature}",
        ];
    }

    public function test_approved_webhook_creates_reservation_and_is_idempotent(): void
    {
        Mail::fake();
        config(['services.fedapay.webhook_secret' => 'whsec_test']);

        $user = User::factory()->create(['role' => 'artisan']);
        $artisan = Artisan::factory()->create(['user_id' => $user->id, 'status' => 'published']);
        $this->pendingPayment($artisan);

        $payload = json_encode([
            'name' => 'transaction.approved',
            'object' => ['id' => 'tx_test_123'],
        ]);

        $headers = $this->signedRequest($payload, 'whsec_test');

        $this->call('POST', route('fedapay.webhook'), [], [], [], $headers, $payload)
            ->assertOk();

        $this->assertDatabaseHas('reservation_requests', [
            'fedapay_transaction_id' => 'tx_test_123',
            'reference' => 'DKN-TEST-123',
            'payment_status' => 'paid',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('pending_payments', [
            'fedapay_transaction_id' => 'tx_test_123',
            'status' => 'completed',
        ]);

        Mail::assertQueued(ArtisanBookingNotification::class, 1);

        // Un webhook rejoué ne doit ni dupliquer la réservation ni renvoyer l'email.
        $this->call('POST', route('fedapay.webhook'), [], [], [], $headers, $payload)
            ->assertOk();

        $this->assertSame(1, ReservationRequest::where('fedapay_transaction_id', 'tx_test_123')->count());
        Mail::assertQueued(ArtisanBookingNotification::class, 1);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        config(['services.fedapay.webhook_secret' => 'whsec_test']);

        $artisan = Artisan::factory()->create(['status' => 'published']);
        $this->pendingPayment($artisan);

        $payload = json_encode([
            'name' => 'transaction.approved',
            'object' => ['id' => 'tx_test_123'],
        ]);

        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FEDAPAY_SIGNATURE' => 't=' . time() . ',s=bad_signature',
        ];

        $this->call('POST', route('fedapay.webhook'), [], [], [], $headers, $payload)
            ->assertStatus(400);

        $this->assertDatabaseMissing('reservation_requests', [
            'fedapay_transaction_id' => 'tx_test_123',
        ]);
        $this->assertDatabaseHas('pending_payments', [
            'fedapay_transaction_id' => 'tx_test_123',
            'status' => 'pending',
        ]);
    }

    public function test_declined_webhook_marks_payment_failed(): void
    {
        config(['services.fedapay.webhook_secret' => 'whsec_test']);

        $artisan = Artisan::factory()->create(['status' => 'published']);
        $this->pendingPayment($artisan);

        $payload = json_encode([
            'name' => 'transaction.declined',
            'object' => ['id' => 'tx_test_123'],
        ]);

        $this->call('POST', route('fedapay.webhook'), [], [], [], $this->signedRequest($payload, 'whsec_test'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('pending_payments', [
            'fedapay_transaction_id' => 'tx_test_123',
            'status' => 'failed',
        ]);
        $this->assertDatabaseMissing('reservation_requests', [
            'fedapay_transaction_id' => 'tx_test_123',
        ]);
    }
}
