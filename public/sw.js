// Servi-Go: modo sin conexión.
// - Las imágenes (fotos de negocios, productos, hero) se guardan al verlas y se sirven desde la caché.
// - Los recursos compilados por Vite (/build/, con hash en el nombre) también se guardan.
// - Si no hay internet, cualquier página muestra el inicio guardado (versión de invitado,
//   para no dejar datos personales en la caché del dispositivo).

const CACHE_VERSION = 'servigo-offline-v4'
const SHELL_CACHE = `${CACHE_VERSION}-shell`
const IMAGES_CACHE = `${CACHE_VERSION}-images`
const ASSETS_CACHE = `${CACHE_VERSION}-assets`

function getBasePath() {
  return new URL(self.location).pathname.replace(/\/sw\.js$/, '')
}

function shellUrl() {
  return new URL(`${getBasePath()}/`, self.location.origin).href
}

function isImageRequest(request) {
  const { pathname } = new URL(request.url)

  return request.destination === 'image'
    || /\.(?:avif|gif|jpe?g|png|svg|webp)$/i.test(pathname)
    || pathname.includes('/uploads/')
    || pathname.includes('/images/')
}

function isBuildAsset(request) {
  const url = new URL(request.url)

  return url.origin === self.location.origin && url.pathname.startsWith(`${getBasePath()}/build/`)
}

async function cacheFirst(request, cacheName) {
  const cache = await caches.open(cacheName)
  const cached = await cache.match(request)

  if (cached) {
    return cached
  }

  const response = await fetch(request)
  if (response.ok || response.type === 'opaque') {
    await cache.put(request, response.clone())
  }

  return response
}

// Guarda la página de inicio sin cookies (como invitado)
async function cacheShell() {
  const cache = await caches.open(SHELL_CACHE)
  const response = await fetch(new Request(shellUrl(), { credentials: 'omit' }))

  if (response.ok) {
    await cache.put(shellUrl(), response)
  }
}

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const base = getBasePath()
    const images = await caches.open(IMAGES_CACHE)
    await images.addAll([
      `${base}/images/servigo-logo.svg?v=vector1`,
      `${base}/images/servigo-favicon.svg?v=vector1`,
    ].map((path) => new Request(new URL(path, self.location.origin), { cache: 'reload' })))
    await cacheShell().catch(() => {})
    await self.skipWaiting()
  })())
})

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const names = await caches.keys()
    await Promise.all(
      names
        .filter((name) => name.startsWith('servigo-offline-') && !name.startsWith(CACHE_VERSION))
        .map((name) => caches.delete(name)),
    )
    await self.clients.claim()
  })())
})

self.addEventListener('fetch', (event) => {
  const { request } = event

  if (request.method !== 'GET') {
    return
  }

  if (request.mode === 'navigate') {
    event.respondWith((async () => {
      try {
        return await fetch(request)
      } catch {
        const shell = await caches.match(shellUrl())
        return shell || Response.error()
      }
    })())
    return
  }

  if (isBuildAsset(request)) {
    event.respondWith(cacheFirst(request, ASSETS_CACHE))
    return
  }

  if (isImageRequest(request)) {
    event.respondWith(cacheFirst(request, IMAGES_CACHE))
  }
})
