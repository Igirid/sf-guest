<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tag extends Model
{
    /** @use HasFactory<\Database\Factories\TagFactory> */
    use HasFactory,SoftDeletes;

    protected $fillable = ['id', 'name', 'icon'];

    public $incrementing = false;
    protected $keyType = 'string';

    
}
