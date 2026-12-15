{{-- Pasarela de pagos de Comercity: un solo checkout para recargas, destacados y pautas.
     Con la llave sandbox de Wompi el flujo se recrea completo (no hay cobro real y los datos que se
     escriben nunca salen del navegador); con la llave de producción se abre el widget real de Wompi.
     Se abre con el evento "open-payment" o con formularios data-pay. --}}
@php
    $gatewayUser = auth()->user();
    $input = 'w-full h-12 rounded-xl border border-[#d6dbe3] bg-[#ffffff] px-4 text-[15px] text-[#0f172a] placeholder-[#9aa4b2] outline-none transition focus:border-[#2563eb] focus:ring-4 focus:ring-[#2563eb]/10';
    $label = 'mb-1.5 block text-[13px] font-semibold text-[#334155]';
    $primary = 'flex w-full h-12 items-center justify-center gap-2 rounded-xl bg-[#0b1736] text-[15px] font-bold text-[#ffffff] shadow-[0_8px_20px_-8px_rgba(11,23,54,0.6)] transition hover:bg-[#13244f] active:scale-[0.99]';
    $ghost = 'flex w-full h-12 items-center justify-center rounded-xl border border-[#d6dbe3] text-[15px] font-semibold text-[#334155] transition hover:bg-[#f4f6f9]';
@endphp
<div
    x-data="paymentGateway({ sandbox: @js(\App\Services\Wompi::isSandbox()), simulateUrl: @js(route('wallet.simulate')), rechargeUrl: @js(route('wallet.recharge')), prefix: @js(\App\Http\Controllers\WalletController::referencePrefix($gatewayUser->id)) })"
    @open-payment.window="start($event.detail)"
    class="keep-colors"
