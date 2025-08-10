<?php

namespace Database\Factories;

use App\Models\Listing;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;


/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Listing>
 */
class ListingFactory extends Factory
{

    protected $model = Listing::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'property_type' => fake()->word(),
            'space_type' => fake()->word(),
            'description'  => fake()->word(),
            'host_id'  => Str::ulid()->toString(),
            'property_number' => fake()->word(),
            'address' => fake()->word(),
            'city' => fake()->word(),
            'state' => fake()->word(),
            'postal_code' => fake()->postcode(),
            'country' => fake()->country(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'status' => 'pending',
            'max_guests' => fake()->numberBetween(4,8),
            'bedrooms' => fake()->numberBetween(1,10),
            'beds' => fake()->numberBetween(1,10),
            'bathrooms' => fake()->numberBetween(1,10),
        ];
       
    // return [
    //     'id' => Str::ulid()->toString(),
    //     'name' => fake()->name(),
    //     'email' => fake()->safeEmail(),
    // ];
    }
}
