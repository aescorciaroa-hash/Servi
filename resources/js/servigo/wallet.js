// Recarga del saldo prepago.
// - Con llave de producción: los métodos de la pasarela abren el widget real de Wompi (se verifica en el servidor).
// - Con llave de pruebas (sandbox): un checkout simulado recrea paso a paso cada método de pago.
//   Nunca pide ni envía datos de tarjetas o cuentas reales: solo el resultado de la simulación.
// - Transferencia Nequi / Daviplata: el formulario se envía con el comprobante para que el admin la apruebe.

const PSE_BANKS = [
  'Bancolombia', 'Banco de Bogotá', 'Davivienda', 'BBVA Colombia', 'Banco de Occidente', 'Banco Popular',
  'Banco AV Villas', 'Banco Caja Social', 'Scotiabank Colpatria', 'Banco Agrario', 'Itaú', 'Banco Falabella',
  'Banco Pichincha', 'Bancoomeva', 'Lulo Bank', 'Nu Colombia',
];

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export default function walletRecharge({ prefix, min, sandbox, simulateUrl }) {
  return {
    amount: 20000,
    method: 'card',
    transferWith: 'nequi',
    error: '',

    // Checkout simulado
    open: false,
    step: 'form', // form | auth | processing | result
    busy: false,
    reference: '',
    checkoutError: '',
    result: null,
    banks: PSE_BANKS,
    card: 'approved',
    installments: 1,
    personType: 'natural',
    bank: '',
    phone: '3991111111',
    otpSent: false,
    otp: '',
    otpCode: '',
    countdown: 0,
    timer: null,
    efectyCode: '',

    init() {
      if (sandbox) return; // en pruebas no se descarga el widget real
      if (window.WidgetCheckout || document.querySelector('script[data-wompi]')) return;
      const script = document.createElement('script');
      script.src = 'https://checkout.wompi.co/widget.js';
      script.async = true;
      script.dataset.wompi = '1';
      document.head.appendChild(script);
    },

    get isTransfer() {
      return this.method === 'transfer';
    },

    get money() {
      return `$${Number(this.amount || 0).toLocaleString('es-CO')}`;
    },

    get buttonLabel() {
      return this.isTransfer ? 'Enviar comprobante' : `Pagar ${this.money}`;
    },

    get methodLabel() {
      return {
        card: 'Tarjeta crédito / débito',
        pse: 'PSE · Débito bancario',
        nequi_push: 'Nequi',
        bancolombia: 'Botón Bancolombia',
        daviplata_otp: 'Daviplata',
        efecty: 'Efecty · Pago en efectivo',
      }[this.method];
    },

    submit(event) {
      this.error = '';
      if (!this.amount || this.amount < min) {
        event.preventDefault();
        this.error = `La recarga mínima es de $${min.toLocaleString('es-CO')}.`;
        return;
      }

      // Transferencia: el formulario se envía normal con el comprobante
      if (this.isTransfer) return;
      // Wompi ya aprobó: se envía el formulario con la transacción
      if (this.$refs.transaction.value) return;

      event.preventDefault();
      if (sandbox) {
        this.startCheckout();
        return;
      }
      this.openWompi();
    },

    // ---------- Pasarela real (producción) ----------
    openWompi() {
      if (!window.WidgetCheckout) {
        this.error = 'La pasarela de pagos Wompi no cargó. Revisa tu conexión e intenta de nuevo.';
        return;
      }

      const checkout = new window.WidgetCheckout({
        currency: 'COP',
        amountInCents: this.amount * 100,
        reference: `${prefix}${Date.now()}`,
        publicKey: window.ServiGo.wompiPublicKey,
        redirectUrl: '',
      });

      checkout.open((result) => {
        const transaction = result?.transaction;
        if (transaction?.status === 'APPROVED') {
          this.$refs.transaction.value = transaction.id;
          this.$refs.form.submit();
        } else if (transaction?.status === 'DECLINED') {
          this.error = 'La transacción fue rechazada por la entidad bancaria.';
        } else if (transaction) {
          this.error = `El pago no fue aprobado (estado: ${transaction.status}).`;
        }
      });
    },

    // ---------- Checkout simulado (sandbox) ----------
    startCheckout() {
      this.stopTimer();
      this.reference = `${prefix}${Date.now()}`;
      this.step = 'form';
      this.result = null;
      this.checkoutError = '';
      this.busy = false;
      this.card = 'approved';
      this.installments = 1;
      this.personType = 'natural';
      this.bank = '';
      this.phone = '3991111111';
      this.otpSent = false;
      this.otp = '';
      this.otpCode = '';
      this.efectyCode = String(Math.floor(10000000 + Math.random() * 89999999));
      this.open = true;
      document.body.classList.add('overflow-hidden');
    },

    closeCheckout() {
      if (this.step === 'processing') return;
      this.stopTimer();
      this.open = false;
      document.body.classList.remove('overflow-hidden');
      if (this.result) window.location.reload();
    },

    stopTimer() {
      if (this.timer) clearInterval(this.timer);
      this.timer = null;
    },

    // Paso 1 → paso 2 según el método
    continueCheckout() {
      this.checkoutError = '';
      switch (this.method) {
        case 'card':
          this.finish(this.card === 'approved' ? 'approved' : 'declined', this.card === 'approved' ? 'Visa •••• 4242' : 'Mastercard •••• 1111');
          break;
        case 'pse':
          if (!this.bank) {
            this.checkoutError = 'Selecciona tu banco.';
            return;
          }
          this.goTo('auth', 1500);
          break;
        case 'nequi_push':
          if (!['3991111111', '3992222222'].includes(this.phone)) {
            this.checkoutError = 'En modo de prueba usa 399 111 1111 (aprueba) o 399 222 2222 (rechaza).';
            return;
          }
          this.goTo('auth', 1200, () => this.startCountdown(90));
          break;
        case 'bancolombia':
          this.goTo('auth', 1500);
          break;
        case 'daviplata_otp':
          if (!this.otpSent) {
            this.otpCode = String(Math.floor(100000 + Math.random() * 899999));
            this.otpSent = true;
            this.startCountdown(120);
            return;
          }
          if (this.otp.trim() !== this.otpCode) {
            this.checkoutError = 'El código no es correcto. Revisa el SMS de prueba.';
            return;
          }
          this.finish('approved', 'Daviplata •••• 1111');
          break;
        case 'efecty':
          this.step = 'auth';
          break;
        default:
          break;
      }
    },

    async goTo(step, delay, after) {
      this.busy = true;
      await wait(delay);
      this.busy = false;
      this.step = step;
      if (after) after();
    },

    startCountdown(seconds) {
      this.stopTimer();
      this.countdown = seconds;
      this.timer = setInterval(() => {
        this.countdown -= 1;
        if (this.countdown <= 0) {
          this.stopTimer();
          if (this.method === 'nequi_push' && this.step === 'auth') this.finish('declined', 'Tiempo agotado');
        }
      }, 1000);
    },

    get countdownText() {
      const left = Math.max(this.countdown, 0);
      return `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
    },

    // Respuesta del usuario en el banco / app (en Nequi el número de prueba decide)
    authorize(accepted) {
      if (this.method === 'nequi_push') {
        const ok = accepted && this.phone === '3991111111';
        this.finish(ok ? 'approved' : 'declined', `Nequi •••• ${this.phone.slice(-4)}`);
        return;
      }
      const detail = { pse: this.bank, bancolombia: 'Cuenta Bancolombia', efecty: `Pago ${this.efectyCode}` }[this.method] || '';
      this.finish(accepted ? 'approved' : 'declined', detail);
    },

    async finish(outcome, detail) {
      this.stopTimer();
      this.step = 'processing';
      this.checkoutError = '';
      await wait(2200);

      try {
        const response = await fetch(simulateUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
          },
          body: JSON.stringify({ amount: this.amount, method: this.method, outcome, detail }),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
          const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
          throw new Error(first || data.message || 'No pudimos procesar el pago.');
        }
        this.result = { ...data, detail };
        this.step = 'result';
      } catch (e) {
        this.step = 'form';
        this.checkoutError = e.message;
      }
    },
  };
}
