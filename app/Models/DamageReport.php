<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DamageReport extends Model
{
    /** @use HasFactory<\Database\Factories\DamageReportFactory> */
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'description',
        'status',
    ];
}
