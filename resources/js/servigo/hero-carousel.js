// Carrusel del hero del Home: cambia la fotografía cada 5 segundos.

export default function heroCarousel(total) {
  return {
    total,
    current: 0,
    timer: null,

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
        this.current = (this.current + 1) % this.total;
      }, 5000);
    },
    // Al elegir una diapositiva se reinicia el temporizador
    go(index) {
      this.current = index;
      this.start();
    },
  };
}
