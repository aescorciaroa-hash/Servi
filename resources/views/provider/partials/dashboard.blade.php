{{-- Panel del negocio: estadísticas, visibilidad (destacado/sello), pautas, catálogo y perfil --}}
@php
    $money = fn ($value) => '$'.number_format((float) $value, 0, ',', '.');
    $fee = $dashboard['prices']['price_promotion'];
    $stats = $dashboard['stats'];
    $productCount = $business->products->count();
    $maxDaily = max(1, collect($stats['daily'])->max('contacts'));
    $tabs = [
        ['id' => 'stats', 'label' => 'Estadísticas', 'icon' => 'lucide-bar-chart-3'],
        ['id' => 'visibility', 'label' => 'Destacar y sello', 'icon' => 'lucide-star'],
        ['id' => 'promotions', 'label' => 'Pautas (24h)', 'icon' => 'lucide-megaphone'],
        ['id' => 'menu', 'label' => "Catálogo / Menú ({$productCount})", 'icon' => 'lucide-store'],
        ['id' => 'gallery', 'label' => 'Galería (1)', 'icon' => 'lucide-image'],
        ['id' => 'profile', 'label' => 'Fotos y Perfil', 'icon' => 'lucide-image'],
        ['id' => 'settings', 'label' => 'Ajustes', 'icon' => 'lucide-store'],
    ];
@endphp

