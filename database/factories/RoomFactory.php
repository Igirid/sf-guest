<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\User;
use App\Models\Booking;
use App\Models\Listing;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Room::class;

    public function definition()
    {
        return [
            'name' => fake()->name(),
            'listing_id' => Listing::factory(),
        ];
    }
    // return [
    //     'id' => Str::ulid()->toString(),
    //     'name' => fake()->name(),
    //     'email' => fake()->safeEmail(),
    // ];
    
}
