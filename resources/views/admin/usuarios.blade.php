@extends('layouts.admin')

@section('title', 'Usuarios · Servi-Go')

@php($field = 'w-full bg-white keep-colors border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#ff6b00]')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Usuarios" subtitle="Personas registradas, su rol y el saldo prepago que tienen disponible.">
        <div class="bg-emerald-500/15 px-6 py-3 rounded-2xl border border-emerald-500/30 text-center">
            <p class="text-emerald-400 text-xs font-bold uppercase mb-1">Saldo en cuentas</p>
            <p class="text-2xl font-black text-emerald-400">${{ number_format($totalBalance, 0, ',', '.') }}</p>
        </div>
    </x-admin.page-header>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
            <h2 class="text-xl font-extrabold text-slate-900 flex items-center gap-2"><x-lucide-crown class="w-5 h-5 text-[#ff6b00]" /> Super admins</h2>
            <p class="text-xs text-slate-500 mt-1 mb-4">Los dueños del sistema. Tienen acceso completo al panel.</p>
            <ul class="divide-y divide-slate-100">
                @foreach ($owners as $owner)
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-800 truncate">{{ $owner->name }} @if ($owner->is(auth()->user()))<span class="text-xs font-bold text-[#ff6b00]">(tú)</span>@endif</p>
                            <p class="text-xs text-slate-500 truncate">{{ $owner->email }}</p>
                        </div>
                        <span class="text-xs text-slate-400 shrink-0">Desde {{ $owner->created_at?->format('d/m/Y') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <form method="POST" action="{{ route('admin.usuarios.store') }}" class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl grid sm:grid-cols-2 gap-3 content-start">
            @csrf
            <div class="sm:col-span-2">
                <h2 class="text-xl font-extrabold text-slate-900">Agregar otro dueño</h2>
                <p class="text-xs text-slate-500 mt-1">Solo para socios del sistema: tendrá acceso a todo, incluidos precios e ingresos.</p>
            </div>
            <input name="name" value="{{ old('name') }}" required placeholder="Nombre completo" class="{{ $field }}" />
            <input type="email" name="email" value="{{ old('email') }}" required placeholder="Correo" class="{{ $field }}" />
            <input name="phone" value="{{ old('phone') }}" placeholder="Celular (opcional)" class="{{ $field }} sm:col-span-2" />
            <input type="password" name="password" required autocomplete="new-password" placeholder="Contraseña (mín. 10, letras y números)" class="{{ $field }}" />
            <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repite la contraseña" class="{{ $field }}" />
            <button class="sm:col-span-2 bg-[#ff6b00] hover:bg-[#ff5500] text-white font-bold rounded-xl py-2.5 text-sm" onclick="return confirm('Esta persona tendrá acceso completo al sistema. ¿Continuar?')">Agregar super admin</button>
        </form>
    </div>

    <form method="GET" class="max-w-md">
        <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por nombre o correo…" class="w-full bg-surface border border-white/10 rounded-full px-5 py-3 text-sm text-white placeholder-zinc-500" />
    </form>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wider text-slate-400 border-b border-slate-100">
                    <th class="py-2 pr-4">Nombre</th><th class="py-2 pr-4">Correo</th><th class="py-2 pr-4">Rol</th><th class="py-2 pr-4">Negocios</th><th class="py-2 pr-4">Saldo</th><th class="py-2">Registro</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-b border-slate-50">
                        <td class="py-2.5 pr-4 font-bold text-slate-800">{{ $user->name }}</td>
                        <td class="py-2.5 pr-4 text-slate-500">{{ $user->email }}</td>
                        <td class="py-2.5 pr-4"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">{{ ['client' => 'Cliente', 'provider' => 'Negocio', 'admin' => 'Super admin'][$user->roleName()] ?? $user->roleName() }}</span></td>
                        <td class="py-2.5 pr-4 text-slate-500">{{ $user->businesses_count }}</td>
                        <td class="py-2.5 pr-4 font-black text-emerald-600">${{ number_format($user->balance, 0, ',', '.') }}</td>
                        <td class="py-2.5 text-slate-400">{{ $user->created_at?->format('d/m/Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</div>
@endsection
