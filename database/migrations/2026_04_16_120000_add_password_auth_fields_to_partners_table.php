<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            if (!Schema::hasColumn('partners', 'email')) {
                $table->string('email')->nullable()->unique()->after('phone');
            }

            if (!Schema::hasColumn('partners', 'password')) {
                $table->string('password')->nullable()->after('email');
            }

            if (!Schema::hasColumn('partners', 'password_reset_otp')) {
                $table->string('password_reset_otp', 10)->nullable()->after('otp_expires_at');
            }

            if (!Schema::hasColumn('partners', 'password_reset_otp_expires_at')) {
                $table->dateTime('password_reset_otp_expires_at')->nullable()->after('password_reset_otp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $dropColumns = [];

            foreach (['email', 'password', 'password_reset_otp', 'password_reset_otp_expires_at'] as $column) {
                if (Schema::hasColumn('partners', $column)) {
                    $dropColumns[] = $column;
                }
            }

            if (!empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
