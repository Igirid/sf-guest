<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Media extends Model
{
    /** @use HasFactory<\Database\Factories\MediaFactory> */
    use HasFactory,SoftDeletes;

    protected $table = 'listing_media';

    protected $fillable = ['id', 'listing_id', 'name', 'filepath', 'mimetype', 'size'];

    public $incrementing = false;
    protected $keyType = 'string';

}
