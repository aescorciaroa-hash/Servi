@extends('layouts.admin')

@section('title', 'Moderación de Usuarios · Servi-Go')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <div class="bg-surface rounded-[2rem] p-8 shadow-2xl border border-white/5 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-red-500/10 rounded-full blur-3xl -mr-20 -mt-20"></div>
        <div class="relative z-10">
            <h1 class="text-3xl font-extrabold text-white tracking-tight mb-2">Moderación de Usuarios</h1>
            <p class="text-gray-400 font-medium">Revisa las conversaciones marcadas automáticamente por evasión de comisiones.</p>
        </div>
    </div>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-6">Alertas Pendientes ({{ $flaggedChats->count() }})</h2>
        @if ($flaggedChats->isEmpty())
            <div class="text-center py-16 bg-slate-50 rounded-3xl border border-slate-100">
                <x-lucide-check-circle-2 class="w-16 h-16 text-green-500 mx-auto mb-4" />
                <p class="text-slate-500 font-bold text-lg">No hay alertas de chat pendientes.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($flaggedChats as $chat)
                    <x-admin.flagged-chat-card :chat="$chat" card-class="bg-white keep-colors rounded-[2rem] p-6 border border-slate-200 shadow-sm" />
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
