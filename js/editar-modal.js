(function () {
    'use strict';

    var modal = document.getElementById('modal-edicion-registro');
    var marco = document.getElementById('modal-edicion-contenido');
    var titulo = document.getElementById('modal-edicion-titulo');
    var dialogo = modal && modal.querySelector('.modal-dialog');
    if (!modal || !marco || !titulo || !dialogo || !window.bootstrap) return;

    var editores = {
        'editarClientes.php': { titulo: 'Editar cliente', destino: 'clientes.php' },
        'editarNotas.php': { titulo: 'Editar nota', destino: 'notaCliente.php' },
        'editarVentas.php': { titulo: 'Editar venta', destino: 'ventas.php' },
        'ticketVenta.php': { titulo: 'Ticket de venta', clase: 'ticket' },
        'pedido.php': { titulo: 'Editar pedido', parametro: 'editar', exito: 'actualizado', clase: 'pedido' },
        'cotizacion.php': { titulo: 'Editar cotización', parametro: 'editar', exito: 'actualizada', clase: 'cotizacion' },
        'usuarios.php': { titulo: 'Editar usuario', parametro: 'id', clase: 'usuario' },
        'perfil.php': { titulo: 'Editar perfil', clase: 'usuario' }
    };
    var editorActual = null;
    var enviado = false;

    document.addEventListener('click', function (evento) {
        var enlace = evento.target.closest('a[href]');
        if (!enlace || evento.defaultPrevented || evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
        var url = new URL(enlace.href, window.location.href);
        var nombre = url.pathname.split('/').pop();
        if (url.origin !== window.location.origin || !editores[nombre] ||
            (editores[nombre].parametro && !url.searchParams.has(editores[nombre].parametro))) return;
        evento.preventDefault();
        editorActual = editores[nombre];
        enviado = false;
        titulo.textContent = editorActual.titulo;
        marco.title = editorActual.titulo;
        dialogo.classList.toggle('modal-xl', editorActual.clase !== 'ticket');
        marco.src = url.href;
        bootstrap.Modal.getOrCreateInstance(modal).show();
    });

    marco.addEventListener('load', function () {
        if (!editorActual || marco.getAttribute('src') === 'about:blank') return;
        var documento;
        var ubicacion;
        try {
            documento = marco.contentDocument;
            ubicacion = marco.contentWindow.location;
        } catch (error) {
            return;
        }
        var direccion = new URL(ubicacion.href);
        var nombre = direccion.pathname.split('/').pop();
        if (nombre === 'index.php') {
            window.location.assign(ubicacion.href);
            return;
        }
        if (editorActual.clase === 'ticket') return;
        var guardado = editorActual.destino && nombre === editorActual.destino;
        guardado = guardado || (editorActual.exito && direccion.searchParams.has(editorActual.exito));
        guardado = guardado || (editorActual.clase === 'usuario' && documento && documento.querySelector('main > .alert-success'));
        if (enviado && guardado) {
            window.location.assign(ubicacion.href);
            return;
        }
        if (!documento || !documento.body) return;
        enviado = false;
        documento.documentElement.classList.add('modal-enmarcado');
        if (nombre === 'editarClientes.php' || nombre === 'editarNotas.php' || nombre === 'editarVentas.php') {
            documento.documentElement.classList.add('editor-clasico');
        }
        var estilo = documento.createElement('style');
        estilo.textContent = 'body{background:#fff;margin:0;padding:16px}body>h2{display:none}#registro{width:100%;max-width:none;margin:0;border:0;box-shadow:none;padding:0}' +
            '.site-header,.site-footer,.comercial-subnav{display:none!important}' +
            (editorActual.clase === 'pedido' ? '.pedido-hero,.pedido-history{display:none!important}.pedido-page{width:100%;max-width:none;margin:0}' : '') +
            (editorActual.clase === 'cotizacion' ? '.cotizacion-intro,.cotizacion-history,.cotizacion-conversion{display:none!important}.cotizacion-page{width:100%;max-width:none;margin:0}' : '') +
            (editorActual.clase === 'usuario' ? 'main.container{width:100%;max-width:none;padding:0!important}main.container>.d-flex,main.container>.card:last-child{display:none!important}' : '');
        documento.head.appendChild(estilo);
        if (!documento.querySelector('link[href*="css/modales.css"]')) {
            var estilosComunes = document.createElement('link');
            var hojaPrincipal = document.querySelector('link[href*="css/modales.css"]');
            estilosComunes.rel = 'stylesheet';
            estilosComunes.href = hojaPrincipal ? hojaPrincipal.href : new URL('css/modales.css', window.location.href).href;
            documento.head.appendChild(estilosComunes);
        }
        documento.addEventListener('submit', function (evento) { if (!evento.defaultPrevented) enviado = true; });
        documento.addEventListener('click', function (evento) {
            var enlace = evento.target.closest('a[href]');
            if (enlace && enlace.textContent.trim() === 'Cancelar edición') {
                evento.preventDefault();
                bootstrap.Modal.getOrCreateInstance(modal).hide();
            }
        });
    });

    modal.addEventListener('hidden.bs.modal', function () {
        editorActual = null;
        enviado = false;
        dialogo.classList.add('modal-xl');
        marco.src = 'about:blank';
    });
}());