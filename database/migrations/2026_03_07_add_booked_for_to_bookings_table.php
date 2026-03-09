<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'booked_for_member_id')) {
                $table->unsignedBigInteger('booked_for_member_id')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('bookings', 'booked_for_name')) {
                $table->string('booked_for_name')->nullable()->after('booked_for_member_id');
            }
            if (!Schema::hasColumn('bookings', 'booked_for_phone')) {
                $table->string('booked_for_phone')->nullable()->after('booked_for_name');
            }
            if (!Schema::hasColumn('bookings', 'whatsapp_notified')) {
                $table->boolean('whatsapp_notified')->default(false)->after('booked_for_phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['booked_for_member_id', 'booked_for_name', 'booked_for_phone', 'whatsapp_notified']);
        });
    }
};
