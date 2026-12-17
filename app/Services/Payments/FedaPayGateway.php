<?php

namespace App\Services\Payments;

use FedaPay\FedaPay;
use FedaPay\Transaction;
use Illuminate\Support\Str;

class FedaPayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fedapay';
    }

    public function createPayment(array $data): array
    {
        $this->configure();

        $customer = $data['customer'] ?? [];
        $name = trim((string) ($customer['name'] ?? ''));
        $nameParts = $name !== '' ? explode(' ', $name, 2) : [];
        $isSandbox = config('services.fedapay.environment', 'sandbox') === 'sandbox';
        $phone = preg_replace('/\D/', '', (string) ($customer['phone'] ?? $customer['phone_number']['number'] ?? ''));
        $phone = $isSandbox ? '64000001' : ($phone !== '' ? $phone : '64000001');

        $customerPayload = [
            'firstname' => (string) ($customer['firstname'] ?? $nameParts[0] ?? 'Client'),
            'lastname' => (string) ($customer['lastname'] ?? $nameParts[1] ?? 'N/A'),
            'email' => (string) ($customer['email'] ?? ('client+' . Str::lower(Str::random(6)) . '@dokun.bj')),
            'phone_number' => [
                'number' => $phone,
                'country' => (string) ($customer['country'] ?? 'BJ'),
            ],
        ];

        $transaction = Transaction::create([
            'description'  => $data['description'],
            'amount'       => (int) $data['amount'],
            'currency'     => ['iso' => $data['currency'] ?? 'XOF'],
            'callback_url' => $data['callback_url'],
            'customer'     => $customerPayload,
        ]);

        $token = $transaction->generateToken();

        return [
            'transaction_id' => (string) $transaction->id,
            'payment_url'    => $token->url,
        ];
    }

    public function retrievePayment(string $transactionId): array
    {
        $this->configure();

        $transaction = Transaction::retrieve($transactionId);

        return [
            'status' => (string) ($transaction->status ?? 'unknown'),
        ];
    }

    private function configure(): void
    {
        FedaPay::setApiKey((string) config('services.fedapay.secret_key'));
        FedaPay::setEnvironment((string) config('services.fedapay.environment', 'sandbox'));
    }
}
