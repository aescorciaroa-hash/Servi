// Selector de horario: el negocio toca los días y elige la hora de abrir y cerrar.
// Arma el texto que se guarda en "schedule", ej: "Lunes a sábado, 7:00 am a 7:00 pm".
const DAYS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

const label = (minutes) => {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  const h12 = h % 12 === 0 ? 12 : h % 12;
  return `${h12}:${String(m).padStart(2, '0')} ${h < 12 ? 'am' : 'pm'}`;
};

// Horas cada 30 minutos, de 12:00 am a 11:30 pm
const TIMES = Array.from({ length: 48 }, (_, i) => ({ value: i * 30, label: label(i * 30) }));

const daysText = (days) => {
  const sorted = [...days].sort((a, b) => a - b);
  if (sorted.length === 7) return 'Todos los días';
  if (sorted.length === 1) return DAYS[sorted[0]];
  const consecutive = sorted.every((d, i) => i === 0 || d === sorted[i - 1] + 1);
  if (consecutive) return `${DAYS[sorted[0]]} a ${DAYS[sorted.at(-1)].toLowerCase()}`;
  const names = sorted.map((d, i) => (i === 0 ? DAYS[d] : DAYS[d].toLowerCase()));
  return `${names.slice(0, -1).join(', ')} y ${names.at(-1)}`;
};

// Lee un horario que este mismo selector guardó antes (para editarlo)
const parse = (text) => {
  const result = { days: [0, 1, 2, 3, 4, 5], open: 7 * 60, close: 19 * 60, allDay: false };
  if (!text) return result;
  const lower = text.toLowerCase();
  const names = DAYS.map((d) => d.toLowerCase());
  const [daysPart, timesPart = ''] = lower.split(', ').length > 1 && /\d/.test(lower)
    ? [lower.slice(0, lower.search(/,\s*(\d|abierto)/)), lower.slice(lower.search(/,\s*(\d|abierto)/) + 1)]
    : [lower, ''];

  if (daysPart.includes('todos los días')) result.days = [0, 1, 2, 3, 4, 5, 6];
  else {
    const range = daysPart.match(/^(\S+) a (\S+)$/);
    if (range && names.includes(range[1]) && names.includes(range[2])) {
      const from = names.indexOf(range[1]);
      const to = names.indexOf(range[2]);
      result.days = Array.from({ length: to - from + 1 }, (_, i) => from + i);
    } else {
      const found = names.map((n, i) => (daysPart.includes(n) ? i : -1)).filter((i) => i >= 0);
      if (found.length) result.days = found;
    }
  }

  if (timesPart.includes('24 horas')) result.allDay = true;
  const times = [...timesPart.matchAll(/(\d{1,2}):(\d{2})\s*(am|pm)/g)].map(([, h, m, p]) => ((+h % 12) + (p === 'pm' ? 12 : 0)) * 60 + +m);
  if (times.length === 2) [result.open, result.close] = times;
  return result;
};

export default function schedulePicker(initial = '') {
  return {
    dayNames: DAYS,
    times: TIMES,
    ...parse(initial),

    toggleDay(index) {
      if (this.days.includes(index)) {
        if (this.days.length > 1) this.days = this.days.filter((d) => d !== index);
      } else {
        this.days = [...this.days, index];
      }
    },

    preset(kind) {
      this.days = { semana: [0, 1, 2, 3, 4], sabado: [0, 1, 2, 3, 4, 5], todos: [0, 1, 2, 3, 4, 5, 6] }[kind];
    },

    get text() {
      const hours = this.allDay ? 'abierto 24 horas' : `${label(+this.open)} a ${label(+this.close)}`;
      return `${daysText(this.days)}, ${hours}`;
    },
  };
}
