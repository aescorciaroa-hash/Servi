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
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();

            // RELACIONES
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category_id', 50);
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();

            // DATOS DEL NEGOCIO
            $table->string('name', 150);
            $table->string('category_label', 100)->nullable(); // Texto visible del rubro en la tarjeta
            $table->enum('type', ['service', 'commerce']);
            $table->text('description')->nullable();
            $table->string('location', 100)->default('Yaguará');
            $table->string('distance', 30)->default('0.5 km');
            $table->string('address', 200)->nullable();
            $table->string('phone', 30)->nullable();

            // REPUTACIÓN
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->integer('reviews_count')->default(0);
            $table->string('response_time', 50)->default('En minutos');

            // VERIFICACIÓN KYC
            $table->string('nit', 50)->nullable();
            $table->string('owner_name', 150)->nullable();
            $table->string('document_type', 50)->nullable();
            $table->string('document_number', 50)->nullable();
            $table->string('id_front_url')->nullable();
            $table->string('rut_doc_url')->nullable();
            $table->json('kyc_documents')->nullable(); // Demás soportes (cámara de comercio, certificación bancaria...)
            $table->boolean('verified')->default(false);
            $table->enum('verification_status', ['pending', 'approved', 'rejected', 'on_hold'])->default('pending');
            $table->text('admin_notes')->nullable();

            // DISPONIBILIDAD DEL DÍA
            $table->boolean('is_open')->default(true);
            $table->string('availability_note')->nullable();
            $table->string('schedule')->nullable();

            // PERFIL PÚBLICO
            $table->string('avatar')->nullable();
            $table->string('cover_image')->nullable(); // Fondo de la tarjeta del directorio
            $table->string('image_banner')->nullable(); // Portada del perfil
            $table->json('highlights')->nullable();
            $table->json('gallery')->nullable();
            $table->json('payment_methods')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
