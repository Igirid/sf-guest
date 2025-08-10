<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DiscountCode extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'description',
        'discount_type', // 'percentage' or 'fixed'
        'discount_value',
        'max_uses',
        'times_used',
        'valid_from',
        'valid_until',
        'is_active',
        'min_booking_amount',
        'applicable_type', // 'all', 'hotel', 'listing'
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'is_active' => 'boolean',
        'max_uses' => 'integer',
        'times_used' => 'integer',
        'discount_value' => 'decimal:2',
        'min_booking_amount' => 'decimal:2',
    ];

    public function usages()
    {
        return $this->hasMany(DiscountCodeUsage::class);
    }

    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->max_uses > 0 && $this->times_used >= $this->max_uses) {
            return false;
        }

        $now = now();
        if ($this->valid_from && $now->lt($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && $now->gt($this->valid_until)) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $amount): float
    {
        if ($this->min_booking_amount > 0 && $amount < $this->min_booking_amount) {
            return 0;
        }

        if ($this->discount_type === 'percentage') {
            return round($amount * ($this->discount_value / 100), 2);
        }

        return min($this->discount_value, $amount);
    }
}
