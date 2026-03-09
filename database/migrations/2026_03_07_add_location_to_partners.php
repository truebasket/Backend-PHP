<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            if (!Schema::hasColumn('partners', 'current_latitude')) {
                $table->decimal('current_latitude', 10, 8)->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('partners', 'current_longitude')) {
                $table->decimal('current_longitude', 11, 8)->nullable()->after('current_latitude');
            }
            if (!Schema::hasColumn('partners', 'is_available')) {
                $table->boolean('is_available')->default(true)->after('current_longitude');
            }
            if (!Schema::hasColumn('partners', 'location_updated_at')) {
                $table->timestamp('location_updated_at')->nullable()->after('is_available');
            }
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn(['current_latitude', 'current_longitude', 'is_available', 'location_updated_at']);
        });
    }
};
