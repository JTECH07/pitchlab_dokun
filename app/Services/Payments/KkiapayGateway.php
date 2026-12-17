<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class KkiapayGateway implements PaymentGateway
{
    private const CACHE_PREFIX = 'kkiapay:payment:';

    public function name(): string
    {
        return 'kkiapay';
    }

    public function createPayment(array $data): array
    {
        $this->assertConfigured();

        $reference = 'KKP-' . strtoupper(Str::random(20));

        $payload = [
            'reference' => $reference,
            'amount' => (int) round((float) ($data['amount'] ?? 0)),
            'currency' => (string) ($data['currency'] ?? 'XOF'),
            'description' => (string) ($data['description'] ?? ''),
            'customer' => $data['customer'] ?? [],
            'callback_url' => $data['callback_url'] ?? null,
            'metadata' => $data['metadata'] ?? [],
        ];

        if ($payload['amount'] <= 0) {
            throw new RuntimeException('Montant KKiaPay invalide.');
        }

        Cache::put(self::CACHE_PREFIX . $reference, $payload, now()->addHours(6));

        return [
            'transaction_id' => $reference,
            'payment_url' => route('kkiapay.checkout', ['reference' => $reference]),
        ];
    }

    public function retrievePayment(string $transactionId): array
    {
        $this->assertConfigured();

        $response = Http::withHeaders([
            'x-api-key' => (string) config('services.kkiapay.public_key'),
            'x-private-key' => (string) config('services.kkiapay.private_key'),
            'x-secret-key' => (string) config('services.kkiapay.secret_key'),
        ])
            ->acceptJson()
            ->timeout(20)
            ->post($this->baseUrl() . '/api/v1/transactions/status', [
                'transactionId' => $transactionId,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Vérification KKiaPay impossible (HTTP ' . $response->status() . ').');
        }

        $body = $response->json();
        if (! is_array($body)) {
            throw new RuntimeException('Réponse KKiaPay invalide.');
        }

        $rawStatus = strtoupper((string) ($body['status'] ?? ''));

        return [
            'status' => $this->normalizeStatus($rawStatus),
            'raw_status' => $rawStatus,
            'transaction_id' => (string) ($body['transactionId'] ?? $transactionId),
            'amount' => isset($body['amount']) ? (int) round((float) $body['amount']) : null,
            'currency' => (string) ($body['currency'] ?? 'XOF'),
        ];
    }

    public function verifyWebhookSecret(?string $header): bool
    {
        $secret = (string) config('services.kkiapay.webhook_secret', '');

        return $secret !== '' && is_string($header) && hash_equals($secret, $header);
    }

    public static function cachedPayment(string $reference): ?array
    {
        $payment = Cache::get(self::CACHE_PREFIX . $reference);

        return is_array($payment) ? $payment : null;
    }

    public static function forgetCachedPayment(string $reference): void
    {
        Cache::forget(self::CACHE_PREFIX . $reference);
    }

    private function normalizeStatus(string $status): string
    {
        return match ($status) {
            'SUCCESS', 'APPROVED', 'COMPLETED' => 'approved',
            'FAILED', 'DECLINED', 'REFUSED' => 'declined',
            'CANCELED', 'CANCELLED' => 'canceled',
            default => strtolower($status ?: 'unknown'),
        };
    }

    private function baseUrl(): string
    {
        return config('services.kkiapay.environment', 'sandbox') === 'sandbox'
            ? 'https://api-sandbox.kkiapay.me'
            : 'https://api.kkiapay.me';
    }

    private function assertConfigured(): void
    {
        foreach (['public_key', 'private_key', 'secret_key'] as $key) {
            if (trim((string) config('services.kkiapay.' . $key, '')) === '') {
                throw new RuntimeException('Configuration KKiaPay incomplète : KKIAPAY_' . strtoupper($key) . ' manquant.');
            }
        }
    }
}
