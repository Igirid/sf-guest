<?php

namespace App\Models;

use App\Enums\DamageReportStatus;
use App\Models\Contracts\Refundable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Booking extends Model implements Refundable
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'id',
        'user_id',
        'listing_id',
        'check_in_date',
        'check_out_date',
        'total_price',
        'initial_price',
        'discount',
        'service_charge',
        'status',
        'adult_count',
        'child_count',
        'infant_count',
        'pet_count',
        'total_guests',
        'caution_deposit',
        'caution_deposit_refunded_at',
    ];

    public $incrementing = false;
    protected $keyType = 'string';
    protected $casts = [
        'check_in_date' => 'datetime',
        'check_out_date' => 'datetime',
    ];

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
        return $this->belongsToMany(PaymentLog::class, 'booking_payment', 'booking_id', 'payment_id')
            ->withPivot('paid_at');
    }

    public function damageReports()
    {
        return $this->hasMany(DamageReport::class);
    }

    public function paidDamages()
    {
        return $this->hasMany(DamageReport::class)
            ->whereIn('status', [
                DamageReportStatus::ACCEPTED->value,
                DamageReportStatus::RESOLVED->value,
            ]);
    }

    public function unresolvedDamages()
    {
        return $this->hasMany(DamageReport::class)
            ->whereNotIn('status', [
                DamageReportStatus::ACCEPTED->value,
                DamageReportStatus::RESOLVED->value,
            ]);
    }
}
