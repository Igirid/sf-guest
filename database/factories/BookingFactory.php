<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\User;
use App\Models\Booking;
use App\Models\Listing;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Booking::class;

    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'listing_id' => Listing::factory(),
            // 'room_id' => Room::factory(),
            'check_in_date' => $this->faker->dateTimeBetween('+1 days', '+5 days'),
            'check_out_date' => $this->faker->dateTimeBetween('+6 days', '+10 days'),
            'deposit_amount' => $this->faker->randomFloat(2, 50, 200),
            'total_price' => $this->faker->randomFloat(2, 50, 600),
            'status' => 'PENDING',
        ];
    }
    // return [
    //     'id' => Str::ulid()->toString(),
    //     'name' => fake()->name(),
    //     'email' => fake()->safeEmail(),
    // ];
    
}
