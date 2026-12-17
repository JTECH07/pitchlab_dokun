<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PendingOrderPayment;
use App\Models\PendingPayment;
use App\Services\MarketplaceService;
use App\Services\Payments\KkiapayGateway;
use App\Services\ReservationPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KkiapayController extends Controller
{
    public function checkout(string $reference)
    {
        $payment = KkiapayGateway::cachedPayment($reference);

        abort_if(! $payment, 404);

        $publicKey = (string) config('services.kkiapay.public_key');
        abort_if($publicKey === '', 503, 'Paiement KKiaPay indisponible : clé publique manquante.');

        return view('payments.kkiapay', [
            'reference' => $reference,
            'payment' => $payment,
            'publicKey' => $publicKey,
            'sandbox' => config('services.kkiapay.environment', 'sandbox') === 'sandbox',
        ]);
    }

    public function callback(
        Request $request,
        KkiapayGateway $gateway,
        ReservationPaymentService $reservations,
        MarketplaceService $marketplace
    ) {
        $transactionId = trim((string) $request->query('id', ''));
        $reference = trim((string) $request->query('ref', ''));

        if ($transactionId === '') {
            return redirect()->route('home')
                ->with('error', 'Paramètre de transaction manquant. Contactez le support.');
        }

        $cached = $reference !== '' ? KkiapayGateway::cachedPayment($reference) : null;

        try {
            $result = $gateway->retrievePayment($transactionId);
        } catch (\Throwable $e) {
            Log::error('KKiaPay callback verification failed', [
                'transaction' => $transactionId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('home')
                ->with('error', 'Erreur lors de la vérification du paiement. Référence transaction : ' . $transactionId);
        }

        $actualId = (string) ($result['transaction_id'] ?: $transactionId);
        [$pending, $order] = $this->resolvePayment($reference, $actualId);

        if (! $pending && ! $order) {
            Log::warning('KKiaPay callback: no pending payment or order found', [
                'transaction' => $actualId,
                'reference' => $reference,
            ]);

            return redirect()->route('home')
                ->with('error', 'Paiement introuvable. Si vous avez été débité, contactez le support avec la référence : ' . $actualId);
        }

        if ($cached && $result['amount'] !== null && (int) $result['amount'] !== (int) $cached['amount']) {
            Log::warning('KKiaPay callback amount mismatch', [
                'transaction' => $actualId,
                'expected' => $cached['amount'],
                'received' => $result['amount'],
            ]);

            return redirect()->route('home')
                ->with('error', 'Montant du paiement incohérent. Contactez le support avec la référence : ' . $actualId);
        }

        $this->reconcileReferences($reference, $actualId, $pending, $order);
        $status = $result['status'];

        if ($status === 'approved') {
            if ($order) {
                $order = $marketplace->settlePaidOrder($actualId, $order);

                return redirect()
                    ->route('marketplace.order', $order->public_token)
                    ->with('success', 'Paiement confirmé. Votre commande est en préparation.');
            }

            $reservation = $reservations->settleApproved($actualId);

            if ($reservation) {
                return redirect()
                    ->route('reservations.receipt', $reservation->qr_code_token)
                    ->with('success', 'Paiement confirmé ! Votre billet est prêt. Référence : ' . $reservation->reference);
            }

            return redirect()->route('home')
                ->with('error', 'Paiement approuvé mais réservation introuvable. Contactez le support avec la référence : ' . $actualId);
        }

        if (in_array($status, ['declined', 'canceled'], true)) {
            if ($order) {
                $marketplace->markOrderFailed($actualId);

                return redirect()
                    ->route('marketplace.order', $order->public_token)
                    ->with('error', 'Paiement non validé (statut : ' . $status . '). Aucun débit n\'a été effectué.');
            }

            $reservations->markFailed($actualId);
            $artisanId = $pending?->reservation_data['artisan_id'] ?? null;

            return $artisanId
                ? redirect()->route('artisans.show', $artisanId)
                    ->with('error', 'Paiement non validé (statut : ' . $status . '). Aucun débit n\'a été effectué.')
                : redirect()->route('home')
                    ->with('error', 'Paiement non validé (statut : ' . $status . ').');
        }

        if ($order) {
            return redirect()
                ->route('marketplace.order', $order->public_token)
                ->with('info', 'Paiement en cours de vérification (statut : ' . $status . ').');
        }

        $artisanId = $pending?->reservation_data['artisan_id'] ?? null;
        $referenceLabel = $pending?->reservation_data['reference'] ?? $reference;

        return $artisanId
            ? redirect()->route('artisans.show', $artisanId)
                ->with('info', 'Paiement en cours de vérification (statut : ' . $status . '). Référence : ' . $referenceLabel)
            : redirect()->route('home')
                ->with('info', 'Paiement en cours de vérification (statut : ' . $status . ').');
    }

    public function webhook(
        Request $request,
        KkiapayGateway $gateway,
        ReservationPaymentService $reservations,
        MarketplaceService $marketplace
    ) {
        $secret = (string) config('services.kkiapay.webhook_secret', '');

        if ($secret === '') {
            Log::error('KKiaPay webhook secret is not configured (KKIAPAY_WEBHOOK_SECRET).');

            return response()->json(['error' => 'Webhook secret not configured.'], 500);
        }

        if (! $gateway->verifyWebhookSecret($request->header('x-kkiapay-secret'))) {
            Log::warning('KKiaPay webhook secret mismatch', ['ip' => $request->ip()]);

            return response()->json(['error' => 'Invalid signature.'], 401);
        }

        $payload = $request->json()->all();
        $transactionId = trim((string) ($payload['transactionId'] ?? ''));

        if ($transactionId === '') {
            return response()->json(['received' => true], 200);
        }

        $reference = trim((string) ($payload['partnerId'] ?? ''));
        $cached = $reference !== '' ? KkiapayGateway::cachedPayment($reference) : null;

        try {
            $result = $gateway->retrievePayment($transactionId);
        } catch (\Throwable $e) {
            Log::error('KKiaPay webhook verification failed', [
                'transaction' => $transactionId,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Verification failed.'], 500);
        }

        $actualId = (string) ($result['transaction_id'] ?: $transactionId);
        [$pending, $order] = $this->resolvePayment($reference, $actualId);

        Log::info('KKiaPay Webhook received', [
            'event' => $payload['event'] ?? null,
            'transaction' => $actualId,
            'status' => $result['status'],
            'reference' => $reference,
        ]);

        if (! $pending && ! $order) {
            Log::warning('KKiaPay webhook: no pending payment or order found', [
                'transaction' => $actualId,
                'reference' => $reference,
            ]);

            return response()->json(['received' => true], 200);
        }

        if ($cached && $result['amount'] !== null && (int) $result['amount'] !== (int) $cached['amount']) {
            Log::error('KKiaPay webhook amount mismatch', [
                'transaction' => $actualId,
                'expected' => $cached['amount'],
                'received' => $result['amount'],
            ]);

            return response()->json(['error' => 'Amount mismatch.'], 422);
        }

        $this->reconcileReferences($reference, $actualId, $pending, $order);
        $status = $result['status'];

        if ($status === 'approved') {
            if ($order) {
                $marketplace->settlePaidOrder($actualId, $order);
            }

            if ($pending) {
                $reservations->settleApproved($actualId);
            }
        } elseif (in_array($status, ['declined', 'canceled'], true)) {
            if ($order) {
                $marketplace->markOrderFailed($actualId);
            }

            if ($pending) {
                $reservations->markFailed($actualId);
            }
        }

        return response()->json(['received' => true], 200);
    }

    private function resolvePayment(string $reference, string $actualId): array
    {
        $pending = null;
        $order = null;

        if ($reference !== '') {
            $pending = PendingPayment::where('fedapay_transaction_id', $reference)->first()
                ?? PendingPayment::where('reference', $reference)->first();

            $order = Order::where('fedapay_transaction_id', $reference)->first()
                ?? PendingOrderPayment::where('fedapay_transaction_id', $reference)->first()?->order;
        }

        if (! $pending && ! $order) {
            $pending = PendingPayment::where('fedapay_transaction_id', $actualId)->first();

            $order = Order::where('fedapay_transaction_id', $actualId)->first()
                ?? PendingOrderPayment::where('fedapay_transaction_id', $actualId)->first()?->order;
        }

        return [$pending, $order];
    }

    private function reconcileReferences(
        string $reference,
        string $actualId,
        ?PendingPayment $pending,
        ?Order $order
    ): void {
        if ($reference === '') {
            return;
        }

        if ($pending && $pending->fedapay_transaction_id === $reference) {
            $pending->update(['fedapay_transaction_id' => $actualId]);
        }

        if ($order && $order->fedapay_transaction_id === $reference) {
            $order->update(['fedapay_transaction_id' => $actualId]);
        }

        PendingOrderPayment::where('fedapay_transaction_id', $reference)
            ->update(['fedapay_transaction_id' => $actualId]);

        KkiapayGateway::forgetCachedPayment($reference);
    }
}
