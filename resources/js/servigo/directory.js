// Filtros del directorio del Home (tipo, rubro, búsqueda) sobre los negocios que envía Laravel.

export default function directory({ businesses, categories }) {
  return {
    businesses,
    categories,
    showMap: false,
    onlyVerified: false,
    showCategoryDrawer: false,
    isDirFilterOpen: false,

    get dir() {
      return this.$store.directory;
    },
    get activeCategory() {
      return this.dir.selectedCategory || 'all';
    },
    get isServiceActive() {
      return this.dir.businessType === 'services' || this.dir.businessType === 'service';
    },
    get isCommerceActive() {
      return ['commerce', 'comercios', 'comercio'].includes(this.dir.businessType);
    },
    get isAllActive() {
      return this.dir.businessType === 'all' || !this.dir.businessType;
    },
    get totalCount() {
      return this.businesses.length;
    },
    get servicesCount() {
      return this.businesses.filter((b) => b.type === 'service').length;
    },
    get commerceCount() {
      return this.businesses.filter((b) => b.type === 'commerce').length;
    },
    get availableCategoryCount() {
      return this.categories.filter((cat) => this.categoryCount(cat.id) > 0).length;
    },
    get hasActiveFilters() {
      return this.dir.businessType !== 'all' || this.activeCategory !== 'all' || this.onlyVerified || !!this.dir.searchQuery;
    },
    // Solo los clientes (o invitados) pueden iniciar chats desde el directorio
    get canChat() {
      const role = this.$store.auth.role;
      return role === 'guest' || role === 'client';
    },

    // Cantidad de negocios de un rubro dentro del tipo seleccionado
    categoryCount(catId) {
      if (catId === 'all') {
        if (this.isServiceActive) return this.servicesCount;
        if (this.isCommerceActive) return this.commerceCount;
        return this.totalCount;
      }
      return this.businesses.filter((b) => {
        if (this.isServiceActive && b.type !== 'service') return false;
        if (this.isCommerceActive && b.type !== 'commerce') return false;
        return b.categoryId === catId;
      }).length;
    },
    categoryLabel(catId) {
      return this.categories.find((c) => c.id === catId)?.label || catId;
    },

    get filteredBusinesses() {
      const q = (this.dir.searchQuery || '').trim().toLowerCase();

      return this.businesses.filter((business) => {
        const matchCategory = this.activeCategory === 'all' || business.categoryId === this.activeCategory;

        let matchType = true;
        if (this.isServiceActive) matchType = business.type === 'service';
        else if (this.isCommerceActive) matchType = business.type === 'commerce';

        const matchVerified = !this.onlyVerified || business.verified;

        const matchSearch = !q
          || business.name?.toLowerCase().includes(q)
          || business.description?.toLowerCase().includes(q)
          || business.category?.toLowerCase().includes(q)
          || (business.highlights || []).some((h) => h.toLowerCase().includes(q))
          || (business.products || []).some((p) => p.name?.toLowerCase().includes(q));

        return matchCategory && matchType && matchVerified && matchSearch;
      });
    },

    // Negocio más cercano dentro del rubro seleccionado (para centrar el mapa)
    get closestBusinessId() {
      const list = this.filteredBusinesses;
      if (this.activeCategory === 'all' || list.length === 0) return null;
      return list.reduce((prev, curr) => ((parseFloat(curr.distance) || 999) < (parseFloat(prev.distance) || 999) ? curr : prev)).id;
    },

    // Al cambiar de tipo se quita el rubro si no existe en el nuevo tipo
    handleTypeChange(newType) {
      this.dir.businessType = newType;
      this.isDirFilterOpen = false;

      if (this.dir.selectedCategory) {
        const isService = newType === 'services';
        const isCommerce = newType === 'commerce';
        const stillValid = this.businesses.some((b) => {
          if (isService && b.type !== 'service') return false;
          if (isCommerce && b.type !== 'commerce') return false;
          return b.categoryId === this.dir.selectedCategory;
        });
        if (!stillValid) this.dir.selectedCategory = null;
      }
    },
    resetFilters() {
      this.dir.businessType = 'all';
      this.dir.selectedCategory = null;
      this.dir.searchQuery = '';
      this.onlyVerified = false;
    },

    // Servicios → chat con el prestador; comercios → asistente de ventas
    startChat(business) {
      if (business.type === 'service') {
        if (!this.$store.auth.isAuthenticated) {
          this.$store.auth.open();
          return;
        }
        window.location.href = `${window.ServiGo.routes.chat}?business=${business.id}`;
      } else {
        this.$store.chat.open(business);
      }
    },
  };
}
