<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\Experience;
use App\Models\PartnerProfile;
use App\Models\PendingPayment;
use App\Models\ReservationRequest;
use App\Services\MarketplaceService;
use App\Services\Payments\PaymentManager;
use App\Services\ReservationPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentManager $payments,
        private ReservationPaymentService $reservations
    ) {
    }

    private static function calculateServiceFee(float $experienceTotal): int
    {
        $rate = (float) config('dokun.commission_reservation_rate', 0.10);
        $min  = (int) config('dokun.min_service_fee', 500);
        $fee  = (int) ceil($experienceTotal * $rate);
        return max($fee, $min);
    }

    public function showConfirmation(Request $request, $artisan_id)
    {
        $artisan = Artisan::with(['experiences', 'savoirFaires'])->findOrFail($artisan_id);

        $experience = null;
        if ($request->filled('experience_id')) {
            $experience = Experience::where('artisan_id', $artisan->id)
                ->where('is_published', true)
                ->findOrFail($request->experience_id);
        }

        return view('reservations.confirm', compact('artisan', 'experience'));
    }

    public function initiate(Request $request, $artisan_id)
    {
        $validated = $request->validate([
            'visitor_name'   => 'required|string|max:255',
            'visitor_phone'  => 'required|string|max:30',
            'visitor_email'  => 'nullable|email|max:255',
            'requested_date' => 'required|date|after:today',
            'guests_count'   => 'required|integer|min:1|max:20',
            'experience_id'  => 'nullable|integer|exists:experiences,id',
            'message'        => 'nullable|string|max:1000',
        ]);

        $artisan    = Artisan::findOrFail($artisan_id);
        $experience = null;
        if (!empty($validated['experience_id'])) {
            $experience = Experience::where('artisan_id', $artisan->id)
                ->where('is_published', true)
                ->findOrFail($validated['experience_id']);
        }

        $reference   = 'DKN-' . strtoupper(Str::random(8));
        $expPrice    = $experience ? (float) $experience->price * $validated['guests_count'] : 0;

        $partner = null;
        if ($request->filled('ref')) {
            $partner = PartnerProfile::where('referral_code', strtoupper((string) $request->input('ref')))
                ->where('is_active', true)
                ->first();
        } elseif (session('partner_ref_id')) {
            $partner = PartnerProfile::whereKey(session('partner_ref_id'))
                ->where('is_active', true)
                ->first();
        }

        $partnerCommission = $partner
            ? round($expPrice * (float) $partner->commission_rate, 2)
            : 0;

        $serviceFee  = self::calculateServiceFee($expPrice);
        $totalAmount = $expPrice;
        $paymentAmount = $expPrice + $serviceFee;
        $paymentDescription = 'Réservation ƉƆKUN : ' . ($experience?->title ?? 'Visite libre') . ' — ' . $reference;

        $reservationData = [
            'artisan_id'     => $artisan->id,
            'user_id'        => $request->user()?->id,
            'partner_id'     => $partner?->id,
            'referral_code'  => $partner?->referral_code,
            'experience_id'  => $experience?->id,
            'visitor_name'   => $validated['visitor_name'],
            'visitor_phone'  => $validated['visitor_phone'],
            'visitor_email'  => $validated['visitor_email'] ?? null,
            'requested_date' => $validated['requested_date'],
            'guests_count'   => $validated['guests_count'],
            'experience_type'=> $experience?->title ?? 'Visite libre',
            'total_amount'   => $totalAmount,
            'service_fee'    => $serviceFee,
            'partner_commission' => $partnerCommission,
            'currency'       => 'XOF',
            'payment_method' => 'mobile_money',
            'message'        => $validated['message'] ?? null,
            'reference'      => $reference,
        ];

        try {
            $gateway = $this->payments->gateway();
            $nameParts = explode(' ', trim($validated['visitor_name']), 2);
            $firstName = $nameParts[0];
            $lastName  = $nameParts[1] ?? 'N/A';

            $result = $gateway->createPayment([
                'amount' => $paymentAmount,
                'currency' => 'XOF',
                'description' => $paymentDescription,
                'callback_url' => route('payment.callback'),
                'customer' => [
                    'name' => $validated['visitor_name'],
                    'firstname' => $firstName,
                    'lastname' => $lastName,
                    'email' => $validated['visitor_email']
                        ?? ('visitor+' . Str::random(6) . '@dokun.bj'),
                    'phone' => $validated['visitor_phone'],
                    'country' => 'BJ',
                ],
                'metadata' => [
                    'type' => 'reservation',
                    'reference' => $reference,
                ],
            ]);

            PendingPayment::create([
                'reference'              => $reference,
                'payment_gateway'        => $gateway->name(),
                'reservation_data'       => $reservationData,
                'fedapay_transaction_id' => $result['transaction_id'],
                'status'                 => 'pending',
            ]);

            return redirect()->away($result['payment_url']);

        } catch (\Throwable $e) {
            Log::error('Payment transaction creation failed', [
                'error'    => $e->getMessage(),
                'artisan'  => $artisan_id,
                'amount'   => $paymentAmount,
            ]);

            return redirect()->route('artisans.show', $artisan_id)
                ->with('error', 'Erreur de paiement : ' . $e->getMessage() . '. Veuillez réessayer.');
        }
    }

    public function callback(Request $request)
    {
        $transactionId = (string) $request->query('id', '');

        if ($transactionId === '') {
            return redirect()->route('home')
                ->with('error', 'Paramètre de transaction manquant. Contactez le support.');
        }

        $pending = PendingPayment::where('fedapay_transaction_id', $transactionId)->first();
        $reservation = ReservationRequest::where('fedapay_transaction_id', $transactionId)->first();

        if (! $pending && $reservation) {
            return redirect()->route('reservations.receipt', $reservation->qr_code_token)
                ->with('success', 'Paiement déjà confirmé. Référence : ' . $reservation->reference);
        }

        if (! $pending) {
            Log::warning('Payment callback: no pending payment found', ['tx' => $transactionId]);
            return redirect()->route('home')
                ->with('error', 'Réservation introuvable. Si vous avez été débité, contactez le support avec la référence : ' . $transactionId);
        }

        $gatewayName = $pending->payment_gateway ?: (string) config('dokun.payment_gateway', 'fedapay');

        try {
            $result = $this->payments->gateway($gatewayName)->retrievePayment($transactionId);
            $status = $result['status'];
            $reservationData = $pending->reservation_data;

            if ($status === 'approved') {
                $reservation = $this->reservations->settleApproved($transactionId, $reservationData);

                if (! $reservation) {
                    return redirect()->route('home')
                        ->with('error', 'Paiement approuvé mais réservation introuvable. Contactez le support avec la référence : ' . $transactionId);
                }

                return redirect()->route('reservations.receipt', $reservation->qr_code_token)
                    ->with('success', 'Paiement confirmé ! Votre billet est prêt. Référence : ' . $reservation->reference);
            }

            if (in_array($status, ['declined', 'canceled'], true)) {
                $pending->update(['status' => 'failed']);

                return redirect()->route('artisans.show', $reservationData['artisan_id'])
                    ->with('error', 'Paiement non validé (statut : ' . $status . '). Aucun débit n\'a été effectué. Référence : ' . $reservationData['reference']);
            }

            return redirect()->route('artisans.show', $reservationData['artisan_id'])
                ->with('info', 'Paiement en cours de vérification (statut : ' . $status . '). Référence : ' . $reservationData['reference']);

        } catch (\Throwable $e) {
            Log::error('Payment callback error', ['error' => $e->getMessage(), 'tx' => $transactionId]);

            return redirect()->route('home')
                ->with('error', 'Erreur lors de la vérification du paiement. Référence transaction : ' . $transactionId);
        }
    }

    public function webhook(Request $request)
    {
        $secret = (string) config('services.fedapay.webhook_secret', '');

        if ($secret === '') {
            Log::error('FedaPay webhook secret is not configured (FEDAPAY_WEBHOOK_SECRET).');

            if (app()->environment('production')) {
                return response()->json(['error' => 'Webhook secret not configured.'], 500);
            }
        } else {
            $signature = (string) $request->header('X-FEDAPAY-SIGNATURE');

            try {
                \FedaPay\Webhook::constructEvent($request->getContent(), $signature, $secret);
            } catch (\Throwable $e) {
                Log::warning('FedaPay webhook signature verification failed', [
                    'error' => $e->getMessage(),
                    'ip'    => $request->ip(),
                ]);

                return response()->json(['error' => 'Invalid signature.'], 400);
            }
        }

        $payload       = $request->json()->all();
        $eventName     = $payload['name'] ?? null;
        $transactionId = $payload['object']['id'] ?? null;

        Log::info('FedaPay Webhook received', ['event' => $eventName, 'tx' => $transactionId]);

        if (!$transactionId) {
            return response()->json(['received' => true], 200);
        }

        if ($eventName === 'transaction.approved') {
            $order = app(MarketplaceService::class)->settlePaidOrder((string) $transactionId);

            if (! $order) {
                $this->reservations->settleApproved((string) $transactionId);
            }
        }

        if ($eventName === 'transaction.declined' || $eventName === 'transaction.canceled') {
            $this->reservations->markFailed((string) $transactionId);
            app(MarketplaceService::class)->markOrderFailed((string) $transactionId);
        }

        return response()->json(['received' => true], 200);
    }
}
