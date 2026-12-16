document.addEventListener('DOMContentLoaded', function () {
    var menu = document.querySelector('.main-nav');
    var grupos = menu.querySelectorAll('.nav-grupo details');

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
            grupos.forEach(function (grupo) {
                if (grupo.open) {
                    grupo.open = false;
                    grupo.querySelector('summary').focus();
                }
            });
        }
    });
});
