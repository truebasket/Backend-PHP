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
        Schema::table('services', function (Blueprint $table) {
            $table->integer('duration_min')->default(30)->after('duration');   // minimum selectable (minutes)
            $table->integer('duration_max')->default(360)->after('duration_min'); // maximum selectable (minutes)
            $table->integer('duration_step')->default(30)->after('duration_max'); // increment step (minutes)
            $table->string('duration_unit')->default('Minutes')->after('duration_step'); // unit label shown in app
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['duration_min', 'duration_max', 'duration_step', 'duration_unit']);
        });
    }
};
