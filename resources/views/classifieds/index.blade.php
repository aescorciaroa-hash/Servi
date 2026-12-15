@extends('layouts.app')

@section('title', ($isJob ? 'Empleos' : 'Clasificados').' · Comercity')

@php
    $route = $isJob ? 'jobs.index' : 'classifieds.index';
    $money = fn ($value) => '$'.number_format($value, 0, ',', '.');
@endphp

@section('content')
<div class="{{ $isJob ? 'tone-violet' : 'tone-coral' }} space-y-6 pb-12" x-data="{ publishing: {{ $errors->any() || ($openPublish && $canPublish) ? 'true' : 'false' }} }">
    {{-- Encabezado --}}
    <div class="relative overflow-hidden rounded-[2rem] border border-white/5 bg-surface p-7 sm:p-9 shadow-2xl">
        <div class="absolute -top-24 -right-16 w-72 h-72 rounded-full bg-brand/10 blur-3xl"></div>
        <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-[0.18em] text-primary">
                    @if ($isJob)
                        <x-lucide-briefcase class="w-4 h-4" /> Bolsa de empleo local
                    @else
                        <x-lucide-tag class="w-4 h-4" /> Clasificados de Yaguará
                    @endif
                </span>
                <h1 class="mt-2 text-3xl sm:text-4xl font-black text-white tracking-tight">{{ $isJob ? 'Empleos en el pueblo' : 'Compra, vende y arrienda entre vecinos' }}</h1>
                <p class="mt-2 text-sm text-zinc-400 max-w-2xl">
                    @if ($isJob)
                        @if ($canPublish)
                            Publica las vacantes de tu negocio y recibe a los interesados directo por WhatsApp.
                        @else
                            Vacantes de los negocios de la región. Postúlate directo por WhatsApp.
                        @endif
                    @else
                        Publicar es gratis por {{ \App\Models\Classified::DAYS_ACTIVE }} días. El trato lo haces directo con el anunciante por WhatsApp.
                    @endif
                </p>
            </div>
            <div class="flex gap-2 shrink-0">
                @unless ($ownerMode)
                    <a href="{{ route($isJob ? 'classifieds.index' : 'jobs.index') }}" class="px-4 py-3 rounded-2xl bg-raised border border-white/10 text-sm font-bold text-zinc-300 hover:text-white">
                        {{ $isJob ? 'Ver clasificados' : 'Ver empleos' }}
                    </a>
                @endunless
                @if ($canPublish)
                    <button @click="publishing = true" class="px-5 py-3 rounded-2xl bg-gradient-to-r from-brand to-brand-deep text-white text-sm font-extrabold shadow-lg shadow-brand/25 flex items-center gap-2">
                        <x-lucide-plus class="w-4 h-4" /> {{ $isJob ? 'Publicar vacante' : 'Publicar gratis' }}
                    </button>
                @elseif ($isJob && ! auth()->check())
                    {{-- Las vacantes las publican los negocios --}}
                    <a href="{{ route('business.register') }}" class="px-5 py-3 rounded-2xl bg-gradient-to-r from-brand to-brand-deep text-white text-sm font-extrabold shadow-lg shadow-brand/25">¿Tienes un negocio? Publica vacantes</a>
                @elseif (! $isJob && ! auth()->check())
                    <a href="{{ route('login') }}" class="px-5 py-3 rounded-2xl bg-gradient-to-r from-brand to-brand-deep text-white text-sm font-extrabold shadow-lg shadow-brand/25">Inicia sesión para publicar</a>
                @endif
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm font-bold flex items-center gap-2">
            <x-lucide-check-circle-2 class="w-4 h-4 shrink-0" /> {{ session('success') }}
        </div>
    @endif
    @error('balance')
        <div class="p-4 rounded-2xl bg-red-500/10 border border-red-500/30 text-red-400 text-sm font-bold flex flex-wrap items-center gap-2">
            <x-lucide-alert-circle class="w-4 h-4 shrink-0" /> {{ $message }}
            <a href="{{ route('wallet.index') }}" class="underline">Recargar saldo</a>
        </div>
    @enderror

    {{-- Filtros --}}
    <form method="GET" action="{{ route($route) }}" class="flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <x-lucide-search class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-zinc-500" />
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ $isJob ? 'Buscar vacantes…' : 'Buscar motos, arriendos, lotes…' }}"
                class="w-full bg-surface border border-white/10 rounded-full pl-11 pr-4 py-3 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-primary/60" />
        </div>
        <select name="categoria" onchange="this.form.submit()" class="bg-surface border border-white/10 rounded-full px-4 py-3 text-sm text-white">
            <option value="">Todas las categorías</option>
            @foreach ($categories as $key => $label)
                <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </form>

    {{-- Listado --}}
    @if ($items->isEmpty())
        <div class="rounded-[2rem] border border-white/5 bg-surface py-16 text-center">
            <x-dynamic-component :component="$isJob ? 'lucide-briefcase' : 'lucide-tag'" class="w-12 h-12 text-zinc-600 mx-auto mb-3" />
            <p class="font-bold text-zinc-400">{{ $isJob ? 'No hay vacantes publicadas por ahora.' : 'No hay clasificados con esos filtros.' }}</p>
        </div>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($items as $item)
                <article class="relative flex flex-col rounded-[1.75rem] overflow-hidden bg-surface border {{ $item->isFeatured() ? 'border-primary/50 shadow-[0_0_30px_-10px_rgba(14,165,233,0.45)]' : 'border-white/5' }}">
                    @if ($item->image)
                        <img src="{{ $item->image }}" alt="{{ $item->title }}" loading="lazy" class="h-44 w-full object-cover" />
                    @endif
                    <div class="flex-1 p-5 flex flex-col">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full bg-white/[0.06] text-zinc-400">{{ $item->categoryLabel() }}</span>
                            @if ($item->isFeatured())
                                <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full bg-gold text-black flex items-center gap-1"><x-lucide-star class="w-3 h-3" /> Destacado</span>
                            @endif
                        </div>
                        <h3 class="text-lg font-extrabold text-white leading-tight">{{ $item->title }}</h3>
                        <p class="mt-1.5 text-sm text-zinc-400 line-clamp-3 whitespace-pre-line">{{ $item->description }}</p>
                        <div class="mt-auto pt-4 flex items-center justify-between gap-3">
                            <div>
                                @if ($isJob)
                                    <p class="text-sm font-black text-emerald-400">{{ $item->salary ?: 'Salario a convenir' }}</p>
                                @else
                                    <p class="tone-green text-lg font-black text-primary">{{ $item->price ? $money($item->price) : 'A convenir' }}</p>
                                @endif
                                <p class="text-[11px] text-zinc-500">{{ $item->created_at->diffForHumans() }}</p>
                            </div>
                            @if ((int) $item->user_id === (int) auth()->id())
                                <span class="shrink-0 px-3 py-2 rounded-xl bg-brand/10 border border-primary/30 text-primary text-xs font-extrabold">{{ $isJob ? 'Tu vacante' : 'Tu anuncio' }}</span>
                            @else
                                <a href="{{ $item->whatsappUrl() }}" target="_blank" rel="noopener" class="shrink-0 px-4 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#1ebe5b] text-white text-sm font-extrabold flex items-center gap-1.5">
                                    <x-lucide-message-circle class="w-4 h-4" /> {{ $isJob ? 'Postularme' : 'Escribir' }}
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        {{ $items->links() }}
    @endif

    {{-- Mis anuncios --}}
    @if ($mine->isNotEmpty())
        <div class="rounded-[2rem] border border-white/5 bg-surface p-6">
            <h2 class="text-lg font-black text-white mb-4">{{ $isJob ? 'Mis vacantes' : 'Mis clasificados' }}</h2>
            <div class="space-y-3">
                @foreach ($mine as $item)
                    @php($active = $item->status === 'active' && $item->expires_at->isFuture())
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 justify-between rounded-2xl bg-raised border border-white/5 p-4">
                        <div class="min-w-0">
                            <p class="font-bold text-white truncate">{{ $item->title }}</p>
                            <p class="text-xs text-zinc-500">
                                @if (! $active)
                                    {{ $item->status === 'removed' ? 'Retirado' : 'Vencido' }}
                                @elseif ($item->isFeatured())
                                    <span class="text-primary font-bold">Destacado hasta el {{ $item->featured_until->format('d/m/Y') }}</span> · vence el {{ $item->expires_at->format('d/m/Y') }}
                                @else
                                    Publicado · vence el {{ $item->expires_at->format('d/m/Y') }}
                                @endif
                            </p>
                        </div>
                        @if ($active)
                            <div class="flex gap-2 shrink-0">
                                <form method="POST" action="{{ route('classifieds.feature', $item) }}" data-pay="{{ $featurePrice }}" data-pay-title="Destacar clasificado {{ $featureDays }} días">
                                    @csrf
                                    <button class="px-4 py-2 rounded-xl bg-brand/15 border border-primary/30 text-primary text-xs font-extrabold flex items-center gap-1.5">
                                        <x-lucide-star class="w-3.5 h-3.5" /> Destacar {{ $featureDays }} días · {{ $money($featurePrice) }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('classifieds.destroy', $item) }}" onsubmit="return confirm('¿Retirar este anuncio?')">
                                    @csrf @method('DELETE')
                                    <button class="px-3 py-2 rounded-xl border border-white/10 text-zinc-400 hover:text-red-400 text-xs font-bold"><x-lucide-trash-2 class="w-3.5 h-3.5" /></button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Publicar --}}
    @if ($canPublish)
        <div x-show="publishing" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm overflow-y-auto" @keydown.escape.window="publishing = false">
            <form method="POST" action="{{ route('classifieds.store') }}" enctype="multipart/form-data" @if ($isJob) data-pay="{{ $jobPrice }}" data-pay-title="Publicar vacante" @endif @click.outside="publishing = false"
                class="w-full max-w-lg bg-surface border border-white/10 rounded-[2rem] p-6 sm:p-7 space-y-4 my-8">
                @csrf
                <input type="hidden" name="kind" value="{{ $kind }}" />
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-black text-white">{{ $isJob ? 'Publicar vacante' : 'Publicar clasificado' }}</h2>
                    <button type="button" @click="publishing = false" class="text-zinc-400 hover:text-white"><x-lucide-x class="w-5 h-5" /></button>
                </div>
                <p class="text-xs rounded-xl px-3 py-2 {{ $isJob ? 'bg-amber-500/10 text-amber-400' : 'bg-emerald-500/10 text-emerald-400' }} font-semibold">
                    {{ $isJob ? 'Publicar la vacante cuesta '.$money($jobPrice).' (con saldo, tarjeta, PSE, Nequi o DaviPlata) y dura '.\App\Models\Classified::DAYS_ACTIVE.' días.' : 'Es gratis por '.\App\Models\Classified::DAYS_ACTIVE.' días. Si quieres, luego lo destacas.' }}
                </p>

                @if ($errors->any() && ! $errors->has('balance'))
                    <p class="text-sm font-semibold text-red-400">{{ $errors->first() }}</p>
                @endif

                <select name="category" required class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white">
                    <option value="">Categoría…</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <input name="title" value="{{ old('title') }}" maxlength="80" required placeholder="{{ $isJob ? 'Ej. Se necesita mesero(a) fines de semana' : 'Ej. Vendo moto Boxer 2019' }}"
                    class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-zinc-500" />
                <textarea name="description" maxlength="1000" required rows="4" placeholder="{{ $isJob ? 'Requisitos, horario, lugar de trabajo…' : 'Estado, detalles, dónde verlo…' }}"
                    class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-zinc-500 resize-none">{{ old('description') }}</textarea>
                <div class="grid grid-cols-2 gap-3">
                    @if ($isJob)
                        <input name="salary" value="{{ old('salary') }}" maxlength="60" placeholder="Salario (opcional)" class="bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-zinc-500" />
                    @else
                        <input name="price" type="number" min="0" value="{{ old('price') }}" placeholder="Precio (opcional)" class="bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-zinc-500" />
                    @endif
                    <input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required placeholder="WhatsApp de contacto" class="bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white placeholder-zinc-500" />
                </div>
                <input type="file" name="image" accept="image/*" class="w-full bg-raised border border-white/10 rounded-xl px-4 py-2.5 text-xs text-zinc-300 file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-brand/20 file:text-primary" />
                <button class="w-full py-3.5 rounded-xl bg-gradient-to-r from-brand to-brand-deep text-white font-extrabold">
                    {{ $isJob ? 'Publicar y pagar '.$money($jobPrice) : 'Publicar gratis' }}
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
