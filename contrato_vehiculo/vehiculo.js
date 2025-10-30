$(document).ready(inicio);

var tabla;

function inicio() {
    tablaRegistro();
    crearDialogosAuxiliares();
    crearDialogoVehiculo();
}

// Mostrar errores copiables
function mostrarError(mensaje) {
    console.error(mensaje);
    if ($('#errorBox').length === 0) {
        $('body').append(`
            <div id="errorBox" style="
                position: fixed;
                bottom: 20px;
                right: 20px;
                background: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
                padding: 15px;
                border-radius: 5px;
                z-index: 9999;
                max-width: 400px;
                font-family: monospace;
                font-size: 13px;
                white-space: pre-wrap;
                box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            ">
                <strong>⚠️ Error:</strong>
                <pre style="margin: 5px 0; white-space: pre-wrap;"></pre>
                <button id="errorBoxClose" style="float:right; background:#dc3545; color:white; border:none; padding:2px 6px; cursor:pointer;">Cerrar</button>
                <div style="clear:both;"></div>
            </div>
        `);
        $('#errorBoxClose').on('click', function(){ $('#errorBox').remove(); });
    }
    $('#errorBox pre').text(mensaje);
}

// Toast de éxito centrado arriba usando SweetAlert2
function showSuccess(mensaje) {
    Swal.fire({
        position: 'top',
        icon: 'success',
        title: mensaje,
        showConfirmButton: false,
        timer: 1500,
        toast: true
    });
}

// Mixin para confirmaciones con botones estilo Bootstrap
function getSwalBootstrapMixin() {
    return Swal.mixin({
        customClass: {
            confirmButton: "btn btn-success",
            cancelButton: "btn btn-danger"
        },
        buttonsStyling: false
    });
}

// Inicializar máscaras y restricciones de inputs del diálogo de vehículo
function initVehiculoInputs() {
    if ($('#placa').length > 0 && typeof $.fn.inputmask === 'function') {
        $('#placa').inputmask({
            mask: 'AAA-9999',
            definitions: {
                'A': {
                    validator: "[A-Za-z]",
                    casing: "upper"
                }
            },
            placeholder: '_',
            greedy: false,
            autoUnmask: false
        });
    }

    const cap = $('#capacidad_pasajeros');
    if (cap.length > 0) {
        cap.attr('min', 0).attr('step', 1);

        cap.on('wheel', function(e) { e.preventDefault(); });
        cap.on('keydown', function(e) {
            if (e.key === '-' || e.key === 'Subtract') e.preventDefault();
        });
        cap.on('input change', function() {
            let v = parseInt($(this).val(), 10);
            if (isNaN(v) || v < 0) $(this).val(0);
        });
    }
}

