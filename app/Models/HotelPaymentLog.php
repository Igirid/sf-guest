<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HotelPaymentLog extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'hotel_id',
        'payment_provider',
        'payment_reference',
        'order_no',
        'amount',
        'currency',
        'status',
    ];

    public function payments()
    {
        return $this->belongsToMany(HotelPaymentLog::class, 'hotel_booking_payment', 'hotel_booking_id', 'payment_id')
            ->withPivot('paid_at');
    }
}
