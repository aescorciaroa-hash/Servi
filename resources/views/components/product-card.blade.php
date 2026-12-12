@props(['product', 'business', 'isOwner' => false, 'canPurchase' => true])

@php
    $productData = [
        'id' => $product->id,
        'name' => $product->name,
        'category' => $product->category,
        'price' => (float) $product->price,
        'unit' => $product->unit ?? 'unidad',
        'description' => $product->description,
        'image' => $product->image,
        'isAvailable' => (bool) $product->is_available,
    ];
@endphp

<div class="contents" x-data="productCard({ product: @js($productData), updateUrl: @js($isOwner ? route('provider.products.update', [$business, $product]) : null) })">
    {{-- Modal for full screen image viewing --}}
    <div
        x-show="isViewingImage && product.image"
        x-cloak
        class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-sm flex items-center justify-center p-4"
        @click="isViewingImage = false"
    >
        <div class="relative max-w-4xl w-full h-full flex flex-col items-center justify-center animate-in zoom-in-95 duration-200">
            <button
                @click="isViewingImage = false"
                class="absolute top-4 right-4 bg-white/10 hover:bg-white/20 p-2 rounded-full text-white transition-colors"
            >
                <x-lucide-alert-circle class="w-6 h-6 rotate-45" />
            </button>
            <img loading="lazy" decoding="async" :src="product.image" :alt="product.name" class="max-w-full max-h-[85vh] object-contain rounded-xl shadow-2xl border border-white/10" />
            <h3 class="text-white font-bold text-xl mt-4 text-center" x-text="product.name"></h3>
        </div>
    </div>

    <div
        :class="isInStock ? 'border-white/5 hover:border-[#ff6b00]/30' : 'border-red-500/20 bg-[#161314]'"
        class="bg-[#151515] rounded-3xl border transition-all duration-300 shadow-lg relative overflow-hidden flex flex-col h-full hover:shadow-[0_0_20px_rgba(255,107,0,0.15)] hover:-translate-y-1"
    >
        {{-- Out of Stock Overlay Badge --}}
        <div x-show="!isInStock" x-cloak class="absolute top-3 left-3 z-10 bg-red-600 text-white font-black text-[10px] px-2.5 py-1 rounded-full uppercase tracking-wider shadow-lg flex items-center gap-1">
            <x-lucide-alert-circle class="w-3 h-3" /> Agotado hoy
        </div>

        {{-- Product Image --}}
        @if ($product->image)
            <div
                class="w-full aspect-[4/3] sm:aspect-video bg-[#0a0a0a] relative overflow-hidden cursor-pointer group"
                @click="isViewingImage = true"
                title="Clic para ver imagen completa"
            >
                {{-- Blurred background to fill space gracefully --}}
                <div class="absolute inset-0 opacity-30 blur-md scale-110" style="background-image: url('{{ $product->image }}'); background-size: cover; background-position: center"></div>
                <img loading="lazy" decoding="async"
                    src="{{ $product->image }}"
                    alt="{{ $product->name }}"
                    onerror="this.src='https://picsum.photos/seed/{{ $product->id }}/400/300'"
                    :class="!isInStock ? 'grayscale-[40%] opacity-60' : ''"
                    class="w-full h-full relative z-10 object-contain p-2 transition-transform duration-300 group-hover:scale-105"
                />
            </div>
        @else
            <div class="w-full h-32 bg-[#111] flex items-center justify-center text-gray-600">
                <x-lucide-image class="w-8 h-8 opacity-50" />
            </div>
        @endif

        <div class="p-6 flex flex-col flex-1">
            <h4 class="font-bold text-white text-lg leading-tight mb-2 {{ $product->image ? '' : 'pr-8' }}">{{ $product->name }}</h4>
            <p class="text-sm text-gray-400 line-clamp-2 mb-4 leading-relaxed">{{ $product->description }}</p>

            <div class="mb-6">
                <template x-if="isEditingPrice">
                    <div class="flex items-center space-x-2">
                        <span class="text-gray-400 font-bold text-lg">$</span>
                        <input
                            type="number"
                            x-model="editedPrice"
                            class="bg-[#1f1f24] border border-white/10 rounded-lg px-2 py-1 text-[#ffcc00] font-bold text-lg w-28 focus:outline-none focus:border-[#ff6b00]"
                            x-init="$el.focus()"
                        />
                        <span class="text-gray-500 text-xs ml-1 font-medium">/ {{ $product->unit ?? 'unidad' }}</span>
                    </div>
                </template>
                <template x-if="!isEditingPrice">
                    <span class="contents">
                        <span :class="isInStock ? 'text-[#ffcc00]' : 'text-gray-500 line-through'" class="font-bold text-lg" x-text="`$${money(product.price)} COP`"></span>
                        <span class="text-gray-500 text-xs ml-1 font-medium">/ {{ $product->unit ?? 'unidad' }}</span>
                    </span>
                </template>
            </div>

            {{-- Footer actions: Hide if cannot purchase --}}
            @if ($canPurchase)
                <div class="mt-auto flex justify-between items-center pt-4 border-t border-white/5">
                    {{-- Quantity Selector --}}
                    <div :class="!isInStock ? 'opacity-40 pointer-events-none' : ''" class="flex items-center space-x-2 bg-[#0a0a0a] rounded-full border border-white/10 px-2 py-1.5">
                        <button @click="decrease()" class="text-gray-400 hover:text-white transition-colors p-1">
                            <x-lucide-minus class="w-3.5 h-3.5" />
                        </button>
                        <span class="font-bold text-sm w-4 text-center text-white" x-text="currentQuantity"></span>
                        <button @click="increase()" class="text-gray-400 hover:text-white transition-colors p-1">
                            <x-lucide-plus class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <div class="flex space-x-2">
                        {{-- Ask Button --}}
                        <button
                            @click="ask()"
                            title="Preguntar disponibilidad por Chat"
                            class="bg-white/5 hover:bg-white/10 text-white font-bold p-2.5 rounded-full transition-all shadow-lg"
                        >
                            <x-lucide-message-square class="w-4 h-4" />
                        </button>

                        {{-- Add Button --}}
                        <button
                            x-show="isInStock"
                            @click="add()"
                            class="me-0! bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white font-bold px-4 py-2.5 rounded-full text-xs sm:text-sm transition-all shadow-lg shadow-[#ff6b00]/20 flex items-center"
                        >
                            <x-lucide-plus class="w-4 h-4 mr-1.5" />
                            <span x-text="cartItem ? 'Actualizar' : 'Añadir'"></span>
                        </button>
                        <button
                            x-show="!isInStock"
                            x-cloak
                            disabled
                            class="bg-red-500/20 border border-red-500/30 text-red-400 font-extrabold px-4 py-2.5 rounded-full text-xs cursor-not-allowed flex items-center"
                        >
                            Agotado
                        </button>
                    </div>
                </div>
            @endif

            {{-- Owner Actions --}}
            @if ($isOwner)
                <div class="mt-auto flex justify-end gap-2 pt-4 border-t border-white/5">
                    <button
                        x-show="isEditingPrice"
                        x-cloak
                        @click="savePrice()"
                        :disabled="isSaving"
                        class="bg-green-500/20 text-green-400 border border-green-500/40 font-bold px-4 py-1.5 rounded-lg text-xs hover:bg-green-500/30 transition-colors flex items-center gap-1"
                        x-text="isSaving ? 'Guardando...' : 'Guardar Precio'"
                    ></button>
                    <button
                        x-show="!isEditingPrice"
                        @click="isEditingPrice = true"
                        class="bg-blue-500/10 text-blue-400 border border-blue-500/30 font-bold px-3 py-1.5 rounded-lg text-xs hover:bg-blue-500/20 transition-colors flex items-center gap-1"
                    >
                        Editar Precio
                    </button>
                    <button
                        @click="alert('Función de eliminar producto en construcción')"
                        class="bg-red-500/10 text-red-400 border border-red-500/30 font-bold px-3 py-1.5 rounded-lg text-xs hover:bg-red-500/20 transition-colors flex items-center gap-1"
                    >
                        Eliminar
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
