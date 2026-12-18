(function () {
    'use strict';

    var modalElemento = null;
    var modal = null;
    var alAceptar = null;

    function crearModal() {
        modalElemento = document.createElement('div');
        modalElemento.className = 'modal fade modal-confirmacion';
        modalElemento.tabIndex = -1;
        modalElemento.setAttribute('aria-hidden', 'true');
        modalElemento.innerHTML =
            '<div class="modal-dialog modal-dialog-centered">' +
            '<div class="modal-content">' +
            '<div class="modal-header"><h5 class="modal-title">Confirmar acción</h5>' +
            '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>' +
            '<div class="modal-body" data-confirmar-mensaje></div>' +
            '<div class="modal-footer">' +
            '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>' +
            '<button type="button" class="btn btn-danger" data-confirmar-aceptar>Aceptar</button>' +
            '</div></div></div>';
        document.body.appendChild(modalElemento);
        modal = new bootstrap.Modal(modalElemento);
        modalElemento.querySelector('[data-confirmar-aceptar]').addEventListener('click', function () {
            var accion = alAceptar;
            alAceptar = null;
            modal.hide();
            if (accion) {
                accion();
            }
        });
        modalElemento.addEventListener('hidden.bs.modal', function () {
            alAceptar = null;
        });
    }

    window.confirmarModal = function (mensaje, accion) {
        if (!modal) {
            crearModal();
        }
        modalElemento.querySelector('[data-confirmar-mensaje]').textContent = mensaje;
        alAceptar = accion;
        modal.show();
    };

    document.addEventListener('submit', function (evento) {
        var form = evento.target;
        if (!form.matches || !form.matches('form[data-confirmar]')) {
            return;
        }
        evento.preventDefault();
        window.confirmarModal(form.getAttribute('data-confirmar'), function () {
            form.submit();
        });
    }, true);
})();
