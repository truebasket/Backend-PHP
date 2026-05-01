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
        Schema::create('member_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_member_id')->constrained('user_members')->onDelete('cascade');
            $table->string('label')->default('Home'); // Home, Office, Other
            $table->text('address')->nullable();
            $table->string('apartment')->nullable();
            $table->string('floor')->nullable();
            $table->string('building_name')->nullable();
            $table->string('area')->nullable();
            $table->string('locality')->nullable();
            $table->string('city');
            $table->string('state');
            $table->string('postal_code')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            // Index for quick lookups
            $table->index('user_member_id');
            $table->index('is_default');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_addresses');
    }
};
