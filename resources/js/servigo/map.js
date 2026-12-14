// Mapa interactivo (Leaflet) con la foto de cada negocio como marcador.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const DEFAULT_CENTER = [2.6644, -75.3949]; // Parque principal de Yaguará

// Coordenadas estables alrededor de Yaguará a partir del id del negocio
const generateCoords = (id) => {
  const key = String(id);
  let hash = 0;
  for (let i = 0; i < key.length; i++) {
    hash = key.charCodeAt(i) + ((hash << 5) - hash);
  }
  return { lat: 2.6644 + (hash % 100) * 0.0002, lng: -75.3949 + ((hash >> 3) % 100) * 0.0002 };
};

const avatarIcon = (avatarUrl) => L.divIcon({
  className: 'custom-avatar-marker',
  html: `<div style="width: 44px; height: 44px; border-radius: 50%; overflow: hidden; border: 3px solid var(--color-primary); box-shadow: 0 4px 10px rgba(0,0,0,0.5); background-color: #ffffff;">
      <img src="${avatarUrl || '/images/avatar.svg'}" style="width: 100%; height: 100%; object-fit: contain; padding: 2px;" onerror="this.src='/images/avatar.svg'" />
    </div>`,
  iconSize: [44, 44],
  iconAnchor: [22, 22],
  popupAnchor: [0, -22],
});

const escapeHtml = (text) => String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

export default function interactiveMap(getBusinesses, getClosestId) {
  return {
    map: null,
    layer: null,

    init() {
      this.map = L.map(this.$refs.map).setView(DEFAULT_CENTER, 15);
      L.tileLayer('https://worldtiles1.waze.com/tiles/{z}/{x}/{y}.png', { attribution: '&copy; Waze' }).addTo(this.map);
      this.layer = L.layerGroup().addTo(this.map);

      this.$watch(() => JSON.stringify([getBusinesses().map((b) => b.id), getClosestId()]), () => this.renderPins());
      this.renderPins();
    },

    renderPins() {
      const closestId = getClosestId();
      const pins = getBusinesses().map((b) => ({ ...b, ...(b.lat && b.lng ? { lat: b.lat, lng: b.lng } : generateCoords(b.id)) }));

      this.layer.clearLayers();
      pins.forEach((pin) => {
        const closestBadge = closestId === pin.id
          ? `<div class="mt-2 text-xs font-bold text-brand-deep bg-brand/10 px-2 py-1 rounded">¡Más cercano a ti! (${escapeHtml(pin.distance)})</div>`
          : '';

        L.marker([pin.lat, pin.lng], { icon: avatarIcon(pin.avatar) })
          .bindPopup(`<div class="keep-colors bg-white p-2">
              <h3 class="font-bold text-gray-900">${escapeHtml(pin.name)}</h3>
              <div class="flex items-center text-sm mt-1">
                <svg class="w-4 h-4 text-gold-ink fill-gold mr-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>
                <span>${escapeHtml(pin.rating)}</span>
                <span class="mx-2 text-gray-300">•</span>
                <span class="capitalize">${escapeHtml(pin.type)}</span>
              </div>
              ${closestBadge}
            </div>`)
          .addTo(this.layer);
      });

      const closest = pins.find((p) => p.id === closestId);
      this.map.setView(closest ? [closest.lat, closest.lng] : DEFAULT_CENTER, closest ? 16 : 15);
    },

    destroy() {
      this.map?.remove();
    },
  };
}
