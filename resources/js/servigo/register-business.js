// Formulario de registro de negocio en 3 pasos (se envía como formulario normal a Laravel).
export default function registerBusiness({ step }) {
  return {
    currentStep: step,
    submitting: false,
    uploaded: {},
    payments: { nequi: true, daviplata: true, bancos: true, efectivo: true },

    // Antes de avanzar valida los campos obligatorios del paso actual
    goTo(target) {
      if (target > this.currentStep) {
        const current = this.$root.querySelectorAll('[x-show="currentStep === ' + this.currentStep + '"] [required]');
        for (const input of current) {
          if (!input.reportValidity()) return;
        }
      }
      this.currentStep = target;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    onFile(docId, event) {
      const file = event.target.files[0];
      if (file) {
        this.uploaded[docId] = {
          name: file.name,
          size: (file.size / (1024 * 1024)).toFixed(2) + ' MB',
        };
      }
    },
  };
}
