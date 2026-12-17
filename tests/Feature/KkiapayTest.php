<?php

namespace Tests\Feature;

use App\Mail\ArtisanBookingNotification;
use App\Models\Artisan;
use App\Models\PendingOrderPayment;
use App\Models\PendingPayment;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Services\MarketplaceService;
use App\Services\Payments\KkiapayGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class KkiapayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.kkiapay.public_key' => 'pk_test_kkiapay',
            'services.kkiapay.private_key' => 'prv_test_kkiapay',
            'services.kkiapay.secret_key' => 'sec_test_kkiapay',
            'services.kkiapay.webhook_secret' => 'whsec_kkiapay',
            'services.kkiapay.environment' => 'sandbox',
        ]);
    }

    private function paymentPayload(int $amount = 10500): array
    {
        return [
            'amount' => $amount,
            'currency' => 'XOF',
            'description' => 'Réservation ƉƆKUN : Tissage du Kanvo',
            'callback_url' => route('payment.callback'),
            'customer' => [
                'name' => 'Aminata K.',
                'firstname' => 'Aminata',
                'lastname' => 'K.',
                'email' => 'aminata@example.test',
                'phone' => '+22997000000',
                'country' => 'BJ',
            ],
            'metadata' => ['type' => 'reservation'],
        ];
    }

    private function makeProduct(array $overrides = []): Product
    {
        $owner = User::factory()->create(['role' => 'artisan']);
        $artisan = Artisan::factory()->create([
            'user_id' => $owner->id,
            'status' => 'published',
        ]);

        return Product::create(array_merge([
            'artisan_id' => $artisan->id,
            'name' => 'Canari décoratif',
            'description' => 'Canari modelé main.',
            'category' => 'Poterie',
            'price' => 15000,
            'stock' => 5,
            'is_available' => true,
            'is_featured' => false,
        ], $overrides));
    }

    private function pendingReservation(Artisan $artisan, string $gatewayReference, int $amount = 10500): PendingPayment
    {
        return PendingPayment::create([
            'reference' => 'DKN-TEST-KKP',
            'payment_gateway' => 'kkiapay',
            'fedapay_transaction_id' => $gatewayReference,
            'status' => 'pending',
            'reservation_data' => [
                'artisan_id' => $artisan->id,
                'user_id' => null,
                'experience_id' => null,
                'visitor_name' => 'Aminata K.',
                'visitor_phone' => '+22997000000',
                'visitor_email' => 'aminata@example.test',
                'requested_date' => now()->addWeek()->toDateString(),
                'guests_count' => 2,
                'experience_type' => 'Tissage du Kanvo',
                'total_amount' => 10000,
                'service_fee' => $amount - 10000,
                'currency' => 'XOF',
                'payment_method' => 'mobile_money',
                'message' => null,
                'reference' => 'DKN-TEST-KKP',
            ],
        ]);
    }

    public function test_gateway_creates_cached_payment_and_verifies_with_api(): void
    {
        Http::fake([
            'https://api-sandbox.kkiapay.me/api/v1/transactions/status' => Http::response([
                'status' => 'SUCCESS',
                'transactionId' => 'kp_tx_123',
                'amount' => 10500,
                'currency' => 'XOF',
            ], 200),
        ]);

        $gateway = app(KkiapayGateway::class);
        $created = $gateway->createPayment($this->paymentPayload());

        $this->assertSame('kkiapay', $gateway->name());
        $this->assertStringStartsWith('KKP-', $created['transaction_id']);
        $this->assertSame(
            route('kkiapay.checkout', ['reference' => $created['transaction_id']]),
            $created['payment_url']
        );
        $this->assertSame(10500, KkiapayGateway::cachedPayment($created['transaction_id'])['amount']);

        $verified = $gateway->retrievePayment('kp_tx_123');

        $this->assertSame('approved', $verified['status']);
        $this->assertSame('kp_tx_123', $verified['transaction_id']);
        $this->assertSame(10500, $verified['amount']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api-sandbox.kkiapay.me/api/v1/transactions/status'
                && $request['transactionId'] === 'kp_tx_123'
                && $request->hasHeader('x-api-key', 'pk_test_kkiapay')
                && $request->hasHeader('x-private-key', 'prv_test_kkiapay')
                && $request->hasHeader('x-secret-key', 'sec_test_kkiapay');
        });
    }

    public function test_checkout_page_displays_cached_payment_and_loads_widget(): void
    {
        $created = app(KkiapayGateway::class)->createPayment($this->paymentPayload(12500));

        $this->get($created['payment_url'])
            ->assertOk()
            ->assertSee('KKiaPay')
            ->assertSee($created['transaction_id'])
            ->assertSee('pk_test_kkiapay')
            ->assertSee('cdn.kkiapay.me/k.js', false)
            ->assertSee('Payer maintenant avec KKiaPay');
    }

    public function test_reservation_initiation_uses_kkiapay_when_configured(): void
    {
        config(['dokun.payment_gateway' => 'kkiapay']);

        $artisan = Artisan::factory()->create(['status' => 'published']);
        $experience = $artisan->experiences()->create([
            'title' => 'Tissage du Kanvo',
            'summary' => 'Atelier d\'initiation.',
            'price' => 5000,
            'capacity' => 5,
            'is_published' => true,
        ]);
        $visitor = User::factory()->create(['role' => 'tourist']);

        $response = $this->actingAs($visitor)->post(route('payment.initiate', $artisan), [
            'visitor_name' => 'Aminata K.',
            'visitor_phone' => '+22997000000',
            'visitor_email' => 'aminata@example.test',
            'requested_date' => now()->addWeek()->toDateString(),
            'guests_count' => 2,
            'experience_id' => $experience->id,
            'payment_method' => 'mobile_money',
        ]);

        $pending = PendingPayment::firstOrFail();
        $response->assertRedirect(route('kkiapay.checkout', ['reference' => $pending->fedapay_transaction_id]));

        $this->assertSame('kkiapay', $pending->payment_gateway);
        $this->assertStringStartsWith('KKP-', $pending->fedapay_transaction_id);
        $this->assertSame(11000, KkiapayGateway::cachedPayment($pending->fedapay_transaction_id)['amount']);
    }

    public function test_reservation_callback_verifies_amount_and_is_idempotent(): void
    {
        Mail::fake();
        Http::fake([
            'https://api-sandbox.kkiapay.me/api/v1/transactions/status' => Http::response([
                'status' => 'SUCCESS',
                'transactionId' => 'kp_tx_res',
                'amount' => 10500,
            ], 200),
        ]);

        $owner = User::factory()->create(['role' => 'artisan']);
        $artisan = Artisan::factory()->create(['user_id' => $owner->id, 'status' => 'published']);
        $created = app(KkiapayGateway::class)->createPayment($this->paymentPayload(10500));
        $pending = $this->pendingReservation($artisan, $created['transaction_id']);

        $this->get(route('kkiapay.callback', [
            'id' => 'kp_tx_res',
            'ref' => $created['transaction_id'],
        ]))->assertRedirect();

        $reservation = ReservationRequest::firstOrFail();
        $this->assertSame('kp_tx_res', $reservation->fedapay_transaction_id);
        $this->assertSame('paid', $reservation->payment_status);
        $this->assertSame('kp_tx_res', $pending->fresh()->fedapay_transaction_id);
        $this->assertSame('completed', $pending->fresh()->status);
        $this->assertNull(KkiapayGateway::cachedPayment($created['transaction_id']));
        Mail::assertQueued(ArtisanBookingNotification::class, 1);

        $this->get(route('kkiapay.callback', [
            'id' => 'kp_tx_res',
            'ref' => $created['transaction_id'],
        ]))->assertRedirect(route('reservations.receipt', $reservation->qr_code_token));

        $this->assertSame(1, ReservationRequest::count());
        Mail::assertQueued(ArtisanBookingNotification::class, 1);
    }

    public function test_marketplace_webhook_settles_order_idempotently(): void
    {
        $product = $this->makeProduct(['stock' => 5]);
        $order = app(MarketplaceService::class)->createOrder($product, [
            'customer_name' => 'Awa Soglo',
            'customer_email' => 'awa@example.test',
            'customer_phone' => '+22997000000',
            'shipping_address' => 'Cotonou, Bénin',
            'quantity' => 1,
        ]);

        $created = app(KkiapayGateway::class)->createPayment(array_merge(
            $this->paymentPayload(15000),
            ['description' => 'Commande ƉƆKUN ' . $order->reference]
        ));

        $order->update([
            'payment_gateway' => 'kkiapay',
            'fedapay_transaction_id' => $created['transaction_id'],
            'payment_status' => 'pending',
        ]);
        PendingOrderPayment::create([
            'order_id' => $order->id,
            'fedapay_transaction_id' => $created['transaction_id'],
            'status' => 'pending',
        ]);

        Http::fake([
            'https://api-sandbox.kkiapay.me/api/v1/transactions/status' => Http::response([
                'status' => 'SUCCESS',
                'transactionId' => 'kp_tx_mkt',
                'amount' => 15000,
            ], 200),
        ]);

        $payload = [
            'event' => 'transaction.success',
            'transactionId' => 'kp_tx_mkt',
            'partnerId' => $created['transaction_id'],
            'amount' => 15000,
            'isPaymentSucces' => true,
        ];

        $this->withHeader('x-kkiapay-secret', 'whsec_kkiapay')
            ->postJson(route('kkiapay.webhook'), $payload)
            ->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $order->status);
        $this->assertSame('kp_tx_mkt', $order->fedapay_transaction_id);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, Payout::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('pending_order_payments', [
            'order_id' => $order->id,
            'fedapay_transaction_id' => 'kp_tx_mkt',
            'status' => 'completed',
        ]);

        $this->withHeader('x-kkiapay-secret', 'whsec_kkiapay')
            ->postJson(route('kkiapay.webhook'), $payload)
            ->assertOk();

        $this->assertSame(1, Payout::where('order_id', $order->id)->count());
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_webhook_rejects_invalid_secret_and_failed_payment_marks_order_canceled(): void
    {
        $product = $this->makeProduct(['stock' => 5]);
        $order = app(MarketplaceService::class)->createOrder($product, [
            'customer_name' => 'Awa Soglo',
            'customer_email' => 'awa@example.test',
            'customer_phone' => '+22997000000',
            'shipping_address' => 'Cotonou, Bénin',
            'quantity' => 1,
        ]);

        $created = app(KkiapayGateway::class)->createPayment($this->paymentPayload(15000));
        $order->update(['fedapay_transaction_id' => $created['transaction_id'], 'payment_status' => 'pending']);
        PendingOrderPayment::create([
            'order_id' => $order->id,
            'fedapay_transaction_id' => $created['transaction_id'],
            'status' => 'pending',
        ]);

        Http::fake([
            'https://api-sandbox.kkiapay.me/api/v1/transactions/status' => Http::response([
                'status' => 'FAILED',
                'transactionId' => 'kp_tx_fail',
                'amount' => 15000,
            ], 200),
        ]);

        $payload = [
            'event' => 'transaction.failed',
            'transactionId' => 'kp_tx_fail',
            'partnerId' => $created['transaction_id'],
            'amount' => 15000,
            'isPaymentSucces' => false,
        ];

        $this->withHeader('x-kkiapay-secret', 'wrong_secret')
            ->postJson(route('kkiapay.webhook'), $payload)
            ->assertStatus(401);

        $this->assertSame('pending', $order->fresh()->payment_status);

        $this->withHeader('x-kkiapay-secret', 'whsec_kkiapay')
            ->postJson(route('kkiapay.webhook'), $payload)
            ->assertOk();

        $order->refresh();
        $this->assertSame('canceled', $order->status);
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame(0, Payout::where('order_id', $order->id)->count());
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_reservation_webhook_settles_idempotently(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['role' => 'artisan']);
        $artisan = Artisan::factory()->create(['user_id' => $owner->id, 'status' => 'published']);

        $created = app(KkiapayGateway::class)->createPayment($this->paymentPayload(10500));
        $pending = $this->pendingReservation($artisan, $created['transaction_id']);

        Http::fake([
            'https://api-sandbox.kkiapay.me/api/v1/transactions/status' => Http::response([
                'status' => 'SUCCESS',
                'transactionId' => 'kp_tx_res_wh',
                'amount' => 10500,
            ], 200),
        ]);

        $payload = [
            'event' => 'transaction.success',
            'transactionId' => 'kp_tx_res_wh',
            'partnerId' => $created['transaction_id'],
            'amount' => 10500,
        ];

        $this->withHeader('x-kkiapay-secret', 'whsec_kkiapay')
            ->postJson(route('kkiapay.webhook'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('reservation_requests', [
            'fedapay_transaction_id' => 'kp_tx_res_wh',
            'reference' => 'DKN-TEST-KKP',
            'payment_status' => 'paid',
        ]);
        $this->assertSame('completed', $pending->fresh()->status);
        Mail::assertQueued(ArtisanBookingNotification::class, 1);

        $this->withHeader('x-kkiapay-secret', 'whsec_kkiapay')
            ->postJson(route('kkiapay.webhook'), $payload)
            ->assertOk();

        $this->assertSame(1, ReservationRequest::count());
        Mail::assertQueued(ArtisanBookingNotification::class, 1);
    }
}
