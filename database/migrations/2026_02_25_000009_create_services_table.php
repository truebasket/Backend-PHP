<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('rating', 3, 2)->default(4.5);
            $table->integer('reviews_count')->default(0);
            $table->integer('duration')->nullable(); // in minutes
            $table->integer('duration_min')->default(30);
            $table->integer('duration_max')->default(360);
            $table->integer('duration_step')->default(30);
            $table->string('duration_unit')->default('Minutes');
            $table->string('image_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('includes')->nullable();
            $table->json('does_not_include')->nullable();
            $table->json('how_its_done')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
