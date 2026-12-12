<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tratos cerrados dentro de la plataforma y su comisión (5%).
     */
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('conversation_id', 60)->nullable();
            $table->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('provider_name', 150);
            $table->string('consumer_name', 150);
            $table->string('title', 200);
            $table->decimal('amount', 12, 2);
            $table->decimal('commission_rate', 5, 4)->default(0.05);
            $table->decimal('commission_amount', 12, 2);
            $table->enum('status', ['confirmed', 'cancelled'])->default('confirmed');
            $table->string('municipality', 100)->default('Yaguará');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
