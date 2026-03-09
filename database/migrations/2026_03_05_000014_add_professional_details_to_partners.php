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
        Schema::table('partners', function (Blueprint $table) {
            // Professional Details
            $table->string('experience')->nullable()->after('bio');
            $table->json('available_days')->nullable()->after('experience'); // ['M', 'T', 'W', 'T', 'F', 'S', 'S']
            $table->json('preferred_time_slots')->nullable()->after('available_days'); // ['Morning', 'Afternoon', 'Night']
            $table->string('preferred_working_area')->nullable()->after('preferred_time_slots');
            
            // Verification Documents
            $table->string('id_proof_path')->nullable()->after('preferred_working_area');
            $table->string('id_proof_url')->nullable()->after('id_proof_path');
            $table->string('id_proof_type')->nullable()->after('id_proof_url'); // 'passport', 'aadhar', 'voter_id'
            $table->string('other_proof_path')->nullable()->after('id_proof_type');
            $table->string('other_proof_url')->nullable()->after('other_proof_path');
            $table->string('other_proof_type')->nullable()->after('other_proof_url'); // 'utility_bill', 'bank_statement'
            $table->string('emergency_contact')->nullable()->after('other_proof_type');
            
            // Verification Status
            $table->boolean('is_id_verified')->default(false)->after('emergency_contact');
            $table->boolean('is_professional_complete')->default(false)->after('is_id_verified');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn([
                'experience',
                'available_days',
                'preferred_time_slots',
                'preferred_working_area',
                'id_proof_path',
                'id_proof_url',
                'id_proof_type',
                'other_proof_path',
                'other_proof_url',
                'other_proof_type',
                'emergency_contact',
                'is_id_verified',
                'is_professional_complete'
            ]);
        });
    }
};
