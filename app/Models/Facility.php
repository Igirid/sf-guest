<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Facility extends Model
{
    /** @use HasFactory<\Database\Factories\FacilityFactory> */
    use HasFactory,SoftDeletes;

    
    protected $fillable = ['id', 'name', 'icon'];

    public $incrementing = false;
    protected $keyType = 'string';
}
