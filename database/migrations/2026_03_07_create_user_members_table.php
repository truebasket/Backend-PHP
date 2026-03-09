<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // The main account user
            $table->string('name');
            $table->string('phone', 15); // Phone number for WhatsApp notification
            $table->string('relationship')->nullable(); // friend, relative, spouse, etc.
            $table->string('photo')->nullable(); // optional profile photo
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_members');
    }
};
