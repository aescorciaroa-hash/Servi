@props(['businesses' => '[]', 'closest' => 'null'])

{{-- Mapa Leaflet con los negocios. "businesses" y "closest" son expresiones Alpine del componente padre --}}
<div class="isolate h-[min(600px,70dvh)] w-full rounded-2xl overflow-hidden shadow-sm border border-gray-200 relative" x-data="interactiveMap(() => {{ $businesses }}, () => {{ $closest }})">
    <div x-ref="map" style="height: 100%; width: 100%"></div>

    <div class="absolute bottom-6 left-1/2 -translate-x-1/2 z-[400] bg-white keep-colors px-4 py-3 rounded-full shadow-lg border border-gray-100 flex items-center space-x-4">
        <span class="text-sm font-medium text-gray-600">Radio de búsqueda:</span>
        <input type="range" min="1" max="15" value="5" class="w-32 accent-primary" />
        <span class="text-sm font-bold text-primary">5 km</span>
    </div>
</div>
