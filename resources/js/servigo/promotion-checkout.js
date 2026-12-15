// Modal para pautar una promoción en la vitrina (24 horas); se paga con el saldo o con la pasarela.
import { http } from './http';

const DEFAULTS = {
  title: '¡Gran Oferta Especial!',
  description: 'Aprovecha este descuento exclusivo por tiempo limitado en Yaguará. ¡Escríbenos por WhatsApp!',
  promoType: 'fixed',
  price: '15000',
  discountPercentage: '20',
  categoryIcon: 'ShoppingBag',
  color: 'from-[#0052cc] via-[#0066ff] to-[#0040aa]',
  image: '/images/chopsuey_promo.jpg',
};

export default function promotionCheckout({ fee }) {
  const user = window.ServiGo.user;

  return {
    providerName: user?.name || 'Mi Negocio',
    businessId: user?.businessId ?? null,
    ...DEFAULTS,
    imageFile: null,
    step: 'form',
    fee,
    balance: user?.balance ?? 0,
    errorMessage: '',
    reference: '',
    reloadOnClose: false,

    money(value) {
      return `$${Number(value || 0).toLocaleString('es-CO')}`;
    },

    init() {
      // Al abrir, carga los datos que envía el panel del proveedor (si los hay)
      this.$watch('$store.promo.isOpen', (isOpen) => {
        if (!isOpen) return;
        const data = this.$store.promo.initialData || {};
        Object.assign(this, DEFAULTS, {
          providerName: data.providerName || user?.name || 'Mi Negocio',
          businessId: data.providerId || user?.businessId || null,
          imageFile: data.imageFile || null,
          step: data.directPayment ? 'payment' : 'form',
          errorMessage: '',
        });
        ['title', 'description', 'promoType', 'price', 'discountPercentage', 'color', 'image'].forEach((key) => {
          if (data[key]) this[key] = data[key];
        });
      });
    },

    onImage(event) {
      const file = event.target.files[0];
      if (file) {
        this.imageFile = file;
        this.image = URL.createObjectURL(file);
      }
    },
    // Abre la pasarela (saldo, tarjeta, PSE, Nequi…); al aprobarse, publica la pauta cobrándola del saldo
    pay() {
      if (!this.$store.auth.isAuthenticated) {
        this.$store.promo.close();
        this.$store.auth.open();
        return;
      }
      this.errorMessage = '';
      window.dispatchEvent(new CustomEvent('open-payment', {
        detail: {
          amount: this.fee,
          title: 'Pauta 24 horas en la portada',
          allowBalance: true,
          onPaid: () => {
            this.balance = window.ServiGo.user?.balance ?? this.balance;
            this.activate();
          },
        },
      }));
    },

    // Guarda la pauta en Laravel (POST /promotions) y la cobra del saldo; solo el dueño puede pautar
    async activate() {
      if (!this.$store.auth.isAuthenticated) {
        this.$store.promo.close();
        this.$store.auth.open();
        return;
      }

      this.step = 'processing';
      this.errorMessage = '';

      const data = new FormData();
      if (this.businessId) data.append('business_id', this.businessId);
      data.append('display_name', this.providerName);
      data.append('title', this.title);
      data.append('description', this.description);
      data.append('promo_type', this.promoType);
      if (this.promoType === 'fixed') data.append('price', parseInt(this.price, 10) || '');
      else data.append('discount_percentage', parseInt(this.discountPercentage, 10) || '');
      data.append('category_icon', this.categoryIcon);
      data.append('color', this.color);
      if (this.imageFile) data.append('image', this.imageFile);
      else data.append('image_url', this.image);

      try {
        const response = await http.post(window.ServiGo.routes.promotions, data);
        this.reference = response.reference;
        this.balance = response.balance;
        if (window.ServiGo.user) window.ServiGo.user.balance = response.balance;
        this.reloadOnClose = true;
        this.step = 'success';
      } catch (error) {
        this.errorMessage = error.status === 403 || error.status === 401
          ? 'Para pautar debes iniciar sesión con la cuenta del negocio (proveedor).'
          : error.message;
        this.step = 'payment';
      }
    },

    close(afterSuccess = false) {
      this.$store.promo.close();
      if (afterSuccess && this.reloadOnClose) window.location.reload();
    },
  };
}
