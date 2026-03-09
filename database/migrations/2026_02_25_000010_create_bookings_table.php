<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('address_id')->constrained('addresses')->onDelete('cascade');
            $table->enum('booking_type', ['instant', 'scheduled', 'recurring']);
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])->default('pending');
            $table->string('coupon_code')->nullable();
            
            // Pricing
            $table->decimal('subtotal', 10, 2);
            $table->decimal('gst', 10, 2);
            $table->decimal('total', 10, 2);
            
            // For scheduled and recurring
            $table->date('scheduled_date')->nullable();
            $table->string('time_slot')->nullable();
            
            // For recurring only
            $table->json('selected_days')->nullable(); // ["Monday", "Wednesday", "Friday"]
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('duration')->nullable(); // "1 hr", "2 hr"
            $table->integer('total_visits')->nullable();
            $table->decimal('subtotal_per_visit', 10, 2)->nullable();
            $table->decimal('gst_per_visit', 10, 2)->nullable();
            $table->decimal('total_per_visit', 10, 2)->nullable();
            $table->decimal('grand_total', 10, 2)->nullable();
            
            // Store full booking details as JSON
            $table->json('booking_details')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
