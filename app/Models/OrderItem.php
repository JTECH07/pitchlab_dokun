<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'artisan_id', 'product_name', 'unit_price',
        'quantity', 'line_total', 'commission_amount', 'artisan_amount', 'status',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'quantity' => 'integer',
        'line_total' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'artisan_amount' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function artisan()
    {
        return $this->belongsTo(Artisan::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'pending' => 'À préparer',
            'preparing' => 'En préparation',
            'shipped' => 'Expédiée',
            'delivered' => 'Livrée',
            'canceled' => 'Annulée',
        ][$this->status] ?? $this->status;
    }
}
