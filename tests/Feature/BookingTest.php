<?php

use App\Models\Booking;
use App\Models\User;
use App\Models\Listing;
use App\Models\ListingSetting;
use App\Models\Room;
use App\Services\BookingService;

use function Pest\Laravel\{actingAs, getJson, postJson, putJson, deleteJson};


beforeEach(function () {
    $this->user = User::factory()->create();
    $this->guest = User::factory()->create();
    $this->listing = Listing::factory()->create(['hostId' => $this->user->id]);
    $this->room = Room::factory()->create(['listing_id' => $this->listing->id]);
    ListingSetting::factory()->create(
        ['name' => BookingService::INSTANT_BOOKING, 'value' => true, 'listing_id' => $this->listing->id,]

    );
    ListingSetting::factory()->create(
        ['name' => BookingService::SECURITY_DEPOSIT, 'value' => 25000,  'listing_id' => $this->listing->id]

    );
    ListingSetting::factory()->create(

        ['name' => BookingService::TOTAL_PRICE, 'value' => 75000, 'listing_id' => $this->listing->id]
    );
    // $this->listing = Listing::factory()->create(['hostId' => $this->user->id]);
    // $this->listing->settings()->createMany([
    //     [BookingService::INSTANT_BOOKING => true],
    //     [BookingService::SECURITY_DEPOSIT => 25000],
    //     [BookingService::TOTAL_PRICE => 75000],
    // ]);
});


test('user can list bookings', function () {
    actingAs($this->user);
    Booking::factory()->count(5)->create(['listing_id'=> $this->listing->id]);

    $response = getJson("/api/bookings");

    $response->assertStatus(200);
});


test('user can create a booking', function () {
    actingAs($this->user);
    $bookingData = [
        'rooms' => [$this->room->id],
        'listing_id' => $this->listing->id,
        'check_in_date' => now()->addDays(2)->toDateString(),
        'check_out_date' => now()->addDays(5)->toDateString(),
    ];

    $response = postJson("/api/bookings", $bookingData);

    $response->dump();

    $response->assertStatus(201);
});


// Test Cancel a Booking
test('user can cancel booking', function () {
    actingAs($this->user);
    
    $booking = Booking::factory()->create(['status' => 'PENDING']);

    $response = putJson("/api/bookings/{$booking->id}", ['status' => 'CANCELLED']);
    $response->dump();
    $response->assertStatus(201);
});
