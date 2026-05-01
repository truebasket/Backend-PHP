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
            $table->json('includes')->nullable()->after('is_active');
            $table->json('does_not_include')->nullable()->after('includes');
            $table->json('how_its_done')->nullable()->after('does_not_include');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['includes', 'does_not_include', 'how_its_done']);
        });
    }
};
