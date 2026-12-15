<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Los pagos de la pasarela ya no muestran "(prueba)" al usuario: se limpia de los movimientos
 * existentes. El admin sigue distinguiéndolos por el método (sim_*).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('wallet_transactions')
            ->where('description', 'like', '% (prueba)')
            ->orderBy('id')
            ->each(function ($row) {
                DB::table('wallet_transactions')->where('id', $row->id)
                    ->update(['description' => substr($row->description, 0, -strlen(' (prueba)'))]);
            });

        DB::table('wallet_transactions')->where('transaction_id', 'like', 'SIM-%')->orderBy('id')->each(function ($row) {
            DB::table('wallet_transactions')->where('id', $row->id)
                ->update(['transaction_id' => random_int(10000, 99999).'-'.strtotime((string) $row->created_at).'-'.$row->id]);
        });
    }

    public function down(): void
    {
        //
    }
};
