@props(['items' => [], 'open' => 'isInboxOpen'])

{{-- Bandeja de entrada del proveedor: mensajes y pedidos recibidos. "open" es la variable Alpine que lo muestra --}}
<div x-show="{{ $open }}" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-in fade-in">
    <div class="bg-surface w-full max-w-md rounded-3xl border border-white/10 shadow-2xl relative overflow-hidden flex flex-col max-h-[80vh]">

        {{-- Header --}}
        <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between bg-surface">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#00c853]/20 text-[#00c853] flex items-center justify-center">
                    <x-lucide-message-square class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white leading-tight">Bandeja de Entrada</h2>
                    <p class="text-xs text-gray-400">Mensajes y Pedidos Recibidos</p>
                </div>
            </div>
            <button
                @click="{{ $open }} = false"
                class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 text-gray-400 hover:text-white flex items-center justify-center transition-colors"
            >
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        {{-- List --}}
        <div class="overflow-y-auto flex-1 p-2">
            @forelse ($items as $item)
                <div
                    class="p-4 mx-2 my-2 rounded-2xl flex items-start gap-4 cursor-pointer transition-all border {{ $item['unread'] ? 'bg-white/5 border-white/10 hover:bg-white/10' : 'bg-transparent border-transparent hover:bg-white/5' }}"
                    @click="$store.chat.open({ id: @js('chat-'.$loop->index), name: @js($item['customer']), avatar: @js($item['avatar']), initialMessage: @js($item['preview']) }); {{ $open }} = false"
                >
                    <div class="relative shrink-0">
                        <img loading="lazy" decoding="async" src="{{ $item['avatar'] }}" alt="{{ $item['customer'] }}" class="w-12 h-12 rounded-full object-cover bg-gray-800" />
                        @if ($item['type'] === 'order')
                            <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-[#ff6b00] rounded-full border-2 border-surface flex items-center justify-center text-white">
                                <x-lucide-shopping-bag class="w-2.5 h-2.5" />
                            </div>
                        @else
                            <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-blue-500 rounded-full border-2 border-surface flex items-center justify-center text-white">
                                <x-lucide-message-square class="w-2.5 h-2.5" />
                            </div>
                        @endif
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-start mb-0.5">
                            <span class="font-bold text-sm truncate {{ $item['unread'] ? 'text-white' : 'text-gray-300' }}">
                                {{ $item['customer'] }}
                            </span>
                            <span class="text-[10px] text-gray-500 whitespace-nowrap ml-2">
                                {{ $item['time'] }}
                            </span>
                        </div>
                        <p class="text-xs truncate {{ $item['unread'] ? 'text-gray-300 font-medium' : 'text-gray-500' }}">
                            {{ $item['preview'] }}
                        </p>
                        @if (! empty($item['payment']))
                            {{-- Estado del pago del pedido; las transferencias se verifican con el comprobante --}}
                            <div x-data="orderPaymentReview(@js($item['payment']))" @click.stop class="mt-2 cursor-default">
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                    <span class="text-white">{{ $item['amount'] }}</span>
                                    <span class="text-gray-500">·</span>
                                    <span class="text-gray-400" x-text="method"></span>
                                    <span
                                        class="px-2 py-0.5 rounded-full"
                                        :class="{
                                            'bg-[#00c853]/15 text-[#00c853]': status === 'paid',
                                            'bg-amber-500/15 text-amber-500': status === 'verifying' || status === 'pending',
                                            'bg-red-500/15 text-red-500': status === 'rejected',
                                        }"
                                        x-text="label"
                                    ></span>
                                </div>

                                <div x-show="status === 'verifying'" class="mt-2 flex flex-wrap gap-2">
                                    <a
                                        x-show="voucher"
                                        :href="voucher"
                                        target="_blank"
                                        rel="noopener"
                                        class="px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-[11px] font-bold text-gray-300 hover:text-white flex items-center gap-1"
                                    >
                                        <x-lucide-eye class="w-3 h-3" /> Ver comprobante
                                    </a>
                                    <button
                                        type="button"
                                        @click="review('paid')"
                                        :disabled="isSaving"
                                        class="token px-3 py-1.5 rounded-lg bg-[#00c853] text-white text-[11px] font-bold hover:bg-[#00a844] disabled:opacity-60 flex items-center gap-1"
                                    >
                                        <x-lucide-check class="w-3 h-3" /> Confirmar pago
                                    </button>
                                    <button
                                        type="button"
                                        @click="review('rejected')"
                                        :disabled="isSaving"
                                        class="px-3 py-1.5 rounded-lg border border-red-500/40 text-red-500 text-[11px] font-bold hover:bg-red-500/10 disabled:opacity-60"
                                    >
                                        Rechazar
                                    </button>
                                </div>
                                <p x-show="feedback" x-cloak class="mt-1.5 text-[11px] text-gray-400" x-text="feedback"></p>
                            </div>
                        @elseif ($item['amount'])
                            <div class="mt-1.5 flex items-center gap-1 text-[11px] font-bold text-[#00c853]">
                                <x-lucide-check-circle-2 class="w-3 h-3" /> Trato cerrado: {{ $item['amount'] }}
                            </div>
                        @endif
                    </div>

                    <div class="shrink-0 self-center text-gray-600">
                        <x-lucide-chevron-right class="w-4 h-4" />
                    </div>
                </div>
            @empty
                <p class="text-center text-gray-500 text-sm py-10">Aún no tienes mensajes ni pedidos.</p>
            @endforelse
        </div>

    </div>
</div>
