<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Aparecer en el directorio es gratis y al instante: los negocios que quedaron
 * esperando aprobación se publican. Los rechazados (ocultos) no se tocan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('businesses')
            ->whereIn('verification_status', ['pending', 'on_hold'])
            ->update(['verification_status' => 'approved', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // No se puede saber cuáles estaban pendientes; no se revierte.
    }
};
