// Asistente flotante. En el perfil de un negocio responde preguntas frecuentes (horario,
// ubicación, catálogo, promociones, medios de pago) y lleva al cliente al contacto directo:
// WhatsApp, llamada o cómo llegar. Comercity no vende: cada contacto se mide para el negocio.
import { money, nowTime } from './http';
import { trackContact } from './contact';

const PAYMENT_LABELS = { nequi: 'Nequi', daviplata: 'Daviplata', bancos: 'Transferencia bancaria', efectivo: 'Efectivo' };

const BUSINESS_CHIPS = [
  { label: '🕒 Horario', intent: 'schedule' },
  { label: '📍 Ubicación', intent: 'location' },
  { label: '📋 Catálogo', intent: 'catalog' },
  { label: '🔥 Promociones', intent: 'promos' },
  { label: '💳 Medios de pago', intent: 'payments' },
  { label: '💬 Hablar con el negocio', intent: 'contact' },
];

const GENERAL_CHIPS = [
  { label: '🔎 Buscar negocios', intent: 'directory' },
  { label: '🌴 Guía turística', intent: 'tourism' },
  { label: '🏷️ Clasificados', intent: 'classifieds' },
  { label: '💼 Empleos', intent: 'jobs' },
  { label: '📣 Anunciar mi negocio', intent: 'advertise' },
];

const INTENT_WORDS = {
  schedule: ['horario', 'hora', 'abren', 'abierto', 'cierran', 'atienden'],
  location: ['donde', 'dónde', 'ubicación', 'ubicacion', 'dirección', 'direccion', 'llegar', 'queda'],
  catalog: ['catálogo', 'catalogo', 'menú', 'menu', 'carta', 'productos', 'precio', 'venden', 'tienen'],
  promos: ['promo', 'oferta', 'descuento'],
  payments: ['pago', 'pagar', 'nequi', 'daviplata', 'efectivo', 'tarjeta', 'transferencia'],
  contact: ['whatsapp', 'llamar', 'hablar', 'pedido', 'pedir', 'comprar', 'reservar', 'domicilio'],
};

const escapeHtml = (text) =>
  String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

let messageId = 0;
const nextId = () => Date.now() + ++messageId;

