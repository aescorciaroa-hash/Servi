@extends('layouts.admin')

@section('title', 'Patrocinios · Servi-Go')

@php($field = 'w-full bg-white keep-colors border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#ff6b00]')

@section('content')
<div class="space-y-6 font-sans pb-12" x-data="{ placement: @js(old('placement', 'home')) }">
    <x-admin.page-header title="Patrocinios y convenios" subtitle="Contratos con empresas e instituciones: banner de portada, categoría patrocinada o aliado institucional." />

    <form method="POST" action="{{ route('admin.patrocinios.store') }}" enctype="multipart/form-data" class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl grid md:grid-cols-2 gap-4">
        @csrf
        <h2 class="md:col-span-2 text-xl font-extrabold text-slate-900">Nuevo patrocinio</h2>
        <input name="name" value="{{ old('name') }}" required placeholder="Nombre (ej. Cooperativa Coofisam)" class="{{ $field }}" />
        <select name="placement" x-model="placement" class="{{ $field }}">
            @foreach (\App\Models\Sponsor::PLACEMENTS as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <input name="tagline" value="{{ old('tagline') }}" placeholder="Frase (opcional)" class="{{ $field }}" />
        <input name="url" value="{{ old('url') }}" placeholder="Enlace (https://…, opcional)" class="{{ $field }}" />
        <select name="category_id" x-show="placement === 'category'" class="{{ $field }}">
            <option value="">Categoría patrocinada…</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id') === $category->id)>{{ $category->label }}</option>
            @endforeach
        </select>
        <div class="grid grid-cols-2 gap-3">
            <label class="text-xs font-bold text-slate-500">Desde<input type="date" name="starts_on" value="{{ old('starts_on', now()->toDateString()) }}" required class="{{ $field }} mt-1" /></label>
            <label class="text-xs font-bold text-slate-500">Hasta<input type="date" name="ends_on" value="{{ old('ends_on', now()->addMonth()->toDateString()) }}" required class="{{ $field }} mt-1" /></label>
        </div>
        <label class="text-xs font-bold text-slate-500">Valor mensual del contrato ($)<input type="number" name="monthly_amount" min="0" value="{{ old('monthly_amount', 0) }}" required class="{{ $field }} mt-1" /></label>
        <label class="text-xs font-bold text-slate-500">Imagen o logo<input type="file" name="image" accept="image/*" class="{{ $field }} mt-1" /></label>
        <div class="md:col-span-2 flex justify-end">
            <button class="px-6 py-3 bg-[#ff6b00] text-white rounded-full font-bold shadow-lg shadow-[#ff6b00]/20">Guardar patrocinio</button>
        </div>
    </form>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-4">Contratos ({{ $sponsors->count() }})</h2>
        @forelse ($sponsors as $sponsor)
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 py-4 border-b border-slate-100 last:border-0">
                @if ($sponsor->image)
                    <img src="{{ $sponsor->image }}" alt="" class="w-16 h-16 rounded-xl object-cover border border-slate-200" />
                @endif
                <div class="flex-1 min-w-0">
                    <p class="font-extrabold text-slate-900">{{ $sponsor->name }}</p>
                    <p class="text-xs text-slate-500">{{ $sponsor->placementLabel() }}{{ $sponsor->category ? ' · '.$sponsor->category->label : '' }} · {{ $sponsor->starts_on->format('d/m/Y') }} al {{ $sponsor->ends_on->format('d/m/Y') }} · ${{ number_format($sponsor->monthly_amount, 0, ',', '.') }}/mes</p>
                    <span class="text-[11px] font-bold {{ $sponsor->isCurrent() ? 'text-green-600' : 'text-slate-400' }}">{{ $sponsor->isCurrent() ? 'Visible ahora' : ($sponsor->is_active ? 'Fuera de fechas' : 'Pausado') }}</span>
                </div>
                <div class="flex gap-2 shrink-0">
                    <form method="POST" action="{{ route('admin.patrocinios.update', $sponsor) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="is_active" value="{{ $sponsor->is_active ? 0 : 1 }}" />
                        <button class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">{{ $sponsor->is_active ? 'Pausar' : 'Activar' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.patrocinios.destroy', $sponsor) }}" onsubmit="return confirm('¿Eliminar este patrocinio?')">
                        @csrf @method('DELETE')
                        <button class="px-3 py-2 rounded-xl border border-red-200 text-red-500 font-bold text-xs"><x-lucide-trash-2 class="w-3.5 h-3.5" /></button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-400 py-6 text-center">Aún no hay patrocinios.</p>
        @endforelse
    </div>
</div>
@endsection
