<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_codes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->string('description')->nullable();
            $table->enum('discount_type', ['percentage', 'fixed']);
            $table->decimal('discount_value', 10, 2);
            $table->integer('max_uses')->default(0);
            $table->integer('times_used')->default(0);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('min_booking_amount', 10, 2)->default(0);
            $table->enum('applicable_type', ['all', 'hotel', 'listing'])->default('all');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('discount_code_usages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('discount_code_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->enum('booking_type', ['hotel', 'listing']);
            $table->string('booking_id');
            $table->decimal('amount_before_discount', 10, 2);
            $table->decimal('discount_amount', 10, 2);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_code_usages');
        Schema::dropIfExists('discount_codes');
    }
};
