<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'public_token', 'user_id', 'customer_name', 'customer_email',
        'customer_phone', 'shipping_address', 'notes', 'subtotal',
        'commission_amount', 'artisan_total', 'total_amount', 'currency',
        'status', 'payment_status', 'payment_gateway',
        'fedapay_transaction_id', 'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'artisan_total' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->reference)) {
                $order->reference = 'DKN-CMD-' . strtoupper(Str::random(8));
            }
            if (empty($order->public_token)) {
                $order->public_token = Str::random(40);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payouts()
    {
        return $this->hasMany(Payout::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'pending' => 'En attente de paiement',
            'paid' => 'Payée',
            'processing' => 'En préparation',
            'shipped' => 'Expédiée',
            'completed' => 'Livrée',
            'canceled' => 'Annulée',
            'refunded' => 'Remboursée',
        ][$this->status] ?? $this->status;
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return [
            'pending' => 'En attente',
            'paid' => 'Payé',
            'failed' => 'Échoué',
            'refunded' => 'Remboursé',
        ][$this->payment_status] ?? $this->payment_status;
    }
}
