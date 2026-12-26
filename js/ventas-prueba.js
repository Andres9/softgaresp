(function () {
    'use strict';

    var contenedor = document.getElementById('productos-venta');
    var plantilla = document.getElementById('plantilla-producto-venta');
    var agregar = document.getElementById('agregar-producto-venta');
    var total = document.getElementById('total-venta');
    var formulario = document.getElementById('formulario-venta');
    var captura = document.getElementById('venta-formulario-captura');

    if (!contenedor || !plantilla || !agregar || !total || !formulario || !captura) return;

    var productoCaptura = captura.querySelector('.venta-producto');
    var selectorCaptura = captura.querySelector('.venta-inventario');
    var tablaVacia = document.getElementById('venta-tabla-vacia');

    var modalCobro = document.getElementById('venta-cobro-modal');
    var totalCobro = document.getElementById('venta-cobro-total');
    var efectivo = document.getElementById('venta-efectivo');
    var cambio = document.getElementById('venta-cambio');
    var avisoCobro = document.getElementById('venta-cobro-aviso');
    var confirmarCobro = document.getElementById('venta-confirmar-cobro');

    var totalCentavos = 0;
    var siguienteIndice = contenedor.querySelectorAll('.venta-producto').length;
    var formato = new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    });
    var instanciaModal = null;

    var reglasCategorias = {
        '1': { seccion: '4', factura: 'factura' },
        '2': { seccion: '4', factura: 'no' },
        '3': { seccion: '2', factura: 'factura' },
        '4': { seccion: '5', factura: 'no' },
        '5': { seccion: '1', factura: 'factura' },
        '6': { seccion: '1', factura: 'factura' },
        '7': { seccion: '1', factura: 'factura' },
        '8': { seccion: '1', factura: 'factura' },
        '9': { seccion: '1', factura: 'factura' },
        '10': { seccion: '1', factura: 'factura' },
        '11': { seccion: '5', factura: 'factura' },
        '12': { seccion: '4', factura: 'factura' },
        '13': { seccion: '1', factura: 'factura' },
        '14': { seccion: '1', factura: 'factura' },
        '15': { seccion: '1', factura: 'factura' },
        '16': { seccion: '1', factura: 'factura' },
        '17': { seccion: '1', factura: 'factura' },
        '18': { seccion: '1', factura: 'factura' },
        '19': { seccion: '1', factura: 'factura' },
        '20': { seccion: '1', factura: 'factura' },
        '21': { seccion: '2', factura: 'no' },
        '22': { seccion: '8', factura: 'no' }
    };

    function dineroCentavos(valor) {
        var numero = Number(valor);
        return Number.isFinite(numero) ? Math.round(numero * 100) : 0;
    }

    function mostrarDinero(centavos) {
        return formato.format(centavos / 100);
    }

    function campo(bloque, selector) {
        return bloque ? bloque.querySelector(selector) : null;
    }

    function valorCampo(bloque, selector) {
        var elemento = campo(bloque, selector);
        return elemento ? elemento.value.trim() : '';
    }

    function mostrarAviso(bloque, selector, mensaje) {
        var aviso = campo(bloque, selector);
        if (!aviso) return;
        aviso.textContent = mensaje || '';
        aviso.hidden = !mensaje;
    }

    function actualizarSelector(selector, valor, bloqueado) {
        if (!selector) return;
        selector.value = valor;
        selector.disabled = !!bloqueado;

        if (window.jQuery) {
            window.jQuery(selector).trigger('change.select2');
        }
    }

    function aplicarProductoInventario(cargarDatos) {
        if (!productoCaptura || !selectorCaptura) return true;

        var opcion = selectorCaptura.options[selectorCaptura.selectedIndex];
        var id = selectorCaptura.value;
        var wrappersManuales = captura.querySelectorAll('.venta-datos-manuales');
        var preview = campo(productoCaptura, '.venta-producto-preview');
        var categoria = id && opcion ? String(opcion.dataset.categoria || '') : '';
        var regla = reglasCategorias[categoria];

        mostrarAviso(productoCaptura, '.venta-categoria-aviso', '');

        if (!id) {
            delete productoCaptura.dataset.costoUnitarioInventario;
            wrappersManuales.forEach(function (wrapper) {
                wrapper.hidden = false;
            });
            actualizarSelector(campo(productoCaptura, '.venta-seccion'), valorCampo(productoCaptura, '.venta-seccion'), false);
            actualizarSelector(campo(productoCaptura, '.venta-factura'), valorCampo(productoCaptura, '.venta-factura') || 'no', false);

            if (preview) {
                preview.classList.remove('activo');
                var textoLibre = preview.querySelector('span');
                if (textoLibre) textoLibre.textContent = 'Previsualización del producto';
            }
            mostrarAviso(productoCaptura, '.venta-existencia-aviso', '');
            return true;
        }

        if (!regla) {
            mostrarAviso(productoCaptura, '.venta-categoria-aviso',
                'La categoría de este producto no tiene una configuración válida. No se puede agregar.');
            return false;
        }

        productoCaptura.dataset.costoUnitarioInventario = opcion.dataset.costo || '0';

        wrappersManuales.forEach(function (wrapper) {
            wrapper.hidden = true;
        });

        actualizarSelector(campo(productoCaptura, '.venta-seccion'), regla.seccion, true);
        actualizarSelector(campo(productoCaptura, '.venta-factura'), regla.factura, true);

        if (cargarDatos) {
            campo(productoCaptura, '.venta-descripcion').value = opcion.dataset.nombre || '';
            campo(productoCaptura, '.venta-precio').value = opcion.dataset.precio || '';
            campo(productoCaptura, '.venta-compra').value =
                (dineroCentavos(opcion.dataset.costo) *
                    Math.max(1, parseInt(valorCampo(productoCaptura, '.venta-cantidad'), 10) || 1) / 100).toFixed(2);
        }

        if (preview) {
            preview.classList.add('activo');
            var texto = preview.querySelector('span');
            if (texto) texto.textContent = opcion.dataset.nombre || 'Producto seleccionado';
        }

        actualizarCaptura();
        return true;
    }

    function actualizarCaptura() {
        if (!productoCaptura) return;

        var cantidad = parseInt(valorCampo(productoCaptura, '.venta-cantidad'), 10) || 0;
        var precio = dineroCentavos(valorCampo(productoCaptura, '.venta-precio'));
        var costoUnitario = productoCaptura.dataset.costoUnitarioInventario;
        var compra = costoUnitario !== undefined
            ? dineroCentavos(costoUnitario) * cantidad
            : dineroCentavos(valorCampo(productoCaptura, '.venta-compra'));

        var subtotal = precio * cantidad;
        var ganancia = subtotal - compra;

        var salidaGanancia = campo(productoCaptura, '.venta-ganancia');
        var salidaSubtotal = campo(productoCaptura, '.venta-subtotal');

        if (salidaGanancia) salidaGanancia.value = (ganancia / 100).toFixed(2);
        if (salidaSubtotal) salidaSubtotal.textContent = mostrarDinero(subtotal);

        if (selectorCaptura && selectorCaptura.value) {
            var opcion = selectorCaptura.options[selectorCaptura.selectedIndex];
            var existencia = parseInt(opcion.dataset.existencia, 10) || 0;
            var aviso = cantidad > existencia
                ? 'Existencia insuficiente. Disponibles: ' + existencia + '.'
                : '';
            mostrarAviso(productoCaptura, '.venta-existencia-aviso', aviso);
        } else {
            mostrarAviso(productoCaptura, '.venta-existencia-aviso', '');
        }
    }

    function actualizar() {
        var filas = Array.from(contenedor.querySelectorAll('.venta-producto'));
        totalCentavos = 0;

        filas.forEach(function (fila) {
            var cantidadInput = campo(fila, '.venta-cantidad');
            var precioInput = campo(fila, '.venta-precio');
            var compraInput = campo(fila, '.venta-compra');
            var gananciaInput = campo(fila, '.venta-ganancia');

            var cantidad = Math.max(0, parseInt(cantidadInput.value, 10) || 0);
            var precio = dineroCentavos(precioInput.value);
            var compra = dineroCentavos(compraInput.value);
            var subtotal = cantidad * precio;
            var ganancia = subtotal - compra;

            totalCentavos += subtotal;

            var salidaSubtotal = campo(fila, '.venta-subtotal');
            var salidaGanancia = campo(fila, '.venta-ganancia-visual');

            if (salidaSubtotal) salidaSubtotal.textContent = mostrarDinero(subtotal);
            if (salidaGanancia) salidaGanancia.textContent = mostrarDinero(ganancia);
            if (gananciaInput) gananciaInput.value = (ganancia / 100).toFixed(2);

            var idProducto = valorCampo(fila, '.venta-id-producto');
            var costoUnitario = fila.dataset.costoUnitario;

            if (idProducto && costoUnitario !== undefined && compraInput) {
                compraInput.value = (dineroCentavos(costoUnitario) * cantidad / 100).toFixed(2);
                compra = dineroCentavos(compraInput.value);
                ganancia = subtotal - compra;
                if (salidaGanancia) salidaGanancia.textContent = mostrarDinero(ganancia);
                if (gananciaInput) gananciaInput.value = (ganancia / 100).toFixed(2);
            }

            var existencia = fila.dataset.existencia;
            var avisoExistencia = campo(fila, '.venta-existencia-aviso');
            if (avisoExistencia && existencia !== undefined && cantidad > Number(existencia)) {
                avisoExistencia.hidden = false;
                avisoExistencia.textContent = 'Existencia insuficiente. Disponibles: ' + existencia + '.';
            } else if (avisoExistencia) {
                avisoExistencia.hidden = true;
            }
        });

        total.textContent = mostrarDinero(totalCentavos);

        if (tablaVacia) tablaVacia.hidden = filas.length > 0;
        agregar.disabled = filas.length >= 100;

        return filas;
    }

    function limpiarCaptura() {
        if (!productoCaptura) return;

        if (selectorCaptura) {
            selectorCaptura.value = '';
            if (window.jQuery) window.jQuery(selectorCaptura).trigger('change.select2');
        }

        delete productoCaptura.dataset.costoUnitarioInventario;

        campo(productoCaptura, '.venta-cantidad').value = '1';
        campo(productoCaptura, '.venta-descripcion').value = '';
        campo(productoCaptura, '.venta-precio').value = '';
        campo(productoCaptura, '.venta-ganancia').value = '0.00';
        campo(productoCaptura, '.venta-compra').value = '';
        campo(productoCaptura, '.venta-seccion').value = '';
        campo(productoCaptura, '.venta-factura').value = 'no';

        aplicarProductoInventario(false);
        actualizarCaptura();
        campo(productoCaptura, '.venta-cantidad').focus();
    }

    function validarCaptura() {
        var cantidad = Number(valorCampo(productoCaptura, '.venta-cantidad'));
        var descripcion = valorCampo(productoCaptura, '.venta-descripcion');
        var precioTexto = valorCampo(productoCaptura, '.venta-precio');
        var precio = Number(precioTexto);
        var compraTexto = valorCampo(productoCaptura, '.venta-compra');
        var seccion = valorCampo(productoCaptura, '.venta-seccion');

        if (!Number.isInteger(cantidad) || cantidad < 1 || cantidad > 2147483647) {
            alert('Captura una cantidad válida.');
            campo(productoCaptura, '.venta-cantidad').focus();
            return false;
        }

        if (!descripcion || descripcion.length > 50) {
            alert('La descripción es obligatoria y debe tener máximo 50 caracteres.');
            campo(productoCaptura, '.venta-descripcion').focus();
            return false;
        }

        if (precioTexto === '' || !Number.isFinite(precio) || precio < 0) {
            alert('Captura un precio unitario válido.');
            campo(productoCaptura, '.venta-precio').focus();
            return false;
        }

        if (compraTexto !== '' && (!Number.isFinite(Number(compraTexto)) || Number(compraTexto) < 0)) {
            alert('Captura un costo de compra válido.');
            campo(productoCaptura, '.venta-compra').focus();
            return false;
        }

        if (!selectorCaptura || !selectorCaptura.value) {
            if (!seccion) {
                alert('Selecciona la sección del producto o servicio.');
                campo(productoCaptura, '.venta-seccion').focus();
                return false;
            }
        } else {
            if (!aplicarProductoInventario(false)) {
                selectorCaptura.focus();
                return false;
            }

            var opcion = selectorCaptura.options[selectorCaptura.selectedIndex];
            var existencia = parseInt(opcion.dataset.existencia, 10) || 0;
            if (cantidad > existencia) {
                alert('No hay existencias suficientes. Disponibles: ' + existencia + '.');
                campo(productoCaptura, '.venta-cantidad').focus();
                return false;
            }
        }

        return true;
    }

    function agregarFila() {
        var filas = actualizar();

        if (filas.length >= 100) {
            alert('Una venta puede contener máximo 100 conceptos.');
            return;
        }

        if (!validarCaptura()) return;

        var cantidad = parseInt(valorCampo(productoCaptura, '.venta-cantidad'), 10);
        var descripcion = valorCampo(productoCaptura, '.venta-descripcion');
        var precio = Number(valorCampo(productoCaptura, '.venta-precio'));
        var idProducto = selectorCaptura ? selectorCaptura.value : '';
        var opcion = idProducto ? selectorCaptura.options[selectorCaptura.selectedIndex] : null;
        var costoUnitario = idProducto ? Number(opcion.dataset.costo || 0) : null;
        var compra = idProducto
            ? costoUnitario * cantidad
            : (Number(valorCampo(productoCaptura, '.venta-compra')) || 0);
        var seccion = valorCampo(productoCaptura, '.venta-seccion');
        var factura = valorCampo(productoCaptura, '.venta-factura') || 'no';

        if (idProducto) {
            var existente = filas.find(function (fila) {
                return valorCampo(fila, '.venta-id-producto') === idProducto &&
                    dineroCentavos(valorCampo(fila, '.venta-precio')) === dineroCentavos(precio);
            });

            if (existente) {
                var nuevaCantidad = (parseInt(valorCampo(existente, '.venta-cantidad'), 10) || 0) + cantidad;
                var existenciaMaxima = parseInt(opcion.dataset.existencia, 10) || 0;

                if (nuevaCantidad > existenciaMaxima) {
                    alert('La cantidad acumulada supera las existencias disponibles: ' + existenciaMaxima + '.');
                    return;
                }

                campo(existente, '.venta-cantidad').value = nuevaCantidad;
                if (existente.dataset.costoUnitario !== undefined) {
                    campo(existente, '.venta-compra').value =
                        (dineroCentavos(existente.dataset.costoUnitario) * nuevaCantidad / 100).toFixed(2);
                }
                actualizar();
                limpiarCaptura();
                return;
            }
        }

        var fragmento = plantilla.content.cloneNode(true);
        var filaNueva = fragmento.querySelector('.venta-producto');

        filaNueva.querySelectorAll('[name]').forEach(function (elemento) {
            elemento.name = elemento.name.replace(/__INDEX__/g, String(siguienteIndice));
        });

        campo(filaNueva, '.venta-cantidad').value = cantidad;
        campo(filaNueva, '.venta-descripcion').value = descripcion;
        campo(filaNueva, '.venta-precio').value = precio.toFixed(2);
        campo(filaNueva, '.venta-id-producto').value = idProducto;
        campo(filaNueva, '.venta-compra').value = compra.toFixed(2);
        campo(filaNueva, '.venta-seccion').value = seccion;
        campo(filaNueva, '.venta-factura').value = factura;

        if (idProducto) {
            filaNueva.dataset.existencia = opcion.dataset.existencia || '0';
            filaNueva.dataset.costoUnitario = String(costoUnitario);
            filaNueva.dataset.categoria = opcion.dataset.categoria || '';
        }

        contenedor.appendChild(fragmento);
        siguienteIndice++;

        actualizar();
        limpiarCaptura();
    }

    function actualizarCobro() {
        if (!efectivo || !confirmarCobro) return;

        var texto = efectivo.value.trim();
        var valido = /^(?:\d+)(?:\.\d{1,2})?$/.test(texto);
        var recibido = valido ? dineroCentavos(texto) : 0;
        var diferencia = recibido - totalCentavos;
        var suficiente = valido && texto !== '' && recibido >= totalCentavos;

        if (cambio) cambio.textContent = mostrarDinero(Math.max(0, diferencia));

        if (avisoCobro) {
            avisoCobro.textContent = !texto
                ? 'Ingresa el efectivo recibido.'
                : !valido
                    ? 'Ingresa un importe válido con máximo dos decimales.'
                    : !suficiente
                        ? 'El efectivo no es suficiente.'
                        : 'Efectivo suficiente.';
        }

        confirmarCobro.disabled = !suficiente || totalCentavos <= 0;
    }

    function abrirModalCobro() {
        if (!modalCobro) {
            alert('No se encontró el cuadro de cobro.');
            return;
        }

        if (totalCobro) totalCobro.textContent = mostrarDinero(totalCentavos);
        if (efectivo) efectivo.value = '';

        actualizarCobro();

        if (window.bootstrap && window.bootstrap.Modal) {
            instanciaModal = window.bootstrap.Modal.getOrCreateInstance(modalCobro);
            instanciaModal.show();
        } else if (window.jQuery) {
            window.jQuery(modalCobro).modal('show');
        } else {
            alert('No se pudo abrir el cuadro de cobro.');
        }
    }

    agregar.addEventListener('click', agregarFila);

    contenedor.addEventListener('input', function (evento) {
        var fila = evento.target.closest('.venta-producto');
        if (!fila) return;

        if (evento.target.classList.contains('venta-cantidad') &&
            fila.dataset.costoUnitario !== undefined) {
            var cantidad = Math.max(0, parseInt(evento.target.value, 10) || 0);
            campo(fila, '.venta-compra').value =
                (dineroCentavos(fila.dataset.costoUnitario) * cantidad / 100).toFixed(2);
        }

        actualizar();
    });

    contenedor.addEventListener('click', function (evento) {
        var boton = evento.target.closest('.venta-quitar');
        if (!boton) return;

        var fila = boton.closest('.venta-producto');
        if (fila) {
            fila.remove();
            actualizar();
        }
    });

    if (selectorCaptura) {
        selectorCaptura.addEventListener('change', function () {
            aplicarProductoInventario(true);
        });
    }

    captura.addEventListener('input', actualizarCaptura);

    captura.addEventListener('change', function (evento) {
        if (evento.target.classList.contains('venta-seccion') ||
            evento.target.classList.contains('venta-factura')) {
            actualizarCaptura();
        }
    });

    captura.addEventListener('keydown', function (evento) {
        if (evento.key !== 'Enter') return;

        var objetivo = evento.target;
        if (objetivo.tagName === 'SELECT') return;

        evento.preventDefault();

        if (objetivo.classList.contains('venta-cantidad')) {
            campo(productoCaptura, '.venta-descripcion').focus();
        } else if (objetivo.classList.contains('venta-descripcion')) {
            campo(productoCaptura, '.venta-precio').focus();
        } else if (objetivo.classList.contains('venta-precio')) {
            if (selectorCaptura && selectorCaptura.value) {
                agregarFila();
            } else {
                campo(productoCaptura, '.venta-compra').focus();
            }
        } else if (objetivo.classList.contains('venta-compra')) {
            campo(productoCaptura, '.venta-seccion').focus();
        }
    });

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();

        var filas = actualizar();

        if (filas.length === 0) {
            alert('Agrega al menos un producto o servicio antes de cobrar.');
            campo(productoCaptura, '.venta-cantidad').focus();
            return;
        }

        var invalida = filas.find(function (fila) {
            var cantidad = Number(valorCampo(fila, '.venta-cantidad'));
            var descripcion = valorCampo(fila, '.venta-descripcion');
            var precio = valorCampo(fila, '.venta-precio');
            var existencia = fila.dataset.existencia;

            return !Number.isInteger(cantidad) || cantidad < 1 ||
                !descripcion || descripcion.length > 50 ||
                precio === '' || !Number.isFinite(Number(precio)) ||
                (existencia !== undefined && cantidad > Number(existencia));
        });

        if (invalida) {
            alert('Revisa la cantidad, descripción, precio y existencias de los conceptos de la venta.');
            campo(invalida, '.venta-cantidad').focus();
            return;
        }

        abrirModalCobro();
    });

    if (efectivo) {
        efectivo.addEventListener('input', actualizarCobro);
        efectivo.addEventListener('keydown', function (evento) {
            if (evento.key === 'Enter' && confirmarCobro && !confirmarCobro.disabled) {
                evento.preventDefault();
                confirmarCobro.click();
            }
        });
    }

    if (confirmarCobro) {
        confirmarCobro.addEventListener('click', function () {
            actualizarCobro();
            if (confirmarCobro.disabled) return;

            confirmarCobro.disabled = true;
            confirmarCobro.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Procesando...';
            formulario.submit();
        });
    }

    if (modalCobro) {
        modalCobro.addEventListener('shown.bs.modal', function () {
            if (efectivo) efectivo.focus();
        });
    }

    document.addEventListener('keydown', function (evento) {
        if (!document.querySelector('.ventas-operacion')) return;
        if (evento.altKey || evento.shiftKey) return;

        if (evento.key === 'F4' && !evento.ctrlKey) {
            if (modalCobro && modalCobro.classList.contains('show')) return;
            evento.preventDefault();
            formulario.requestSubmit();
            return;
        }

        if (evento.key === 'Delete' && evento.ctrlKey) {
            var fila = evento.target.closest('.venta-producto');
            if (!fila || !contenedor.contains(fila)) return;

            evento.preventDefault();
            var botonQuitar = campo(fila, '.venta-quitar');
            if (botonQuitar) botonQuitar.click();
            return;
        }

        if (evento.key === 'F2' && !evento.ctrlKey) {
            if (evento.target.closest('.select2-container, [contenteditable="true"]')) return;
            evento.preventDefault();
            if (!agregar.disabled) agregar.click();
        }
    });

    Array.from(contenedor.querySelectorAll('.venta-producto')).forEach(function (fila) {
        var id = valorCampo(fila, '.venta-id-producto');
        if (!id || fila.dataset.existencia !== undefined) return;

        if (selectorCaptura) {
            var opcion = Array.from(selectorCaptura.options).find(function (item) {
                return item.value === id;
            });

            if (opcion) {
                fila.dataset.existencia = opcion.dataset.existencia || '0';
                fila.dataset.costoUnitario = opcion.dataset.costo || '0';
                fila.dataset.categoria = opcion.dataset.categoria || '';
            }
        }
    });

    actualizar();
    actualizarCaptura();
}());