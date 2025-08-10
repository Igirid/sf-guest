<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hotel_booking_payment', function (Blueprint $table) {
            $table->foreignUlid('hotel_booking_id')->references('id')->on('hotel_bookings')
                ->onUpdate('cascade')
                ->noActionOnDelete();
            $table->foreignUlid('payment_id')->references('id')->on('hotel_payment_logs')
                ->onUpdate('cascade')
                ->noActionOnDelete();
            $table->timestamp('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_payment');
    }
};
