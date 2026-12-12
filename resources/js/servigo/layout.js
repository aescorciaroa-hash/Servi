// Componentes del layout: header, selector de ubicación, modal de login, carrito y factura.
import { toPng } from 'html-to-image';
import { jsPDF } from 'jspdf';
import QRCode from 'qrcode';
import { http, money } from './http';

const app = () => window.ServiGo;

export function siteHeader() {
  return {
    showLocationSelector: false,
    showUserMenu: false,
    mobileMenuOpen: false,
    showFilterDropdown: false,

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

export function authModal({ email, isLogin }) {
  return {
    isLogin,
    email,
    password: 'password',

    init() {
      if (this.$store.auth.modalTab === 'register') this.isLogin = false;
    },

    fillDemo(demoEmail) {
      this.isLogin = true;
      this.email = demoEmail;
      this.password = 'password';
    },
  };
}

const PAYMENT_METHODS = [
  { id: 'nequi', name: 'Nequi', bg: 'bg-[#190445]', text: 'text-white', border: 'border-[#400B96]', accountType: 'Número Nequi', accountNumber: '315 892 3456', holder: 'Negocio Verificado Servi-Go' },
  { id: 'daviplata', name: 'Daviplata', bg: 'bg-[#E70012]/15', text: 'text-[#E70012]', border: 'border-[#E70012]/40', accountType: 'Número Daviplata', accountNumber: '315 892 3456', holder: 'Negocio Verificado Servi-Go' },
  { id: 'bancos', name: 'Bancos / PSE', bg: 'bg-blue-500/15', text: 'text-blue-400', border: 'border-blue-500/40', accountType: 'Bancolombia Ahorros', accountNumber: '982-748291-04', holder: 'Servi-Go Pagos Digitales' },
  { id: 'efectivo', name: 'Efectivo Contra Entrega', bg: 'bg-green-500/15', text: 'text-green-400', border: 'border-green-500/40', accountType: 'Pago Físico', accountNumber: 'Pagas al recibir', holder: 'Entrega directa en tu domicilio' },
];

export function cartDrawer({ deliveryFee, distanceKm }) {
  const user = app().user;

  return {
    money,
    paymentMethods: PAYMENT_METHODS,
    step: 'cart',
    selectedPayment: 'nequi',
    voucherFile: null,
    voucherPreview: null,
    copied: false,
    deliveryMode: 'delivery',
    deliveryFeeCalc: deliveryFee,
    distanceKm,
    deliveryAddress: user?.address || 'Carrera 4 # 5-20, Centro, Yaguará',
    isCustomAddress: false,
    customerName: user?.name || 'Carlos Mendoza',
    customerPhone: user?.phone || '318 765 4321',
    confirmedOrder: null,
    isSubmitting: false,
    errorMessage: '',

    get deliveryFee() {
      return this.deliveryMode === 'delivery' ? this.deliveryFeeCalc : 0;
    },
    get total() {
      return this.$store.cart.subtotal + this.deliveryFee;
    },
    get currentPayment() {
      return PAYMENT_METHODS.find((p) => p.id === this.selectedPayment) || PAYMENT_METHODS[0];
    },

    // Para pagar hay que iniciar sesión
    proceed() {
      if (this.$store.auth.isAuthenticated) {
        this.step = 'checkout';
      } else {
        this.$store.auth.open();
      }
    },
    onVoucher(event) {
      const file = event.target.files[0];
      if (file) {
        this.voucherFile = file;
        this.voucherPreview = URL.createObjectURL(file);
      }
    },
    copyAccount(text) {
      navigator.clipboard?.writeText(text);
      this.copied = true;
      setTimeout(() => (this.copied = false), 2000);
    },

    // POST /orders: crea el pedido en Laravel y recibe la factura electrónica
    async pay() {
      if (this.$store.cart.items.length === 0 || this.isSubmitting) return;
      this.isSubmitting = true;
      this.errorMessage = '';

      const data = new FormData();
      data.append('source', 'cart');
      data.append('delivery_mode', this.deliveryMode);
      data.append('payment_method', this.selectedPayment);
      data.append('address', this.deliveryAddress);
      if (this.voucherFile) data.append('voucher', this.voucherFile);

      try {
        const response = await http.post(app().routes.orders, data);
        this.confirmedOrder = response.invoice;
        this.$store.cart.clear();
        this.step = 'success';
      } catch (error) {
        this.errorMessage = error.message;
      } finally {
        this.isSubmitting = false;
      }
    },
    openChatWithSeller() {
      if (this.confirmedOrder?.provider) {
        this.$store.chat.open({
          ...this.confirmedOrder.provider,
          initialMessage: `¡Hola! Acabo de pagar directamente por el carrito el pedido #${this.confirmedOrder.orderId} ($${money(this.confirmedOrder.total)} COP). ¿Podrían confirmarme el tiempo estimado de entrega?`,
        });
        this.close();
      }
    },
    close() {
      this.$store.cart.isOpen = false;
      if (this.step === 'success') {
        this.step = 'cart';
        this.voucherFile = null;
        this.voucherPreview = null;
        this.confirmedOrder = null;
      }
    },
  };
}

export function facturaCard(factura) {
  return {
    money,
    f: factura,
    copiedCufe: false,
    isDownloading: false,

    init() {
      QRCode.toCanvas(this.$refs.qr, this.f.cufe, { width: 80, margin: 0, errorCorrectionLevel: 'L' });
    },
    copyCufe() {
      navigator.clipboard?.writeText(this.f.cufe);
      this.copiedCufe = true;
      setTimeout(() => (this.copiedCufe = false), 2000);
    },
    async downloadPdf() {
      this.isDownloading = true;
      try {
        const dataUrl = await toPng(this.$refs.factura, { quality: 1.0, backgroundColor: '#fdfdfd', pixelRatio: 2 });
        const img = new Image();
        img.src = dataUrl;
        await new Promise((resolve) => (img.onload = resolve));

        const pdf = new jsPDF({
          orientation: img.width > img.height ? 'landscape' : 'portrait',
          unit: 'px',
          format: [img.width, img.height],
        });
        pdf.addImage(dataUrl, 'PNG', 0, 0, img.width, img.height);
        pdf.save(`Factura_${this.f.orderId}.pdf`);
      } catch (error) {
        alert(`Hubo un error al descargar el PDF: ${error.message || 'Error desconocido'}`);
      } finally {
        this.isDownloading = false;
      }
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
