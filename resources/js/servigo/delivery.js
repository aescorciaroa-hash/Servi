// Panel del domiciliario: recoge pedidos, confirma entregas y escanea el QR del comprobante del pedido.
import { Html5QrcodeScanner } from 'html5-qrcode';
import { http, money } from './http';

export default function deliveryPanel({ deliveries }) {
  return {
    money,
    deliveries,
    activeTab: 'active',
    isOnline: true,
    showWallet: false,
    showScanner: false,
    scanner: null,
    scanningDelivery: null,

    get activeDeliveries() {
      return this.deliveries.filter((d) => d.deliveryStatus !== 'delivered');
    },
    get pastDeliveries() {
      return this.deliveries.filter((d) => d.deliveryStatus === 'delivered');
    },

    wazeUrl(address) {
      return `https://waze.com/ul?q=${encodeURIComponent(`${address} Yaguará`)}&navigate=yes`;
    },

    // PATCH /delivery/orders/{id}: el pedido queda asignado a este domiciliario
    async updateStatus(delivery, status) {
      const previous = delivery.deliveryStatus;
      delivery.deliveryStatus = status;
      try {
        Object.assign(delivery, await http.patch(`/delivery/orders/${delivery.id}`, { status }));
      } catch (error) {
        delivery.deliveryStatus = previous;
        alert(error.message);
      }
    },

    async markAsDelivered(delivery) {
      await this.updateStatus(delivery, 'delivered');
      if (delivery.deliveryStatus === 'delivered') {
        setTimeout(() => alert(`✅ ¡Entrega y Pago Confirmados para el pedido ${delivery.id}! Has sumado $3,000 a tus ganancias.`), 500);
      }
    },

    openScanner(delivery) {
      this.scanningDelivery = delivery;
      this.showScanner = true;

      this.$nextTick(() => {
        this.scanner = new Html5QrcodeScanner('reader', { qrbox: { width: 250, height: 250 }, fps: 10, aspectRatio: 1.0 });
        this.scanner.render(
          (decodedText) => {
            this.closeScanner();
            this.handleScan(decodedText);
          },
          () => {},
        );
      });
    },

    closeScanner() {
      this.showScanner = false;
      this.scanner?.clear().catch(() => {});
      this.scanner = null;
    },

    // El QR del comprobante es la URL del panel con ?orderId=; se confirma la entrega de ese pedido
    handleScan(text) {
      let orderId = null;
      try {
        orderId = new URL(text).searchParams.get('orderId');
      } catch (e) {
        orderId = null;
      }

      const delivery = this.deliveries.find((d) => d.id === orderId) || this.scanningDelivery;
      if (delivery) {
        this.markAsDelivered(delivery);
      } else {
        alert('Código QR inválido para confirmación de entrega.');
      }
    },
  };
}
