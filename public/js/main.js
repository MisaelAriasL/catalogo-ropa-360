/*
 * main.js — navegación, filtros, animaciones, carrito y página de producto.
 * Lee los datos que manda el servidor (window.TIENDA, window.DATOS, window.MODELOS, window.CATEGORIAS)
 * y las direcciones del sitio (window.RUTAS).
 *
 * Cambios respecto del catálogo estático (prompt-de-paginas-creados/catalogo-ropa): solo las
 * direcciones (RUTAS), las categorías desde la base y el botón "✎ Editar" (p.editar, que el
 * servidor manda únicamente con la sesión de la tienda iniciada). La lógica es la misma.
 */
(function () {
  'use strict';

  const TIENDA = window.TIENDA || { marca: 'MARCA', moneda: 'Bs', whatsapp: '' };
  const DATOS = Array.isArray(window.DATOS) ? window.DATOS : [];
  // Direcciones: en el servidor llegan en window.RUTAS; sin él, funciona como la versión estática.
  const RUTAS = Object.assign({ archivos: 'assets/', inicio: 'index.html', prenda: 'producto.html?slug=' }, window.RUTAS || {});
  const menosMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const gsap = window.gsap;
  const ST = window.ScrollTrigger;
  const animar = !!gsap && !menosMovimiento;
  if (gsap && ST) gsap.registerPlugin(ST);

  const MODELOS = Array.isArray(window.MODELOS) ? window.MODELOS : [];
  const CATEGORIAS = window.CATEGORIAS || { deportivos: 'Deportivos', futbol: 'Juegos de fútbol', accesorios: 'Accesorios' };

  /* ================= Utilidades ================= */
  const $ = (sel, raiz = document) => raiz.querySelector(sel);
  const $$ = (sel, raiz = document) => Array.from(raiz.querySelectorAll(sel));
  const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const precio = (n) => `${TIENDA.moneda} ${Number(n).toLocaleString('es-BO')}`;
  const normalizar = (t) => String(t).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const enlaceWhatsApp = (texto) => `https://wa.me/${TIENDA.whatsapp}?text=${encodeURIComponent(texto)}`;
  const urlProducto = (p) => `${RUTAS.prenda}${encodeURIComponent(p.slug)}`;
  const buscarProducto = (slug) => DATOS.find((p) => p.slug === slug);

  function urlsFrames(p) {
    const formato = p.framesFormato || 'webp';
    return Array.from({ length: p.frames || 0 }, (_, i) =>
      `${RUTAS.archivos}productos/${p.slug}/frames/${String(i + 1).padStart(3, '0')}.${formato}`);
  }

  /** "?v=…" en las fotos de giros: cambia al publicar uno nuevo (así no se ven fotos viejas guardadas). */
  const ver = (p) => (p && p.v ? `?v=${p.v}` : '');

  /** Fotos del giro 360° de una prenda puesta en un modelo (las arma el panel desde el video de Flow). */
  function urlsGiro(p, idModelo) {
    const cantidad = p.framesGiro || 36;
    return Array.from({ length: cantidad }, (_, i) =>
      `${RUTAS.archivos}productos/${p.slug}/giro/${idModelo}/${String(i + 1).padStart(3, '0')}.webp${ver(p)}`);
  }

  let temporizadorAviso = 0;
  function aviso(mensaje) {
    const el = $('#aviso');
    if (!el) return;
    el.textContent = mensaje;
    el.classList.add('visible');
    clearTimeout(temporizadorAviso);
    temporizadorAviso = setTimeout(() => el.classList.remove('visible'), 2600);
  }

  /**
   * Qué fotos mostrar de un producto en el catálogo. Por defecto se muestra un HOMBRE
   * (la mayoría de los clientes son varones); con el filtro MUJER, una mujer.
   * 1. Un modelo del grupo que ya tenga la prenda puesta (enModelos) → esa foto.
   * 2. Si no, un modelo del grupo con la ropa de base (se van turnando según el producto).
   * 3. Si la prenda no se muestra en ese grupo, el otro grupo; y sin modelos, la foto de la prenda.
   */
  function fotosCatalogo(p, grupo = 'hombre') {
    const todos = modelosPara(p);
    if (!todos.length) return { frente: p.front, espalda: p.back, alt: `${p.nombre}, vista de frente` };
    const delGrupo = todos.filter((m) => m.genero === grupo);
    const lista = delGrupo.length ? delGrupo : todos;
    const conPrenda = Array.isArray(p.enModelos) ? p.enModelos : [];
    const m = lista.find((x) => conPrenda.includes(x.id)) || lista[(p.id - 1) % lista.length];
    if (conPrenda.includes(m.id)) {
      const base = `${RUTAS.archivos}productos/${p.slug}/modelos/${m.id}`;
      return { frente: `${base}-frente.webp${ver(p)}`, espalda: `${base}-espalda.webp${ver(p)}`, alt: `${p.nombre} puesto en ${m.nombre}` };
    }
    return { frente: m.frente, espalda: m.espalda, alt: `${p.nombre}, se muestra en ${m.nombre}` };
  }

  function tarjeta(p, grupo = 'hombre') {
    const f = fotosCatalogo(p, grupo);
    return `
      <a class="tarjeta" href="${urlProducto(p)}" data-slug="${esc(p.slug)}">
        <div class="tarjeta-media">
          <img class="img-front" src="${esc(f.frente)}" alt="${esc(f.alt)}" loading="lazy" decoding="async">
          <img class="img-back" src="${esc(f.espalda)}" alt="" loading="lazy" decoding="async">
          ${p.nuevo ? '<span class="tarjeta-etiqueta ui">Nuevo</span>' : ''}
          ${(Array.isArray(p.giros) && p.giros.length) || p.frames > 0 ? '<span class="tarjeta-giro ui">360°</span>' : ''}
          ${p.editar ? `<span class="editar ui" role="link" tabindex="0" data-editar="${esc(p.editar)}" aria-label="Editar ${esc(p.nombre)}">✎ Editar</span>` : ''}
        </div>
        <span class="tarjeta-nombre ui">${esc(p.nombre)}</span>
        <span class="tarjeta-precio ui">${precio(p.precio)}</span>
      </a>`;
  }

  /** Entrada en cascada de las tarjetas al hacer scroll (y: 40 → 0, opacidad 0 → 1). */
  function animarEntrada(tarjetas) {
    if (!animar || !ST || !tarjetas.length) return [];
    gsap.set(tarjetas, { opacity: 0, y: 40 });
    return ST.batch(tarjetas, {
      start: 'top 92%',
      once: true,
      onEnter: (lote) => gsap.to(lote, { opacity: 1, y: 0, duration: 0.9, ease: 'power3.out', stagger: 0.09, overwrite: true }),
    });
  }

  /* ================= Marca y textos ================= */
  $$('[data-marca]').forEach((el) => { el.textContent = TIENDA.marca; });
  const anio = $('#anio');
  if (anio) anio.textContent = String(new Date().getFullYear());
  const redes = { instagram: TIENDA.instagram, tiktok: TIENDA.tiktok, whatsapp: `https://wa.me/${TIENDA.whatsapp}` };
  $$('[data-red]').forEach((a) => { a.href = redes[a.dataset.red] || '#'; });
  // Botones de WhatsApp con mensaje propio (data-wa="texto del mensaje")
  $$('[data-wa]').forEach((a) => { a.href = enlaceWhatsApp(a.dataset.wa); });

  /* ================= Color de la página (lo elige la tienda) ================= */
  // El tema ya viene puesto en <html data-tema>. El botón COLOR solo aparece si TIENDA.botonColor
  // (en el servidor: solo con la sesión de la tienda iniciada).
  const TEMAS = [
    { id: 'dorado', nombre: 'Dorado' },
    { id: 'esmeralda', nombre: 'Esmeralda' },
    { id: 'atardecer', nombre: 'Atardecer' },
    { id: 'orquidea', nombre: 'Orquídea' },
  ];
  const CLAVE_TEMA = 'catalogo-ropa:tema';
  if ($('link[href$="css/temas.css"]') && TIENDA.botonColor) {
    const selector = document.createElement('div');
    selector.className = 'selector-tema';
    selector.setAttribute('role', 'group');
    selector.setAttribute('aria-label', 'Elegir el color de la página');
    selector.innerHTML = '<span class="ui">Color</span>' + TEMAS.map((t) =>
      `<button class="tema-opcion" data-tema="${t.id}" aria-label="Color ${t.nombre}" title="${t.nombre}" aria-pressed="false"></button>`).join('');
    document.body.appendChild(selector);
    const marcarTema = () => {
      const actual = document.documentElement.getAttribute('data-tema');
      $$('.tema-opcion', selector).forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.tema === actual)));
    };
    selector.addEventListener('click', async (e) => {
      const b = e.target.closest('.tema-opcion');
      if (!b) return;
      const anterior = document.documentElement.getAttribute('data-tema');
      document.documentElement.setAttribute('data-tema', b.dataset.tema);
      marcarTema();

      // En el servidor (con sesión de la tienda): el color se guarda para TODOS los que vean la tienda.
      if (RUTAS.guardarTema) {
        try {
          const r = await fetch(RUTAS.guardarTema, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
              'X-CSRF-TOKEN': ($('meta[name="csrf-token"]') || {}).content || '',
            },
            body: JSON.stringify({ tema: b.dataset.tema }),
          });
          if (!r.ok) throw new Error(String(r.status));
          aviso(`Color ${b.title} guardado para toda la tienda`);
        } catch {
          document.documentElement.setAttribute('data-tema', anterior);
          marcarTema();
          aviso('No se pudo guardar el color. Recarga la página.');
        }
        return;
      }
      // Versión estática (sin servidor): se recuerda solo en este navegador.
      try { localStorage.setItem(CLAVE_TEMA, b.dataset.tema); } catch { /* sin localStorage */ }
    });
    marcarTema();
  }

  /* ================= Smooth scroll (Lenis) ================= */
  let lenis = null;
  if (!menosMovimiento && window.Lenis) {
    lenis = new window.Lenis({ lerp: 0.1 });
    if (gsap && ST) {
      lenis.on('scroll', ST.update);
      gsap.ticker.add((t) => lenis.raf(t * 1000));
      gsap.ticker.lagSmoothing(0);
    } else {
      const bucle = (t) => { lenis.raf(t); requestAnimationFrame(bucle); };
      requestAnimationFrame(bucle);
    }
  }
  const pararScroll = () => { document.body.classList.add('sin-scroll'); if (lenis) lenis.stop(); };
  const seguirScroll = () => { document.body.classList.remove('sin-scroll'); if (lenis) lenis.start(); };
  const irA = (destino) => {
    if (lenis) lenis.scrollTo(destino, { offset: -60 });
    else destino.scrollIntoView({ behavior: menosMovimiento ? 'auto' : 'smooth' });
  };

  /* ================= Cabecera: se oculta al bajar, aparece al subir ================= */
  const cabecera = $('#cabecera');
  let ultimoY = window.scrollY;
  let panelAbierto = false; // menú o buscador abiertos: no ocultar
  window.addEventListener('scroll', () => {
    const y = window.scrollY;
    if (Math.abs(y - ultimoY) < 4) return;
    const ocultar = y > ultimoY && y > 120 && !panelAbierto;
    cabecera.classList.toggle('oculta', ocultar);
    ultimoY = y;
  }, { passive: true });

  /* ================= Menú móvil ================= */
  const btnMenu = $('#btn-menu');
  const menuMovil = $('#menu-movil');
  function alternarMenu(abrir) {
    const abierto = abrir ?? !menuMovil.classList.contains('abierto');
    menuMovil.classList.toggle('abierto', abierto);
    btnMenu.setAttribute('aria-expanded', String(abierto));
    btnMenu.textContent = abierto ? 'Cerrar' : 'Menú';
    panelAbierto = abierto;
  }
  btnMenu.addEventListener('click', () => { alternarBuscador(false); alternarMenu(); });

  /* ================= Buscador ================= */
  const buscador = $('#buscador');
  const campoBuscar = $('#campo-buscar');
  const resultados = $('#resultados-buscar');
  const btnBuscar = $('[data-accion="buscar"]');
  function alternarBuscador(abrir) {
    const abierto = abrir ?? buscador.hidden;
    buscador.hidden = !abierto;
    btnBuscar.setAttribute('aria-expanded', String(abierto));
    panelAbierto = abierto;
    if (abierto) {
      cabecera.classList.remove('oculta');
      campoBuscar.value = '';
      pintarResultados('');
      campoBuscar.focus();
    }
  }
  function pintarResultados(texto) {
    const q = normalizar(texto.trim());
    const lista = q
      ? DATOS.filter((p) => normalizar(`${p.nombre} ${p.categoria} ${p.genero}`).includes(q))
      : DATOS.filter((p) => p.nuevo);
    resultados.innerHTML = lista.length
      ? lista.slice(0, 8).map((p) => `
          <li><a href="${urlProducto(p)}"><img src="${esc(fotosCatalogo(p).frente)}" alt=""><span class="ui">${esc(p.nombre)}<br><span class="gris">${precio(p.precio)}</span></span></a></li>`).join('')
      : '<li class="ui gris">Sin resultados.</li>';
  }
  btnBuscar.addEventListener('click', () => { alternarMenu(false); alternarBuscador(); });
  campoBuscar.addEventListener('input', () => pintarResultados(campoBuscar.value));

  /* ================= Acciones sueltas ================= */
  $$('[data-accion="cuenta"], [data-accion="pronto"]').forEach((b) =>
    b.addEventListener('click', (e) => { e.preventDefault(); aviso('Próximamente'); }));

  const formNews = $('#form-news');
  formNews.addEventListener('submit', (e) => {
    e.preventDefault();
    const email = $('#news-email');
    if (!email.checkValidity() || !email.value) { aviso('Escribe un correo válido'); email.focus(); return; }
    aviso('¡Gracias! Te avisaremos de los próximos drops');
    formNews.reset();
  });

  /* ================= Carrito (localStorage) ================= */
  const CLAVE = 'catalogo-ropa:carrito';
  const carrito = {
    items: [],
    leer() {
      try {
        const guardado = JSON.parse(localStorage.getItem(CLAVE) || '[]');
        this.items = Array.isArray(guardado)
          ? guardado.filter((i) => i && buscarProducto(i.slug) && Number.isInteger(i.cantidad) && i.cantidad > 0)
          : [];
      } catch { this.items = []; }
    },
    guardar() {
      try { localStorage.setItem(CLAVE, JSON.stringify(this.items)); } catch { /* modo privado o sin espacio */ }
      pintarCarrito();
    },
    agregar(slug, talla) {
      const item = this.items.find((i) => i.slug === slug && i.talla === talla);
      if (item) item.cantidad = Math.min(99, item.cantidad + 1);
      else this.items.push({ slug, talla, cantidad: 1 });
      this.guardar();
    },
    cambiar(indice, delta) {
      const item = this.items[indice];
      if (!item) return;
      item.cantidad += delta;
      if (item.cantidad <= 0) this.items.splice(indice, 1);
      this.guardar();
    },
    quitar(indice) { this.items.splice(indice, 1); this.guardar(); },
    cantidad() { return this.items.reduce((s, i) => s + i.cantidad, 0); },
    total() { return this.items.reduce((s, i) => s + buscarProducto(i.slug).precio * i.cantidad, 0); },
  };

  const panelCarrito = $('#carrito');
  const velo = $('#velo');
  const listaCarrito = $('#carrito-lista');
  const btnPedirCarrito = $('#carrito-whatsapp');
  let focoAnterior = null;

  function pintarCarrito() {
    $$('[data-contador]').forEach((el) => { el.textContent = String(carrito.cantidad()); });
    $('#carrito-vacio').hidden = carrito.items.length > 0;
    $('#carrito-total').textContent = precio(carrito.total());
    listaCarrito.innerHTML = carrito.items.map((i, n) => {
      const p = buscarProducto(i.slug);
      return `
        <li class="carrito-item">
          <a href="${urlProducto(p)}"><img src="${esc(fotosCatalogo(p).frente)}" alt="${esc(p.nombre)}"></a>
          <div>
            <p class="ui">${esc(p.nombre)}</p>
            <p class="ui gris">Talla ${esc(i.talla)} · ${precio(p.precio)}</p>
            <div class="cantidad ui">
              <button data-cambiar="${n}" data-delta="-1" aria-label="Quitar uno">−</button>
              <span aria-label="Cantidad">${i.cantidad}</span>
              <button data-cambiar="${n}" data-delta="1" aria-label="Agregar uno">+</button>
            </div>
          </div>
          <button class="quitar ui" data-quitar="${n}" aria-label="Quitar ${esc(p.nombre)} del carrito">Quitar</button>
        </li>`;
    }).join('');

    const lineas = carrito.items.map((i) => {
      const p = buscarProducto(i.slug);
      return `• ${p.nombre} — Talla ${i.talla} — ${i.cantidad} x ${precio(p.precio)}`;
    });
    const vacio = carrito.items.length === 0;
    btnPedirCarrito.href = vacio ? '#' : enlaceWhatsApp(`Hola ${TIENDA.marca}, quiero hacer este pedido:\n${lineas.join('\n')}\nTotal: ${precio(carrito.total())}`);
    btnPedirCarrito.setAttribute('aria-disabled', String(vacio));
  }

  listaCarrito.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    if (b.dataset.cambiar !== undefined) carrito.cambiar(Number(b.dataset.cambiar), Number(b.dataset.delta));
    if (b.dataset.quitar !== undefined) carrito.quitar(Number(b.dataset.quitar));
  });

  function abrirCarrito() {
    focoAnterior = document.activeElement;
    alternarMenu(false);
    alternarBuscador(false);
    velo.hidden = false;
    panelCarrito.removeAttribute('inert');
    panelCarrito.setAttribute('aria-hidden', 'false');
    requestAnimationFrame(() => { velo.classList.add('visible'); panelCarrito.classList.add('abierto'); });
    pararScroll();
    $('[data-accion="cerrar-carrito"]', panelCarrito).focus();
  }
  function cerrarCarrito() {
    if (!panelCarrito.classList.contains('abierto')) return;
    panelCarrito.classList.remove('abierto');
    velo.classList.remove('visible');
    panelCarrito.setAttribute('aria-hidden', 'true');
    panelCarrito.setAttribute('inert', '');
    setTimeout(() => { velo.hidden = true; }, 400);
    seguirScroll();
    if (focoAnterior && focoAnterior.focus) focoAnterior.focus();
  }
  $$('[data-accion="carrito"]').forEach((b) => b.addEventListener('click', abrirCarrito));
  $$('[data-accion="cerrar-carrito"]').forEach((b) => b.addEventListener('click', cerrarCarrito));
  velo.addEventListener('click', cerrarCarrito);
  window.addEventListener('storage', (e) => { if (e.key === CLAVE) { carrito.leer(); pintarCarrito(); } });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    cerrarCarrito();
    if (!buscador.hidden) { alternarBuscador(false); btnBuscar.focus(); }
    if (menuMovil.classList.contains('abierto')) { alternarMenu(false); btnMenu.focus(); }
  });

  carrito.leer();
  pintarCarrito();

  /* ================= Botón "✎ Editar" (solo con la sesión de la tienda) ================= */
  // Va dentro de la tarjeta (que es un enlace a la prenda): se atiende antes ("capture")
  // para que el clic abra el formulario del panel y no la página de la prenda.
  const irAEditar = (e) => {
    const b = e.target.closest && e.target.closest('[data-editar]');
    if (!b) return;
    if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
    e.preventDefault();
    e.stopPropagation();
    location.href = b.dataset.editar;
  };
  document.addEventListener('click', irAEditar, true);
  document.addEventListener('keydown', irAEditar, true);

  /* ================= Transición entre páginas (fade) ================= */
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || a.target === '_blank' || a.hasAttribute('download')) return;
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const destino = new URL(a.href, location.href);
    if (destino.protocol !== location.protocol || destino.host !== location.host) return;
    const mismaPagina = destino.pathname === location.pathname && destino.search === location.search;
    if (mismaPagina) {
      if (destino.hash) {
        const ancla = document.getElementById(decodeURIComponent(destino.hash.slice(1)));
        if (ancla) { e.preventDefault(); alternarMenu(false); irA(ancla); }
      }
      return;
    }
    if (menosMovimiento) return;
    e.preventDefault();
    document.body.classList.add('saliendo');
    setTimeout(() => { location.href = destino.href; }, 350);
  });
  window.addEventListener('pageshow', (e) => { if (e.persisted) document.body.classList.remove('saliendo'); });

  /* ================= Página: inicio ================= */
  if (document.body.classList.contains('pagina-inicio')) iniciarPortada();
  if (document.body.classList.contains('pagina-producto')) iniciarProducto();

  function iniciarPortada() {
    // ---- Logo gigante: ajustarlo para que mida ≈ 70vw sea cual sea la marca ----
    // (Las maquetas tienen otra portada: cada parte se activa solo si existe.)
    const logoHero = $('.hero-logo');
    if (logoHero) {
      const ajustarLogo = () => {
        logoHero.style.fontSize = '100px';
        const ancho = logoHero.firstElementChild.getBoundingClientRect().width || 1;
        logoHero.style.fontSize = (100 * (window.innerWidth * 0.7)) / ancho + 'px';
      };
      ajustarLogo();
      if (document.fonts) document.fonts.ready.then(ajustarLogo);
      window.addEventListener('resize', ajustarLogo);
    }

    if (animar) {
      if (logoHero) gsap.from(logoHero, { yPercent: 45, opacity: 0, duration: 1.2, ease: 'power4.out', delay: 0.15 });
      if ($('.hero-cta')) gsap.from('.hero-cta', { opacity: 0, y: 10, duration: 1, ease: 'power3.out', delay: 0.7 });
      if (ST && $('.hero-fondo')) {
        gsap.to('.hero-fondo', {
          yPercent: 12, ease: 'none',
          scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true },
        });
      }
    }

    // ---- Modelo girando en la portada (la primera prenda que tenga giro; se prefiere un hombre) ----
    const cajaGiro = $('#hero-giro');
    const conGiro = DATOS.find((p) => Array.isArray(p.giros) && p.giros.length);
    if (cajaGiro && conGiro && window.Visor360) {
      const id = conGiro.giros.find((g) => g.startsWith('hombre')) || conGiro.giros[0];
      window.Visor360.crear(cajaGiro, {
        urls: urlsGiro(conGiro, id),
        alt: `${conGiro.nombre} girando 360°`,
        esperaAuto: 0,
        velocidadAuto: 6,
      });
      const enlace = $('#hero-giro-enlace');
      if (enlace) enlace.href = urlProducto(conGiro);
    }

    // ---- Grid de productos ----
    const grid = $('#grid');
    grid.innerHTML = DATOS.map((p) => tarjeta(p)).join('');
    const tarjetas = $$('.tarjeta', grid);
    const filtro = { categoria: 'todo', genero: null, nuevo: false };

    function leerUrl() {
      const q = new URLSearchParams(location.search);
      filtro.genero = ['hombre', 'mujer'].includes(q.get('genero')) ? q.get('genero') : null;
      filtro.nuevo = q.get('nuevo') === '1';
      filtro.categoria = CATEGORIAS[q.get('cat')] ? q.get('cat') : 'todo';
    }

    const coincide = (p) =>
      (filtro.categoria === 'todo' || p.categoria === filtro.categoria) &&
      (!filtro.genero || p.genero === filtro.genero || p.genero === 'unisex') &&
      (!filtro.nuevo || p.nuevo);

    // Fotos de cada tarjeta según el grupo: hombres por defecto, mujeres con el filtro MUJER.
    function actualizarFotos() {
      const grupo = filtro.genero === 'mujer' ? 'mujer' : 'hombre';
      tarjetas.forEach((t) => {
        const f = fotosCatalogo(buscarProducto(t.dataset.slug), grupo);
        const [frente, espalda] = t.querySelectorAll('img');
        if (frente.getAttribute('src') !== f.frente) { frente.src = f.frente; frente.alt = f.alt; }
        if (espalda.getAttribute('src') !== f.espalda) espalda.src = f.espalda;
      });
    }

    let entradas = []; // animaciones de entrada con scroll (se apagan al usar un filtro)

    function mostrarTarjetas() {
      let visibles = 0;
      tarjetas.forEach((t) => {
        const ok = coincide(buscarProducto(t.dataset.slug));
        t.style.display = ok ? '' : 'none';
        if (ok) visibles++;
      });
      actualizarFotos();
      return visibles;
    }

    function aplicarFiltro(conAnimacion) {
      let visibles;
      if (conAnimacion && animar) {
        // Fundido simple: se apaga la grilla, se cambia y vuelve a aparecer en cascada.
        // (Flip dejaba tarjetas corridas o invisibles al combinarse con el scroll suave.)
        entradas.forEach((st) => st.kill());
        entradas = [];
        visibles = tarjetas.filter((t) => coincide(buscarProducto(t.dataset.slug))).length;
        gsap.killTweensOf(tarjetas);
        gsap.to(grid, {
          opacity: 0, duration: 0.2, overwrite: true,
          onComplete: () => {
            mostrarTarjetas();
            gsap.set(tarjetas, { clearProps: 'transform,opacity' });
            const enPantalla = tarjetas.filter((t) => t.style.display !== 'none');
            gsap.set(grid, { opacity: 1 });
            gsap.fromTo(enPantalla, { opacity: 0, y: 24 },
              { opacity: 1, y: 0, duration: 0.5, ease: 'power3.out', stagger: 0.05, clearProps: 'transform,opacity' });
            if (ST) ST.refresh();
          },
        });
      } else {
        visibles = mostrarTarjetas();
      }

      // Títulos, conteo y estados de los botones
      const partes = [];
      if (filtro.genero) partes.push(filtro.genero === 'hombre' ? 'Hombre' : 'Mujer');
      if (filtro.nuevo) partes.push('Nuevo');
      if (filtro.categoria !== 'todo') partes.push(CATEGORIAS[filtro.categoria]);
      $('#titulo-catalogo').textContent = partes.length ? partes.join(' · ') : 'Todo el catálogo';
      $('#conteo').textContent = `${visibles} ${visibles === 1 ? 'producto' : 'productos'}`;
      $('#vacio').hidden = visibles > 0;
      $$('.filtro').forEach((b) => {
        const activo = b.dataset.filtro === filtro.categoria;
        b.classList.toggle('activo', activo);
        b.setAttribute('aria-pressed', String(activo));
      });
      $$('[data-nav]').forEach((a) => {
        const activo = (a.dataset.nav === 'nuevo' && filtro.nuevo) || a.dataset.nav === filtro.genero;
        a.classList.toggle('activo', activo);
        if (activo) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
      });
    }

    function actualizarUrl() {
      const q = new URLSearchParams();
      if (filtro.genero) q.set('genero', filtro.genero);
      if (filtro.nuevo) q.set('nuevo', '1');
      if (filtro.categoria !== 'todo') q.set('cat', filtro.categoria);
      const texto = q.toString();
      history.replaceState(null, '', location.pathname + (texto ? '?' + texto : '') + '#catalogo');
    }

    $$('.filtro').forEach((b) => b.addEventListener('click', () => {
      if (filtro.categoria === b.dataset.filtro) return;
      filtro.categoria = b.dataset.filtro;
      aplicarFiltro(true);
      actualizarUrl();
    }));

    // En la portada, HOMBRE / MUJER / NUEVO filtran sin recargar la página.
    $$('[data-nav]').forEach((a) => a.addEventListener('click', (e) => {
      e.preventDefault();
      const nav = a.dataset.nav;
      if (nav === 'nuevo') { filtro.nuevo = !filtro.nuevo; filtro.genero = null; }
      else { filtro.genero = filtro.genero === nav ? null : nav; filtro.nuevo = false; }
      alternarMenu(false);
      aplicarFiltro(true);
      actualizarUrl();
      irA($('#catalogo'));
    }));

    leerUrl();
    aplicarFiltro(false);
    entradas = animarEntrada(tarjetas.filter((t) => t.style.display !== 'none'));

    // ---- Galería de modelos fijos ----
    const gridModelos = $('#modelos-grid');
    if (gridModelos && MODELOS.length) {
      gridModelos.innerHTML = MODELOS.map((m) => `
        <figure class="modelo-tarjeta tarjeta" tabindex="0">
          <div class="tarjeta-media">
            <img class="img-front" src="${esc(m.frente)}" alt="${esc(m.nombre)}, de frente" loading="lazy" decoding="async">
            <img class="img-back" src="${esc(m.espalda)}" alt="" loading="lazy" decoding="async">
          </div>
          <figcaption class="ui">${esc(m.nombre)}</figcaption>
        </figure>`).join('');
      animarEntrada($$('.modelo-tarjeta', gridModelos));
    } else if (gridModelos) {
      $('#modelos').hidden = true;
    }
    if (location.hash === '#catalogo') setTimeout(() => irA($('#catalogo')), 100);
  }

  /* ================= Página: producto ================= */
  function iniciarProducto() {
    // En el servidor la prenda viene en la dirección (/prenda/<slug>) y el <body> la trae en data-slug.
    const slug = document.body.dataset.slug || new URLSearchParams(location.search).get('slug');
    const p = buscarProducto(slug) || null;
    const pdp = $('#pdp');

    if (!p) {
      pdp.innerHTML = `
        <div class="pdp-info">
          <h1 class="pdp-nombre ui">Producto no encontrado</h1>
          <p class="pdp-descripcion">Puede que el enlace esté incompleto o que el producto ya no exista.</p>
          <a class="boton boton-negro ui" href="${RUTAS.inicio}#catalogo">Ver el catálogo</a>
        </div>`;
      pintarRelacionados(null);
      return;
    }

    // ---- Textos y SEO ----
    const titulo = `${p.nombre} — ${TIENDA.marca}`;
    document.title = titulo;
    const meta = (sel, valor) => { const m = $(sel); if (m) m.setAttribute('content', valor); };
    meta('meta[name="description"]', p.descripcion);
    meta('meta[property="og:title"]', titulo);
    meta('meta[property="og:description"]', p.descripcion);
    meta('meta[property="og:image"]', p.front);

    $('#pdp-nombre').textContent = p.nombre;
    $('#pdp-precio').textContent = precio(p.precio);
    $('#pdp-descripcion').textContent = p.descripcion;
    $('#pdp-composicion').textContent = p.composicion || '—';
    $('#pdp-cuidados').textContent = p.cuidados || '—';
    const enlaceCat = $('#pdp-categoria');
    enlaceCat.textContent = CATEGORIAS[p.categoria] || p.categoria;
    enlaceCat.href = `${RUTAS.inicio}?cat=${encodeURIComponent(p.categoria)}#catalogo`;

    // ---- Tallas ----
    const cajaTallas = $('#tallas');
    const mensaje = $('#pdp-mensaje');
    let talla = p.tallas.length === 1 ? p.tallas[0] : null;
    cajaTallas.setAttribute('role', 'radiogroup');
    cajaTallas.setAttribute('aria-label', 'Elige tu talla');
    cajaTallas.innerHTML = p.tallas.map((t) =>
      `<button class="talla" role="radio" aria-checked="${t === talla}" data-talla="${esc(t)}">${esc(t)}</button>`).join('');
    const botonesTalla = $$('.talla', cajaTallas);
    botonesTalla.forEach((b) => b.addEventListener('click', () => {
      talla = b.dataset.talla;
      botonesTalla.forEach((o) => o.setAttribute('aria-checked', String(o === b)));
      mensaje.textContent = '';
      actualizarWhatsApp();
    }));
    // Flechas para moverse entre tallas (patrón de radio)
    cajaTallas.addEventListener('keydown', (e) => {
      const i = botonesTalla.indexOf(document.activeElement);
      if (i < 0 || !['ArrowRight', 'ArrowLeft', 'ArrowDown', 'ArrowUp'].includes(e.key)) return;
      e.preventDefault();
      const paso = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : -1;
      const sig = botonesTalla[(i + paso + botonesTalla.length) % botonesTalla.length];
      sig.focus();
      sig.click();
    });

    const btnWhatsApp = $('#btn-whatsapp');
    function actualizarWhatsApp() {
      btnWhatsApp.href = talla
        ? enlaceWhatsApp(`Hola ${TIENDA.marca}, quiero pedir:\n• ${p.nombre}\n• Talla: ${talla}\n• Precio: ${precio(p.precio)}`)
        : '#';
    }
    actualizarWhatsApp();
    const pedirTalla = () => {
      mensaje.textContent = 'Elige una talla primero';
      if (botonesTalla[0]) botonesTalla[0].focus();
    };
    btnWhatsApp.addEventListener('click', (e) => { if (!talla) { e.preventDefault(); pedirTalla(); } });
    $('#btn-agregar').addEventListener('click', () => {
      if (!talla) { pedirTalla(); return; }
      carrito.agregar(p.slug, talla);
      abrirCarrito();
    });

    // ---- Centro: giro 360° del modelo elegido (o galería si todavía no hay giro) ----
    const centro = crearCentro(p, pdp);
    window.addEventListener('pagehide', (e) => { if (!e.persisted) centro.destruir(); });

    const hayModelos = iniciarModelos(p, centro.mostrar);
    if (!hayModelos) centro.mostrar(null);

    // ---- La prenda sola (columna derecha) y su modal con características ----
    const imgPrenda = $('#pdp-prenda-img');
    if (imgPrenda) {
      const tieneEspalda = p.back && p.back !== p.front;
      let deEspalda = false;
      // Pinta frente/espalda en el recuadro y en el modal a la vez (comparten el estado).
      const pintar = () => {
        const src = deEspalda ? p.back : p.front;
        const alt = `${p.nombre}, ${deEspalda ? 'de espaldas' : 'de frente'}, sin modelo`;
        const textoLado = deEspalda ? 'Espalda' : 'Frente';
        const textoBoton = deEspalda ? 'Ver frente ↻' : 'Ver espalda ↻';
        [[imgPrenda, '#pdp-prenda-lado', '#pdp-prenda-girar'], [$('#modal-img'), '#modal-lado', '#modal-girar']]
          .forEach(([img, selLado, selBoton]) => {
            if (!img) return;
            img.src = src;
            img.alt = alt;
            $(selLado).textContent = textoLado;
            $(selBoton).textContent = textoBoton;
            $(selBoton).hidden = !tieneEspalda;
          });
      };
      ['#pdp-prenda-girar', '#modal-girar'].forEach((sel) => {
        const b = $(sel);
        if (b) b.addEventListener('click', () => { deEspalda = !deEspalda; pintar(); });
      });
      pintar();

      // Modal: foto grande + características
      const modal = $('#modal-prenda');
      const abrir = $('#pdp-prenda-abrir');
      if (modal && abrir && typeof modal.showModal === 'function') {
        $('#modal-categoria').textContent = CATEGORIAS[p.categoria] || p.categoria;
        $('#modal-nombre').textContent = p.nombre;
        $('#modal-precio').textContent = precio(p.precio);
        $('#modal-descripcion').textContent = p.descripcion || '';
        const enGiro = (Array.isArray(p.giros) ? p.giros : [])
          .map((id) => modelosPara(p).find((m) => m.id === id)).filter(Boolean).map((m) => m.nombre);
        const datos = [
          ['Tallas', p.tallas.join(' · ')],
          ['Composición', p.composicion],
          ['Cuidados', p.cuidados],
          ['Para', p.genero === 'unisex' ? 'Hombre y mujer' : p.genero === 'hombre' ? 'Hombre' : 'Mujer'],
          ['Vista 360°', enGiro.length ? enGiro.join(' · ') : ''],
        ].filter(([, valor]) => valor && valor !== '—');
        $('#modal-datos').innerHTML = datos.map(([t, v]) => `<dt class="ui">${esc(t)}</dt><dd>${esc(v)}</dd>`).join('');

        const waModal = $('#modal-whatsapp');
        const abrirModal = () => {
          // El mensaje incluye la talla si el cliente ya la eligió.
          waModal.href = enlaceWhatsApp(talla
            ? `Hola ${TIENDA.marca}, quiero pedir:\n• ${p.nombre}\n• Talla: ${talla}\n• Precio: ${precio(p.precio)}`
            : `Hola ${TIENDA.marca}, quiero información sobre: ${p.nombre} (${precio(p.precio)}).`);
          modal.showModal();
          pararScroll();
          $('#modal-cerrar').focus();
        };
        const cerrarModal = () => { if (modal.open) modal.close(); };
        abrir.addEventListener('click', abrirModal);
        $('#modal-cerrar').addEventListener('click', cerrarModal);
        $('#modal-volver').addEventListener('click', cerrarModal);
        // Tocar fuera de la caja (en el fondo oscuro) también cierra.
        modal.addEventListener('click', (e) => { if (e.target === modal) cerrarModal(); });
        // Esc lo cierra el navegador; al cerrarse por cualquier vía, se devuelve el scroll y el foco.
        modal.addEventListener('close', () => { seguirScroll(); abrir.focus(); });
        modal.addEventListener('cancel', seguirScroll); // Esc: se libera el scroll de inmediato
      }
    }

    pintarRelacionados(p);
  }

  /**
   * Arma el centro de la página de producto según el modelo elegido:
   *  1. Si la prenda tiene GIRO 360° en ese modelo (giros) → visor 360° con ese modelo.
   *  2. Si la prenda tiene giro propio sin modelo (frames > 0) → visor 360° de la prenda.
   *  3. Si no → galería frente/espalda (del modelo con la prenda si hay foto, o de la prenda sola).
   */
  function crearCentro(p, pdp) {
    const escenario = $('#visor-escenario');
    const barra = $('#visor-progreso');
    const ayuda = $('#visor-ayuda');
    let visor = null;
    let mm = null;
    let claveActual = null;

    function limpiar() {
      if (mm) { mm.revert(); mm = null; }
      if (visor) { visor.destruir(); visor = null; }
      escenario.innerHTML = '';
      barra.hidden = false;
      barra.classList.remove('listo');
      if (barra.firstElementChild) barra.firstElementChild.style.width = '0%';
    }

    function galeria(m) {
      if (mm) { mm.revert(); mm = null; }
      visor = null;
      barra.hidden = true;
      escenario.innerHTML = '';
      const conFoto = m && Array.isArray(p.enModelos) && p.enModelos.includes(m.id);
      const base = m ? `${RUTAS.archivos}productos/${p.slug}/modelos/${m.id}` : '';
      const fotos = conFoto
        ? [{ src: `${base}-frente.webp${ver(p)}`, alt: `${m.nombre} con ${p.nombre}, de frente` },
           { src: `${base}-espalda.webp${ver(p)}`, alt: `${m.nombre} con ${p.nombre}, de espaldas` }]
        : [{ src: p.front, alt: `${p.nombre}, vista de frente` }];
      if (!conFoto && p.back && p.back !== p.front) fotos.push({ src: p.back, alt: `${p.nombre}, vista de espaldas` });
      ayuda.textContent = fotos.length > 1 ? 'Desliza para ver más' : '';
      window.Visor360.galeria(escenario, fotos);
    }

    function giro(urls, alt) {
      ayuda.innerHTML = '<span>Arrastra para girar</span><span id="visor-grados">000°</span>';
      visor = window.Visor360.crear(escenario, {
        urls,
        alt,
        barra,
        indicador: $('#visor-grados'),
        onError: () => { visor = null; galeria(null); },
      });
      // Escritorio: se fija toda la sección (columnas laterales incluidas).
      // Móvil: se fija solo el visor y la info queda debajo.
      if (gsap && ST && !menosMovimiento) {
        mm = gsap.matchMedia();
        mm.add({ escritorio: '(min-width: 961px)', movil: '(max-width: 960px)' }, (ctx) => {
          if (!visor) return undefined;
          return visor.vincularScroll(ctx.conditions.escritorio ? pdp : $('#visor'), '150%');
        });
        ST.refresh();
      }
    }

    function mostrar(m) {
      const conGiro = m && Array.isArray(p.giros) && p.giros.includes(m.id);
      const conFoto = m && Array.isArray(p.enModelos) && p.enModelos.includes(m.id);
      // Si el cambio de modelo no cambia lo que se ve, no se rearma (evita saltos).
      const clave = conGiro ? `giro:${m.id}` : p.frames > 0 ? 'giro-prenda' : conFoto ? `foto:${m.id}` : 'prenda';
      if (clave === claveActual) return;
      claveActual = clave;
      limpiar();
      if (!window.Visor360) return;
      if (conGiro) giro(urlsGiro(p, m.id), `Vista 360° de ${p.nombre} en ${m.nombre}`);
      else if (p.frames > 0) giro(urlsFrames(p), `Vista 360° de ${p.nombre}`);
      else galeria(m);
    }

    return { mostrar, destruir: limpiar };
  }

  /* ---- "Ver en modelo": la prenda sobre los modelos fijos ---- */

  function modelosPara(p) {
    // La prenda tiene sus propios modelos (la persona de cada video de Flow): se usan esos.
    if (Array.isArray(p.modelosPropios) && p.modelosPropios.length) return p.modelosPropios;
    if (Array.isArray(p.modelos) && p.modelos.length) return MODELOS.filter((m) => p.modelos.includes(m.id));
    if (p.genero === 'hombre' || p.genero === 'mujer') return MODELOS.filter((m) => m.genero === p.genero);
    return MODELOS;
  }

  /**
   * Elige el modelo con el que se ve la prenda y arma los botones HOMBRE · MUJER bajo el giro.
   * alCambiar(modelo) se llama cada vez que se elige uno. Devuelve false si no hay modelos.
   */
  function iniciarModelos(p, alCambiar) {
    const lista = modelosPara(p);
    if (!lista.length) return false;

    // La página entra SIEMPRE con un hombre (la mayoría de los clientes son varones);
    // desde ahí el cliente puede cambiar a mujer con los botones.
    // Prioridad: hombre con giro → hombre con foto → cualquiera con giro → con foto → primer hombre.
    const conPrenda = new Set(Array.isArray(p.enModelos) ? p.enModelos : []);
    const conGiro = new Set(Array.isArray(p.giros) ? p.giros : []);
    const hombres = lista.filter((m) => m.genero === 'hombre');
    const actual = hombres.find((m) => conGiro.has(m.id))
      || hombres.find((m) => conPrenda.has(m.id))
      || lista.find((m) => conGiro.has(m.id))
      || lista.find((m) => conPrenda.has(m.id))
      || hombres[0] || lista[0];

    // Botones rápidos debajo del giro: solo los modelos que tienen giro 360° con esta prenda.
    // Si hay uno por grupo, dicen "Hombre" / "Mujer"; si no, el nombre del modelo.
    const rapido = $('#visor-modelos');
    const conGiroLista = lista.filter((m) => conGiro.has(m.id));
    let rapidos = [];
    if (rapido && conGiroLista.length > 1) {
      const porGrupo = (g) => conGiroLista.filter((m) => m.genero === g).length;
      const etiqueta = (m) => (porGrupo(m.genero) === 1 ? (m.genero === 'hombre' ? 'Hombre' : 'Mujer') : m.nombre);
      rapido.innerHTML = conGiroLista.map((m) =>
        `<button class="visor-modelo" role="radio" aria-checked="false" data-modelo="${esc(m.id)}">${esc(etiqueta(m))}</button>`).join('');
      rapido.hidden = false;
      rapidos = $$('.visor-modelo', rapido);
      rapidos.forEach((b) => b.addEventListener('click', () => mostrar(lista.find((m) => m.id === b.dataset.modelo))));
    }

    // Fotos grandes de frente y espalda (debajo del giro): siguen al modelo elegido.
    const seccionFotos = $('#en-modelo');
    const imgFrente = $('#en-modelo-frente');
    const imgEspalda = $('#en-modelo-espalda');
    const estado = $('#en-modelo-estado');
    if (seccionFotos) seccionFotos.hidden = false;

    // Cambia la foto con un fundido. Si la foto con la prenda no existe, usa la del modelo base.
    const cambiarFoto = (img, src, alt, respaldo) => {
      if (!img || img.getAttribute('src') === src) return;
      img.classList.add('cambiando');
      const nueva = new Image();
      const poner = (url) => {
        img.src = url;
        img.alt = alt;
        requestAnimationFrame(() => img.classList.remove('cambiando'));
      };
      nueva.onload = () => poner(src);
      nueva.onerror = () => poner(respaldo || src);
      nueva.src = src;
    };

    // Modal mediano: al tocar la foto de frente o de espalda se ve más grande.
    const modalFoto = $('#modal-modelo');
    if (seccionFotos && modalFoto && typeof modalFoto.showModal === 'function') {
      const imgModal = $('#modal-modelo-img');
      const texto = $('#modal-modelo-texto');
      const otra = $('#modal-modelo-otra');
      let vista = 'frente';
      let origen = null;
      const pintarModal = () => {
        const img = vista === 'frente' ? imgFrente : imgEspalda;
        imgModal.src = img.getAttribute('src');
        imgModal.alt = img.alt;
        texto.textContent = `${vista === 'frente' ? 'Frente' : 'Espalda'} · ${estado.textContent.split(' · ')[0]}`;
        otra.textContent = vista === 'frente' ? 'Ver espalda ↻' : 'Ver frente ↻';
      };
      $$('.en-modelo-boton', seccionFotos).forEach((b) => b.addEventListener('click', () => {
        vista = b.dataset.vista;
        origen = b;
        pintarModal();
        modalFoto.showModal();
        pararScroll();
      }));
      otra.addEventListener('click', () => { vista = vista === 'frente' ? 'espalda' : 'frente'; pintarModal(); });
      const cerrar = () => { if (modalFoto.open) modalFoto.close(); };
      $('#modal-modelo-cerrar').addEventListener('click', cerrar);
      modalFoto.addEventListener('click', (e) => { if (e.target === modalFoto) cerrar(); });
      modalFoto.addEventListener('close', () => { seguirScroll(); if (origen) origen.focus(); });
      modalFoto.addEventListener('cancel', seguirScroll); // Esc: se libera el scroll de inmediato
    }

    function mostrar(m) {
      rapidos.forEach((b) => b.setAttribute('aria-checked', String(b.dataset.modelo === m.id)));
      if (seccionFotos) {
        const tiene = conPrenda.has(m.id);
        const base = `${RUTAS.archivos}productos/${p.slug}/modelos/${m.id}`;
        const quien = `${m.nombre}${tiene ? ' con ' + p.nombre : ''}`;
        cambiarFoto(imgFrente, tiene ? `${base}-frente.webp${ver(p)}` : m.frente, `${quien}, de frente`, m.frente);
        cambiarFoto(imgEspalda, tiene ? `${base}-espalda.webp${ver(p)}` : m.espalda, `${quien}, de espaldas`, m.espalda);
        estado.textContent = tiene
          ? `${m.nombre} · con ${p.nombre}`
          : `${m.nombre} · modelo de referencia — la foto con esta prenda llega pronto`;
      }
      if (alCambiar) alCambiar(m);
    }

    mostrar(actual);
    return true;
  }

  function pintarRelacionados(actual) {
    const grid = $('#grid-relacionados');
    if (!grid) return;
    const otros = DATOS.filter((p) => !actual || p.slug !== actual.slug);
    const lista = [
      ...otros.filter((p) => actual && p.categoria === actual.categoria),
      ...otros.filter((p) => !actual || p.categoria !== actual.categoria),
    ].slice(0, 4);
    grid.innerHTML = lista.map((p) => tarjeta(p)).join('');
    animarEntrada($$('.tarjeta', grid));
  }
})();
