<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

abstract class Verifiable extends Model
{
    abstract public function photoId(): HasMany;
    abstract public function isVerified();
    abstract public function verificationCode();
}
