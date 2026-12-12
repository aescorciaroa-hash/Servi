// Peticiones a las rutas de Laravel (sesión + token CSRF). Devuelve el JSON o lanza el error de validación.

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content;

export async function request(url, { method = 'GET', body } = {}) {
  const isFormData = body instanceof FormData;

  if (isFormData && method !== 'POST') {
    // Los formularios con archivos se envían por POST simulando el método
    body.append('_method', method);
    method = 'POST';
  }

  const res = await fetch(url, {
    method,
    headers: {
      Accept: 'application/json',
      'X-CSRF-TOKEN': csrfToken(),
      'X-Requested-With': 'XMLHttpRequest',
      ...(body && !isFormData ? { 'Content-Type': 'application/json' } : {}),
    },
    body: body ? (isFormData ? body : JSON.stringify(body)) : undefined,
  });

  const data = await res.json().catch(() => null);

  if (!res.ok) {
    const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
    const error = new Error(firstError || data?.message || 'Error de conexión con el servidor');
    error.status = res.status;
    throw error;
  }

  return data;
}

export const http = {
  get: (url) => request(url),
  post: (url, body) => request(url, { method: 'POST', body }),
  patch: (url, body) => request(url, { method: 'PATCH', body }),
  delete: (url) => request(url, { method: 'DELETE' }),
};

// Formato de pesos colombianos: 18000 → "18.000"
export const money = (value) => Number(value || 0).toLocaleString('es-CO');

export const nowTime = () => new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
