<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Conversaciones marcadas por posible evasión de comisiones (moderación del admin).
     */
    public function up(): void
    {
        Schema::create('flagged_chats', function (Blueprint $table) {
            $table->id();
            $table->string('conversation_id', 60);
            $table->string('provider_name', 150);
            $table->string('consumer_name', 150);
            $table->string('flagged_reason', 150);
            $table->string('detected_keyword', 50);
            $table->text('snippet');
            $table->enum('status', ['unresolved', 'warned', 'resolved'])->default('unresolved');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flagged_chats');
    }
};
