document.addEventListener('DOMContentLoaded', function () {
    var menu = document.querySelector('.main-nav');
    if (!menu) return;
    var grupos = menu.querySelectorAll('.nav-grupo details');
    var botonMovil = document.querySelector('.menu-movil-boton');

    if (botonMovil) {
        document.body.classList.add('menu-listo');
        botonMovil.addEventListener('click', function () {
            var abierto = botonMovil.getAttribute('aria-expanded') !== 'true';
            botonMovil.setAttribute('aria-expanded', String(abierto));
            botonMovil.setAttribute('aria-label', abierto ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
            document.body.classList.toggle('menu-abierto', abierto);
        });
    }

    grupos.forEach(function (grupo) {
        grupo.addEventListener('toggle', function () {
            if (grupo.open) {
                grupos.forEach(function (otro) {
                    if (otro !== grupo) {
                        otro.open = false;
                    }
                });
            }
        });
    });

    document.addEventListener('click', function (evento) {
        if (!menu.contains(evento.target)) {
            grupos.forEach(function (grupo) {
                grupo.open = false;
            });
        }
    });

    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape') {
            var grupoAbierto = false;
            grupos.forEach(function (grupo) {
                if (grupo.open) {
                    grupoAbierto = true;
                    grupo.open = false;
                    grupo.querySelector('summary').focus();
                }
            });
            if (!grupoAbierto && botonMovil && botonMovil.getAttribute('aria-expanded') === 'true') {
                botonMovil.setAttribute('aria-expanded', 'false');
                botonMovil.setAttribute('aria-label', 'Abrir menú de navegación');
                document.body.classList.remove('menu-abierto');
                botonMovil.focus();
            }
        }
    });
});
