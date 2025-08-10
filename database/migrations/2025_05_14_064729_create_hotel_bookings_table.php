<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('user_id') // Guest
                ->constrained()
                ->onDelete('cascade');

            $table->unsignedBigInteger('hid')->nullable()->index(); // optional if nullable
            $table->string('hotel_id')->index();

            $table->dateTime('check_in_date')->index();
            $table->dateTime('check_out_date')->index();
            $table->dateTime('arrival_datetime')->nullable(); // NEW

            $table->enum('status', ['PENDING', 'PREBOOKED', 'CREATED', 'STARTED', 'COMPLETED', 'CHECKED_IN'])
                ->default('PENDING')
                ->index();

            $table->decimal('total_price', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('daily_rate', 10, 2)->default(0);
            $table->decimal('service_charge', 10, 2)->default(0);

            $table->unsignedInteger('total_guests')->default(1);
            $table->string('book_hash')->nullable();
            $table->string('pre_book_hash')->nullable();

            $table->json('upsell_data')->nullable();      
            $table->json('payment_types')->nullable();    

            $table->string('language')->nullable();        
            $table->json('partner')->nullable();           
            $table->json('rooms')->nullable();             
            $table->json('user_meta')->nullable();         
            $table->json('supplier_data')->nullable();     
            $table->string('return_path')->nullable();    

            $table->index(['user_id', 'status']);
            $table->index(['hotel_id', 'check_in_date']);

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_bookings');
    }
};
