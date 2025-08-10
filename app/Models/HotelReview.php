<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class HotelReview extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'hotel_reviews';
    public $timestamps = false;
    protected $guarded = [];
}
