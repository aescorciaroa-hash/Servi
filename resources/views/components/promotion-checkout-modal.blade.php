@php($fee = \App\Http\Controllers\PromotionController::FEE)

<div
    x-data="promotionCheckout"
    x-show="$store.promo.isOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md overflow-y-auto animate-in fade-in duration-200"
>
    <div class="relative w-full max-w-2xl bg-surface border border-white/10 rounded-[2rem] shadow-2xl overflow-hidden my-8">

        {{-- Modal Header --}}
        <div class="relative p-6 sm:p-7 border-b border-white/[0.08] flex items-center justify-between bg-gradient-to-r from-surface to-surface">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-[#ff6b00]/15 border border-[#ff6b00]/30 flex items-center justify-center text-[#ff6b00] shadow-[0_0_20px_rgba(255,107,0,0.25)]">
                    <x-lucide-megaphone class="w-5 h-5 stroke-[2.5]" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-black uppercase tracking-[0.2em] px-2.5 py-0.5 rounded-full bg-[#ff6b00]/20 text-[#ff6b00] border border-[#ff6b00]/30">
                            Publicidad Servi-Go
                        </span>
                        <span class="text-[10px] font-bold text-zinc-400 flex items-center gap-1">
                            <x-lucide-clock class="w-3 h-3 text-[#ff6b00]" /> 24 Horas
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-white mt-1">
                        Pautar Promoción Destacada
                    </h2>
                </div>
            </div>

            <button
                @click="close()"
                class="w-9 h-9 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 flex items-center justify-center text-zinc-400 hover:text-white transition-colors"
            >
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        {{-- Pricing Sticky Highlight --}}
        <div class="bg-surface px-6 sm:px-7 py-3.5 border-b border-white/[0.06] flex items-center justify-between">
            <div class="flex items-center gap-2">
                <x-lucide-sparkles class="w-4 h-4 text-[#ff6b00]" />
                <span class="text-xs text-zinc-300 font-medium">
                    Tarifa única por pauta:
                </span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-xl sm:text-2xl font-black text-[#ff6b00]">
                    ${{ number_format($fee, 0, ',', '.') }} COP
                </span>
                <span class="text-[11px] text-zinc-400 font-semibold">/ 24 horas</span>
            </div>
        </div>

        {{-- Modal Body --}}
        <div class="p-6 sm:p-7 max-h-[75vh] overflow-y-auto space-y-6">

            {{-- STEP 1: FORM --}}
            <div x-show="step === 'form'" class="mb-0! space-y-6 animate-in fade-in">
                {{-- Info banner --}}
                <div class="bg-raised border border-[#ff6b00]/20 rounded-2xl p-4 flex items-start gap-3">
                    <x-lucide-shield-check class="w-5 h-5 text-[#ff6b00] shrink-0 mt-0.5" />
                    <p class="text-xs sm:text-sm text-zinc-300 leading-relaxed">
                        Tu promoción se posicionará en el <strong>carrusel principal de portada</strong> para todos los visitantes de Yaguará y el Huila durante 24 horas continuas desde el momento del pago.
                    </p>
                </div>

                {{-- Form Inputs --}}
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                            Nombre del Negocio o Comercio
                        </label>
                        <div class="relative">
                            <x-lucide-store class="w-4 h-4 text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                type="text"
                                x-model="providerName"
                                placeholder="Ej. Restaurante Chino Jinlong, Tatuajes Diablo..."
                                class="w-full bg-raised border border-white/10 rounded-xl pl-10 pr-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff6b00]"
                                required
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                            Título de la Promoción (Llamativo)
                        </label>
                        <input
                            type="text"
                            x-model="title"
                            placeholder="Ej. ¡Descuento en Chop Suey! o ¡2x1 en Hamburguesas!"
                            class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff6b00]"
                            maxlength="45"
                            required
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                            Descripción del Anuncio
                        </label>
                        <textarea
                            x-model="description"
                            placeholder="Describe la oferta, condiciones o llamado a la acción..."
                            class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff6b00] h-20 resize-none"
                            maxlength="130"
                            required
                        ></textarea>
                    </div>

                    {{-- Offer Type --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                                Tipo de Oferta
                            </label>
                            <select
                                x-model="promoType"
                                class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff6b00]"
                            >
                                <option value="fixed">Precio Especial Fijo ($)</option>
                                <option value="percentage">Porcentaje de Descuento (%)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5" x-text="promoType === 'fixed' ? 'Precio Oferta ($ COP)' : 'Porcentaje (%)'"></label>
                            <input
                                type="number"
                                x-show="promoType === 'fixed'"
                                x-model="price"
                                placeholder="15000"
                                class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff6b00]"
                                min="1"
                            />
                            <input
                                type="number"
                                x-show="promoType !== 'fixed'"
                                x-model="discountPercentage"
                                placeholder="20"
                                class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff6b00]"
                                min="1"
                            />
                        </div>
                    </div>

                    {{-- Category Icon & Color --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                                Ícono de Categoría
                            </label>
                            <select
                                x-model="categoryIcon"
                                class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-[#ff6b00]"
                            >
                                <option value="Utensils">Comida / Restaurante</option>
                                <option value="ShoppingBag">Comercio / Tienda</option>
                                <option value="Hotel">Hotel / Alojamiento</option>
                                <option value="PenTool">Arte / Tatuajes</option>
                                <option value="Zap">Servicios Técnicos</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                                Color de Fondo
                            </label>
                            <div class="flex items-center gap-2 pt-1">
                                <button type="button" @click="color = 'from-[#ff5500] via-[#ff6a00] to-[#e64700]'" :class="color.includes('#ff5500') ? 'border-white scale-110' : 'border-transparent'" class="w-9 h-9 rounded-full bg-gradient-to-r from-[#ff5500] to-[#e64700] border-2"></button>
                                <button type="button" @click="color = 'from-[#0052cc] via-[#0066ff] to-[#0040aa]'" :class="color.includes('#0052cc') ? 'border-white scale-110' : 'border-transparent'" class="w-9 h-9 rounded-full bg-gradient-to-r from-[#0052cc] to-[#0040aa] border-2"></button>
                                <button type="button" @click="color = 'from-[#2b080b] via-[#3d0f15] to-[#150406]'" :class="color.includes('#2b080b') ? 'border-white scale-110' : 'border-transparent'" class="w-9 h-9 rounded-full bg-gradient-to-r from-[#2b080b] to-[#150406] border-2"></button>
                                <button type="button" @click="color = 'from-[#059669] via-[#10b981] to-[#047857]'" :class="color.includes('#059669') ? 'border-white scale-110' : 'border-transparent'" class="w-9 h-9 rounded-full bg-gradient-to-r from-[#059669] to-[#047857] border-2"></button>
                            </div>
                        </div>
                    </div>

                    {{-- Photo Upload --}}
                    <div>
                        <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                            Foto del Anuncio
                        </label>
                        <div class="flex items-center gap-3">
                            <input type="file" accept="image/*" @change="onImage($event)" id="promo-photo-upload" class="hidden" />
                            <label
                                for="promo-photo-upload"
                                class="cursor-pointer flex items-center gap-2 px-4 py-2.5 bg-raised hover:bg-field border border-white/10 rounded-xl text-xs font-bold text-white transition-colors"
                            >
                                <x-lucide-upload class="w-4 h-4 text-[#ff6b00]" />
                                <span>Subir foto desde dispositivo</span>
                            </label>
                            <span class="text-xs text-zinc-400">O mantén la imagen sugerida</span>
                        </div>
                    </div>
                </div>

                {{-- Live Preview Section --}}
                <div class="pt-2">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-zinc-400 flex items-center gap-1.5">
                            <x-lucide-eye class="w-3.5 h-3.5 text-[#ff6b00]" /> Vista previa en el Home
                        </span>
                        <span class="text-[11px] text-zinc-500">Cómo la verán los clientes</span>
                    </div>

                    {{-- Live Card Mini Render --}}
                    <div :class="color" class="relative rounded-[1.75rem] overflow-hidden p-6 bg-gradient-to-br border border-white/15 shadow-xl flex items-center justify-between min-h-[200px]">
                        <div class="relative z-10 w-[58%] pr-2">
                            <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider mb-2.5 bg-black/35 backdrop-blur-sm px-3 py-1 rounded-full border border-white/15 text-white">
                                <x-lucide-pen-tool class="w-3.5 h-3.5 text-white" stroke-width="2.2" x-show="categoryIcon === 'PenTool'" />
                                <x-lucide-utensils class="w-3.5 h-3.5 text-white" stroke-width="2.2" x-show="categoryIcon === 'Utensils'" />
                                <x-lucide-hotel class="w-3.5 h-3.5 text-white" stroke-width="2.2" x-show="categoryIcon === 'Hotel'" />
                                <x-lucide-zap class="w-3.5 h-3.5 text-white" stroke-width="2.2" x-show="categoryIcon === 'Zap'" />
                                <x-lucide-shopping-bag class="w-3.5 h-3.5 text-white" stroke-width="2.2" x-show="categoryIcon === 'ShoppingBag'" />
                                <span x-text="providerName || 'Mi Negocio'"></span>
                            </div>
                            <h4 class="font-black text-lg sm:text-xl leading-tight mb-2 text-white drop-shadow-md" x-text="title || 'Título de tu promoción'"></h4>
                            <p class="text-xs text-white/90 leading-relaxed font-normal mb-3 line-clamp-2" x-text="description || 'Descripción breve...'"></p>
                            <div class="text-xs font-bold bg-white keep-colors text-zinc-950 px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5 shadow-md">
                                <x-lucide-clock class="w-3.5 h-3.5 text-zinc-950" />
                                <span>Quedan 24 horas</span>
                            </div>
                        </div>
                        <div class="absolute right-0 top-0 bottom-0 w-[48%] pointer-events-none overflow-hidden">
                            <img loading="lazy" decoding="async"
                                :src="image"
                                alt="Preview"
                                class="w-full h-full object-cover"
                                style="mask-image: linear-gradient(to right, transparent 0%, black 35%); -webkit-mask-image: linear-gradient(to right, transparent 0%, black 35%)"
                            />
                        </div>
                    </div>
                </div>

                {{-- Action Button: Go to Payment --}}
                <div class="pt-3">
                    <button
                        type="button"
                        @click="step = 'payment'"
                        :disabled="!title.trim() || !description.trim()"
                        class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:from-[#ff7700] hover:to-[#ff5500] text-white font-extrabold py-3.5 px-6 rounded-2xl shadow-[0_4px_25px_rgba(255,107,0,0.4)] transition-all disabled:opacity-50"
                    >
                        <span>Continuar al Pago ($10.000 COP)</span>
                        <x-lucide-arrow-right class="w-5 h-5" />
                    </button>
                </div>
            </div>

            {{-- STEP 2: PAYMENT METHOD --}}
            <div x-show="step === 'payment'" class="mb-0! space-y-6 animate-in fade-in">
                <div class="flex items-center justify-between pb-3 border-b border-white/[0.08]">
                    <button
                        type="button"
                        @click="step = 'form'"
                        class="text-xs text-zinc-400 hover:text-white flex items-center gap-1"
                    >
                        ← Modificar anuncio
                    </button>
                    <div class="text-right">
                        <span class="text-[11px] text-zinc-400 block">Total a pagar:</span>
                        <span class="text-xl font-black text-[#ff6b00]">$10.000 COP</span>
                    </div>
                </div>

                <div x-show="errorMessage" class="bg-red-500/15 border border-red-500/30 text-red-300 text-xs p-3 rounded-xl flex items-center gap-2">
                    <x-lucide-alert-circle class="w-4 h-4 shrink-0" />
                    <span x-text="errorMessage"></span>
                </div>

                {{-- Payment Tabs --}}
                <div class="grid grid-cols-2 gap-3">
                    <button
                        type="button"
                        @click="paymentMethod = 'wompi'"
                        :class="paymentMethod === 'wompi' ? 'bg-field border-[#ff6b00] text-white shadow-lg' : 'bg-raised border-white/10 text-zinc-400 hover:text-white'"
                        class="p-4 rounded-2xl border flex flex-col items-center justify-center gap-2 transition-all"
                    >
                        <x-lucide-credit-card class="w-6 h-6 text-[#ff6b00]" />
                        <span class="font-extrabold text-sm">Wompi Online</span>
                        <span class="text-[10px] text-zinc-400">PSE, Tarjetas, Bancolombia</span>
                    </button>

                    <button
                        type="button"
                        @click="paymentMethod = 'nequi'"
                        :class="paymentMethod === 'nequi' ? 'bg-field border-[#ff6b00] text-white shadow-lg' : 'bg-raised border-white/10 text-zinc-400 hover:text-white'"
                        class="p-4 rounded-2xl border flex flex-col items-center justify-center gap-2 transition-all"
                    >
                        <div class="w-6 h-6 rounded-lg bg-pink-600 flex items-center justify-center text-white font-black text-xs">
                            N
                        </div>
                        <span class="font-extrabold text-sm">Nequi / Daviplata</span>
                        <span class="text-[10px] text-zinc-400">Transferencia Directa</span>
                    </button>
                </div>

                {{-- Wompi Option Details --}}
                <div x-show="paymentMethod === 'wompi'" class="mb-0! bg-surface p-5 rounded-2xl border border-white/[0.08] space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400">
                            <x-lucide-credit-card class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">Pasarela Wompi Bancolombia</h4>
                            <p class="text-xs text-zinc-400">Pago instantáneo protegido con cifrado bancario.</p>
                        </div>
                    </div>

                    <div class="bg-surface p-3 rounded-xl border border-white/5 space-y-1.5 text-xs text-zinc-300">
                        <div class="flex justify-between">
                            <span class="text-zinc-500">Concepto:</span>
                            <span class="font-semibold text-white">Publicidad Destacada (24 Horas)</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-500">Monto exacto:</span>
                            <span class="font-bold text-[#ff6b00]">$10.000 COP</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-500">Activación:</span>
                            <span class="text-emerald-400 font-semibold">Inmediata al aprobar</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="payWithWompi()"
                        class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:from-[#ff7700] hover:to-[#ff5500] text-white font-extrabold py-3.5 px-6 rounded-xl shadow-lg transition-all"
                    >
                        <x-lucide-credit-card class="w-5 h-5" />
                        <span>Pagar $10.000 con Wompi</span>
                    </button>
                </div>

                {{-- Nequi / Daviplata Option Details --}}
                <form x-show="paymentMethod === 'nequi'" @submit.prevent="payManually()" class="bg-surface p-5 rounded-2xl border border-white/[0.08] space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-bold text-white">Transferencia Nequi / Daviplata</h4>
                            <p class="text-xs text-zinc-400">Transfiere y adjunta tu comprobante.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-pink-500/10 border border-pink-500/30 text-pink-400 text-[10px] font-bold">
                            Aprobación Express
                        </span>
                    </div>

                    {{-- Account Box --}}
                    <div class="bg-surface p-4 rounded-xl border border-white/5 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-zinc-400">Número de Cuenta Nequi:</span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-white text-sm">312 456 7890</span>
                                <button
                                    type="button"
                                    @click="copyAccount('3124567890')"
                                    class="p-1 rounded bg-white/10 hover:bg-white/20 text-zinc-300"
                                    title="Copiar número"
                                >
                                    <x-lucide-check class="w-3.5 h-3.5 text-emerald-400" x-show="copiedAccount" />
                                    <x-lucide-copy class="w-3.5 h-3.5" x-show="!copiedAccount" />
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-500">Titular:</span>
                            <span class="text-zinc-300">Servi-Go Publicidad SAS</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-500">Valor a transferir:</span>
                            <span class="font-bold text-[#ff6b00]">$10.000 COP</span>
                        </div>
                    </div>

                    {{-- Voucher Upload --}}
                    <div>
                        <label class="block text-xs font-bold text-zinc-300 uppercase tracking-wider mb-1.5">
                            Comprobante de Pago (Captura de pantalla)
                        </label>
                        <input
                            type="file"
                            accept="image/*"
                            @change="voucherFile = $event.target.files[0]"
                            class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-xs text-zinc-300 file:mr-4 file:py-1 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#ff6b00]/20 file:text-[#ff6b00] hover:file:bg-[#ff6b00]/30"
                        />
                    </div>

                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:from-[#ff7700] hover:to-[#ff5500] text-white font-extrabold py-3.5 px-6 rounded-xl shadow-lg transition-all"
                    >
                        <x-lucide-check-circle-2 class="w-5 h-5" />
                        <span>Confirmar Pago de Publicidad ($10.000 COP)</span>
                    </button>
                </form>
            </div>

            {{-- STEP 3: PROCESSING --}}
            <div x-show="step === 'processing'" class="mb-0! py-12 flex flex-col items-center justify-center text-center space-y-4">
                <div class="w-14 h-14 border-4 border-[#ff6b00]/30 border-t-[#ff6b00] rounded-full animate-spin"></div>
                <h3 class="text-lg font-bold text-white">Validando transacción y activando anuncio...</h3>
                <p class="text-xs text-zinc-400">Por favor espera un momento mientras Servi-Go procesa tu pauta publicitaria.</p>
            </div>

            {{-- STEP 4: SUCCESS --}}
            <div x-show="step === 'success'" class="py-6 flex flex-col items-center justify-center text-center space-y-5 animate-in zoom-in-95">
                <div class="w-16 h-16 rounded-full bg-emerald-500/15 border-2 border-emerald-500/40 flex items-center justify-center text-emerald-400 shadow-[0_0_30px_rgba(16,185,129,0.3)]">
                    <x-lucide-check-circle-2 class="w-10 h-10" />
                </div>

                <div>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                        <span x-text="isPendingReview ? 'Pago en verificación' : '¡Publicidad Activa!'"></span>
                    </span>
                    <h3 class="text-2xl font-black text-white mt-2" x-text="isPendingReview ? '¡Comprobante Recibido!' : '¡Promoción Publicada con Éxito!'"></h3>
                    <p x-show="!isPendingReview" class="text-xs sm:text-sm text-zinc-300 mt-1 max-w-md mx-auto">
                        Tu anuncio ya está visible en la página principal para todos los usuarios de Servi-Go durante las próximas <strong>24 horas</strong>.
                    </p>
                    <p x-show="isPendingReview" class="text-xs sm:text-sm text-zinc-300 mt-1 max-w-md mx-auto">
                        Verificaremos tu transferencia y, al confirmarla, tu anuncio se publicará en la página principal durante <strong>24 horas</strong>.
                    </p>
                </div>

                {{-- Receipt Summary --}}
                <div class="w-full bg-surface border border-white/10 rounded-2xl p-4 text-xs space-y-2 text-left">
                    <div class="flex justify-between pb-2 border-b border-white/5">
                        <span class="text-zinc-400">Referencia:</span>
                        <span class="font-mono font-bold text-white" x-text="reference"></span>
                    </div>
                    <div class="flex justify-between pb-2 border-b border-white/5">
                        <span class="text-zinc-400">Comercio:</span>
                        <span class="font-bold text-white" x-text="providerName"></span>
                    </div>
                    <div class="flex justify-between pb-2 border-b border-white/5">
                        <span class="text-zinc-400">Valor Pagado:</span>
                        <span class="font-bold text-[#ff6b00]">${{ number_format($fee, 0, ',', '.') }} COP</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-zinc-400">Vigencia:</span>
                        <span class="text-emerald-400 font-semibold">24 Horas continuas</span>
                    </div>
                </div>

                <div class="pt-2 w-full flex flex-col sm:flex-row gap-3">
                    <button
                        @click="close(true)"
                        class="w-full py-3 px-6 rounded-xl font-bold text-sm bg-white/10 hover:bg-white/15 text-white transition-colors"
                    >
                        Cerrar
                    </button>
                    <a
                        href="{{ route('home') }}"
                        class="w-full py-3 px-6 rounded-xl font-bold text-sm bg-[#ff6b00] hover:bg-[#ff5500] text-white shadow-lg shadow-[#ff6b00]/30 transition-colors text-center"
                    >
                        Ver en Portada (Home)
                    </a>
                </div>
            </div>

        </div>

    </div>
</div>
