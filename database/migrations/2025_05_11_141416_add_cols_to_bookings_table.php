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
        Schema::table('bookings', function (Blueprint $table) {
            $table->integer('adult_count')->default(0)->after('status');
            $table->integer('child_count')->default(0)->after('adult_count');
            $table->integer('infant_count')->default(0)->after('child_count');
            $table->integer('pet_count')->default(0)->after('infant_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('adult_count');
            $table->dropColumn('child_count');
            $table->dropColumn('infant_count');
            $table->dropColumn('pet_count');
        });
    }
};
