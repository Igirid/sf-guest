<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CheckIn extends Verifiable
{
    /** @use HasFactory<\Database\Factories\CheckInFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'booking_id', 'checked_in', 'verification_code', 'verified'];

    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function booking() {
        return $this->belongsTo(Booking::class);
    }

    public function photoId(): HasMany{
        return $this->hasMany(Media::class);
    }
    public function verificationCode(){
        return $this->verification_code;
    }
    public function isVerified(){
        return $this->verified;
    }
}
