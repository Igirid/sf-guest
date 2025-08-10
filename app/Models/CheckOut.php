<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckOut extends Model
{
    /** @use HasFactory<\Database\Factories\CheckOutFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'booking_id', 'checked_out'];

    public function guest() {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function booking() {
        return $this->belongsTo(Booking::class);
    }
}
