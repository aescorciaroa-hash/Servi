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
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('plan', 50)->default('destacado_24h');

            // CONTENIDO DEL ANUNCIO
            $table->string('display_name', 150);
            $table->string('title', 150);
            $table->string('description', 255);
            $table->string('image')->nullable();
            $table->enum('promo_type', ['fixed', 'percentage'])->default('fixed');
            $table->decimal('price', 12, 2)->nullable();
            $table->unsignedTinyInteger('discount_percentage')->nullable();
            $table->string('category_icon', 30)->default('ShoppingBag');
            $table->string('color', 100);
            $table->string('border', 50)->nullable();
            $table->unsignedTinyInteger('days_left')->default(1);

            // PAGO DE LA PAUTA
            $table->decimal('amount', 12, 2)->default(10000);
            $table->integer('duration_hours')->default(24);
            $table->enum('status', ['pending', 'active', 'expired'])->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('payment_method', 30)->default('wompi');
            $table->string('payment_reference', 100)->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
