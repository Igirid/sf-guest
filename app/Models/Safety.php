<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Safety extends Model
{
    /** @use HasFactory<\Database\Factories\SafetyFactory> */
    use HasFactory, SoftDeletes;
    protected $fillable = ['listing_id', 'exterior_cameras', 'noise_monitoring', 'weapons_on_property'];

    public $incrementing = false;
    protected $keyType = 'string';

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