<div class="max-w-5xl mx-auto space-y-6 pb-24 font-sans pt-4" x-data="providerDashboard({ businessId: @js((string) $business->id), businessName: @js($business->name) })">

    {{-- 1. Hero Banner Card --}}
    <div class="bg-surface rounded-3xl p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between shadow-2xl relative overflow-hidden border border-white/5">
        <div class="absolute top-0 right-0 w-64 h-64 bg-blue-500/10 rounded-full blur-3xl -mr-20 -mt-20"></div>

        <div class="flex items-center gap-6 relative z-10 w-full sm:w-auto">
            <img loading="lazy" decoding="async"
                src="{{ $business->avatar }}"
                alt="{{ $business->name }}"
                onerror="this.src='https://i.pravatar.cc/150?img={{ ($business->id % 70) + 1 }}'"
                class="w-20 h-20 sm:w-24 sm:h-24 rounded-3xl object-cover bg-black/50 border-2 border-white/10 shadow-xl"
            />
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-white leading-tight flex items-center gap-3">
                    {{ $business->name }}
                </h1>
                <p class="text-sm text-blue-200 mt-1">{{ $businessData['category'] }} • {{ $business->location }}</p>
            </div>
        </div>

        <div class="flex items-center gap-3 mt-6 sm:mt-0 relative z-10 w-full sm:w-auto justify-end">
            @if ($business->verified)
                <div class="flex items-center px-3 py-1.5 rounded-full bg-green-500/10 border border-green-500/30 text-green-400 font-bold text-xs tracking-wider">
                    <x-lucide-shield-check class="w-4 h-4 mr-1.5" /> Verificado
                </div>
            @endif
            <button @click="openQr(); isEditing = false" class="flex items-center space-x-1.5 text-xs font-bold text-gray-300 bg-white/5 hover:bg-white/10 px-4 py-2.5 rounded-xl border border-white/10 transition-colors">
                <x-lucide-qr-code class="w-4 h-4" />
                <span>Mi Código QR</span>
            </button>
            <button
                @click="isInboxOpen = true"
                class="flex items-center space-x-1.5 text-xs font-extrabold text-white bg-[#00c853] hover:bg-[#00e676] px-5 py-2.5 rounded-xl shadow-lg shadow-green-500/20 transition-colors"
            >
                <x-lucide-message-square class="w-4 h-4" />
                <span>Inbox de Clientes</span>
            </button>
        </div>
    </div>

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

    {{-- 2. KPI: lo que Servi-Go le trae al negocio (últimos 30 días) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100 flex flex-col justify-center">
            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Visitas al perfil</span>
            <span class="text-3xl font-black text-black">{{ number_format($stats['views'], 0, ',', '.') }}</span>
            <span class="text-[11px] font-bold text-gray-500 mt-1">{{ $stats['period'] }}</span>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100 flex flex-col justify-center">
            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Contactos</span>
            <span class="text-3xl font-black text-[#ff6b00]">{{ number_format($stats['contacts'], 0, ',', '.') }}</span>
            <span class="text-[11px] font-bold text-gray-500 mt-1">WhatsApp, llamadas y rutas</span>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100 flex flex-col justify-center">
            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Visibilidad</span>
            @if ($business->isFeatured())
                <span class="text-xl font-black text-[#ff6b00]">Destacado</span>
                <span class="text-[11px] font-bold text-gray-500 mt-1">Hasta el {{ $business->featured_until->format('d/m h:i a') }}</span>
            @else
                <span class="text-xl font-black text-black">Normal</span>
                <button type="button" @click="activeTab = 'visibility'" class="text-[11px] font-bold text-[#ff6b00] mt-1 text-left">Destacar desde {{ $money($dashboard['prices']['price_featured_day']) }} →</button>
            @endif
        </div>
        <a href="{{ route('wallet.index') }}" class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100 flex flex-col justify-center hover:border-emerald-300 transition-colors">
            <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Mi saldo</span>
            <span class="text-3xl font-black text-emerald-600">{{ $money($dashboard['balance']) }}</span>
            <span class="text-[11px] font-bold text-emerald-600 mt-1">Recargar →</span>
        </a>
    </div>

    {{-- 3. Tabs Navigation --}}
    <div class="flex space-x-6 border-b border-white/5 pb-0 overflow-x-auto">
        @foreach ($tabs as $tab)
            <button
                @click="activeTab = @js($tab['id'])"
                :class="activeTab === @js($tab['id']) ? 'text-white border-white' : 'text-gray-500 border-transparent hover:text-gray-300'"
                class="flex items-center space-x-2 pb-4 border-b-2 font-bold text-sm transition-all whitespace-nowrap px-1"
            >
                @if (in_array($tab['id'], ['menu', 'gallery'], true))
                    <div :class="activeTab === @js($tab['id']) ? 'bg-white/10 text-white' : ''" class="px-4 py-1.5 rounded-full flex items-center gap-1.5">
                        <x-dynamic-component :component="$tab['icon']" class="w-4 h-4" />
                        {{ $tab['label'] }}
                    </div>
                @else
                    <span class="flex items-center gap-1.5">
                        @if ($tab['icon'])
                            <x-dynamic-component :component="$tab['icon']" class="w-4 h-4" />
                        @endif
                        {{ $tab['label'] }}
                    </span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- STATS TAB --}}
    <div x-show="activeTab === 'stats'" class="mb-0! space-y-6 animate-in fade-in">
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-sm border border-gray-100">
            <h3 class="font-bold text-base text-black mb-1">Contactos de los últimos 14 días</h3>
            <p class="text-sm text-gray-500 mb-6">Cada vez que alguien toca WhatsApp, Llamar o Cómo llegar en tu perfil lo contamos aquí.</p>
            <div class="flex items-end gap-1.5 h-40">
                @foreach ($stats['daily'] as $day)
                    <div class="flex-1 flex flex-col items-center justify-end h-full gap-1" title="{{ $day['label'] }}: {{ $day['contacts'] }} contactos">
                        <span class="text-[10px] font-bold text-gray-500">{{ $day['contacts'] ?: '' }}</span>
                        <div class="w-full rounded-t-lg {{ $day['contacts'] ? 'bg-[#ff6b00]' : 'bg-gray-100' }}" style="height: {{ max(4, round($day['contacts'] / $maxDaily * 100)) }}%"></div>
                        <span class="text-[9px] text-gray-400">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach (['whatsapp' => ['WhatsApp', 'lucide-message-circle', 'text-[#25D366]'], 'call' => ['Llamadas', 'lucide-phone', 'text-blue-600'], 'directions' => ['Cómo llegar', 'lucide-navigation', 'text-[#ff6b00]'], 'referral' => ['Reservas turísticas', 'lucide-ticket', 'text-purple-600']] as $type => [$label, $icon, $color])
                <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100">
                    <x-dynamic-component :component="$icon" class="w-5 h-5 {{ $color }} mb-2" />
                    <span class="text-2xl font-black text-black block">{{ $stats['totals'][$type] }}</span>
                    <span class="text-xs font-bold text-gray-500">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- VISIBILITY TAB: destacado por días y sello verificado, pagados con saldo --}}
    <div x-show="activeTab === 'visibility'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5">
            <h2 class="text-xl font-bold text-white mb-1 flex items-center gap-2"><x-lucide-star class="w-5 h-5 text-[#ff6b00]" /> Destacar mi negocio</h2>
            <p class="text-sm text-gray-400 mb-6">Sales primero en el directorio y en tu categoría, con la etiqueta <b class="text-[#ff6b00]">Destacado</b>. Pagas solo los días que quieras, sin mensualidades. Si ya estás destacado, los días se suman.</p>
            @if ($business->verification_status !== 'approved')
                <p class="text-sm font-semibold text-amber-400">Podrás destacar tu negocio cuando el administrador apruebe tu registro.</p>
            @else
                <div class="grid sm:grid-cols-2 gap-4 max-w-2xl">
                    @foreach (\App\Http\Controllers\Provider\FeatureController::PLANS as $planKey => $plan)
                        <form method="POST" action="{{ route('provider.feature', $business) }}" class="bg-surface rounded-2xl border border-white/10 p-5 flex flex-col gap-3">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $planKey }}" />
                            <span class="text-xs font-black uppercase tracking-wider text-zinc-400">{{ $plan['label'] }}</span>
                            <span class="text-3xl font-black text-white">{{ $money($dashboard['prices'][$plan['price']]) }}</span>
                            <button class="mt-auto py-3 rounded-xl bg-gradient-to-r from-[#ff6b00] to-[#ff4500] text-white font-extrabold text-sm">Destacar {{ $plan['label'] }}</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5">
            <h2 class="text-xl font-bold text-white mb-1 flex items-center gap-2"><x-lucide-badge-check class="w-5 h-5 text-[#ffcc00]" /> Sello de negocio verificado</h2>
            <p class="text-sm text-gray-400 mb-5">Pago único. Revisamos tus documentos (cédula, RUT) y tu negocio muestra el sello <b class="text-[#ffcc00]">Verificado</b> para generar más confianza.</p>
            @if ($business->verified)
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-green-500/10 border border-green-500/30 text-green-400 font-bold text-sm"><x-lucide-shield-check class="w-4 h-4" /> Tu negocio ya tiene el sello</span>
            @elseif ($business->seal_status === 'requested')
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-400 font-bold text-sm"><x-lucide-clock class="w-4 h-4" /> Solicitud en revisión</span>
            @else
                @if ($business->seal_status === 'rejected')
                    <p class="text-sm text-red-400 font-semibold mb-3">Tu solicitud anterior fue rechazada{{ $business->admin_notes ? ': '.$business->admin_notes : '' }}. Puedes volver a solicitarlo.</p>
                @endif
                <form method="POST" action="{{ route('provider.seal', $business) }}">
                    @csrf
                    <button class="px-6 py-3 rounded-xl bg-[#ffcc00] text-black font-extrabold text-sm">Solicitar sello por {{ $money($dashboard['prices']['price_seal']) }}</button>
                </form>
            @endif
        </div>

        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center gap-2"><x-lucide-qr-code class="w-5 h-5 text-[#ff6b00]" /> Montaje de perfil y placas QR</h2>
                <p class="text-sm text-gray-400">Te tomamos las fotos, armamos tu catálogo e imprimimos tu QR para el local.</p>
            </div>
            <a href="{{ route('advertise') }}#servicios" class="shrink-0 px-5 py-3 rounded-xl bg-white/10 text-white font-bold text-sm">Ver servicios</a>
        </div>
    </div>

    {{-- PROMOTIONS TAB --}}
    <div x-show="activeTab === 'promotions'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="bg-raised p-6 sm:p-7 rounded-3xl border border-white/5">
            {{-- Pricing Highlight Banner --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 rounded-2xl bg-surface border border-[#ff6b00]/30 mb-6 shadow-inner">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#ff6b00]/20 border border-[#ff6b00]/40 flex items-center justify-center text-[#ff6b00] shrink-0">
                        <x-lucide-sparkles class="w-5 h-5" />
                    </div>
                    <div>
                        <h4 class="text-white font-bold text-sm">Tarifa de Publicidad Destacada</h4>
                        <p class="text-zinc-400 text-xs">Aparición prioritaria en el carrusel de portada de Servi-Go</p>
                    </div>
                </div>
                <div class="flex items-baseline gap-1.5 self-end sm:self-auto">
                    <span class="text-2xl font-black text-[#ff6b00]">
                        {{ $money($fee) }} COP
                    </span>
                    <span class="text-xs text-zinc-400 font-semibold">/ 24 horas</span>
                </div>
            </div>

            <h2 class="text-xl font-bold text-white mb-2 flex items-center gap-2">
                <x-lucide-megaphone class="w-5 h-5 text-[#ff6b00]" /> Crear Promoción Flash
            </h2>
            <p class="text-sm text-gray-400 mb-6">
                Esta promoción aparecerá en la vitrina de la página principal durante 24 horas. Se paga con tu saldo prepago y se publica al instante.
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
                            <input type="radio" name="promoType" value="fixed" x-model="newPromo.promoType" class="accent-[#ff6b00]" />
                            Producto / Combo (Precio Fijo)
                        </label>
                        <label class="flex items-center gap-2 text-sm text-white cursor-pointer">
                            <input type="radio" name="promoType" value="percentage" x-model="newPromo.promoType" class="accent-[#ff6b00]" />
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
                            class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-2 text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#ff6b00]/20 file:text-[#ff6b00] hover:file:bg-[#ff6b00]/30"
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
                    <button type="submit" class="bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:from-[#ff7700] hover:to-[#ff5500] text-white font-extrabold py-3.5 px-7 rounded-xl transition-all shadow-lg shadow-[#ff6b00]/25 flex items-center gap-2">
                        <x-lucide-wallet class="w-4 h-4" />
                        <span>Continuar y pagar con saldo ({{ $money($fee) }})</span>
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

    {{-- MENU TAB --}}
    <div x-show="activeTab === 'menu'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="flex items-center justify-between">
            <p class="text-sm text-gray-400">Administra tus productos, tarifas o servicios. Los clientes te preguntan por ellos directo por WhatsApp.</p>
            <button class="flex items-center space-x-1.5 text-xs font-extrabold text-white bg-[#00c853] hover:bg-[#00e676] px-5 py-2.5 rounded-full shadow-lg transition-colors">
                <x-lucide-plus class="w-4 h-4" />
                <span>Añadir Producto</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($business->products as $product)
                <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-gray-100 flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start gap-4 mb-2">
                            <h3 class="font-bold text-black text-sm">{{ $product->name }}</h3>
                            <span class="font-black text-[#00c853] text-sm shrink-0">{{ $money($product->price) }}</span>
                        </div>
                        <p class="text-xs text-gray-500 leading-relaxed mb-6">{{ $product->description }}</p>
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                        <div class="flex items-center px-3 py-1 rounded-full bg-green-50 text-[#00c853] font-bold text-xs gap-1.5">
                            <x-lucide-eye class="w-3.5 h-3.5" /> Disponible
                        </div>
                        <div class="flex items-center gap-2">
                            <button class="w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center text-gray-400 hover:text-black transition-colors">
                                <x-lucide-edit class="w-3.5 h-3.5" />
                            </button>
                            <button class="w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center text-gray-400 hover:text-red-500 transition-colors">
                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- GALLERY TAB --}}
    <div x-show="activeTab === 'gallery'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="flex items-center justify-between">
            <p class="text-sm text-gray-400">Sube fotos de evidencia de tus mejores trabajos para generar confianza.</p>
            <button class="flex items-center space-x-1.5 text-xs font-extrabold text-white bg-[#00c853] hover:bg-[#00e676] px-5 py-2.5 rounded-full shadow-lg transition-colors">
                <x-lucide-plus class="w-4 h-4" />
                <span>Añadir Foto de Evidencia</span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
            <div class="bg-white keep-colors rounded-3xl p-4 shadow-sm border border-gray-100 flex flex-col">
                <div class="h-40 rounded-2xl bg-gray-100 mb-3 overflow-hidden">
                    <img loading="lazy" decoding="async" src="https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&q=80&w=400" class="w-full h-full object-cover" alt="Evidencia" />
                </div>
                <h4 class="font-bold text-sm text-black mb-1">Quesillos recién empacados en hoja</h4>
                <span class="text-xs text-gray-500">2026-08-01</span>
            </div>
        </div>
    </div>

    {{-- PROFILE TAB --}}
    <div x-show="activeTab === 'profile'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="bg-white keep-colors rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100 max-w-4xl">
            <h3 class="font-bold text-lg text-black mb-1">Foto de Perfil & Imagen de Portada (B7)</h3>
            <p class="text-sm text-gray-500 mb-8">Personaliza la apariencia de tu negocio. Una foto clara genera 3x más confianza en los clientes.</p>

            <div class="space-y-6">
                <div>
                    <label class="block text-sm font-bold text-black mb-2">Imagen de Portada (Banner):</label>
                    <div class="h-32 bg-gray-100 rounded-2xl mb-3 relative overflow-hidden group">
                        <img loading="lazy" decoding="async" src="{{ $businessData['image'] }}" alt="Banner" class="w-full h-full object-cover" />
                        <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                            <span class="text-white font-bold text-xs flex items-center gap-1 bg-black/50 px-3 py-1.5 rounded-full"><x-lucide-image class="w-3.5 h-3.5" /> Vista Previa</span>
                        </div>
                    </div>
                    <input type="text" readonly value="{{ $businessData['image'] }}" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-400" />
                </div>

                <div>
                    <label class="block text-sm font-bold text-black mb-2">Foto de Perfil / Logo:</label>
                    <div class="flex gap-4 items-center">
                        <div class="w-16 h-16 rounded-2xl bg-gray-100 shrink-0 overflow-hidden">
                            <img loading="lazy" decoding="async" src="{{ $business->avatar }}" alt="Logo" class="w-full h-full object-cover" />
                        </div>
                        <div class="flex-1">
                            <input type="text" readonly value="{{ $business->avatar }}" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-400 mb-1" />
                            <span class="text-xs text-gray-400">Pega una URL de imagen directa (JPG/PNG).</span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-black mb-2">Presentación / Bio de la Empresa:</label>
                    <textarea rows="4" readonly class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-400 resize-none">{{ $business->description }}</textarea>
                </div>

                <button class="bg-[#00c853] hover:bg-[#00e676] text-white font-bold text-sm px-6 py-3 rounded-xl transition-colors shadow-lg">
                    Guardar Fotos y Presentación
                </button>
            </div>
        </div>
    </div>

    {{-- SETTINGS TAB --}}
    <div x-show="activeTab === 'settings'" x-cloak class="mb-0! space-y-6 animate-in fade-in">
        <div class="bg-white keep-colors rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100 max-w-4xl">
            <h3 class="font-bold text-lg text-black mb-1">Ajustes de Cuenta & Estado (B3)</h3>
            <p class="text-sm text-gray-500 mb-8">Configura los datos principales de tu comercio o servicio en Servi-Go.</p>

            <div class="space-y-6">
                {{-- Toggle Status --}}
                <div class="border border-gray-100 rounded-2xl p-4 flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-sm text-black">Estado de Recepción de Solicitudes</h4>
                        <p class="text-xs text-gray-500 mt-1 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#00c853]"></span> Abierto — Tu perfil aparece en los resultados de búsqueda</p>
                    </div>
                    <div class="bg-[#00c853] text-white font-bold text-xs px-4 py-1.5 rounded-full cursor-pointer shadow-md">
                        Abierto
                    </div>
                </div>

                {{-- Grid Inputs --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 mb-2">Nombre Comercial:</label>
                        <input type="text" readonly value="{{ $business->name }}" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-400" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 mb-2">Barrio / Comuna:</label>
                        <input type="text" readonly value="Centro" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-400" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 mb-2">Dirección Física:</label>
                        <input type="text" readonly value="{{ $fullAddress }}" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-400" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 mb-2">Teléfono Enmascarado:</label>
                        <input type="text" readonly value="{{ $business->phone ? substr($business->phone, 0, 3).' *** '.substr($business->phone, -4) : '312 *** 8819' }}" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-400" />
                    </div>
                </div>

                <button class="bg-surface hover:bg-black text-white font-bold text-sm px-6 py-3 rounded-xl transition-colors shadow-lg">
                    Guardar Configuración
                </button>
            </div>
        </div>
    </div>
</div>
