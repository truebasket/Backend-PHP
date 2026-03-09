<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Expand status enum to include new states
        DB::statement("ALTER TABLE bookings MODIFY COLUMN status ENUM('pending','finding','accepted','in_progress','completed','cancelled') DEFAULT 'pending'");

        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'partner_id')) {
                $table->unsignedBigInteger('partner_id')->nullable()->after('address_id');
            }
            if (!Schema::hasColumn('bookings', 'start_pin')) {
                $table->string('start_pin', 4)->nullable()->after('partner_id');
            }
            if (!Schema::hasColumn('bookings', 'tip_amount')) {
                $table->decimal('tip_amount', 10, 2)->default(0)->after('total');
            }
            if (!Schema::hasColumn('bookings', 'platform_fee')) {
                $table->decimal('platform_fee', 10, 2)->default(10)->after('tip_amount');
            }
            if (!Schema::hasColumn('bookings', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('platform_fee'); // upi, card, cash
            }
            if (!Schema::hasColumn('bookings', 'payment_status')) {
                $table->enum('payment_status', ['pending', 'paid'])->default('pending')->after('payment_method');
            }
            if (!Schema::hasColumn('bookings', 'cancellation_reason')) {
                $table->string('cancellation_reason')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('bookings', 'cancellation_description')) {
                $table->text('cancellation_description')->nullable()->after('cancellation_reason');
            }
            if (!Schema::hasColumn('bookings', 'partner_assigned_at')) {
                $table->timestamp('partner_assigned_at')->nullable()->after('cancellation_description');
            }
            if (!Schema::hasColumn('bookings', 'service_started_at')) {
                $table->timestamp('service_started_at')->nullable()->after('partner_assigned_at');
            }
            if (!Schema::hasColumn('bookings', 'service_completed_at')) {
                $table->timestamp('service_completed_at')->nullable()->after('service_started_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'partner_id', 'start_pin', 'tip_amount', 'platform_fee',
                'payment_method', 'payment_status', 'cancellation_reason',
                'cancellation_description', 'partner_assigned_at',
                'service_started_at', 'service_completed_at',
            ]);
        });

        DB::statement("ALTER TABLE bookings MODIFY COLUMN status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending'");
    }
};
