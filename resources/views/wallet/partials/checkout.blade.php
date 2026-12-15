{{-- Checkout simulado de la pasarela (solo con la llave de pruebas de Wompi).
     Recrea cada método paso a paso sin pedir datos reales de tarjetas ni cuentas. --}}
<template x-teleport="body">
    <div x-show="open" x-cloak x-transition.opacity
        class="keep-colors fixed inset-0 z-[120] flex items-end sm:items-center justify-center bg-[#020617]/70 backdrop-blur-sm p-0 sm:p-4"
        @keydown.escape.window="closeCheckout()">
        <div x-show="open" x-transition.scale.95
            class="w-full sm:max-w-md max-h-[94vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl bg-[#ffffff] text-[#0f172a] shadow-2xl">

            {{-- Cabecera de la pasarela --}}
            <div class="sticky top-0 z-10 bg-[#0f172a] text-[#ffffff] px-5 pt-4 pb-5 rounded-t-3xl">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#cbd5e1]"><x-lucide-lock class="w-3.5 h-3.5" /> Pago seguro</span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#f59e0b] text-[#111827] px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider">
                        <x-lucide-flask-conical class="w-3 h-3" /> Modo de prueba
                    </span>
                    <button type="button" @click="closeCheckout()" x-show="step !== 'processing'" class="p-1.5 rounded-full hover:bg-[#ffffff]/10" aria-label="Cerrar">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>
                <p class="mt-3 text-xs text-[#94a3b8]">Comercity · Recarga de saldo</p>
                <p class="text-3xl font-black tracking-tight" x-text="money"></p>
                <p class="mt-1 text-[11px] text-[#94a3b8] font-mono truncate">Ref. <span x-text="reference"></span></p>
            </div>

            <div class="p-5 space-y-4">
                {{-- Método elegido --}}
                <div x-show="step !== 'result'" class="flex items-center justify-between text-sm">
                    <span class="font-extrabold" x-text="methodLabel"></span>
                    <button type="button" x-show="step === 'form' && !busy" @click="closeCheckout()" class="text-xs font-bold text-[#2563eb] inline-flex items-center gap-1">
                        <x-lucide-arrow-left class="w-3.5 h-3.5" /> Cambiar método
                    </button>
                </div>

                {{-- ============ PASO 1: datos del método ============ --}}
                <div x-show="step === 'form'" class="space-y-4">

                    {{-- Tarjeta --}}
                    <template x-if="method === 'card'">
                        <div class="space-y-3">
                            <p class="text-xs text-[#64748b]">Elige una tarjeta de prueba del sandbox. En modo de prueba no se piden datos reales.</p>
                            <button type="button" @click="card = 'approved'"
                                :class="card === 'approved' ? 'ring-2 ring-[#2563eb]' : 'opacity-80'"
                                class="w-full text-left rounded-2xl p-4 bg-gradient-to-br from-[#1e3a8a] to-[#0f172a] text-[#ffffff] shadow-lg">
                                <div class="flex justify-between text-xs"><span class="font-bold">Tarjeta de prueba</span><span class="font-black italic">VISA</span></div>
                                <p class="mt-5 font-mono text-lg tracking-widest">4242 4242 4242 4242</p>
                                <div class="mt-3 flex justify-between text-[11px] text-[#cbd5e1]"><span>CLIENTE PRUEBA</span><span>12/29 · CVC 123</span></div>
                                <p class="mt-2 text-[10px] font-bold text-[#86efac]">✓ Resultado: aprobada</p>
                            </button>
                            <button type="button" @click="card = 'declined'"
                                :class="card === 'declined' ? 'ring-2 ring-[#2563eb]' : 'opacity-80'"
                                class="w-full text-left rounded-2xl p-4 bg-gradient-to-br from-[#7c2d12] to-[#1c1917] text-[#ffffff] shadow-lg">
                                <div class="flex justify-between text-xs"><span class="font-bold">Tarjeta de prueba</span><span class="font-black">mastercard</span></div>
                                <p class="mt-5 font-mono text-lg tracking-widest">4111 1111 1111 1111</p>
                                <div class="mt-3 flex justify-between text-[11px] text-[#d6d3d1]"><span>CLIENTE PRUEBA</span><span>12/29 · CVC 123</span></div>
                                <p class="mt-2 text-[10px] font-bold text-[#fca5a5]">✕ Resultado: rechazada</p>
                            </button>
                            <label class="block">
                                <span class="text-xs font-bold text-[#475569]">Número de cuotas</span>
                                <select x-model.number="installments" class="mt-1 w-full rounded-xl border border-[#cbd5e1] bg-[#ffffff] px-3 py-2.5 text-sm">
                                    @foreach ([1, 2, 3, 6, 12, 24, 36] as $n)
                                        <option value="{{ $n }}">{{ $n }} {{ $n === 1 ? 'cuota' : 'cuotas' }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </template>

                    {{-- PSE --}}
                    <template x-if="method === 'pse'">
                        <div class="space-y-3">
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="personType = 'natural'" :class="personType === 'natural' ? 'border-[#2563eb] bg-[#eff6ff] text-[#1d4ed8]' : 'border-[#e2e8f0]'" class="rounded-xl border py-2.5 text-sm font-bold">Persona natural</button>
                                <button type="button" @click="personType = 'juridica'" :class="personType === 'juridica' ? 'border-[#2563eb] bg-[#eff6ff] text-[#1d4ed8]' : 'border-[#e2e8f0]'" class="rounded-xl border py-2.5 text-sm font-bold">Persona jurídica</button>
                            </div>
                            <label class="block">
                                <span class="text-xs font-bold text-[#475569]">Banco</span>
                                <select x-model="bank" class="mt-1 w-full rounded-xl border border-[#cbd5e1] bg-[#ffffff] px-3 py-2.5 text-sm">
                                    <option value="">Selecciona tu banco…</option>
                                    <template x-for="name in banks" :key="name"><option :value="name" x-text="name"></option></template>
                                </select>
                            </label>
                            <p class="text-xs text-[#64748b]">Te llevaremos al portal de tu banco para autorizar el débito.</p>
                        </div>
                    </template>

                    {{-- Nequi --}}
                    <template x-if="method === 'nequi_push'">
                        <div class="space-y-3">
                            <label class="block">
                                <span class="text-xs font-bold text-[#475569]">Celular Nequi</span>
                                <input type="tel" inputmode="numeric" maxlength="10" x-model="phone" class="mt-1 w-full rounded-xl border border-[#cbd5e1] bg-[#ffffff] px-3 py-2.5 text-sm font-mono tracking-wider" />
                            </label>
                            <div class="rounded-xl bg-[#f5f3ff] border border-[#ddd6fe] p-3 text-xs text-[#5b21b6] space-y-1">
                                <p class="font-bold">Números de prueba</p>
                                <p><button type="button" class="underline font-mono" @click="phone = '3991111111'">399 111 1111</button> → aprobado</p>
                                <p><button type="button" class="underline font-mono" @click="phone = '3992222222'">399 222 2222</button> → rechazado</p>
                            </div>
                            <p class="text-xs text-[#64748b]">Te enviaremos una notificación a la app Nequi para que aceptes el pago.</p>
                        </div>
                    </template>

                    {{-- Bancolombia --}}
                    <template x-if="method === 'bancolombia'">
                        <div class="rounded-2xl bg-[#fefce8] border border-[#fde68a] p-4 text-sm text-[#713f12] space-y-1">
                            <p class="font-bold">Botón de pago Bancolombia</p>
                            <p class="text-xs">Te llevaremos a la Sucursal Virtual para que autorices el pago desde tu cuenta de ahorros o corriente.</p>
                        </div>
                    </template>

                    {{-- Daviplata --}}
                    <template x-if="method === 'daviplata_otp'">
                        <div class="space-y-3">
                            <label class="block">
                                <span class="text-xs font-bold text-[#475569]">Celular Daviplata (prueba)</span>
                                <input type="tel" value="399 111 1111" readonly class="mt-1 w-full rounded-xl border border-[#cbd5e1] bg-[#f8fafc] px-3 py-2.5 text-sm font-mono tracking-wider" />
                            </label>
                            <div x-show="otpSent" class="space-y-2">
                                <div class="rounded-xl bg-[#fef2f2] border border-[#fecaca] p-3 text-xs text-[#991b1b] flex items-start gap-2">
                                    <x-lucide-message-square class="w-4 h-4 shrink-0 mt-0.5" />
                                    <p><b>SMS de prueba · Daviplata:</b> tu código para pagar <span x-text="money"></span> en Comercity es <b class="font-mono text-sm" x-text="otpCode"></b>. Vence en <span x-text="countdownText"></span>.</p>
                                </div>
                                <label class="block">
                                    <span class="text-xs font-bold text-[#475569]">Código de 6 dígitos</span>
                                    <input type="text" inputmode="numeric" maxlength="6" x-model="otp" placeholder="••••••" class="mt-1 w-full rounded-xl border border-[#cbd5e1] bg-[#ffffff] px-3 py-2.5 text-center text-lg font-mono tracking-[0.5em]" />
                                </label>
                            </div>
                        </div>
                    </template>

                    {{-- Efecty --}}
                    <template x-if="method === 'efecty'">
                        <div class="rounded-2xl bg-[#fffbeb] border border-[#fde68a] p-4 text-sm text-[#78350f] space-y-1">
                            <p class="font-bold">Paga en efectivo</p>
                            <p class="text-xs">Generaremos un código para pagar en cualquier punto Efecty o corresponsal. El saldo se abona cuando el pago se registre.</p>
                        </div>
                    </template>

                    <p x-show="checkoutError" x-text="checkoutError" class="text-sm font-semibold text-[#dc2626]"></p>

                    <button type="button" @click="continueCheckout()" :disabled="busy"
                        class="w-full flex items-center justify-center gap-2 rounded-xl bg-[#2563eb] hover:bg-[#1d4ed8] disabled:opacity-70 text-[#ffffff] font-extrabold py-3.5">
                        <x-lucide-loader class="w-4 h-4 animate-spin" x-show="busy" />
                        <span x-text="busy ? 'Conectando…' : ({ card: 'Pagar ' + money, pse: 'Ir a mi banco', nequi_push: 'Enviar notificación', bancolombia: 'Ir a Bancolombia', daviplata_otp: otpSent ? 'Confirmar código' : 'Enviar código', efecty: 'Generar código de pago' })[method]"></span>
                    </button>
                    <label class="flex items-start gap-2 text-[11px] text-[#64748b]">
                        <x-lucide-shield-check class="w-3.5 h-3.5 shrink-0 text-[#16a34a]" />
                        Simulación del sandbox de Wompi: no se cobra dinero real ni se guardan datos de pago.
                    </label>
                </div>

                {{-- ============ PASO 2: autorización en el banco / app / punto ============ --}}
                <div x-show="step === 'auth'" class="space-y-4">
                    {{-- PSE / Bancolombia: portal del banco --}}
                    <template x-if="method === 'pse' || method === 'bancolombia'">
                        <div class="rounded-2xl border border-[#e2e8f0] overflow-hidden">
                            <div class="px-4 py-3 flex items-center gap-2 text-sm font-black"
                                :class="method === 'bancolombia' ? 'bg-[#fdda24] text-[#111111]' : 'bg-[#0b4f9c] text-[#ffffff]'">
                                <x-lucide-landmark class="w-4 h-4" />
                                <span x-text="method === 'bancolombia' ? 'Sucursal Virtual Bancolombia' : bank"></span>
                                <span class="ml-auto text-[10px] font-bold opacity-70">simulación</span>
                            </div>
                            <div class="p-4 space-y-2 text-sm">
                                <p class="font-bold">Autoriza este débito</p>
                                <div class="flex justify-between"><span class="text-[#64748b]">Comercio</span><span>Comercity</span></div>
                                <div class="flex justify-between"><span class="text-[#64748b]">Valor</span><b x-text="money"></b></div>
                                <div class="flex justify-between"><span class="text-[#64748b]">Cuenta</span><span>Ahorros •••• 1234</span></div>
                                <div x-show="method === 'pse'" class="flex justify-between"><span class="text-[#64748b]">Tipo</span><span x-text="personType === 'natural' ? 'Persona natural' : 'Persona jurídica'"></span></div>
                            </div>
                        </div>
                    </template>

                    {{-- Nequi: notificación en el celular --}}
                    <template x-if="method === 'nequi_push'">
                        <div class="space-y-3 text-center">
                            <div class="mx-auto w-16 h-16 rounded-2xl bg-[#200a4f] text-[#ffffff] flex items-center justify-center relative">
                                <x-lucide-smartphone class="w-8 h-8" />
                                <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-[#da0081] animate-ping"></span>
                            </div>
                            <p class="font-extrabold">Revisa tu app Nequi</p>
                            <p class="text-xs text-[#64748b]">Enviamos una solicitud de pago a <b class="font-mono" x-text="phone.replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3')"></b>. Tienes <b x-text="countdownText"></b> para aceptarla.</p>
                            <div class="text-left rounded-2xl bg-[#f8fafc] border border-[#e2e8f0] p-3 shadow-sm">
                                <p class="flex items-center gap-1.5 text-[11px] font-bold text-[#200a4f]"><x-lucide-bell class="w-3.5 h-3.5" /> Nequi · ahora</p>
                                <p class="text-sm mt-1">Comercity te está cobrando <b x-text="money"></b>. ¿Aceptas el pago?</p>
                            </div>
                        </div>
                    </template>

                    {{-- Efecty: código para pagar en caja --}}
                    <template x-if="method === 'efecty'">
                        <div class="space-y-3 text-center">
                            <p class="text-xs text-[#64748b]">Presenta estos datos en cualquier punto Efecty</p>
                            <div class="rounded-2xl border-2 border-dashed border-[#f59e0b] bg-[#fffbeb] p-4 space-y-2">
                                <div class="flex justify-between text-sm"><span class="text-[#92400e]">Convenio</span><b class="font-mono">110342</b></div>
                                <div class="flex justify-between text-sm"><span class="text-[#92400e]">Código de pago</span><b class="font-mono text-lg" x-text="efectyCode"></b></div>
                                <div class="flex justify-between text-sm"><span class="text-[#92400e]">Valor</span><b x-text="money"></b></div>
                                <div class="flex justify-between text-sm"><span class="text-[#92400e]">Vence</span><span>en 48 horas</span></div>
                            </div>
                            <p class="text-[11px] text-[#64748b]">En modo de prueba puedes simular que ya pagaste en caja.</p>
                        </div>
                    </template>

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="authorize(false)" class="rounded-xl border border-[#cbd5e1] py-3 text-sm font-bold text-[#475569] hover:bg-[#f1f5f9]"
                            x-text="method === 'efecty' ? 'Dejar vencer' : (method === 'nequi_push' ? 'Rechazar' : 'Cancelar')"></button>
                        <button type="button" @click="authorize(true)" class="rounded-xl bg-[#16a34a] hover:bg-[#15803d] py-3 text-sm font-extrabold text-[#ffffff]"
                            x-text="method === 'efecty' ? 'Simular pago en caja' : (method === 'nequi_push' ? 'Aceptar en Nequi' : 'Autorizar pago')"></button>
                    </div>
                </div>

                {{-- ============ PASO 3: procesando ============ --}}
                <div x-show="step === 'processing'" class="py-10 text-center space-y-3">
                    <div class="mx-auto w-14 h-14 rounded-full border-4 border-[#e2e8f0] border-t-[#2563eb] animate-spin"></div>
                    <p class="font-extrabold">Procesando tu pago…</p>
                    <p class="text-xs text-[#64748b]">Estamos confirmando la transacción con la entidad. No cierres esta ventana.</p>
                </div>

                {{-- ============ PASO 4: comprobante ============ --}}
                <template x-if="step === 'result' && result">
                    <div class="space-y-4 text-center">
                        <div class="mx-auto w-16 h-16 rounded-full flex items-center justify-center"
                            :class="result.status === 'APPROVED' ? 'bg-[#dcfce7] text-[#16a34a]' : 'bg-[#fee2e2] text-[#dc2626]'">
                            <x-lucide-circle-check class="w-9 h-9" x-show="result.status === 'APPROVED'" />
                            <x-lucide-circle-x class="w-9 h-9" x-show="result.status !== 'APPROVED'" />
                        </div>
                        <div>
                            <p class="text-xl font-black" x-text="result.status === 'APPROVED' ? '¡Pago aprobado!' : 'Pago rechazado'"></p>
                            <p class="text-xs text-[#64748b]" x-text="result.status === 'APPROVED' ? 'Tu saldo ya está disponible.' : 'La entidad no autorizó el pago. No se descontó dinero.'"></p>
                        </div>
                        <div class="rounded-2xl bg-[#f8fafc] border border-[#e2e8f0] p-4 text-sm text-left space-y-1.5">
                            <div class="flex justify-between gap-3"><span class="text-[#64748b]">Transacción</span><span class="font-mono text-xs" x-text="result.reference"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-[#64748b]">Método</span><span class="text-right" x-text="methodLabel"></span></div>
                            <div class="flex justify-between gap-3" x-show="result.detail"><span class="text-[#64748b]">Detalle</span><span class="text-right" x-text="result.detail"></span></div>
                            <div class="flex justify-between gap-3" x-show="method === 'card'"><span class="text-[#64748b]">Cuotas</span><span x-text="installments"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-[#64748b]">Fecha</span><span x-text="result.date"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-[#64748b]">Valor</span><b x-text="money"></b></div>
                            <div class="flex justify-between gap-3 pt-1.5 border-t border-[#e2e8f0]" x-show="result.status === 'APPROVED'"><span class="text-[#64748b]">Nuevo saldo</span><b class="text-[#16a34a]" x-text="'$' + Number(result.balance).toLocaleString('es-CO')"></b></div>
                        </div>
                        <div class="grid gap-2" :class="result.status === 'APPROVED' ? '' : 'grid-cols-2'">
                            <button type="button" x-show="result.status !== 'APPROVED'" @click="result = null; startCheckout()" class="rounded-xl border border-[#cbd5e1] py-3 text-sm font-bold text-[#475569]">Intentar de nuevo</button>
                            <button type="button" @click="closeCheckout()" class="rounded-xl bg-[#0f172a] py-3 text-sm font-extrabold text-[#ffffff]">Volver a Comercity</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
