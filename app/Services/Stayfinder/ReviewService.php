<?php

namespace App\Services\Stayfinder;

class ReviewService
{

    public function __construct()
    {
        
    }

    public function getPropertyRating(string $id): float
    {
        return 4.5;
    }

    public function getPropertiesRatings(array $ids): array
    {
        $ratings = [];
        foreach ($ids as $id) {
            $ratings[$id] = rand(1, 5);
        }
        return $ratings;
    }

    public function getReviewCount(string $id): int
    {
        return 100;
    }
}