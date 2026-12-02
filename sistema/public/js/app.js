// Al enviar un formulario (guardar, registrar, anular, iniciar sesión...) el botón muestra
// un círculo girando y no se puede presionar otra vez, así no se registra nada dos veces.
// Los filtros (GET) y los formularios que se cancelan (confirm o validación) no se tocan.
document.addEventListener('submit', (e) => {
  const form = e.target;
  if (e.defaultPrevented || form.method.toLowerCase() !== 'post' || form.target === '_blank') return;

  // Si ya se estaba enviando, se ignora el segundo clic
  if (form.dataset.enviando) {
    e.preventDefault();
    return;
  }
  form.dataset.enviando = '1';

  const boton = e.submitter ?? form.querySelector('[type="submit"]');
  if (!boton) return;
  boton.dataset.textoOriginal = boton.innerHTML;
  boton.classList.add('is-cargando');
  boton.setAttribute('aria-disabled', 'true');
  boton.innerHTML = `<span class="spinner-border me-1" aria-hidden="true"></span>${boton.textContent.trim()}`;
});

// Al volver con el botón "Atrás" del navegador, los botones vuelven a la normalidad
window.addEventListener('pageshow', (e) => {
  if (!e.persisted) return;
  document.querySelectorAll('.is-cargando').forEach((boton) => {
    boton.innerHTML = boton.dataset.textoOriginal;
    boton.classList.remove('is-cargando');
    boton.removeAttribute('aria-disabled');
  });
  document.querySelectorAll('form[data-enviando]').forEach((form) => delete form.dataset.enviando);
});

document.addEventListener('DOMContentLoaded', () => {
  const body = document.body;
  const escritorio = window.matchMedia('(min-width: 992px)');
  const btnMenu = document.getElementById('btnMenu');
  const fondo = document.getElementById('sidebarBackdrop');
  const fechaHoy = document.getElementById('fechaHoy');

  document.querySelectorAll('[data-ver-clave]').forEach((boton) => {
    boton.addEventListener('click', () => {
      const input = document.getElementById(boton.dataset.verClave);
      const visible = input.type === 'text';
      input.type = visible ? 'password' : 'text';
      boton.innerHTML = `<i class="bi ${visible ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
    });
  });

  if (fechaHoy) {
    const fecha = new Date().toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    fechaHoy.textContent = fecha.charAt(0).toUpperCase() + fecha.slice(1);
  }

  if (!btnMenu) return;

  const cerrarMenu = () => body.classList.remove('sidebar-open');

  btnMenu.addEventListener('click', () => {
    body.classList.toggle(escritorio.matches ? 'sidebar-collapsed' : 'sidebar-open');
  });
  fondo?.addEventListener('click', cerrarMenu);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrarMenu(); });
  escritorio.addEventListener('change', cerrarMenu);
});
