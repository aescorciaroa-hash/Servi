{{-- Panel del negocio: resumen de visitas y contactos, perfil, catálogo, fotos y visibilidad opcional --}}
@php
    $money = fn ($value) => '$'.number_format((float) $value, 0, ',', '.');
    $fee = $dashboard['prices']['price_promotion'];
    $stats = $dashboard['stats'];
    $previous = $dashboard['previous'];
    $checklist = $dashboard['checklist'];
    $doneSteps = collect($checklist)->where('done', true)->count();
    $completion = (int) round($doneSteps / max(1, count($checklist)) * 100);
    $productCount = $business->products->count();
    $galleryCount = count($business->gallery ?? []);
    $maxDaily = max(1, collect($stats['daily'])->max('contacts'));
    // Canal por el que más lo contactan: [nombre, cantidad]
    $channels = ['whatsapp' => 'WhatsApp', 'call' => 'Llamadas', 'directions' => 'Cómo llegar', 'referral' => 'Reservas'];
    $topKey = collect($channels)->keys()->sortByDesc(fn ($key) => $stats['totals'][$key])->first();
    $topChannel = $stats['totals'][$topKey] > 0 ? [$channels[$topKey], $stats['totals'][$topKey]] : null;
    // Cambio frente a los 30 días anteriores: [texto, clase de color]
    $trend = function (int $now, int $before) {
        if ($before === 0) {
            return $now > 0 ? ['Nuevo este mes', 'text-emerald-600'] : ['Sin datos aún', 'text-gray-400'];
        }
        $change = (int) round(($now - $before) / $before * 100);

        return $change >= 0 ? ["▲ {$change}% vs. mes anterior", 'text-emerald-600'] : ['▼ '.abs($change).'% vs. mes anterior', 'text-red-500'];
    };
    $tabs = [
        ['id' => 'stats', 'label' => 'Resumen', 'icon' => 'lucide-bar-chart-3'],
        ['id' => 'profile', 'label' => 'Mi perfil', 'icon' => 'lucide-store'],
        ['id' => 'menu', 'label' => "Catálogo y precios ({$productCount})", 'icon' => 'lucide-tag'],
        ['id' => 'gallery', 'label' => "Fotos ({$galleryCount})", 'icon' => 'lucide-image'],
        ['id' => 'visibility', 'label' => 'Más visibilidad', 'icon' => 'lucide-star'],
    ];
    // Pestañas de versiones anteriores del panel
    $oldTabs = ['settings' => 'profile', 'promotions' => 'visibility'];
    $requested = $oldTabs[request('panel')] ?? request('panel');
    $status = $business->verification_status;
@endphp

