<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estados de pago verificables:
 * - Pedidos: pending (contra entrega), verifying (comprobante por revisar), paid, rejected.
 * - Cotizaciones del chat: guardan la transacción de Wompi que las pagó.
 * - Pautas: guardan el comprobante de Nequi/Daviplata hasta que el administrador lo revise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('pending')->change();
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->string('deal_status', 20)->nullable()->change();
            $table->string('payment_transaction_id', 100)->nullable()->unique()->after('deal_status');
        });

        Schema::table('promotions', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->change();
            $table->string('payment_voucher', 255)->nullable()->after('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn('payment_voucher');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropUnique(['payment_transaction_id']);
            $table->dropColumn('payment_transaction_id');
        });
    }
};
