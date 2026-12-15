// Pasarela de pagos de Comercity (un solo checkout para recargas, destacados y pautas).
//
// Se abre desde cualquier página con:
//   window.dispatchEvent(new CustomEvent('open-payment', { detail: {
//     amount, title, allowBalance, method, onPaid(info) { ... } } }))
// o con un formulario que tenga data-pay="monto" (y data-pay-title).
//
// - "Mi saldo": si alcanza, se llama onPaid({ via: 'balance' }) y quien abrió cobra del saldo.
// - Métodos de la pasarela: el pago entra como recarga y luego se llama onPaid({ via: 'gateway' }),
//   así el cobro final sale del saldo (toda la contabilidad en un solo lugar).
//   · Llave sandbox de Wompi: el flujo completo se recrea aquí (no hay cobro real).
//     Los datos de tarjeta, documento o claves NUNCA se envían ni se guardan: al servidor solo
//     llega el método, la marca y los últimos 4 dígitos.
//   · Llave de producción: se abre el widget real de Wompi y el servidor verifica la transacción.

const PSE_BANKS = [
  'Bancolombia', 'Banco de Bogotá', 'Davivienda', 'BBVA Colombia', 'Banco de Occidente', 'Banco Popular',
  'Banco AV Villas', 'Banco Caja Social', 'Scotiabank Colpatria', 'Banco Agrario', 'Itaú', 'Banco Falabella',
  'Banco Pichincha', 'Bancoomeva', 'Banco Cooperativo Coopcentral', 'Banco GNB Sudameris', 'Banco W',
  'Confiar Cooperativa', 'Lulo Bank', 'Nu Colombia', 'Nequi', 'Daviplata', 'RappiPay', 'Movii',
];

const BANK_COLORS = {
  Bancolombia: ['#fdda24', '#111111'],
  'Banco de Bogotá': ['#002d72', '#ffffff'],
  Davivienda: ['#ed1c24', '#ffffff'],
  'BBVA Colombia': ['#004481', '#ffffff'],
  'Banco de Occidente': ['#0055a5', '#ffffff'],
  'Banco Popular': ['#00843d', '#ffffff'],
  'Banco AV Villas': ['#004b8d', '#ffffff'],
  'Banco Caja Social': ['#0033a0', '#ffffff'],
  'Scotiabank Colpatria': ['#ec111a', '#ffffff'],
  'Banco Agrario': ['#006837', '#ffffff'],
  Itaú: ['#ec7000', '#ffffff'],
  Nequi: ['#200a4f', '#ffffff'],
  Daviplata: ['#ed1c24', '#ffffff'],
  'Nu Colombia': ['#820ad1', '#ffffff'],
  'Lulo Bank': ['#0d0d0d', '#c8ff00'],
};

export const METHOD_LABELS = {
  balance: 'Saldo Comercity',
  card: 'Tarjeta de crédito o débito',
  pse: 'PSE',
  nequi_push: 'Nequi',
  bancolombia: 'Botón Bancolombia',
  daviplata_otp: 'Daviplata',
  efecty: 'Efecty',
};

const DECLINE_REASONS = {
  card: 'Tu banco no autorizó la transacción. Verifica tus datos o intenta con otra tarjeta.',
  pse: 'El pago fue cancelado en el portal de tu banco.',
  nequi_push: 'El pago fue rechazado desde la app Nequi.',
  bancolombia: 'El pago fue cancelado en la Sucursal Virtual Bancolombia.',
  daviplata_otp: 'No fue posible completar el pago con Daviplata.',
};

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const digits = (value) => String(value || '').replace(/\D/g, '');
const randomCode = (length) => Array.from({ length }, () => Math.floor(Math.random() * 10)).join('');

function cardBrand(number) {
  const n = digits(number);
  if (/^4/.test(n)) return 'visa';
  if (/^(5[1-5]|2[2-7])/.test(n)) return 'mastercard';
  if (/^3[47]/.test(n)) return 'amex';
  if (/^3(0[0-5]|[68])/.test(n)) return 'diners';
  return '';
}

