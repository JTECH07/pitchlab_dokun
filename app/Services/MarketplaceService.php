<?php

namespace App\Services;

use App\Models\Artisan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PendingOrderPayment;
use App\Models\Payout;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketplaceService
{
    public function __construct(private PaymentManager $payments)
    {
    }

    public function createOrder(Product $product, array $data, ?User $user = null): Order
    {
        $product->loadMissing('artisan');

        if (! $product->is_in_stock) {
            throw ValidationException::withMessages(['product' => 'Ce produit n\'est plus disponible.']);
        }

        $unitPrice = (float) $product->price;
        if ($unitPrice <= 0) {
            throw ValidationException::withMessages(['product' => 'Le prix de ce produit n\'est pas encore défini.']);
        }

        $quantity = max(1, (int) ($data['quantity'] ?? 1));

        if ($product->stock !== null && $quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stock insuffisant : il reste {$product->stock} article(s).",
            ]);
        }

        $lineTotal = $unitPrice * $quantity;
        $commissionRate = (float) config('dokun.commission_marketplace_rate', 0.05);
        $commission = round($lineTotal * $commissionRate, 2);
        $artisanAmount = $lineTotal - $commission;

        return DB::transaction(function () use ($product, $data, $user, $quantity, $unitPrice, $lineTotal, $commission, $artisanAmount) {
            $order = Order::create([
                'user_id' => $user?->id,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'shipping_address' => $data['shipping_address'],
                'notes' => $data['notes'] ?? null,
                'subtotal' => $lineTotal,
                'commission_amount' => $commission,
                'artisan_total' => $artisanAmount,
                'total_amount' => $lineTotal,
                'currency' => 'XOF',
                'status' => 'pending',
                'payment_status' => 'pending',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'artisan_id' => $product->artisan_id,
                'product_name' => $product->name,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'commission_amount' => $commission,
                'artisan_amount' => $artisanAmount,
            ]);

            return $order->load('items');
        });
    }

    /**
     * Crée la transaction chez la passerelle configurée et renvoie l'URL de paiement.
     */
    public function initiatePayment(Order $order): string
    {
        $order->loadMissing('items');

        if ($order->payment_status === 'paid') {
            throw ValidationException::withMessages(['payment' => 'Cette commande est déjà payée.']);
        }

        $gateway = $this->payments->gateway();
        $nameParts = explode(' ', trim($order->customer_name), 2);
        $isSandbox = config('services.fedapay.environment', 'sandbox') === 'sandbox';

        $customer = [
            'firstname' => $nameParts[0],
            'lastname' => $nameParts[1] ?? 'N/A',
            'email' => $order->customer_email,
            'phone_number' => [
                'number' => $isSandbox
                    ? '64000001'
                    : preg_replace('/\D/', '', $order->customer_phone),
                'country' => 'BJ',
            ],
        ];

        $result = $gateway->createPayment([
            'amount' => (int) round((float) $order->total_amount),
            'currency' => $order->currency ?: 'XOF',
            'description' => 'Commande ƉƆKUN ' . $order->reference,
            'callback_url' => route('marketplace.payment.callback'),
            'customer' => $customer,
        ]);

        PendingOrderPayment::where('order_id', $order->id)
            ->where('status', 'pending')
            ->update(['status' => 'expired']);

        PendingOrderPayment::create([
            'order_id' => $order->id,
            'fedapay_transaction_id' => $result['transaction_id'],
            'status' => 'pending',
        ]);

        $order->update([
            'payment_gateway' => $gateway->name(),
            'fedapay_transaction_id' => $result['transaction_id'],
            'payment_status' => 'pending',
        ]);

        return $result['payment_url'];
    }

    /**
     * Règlement idempotent d'une commande approuvée.
     */
    public function settlePaidOrder(string $transactionId, ?Order $order = null): ?Order
    {
        $order ??= Order::where('fedapay_transaction_id', $transactionId)->first()
            ?? PendingOrderPayment::where('fedapay_transaction_id', $transactionId)->first()?->order;

        if (! $order) {
            return null;
        }

        if ($order->payment_status === 'paid') {
            PendingOrderPayment::where('fedapay_transaction_id', $transactionId)
                ->update(['status' => 'completed']);

            return $order;
        }

        return DB::transaction(function () use ($order, $transactionId) {
            $order = Order::lockForUpdate()->with('items')->findOrFail($order->id);

            if ($order->payment_status === 'paid') {
                return $order;
            }

            $order->update([
                'status' => 'paid',
                'payment_status' => 'paid',
                'payment_gateway' => $order->payment_gateway ?: 'fedapay',
                'fedapay_transaction_id' => $transactionId,
                'paid_at' => now(),
            ]);

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product && $product->stock !== null) {
                        $newStock = max(0, $product->stock - $item->quantity);
                        $product->update([
                            'stock' => $newStock,
                            'is_available' => $newStock > 0 ? $product->is_available : false,
                        ]);
                    }
                }
            }

            $byArtisan = $order->items->groupBy('artisan_id');

            foreach ($byArtisan as $artisanId => $items) {
                $amount = round((float) $items->sum('artisan_amount'), 2);
                $commission = round((float) $items->sum('commission_amount'), 2);

                Payout::firstOrCreate(
                    [
                        'order_id' => $order->id,
                        'artisan_id' => $artisanId,
                    ],
                    [
                        'amount' => $amount,
                        'commission_amount' => $commission,
                        'currency' => $order->currency,
                        'status' => 'pending',
                    ]
                );
            }

            PendingOrderPayment::where('fedapay_transaction_id', $transactionId)
                ->update(['status' => 'completed']);

            return $order->fresh(['items', 'payouts']);
        });
    }

    public function markOrderFailed(string $transactionId): void
    {
        $order = Order::where('fedapay_transaction_id', $transactionId)->first()
            ?? PendingOrderPayment::where('fedapay_transaction_id', $transactionId)->first()?->order;

        if (! $order || $order->payment_status === 'paid') {
            return;
        }

        $order->update([
            'status' => 'canceled',
            'payment_status' => 'failed',
        ]);

        PendingOrderPayment::where('fedapay_transaction_id', $transactionId)
            ->update(['status' => 'failed']);
    }

    public function markOrderRefunded(Order $order): void
    {
        $order->update([
            'status' => 'refunded',
            'payment_status' => 'refunded',
        ]);

        Payout::where('order_id', $order->id)
            ->whereIn('status', ['pending', 'processing'])
            ->update(['status' => 'canceled']);
    }
}
