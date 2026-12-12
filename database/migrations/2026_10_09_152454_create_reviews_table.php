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
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Autor visible (para reseñas importadas sin cuenta en la plataforma)
            $table->string('author_name', 150)->nullable();
            $table->string('author_avatar')->nullable();

            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->unsignedInteger('likes')->default(0);
            $table->boolean('verified_purchase')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