function luhn(number) {
  const n = digits(number);
  if (n.length < 13 || n.length > 19) return false;
  let sum = 0;
  let double = false;
  for (let i = n.length - 1; i >= 0; i -= 1) {
    let d = Number(n[i]);
    if (double) {
      d *= 2;
      if (d > 9) d -= 9;
    }
    sum += d;
    double = !double;
  }
  return sum % 10 === 0;
}

// El script de Wompi solo se descarga cuando alguien va a pagar con la pasarela real
function loadWompiWidget() {
  if (window.WidgetCheckout) return Promise.resolve();
  return new Promise((resolve) => {
    let script = document.querySelector('script[data-wompi]');
    if (!script) {
      script = document.createElement('script');
      script.src = 'https://checkout.wompi.co/widget.js';
      script.async = true;
      script.dataset.wompi = '1';
      document.head.appendChild(script);
    }
    script.addEventListener('load', () => resolve(), { once: true });
    script.addEventListener('error', () => resolve(), { once: true });
    setTimeout(resolve, 8000);
  });
}

async function postJson(url, body) {
  const response = await fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
    },
    body: JSON.stringify(body),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
    throw new Error(first || data.message || 'No pudimos procesar el pago. Intenta de nuevo.');
  }
  return data;
}

const emptyForm = () => ({
  number: '',
  holder: '',
  expiry: '',
  cvc: '',
  installments: 1,
  personType: 'natural',
  bank: '',
  docType: 'CC',
  docNumber: '',
  email: '',
  phone: '',
  code: '',
});