>
    {{-- Notificación del celular (SMS / app) --}}
    <div x-show="toast.show" x-cloak
        x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-y-6 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition duration-200" x-transition:leave-end="-translate-y-6 opacity-0"
        class="fixed left-1/2 top-3 z-[150] w-[min(92vw,380px)] -translate-x-1/2">
        <div class="rounded-[22px] bg-[#f5f5f7]/95 p-3.5 text-[#111111] shadow-[0_18px_50px_-12px_rgba(0,0,0,0.45)] ring-1 ring-[#000000]/5 backdrop-blur-xl"
            :class="toast.code ? 'cursor-pointer' : ''"
            @click="if (toast.code) { form.code = toast.code; hideToast(); }">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px]"
                    :style="toast.app === 'Nequi' ? 'background:#200a4f' : 'background:#34c759'">
                    <template x-if="toast.app === 'Nequi'"><span class="text-[11px] font-black lowercase text-[#ffffff]">nequi</span></template>
                    <template x-if="toast.app !== 'Nequi'"><x-lucide-message-circle class="h-5 w-5 fill-[#ffffff] text-[#ffffff]" /></template>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between text-[12px]">
                        <span class="font-semibold uppercase tracking-wide text-[#6b7280]" x-text="toast.app"></span>
                        <span class="text-[#9ca3af]">ahora</span>
                    </div>
                    <p class="text-[14px] font-semibold leading-tight" x-text="toast.title"></p>
                    <p class="mt-0.5 text-[13.5px] leading-snug text-[#1f2937]" x-text="toast.body"></p>
                    <p x-show="toast.code" class="mt-1 text-[11px] font-semibold text-[#2563eb]">Toca para usar el código</p>
                </div>
            </div>
            <div x-show="toast.actions" class="mt-3 grid grid-cols-2 gap-2">
                <button type="button" @click.stop="nequiAnswer(false)" class="h-10 rounded-xl bg-[#e5e7eb] text-[14px] font-semibold text-[#111827]">Rechazar</button>
                <button type="button" @click.stop="nequiAnswer(true)" class="h-10 rounded-xl text-[14px] font-bold text-[#ffffff]" style="background:#da0081">Aceptar</button>
            </div>
        </div>
    </div>

    <div x-show="open" x-cloak x-transition.opacity.duration.200ms
        class="fixed inset-0 z-[130] flex items-end justify-center bg-[#0b1220]/60 backdrop-blur-[6px] sm:items-center sm:p-4"
        @keydown.escape.window="open && close()">
        <div x-show="open"
            x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-8 opacity-0 sm:scale-95" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-ref="panel" class="relative w-full max-h-[calc(100dvh-0.75rem)] overflow-y-auto overscroll-contain rounded-t-[28px] sm:max-h-[calc(100dvh-2rem)] bg-[#ffffff] text-[#0f172a] shadow-[0_40px_100px_-20px_rgba(0,0,0,0.55)] sm:max-w-[440px] sm:rounded-[28px]">

            {{-- Cabecera --}}
            <div class="border-b border-[#eef1f5] px-5 pb-4 pt-4 sm:px-6 sm:pb-5 sm:pt-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <x-servigo-logo class="h-8 w-auto" />
                        <span class="flex items-center gap-1 rounded-full bg-[#ecfdf5] px-2.5 py-1 text-[11px] font-semibold text-[#047857]"><x-lucide-lock class="h-3 w-3" /> Pago seguro</span>
                    </div>
                    <button type="button" @click="close()" x-show="step !== 'processing' && step !== 'redirect'"
                        class="flex h-9 w-9 items-center justify-center rounded-full text-[#64748b] transition hover:bg-[#f1f5f9] hover:text-[#0f172a]" aria-label="Cerrar">
                        <x-lucide-x class="h-5 w-5" />
                    </button>
                </div>
                <div class="mt-4 flex items-end justify-between gap-4 rounded-2xl bg-[#f6f8fb] px-4 py-3.5">
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-semibold text-[#334155]" x-text="title"></p>
                        <p class="mt-0.5 truncate font-mono text-[11px] text-[#94a3b8]" x-text="'Ref. ' + reference"></p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-[11px] font-medium text-[#64748b]">Total a pagar</p>
                        <p class="text-[24px] font-black leading-none tracking-tight" x-text="money"></p>
                    </div>
                </div>
            </div>

            <div class="px-5 py-5 sm:px-6">
                {{-- Volver --}}
                <button type="button" x-show="['card','pse','nequi_push','bancolombia','daviplata_otp','efecty'].includes(step)" @click="back()"
                    class="mb-4 -ml-1 inline-flex items-center gap-1 text-[13px] font-semibold text-[#475569] hover:text-[#0f172a]">
                    <x-lucide-chevron-left class="h-4 w-4" /> Otros medios de pago
                </button>

                {{-- ================= Elegir medio de pago ================= --}}
                <div x-show="step === 'choose'" class="space-y-2.5">
                    <p class="mb-3 text-[15px] font-bold">Elige cómo quieres pagar</p>

                    <button type="button" x-show="allowBalance" @click="pick('balance')"
                        class="group flex w-full items-center gap-3.5 rounded-2xl border border-[#e3e8ef] p-3.5 text-left transition hover:border-[#0b1736] hover:shadow-[0_6px_20px_-10px_rgba(15,23,42,0.35)]">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#ecfdf5] text-[#059669]"><x-lucide-wallet class="h-5 w-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[14.5px] font-bold">Saldo Comercity</span>
                            <span class="block text-[12.5px] text-[#64748b]">Disponible <b class="text-[#0f172a]" x-text="format(balance)"></b><span x-show="balance < amount" class="font-semibold text-[#dc2626]"> · insuficiente</span></span>
                        </span>
                        <x-lucide-chevron-right class="h-5 w-5 text-[#cbd5e1] transition group-hover:text-[#0f172a]" />
                    </button>

                    @php
                        $rows = [
                            ['id' => 'card', 'name' => 'Tarjeta de crédito o débito', 'marks' => ['visa', 'mastercard', 'amex', 'diners']],
                            ['id' => 'pse', 'name' => 'PSE', 'hint' => 'Débito desde tu cuenta de ahorros o corriente', 'marks' => ['pse']],
                            ['id' => 'nequi_push', 'name' => 'Nequi', 'hint' => 'Aceptas el pago en tu app', 'marks' => ['nequi']],
                            ['id' => 'bancolombia', 'name' => 'Botón Bancolombia', 'hint' => 'Paga desde tu Sucursal Virtual', 'marks' => ['bancolombia']],
                            ['id' => 'daviplata_otp', 'name' => 'Daviplata', 'hint' => 'Confirmas con un código por SMS', 'marks' => ['daviplata']],
                        ];
                    @endphp
                    @foreach ($rows as $row)
                        <button type="button" @click="pick('{{ $row['id'] }}')"
                            class="group flex w-full items-center gap-3.5 rounded-2xl border border-[#e3e8ef] p-3.5 text-left transition hover:border-[#0b1736] hover:shadow-[0_6px_20px_-10px_rgba(15,23,42,0.35)]">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#f4f6f9] text-[#0f172a]">
                                @if ($row['id'] === 'card')
                                    <x-lucide-credit-card class="h-5 w-5" />
                                @elseif ($row['id'] === 'pse')
                                    <x-lucide-landmark class="h-5 w-5" />
                                @else
                                    <x-lucide-smartphone class="h-5 w-5" />
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[14.5px] font-bold">{{ $row['name'] }}</span>
                                @isset($row['hint'])<span class="block truncate text-[12.5px] text-[#64748b]">{{ $row['hint'] }}</span>@endisset
                                @if ($row['id'] === 'card')
                                    <span class="mt-1.5 flex gap-1">@foreach ($row['marks'] as $mark)<x-payment-mark :name="$mark" size="sm" />@endforeach</span>
                                @endif
                            </span>
                            @if ($row['id'] !== 'card')
                                <x-payment-mark :name="$row['marks'][0]" size="sm" />
                            @endif
                            <x-lucide-chevron-right class="h-5 w-5 text-[#cbd5e1] transition group-hover:text-[#0f172a]" />
                        </button>
                    @endforeach

                    <button type="button" x-show="allowCash" @click="pick('efecty')"
                        class="group flex w-full items-center gap-3.5 rounded-2xl border border-[#e3e8ef] p-3.5 text-left transition hover:border-[#0b1736] hover:shadow-[0_6px_20px_-10px_rgba(15,23,42,0.35)]">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#f4f6f9] text-[#0f172a]"><x-lucide-banknote class="h-5 w-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[14.5px] font-bold">Efectivo</span>
                            <span class="block truncate text-[12.5px] text-[#64748b]">Paga en puntos Efecty con un código</span>
                        </span>
                        <x-payment-mark name="efecty" size="sm" />
                        <x-lucide-chevron-right class="h-5 w-5 text-[#cbd5e1] transition group-hover:text-[#0f172a]" />
                    </button>

                    <p x-show="error" x-text="error" class="pt-1 text-[13px] font-semibold text-[#dc2626]"></p>
                </div>

                {{-- ================= Tarjeta ================= --}}
                <form x-show="step === 'card'" @submit.prevent="submitCard()" class="space-y-4" autocomplete="off" novalidate>
                    {{-- Vista de la tarjeta --}}
                    <div class="relative mx-auto aspect-[1.7/1] w-full max-w-[340px] overflow-hidden rounded-2xl p-5 [@media(max-height:820px)]:max-w-[270px] [@media(max-height:820px)]:p-4 text-[#ffffff] shadow-[0_18px_40px_-16px_rgba(15,23,42,0.7)] transition-[background] duration-500"
                        :style="{
                            visa: 'background:linear-gradient(135deg,#1a2a6c 0%,#2b4fb8 55%,#3b82f6 100%)',
                            mastercard: 'background:linear-gradient(135deg,#1c1c1c 0%,#3a3a3a 60%,#5a4632 100%)',
                            amex: 'background:linear-gradient(135deg,#0f5e8c 0%,#2e77bc 60%,#6bb3e6 100%)',
                            diners: 'background:linear-gradient(135deg,#0a3d62 0%,#1e6091 100%)'
                        }[brand] || 'background:linear-gradient(135deg,#334155 0%,#0f172a 100%)'">
                        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-[#ffffff]/10"></div>
                        <div class="absolute -bottom-20 -left-10 h-48 w-48 rounded-full bg-[#ffffff]/5"></div>
                        <div class="relative flex h-full flex-col justify-between">
                            <div class="flex items-start justify-between">
                                <span class="h-8 w-11 rounded-md bg-gradient-to-br from-[#f6e27a] to-[#c9a227] opacity-90"></span>
                                <span class="text-[20px] font-black italic" x-show="brand === 'visa'">VISA</span>
                                <span class="flex" x-show="brand === 'mastercard'"><span class="h-7 w-7 rounded-full bg-[#eb001b]"></span><span class="-ml-3 h-7 w-7 rounded-full bg-[#f79e1b]/90"></span></span>
                                <span class="text-[15px] font-black" x-show="brand === 'amex'">AMEX</span>
                                <span class="text-[15px] font-black" x-show="brand === 'diners'">Diners Club</span>
                            </div>
                            <p class="font-mono text-[19px] tracking-[0.14em] [@media(max-height:820px)]:text-[15px] [text-shadow:0_1px_2px_rgba(0,0,0,0.3)]" x-text="form.number || '•••• •••• •••• ••••'"></p>
                            <div class="flex items-end justify-between text-[11px] uppercase">
                                <div class="min-w-0"><p class="text-[9px] text-[#ffffff]/60">Titular</p><p class="truncate font-semibold tracking-wide" x-text="form.holder || 'NOMBRE APELLIDO'"></p></div>
                                <div class="text-right"><p class="text-[9px] text-[#ffffff]/60">Vence</p><p class="font-mono font-semibold" x-text="form.expiry || 'MM/AA'"></p></div>
                            </div>
                        </div>
                    </div>

                    <label class="block">
                        <span class="{{ $label }}">Número de la tarjeta</span>
                        <span class="relative block">
                            <input type="text" inputmode="numeric" x-model="form.number" @input="formatCardNumber()" placeholder="0000 0000 0000 0000" class="{{ $input }} pr-16 font-mono tracking-wider" />
                            <span class="absolute right-3 top-1/2 -translate-y-1/2">
                                <template x-if="brand === 'visa'"><x-payment-mark name="visa" size="sm" /></template>
                                <template x-if="brand === 'mastercard'"><x-payment-mark name="mastercard" size="sm" /></template>
                                <template x-if="brand === 'amex'"><x-payment-mark name="amex" size="sm" /></template>
                                <template x-if="brand === 'diners'"><x-payment-mark name="diners" size="sm" /></template>
                            </span>
                        </span>
                    </label>
                    <label class="block">
                        <span class="{{ $label }}">Nombre en la tarjeta</span>
                        <input type="text" x-model="form.holder" @input="form.holder = form.holder.toUpperCase()" placeholder="Como aparece en la tarjeta" class="{{ $input }}" />
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block">
                            <span class="{{ $label }}">Vencimiento</span>
                            <input type="text" inputmode="numeric" x-model="form.expiry" @input="formatExpiry()" placeholder="MM/AA" class="{{ $input }} font-mono" />
                        </label>
                        <label class="block">
                            <span class="{{ $label }} flex items-center gap-1">CVV <x-lucide-info class="h-3.5 w-3.5 text-[#94a3b8]" /></span>
                            <input type="password" inputmode="numeric" maxlength="4" x-model="form.cvc" placeholder="•••" class="{{ $input }} font-mono" />
                        </label>
                    </div>
                    <label class="block">
                        <span class="{{ $label }}">Cuotas</span>
                        <select x-model.number="form.installments" class="{{ $input }} appearance-none bg-[url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2216%22 height=%2216%22 fill=%22none%22 stroke=%22%2364748b%22 stroke-width=%222%22><path d=%22M4 6l4 4 4-4%22/></svg>')] bg-[length:16px] bg-[right_14px_center] bg-no-repeat">
                            @foreach ([1, 2, 3, 4, 6, 9, 12, 18, 24, 36] as $n)
                                <option value="{{ $n }}">{{ $n }} {{ $n === 1 ? 'cuota' : 'cuotas' }}</option>
                            @endforeach
                        </select>
                        <span x-show="form.installments > 1" class="mt-1 block text-[12px] text-[#64748b]"><span x-text="form.installments"></span> cuotas de aprox. <b x-text="installmentValue"></b> (según tu banco)</span>
                    </label>
                    <p x-show="error" x-text="error" class="text-[13px] font-semibold text-[#dc2626]"></p>
                    <button type="submit" class="{{ $primary }}"><x-lucide-lock class="h-4 w-4" /> <span x-text="'Pagar ' + money"></span></button>
                </form>

                {{-- ================= PSE ================= --}}
                <form x-show="step === 'pse'" @submit.prevent="submitPse()" class="space-y-4" novalidate>
                    <div class="flex items-center gap-3">
                        <x-payment-mark name="pse" />
                        <div class="leading-tight"><p class="text-[15px] font-bold">Pagos Seguros en Línea</p><p class="text-[12.5px] text-[#64748b]">Débito desde tu cuenta bancaria</p></div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-[#f4f6f9] p-1">
                        <button type="button" @click="form.personType = 'natural'" :class="form.personType === 'natural' ? 'bg-[#ffffff] shadow-sm text-[#0f172a]' : 'text-[#64748b]'" class="h-10 rounded-lg text-[13.5px] font-semibold transition">Persona natural</button>
                        <button type="button" @click="form.personType = 'juridica'" :class="form.personType === 'juridica' ? 'bg-[#ffffff] shadow-sm text-[#0f172a]' : 'text-[#64748b]'" class="h-10 rounded-lg text-[13.5px] font-semibold transition">Persona jurídica</button>
                    </div>
                    <label class="block">
                        <span class="{{ $label }}">Banco</span>
                        <select x-model="form.bank" class="{{ $input }}">
                            <option value="">Selecciona tu banco</option>
                            <template x-for="name in banks" :key="name"><option :value="name" x-text="name"></option></template>
                        </select>
                    </label>
                    <div class="grid grid-cols-[110px_1fr] gap-3">
                        <label class="block">
                            <span class="{{ $label }}">Documento</span>
                            <select x-model="form.docType" class="{{ $input }} px-3">
                                <option value="CC">C.C.</option><option value="CE">C.E.</option><option value="NIT">NIT</option><option value="PP">Pasaporte</option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="{{ $label }}">Número</span>
                            <input type="text" inputmode="numeric" x-model="form.docNumber" placeholder="Número de documento" class="{{ $input }}" />
                        </label>
                    </div>
                    <label class="block">
                        <span class="{{ $label }}">Correo electrónico</span>
                        <input type="email" x-model="form.email" placeholder="tucorreo@ejemplo.com" class="{{ $input }}" />
                    </label>
                    <p x-show="error" x-text="error" class="text-[13px] font-semibold text-[#dc2626]"></p>
                    <button type="submit" class="{{ $primary }}">Continuar al banco <x-lucide-arrow-right class="h-4 w-4" /></button>
                </form>

                {{-- ================= Nequi ================= --}}
                <form x-show="step === 'nequi_push'" @submit.prevent="submitNequi()" class="space-y-4" novalidate>
                    <div class="flex items-center gap-3">
                        <x-payment-mark name="nequi" />
                        <div class="leading-tight"><p class="text-[15px] font-bold">Paga con Nequi</p><p class="text-[12.5px] text-[#64748b]">Te llegará una notificación para aceptar</p></div>
                    </div>
                    <label class="block">
                        <span class="{{ $label }}">Número de celular Nequi</span>
                        <span class="relative block">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[15px] font-semibold text-[#64748b]">+57</span>
                            <input type="tel" inputmode="numeric" maxlength="10" x-model="form.phone" placeholder="300 000 0000" class="{{ $input }} pl-14 font-mono tracking-wider" />
                        </span>
                    </label>
                    <ol class="space-y-2 rounded-xl bg-[#f7f5fb] p-4 text-[13px] text-[#3b2a63]">
                        <li class="flex gap-2"><b>1.</b> Te enviamos una solicitud de pago a tu Nequi.</li>
                        <li class="flex gap-2"><b>2.</b> Abre la notificación o entra a tu app.</li>
                        <li class="flex gap-2"><b>3.</b> Acepta el pago y listo.</li>
                    </ol>
                    <p x-show="error" x-text="error" class="text-[13px] font-semibold text-[#dc2626]"></p>
                    <button type="submit" class="{{ $primary }}" style="background:#200a4f">Enviar solicitud de pago</button>
                </form>

                {{-- ================= Bancolombia ================= --}}
                <form x-show="step === 'bancolombia'" @submit.prevent="submitBancolombia()" class="space-y-4" novalidate>
                    <div class="flex items-center gap-3">
                        <x-payment-mark name="bancolombia" />
                        <div class="leading-tight"><p class="text-[15px] font-bold">Botón de pago Bancolombia</p><p class="text-[12.5px] text-[#64748b]">Cuentas de ahorros o corriente</p></div>
                    </div>
                    <p class="rounded-xl bg-[#fffbe6] p-4 text-[13px] leading-relaxed text-[#5c4b00]">Te llevaremos a la Sucursal Virtual Personas de Bancolombia para que autorices el pago con tu clave dinámica.</p>
                    <button type="submit" class="{{ $primary }}" style="background:#111111">Ir a Bancolombia <x-lucide-arrow-right class="h-4 w-4" /></button>
                </form>

                {{-- ================= Daviplata ================= --}}
                <form x-show="step === 'daviplata_otp'" @submit.prevent="submitDaviplata()" class="space-y-4" novalidate>
                    <div class="flex items-center gap-3">
                        <x-payment-mark name="daviplata" />
                        <div class="leading-tight"><p class="text-[15px] font-bold">Paga con DaviPlata</p><p class="text-[12.5px] text-[#64748b]">Confirmas con un código por SMS</p></div>
                    </div>
                    <div class="grid grid-cols-[110px_1fr] gap-3">
                        <label class="block">
                            <span class="{{ $label }}">Documento</span>
                            <select x-model="form.docType" class="{{ $input }} px-3"><option value="CC">C.C.</option><option value="CE">C.E.</option><option value="TI">T.I.</option></select>
                        </label>
                        <label class="block">
                            <span class="{{ $label }}">Número</span>
                            <input type="text" inputmode="numeric" x-model="form.docNumber" :readonly="!!sentCode" placeholder="Número de documento" class="{{ $input }}" />
                        </label>
                    </div>
                    <label class="block">
                        <span class="{{ $label }}">Celular DaviPlata</span>
                        <span class="relative block">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-[15px] font-semibold text-[#64748b]">+57</span>
                            <input type="tel" inputmode="numeric" maxlength="10" x-model="form.phone" :readonly="!!sentCode" placeholder="300 000 0000" class="{{ $input }} pl-14 font-mono tracking-wider" />
                        </span>
                    </label>
                    <label x-show="sentCode" class="block">
                        <span class="{{ $label }}">Código de 6 dígitos</span>
                        <input type="text" inputmode="numeric" maxlength="6" x-model="form.code" placeholder="––––––" class="{{ $input }} text-center font-mono text-[20px] tracking-[0.6em]" />
                        <span class="mt-1.5 flex justify-between text-[12px] text-[#64748b]">
                            <span>Enviado a <b x-text="mask(form.phone)"></b></span>
                            <span x-show="countdown > 0">Vence en <b x-text="countdownText"></b></span>
                        </span>
                    </label>
                    <p x-show="error" x-text="error" class="text-[13px] font-semibold text-[#dc2626]"></p>
                    <button type="submit" class="{{ $primary }}" style="background:#ed1c24" x-text="sentCode ? 'Confirmar pago' : 'Enviar código'"></button>
                </form>

                {{-- ================= Efecty ================= --}}
                <form x-show="step === 'efecty'" @submit.prevent="submitEfecty()" class="space-y-4" novalidate>
                    <div class="flex items-center gap-3">
                        <x-payment-mark name="efecty" />
                        <div class="leading-tight"><p class="text-[15px] font-bold">Paga en efectivo</p><p class="text-[12.5px] text-[#64748b]">En cualquier punto Efecty del país</p></div>
                    </div>
                    <ol class="space-y-2 rounded-xl bg-[#fffbe6] p-4 text-[13px] text-[#5c4b00]">
                        <li class="flex gap-2"><b>1.</b> Genera tu código de pago.</li>
                        <li class="flex gap-2"><b>2.</b> Acércate a un punto Efecty con el convenio y el código.</li>
                        <li class="flex gap-2"><b>3.</b> Tu saldo se abona cuando se registre el pago.</li>
                    </ol>
                    <button type="submit" class="{{ $primary }}">Generar código de pago</button>
                </form>

                {{-- ================= Redirección al banco ================= --}}
                <div x-show="step === 'redirect'" class="flex flex-col items-center py-10 text-center">
                    <div class="relative h-16 w-16">
                        <div class="absolute inset-0 rounded-full border-[3px] border-[#e2e8f0]"></div>
                        <div class="absolute inset-0 animate-spin rounded-full border-[3px] border-transparent" :style="'border-top-color:' + (bankColors[0] === '#fdda24' ? '#111111' : bankColors[0])"></div>
                        <x-lucide-landmark class="absolute inset-0 m-auto h-6 w-6 text-[#334155]" />
                    </div>
                    <p class="mt-5 text-[16px] font-bold" x-text="processingText"></p>
                    <p class="mt-1 text-[13px] text-[#64748b]">No cierres ni recargues esta ventana.</p>
                </div>

                {{-- ================= Portal del banco ================= --}}
                <form x-show="step === 'bank'" @submit.prevent="confirmBank(true)" class="-mx-5 -my-5 sm:-mx-6" novalidate>
                    <div class="flex items-center justify-between px-5 py-3.5 sm:px-6" :style="'background:' + bankColors[0] + ';color:' + bankColors[1]">
                        <span class="flex items-center gap-2 text-[15px] font-black"><x-lucide-landmark class="h-5 w-5" /> <span x-text="bankName"></span></span>
                        <span class="flex items-center gap-1 text-[11px] font-semibold opacity-80"><x-lucide-lock class="h-3 w-3" /> Sitio seguro</span>
                    </div>
                    <div class="space-y-4 px-5 py-5 sm:px-6">
                        <div>
                            <p class="text-[16px] font-bold">Autoriza tu pago</p>
                            <p class="text-[12.5px] text-[#64748b]" x-text="method === 'pse' ? 'Pago PSE · Portal transaccional' : 'Sucursal Virtual Personas'"></p>
                        </div>
                        <dl class="divide-y divide-[#eef1f5] rounded-xl border border-[#e3e8ef] text-[13.5px]">
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-[#64748b]">Comercio</dt><dd class="font-semibold">COMERCITY</dd></div>
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-[#64748b]">Valor</dt><dd class="font-bold" x-text="money"></dd></div>
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-[#64748b]">Producto</dt><dd>Cuenta de ahorros</dd></div>
                            <div class="flex justify-between px-4 py-2.5"><dt class="text-[#64748b]">Referencia</dt><dd class="font-mono text-[12px]" x-text="reference.slice(-10)"></dd></div>
                        </dl>
                        <label class="block">
                            <span class="{{ $label }}">Clave dinámica</span>
                            <input type="text" inputmode="numeric" maxlength="6" x-model="form.code" placeholder="––––––" class="{{ $input }} text-center font-mono text-[20px] tracking-[0.6em]" />
                            <span class="mt-1.5 flex justify-between text-[12px] text-[#64748b]"><span>Te la enviamos por mensaje de texto</span><span>Sesión: <b x-text="countdownText"></b></span></span>
                        </label>
                        <p x-show="error" x-text="error" class="text-[13px] font-semibold text-[#dc2626]"></p>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" @click="confirmBank(false)" class="{{ $ghost }}">Cancelar pago</button>
                            <button type="submit" class="{{ $primary }}" :style="'background:' + (bankColors[0] === '#fdda24' ? '#111111' : bankColors[0])">Autorizar</button>
                        </div>
                    </div>
                </form>

                {{-- ================= 3D Secure (tarjeta) ================= --}}
                <form x-show="step === 'secure'" @submit.prevent="confirmSecure()" class="space-y-4" novalidate>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-[15px] font-bold"><x-lucide-shield-check class="h-5 w-5 text-[#059669]" /> Verificación de tu banco</span>
                        <template x-if="brand === 'visa'"><x-payment-mark name="visa" size="sm" /></template>
                        <template x-if="brand === 'mastercard'"><x-payment-mark name="mastercard" size="sm" /></template>
                        <template x-if="brand === 'amex'"><x-payment-mark name="amex" size="sm" /></template>
                        <template x-if="brand === 'diners'"><x-payment-mark name="diners" size="sm" /></template>
                    </div>
                    <p class="text-[13.5px] text-[#475569]">Para proteger tu compra, tu banco te envió un código de verificación por mensaje de texto al celular registrado.</p>
                    <dl class="divide-y divide-[#eef1f5] rounded-xl border border-[#e3e8ef] text-[13.5px]">
                        <div class="flex justify-between px-4 py-2.5"><dt class="text-[#64748b]">Comercio</dt><dd class="font-semibold">COMERCITY</dd></div>
                        <div class="flex justify-between px-4 py-2.5"><dt class="text-[#64748b]">Monto</dt><dd class="font-bold" x-text="money"></dd></div>
                        <div class="flex justify-between px-4 py-2.5"><dt class="text-[#64748b]">Tarjeta</dt><dd class="font-mono" x-text="'•••• ' + last4"></dd></div>
                    </dl>
                    <label class="block">
                        <span class="{{ $label }}">Código de verificación</span>
                        <input type="text" inputmode="numeric" maxlength="6" x-model="form.code" placeholder="––––––" class="{{ $input }} text-center font-mono text-[20px] tracking-[0.6em]" />
                        <span class="mt-1.5 flex justify-between text-[12px] text-[#64748b]"><span>¿No te llegó? Espera unos segundos.</span><span>Vence en <b x-text="countdownText"></b></span></span>
                    </label>
                    <p x-show="error" x-text="error" class="text-[13px] font-semibold text-[#dc2626]"></p>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" @click="declineWith('Cancelaste la verificación de la tarjeta.')" class="{{ $ghost }}">Cancelar</button>
                        <button type="submit" class="{{ $primary }}">Confirmar</button>
                    </div>
                </form>

                {{-- ================= Esperando Nequi ================= --}}
                <div x-show="step === 'nequi_wait'" class="flex flex-col items-center py-4 text-center">
                    <div class="relative flex h-24 w-24 items-center justify-center">
                        <span class="absolute inset-0 animate-ping rounded-full bg-[#da0081]/15"></span>
                        <span class="relative flex h-20 w-20 items-center justify-center rounded-[22px] text-[16px] font-black lowercase text-[#ffffff]" style="background:#200a4f">nequi</span>
                    </div>
                    <p class="mt-5 text-[17px] font-bold">Acepta el pago en tu Nequi</p>
                    <p class="mt-1 max-w-[300px] text-[13.5px] text-[#64748b]">Enviamos una solicitud de <b class="text-[#0f172a]" x-text="money"></b> al celular <b class="text-[#0f172a]" x-text="mask(form.phone)"></b>.</p>
                    <div class="mt-5 flex items-center gap-2 rounded-full bg-[#f4f6f9] px-4 py-2 text-[13px] text-[#334155]">
                        <x-lucide-clock class="h-4 w-4" /> Tienes <b x-text="countdownText"></b> para aceptarla
                    </div>
                    <button type="button" @click="hideToast(); declineWith('Cancelaste el pago con Nequi.')" class="mt-5 text-[13px] font-semibold text-[#64748b] underline-offset-2 hover:underline">Cancelar pago</button>
                </div>

                {{-- ================= Procesando ================= --}}
                <div x-show="step === 'processing'" class="flex flex-col items-center py-12 text-center">
                    <div class="h-14 w-14 animate-spin rounded-full border-[3px] border-[#e2e8f0] border-t-[#0b1736]"></div>
                    <p class="mt-5 text-[16px] font-bold" x-text="processingText"></p>
                    <p class="mt-1 text-[13px] text-[#64748b]">Esto puede tardar unos segundos.</p>
                </div>

                {{-- ================= Resultado ================= --}}
                <template x-if="step === 'result' && result">
                    <div class="text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full"
                            :class="{ APPROVED: 'bg-[#dcfce7] text-[#16a34a]', DECLINED: 'bg-[#fee2e2] text-[#dc2626]', PENDING: 'bg-[#fef3c7] text-[#b45309]' }[result.status]">
                            <template x-if="result.status === 'APPROVED'"><x-lucide-check class="h-8 w-8 stroke-[3]" /></template>
                            <template x-if="result.status === 'DECLINED'"><x-lucide-x class="h-8 w-8 stroke-[3]" /></template>
                            <template x-if="result.status === 'PENDING'"><x-lucide-clock class="h-8 w-8 stroke-[2.5]" /></template>
                        </div>
                        <p class="mt-4 text-[20px] font-black" x-text="{ APPROVED: '¡Pago exitoso!', DECLINED: 'Pago rechazado', PENDING: 'Pago pendiente' }[result.status]"></p>
                        <p class="mx-auto mt-1 max-w-[320px] text-[13.5px] text-[#64748b]"
                            x-text="{ APPROVED: 'Tu pago fue aprobado. Encuentras el movimiento en Mi saldo.', DECLINED: result.reason, PENDING: 'Paga en cualquier punto Efecty antes de 48 horas con estos datos.' }[result.status]"></p>

                        <div x-show="result.status === 'PENDING'" class="mt-4 rounded-2xl border-2 border-dashed border-[#f5c400] bg-[#fffbe6] p-4 text-left text-[13.5px]">
                            <div class="flex justify-between py-1"><span class="text-[#7a6500]">Convenio</span><b class="font-mono">110342</b></div>
                            <div class="flex justify-between py-1"><span class="text-[#7a6500]">Código de pago</span><b class="font-mono text-[16px]" x-text="(result.detail || '').replace('Código ', '')"></b></div>
                            <div class="flex justify-between py-1"><span class="text-[#7a6500]">Valor</span><b x-text="money"></b></div>
                        </div>

                        <dl class="mt-4 divide-y divide-[#eef1f5] rounded-2xl border border-[#e3e8ef] text-left text-[13px]">
                            <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-[#64748b]">Transacción</dt><dd class="font-mono text-[12px]" x-text="result.reference"></dd></div>
                            <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-[#64748b]">Medio de pago</dt><dd class="text-right font-medium" x-text="methodLabel"></dd></div>
                            <div x-show="result.detail && result.status !== 'PENDING'" class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-[#64748b]">Detalle</dt><dd class="text-right" x-text="result.detail"></dd></div>
                            <div x-show="method === 'card' && result.status === 'APPROVED'" class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-[#64748b]">Cuotas</dt><dd x-text="form.installments"></dd></div>
                            <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-[#64748b]">Fecha</dt><dd x-text="result.date"></dd></div>
                            <div class="flex justify-between gap-3 px-4 py-2.5"><dt class="text-[#64748b]">Valor</dt><dd class="font-bold" x-text="money"></dd></div>
                        </dl>

                        <div class="mt-5 grid gap-3" :class="result.status === 'DECLINED' ? 'grid-cols-2' : ''">
                            <button type="button" x-show="result.status === 'DECLINED'" @click="retry()" class="{{ $ghost }}">Intentar de nuevo</button>
                            <button type="button" @click="close()" class="{{ $primary }}"
                                x-text="result.status === 'APPROVED' ? (onPaid ? 'Continuar' : 'Finalizar') : (result.status === 'PENDING' ? 'Entendido' : 'Cerrar')"></button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Pie de seguridad --}}
            <div class="rounded-b-[28px] border-t border-[#eef1f5] bg-[#fafbfc] px-5 py-3 sm:px-6">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex items-center gap-1.5 text-[11.5px] font-medium text-[#64748b]"><x-lucide-shield-check class="h-4 w-4 text-[#059669]" /> Conexión segura y cifrada</span>
                    <span class="flex gap-1">
                        <x-payment-mark name="visa" size="sm" />
                        <x-payment-mark name="mastercard" size="sm" />
                        <x-payment-mark name="pse" size="sm" />
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
