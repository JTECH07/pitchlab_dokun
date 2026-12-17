<?php

namespace App\Services\Payments;

use InvalidArgumentException;

class PaymentManager
{
    public function gateway(?string $name = null): PaymentGateway
    {
        $name ??= (string) config('dokun.payment_gateway', 'fedapay');

        return match ($name) {
            'fedapay' => app(FedaPayGateway::class),
            'kkiapay' => app(KkiapayGateway::class),
            default   => throw new InvalidArgumentException("Passerelle de paiement non supportée : {$name}"),
        };
    }
}
