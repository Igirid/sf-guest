<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FavouriteHotel extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'hotel_id',
        'user_id',
        'featured_at',
        'expires_at',
    ];

    protected $casts = [];

    public function favouritedBy()
    {
        return $this->belongsTo(User::class);
    }
}
