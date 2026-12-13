// Chat flotante con el "Vendedor IA" de cada negocio: muestra el catálogo, responde
// preguntas frecuentes y cierra la compra dentro del chat (POST /orders con comprobante del pedido).
import { http, money, nowTime } from './http';

const PAYMENT_INFO = {
  nequi: { name: 'Nequi', number: '315 892 3456', type: 'Número Nequi', holder: 'Negocio Verificado Servi-Go' },
  daviplata: { name: 'Daviplata', number: '315 892 3456', type: 'Número Daviplata', holder: 'Negocio Verificado Servi-Go' },
  bancos: { name: 'Bancolombia', number: '982-748291-04', type: 'Cuenta Ahorros', holder: 'Servi-Go Pagos Digitales' },
  efectivo: { name: 'Efectivo', number: 'Pagas al recibir', type: 'Pago Contra Entrega', holder: 'Entrega en tu domicilio' },
};

const QUICK_CHIPS = [
  { label: '📂 Ver Categorías', query: '¿Qué categorías de productos tienen disponibles?' },
  { label: '🛍️ Ver Catálogo / Carta', query: 'Muéstrame el catálogo completo para ordenar.' },
  { label: '⭐ Más Vendido', query: '¿Qué es lo más vendido que me recomiendas comprar ya?' },
  { label: '🛵 Pedir Domicilio', query: '¿Cómo puedo pedir un domiciliario para que me lleven el pedido?' },
  { label: '⚡ Cerrar Compra de Carrito', query: 'Quiero cerrar la compra de los productos que tengo en mi carrito.' },
  { label: '💳 Medios de Pago', query: '¿Cuáles son los medios de pago que aceptan?' },
  { label: '👨‍💼 Hablar con Humano', query: 'Hola, deseo hablar con el comerciante humano.' },
];

const escapeHtml = (text) =>
  String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

let messageId = 0;
const nextId = () => Date.now() + ++messageId;

