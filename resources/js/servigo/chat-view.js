// Chat cliente ↔ negocio: solo mensajes. Los acuerdos y pagos se hacen directamente con el negocio.
import { http } from './http';

export default function chatView({ messages, businessId, clientId, isProvider }) {
  return {
    messages,
    isProvider,
    newMessage: '',
    errorMessage: '',

    init() {
      this.$watch('messages', () => this.$nextTick(() => {
        this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight;
      }));
    },

    isMine(msg) {
      return (this.isProvider && msg.sender === 'provider') || (!this.isProvider && msg.sender === 'client');
    },

    async send() {
      if (!this.newMessage.trim()) return;
      this.errorMessage = '';
      if (!businessId) {
        this.errorMessage = 'Selecciona un negocio del directorio para iniciar el chat.';
        return;
      }

      const content = this.newMessage;
      this.newMessage = '';
      try {
        const message = await http.post('/messages', { business_id: businessId, client_id: clientId, content });
        this.messages.push(message);
      } catch (error) {
        this.errorMessage = error.message;
      }
    },
  };
}
