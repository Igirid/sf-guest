<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Review extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = [
        'id',
        'reviewerId',
        'reviewer_type',
        'revieweeId',
        'reviewee_type',
        'review_text',
        'rating',
        'status'
    ];

    public $incrementing = false;
    protected $keyType = 'string';


    public static function getAverageRating(string $revieweeId): ?float
    {
        return self::where('revieweeId', $revieweeId)
            ->where('status', 'published') // Only count published reviews
            ->avg('rating');
    }

    public static function getTotalReviews(string $revieweeId): int
    {
        return self::where('revieweeId', $revieweeId)
            ->where('status', 'published') // Only count published reviews
            ->count();
    }

    public function reviewer(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewee(): MorphTo
    {
        return $this->morphTo();
    }
}
