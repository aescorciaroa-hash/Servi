// Estado global compartido entre componentes (equivale a los stores de Zustand que tenía React).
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

  // Favoritos locales por cuenta, compartidos entre el directorio y los perfiles.
  const favoritesKey = 'servigo-favorites-' + (app.user?.id ?? 'guest');
  Alpine.store('favorites', {
    ids: [],

    init() {
      try {
        const saved = JSON.parse(localStorage.getItem(favoritesKey));
        if (Array.isArray(saved)) this.ids = saved;
      } catch {
        // El navegador puede impedir el acceso al almacenamiento local.
      }
    },
    toggle(id) {
      this.ids = this.ids.includes(id)
        ? this.ids.filter((favorite) => favorite !== id)
        : [...this.ids, id];
      try {
        localStorage.setItem(favoritesKey, JSON.stringify(this.ids));
      } catch {
        // La selección sigue disponible mientras esta página esté abierta.
      }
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

  // Asistente flotante (información y contacto de un negocio)
  Alpine.store('chat', {
    activeChat: null,
    version: 0,
    open(chat) {
      this.activeChat = chat;
      this.version++;
    },
  });

  // Modal de pauta publicitaria (24h, se paga con saldo)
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
