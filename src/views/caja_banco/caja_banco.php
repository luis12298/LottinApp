<style>
    #cbWrap select {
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

    .cb-inactiva td {
        color: #9e9e9e;
    }

    .cb-neg {
        color: #c62828;
        font-weight: 700;
    }

    .cb-sub {
        font-size: 12px;
        color: #78909c;
    }

    .cb-nota {
        font-size: 12px;
        color: #78909c;
        margin: 2px 0 8px;
    }
</style>

<div class="row" id="cbWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="fa-solid fa-building-columns me-2"></i>Cajas y bancos <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn green waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nueva</button>
            </div>
            <div class="card-content">
                <div id="kpis"></div>
                <div class="row filtros-row">
                    <div class="col s12 m6">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">Nombre, banco o número de cuenta...</label>
                        </div>
                    </div>
                    <div class="col s6 m3">
                        <div class="input-field">
                            <select id="selFiltroTipo">
                                <option value="">Todos</option>
                                <option value="CAJA">Cajas</option>
                                <option value="BANCO">Bancos</option>
                            </select>
                            <label>Tipo</label>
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
                                <th>Nombre</th>
                                <th class="text-center">Tipo</th>
                                <th class="text-center">Moneda</th>
                                <th class="text-right">Saldo inicial</th>
                                <th class="text-right">Ingresos</th>
                                <th class="text-right">Egresos</th>
                                <th class="text-right">Saldo actual</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div id="cbModal" class="modal modal-md modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="cbTitulo">Nueva caja o banco</h5>
                        <div class="row mb-0">
                            <div class="input-field col s6"><select id="selTipo">
                                    <option value="CAJA">Caja</option>
                                    <option value="BANCO">Banco</option>
                                </select><label>Tipo</label></div>
                            <div class="input-field col s6"><select id="selMoneda">
                                    <option value="HNL">Lempiras (HNL)</option>
                                    <option value="USD">Dólares (USD)</option>
                                </select><label>Moneda</label></div>
                            <div class="input-field col s12"><input type="text" id="txtNombre" maxlength="100" autocomplete="off"><label for="txtNombre">Nombre *</label></div>
                            <div id="bloqueBanco">
                                <div class="input-field col s12 m6"><input type="text" id="txtBanco" maxlength="80" autocomplete="off"><label for="txtBanco">Banco *</label></div>
                                <div class="input-field col s12 m6"><input type="text" id="txtNumero" maxlength="40" autocomplete="off"><label for="txtNumero">Número de cuenta</label></div>
                            </div>
                            <div class="input-field col s12 m6"><input type="text" id="txtSaldo" inputmode="decimal" maxlength="18" autocomplete="off" value="0.00"><label for="txtSaldo" class="active">Saldo inicial</label></div>
                        </div>
                        <div class="cb-nota" id="lblBloqueo"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                    </div>
                </div>

                <div id="movModal" class="modal modal-lg modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="movTitulo">Movimientos</h5>
                        <p class="cb-sub" id="movSub"></p>
                        <div class="table-wrap">
                            <table class="table table-bordered table-sm" id="dgvMov">
                                <thead class="thead-primary">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Concepto</th>
                                        <th>Cuenta</th>
                                        <th class="text-center">Método</th>
                                        <th>Referencia</th>
                                        <th class="text-right">Monto</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn-flat waves-effect modal-close">Cerrar</button></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CajaBancoController.php';
        const SIM = {
            HNL: 'L',
            USD: '$'
        };
        let puedeGestionar = false;
        let lista = [];
        let resumen = {};
        let editId = 0;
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
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const i = M.FormSelect.getInstance(el);
            if (i) i.destroy();
            M.FormSelect.init(el);
        };
        const dinero = (n, m) => (SIM[m] || m) + ' ' + Number(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const porId = id => lista.find(c => c.IdCajaBanco === id);

        const modalCb = M.Modal.init(document.getElementById('cbModal'), {
            dismissible: false
        });
        const modalMov = M.Modal.init(document.getElementById('movModal'));
        ['selFiltroTipo', 'selFiltroEstado', 'selTipo', 'selMoneda'].forEach(refrescarSelect);

        function cargar() {
            $.getJSON(API, {
                action: 'listar',
                tipo: $('#selFiltroTipo').val(),
                estado: $('#selFiltroEstado').val(),
                q: $('#txtBuscar').val().trim()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                lista = r.data;
                resumen = r.resumen;
                pintarKpis();
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function pintarKpis() {
            const tipo = $('#selFiltroTipo').val();
            const chip = (k, t, n, a) => `<span class="kpi-chip ${a ? 'activo' : ''}" data-k="${k}">${t}<b>${n}</b></span>`;
            const tot = Object.keys(resumen.Total || {}).map(m => `<span class="kpi-chip" style="cursor:default;">Disponible ${m}<b>${dinero(resumen.Total[m], m)}</b></span>`).join('');
            $('#kpis').html(chip('CAJA', 'Cajas', resumen.Cajas || 0, tipo === 'CAJA') + chip('BANCO', 'Bancos', resumen.Bancos || 0, tipo === 'BANCO') + tot);
        }
        $('#kpis').on('click', '.kpi-chip[data-k]', function() {
            const k = $(this).data('k');
            $('#selFiltroTipo').val($('#selFiltroTipo').val() === k ? '' : k);
            refrescarSelect('selFiltroTipo');
            cargar();
        });

        function pintar() {
            const tbody = $('#dgvDatos tbody');
            if (!lista.length) {
                tbody.html('<tr><td colspan="9" class="vacio"><i class="bi bi-bank"></i>No hay cajas ni bancos con esos filtros.</td></tr>');
                return;
            }
            tbody.html(lista.map(c => {
                const b = (cls, color, ico, tit) => ` <button class="btn-small ${color} waves-effect waves-light ${cls}" data-id="${c.IdCajaBanco}" title="${tit}"><i class="bi ${ico}"></i></button>`;
                let acc = b('btn-mov', 'indigo', 'bi-list-ul', 'Ver movimientos');
                if (puedeGestionar) {
                    acc += b('btn-editar', 'blue', 'bi-pencil', 'Editar');
                    acc += b('btn-estado', c.Activa ? 'grey' : 'teal', c.Activa ? 'bi-slash-circle' : 'bi-check-circle', c.Activa ? 'Inactivar' : 'Activar');
                    if (!c.Movimientos && !c.Recibos) acc += b('btn-eliminar', 'red', 'bi-trash', 'Eliminar');
                }
                const sub = c.Tipo === 'BANCO' ? `<div class="cb-sub">${esc(c.Banco || '')}${c.NumeroCuenta ? ' · ' + esc(c.NumeroCuenta) : ''}</div>` : '';
                return `<tr class="${c.Activa ? '' : 'cb-inactiva'}">
                    <td><b>${esc(c.Nombre)}</b>${sub}</td>
                    <td class="text-center"><span class="chip chip-sm ${c.Tipo === 'BANCO' ? 'blue lighten-4' : 'amber lighten-4'}">${c.Tipo === 'BANCO' ? 'Banco' : 'Caja'}</span></td>
                    <td class="text-center">${esc(c.Moneda)}</td>
                    <td class="text-right">${dinero(c.SaldoInicial, c.Moneda)}</td>
                    <td class="text-right">${dinero(c.Ingresos, c.Moneda)}</td>
                    <td class="text-right">${dinero(c.Gastos, c.Moneda)}</td>
                    <td class="text-right ${c.Saldo < 0 ? 'cb-neg' : ''}"><b>${dinero(c.Saldo, c.Moneda)}</b></td>
                    <td class="text-center"><span class="chip chip-sm ${c.Activa ? 'green lighten-4' : 'grey lighten-2'}">${c.Activa ? 'Activa' : 'Inactiva'}</span></td>
                    <td class="text-center nowrap">${acc}</td></tr>`;
            }).join(''));
        }

        $('#selFiltroTipo, #selFiltroEstado').on('change', () => {
            cargar();
        });
        let t = null;
        $('#txtBuscar').on('input', () => {
            clearTimeout(t);
            t = setTimeout(cargar, 250);
        });

        function alternarBanco() {
            const banco = $('#selTipo').val() === 'BANCO';
            $('#bloqueBanco').toggle(banco);
        }
        $('#selTipo').on('change', alternarBanco);

        function abrir(c) {
            editId = c ? c.IdCajaBanco : 0;
            $('#cbTitulo').text(c ? 'Editar caja o banco' : 'Nueva caja o banco');
            $('#selTipo').val(c ? c.Tipo : 'CAJA');
            $('#selMoneda').val(c ? c.Moneda : 'HNL');
            $('#txtNombre').val(c ? c.Nombre : '');
            $('#txtBanco').val(c ? c.Banco || '' : '');
            $('#txtNumero').val(c ? c.NumeroCuenta || '' : '');
            $('#txtSaldo').val(c ? c.SaldoInicial.toFixed(2) : '0.00');
            const uso = !!(c && (c.Movimientos > 0 || c.Recibos > 0));
            $('#selTipo, #selMoneda').prop('disabled', uso);
            $('#txtSaldo').prop('disabled', uso);
            $('#lblBloqueo').text(uso ? 'Ya tiene movimientos: el tipo, la moneda y el saldo inicial no se pueden cambiar.' : '');
            ['selTipo', 'selMoneda'].forEach(refrescarSelect);
            alternarBanco();
            M.updateTextFields();
            modalCb.open();
            setTimeout(() => $('#txtNombre').trigger('focus'), 250);
        }
        $('#btnNuevo').on('click', () => abrir(null));
        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            abrir(porId($(this).data('id')));
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#txtNombre').val().trim()) return toast('Escriba el nombre.');
            if ($('#selTipo').val() === 'BANCO' && !$('#txtBanco').val().trim()) return toast('Indique el banco.');
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    id: editId,
                    tipo: $('#selTipo').val(),
                    moneda: $('#selMoneda').val(),
                    nombre: $('#txtNombre').val().trim(),
                    banco: $('#txtBanco').val().trim(),
                    numero: $('#txtNumero').val().trim(),
                    saldo: $('#txtSaldo').val().trim()
                }, function(r) {
                    if (r.success) {
                        modalCb.close();
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo guardar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $('#dgvDatos tbody').on('click', '.btn-estado', function() {
            const c = porId($(this).data('id'));
            if (!c || !confirm(`¿${c.Activa ? 'Inactivar' : 'Activar'} "${c.Nombre}"?`)) return;
            $.post(API, {
                action: 'estado',
                id: c.IdCajaBanco,
                activa: c.Activa ? 0 : 1
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    cargar();
                } else toast(r.error || 'No se pudo cambiar el estado');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        $('#dgvDatos tbody').on('click', '.btn-eliminar', function() {
            const c = porId($(this).data('id'));
            if (!c || !confirm(`¿Eliminar "${c.Nombre}"? Esta acción no se puede deshacer.`)) return;
            $.post(API, {
                action: 'eliminar',
                id: c.IdCajaBanco
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    cargar();
                } else toast(r.error || 'No se pudo eliminar');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al eliminar')));
        });

        $('#dgvDatos tbody').on('click', '.btn-mov', function() {
            const c = porId($(this).data('id'));
            if (!c) return;
            $('#movTitulo').text(c.Nombre);
            $('#movSub').text('Últimos 100 movimientos · Saldo actual ' + dinero(c.Saldo, c.Moneda));
            $('#dgvMov tbody').html('<tr><td colspan="6" class="vacio">Cargando...</td></tr>');
            modalMov.open();
            $.getJSON(API, {
                action: 'movimientos',
                id: c.IdCajaBanco
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                $('#dgvMov tbody').html(r.data.length ? r.data.map(m => {
                    const ing = m.TipoMovimiento === 'INGRESO';
                    return `<tr style="${m.Estado === 'ANULADO' ? 'text-decoration:line-through;color:#9e9e9e;' : ''}">
                        <td>${esc(m.Fecha)}</td><td>${esc(m.Concepto)}</td><td>${esc(m.CuentaCodigo)} · ${esc(m.CuentaNombre)}</td>
                        <td class="text-center">${esc(m.MetodoPago)}</td><td>${esc(m.Referencia || '')}</td>
                        <td class="text-right" style="color:${ing ? '#2e7d32' : '#c62828'};">${ing ? '+' : '-'} ${dinero(m.Monto, c.Moneda)}</td></tr>`;
                }).join('') : '<tr><td colspan="6" class="vacio"><i class="bi bi-inbox"></i>Sin movimientos.</td></tr>');
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los movimientos')));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            puedeGestionar = !!r.puedeGestionar;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnNuevo').toggle(puedeGestionar);
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>