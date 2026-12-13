<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Servi-Go deja de vender dentro de la plataforma: pasa a ser un directorio.
 *
 * Se eliminan los pedidos, sus productos, los tratos con comisión, las alertas de
 * "evasión de comisión", las cotizaciones pagadas del chat y el rol de domiciliario
 * (sus cuentas pasan a ser de cliente).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('deals');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('flagged_chats');

        // Cotizaciones con pago dentro del chat
        DB::table('messages')->where('type', 'deal')->delete();

        if (Schema::hasColumn('messages', 'payment_transaction_id')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropUnique(['payment_transaction_id']);
            });
        }

        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter(
                ['amount', 'deal_status', 'payment_transaction_id'],
                fn ($column) => Schema::hasColumn('messages', $column),
            )));
        });

        // Domiciliarios: sus cuentas quedan como clientes y el rol desaparece
        $clientRole = DB::table('roles')->where('nombre', 'client')->value('id');
        $deliveryRole = DB::table('roles')->where('nombre', 'delivery')->value('id');

        if ($clientRole && $deliveryRole) {
            DB::table('users')->where('role_id', $deliveryRole)->update(['role_id' => $clientRole]);
            DB::table('roles')->where('id', $deliveryRole)->delete();
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter(
                ['vehicle', 'plate'],
                fn ($column) => Schema::hasColumn('users', $column),
            )));
        });

        // Ajustes de la comisión y de la vigilancia de chats
        DB::table('settings')->whereIn('key', ['commission_percentage', 'moderation_notifications'])->delete();
    }

    public function down(): void
    {
        // La información de ventas eliminada no se puede recuperar.
    }
};
