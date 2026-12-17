<?php

namespace App\Services\Payments;

use FedaPay\FedaPay;
use FedaPay\Transaction;

class FedaPayGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fedapay';
    }

    public function createPayment(array $data): array
    {
        $this->configure();

        $transaction = Transaction::create([
            'description'  => $data['description'],
            'amount'       => (int) $data['amount'],
            'currency'     => ['iso' => $data['currency'] ?? 'XOF'],
            'callback_url' => $data['callback_url'],
            'customer'     => $data['customer'],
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
