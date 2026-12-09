/* Comportamiento compartido de las maquetas A y B (solo de muestra: no guarda nada). */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // ---- Color (mismo selector que el panel) ----
  var temas = ['dorado', 'esmeralda', 'atardecer', 'orquidea'];
  var t = null;
  try { t = localStorage.getItem('catalogo-ropa:tema'); } catch (e) {}
  if (temas.indexOf(t) >= 0) document.documentElement.setAttribute('data-tema', t);
  function marcarColor() {
    var actual = document.documentElement.getAttribute('data-tema');
    $$('.colores button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.tema === actual)); });
  }
  $$('.colores button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.documentElement.setAttribute('data-tema', b.dataset.tema);
      try { localStorage.setItem('catalogo-ropa:tema', b.dataset.tema); } catch (e) {}
      marcarColor();
    });
  });
  marcarColor();

  // ---- Vista previa de fotos (al elegir o soltar un archivo) ----
  $$('.zona-foto').forEach(function (zona) {
    var input = $('input[type=file]', zona);
    function mostrar(archivo) {
      if (!archivo) return;
      var url = URL.createObjectURL(archivo);
      var img = $('img', zona) || zona.insertBefore(document.createElement('img'), zona.firstChild);
      img.src = url; img.alt = 'Vista previa';
      var vacia = $('.vacia', zona); if (vacia) vacia.hidden = true;
      var estado = $('.estado', zona); if (estado) { estado.textContent = 'Se quitará el fondo al guardar'; estado.hidden = false; }
      // Las piezas que muestran la misma foto (vista previa del catálogo) se actualizan también.
      $$('[data-sigue="' + zona.dataset.foto + '"]').forEach(function (i) { i.src = url; });
    }
    input.addEventListener('change', function () { mostrar(input.files[0]); });
    ['dragenter', 'dragover'].forEach(function (ev) { zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.add('encima'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.remove('encima'); }); });
    zona.addEventListener('drop', function (e) { mostrar(e.dataTransfer.files[0]); });
  });

  // ---- Lo que se escribe se refleja en la vista previa ----
  $$('[data-refleja]').forEach(function (campo) {
    var destino = $$('[data-muestra="' + campo.dataset.refleja + '"]');
    function copiar() {
      var valor = campo.value.trim();
      destino.forEach(function (d) {
        if (d.dataset.formato === 'precio') d.textContent = 'Bs ' + (Number(valor.replace(',', '.')) || 0).toLocaleString('es-BO');
        else d.textContent = valor || d.dataset.vacio || '';
      });
    }
    campo.addEventListener('input', copiar);
    copiar();
  });
  $$('[data-alterna]').forEach(function (casilla) {
    var destino = $$('[data-segun="' + casilla.dataset.alterna + '"]');
    function aplicar() { destino.forEach(function (d) { d.hidden = !casilla.checked; }); }
    casilla.addEventListener('change', aplicar);
    aplicar();
  });

  // ---- Botones de la maqueta ----
  var aviso = $('.nota');
  $$('[data-maqueta]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.preventDefault();
      aviso.textContent = b.dataset.maqueta;
      clearTimeout(aviso._t);
      aviso._t = setTimeout(function () { aviso.textContent = aviso.dataset.original; }, 3500);
    });
  });
  if (aviso) aviso.dataset.original = aviso.textContent;
})();
