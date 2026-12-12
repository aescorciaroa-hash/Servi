@php
    $loginError = old('_form') === 'login' ? $errors->first('email') ?: $errors->first('password') : null;
    $registerError = $errors->getBag('register')->first();
@endphp

<div
    x-data="authModal({ email: @js(old('email', 'cliente@servigo.com')), isLogin: @js(! $errors->getBag('register')->any()) })"
    x-show="$store.auth.isModalOpen"
    x-cloak
    class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-black/85 backdrop-blur-md animate-in fade-in"
>
    <div class="bg-[#151515] border border-white/10 w-full max-w-4xl max-h-[calc(100vh-2rem)] rounded-[2rem] relative shadow-2xl shadow-[#ff6b00]/10 overflow-hidden grid md:grid-cols-2">

        {{-- Panel de imagen (izquierda en login, derecha en registro) --}}
        <div
            :class="isLogin ? 'md:order-1' : 'md:order-2'"
            class="hidden md:flex relative flex-col justify-between p-10 bg-[#0b0b0b] overflow-hidden"
        >
            <img loading="lazy" decoding="async" x-show="isLogin" src="/images/iglesia_yaguara.jpg" alt="" class="absolute inset-0 w-full h-full object-cover" />
            <img loading="lazy" decoding="async" x-show="!isLogin" src="/images/parque_yaguara.jpg" alt="" class="absolute inset-0 w-full h-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-b from-black/80 via-black/55 to-black/90"></div>

            <div class="relative">
                <x-servigo-logo class="h-14 w-auto" />
            </div>

            <div class="relative space-y-3" :class="isLogin ? 'text-left' : 'text-center'">
                <div
                    :class="isLogin ? '' : 'mx-auto'"
                    class="w-12 h-12 bg-[#ff6b00]/20 border border-[#ff6b00]/50 rounded-full flex items-center justify-center"
                >
                    <x-lucide-log-in class="w-6 h-6 text-[#ff6b00]" x-show="isLogin" />
                    <x-lucide-user-plus class="w-6 h-6 text-[#ff6b00]" x-show="!isLogin" />
                </div>
                <h2 class="text-3xl lg:text-4xl font-black text-white leading-tight">
                    Directorio Local<br />
                    <span class="text-[#ff6b00]">Yaguará, Huila</span>
                </h2>
            </div>
        </div>

        {{-- Panel del formulario --}}
        <div
            :class="isLogin ? 'md:order-2' : 'md:order-1'"
            class="overflow-y-auto max-h-[calc(100vh-2rem)] p-6 sm:p-10 space-y-5"
        >
            {{-- Close Button --}}
            <button
                type="button"
                @click="$store.auth.close()"
                class="flex items-center gap-2 text-xs font-semibold text-gray-400 hover:text-white transition-colors"
                title="Cerrar"
            >
                <x-lucide-arrow-left class="w-4 h-4" />
                Cerrar
            </button>

            {{-- Inactivity or Logout Alert Notice --}}
            <div x-show="$store.auth.modalReason === 'inactivity'" class="bg-amber-500/10 border border-amber-500/30 p-3.5 rounded-2xl flex items-start space-x-3 text-left">
                <x-lucide-shield-alert class="w-5 h-5 text-amber-400 flex-shrink-0 mt-0.5" />
                <div>
                    <span class="font-extrabold text-xs text-amber-400 block uppercase tracking-wider">
                        Sesión Bloqueada por Inactividad (10 Min)
                    </span>
                    <p class="text-[11px] text-gray-300 mt-0.5 leading-tight">
                        Por tu seguridad, la sesión se bloqueó tras 10 minutos sin actividad. Ingresa tus credenciales o regístrate para continuar.
                    </p>
                </div>
            </div>
            <div x-show="$store.auth.modalReason === 'logout'" class="bg-blue-500/10 border border-blue-500/30 p-3.5 rounded-2xl flex items-start space-x-3 text-left">
                <x-lucide-lock class="w-5 h-5 text-blue-400 flex-shrink-0 mt-0.5" />
                <div>
                    <span class="font-extrabold text-xs text-blue-400 block uppercase tracking-wider">
                        Has Cerrado Sesión
                    </span>
                    <p class="text-[11px] text-gray-300 mt-0.5 leading-tight">
                        Ingresa nuevamente tus credenciales o crea una cuenta nueva para acceder a tu perfil y realizar compras.
                    </p>
                </div>
            </div>

            {{-- Modal Header --}}
            <div>
                <h2 class="text-2xl sm:text-3xl font-black text-white" x-text="isLogin ? 'Iniciar Sesión' : 'Crear Nueva Cuenta'"></h2>
                <p class="text-xs text-gray-400 mt-1" x-text="isLogin ? 'Ingresa tus credenciales registradas para ingresar' : 'Regístrate para comprar con el chatbot y gestionar pedidos'"></p>
            </div>

            @if ($loginError)
                <div x-show="isLogin" class="bg-red-500/10 border border-red-500/30 text-red-400 p-3 rounded-xl text-xs font-semibold text-center">
                    {{ $loginError }}
                </div>
            @endif
            @if ($registerError)
                <div x-show="!isLogin" class="bg-red-500/10 border border-red-500/30 text-red-400 p-3 rounded-xl text-xs font-semibold text-center">
                    {{ $registerError }}
                </div>
            @endif

            {{-- Formulario de Inicio de Sesión --}}
            <form x-show="isLogin" method="POST" action="{{ route('login') }}" class="mb-0! space-y-4">
                @csrf
                <input type="hidden" name="_form" value="login">
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                        Correo Electrónico
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500">
                            <x-lucide-mail class="h-4 w-4" />
                        </div>
                        <input
                            type="email"
                            name="email"
                            required
                            x-model="email"
                            class="bg-[#222] border border-white/10 text-white text-sm rounded-2xl focus:ring-[#ff6b00] focus:border-[#ff6b00] block w-full pl-11 p-3"
                            placeholder="ejemplo@correo.com"
                        />
                    </div>
                </div>

                <div x-data="{ show: false }">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                        Contraseña
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500">
                            <x-lucide-lock class="h-4 w-4" />
                        </div>
                        <input
                            :type="show ? 'text' : 'password'"
                            name="password"
                            required
                            x-model="password"
                            class="bg-[#222] border border-white/10 text-white text-sm rounded-2xl focus:ring-[#ff6b00] focus:border-[#ff6b00] block w-full pl-11 pr-11 p-3"
                            placeholder="••••••••"
                        />
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-500 hover:text-white">
                            <x-lucide-eye class="h-4 w-4" x-show="!show" />
                            <x-lucide-eye-off class="h-4 w-4" x-show="show" />
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 text-white font-extrabold py-3.5 rounded-2xl transition-all shadow-lg shadow-[#ff6b00]/25 text-sm flex items-center justify-center gap-2 mt-2"
                >
                    Ingresar al Directorio
                    <x-lucide-arrow-right class="w-4 h-4" />
                </button>

                {{-- Quick Demo Credentials Buttons --}}
                <div class="pt-3 border-t border-white/5 space-y-2">
                    <span class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center">Accesos Rápidos Demo</span>
                    <div class="grid grid-cols-4 gap-2">
                        <button
                            type="button"
                            @click="fillDemo('admin@servigo.com')"
                            class="py-2 bg-blue-500/10 hover:bg-blue-500/20 border border-blue-500/30 text-blue-400 rounded-xl text-[10px] font-bold transition-all flex flex-col items-center justify-center gap-1"
                        >
                            <x-lucide-shield-alert class="w-3.5 h-3.5" />
                            Admin
                        </button>
                        <button
                            type="button"
                            @click="fillDemo('proveedor@servigo.com')"
                            class="py-2 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 text-emerald-400 rounded-xl text-[10px] font-bold transition-all flex flex-col items-center justify-center gap-1"
                        >
                            <x-lucide-map-pin class="w-3.5 h-3.5" />
                            Local
                        </button>
                        <button
                            type="button"
                            @click="fillDemo('repartidor@servigo.com')"
                            class="py-2 bg-orange-500/10 hover:bg-orange-500/20 border border-orange-500/30 text-orange-400 rounded-xl text-[10px] font-bold transition-all flex flex-col items-center justify-center gap-1"
                        >
                            <x-lucide-package class="w-3.5 h-3.5" />
                            Repartidor
                        </button>
                        <button
                            type="button"
                            @click="fillDemo('cliente@servigo.com')"
                            class="py-2 bg-white/5 hover:bg-white/10 border border-white/10 text-gray-300 rounded-xl text-[10px] font-bold transition-all flex flex-col items-center justify-center gap-1"
                        >
                            <x-lucide-sparkles class="w-3.5 h-3.5" />
                            Cliente
                        </button>
                    </div>
                </div>
            </form>

            {{-- Formulario de Registro --}}
            <form x-show="!isLogin" method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Nombre Completo</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500">
                            <x-lucide-user class="h-4 w-4" />
                        </div>
                        <input
                            type="text"
                            name="name"
                            required
                            value="{{ old('name') }}"
                            class="bg-[#222] border border-white/10 text-white text-sm rounded-2xl focus:ring-[#ff6b00] focus:border-[#ff6b00] block w-full pl-11 p-3"
                            placeholder="Ej: Laura Gutiérrez"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Teléfono</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500">
                                <x-lucide-phone class="h-4 w-4" />
                            </div>
                            <input
                                type="tel"
                                name="phone"
                                required
                                value="{{ old('phone') }}"
                                class="bg-[#222] border border-white/10 text-white text-sm rounded-2xl focus:ring-[#ff6b00] focus:border-[#ff6b00] block w-full pl-11 p-3"
                                placeholder="312 000 0000"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Dirección Yaguará</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500">
                                <x-lucide-map-pin class="h-4 w-4" />
                            </div>
                            <input
                                type="text"
                                name="address"
                                required
                                value="{{ old('address') }}"
                                class="bg-[#222] border border-white/10 text-white text-sm rounded-2xl focus:ring-[#ff6b00] focus:border-[#ff6b00] block w-full pl-11 p-3 truncate"
                                placeholder="Calle 5 # 4-12"
                            />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Correo Electrónico</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500">
                            <x-lucide-mail class="h-4 w-4" />
                        </div>
                        <input
                            type="email"
                            name="email"
                            required
                            value="{{ $errors->getBag('register')->any() ? old('email') : '' }}"
                            class="bg-[#222] border border-white/10 text-white text-sm rounded-2xl focus:ring-[#ff6b00] focus:border-[#ff6b00] block w-full pl-11 p-3"
                            placeholder="laura@ejemplo.com"
                        />
                    </div>
                </div>

                <div x-data="{ show: false }">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Contraseña</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-500">
                            <x-lucide-lock class="h-4 w-4" />
                        </div>
                        <input
                            :type="show ? 'text' : 'password'"
                            name="password"
                            required
                            minlength="6"
                            class="bg-[#222] border border-white/10 text-white text-sm rounded-2xl focus:ring-[#ff6b00] focus:border-[#ff6b00] block w-full pl-11 pr-11 p-3"
                            placeholder="Mínimo 6 caracteres"
                        />
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-500 hover:text-white">
                            <x-lucide-eye class="h-4 w-4" x-show="!show" />
                            <x-lucide-eye-off class="h-4 w-4" x-show="show" />
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full bg-gradient-to-r from-[#ff6b00] to-[#ff4500] hover:opacity-95 text-white font-extrabold py-3.5 rounded-2xl transition-all shadow-lg shadow-[#ff6b00]/25 text-sm flex items-center justify-center gap-2 mt-2"
                >
                    Crear Cuenta e Ingresar
                    <x-lucide-check-circle-2 class="w-4 h-4" />
                </button>
            </form>

            {{-- Toggle Login / Register --}}
            <div class="text-center text-xs text-gray-500 pt-1">
                <button type="button" x-show="isLogin" @click="isLogin = false" class="inline-flex items-center gap-1.5 font-bold text-white hover:text-[#ff6b00] transition-colors">
                    Registrarse
                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                </button>
                <button type="button" x-show="!isLogin" @click="isLogin = true" class="inline-flex items-center gap-1.5 font-bold text-white hover:text-[#ff6b00] transition-colors">
                    <x-lucide-arrow-left class="w-3.5 h-3.5" />
                    Iniciar Sesión
                </button>
            </div>
        </div>

    </div>
</div>
