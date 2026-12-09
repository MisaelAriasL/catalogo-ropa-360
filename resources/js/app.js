import './bootstrap';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import Sortable from 'sortablejs';

Alpine.plugin(focus); // x-trap: el foco del teclado queda dentro de las ventanas de confirmación

/*
 * Piezas del panel con Alpine.js. Se usan en las vistas con x-data="nombre(...)".
 */

/** Lista de prendas: arrastrar para ordenar e interruptor visible/oculta. */
Alpine.data('listaPrendas', (urlOrden) => ({
    guardando: false,
    mensaje: '',

    init() {
        Sortable.create(this.$refs.filas, {
            handle: '[data-arrastrar]',
            animation: 150,
            ghostClass: 'opacity-40',
            onEnd: () => this.guardarOrden(),
        });
    },

    async guardarOrden() {
        const ids = [...this.$refs.filas.querySelectorAll('[data-id]')].map((fila) => Number(fila.dataset.id));
        this.guardando = true;
        try {
            await window.axios.post(urlOrden, { ids });
            this.avisar('Orden guardado ✓');
        } catch {
            this.avisar('No se pudo guardar el orden. Recarga la página.');
        } finally {
            this.guardando = false;
        }
    },

    async alternarVisible(boton) {
        try {
            const { data } = await window.axios.patch(boton.dataset.url, {}, { headers: { Accept: 'application/json' } });
            boton.setAttribute('aria-checked', String(data.visible));
            boton.closest('[data-id]').classList.toggle('opacity-50', !data.visible);
            this.avisar(data.visible ? 'Se muestra en el catálogo' : 'Quedó oculta');
        } catch {
            this.avisar('No se pudo cambiar. Recarga la página.');
        }
    },

    avisar(texto) {
        this.mensaje = texto;
        clearTimeout(this._t);
        this._t = setTimeout(() => { this.mensaje = ''; }, 2500);
    },
}));

/**
 * Fotos de la prenda en el formulario: vista previa al elegir el archivo y,
 * mientras el servidor quita el fondo, pregunta el estado cada 3 segundos.
 */
Alpine.data('fotosPrenda', (urlEstado, inicial) => ({
    fotos: inicial,       // { frente: {estado, error, url}, espalda: {...} }
    previas: {},          // vista previa local de lo recién elegido
    lado: 'frente',       // pestaña visible: frente / espalda
    encima: false,        // hay un archivo arrastrado encima del recuadro

    init() {
        if (this.procesando()) this.consultar();
    },

    procesando() {
        return Object.values(this.fotos || {}).some((f) => f && (f.estado === 'pendiente' || f.estado === 'procesando'));
    },

    /** Imagen a mostrar en el recuadro: la recién elegida o la guardada. */
    imagen(lado) {
        return this.previas[lado] || this.fotos?.[lado]?.url || null;
    },

    elegir(lado, evento) {
        const archivo = evento.target.files[0];
        this.previas[lado] = archivo ? URL.createObjectURL(archivo) : null;
    },

    /** Soltar una foto arrastrada: se pone en el campo de archivo y se muestra. */
    soltar(lado, evento) {
        this.encima = false;
        const archivos = evento.dataTransfer?.files;
        if (!archivos?.length || !archivos[0].type.startsWith('image/')) return;
        const campo = this.$refs[`archivo_${lado}`];
        campo.files = archivos;
        this.previas[lado] = URL.createObjectURL(archivos[0]);
    },

    async consultar() {
        if (!urlEstado) return;
        try {
            const { data } = await window.axios.get(urlEstado);
            this.fotos = data;
            // Ya procesada: se muestra la del servidor (sin fondo) en vez de la vista previa.
            Object.entries(data).forEach(([lado, f]) => { if (f.estado === 'lista') this.previas[lado] = null; });
        } catch { /* se reintenta */ }
        if (this.procesando()) setTimeout(() => this.consultar(), 3000);
    },
}));

/**
 * Marcar la vuelta en el video de Flow: un reproductor con deslizador y 5 botones para decir
 * en qué segundo está de frente, de perfil, de espaldas, del otro perfil y otra vez de frente.
 * O "Calcular solo" (para videos donde el modelo gira parejo).
 */
