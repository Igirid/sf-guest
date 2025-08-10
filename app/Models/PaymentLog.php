<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'listing_id',
        'payment_provider',
        'payment_reference',
        'order_no',
        'amount',
        'currency',
        'status',
    ];
}
