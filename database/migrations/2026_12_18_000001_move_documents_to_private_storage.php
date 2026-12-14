<?php

use App\Support\SafeUpload;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Seguridad: las cédulas, el RUT y los comprobantes de pago estaban en public/uploads
 * (cualquiera con el enlace podía abrirlos). Se mueven a la carpeta privada que solo
 * ve el administrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('businesses')) {
            foreach (DB::table('businesses')->whereNotNull('id_front_url')->orWhereNotNull('rut_doc_url')->get() as $business) {
                $front = $this->move($business->id_front_url);
                $rut = $this->move($business->rut_doc_url);
                $kyc = json_decode((string) $business->kyc_documents, true);
                if (is_array($kyc)) {
                    $kyc = array_map(fn ($url) => is_string($url) ? $this->move($url) : $url, $kyc);
                }

                DB::table('businesses')->where('id', $business->id)->update([
                    'id_front_url' => $front,
                    'rut_doc_url' => $rut,
                    'kyc_documents' => is_array($kyc) ? json_encode($kyc) : $business->kyc_documents,
                ]);
            }
        }

        if (Schema::hasTable('wallet_transactions')) {
            foreach (DB::table('wallet_transactions')->where('voucher', 'like', '/uploads/%')->get(['id', 'voucher']) as $row) {
                DB::table('wallet_transactions')->where('id', $row->id)->update(['voucher' => $this->move($row->voucher)]);
            }
        }
    }

    /**
     * Mueve un archivo de public/uploads a la carpeta privada y devuelve su nueva dirección.
     */
    private function move(?string $url): ?string
    {
        if (! $url || ! preg_match('#^/uploads/([A-Za-z0-9_\-]+\.(jpe?g|png|webp|gif|pdf))$#i', $url, $m)) {
            return $url;
        }

        $source = public_path('uploads/'.$m[1]);
        if (! is_file($source)) {
            return $url;
        }

        Storage::disk('local')->put(SafeUpload::PRIVATE_DIR.'/'.$m[1], file_get_contents($source));
        @unlink($source);

        return '/admin/archivos/'.$m[1];
    }

    public function down(): void
    {
        //
    }
};