Alpine.data('marcarVuelta', ({ src = null, claves = null, modo = 'auto', maxMb = 100, enganchar = false } = {}) => ({
    src,
    modo,
    claves: claves ? [...claves] : [null, null, null, null, null],
    nombres: ['De frente', 'Perfil', 'De espaldas', 'Otro perfil', 'De frente otra vez'],
    angulos: [0, 90, 180, 270, 360],
    duracion: 0,
    tiempo: 0,
    reproduciendo: false,
    avisos: [],
    error: '',

    init() {
        const v = this.$refs.video;
        v.addEventListener('loadedmetadata', () => {
            this.duracion = v.duration;
            this.avisos = [];
            if (v.duration > 30.5) this.avisos.push(`El video dura ${Math.round(v.duration)} s: el máximo es 30 s.`);
            if (v.videoWidth && v.videoWidth < 720) this.avisos.push(`El video es chico (${v.videoWidth} px de ancho): se verá borroso. Descárgalo de Flow en 1080p.`);
        });
        v.addEventListener('timeupdate', () => { this.tiempo = v.currentTime; });
        v.addEventListener('play', () => { this.reproduciendo = true; });
        v.addEventListener('pause', () => { this.reproduciendo = false; });
        // Dentro de un formulario más grande (prenda nueva): se revisan los puntos al enviarlo.
        if (enganchar) this.$el.closest('form')?.addEventListener('submit', (e) => this.revisar(e));
    },

    /** Al elegir el archivo: se ve aquí mismo (todavía no se sube). */
    elegirArchivo(evento) {
        const archivo = evento.target.files[0];
        this.error = '';
        if (!archivo) return;
        if (archivo.size > maxMb * 1024 * 1024) {
            this.error = `El video pesa ${Math.round(archivo.size / 1048576)} MB: el máximo es ${maxMb} MB.`;
            evento.target.value = '';
            return;
        }
        this.src = URL.createObjectURL(archivo);
        this.claves = [null, null, null, null, null];
    },

    ir(segundo) {
        this.$refs.video.pause();
        this.$refs.video.currentTime = Math.min(Math.max(0, segundo), this.duracion || 0);
    },
    paso(cuadros) { this.ir(this.$refs.video.currentTime + cuadros / 24); },
    alternar() { const v = this.$refs.video; if (v.paused) v.play(); else v.pause(); },

    marcar(i) {
        this.claves[i] = Math.round(this.$refs.video.currentTime * 100) / 100;
        this.modo = 'manual';
        this.error = '';
    },

    formato(s) { return s === null || s === undefined ? '—' : `${Number(s).toFixed(2)} s`; },
    posicion(s) { return this.duracion ? `${(s / this.duracion) * 100}%` : '0%'; },
    completas() { return this.claves.every((c) => c !== null); },
    enOrden() { return this.claves.every((c, i) => i === 0 || c > this.claves[i - 1]); },

    enviando: false,

    /** Antes de enviar: si se marca a mano, tienen que estar los 5 puntos y en orden. */
    revisar(evento) {
        if (!this.src) return; // sin video elegido no hay nada que revisar
        if (this.modo === 'manual' && !this.completas()) this.error = 'Marca los 5 puntos de la vuelta, o elige "Calcular solo".';
        else if (this.modo === 'manual' && !this.enOrden()) this.error = 'Los puntos deben ir en orden: frente → perfil → espaldas → otro perfil → frente.';
        else { this.enviando = true; return; }
        evento.preventDefault();
    },
}));

/**
 * Mientras el servidor arma el giro: muestra el avance.
 * recargar = true → al terminar recarga la página (página del giro); false → solo avisa (formulario de la prenda).
 */
Alpine.data('estadoGiro', (url, inicial, recargar = true) => ({
    estado: inicial.estado,
    progreso: inicial.progreso,

    init() { setTimeout(() => this.consultar(), 2000); },

    async consultar() {
        try {
            const { data } = await window.axios.get(url);
            this.estado = data.estado;
            this.progreso = data.progreso;
            if (data.estado === 'listo' || data.estado === 'error') {
                if (recargar) window.location.reload();
                return;
            }
        } catch { /* se reintenta */ }
        setTimeout(() => this.consultar(), 2500);
    },
}));

window.Alpine = Alpine;

Alpine.start();
