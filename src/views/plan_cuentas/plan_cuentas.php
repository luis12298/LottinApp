<style>
    #cueWrap select {
        display: none !important;
    }

    .kpi-chip {
        display: inline-block;
        cursor: pointer;
        border-radius: 6px;
        padding: 6px 14px;
        margin: 0 8px 8px 0;
        background: #f5f7f9;
    }

    .kpi-chip b {
        font-size: 1.15rem;
        margin-left: 6px;
    }

    .kpi-chip.activo {
        outline: 2px solid #1976d2;
    }

    .kpi-chip.aviso {
        background: #fff8e1;
    }

    .vacio {
        text-align: center;
        color: #90a4ae;
        padding: 34px 0;
    }

    .vacio i {
        font-size: 2.4rem;
        display: block;
        margin-bottom: 6px;
    }

    .cue-cod {
        font-family: monospace;
        font-weight: 700;
        margin-right: 8px;
    }

    .cue-caret {
        display: inline-block;
        width: 22px;
        cursor: pointer;
        color: #607d8b;
        user-select: none;
    }

    .cue-grupo td {
        background: #fafbfc;
        font-weight: 600;
    }

    .cue-inactiva td {
        color: #9e9e9e;
    }

    .cue-nota {
        font-size: 12px;
        color: #78909c;
        margin: 2px 0 8px;
    }
</style>

