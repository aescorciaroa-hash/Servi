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
        Schema::create('categories', function (Blueprint $table) {
            // El id es un slug (ej: comidas_rapidas) que usa el frontend para filtrar
            $table->string('id', 50)->primary();
            $table->string('label', 100);
            $table->string('icon', 50)->nullable();
            $table->unsignedSmallInteger('position')->default(0); // Orden en los filtros
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
