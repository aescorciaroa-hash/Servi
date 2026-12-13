<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ingresos de Servi-Go como directorio (sin ventas en la plataforma):
 * saldo con recargas, destacados, sello verificado, patrocinadores, clasificados,
 * empleos, turismo, eventos y la medición de visitas y contactos.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Saldo prepagado de cada usuario (como una recarga de celular)
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('balance')->default(0)->after('address');
        });

        // Movimientos del saldo: recargas (entran) y compras de visibilidad (salen)
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20); // recharge | charge
            $table->string('concept', 40); // recarga, destacado, pauta, sello, clasificado, empleo
            $table->string('description');
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('approved'); // pending | approved | rejected
            $table->string('payment_method', 20)->nullable(); // wompi | nequi | daviplata
            $table->string('transaction_id', 100)->nullable()->unique();
            $table->string('voucher')->nullable();
            $table->nullableMorphs('subject');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'created_at']);
        });

        // Visibilidad pagada y sello verificado del negocio
        Schema::table('businesses', function (Blueprint $table) {
            $table->timestamp('featured_until')->nullable()->after('verified');
            $table->string('seal_status', 20)->nullable()->after('featured_until'); // requested | granted | rejected
        });

        // Categorías que aparecen en la guía turística
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_tourism')->default(false)->after('icon');
        });

        DB::table('categories')->whereIn('id', ['hoteles', 'comidas_tipicas'])->update(['is_tourism' => true]);

        // Visitas al perfil y toques en WhatsApp, Llamar, Cómo llegar y reservas referidas
        Schema::create('contact_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('type', 20); // view | whatsapp | call | directions | referral
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_key', 64)->nullable();
            $table->string('referral_code', 20)->nullable()->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['business_id', 'type', 'created_at']);
        });

        // Patrocinadores de la portada, de una categoría y aliados institucionales
        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('tagline', 160)->nullable();
            $table->string('image')->nullable();
            $table->string('url')->nullable();
            $table->string('placement', 20); // home | category | ally
            $table->string('category_id', 50)->nullable();
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('monthly_amount')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Clasificados y empleos publicados por personas y negocios
        Schema::create('classifieds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind', 20); // classified | job
            $table->string('category', 40);
            $table->string('title', 120);
            $table->text('description');
            $table->unsignedInteger('price')->nullable();
            $table->string('salary', 80)->nullable();
            $table->string('phone', 30);
            $table->string('image')->nullable();
            $table->timestamp('featured_until')->nullable();
            $table->timestamp('expires_at');
            $table->string('status', 20)->default('active'); // active | removed
            $table->timestamps();

            $table->index(['kind', 'status', 'expires_at']);
        });

        // Fiestas, ferias y eventos del municipio
        Schema::create('community_events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->string('place', 150)->nullable();
            $table->string('image')->nullable();
            $table->string('sponsor_name', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_events');
        Schema::dropIfExists('classifieds');
        Schema::dropIfExists('sponsors');
        Schema::dropIfExists('contact_events');
        Schema::dropIfExists('wallet_transactions');

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_tourism');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['featured_until', 'seal_status']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('balance');
        });
    }
};
