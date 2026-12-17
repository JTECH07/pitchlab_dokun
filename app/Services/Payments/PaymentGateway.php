<?php

namespace App\Services\Payments;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Crée une transaction distante et retourne son identifiant + URL de paiement.
     *
     * @return array{transaction_id:string, payment_url:string}
     */
    public function createPayment(array $data): array;

    /**
     * Relit une transaction côté fournisseur pour confirmer son statut.
     *
     * @return array{status:string}
     */
    public function retrievePayment(string $transactionId): array;
}