<div class="max-w-5xl mx-auto space-y-6 pb-24 font-sans pt-4" x-data="providerDashboard({
    businessId: @js((string) $business->id),
    businessName: @js($business->name),
    initialTab: @js(in_array($requested, collect($tabs)->pluck('id')->all(), true) ? $requested : 'stats'),
    productUrls: {
        store: @js(route('provider.products.store', $business)),
        save: @js(route('provider.products.save', [$business, '__ID__'])),
    },
})">

    {{-- 1. Encabezado del negocio --}}
    <div class="bg-surface rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden border border-white/5">
        <div class="absolute top-0 right-0 w-64 h-64 bg-brand/10 rounded-full blur-3xl -mr-20 -mt-20"></div>

        <div class="relative z-10 flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-5">
                <img loading="lazy" decoding="async"
                    src="{{ $business->avatar }}"
                    alt="{{ $business->name }}"
                    onerror="this.src='/images/avatar.svg'"
                    class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl object-contain p-1 bg-[#ffffff] border-2 border-white/10 shadow-xl"
                />
                <div class="min-w-0">
                    <p class="text-xs font-black uppercase tracking-widest text-zinc-400">Mi negocio</p>
                    <h1 class="text-xl sm:text-2xl font-black text-white leading-tight">{{ $business->name }}</h1>
                    <p class="text-sm text-zinc-400 mt-0.5">{{ $businessData['category'] }} • {{ $business->location }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @if ($status === 'approved')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-bold text-[11px]"><span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Publicado en el directorio</span>
                        @elseif ($status === 'rejected')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-500/10 border border-red-500/30 text-red-400 font-bold text-[11px]"><x-lucide-x-circle class="w-3.5 h-3.5" /> Oculto del directorio</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-400 font-bold text-[11px]"><x-lucide-clock class="w-3.5 h-3.5" /> En revisión</span>
                        @endif
                        @if ($business->verified)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gold/10 border border-gold/40 text-gold-ink font-bold text-[11px]"><x-lucide-badge-check class="w-3.5 h-3.5" /> Verificado</span>
                        @endif
                        @if ($business->isFeatured())
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-brand/10 border border-primary/30 text-primary font-bold text-[11px]"><x-lucide-star class="w-3.5 h-3.5" /> Destacado hasta el {{ $business->featured_until->format('d/m') }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                
                <button @click="openQr()" class="flex items-center gap-1.5 text-xs font-bold text-zinc-300 bg-raised hover:bg-field px-4 py-2.5 rounded-xl border border-white/10 transition-colors">
                    <x-lucide-qr-code class="w-4 h-4" /> Mi código QR
                </button>
                <button @click="isInboxOpen = true" class="flex items-center gap-1.5 text-xs font-bold text-zinc-300 bg-raised hover:bg-field px-4 py-2.5 rounded-xl border border-white/10 transition-colors">
                    <x-lucide-message-square class="w-4 h-4" /> Mensajes
                </button>
                <a href="{{ route('jobs.index') }}" title="Publica y maneja las vacantes de tu negocio" class="flex items-center gap-1.5 text-xs font-bold text-zinc-300 bg-raised hover:bg-field px-4 py-2.5 rounded-xl border border-white/10 transition-colors">
                    <x-lucide-briefcase class="w-4 h-4" /> Vacantes
                </a>
                <form method="POST" action="{{ route('client-mode.enter') }}">
                    @csrf
                    <button type="submit" title="Usa tu misma cuenta para buscar, opinar y escribir a otros negocios" class="flex items-center gap-1.5 text-xs font-bold text-primary bg-brand/10 hover:bg-brand/20 px-4 py-2.5 rounded-xl border border-primary/30 transition-colors">
                        <x-lucide-shopping-bag class="w-4 h-4" /> Entrar como cliente
                    </button>
                </form>
            </div>
        </div>
    </div>

    @if ($status !== 'approved')
        <div class="p-4 rounded-2xl border text-sm flex items-start gap-3 {{ $status === 'rejected' ? 'bg-red-500/10 border-red-500/30 text-red-300' : 'bg-amber-500/10 border-amber-500/30 text-amber-200' }}">
            <x-lucide-info class="w-5 h-5 shrink-0 mt-0.5" />
            <div>
                @if ($status === 'rejected')
                    <p class="font-bold text-white">Tu negocio está oculto del directorio{{ $business->admin_notes ? ': '.$business->admin_notes : '' }}.</p>
                    <p>Corrige tus datos en "Mi perfil" y escríbenos para volver a publicarlo.</p>
                @else
                    <p class="font-bold text-white">Estamos revisando tu negocio. Pronto aparecerá en el directorio.</p>
                    <p>Mientras tanto, completa tu perfil: los negocios con fotos, catálogo y horario reciben más contactos.</p>
                @endif
            </div>
        </div>
    @endif

    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm font-bold flex items-center gap-2">
            <x-lucide-check-circle-2 class="w-4 h-4 shrink-0" /> {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-red-500/10 border border-red-500/30 text-red-400 text-sm font-bold flex flex-wrap items-center gap-2">
            <x-lucide-alert-circle class="w-4 h-4 shrink-0" /> {{ $errors->first() }}
            @error('balance') <a href="{{ route('wallet.index') }}" class="underline">Recargar saldo</a> @enderror
        </div>
    @endif

    {{-- 2. Pestañas --}}
    <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-hide">
        @foreach ($tabs as $tab)
            <button
                type="button"
                @click="activeTab = @js($tab['id'])"
                :class="activeTab === @js($tab['id']) ? 'bg-brand text-white border-transparent shadow-lg shadow-brand/20' : 'bg-surface text-zinc-400 border-white/10 hover:text-white'"
                class="flex shrink-0 items-center gap-1.5 rounded-full border px-4 py-2 text-sm font-bold transition-all whitespace-nowrap"
            >
                <x-dynamic-component :component="$tab['icon']" class="w-4 h-4" />
                {{ $tab['label'] }}
            </button>
        @endforeach
    </div>

    {{-- RESUMEN: lo que Comercity le trae al negocio --}}
    <div x-show="activeTab === 'stats'" class="mb-0! space-y-6 animate-in fade-in">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @php([$viewsTrend, $viewsColor] = $trend($stats['views'], $previous['views']))
            @php([$contactsTrend, $contactsColor] = $trend($stats['contacts'], $previous['contacts']))
            <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100">
                <span class="flex items-center gap-1.5 text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1"><x-lucide-eye class="w-3.5 h-3.5" /> Visitas al perfil</span>
                <span class="text-3xl font-black text-black">{{ number_format($stats['views'], 0, ',', '.') }}</span>
                <span class="block text-[11px] font-bold mt-1 {{ $viewsColor }}">{{ $viewsTrend }}</span>
            </div>
            <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100">
                <span class="flex items-center gap-1.5 text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1"><x-lucide-message-circle class="w-3.5 h-3.5" /> Contactos</span>
                <span class="text-3xl font-black text-primary">{{ number_format($stats['contacts'], 0, ',', '.') }}</span>
                <span class="block text-[11px] font-bold mt-1 {{ $contactsColor }}">{{ $contactsTrend }}</span>
            </div>
            <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100">
                <span class="flex items-center gap-1.5 text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1"><x-lucide-trophy class="w-3.5 h-3.5" /> Te prefieren por</span>
                @if ($topChannel)
                    <span class="text-2xl font-black text-black leading-tight block">{{ $topChannel[0] }}</span>
                    <span class="block text-[11px] font-bold text-gray-500 mt-1">{{ $topChannel[1] }} {{ $topChannel[1] === 1 ? 'contacto' : 'contactos' }} este mes</span>
                @else
                    <span class="text-3xl font-black text-gray-300">—</span>
                    <span class="block text-[11px] font-bold text-gray-500 mt-1">Aún sin contactos</span>
                @endif
            </div>
            <a href="{{ route('wallet.index') }}" class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100 hover:border-emerald-300 transition-colors">
                <span class="flex items-center gap-1.5 text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1"><x-lucide-wallet class="w-3.5 h-3.5" /> Mi saldo</span>
                <span class="text-3xl font-black text-emerald-600">{{ $money($dashboard['balance']) }}</span>
                <span class="block text-[11px] font-bold text-emerald-600 mt-1">Recargar (opcional) →</span>
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="min-w-0 bg-white keep-colors rounded-3xl p-5 sm:p-6 shadow-sm border border-gray-100">
                <h3 class="font-bold text-base text-black mb-1">Contactos de los últimos 14 días</h3>
                <p class="text-sm text-gray-500 mb-6">Cada vez que alguien toca WhatsApp, Llamar o Cómo llegar en tu perfil lo contamos aquí.</p>
                <div class="flex items-end gap-0.5 sm:gap-1.5 h-40">
                    @foreach ($stats['daily'] as $day)
                        <div class="min-w-0 flex-1 flex flex-col items-center justify-end h-full gap-1" title="{{ $day['label'] }}: {{ $day['contacts'] }} contactos">
                            <span class="text-[10px] font-bold text-gray-500">{{ $day['contacts'] ?: '' }}</span>
                            <div class="w-full rounded-t-lg {{ $day['contacts'] ? 'bg-brand' : 'bg-gray-100' }}" style="height: {{ max(4, round($day['contacts'] / $maxDaily * 100)) }}%"></div>
                            <span class="text-[9px] text-gray-400 {{ $loop->index % 2 ? 'hidden sm:block' : '' }}">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-3 border-t border-gray-100 pt-5">
                    @foreach (['whatsapp' => ['WhatsApp', 'lucide-message-circle', 'text-[#25D366]'], 'call' => ['Llamadas', 'lucide-phone', 'text-blue-600'], 'directions' => ['Cómo llegar', 'lucide-navigation', 'text-primary'], 'referral' => ['Reservas turísticas', 'lucide-ticket', 'text-purple-600']] as $type => [$label, $icon, $color])
                        <div class="flex items-center gap-3">
                            <x-dynamic-component :component="$icon" class="w-5 h-5 shrink-0 {{ $color }}" />
                            <div>
                                <span class="text-lg font-black text-black leading-none block">{{ $stats['totals'][$type] }}</span>
                                <span class="text-[11px] font-bold text-gray-500">{{ $label }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Perfil completo: un perfil completo recibe más contactos --}}
            <div class="bg-white keep-colors rounded-3xl p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-bold text-base text-black">Completa tu perfil</h3>
                    <span class="text-sm font-black {{ $completion === 100 ? 'text-emerald-600' : 'text-primary' }}">{{ $completion }}%</span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 overflow-hidden mb-4">
                    <div class="h-full rounded-full {{ $completion === 100 ? 'bg-emerald-500' : 'bg-brand' }}" style="width: {{ $completion }}%"></div>
                </div>
                <ul class="space-y-1">
                    @foreach ($checklist as $item)
                        <li>
                            <button type="button" @click="activeTab = @js($item['tab'])" @disabled($item['done']) class="flex w-full items-center gap-2.5 rounded-xl px-2 py-1.5 text-left text-sm {{ $item['done'] ? 'text-gray-400' : 'text-gray-800 hover:bg-gray-50' }}">
                                @if ($item['done'])
                                    <x-lucide-circle-check class="w-4 h-4 shrink-0 text-emerald-500" />
                                    <span class="line-through">{{ $item['label'] }}</span>
                                @else
                                    <x-lucide-circle class="w-4 h-4 shrink-0 text-gray-300" />
                                    <span class="font-semibold">{{ $item['label'] }}</span>
                                    <x-lucide-chevron-right class="ml-auto w-4 h-4 text-gray-400" />
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
                @if ($completion < 100)
                    <p class="mt-4 text-xs text-gray-500">¿No tienes tiempo? <a href="{{ route('advertise') }}#servicios" class="font-bold text-primary hover:underline">Te armamos el perfil</a> con fotos y catálogo.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- MI PERFIL: datos, fotos y disponibilidad --}}
    <div x-show="activeTab === 'profile'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <form method="POST" action="{{ route('provider.profile.update', $business) }}" class="bg-white keep-colors rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100 max-w-4xl space-y-6">
            @csrf @method('PUT')
            <div>
                <h3 class="font-bold text-lg text-black mb-1">Datos del negocio</h3>
                <p class="text-sm text-gray-500">Así te encuentran y te contactan los clientes en Comercity.</p>
            </div>

            <div class="border border-gray-100 rounded-2xl p-4 flex items-center justify-between gap-4">
                <div>
                    <h4 class="font-bold text-sm text-black">Abierto / cerrado hoy</h4>
                    <p class="text-xs text-gray-500 mt-1 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full {{ $business->is_open ? 'bg-[#00c853]' : 'bg-red-500' }}"></span>
                        {{ $business->is_open ? 'Abierto: los clientes te ven disponible' : 'Cerrado: los clientes te ven como no disponible hoy' }}
                    </p>
                </div>
                <button type="button" @click="isAvailabilityModalOpen = true" class="shrink-0 text-xs font-bold px-4 py-2 rounded-full border border-gray-200 text-gray-700 hover:border-gray-400">Cambiar</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1.5">Nombre del negocio *</label>
                    <input name="name" value="{{ old('name', $business->name) }}" required maxlength="150" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1.5">Celular / WhatsApp *</label>
                    <input name="phone" value="{{ old('phone', $business->phone) }}" required maxlength="30" inputmode="tel" placeholder="312 345 6789" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1.5">Dirección *</label>
                    <input name="address" value="{{ old('address', $business->address) }}" required maxlength="200" placeholder="Calle, número y barrio" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary" />
                </div>
                <div class="sm:col-span-2">
                    <p class="block text-xs font-bold text-gray-500 mb-1.5">Horario de atención</p>
                    <x-schedule-picker card :value="old('schedule', $business->schedule)" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-gray-500 mb-1.5">Presentación</label>
                    <textarea name="description" rows="4" maxlength="2000" placeholder="Cuéntales a los clientes qué ofreces y por qué elegirte" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary resize-none">{{ old('description', $business->description) }}</textarea>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1.5">Formas de pago que aceptas</label>
                @php($accepted = old('payment_methods', $business->payment_methods ?? []))
                <div class="flex flex-wrap gap-2">
                    @foreach (['nequi' => 'Nequi', 'daviplata' => 'Daviplata', 'bancos' => 'Transferencia', 'efectivo' => 'Efectivo'] as $key => $name)
                        <label class="flex items-center gap-2 px-4 py-2 rounded-full border border-gray-200 text-sm font-bold text-gray-700 cursor-pointer has-[:checked]:border-primary has-[:checked]:text-primary">
                            <input type="checkbox" name="payment_methods[]" value="{{ $key }}" @checked(in_array($key, $accepted, true)) class="rounded" /> {{ $name }}
                        </label>
                    @endforeach
                </div>
            </div>

            <button class="bg-[#00c853] hover:bg-[#00e676] text-white font-bold text-sm px-6 py-3 rounded-xl transition-colors shadow-lg">
                Guardar datos
            </button>
        </form>

        <form method="POST" action="{{ route('provider.photos.update', $business) }}" enctype="multipart/form-data"
            x-data="{ cover: @js($business->image_banner ?: $business->cover_image), logo: @js($business->avatar) }"
            class="bg-white keep-colors rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100 max-w-4xl space-y-6">
            @csrf
            <div>
                <h3 class="font-bold text-lg text-black mb-1">Logo y foto de portada</h3>
                <p class="text-sm text-gray-500">Una foto clara de tu local o tus productos genera confianza en los clientes.</p>
            </div>

            <div>
                <label class="block text-sm font-bold text-black mb-2">Foto de portada</label>
                <label class="block h-40 bg-gray-100 rounded-2xl relative overflow-hidden cursor-pointer group border border-dashed border-gray-300">
                    <img x-show="cover" :src="cover" alt="Portada" class="w-full h-full object-cover" />
                    <span class="absolute inset-0 flex items-center justify-center">
                        <span class="text-white font-bold text-xs flex items-center gap-1.5 bg-black/60 px-3 py-1.5 rounded-full"><x-lucide-camera class="w-3.5 h-3.5" /> Cambiar portada</span>
                    </span>
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="hidden" @change="cover = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : cover" />
                </label>
                <p class="text-xs text-gray-400 mt-1">Se ve en tu tarjeta del directorio y arriba en tu perfil. Mejor horizontal.</p>
            </div>

            <div>
                <label class="block text-sm font-bold text-black mb-2">Logo o foto de perfil</label>
                <label class="flex gap-4 items-center cursor-pointer">
                    <div class="w-20 h-20 rounded-2xl bg-gray-100 shrink-0 overflow-hidden border border-dashed border-gray-300">
                        <img :src="logo || '/images/avatar.svg'" alt="Logo" class="w-full h-full object-contain p-1 bg-[#ffffff]" />
                    </div>
                    <span class="text-sm font-bold text-primary">Elegir logo</span>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="hidden" @change="logo = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : logo" />
                </label>
            </div>

            <button class="bg-[#00c853] hover:bg-[#00e676] text-white font-bold text-sm px-6 py-3 rounded-xl transition-colors shadow-lg">
                Guardar fotos
            </button>
        </form>
    </div>

    {{-- MENU TAB --}}
    <div x-show="activeTab === 'menu'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-sm text-gray-400">Tus productos, servicios y precios, <b class="text-white">solo para consultar</b>: nadie compra aquí. Los clientes ven lo que ofreces y te escriben por WhatsApp para pedirlo.</p>
            <button type="button" @click="openProduct()" class="shrink-0 flex items-center justify-center space-x-1.5 text-xs font-extrabold text-white bg-[#00c853] hover:bg-[#00e676] px-5 py-2.5 rounded-full shadow-lg transition-colors">
                <x-lucide-plus class="w-4 h-4" />
                <span>Añadir producto</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($business->products as $product)
                <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100 flex gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-gray-100 shrink-0 overflow-hidden flex items-center justify-center">
                        @if ($product->image)
                            <img loading="lazy" decoding="async" src="{{ $product->image }}" alt="{{ $product->name }}" class="w-full h-full object-cover" />
                        @else
                            <x-lucide-image class="w-6 h-6 text-gray-300" />
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 flex flex-col">
                        <div class="flex justify-between items-start gap-3">
                            <div class="min-w-0">
                                <h3 class="font-bold text-black text-sm truncate">{{ $product->name }}</h3>
                                @if ($product->category)<p class="text-[11px] font-bold text-gray-400">{{ $product->category }}</p>@endif
                            </div>
                            <span class="font-black text-[#00c853] text-sm shrink-0">{{ $money($product->price) }}@if ($product->unit)<span class="text-[11px] font-bold text-gray-400"> / {{ $product->unit }}</span>@endif</span>
                        </div>
                        <p class="text-xs text-gray-500 leading-relaxed mt-1 line-clamp-2">{{ $product->description }}</p>
                        <div class="flex items-center justify-between mt-auto pt-3">
                            @if ($product->is_available)
                                <span class="px-2.5 py-0.5 rounded-full bg-green-50 text-[#00c853] font-bold text-[11px]">Disponible</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-red-50 text-red-500 font-bold text-[11px]">No disponible</span>
                            @endif
                            <div class="flex items-center gap-2">
                                <button type="button" title="Editar"
                                    @click="openProduct(@js(['id' => $product->id, 'name' => $product->name, 'category' => $product->category, 'description' => $product->description, 'price' => (float) $product->price, 'unit' => $product->unit, 'image' => $product->image, 'isAvailable' => $product->is_available]))"
                                    class="w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center text-gray-400 hover:text-black transition-colors">
                                    <x-lucide-pencil class="w-3.5 h-3.5" />
                                </button>
                                <form method="POST" action="{{ route('provider.products.destroy', [$business, $product]) }}" onsubmit="return confirm('¿Eliminar {{ addslashes($product->name) }} de tu catálogo?')">
                                    @csrf @method('DELETE')
                                    <button title="Eliminar" class="w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center text-gray-400 hover:text-red-500 transition-colors">
                                        <x-lucide-trash-2 class="w-3.5 h-3.5" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 text-center py-12 rounded-3xl border border-dashed border-white/10">
                    <x-lucide-store class="w-8 h-8 mx-auto text-gray-500 mb-3" />
                    <p class="text-sm text-gray-400">Aún no tienes productos. Agrega el primero para que los clientes vean lo que ofreces.</p>
                </div>
            @endforelse
        </div>

        {{-- Formulario de producto (crear / editar) --}}
        <div x-show="productForm" x-cloak class="fixed inset-0 z-[120] flex items-center justify-center p-4" @keydown.escape.window="productForm = null">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" @click="productForm = null"></div>
            <template x-if="productForm">
                <form method="POST" :action="productAction()" enctype="multipart/form-data"
                    class="relative bg-white keep-colors rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 space-y-4">
                    @csrf
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-lg text-black" x-text="productForm.id ? 'Editar producto' : 'Nuevo producto'"></h3>
                        <button type="button" @click="productForm = null" class="text-gray-400 hover:text-black"><x-lucide-x class="w-5 h-5" /></button>
                    </div>

                    <label class="flex items-center gap-4 cursor-pointer">
                        <div class="w-24 h-24 rounded-2xl bg-gray-100 overflow-hidden flex items-center justify-center shrink-0 border border-dashed border-gray-300">
                            <img x-show="productPreview" :src="productPreview" class="w-full h-full object-cover" alt="" />
                            <x-lucide-camera x-show="!productPreview" class="w-6 h-6 text-gray-400" />
                        </div>
                        <div class="text-sm">
                            <span class="font-bold text-primary">Elegir foto</span>
                            <p class="text-xs text-gray-400 mt-0.5">JPG, PNG o WebP. Opcional.</p>
                        </div>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onProductImage($event)" />
                    </label>
                    <label x-show="productForm.id && productForm.image" class="flex items-center gap-2 text-xs text-gray-500">
                        <input type="checkbox" name="remove_image" value="1" class="rounded" @change="productPreview = $event.target.checked ? null : productForm.image" /> Quitar la foto actual
                    </label>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Nombre *</label>
                        <input name="name" x-model="productForm.name" required maxlength="150" placeholder="Ej. Mojarra frita" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-1.5">Precio *</label>
                            <input type="number" name="price" x-model="productForm.price" required min="0" step="50" placeholder="25000" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-1.5">Unidad</label>
                            <input name="unit" x-model="productForm.unit" maxlength="50" placeholder="Ej. plato, hora, kg" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Sección</label>
                        <input name="category" x-model="productForm.category" maxlength="100" placeholder="Ej. Almuerzos, Bebidas, Servicios" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Descripción</label>
                        <textarea name="description" x-model="productForm.description" rows="3" maxlength="1000" placeholder="Qué incluye, tamaño, ingredientes…" class="w-full bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-primary resize-none"></textarea>
                    </div>
                    <label class="flex items-center gap-2 text-sm font-bold text-gray-700">
                        <input type="hidden" name="is_available" value="0" />
                        <input type="checkbox" name="is_available" value="1" x-model="productForm.isAvailable" class="rounded" /> Disponible
                    </label>

                    <button class="w-full bg-[#00c853] hover:bg-[#00e676] text-white font-bold text-sm py-3 rounded-xl transition-colors shadow-lg" x-text="productForm.id ? 'Guardar cambios' : 'Agregar al catálogo'"></button>
                </form>
            </template>
        </div>
    </div>

    {{-- GALLERY TAB --}}
    <div x-show="activeTab === 'gallery'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        @php($galleryCount = count($business->gallery ?? []))
        <form method="POST" action="{{ route('provider.gallery.store', $business) }}" enctype="multipart/form-data"
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            @csrf
            <p class="text-sm text-gray-400">Fotos de tu local y de tus mejores trabajos ({{ $galleryCount }} de {{ \App\Http\Controllers\Provider\ProfileController::GALLERY_LIMIT }}).</p>
            @if ($galleryCount < \App\Http\Controllers\Provider\ProfileController::GALLERY_LIMIT)
                <label class="shrink-0 cursor-pointer flex items-center justify-center space-x-1.5 text-xs font-extrabold text-white bg-[#00c853] hover:bg-[#00e676] px-5 py-2.5 rounded-full shadow-lg transition-colors">
                    <x-lucide-plus class="w-4 h-4" />
                    <span>Añadir fotos</span>
                    <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="hidden" @change="$el.form.submit()" />
                </label>
            @endif
        </form>

        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
            @forelse ($business->gallery ?? [] as $image)
                <div class="relative group bg-white keep-colors rounded-3xl p-2 shadow-sm border border-gray-100">
                    <div class="aspect-[4/3] rounded-2xl bg-gray-100 overflow-hidden">
                        <img loading="lazy" decoding="async" src="{{ $image }}" class="w-full h-full object-cover" alt="Foto de {{ $business->name }}" />
                    </div>
                    <form method="POST" action="{{ route('provider.gallery.destroy', $business) }}" onsubmit="return confirm('¿Eliminar esta foto?')" class="absolute top-4 right-4">
                        @csrf @method('DELETE')
                        <input type="hidden" name="photo" value="{{ $image }}" />
                        <button title="Eliminar foto" class="w-8 h-8 rounded-full bg-black/60 text-white flex items-center justify-center hover:bg-red-500 transition-colors">
                            <x-lucide-trash-2 class="w-3.5 h-3.5" />
                        </button>
                    </form>
                </div>
            @empty
                <div class="col-span-2 md:col-span-3 text-center py-12 rounded-3xl border border-dashed border-white/10">
                    <x-lucide-image class="w-8 h-8 mx-auto text-gray-500 mb-3" />
                    <p class="text-sm text-gray-400">Aún no tienes fotos en tu galería.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- MÁS VISIBILIDAD: todo es opcional, se paga con saldo o con la pasarela, sin mensualidades --}}
    <div x-show="activeTab === 'visibility'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="flex items-start gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-200">
            <x-lucide-gift class="w-5 h-5 shrink-0 mt-0.5 text-emerald-400" />
            <p><b class="text-white">Aparecer en el directorio es gratis, siempre.</b> Esto es opcional: úsalo cuando te convenga, por ejemplo en temporada alta. Sin mensualidades: recargas saldo y lo gastas cuando quieras.</p>
        </div>

        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5">
            <h2 class="text-xl font-bold text-white mb-1 flex items-center gap-2"><x-lucide-star class="w-5 h-5 text-primary" /> Destacar mi negocio</h2>
            <p class="text-sm text-gray-400 mb-6">Sales primero en el directorio y en tu categoría, con la etiqueta <b class="text-primary">Destacado</b>. Pagas solo los días que quieras, sin mensualidades. En fiestas, Semana Santa y vacaciones usa el plan de temporada. Si ya estás destacado, los días se suman.</p>
            @if ($business->verification_status !== 'approved')
                <p class="text-sm font-semibold text-amber-400">Podrás destacar tu negocio cuando el administrador apruebe tu registro.</p>
            @else
                <div class="grid sm:grid-cols-3 gap-4">
                    @foreach (\App\Http\Controllers\Provider\FeatureController::PLANS as $planKey => $plan)
                        <form method="POST" action="{{ route('provider.feature', $business) }}" data-pay="{{ $dashboard['prices'][$plan['price']] }}" data-pay-title="Destacado por {{ $plan['label'] }}" class="bg-surface rounded-2xl border border-white/10 p-5 flex flex-col gap-3">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $planKey }}" />
                            <span class="text-xs font-black uppercase tracking-wider text-zinc-400">{{ $plan['label'] }}</span>
                            <span class="text-3xl font-black text-white">{{ $money($dashboard['prices'][$plan['price']]) }}</span>
                            <button class="mt-auto py-3 rounded-xl bg-gradient-to-r from-brand to-brand-deep text-white font-extrabold text-sm">Destacar {{ $plan['label'] }}</button>
                            <span class="text-[10px] text-center text-zinc-500">Saldo, tarjeta, PSE, Nequi, Daviplata, Bancolombia o Efecty</span>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5">
            <h2 class="text-xl font-bold text-white mb-1 flex items-center gap-2"><x-lucide-badge-check class="w-5 h-5 text-gold-ink" /> Sello de negocio verificado</h2>
            <p class="text-sm text-gray-400 mb-5">Opcional, pago único (con saldo, tarjeta, PSE, Nequi o DaviPlata). Revisamos tu cédula (y tu RUT si lo tienes) y tu negocio muestra el sello <b class="text-gold-ink">Verificado</b> para generar más confianza.</p>
            @if ($business->verified)
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-green-500/10 border border-green-500/30 text-green-400 font-bold text-sm"><x-lucide-shield-check class="w-4 h-4" /> Tu negocio ya tiene el sello</span>
            @elseif ($business->seal_status === 'requested')
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-400 font-bold text-sm"><x-lucide-clock class="w-4 h-4" /> Solicitud en revisión</span>
            @else
                @if ($business->seal_status === 'rejected')
                    <p class="text-sm text-red-400 font-semibold mb-3">Tu solicitud anterior fue rechazada{{ $business->admin_notes ? ': '.$business->admin_notes : '' }}. Puedes volver a solicitarlo.</p>
                @endif
                <form method="POST" action="{{ route('provider.seal', $business) }}" enctype="multipart/form-data" data-pay="{{ $dashboard['prices']['price_seal'] }}" data-pay-title="Sello de negocio verificado" class="space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-zinc-300">Número de cédula o NIT *</span>
                            <input type="text" name="document_number" required maxlength="50" value="{{ old('document_number') }}" placeholder="Ej: 1.075.234.567" class="w-full rounded-xl border border-white/10 bg-field p-3 text-sm text-white placeholder-zinc-500 focus:border-primary focus:outline-none" />
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-zinc-300">Foto o PDF de la cédula *</span>
                            <input type="file" name="id_document" required accept=".pdf,image/png,image/jpeg" class="block w-full text-xs text-zinc-400 file:mr-3 file:rounded-lg file:border-0 file:bg-brand/10 file:px-3 file:py-2 file:text-xs file:font-bold file:text-primary" />
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-zinc-300">RUT (si lo tienes)</span>
                            <input type="file" name="rut" accept=".pdf,image/png,image/jpeg" class="block w-full text-xs text-zinc-400 file:mr-3 file:rounded-lg file:border-0 file:bg-brand/10 file:px-3 file:py-2 file:text-xs file:font-bold file:text-primary" />
                        </label>
                    </div>
                    @if ($errors->hasAny(['document_number', 'id_document', 'rut']))
                        <p class="text-sm font-semibold text-red-400">{{ $errors->first('document_number') ?: $errors->first('id_document') ?: $errors->first('rut') }}</p>
                    @endif
                    <button class="px-6 py-3 rounded-xl bg-gold text-black font-extrabold text-sm">Solicitar sello por {{ $money($dashboard['prices']['price_seal']) }}</button>
                </form>
            @endif
        </div>

        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center gap-2"><x-lucide-qr-code class="w-5 h-5 text-primary" /> Montaje de perfil y placas QR</h2>
                <p class="text-sm text-gray-400">Te tomamos las fotos, armamos tu catálogo e imprimimos tu QR para el local.</p>
            </div>
            <a href="{{ route('advertise') }}#servicios" class="shrink-0 px-5 py-3 rounded-xl bg-white/10 text-white font-bold text-sm">Ver servicios</a>
        </div>

        {{-- Pauta en la vitrina de la portada (24 horas) --}}
        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5">
            {{-- Pricing Highlight Banner --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 rounded-2xl bg-surface border border-primary/30 mb-6 shadow-inner">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-brand/20 border border-primary/40 flex items-center justify-center text-primary shrink-0">
                        <x-lucide-sparkles class="w-5 h-5" />
                    </div>
                    <div>
                        <h4 class="text-white font-bold text-sm">Tarifa de Publicidad Destacada</h4>
                        <p class="text-zinc-400 text-xs">Aparición prioritaria en el carrusel de portada de Comercity</p>
                    </div>
                </div>
                <div class="flex items-baseline gap-1.5 self-end sm:self-auto">
                    <span class="text-2xl font-black text-primary">
                        {{ $money($fee) }} COP
                    </span>
                    <span class="text-xs text-zinc-400 font-semibold">/ 24 horas</span>
                </div>
            </div>

            <h2 class="text-xl font-bold text-white mb-2 flex items-center gap-2">
                <x-lucide-megaphone class="w-5 h-5 text-primary" /> Crear Promoción Flash
            </h2>
            <p class="text-sm text-gray-400 mb-6">
                Esta promoción aparecerá en la vitrina de la página principal durante 24 horas. Pagas con tu saldo, tarjeta, PSE, Nequi o DaviPlata y se publica al instante.
            </p>

            <form @submit.prevent="createPromo()" class="space-y-4 max-w-xl">
                <div>
                    <label class="text-xs font-bold text-gray-300 block mb-1">Título de la Promoción</label>
                    <input
                        type="text"
                        x-model="newPromo.title"
                        placeholder="Ej. ¡2x1 en Hamburguesas!"
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm"
                        maxlength="40"
                        required
                    />
                </div>

                <div>
                    <label class="text-xs font-bold text-gray-300 block mb-1">Descripción corta</label>
                    <textarea
                        x-model="newPromo.description"
                        placeholder="Ej. Válido de 6pm a 10pm presentando este anuncio."
                        class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm h-20 resize-none"
                        maxlength="100"
                        required
                    ></textarea>
                </div>

                <div class="mb-4">
                    <label class="text-xs font-bold text-gray-300 block mb-2">Tipo de Promoción</label>
                    <div class="flex gap-4">
                        <label class="flex items-center gap-2 text-sm text-white cursor-pointer">
                            <input type="radio" name="promoType" value="fixed" x-model="newPromo.promoType" class="accent-brand" />
                            Producto / Combo (Precio Fijo)
                        </label>
                        <label class="flex items-center gap-2 text-sm text-white cursor-pointer">
                            <input type="radio" name="promoType" value="percentage" x-model="newPromo.promoType" class="accent-brand" />
                            Descuento Porcentual (%)
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div x-show="newPromo.promoType === 'fixed'">
                        <label class="text-xs font-bold text-gray-300 block mb-1">Precio Promocional ($ COP)</label>
                        <input
                            type="number"
                            x-model="newPromo.price"
                            placeholder="Ej. 10000"
                            class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm"
                            :required="newPromo.promoType === 'fixed'"
                            min="1"
                        />
                    </div>
                    <div x-show="newPromo.promoType === 'percentage'" x-cloak>
                        <label class="text-xs font-bold text-gray-300 block mb-1">Porcentaje de Descuento (%)</label>
                        <input
                            type="number"
                            x-model="newPromo.discountPercentage"
                            placeholder="Ej. 20"
                            class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm"
                            :required="newPromo.promoType === 'percentage'"
                            min="1"
                            max="100"
                        />
                    </div>
                    <div>
                        <label class="text-xs font-bold text-gray-300 block mb-1">Foto de la Promoción (Opcional)</label>
                        <input
                            type="file"
                            accept="image/*"
                            @change="onPromoImage($event)"
                            class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2 text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-brand/20 file:text-primary hover:file:bg-brand/30"
                        />
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold text-gray-300 block mb-1">Color de Fondo</label>
                    <div class="flex gap-2">
                        <button type="button" @click="newPromo.color = 'from-[#ff5500] via-[#ff6a00] to-[#e64700]'" :class="newPromo.color === 'from-[#ff5500] via-[#ff6a00] to-[#e64700]' ? 'border-white scale-110' : 'border-transparent'" class="w-10 h-10 rounded-full bg-gradient-to-br from-[#ff5500] to-[#e64700] border-2"></button>
                        <button type="button" @click="newPromo.color = 'from-[#0052cc] via-[#0066ff] to-[#0040aa]'" :class="newPromo.color === 'from-[#0052cc] via-[#0066ff] to-[#0040aa]' ? 'border-white scale-110' : 'border-transparent'" class="w-10 h-10 rounded-full bg-gradient-to-br from-[#0052cc] to-[#0040aa] border-2"></button>
                        <button type="button" @click="newPromo.color = 'from-[#2b080b] via-[#3d0f15] to-[#150406]'" :class="newPromo.color === 'from-[#2b080b] via-[#3d0f15] to-[#150406]' ? 'border-white scale-110' : 'border-transparent'" class="w-10 h-10 rounded-full bg-gradient-to-br from-[#2b080b] to-[#150406] border-2"></button>
                        <button type="button" @click="newPromo.color = 'from-[#059669] via-[#10b981] to-[#047857]'" :class="newPromo.color === 'from-[#059669] via-[#10b981] to-[#047857]' ? 'border-white scale-110' : 'border-transparent'" class="w-10 h-10 rounded-full bg-gradient-to-br from-[#059669] to-[#047857] border-2"></button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="bg-gradient-to-r from-brand to-brand-deep hover:from-brand-hover hover:to-brand text-white font-extrabold py-3.5 px-7 rounded-xl transition-all shadow-lg shadow-brand/25 flex items-center gap-2">
                        <x-lucide-lock class="w-4 h-4" />
                        <span>Continuar al pago ({{ $money($fee) }})</span>
                    </button>
                </div>
            </form>
        </div>

        @if ($dashboard['promotions']->isNotEmpty())
            <div>
                <h3 class="text-lg font-bold text-white mb-4">Mis Promociones Activas</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($dashboard['promotions'] as $promo)
                        <div class="bg-gradient-to-r {{ $promo->color }} p-5 rounded-2xl flex items-center justify-between shadow-xl border-2 border-white/20 animate-neon-pulse">
                            <div class="text-white">
                                <h4 class="font-bold text-lg leading-tight">{{ $promo->title }}</h4>
                                <p class="text-xs text-white/80 mt-1 max-w-[200px]">{{ $promo->description }}</p>
                                <div class="mt-3 flex items-center gap-2">
                                    <span class="text-[10px] bg-black/20 px-2 py-1 rounded-md inline-block">
                                        Termina en: {{ $promo->hoursLeft() }}h
                                    </span>
                                    @if ($promo->promo_type === 'percentage')
                                        <span class="text-xs font-black bg-white keep-colors text-black px-2 py-1 rounded-md">
                                            -{{ $promo->discount_percentage }}% OFF
                                        </span>
                                    @else
                                        <span class="text-xs font-black bg-white keep-colors text-black px-2 py-1 rounded-md">
                                            {{ $money($promo->price) }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            @if ($promo->image)
                                <img loading="lazy" decoding="async" src="{{ $promo->image }}" class="w-16 h-16 rounded-xl object-cover border border-white/20" alt="promo" />
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

</div>
