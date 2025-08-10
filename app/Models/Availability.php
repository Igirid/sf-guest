<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model; 
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Availability extends Model
{
    /** @use HasFactory<\Database\Factories\AvailabilityFactory> */
    use HasFactory,SoftDeletes;

    protected $fillable = ['id', 'listing_id', 'date', 'available', 'price'];

    public $incrementing = false;
    protected $keyType = 'string';

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
