<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->boolean('profile_submitted')->default(false)->after('is_professional_complete');
            $table->timestamp('profile_submitted_at')->nullable()->after('profile_submitted');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn(['profile_submitted', 'profile_submitted_at']);
        });
    }
};
