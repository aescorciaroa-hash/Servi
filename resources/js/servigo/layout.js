// Componentes del layout: header, selector de ubicación y bloqueo por inactividad.

const app = () => window.ServiGo;

export function siteHeader() {
  return {
    showLocationSelector: false,
    showUserMenu: false,
    showExplore: false,
    mobileMenuOpen: false,
    showFilterDropdown: false,
    scrolled: window.scrollY > 8,

    // Solo un menú del header abierto a la vez: al abrir uno se cierran los demás.
    init() {
      const menus = ['showUserMenu', 'showExplore', 'showFilterDropdown', 'mobileMenuOpen'];
      menus.forEach((menu) => {
        this.$watch(menu, (open) => {
          if (!open) return;
          // El filtro se abre desde el menú del celular, así que ese menú se queda abierto.
          menus
            .filter((other) => other !== menu && !(menu === 'showFilterDropdown' && other === 'mobileMenuOpen'))
            .forEach((other) => { this[other] = false; });
        });
      });
    },
    closeMenus() {
      this.showUserMenu = false;
      this.showExplore = false;
      this.showFilterDropdown = false;
    },

    get isFilterActive() {
      const dir = this.$store.directory;
      return (dir.businessType && dir.businessType !== 'all') || dir.selectedCategory !== null;
    },

    // En el Home filtra en vivo; desde otra página lleva al directorio con los filtros
    search() {
      const directory = document.getElementById('directorio');
      if (directory) {
        directory.scrollIntoView({ behavior: 'smooth' });
        return;
      }

      const dir = this.$store.directory;
      const params = new URLSearchParams();
      if (dir.searchQuery) params.set('q', dir.searchQuery);
      if (dir.businessType && dir.businessType !== 'all') params.set('type', dir.businessType);
      if (dir.selectedCategory) params.set('category', dir.selectedCategory);
      const query = params.toString();
      window.location.href = `${app().routes.home}${query ? `?${query}` : ''}#directorio`;
    },
  };
}

export function locationSelector() {
  return {
    municipalities: ['Yaguará'],
    filter: '',
    isLocating: false,

    get filtered() {
      return this.municipalities.filter((m) => m.toLowerCase().includes(this.filter.toLowerCase()));
    },
    select(municipality) {
      this.$store.directory.location = municipality;
      this.showLocationSelector = false;
    },
    useGps() {
      this.isLocating = true;
      // Simula la detección por GPS (solo opera en Yaguará)
      setTimeout(() => {
        this.$store.directory.location = 'Yaguará';
        this.isLocating = false;
        this.showLocationSelector = false;
      }, 1500);
    },
  };
}

// Bloqueo de sesión tras 10 minutos sin actividad
export function startInactivityLock() {
  if (!app().user) return;

  const LIMIT_MS = 10 * 60 * 1000;
  let timeoutId;

  const lock = () => {
    const form = document.getElementById('logout-form');
    if (!form) return;
    form.querySelector('[name="reason"]').value = 'inactivity';
    form.submit();
  };

  const reset = () => {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(lock, LIMIT_MS);
  };

  ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach((event) =>
    window.addEventListener(event, reset, { passive: true }),
  );
  reset();
}
