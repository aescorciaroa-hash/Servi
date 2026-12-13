@props(['data', 'compact' => false])

{{-- Comprobante de pedido en formato de tirilla térmica (NO es factura electrónica DIAN). "data" es la variable Alpine con los datos del pedido --}}
<div
    x-data="facturaCard({{ $data }})"
    class="w-full max-w-[280px] mx-auto animate-in zoom-in-95 {{ $compact ? 'scale-90 origin-top mb-[-10%]' : 'my-2' }}"
>

    {{-- Container for the receipt - Thermal Paper Look --}}
    <div
        x-ref="factura"
        class="bg-[#fdfdfd] text-gray-800 p-5 shadow-sm relative font-mono text-[10px] leading-tight"
        style="box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06), inset 0 0 20px rgba(0,0,0,0.02); border-top: 2px dashed #d1d5db; border-bottom: 2px dashed #d1d5db"
    >
        {{-- Top Header --}}
        <div class="text-center mb-3">
            <div class="flex flex-col items-center justify-center mb-2">
                <img loading="lazy" decoding="async" src="/uploads/servigo-icon.png" alt="SERVI-GO" class="h-8 object-contain opacity-90 grayscale" />
                <p class="text-[7px] font-bold tracking-widest mt-0.5">DIRECTORIO LOCAL</p>
            </div>
            <h2 class="font-bold text-sm uppercase mb-1" x-text="f.businessName"></h2>
            <p x-show="f.businessNit" x-text="`NIT: ${f.businessNit}`"></p>
            <p x-show="f.businessPhone" x-text="`TEL: ${f.businessPhone}`"></p>
            <p>Yaguará, Huila</p>
            <p class="mt-2 font-bold uppercase tracking-wider">Comprobante de Pedido</p>
            <p class="mt-2 text-gray-400">--------------------------------</p>
        </div>

        {{-- Receipt Info --}}
        <div class="mb-3 space-y-0.5">
            <div class="flex justify-between">
                <span x-text="`FECHA: ${f.date}`"></span>
                <span x-text="f.time"></span>
            </div>
            <div class="flex justify-between">
                <span>PEDIDO:</span>
                <span x-text="f.orderId"></span>
            </div>
            <div class="flex justify-between mt-1">
                <span>CLIENTE:</span>
                <span class="truncate max-w-[130px] text-right" x-text="f.customerName"></span>
            </div>
            <div class="flex justify-between">
                <span>TEL:</span>
                <span x-text="f.customerPhone"></span>
            </div>
            <div x-show="f.deliveryMode === 'delivery'" class="flex justify-between mt-1 pt-1 border-t border-dashed border-gray-300">
                <span>DIR:</span>
                <span class="truncate max-w-[140px] text-right" x-text="f.customerAddress"></span>
            </div>
            <p class="text-center mt-2 text-gray-400">--------------------------------</p>
        </div>

        {{-- Items Table --}}
        <div class="mb-3">
            <div class="flex justify-between font-bold mb-1">
                <span class="w-6">CANT</span>
                <span class="flex-1">DESCRIPCION</span>
                <span class="w-16 text-right">TOTAL</span>
            </div>
            <div class="border-b border-dashed border-gray-400 mb-1.5"></div>

            <template x-for="(it, idx) in f.items" :key="idx">
                <div class="flex justify-between items-start mb-2">
                    <span class="w-6" x-text="it.quantity || 1"></span>
                    <div class="flex-1 pr-2">
                        <span class="block break-words leading-tight" x-text="it.name"></span>
                        <span class="text-[8px] text-gray-500" x-text="`$${money(it.price)} c/u`"></span>
                    </div>
                    <span class="w-16 text-right" x-text="`$${money(it.price * (it.quantity || 1))}`"></span>
                </div>
            </template>
            <div class="border-b border-dashed border-gray-400 mt-2 mb-2"></div>
        </div>

        {{-- Totals block --}}
        <div class="mb-4 space-y-0.5">
            <div class="flex justify-between">
                <span>SUBTOTAL:</span>
                <span x-text="`$${money(f.subtotal)}`"></span>
            </div>
            <div x-show="f.discountPercentage && f.discountAmount > 0" class="flex justify-between">
                <span x-text="`DSCTO (${f.discountPercentage}%):`"></span>
                <span x-text="`-$${money(f.discountAmount)}`"></span>
            </div>
            <div x-show="f.deliveryFee > 0" class="flex justify-between">
                <span>DOMICILIO:</span>
                <span x-text="`$${money(f.deliveryFee)}`"></span>
            </div>
            <div class="flex justify-between text-[13px] font-bold mt-2 pt-1 border-t border-dashed border-gray-400">
                <span>TOTAL:</span>
                <span x-text="`$${money(f.total)}`"></span>
            </div>
        </div>

        <div class="text-center mb-3">
            <p class="text-gray-400 mb-1">--------------------------------</p>
            <p x-text="`PAGO: ${(f.paymentMethod || '').toUpperCase()}`"></p>
            <p x-text="`ESTADO: ${(f.paymentStatusLabel || 'Pendiente').toUpperCase()}`"></p>
            <p x-text="`TIPO: ${f.deliveryMode === 'delivery' ? 'DOMICILIO' : 'RECOGER'}`"></p>
            <p class="mt-1 mb-2 text-gray-400">--------------------------------</p>
        </div>

        {{-- QR del pedido: el domiciliario lo escanea para confirmar la entrega --}}
        <div class="flex flex-col items-center">
            <canvas x-ref="qr" width="80" height="80"></canvas>
            <p class="text-[7px] mt-2 text-center text-gray-500">Este documento no es una factura electrónica de venta.</p>
            <p class="text-[9px] mt-3 font-bold text-center">¡GRACIAS POR SU COMPRA!</p>
        </div>
    </div>

    {{-- Action Buttons --}}
    <div class="mt-3 flex gap-2 font-sans relative z-10 text-xs px-2">
        <button
            type="button"
            @click="downloadPdf()"
            class="flex-1 py-1.5 px-2 rounded-md bg-raised hover:bg-field border border-white/10 text-white font-bold transition-colors flex items-center justify-center gap-1.5 shadow"
        >
            <x-lucide-download class="w-3.5 h-3.5" />
            <span x-text="isDownloading ? '...' : 'PDF'"></span>
        </button>

        <button
            type="button"
            @click="copyOrderCode()"
            class="py-1.5 px-2 rounded-md bg-raised hover:bg-field border border-white/10 text-white font-bold transition-colors flex items-center justify-center gap-1 shadow"
        >
            <x-lucide-check class="w-3.5 h-3.5 text-green-400" x-show="copiedCode" />
            <x-lucide-copy class="w-3.5 h-3.5" x-show="!copiedCode" />
            N° Pedido
        </button>

        <button
            x-show="f.voucher"
            type="button"
            @click="$dispatch('view-image', f.voucher)"
            class="py-1.5 px-2 rounded-md bg-[#ff6b00] hover:bg-[#ff4500] text-white font-bold transition-colors flex items-center justify-center gap-1 shadow"
        >
            <x-lucide-eye class="w-3.5 h-3.5" /> Comprobante
        </button>
    </div>

</div>