export default function chatBubble({ promotions, links }) {
  const user = window.ServiGo.user;

  return {
    money,
    role: user?.role ?? 'guest',
    promotions,
    links,
    isOpen: false,
    messages: [],
    newMessage: '',

    get business() {
      return this.$store.chat.activeChat;
    },
    get chips() {
      return this.business ? BUSINESS_CHIPS : GENERAL_CHIPS;
    },
    get catalog() {
      return this.business?.products || [];
    },
    get providerPromotions() {
      return this.promotions.filter((p) => p.providerId === String(this.business?.id));
    },

    init() {
      this.reset();
      this.$watch('$store.chat.version', () => {
        this.reset();
        this.isOpen = true;
      });
      this.$watch('messages', () => this.$nextTick(() => this.scrollToBottom()));
    },

    scrollToBottom() {
      const box = this.$refs.messages;
      if (box) box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
    },

    formatText(text) {
      return escapeHtml(text || '').replace(/\*([^*]+)\*/g, '<strong class="font-bold text-white">$1</strong>');
    },

    bot(text, extra = {}) {
      this.messages.push({ id: nextId(), text, sender: 'bot', time: nowTime(), ...extra });
    },

    reset() {
      this.messages = [];
      const business = this.business;
      if (!business) {
        this.bot('¡Hola! 👋 Soy el asistente de *Comercity*. Te ayudo a encontrar negocios, servicios, planes turísticos, clasificados y empleos en Yaguará.');
        return;
      }
      if (business.prefilledMessage) {
        this.messages.push({ id: nextId(), text: business.prefilledMessage, sender: 'user', time: nowTime() });
        this.answer('promos');
        return;
      }
      if (business.product) {
        this.bot(`Te cuento sobre *${business.product.name}* de ${business.name}:`, { products: [business.product] });
        this.bot('Para pedirlo o preguntar disponibilidad, escríbele directo al negocio:', { contact: true });
        return;
      }
      this.bot(`¡Hola! 👋 Soy el asistente de *${business.name}* en Comercity. Pregúntame por el horario, la ubicación, el catálogo o las promociones.`);
    },

    // Mensaje de WhatsApp ya escrito
    whatsappLink(text) {
      const base = this.business?.whatsappUrl;
      if (!base) return null;
      return `${base}?text=${encodeURIComponent(text || `¡Hola ${this.business.name}! Te encontré en Comercity.`)}`;
    },

    contact(type) {
      trackContact(this.business?.id, type);
    },

    detectIntent(text) {
      const lower = text.toLowerCase();
      return Object.keys(INTENT_WORDS).find((intent) => INTENT_WORDS[intent].some((word) => lower.includes(word))) || null;
    },

    answer(intent) {
      const b = this.business;

      if (!b) {
        const general = {
          directory: ['Usa el buscador de arriba o mira el directorio de la portada. Los negocios *destacados* salen primero.', this.links.directory],
          tourism: ['En la guía turística están los hoteles, la comida típica y los eventos del pueblo. Puedes reservar por WhatsApp.', this.links.tourism],
          classifieds: ['En clasificados puedes comprar, vender o arrendar entre vecinos. Publicar es gratis.', this.links.classifieds],
          jobs: ['Mira las vacantes de los negocios de la región y postúlate directo por WhatsApp.', this.links.jobs],
          advertise: ['Destaca tu negocio desde $3.000 al día, sin mensualidades. Mira todos los planes:', this.links.advertise],
        }[intent];
        if (general) this.bot(general[0], { link: general[1] });
        else this.bot('Puedo ayudarte con estas opciones 👇');
        return;
      }

      switch (intent) {
        case 'schedule':
          this.bot(`🕒 *Horario:* ${b.schedule || 'Consulta el horario directamente con el negocio.'}\nHoy: ${b.isOpen ? '*Abierto*' : '*Cerrado*'} — ${b.availabilityNote}`);
          break;
        case 'location':
          this.bot(`📍 *${b.name}* queda en ${b.address || b.location || 'Yaguará'}.`, { directions: true });
          break;
        case 'catalog':
          if (this.catalog.length) {
            this.bot('📋 Este es su catálogo (precios de referencia; confirma con el negocio):', { products: this.catalog.slice(0, 6) });
          } else {
            this.bot('Este negocio aún no publica su catálogo. Pregúntale directamente:', { contact: true });
          }
          break;
        case 'promos':
          if (this.providerPromotions.length) {
            this.bot('🔥 Promociones vigentes:', { promos: this.providerPromotions });
            this.bot('Para aprovecharla, escríbele al negocio mencionando la promoción:', { contact: true });
          } else {
            this.bot('Por ahora no tiene promociones activas.');
          }
          break;
        case 'payments': {
          const methods = (b.paymentMethods || []).map((m) => PAYMENT_LABELS[m] || m);
          this.bot(methods.length
            ? `💳 Este negocio recibe: *${methods.join(', ')}*. El pago lo acuerdas directamente con ellos.`
            : 'Pregúntale al negocio qué medios de pago recibe.');
          break;
        }
        case 'contact':
          this.bot('Habla directo con el negocio 👇 (Comercity no cobra comisiones ni intermedia el pago).', { contact: true });
          break;
        default:
          this.bot('No tengo esa respuesta, pero el negocio sí. Escríbele directo:', { contact: true });
      }
    },

    sendChip(chip) {
      this.messages.push({ id: nextId(), text: chip.label, sender: 'user', time: nowTime() });
      this.answer(chip.intent);
    },

    send() {
      const text = this.newMessage.trim();
      if (!text) return;
      this.messages.push({ id: nextId(), text, sender: 'user', time: nowTime() });
      this.newMessage = '';
      this.answer(this.detectIntent(text));
    },
  };
}
