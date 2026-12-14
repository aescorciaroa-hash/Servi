// Recarga del saldo prepago: Wompi (se verifica en el servidor) o Nequi/Daviplata con comprobante.
export default function walletRecharge({ prefix, min }) {
  return {
    amount: 20000,
    method: 'wompi',
    error: '',

    // El script de Wompi solo se descarga en la página de recargas (no en todo el sitio)
    init() {
      if (window.WidgetCheckout || document.querySelector('script[data-wompi]')) return;
      const script = document.createElement('script');
      script.src = 'https://checkout.wompi.co/widget.js';
      script.async = true;
      script.dataset.wompi = '1';
      document.head.appendChild(script);
    },

    submit(event) {
      this.error = '';
      if (!this.amount || this.amount < min) {
        event.preventDefault();
        this.error = `La recarga mínima es de $${min.toLocaleString('es-CO')}.`;
        return;
      }

      // Nequi / Daviplata: el formulario se envía normal con el comprobante
      if (this.method !== 'wompi' || this.$refs.transaction.value) return;

      event.preventDefault();
      if (!window.WidgetCheckout) {
        this.error = 'La pasarela de pagos Wompi no cargó. Revisa tu conexión e intenta de nuevo.';
        return;
      }

      const reference = `${prefix}${Date.now()}`;
      const checkout = new window.WidgetCheckout({
        currency: 'COP',
        amountInCents: this.amount * 100,
        reference,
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
  };
}
