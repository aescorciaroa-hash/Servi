@props(['items' => [], 'open' => 'isInboxOpen'])

{{-- Bandeja de entrada del negocio: mensajes de los clientes. "open" es la variable Alpine que lo muestra --}}
<div x-show="{{ $open }}" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-in fade-in">
    <div class="bg-surface w-full max-w-md rounded-3xl border border-white/10 shadow-2xl relative overflow-hidden flex flex-col max-h-[80vh]">

        {{-- Header --}}
        <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between bg-surface">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#00c853]/20 text-[#00c853] flex items-center justify-center">
                    <x-lucide-message-square class="w-5 h-5" />
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white leading-tight">Bandeja de Entrada</h2>
                    <p class="text-xs text-gray-400">Mensajes de tus clientes</p>
                </div>
            </div>
            <button
                @click="{{ $open }} = false"
                class="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 text-gray-400 hover:text-white flex items-center justify-center transition-colors"
            >
                <x-lucide-x class="w-5 h-5" />
            </button>
        </div>

        {{-- List --}}
        <div class="overflow-y-auto flex-1 p-2">
            @forelse ($items as $item)
                <a
                    href="{{ $item['chatUrl'] }}"
                    class="p-4 mx-2 my-2 rounded-2xl flex items-start gap-4 transition-all border {{ $item['unread'] ? 'bg-white/5 border-white/10 hover:bg-white/10' : 'bg-transparent border-transparent hover:bg-white/5' }}"
                >
                    <img loading="lazy" decoding="async" src="{{ $item['avatar'] }}" alt="{{ $item['customer'] }}" class="w-12 h-12 rounded-full object-cover bg-gray-800 shrink-0" />
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-start mb-0.5">
                            <span class="font-bold text-sm truncate {{ $item['unread'] ? 'text-white' : 'text-gray-300' }}">{{ $item['customer'] }}</span>
                            <span class="text-[10px] text-gray-500 whitespace-nowrap ml-2">{{ $item['time'] }}</span>
                        </div>
                        <p class="text-xs truncate {{ $item['unread'] ? 'text-gray-300 font-medium' : 'text-gray-500' }}">{{ $item['preview'] }}</p>
                    </div>
                    <x-lucide-chevron-right class="w-4 h-4 shrink-0 self-center text-gray-600" />
                </a>
            @empty
                <p class="text-center text-gray-500 text-sm py-10">Aún no tienes mensajes.</p>
            @endforelse
        </div>

    </div>
</div>
