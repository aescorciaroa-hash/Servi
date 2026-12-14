// Carrusel del hero del Home: cambia la fotografía cada 5 segundos.

export default function heroCarousel(total) {
  return {
    total,
    current: 0,
    timer: null,
    // Fotos ya pedidas: la actual y la siguiente (las demás no se descargan aún)
    ready: [0, 1],

    init() {
      this.start();
    },
    destroy() {
      clearInterval(this.timer);
    },

    start() {
      if (this.total < 2) return;
      clearInterval(this.timer);
      this.timer = setInterval(() => {
        this.show((this.current + 1) % this.total);
      }, 5000);
    },
    // Al elegir una diapositiva se reinicia el temporizador
    go(index) {
      this.show(index);
      this.start();
    },
    show(index) {
      const next = (index + 1) % this.total;
      this.ready = [...new Set([...this.ready, index, next])];
      this.current = index;
    },
  };
}