function crearDialogosAuxiliares() {
    if ($('#dialog_tipo').length === 0) {
        $('body').append(`
            <div id="dialog_tipo" title="Nuevo Tipo de Vehículo" style="display:none;">
                <form id="form_nuevo_tipo">
                    <div class="form-group">
                        <label for="nombre_tipo_nuevo">Nombre</label>
                        <input type="text" id="nombre_tipo_nuevo" class="form-control" required />
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <button type="button" class="btn btn-secondary" id="btn_cancelar_tipo">Cancelar</button>
                </form>
            </div>
        `);
    }

    $('#dialog_tipo').dialog({
        autoOpen: false,
        modal: true,
        width: 350,
        draggable: true,
        resizable: false,
        position: { my: 'center', at: 'center', of: window },
        closeText: "Cerrar",
        close: function () {
            $('#form_nuevo_tipo')[0].reset();
        }
    });

    $('#dialog_tipo').parent().find('.ui-dialog-titlebar-close').show();

    $('#form_nuevo_tipo').submit(function (e) {
        e.preventDefault();
        let nombre = $('#nombre_tipo_nuevo').val().trim();
        if (!nombre) return;

        $.ajax({
            url: 'procesosTipoVehiculo.php',
            method: 'POST',
            data: { oper: 'add', nombre_tv: nombre },
            dataType: 'json',
            success: function (data) {
                if (data && data.success) {
                    $('#dialog_tipo').dialog('close');
                    showSuccess('Tipo guardado.');
                    cargarSelects(function() {
                        if (data.id) $('#id_tipo_vehiculo').val(data.id);
                    });
                    tabla.ajax.reload(null, false);
                } else {
                    mostrarError('Error al guardar tipo: ' + JSON.stringify(data, null, 2));
                }
            },
            error: function (xhr) {
                mostrarError('Error al guardar tipo (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
            }
        });
    });

    $('#btn_cancelar_tipo').click(function () {
        $('#dialog_tipo').dialog('close');
    });

    if ($('#dialog_marca').length === 0) {
        $('body').append(`
            <div id="dialog_marca" title="Nueva Marca de Vehículo" style="display:none;">
                <form id="form_nueva_marca">
                    <div class="form-group">
                        <label for="nombre_marca_nueva">Nombre</label>
                        <input type="text" id="nombre_marca_nueva" class="form-control" required />
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <button type="button" class="btn btn-secondary" id="btn_cancelar_marca">Cancelar</button>
                </form>
            </div>
        `);
    }

    $('#dialog_marca').dialog({
        autoOpen: false,
        modal: true,
        width: 350,
        draggable: true,
        resizable: false,
        position: { my: 'center', at: 'center', of: window },
        closeText: "Cerrar",
        close: function () {
            $('#form_nueva_marca')[0].reset();
        }
    });

    $('#dialog_marca').parent().find('.ui-dialog-titlebar-close').show();

    $('#form_nueva_marca').submit(function (e) {
        e.preventDefault();
        let nombre = $('#nombre_marca_nueva').val().trim();
        if (!nombre) return;

        $.ajax({
            url: 'procesosMarcaVehiculo.php',
            method: 'POST',
            data: { oper: 'add', nombre_m: nombre },
            dataType: 'json',
            success: function (data) {
                if (data && data.success) {
                    $('#dialog_marca').dialog('close');
                    showSuccess('Marca guardada.');
                    cargarSelects(function() {
                        if (data.id) $('#id_marca').val(data.id);
                    });
                    tabla.ajax.reload(null, false);
                } else {
                    mostrarError('Error al guardar marca: ' + JSON.stringify(data, null, 2));
                }
            },
            error: function (xhr) {
                mostrarError('Error al guardar marca (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
            }
        });
    });

    $('#btn_cancelar_marca').click(function () {
        $('#dialog_marca').dialog('close');
    });
}

function crearDialogoVehiculo() {
    if ($('#vehiculo_dialog').length === 0) {
        $('body').append(`
            <div id="vehiculo_dialog" title="Agregar / Modificar Vehículo" style="display:none;">
                <form id="form_vehiculo">
                    <input type="hidden" id="id_vehiculo" name="id_vehiculo" />
                    <div class="form-group">
                        <label for="placa">Placa</label>
                        <input type="text" id="placa" name="placa" class="form-control" required />
                    </div>
                    <div class="form-group">
                        <label for="id_tipo_vehiculo">Tipo Vehículo</label>
                        <div class="input-group">
                            <select id="id_tipo_vehiculo" name="id_tipo_vehiculo" class="form-control" required></select>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="btn_add_tipo">+</button>
                                <button class="btn btn-outline-danger" type="button" id="btn_del_tipo">-</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="id_marca">Marca</label>
                        <div class="input-group">
                            <select id="id_marca" name="id_marca" class="form-control" required></select>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="btn_add_marca">+</button>
                                <button class="btn btn-outline-danger" type="button" id="btn_del_marca">-</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="anio">Año</label>
                        <input type="number" id="anio" name="anio" class="form-control" required />
                    </div>
                    <div class="form-group">
                        <label for="modelo">Modelo</label>
                        <input type="text" id="modelo" name="modelo" class="form-control" required />
                    </div>
                    <div class="form-group">
                        <label for="capacidad_pasajeros">Capacidad Pasajeros</label>
                        <input type="number" id="capacidad_pasajeros" name="capacidad_pasajeros" class="form-control" required min="0" step="1" />
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <button type="button" class="btn btn-secondary" id="btn_cancelar">Cancelar</button>
                </form>
            </div>
        `);

        initVehiculoInputs();
    }

    cargarSelects();

    $('#btn_add_tipo').click(function () {
        $('#form_nuevo_tipo')[0].reset();
        $('#dialog_tipo').dialog('open');
        $('#dialog_tipo').parent().css('z-index', 3000);
    });

    $('#btn_add_marca').click(function () {
        $('#form_nueva_marca')[0].reset();
        $('#dialog_marca').dialog('open');
        $('#dialog_marca').parent().css('z-index', 3000);
    });

    $('#btn_del_tipo').click(function () {
        let idTipo = $('#id_tipo_vehiculo').val();
        let nombreTipo = $('#id_tipo_vehiculo option:selected').text();
        if (!idTipo) {
            Swal.fire({ position: 'top', icon: 'info', title: 'Seleccione un tipo para eliminar.', showConfirmButton: false, timer: 1500, toast: true });
            return;
        }

        const swalMixin = getSwalBootstrapMixin();
        swalMixin.fire({
            title: "¿Está seguro?",
            text: `Se eliminará el tipo "${nombreTipo}". Esta acción puede fallar si existen vehículos asociados.`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Sí, eliminar",
            cancelButtonText: "No, cancelar",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'procesosTipoVehiculo.php',
                    method: 'POST',
                    data: { oper: 'del', id: idTipo },
                    dataType: 'json',
                    success: function (data) {
                        if (data && data.success) {
                            swalMixin.fire('Eliminado', 'Tipo eliminado correctamente.', 'success');
                            cargarSelects();
                            tabla.ajax.reload(null, false);
                        } else {
                            mostrarError('Error al eliminar tipo: ' + JSON.stringify(data, null, 2));
                        }
                    },
                    error: function (xhr) {
                        mostrarError('Error al eliminar tipo (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                swalMixin.fire('Cancelado', 'El tipo no fue eliminado.', 'error');
            }
        });
    });

    $('#btn_del_marca').click(function () {
        let idMarca = $('#id_marca').val();
        let nombreMarca = $('#id_marca option:selected').text();
        if (!idMarca) {
            Swal.fire({ position: 'top', icon: 'info', title: 'Seleccione una marca para eliminar.', showConfirmButton: false, timer: 1500, toast: true });
            return;
        }

        const swalMixin = getSwalBootstrapMixin();
        swalMixin.fire({
            title: "¿Está seguro?",
            text: `Se eliminará la marca "${nombreMarca}". Esta acción puede fallar si existen vehículos asociados.`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Sí, eliminar",
            cancelButtonText: "No, cancelar",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'procesosMarcaVehiculo.php',
                    method: 'POST',
                    data: { oper: 'del', id: idMarca },
                    dataType: 'json',
                    success: function (data) {
                        if (data && data.success) {
                            swalMixin.fire('Eliminado', 'Marca eliminada correctamente.', 'success');
                            cargarSelects();
                            tabla.ajax.reload(null, false);
                        } else {
                            mostrarError('Error al eliminar marca: ' + JSON.stringify(data, null, 2));
                        }
                    },
                    error: function (xhr) {
                        mostrarError('Error al eliminar marca (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                swalMixin.fire('Cancelado', 'La marca no fue eliminada.', 'error');
            }
        });
    });

    $('#btn_cancelar').click(function () {
        $("#vehiculo_dialog").dialog('close');
    });

    $("#vehiculo_dialog").dialog({
        autoOpen: false,
        modal: true,
        width: 500,
        draggable: true,
        resizable: false,
        position: { my: 'center', at: 'center', of: window },
        closeText: "Cerrar",
        close: function () {
            $('#form_vehiculo')[0].reset();
            $('#id_vehiculo').val('');
        }
    });

    $("#vehiculo_dialog").parent().find('.ui-dialog-titlebar-close').show();

    $('#form_vehiculo').submit(function (e) {
        e.preventDefault();

        let placaVal = ($('#placa').val() || '').trim().toUpperCase();
        const placaRegex = /^[A-Z]{3}-\d{4}$/;
        if (!placaRegex.test(placaVal)) {
            mostrarError('Placa inválida. Use el formato AAA-9999 (ej: ABC-1234).');
            $('#placa').focus();
            return;
        }
        $('#placa').val(placaVal);

        let capVal = parseInt($('#capacidad_pasajeros').val() || '0', 10);
        if (isNaN(capVal) || capVal < 0) {
            mostrarError('Capacidad de pasajeros inválida. Debe ser 0 o mayor.');
            $('#capacidad_pasajeros').focus();
            return;
        }

        let id = $('#id_vehiculo').val();
        let oper = id ? 'edit' : 'add';
        let formData = $(this).serialize() + '&oper=' + oper + '&id=' + id;

        $.ajax({
            url: 'procesosVehiculo.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function (data) {
                if (data && data.success) {
                    $("#vehiculo_dialog").dialog('close');
                    tabla.ajax.reload(null, false);
                    showSuccess(oper === 'add' 
                      ? 'Vehículo con placa ' + placaVal + ' creado correctamente' 
                      : 'Vehículo con placa ' + placaVal + ' modificado correctamente');
                } else {
                    mostrarError('Error al guardar vehículo: ' + JSON.stringify(data, null, 2));
                }
            },
            error: function (xhr) {
                mostrarError('Error al guardar vehículo (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
            }
        });
    });
}

function cargarSelects(callback) {
    $.when(
        $.ajax({
            url: "procesosTipoVehiculo.php",
            type: 'post',
            data: { oper: 'buscartodo' },
            dataType: 'JSON'
        }),
        $.ajax({
            url: "procesosMarcaVehiculo.php",
            type: 'post',
            data: { oper: 'buscartodo' },
            dataType: 'JSON'
        })
    ).done(function (tipos, marcas) {
        let [tiposData] = tipos;
        let [marcasData] = marcas;

        let selectTipo = $('#id_tipo_vehiculo');
        let selectMarca = $('#id_marca');

        selectTipo.empty();
        selectMarca.empty();

        if (Array.isArray(tiposData)) {
            tiposData.forEach(el => selectTipo.append(`<option value="${el.id_tipo_vehiculo}">${el.nombre}</option>`));
        }
        if (Array.isArray(marcasData)) {
            marcasData.forEach(el => selectMarca.append(`<option value="${el.id_marca}">${el.nombre}</option>`));
        }

        if (typeof callback === 'function') callback();
    }).fail(function (xhr) {
        mostrarError('Error al cargar selects (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
    });
}

function tablaRegistro() {
    if ($.fn.DataTable.isDataTable('#vehiculosTable')) {
        $('#vehiculosTable').DataTable().clear().destroy();
        $('#vehiculosTable tbody').empty();
    }

    tabla = $('#vehiculosTable').DataTable({
        ajax: {
            url: 'xmlVehiculo.php',
            dataSrc: '',
            dataType: 'json',
            error: function (xhr, error, thrown) {
                mostrarError('Error al cargar datos de tabla (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status + '\nError: ' + thrown);
            }
        },
        columns: [
            { data: 'placa' },
            { data: 'tipo' },
            { data: 'marca' },
            { data: 'anio' },
            { data: 'modelo' },
            { data: 'capacidad_pasajeros' },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    return `
                        <button class="btn btn-sm btn-success btn-create"><i class="fa fa-plus"></i></button>
                        <button class="btn btn-sm btn-primary btn-edit" data-id="${row.id_vehiculo}"><i class="fa fa-edit"></i></button>
                        <button class="btn btn-sm btn-danger btn-delete" data-id="${row.id_vehiculo}"><i class="fa fa-trash"></i></button>
                    `;
                }
            }
        ],
        responsive: true,
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json'
        },
        pageLength: 20
    });

    $('#vehiculosTable tbody').off('click', 'button.btn-create').on('click', 'button.btn-create', function () {
        $('#form_vehiculo')[0].reset();
        $('#id_vehiculo').val('');
        cargarSelects();
        initVehiculoInputs();
        $("#vehiculo_dialog").dialog('option', 'title', 'Agregar Vehículo');
        $("#vehiculo_dialog").dialog('open');
    });

    $('#vehiculosTable tbody').off('click', 'button.btn-edit').on('click', 'button.btn-edit', function () {
        var row = tabla.row($(this).closest('tr')).data();
        var id = row.id_vehiculo;
        var placa = row.placa;

        const swalMixin = getSwalBootstrapMixin();
        swalMixin.fire({
            title: "¿Desea modificar este vehículo?",
            text: `Se cargará el vehículo con placa ${placa} para edición.`,
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Sí, cargar",
            cancelButtonText: "Cancelar",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'procesosVehiculo.php',
                    method: 'POST',
                    data: { oper: 'buscarxid', id: id },
                    dataType: 'json',
                    success: function (data) {
                        if (data && data.length > 0) {
                            let vehiculo = data[0];
                            $('#id_vehiculo').val(vehiculo.id_vehiculo);
                            $('#placa').val(vehiculo.placa);
                            $('#id_tipo_vehiculo').val(vehiculo.id_tipo_vehiculo);
                            $('#id_marca').val(vehiculo.id_marca);
                            $('#anio').val(vehiculo.anio);
                            $('#modelo').val(vehiculo.modelo);
                            $('#capacidad_pasajeros').val(vehiculo.capacidad_pasajeros);

                            initVehiculoInputs();

                            $("#vehiculo_dialog").dialog('option', 'title', 'Modificar Vehículo');
                            $("#vehiculo_dialog").dialog('open');
                        } else {
                            mostrarError('No se encontró el vehículo con placa: ' + placa + '\nRespuesta: ' + JSON.stringify(data, null, 2));
                        }
                    },
                    error: function (xhr) {
                        mostrarError('Error al obtener datos del vehículo (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                swalMixin.fire('Cancelado', 'No se cargó el vehículo con placa ' + placa + '.', 'info');
            }
        });
    });

    $('#vehiculosTable tbody').off('click', 'button.btn-delete').on('click', 'button.btn-delete', function () {
        var row = tabla.row($(this).closest('tr')).data();
        var id = row.id_vehiculo;
        var placa = row.placa;

        const swalMixin = getSwalBootstrapMixin();
        swalMixin.fire({
            title: "¿Está seguro?",
            text: `Se eliminará el vehículo con placa ${placa}.`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Sí, eliminar",
            cancelButtonText: "No, cancelar",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'procesosVehiculo.php',
                    method: 'POST',
                    data: { oper: 'del', id: id },
                    dataType: 'json',
                    success: function (data) {
                        if (data && data.success) {
                            swalMixin.fire('Eliminado', 'Vehículo con placa ' + placa + ' eliminado correctamente.', 'success');
                            tabla.ajax.reload(null, false);
                        } else {
                            mostrarError('Error al eliminar vehículo con placa ' + placa + ': ' + JSON.stringify(data, null, 2));
                        } 
                    },
                    error: function (xhr) {
                        mostrarError('Error al eliminar vehículo (XHR):\n' + xhr.responseText + '\nStatus: ' + xhr.status);
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                swalMixin.fire('Cancelado', 'El vehículo con placa ' + placa + ' no fue eliminado.', 'error');
            }
        });
    });
}