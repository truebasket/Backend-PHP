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
            // Add JSON fields for service details displayed in service detail page
            $table->json('includes')->nullable()->after('description'); // What's included in the service
            $table->json('does_not_include')->nullable()->after('includes'); // What's NOT included
            $table->json('how_its_done')->nullable()->after('does_not_include'); // Steps/how it's done
            $table->string('image_url')->nullable()->change(); // Make image_url nullable if not already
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
