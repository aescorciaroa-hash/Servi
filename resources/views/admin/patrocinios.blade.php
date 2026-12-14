@extends('layouts.admin')

@section('title', 'Patrocinios · Comercity')

@php
    $money = fn ($value) => '$'.number_format($value, 0, ',', '.');
    $current = $sponsors->filter->isCurrent();
@endphp

@section('content')
<div class="space-y-6 font-sans pb-12" x-data="{ placement: @js(old('placement', 'home')), name: @js(old('name', '')), tagline: @js(old('tagline', '')), preview: null, open: {{ $errors->any() || $sponsors->isEmpty() ? 'true' : 'false' }} }">
    <x-admin.page-header title="Patrocinios y convenios" subtitle="Contratos con empresas e instituciones: banner de la portada, categoría patrocinada o aliado institucional." icon="lucide-handshake" tone="tone-coral" eyebrow="Ingresos por contratos">
        <button type="button" @click="open = !open; $nextTick(() => open && $refs.form.scrollIntoView({ behavior: 'smooth', block: 'start' }))" class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-3 text-sm font-bold text-[#ffffff] shadow-lg shadow-brand/30">
            <x-lucide-plus class="h-4 w-4" /> Nuevo patrocinio
        </button>
    </x-admin.page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat label="Visibles ahora" :value="$current->count()" hint="Dentro de fechas y activos" icon="lucide-eye" tone="tone-teal" />
        <x-admin.stat label="Valor mensual" :value="$money($current->sum('monthly_amount'))" hint="Contratos vigentes" icon="lucide-banknote" tone="tone-green" value-class="text-money" />
        <x-admin.stat label="Por vencer" :value="$current->filter(fn ($s) => $s->ends_on->lte(now()->addDays(7)))->count()" hint="En los próximos 7 días" icon="lucide-alarm-clock" tone="tone-amber" />
        <x-admin.stat label="Total contratos" :value="$sponsors->count()" hint="Incluye pausados y vencidos" icon="lucide-file-signature" tone="tone-coral" />
    </div>

    {{-- Formulario nuevo patrocinio --}}
    <div x-ref="form" x-show="open" x-transition x-cloak class="scroll-mt-28">
        <x-admin.panel title="Nuevo patrocinio" subtitle="Completa los datos del contrato. Se muestra automáticamente entre las fechas indicadas." icon="lucide-file-plus" tone="tone-coral">
            <form method="POST" action="{{ route('admin.patrocinios.store') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                    <label class="sm:col-span-2"><span class="admin-label">Nombre de la empresa o institución</span>
                        <input name="name" x-model="name" required placeholder="Ej. Cooperativa Coofisam" class="admin-input" /></label>
                    <label><span class="admin-label">Dónde aparece</span>
                        <select name="placement" x-model="placement" class="admin-input">
                            @foreach (\App\Models\Sponsor::PLACEMENTS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select></label>
                    <label x-show="placement === 'category'"><span class="admin-label">Categoría patrocinada</span>
                        <select name="category_id" class="admin-input">
                            <option value="">Elige una categoría…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') === $category->id)>{{ $category->label }}</option>
                            @endforeach
                        </select></label>
                    <label :class="placement === 'category' ? 'sm:col-span-2' : ''"><span class="admin-label">Frase (opcional)</span>
                        <input name="tagline" x-model="tagline" placeholder="Ej. Tu cooperativa amiga" class="admin-input" /></label>
                    <label class="sm:col-span-2"><span class="admin-label">Enlace (opcional)</span>
                        <input name="url" value="{{ old('url') }}" placeholder="https://…" class="admin-input" /></label>
                    <label><span class="admin-label">Desde</span><input type="date" name="starts_on" value="{{ old('starts_on', now()->toDateString()) }}" required class="admin-input" /></label>
                    <label><span class="admin-label">Hasta</span><input type="date" name="ends_on" value="{{ old('ends_on', now()->addMonth()->toDateString()) }}" required class="admin-input" /></label>
                    <label><span class="admin-label">Valor mensual del contrato</span>
                        <div class="relative"><span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-gray-500">$</span>
                        <input type="number" name="monthly_amount" min="0" step="1000" value="{{ old('monthly_amount', 0) }}" required class="admin-input !pl-7" /></div></label>
                    <label><span class="admin-label">Imagen o logo</span>
                        <input type="file" name="image" accept="image/*" class="admin-input !py-2" @change="const f = $event.target.files[0]; preview = f ? URL.createObjectURL(f) : null" /></label>
                </div>

                {{-- Vista previa --}}
                <div class="flex flex-col">
                    <span class="admin-label">Vista previa</span>
                    <div class="flex-1 overflow-hidden rounded-2xl border border-white/10 bg-raised">
                        <div class="relative flex aspect-[16/9] items-center justify-center bg-brand/10">
                            <template x-if="preview"><img :src="preview" class="h-full w-full object-cover" alt=""></template>
                            <x-lucide-image class="h-10 w-10 text-primary/50" x-show="!preview" />
                            <span class="absolute left-3 top-3 rounded-full bg-[#000000]/60 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-[#ffffff]">Patrocinado</span>
                        </div>
                        <div class="p-4">
                            <p class="font-extrabold text-white" x-text="name || 'Nombre del patrocinador'"></p>
                            <p class="text-xs text-gray-500" x-text="tagline || 'Frase del patrocinador'"></p>
                        </div>
                    </div>
                    <button class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-brand px-6 py-3 text-sm font-bold text-[#ffffff] shadow-lg shadow-brand/25"><x-lucide-save class="h-4 w-4" /> Guardar patrocinio</button>
                </div>
            </form>
        </x-admin.panel>
    </div>

    {{-- Contratos --}}
    <x-admin.panel title="Contratos" :count="$sponsors->count()" icon="lucide-file-signature" tone="tone-coral">
        @if ($sponsors->isEmpty())
            <x-admin.empty text="Aún no hay patrocinios." hint="Usa «Nuevo patrocinio» para registrar el primero." icon="lucide-handshake" />
        @else
            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @foreach ($sponsors as $sponsor)
                    @php
                        $total = max(1, $sponsor->starts_on->diffInDays($sponsor->ends_on));
                        $done = min($total, max(0, $sponsor->starts_on->diffInDays(now(), false)));
                        $left = (int) max(0, now()->startOfDay()->diffInDays($sponsor->ends_on, false));
                        [$state, $pill] = $sponsor->isCurrent() ? ['Visible ahora', 'pill-ok'] : ($sponsor->is_active ? ['Fuera de fechas', 'pill-muted'] : ['Pausado', 'pill-warn']);
                    @endphp
                    <div class="flex flex-col overflow-hidden rounded-2xl border border-white/5 bg-raised">
                        <div class="relative flex h-28 items-center justify-center bg-brand/10">
                            @if ($sponsor->image)
                                <img src="{{ \App\Support\Thumb::url($sponsor->image, 640) }}" alt="" loading="lazy" class="h-full w-full object-cover {{ $sponsor->isCurrent() ? '' : 'grayscale' }}" />
                            @else
                                <x-admin.avatar :name="$sponsor->name" size="h-14 w-14 text-lg" />
                            @endif
                            <span class="pill {{ $pill }} absolute left-3 top-3 shadow">{{ $state }}</span>
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <p class="font-extrabold text-white">{{ $sponsor->name }}</p>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $sponsor->placementLabel() }}{{ $sponsor->category ? ' · '.$sponsor->category->label : '' }}</p>
                            <p class="mt-3 text-lg font-black text-money">{{ $money($sponsor->monthly_amount) }}<span class="text-xs font-bold text-gray-500">/mes</span></p>

                            <div class="mt-3">
                                <div class="mb-1 flex justify-between text-[11px] font-semibold text-gray-500">
                                    <span>{{ $sponsor->starts_on->format('d/m/Y') }}</span>
                                    <span class="{{ $left <= 7 && $sponsor->isCurrent() ? 'font-black text-primary' : '' }}">{{ $left > 0 ? 'Quedan '.$left.' días' : 'Terminó' }}</span>
                                    <span>{{ $sponsor->ends_on->format('d/m/Y') }}</span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-primary" style="width: {{ round($done / $total * 100) }}%"></div></div>
                            </div>

                            <div class="mt-4 flex gap-2 pt-1">
                                <form method="POST" action="{{ route('admin.patrocinios.update', $sponsor) }}" class="flex-1">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="is_active" value="{{ $sponsor->is_active ? 0 : 1 }}" />
                                    <button class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-white/10 bg-surface px-3 py-2 text-xs font-bold text-gray-300 hover:text-white">
                                        @if ($sponsor->is_active)<x-lucide-pause class="h-3.5 w-3.5" /> Pausar @else<x-lucide-play class="h-3.5 w-3.5" /> Activar @endif
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.patrocinios.destroy', $sponsor) }}" onsubmit="return confirm('¿Eliminar este patrocinio?')">
                                    @csrf @method('DELETE')
                                    <button class="flex h-full items-center rounded-xl border border-red-500/30 px-3 text-loss hover:bg-red-500/10" title="Eliminar"><x-lucide-trash-2 class="h-4 w-4" /></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.panel>
</div>
@endsection
