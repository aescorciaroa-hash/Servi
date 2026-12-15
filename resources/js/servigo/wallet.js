// Recarga del saldo prepago.
// - Métodos de la pasarela (tarjeta, PSE, Nequi, Bancolombia, Daviplata, Efecty): abren el
//   checkout compartido de Comercity (payment-gateway.js), real o simulado según la llave de Wompi.
// - Transferencia Nequi / Daviplata: el formulario se envía con el comprobante para que el admin la apruebe.
export default function walletRecharge({ min }) {
  return {
    amount: 20000,
    method: 'card',
    transferWith: 'nequi',
    error: '',

    get isTransfer() {
      return this.method === 'transfer';
    },

    get buttonLabel() {
      return this.isTransfer ? 'Enviar comprobante' : `Pagar $${Number(this.amount || 0).toLocaleString('es-CO')}`;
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

      event.preventDefault();
      window.dispatchEvent(new CustomEvent('open-payment', {
        detail: {
          amount: this.amount,
          title: 'Recarga de saldo',
          method: this.method, // sin onPaid: al terminar se recarga la página
        },
      }));
    },
  };
}
