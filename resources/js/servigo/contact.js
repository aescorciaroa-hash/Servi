// Mide los toques en WhatsApp, Llamar y Cómo llegar. Usa sendBeacon para que el registro
// no se pierda aunque el navegador salga de la página al abrir WhatsApp o el mapa.
export function trackContact(businessId, type) {
  if (!businessId) return;

  const data = new FormData();
  data.append('type', type);
  data.append('_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
  const url = `${window.ServiGo.routes.contact}/${businessId}`;

  if (navigator.sendBeacon && navigator.sendBeacon(url, data)) return;
  fetch(url, { method: 'POST', body: data, keepalive: true, credentials: 'same-origin' }).catch(() => {});
}

// Directiva x-contact="{ business: id, type: 'whatsapp' }" para los enlaces de contacto
export function registerContactDirective(Alpine) {
  Alpine.directive('contact', (el, { expression }, { evaluate }) => {
    el.addEventListener('click', () => {
      const { business, type } = evaluate(expression);
      trackContact(business, type);
    });
  });
}
