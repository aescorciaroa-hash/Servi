// Modal para pautar una promoción destacada ($10.000 COP / 24 horas) con Wompi o Nequi.
import { http } from './http';

const DEFAULTS = {
  title: '¡Gran Oferta Especial!',
  description: 'Aprovecha este descuento exclusivo por tiempo limitado en Yaguará. ¡Haz tu pedido ahora!',
  promoType: 'fixed',
  price: '15000',
  discountPercentage: '20',
  categoryIcon: 'ShoppingBag',
  color: 'from-[#ff5500] via-[#ff6a00] to-[#e64700]',
  image: '/images/chopsuey_promo.jpg',
};

export default function promotionCheckout() {
  const user = window.ServiGo.user;

  return {
    providerName: user?.name || 'Mi Negocio',
    businessId: user?.businessId ?? null,
    ...DEFAULTS,
    imageFile: null,
    step: 'form',
    paymentMethod: 'wompi',
    voucherFile: null,
    copiedAccount: false,
    errorMessage: '',
    reference: '',
    reloadOnClose: false,
    isPendingReview: false,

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
    copyAccount(number) {
      navigator.clipboard?.writeText(number);
      this.copiedAccount = true;
      setTimeout(() => (this.copiedAccount = false), 2000);
    },

    // Guarda la pauta en Laravel (POST /promotions); solo el dueño de un negocio puede pautar
    async activate(payment) {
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
      data.append('payment_method', payment.method);
      data.append('payment_reference', payment.reference);
      if (payment.transactionId) data.append('transaction_id', payment.transactionId);
      if (this.voucherFile) data.append('voucher', this.voucherFile);

      try {
        const response = await http.post(window.ServiGo.routes.promotions, data);
        this.reference = response.reference;
        this.isPendingReview = response.status === 'pending';
        this.reloadOnClose = true;
        this.step = 'success';
      } catch (error) {
        this.errorMessage = error.status === 403 || error.status === 401
          ? 'Para pautar debes iniciar sesión con la cuenta del negocio (proveedor).'
          : error.message;
        this.step = 'payment';
      }
    },

    // Wompi: Laravel consulta la transacción en Wompi antes de activar la pauta
    payWithWompi() {
      this.errorMessage = '';

      if (!window.WidgetCheckout) {
        this.errorMessage = 'La pasarela de pagos Wompi no cargó. Revisa tu conexión e intenta de nuevo.';
        return;
      }

      const reference = `SG-PROMO-${Date.now()}-${Math.floor(Math.random() * 900 + 100)}`;
      const checkout = new window.WidgetCheckout({
        currency: 'COP',
        amountInCents: 10000 * 100,
        reference,
        publicKey: window.ServiGo.wompiPublicKey,
        redirectUrl: '',
      });

      checkout.open((result) => {
        const transaction = result?.transaction;
        if (transaction?.status === 'APPROVED') {
          this.activate({ method: 'wompi', reference: transaction.reference || reference, transactionId: transaction.id });
        } else if (transaction?.status === 'DECLINED') {
          this.errorMessage = 'La transacción fue rechazada por la entidad bancaria.';
        } else if (transaction) {
          this.errorMessage = `El pago no fue aprobado (estado: ${transaction.status}).`;
        }
      });
    },

    // Nequi / Daviplata: se envía el comprobante y la pauta queda pendiente de verificación
    payManually() {
      if (!this.voucherFile) {
        this.errorMessage = 'Adjunta la captura del comprobante de tu transferencia.';
        return;
      }
      this.activate({ method: 'nequi', reference: `MANUAL-NEQUI-${Date.now()}` });
    },

    close(afterSuccess = false) {
      this.$store.promo.close();
      if (afterSuccess && this.reloadOnClose) window.location.reload();
    },
  };
}
