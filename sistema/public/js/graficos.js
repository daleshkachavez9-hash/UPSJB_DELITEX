// Estilo común de los gráficos de DELITEX (dashboard y reportes).
// Se carga después de chart.umd.min.js

// Colores de DELITEX (los mismos de custom.css)
const colores = {
  tinta: '#2B3A52',
  pizarra: '#526681',
  azul: '#9BBDE0',
  azulFuerte: '#3F6690',
  lavanda: '#B6A3DB',
  lavandaFuerte: '#5A4682',
  salvia: '#93C9AE',
  amarillo: '#EDCF6F',
  rosa: '#E6A9B6',
  rosaFuerte: '#8F3A4D',
  rejilla: '#EEE8DF',
};

// Montos en soles: S/ 1,250.00
const soles = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });

// Montos cortos para los ejes: S/ 800, S/ 1.5 mil
const solesCorto = (valor) => valor >= 1000 ? `S/ ${+(valor / 1000).toFixed(1)} mil` : `S/ ${valor}`;

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.font.size = 12;
Chart.defaults.color = colores.pizarra;
Chart.defaults.maintainAspectRatio = false;
Chart.defaults.plugins.legend.display = false;
Object.assign(Chart.defaults.plugins.tooltip, {
  backgroundColor: colores.tinta,
  padding: 10,
  cornerRadius: 10,
  boxPadding: 4,
  usePointStyle: true,
});
Chart.defaults.plugins.tooltip.titleFont = { weight: '700' };

// Eje de valores: empieza en 0, sin borde y con rejilla suave
const ejeValores = (extra = {}) => ({
  beginAtZero: true,
  border: { display: false },
  grid: { color: colores.rejilla },
  ticks: { precision: 0, ...extra },
});

// Eje de nombres (días, prendas, etapas): sin rejilla
const ejeEtiquetas = { border: { display: false }, grid: { display: false } };
