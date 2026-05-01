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
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chat_id');
            $table->unsignedBigInteger('sender_id');
            $table->enum('sender_type', ['user', 'partner', 'admin']);
            $table->longText('message');
            $table->enum('message_type', ['text', 'image'])->default('text');
            $table->string('file_path')->nullable();
            $table->string('file_url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            // Foreign key
            $table->foreign('chat_id')->references('id')->on('chats')->onDelete('cascade');

            // Indexes for faster queries
            $table->index('chat_id');
            $table->index(['chat_id', 'created_at']);
            $table->index(['sender_id', 'sender_type']);
            $table->index(['is_read', 'chat_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
