// Manual Digital SKC: menú móvil, buscador, visor de imágenes y filtros de novedades.
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // Menú lateral en celular
  $$('[data-toggle-sidebar]').forEach((b) => b.addEventListener('click', () => document.body.classList.toggle('menu-abierto')));
  // Centra la guía activa dentro del menú sin mover la página (scrollIntoView
  // también desplazaba la ventana y anulaba los enlaces a una sección).
  const lateral = $('.lateral'), activo = $('.lateral a.activo');
  if (lateral && activo) lateral.scrollTop = activo.offsetTop - lateral.clientHeight / 2;

  // Menú de la sesión: se cierra al hacer clic fuera
  const usuario = $('.usuario');
  if (usuario) document.addEventListener('click', (e) => { if (!usuario.contains(e.target)) usuario.open = false; });

  // Buscador del encabezado con sugerencias
  const form = $('[data-search-form]');
  const input = $('[data-search-input]');
  const box = $('[data-search-results]');
  if (form && input && box) {
    let timer, ctrl, sel = -1;
    const close = () => { box.hidden = true; sel = -1; };
    const render = (items, q) => {
      if (!items.length) {
        box.innerHTML = `<div class="nada">Sin resultados para «${esc(q)}».</div>`;
      } else {
        box.innerHTML = items.map((r) => `<a href="${esc(r.url)}"><span class="material-symbols-outlined">${esc(r.icono)}</span><span><strong>${esc(r.titulo)}</strong><small>${esc(r.app)}${r.tarea ? ' · ' + (r.pregunta ? 'Pregunta: ' : '') + esc(r.tarea) : ''}</small></span></a>`).join('')
          + `<a class="todo" href="index.php?p=buscar&q=${encodeURIComponent(q)}">Ver todos los resultados</a>`;
      }
      box.hidden = false;
    };
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) return close();
      timer = setTimeout(async () => {
        ctrl?.abort();
        ctrl = new AbortController();
        try {
          const res = await fetch('buscar.php?q=' + encodeURIComponent(q), { signal: ctrl.signal });
          if (res.status === 401) { location.reload(); return; } // la sesión venció: vuelve al login
          render(await res.json(), q);
        } catch (e) { if (e.name !== 'AbortError') close(); }
      }, 160);
    });
    input.addEventListener('keydown', (e) => {
      const links = $$('a', box);
      if (box.hidden || !links.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        sel = (sel + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        links.forEach((a, i) => a.classList.toggle('sel', i === sel));
      } else if (e.key === 'Enter' && sel >= 0) {
        e.preventDefault();
        location.href = links[sel].href;
      } else if (e.key === 'Escape') { close(); input.blur(); }
    });
    document.addEventListener('click', (e) => { if (!form.contains(e.target)) close(); });
    document.addEventListener('keydown', (e) => {
      if (e.key === '/' && !/INPUT|TEXTAREA/.test(document.activeElement.tagName)) { e.preventDefault(); input.focus(); }
    });
  }

  // Visor de capturas
  const lb = $('[data-lightbox]');
  if (lb) {
    const img = $('img', lb), pie = $('.visor__pie', lb);
    const cerrar = () => { lb.hidden = true; document.body.style.overflow = ''; };
    $$('[data-zoom]').forEach((b) => b.addEventListener('click', () => {
      img.src = b.dataset.zoom; img.alt = b.dataset.caption || ''; pie.textContent = b.dataset.caption || '';
      lb.hidden = false; document.body.style.overflow = 'hidden'; $('[data-lightbox-close]', lb).focus();
    }));
    lb.addEventListener('click', (e) => { if (e.target === lb || e.target === img || e.target.closest('[data-lightbox-close]')) cerrar(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !lb.hidden) cerrar(); });
  }

  // Abrir / cerrar todas las gestiones e imprimir
  $('[data-expand-all]')?.addEventListener('click', () => $$('details.tarea').forEach((d) => (d.open = true)));
  $('[data-collapse-all]')?.addEventListener('click', () => $$('details.tarea').forEach((d) => (d.open = false)));
  $('[data-print]')?.addEventListener('click', () => { $$('details.tarea, details.faq').forEach((d) => (d.open = true)); window.print(); });
  // Navegación dentro de la guía: el destino queda debajo del encabezado y del
  // índice fijos, se abre si es una gestión o pregunta y se resalta un momento.
  const toc = $('.toc');
  const ajustarMargen = () => {
    const top = $('.top')?.offsetHeight || 0;
    const alto = top + (toc && getComputedStyle(toc).display !== 'none' ? toc.offsetHeight : 0);
    document.documentElement.style.setProperty('--top-h', top + 'px');
    document.documentElement.style.scrollPaddingTop = alto + 16 + 'px';
  };
  ajustarMargen();
  window.addEventListener('resize', ajustarMargen);

  const irA = (id, suave = true) => {
    const el = id && document.getElementById(id);
    if (!el) return;
    if (el.tagName === 'DETAILS') el.open = true;
    if (toc) $$('details[open]', toc).forEach((d) => (d.open = false));
    el.scrollIntoView({ behavior: suave ? 'smooth' : 'auto', block: 'start' });
    el.classList.remove('resaltado'); void el.offsetWidth; el.classList.add('resaltado');
  };
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a || a.getAttribute('href').length < 2 || a.classList.contains('saltar')) return;
    const id = decodeURIComponent(a.getAttribute('href').slice(1));
    if (!document.getElementById(id)) return;
    e.preventDefault();
    history.pushState(null, '', '#' + id);
    irA(id);
  });
  // Atrás/adelante o un resultado del buscador que apunta a esta misma guía
  const alCambiarHash = () => {
    if (box) { box.hidden = true; input?.blur(); }
    if (location.hash) setTimeout(() => irA(decodeURIComponent(location.hash.slice(1))), 30);
  };
  window.addEventListener('hashchange', alCambiarHash);
  window.addEventListener('popstate', alCambiarHash);
  if (location.hash) {
    // Al llegar desde el buscador: ir de inmediato y corregir cuando terminen de
    // cargar las capturas (cambian la altura de la página).
    const id = decodeURIComponent(location.hash.slice(1));
    irA(id, false);
    window.addEventListener('load', () => irA(id, false), { once: true });
  }

  // Índice: marca la sección que se está leyendo y cierra «Ir a una gestión» al hacer clic fuera
  if (toc) {
    const enlaces = $$(':scope > a', toc);
    const secciones = enlaces.map((a) => document.getElementById(a.getAttribute('href').slice(1))).filter(Boolean);
    const marcar = () => {
      const limite = (parseFloat(document.documentElement.style.scrollPaddingTop) || 140) + 8;
      let actual = null;
      secciones.forEach((s) => { if (s.getBoundingClientRect().top <= limite) actual = s; });
      enlaces.forEach((a) => {
        const on = actual !== null && a.getAttribute('href') === '#' + actual.id;
        // En celular el índice es una fila deslizable: mantener visible la sección actual
        if (on && !a.classList.contains('activo') && toc.scrollWidth > toc.clientWidth) toc.scrollLeft = a.offsetLeft - 16;
        a.classList.toggle('activo', on);
      });
    };
    window.addEventListener('scroll', marcar, { passive: true });
    marcar();
    document.addEventListener('click', (e) => $$('details[open]', toc).forEach((d) => { if (!d.contains(e.target)) d.open = false; }));
  }

  // Botón para volver arriba
  const arriba = $('[data-arriba]');
  if (arriba) {
    const ver = () => (arriba.hidden = window.scrollY < 900);
    window.addEventListener('scroll', ver, { passive: true }); ver();
    arriba.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }

  // Filtros de novedades (tipo y texto) sin recargar
  const filtros = $('[data-filtros]');
  if (filtros) {
    let tipo = '';
    const q = $('[data-cambio-q]');
    const norm = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    const aplicar = () => {
      const t = norm(q.value.trim());
      let visibles = 0;
      $$('.linea .cambio').forEach((li) => {
        const ok = (!tipo || li.dataset.tipo === tipo) && (!t || norm(li.textContent).includes(t));
        li.hidden = !ok; if (ok) visibles++;
      });
      $$('[data-dia]').forEach((d) => (d.hidden = !$$('.cambio', d).some((li) => !li.hidden)));
      $$('[data-mes]').forEach((m) => (m.hidden = !$$('[data-dia]', m).some((d) => !d.hidden)));
      $('[data-sin-cambios]').hidden = visibles > 0;
    };
    $$('[data-tipo-filtro]').forEach((b) => b.addEventListener('click', () => {
      tipo = b.dataset.tipoFiltro;
      $$('[data-tipo-filtro]').forEach((x) => x.classList.toggle('activa', x === b));
      aplicar();
    }));
    q.addEventListener('input', aplicar);
  }
})();
