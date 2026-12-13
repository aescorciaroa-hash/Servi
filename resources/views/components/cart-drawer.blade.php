@php($deliveryFee = \App\Http\Controllers\OrderController::deliveryFee())

<div x-data="cartDrawer({ deliveryFee: {{ $deliveryFee }}, distanceKm: {{ \App\Http\Controllers\OrderController::DELIVERY_DISTANCE_KM }} })" x-show="$store.cart.isOpen" x-cloak>
    <div class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] transition-opacity" @click="close()"></div>

    <div class="fixed inset-y-0 right-0 z-[60] w-full max-w-md bg-surface shadow-2xl border-l border-white/10 flex flex-col animate-in slide-in-from-right duration-300">

        {{-- Header --}}
        <div class="flex justify-between items-center p-5 border-b border-white/10 bg-raised">
            <div class="flex items-center space-x-2">
                <button
                    x-show="step === 'checkout'"
                    @click="step = 'cart'"
                    class="p-1.5 text-gray-400 hover:text-white rounded-full hover:bg-white/10 mr-1 transition-colors"
                    title="Volver a la lista de productos"
                >
                    <x-lucide-arrow-left class="w-5 h-5" />
                </button>
                <x-lucide-shopping-bag class="w-5 h-5 text-[#ff6b00]" />
                <div>
                    <h2 class="text-lg font-bold text-white leading-tight">
                        <span x-show="step === 'cart'">Tu Carrito de Compras</span>
                        <span x-show="step === 'checkout'">Pagar Compra Directa</span>
                        <span x-show="step === 'success'">¡Pedido Registrado!</span>
                    </h2>
                    <span class="text-[10px] text-gray-400 block">
                        <span x-show="step === 'cart'" x-text="`${$store.cart.items.length} producto(s) añadidos`"></span>
                        <span x-show="step === 'checkout'">Pago seguro e independiente</span>
                        <span x-show="step === 'success'" x-text="confirmedOrder?.paymentStatus === 'verifying' ? 'Pago por verificar' : 'Pago contra entrega'"></span>
                    </span>
                </div>
            </div>
            <button @click="close()" class="p-2 text-gray-400 hover:text-white rounded-full hover:bg-white/10 transition-colors">
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        {{-- STEP 1: Lista de Productos del Carrito --}}
        <template x-if="step === 'cart'">
            <div class="contents">
                <div class="flex-1 overflow-y-auto p-5 space-y-4">
                    <template x-if="$store.cart.items.length === 0">
                        <div class="h-full flex flex-col items-center justify-center text-gray-500 py-16">
                            <div class="w-16 h-16 rounded-full bg-white/5 flex items-center justify-center mb-4">
                                <x-lucide-shopping-bag class="w-8 h-8 text-gray-600" />
                            </div>
                            <p class="text-base font-semibold text-gray-400">Tu carrito está vacío</p>
                            <p class="text-xs text-gray-600 mt-1 max-w-xs text-center">Explora los perfiles de los negocios y añade lo que desees comprar.</p>
                        </div>
                    </template>

                    <template x-for="item in $store.cart.items" :key="item.id">
                        <div class="flex space-x-4 bg-raised p-3.5 rounded-2xl border border-white/5 hover:border-white/10 transition-all">
                            <img loading="lazy" decoding="async"
                                :src="item.image"
                                :alt="item.name"
                                x-on:error="$event.target.src = `https://picsum.photos/seed/${item.id}/200/200`"
                                class="w-16 h-16 rounded-xl object-cover border border-white/10 flex-shrink-0"
                            />
                            <div class="flex-1 flex flex-col min-w-0">
                                <div class="flex justify-between items-start gap-2">
                                    <h4 class="font-bold text-white text-sm truncate" x-text="item.name"></h4>
                                    <button @click="$store.cart.remove(item.id)" class="text-gray-500 hover:text-red-400 p-1 transition-colors flex-shrink-0">
                                        <x-lucide-trash-2 class="w-4 h-4" />
                                    </button>
                                </div>
                                <span class="text-[11px] text-gray-400 block truncate" x-text="`$${money(item.price)} c/u`"></span>
                                <div class="mt-2 flex justify-between items-center">
                                    <span class="font-extrabold text-[#ff6b00] text-sm" x-text="`$${money(item.price * item.quantity)}`"></span>
                                    <div class="flex items-center space-x-2 bg-surface rounded-full border border-white/10 px-2 py-1">
                                        <button @click="$store.cart.setQuantity(item.id, item.quantity - 1)" class="text-gray-400 hover:text-white px-1 font-bold">-</button>
                                        <span class="text-xs font-bold w-4 text-center text-white" x-text="item.quantity"></span>
                                        <button @click="$store.cart.setQuantity(item.id, item.quantity + 1)" class="text-gray-400 hover:text-white px-1 font-bold">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="$store.cart.items.length > 0" class="border-t border-white/10 p-5 bg-surface space-y-4">

                    {{-- Toggle Domicilio vs Recoger en Tienda --}}
                    <div>
                        <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-2 flex items-center gap-1">
                            <x-lucide-bike class="w-3.5 h-3.5 text-[#ff6b00]" /> ¿Cómo deseas recibir tu pedido?
                        </span>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="deliveryMode = 'pickup'"
                                :class="deliveryMode === 'pickup' ? 'bg-[#ff6b00]/15 border-[#ff6b00] ring-1 ring-[#ff6b00]/40' : 'bg-raised border-white/5 hover:bg-field'"
                                class="p-3 rounded-xl border text-left transition-all"
                            >
                                <div class="flex items-center gap-2 mb-1">
                                    <x-lucide-store class="w-4 h-4" x-bind:class="deliveryMode === 'pickup' ? 'text-[#ff6b00]' : 'text-gray-500'" />
                                    <span :class="deliveryMode === 'pickup' ? 'text-[#ff6b00]' : 'text-gray-400'" class="text-xs font-bold">Recoger en Tienda</span>
                                </div>
                                <span :class="deliveryMode === 'pickup' ? 'text-green-400' : 'text-gray-500'" class="text-[10px] font-bold block">Gratis — $0 COP</span>
                            </button>
                            <button
                                type="button"
                                @click="deliveryMode = 'delivery'"
                                :class="deliveryMode === 'delivery' ? 'bg-[#ff6b00]/15 border-[#ff6b00] ring-1 ring-[#ff6b00]/40' : 'bg-raised border-white/5 hover:bg-field'"
                                class="p-3 rounded-xl border text-left transition-all"
                            >
                                <div class="flex items-center gap-2 mb-1">
                                    <x-lucide-bike class="w-4 h-4" x-bind:class="deliveryMode === 'delivery' ? 'text-[#ff6b00]' : 'text-gray-500'" />
                                    <span :class="deliveryMode === 'delivery' ? 'text-[#ff6b00]' : 'text-gray-400'" class="text-xs font-bold">Domicilio</span>
                                </div>
                                <span :class="deliveryMode === 'delivery' ? 'text-[#ff6b00]' : 'text-gray-500'" class="text-[10px] font-bold block" x-text="`+$${money(deliveryFeeCalc)} COP`"></span>
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pb-2 border-b border-white/5">
                        <span class="text-xs text-gray-400">Subtotal Productos</span>
                        <span class="text-sm font-bold text-white" x-text="`$${money($store.cart.subtotal)}`"></span>
                    </div>
                    <div x-show="deliveryMode === 'delivery'" class="flex justify-between items-center pb-2 border-b border-white/5">
                        <span class="text-xs text-gray-400" x-text="`🛵 Domicilio (${distanceKm} km)`"></span>
                        <span class="text-sm font-bold text-[#ff6b00]" x-text="`+$${money(deliveryFee)}`"></span>
                    </div>
                    <div x-show="deliveryMode === 'pickup'" class="flex justify-between items-center pb-2 border-b border-white/5">
                        <span class="text-xs text-gray-400">🏪 Recoger en Tienda</span>
                        <span class="text-sm font-bold text-green-400">Gratis</span>
                    </div>
                    <div class="flex justify-between items-center pt-1">
                        <div>
                            <span class="text-xs text-gray-400 block">Total a pagar</span>
                            <span class="text-2xl font-black text-white"><span x-text="`$${money(total)}`"></span> <span class="text-xs font-semibold text-[#ff6b00]">COP</span></span>
                        </div>
                        <span class="text-[10px] text-green-400 bg-green-500/10 px-2.5 py-1 rounded-full border border-green-500/20 font-bold" x-text="deliveryMode === 'delivery' ? '🛵 Domicilio' : '🏪 Recogida'"></span>
                    </div>

                    <button
                        @click="proceed()"
                        class="w-full bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 text-white font-extrabold py-3.5 rounded-2xl transition-all flex items-center justify-center shadow-lg shadow-[#ff6b00]/25 text-sm"
                    >
                        Proceder al Pago Directo <x-lucide-arrow-right class="w-4 h-4 ml-2" />
                    </button>
                </div>
            </div>
        </template>

        {{-- STEP 2: Checkout Directo (Datos de Envío, Selección de Pago y Subida de Baucher) --}}
        <template x-if="step === 'checkout'">
            <form @submit.prevent="pay()" class="flex-1 overflow-y-auto p-5 space-y-5 flex flex-col justify-between">
                <div class="space-y-5">

                    {{-- Resumen Superior y Lista de Productos --}}
                    <div class="bg-raised rounded-2xl border border-white/5 overflow-hidden">
                        <div class="p-3.5 flex items-center justify-between border-b border-white/5">
                            <div>
                                <span class="text-[10px] text-gray-400 block uppercase font-bold tracking-wider">Subtotal Productos</span>
                                <span class="text-sm font-extrabold text-white" x-text="`$${money($store.cart.subtotal)}`"></span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-gray-400 block uppercase font-bold tracking-wider" x-text="deliveryMode === 'delivery' ? `🛵 Domicilio (${distanceKm}km)` : '🏪 Recogida en Tienda'"></span>
                                <span :class="deliveryMode === 'delivery' ? 'text-[#ff6b00]' : 'text-green-400'" class="text-sm font-extrabold" x-text="deliveryMode === 'delivery' ? `+$${money(deliveryFee)}` : 'Gratis'"></span>
                            </div>
                        </div>
                        <div class="p-3.5 flex items-center justify-between border-b border-white/5 bg-surface">
                            <div>
                                <span class="text-[10px] text-[#ff6b00] block uppercase font-black tracking-wider">Total del Pedido</span>
                                <span class="text-xl font-extrabold text-[#ff6b00]" x-text="`$${money(total)} COP`"></span>
                            </div>
                            <span class="text-xs text-gray-400 bg-white/5 px-3 py-1.5 rounded-xl border border-white/10" x-text="`${$store.cart.items.length} ${$store.cart.items.length === 1 ? 'item' : 'items'}`"></span>
                        </div>
                        {{-- Detalles de los productos --}}
                        <div class="p-3.5 bg-black/20 space-y-2.5 max-h-40 overflow-y-auto custom-scrollbar">
                            <template x-for="item in $store.cart.items" :key="item.id">
                                <div class="flex justify-between items-center text-xs">
                                    <div class="flex items-center space-x-2 truncate pr-2">
                                        <span class="text-[#ff6b00] font-black" x-text="`${item.quantity}x`"></span>
                                        <span class="text-gray-300 truncate" x-text="item.name"></span>
                                    </div>
                                    <span class="font-mono text-gray-400 whitespace-nowrap font-medium" x-text="`$${money(item.price * item.quantity)}`"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Datos de Entrega - Cuenta Registrada --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-gray-300 font-bold uppercase tracking-wider flex items-center">
                                <x-lucide-user class="w-3.5 h-3.5 mr-1.5 text-[#ff6b00]" /> <span x-text="deliveryMode === 'delivery' ? 'Tu Dirección de Entrega' : 'Tu Cuenta'"></span>
                            </span>
                            <span
                                :class="deliveryMode === 'delivery' ? 'text-[#ff6b00] bg-[#ff6b00]/10 border-[#ff6b00]/20' : 'text-green-400 bg-green-500/10 border-green-500/20'"
                                class="text-[10px] px-2 py-0.5 rounded-full border font-bold flex items-center gap-1"
                            >
                                <template x-if="deliveryMode === 'delivery'"><span class="contents"><x-lucide-bike class="w-3 h-3" /> Domicilio</span></template>
                                <template x-if="deliveryMode !== 'delivery'"><span class="contents"><x-lucide-store class="w-3 h-3" /> Recogida</span></template>
                            </span>
                        </div>

                        <div class="bg-raised p-3 rounded-2xl border border-white/10 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white" x-text="customerName"></span>
                                <span class="text-xs font-mono font-bold text-[#ff6b00]" x-text="customerPhone"></span>
                            </div>
                            <div x-show="deliveryMode === 'delivery'" class="mb-0! flex items-center text-xs text-gray-300 gap-1.5 pt-1.5 border-t border-white/5">
                                <x-lucide-map-pin class="w-3.5 h-3.5 text-[#ff6b00] flex-shrink-0" />
                                <span class="truncate" x-text="deliveryAddress"></span>
                            </div>
                            <div x-show="deliveryMode !== 'delivery'" class="flex items-center text-xs text-green-300 gap-1.5 pt-1.5 border-t border-white/5">
                                <x-lucide-store class="w-3.5 h-3.5 text-green-400 flex-shrink-0" />
                                <span class="truncate">Recoge tu pedido directamente en <strong class="text-white" x-text="$store.cart.items[0]?.provider?.name || 'la tienda'"></strong></span>
                            </div>
                        </div>

                        <div x-show="deliveryMode === 'delivery'">
                            <div class="flex justify-end mt-1.5">
                                <button
                                    type="button"
                                    @click="isCustomAddress = !isCustomAddress"
                                    class="text-[11px] text-[#ff6b00] hover:underline font-semibold"
                                    x-text="isCustomAddress ? '✓ Usar dirección predeterminada' : '✏️ Cambiar dirección para este pedido'"
                                ></button>
                            </div>

                            <div x-show="isCustomAddress" class="mt-2 space-y-1.5 animate-in fade-in">
                                <label class="text-[10px] text-gray-400 font-bold block">Nueva Dirección de Entrega:</label>
                                <input
                                    type="text"
                                    x-model="deliveryAddress"
                                    placeholder="Ej. Calle 7 # 3-10, Barrio San Pedro..."
                                    class="w-full bg-surface border border-white/15 rounded-xl px-3 py-2 text-xs text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                                />
                            </div>
                        </div>
                    </div>

                    {{-- Selector de Método de Pago --}}
                    <div>
                        <span class="text-xs text-gray-300 font-bold uppercase tracking-wider block mb-2.5 flex items-center">
                            <x-lucide-wallet class="w-3.5 h-3.5 mr-1.5 text-[#ff6b00]" /> ¿Cómo vas a pagar?
                        </span>
                        <div class="grid grid-cols-2 gap-2">
                            <template x-for="method in paymentMethods" :key="method.id">
                                <button
                                    type="button"
                                    @click="selectedPayment = method.id"
                                    :class="selectedPayment === method.id ? `${method.bg} ${method.text} ${method.border} ring-1 ring-[#ff6b00]` : 'bg-raised text-gray-400 border-white/5 hover:bg-field'"
                                    class="p-2.5 rounded-xl border text-xs font-bold text-left transition-all"
                                >
                                    <div class="flex items-center justify-between">
                                        <span x-text="method.name"></span>
                                        <x-lucide-check class="w-3.5 h-3.5" x-show="selectedPayment === method.id" />
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Datos de Cuenta y Transferencia del Negocio --}}
                    <div class="p-3.5 bg-surface rounded-2xl border border-white/10 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] text-gray-400 font-medium">Cuenta para realizar el pago:</span>
                            <span class="text-[10px] text-green-400 bg-green-500/10 px-2 py-0.5 rounded-full border border-green-500/20 font-bold">Oficial</span>
                        </div>

                        <div class="flex items-center justify-between bg-black/40 p-2.5 rounded-xl border border-white/5">
                            <div>
                                <span class="text-[10px] text-gray-400 block" x-text="currentPayment.accountType"></span>
                                <span class="text-sm font-mono font-bold text-white" x-text="currentPayment.accountNumber"></span>
                                <span class="text-[10px] text-gray-500 block" x-text="currentPayment.holder"></span>
                            </div>
                            <button
                                x-show="currentPayment.id !== 'efectivo'"
                                type="button"
                                @click="copyAccount(currentPayment.accountNumber)"
                                class="px-2.5 py-1.5 bg-[#ff6b00]/15 hover:bg-[#ff6b00]/25 text-[#ff6b00] rounded-lg text-xs font-bold transition-colors flex items-center gap-1"
                            >
                                <x-lucide-check class="w-3 h-3 text-green-400" x-show="copied" />
                                <x-lucide-copy class="w-3 h-3" x-show="!copied" />
                                <span x-text="copied ? 'Copiado' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Comprobante de la transferencia: obligatorio, el negocio lo verifica --}}
                    <div x-show="currentPayment.id !== 'efectivo'">
                        <span class="text-xs text-gray-300 font-bold uppercase tracking-wider block mb-2 flex items-center">
                            <x-lucide-camera class="w-3.5 h-3.5 mr-1.5 text-[#ff6b00]" /> Comprobante de Pago <span class="ml-1 text-[#ff6b00] normal-case tracking-normal">(obligatorio)</span>
                        </span>

                        <label class="border border-dashed border-white/15 hover:border-[#ff6b00]/50 rounded-2xl p-3 flex items-center justify-between cursor-pointer bg-surface transition-colors">
                            <div class="flex items-center space-x-3 truncate">
                                <template x-if="voucherPreview">
                                    <span class="contents">
                                        <img loading="lazy" decoding="async" :src="voucherPreview" alt="Baucher" class="w-10 h-10 rounded-xl object-cover border border-green-500/50 flex-shrink-0" />
                                        <div class="truncate">
                                            <span class="text-xs font-bold text-green-400 block truncate flex items-center">
                                                <x-lucide-check-circle-2 class="w-3.5 h-3.5 mr-1" /> Baucher Adjunto
                                            </span>
                                            <span class="text-[10px] text-gray-500 block">Clic para reemplazar foto</span>
                                        </div>
                                    </span>
                                </template>
                                <template x-if="!voucherPreview">
                                    <span class="contents">
                                        <div class="w-9 h-9 rounded-xl bg-white/5 flex items-center justify-center text-gray-400 flex-shrink-0">
                                            <x-lucide-upload-cloud class="w-5 h-5 text-[#ff6b00]" />
                                        </div>
                                        <div class="truncate">
                                            <span class="text-xs text-gray-300 font-medium block truncate">Subir foto o captura del pago</span>
                                            <span class="text-[10px] text-gray-500 block">Comprobante Nequi, Daviplata o recibo</span>
                                        </div>
                                    </span>
                                </template>
                            </div>
                            <span class="text-xs font-bold text-[#ff6b00] px-3 py-1.5 bg-[#ff6b00]/10 rounded-xl flex-shrink-0 ml-2" x-text="voucherPreview ? 'Cambiar' : 'Subir'"></span>
                            <input type="file" accept="image/*" class="hidden" @change="onVoucher($event)" />
                        </label>
                    </div>

                </div>

                {{-- Botón de Confirmación y Pago Directo --}}
                <div class="pt-4 border-t border-white/10 space-y-2">
                    <p x-show="errorMessage" class="text-xs text-red-400 font-semibold" x-text="errorMessage"></p>
                    <button
                        type="submit"
                        :disabled="isSubmitting"
                        class="w-full bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-extrabold py-3.5 rounded-2xl transition-all shadow-xl shadow-[#ff6b00]/25 text-sm flex items-center justify-center gap-2"
                    >
                        <x-lucide-check-circle-2 class="w-5 h-5" />
                        <span x-text="`Confirmar y Pagar Pedido Directo ($${money(total)})`"></span>
                    </button>
                    <p class="text-[10px] text-gray-500 text-center" x-text="currentPayment.id === 'efectivo'
                        ? 'Pagas en efectivo al recibir o recoger tu pedido.'
                        : 'El negocio verificará tu comprobante antes de despachar el pedido.'"></p>
                </div>
            </form>
        </template>

        {{-- STEP 3: Pedido registrado y comprobante del pedido --}}
        <template x-if="step === 'success' && confirmedOrder">
            <div class="flex-1 overflow-y-auto p-4 flex flex-col justify-between animate-in zoom-in-95">
                <div class="space-y-4 my-auto w-full">

                    <div class="text-center">
                        <span class="text-[11px] font-bold text-green-400 uppercase tracking-widest bg-green-500/10 px-3 py-1 rounded-full border border-green-500/20">
                            ¡Pedido Registrado!
                        </span>
                        <p class="text-xs text-gray-400 mt-1" x-text="confirmedOrder.paymentStatus === 'verifying'
                            ? 'El negocio verificará tu comprobante de pago y te confirmará el pedido.'
                            : 'Paga en efectivo al recibir o recoger tu pedido.'"></p>
                    </div>

                    {{-- COMPROBANTE DEL PEDIDO --}}
                    <x-factura-card data="confirmedOrder" />

                    {{-- Botón Opcional para dialogar con el vendedor o chatbot --}}
                    <div class="p-3.5 bg-surface rounded-2xl border border-white/5 text-left flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-white block">¿Deseas hablar con el vendedor?</span>
                            <span class="text-[10px] text-gray-400 block">Inicia un diálogo o consulta al chatbot</span>
                        </div>
                        <button
                            @click="openChatWithSeller()"
                            class="px-3.5 py-2 bg-[#ff6b00]/15 hover:bg-[#ff6b00]/25 text-[#ff6b00] rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5 flex-shrink-0"
                        >
                            <x-lucide-message-circle class="w-3.5 h-3.5" /> Abrir Chat
                        </button>
                    </div>

                </div>

                <div class="w-full pt-4 border-t border-white/10">
                    <button
                        @click="close()"
                        class="w-full bg-field hover:bg-white/10 text-white font-bold py-3 rounded-xl text-xs transition-colors"
                    >
                        Seguir Comprando en el Directorio
                    </button>
                </div>
            </div>
        </template>

    </div>
</div>
