@php
    // Promociones activas (el asistente las muestra en el perfil de cada negocio)
    $activePromotions = \App\Models\Promotion::active()->get()->map->toCard()->values();
    $assistantLinks = [
        'directory' => route('home').'#directorio',
        'tourism' => route('tourism.index'),
        'classifieds' => route('classifieds.index'),
        'jobs' => route('jobs.index'),
        'advertise' => route('advertise'),
    ];
@endphp

{{-- Asistente flotante: información y contacto directo (sin ventas dentro de Servi-Go) --}}
<div x-data="chatBubble({ promotions: @js($activePromotions), links: @js($assistantLinks) })">
    @unless (request()->routeIs('home'))
    <button
        x-show="!isOpen && role !== 'provider'"
        @click="isOpen = true"
        class="sg-chat fixed bottom-6 right-6 w-14 h-14 bg-gradient-to-tr from-brand to-brand-deep rounded-2xl shadow-2xl shadow-brand/35 flex items-center justify-center text-white hover:scale-105 transition-all z-50 group border border-white/20"
        :title="business ? `Asistente de ${business.name}` : 'Asistente Servi-Go'"
    >
        <x-lucide-bot class="w-6 h-6 text-white group-hover:scale-110 transition-transform" />
    </button>
    @endunless

    <div x-show="isOpen" x-cloak class="sg-assistant fixed bottom-6 right-6 left-6 sm:left-auto sm:w-[400px] h-[580px] max-h-[85vh] bg-surface rounded-3xl shadow-2xl border border-white/10 flex flex-col overflow-hidden z-50 animate-in slide-in-from-bottom-5 duration-300">
        {{-- Encabezado --}}
        <div class="p-4 border-b border-white/10 bg-raised flex justify-between items-center">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-brand to-brand-deep flex items-center justify-center text-white overflow-hidden shrink-0">
                    <img x-show="business?.avatar" :src="business?.avatar" alt="" class="w-full h-full object-cover" />
                    <x-lucide-bot class="w-5 h-5" x-show="!business?.avatar" />
                </div>
                <div class="min-w-0">
                    <h3 class="font-extrabold text-white text-sm truncate" x-text="business ? business.name : 'Asistente Servi-Go'"></h3>
                    <p x-show="business" :class="business?.isOpen ? 'text-green-400' : 'text-red-400'" class="text-[11px] font-bold flex items-center gap-1.5">
                        <span :class="business?.isOpen ? 'bg-green-400' : 'bg-red-500'" class="w-1.5 h-1.5 rounded-full"></span>
                        <span x-text="business?.isOpen ? 'Abierto ahora' : 'Cerrado por ahora'"></span>
                    </p>
                    <p x-show="!business" class="text-[11px] text-zinc-400">Directorio de Yaguará</p>
                </div>
            </div>
            <button @click="isOpen = false" class="p-2 text-zinc-400 hover:text-white rounded-full hover:bg-white/10" title="Cerrar">
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>

        {{-- Mensajes --}}
        <div x-ref="messages" class="flex-1 overflow-y-auto p-4 space-y-3">
            <template x-for="msg in messages" :key="msg.id">
                <div :class="msg.sender === 'user' ? 'justify-end' : 'justify-start'" class="flex">
                    <div :class="msg.sender === 'user' ? 'bg-brand text-white rounded-br-none' : 'bg-raised border border-white/5 text-zinc-200 rounded-bl-none'" class="max-w-[88%] p-3 rounded-2xl space-y-2">
                        <p class="text-[13px] leading-relaxed whitespace-pre-line" x-html="formatText(msg.text)"></p>

                        {{-- Productos del catálogo --}}
                        <template x-if="msg.products">
                            <div class="space-y-2">
                                <template x-for="product in msg.products" :key="product.id">
                                    <div class="flex items-center gap-2.5 bg-surface rounded-xl p-2 border border-white/5">
                                        <img x-show="product.image" :src="product.image" alt="" class="w-11 h-11 rounded-lg object-cover shrink-0" />
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-white truncate" x-text="product.name"></p>
                                            <p class="text-[11px] text-primary font-bold" x-text="`$${money(product.price)} / ${product.unit || 'unidad'}`"></p>
                                        </div>
                                        <a x-show="business?.whatsappUrl" :href="whatsappLink(`¡Hola ${business?.name}! Me interesa: ${product.name}. Lo vi en Servi-Go.`)" target="_blank" rel="noopener" @click="contact('whatsapp')"
                                            class="shrink-0 w-8 h-8 rounded-lg bg-[#25D366] text-white flex items-center justify-center" title="Preguntar por WhatsApp">
                                            <x-lucide-message-circle class="w-4 h-4" />
                                        </a>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Promociones --}}
                        <template x-if="msg.promos">
                            <div class="space-y-2">
                                <template x-for="promo in msg.promos" :key="promo.id">
                                    <div class="bg-surface rounded-xl p-2.5 border border-primary/30">
                                        <p class="text-xs font-black text-white" x-text="promo.title"></p>
                                        <p class="text-[11px] text-zinc-400" x-text="promo.description"></p>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Contacto directo --}}
                        <template x-if="msg.contact && business">
                            <div class="grid grid-cols-3 gap-1.5">
                                <a x-show="business.whatsappUrl" :href="whatsappLink()" target="_blank" rel="noopener" @click="contact('whatsapp')" class="py-2 rounded-xl bg-[#25D366] text-white text-[11px] font-bold flex flex-col items-center gap-0.5"><x-lucide-message-circle class="w-4 h-4" />WhatsApp</a>
                                <a x-show="business.callUrl" :href="business.callUrl" @click="contact('call')" class="py-2 rounded-xl bg-blue-600 text-white text-[11px] font-bold flex flex-col items-center gap-0.5"><x-lucide-phone class="w-4 h-4" />Llamar</a>
                                <a :href="business.directionsUrl" target="_blank" rel="noopener" @click="contact('directions')" class="py-2 rounded-xl bg-field border border-white/10 text-white text-[11px] font-bold flex flex-col items-center gap-0.5"><x-lucide-navigation class="w-4 h-4" />Cómo llegar</a>
                            </div>
                        </template>

                        <template x-if="msg.directions && business">
                            <a :href="business.directionsUrl" target="_blank" rel="noopener" @click="contact('directions')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-field border border-white/10 text-white text-xs font-bold">
                                <x-lucide-navigation class="w-3.5 h-3.5 text-primary" /> Abrir en el mapa
                            </a>
                        </template>

                        <template x-if="msg.link">
                            <a :href="msg.link" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-brand/15 border border-primary/30 text-primary text-xs font-bold">
                                Ir ahora <x-lucide-arrow-right class="w-3.5 h-3.5" />
                            </a>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- Preguntas rápidas --}}
        <div class="px-3 pt-2 flex gap-1.5 overflow-x-auto no-scrollbar">
            <template x-for="chip in chips" :key="chip.intent">
                <button @click="sendChip(chip)" class="shrink-0 px-3 py-1.5 rounded-full bg-raised border border-white/10 text-[11px] font-semibold text-zinc-300 hover:text-white hover:border-primary/40" x-text="chip.label"></button>
            </template>
        </div>

        {{-- Escribir --}}
        <form @submit.prevent="send()" class="p-3 flex items-center gap-2">
            <input x-model="newMessage" type="text" :placeholder="business ? 'Pregunta por horario, catálogo, ubicación…' : '¿Qué estás buscando?'"
                class="flex-1 bg-raised border border-white/10 rounded-full px-4 py-2.5 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-primary/60" />
            <button class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center shrink-0"><x-lucide-send class="w-4 h-4" /></button>
        </form>
    </div>
</div>
