/*
 * viewer360.js — visor giratorio de 360° sobre <canvas>.
 *
 *   const visor = Visor360.crear(contenedor, { urls, alt, barra, onError });
 *   visor.vincularScroll(elementoAFijar, '150%');   // devuelve una función para desvincular
 *   visor.destruir();
 *
 *   Visor360.galeria(contenedor, [{ src, alt }, ...]);  // respaldo sin frames
 *
 * Funciona con:
 *  - scroll (ScrollTrigger fija la sección y el scroll avanza los frames, con scrub suave)
 *  - arrastre con mouse / dedo, con inercia al soltar
 *  - teclado (flechas izquierda / derecha)
 *  - autorrotación lenta después de 3 s sin interacción
 */
(function () {
  'use strict';

  const menosMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)');

  function crear(contenedor, opciones) {
    const {
      urls,
      alt = 'Vista 360° del producto',
      barra = null,              // elemento .visor-progreso (con un <span> adentro)
      indicador = null,          // elemento donde mostrar los grados (opcional)
      esperaAuto = 3000,         // ms sin interacción antes de autorrotar
      velocidadAuto = 4.5,       // frames por segundo en autorrotación (≈ 8 s por vuelta)
      vueltasPorAncho = 1,       // arrastrar todo el ancho del visor = 1 vuelta
      detenerAlTocar = false,    // true = al tocarlo deja de girar solo (para elegir una foto con calma)
      onError = null,
    } = opciones;

    const N = urls.length;
    const canvas = document.createElement('canvas');
    canvas.className = 'visor-canvas';
    canvas.tabIndex = 0;
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', alt + '. Arrastra o usa las flechas del teclado para girar.');
    contenedor.appendChild(canvas);
    const ctx = canvas.getContext('2d');

    // ---- Estado ----
    const estado = { scroll: 0 };     // 0 → 1, lo mueve ScrollTrigger
    let giro = 0;                     // frames sumados por arrastre / inercia / auto
    let velocidad = 0;                // frames por segundo (inercia)
    let arrastrando = false;
    let ultimoX = 0;
    let ultimoT = 0;
    let ultimaInteraccion = performance.now();
    let ultimoScroll = 0;
    let frameDibujado = -1;
    let forzarDibujo = true;
    let raf = 0;
    let tAnterior = 0;
    let enPantalla = true;
    let destruido = false;
    let cargadas = 0;
    let fallidas = 0;
    let ancho = 0;
    let alto = 0;
    let quitarScroll = null;
    let sinAuto = false;              // se tocó con detenerAlTocar: ya no gira solo

    // ---- Precarga de imágenes ----
    const imagenes = urls.map((src, i) => {
      const img = new Image();
      img.decoding = 'async';
      img.onload = () => {
        cargadas++;
        if (i === 0 || frameActual() === i) forzarDibujo = true;
        progreso();
      };
      img.onerror = () => {
        fallidas++;
        progreso();
        // Si falla la primera o más de la mitad, el producto no tiene secuencia válida.
        if ((i === 0 || fallidas > N / 2) && onError && !destruido) {
          const cb = onError;
          destruir();
          cb();
        }
      };
      img.src = src;
      return img;
    });

    function progreso() {
      if (!barra) return;
      const pct = Math.round(((cargadas + fallidas) / N) * 100);
      barra.setAttribute('aria-valuenow', String(pct));
      const relleno = barra.firstElementChild;
      if (relleno) relleno.style.width = pct + '%';
      if (pct >= 100) barra.classList.add('listo');
    }

    const listo = (img) => img && img.complete && img.naturalWidth > 0;

    // ---- Tamaño con devicePixelRatio ----
    function redimensionar() {
      const rect = contenedor.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      ancho = rect.width;
      alto = rect.height;
      canvas.width = Math.max(1, Math.round(ancho * dpr));
      canvas.height = Math.max(1, Math.round(alto * dpr));
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.imageSmoothingQuality = 'high';
      forzarDibujo = true;
    }
    const ro = new ResizeObserver(redimensionar);
    ro.observe(contenedor);
    redimensionar();

    // ---- Dibujo ----
    function frameActual() {
      const pos = estado.scroll * N + giro;
      return ((Math.round(pos) % N) + N) % N;
    }

    function dibujar(i) {
      // Si el frame pedido aún no cargó, usa el cargado más cercano.
      let img = imagenes[i];
      if (!listo(img)) {
        for (let d = 1; d < N && !listo(img); d++) img = imagenes[(i + d) % N];
        if (!listo(img)) return false;
      }
      const escala = Math.min(ancho / img.naturalWidth, alto / img.naturalHeight);
      const w = img.naturalWidth * escala;
      const h = img.naturalHeight * escala;
      ctx.clearRect(0, 0, ancho, alto);
      ctx.drawImage(img, (ancho - w) / 2, (alto - h) / 2, w, h);
      return true;
    }

    function ciclo(t) {
      raf = 0;
      if (destruido) return;
      const dt = Math.min(0.064, (t - (tAnterior || t)) / 1000);
      tAnterior = t;
      const ahora = performance.now();

      if (estado.scroll !== ultimoScroll) {
        ultimoScroll = estado.scroll;
        ultimaInteraccion = ahora;
      }

      if (!arrastrando) {
        if (Math.abs(velocidad) > 0.05) {
          giro += velocidad * dt;
          velocidad *= Math.exp(-3.5 * dt);   // fricción de la inercia
          ultimaInteraccion = ahora;
        } else {
          velocidad = 0;
          if (!sinAuto && !menosMovimiento.matches && ahora - ultimaInteraccion > esperaAuto) {
            giro += velocidadAuto * dt;
          }
        }
      }

      const i = frameActual();
      if (i !== frameDibujado || forzarDibujo) {
        if (dibujar(i)) {
          frameDibujado = i;
          forzarDibujo = false;
          if (indicador) indicador.textContent = String(Math.round((i / N) * 360)).padStart(3, '0') + '°';
        }
      }
      pedirCiclo();
    }

    function pedirCiclo() {
      if (!raf && !destruido && enPantalla && !document.hidden) raf = requestAnimationFrame(ciclo);
    }
    function pararCiclo() {
      if (raf) cancelAnimationFrame(raf);
      raf = 0;
      tAnterior = 0;
    }

    // Pausar cuando el visor no se ve o la pestaña está oculta.
    const io = new IntersectionObserver(([entrada]) => {
      enPantalla = entrada.isIntersecting;
      enPantalla ? pedirCiclo() : pararCiclo();
    });
    io.observe(contenedor);
    const alCambiarVisibilidad = () => (document.hidden ? pararCiclo() : pedirCiclo());
    document.addEventListener('visibilitychange', alCambiarVisibilidad);

    // ---- Arrastre (mouse y touch con Pointer Events) ----
    const framesPorPx = () => (N * vueltasPorAncho) / Math.max(200, ancho);

    function alPresionar(e) {
      if (e.button !== undefined && e.button !== 0) return;
      arrastrando = true;
      velocidad = 0;
      if (detenerAlTocar) sinAuto = true;
      ultimoX = e.clientX;
      ultimoT = performance.now();
      canvas.classList.add('arrastrando');
      canvas.setPointerCapture(e.pointerId);
    }
    function alMover(e) {
      if (!arrastrando) return;
      const ahora = performance.now();
      const dx = e.clientX - ultimoX;
      const df = -dx * framesPorPx();
      const dt = Math.max(1, ahora - ultimoT) / 1000;
      giro += df;
      velocidad = velocidad * 0.6 + (df / dt) * 0.4; // velocidad suavizada para la inercia
      ultimoX = e.clientX;
      ultimoT = ahora;
      ultimaInteraccion = ahora;
    }
    function alSoltar(e) {
      if (!arrastrando) return;
      arrastrando = false;
      canvas.classList.remove('arrastrando');
      if (performance.now() - ultimoT > 80) velocidad = 0; // se detuvo antes de soltar
      velocidad = Math.max(-60, Math.min(60, velocidad));
      ultimaInteraccion = performance.now();
      if (canvas.hasPointerCapture(e.pointerId)) canvas.releasePointerCapture(e.pointerId);
    }
    function alTecla(e) {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      if (detenerAlTocar) sinAuto = true;
      giro = Math.round(giro) + (e.key === 'ArrowRight' ? 1 : -1);
      velocidad = 0;
      ultimaInteraccion = performance.now();
    }

    canvas.addEventListener('pointerdown', alPresionar);
    canvas.addEventListener('pointermove', alMover);
    canvas.addEventListener('pointerup', alSoltar);
    canvas.addEventListener('pointercancel', alSoltar);
    canvas.addEventListener('keydown', alTecla);
    canvas.addEventListener('dragstart', (e) => e.preventDefault());

    // ---- Scroll con GSAP ScrollTrigger ----
    function vincularScroll(fijar, largo = '150%') {
      if (quitarScroll) quitarScroll();
      if (!window.gsap || !window.ScrollTrigger || menosMovimiento.matches) return () => {};
      estado.scroll = 0;
      const tween = window.gsap.to(estado, {
        scroll: 1,
        ease: 'none',
        scrollTrigger: {
          trigger: fijar,
          pin: fijar,
          start: 'top top',
          end: '+=' + largo,
          scrub: 0.8,            // scrub suave
          anticipatePin: 1,
        },
      });
      quitarScroll = () => {
        if (tween.scrollTrigger) tween.scrollTrigger.kill(true);
        tween.kill();
        quitarScroll = null;
      };
      return quitarScroll;
    }

    // ---- Limpieza (sin fugas de memoria) ----
    function destruir() {
      if (destruido) return;
      destruido = true;
      pararCiclo();
      if (quitarScroll) quitarScroll();
      ro.disconnect();
      io.disconnect();
      document.removeEventListener('visibilitychange', alCambiarVisibilidad);
      canvas.removeEventListener('pointerdown', alPresionar);
      canvas.removeEventListener('pointermove', alMover);
      canvas.removeEventListener('pointerup', alSoltar);
      canvas.removeEventListener('pointercancel', alSoltar);
      canvas.removeEventListener('keydown', alTecla);
      imagenes.forEach((img) => {
        img.onload = img.onerror = null;
        img.src = '';
      });
      imagenes.length = 0;
      canvas.width = canvas.height = 0;
      canvas.remove();
    }

    pedirCiclo();
    // frameActual(): la foto que se ve ahora (0 = la primera).
    return { vincularScroll, destruir, canvas, frameActual };
  }

  /* -------- Galería de respaldo (frente / espalda con swipe) -------- */
  function galeria(contenedor, fotos) {
    const raiz = document.createElement('div');
    raiz.className = 'galeria';
    const pista = document.createElement('div');
    pista.className = 'galeria-pista';
    pista.tabIndex = 0;
    pista.setAttribute('aria-label', 'Galería de fotos. Desliza para ver más.');
    const control = document.createElement('div');
    control.className = 'galeria-control';

    const puntos = fotos.map((f, i) => {
      const img = document.createElement('img');
      img.src = f.src;
      img.alt = f.alt;
      img.draggable = false;
      pista.appendChild(img);
      const b = document.createElement('button');
      b.className = 'galeria-punto';
      b.setAttribute('aria-label', 'Ver foto ' + (i + 1) + ' de ' + fotos.length);
      b.addEventListener('click', () => pista.scrollTo({ left: i * pista.clientWidth, behavior: menosMovimiento.matches ? 'auto' : 'smooth' }));
      control.appendChild(b);
      return b;
    });

    const marcar = () => {
      const i = Math.round(pista.scrollLeft / Math.max(1, pista.clientWidth));
      puntos.forEach((p, j) => p.setAttribute('aria-current', String(i === j)));
    };
    pista.addEventListener('scroll', marcar, { passive: true });

    // Arrastre con mouse en escritorio (en touch el swipe es nativo).
    let x0 = null;
    pista.addEventListener('pointerdown', (e) => { if (e.pointerType === 'mouse') x0 = e.clientX; });
    window.addEventListener('pointerup', (e) => {
      if (x0 === null) return;
      const dx = e.clientX - x0;
      x0 = null;
      if (Math.abs(dx) < 30) return;
      const i = Math.round(pista.scrollLeft / pista.clientWidth) + (dx < 0 ? 1 : -1);
      pista.scrollTo({ left: Math.max(0, Math.min(fotos.length - 1, i)) * pista.clientWidth, behavior: 'smooth' });
    });

    raiz.append(pista, control);
    contenedor.appendChild(raiz);
    marcar();
    return raiz;
  }

  window.Visor360 = { crear, galeria };
})();
