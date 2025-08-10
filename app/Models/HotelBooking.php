<?php

namespace App\Models;

use App\Models\Contracts\Refundable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;

class HotelBooking extends Model implements Refundable
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'id',
        'user_id',
        'hid',
        'hotel_id',
        'check_in_date',
        'check_out_date',
        'arrival_datetime',
        'status',
        'total_price',
        'discount',
        'daily_rate',
        'service_charge',
        'total_guests',
        'book_hash',
        'pre_book_hash',
        'upsell_data',
        'payment_types',
        'language',
        'partner',
        'rooms',
        'user_meta',
        'supplier_data',
        'return_path',
    ];

    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'check_in_date'   => 'datetime',
        'check_out_date'  => 'datetime',
        'arrival_datetime' => 'datetime',
        'total_price'     => 'decimal:2',
        'discount'        => 'decimal:2',
        'daily_rate'      => 'decimal:2',
        'service_charge'  => 'decimal:2',
        'upsell_data'     => 'array',
        'payment_types'   => 'array',
        'partner'         => 'array',
        'rooms'           => 'array',
        'user_meta'       => 'array',
        'supplier_data'   => 'array',
    ];

    protected function status(): Attribute
    {
        return Attribute::make(
            set: fn($value) => strtoupper($value)
        );
    }

    public function guest()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function rooms()
    {
        return $this->belongsToMany(Room::class);
    }

    public function payments()
    {
        return $this->belongsToMany(HotelPaymentLog::class, 'hotel_booking_payment', 'hotel_booking_id', 'payment_id')
            ->withPivot('paid_at');
    }
}
