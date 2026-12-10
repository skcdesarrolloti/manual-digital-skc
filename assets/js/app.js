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

  // Buscadores dentro de cada sección: menú lateral, tarjetas de la app y la guía abierta.
  const norm = (s) => String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const coincide = (texto, palabras) => palabras.every((w) => norm(texto).includes(w));
  const palabrasDe = (v) => norm(v.trim()).split(/\s+/).filter(Boolean);

  const filtroLat = $('[data-filtro-lateral]');
  if (filtroLat) {
    const grupos = $$('.lateral .grupo');
    const abiertos = grupos.map((g) => g.open);
    filtroLat.addEventListener('input', () => {
      const p = palabrasDe(filtroLat.value);
      let total = 0;
      grupos.forEach((g, i) => {
        const titulo = $('summary', g).textContent;
        let vis = 0;
        $$('li', g).forEach((li) => {
          const ok = !p.length || coincide(li.textContent + ' ' + titulo, p);
          li.hidden = !ok; if (ok) vis++;
        });
        g.hidden = vis === 0;
        g.open = p.length ? vis > 0 : abiertos[i];
        total += vis;
      });
      $('[data-filtro-lateral-nada]').hidden = total > 0;
    });
    filtroLat.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { const a = $$('.lateral li:not([hidden]) a')[0]; if (a) location.href = a.href; }
      if (e.key === 'Escape') { filtroLat.value = ''; filtroLat.dispatchEvent(new Event('input')); }
    });
  }

  const filtroTarj = $('[data-filtro-tarjetas]');
  if (filtroTarj) {
    const n = $('[data-filtro-tarjetas-n]');
    filtroTarj.addEventListener('input', () => {
      const p = palabrasDe(filtroTarj.value);
      let total = 0;
      $$('.indice').forEach((sec) => {
        const titulo = $('h2', sec).textContent;
        let vis = 0;
        $$('.tarjeta', sec).forEach((t) => { const ok = !p.length || coincide(t.textContent + ' ' + titulo, p); t.hidden = !ok; if (ok) vis++; });
        sec.hidden = vis === 0; total += vis;
      });
      n.textContent = p.length ? (total ? `${total} guía${total === 1 ? '' : 's'}` : 'Sin resultados') : '';
    });
  }

  // Buscar en la guía abierta: deja visibles solo las partes, gestiones, preguntas
  // y consejos que tienen el texto, las abre y subraya las palabras encontradas.
  const buscarGuia = $('[data-buscar-guia-input]');
  if (buscarGuia) {
    const n = $('[data-buscar-guia-n]');
    const items = $$('.guia .partes > li, .guia details.tarea, .guia details.faq, .guia .bloque--consejos li, .guia .bloque--avisos li');
    const estado = items.map((el) => (el.tagName === 'DETAILS' ? el.open : null));
    const limpiar = () => { $$('.guia mark.hl').forEach((m) => m.replaceWith(document.createTextNode(m.textContent))); $('.guia').normalize(); };
    const marcar = (el, palabras) => {
      const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, {
        acceptNode: (t) => (t.parentElement.closest('.material-symbols-outlined, .paso-img, .tarea__n') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT),
      });
      const nodos = []; while (walker.nextNode()) nodos.push(walker.currentNode);
      nodos.forEach((t) => {
        // norm() conserva la longitud de cada letra sin tilde, así que las posiciones coinciden
        const plano = norm(t.textContent);
        const rangos = [];
        palabras.forEach((w) => { let i = plano.indexOf(w); while (i !== -1) { rangos.push([i, i + w.length]); i = plano.indexOf(w, i + w.length); } });
        if (!rangos.length) return;
        rangos.sort((a, b) => a[0] - b[0]);
        const frag = document.createDocumentFragment(); let pos = 0;
        rangos.forEach(([a, b]) => {
          if (a < pos) return;
          frag.append(t.textContent.slice(pos, a));
          const mk = document.createElement('mark'); mk.className = 'hl'; mk.textContent = t.textContent.slice(a, b); frag.append(mk);
          pos = b;
        });
        frag.append(t.textContent.slice(pos)); t.replaceWith(frag);
      });
    };
    let timer;
    const aplicar = () => {
      limpiar();
      const palabras = palabrasDe(buscarGuia.value).filter((w) => w.length > 1);
      let total = 0;
      items.forEach((el, i) => {
        const ok = !palabras.length || coincide(el.textContent, palabras);
        el.hidden = !ok;
        if (el.tagName === 'DETAILS') el.open = palabras.length ? ok : estado[i];
        if (ok && palabras.length) { total++; marcar(el, palabras); }
      });
      $$('.guia .bloque').forEach((b) => {
        const hijos = $$('.partes > li, details.tarea, details.faq, ul > li', b);
        if (hijos.length) b.hidden = palabras.length > 0 && hijos.every((h) => h.hidden);
      });
      n.textContent = palabras.length ? (total ? `${total} resultado${total === 1 ? '' : 's'}` : 'Sin resultados en esta guía') : '';
      if (palabras.length && total) $('.guia mark.hl')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    };
    buscarGuia.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(aplicar, 200); });
    buscarGuia.addEventListener('keydown', (e) => { if (e.key === 'Escape') { buscarGuia.value = ''; aplicar(); } });
  }
})();
