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
        Schema::table('booking_room', function (Blueprint $table) {
            $table->foreignUlid('booking_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignUlid('room_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking_room', function (Blueprint $table) {
            $table->dropForeign(['booking_id', 'room_id']);
        });
    }
};