export default function chatBubble({ defaultChat, promotions, deliveryFee, distanceKm }) {
  const user = window.ServiGo.user;

  return {
    money,
    paymentInfo: PAYMENT_INFO,
    quickChips: QUICK_CHIPS,
    role: user?.role ?? 'guest',
    customerName: user?.name || 'Carlos Mendoza',
    customerPhone: user?.phone || '318 765 4321',
    customerAddress: user?.address || 'Carrera 4 # 5-20, Centro, Yaguará',
    deliveryFeeCalc: deliveryFee,
    distanceKm,
    promotions,

    isOpen: false,
    isDismissed: false,
    isCalling: false,
    isSubmitting: false,
    messages: [],
    newMessage: '',
    viewingImage: null,
    copiedAccount: false,
    activeDiscount: null,
    activeDiscountPromotionId: null,
    selectedProductCategory: 'Todas',

    get currentChat() {
      return this.$store.chat.activeChat || defaultChat;
    },
    get catalog() {
      return this.currentChat.products || [];
    },
    get productCategories() {
      return ['Todas', ...new Set(this.catalog.map((p) => p.category).filter(Boolean))];
    },
    get providerPromotions() {
      return this.promotions.filter((p) => p.providerId === String(this.currentChat.id));
    },
    get isBusinessOpen() {
      return this.currentChat.isOpen ?? true;
    },
    get businessNote() {
      return this.currentChat.availabilityNote || 'Atendiendo normalmente';
    },

    init() {
      this.resetConversation(false);
      this.$watch('$store.chat.version', () => this.resetConversation(true));
      this.$watch('messages', () => this.$nextTick(() => this.scrollToBottom()));
      this.$watch('isOpen', () => this.$nextTick(() => this.scrollToBottom()));
    },

    scrollToBottom() {
      const box = this.$refs.messages;
      if (box) box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
    },

    inStock(prod) {
      return prod.isAvailable !== false;
    },
    isMine(msg) {
      return (this.role === 'provider' && msg.sender === 'provider') || (this.role !== 'provider' && msg.sender === 'client');
    },

    // Texto con *negritas* y saltos de línea
    formatText(text) {
      if (!text) return '';
      return escapeHtml(text.replace(/\\n/g, '\n'))
        .replace(/\*([^*]+)\*/g, '<strong class="font-bold text-white">$1</strong>');
    },

    botMessage(text, extra = {}) {
      return { id: nextId(), text, sender: 'provider', isBot: true, time: nowTime(), ...extra };
    },

    // Mensajes iniciales según desde dónde se abrió el chat
    resetConversation(fromActiveChat) {
      const chat = this.$store.chat.activeChat;
      this.selectedProductCategory = 'Todas';
      this.activeDiscount = null;
      this.activeDiscountPromotionId = null;

      if (!chat || !fromActiveChat) {
        this.messages = [
          this.botMessage(`¡Hola! 👋 Te atiende el Asistente Inteligente de *${this.currentChat.name}*. ¿En qué producto o servicio te podemos colaborar hoy?`, {
            products: this.catalog.slice(0, 2),
            time: '10:00 AM',
          }),
        ];
        return;
      }

      this.isOpen = true;
      this.isDismissed = false;

      const catalog = chat.products || [];
      let initial = [];
      let appendPromo = false;

      if (chat.initialProductToSell) {
        const prod = chat.initialProductToSell;
        initial = [this.botMessage(`¡Hola! 👋 Te atiende el Asistente Vendedor IA de *${chat.name}*. Veo que estás consultando por *${prod.name}* ($${money(prod.price)} COP). ¡Puedo cerrar tu compra de inmediato aquí en el chat!`, { products: [prod] })];
      } else if (chat.openSalesBot) {
        initial = [this.botMessage(`¡Hola! 👋 Soy el Asistente de Ventas IA de *${chat.name}*. Estoy aquí 24/7 para tomar tus pedidos y cerrar tus compras al instante. ¿Qué deseas ordenar hoy?`, { products: catalog.slice(0, 3) })];
        appendPromo = true;
      } else if (chat.initialMessage || chat.prefilledMessage) {
        const text = chat.prefilledMessage || chat.initialMessage;
        initial = [
          this.botMessage(`¡Hola! 👋 Te atiende el Asistente Vendedor IA de *${chat.name}*. Recibí tu mensaje:`),
          { id: nextId(), text, sender: 'client', time: nowTime() },
        ];
        if (chat.prefilledMessage) setTimeout(() => this.botReply(text), 1000);
      } else {
        initial = [this.botMessage(`¡Hola! 👋 Te atiende el Asistente Vendedor IA de *${chat.name}*. ¿Deseas ver nuestro catálogo o cerrar una orden directa?`, { products: catalog.slice(0, 2) })];
        appendPromo = true;
      }

      if (appendPromo && this.providerPromotions.length > 0) {
        const list = this.providerPromotions.map((p) => `🎁 *${p.title}*: ${p.description}`).join('\n\n');
        initial.push(this.botMessage(`📢 *¡Tenemos promociones activas hoy!* \n\n${list}\n\n¿Te gustaría aprovechar alguna de estas ofertas?`));
      }

      this.messages = initial;
    },

    filterByCategory(cat) {
      this.selectedProductCategory = cat;
      const filtered = cat === 'Todas' ? this.catalog : this.catalog.filter((p) => p.category === cat);
      this.messages.push(this.botMessage(
        cat === 'Todas'
          ? `Mostrando todo el catálogo de *${this.currentChat.name}* (${filtered.length} productos):`
          : `Categoría *${cat}* (${filtered.length} productos disponibles):`,
        { products: filtered },
      ));
    },

    // Abre el formulario de cierre de compra dentro del chat
    initiateCheckout(productOrItems, isMultiple = false) {
      if (!this.isBusinessOpen) {
        this.messages.push(this.botMessage(`⚠️ Atención: En este momento *${this.currentChat.name}* se encuentra no disponible hoy (${this.businessNote}). No es posible cerrar pedidos por el día de hoy.`));
        return;
      }

      const items = isMultiple
        ? productOrItems.map((item) => ({ ...item }))
        : [{ ...productOrItems, quantity: 1 }];

      const subtotal = items.reduce((sum, item) => sum + item.price * (item.quantity || 1), 0);
      const discountAmount = this.activeDiscount ? subtotal * (this.activeDiscount / 100) : 0;

      this.messages.push(this.botMessage('¡Perfecto! Vamos a cerrar totalmente tu compra directamente aquí en el chat ⚡. Revisa los detalles de tu pedido, elige si deseas *domicilio o recoger en tienda*, y selecciona cómo deseas pagar:', {
        inChatCheckout: {
          items,
          subtotal,
          discountPercentage: this.activeDiscount,
          discountPromotionId: this.activeDiscountPromotionId,
          discountAmount,
          total: subtotal - discountAmount + this.deliveryFeeCalc,
          deliveryOption: 'delivery',
          deliveryFee: this.deliveryFeeCalc,
          selectedPayment: 'nequi',
          voucher: null,
          voucherFile: null,
        },
      }));
    },

    toggleDeliveryOption(msg, option) {
      const checkout = msg.inChatCheckout;
      checkout.deliveryOption = option;
      checkout.deliveryFee = option === 'delivery' ? this.deliveryFeeCalc : 0;
      checkout.total = checkout.subtotal - (checkout.discountAmount || 0) + checkout.deliveryFee;
    },

    checkoutVoucher(msg, event) {
      const file = event.target.files[0];
      if (file) {
        msg.inChatCheckout.voucherFile = file;
        msg.inChatCheckout.voucher = URL.createObjectURL(file);
      }
    },

    // Cierra la compra: el pedido y su comprobante se registran en Laravel
    async finalizePurchase(msg) {
      if (!this.$store.auth.isAuthenticated) {
        this.$store.auth.open();
        return;
      }

      const checkout = msg.inChatCheckout;
      if (checkout.selectedPayment !== 'efectivo' && !checkout.voucherFile) {
        this.messages.push(this.botMessage('📎 Adjunta la captura del comprobante de tu transferencia para que el negocio pueda verificar el pago.'));
        return;
      }
      const data = new FormData();
      data.append('source', 'chat');
      data.append('business_id', this.currentChat.id);
      data.append('delivery_mode', checkout.deliveryOption);
      data.append('payment_method', checkout.selectedPayment);
      data.append('address', this.customerAddress);
      // Solo se envía la promoción: Laravel calcula el descuento con el porcentaje guardado
      if (checkout.discountPromotionId) data.append('discount_promotion_id', checkout.discountPromotionId);
      if (checkout.voucherFile) data.append('voucher', checkout.voucherFile);
      checkout.items.forEach((item, index) => {
        if (item.promotionId) data.append(`items[${index}][promotion_id]`, item.promotionId);
        else data.append(`items[${index}][product_id]`, item.id);
        data.append(`items[${index}][quantity]`, item.quantity || 1);
      });

      this.isSubmitting = true;
      try {
        const { invoice } = await http.post(window.ServiGo.routes.orders, data);
        this.$store.cart.clear();

        msg.inChatCheckout = null;
        msg.isClosedOrder = true;
        msg.closedOrderData = invoice;

        setTimeout(() => {
          const paymentNote = invoice.paymentStatus === 'verifying'
            ? ' *' + this.currentChat.name + '* revisará tu comprobante de pago para confirmar el pedido.'
            : '';
          this.messages.push(this.botMessage(`🧾 *Pedido registrado con éxito.* Tu comprobante de pedido es el *No. ${invoice.orderId}*.${paymentNote} ¡Gracias por tu compra!`));
        }, 600);

        if (checkout.deliveryOption === 'delivery') {
          const address = invoice.customerAddress;
          setTimeout(() => {
            const text = checkout.selectedPayment === 'efectivo'
              ? `🛵 *Servi-Go Logistics:* Un repartidor ha aceptado tu servicio y llevará el pedido a *${address}*.\n\n⚠️ *Pago Contra Entrega:* Como elegiste pagar al recibir, por favor ten el pago listo. Si vas a transferir al recibir, deberás subir la captura de pantalla usando el ícono del clip 📎 en este chat, y el domiciliario escaneará tu código QR para confirmar la entrega exitosa.`
              : `🛵 *Servi-Go Logistics:* Tu pedido irá a *${address}*.\n\n🔎 *Pago por transferencia:* El negocio verificará tu comprobante. Una vez confirmado, el domiciliario solo te hará la entrega, sin cobros adicionales.`;
            this.messages.push({ ...this.botMessage(text), sender: 'system' });
          }, 1500);
        }
      } catch (error) {
        this.messages.push(this.botMessage(`⚠️ ${error.message}`));
      } finally {
        this.isSubmitting = false;
      }
    },

    // Añade el producto al carrito (sin obligar a pagar de inmediato)
    async addProduct(prod) {
      if (!this.isBusinessOpen) {
        this.messages.push(this.botMessage(`⚠️ En este momento *${this.currentChat.name}* no está recibiendo pedidos por hoy (${this.businessNote}).`));
        return;
      }
      if (!this.inStock(prod)) {
        this.messages.push(this.botMessage(`⚠️ Lo sentimos, el producto o plato *${prod.name}* se encuentra agotado por el día de hoy.`));
        return;
      }

      // Las promociones se cierran directamente en el chat
      if (prod.promotionId) {
        this.initiateCheckout(prod);
        return;
      }

      try {
        await this.$store.cart.add(prod.id);
      } catch (error) {
        this.messages.push(this.botMessage(`⚠️ ${error.message}`));
      }
    },

    copyAccount(text) {
      navigator.clipboard?.writeText(text);
      this.copiedAccount = true;
      setTimeout(() => (this.copiedAccount = false), 2000);
    },

    chatImageUpload(event) {
      const file = event.target.files[0];
      if (file) {
        this.messages.push({
          id: nextId(),
          isImage: true,
          imageUrl: URL.createObjectURL(file),
          caption: 'Evidencia / Baucher Adjunto 📄',
          sender: this.role === 'provider' ? 'provider' : 'client',
          time: nowTime(),
        });
      }
    },

    // Respuestas del asistente según lo que escriba el cliente
    botReply(userText) {
      const lower = userText.toLowerCase();
      const catalog = this.catalog;
      const name = this.currentChat.name;
      let reply = '';
      let products = null;

      // 1. Intención directa de cerrar la compra
      if (lower.includes('cerrar') || lower.includes('pagar') || lower.includes('comprar todo') || lower.includes('finalizar')) {
        if (this.$store.cart.items.length > 0) {
          this.initiateCheckout(this.$store.cart.items, true);
          return;
        } else if (catalog.length > 0) {
          this.initiateCheckout(catalog[0], false);
          return;
        }
      }

      if (lower.includes('categoria') || lower.includes('categoría') || lower.includes('secciones') || lower.includes('grupos') || lower.includes('tipos')) {
        const cats = this.productCategories.filter((c) => c !== 'Todas').join(', ');
        reply = `En *${name}* tenemos los productos organizados en las siguientes categorías: *${cats}*. Puedes pulsar las pestañas de categorías arriba para filtrar el menú o ver estos productos:`;
        products = catalog;
      } else if (['catalogo', 'carta', 'menu', 'productos', 'servicios', 'venden', 'que tienes', 'ofreces'].some((w) => lower.includes(w))) {
        reply = `¡Con gusto! Aquí tienes los productos destacados disponibles de *${name}*. Puedes añadirlos o *cerrar tu compra directamente aquí*:`;
        products = catalog;
      } else if (['mas vendido', 'recomend', 'popular', 'especialidad', 'estrella', 'mejor'].some((w) => lower.includes(w))) {
        reply = `Lo más solicitado y recomendado por nuestros clientes en *${name}* es:`;
        products = catalog.slice(0, 2);
      }

      // Promociones activas del negocio
      let promo = null;
      if (['promocion', 'promoción', 'oferta', 'descuento'].some((w) => lower.includes(w))) {
        promo = this.providerPromotions.find((p) => lower.includes(p.title.toLowerCase())) || this.providerPromotions[0];
      }

      if (promo) {
        if (promo.promoType === 'percentage') {
          reply = `¡Claro que sí! He activado el descuento de la promoción: *${promo.title}* (-${promo.discountPercentage}% OFF). Este descuento se aplicará automáticamente al total de tu orden cuando decidas pagar. ¿Qué te gustaría pedir del catálogo?`;
          this.activeDiscount = promo.discountPercentage;
          this.activeDiscountPromotionId = Number(String(promo.id).replace('promo-', ''));
          products = catalog.slice(0, 2);
        } else {
          reply = `¡Claro que sí! Aquí tienes nuestra promoción especial: *${promo.title}* por solo *$${promo.price ? money(promo.price) : 'Precio Especial'} COP*. ¿Deseas agregarla a tu orden?`;
          products = [{
            id: `promo_${promo.id}`,
            promotionId: Number(String(promo.id).replace('promo-', '')),
            name: `🏷️ PROMO: ${promo.title}`,
            price: promo.price || 0,
            unit: 'promoción',
            description: promo.description,
            image: promo.image || this.currentChat.image,
            category: 'Promociones Flash',
          }];
        }
      } else if (!reply) {
        const matched = catalog.find((p) => {
          const words = p.name.toLowerCase().split(' ');
          return words.some((w) => w.length > 3 && lower.includes(w)) || p.description?.toLowerCase().includes(lower);
        });

        if (matched) {
          reply = `¡Excelente elección! Tenemos disponible *${matched.name}* por *$${money(matched.price)} COP* (${matched.description}). ¿Deseas cerrarlo y pedirlo ya?`;
          products = [matched];
        } else if (lower.includes('horario') || lower.includes('hora') || lower.includes('abierto')) {
          reply = 'Nuestro horario de atención habitual es de Lunes a Domingo de 8:00 AM a 9:00 PM. ¡Y a través de este chatbot puedes comprar las 24 horas! 🕒';
        } else if (['domicilio', 'envio', 'entrega', 'domiciliario'].some((w) => lower.includes(w))) {
          reply = `¡Sí, ofrecemos servicio de *domicilio* a todo el municipio de Yaguará y veredas cercanas! 🛵\n\n🏪 *Recoger en Tienda:* Gratis — $0 COP\n🛵 *Domicilio:* +$${money(this.deliveryFeeCalc)} COP (${this.distanceKm} km aprox.)\n\nTiempo promedio de entrega: 20 a 35 min. Puedes elegir la opción al momento de *cerrar tu compra*. ¿Qué deseas pedir?`;
          products = catalog.slice(0, 2);
        } else if (['pago', 'metodo', 'nequi', 'daviplata'].some((w) => lower.includes(w))) {
          reply = 'Aceptamos Nequi, Daviplata, Bancolombia y Efectivo contra entrega. Puedes cerrar y pagar tu compra directamente en esta ventana de chat. 💳';
        } else if (['persona', 'asesor', 'humano', 'vendedor'].some((w) => lower.includes(w))) {
          reply = `¡Entendido! He notificado al comerciante encargado de *${name}*. En un momento se unirá a este chat para hablar directamente contigo. 👨‍💼`;
        } else {
          reply = `¡Hola! Como Asistente de Ventas IA de *${name}*, puedo tomar tu orden y cerrar tu compra de inmediato. ¿Qué producto te gustaría llevar hoy?`;
          products = catalog.slice(0, 2);
        }
      }

      setTimeout(() => this.messages.push(this.botMessage(reply, { products })), 600);
    },

    send() {
      if (!this.newMessage.trim()) return;
      const text = this.newMessage;
      this.messages.push({ id: nextId(), text, sender: this.role === 'provider' ? 'provider' : 'client', time: nowTime() });
      this.newMessage = '';

      if (this.role !== 'provider') this.botReply(text);
    },

    sendChip(chip) {
      this.messages.push({ id: nextId(), text: chip.query, sender: 'client', time: nowTime() });
      this.botReply(chip.query);
    },

    endCall() {
      this.isCalling = false;
      this.messages.push({ id: nextId(), isCallRecord: true, sender: this.role === 'provider' ? 'provider' : 'client', time: nowTime() });
    },

    closeChat() {
      this.isOpen = false;
      this.$store.chat.activeChat = null;
      this.isDismissed = true;
    },
  };
}
