<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DiscountCodeUsage extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'discount_code_id',
        'user_id',
        'booking_type', // 'hotel' or 'listing'
        'booking_id',
        'amount_before_discount',
        'discount_amount',
    ];

    protected $casts = [
        'amount_before_discount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];

    public function discountCode()
    {
        return $this->belongsTo(DiscountCode::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->morphTo();
    }
}
