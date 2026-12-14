@extends('layouts.admin')

@section('title', 'Eventos · Comercity')

@php($upcoming = $events->filter(fn ($e) => ! $e->starts_at->isPast())->sortBy('starts_at'))
@php($past = $events->filter(fn ($e) => $e->starts_at->isPast()))

@section('content')
<div class="space-y-6 font-sans pb-12" x-data="{ preview: null, open: {{ $errors->any() || $events->isEmpty() ? 'true' : 'false' }} }">
    <x-admin.page-header title="Eventos del municipio" subtitle="Fiestas, ferias, reinados y torneos. Salen en la portada y en la guía turística; cada uno puede tener patrocinador." icon="lucide-calendar" tone="tone-violet" eyebrow="Agenda de Yaguará">
        <button type="button" @click="open = !open" class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-bold text-[#ffffff] shadow-lg shadow-brand/30">
            <x-lucide-calendar-plus class="h-4 w-4" /> Nuevo evento
        </button>
    </x-admin.page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-admin.stat label="Próximos" :value="$upcoming->count()" hint="Se muestran en la portada" icon="lucide-calendar-clock" tone="tone-violet" />
        <x-admin.stat label="Con patrocinador" :value="$events->whereNotNull('sponsor_name')->where('sponsor_name', '!=', '')->count()" hint="Eventos con marca aliada" icon="lucide-handshake" tone="tone-coral" />
        <x-admin.stat label="Ya pasaron" :value="$past->count()" hint="Historial de eventos" icon="lucide-history" tone="tone-teal" class="col-span-2 lg:col-span-1" />
    </div>

    <div x-show="open" x-transition x-cloak>
        <x-admin.panel title="Nuevo evento" subtitle="Aparece en la portada hasta el día del evento." icon="lucide-calendar-plus" tone="tone-violet">
            <form method="POST" action="{{ route('admin.eventos.store') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                    <label class="sm:col-span-2"><span class="admin-label">Nombre del evento</span>
                        <input name="title" value="{{ old('title') }}" required placeholder="Ej. Festival del Bambuco" class="admin-input" /></label>
                    <label><span class="admin-label">Fecha y hora</span>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required class="admin-input" /></label>
                    <label><span class="admin-label">Lugar</span>
                        <input name="place" value="{{ old('place') }}" placeholder="Ej. Parque principal" class="admin-input" /></label>
                    <label class="sm:col-span-2"><span class="admin-label">Patrocinador (opcional)</span>
                        <input name="sponsor_name" value="{{ old('sponsor_name') }}" placeholder="Ej. Cooperativa del Huila" class="admin-input" /></label>
                    <label class="sm:col-span-2"><span class="admin-label">Descripción (opcional)</span>
                        <textarea name="description" rows="3" placeholder="Qué habrá, horarios, invitados…" class="admin-input resize-none">{{ old('description') }}</textarea></label>
                </div>
                <div class="flex flex-col">
                    <span class="admin-label">Imagen del evento</span>
                    <label class="relative flex flex-1 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-white/10 bg-raised p-6 text-center hover:border-primary/50 min-h-44">
                        <template x-if="preview"><img :src="preview" class="absolute inset-0 h-full w-full object-cover" alt=""></template>
                        <span x-show="!preview" class="flex flex-col items-center">
                            <span class="mb-2 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand/15 text-primary"><x-lucide-image-plus class="h-6 w-6" /></span>
                            <span class="text-sm font-bold text-white">Toca para subir</span>
                            <span class="text-xs text-gray-500">JPG o PNG, horizontal</span>
                        </span>
                        <input type="file" name="image" accept="image/*" class="sr-only" @change="const f = $event.target.files[0]; preview = f ? URL.createObjectURL(f) : null" />
                    </label>
                    <button class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-brand px-6 py-3 text-sm font-bold text-[#ffffff] shadow-lg shadow-brand/25"><x-lucide-send class="h-4 w-4" /> Publicar evento</button>
                </div>
            </form>
        </x-admin.panel>
    </div>

    <x-admin.panel title="Próximos eventos" :count="$upcoming->count()" icon="lucide-calendar-clock" tone="tone-violet">
        @if ($upcoming->isEmpty())
            <x-admin.empty text="No hay eventos próximos." hint="Usa «Nuevo evento» para agregar uno." icon="lucide-calendar" />
        @else
            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @foreach ($upcoming as $event)
                    @include('admin.partials.event-card', ['event' => $event, 'past' => false])
                @endforeach
            </div>
        @endif
    </x-admin.panel>

    @if ($past->isNotEmpty())
        <x-admin.panel title="Eventos pasados" :count="$past->count()" icon="lucide-history" tone="tone-teal">
            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @foreach ($past as $event)
                    @include('admin.partials.event-card', ['event' => $event, 'past' => true])
                @endforeach
            </div>
        </x-admin.panel>
    @endif
</div>
@endsection
