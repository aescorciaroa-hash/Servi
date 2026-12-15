@extends('layouts.app')

@section('title', 'Mi cuenta · Comercity')

@section('content')
@php
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ')->value() ?: $user->name;
    $initials = \Illuminate\Support\Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $tabs = [
        'favoritos' => ['label' => 'Favoritos', 'icon' => 'lucide-heart', 'tone' => 'tone-coral', 'count' => count($favorites)],
        'mensajes' => ['label' => 'Mensajes', 'icon' => 'lucide-message-circle', 'tone' => 'tone-teal', 'count' => $conversations->count()],
        'resenas' => ['label' => 'Mis reseñas', 'icon' => 'lucide-star', 'tone' => 'tone-amber', 'count' => $reviews->count()],
        'clasificados' => ['label' => 'Mis clasificados', 'icon' => 'lucide-tag', 'tone' => 'tone-violet', 'count' => $classifieds->count()],
        'datos' => ['label' => 'Mis datos', 'icon' => 'lucide-user-cog', 'tone' => 'tone-green', 'count' => null],
    ];
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-16" x-data="{ tab: @js($tab), favorites: @js($favorites) }">
    {{-- Encabezado --}}
    <div class="relative overflow-hidden rounded-[2rem] border border-white/[0.06] bg-surface p-6 sm:p-8 shadow-xl">
        <div class="pointer-events-none absolute -top-24 -right-16 h-72 w-72 rounded-full bg-brand/10 blur-3xl"></div>
        <div class="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand to-brand-deep text-2xl font-black text-[#ffffff] shadow-lg">
                    {{ $initials ?: 'C' }}
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-black uppercase tracking-[0.18em] text-primary">Mi cuenta</p>
                    <h1 class="truncate text-2xl sm:text-3xl font-black tracking-tight text-white">Hola, {{ $firstName }}</h1>
                    <p class="truncate text-sm text-zinc-400">{{ $user->email }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('wallet.index') }}" class="flex items-center gap-2 rounded-2xl border border-white/[0.08] bg-raised px-4 py-2.5 text-sm font-semibold text-zinc-300 transition-colors hover:bg-field hover:text-white">
                    <x-lucide-wallet class="h-4 w-4 text-emerald-400" /> Mi saldo
                    <span class="font-black text-emerald-400">${{ number_format($user->balance, 0, ',', '.') }}</span>
                </a>
                <a href="{{ route('home') }}#directorio" class="flex items-center gap-2 rounded-2xl bg-brand px-4 py-2.5 text-sm font-bold text-[#ffffff] shadow-lg shadow-brand/25 transition hover:bg-brand-hover">
                    <x-lucide-search class="h-4 w-4" /> Buscar negocios
                </a>
            </div>
        </div>

        {{-- Resumen --}}
        <div class="relative mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach (array_slice($tabs, 0, 4, true) as $key => $item)
                <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-primary/40 bg-brand/10' : 'border-white/[0.06] bg-raised hover:border-white/15'"
                    class="{{ $item['tone'] }} flex items-center gap-3 rounded-2xl border p-4 text-left transition-colors">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand/15 text-primary">
                        <x-dynamic-component :component="$item['icon']" class="h-5 w-5" />
                    </span>
                    <span>
                        <span class="block text-2xl font-black leading-none text-white">{{ $item['count'] }}</span>
                        <span class="mt-1 block text-xs font-semibold text-zinc-400">{{ $item['label'] }}</span>
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    @if (session('success'))
        <div class="flex items-center gap-2 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm font-bold text-emerald-400">
            <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" /> {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="flex items-center gap-2 rounded-2xl border border-red-500/30 bg-red-500/10 p-4 text-sm font-bold text-red-400">
            <x-lucide-alert-circle class="h-4 w-4 shrink-0" /> {{ $errors->first() }}
        </div>
    @endif

    {{-- Pestañas --}}
    <nav class="flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $key => $item)
            <button type="button" @click="tab = '{{ $key }}'; history.replaceState(null, '', '?tab={{ $key }}')"
                :class="tab === '{{ $key }}' ? 'bg-brand text-[#ffffff] border-transparent shadow-lg shadow-brand/20' : 'bg-surface text-zinc-300 border-white/[0.08] hover:text-white'"
                class="flex shrink-0 items-center gap-2 rounded-full border px-4 py-2.5 text-sm font-bold transition-colors">
                <x-dynamic-component :component="$item['icon']" class="h-4 w-4" />
                {{ $item['label'] }}
            </button>
        @endforeach
    </nav>

    {{-- Favoritos --}}
    <section x-show="tab === 'favoritos'" x-cloak>
        <div x-show="favorites.filter(b => $store.favorites.has(b.id)).length > 0" class="grid grid-cols-1 items-start gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="business in favorites.filter(b => $store.favorites.has(b.id))" :key="business.id">
                <x-business-card />
            </template>
        </div>
        <div x-show="favorites.filter(b => $store.favorites.has(b.id)).length === 0" class="rounded-[2rem] border border-dashed border-white/10 bg-surface p-10 text-center">
            <x-lucide-heart class="mx-auto h-10 w-10 text-zinc-500" />
            <p class="mt-3 font-bold text-white">Aún no tienes favoritos</p>
            <p class="mt-1 text-sm text-zinc-400">Toca el corazón de un negocio para guardarlo aquí y encontrarlo rápido.</p>
            <a href="{{ route('home') }}#directorio" class="mt-5 inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-sm font-bold text-[#ffffff]">
                <x-lucide-search class="h-4 w-4" /> Ver negocios
            </a>
        </div>
    </section>

    {{-- Mensajes --}}
    <section x-show="tab === 'mensajes'" x-cloak class="rounded-[2rem] border border-white/[0.06] bg-surface">
        @forelse ($conversations as $message)
            <a href="{{ route('chat', ['business' => $message->business_id]) }}" class="flex items-center gap-4 border-b border-white/[0.06] p-4 transition-colors last:border-0 hover:bg-raised sm:p-5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#ffffff] p-1">
                    @if ($message->business?->avatar)
                        <img src="{{ \App\Support\Thumb::url($message->business->avatar, 160) }}" alt="" class="h-full w-full object-contain" loading="lazy" />
                    @else
                        <x-lucide-store class="h-6 w-6 text-zinc-400" />
                    @endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center justify-between gap-3">
                        <span class="truncate font-bold text-white">{{ $message->business?->name }}</span>
                        <span class="shrink-0 text-xs text-zinc-500">{{ $message->created_at->diffForHumans() }}</span>
                    </span>
                    <span class="mt-0.5 block truncate text-sm text-zinc-400">
                        {{ (int) $message->sender_id === (int) $user->id ? 'Tú: ' : '' }}{{ $message->content }}
                    </span>
                </span>
                <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-zinc-500" />
            </a>
        @empty
            <div class="p-10 text-center">
                <x-lucide-message-circle class="mx-auto h-10 w-10 text-zinc-500" />
                <p class="mt-3 font-bold text-white">No tienes conversaciones</p>
                <p class="mt-1 text-sm text-zinc-400">Cuando le escribas a un negocio desde su perfil, la conversación aparecerá aquí.</p>
            </div>
        @endforelse
    </section>

    {{-- Reseñas --}}
    <section x-show="tab === 'resenas'" x-cloak class="grid gap-4 md:grid-cols-2">
        @forelse ($reviews as $review)
            <a href="{{ $review->business ? route('provider.show', $review->business) : '#' }}" class="rounded-[1.5rem] border border-white/[0.06] bg-surface p-5 transition-colors hover:border-white/15">
                <div class="flex items-center justify-between gap-3">
                    <p class="truncate font-bold text-white">{{ $review->business?->name ?? 'Negocio eliminado' }}</p>
                    <span class="shrink-0 text-xs text-zinc-500">{{ $review->created_at->diffForHumans() }}</span>
                </div>
                <div class="mt-2 flex items-center gap-0.5 text-amber-400">
                    @for ($i = 1; $i <= 5; $i++)
                        <x-lucide-star class="h-4 w-4 {{ $i <= $review->rating ? 'fill-current' : 'opacity-30' }}" />
                    @endfor
                </div>
                @if ($review->comment)
                    <p class="mt-2 line-clamp-3 text-sm text-zinc-300">{{ $review->comment }}</p>
                @endif
            </a>
        @empty
            <div class="rounded-[2rem] border border-dashed border-white/10 bg-surface p-10 text-center md:col-span-2">
                <x-lucide-star class="mx-auto h-10 w-10 text-zinc-500" />
                <p class="mt-3 font-bold text-white">Aún no has dejado reseñas</p>
                <p class="mt-1 text-sm text-zinc-400">Tu opinión ayuda a otros vecinos a elegir. Puedes calificar desde el perfil de cada negocio.</p>
            </div>
        @endforelse
    </section>

    {{-- Clasificados --}}
    <section x-show="tab === 'clasificados'" x-cloak class="space-y-4">
        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ route('classifieds.index') }}" class="flex items-center gap-2 rounded-full bg-brand px-4 py-2.5 text-sm font-bold text-[#ffffff]">
                <x-lucide-plus class="h-4 w-4" /> Publicar clasificado
            </a>
        </div>
        <div class="rounded-[2rem] border border-white/[0.06] bg-surface">
            @forelse ($classifieds as $classified)
                @php
                    $active = $classified->status === 'active' && $classified->expires_at?->isFuture();
                @endphp
                <div class="flex items-center gap-4 border-b border-white/[0.06] p-4 last:border-0 sm:p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-raised">
                        @if ($classified->image)
                            <img src="{{ \App\Support\Thumb::url($classified->image, 160) }}" alt="" class="h-full w-full object-cover" loading="lazy" />
                        @else
                            <x-dynamic-component :component="$classified->kind === \App\Models\Classified::JOB ? 'lucide-briefcase' : 'lucide-tag'" class="h-5 w-5 text-zinc-400" />
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold text-white">{{ $classified->title }}</span>
                        <span class="mt-0.5 block text-xs text-zinc-400">
                            {{ $classified->kind === \App\Models\Classified::JOB ? 'Empleo' : 'Clasificado' }}
                            @if ($classified->expires_at)
                                · {{ $active ? 'vence' : 'venció' }} {{ $classified->expires_at->diffForHumans() }}
                            @endif
                        </span>
                    </span>
                    <span class="pill {{ $active ? 'pill-ok' : 'pill-muted' }}">{{ $active ? 'Activo' : 'Vencido' }}</span>
                </div>
            @empty
                <div class="p-10 text-center">
                    <x-lucide-tag class="mx-auto h-10 w-10 text-zinc-500" />
                    <p class="mt-3 font-bold text-white">No has publicado clasificados</p>
                    <p class="mt-1 text-sm text-zinc-400">Vende, compra, arrienda o publica un empleo para la gente del pueblo.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Mis datos --}}
    <section x-show="tab === 'datos'" x-cloak class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('account.update') }}" class="space-y-4 rounded-[2rem] border border-white/[0.06] bg-surface p-6">
            @csrf
            @method('PUT')
            <h2 class="flex items-center gap-2 text-lg font-black text-white"><x-lucide-user-cog class="h-5 w-5 text-primary" /> Mis datos</h2>
            <div>
                <label class="admin-label" for="name">Nombre</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" class="admin-input" />
            </div>
            <div>
                <label class="admin-label" for="email">Correo</label>
                <input id="email" value="{{ $user->email }}" disabled class="admin-input opacity-60" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="admin-label" for="phone">Celular</label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" inputmode="tel" class="admin-input" />
                </div>
                <div>
                    <label class="admin-label" for="address">Dirección</label>
                    <input id="address" name="address" value="{{ old('address', $user->address) }}" maxlength="255" class="admin-input" />
                </div>
            </div>
            <button type="submit" class="flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-sm font-bold text-[#ffffff]">
                <x-lucide-save class="h-4 w-4" /> Guardar cambios
            </button>
        </form>

        <form method="POST" action="{{ route('account.password') }}" class="space-y-4 rounded-[2rem] border border-white/[0.06] bg-surface p-6">
            @csrf
            @method('PUT')
            <h2 class="flex items-center gap-2 text-lg font-black text-white"><x-lucide-lock class="h-5 w-5 text-primary" /> Cambiar contraseña</h2>
            <div>
                <label class="admin-label" for="current_password">Contraseña actual</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="admin-input" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="admin-label" for="password">Nueva contraseña</label>
                    <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="admin-input" />
                </div>
                <div>
                    <label class="admin-label" for="password_confirmation">Repítela</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="admin-input" />
                </div>
            </div>
            <button type="submit" class="flex items-center gap-2 rounded-full border border-white/10 bg-raised px-5 py-2.5 text-sm font-bold text-white hover:bg-field">
                <x-lucide-key-round class="h-4 w-4" /> Cambiar contraseña
            </button>
        </form>
    </section>
</div>
@endsection
