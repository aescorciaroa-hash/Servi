// Perfil del negocio: pestañas, reseñas, disponibilidad (dueño), tarjetas de producto y panel del proveedor.
import { http, money } from './http';

const RATING_LABELS = {
  5: '¡Excelente servicio! (5/5)',
  4: 'Muy buen servicio (4/5)',
  3: 'Servicio regular (3/5)',
  2: 'Mala experiencia (2/5)',
  1: 'Pésimo servicio (1/5)',
};

export default function providerProfile({ business, reviews, isOpen, note, tab, availabilityUrl }) {
  return {
    business,
    reviews,
    activeTab: tab,
    isOpen,
    note,
    noteDraft: note || '',
    savedNote: false,
    isEditing: false,
    isQrModalOpen: false,
    isAvailabilityModalOpen: false,
    isInboxOpen: false,
    isFavorite: false,
    selectedGalleryImage: null,
    filterStars: 0,
    newRating: 5,
    newComment: '',
    isSubmitting: false,
    // Disponibilidad de cada producto (la comparten las tarjetas y el modal de stock)
    productAvailability: Object.fromEntries((business.products || []).map((p) => [p.id, p.isAvailable])),

    init() {
      // Si viene de un enlace a una promoción (#promo-1) se desplaza hasta ella
      if (window.location.hash) {
        const element = document.getElementById(window.location.hash.replace('#', ''));
        if (element) setTimeout(() => element.scrollIntoView({ behavior: 'smooth', block: 'center' }), 300);
      }
    },

    get averageRating() {
      if (this.reviews.length === 0) return this.business.rating;
      return (this.reviews.reduce((acc, r) => acc + r.rating, 0) / this.reviews.length).toFixed(1);
    },
    get starCounts() {
      return [5, 4, 3, 2, 1].map((stars) => {
        const count = this.countFor(stars);
        return { stars, count, percent: this.reviews.length ? Math.round((count / this.reviews.length) * 100) : 0 };
      });
    },
    get filteredReviews() {
      return this.filterStars === 0 ? this.reviews : this.reviews.filter((r) => r.rating === this.filterStars);
    },
    get ratingLabel() {
      return RATING_LABELS[this.newRating];
    },
    countFor(stars) {
      return this.reviews.filter((r) => r.rating === stars).length;
    },

    // La reseña se envía como formulario normal de Laravel; los invitados deben iniciar sesión
    submitReview(event) {
      if (!this.$store.auth.isAuthenticated) {
        event.preventDefault();
        this.$store.auth.open();
        return;
      }
      this.isSubmitting = true;
    },

    async toggleLike(review) {
      const result = await http.post(`/reviews/${review.id}/like`);
      review.likes = result.likes;
      review.isLiked = result.isLiked;
    },

    // --- Disponibilidad (solo el dueño) ---
    async toggleBusiness() {
      const result = await http.patch(availabilityUrl, { is_open: !this.isOpen });
      this.isOpen = result.isOpen;
      this.note = result.note;
      this.business.isOpen = result.isOpen;
      this.business.availabilityNote = result.note;
    },
    async saveNote() {
      const result = await http.patch(availabilityUrl, { note: this.noteDraft });
      this.note = result.note;
      this.business.availabilityNote = result.note;
      this.savedNote = true;
      setTimeout(() => (this.savedNote = false), 3000);
    },
    async toggleProduct(productId, url) {
      const result = await http.patch(url, { is_available: !this.productAvailability[productId] });
      this.productAvailability[productId] = result.isAvailable;
      const product = (this.business.products || []).find((p) => p.id === productId);
      if (product) product.isAvailable = result.isAvailable;
    },
  };
}

export function productCard({ product, updateUrl }) {
  return {
    money,
    product,
    localQuantity: 1,
    isViewingImage: false,
    isEditingPrice: false,
    editedPrice: product.price,
    isSaving: false,

    get isInStock() {
      return this.productAvailability ? this.productAvailability[this.product.id] !== false : this.product.isAvailable;
    },
    get cartItem() {
      return this.$store.cart.find(this.product.id);
    },
    get currentQuantity() {
      return this.cartItem ? this.cartItem.quantity : this.localQuantity;
    },

    decrease() {
      if (this.cartItem) {
        if (this.currentQuantity > 1) this.$store.cart.setQuantity(this.product.id, this.currentQuantity - 1);
        else this.$store.cart.remove(this.product.id);
      } else if (this.localQuantity > 1) {
        this.localQuantity--;
      }
    },
    increase() {
      if (this.cartItem) this.$store.cart.setQuantity(this.product.id, this.currentQuantity + 1);
      else this.localQuantity++;
    },
    async add() {
      if (this.cartItem) {
        await this.$store.cart.setQuantity(this.product.id, this.currentQuantity);
      } else {
        await this.$store.cart.add(this.product.id, this.localQuantity);
      }
    },
    // Abre el asistente de ventas preguntando por este producto
    ask() {
      this.$store.chat.open({ ...this.business, initialProductToSell: { ...this.product, isAvailable: this.isInStock } });
    },
    async savePrice() {
      this.isSaving = true;
      try {
        const result = await http.patch(updateUrl, { price: parseInt(this.editedPrice, 10) });
        this.product.price = result.price;
        this.isEditingPrice = false;
      } finally {
        this.isSaving = false;
      }
    },
  };
}

// (La gestión de stock vive en providerProfile para compartir el estado con las tarjetas)
export function availabilityManager() {
  return {};
}

export function providerDashboard({ businessId, businessName }) {
  const emptyPromo = () => ({ title: '', description: '', promoType: 'fixed', price: '', discountPercentage: '', image: '', imageFile: null, color: 'from-[#ff5500] via-[#ff6a00] to-[#e64700]' });

  return {
    activeTab: 'promotions',
    newPromo: { ...emptyPromo(), color: 'from-[#ff6b00] to-[#ff4500]' },

    onPromoImage(event) {
      const file = event.target.files[0];
      if (file) {
        this.newPromo.imageFile = file;
        this.newPromo.image = URL.createObjectURL(file);
      }
    },

    // Abre el pago de $10.000 con los datos de la promoción
    createPromo() {
      const promo = this.newPromo;
      if (!promo.title || !promo.description) return;
      if (promo.promoType === 'fixed' && !promo.price) return;
      if (promo.promoType === 'percentage' && !promo.discountPercentage) return;

      this.$store.promo.open({
        providerId: businessId,
        providerName: businessName,
        title: promo.title,
        description: promo.description,
        promoType: promo.promoType,
        price: promo.price,
        discountPercentage: promo.discountPercentage,
        image: promo.image,
        imageFile: promo.imageFile,
        color: promo.color.includes('via-') ? promo.color : 'from-[#ff5500] via-[#ff6a00] to-[#e64700]',
        directPayment: true,
      });
      this.newPromo = emptyPromo();
    },
  };
}

// Bandeja del dueño: confirma o rechaza el comprobante de una transferencia (PATCH .../payment)
export function orderPaymentReview(payment) {
  return {
    ...payment,
    isSaving: false,
    feedback: '',

    async review(status) {
      if (this.isSaving) return;
      if (status === 'rejected' && !confirm('¿Rechazar el pago? El pedido se cancelará.')) return;

      this.isSaving = true;
      try {
        const response = await http.patch(this.url, { status });
        this.status = response.paymentStatus;
        this.label = response.paymentStatusLabel;
        this.feedback = response.message;
      } catch (error) {
        this.feedback = error.message;
      } finally {
        this.isSaving = false;
      }
    },
  };
}
