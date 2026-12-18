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

    function actualizar() {
        var suma = 0;
        var productos = contenedor.querySelectorAll('.venta-producto');
        productos.forEach(function (producto) {
            var cantidad = Number(producto.querySelector('.venta-cantidad').value) || 0;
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
        totalCobro.textContent = formato.format(totalCentavos / 100);
        efectivo.value = totalCentavos <= 0 ? '0.00' : '';
        actualizarCobro();
        bootstrap.Modal.getOrCreateInstance(modalCobro).show();
    });
    modalCobro.addEventListener('shown.bs.modal', function () { efectivo.focus(); });
    efectivo.addEventListener('input', actualizarCobro);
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
    contenedor.addEventListener('input', actualizar);
    contenedor.addEventListener('change', function (evento) {
        var selector = evento.target.closest('.venta-inventario');
        if (!selector) return;
        var producto = selector.closest('.venta-producto');
        var opcion = selector.options[selector.selectedIndex];
        if (!producto || !opcion) return;
        if (!selector.value) {
            var previewVacia = producto.querySelector('.venta-producto-preview span');
            if (previewVacia) previewVacia.textContent = 'Previsualización del producto';
            return;
        }
        producto.querySelector('input[name$="[descripcion]"]').value = (opcion.dataset.nombre || '').slice(0, 50);
        producto.querySelector('.venta-precio').value = Number(opcion.dataset.precio || 0).toFixed(2);
        var cantidad = Number(producto.querySelector('.venta-cantidad').value) || 0;
        producto.querySelector('.venta-compra').value = (Math.round(Number(opcion.dataset.costo || 0) * 100) * cantidad / 100).toFixed(2);
        var preview = producto.querySelector('.venta-producto-preview span');
        if (preview) preview.textContent = opcion.dataset.nombre || 'Previsualización del producto';
        actualizar();
    });
    if (window.jQuery) {
        window.jQuery(contenedor).on('change select2:select', '.venta-inventario', function () {
            var producto = this.closest('.venta-producto');
            var opcion = this.options[this.selectedIndex];
            if (!producto || !opcion || !opcion.dataset.nombre) {
                var previewSinProducto = producto ? producto.querySelector('.venta-producto-preview span') : null;
                if (previewSinProducto) previewSinProducto.textContent = 'Previsualización del producto';
                return;
            }
            producto.querySelector('input[name$="[descripcion]"]').value = opcion.dataset.nombre.slice(0, 50);
            producto.querySelector('.venta-precio').value = Number(opcion.dataset.precio || 0).toFixed(2);
            var cantidad = Number(producto.querySelector('.venta-cantidad').value) || 0;
            producto.querySelector('.venta-compra').value = (Math.round(Number(opcion.dataset.costo || 0) * 100) * cantidad / 100).toFixed(2);
            var preview = producto.querySelector('.venta-producto-preview span');
            if (preview) preview.textContent = opcion.dataset.nombre;
            actualizar();
        });
    }

    actualizar();
}());
