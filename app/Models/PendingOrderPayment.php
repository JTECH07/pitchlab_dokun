<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingOrderPayment extends Model
{
    protected $fillable = ['order_id', 'fedapay_transaction_id', 'status'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
