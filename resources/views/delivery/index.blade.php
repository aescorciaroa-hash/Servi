@extends('layouts.app')

@section('title', 'Panel Domiciliario · Servi-Go')

@section('content')
<div class="min-h-screen bg-canvas pb-24" x-data="deliveryPanel({ deliveries: @js($deliveries) })">
    {{-- Top Banner / Hero --}}
    <div class="bg-gradient-to-br from-raised via-surface to-canvas border-b border-white/10 pt-8 pb-12 px-4 relative overflow-hidden">
        {{-- Abstract Background Shapes --}}
        <div class="absolute top-0 right-0 w-64 h-64 bg-[#ff6b00]/10 rounded-full blur-[80px] pointer-events-none"></div>
        <div class="absolute bottom-0 left-10 w-48 h-48 bg-blue-500/10 rounded-full blur-[60px] pointer-events-none"></div>

        <div class="max-w-4xl mx-auto relative z-10">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">

                {{-- Driver Identity --}}
                <div class="flex items-center gap-5">
                    <div class="relative group cursor-pointer">
                        <div class="w-20 h-20 rounded-full p-1 bg-gradient-to-tr from-[#ff6b00] to-blue-500 group-hover:scale-105 transition-transform duration-300">
                            <div class="w-full h-full rounded-full border-4 border-raised overflow-hidden bg-black">
                                <img loading="lazy" decoding="async" src="{{ $driver->avatar ?? 'https://images.unsplash.com/photo-1599566150163-29194dcaad36?auto=format&fit=crop&q=80&w=200' }}" alt="Driver" class="w-full h-full object-cover" />
                            </div>
                        </div>
                        <button
                            @click="isOnline = !isOnline"
                            :class="isOnline ? 'bg-green-500 hover:bg-green-600' : 'bg-gray-600 hover:bg-gray-500'"
                            class="absolute -bottom-2 -right-2 text-white text-[10px] font-bold px-3 py-1.5 rounded-full border-2 border-raised flex items-center gap-1.5 shadow-lg transition-colors"
                        >
                            <div :class="isOnline ? 'animate-pulse' : ''" class="w-2 h-2 rounded-full bg-white keep-colors"></div>
                            <span x-text="isOnline ? 'Online' : 'Offline'"></span>
                        </button>
                    </div>

                    <div>
                        <h1 class="text-3xl font-black text-white tracking-tight">{{ $driver->name }}</h1>
                        <p class="text-[#ff6b00] font-bold text-sm flex items-center gap-1.5 mt-1">
                            <x-lucide-shield-check class="w-4 h-4" /> Repartidor Verificado
                        </p>
                        <div class="flex items-center gap-3 mt-2 text-xs text-gray-400 font-medium">
                            <span class="flex items-center gap-1"><x-lucide-bike class="w-3.5 h-3.5" /> {{ $driver->vehicle ?? 'Moto' }}</span>
                            <span class="flex items-center gap-1"><x-lucide-map-pin class="w-3.5 h-3.5" /> Zona Yaguará</span>
                        </div>
                    </div>
                </div>

                {{-- Quick Stats --}}
                <div class="grid grid-cols-3 gap-3 md:gap-4 w-full md:w-auto">
                    <button
                        @click="showWallet = true"
                        class="bg-white/5 backdrop-blur-md border border-white/10 rounded-2xl p-3 md:p-4 text-center hover:bg-white/10 hover:border-green-500/50 transition-all group"
                        title="Ver Billetera"
                    >
                        <div class="flex items-center justify-center gap-1 text-green-400 mb-1 group-hover:scale-105 transition-transform">
                            <x-lucide-wallet class="w-4 h-4" />
                            <span class="text-[10px] font-bold uppercase tracking-wider">Mi Billetera</span>
                        </div>
                        <p class="text-xl md:text-2xl font-black text-white">$45K</p>
                    </button>
                    <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-2xl p-3 md:p-4 text-center hover:bg-white/10 transition-colors">
                        <div class="flex items-center justify-center gap-1 text-blue-400 mb-1">
                            <x-lucide-package class="w-4 h-4" />
                            <span class="text-[10px] font-bold uppercase tracking-wider">Viajes</span>
                        </div>
                        <p class="text-xl md:text-2xl font-black text-white" x-text="pastDeliveries.length"></p>
                    </div>
                    <div class="bg-white/5 backdrop-blur-md border border-white/10 rounded-2xl p-3 md:p-4 text-center hover:bg-white/10 transition-colors">
                        <div class="flex items-center justify-center gap-1 text-[#ffcc00] mb-1">
                            <x-lucide-star class="w-4 h-4 fill-[#ffcc00]" />
                            <span class="text-[10px] font-bold uppercase tracking-wider">Rating</span>
                        </div>
                        <p class="text-xl md:text-2xl font-black text-white">4.9</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Dashboard Content --}}
    <div class="max-w-4xl mx-auto px-4 -mt-6 relative z-20">

        {{-- Tabs --}}
        <div class="flex bg-raised p-1 rounded-xl border border-white/10 mb-6 shadow-xl w-full max-w-sm mx-auto md:mx-0">
            <button
                @click="activeTab = 'active'"
                :class="activeTab === 'active' ? 'bg-[#ff6b00] text-white shadow-md' : 'text-gray-400 hover:text-white'"
                class="flex-1 py-2.5 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-2"
            >
                <x-lucide-zap class="w-4 h-4" x-bind:class="activeTab === 'active' ? 'fill-white' : ''" />
                <span x-text="`En Curso (${activeDeliveries.length})`"></span>
            </button>
            <button
                @click="activeTab = 'history'"
                :class="activeTab === 'history' ? 'bg-[#ff6b00] text-white shadow-md' : 'text-gray-400 hover:text-white'"
                class="flex-1 py-2.5 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-2"
            >
                <x-lucide-check-circle-2 class="w-4 h-4" />
                Completados
            </button>
        </div>

        {{-- Active Deliveries View --}}
        <div x-show="activeTab === 'active'" class="space-y-6">
            <div x-show="activeDeliveries.length === 0" class="mb-0! bg-surface rounded-3xl border border-white/5 p-12 text-center">
                <div class="w-20 h-20 bg-white/5 rounded-full flex items-center justify-center mx-auto mb-4">
                    <x-lucide-map class="w-10 h-10 text-gray-600" />
                </div>
                <h3 class="text-xl font-bold text-white mb-2">Sin pedidos activos</h3>
                <p class="text-gray-400">Estás en línea. Te notificaremos cuando haya un nuevo domicilio disponible en tu zona.</p>
            </div>

            <template x-for="delivery in activeDeliveries" :key="delivery.id">
                <div class="bg-surface rounded-3xl border border-white/10 overflow-hidden shadow-2xl group hover:border-white/20 transition-colors relative">

                    {{-- Status Indicator Bar --}}
                    <div :class="delivery.deliveryStatus === 'in_transit' ? 'bg-blue-500' : 'bg-[#ff6b00]'" class="absolute top-0 left-0 w-1.5 h-full"></div>

                    <div class="p-5 md:p-6 pl-6 md:pl-8">

                        {{-- Header: ID & Status --}}
                        <div class="flex justify-between items-start mb-6">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="bg-white/10 text-white px-2 py-0.5 rounded text-xs font-mono font-bold border border-white/5" x-text="`#${delivery.id}`"></span>
                                    <span class="text-xs text-gray-400 flex items-center gap-1">
                                        <x-lucide-clock class="w-3 h-3" /> <span x-text="delivery.time"></span>
                                    </span>
                                </div>
                                <h3 x-show="delivery.deliveryStatus === 'in_transit'" class="text-xl font-black text-white flex items-center gap-2">
                                    <x-lucide-navigation class="w-5 h-5 text-blue-500" /> En camino al cliente
                                </h3>
                                <h3 x-show="delivery.deliveryStatus !== 'in_transit'" class="text-xl font-black text-white flex items-center gap-2">
                                    <x-lucide-store class="w-5 h-5 text-[#ff6b00]" /> Ir a recoger pedido
                                </h3>
                            </div>
                            <div class="bg-raised px-3 py-2 rounded-xl text-center border border-white/5">
                                <span class="block text-[10px] text-gray-500 uppercase font-bold mb-0.5">Distancia</span>
                                <span class="text-sm font-black text-white" x-text="delivery.distance"></span>
                            </div>
                        </div>

                        {{-- Routing Info (Pickup -> Dropoff) --}}
                        <div class="relative pl-6 mb-8">
                            {{-- Tracking Line --}}
                            <div class="absolute left-[11px] top-2 bottom-2 w-0.5 bg-gradient-to-b from-gray-600 to-gray-800"></div>

                            {{-- Pickup Point --}}
                            <div class="relative mb-6">
                                <div :class="delivery.deliveryStatus === 'pending_pickup' ? 'bg-[#ff6b00]' : 'bg-green-500'" class="absolute -left-8 top-0.5 w-5 h-5 rounded-full border-4 border-surface flex items-center justify-center z-10">
                                    <x-lucide-check-circle-2 class="w-3 h-3 text-white" x-show="delivery.deliveryStatus !== 'pending_pickup'" />
                                </div>
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Punto de Recogida</h4>
                                <div class="flex flex-col gap-2">
                                    <div>
                                        <p class="text-white font-bold text-lg leading-tight" x-text="delivery.businessName"></p>
                                        <p class="text-gray-400 text-sm mt-0.5" x-text="delivery.businessAddress"></p>
                                    </div>
                                    <a :href="wazeUrl(delivery.businessAddress)" target="_blank" rel="noreferrer" class="w-full py-2.5 rounded-xl bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 font-bold text-sm flex items-center justify-center gap-2 border border-blue-500/30 transition-colors mt-1" title="Ruta hacia el negocio (Waze)">
                                        <x-lucide-navigation-2 class="w-4 h-4" />
                                        Navegar al negocio (Waze)
                                    </a>
                                </div>
                            </div>

                            {{-- Dropoff Point --}}
                            <div class="relative">
                                <div :class="delivery.deliveryStatus === 'in_transit' ? 'bg-blue-500' : 'bg-gray-600'" class="absolute -left-8 top-0.5 w-5 h-5 rounded-full border-4 border-surface flex items-center justify-center z-10"></div>
                                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Punto de Entrega</h4>
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <p class="text-white font-bold text-lg leading-tight flex items-center gap-2" x-text="delivery.customerName"></p>
                                        <p class="text-gray-400 text-sm mt-0.5 max-w-xs" x-text="delivery.address"></p>
                                    </div>
                                </div>

                                <div class="flex gap-2 mt-3">
                                    <a x-show="delivery.deliveryStatus === 'in_transit'" :href="`tel:${delivery.phone.replace(/\s/g, '')}`" class="flex-1 py-2.5 rounded-xl bg-green-500/10 hover:bg-green-500/20 text-green-400 font-bold text-sm flex items-center justify-center gap-2 border border-green-500/30 transition-colors" title="Llamar al cliente">
                                        <x-lucide-phone class="w-4 h-4" /> Llamar
                                    </a>
                                    <a :href="wazeUrl(delivery.address)" target="_blank" rel="noreferrer" class="flex-[2] py-2.5 rounded-xl bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 font-bold text-sm flex items-center justify-center gap-2 border border-blue-500/30 transition-colors" title="Ruta hacia el cliente (Waze)">
                                        <x-lucide-navigation-2 class="w-4 h-4" /> Navegar al cliente (Waze)
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-white/5 pt-6 flex flex-col md:flex-row items-center justify-between gap-4">

                            {{-- Payment Details --}}
                            <div class="flex items-center gap-4 w-full md:w-auto bg-raised p-4 rounded-2xl border border-white/5">
                                <div class="w-12 h-12 bg-white/5 rounded-full flex items-center justify-center shrink-0">
                                    <x-lucide-banknote class="w-6 h-6 text-gray-300" />
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-gray-500 uppercase">Cobro al cliente</p>
                                    <div class="flex items-baseline gap-2">
                                        <span class="text-2xl font-black text-white" x-text="`$${money(delivery.total)}`"></span>
                                        <span :class="delivery.paymentStatus === 'Pagado' ? 'bg-green-500/20 text-green-400' : 'bg-amber-500/20 text-amber-400'" class="text-[10px] font-bold px-2 py-0.5 rounded-full" x-text="delivery.paymentStatus === 'Por verificar' ? `${delivery.paymentMethod} · Por verificar` : delivery.paymentMethod"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Call to Action --}}
                            <div class="w-full md:w-auto flex-1 md:flex-none space-y-3">
                                <button
                                    x-show="delivery.deliveryStatus === 'pending_pickup'"
                                    @click="updateStatus(delivery, 'in_transit')"
                                    class="w-full px-8 py-4 bg-blue-600 hover:bg-blue-500 text-white font-black text-sm uppercase tracking-wide rounded-xl shadow-lg transition-all flex items-center justify-center gap-2"
                                >
                                    <x-lucide-package class="w-5 h-5" /> Ya recogí el pedido
                                </button>

                                <button
                                    x-show="delivery.deliveryStatus === 'in_transit' && delivery.paymentMethod === 'Efectivo' && delivery.paymentStatus === 'Pendiente'"
                                    @click="openScanner(delivery)"
                                    class="w-full px-8 py-4 bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:scale-105 text-white font-black text-sm uppercase tracking-wide rounded-xl shadow-xl shadow-[#ff6b00]/20 transition-all flex items-center justify-center gap-2 group"
                                >
                                    <x-lucide-camera class="w-5 h-5 group-hover:scale-110 transition-transform" />
                                    Escanear QR para Cobrar
                                </button>

                                <button
                                    x-show="delivery.deliveryStatus === 'in_transit' && delivery.paymentMethod !== 'Efectivo'"
                                    @click="markAsDelivered(delivery)"
                                    class="w-full px-8 py-4 bg-green-600 hover:bg-green-500 text-white font-black text-sm uppercase tracking-wide rounded-xl shadow-lg transition-all flex items-center justify-center gap-2"
                                >
                                    <x-lucide-check-circle-2 class="w-5 h-5" /> Finalizar Entrega
                                </button>

                                <button
                                    @click="alert('Conectando con soporte para reportar incidencia con el pedido ' + delivery.id)"
                                    class="w-full py-2 flex items-center justify-center gap-1.5 text-xs font-bold text-red-400 hover:text-red-300 transition-colors"
                                >
                                    <x-lucide-alert-triangle class="w-3.5 h-3.5" /> Reportar un Problema
                                </button>
                            </div>

                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- History View --}}
        <div x-show="activeTab === 'history'" x-cloak class="space-y-4">
            <p x-show="pastDeliveries.length === 0" class="mb-0! text-gray-500 text-center py-8">No hay entregas completadas hoy.</p>
            <template x-for="delivery in pastDeliveries" :key="delivery.id">
                <div class="bg-surface rounded-2xl border border-white/5 p-4 flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-green-500/10 rounded-full flex items-center justify-center shrink-0">
                            <x-lucide-check-circle-2 class="w-5 h-5 text-green-500" />
                        </div>
                        <div>
                            <p class="text-white font-bold text-sm" x-text="`#${delivery.id} - ${delivery.customerName}`"></p>
                            <p class="text-gray-500 text-xs mt-0.5" x-text="`${delivery.businessName} • ${delivery.paymentMethod}`"></p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-white font-black text-sm" x-text="`$${money(delivery.total)}`"></p>
                        <p class="text-green-400 text-xs font-bold mt-0.5">Completado</p>
                    </div>
                </div>
            </template>
        </div>

    </div>

    {{-- Modern Fullscreen Scanner Modal --}}
    <div x-show="showScanner" x-cloak class="fixed inset-0 z-[200] bg-black/95 backdrop-blur-xl flex flex-col items-center justify-center animate-in fade-in zoom-in-95 duration-300">

        <div class="absolute top-0 inset-x-0 p-6 flex justify-between items-start z-10">
            <div class="bg-black/50 backdrop-blur-md rounded-2xl p-4 border border-white/10 max-w-[250px]">
                <h3 class="font-black text-white text-lg leading-tight mb-1">Escanea el Comprobante</h3>
                <p class="text-xs text-gray-400 leading-tight">Alinea el código QR del cliente dentro del marco para confirmar pago en Efectivo.</p>
            </div>
            <button
                @click="closeScanner()"
                class="w-12 h-12 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center text-white transition-colors border border-white/20 backdrop-blur-md"
            >
                <x-lucide-x class="w-6 h-6" />
            </button>
        </div>

        <div class="relative w-full max-w-sm mx-auto p-4 mt-16">
            {{-- The Scanner --}}
            <div class="rounded-3xl overflow-hidden border-4 border-[#ff6b00] shadow-[0_0_50px_rgba(255,107,0,0.3)] bg-black relative">
                <div id="reader" class="w-full h-full object-cover"></div>
                {{-- Scan Line Animation Overlay --}}
                <div class="absolute left-0 right-0 top-0 h-1 bg-[#ff6b00] shadow-[0_0_15px_#ff6b00] animate-[scan_2s_ease-in-out_infinite]"></div>
            </div>
        </div>

        <div class="mt-8 text-center px-6">
            <div class="inline-flex items-center gap-2 bg-[#ff6b00]/20 text-[#ff6b00] px-4 py-2 rounded-full font-bold text-sm border border-[#ff6b00]/30 animate-pulse">
                <x-lucide-camera class="w-4 h-4" /> Buscando código QR...
            </div>
        </div>
    </div>

    {{-- Wallet Modal --}}
    <div x-show="showWallet" x-cloak class="fixed inset-0 z-[200] bg-black/80 backdrop-blur-sm flex items-end sm:items-center justify-center">
        <div class="bg-raised w-full max-w-md sm:rounded-[2rem] rounded-t-[2rem] p-6 border border-white/10 shadow-2xl animate-in slide-in-from-bottom-10">
            <div class="flex justify-between items-center mb-6">
                <h3 class="font-black text-white text-xl flex items-center gap-2">
                    <x-lucide-wallet class="w-6 h-6 text-green-400" /> Mi Billetera
                </h3>
                <button @click="showWallet = false" class="w-8 h-8 bg-white/5 rounded-full flex items-center justify-center text-gray-400 hover:text-white">
                    <x-lucide-x class="w-5 h-5" />
                </button>
            </div>

            <div class="bg-gradient-to-br from-green-500/20 to-blue-500/20 rounded-2xl p-6 text-center border border-green-500/30 mb-6">
                <p class="text-gray-400 text-sm font-bold uppercase tracking-wider mb-2">Saldo Disponible</p>
                <h2 class="text-4xl font-black text-white">$45,000</h2>
            </div>

            <button
                @click="alert('Solicitud de retiro enviada. El dinero llegará a tu Nequi/Daviplata al final del día.'); showWallet = false"
                class="w-full bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-black py-4 rounded-xl shadow-lg transition-colors"
            >
                Retirar a mi Cuenta
            </button>
        </div>
    </div>

    <style>
        @keyframes scan {
            0% { top: 0%; opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { top: 100%; opacity: 0; }
        }
    </style>
</div>
@endsection
