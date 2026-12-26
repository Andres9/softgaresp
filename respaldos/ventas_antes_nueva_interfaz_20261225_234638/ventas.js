(function () {
    'use strict';

    var contenedor = document.getElementById('productos-venta');
    var plantilla = document.getElementById('plantilla-producto-venta');
    var agregar = document.getElementById('agregar-producto-venta');
    var total = document.getElementById('total-venta');
    if (!contenedor || !plantilla || !agregar || !total) return;

    var siguienteIndice = contenedor.querySelectorAll('.venta-producto').length;
    var formato = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    var formulario = document.getElementById('formulario-venta');
    var modalCobro = document.getElementById('venta-cobro-modal');
    var totalCobro = document.getElementById('venta-cobro-total');
    var efectivo = document.getElementById('venta-efectivo');
    var cambio = document.getElementById('venta-cambio');
    var avisoCobro = document.getElementById('venta-cobro-aviso');
    var confirmarCobro = document.getElementById('venta-confirmar-cobro');
    var totalCentavos = 0;
    var existenciasInsuficientes = false;

    function actualizarCompraInventario(producto) {
        var costoUnitario = producto.dataset.costoUnitarioInventario;
        if (costoUnitario === undefined) return;

        var cantidad = Number(producto.querySelector('.venta-cantidad').value) || 0;
        var costoCentavos = Math.round(Number(costoUnitario) * 100);

        producto.querySelector('.venta-compra').value =
            (costoCentavos * cantidad / 100).toFixed(2);
    }

    function actualizar() {
        var suma = 0;
        existenciasInsuficientes = false;
        var productos = contenedor.querySelectorAll('.venta-producto');
        productos.forEach(function (producto) {
            var cantidad = Number(producto.querySelector('.venta-cantidad').value) || 0;
            var selectorInventario = producto.querySelector('.venta-inventario');
            var opcionInventario = selectorInventario && selectorInventario.selectedOptions[0];
            var avisoExistencia = producto.querySelector('.venta-existencia-aviso');

            if (selectorInventario && selectorInventario.value && opcionInventario) {
                var disponible = Number(opcionInventario.dataset.existencia) || 0;

                if (cantidad > disponible) {
                    existenciasInsuficientes = true;
                    if (avisoExistencia) {
                        avisoExistencia.textContent =
                            'Existencia insuficiente. Disponibles: ' + disponible +
                            '. Solicitados: ' + cantidad + '.';
                        avisoExistencia.hidden = false;
                    }
                } else if (avisoExistencia) {
                    avisoExistencia.textContent = '';
                    avisoExistencia.hidden = true;
                }
            } else if (avisoExistencia) {
                avisoExistencia.textContent = '';
                avisoExistencia.hidden = true;
            }

            var precio = Number(producto.querySelector('.venta-precio').value) || 0;
            var compra = Number(producto.querySelector('.venta-compra').value) || 0;
            var subtotal = cantidad * Math.round(precio * 100);
            suma += subtotal;
            producto.querySelector('.venta-subtotal').textContent = formato.format(subtotal / 100);
            producto.querySelector('.venta-ganancia').value =
                (compra !== 0 ? (subtotal - Math.round(compra * 100)) / 100 : 0).toFixed(2);
            producto.querySelector('.venta-quitar').disabled = productos.length === 1;
        });
        totalCentavos = suma;
        total.textContent = formato.format(suma / 100);
        agregar.disabled = productos.length >= 100;
    }

    function actualizarCobro() {
        var texto = efectivo.value.trim();
        var valido = /^(?:\d+)(?:\.\d{1,2})?$/.test(texto);
        var recibido = valido ? Math.round(Number(texto) * 100) : 0;
        valido = valido && Number.isSafeInteger(recibido);
        var suficiente = valido && recibido >= Math.max(0, totalCentavos);
        cambio.textContent = formato.format(suficiente ? (recibido - Math.max(0, totalCentavos)) / 100 : 0);
        avisoCobro.textContent = totalCentavos < 0 ? 'Este registro es un ajuste con total negativo.' :
            (texto !== '' && !suficiente ? 'Ingresa un importe válido que cubra el total.' : '');
        confirmarCobro.disabled = !suficiente;
    }

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        actualizar();
        if (existenciasInsuficientes) {
            var primerExcedido = Array.prototype.find.call(
                contenedor.querySelectorAll('.venta-producto'),
                function (producto) {
                    var selector = producto.querySelector('.venta-inventario');
                    var opcion = selector && selector.selectedOptions[0];
                    var cantidad = Number(producto.querySelector('.venta-cantidad').value) || 0;
                    return selector && selector.value && opcion &&
                        cantidad > (Number(opcion.dataset.existencia) || 0);
                }
            );

            if (primerExcedido) {
                var campoCantidad = primerExcedido.querySelector('.venta-cantidad');
                campoCantidad.focus();
                campoCantidad.select();
            }
            return;
        }
        totalCobro.textContent = formato.format(totalCentavos / 100);
        efectivo.value = totalCentavos <= 0 ? '0.00' : '';
        actualizarCobro();
        bootstrap.Modal.getOrCreateInstance(modalCobro).show();
    });
    modalCobro.addEventListener('shown.bs.modal', function () { efectivo.focus(); });
    efectivo.addEventListener('input', actualizarCobro);
    efectivo.addEventListener('keydown', function (evento) {
        if (evento.key !== 'Enter') return;
        evento.preventDefault();
        actualizarCobro();
        if (!confirmarCobro.disabled) {
            confirmarCobro.click();
        }
    });
    confirmarCobro.addEventListener('click', function () {
        actualizarCobro();
        if (confirmarCobro.disabled) return;
        confirmarCobro.disabled = true;
        formulario.submit();
    });

    agregar.addEventListener('click', function () {
        var fragmento = plantilla.content.cloneNode(true);
        fragmento.querySelectorAll('[name]').forEach(function (campo) {
            campo.name = campo.name.replace('__INDEX__', siguienteIndice);
        });
        siguienteIndice++;
        var producto = fragmento.querySelector('.venta-producto');
        contenedor.appendChild(fragmento);
        if (window.inicializarSelectores) {
            window.inicializarSelectores(producto.querySelectorAll('select.select'));
        }
        actualizar();
        producto.querySelector('.venta-cantidad').focus();
    });

    contenedor.addEventListener('click', function (evento) {
        var boton = evento.target.closest('.venta-quitar');
        if (!boton || contenedor.querySelectorAll('.venta-producto').length <= 1) return;
        var producto = boton.closest('.venta-producto');
        if (window.jQuery && window.jQuery.fn.select2) {
            window.jQuery(producto).find('select.select2-hidden-accessible').select2('destroy');
        }
        producto.remove();
        actualizar();
    });
    function enfocarSiguienteProducto(productoActual) {
        var productos = Array.prototype.slice.call(
            contenedor.querySelectorAll('.venta-producto')
        );

        var indice = productos.indexOf(productoActual);
        var siguiente = productos[indice + 1];

        if (!siguiente) {
            agregar.click();
            productos = Array.prototype.slice.call(
                contenedor.querySelectorAll('.venta-producto')
            );
            siguiente = productos[indice + 1];
        }

        if (siguiente) {
            siguiente.querySelector('.venta-cantidad').focus();
        }
    }

    contenedor.addEventListener('keydown', function (evento) {
        if (evento.key !== 'Enter') return;

        var campo = evento.target;
        var producto = campo.closest('.venta-producto');

        if (!producto) return;

        if (campo.classList.contains('venta-cantidad')) {
            evento.preventDefault();
            var precio = producto.querySelector('.venta-precio');
            precio.focus();
            precio.select();
            return;
        }

        if (campo.classList.contains('venta-precio')) {
            evento.preventDefault();

            if (producto.dataset.costoUnitarioInventario !== undefined) {
                enfocarSiguienteProducto(producto);
            } else {
                var compra = producto.querySelector('.venta-compra');
                compra.focus();
                compra.select();
            }
            return;
        }

        if (campo.classList.contains('venta-compra')) {
            evento.preventDefault();
            enfocarSiguienteProducto(producto);
        }
    });

    contenedor.addEventListener('input', function (evento) {
        var cantidad = evento.target.closest('.venta-cantidad');

        if (cantidad) {
            actualizarCompraInventario(cantidad.closest('.venta-producto'));
        }

        actualizar();
    });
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

    function actualizarSelector(selector, valor, bloqueado) {
        if (!selector) return;
        selector.value = valor;
        selector.disabled = bloqueado;

        if (window.jQuery && window.jQuery.fn.select2) {
            window.jQuery(selector).trigger('change.select2');
        }
    }

    function aplicarProductoInventario(selector, cargarDatos) {
        var producto = selector.closest('.venta-producto');
        var opcion = selector.options[selector.selectedIndex];
        if (!producto || !opcion) return;

        var seccion = producto.querySelector('.venta-seccion');
        var factura = producto.querySelector('.venta-factura');
        var aviso = producto.querySelector('.venta-categoria-aviso');
        var indicadorExistencia = producto.querySelector('.venta-existencia-disponible');

        if (indicadorExistencia) {
            if (selector.value) {
                var disponible = Number(opcion.dataset.existencia) || 0;
                indicadorExistencia.textContent =
                    'Disponible: ' + disponible +
                    (disponible === 1 ? ' unidad' : ' unidades');
                indicadorExistencia.hidden = false;
            } else {
                indicadorExistencia.textContent = '';
                indicadorExistencia.hidden = true;
            }
        }
        var preview = producto.querySelector('.venta-producto-preview span');
        var compra = producto.querySelector('.venta-compra');
        var ganancia = producto.querySelector('.venta-ganancia');

        var contenedorCompra = compra.closest('.col-md-4');
        var contenedorGanancia = ganancia.closest('.col-md-4');

        if (contenedorCompra) contenedorCompra.hidden = !!selector.value;
        if (contenedorGanancia) contenedorGanancia.hidden = !!selector.value;

        var contenedorSeccion = seccion.closest('.col-md-6');
        var contenedorFactura = factura.closest('.col-md-6');

        if (contenedorSeccion) contenedorSeccion.hidden = !!selector.value;
        if (contenedorFactura) contenedorFactura.hidden = !!selector.value;

        if (!selector.value) {
            delete producto.dataset.costoUnitarioInventario;
            actualizarSelector(seccion, seccion.value, false);
            actualizarSelector(factura, factura.value, false);
            if (aviso) {
                aviso.hidden = true;
                aviso.textContent = '';
            }
            if (preview) preview.textContent = 'Previsualización del producto';
            return true;
        }

        var regla = reglasCategorias[opcion.dataset.categoria];

        if (!regla) {
            actualizarSelector(seccion, seccion.value, true);
            actualizarSelector(factura, factura.value, true);

            if (aviso) {
                aviso.textContent = 'Este producto no tiene una categoría válida. Asígnale una categoría en el inventario o selecciona Venta libre para registrarlo manualmente.';
                aviso.hidden = false;
            }
            return false;
        }

        producto.dataset.costoUnitarioInventario =
            String(Number(opcion.dataset.costo || 0));

        actualizarSelector(seccion, regla.seccion, true);
        actualizarSelector(factura, regla.factura, true);

        if (aviso) {
            aviso.hidden = true;
            aviso.textContent = '';
        }

        if (cargarDatos) {
            producto.querySelector('input[name$="[descripcion]"]').value =
                (opcion.dataset.nombre || '').slice(0, 50);
            producto.querySelector('.venta-precio').value =
                Number(opcion.dataset.precio || 0).toFixed(2);

            var cantidad = Number(producto.querySelector('.venta-cantidad').value) || 0;
            producto.querySelector('.venta-compra').value =
                (Math.round(Number(opcion.dataset.costo || 0) * 100) * cantidad / 100).toFixed(2);
        }

        if (preview) {
            preview.textContent = opcion.dataset.nombre || 'Previsualización del producto';
        }

        actualizar();
        return true;
    }

    function unificarProductoDuplicado(selector) {
        var productoNuevo = selector.closest('.venta-producto');
        var precioNuevo = Math.round(Number(productoNuevo.querySelector('.venta-precio').value) * 100);
        var cantidadNueva = Number(productoNuevo.querySelector('.venta-cantidad').value) || 0;
        var productos = contenedor.querySelectorAll('.venta-producto');

        for (var i = 0; i < productos.length; i++) {
            var existente = productos[i];
            if (existente === productoNuevo) continue;

            var selectorExistente = existente.querySelector('.venta-inventario');
            if (!selectorExistente || selectorExistente.value !== selector.value) continue;

            var precioExistente = Math.round(Number(existente.querySelector('.venta-precio').value) * 100);
            if (precioExistente !== precioNuevo) continue;

            var campoCantidad = existente.querySelector('.venta-cantidad');
            campoCantidad.value = (Number(campoCantidad.value) || 0) + cantidadNueva;

            actualizarCompraInventario(existente);

            if (window.jQuery && window.jQuery.fn.select2) {
                window.jQuery(productoNuevo).find('select.select2-hidden-accessible').select2('destroy');
            }

            productoNuevo.remove();
            actualizar();

            campoCantidad.focus();
            campoCantidad.select();
            return true;
        }

        return false;
    }

    if (window.jQuery) {
        window.jQuery(contenedor).on('change', '.venta-inventario', function () {
            if (!this.value) {
                aplicarProductoInventario(this, false);
                return;
            }

            if (aplicarProductoInventario(this, true)) {
                if (unificarProductoDuplicado(this)) return;

                var campoCantidad = this.closest('.venta-producto').querySelector('.venta-cantidad');
                setTimeout(function () {
                    campoCantidad.focus();
                    campoCantidad.select();
                }, 150);
            }
        });
    } else {
        contenedor.addEventListener('change', function (evento) {
            var selector = evento.target.closest('.venta-inventario');
            if (!selector) return;
            if (!selector.value) {
                aplicarProductoInventario(selector, false);
                return;
            }

            if (aplicarProductoInventario(selector, true)) {
                if (unificarProductoDuplicado(selector)) return;

                selector.closest('.venta-producto').querySelector('.venta-cantidad').focus();
            }
        });
    }

    contenedor.querySelectorAll('.venta-inventario').forEach(function (selector) {
        aplicarProductoInventario(selector, false);
    });
    var formulario = document.querySelector('#formulario-venta');

    if (formulario) {
        formulario.addEventListener('submit', function (evento) {
            var productoInvalido = Array.from(
                contenedor.querySelectorAll('.venta-inventario')
            ).some(function (selector) {
                if (!selector.value) return false;
                var opcion = selector.options[selector.selectedIndex];
                return !opcion || !reglasCategorias[opcion.dataset.categoria];
            });

            if (productoInvalido) {
                evento.preventDefault();
                alert('No se puede registrar la venta: hay un producto del inventario sin categoría válida. Asígnale una categoría o cambia ese renglón a Venta libre.');
            }
        });
    }
    document.addEventListener('keydown', function (evento) {
        if (!document.querySelector('.ventas-operacion')) return;
        if (evento.altKey || evento.shiftKey) return;

        if (evento.key === 'F4' && !evento.ctrlKey) {
            if (modalCobro.classList.contains('show')) return;
            evento.preventDefault();
            formulario.requestSubmit();
            return;
        }

        if (evento.key === 'Delete' && evento.ctrlKey) {
            var productoActual = evento.target.closest('.venta-producto');

            if (!productoActual) return;

            evento.preventDefault();

            var botonQuitar = productoActual.querySelector('.venta-quitar');

            if (botonQuitar && !botonQuitar.disabled) {
                botonQuitar.click();
            }

            return;
        }

        if (evento.key !== 'F2' || evento.ctrlKey) return;

        var elemento = evento.target;

        if (elemento.closest('.select2-container, [contenteditable="true"]')) return;

        evento.preventDefault();


        if (!agregar.disabled) {
            agregar.click();
        }
    });

    actualizar();
}());
