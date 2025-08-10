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
        Schema::create('payment_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()
                ->onUpdate('cascade')
                ->noActionOnDelete();
            $table->foreignUlid('listing_id')->constrained()
                ->onUpdate('cascade')
                ->noActionOnDelete();
            $table->string('payment_provider');
            $table->string('payment_reference')->unique();
            $table->string('order_no');
            $table->decimal('amount', 10, 2)->index();
            $table->string('currency');
            $table->string('status');
            $table->boolean('remitted')->default(false)->index();
            $table->timestamp('remitted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_logs');
    }
};
