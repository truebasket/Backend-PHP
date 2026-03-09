<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'partner_rating')) {
                $table->tinyInteger('partner_rating')->nullable()->after('service_completed_at'); // 1-5
            }
            if (!Schema::hasColumn('bookings', 'partner_review')) {
                $table->text('partner_review')->nullable()->after('partner_rating');
            }
            if (!Schema::hasColumn('bookings', 'rated_at')) {
                $table->timestamp('rated_at')->nullable()->after('partner_review');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['partner_rating', 'partner_review', 'rated_at']);
        });
    }
};
