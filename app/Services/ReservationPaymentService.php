<?php

namespace App\Services;

use App\Mail\ArtisanBookingNotification;
use App\Models\PendingPayment;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReservationPaymentService
{
    public function settleApproved(string $transactionId, ?array $reservationData = null): ?ReservationRequest
    {
        $existing = ReservationRequest::where('fedapay_transaction_id', $transactionId)->first();

        if ($existing) {
            if ($existing->payment_status !== 'paid') {
                $existing->update(['payment_status' => 'paid']);
            }

            PendingPayment::where('fedapay_transaction_id', $transactionId)
                ->update(['status' => 'completed']);

            return $existing;
        }

        $pending = PendingPayment::where('fedapay_transaction_id', $transactionId)->first();

        if (! $pending) {
            Log::warning('Approved transaction has no pending payment or reservation', [
                'tx' => $transactionId,
            ]);

            return null;
        }

        $reservationData ??= $pending->reservation_data;
        $reservationData['payment_status'] = 'paid';
        $reservationData['fedapay_transaction_id'] = $transactionId;
        $reservationData['status'] = 'pending';

        $reservation = ReservationRequest::create($reservationData);
        $pending->update(['status' => 'completed']);

        $this->notifyArtisan($reservation);

        if (! empty($reservationData['user_id'])) {
            $member = User::find($reservationData['user_id']);
            if ($member) {
                app(LoyaltyService::class)->award($member, 'reservation_made', [
                    'reference' => $reservationData['reference'] ?? $reservation->reference,
                ]);
            }
        }

        return $reservation;
    }

    public function markFailed(string $transactionId): void
    {
        ReservationRequest::where('fedapay_transaction_id', $transactionId)
            ->update(['payment_status' => 'failed']);

        PendingPayment::where('fedapay_transaction_id', $transactionId)
            ->update(['status' => 'failed']);
    }

    private function notifyArtisan(ReservationRequest $reservation): void
    {
        try {
            $artisan = $reservation->artisan;
            if (! $artisan?->user?->email) {
                return;
            }

            Mail::to($artisan->user->email)->queue(
                new ArtisanBookingNotification($reservation)
            );
        } catch (\Exception $e) {
            Log::warning('Artisan notification failed', ['error' => $e->getMessage()]);
        }
    }
}
