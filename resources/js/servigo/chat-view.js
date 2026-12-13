// Chat cliente ↔ prestador de servicios: mensajes, cotizaciones y pago con Wompi.
import { http, money } from './http';

export default function chatView({ messages, businessId, businessName, clientId, isProvider }) {
  return {
    money,
    messages,
    isProvider,
    newMessage: '',
    showDealPanel: false,
    dealAmount: '',
    isPaying: false,
    errorMessage: '',

    init() {
      this.$watch('messages', () => this.$nextTick(() => {
        this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight;
      }));
    },

    isMine(msg) {
      return (this.isProvider && msg.sender === 'provider') || (!this.isProvider && msg.sender === 'client');
    },

    async post(payload) {
      this.errorMessage = '';
      if (!businessId) {
        this.errorMessage = 'Selecciona un servicio del directorio para iniciar el chat.';
        return null;
      }
      try {
        return await http.post('/messages', { business_id: businessId, client_id: clientId, ...payload });
      } catch (error) {
        this.errorMessage = error.message;
        return null;
      }
    },

    async send() {
      if (!this.newMessage.trim()) return;
      const content = this.newMessage;
      this.newMessage = '';
      const message = await this.post({ content });
      if (message) this.messages.push(message);
    },

    // El proveedor envía la cotización acordada
    async sendDeal() {
      const amount = parseInt(String(this.dealAmount).replace(/\D/g, ''), 10);
      if (Number.isNaN(amount) || amount <= 0) return;

      const message = await this.post({ amount });
      if (message) {
        this.messages.push(message);
        this.showDealPanel = false;
        this.dealAmount = '';
      }
    },

    // El cliente paga la cotización con Wompi. Laravel consulta la transacción en Wompi
    // y solo la marca pagada si está aprobada por el monto exacto.
    pay(msg) {
      if (!window.WidgetCheckout) {
        this.errorMessage = 'La pasarela de pagos Wompi no cargó. Revisa tu conexión e intenta de nuevo.';
        return;
      }

      this.isPaying = true;
      this.errorMessage = '';

      const checkout = new window.WidgetCheckout({
        currency: 'COP',
        amountInCents: Math.round(msg.amount * 100),
        reference: `${msg.paymentReference}${Date.now()}`,
        publicKey: window.ServiGo.wompiPublicKey,
        redirectUrl: '',
      });

      checkout.open(async (result) => {
        const transaction = result?.transaction;
        if (transaction?.status !== 'APPROVED') {
          this.isPaying = false;
          this.errorMessage = `El pago no fue aprobado (estado: ${transaction?.status || 'cancelado'}).`;
          return;
        }

        try {
          const updated = await http.post(`/messages/${msg.id}/pay`, { transaction_id: transaction.id });
          Object.assign(msg, updated);
        } catch (error) {
          this.errorMessage = error.message;
        } finally {
          this.isPaying = false;
        }
      });
    },
  };
}
