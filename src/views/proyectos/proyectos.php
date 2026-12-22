<style>
    #proyWrap select {
        display: none !important;
    }

    .rep-kpi {
        padding: 12px 14px !important;
        margin: 0 0 12px !important;
        cursor: pointer;
        border: 2px solid transparent;
    }

    .rep-kpi.activo {
        border-color: #1976d2;
    }

    .rep-kpi.fijo {
        cursor: default;
    }

    .rep-kpi .k-label {
        color: #78909c;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .rep-kpi .k-valor {
        font-size: 22px;
        font-weight: 700;
        margin: 2px 0;
        line-height: 1.2;
    }

    .kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .kpis>div {
        flex: 1 1 150px;
    }

    .modal-ancho {
        width: 92% !important;
        max-width: 860px !important;
    }

    .etapa-form {
        background: #f5f7fa;
        border-radius: 6px;
        padding: 10px 12px 0;
        margin-top: 12px;
    }
</style>

<div class="row" id="proyWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-city me-2"></i>Proyectos y etapas
                    <small class="grey-text" id="lblEmpresa"></small>
                </h3>
                <button type="button" class="btn green waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nuevo proyecto</button>
            </div>

            <div class="card-content">
                <div class="kpis" id="kpis"></div>

                <div class="row filtros-row">
                    <div class="col s12 m6">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtFiltro" autocomplete="off">
                            <label for="txtFiltro">Buscar proyecto, ubicación o contacto...</label>
                        </div>
                    </div>
                    <div class="col s8 m4">
                        <div class="input-field">
                            <select id="selEstadoF">
                                <option value="">Todos</option>
                                <option value="ACTIVO">Activos</option>
                                <option value="INACTIVO">Inactivos</option>
                            </select>
                            <label>Estado</label>
                        </div>
                    </div>
                    <div class="col s4 m2" style="padding-top:18px;">
                        <button type="button" class="btn-flat waves-effect" id="btnLimpiar" title="Limpiar filtros"><i class="bi bi-eraser"></i></button>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Proyecto</th>
                                <th>Ubicación</th>
                                <th>Contacto</th>
                                <th class="text-center">Etapas</th>
                                <th class="text-center">Inmuebles</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div id="proModal" class="modal modal-md modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="proTitulo">Nuevo proyecto</h5>
                        <div class="row mb-0">
                            <div class="input-field col s12">
                                <input type="text" id="txtNombre" maxlength="100" autocomplete="off">
                                <label for="txtNombre">Nombre del proyecto *</label>
                            </div>
                            <div class="input-field col s12">
                                <input type="text" id="txtUbicacion" maxlength="200" autocomplete="off">
                                <label for="txtUbicacion">Ubicación</label>
                            </div>
                            <div class="input-field col s12 m7">
                                <input type="text" id="txtContacto" maxlength="80" autocomplete="off">
                                <label for="txtContacto">Contacto</label>
                            </div>
                            <div class="input-field col s12 m5">
                                <input type="text" id="txtTelefono" maxlength="20" autocomplete="off">
                                <label for="txtTelefono">Teléfono</label>
                            </div>
                        </div>
                        <p class="grey-text" id="proNota" style="display:none;">Al crear el proyecto se genera automáticamente la "Etapa 1".</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                    </div>
                </div>

                <div id="etaModal" class="modal modal-md modal-ancho modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="etaTitulo">Etapas</h5>
                        <div class="table-wrap">
                            <table class="table table-bordered table-sm" id="dgvEtapas">
                                <thead class="thead-primary">
                                    <tr>
                                        <th>Etapa</th>
                                        <th>Descripción</th>
                                        <th class="text-center">Inmuebles</th>
                                        <th class="text-center">Disponibles</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <div class="etapa-form" id="etaForm" style="display:none;">
                            <div class="row mb-0">
                                <div class="input-field col s12 m4">
                                    <input type="text" id="txtEtaNombre" maxlength="80" autocomplete="off">
                                    <label for="txtEtaNombre">Nombre de la etapa *</label>
                                </div>
                                <div class="input-field col s12 m5">
                                    <input type="text" id="txtEtaDesc" maxlength="255" autocomplete="off">
                                    <label for="txtEtaDesc">Descripción</label>
                                </div>
                                <div class="col s12 m3" style="padding-top:14px;">
                                    <button type="button" class="btn-small green waves-effect waves-light" id="btnEtaGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                                    <button type="button" class="btn-flat waves-effect" id="btnEtaCancelar">Cancelar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn blue waves-effect waves-light" id="btnEtaNueva" style="display:none;"><i class="bi bi-plus-lg"></i> Nueva etapa</button>
                        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ProyectoController.php';
        const CHIP = {
            ACTIVO: 'green lighten-4',
            INACTIVO: 'grey lighten-2',
            ACTIVA: 'green lighten-4',
            INACTIVA: 'grey lighten-2'
        };

        let puedeGestionar = false;
        let filas = [];
        let editId = 0;
        let proyActual = null;
        let etapaId = 0;
        let guardando = false;

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3000
        });
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const inst = M.FormSelect.getInstance(el);
            if (inst) inst.destroy();
            M.FormSelect.init(el);
        };
        const chip = e => `<span class="chip chip-sm ${CHIP[e] || ''}">${esc(e)}</span>`;

        const modalPro = M.Modal.init(document.getElementById('proModal'), {
            dismissible: false
        });
        const modalEta = M.Modal.init(document.getElementById('etaModal'), {
            onCloseEnd: () => cargar()
        });
        refrescarSelect('selEstadoF');

        function pintarKpis(r) {
            const actual = $('#selEstadoF').val();
            const k = (l, v, e) => `<div><div class="card-panel rep-kpi ${e ? '' : 'fijo'} ${actual === e && e ? 'activo' : ''}" ${e ? `data-e="${e}"` : ''}>
                <div class="k-label">${l}</div><div class="k-valor">${v}</div></div></div>`;
            $('#kpis').html(
                k('Proyectos activos', r.Activos || 0, 'ACTIVO') +
                k('Proyectos inactivos', r.Inactivos || 0, 'INACTIVO') +
                k('Etapas', r.Etapas || 0, '') +
                k('Inmuebles disponibles', r.Disponibles || 0, '')
            );
        }

        function cargar() {
            $.getJSON(API, {
                action: 'listar',
                estado: $('#selEstadoF').val() || '',
                buscar: $('#txtFiltro').val().trim()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el listado');
                filas = r.data;
                pintarKpis(r.resumen || {});
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los proyectos')));
        }

        function pintar() {
            const tbody = $('#dgvDatos tbody');
            if (!filas.length) {
                tbody.html('<tr><td colspan="7" class="empty-row"><i class="bi bi-inbox"></i> No hay proyectos con esos filtros.</td></tr>');
                return;
            }
            tbody.html(filas.map(p => {
                let acc = `<button class="btn-small blue waves-effect waves-light btn-etapas" data-id="${p.IdProyecto}" title="Ver etapas"><i class="bi bi-layers"></i></button>`;
                if (puedeGestionar) {
                    acc += ` <button class="btn-small waves-effect waves-light btn-editar" data-id="${p.IdProyecto}" title="Editar"><i class="bi bi-pencil"></i></button>`;
                    acc += p.Estado === 'ACTIVO' ?
                        ` <button class="btn-small red waves-effect waves-light btn-estado" data-id="${p.IdProyecto}" data-e="INACTIVO" title="Inactivar"><i class="bi bi-slash-circle"></i></button>` :
                        ` <button class="btn-small green waves-effect waves-light btn-estado" data-id="${p.IdProyecto}" data-e="ACTIVO" title="Activar"><i class="bi bi-check-circle"></i></button>`;
                }
                return `<tr>
                    <td><b>${esc(p.Nombre)}</b></td>
                    <td>${esc(p.Ubicacion || '—')}</td>
                    <td>${esc(p.Contacto || '—')}${p.Telefono ? `<br><small class="grey-text">${esc(p.Telefono)}</small>` : ''}</td>
                    <td class="text-center">${p.Etapas}</td>
                    <td class="text-center">${p.Inmuebles} <small class="grey-text">(${p.Disponibles} disp.)</small></td>
                    <td class="text-center">${chip(p.Estado)}</td>
                    <td class="text-center nowrap">${acc}</td></tr>`;
            }).join(''));
        }

        $('#selEstadoF').on('change', cargar);
        let t = null;
        $('#txtFiltro').on('input', () => {
            clearTimeout(t);
            t = setTimeout(cargar, 300);
        });
        $('#btnLimpiar').on('click', function() {
            $('#txtFiltro').val('');
            $('#selEstadoF').val('');
            refrescarSelect('selEstadoF');
            M.updateTextFields();
            cargar();
        });
        $('#kpis').on('click', '.rep-kpi:not(.fijo)', function() {
            const e = $(this).data('e');
            $('#selEstadoF').val($('#selEstadoF').val() === e ? '' : e);
            refrescarSelect('selEstadoF');
            cargar();
        });

        function abrirFormulario(p) {
            editId = p ? p.IdProyecto : 0;
            $('#proTitulo').text(p ? 'Editar proyecto' : 'Nuevo proyecto');
            $('#txtNombre').val(p ? p.Nombre : '');
            $('#txtUbicacion').val(p ? p.Ubicacion : '');
            $('#txtContacto').val(p ? p.Contacto : '');
            $('#txtTelefono').val(p ? p.Telefono : '');
            $('#proNota').toggle(!p);
            M.updateTextFields();
            modalPro.open();
            setTimeout(() => $('#txtNombre').trigger('focus'), 250);
        }

        $('#btnNuevo').on('click', () => abrirFormulario(null));

        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            $.getJSON(API, {
                action: 'obtener',
                id: $(this).data('id')
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el proyecto');
                abrirFormulario(r.data);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el proyecto')));
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#txtNombre').val().trim()) return toast('Escriba el nombre del proyecto.');
            guardando = true;
            const $btn = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    id: editId,
                    nombre: $('#txtNombre').val().trim(),
                    ubicacion: $('#txtUbicacion').val().trim(),
                    contacto: $('#txtContacto').val().trim(),
                    telefono: $('#txtTelefono').val().trim()
                }, function(r) {
                    if (r.success) {
                        modalPro.close();
                        toast(r.msg || 'Guardado.');
                        cargar();
                    } else toast(r.error || 'No se pudo guardar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar el proyecto')))
                .always(() => {
                    guardando = false;
                    $btn.prop('disabled', false);
                });
        });

        $('#dgvDatos tbody').on('click', '.btn-estado', function() {
            const id = $(this).data('id');
            const e = $(this).data('e');
            const p = filas.find(x => String(x.IdProyecto) === String(id));
            const txt = e === 'INACTIVO' ?
                `¿Inactivar el proyecto "${p ? p.Nombre : ''}"? Ya no se podrá elegir al iniciar sesión.` :
                `¿Activar el proyecto "${p ? p.Nombre : ''}"?`;
            if (!confirm(txt)) return;
            $.post(API, {
                action: 'estado',
                id: id,
                estado: e
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    cargar();
                } else toast(r.error || 'No se pudo cambiar el estado');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        function cerrarFormEtapa() {
            etapaId = 0;
            $('#txtEtaNombre, #txtEtaDesc').val('');
            $('#etaForm').hide();
            M.updateTextFields();
        }

        function cargarEtapas() {
            $.getJSON(API, {
                action: 'etapas',
                idProyecto: proyActual.IdProyecto
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudieron cargar las etapas');
                const tbody = $('#dgvEtapas tbody');
                if (!r.data.length) {
                    tbody.html('<tr><td colspan="6" class="empty-row"><i class="bi bi-inbox"></i> Este proyecto aún no tiene etapas.</td></tr>');
                    return;
                }
                tbody.html(r.data.map(e => {
                    let acc = '';
                    if (puedeGestionar) {
                        acc = `<button class="btn-small waves-effect waves-light btn-eta-editar" data-id="${e.IdEtapa}" data-n="${esc(e.Nombre)}" data-d="${esc(e.Descripcion || '')}" title="Editar"><i class="bi bi-pencil"></i></button>`;
                        acc += e.Estado === 'ACTIVA' ?
                            ` <button class="btn-small red waves-effect waves-light btn-eta-estado" data-id="${e.IdEtapa}" data-e="INACTIVA" title="Inactivar"><i class="bi bi-slash-circle"></i></button>` :
                            ` <button class="btn-small green waves-effect waves-light btn-eta-estado" data-id="${e.IdEtapa}" data-e="ACTIVA" title="Activar"><i class="bi bi-check-circle"></i></button>`;
                    }
                    return `<tr><td><b>${esc(e.Nombre)}</b></td><td>${esc(e.Descripcion || '—')}</td>
                        <td class="text-center">${e.Inmuebles}</td><td class="text-center">${e.Disponibles}</td>
                        <td class="text-center">${chip(e.Estado)}</td><td class="text-center nowrap">${acc}</td></tr>`;
                }).join(''));
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar las etapas')));
        }

        $('#dgvDatos tbody').on('click', '.btn-etapas', function() {
            const id = $(this).data('id');
            proyActual = filas.find(x => String(x.IdProyecto) === String(id));
            if (!proyActual) return;
            $('#etaTitulo').text('Etapas de ' + proyActual.Nombre);
            $('#btnEtaNueva').toggle(puedeGestionar && proyActual.Estado === 'ACTIVO');
            cerrarFormEtapa();
            $('#dgvEtapas tbody').empty();
            modalEta.open();
            cargarEtapas();
        });

        $('#btnEtaNueva').on('click', function() {
            cerrarFormEtapa();
            $('#etaForm').show();
            $('#txtEtaNombre').trigger('focus');
        });
        $('#btnEtaCancelar').on('click', cerrarFormEtapa);

        $('#dgvEtapas tbody').on('click', '.btn-eta-editar', function() {
            etapaId = $(this).data('id');
            $('#txtEtaNombre').val($(this).data('n'));
            $('#txtEtaDesc').val($(this).data('d'));
            $('#etaForm').show();
            M.updateTextFields();
            $('#txtEtaNombre').trigger('focus');
        });

        $('#btnEtaGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#txtEtaNombre').val().trim()) return toast('Escriba el nombre de la etapa.');
            guardando = true;
            const $btn = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardarEtapa',
                    id: etapaId,
                    idProyecto: proyActual.IdProyecto,
                    nombre: $('#txtEtaNombre').val().trim(),
                    descripcion: $('#txtEtaDesc').val().trim()
                }, function(r) {
                    if (r.success) {
                        toast(r.msg || 'Guardado.');
                        cerrarFormEtapa();
                        cargarEtapas();
                    } else toast(r.error || 'No se pudo guardar la etapa');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar la etapa')))
                .always(() => {
                    guardando = false;
                    $btn.prop('disabled', false);
                });
        });

        $('#dgvEtapas tbody').on('click', '.btn-eta-estado', function() {
            const id = $(this).data('id');
            const e = $(this).data('e');
            if (!confirm(e === 'INACTIVA' ? '¿Inactivar esta etapa?' : '¿Activar esta etapa?')) return;
            $.post(API, {
                action: 'estadoEtapa',
                id: id,
                estado: e
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    cargarEtapas();
                } else toast(r.error || 'No se pudo cambiar el estado');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar el módulo');
            puedeGestionar = !!r.puedeGestionar;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnNuevo').toggle(puedeGestionar);
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar el módulo')));
    };
</script>