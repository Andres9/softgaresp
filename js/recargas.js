$(document).ready(function () {
    function alternarConcepto() {
        var esVenta = $('#recarga-tipo').val() === 'ingreso';
        $('#recarga-compania').prop({ disabled: !esVenta, hidden: !esVenta });
        $('#recarga-concepto').prop({ disabled: esVenta, hidden: esVenta });
    }
    $('#recarga-tipo').on('change', alternarConcepto);
    alternarConcepto();
    $('#tabla-recargas').DataTable({
        order: [],
        pageLength: 25,
        columnDefs: [{ targets: -1, orderable: false, searchable: false }],
        language: {
            lengthMenu: 'Mostrar _MENU_ registros',
            zeroRecords: 'No se encontraron resultados',
            emptyTable: 'No hay operaciones en este periodo.',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
            infoEmpty: 'Mostrando 0 registros',
            infoFiltered: '(filtrado de _MAX_ registros)',
            search: 'Buscar:',
            paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' }
        }
    });

    var modalElemento = document.getElementById('modal-editar-recarga');
    var modal = new bootstrap.Modal(modalElemento);

    $('#tabla-recargas').on('click', '.recarga-editar', function () {
        var datos = this.dataset;
        $('#editar-recarga-id').val(datos.id);
        $('#editar-recarga-fecha').val(datos.fecha);
        $('#editar-recarga-tipo').val(datos.tipo);
        $('#editar-recarga-concepto').val(datos.concepto);
        $('#editar-recarga-cantidad').val(datos.cantidad);
        $('#editar-recarga-importe').val(datos.importe);
        modal.show();
    });
});
