@extends('layouts.app')

@section('title', 'Chat · Servi-Go')

@php
    // Si aún no hay mensajes se muestra el saludo de ejemplo del prestador
    $initialMessages = $messages->isNotEmpty() ? $messages : collect([
        ['id' => 'demo-1', 'text' => 'Hola, me interesa el servicio de plomería.', 'sender' => 'client', 'time' => '10:00 AM'],
        ['id' => 'demo-2', 'text' => '¡Hola! Claro, con gusto le colaboramos. ¿En qué barrio se encuentra?', 'sender' => 'provider', 'time' => '10:05 AM'],
    ]);
@endphp

@section('content')
<div
    x-data="chatView({
        messages: @js($initialMessages->values()),
        businessId: @js($business?->id),
        clientId: @js($client?->id),
        isProvider: @js($isProvider),
    })"
    class="max-w-4xl mx-auto h-[600px] bg-surface rounded-3xl shadow-2xl border border-white/5 flex flex-col overflow-hidden"
>
    {{-- Chat Header --}}
    <div class="p-4 border-b border-white/5 flex justify-between items-center bg-field">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-full bg-[#ff6b00]/20 flex items-center justify-center text-[#ff6b00] font-bold">
                {{ $isProvider ? 'C' : 'P' }}
            </div>
            <div>
                <h3 class="font-bold text-white">{{ $isProvider ? ($client?->name ?? 'Cliente Anónimo') : ($business?->name ?? 'Servicio Local') }}</h3>
                <p class="text-xs text-green-400 font-medium">En línea</p>
            </div>
        </div>
    </div>

    {{-- Messages --}}
    <div x-ref="messages" class="flex-1 overflow-y-auto p-4 space-y-4 bg-surface">
        <template x-for="msg in messages" :key="msg.id">
            <div :class="isMine(msg) ? 'justify-end' : 'justify-start'" class="flex">
                <template x-if="true">
                    <div :class="isMine(msg) ? 'bg-[#ff6b00] text-white rounded-br-none' : 'bg-field border border-white/5 text-gray-200 rounded-bl-none'" class="max-w-[70%] p-3.5 rounded-2xl">
                        <p class="text-sm whitespace-pre-wrap leading-relaxed" x-text="msg.text"></p>
                        <span :class="isMine(msg) ? 'text-white/70' : 'text-gray-500'" class="text-[10px] block mt-1.5" x-text="msg.time"></span>
                    </div>
                </template>
            </div>
        </template>
    </div>

    {{-- Input --}}
    <div class="p-4 bg-surface border-t border-white/5">
        <p x-show="errorMessage" x-cloak class="text-xs text-red-400 font-semibold mb-2" x-text="errorMessage"></p>
        <div class="flex space-x-2">
            <input
                type="text"
                placeholder="Escribe un mensaje..."
                x-model="newMessage"
                @keydown.enter="send()"
                class="flex-1 bg-field text-white border border-white/10 rounded-full px-5 py-3 focus:outline-none focus:border-[#ff6b00]/50"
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
