@extends('layouts.admin')

@section('title', 'Usuarios · Servi-Go')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Usuarios" subtitle="Personas registradas, su rol y el saldo prepago que tienen disponible.">
        <div class="bg-emerald-500/15 px-6 py-3 rounded-2xl border border-emerald-500/30 text-center">
            <p class="text-emerald-400 text-xs font-bold uppercase mb-1">Saldo en cuentas</p>
            <p class="text-2xl font-black text-emerald-400">${{ number_format($totalBalance, 0, ',', '.') }}</p>
        </div>
    </x-admin.page-header>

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
                        <td class="py-2.5 pr-4"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">{{ ['client' => 'Cliente', 'provider' => 'Negocio', 'admin' => 'Admin'][$user->roleName()] ?? $user->roleName() }}</span></td>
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
