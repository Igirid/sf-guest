<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ListingSetting extends Model
{
    /** @use HasFactory<\Database\Factories\ListingSettingFactory> */
    use HasFactory,SoftDeletes, HasUlids;

    public const SETTING_DEFAULTS = [
        'CANCELATION_POLICY' => 'flexible',
        'MIN_CHECK_IN_TIME' => '14:00',
        'MAX_CHECK_IN_TIME' => '20:00',
        'MIN_CHECK_OUT_TIME' => '10:00',
        'MAX_CHECK_OUT_TIME' => '12:00',
        'MAX_ADULTS' => 1,
        'MAX_CHILDREN' => 0,
        'MAX_INFANTS' => 0,
        'MAX_NIGHTS' => 7,
        'MIN_NIGHTS' => 1,
        'INSTANT_BOOKING' => 'NO',
    ];

    protected $fillable = ['id', 'listing_id', 'name', 'value'];

    public $incrementing = false;
    protected $keyType = 'string';

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