export default function paymentGateway({ sandbox, simulateUrl, rechargeUrl, prefix }) {
  return {
    sandbox,
    open: false,
    // choose | card | pse | nequi_push | bancolombia | daviplata_otp | efecty | redirect | bank | secure | nequi_wait | processing | result
    step: 'choose',
    title: '',
    amount: 0,
    allowBalance: false,
    allowCash: true,
    onPaid: null,
    method: 'card',
    reference: '',
    error: '',
    result: null,
    paidNotified: false,
    banks: PSE_BANKS,
    labels: METHOD_LABELS,
    form: emptyForm(),
    sentCode: '',
    countdown: 0,
    timer: null,
    toast: { show: false, app: '', title: '', body: '', code: '', actions: false },
    toastTimer: null,
    processingText: 'Procesando tu pago…',

    // Formularios con data-pay="monto": antes de enviarse abren el checkout (saldo u otro método)
    init() {
      // Cada paso nuevo empieza desde arriba del panel
      this.$watch('step', () => {
        if (this.$refs.panel) this.$refs.panel.scrollTop = 0;
      });

      document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.pay || form.dataset.paid) return;
        event.preventDefault();
        this.start({
          amount: Number(form.dataset.pay),
          title: form.dataset.payTitle || 'Pago en Comercity',
          allowBalance: true,
          onPaid: () => {
            form.dataset.paid = '1';
            form.submit();
          },
        });
      }, true);
    },

    get user() {
      return window.ServiGo?.user || {};
    },

    get balance() {
      return Number(this.user.balance ?? 0);
    },

    get money() {
      return this.format(this.amount);
    },

    get methodLabel() {
      return METHOD_LABELS[this.method] || '';
    },

    get brand() {
      return cardBrand(this.form.number);
    },

    get last4() {
      return digits(this.form.number).slice(-4);
    },

    get bankName() {
      return this.method === 'bancolombia' ? 'Bancolombia' : this.form.bank;
    },

    get bankColors() {
      return BANK_COLORS[this.bankName] || ['#0b4f9c', '#ffffff'];
    },

    get countdownText() {
      const left = Math.max(this.countdown, 0);
      return `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
    },

    get installmentValue() {
      return this.format(Math.ceil(this.amount / Math.max(1, Number(this.form.installments))));
    },

    format(value) {
      return `$${Number(value || 0).toLocaleString('es-CO')}`;
    },

    mask(phone) {
      const d = digits(phone);
      return d.length >= 4 ? `*** *** ${d.slice(-4)}` : '';
    },

    // ---------- Apertura y navegación ----------
    start(detail = {}) {
      this.stopTimer();
      this.hideToast();
      this.title = detail.title || 'Pago en Comercity';
      this.amount = Number(detail.amount || 0);
      this.allowBalance = !!detail.allowBalance;
      // Efecty queda pendiente hasta pagar en el punto: solo sirve para recargar saldo
      this.allowCash = !detail.onPaid;
      this.onPaid = typeof detail.onPaid === 'function' ? detail.onPaid : null;
      this.reference = `${prefix}${Date.now()}`;
      this.result = null;
      this.paidNotified = false;
      this.error = '';
      this.form = emptyForm();
      this.sentCode = '';
      this.step = 'choose';

      if (detail.method) {
        this.pick(detail.method);
        if (!this.sandbox && detail.method !== 'balance') return; // abre directo el widget de Wompi
      }
      this.open = true;
      document.body.classList.add('overflow-hidden');
    },

    pick(method) {
      this.method = method;
      this.error = '';

      if (method === 'balance') {
        if (this.balance < this.amount) {
          this.error = `Tu saldo (${this.format(this.balance)}) no alcanza para este pago.`;
          return;
        }
        this.payWithBalance();
        return;
      }

      if (!this.sandbox) {
        this.openWompi();
        return;
      }

      this.form = emptyForm();
      this.form.email = this.user.email || '';
      this.form.phone = digits(this.user.phone || '').slice(-10);
      this.sentCode = '';
      this.step = method;
    },

    back() {
      this.stopTimer();
      this.hideToast();
      this.error = '';
      this.sentCode = '';
      this.step = 'choose';
    },

    close() {
      if (this.step === 'processing' || this.step === 'redirect') return;
      this.stopTimer();
      this.hideToast();
      this.open = false;
      document.body.classList.remove('overflow-hidden');
      this.form = emptyForm(); // no se guarda nada de lo escrito
      this.sentCode = '';
      if (this.result?.status === 'APPROVED') this.notifyPaid('gateway');
      else if (this.result?.status === 'PENDING') window.location.reload();
    },

    notifyPaid(via) {
      if (this.paidNotified) return;
      this.paidNotified = true;
      if (this.onPaid) this.onPaid({ via, result: this.result });
      else window.location.reload();
    },

    async payWithBalance() {
      this.processingText = 'Pagando con tu saldo…';
      this.step = 'processing';
      await wait(900);
      this.open = false;
      document.body.classList.remove('overflow-hidden');
      this.notifyPaid('balance');
    },

    stopTimer() {
      if (this.timer) clearInterval(this.timer);
      this.timer = null;
    },

    startCountdown(seconds, onEnd) {
      this.stopTimer();
      this.countdown = seconds;
      this.timer = setInterval(() => {
        this.countdown -= 1;
        if (this.countdown <= 0) {
          this.stopTimer();
          if (onEnd) onEnd();
        }
      }, 1000);
    },

    // Notificación tipo celular (SMS o app) en la parte de arriba de la pantalla
    showToast(toast, ms = 15000) {
      clearTimeout(this.toastTimer);
      this.toast = { actions: false, code: '', ...toast, show: true };
      if (ms) this.toastTimer = setTimeout(() => this.hideToast(), ms);
    },

    hideToast() {
      clearTimeout(this.toastTimer);
      this.toast.show = false;
    },

    sendCode(body) {
      this.sentCode = randomCode(6);
      this.form.code = '';
      const code = this.sentCode;
      setTimeout(() => {
        if (this.sentCode !== code || !this.open) return;
        this.showToast({ app: 'Mensajes', title: '891 230', body: body.replace('{code}', code), code });
      }, 1400);
    },

    // ---------- Tarjeta ----------
    formatCardNumber() {
      const d = digits(this.form.number).slice(0, cardBrand(this.form.number) === 'amex' ? 15 : 16);
      this.form.number = cardBrand(d) === 'amex'
        ? [d.slice(0, 4), d.slice(4, 10), d.slice(10)].filter(Boolean).join(' ')
        : d.replace(/(\d{4})(?=\d)/g, '$1 ');
    },

    formatExpiry() {
      const d = digits(this.form.expiry).slice(0, 4);
      this.form.expiry = d.length > 2 ? `${d.slice(0, 2)}/${d.slice(2)}` : d;
    },

    submitCard() {
      const [mm, yy] = this.form.expiry.split('/').map(Number);
      const now = new Date();
      const expired = !mm || !yy || mm < 1 || mm > 12
        || 2000 + yy < now.getFullYear() || (2000 + yy === now.getFullYear() && mm < now.getMonth() + 1);

      if (!luhn(this.form.number) || !this.brand) return this.fail('El número de tarjeta no es válido.');
      if (this.form.holder.trim().length < 5) return this.fail('Escribe el nombre como aparece en la tarjeta.');
      if (expired) return this.fail('La fecha de vencimiento no es válida.');
      if (digits(this.form.cvc).length !== (this.brand === 'amex' ? 4 : 3)) return this.fail('El código de seguridad no es válido.');

      this.error = '';
      // Verificación 3D Secure del banco emisor
      this.goStep('secure', 'Conectando con tu banco…', 1600, () => {
        this.startCountdown(180, () => this.declineWith('El tiempo para verificar el pago se agotó.'));
        this.sendCode(`Tu codigo de verificacion para la compra por ${this.money} en COMERCITY es {code}. No lo compartas con nadie.`);
      });
      return null;
    },

    confirmSecure() {
      if (digits(this.form.code) !== this.sentCode) return this.fail('El código no es correcto. Revisa el mensaje que te enviamos.');
      const brand = { visa: 'Visa', mastercard: 'Mastercard', amex: 'Amex', diners: 'Diners' }[this.brand];
      // Tarjeta reservada para ver un rechazo (la misma del sandbox de Wompi)
      const outcome = digits(this.form.number) === '4111111111111111' ? 'declined' : 'approved';
      this.complete(outcome, `${brand} •••• ${this.last4}`);
      return null;
    },

    // ---------- PSE y Botón Bancolombia ----------
    submitPse() {
      if (!this.form.bank) return this.fail('Selecciona tu banco.');
      if (digits(this.form.docNumber).length < 5) return this.fail('Escribe tu número de documento.');
      if (!/^\S+@\S+\.\S+$/.test(this.form.email)) return this.fail('Escribe un correo válido.');
      this.error = '';
      this.goStep('bank', `Te estamos llevando a ${this.form.bank}…`, 2200, () => {
        this.startCountdown(300, () => this.declineWith('La sesión en el banco expiró.'));
        this.sendCode(`${this.form.bank}: tu clave dinamica para autorizar el pago PSE por ${this.money} a COMERCITY es {code}`);
      }, true);
      return null;
    },

    submitBancolombia() {
      this.error = '';
      this.goStep('bank', 'Te estamos llevando a la Sucursal Virtual Bancolombia…', 2000, () => {
        this.startCountdown(300, () => this.declineWith('La sesión en el banco expiró.'));
        this.sendCode(`Bancolombia: tu clave dinamica para pagar ${this.money} a COMERCITY es {code}.`);
      }, true);
    },

    confirmBank(accepted) {
      if (!accepted) {
        this.declineWith(DECLINE_REASONS[this.method]);
        return null;
      }
      if (digits(this.form.code) !== this.sentCode) return this.fail('La clave dinámica no es correcta.');
      this.complete('approved', this.method === 'pse' ? this.form.bank : 'Cuenta Bancolombia');
      return null;
    },

    // ---------- Nequi ----------
    submitNequi() {
      if (!/^3\d{9}$/.test(digits(this.form.phone))) return this.fail('Escribe tu número de celular Nequi (10 dígitos).');
      this.error = '';
      this.goStep('nequi_wait', 'Enviando la solicitud a Nequi…', 1500, () => {
        this.startCountdown(120, () => this.declineWith('La solicitud de pago en Nequi venció.'));
        setTimeout(() => {
          if (this.step !== 'nequi_wait') return;
          this.showToast({ app: 'Nequi', title: 'Nequi', body: `COMERCITY te está cobrando ${this.money}. ¿Aceptas el pago?`, actions: true }, 0);
        }, 2500);
      });
      return null;
    },

    nequiAnswer(accepted) {
      this.hideToast();
      if (!accepted) {
        this.declineWith(DECLINE_REASONS.nequi_push);
        return;
      }
      this.complete('approved', `Nequi ${this.mask(this.form.phone)}`);
    },

    // ---------- Daviplata ----------
    submitDaviplata() {
      if (!/^3\d{9}$/.test(digits(this.form.phone))) return this.fail('Escribe tu número de celular Daviplata (10 dígitos).');
      if (digits(this.form.docNumber).length < 5) return this.fail('Escribe tu número de documento.');
      this.error = '';
      if (!this.sentCode) {
        this.startCountdown(120, () => {
          this.sentCode = '';
        });
        this.sendCode(`DaviPlata: tu codigo para pagar ${this.money} en COMERCITY es {code}. Si no fuiste tu, ignora este mensaje.`);
        return null;
      }
      if (digits(this.form.code) !== this.sentCode) return this.fail('El código no es correcto. Revisa el mensaje que te enviamos.');
      this.complete('approved', `Daviplata ${this.mask(this.form.phone)}`);
      return null;
    },

    // ---------- Efecty ----------
    submitEfecty() {
      this.error = '';
      this.complete('pending', `Código ${randomCode(8)}`);
    },

    // ---------- Común ----------
    fail(message) {
      this.error = message;
      return null;
    },

    async goStep(step, text, delay, after, redirect = false) {
      this.processingText = text;
      this.step = redirect ? 'redirect' : 'processing';
      await wait(delay);
      this.step = step;
      this.sentCode = '';
      this.form.code = '';
      if (after) after();
    },

    declineWith(reason) {
      this.complete('declined', '', reason);
    },

    async complete(outcome, detail, reason) {
      this.stopTimer();
      this.hideToast();
      this.processingText = outcome === 'pending' ? 'Generando tu código de pago…' : 'Procesando tu pago…';
      this.step = 'processing';
      this.error = '';
      await wait(2200);

      try {
        const data = await postJson(simulateUrl, { amount: this.amount, method: this.method, outcome, detail, concept: this.title });
        if (data.status === 'APPROVED' && window.ServiGo.user) window.ServiGo.user.balance = data.balance;
        const installments = this.form.installments;
        this.form = { ...emptyForm(), installments }; // se borra lo escrito
        this.sentCode = '';
        this.result = { ...data, detail, reason: reason || DECLINE_REASONS[this.method] };
        this.step = 'result';
      } catch (e) {
        this.step = this.method;
        this.error = e.message;
      }
    },

    retry() {
      this.result = null;
      this.reference = `${prefix}${Date.now()}`;
      this.form = emptyForm();
      this.sentCode = '';
      this.step = 'choose';
    },

    // ---------- Pasarela real (producción) ----------
    async openWompi() {
      this.open = false;
      document.body.classList.remove('overflow-hidden');
      await loadWompiWidget();
      if (!window.WidgetCheckout) {
        window.alert('No pudimos abrir la pasarela de pagos. Revisa tu conexión e intenta de nuevo.');
        return;
      }

      const checkout = new window.WidgetCheckout({
        currency: 'COP',
        amountInCents: this.amount * 100,
        reference: this.reference,
        publicKey: window.ServiGo.wompiPublicKey,
        redirectUrl: '',
      });

      checkout.open(async (result) => {
        const transaction = result?.transaction;
        if (transaction?.status !== 'APPROVED') {
          if (transaction) window.alert(`El pago no fue aprobado (estado: ${transaction.status}).`);
          return;
        }
        try {
          const data = await postJson(rechargeUrl, {
            amount: this.amount, payment_method: 'wompi', transaction_id: transaction.id, concept: this.title,
          });
          if (window.ServiGo.user) window.ServiGo.user.balance = data.balance;
          this.result = { status: 'APPROVED', ...data };
          this.notifyPaid('gateway');
        } catch (e) {
          window.alert(e.message);
        }
      });
    },
  };
}
