$(document).ready(function () {
    var tabla = $('#tabla-inventario').DataTable({
        pageLength: 25,
        order: [[1, 'asc']],
        columnDefs: [{ targets: -1, orderable: false, searchable: false }],
        language: {
            lengthMenu: 'Mostrar _MENU_ registros',
            zeroRecords: 'No se encontraron resultados',
            emptyTable: 'No hay productos registrados.',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ productos',
            infoEmpty: 'Mostrando 0 productos',
            infoFiltered: '(filtrado de _MAX_ productos)',
            search: 'Buscar:',
            paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' }
        }
    });

    var claveTab = 'inventario_pestana';
    var botonTab = document.getElementById(sessionStorage.getItem(claveTab) || '');
    if (botonTab) {
        bootstrap.Tab.getOrCreateInstance(botonTab).show();
    }
    $('#inv-pestanas button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
        sessionStorage.setItem(claveTab, this.id);
        tabla.columns.adjust();
    });

    $('#inv-filtro-categoria').on('change', function () {
        var valor = this.value;
        tabla.column(2).search(valor ? '^' + $.fn.dataTable.util.escapeRegex(valor) + '$' : '', true, false).draw();
    });

    function modal(id) {
        return bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    }

    function abrirProducto(datos) {
        var nuevo = !datos;
        datos = datos || {};
        $('#modal-inv-producto-titulo').text(nuevo ? 'Nuevo producto' : 'Editar producto');
        $('#inv-id').val(nuevo ? 0 : datos.id);
        $('#inv-codigo').val(datos.codigo || '');
        $('#inv-nombre').val(datos.nombre || '');
        $('#inv-categoria').val(datos.categoria && datos.categoria !== '0' ? datos.categoria : '');
        $('#inv-costo').val(datos.costo || 0);
        $('#inv-venta').val(datos.venta || 0);
        $('#inv-mayoreo').val(datos.mayoreo || 0);
        $('#inv-existencia').val(datos.existencia || 0).prop('disabled', !nuevo);
        $('#inv-existencia-ayuda').prop('hidden', nuevo);
        $('#inv-minimo').val(datos.minimo || 0);
        $('#inv-maximo').val(datos.maximo || 0);
        modal('modal-inv-producto').show();
    }

    $('#inv-nuevo').on('click', function () { abrirProducto(null); });
    $('#tabla-inventario').on('click', '.inv-editar', function () { abrirProducto(this.dataset); });

    $('#tabla-inventario').on('click', '.inv-stock', function () {
        $('#stock-id').val(this.dataset.id);
        $('#stock-nombre').text(this.dataset.nombre);
        $('#stock-actual').text(this.dataset.existencia);
        $('#stock-modo').val('entrada');
        $('#stock-cantidad').val('');
        $('#stock-nota').val('');
        modal('modal-inv-stock').show();
    });
    $('#stock-modo').on('change', function () {
        $('#stock-cantidad').attr('min', this.value === 'ajuste' ? 0 : 1);
    }).trigger('change');

    $('#inv-categoria-nueva').on('click', function () {
        $('#cat-id').val(0);
        $('#cat-nombre').val('');
        modal('modal-inv-categoria').show();
    });
    $('.inv-categoria-editar').on('click', function () {
        $('#cat-id').val(this.dataset.id);
        $('#cat-nombre').val(this.dataset.nombre);
        modal('modal-inv-categoria').show();
    });

});
