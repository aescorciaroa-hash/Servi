@php
    // Negocio por defecto del asistente (el primero del directorio) y promociones activas
    $defaultBusiness = \App\Models\Business::approved()->with(['category', 'products'])->orderBy('id')->first();
    $defaultChat = $defaultBusiness ? (new \App\Http\Resources\BusinessResource($defaultBusiness))->resolve() : ['id' => '0', 'name' => 'Servi-Go', 'products' => []];
    $activePromotions = \App\Models\Promotion::active()->get()->map->toCard()->values();
    $chatDeliveryFee = \App\Http\Controllers\OrderController::deliveryFee();
@endphp

<div x-data="chatBubble({ defaultChat: @js($defaultChat), promotions: @js($activePromotions), deliveryFee: {{ $chatDeliveryFee }}, distanceKm: {{ \App\Http\Controllers\OrderController::DELIVERY_DISTANCE_KM }} })" x-on:view-image.window="viewingImage = $event.detail">
    <template x-if="!(isDismissed && !$store.chat.activeChat)">
        <div class="contents">

            {{-- Floating Button (Minimized State) --}}
            <button
                x-show="!isOpen && role !== 'provider'"
                @click="isOpen = !isOpen"
                class="fixed bottom-6 right-6 w-14 h-14 bg-gradient-to-tr from-[#ff6b00] to-[#ff4500] rounded-2xl shadow-2xl shadow-[#ff6b00]/35 flex items-center justify-center text-white hover:scale-105 transition-all z-50 group border border-white/20"
                :title="`Chatbot Vendedor - ${currentChat.name}`"
            >
                <x-lucide-bot class="w-6 h-6 text-white group-hover:scale-110 transition-transform" />
                <span class="absolute -top-1 -right-1 w-4 h-4 bg-green-500 rounded-full border-2 border-surface flex items-center justify-center">
                    <span class="w-1.5 h-1.5 bg-white keep-colors rounded-full animate-ping"></span>
                </span>
            </button>

            {{-- Chat Window --}}
            <div x-show="isOpen" x-cloak class="fixed bottom-6 right-6 w-full max-w-[410px] h-[610px] max-h-[85vh] bg-surface rounded-3xl shadow-2xl border border-white/10 flex flex-col overflow-hidden z-50 animate-in slide-in-from-bottom-5 duration-300">

                {{-- Header --}}
                <div class="p-4 border-b border-white/10 bg-raised flex justify-between items-center z-10">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-[#ff6b00] to-[#ff4500] flex items-center justify-center text-white font-extrabold shadow-md shadow-[#ff6b00]/25 border border-white/15 overflow-hidden flex-shrink-0">
                            <img loading="lazy" decoding="async" x-show="currentChat.avatar" :src="currentChat.avatar" alt="Avatar" class="w-full h-full object-cover" />
                            <x-lucide-bot class="w-5 h-5 text-white" x-show="!currentChat.avatar" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center space-x-1.5">
                                <h3 class="font-extrabold text-white leading-tight text-sm truncate max-w-[170px]" x-text="role === 'provider' ? 'Cliente Anónimo' : currentChat.name"></h3>
                                <span class="text-[10px] text-green-400 bg-green-500/10 px-2 py-0.2 rounded-full border border-green-500/20 font-bold flex-shrink-0">
                                    Cierre IA
                                </span>
                            </div>
                            <p :class="isBusinessOpen ? 'text-green-400' : 'text-red-400'" class="text-[10px] font-bold flex items-center gap-1.5 mt-0.5">
                                <span :class="isBusinessOpen ? 'bg-green-400 animate-pulse' : 'bg-red-500'" class="w-1.5 h-1.5 rounded-full"></span>
                                <span x-text="isCalling ? 'Llamada en curso...' : (isBusinessOpen ? 'Vendedor IA 24/7 Activo' : 'No disponible hoy / Cerrado')"></span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-1">
                        <button
                            x-show="!isCalling"
                            @click="isCalling = true"
                            class="p-2 text-gray-400 hover:text-white rounded-full hover:bg-white/10 transition-colors"
                            title="Llamada de voz"
                        >
                            <x-lucide-phone-call class="w-4 h-4" />
                        </button>
                        <button
                            @click="isOpen = !isOpen"
                            class="p-2 text-gray-400 hover:text-white rounded-full hover:bg-white/10 transition-colors"
                            title="Minimizar"
                        >
                            <x-lucide-minus class="w-4 h-4" />
                        </button>
                        <button
                            @click="closeChat()"
                            class="p-2 text-gray-400 hover:text-red-400 rounded-full hover:bg-white/10 transition-colors"
                            title="Cerrar Chat"
                        >
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                {{-- Unavailable Business Notice inside chat --}}
                <div x-show="!isBusinessOpen" class="px-3.5 py-2 bg-red-500/15 border-b border-red-500/30 flex items-center space-x-2 text-[11px] text-red-300 animate-in fade-in">
                    <x-lucide-alert-triangle class="w-4 h-4 text-red-400 flex-shrink-0" />
                    <span class="truncate" x-text="businessNote || 'Negocio cerrado hoy. Pedidos en pausa.'"></span>
                </div>

                {{-- Call Overlay --}}
                <div x-show="isCalling" class="absolute inset-0 bg-surface/95 backdrop-blur-md z-20 flex flex-col items-center justify-center animate-in fade-in p-6 text-center">
                    <div class="w-20 h-20 rounded-3xl bg-gradient-to-br from-[#ff6b00] to-[#ff4500] p-1 mb-5 animate-pulse shadow-2xl shadow-[#ff6b00]/30 flex items-center justify-center">
                        <x-lucide-store class="w-10 h-10 text-white" />
                    </div>
                    <h2 class="text-xl font-bold text-white mb-1" x-text="role === 'provider' ? 'Cliente Anónimo' : currentChat.name"></h2>
                    <p class="text-xs text-gray-400 mb-8">Llamada de voz Servi-Go en vivo...</p>

                    <button
                        @click="endCall()"
                        class="w-14 h-14 bg-red-500 hover:bg-red-600 rounded-full flex items-center justify-center text-white transition-all shadow-xl shadow-red-500/30"
                        title="Colgar"
                    >
                        <x-lucide-phone-call class="w-6 h-6 rotate-[135deg]" />
                    </button>
                </div>

                {{-- Category Filter Pills Bar --}}
                <div x-show="productCategories.length > 2" class="px-3.5 py-2 bg-surface border-b border-white/10 flex items-center space-x-1.5 overflow-x-auto scrollbar-none">
                    <span class="text-[10px] text-gray-400 font-extrabold uppercase flex-shrink-0 flex items-center gap-1 mr-1">
                        <x-lucide-layers class="w-3 h-3 text-[#ff6b00]" /> Categorías:
                    </span>
                    <template x-for="(cat, cIdx) in productCategories" :key="cIdx">
                        <button
                            type="button"
                            @click="filterByCategory(cat)"
                            :class="selectedProductCategory === cat
                                ? 'bg-gradient-to-r from-[#ff6b00] to-[#ff4500] text-white shadow-md shadow-[#ff6b00]/25'
                                : 'bg-raised text-gray-400 hover:text-white border border-white/5'"
                            class="text-[11px] font-bold px-3 py-1 rounded-xl whitespace-nowrap transition-all flex-shrink-0"
                            x-text="cat"
                        ></button>
                    </template>
                </div>

                {{-- Quick Sales Action Chips --}}
                <div class="px-3.5 py-2 bg-surface border-b border-white/10">
                    <div class="flex gap-1.5 overflow-x-auto scrollbar-none pb-0.5">
                        <template x-for="(chip, idx) in quickChips" :key="idx">
                            <button
                                type="button"
                                @click="sendChip(chip)"
                                class="text-[11px] whitespace-nowrap px-3 py-1.5 rounded-xl bg-raised hover:bg-[#ff6b00]/15 hover:border-[#ff6b00]/40 text-gray-300 hover:text-[#ff6b00] border border-white/5 transition-all font-semibold flex-shrink-0 shadow-sm"
                                x-text="chip.label"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- Messages Container --}}
                <div x-ref="messages" class="flex-1 overflow-y-auto p-4 space-y-3.5 bg-surface">
                    <template x-for="msg in messages" :key="msg.id">
                        <div :class="isMine(msg) ? 'justify-end' : 'justify-start'" class="flex">

                            {{-- 1. In-Chat Checkout Flow --}}
                            <template x-if="msg.inChatCheckout">
                                <div class="w-full bg-surface border border-[#ff6b00]/40 p-4 rounded-2xl shadow-2xl space-y-3.5 text-xs animate-in zoom-in-95">

                                    {{-- Header del Cierre de Compra --}}
                                    <div class="flex items-center justify-between pb-2.5 border-b border-white/10">
                                        <div class="flex items-center space-x-2">
                                            <div class="w-7 h-7 rounded-lg bg-[#ff6b00]/20 flex items-center justify-center text-[#ff6b00]">
                                                <x-lucide-shopping-bag class="w-4 h-4" />
                                            </div>
                                            <div>
                                                <span class="font-extrabold text-white text-xs block">Cierre de Compra Directo</span>
                                                <span class="text-[10px] text-gray-400" x-text="currentChat.name"></span>
                                            </div>
                                        </div>
                                        <span class="bg-[#ff6b00] text-white font-bold px-2 py-0.5 rounded-full text-[10px]">
                                            En Vivo
                                        </span>
                                    </div>
                                    <div class="space-y-1.5 bg-surface p-2.5 rounded-xl border border-white/5">
                                        <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block">Productos:</span>
                                        <template x-for="(item, idx) in msg.inChatCheckout.items" :key="idx">
                                            <div class="flex justify-between items-center text-xs">
                                                <span class="text-gray-200 truncate pr-2 font-medium">
                                                    <strong class="text-[#ff6b00]" x-text="`${item.quantity || 1}x`"></strong> <span x-text="item.name"></span>
                                                </span>
                                                <span class="font-bold text-white whitespace-nowrap" x-text="`$${money(item.price * (item.quantity || 1))}`"></span>
                                            </div>
                                        </template>
                                        <div class="pt-2 border-t border-white/10 space-y-1">
                                            <div x-show="msg.inChatCheckout.discountPercentage && msg.inChatCheckout.discountAmount > 0" class="flex justify-between items-center text-[11px] text-[#ff6b00]">
                                                <span x-text="`Descuento Aplicado (-${msg.inChatCheckout.discountPercentage}%):`"></span>
                                                <span x-text="`-$${money(msg.inChatCheckout.discountAmount)}`"></span>
                                            </div>
                                            <div x-show="msg.inChatCheckout.deliveryOption === 'delivery'" class="flex justify-between items-center text-[11px] text-gray-300">
                                                <span class="flex items-center gap-1">
                                                    <x-lucide-bike class="w-3 h-3 text-[#ff6b00]" /> <span x-text="`Domicilio (${distanceKm} km):`"></span>
                                                </span>
                                                <span class="text-[#ff6b00] font-bold" x-text="`+$${money(msg.inChatCheckout.deliveryFee || 0)}`"></span>
                                            </div>
                                            <div x-show="msg.inChatCheckout.deliveryOption === 'pickup'" class="flex justify-between items-center text-[11px] text-green-300">
                                                <span class="flex items-center gap-1">
                                                    <x-lucide-store class="w-3 h-3 text-green-400" /> Recoger en Tienda:
                                                </span>
                                                <span class="text-green-400 font-bold">Gratis</span>
                                            </div>
                                            <div class="flex justify-between items-center">
                                                <span class="font-bold text-gray-300">Total a Pagar:</span>
                                                <span class="text-sm font-black text-[#ff6b00]" x-text="`$${money(msg.inChatCheckout.total)} COP`"></span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Toggle Domicilio vs Recoger en Tienda --}}
                                    <div>
                                        <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-1.5 flex items-center gap-1">
                                            <x-lucide-bike class="w-3 h-3 text-[#ff6b00]" /> Tipo de Entrega:
                                        </span>
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <button
                                                type="button"
                                                @click="toggleDeliveryOption(msg, 'pickup')"
                                                :class="msg.inChatCheckout.deliveryOption === 'pickup' ? 'bg-[#ff6b00]/15 border-[#ff6b00] ring-1 ring-[#ff6b00]/30' : 'bg-surface border-white/5 hover:bg-white/5'"
                                                class="p-2 rounded-xl border text-left transition-all"
                                            >
                                                <div class="flex items-center gap-1.5 mb-0.5">
                                                    <x-lucide-store class="w-3.5 h-3.5" x-bind:class="msg.inChatCheckout.deliveryOption === 'pickup' ? 'text-[#ff6b00]' : 'text-gray-500'" />
                                                    <span :class="msg.inChatCheckout.deliveryOption === 'pickup' ? 'text-[#ff6b00]' : 'text-gray-400'" class="text-[11px] font-bold">Recoger en Tienda</span>
                                                </div>
                                                <span :class="msg.inChatCheckout.deliveryOption === 'pickup' ? 'text-green-400' : 'text-gray-500'" class="text-[9px] font-bold block">Gratis — $0</span>
                                            </button>
                                            <button
                                                type="button"
                                                @click="toggleDeliveryOption(msg, 'delivery')"
                                                :class="msg.inChatCheckout.deliveryOption === 'delivery' ? 'bg-[#ff6b00]/15 border-[#ff6b00] ring-1 ring-[#ff6b00]/30' : 'bg-surface border-white/5 hover:bg-white/5'"
                                                class="p-2 rounded-xl border text-left transition-all"
                                            >
                                                <div class="flex items-center gap-1.5 mb-0.5">
                                                    <x-lucide-bike class="w-3.5 h-3.5" x-bind:class="msg.inChatCheckout.deliveryOption === 'delivery' ? 'text-[#ff6b00]' : 'text-gray-500'" />
                                                    <span :class="msg.inChatCheckout.deliveryOption === 'delivery' ? 'text-[#ff6b00]' : 'text-gray-400'" class="text-[11px] font-bold">Domicilio</span>
                                                </div>
                                                <span :class="msg.inChatCheckout.deliveryOption === 'delivery' ? 'text-[#ff6b00]' : 'text-gray-500'" class="text-[9px] font-bold block" x-text="`+$${money(deliveryFeeCalc)}`"></span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Datos de Entrega Automáticos --}}
                                    <div x-show="msg.inChatCheckout.deliveryOption === 'delivery'" class="bg-surface p-2.5 rounded-xl border border-white/5 space-y-1">
                                        <div class="flex justify-between items-center">
                                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Dirección de Domicilio:</span>
                                            <span class="text-[9px] text-[#ff6b00] bg-[#ff6b00]/10 px-1.5 py-0.2 rounded font-bold flex items-center gap-0.5">
                                                <x-lucide-bike class="w-2.5 h-2.5" /> Domicilio
                                            </span>
                                        </div>
                                        <div class="flex justify-between items-center text-gray-300">
                                            <span class="font-bold text-white" x-text="customerName"></span>
                                            <span class="font-mono text-[#ff6b00]" x-text="customerPhone"></span>
                                        </div>
                                        <div class="flex items-center text-gray-400 text-[11px] gap-1 truncate pt-0.5">
                                            <x-lucide-map-pin class="w-3 h-3 text-[#ff6b00] flex-shrink-0" />
                                            <span class="truncate" x-text="customerAddress"></span>
                                        </div>
                                    </div>
                                    <div x-show="msg.inChatCheckout.deliveryOption !== 'delivery'" class="bg-surface p-2.5 rounded-xl border border-green-500/20 space-y-1">
                                        <div class="flex justify-between items-center">
                                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Recogida en Tienda:</span>
                                            <span class="text-[9px] text-green-400 bg-green-500/10 px-1.5 py-0.2 rounded font-bold flex items-center gap-0.5">
                                                <x-lucide-store class="w-2.5 h-2.5" /> Gratis
                                            </span>
                                        </div>
                                        <div class="flex items-center text-green-300 text-[11px] gap-1 pt-0.5">
                                            <x-lucide-store class="w-3 h-3 text-green-400 flex-shrink-0" />
                                            <span>Recoge tu pedido en <strong class="text-white" x-text="currentChat.name"></strong></span>
                                        </div>
                                        <div class="flex justify-between items-center text-gray-300 text-[11px]">
                                            <span class="font-bold text-white" x-text="customerName"></span>
                                            <span class="font-mono text-[#ff6b00]" x-text="customerPhone"></span>
                                        </div>
                                    </div>

                                    {{-- Selección de Método de Pago --}}
                                    <div>
                                        <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-1.5">
                                            Selecciona Método de Pago:
                                        </span>
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <template x-for="key in ['nequi', 'daviplata', 'bancos', 'efectivo']" :key="key">
                                                <button
                                                    type="button"
                                                    @click="msg.inChatCheckout.selectedPayment = key"
                                                    :class="msg.inChatCheckout.selectedPayment === key
                                                        ? 'bg-[#ff6b00]/20 border-[#ff6b00] text-[#ff6b00]'
                                                        : 'bg-surface text-gray-400 border-white/5 hover:bg-white/5'"
                                                    class="p-2 rounded-xl border text-[11px] font-bold text-left transition-all flex items-center justify-between"
                                                >
                                                    <span x-text="paymentInfo[key].name"></span>
                                                    <x-lucide-check class="w-3 h-3" x-show="msg.inChatCheckout.selectedPayment === key" />
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Cuenta Oficial para Pago --}}
                                    <div class="bg-surface p-2.5 rounded-xl border border-white/5 flex items-center justify-between">
                                        <div>
                                            <span class="text-[10px] text-gray-400 block" x-text="`${paymentInfo[msg.inChatCheckout.selectedPayment].type}:`"></span>
                                            <span class="text-xs font-mono font-bold text-white" x-text="paymentInfo[msg.inChatCheckout.selectedPayment].number"></span>
                                        </div>
                                        <button
                                            x-show="msg.inChatCheckout.selectedPayment !== 'efectivo'"
                                            type="button"
                                            @click="copyAccount(paymentInfo[msg.inChatCheckout.selectedPayment].number)"
                                            class="px-2.5 py-1 bg-[#ff6b00]/15 hover:bg-[#ff6b00]/25 text-[#ff6b00] rounded-lg text-[10px] font-bold transition-colors flex items-center gap-1"
                                        >
                                            <x-lucide-check class="w-3 h-3 text-green-400" x-show="copiedAccount" />
                                            <x-lucide-copy class="w-3 h-3" x-show="!copiedAccount" />
                                            <span x-text="copiedAccount ? 'Copiado' : 'Copiar'"></span>
                                        </button>
                                    </div>

                                    {{-- Comprobante de la transferencia (obligatorio) --}}
                                    <div x-show="msg.inChatCheckout.selectedPayment !== 'efectivo'">
                                        <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-1">
                                            Comprobante de Pago (obligatorio):
                                        </span>
                                        <label class="border border-dashed border-white/15 hover:border-[#ff6b00]/50 rounded-xl p-2 flex items-center justify-between cursor-pointer bg-surface transition-colors">
                                            <div class="flex items-center space-x-2 truncate">
                                                <template x-if="msg.inChatCheckout.voucher">
                                                    <span class="contents">
                                                        <img loading="lazy" decoding="async" :src="msg.inChatCheckout.voucher" alt="Baucher" class="w-7 h-7 rounded-lg object-cover border border-green-500 flex-shrink-0" />
                                                        <span class="text-[11px] font-bold text-green-400 truncate flex items-center">
                                                            <x-lucide-check-circle-2 class="w-3 h-3 mr-1" /> Baucher adjunto
                                                        </span>
                                                    </span>
                                                </template>
                                                <template x-if="!msg.inChatCheckout.voucher">
                                                    <span class="contents">
                                                        <x-lucide-camera class="w-4 h-4 text-[#ff6b00] flex-shrink-0" />
                                                        <span class="text-[11px] text-gray-300 truncate">Adjuntar foto o captura del pago</span>
                                                    </span>
                                                </template>
                                            </div>
                                            <span class="text-[10px] font-bold text-[#ff6b00] px-2 py-0.5 bg-[#ff6b00]/10 rounded-lg ml-1" x-text="msg.inChatCheckout.voucher ? 'Cambiar' : 'Subir'"></span>
                                            <input type="file" accept="image/*" class="hidden" @change="checkoutVoucher(msg, $event)" />
                                        </label>
                                    </div>

                                    {{-- BOTÓN FINAL PARA CERRAR LA COMPRA --}}
                                    <button
                                        type="button"
                                        @click="finalizePurchase(msg)"
                                        :disabled="isSubmitting"
                                        class="w-full bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 text-white font-black py-3 rounded-xl transition-all shadow-xl shadow-[#ff6b00]/25 text-xs flex items-center justify-center gap-2"
                                    >
                                        <x-lucide-check-circle-2 class="w-4 h-4" />
                                        <span x-text="msg.inChatCheckout.deliveryOption === 'delivery'
                                            ? `🛵 Confirmar con Domicilio ($${money(msg.inChatCheckout.total)} COP)`
                                            : `🏪 Confirmar Recogida en Tienda ($${money(msg.inChatCheckout.total)} COP)`"></span>
                                    </button>

                                </div>
                            </template>

                            {{-- 2. Comprobante del pedido --}}
                            <template x-if="!msg.inChatCheckout && msg.isClosedOrder">
                                <x-factura-card data="msg.closedOrderData" :compact="true" />
                            </template>

                            {{-- 3. Imagen / Baucher normal --}}
                            <template x-if="!msg.inChatCheckout && !msg.isClosedOrder && msg.isImage">
                                <div :class="isMine(msg) ? 'bg-gradient-to-r from-[#ff6b00] to-[#ff4500] text-white rounded-tr-xs' : 'bg-raised border border-white/10 text-gray-200 rounded-tl-xs'" class="max-w-[85%] p-2.5 rounded-2xl shadow-xl">
                                    <div
                                        @click="viewingImage = msg.imageUrl"
                                        class="cursor-pointer overflow-hidden rounded-xl border border-white/10 relative group bg-black/40"
                                    >
                                        <img loading="lazy" decoding="async" :src="msg.imageUrl" alt="Evidencia" class="w-full h-40 object-cover rounded-xl group-hover:scale-105 transition-transform" />
                                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity text-white text-xs font-bold gap-1">
                                            <x-lucide-eye class="w-4 h-4" /> Ampliar Baucher
                                        </div>
                                    </div>
                                    <p x-show="msg.caption" class="text-xs font-bold mt-1.5 px-1" x-text="msg.caption"></p>
                                    <span :class="isMine(msg) ? 'text-white/80 text-right' : 'text-gray-500'" class="text-[9px] block mt-1" x-text="msg.time"></span>
                                </div>
                            </template>

                            {{-- 4. Mensajes Regulares de Diálogo y Oferta del Bot --}}
                            <template x-if="!msg.inChatCheckout && !msg.isClosedOrder && !msg.isImage">
                                <div
                                    :class="isMine(msg)
                                        ? 'bg-gradient-to-r from-[#ff6b00] to-[#ff4500] text-white rounded-tr-xs shadow-lg shadow-[#ff6b00]/15'
                                        : 'bg-raised border border-white/10 text-gray-200 rounded-tl-xs'"
                                    class="max-w-[88%] p-3.5 rounded-2xl shadow-md"
                                >
                                    <div x-show="msg.isBot" class="flex items-center space-x-1.5 mb-1.5 text-[10px] text-[#ff6b00] font-bold uppercase tracking-wider bg-[#ff6b00]/10 px-2 py-0.5 rounded-md inline-flex border border-[#ff6b00]/20">
                                        <x-lucide-bot class="w-3.5 h-3.5 mr-1" />
                                        <span x-text="`Vendedor IA • ${currentChat.name}`"></span>
                                    </div>

                                    <div class="text-xs sm:text-sm leading-relaxed whitespace-pre-wrap" x-html="formatText(msg.text)"></div>

                                    {{-- Tarjetas de Producto para Venta Directa en el Chat --}}
                                    <div x-show="msg.products && msg.products.length > 0" class="space-y-2 mt-3 pt-2.5 border-t border-white/10">
                                        <span class="text-[10px] text-gray-400 uppercase font-extrabold tracking-wider block">
                                            Productos Disponibles para Ordenar:
                                        </span>
                                        <template x-for="prod in (msg.products || [])" :key="prod.id">
                                            <div class="bg-surface p-2.5 rounded-xl border border-white/10 flex items-center justify-between gap-2.5 hover:border-[#ff6b00]/40 transition-colors shadow-sm">
                                                <img loading="lazy" decoding="async"
                                                    :src="prod.image"
                                                    :alt="prod.name"
                                                    @click="viewingImage = prod.image"
                                                    title="Ver imagen completa"
                                                    x-on:error="$event.target.src = `https://picsum.photos/seed/${prod.id}/100/100`"
                                                    class="w-12 h-12 rounded-lg object-cover border border-white/10 flex-shrink-0 cursor-pointer hover:scale-105 transition-transform"
                                                />
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center space-x-1.5 mb-1">
                                                        <span x-show="prod.category" class="text-[9px] font-bold text-[#ff6b00] bg-[#ff6b00]/10 px-1.5 py-0.5 rounded border border-[#ff6b00]/20 inline-block" x-text="prod.category"></span>
                                                        <span x-show="!inStock(prod)" class="text-[9px] font-extrabold text-red-400 bg-red-500/15 px-1.5 py-0.5 rounded border border-red-500/30 inline-block">
                                                            Agotado
                                                        </span>
                                                    </div>
                                                    <span :class="inStock(prod) ? 'text-white' : 'text-gray-400 line-through'" class="font-bold text-xs block truncate" x-text="prod.name"></span>
                                                    <span class="text-xs font-black text-[#ff6b00] block">
                                                        <span x-text="`$${money(prod.price)}`"></span> <span class="text-[9px] font-normal text-gray-400" x-text="`/ ${prod.unit || 'unidad'}`"></span>
                                                    </span>
                                                    <span x-show="prod.description" class="text-[9px] text-gray-400 block truncate" x-text="prod.description"></span>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <button
                                                        x-show="inStock(prod) && isBusinessOpen"
                                                        type="button"
                                                        @click="addProduct(prod)"
                                                        class="px-3.5 py-2 bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-extrabold rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 shadow-md shadow-[#ff6b00]/25"
                                                        title="Añadir a mi orden"
                                                    >
                                                        <x-lucide-plus class="w-3.5 h-3.5" /> Añadir
                                                    </button>
                                                    <button
                                                        x-show="!(inStock(prod) && isBusinessOpen)"
                                                        disabled
                                                        class="px-3 py-1.5 bg-red-500/15 border border-red-500/25 text-red-400 font-extrabold rounded-xl text-[10px] cursor-not-allowed"
                                                        x-text="!isBusinessOpen ? 'Cerrado' : 'Agotado'"
                                                    ></button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <span :class="isMine(msg) ? 'text-white/80 text-right font-medium' : 'text-gray-500'" class="text-[9px] block mt-1.5" x-text="msg.time"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Barra de Resumen de Pedido y Cierre de Compra --}}
                <div x-show="$store.cart.items.length > 0" class="px-3.5 py-2.5 bg-surface border-t border-white/10 flex items-center justify-between">
                    <div
                        class="flex items-center space-x-2 min-w-0 cursor-pointer hover:bg-white/5 p-1 rounded-lg transition-colors"
                        @click="$store.cart.isOpen = true"
                        title="Ver carrito de compras"
                    >
                        <div class="w-7 h-7 rounded-lg bg-[#ff6b00]/20 flex items-center justify-center text-[#ff6b00] flex-shrink-0">
                            <x-lucide-shopping-cart class="w-3.5 h-3.5" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-white block leading-tight truncate" x-text="`${$store.cart.units} ${$store.cart.units === 1 ? 'producto' : 'productos'} en orden`"></span>
                            <span class="text-[11px] font-black text-[#ff6b00] font-mono block" x-text="`$${money($store.cart.subtotal)} COP`"></span>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="initiateCheckout($store.cart.items, true)"
                        class="bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 text-white font-black text-xs px-3.5 py-2 rounded-xl shadow-lg shadow-[#ff6b00]/25 flex items-center gap-1.5 transition-all flex-shrink-0"
                    >
                        <x-lucide-check-circle-2 class="w-3.5 h-3.5" /> Cerrar Compra
                    </button>
                </div>

                {{-- Input Area --}}
                <div class="p-3 bg-raised border-t border-white/10">
                    <div class="flex items-center bg-surface border border-white/10 focus-within:border-[#ff6b00] focus-within:ring-1 focus-within:ring-[#ff6b00]/30 rounded-2xl p-1.5 transition-all">

                        {{-- Attachment Button for Vouchers / Photos --}}
                        <button
                            type="button"
                            @click="$refs.chatImage.click()"
                            title="Adjuntar foto o baucher de pago"
                            class="p-2 text-gray-400 hover:text-[#ff6b00] hover:bg-white/5 rounded-xl transition-colors flex-shrink-0"
                        >
                            <x-lucide-camera class="w-4 h-4" />
                        </button>
                        <input type="file" accept="image/*" class="hidden" x-ref="chatImage" @change="chatImageUpload($event)" />

                        <input
                            type="text"
                            placeholder="Pide un producto o escribe 'cerrar compra'..."
                            x-model="newMessage"
                            @keydown.enter="send()"
                            class="flex-1 bg-transparent text-xs text-white placeholder-gray-500 focus:outline-none px-2"
                        />

                        <button
                            type="button"
                            @click="send()"
                            :disabled="!newMessage.trim()"
                            class="w-8 h-8 rounded-xl bg-[#ff6b00] hover:bg-[#ff6b00]/90 disabled:opacity-40 disabled:cursor-not-allowed text-white flex items-center justify-center transition-all flex-shrink-0 shadow-md shadow-[#ff6b00]/25"
                            title="Enviar mensaje"
                        >
                            <x-lucide-send class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </template>

    {{-- Generic Image Lightbox Modal --}}
    <div
        x-show="viewingImage"
        x-cloak
        class="fixed inset-0 z-[100] bg-black/95 backdrop-blur-sm flex items-center justify-center p-4 animate-in fade-in duration-200"
        @click="viewingImage = null"
    >
        <div class="relative max-w-4xl w-full h-full flex flex-col items-center justify-center" @click.stop>
            <button
                @click="viewingImage = null"
                class="absolute top-4 right-4 bg-white/10 hover:bg-white/20 p-2.5 rounded-full text-white transition-colors z-10"
            >
                <x-lucide-x class="w-6 h-6" />
            </button>
            <img loading="lazy" decoding="async" :src="viewingImage" alt="Vista ampliada" class="max-w-full max-h-[85vh] object-contain rounded-xl shadow-2xl" />
        </div>
    </div>
</div>
