(function () {
    var pestanas = document.querySelector('.facturacion-pestanas');
    var botones = Array.from(pestanas.querySelectorAll('[role="tab"]'));
    var paneles = botones.map(function (boton) {
        return document.getElementById(boton.getAttribute('aria-controls'));
    });
    var formularioEjercicio = document.querySelector('.facturacion-ejercicio');

    function activar(indice) {
        botones.forEach(function (boton, posicion) {
            var seleccionado = posicion === indice;
            boton.setAttribute('aria-selected', String(seleccionado));
            boton.tabIndex = seleccionado ? 0 : -1;
            paneles[posicion].hidden = !seleccionado;
        });
        formularioEjercicio.action = 'facturacion.php#' + paneles[indice].id;
    }

    function seleccionarPorFragmento(desplazar) {
        var destino = document.getElementById(window.location.hash.slice(1));
        var panel = destino && destino.closest('[role="tabpanel"]');
        var indice = paneles.indexOf(panel);
        activar(indice < 0 ? 0 : indice);
        if (desplazar && destino && indice >= 0) {
            requestAnimationFrame(function () {
                var mensaje = document.querySelector('.facturacion-page > [role="status"]');
                (mensaje || destino).scrollIntoView();
            });
        }
    }

    botones.forEach(function (boton, indice) {
        boton.addEventListener('click', function () {
            activar(indice);
            var fragmento = '#' + paneles[indice].id;
            if (window.location.hash !== fragmento) {
                history.pushState(null, '', fragmento);
            }
        });
        boton.addEventListener('keydown', function (evento) {
            var siguiente;
            if (evento.key === 'ArrowRight') {
                siguiente = (indice + 1) % botones.length;
            } else if (evento.key === 'ArrowLeft') {
                siguiente = (indice + botones.length - 1) % botones.length;
            } else if (evento.key === 'Home') {
                siguiente = 0;
            } else if (evento.key === 'End') {
                siguiente = botones.length - 1;
            } else {
                return;
            }
            evento.preventDefault();
            botones[siguiente].focus();
            botones[siguiente].click();
        });
    });

    window.addEventListener('hashchange', function () {
        seleccionarPorFragmento(false);
    });
    window.addEventListener('popstate', function () {
        seleccionarPorFragmento(false);
    });
    seleccionarPorFragmento(true);
    pestanas.hidden = false;
}());
