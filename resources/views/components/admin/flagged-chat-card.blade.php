{{-- Alerta de chat marcado por evasión de comisiones --}}
@props(['chat', 'cardClass' => 'bg-white keep-colors rounded-[2rem] p-6 shadow-lg'])

@php
    // Resalta la palabra detectada dentro del fragmento
    $snippet = preg_replace(
        '/('.preg_quote(e($chat->detected_keyword), '/').')/i',
        '<span class="bg-red-200 text-red-800 px-1 rounded font-bold">$1</span>',
        e($chat->snippet),
    );
@endphp

<div class="{{ $cardClass }}">
    <div class="flex justify-between items-start mb-4">
        <div class="flex items-start gap-3">
            <div class="p-3 bg-red-100 rounded-2xl shrink-0">
                <x-lucide-alert-octagon class="w-6 h-6 text-red-600" />
            </div>
            <div>
                <h4 class="font-extrabold text-red-600 text-lg">{{ $chat->flagged_reason }}</h4>
                <p class="text-sm text-slate-500 font-medium mt-1">
                    Chat ID: <span class="font-mono text-slate-800">{{ $chat->conversation_id }}</span> • Proveedor: <span class="font-bold text-slate-800">{{ $chat->provider_name }}</span> • Cliente: <span class="font-bold text-slate-800">{{ $chat->consumer_name }}</span>
                </p>
            </div>
        </div>
        <span class="px-3 py-1 bg-red-100 text-red-600 text-[10px] font-black rounded uppercase tracking-wider">Alta Prioridad</span>
    </div>

    <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200 mb-6">
        <div class="flex items-center gap-2 mb-3 text-xs font-black text-slate-400 uppercase tracking-wider">
            <x-lucide-message-square class="w-4 h-4" /> Fragmento Detectado
        </div>
        <p class="text-base text-slate-800 font-mono italic">"{!! $snippet !!}"</p>
    </div>

    <div class="flex flex-col sm:flex-row gap-4">
        <form method="POST" action="{{ route('admin.usuarios.update', $chat) }}" class="contents">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="warned">
            <button
                type="submit"
                class="flex-1 py-3.5 bg-red-600 hover:bg-red-700 text-white rounded-full text-sm font-bold shadow-lg shadow-red-600/20 transition-colors"
            >
                Emitir Advertencia Sancionatoria
            </button>
        </form>
        <form method="POST" action="{{ route('admin.usuarios.update', $chat) }}" class="contents">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="resolved">
            <button
                type="submit"
                class="flex-1 py-3.5 bg-white keep-colors border-2 border-slate-300 text-slate-700 rounded-full text-sm font-bold hover:bg-slate-50 hover:text-slate-900 transition-colors"
            >
                Marcar como Falso Positivo
            </button>
        </form>
    </div>
</div>
