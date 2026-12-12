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

    // El cliente paga la cotización con Wompi; al aprobarse se registra el trato en Laravel
    pay(msg) {
      this.isPaying = true;
      const confirm = async () => {
        try {
          const updated = await http.post(`/messages/${msg.id}/pay`);
          Object.assign(msg, updated);
        } catch (error) {
          this.errorMessage = error.message;
        } finally {
          this.isPaying = false;
        }
      };

      if (!window.WidgetCheckout) {
        confirm();
        return;
      }

      const checkout = new window.WidgetCheckout({
        currency: 'COP',
        amountInCents: msg.amount * 100,
        reference: `SG-${Date.now()}-${Math.floor(Math.random() * 1000)}`,
        publicKey: 'pub_test_Q5yDA9xoKdePzhSGeZaQS1C8sBTIpIQG',
        redirectUrl: '',
      });

      checkout.open((result) => {
        const transaction = result.transaction;
        if (transaction?.status === 'APPROVED') {
          confirm();
        } else {
          this.isPaying = false;
          alert('El pago no fue aprobado. Estado: ' + transaction?.status);
        }
      });
    },
  };
}