<div class="row" id="cueWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-sitemap me-2"></i>Plan de cuentas
                    <small class="grey-text" id="lblEmpresa"></small>
                </h3>
                <div>
                    <button type="button" class="btn-flat waves-effect" id="btnPlegar" title="Contraer o expandir todo"><i class="bi bi-arrows-collapse"></i> Contraer</button>
                    <button type="button" class="btn green waves-effect waves-light" id="btnNueva" style="display:none;"><i class="bi bi-plus-lg"></i> Nueva cuenta</button>
                </div>
            </div>

            <div class="card-content">
                <div id="kpis"></div>

                <div class="row filtros-row">
                    <div class="col s12 m6">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">Código o nombre de la cuenta...</label>
                        </div>
                    </div>
                    <div class="col s6 m3">
                        <div class="input-field">
                            <select id="selFiltroNat">
                                <option value="">Todas</option>
                                <option value="INGRESO">Ingresos</option>
                                <option value="GASTO">Gastos</option>
                            </select>
                            <label>Naturaleza</label>
                        </div>
                    </div>
                    <div class="col s6 m3">
                        <div class="input-field">
                            <select id="selFiltroEstado">
                                <option value="ACTIVA">Activas</option>
                                <option value="INACTIVA">Inactivas</option>
                                <option value="">Todas</option>
                            </select>
                            <label>Estado</label>
                        </div>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Cuenta</th>
                                <th class="text-center">Naturaleza</th>
                                <th class="text-center">Tipo</th>
                                <th class="text-center">Movimientos</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div id="cueModal" class="modal modal-md modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="cueTitulo">Nueva cuenta</h5>
                        <div class="row mb-0">
                            <div class="input-field col s12 m8"><select id="selPadre"></select><label>Cuenta padre</label></div>
                            <div class="input-field col s12 m4"><select id="selNat">
                                    <option value="INGRESO">Ingreso</option>
                                    <option value="GASTO">Gasto</option>
                                </select><label>Naturaleza</label></div>
                            <div class="input-field col s9 m5"><input type="text" id="txtCodigo" maxlength="30" autocomplete="off"><label for="txtCodigo">Código *</label></div>
                            <div class="col s3 m1" style="padding-top:18px;"><button type="button" class="btn-flat waves-effect" id="btnSugerir" title="Sugerir el siguiente código"><i class="bi bi-magic"></i></button></div>
                            <div class="input-field col s12 m6"><input type="text" id="txtNombre" maxlength="120" autocomplete="off"><label for="txtNombre">Nombre *</label></div>
                            <div class="input-field col s12">
                                <select id="selTipo">
                                    <option value="1">Recibe movimientos (se registran ingresos o gastos en ella)</option>
                                    <option value="0">Agrupa otras cuentas (solo suma sus subcuentas)</option>
                                </select>
                                <label>Tipo de cuenta</label>
                            </div>
                        </div>
                        <div class="cue-nota" id="lblBloqueo"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                    </div>
                </div>

                <div id="recModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title">Reclasificar movimientos</h5>
                        <p class="grey-text" style="margin-top:0;" id="lblRecOrigen"></p>
                        <div class="row mb-0">
                            <div class="input-field col s12"><select id="selRecDestino"></select><label>Pasar a la cuenta *</label></div>
                            <div class="input-field col s12"><input type="text" id="txtRecMotivo" maxlength="200" autocomplete="off"><label for="txtRecMotivo">Motivo *</label></div>
                        </div>
                        <div class="cue-nota">Solo se mueven los movimientos registrados a mano. Los que nacen de recibos de clientes no se reclasifican.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnRecGuardar"><i class="bi bi-arrow-left-right"></i> Reclasificar</button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/PlanCuentasController.php';
        const CHIP_NAT = {
            INGRESO: 'green lighten-4',
            GASTO: 'orange lighten-4'
        };
        const ETQ_NAT = {
            INGRESO: 'Ingreso',
            GASTO: 'Gasto'
        };

        let puedeGestionar = false;
        let lista = [];
        let resumen = {};
        let plegados = {};
        let editId = 0;
        let editCta = null;
        let recOrigen = null;
        let codigoManual = false;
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
            displayLength: 3500
        });
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const inst = M.FormSelect.getInstance(el);
            if (inst) inst.destroy();
            M.FormSelect.init(el);
        };
        const porId = id => lista.find(c => c.IdCuenta === id);
        const sangria = n => '\u00A0\u00A0\u00A0'.repeat(Math.max(0, n - 1));

        const modalCue = M.Modal.init(document.getElementById('cueModal'), {
            dismissible: false
        });
        const modalRec = M.Modal.init(document.getElementById('recModal'), {
            dismissible: false
        });
        ['selFiltroNat', 'selFiltroEstado', 'selNat', 'selTipo'].forEach(refrescarSelect);

        function descendientes(id) {
            const r = {};
            const pend = [id];
            while (pend.length) {
                const x = pend.pop();
                lista.forEach(c => {
                    if (c.IdCuentaPadre === x && !r[c.IdCuenta]) {
                        r[c.IdCuenta] = true;
                        pend.push(c.IdCuenta);
                    }
                });
            }
            return r;
        }

        function ancestroPlegado(c) {
            let p = c.IdCuentaPadre;
            while (p) {
                if (plegados[p]) return true;
                const x = porId(p);
                p = x ? x.IdCuentaPadre : null;
            }
            return false;
        }

        function cargar() {
            $.getJSON(API, {
                action: 'listar'
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el plan de cuentas');
                lista = r.data;
                resumen = r.resumen;
                pintarKpis();
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el plan de cuentas')));
        }

        function pintarKpis() {
            const nat = $('#selFiltroNat').val(),
                est = $('#selFiltroEstado').val(),
                q = $('#txtBuscar').val().trim();
            const chip = (clave, txt, n, activo, extra) => `<span class="kpi-chip ${activo ? 'activo' : ''} ${extra || ''}" data-k="${clave}">${txt}<b>${n}</b></span>`;
            $('#kpis').html(
                chip('INGRESO', 'Cuentas de ingreso', resumen.Ingresos || 0, nat === 'INGRESO') +
                chip('GASTO', 'Cuentas de gasto', resumen.Gastos || 0, nat === 'GASTO') +
                chip('INACTIVA', 'Inactivas', resumen.Inactivas || 0, est === 'INACTIVA') +
                (resumen.PorReclasificar > 0 ? chip('RECLAS', 'Gastos por reclasificar', resumen.PorReclasificar, q === '2.99', 'aviso') : '')
            );
        }
        $('#kpis').on('click', '.kpi-chip', function() {
            const k = $(this).data('k');
            if (k === 'INGRESO' || k === 'GASTO') {
                $('#selFiltroNat').val($('#selFiltroNat').val() === k ? '' : k);
                refrescarSelect('selFiltroNat');
            } else if (k === 'INACTIVA') {
                $('#selFiltroEstado').val($('#selFiltroEstado').val() === 'INACTIVA' ? 'ACTIVA' : 'INACTIVA');
                refrescarSelect('selFiltroEstado');
            } else if (k === 'RECLAS') {
                $('#txtBuscar').val($('#txtBuscar').val().trim() === '2.99' ? '' : '2.99');
                M.updateTextFields();
            }
            pintarKpis();
            pintar();
        });

        function pintar() {
            const nat = $('#selFiltroNat').val(),
                est = $('#selFiltroEstado').val(),
                q = $('#txtBuscar').val().trim().toLowerCase();
            const tbody = $('#dgvDatos tbody');
            const planas = !!q;
            const filas = lista.filter(c => {
                if (nat && c.Naturaleza !== nat) return false;
                if (est === 'ACTIVA' && !c.Activa) return false;
                if (est === 'INACTIVA' && c.Activa) return false;
                if (q && (c.Codigo + ' ' + c.Nombre).toLowerCase().indexOf(q) < 0) return false;
                if (!planas && ancestroPlegado(c)) return false;
                return true;
            });
            if (!filas.length) {
                tbody.html('<tr><td colspan="6" class="vacio"><i class="bi bi-diagram-3"></i>No hay cuentas con esos filtros.</td></tr>');
                return;
            }
            tbody.html(filas.map(c => {
                const grupo = !c.AceptaMovimientos;
                const nivel = planas ? 1 : c.Nivel;
                const caret = !planas && c.Hijos > 0 ? `<span class="cue-caret" data-id="${c.IdCuenta}"><i class="bi ${plegados[c.IdCuenta] ? 'bi-caret-right-fill' : 'bi-caret-down-fill'}"></i></span>` : '<span class="cue-caret"></span>';
                let acc = '';
                if (puedeGestionar) {
                    const b = (cls, clsBtn, ico, tit) => ` <button class="btn-small ${clsBtn} waves-effect waves-light ${cls}" data-id="${c.IdCuenta}" title="${tit}"><i class="bi ${ico}"></i></button>`;
                    acc += b('btn-editar', 'blue', 'bi-pencil', 'Editar');
                    if (grupo && c.Activa) acc += b('btn-sub', 'green', 'bi-node-plus', 'Agregar subcuenta');
                    if (c.Movimientos > 0 && !c.Sistema) acc += b('btn-reclas', 'orange', 'bi-arrow-left-right', 'Reclasificar movimientos');
                    if (!c.Sistema) acc += b('btn-estado', c.Activa ? 'grey' : 'teal', c.Activa ? 'bi-slash-circle' : 'bi-check-circle', c.Activa ? 'Inactivar' : 'Activar');
                    if (!c.Sistema && c.Hijos === 0 && c.Movimientos === 0) acc += b('btn-eliminar', 'red', 'bi-trash', 'Eliminar');
                }
                return `<tr class="${grupo ? 'cue-grupo' : ''} ${c.Activa ? '' : 'cue-inactiva'}">
                    <td style="padding-left:${(nivel - 1) * 22 + 8}px;">${caret}<span class="cue-cod">${esc(c.Codigo)}</span>${esc(c.Nombre)}${c.Sistema ? ' <i class="bi bi-lock-fill grey-text" title="Cuenta del sistema: la usan los recibos"></i>' : ''}</td>
                    <td class="text-center"><span class="chip chip-sm ${CHIP_NAT[c.Naturaleza]}">${ETQ_NAT[c.Naturaleza]}</span></td>
                    <td class="text-center">${grupo ? 'Agrupación' : 'Movimientos'}</td>
                    <td class="text-center">${grupo ? '—' : c.Movimientos}</td>
                    <td class="text-center"><span class="chip chip-sm ${c.Activa ? 'green lighten-4' : 'grey lighten-2'}">${c.Activa ? 'Activa' : 'Inactiva'}</span></td>
                    <td class="text-center nowrap">${acc || '—'}</td></tr>`;
            }).join(''));
        }

        $('#dgvDatos tbody').on('click', '.cue-caret', function() {
            const id = $(this).data('id');
            if (!id) return;
            plegados[id] = !plegados[id];
            pintar();
        });
        $('#btnPlegar').on('click', function() {
            const todosPlegados = lista.filter(c => c.Hijos > 0).every(c => plegados[c.IdCuenta]);
            plegados = {};
            if (!todosPlegados) lista.forEach(c => {
                if (c.Hijos > 0) plegados[c.IdCuenta] = true;
            });
            $(this).html(todosPlegados ? '<i class="bi bi-arrows-collapse"></i> Contraer' : '<i class="bi bi-arrows-expand"></i> Expandir');
            pintar();
        });
        $('#selFiltroNat, #selFiltroEstado').on('change', function() {
            pintarKpis();
            pintar();
        });
        let t = null;
        $('#txtBuscar').on('input', () => {
            clearTimeout(t);
            t = setTimeout(() => {
                pintarKpis();
                pintar();
            }, 200);
        });

        function llenarPadres(excluirId, seleccion) {
            const excl = excluirId ? descendientes(excluirId) : {};
            let h = '<option value="">— Ninguna (cuenta principal) —</option>';
            lista.forEach(c => {
                if (c.AceptaMovimientos || !c.Activa) return;
                if (excluirId && (c.IdCuenta === excluirId || excl[c.IdCuenta])) return;
                if (c.Nivel >= 5) return;
                h += `<option value="${c.IdCuenta}">${sangria(c.Nivel)}${esc(c.Codigo)} · ${esc(c.Nombre)}</option>`;
            });
            $('#selPadre').html(h).val(seleccion ? String(seleccion) : '');
            refrescarSelect('selPadre');
        }

        function ajustarCampos() {
            const padreId = parseInt($('#selPadre').val(), 10) || 0;
            const padre = padreId ? porId(padreId) : null;
            const c = editCta;
            const sis = !!(c && c.Sistema);
            const bloqueos = [];
            if (padre) {
                $('#selNat').val(padre.Naturaleza);
            }
            let natBloq = !!padre || sis;
            if (c && !padre && (c.Hijos > 0 || c.Movimientos > 0)) {
                natBloq = true;
                bloqueos.push('La naturaleza no se puede cambiar porque la cuenta tiene subcuentas o movimientos.');
            }
            $('#selNat').prop('disabled', natBloq);
            let tipoBloq = sis;
            if (c && c.Movimientos > 0) {
                $('#selTipo').val('1');
                tipoBloq = true;
                bloqueos.push('Tiene movimientos, por eso seguirá recibiéndolos.');
            }
            if (c && c.Hijos > 0) {
                $('#selTipo').val('0');
                tipoBloq = true;
                bloqueos.push('Tiene subcuentas, por eso es de agrupación.');
            }
            if (sis) {
                $('#selTipo').val('1');
                bloqueos.unshift('Cuenta del sistema (la usan los recibos): solo se puede cambiar el nombre.');
            }
            $('#selTipo').prop('disabled', tipoBloq);
            $('#selPadre').prop('disabled', sis);
            $('#txtCodigo, #btnSugerir').prop('disabled', sis);
            ['selNat', 'selTipo', 'selPadre'].forEach(refrescarSelect);
            $('#lblBloqueo').html(bloqueos.map(esc).join('<br>'));
        }

        function sugerirCodigo(forzar) {
            if (codigoManual && !forzar) return;
            $.getJSON(API, {
                action: 'siguienteCodigo',
                padre: parseInt($('#selPadre').val(), 10) || 0
            }, function(r) {
                if (r.success) {
                    $('#txtCodigo').val(r.codigo);
                    M.updateTextFields();
                }
            });
        }

        function abrirFormulario(c, padreSugerido) {
            editId = c ? c.IdCuenta : 0;
            editCta = c || null;
            codigoManual = !!c;
            $('#cueTitulo').text(c ? 'Editar cuenta' : (padreSugerido ? 'Nueva subcuenta' : 'Nueva cuenta'));
            llenarPadres(c ? c.IdCuenta : 0, c ? c.IdCuentaPadre : padreSugerido);
            $('#selNat').val(c ? c.Naturaleza : 'GASTO');
            $('#txtCodigo').val(c ? c.Codigo : '');
            $('#txtNombre').val(c ? c.Nombre : '');
            $('#selTipo').val(c ? String(c.AceptaMovimientos) : '1');
            ajustarCampos();
            M.updateTextFields();
            modalCue.open();
            if (!c && padreSugerido) sugerirCodigo(true);
            setTimeout(() => $('#txtNombre').trigger('focus'), 250);
        }

        $('#selPadre').on('change', function() {
            ajustarCampos();
            sugerirCodigo(false);
        });
        $('#txtCodigo').on('input', () => {
            codigoManual = true;
        });
        $('#btnSugerir').on('click', () => {
            codigoManual = false;
            sugerirCodigo(true);
        });
        $('#btnNueva').on('click', () => abrirFormulario(null, 0));
        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            abrirFormulario(porId($(this).data('id')), 0);
        });
        $('#dgvDatos tbody').on('click', '.btn-sub', function() {
            abrirFormulario(null, $(this).data('id'));
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#txtCodigo').val().trim()) return toast('Escriba el código de la cuenta.');
            if (!$('#txtNombre').val().trim()) return toast('Escriba el nombre de la cuenta.');
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    id: editId,
                    padre: $('#selPadre').val() || 0,
                    naturaleza: $('#selNat').val(),
                    codigo: $('#txtCodigo').val().trim(),
                    nombre: $('#txtNombre').val().trim(),
                    acepta: $('#selTipo').val()
                }, function(r) {
                    if (r.success) {
                        modalCue.close();
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo guardar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar la cuenta')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $('#dgvDatos tbody').on('click', '.btn-estado', function() {
            const c = porId($(this).data('id'));
            if (!c) return;
            const act = !c.Activa;
            if (!confirm(`¿${act ? 'Activar' : 'Inactivar'} la cuenta ${c.Codigo} · ${c.Nombre}?`)) return;
            $.post(API, {
                    action: 'estado',
                    id: c.IdCuenta,
                    activa: act ? 1 : 0
                }, function(r) {
                    if (r.success) {
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo cambiar el estado');
                }, 'json')
                .fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        $('#dgvDatos tbody').on('click', '.btn-eliminar', function() {
            const c = porId($(this).data('id'));
            if (!c || !confirm(`¿Eliminar la cuenta ${c.Codigo} · ${c.Nombre}? Esta acción no se puede deshacer.`)) return;
            $.post(API, {
                    action: 'eliminar',
                    id: c.IdCuenta
                }, function(r) {
                    if (r.success) {
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo eliminar');
                }, 'json')
                .fail(xhr => toast(errorDe(xhr, 'Error al eliminar la cuenta')));
        });

        $('#dgvDatos tbody').on('click', '.btn-reclas', function() {
            const c = porId($(this).data('id'));
            if (!c) return;
            recOrigen = c;
            $('#lblRecOrigen').html(`Mover los movimientos de <b>${esc(c.Codigo)} · ${esc(c.Nombre)}</b> (${c.Movimientos} en total) a otra cuenta de ${ETQ_NAT[c.Naturaleza].toLowerCase()}.`);
            let h = '<option value="" disabled selected>Seleccione la cuenta</option>';
            lista.forEach(x => {
                if (x.IdCuenta === c.IdCuenta || x.Naturaleza !== c.Naturaleza || !x.Activa || !x.AceptaMovimientos) return;
                h += `<option value="${x.IdCuenta}">${esc(x.Codigo)} · ${esc(x.Nombre)}</option>`;
            });
            $('#selRecDestino').html(h);
            refrescarSelect('selRecDestino');
            $('#txtRecMotivo').val('');
            M.updateTextFields();
            modalRec.open();
        });

        $('#btnRecGuardar').on('click', function() {
            if (guardando || !recOrigen) return;
            if (!$('#selRecDestino').val()) return toast('Seleccione la cuenta de destino.');
            if ($('#txtRecMotivo').val().trim().length < 5) return toast('Escriba el motivo (mínimo 5 caracteres).');
            const dest = porId(parseInt($('#selRecDestino').val(), 10));
            if (!confirm(`¿Pasar los movimientos de ${recOrigen.Codigo} a ${dest.Codigo} · ${dest.Nombre}?`)) return;
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'reclasificar',
                    origen: recOrigen.IdCuenta,
                    destino: dest.IdCuenta,
                    motivo: $('#txtRecMotivo').val().trim()
                }, function(r) {
                    if (r.success) {
                        modalRec.close();
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo reclasificar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al reclasificar')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar el módulo');
            puedeGestionar = !!r.puedeGestionar;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnNueva').toggle(puedeGestionar);
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar el módulo')));
    };
</script>