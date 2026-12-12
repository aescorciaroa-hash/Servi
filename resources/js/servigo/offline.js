// Modo sin conexión: registra el service worker que guarda las imágenes (public/sw.js).

export function registerOfflineMode() {
  if (!('serviceWorker' in navigator) || !import.meta.env.PROD) return;

  window.addEventListener('load', () => {
    const swUrl = window.ServiGo?.routes?.serviceWorker ?? '/sw.js';
    const scope = new URL('./', new URL(swUrl, window.location.href)).pathname;

    navigator.serviceWorker.register(swUrl, { scope })
      .catch((error) => console.error('No se pudo activar el modo sin conexión:', error));
  });
}
