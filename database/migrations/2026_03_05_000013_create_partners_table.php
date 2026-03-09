<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->unique();
            $table->string('name')->nullable();
            $table->enum('gender', ['Male', 'Female'])->nullable();
            $table->integer('age')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('photo_url')->nullable();
            $table->json('services')->nullable(); // Array of service IDs they offer
            $table->decimal('rating', 3, 2)->default(4.5);
            $table->integer('reviews_count')->default(0);
            $table->integer('total_jobs')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            
            // OTP fields
            $table->string('otp')->nullable();
            $table->dateTime('otp_expires_at')->nullable();
            
            // API Token
            $table->string('api_token')->nullable();
            $table->dateTime('api_token_created_at')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
