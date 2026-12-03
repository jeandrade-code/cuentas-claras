/*
 * ==============================================================================
 * ARCHIVO : public/js/money-mask.js
 * QUÉ ES  : Máscara global para los campos de dinero en pesos colombianos.
 *           Muestra "1.000.000" mientras se escribe y envía "1000000".
 * CÓMO SE USA:
 *   <input type="text" inputmode="numeric" name="monto" data-money>
 *   - Cualquier input con data-money recibe el formato automáticamente.
 *   - Al enviar el formulario se quitan los puntos (y cualquier separador)
 *     para que el servidor reciba un entero.
 *   - Funciona con contenido dinámico (formularios ocultos, modales, etc.)
 *     porque los eventos se escuchan en document.
 * REGLA: este archivo es el ÚNICO formateador de dinero del lado del cliente.
 *   No agregues oninput="..." en las vistas.
 * ==============================================================================
 */
(function () {
  'use strict';

  var MAX_DIGITOS = 15;

  function soloDigitos(valor) {
    return String(valor == null ? '' : valor).replace(/\D/g, '').slice(0, MAX_DIGITOS);
  }

  function formatear(digitos) {
    if (!digitos) return '';
    return digitos.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function posicionTrasDigitos(texto, cantidad) {
    if (cantidad <= 0) return 0;

    var vistos = 0;
    for (var i = 0; i < texto.length; i++) {
      if (/\d/.test(texto.charAt(i))) {
        vistos++;
        if (vistos === cantidad) return i + 1;
      }
    }

    return texto.length;
  }

  function formatearInput(input) {
    var anterior = input.value;
    var caret = typeof input.selectionStart === 'number' ? input.selectionStart : anterior.length;
    var digitosAntes = soloDigitos(anterior.slice(0, caret)).length;
    var digitos = soloDigitos(anterior);
    var nuevo = formatear(digitos);

    if (nuevo === anterior) return;

    input.value = nuevo;

    try {
      var posicion = posicionTrasDigitos(nuevo, digitosAntes);
      input.setSelectionRange(posicion, posicion);
    } catch (e) {
      /* Algunos navegadores no permiten setSelectionRange en ciertos tipos. */
    }
  }

  function limpiarParaEnviar(input) {
    input.value = soloDigitos(input.value);
  }

  function inicializar() {
    document.querySelectorAll('[data-money]').forEach(function (input) {
      if (input.value) {
        input.value = formatear(soloDigitos(input.value));
      }
    });
  }

  document.addEventListener('input', function (evento) {
    var input = evento.target;

    if (input && input.matches && input.matches('[data-money]')) {
      formatearInput(input);
    }
  });

  // En fase de captura: el formulario se limpia antes de que cualquier otro
  // listener de submit lea o serialice los valores.
  document.addEventListener(
    'submit',
    function (evento) {
      var formulario = evento.target;

      if (!formulario || !formulario.querySelectorAll) return;

      formulario.querySelectorAll('[data-money]').forEach(limpiarParaEnviar);
    },
    true
  );

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializar);
  } else {
    inicializar();
  }
})();
