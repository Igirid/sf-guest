<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Scout\Searchable;
use MongoDB\Laravel\Eloquent\Model;

class HotelSummary extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    protected $connection = 'mongodb';
    protected $table = 'hotels_summary';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'hotel_id',
        'hotel_name',
        'images',
        'region_id',
        'region_name',
        'country_code',
    ];

    // Optional: Customize Scout searchable data if needed
    public function toSearchableArray()
    {
        return [
            'hotel_id' => $this->hotel_id,
            'hotel_name' => $this->hotel_name,
            'region_id' => $this->region_id,
            'region_name' => $this->region_name,
            'country_code' => $this->country_code,
        ];
    }
}
