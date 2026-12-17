<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payout extends Model
{
    protected $fillable = [
        'reference', 'artisan_id', 'order_id', 'amount', 'commission_amount',
        'currency', 'status', 'paid_at', 'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Payout $payout) {
            if (empty($payout->reference)) {
                $payout->reference = 'DKN-PAY-' . strtoupper(Str::random(8));
            }
        });
    }

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'pending' => 'À reverser',
            'processing' => 'En traitement',
            'paid' => 'Versé',
            'failed' => 'Échoué',
            'canceled' => 'Annulé',
        ][$this->status] ?? $this->status;
    }
}
