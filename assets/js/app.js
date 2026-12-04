// Manual Digital SKC: menú móvil, buscador, visor de imágenes y filtros de novedades.
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // Menú lateral en celular
  $$('[data-toggle-sidebar]').forEach((b) => b.addEventListener('click', () => document.body.classList.toggle('menu-abierto')));
  const activo = $('.lateral a.activo');
  if (activo) activo.scrollIntoView({ block: 'center' });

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
        box.innerHTML = items.map((r) => `<a href="${esc(r.url)}"><span class="material-symbols-outlined">${esc(r.icono)}</span><span><strong>${esc(r.titulo)}</strong><small>${esc(r.app)}${r.tarea ? ' · ' + esc(r.tarea) : ''}</small></span></a>`).join('')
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
  // Un enlace a #paso-N abre esa gestión
  const abrirHash = () => { const d = location.hash && document.getElementById(location.hash.slice(1)); if (d?.tagName === 'DETAILS') d.open = true; };
  window.addEventListener('hashchange', abrirHash); abrirHash();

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
