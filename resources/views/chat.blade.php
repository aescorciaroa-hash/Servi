@extends('layouts.app')

@section('title', 'Chat · Servi-Go')

@php
    // Si aún no hay mensajes se muestra el saludo de ejemplo del prestador
    $initialMessages = $messages->isNotEmpty() ? $messages : collect([
        ['id' => 'demo-1', 'text' => 'Hola, me interesa el servicio de plomería.', 'sender' => 'client', 'isDeal' => false, 'time' => '10:00 AM'],
        ['id' => 'demo-2', 'text' => '¡Hola! Claro, con gusto le colaboramos. ¿En qué barrio se encuentra?', 'sender' => 'provider', 'isDeal' => false, 'time' => '10:05 AM'],
    ]);
@endphp

@section('content')
<div
    x-data="chatView({
        messages: @js($initialMessages->values()),
        businessId: @js($business?->id),
        businessName: @js($business?->name ?? 'Servicio Local'),
        clientId: @js($client?->id),
        isProvider: @js($isProvider),
    })"
    class="max-w-4xl mx-auto h-[600px] bg-[#151515] rounded-3xl shadow-2xl border border-white/5 flex flex-col overflow-hidden"
>
    {{-- Chat Header --}}
    <div class="p-4 border-b border-white/5 flex justify-between items-center bg-[#222]">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-full bg-[#ff6b00]/20 flex items-center justify-center text-[#ff6b00] font-bold">
                {{ $isProvider ? 'C' : 'P' }}
            </div>
            <div>
                <h3 class="font-bold text-white">{{ $isProvider ? ($client?->name ?? 'Cliente Anónimo') : ($business?->name ?? 'Servicio Local') }}</h3>
                <p class="text-xs text-green-400 font-medium">En línea</p>
            </div>
        </div>
        @if ($isProvider)
            <button
                @click="showDealPanel = !showDealPanel"
                class="bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white text-sm font-bold py-2 px-4 rounded-full transition-colors"
            >
                Enviar Cotización
            </button>
        @endif
    </div>

    {{-- Deal Panel --}}
    <div x-show="showDealPanel" x-cloak class="bg-[#ff6b00]/10 p-4 border-b border-[#ff6b00]/20 animate-in slide-in-from-top">
        <h4 class="font-bold text-[#ff6b00] mb-2">Enviar Cotización de Servicio</h4>
        <div class="flex space-x-2">
            <input
                type="number"
                placeholder="Valor acordado (COP)"
                x-model="dealAmount"
                class="flex-1 p-2.5 rounded-xl bg-[#222] text-white border border-white/10 focus:outline-none focus:border-[#ff6b00]/50"
            />
            <button @click="sendDeal()" class="bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-bold py-2 px-5 rounded-xl">
                Enviar al Cliente
            </button>
        </div>
        <p class="text-xs text-[#ff6b00]/70 mt-2">La comisión de la plataforma (5%) se calculará automáticamente al confirmar el pago.</p>
    </div>

    {{-- Messages --}}
    <div x-ref="messages" class="flex-1 overflow-y-auto p-4 space-y-4 bg-[#0f0f11]">
        <template x-for="msg in messages" :key="msg.id">
            <div :class="isMine(msg) ? 'justify-end' : 'justify-start'" class="flex">
                <template x-if="msg.isDeal">
                    <div class="bg-[#ff6b00]/10 border border-[#ff6b00]/20 p-4 rounded-2xl w-3/4 md:w-1/2">
                        <div :class="msg.status === 'paid' ? 'text-green-500' : 'text-[#ff6b00]'" class="flex items-center space-x-2 mb-2">
                            <x-lucide-check-circle-2 class="w-5 h-5" />
                            <span class="font-bold" x-text="msg.status === 'paid' ? 'Servicio Pagado' : 'Cotización Pendiente'"></span>
                        </div>
                        <div class="space-y-1 text-sm text-gray-300">
                            <div class="flex justify-between">
                                <span>Total a pagar:</span>
                                <span class="font-bold text-white" x-text="`$${money(msg.amount)}`"></span>
                            </div>
                            <div x-show="msg.status === 'paid' && isProvider" class="flex justify-between text-xs opacity-70">
                                <span>Comisión Servi-Go deducida (5%):</span>
                                <span class="text-yellow-500" x-text="`-$${money(msg.commission)}`"></span>
                            </div>
                        </div>
                        <button
                            x-show="msg.status === 'pending_payment' && !isProvider"
                            @click="pay(msg)"
                            :disabled="isPaying"
                            class="mt-4 w-full bg-[#00a859] hover:bg-[#00a859]/90 disabled:bg-gray-600 disabled:cursor-not-allowed text-white font-bold py-3 px-4 rounded-xl flex items-center justify-center transition-colors shadow-lg"
                        >
                            <template x-if="isPaying">
                                <span class="contents"><x-lucide-loader-2 class="w-5 h-5 mr-2 animate-spin" /> Procesando pago...</span>
                            </template>
                            <template x-if="!isPaying">
                                <span class="contents"><x-lucide-credit-card class="w-5 h-5 mr-2" /> Pagar Ahora con Wompi</span>
                            </template>
                        </button>
                    </div>
                </template>
                <template x-if="!msg.isDeal">
                    <div :class="isMine(msg) ? 'bg-[#ff6b00] text-white rounded-br-none' : 'bg-[#222] border border-white/5 text-gray-200 rounded-bl-none'" class="max-w-[70%] p-3.5 rounded-2xl">
                        <p class="text-sm whitespace-pre-wrap leading-relaxed" x-text="msg.text"></p>
                        <span :class="isMine(msg) ? 'text-white/70' : 'text-gray-500'" class="text-[10px] block mt-1.5" x-text="msg.time"></span>
                    </div>
                </template>
            </div>
        </template>
    </div>

    {{-- Input --}}
    <div class="p-4 bg-[#151515] border-t border-white/5">
        <p x-show="errorMessage" x-cloak class="text-xs text-red-400 font-semibold mb-2" x-text="errorMessage"></p>
        <div class="flex space-x-2">
            <input
                type="text"
                placeholder="Escribe un mensaje..."
                x-model="newMessage"
                @keydown.enter="send()"
                class="flex-1 bg-[#222] text-white border border-white/10 rounded-full px-5 py-3 focus:outline-none focus:border-[#ff6b00]/50"
            />
            <button
                @click="send()"
                class="w-12 h-12 rounded-full bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white flex items-center justify-center transition-colors flex-shrink-0 shadow-lg shadow-[#ff6b00]/20"
            >
                <x-lucide-send class="w-5 h-5 ml-1" />
            </button>
        </div>
    </div>
</div>
@endsection
