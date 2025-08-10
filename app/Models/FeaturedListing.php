<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeaturedListing extends Model
{
    
    protected $fillable = [
        'listing_id',
        'featured_at',
        'expires_at',
    ];

    protected $casts = [
        'featured_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

}
