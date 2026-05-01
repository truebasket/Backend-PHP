<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['Super Admin', 'Manager', 'Support', 'Analyst'])->default('Manager');
            $table->json('permissions')->default('[]'); // Array of permission keys
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->string('api_token')->nullable()->unique();
            $table->timestamp('api_token_created_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_users');
    }
};
