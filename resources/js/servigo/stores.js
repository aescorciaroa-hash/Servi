// Estado global compartido entre componentes (equivale a los stores de Zustand que tenía React).
import { http } from './http';

export default function registerStores(Alpine) {
  const app = window.ServiGo;

  // Sesión del usuario. open() lleva a la página de inicio de sesión;
  // después de entrar, Laravel devuelve al usuario a la página donde estaba.
  Alpine.store('auth', {
    user: app.user,
    role: app.user?.role ?? 'guest',
    isAuthenticated: !!app.user,

    open() {
      window.location.href = app.routes.login;
    },
  });

  // Modo claro (base) u oscuro: clase .dark en <html>, guardada en el navegador
  Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),

    toggle() {
      this.dark = !this.dark;
      document.documentElement.classList.toggle('dark', this.dark);
      localStorage.setItem('servigo-theme', this.dark ? 'dark' : 'light');
    },
  });

  // Carrito de compras (se guarda en la sesión de Laravel)
  Alpine.store('cart', {
    items: app.cart ?? [],
    isOpen: false,

    toggle() {
      this.isOpen = !this.isOpen;
    },
    find(productId) {
      return this.items.find((item) => item.id === productId);
    },
    get subtotal() {
      return this.items.reduce((sum, item) => sum + item.price * item.quantity, 0);
    },
    get units() {
      return this.items.reduce((sum, item) => sum + item.quantity, 0);
    },
    async add(productId, quantity = 1) {
      this.items = await http.post(app.routes.cart, { product_id: productId, quantity });
    },
    async setQuantity(productId, quantity) {
      if (quantity < 1) return;
      const item = this.find(productId);
      if (item) item.quantity = quantity;
      this.items = await http.patch(`${app.routes.cart}/${productId}`, { quantity });
    },
    async remove(productId) {
      this.items = this.items.filter((item) => item.id !== productId);
      this.items = await http.delete(`${app.routes.cart}/${productId}`);
    },
    clear() {
      this.items = [];
    },
  });

  // Filtros del directorio (los comparten el buscador del header y el Home)
  const params = new URLSearchParams(window.location.search);
  Alpine.store('directory', {
    location: app.location ?? 'Yaguará',
    searchQuery: params.get('q') ?? '',
    businessType: params.get('type') ?? 'all',
    selectedCategory: params.get('category') || null,
  });

  // Chat de ventas flotante
  Alpine.store('chat', {
    activeChat: null,
    version: 0,
    open(chat) {
      this.activeChat = chat;
      this.version++;
    },
  });

  // Modal de pauta publicitaria ($10.000 / 24h)
  Alpine.store('promo', {
    isOpen: false,
    initialData: null,
    open(initialData = null) {
      this.initialData = initialData;
      this.isOpen = true;
    },
    close() {
      this.isOpen = false;
    },
  });
}
