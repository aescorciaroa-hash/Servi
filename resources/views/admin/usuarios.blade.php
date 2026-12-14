@extends('layouts.admin')

@section('title', 'Usuarios · Comercity')

@php($money = fn ($value) => '$'.number_format($value, 0, ',', '.'))
@php($roleInfo = ['client' => ['Cliente', 'pill-muted'], 'provider' => ['Negocio', 'pill-info'], 'admin' => ['Super admin', 'pill-ok']])

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Usuarios" subtitle="Personas registradas, su tipo de cuenta y el saldo prepago que tienen disponible." icon="lucide-users" tone="tone-teal" eyebrow="Comunidad" />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat label="Usuarios" :value="number_format($roleCounts->sum(), 0, ',', '.')" :hint="'+'.$newThisWeek.' esta semana'" icon="lucide-users" tone="tone-teal" />
        <x-admin.stat label="Cuentas de negocio" :value="$roleCounts[\App\Models\Role::PROVIDER] ?? 0" hint="Dueños de negocios" icon="lucide-store" tone="tone-amber" :href="route('admin.usuarios', ['rol' => 'negocios'])" />
        <x-admin.stat label="Clientes" :value="$roleCounts[\App\Models\Role::CLIENT] ?? 0" hint="Personas que buscan" icon="lucide-user" tone="tone-violet" :href="route('admin.usuarios', ['rol' => 'clientes'])" />
        <x-admin.stat label="Saldo en cuentas" :value="$money($totalBalance)" hint="Prepago sin gastar" icon="lucide-wallet" tone="tone-green" value-class="text-money" />
    </div>

    <x-admin.panel title="Todas las cuentas" :count="$users->total()" icon="lucide-list" tone="tone-teal" flush>
        <x-slot:actions>
            <form method="GET" class="relative">
                @if ($role)<input type="hidden" name="rol" value="{{ $role }}">@endif
                <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Buscar por nombre o correo…" class="admin-input !w-64 !rounded-xl !py-2 !pl-9" />
            </form>
        </x-slot:actions>

        <div class="flex flex-wrap gap-2 border-b border-white/5 px-5 py-3 sm:px-6">
            @foreach ([null => 'Todos', 'negocios' => 'Negocios', 'clientes' => 'Clientes', 'admins' => 'Super admins'] as $key => $label)
                <a href="{{ route('admin.usuarios', array_filter(['rol' => $key ?: null, 'q' => $search ?: null])) }}" class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors {{ $role === ($key ?: null) ? 'border-transparent bg-brand text-[#ffffff]' : 'border-white/10 text-gray-400 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/5 text-left text-[11px] font-black uppercase tracking-wider text-gray-500">
                        <th class="px-6 py-3">Persona</th><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Negocios</th><th class="px-4 py-3">Saldo</th><th class="px-6 py-3">Registro</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php([$roleLabel, $rolePill] = $roleInfo[$user->roleName()] ?? [$user->roleName(), 'pill-muted'])
                        <tr class="admin-row border-b border-white/5 last:border-0">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <x-admin.avatar :name="$user->name" size="h-9 w-9 text-xs" />
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-white">{{ $user->name }} @if ($user->is(auth()->user()))<span class="text-xs text-primary">(tú)</span>@endif</p>
                                        <p class="truncate text-xs text-gray-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3"><span class="pill {{ $rolePill }}">{{ $roleLabel }}</span></td>
                            <td class="px-4 py-3 text-gray-400">{{ $user->businesses_count ?: '—' }}</td>
                            <td class="px-4 py-3 font-black {{ $user->balance > 0 ? 'text-money' : 'text-gray-500' }}">{{ $money($user->balance) }}</td>
                            <td class="whitespace-nowrap px-6 py-3 text-gray-500">{{ $user->created_at?->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6"><x-admin.empty text="No hay usuarios con ese filtro." icon="lucide-search-x" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-white/5 px-6 py-4">{{ $users->links() }}</div>
        @endif
    </x-admin.panel>

    <div class="grid gap-6 lg:grid-cols-5">
        <x-admin.panel title="Super admins" :count="$owners->count()" subtitle="Los dueños del sistema. Tienen acceso completo al panel." icon="lucide-crown" tone="tone-amber" class="lg:col-span-2">
            <div class="space-y-2">
                @foreach ($owners as $owner)
                    <div class="flex items-center gap-3 rounded-2xl border border-white/5 bg-raised p-3">
                        <x-admin.avatar :name="$owner->name" size="h-10 w-10 text-xs" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-white">{{ $owner->name }} @if ($owner->is(auth()->user()))<span class="text-xs text-primary">(tú)</span>@endif</p>
                            <p class="truncate text-xs text-gray-500">{{ $owner->email }}</p>
                        </div>
                        <span class="shrink-0 text-[11px] text-gray-500">Desde {{ $owner->created_at?->format('d/m/Y') }}</span>
                    </div>
                @endforeach
            </div>
        </x-admin.panel>

        <x-admin.panel title="Agregar otro dueño" subtitle="Solo para socios del sistema: tendrá acceso a todo, incluidos precios e ingresos." icon="lucide-user-plus" tone="tone-amber" class="lg:col-span-3">
            <form method="POST" action="{{ route('admin.usuarios.store') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <label><span class="admin-label">Nombre completo</span><input name="name" value="{{ old('name') }}" required class="admin-input" /></label>
                <label><span class="admin-label">Correo</span><input type="email" name="email" value="{{ old('email') }}" required class="admin-input" /></label>
                <label class="sm:col-span-2"><span class="admin-label">Celular (opcional)</span><input name="phone" value="{{ old('phone') }}" class="admin-input" /></label>
                <label><span class="admin-label">Contraseña</span><input type="password" name="password" required autocomplete="new-password" placeholder="Mín. 10, letras y números" class="admin-input" /></label>
                <label><span class="admin-label">Repite la contraseña</span><input type="password" name="password_confirmation" required autocomplete="new-password" class="admin-input" /></label>
                <div class="flex items-center justify-between gap-3 sm:col-span-2">
                    <p class="flex items-center gap-1.5 text-xs text-gray-500"><x-lucide-shield-alert class="h-4 w-4 text-primary" /> Tendrá acceso completo al sistema.</p>
                    <button class="inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-[#ffffff] shadow-lg shadow-brand/25" onclick="return confirm('Esta persona tendrá acceso completo al sistema. ¿Continuar?')"><x-lucide-user-plus class="h-4 w-4" /> Agregar super admin</button>
                </div>
            </form>
        </x-admin.panel>
    </div>
</div>
@endsection
