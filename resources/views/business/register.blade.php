@extends('layouts.app')

@section('title', 'Registra tu Negocio · Servi-Go')

@php($registered = session('business_registered'))

@section('content')
<div class="max-w-4xl mx-auto pb-16" x-data="registerBusiness({ step: @js($errors->any() ? 3 : 1) })">
    {{-- Header Banner --}}
    <div class="bg-gradient-to-r from-[#1b120c] via-[#151515] to-[#121217] rounded-3xl border border-white/10 p-8 mb-8 shadow-2xl relative overflow-hidden">
        <div class="absolute top-0 right-0 w-80 h-80 bg-[#ff6b00]/10 rounded-full blur-3xl -mr-20 -mt-20 pointer-events-none"></div>

        <div class="relative z-10">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-[#ff6b00]/10 border border-[#ff6b00]/30 text-[#ff6b00] text-xs font-bold uppercase tracking-wider mb-4">
                <x-lucide-shield-check class="w-4 h-4" />
                <span>Registro con Verificación de Seguridad</span>
            </div>

            <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight leading-tight mb-3">
                Registra tu Negocio en <span class="text-[#ff6b00]">Servi-Go</span>
            </h1>
            <p class="text-gray-400 text-sm sm:text-base max-w-2xl leading-relaxed">
                Conecta con clientes de Yaguará y del departamento del Huila. Solicitamos documentación oficial para proteger a tu negocio de suplantaciones y otorgarte el distintivo de <strong class="text-white">Negocio Verificado</strong>.
            </p>
        </div>

        {{-- Step Indicator --}}
        <div class="grid grid-cols-3 gap-3 mt-8 pt-6 border-t border-white/5">
            <div :class="currentStep === 1 ? 'bg-[#ff6b00]/15 border-[#ff6b00]/40 text-white' : 'bg-[#222]/40 border-white/5 text-gray-400'" class="p-3 rounded-2xl border transition-all">
                <span class="text-[10px] font-bold block uppercase tracking-wider opacity-80">Paso 1</span>
                <span class="text-xs sm:text-sm font-semibold flex items-center mt-0.5">
                    <x-lucide-store class="w-4 h-4 mr-1.5 hidden sm:inline" /> Datos del Negocio
                </span>
            </div>
            <div :class="currentStep === 2 ? 'bg-[#ff6b00]/15 border-[#ff6b00]/40 text-white' : 'bg-[#222]/40 border-white/5 text-gray-400'" class="p-3 rounded-2xl border transition-all">
                <span class="text-[10px] font-bold block uppercase tracking-wider opacity-80">Paso 2</span>
                <span class="text-xs sm:text-sm font-semibold flex items-center mt-0.5">
                    <x-lucide-credit-card class="w-4 h-4 mr-1.5 hidden sm:inline" /> Métodos de Pago
                </span>
            </div>
            <div :class="currentStep === 3 ? 'bg-[#ff6b00]/15 border-[#ff6b00]/40 text-white' : 'bg-[#222]/40 border-white/5 text-gray-400'" class="p-3 rounded-2xl border transition-all">
                <span class="text-[10px] font-bold block uppercase tracking-wider opacity-80">Paso 3</span>
                <span class="text-xs sm:text-sm font-semibold flex items-center mt-0.5">
                    <x-lucide-shield-check class="w-4 h-4 mr-1.5 hidden sm:inline" /> Documentación KYC
                </span>
            </div>
        </div>
    </div>

    @if ($registered)
        <div class="bg-[#151515] border border-green-500/30 rounded-3xl p-8 text-center shadow-2xl animate-in zoom-in-95">
            <div class="w-20 h-20 bg-green-500/20 text-green-400 rounded-full flex items-center justify-center mx-auto mb-6 border border-green-500/30">
                <x-lucide-check-circle-2 class="w-10 h-10" />
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold text-white mb-2">¡Solicitud de Registro Recibida!</h2>
            <p class="text-gray-300 max-w-lg mx-auto text-sm leading-relaxed mb-6">
                Hemos recibido los datos de <strong class="text-white">{{ $registered['name'] }}</strong> junto con la documentación de seguridad.
            </p>

            <div class="bg-[#222] border border-white/5 rounded-2xl p-4 max-w-md mx-auto text-left mb-8 space-y-2 text-xs text-gray-400">
                <div class="flex items-center text-green-400 font-semibold mb-1">
                    <x-lucide-shield-check class="w-4 h-4 mr-2" /> Protocolo de Verificación Activo
                </div>
                <p>• Nuestro equipo revisará el RUT, Cédula y antecedentes en un plazo máximo de 24 horas hábiles.</p>
                <p>• Al ser aprobado, se generará automáticamente tu usuario corporativo (ej. <strong class="text-white">tunegocio@servi-go.com</strong>) y una contraseña temporal.</p>
                <p>• Te enviaremos estas credenciales por WhatsApp para que inicies sesión y configures tu catálogo.</p>
            </div>

            <a
                href="{{ $registered['url'] }}"
                class="inline-flex items-center px-6 py-3 bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-bold rounded-full text-sm transition-all shadow-lg shadow-[#ff6b00]/20"
            >
                Ver Vista Previa de tu Perfil <x-lucide-arrow-right class="w-4 h-4 ml-2" />
            </a>
        </div>
    @else
        <form method="POST" action="{{ route('business.store') }}" enctype="multipart/form-data" @submit="submitting = true" class="space-y-8">
            @csrf

            @if ($errors->any())
                <div class="bg-red-500/10 border border-red-500/30 text-red-400 p-4 rounded-2xl text-xs font-semibold space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>• {{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- STEP 1: Datos del Negocio --}}
            <div x-show="currentStep === 1" class="mb-0! bg-[#151515] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl animate-in fade-in">
                <div class="flex items-center justify-between pb-4 border-b border-white/5">
                    <div>
                        <h2 class="text-xl font-bold text-white">1. Información del Establecimiento</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Datos públicos que verán los clientes en el directorio</p>
                    </div>
                    <x-lucide-building-2 class="w-6 h-6 text-[#ff6b00]" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Nombre Comercial *</label>
                        <input
                            type="text"
                            name="businessName"
                            required
                            value="{{ old('businessName') }}"
                            placeholder="Ej. Asadero El Buen Sabor"
                            class="w-full bg-[#222] border border-white/10 rounded-xl p-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">NIT o Cédula del Titular *</label>
                        <input
                            type="text"
                            name="nit"
                            required
                            value="{{ old('nit') }}"
                            placeholder="Ej. 901.234.567-8"
                            class="w-full bg-[#222] border border-white/10 rounded-xl p-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Categoría *</label>
                        <select
                            name="category"
                            class="w-full bg-[#222] border border-white/10 rounded-xl p-3 text-sm text-white focus:outline-none focus:border-[#ff6b00]"
                        >
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Teléfono o WhatsApp Comercial *</label>
                        <div class="relative">
                            <x-lucide-phone class="w-4 h-4 text-gray-500 absolute left-3 top-3.5" />
                            <input
                                type="tel"
                                name="phone"
                                required
                                value="{{ old('phone') }}"
                                placeholder="Ej. 315 123 4567"
                                class="w-full bg-[#222] border border-white/10 rounded-xl p-3 pl-10 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                            />
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Dirección Física en Yaguará / Huila *</label>
                        <div class="relative">
                            <x-lucide-map-pin class="w-4 h-4 text-gray-500 absolute left-3 top-3.5" />
                            <input
                                type="text"
                                name="address"
                                required
                                value="{{ old('address') }}"
                                placeholder="Ej. Carrera 5 # 4-20, Parque Principal, Yaguará"
                                class="w-full bg-[#222] border border-white/10 rounded-xl p-3 pl-10 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                            />
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Horario de Atención</label>
                        <div class="relative">
                            <x-lucide-clock class="w-4 h-4 text-gray-500 absolute left-3 top-3.5" />
                            <input
                                type="text"
                                name="schedule"
                                value="{{ old('schedule', 'Lunes a Domingo: 8:00 AM - 8:00 PM') }}"
                                placeholder="Ej. Lunes a Sábado de 7:00 AM a 7:00 PM"
                                class="w-full bg-[#222] border border-white/10 rounded-xl p-3 pl-10 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                            />
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-300 uppercase tracking-wider mb-2">Descripción del Negocio</label>
                        <textarea
                            rows="3"
                            name="description"
                            placeholder="Describe los productos, servicios o especialidades que ofreces..."
                            class="w-full bg-[#222] border border-white/10 rounded-xl p-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-[#ff6b00]"
                        >{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end pt-4">
                    <button
                        type="button"
                        @click="goTo(2)"
                        class="px-6 py-3 bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-bold rounded-full text-sm transition-all flex items-center"
                    >
                        Continuar a Métodos de Pago <x-lucide-arrow-right class="w-4 h-4 ml-2" />
                    </button>
                </div>
            </div>

            {{-- STEP 2: Métodos de Pago --}}
            <div x-show="currentStep === 2" x-cloak class="mb-0! bg-[#151515] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl animate-in fade-in">
                <div class="flex items-center justify-between pb-4 border-b border-white/5">
                    <div>
                        <h2 class="text-xl font-bold text-white">2. Canales de Cobro y Pagos</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Selecciona los métodos que tus clientes podrán elegir en el carrito</p>
                    </div>
                    <x-lucide-credit-card class="w-6 h-6 text-[#ff6b00]" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ([
                        ['key' => 'nequi', 'label' => 'Nequi', 'sub' => 'Cobro rápido por celular y código QR', 'bg' => 'border-[#400B96]/40 bg-[#190445]/20'],
                        ['key' => 'daviplata', 'label' => 'Daviplata', 'sub' => 'Monedero digital Davivienda', 'bg' => 'border-[#E70012]/40 bg-[#E70012]/10'],
                        ['key' => 'bancos', 'label' => 'Transferencia Bancaria', 'sub' => 'Bancolombia, Banco de Bogotá, etc.', 'bg' => 'border-blue-500/40 bg-blue-500/10'],
                        ['key' => 'efectivo', 'label' => 'Efectivo Contra Entrega', 'sub' => 'Pago al momento de recibir el pedido/servicio', 'bg' => 'border-green-500/40 bg-green-500/10'],
                    ] as $item)
                        <label
                            :class="payments.{{ $item['key'] }} ? 'ring-2 ring-[#ff6b00]' : 'opacity-60'"
                            class="flex items-start space-x-3 p-4 rounded-2xl border cursor-pointer transition-all {{ $item['bg'] }}"
                        >
                            <input type="hidden" name="accept_{{ $item['key'] }}" value="0">
                            <input
                                type="checkbox"
                                name="accept_{{ $item['key'] }}"
                                value="1"
                                x-model="payments.{{ $item['key'] }}"
                                class="mt-1 w-4 h-4 text-[#ff6b00] rounded focus:ring-0"
                            />
                            <div>
                                <span class="font-bold text-white text-sm block">{{ $item['label'] }}</span>
                                <span class="text-xs text-gray-400 block mt-0.5">{{ $item['sub'] }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div class="flex justify-between pt-4">
                    <button
                        type="button"
                        @click="goTo(1)"
                        class="px-6 py-3 bg-white/5 hover:bg-white/10 text-gray-300 font-bold rounded-full text-sm transition-all"
                    >
                        Atrás
                    </button>
                    <button
                        type="button"
                        @click="goTo(3)"
                        class="px-6 py-3 bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-bold rounded-full text-sm transition-all flex items-center"
                    >
                        Continuar a Documentación <x-lucide-arrow-right class="w-4 h-4 ml-2" />
                    </button>
                </div>
            </div>

            {{-- STEP 3: Documentación KYC y Seguridad --}}
            <div x-show="currentStep === 3" x-cloak class="bg-[#151515] border border-white/5 rounded-3xl p-6 sm:p-8 space-y-6 shadow-xl animate-in fade-in">
                <div class="flex items-center justify-between pb-4 border-b border-white/5">
                    <div>
                        <h2 class="text-xl font-bold text-white flex items-center gap-2">
                            <x-lucide-shield-check class="w-5 h-5 text-green-400" />
                            3. Documentación Oficial de Seguridad
                        </h2>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Adjunta los documentos recomendados para garantizar la total legitimidad de tu negocio.
                        </p>
                    </div>
                    <x-lucide-lock class="w-6 h-6 text-green-400" />
                </div>

                {{-- Informative Security Notice --}}
                <div class="p-4 bg-green-500/10 border border-green-500/20 rounded-2xl flex items-start space-x-3 text-xs text-green-200">
                    <x-lucide-shield-check class="w-5 h-5 text-green-400 flex-shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold block text-white mb-0.5">Compromiso de Privacidad y Cumplimiento Normativo</span>
                        Tus documentos son almacenados de forma encriptada bajo la Ley 1581 de 2012 (Habeas Data). Únicamente son evaluados por el equipo de cumplimiento para evitar fraudes y fraudes bancarios.
                    </div>
                </div>

                {{-- Document List Uploaders --}}
                <div class="space-y-4">
                    @foreach ($documents as $doc)
                        <div class="p-4 bg-[#222] border border-white/5 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-white/10 transition-colors">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2">
                                    <x-lucide-file-text class="w-4 h-4 text-[#ff6b00]" />
                                    <h4 class="font-bold text-white text-sm">{{ $doc['title'] }}</h4>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border {{ $doc['required'] ? 'bg-red-500/10 text-red-400 border-red-500/20' : 'bg-blue-500/10 text-blue-400 border-blue-500/20' }}">
                                        {{ $doc['badge'] }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-400 mt-1 leading-relaxed">{{ $doc['description'] }}</p>

                                <div x-show="uploaded['{{ $doc['id'] }}']" x-cloak class="flex items-center space-x-2 mt-2 text-xs text-green-400 font-medium">
                                    <x-lucide-check-circle-2 class="w-3.5 h-3.5" />
                                    <span x-text="uploaded['{{ $doc['id'] }}'] ? `Cargado: ${uploaded['{{ $doc['id'] }}'].name} (${uploaded['{{ $doc['id'] }}'].size})` : ''"></span>
                                </div>
                            </div>

                            <div class="flex-shrink-0">
                                <label class="cursor-pointer inline-flex items-center px-4 py-2 bg-[#151515] hover:bg-white/10 text-xs font-bold text-white rounded-xl border border-white/10 transition-colors">
                                    <x-lucide-upload-cloud class="w-4 h-4 mr-1.5 text-[#ff6b00]" />
                                    <span x-text="uploaded['{{ $doc['id'] }}'] ? 'Reemplazar Archivo' : 'Cargar Documento'"></span>
                                    <input
                                        type="file"
                                        name="documents[{{ $doc['id'] }}]"
                                        accept=".pdf,image/png,image/jpeg"
                                        class="hidden"
                                        @change="onFile('{{ $doc['id'] }}', $event)"
                                    />
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between pt-6 border-t border-white/5">
                    <button
                        type="button"
                        @click="goTo(2)"
                        class="px-6 py-3 bg-white/5 hover:bg-white/10 text-gray-300 font-bold rounded-full text-sm transition-all"
                    >
                        Atrás
                    </button>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="px-8 py-3.5 bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 text-white font-extrabold rounded-full text-sm transition-all shadow-xl shadow-[#ff6b00]/25 flex items-center"
                    >
                        <x-lucide-file-check class="w-4 h-4 mr-2" /> Enviar Negocio a Verificación
                    </button>
                </div>
            </div>

        </form>
    @endif
</div>
@endsection
