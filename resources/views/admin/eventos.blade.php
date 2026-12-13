@extends('layouts.admin')

@section('title', 'Eventos · Servi-Go')

@php($field = 'w-full bg-white keep-colors border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#ff6b00]')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Eventos del municipio" subtitle="Fiestas, ferias, reinados y torneos. Salen en la portada y en la guía turística; cada uno puede tener patrocinador." />

    <form method="POST" action="{{ route('admin.eventos.store') }}" enctype="multipart/form-data" class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl grid md:grid-cols-2 gap-4">
        @csrf
        <h2 class="md:col-span-2 text-xl font-extrabold text-slate-900">Nuevo evento</h2>
        <input name="title" value="{{ old('title') }}" required placeholder="Nombre (ej. Festival del Bambuco)" class="{{ $field }}" />
        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required class="{{ $field }}" />
        <input name="place" value="{{ old('place') }}" placeholder="Lugar (ej. Parque principal)" class="{{ $field }}" />
        <input name="sponsor_name" value="{{ old('sponsor_name') }}" placeholder="Patrocinador (opcional)" class="{{ $field }}" />
        <textarea name="description" rows="3" placeholder="Descripción (opcional)" class="{{ $field }} md:col-span-2 resize-none">{{ old('description') }}</textarea>
        <input type="file" name="image" accept="image/*" class="{{ $field }}" />
        <div class="flex justify-end items-center">
            <button class="px-6 py-3 bg-[#ff6b00] text-white rounded-full font-bold shadow-lg shadow-[#ff6b00]/20">Publicar evento</button>
        </div>
    </form>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-4">Eventos ({{ $events->count() }})</h2>
        @forelse ($events as $event)
            <div class="flex items-center gap-4 py-3 border-b border-slate-100 last:border-0">
                <div class="w-14 text-center shrink-0 rounded-xl {{ $event->starts_at->isPast() ? 'bg-slate-100 text-slate-400' : 'bg-[#ff6b00] text-white' }} py-2">
                    <span class="block text-lg font-black leading-none">{{ $event->starts_at->format('d') }}</span>
                    <span class="block text-[10px] font-bold uppercase">{{ $event->starts_at->translatedFormat('M') }}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-slate-900 truncate">{{ $event->title }}</p>
                    <p class="text-xs text-slate-500">{{ $event->starts_at->format('d/m/Y h:i a') }}{{ $event->place ? ' · '.$event->place : '' }}{{ $event->sponsor_name ? ' · Patrocina '.$event->sponsor_name : '' }}</p>
                </div>
                <form method="POST" action="{{ route('admin.eventos.destroy', $event) }}" onsubmit="return confirm('¿Eliminar este evento?')">
                    @csrf @method('DELETE')
                    <button class="px-3 py-2 rounded-xl border border-red-200 text-red-500"><x-lucide-trash-2 class="w-3.5 h-3.5" /></button>
                </form>
            </div>
        @empty
            <p class="text-sm text-slate-400 py-6 text-center">Aún no hay eventos.</p>
        @endforelse
    </div>
</div>
@endsection
