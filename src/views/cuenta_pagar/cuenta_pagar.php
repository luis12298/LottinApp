<style>
    #cxWrap select {
        display: none !important;
    }

    .cx-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .cx-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .cx-kpis small {
        display: block;
        color: #78909c;
    }

    .cx-kpis b {
        font-size: 1.15rem;
    }

    .cx-kpis .rojo {
        background: #ffebee;
    }

    .cx-kpis .naranja {
        background: #fff3e0;
    }

    .cx-kpis .verde {
        background: #e8f5e9;
    }

    .res-vacio {
        text-align: center;
        color: #90a4ae;
        padding: 34px 0;
    }

    .res-vacio i {
        font-size: 2.4rem;
        display: block;
        margin-bottom: 6px;
    }

    .nowrap {
        white-space: nowrap;
    }

    .cx-cerrada td {
        background: #fafafa;
        color: #9e9e9e;
    }

    .cx-anulada .monto {
        text-decoration: line-through;
    }

    .cx-sec {
        margin: 14px 0 4px;
        font-weight: 600;
    }
</style>

<div class="row" id="cxWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-receipt-cutoff me-2"></i>Cuentas por pagar <small class="grey-text" id="lblEmpresa"></small></h3>
                <div>
                    <button type="button" class="btn-flat waves-effect" id="btnProveedores"><i class="bi bi-truck"></i> Proveedores</button>
                    <button type="button" class="btn blue waves-effect waves-light" id="btnNueva" style="display:none;"><i class="bi bi-plus-lg"></i> Nueva cuenta</button>
                </div>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m3">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Proveedor o descripción</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fEstado">
                            <option value="ABIERTA">Abiertas</option>
                            <option value="SIN_MONTO">Con monto por definir</option>
                            <option value="SALDADA">Saldadas</option>
                            <option value="ANULADA">Anuladas</option>
                            <option value="TODAS">Todas</option>
                        </select>
                        <label>Estado</label>
                    </div>
                    <div class="input-field col s6 m3"><select id="fProveedor">
                            <option value="">Todos</option>
                        </select><label>Proveedor</label></div>
                    <div class="input-field col s6 m3"><select id="fProyecto">
                            <option value="">Todos</option>
                        </select><label>Proyecto</label></div>
                </div>
                <div class="cx-kpis" id="cxKpis"></div>
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Proveedor</th>
                                <th>Cuenta</th>
                                <th>Proyecto / etapa</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Saldo</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="nuevaModal" class="modal modal-md modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Nueva cuenta por pagar</h5>
                <div class="row">
                    <div class="input-field col s12"><select id="nProveedor"></select><label>Proveedor</label></div>
                    <div class="input-field col s12 m6"><select id="nProyecto"></select><label>Proyecto</label></div>
                    <div class="input-field col s12 m6"><select id="nEtapa"></select><label>Etapa</label></div>
                    <div class="input-field col s12"><select id="nCuenta"></select><label>Categoría del gasto</label></div>
                    <div class="input-field col s12"><input type="text" id="nDesc" maxlength="255" autocomplete="off"><label for="nDesc">Qué se compró (ej.: cemento y varilla)</label></div>
                    <div class="input-field col s6"><input type="text" id="nMonto" inputmode="decimal" maxlength="15" autocomplete="off"><label for="nMonto">Monto total (L), déjelo vacío si no se sabe</label></div>
                    <div class="input-field col s6"><input type="date" id="nFecha"><label for="nFecha" class="active">Fecha</label></div>
                </div>
                <p class="grey-text" style="font-size:.85em;">Si el monto se desconoce por un arreglo verbal, deje el total vacío: igual puede ir abonando y definir el total cuando lo sepa.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarN">Guardar</button>
            </div>
        </div>

        <div id="fichaModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title" id="fiTitulo">Cuenta</h5>
                <div class="grey-text" id="fiDatos"></div>
                <div class="cx-kpis" id="fiKpis" style="margin-top:10px;"></div>
                <div id="fiAcciones" style="margin-bottom:6px;"></div>
                <div class="cx-sec">Pagos</div>
                <div class="table-wrap">
                    <table class="table table-bordered table-sm" id="tblPag">
                        <thead class="thead-primary">
                            <tr>
                                <th>Pago</th>
                                <th>Fecha</th>
                                <th>Método</th>
                                <th>Sale de</th>
                                <th class="text-end">Monto</th>
                                <th class="text-center"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn-flat waves-effect modal-close">Cerrar</button></div>
        </div>

        <div id="editModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title">Editar cuenta</h5>
                <div class="input-field"><input type="text" id="eDesc" maxlength="255" autocomplete="off"><label for="eDesc">Descripción</label></div>
                <div class="input-field"><input type="text" id="eMonto" inputmode="decimal" maxlength="15" autocomplete="off"><label for="eMonto">Monto total (L), vacío = por definir</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarE">Guardar</button>
            </div>
        </div>

        <div id="pagModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Registrar pago</h5>
                <p id="pagInfo" class="grey-text"></p>
                <div class="row">
                    <div class="input-field col s12 m4"><input type="text" id="pMonto" inputmode="decimal" maxlength="15" autocomplete="off"><label for="pMonto">Monto a pagar (L)</label></div>
                    <div class="input-field col s6 m4"><input type="date" id="pFecha"><label for="pFecha" class="active">Fecha del pago</label></div>
                    <div class="input-field col s6 m4"><select id="pMetodo"></select><label>Método</label></div>
                    <div class="input-field col s6 m4"><select id="pCaja"></select><label>Sale de caja / banco</label></div>
                    <div class="input-field col s6 m4"><input type="text" id="pRef" maxlength="60" autocomplete="off"><label for="pRef">Referencia</label></div>
                    <div class="input-field col s12 m4"><input type="text" id="pObs" maxlength="255" autocomplete="off"><label for="pObs">Observación (opcional)</label></div>
                    <div class="col s12" id="rowVoucher" style="display:none;">
                        <div class="file-field input-field">
                            <div class="btn blue-grey"><span><i class="bi bi-paperclip"></i> Voucher</span><input type="file" id="pVoucher" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png"></div>
                            <div class="file-path-wrapper"><input class="file-path" type="text" id="lblVoucher" placeholder="PDF, JPG o PNG (máx. 10 MB)"></div>
                        </div>
                        <div class="grey-text" id="notaVoucher" style="font-size:12px;margin:-8px 0 8px;"></div>
                    </div>
                </div>
                <button type="button" class="btn-flat waves-effect" id="btnTodo" style="display:none;"><i class="bi bi-arrow-down-circle"></i> Pagar todo el saldo</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarP"><i class="bi bi-check2-circle"></i> Pagar</button>
            </div>
        </div>

        <div id="provModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Proveedores <button type="button" class="btn-small blue waves-effect waves-light" id="btnNuevoProv" style="margin-left:10px;display:none;"><i class="bi bi-plus-lg"></i> Nuevo</button></h5>
                <div class="table-wrap">
                    <table class="table table-bordered table-sm" id="tblProv">
                        <thead class="thead-primary">
                            <tr>
                                <th>Proveedor</th>
                                <th>Contacto</th>
                                <th class="text-center">Cuentas abiertas</th>
                                <th class="text-end">Se les debe (conocido)</th>
                                <th class="text-center"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn-flat waves-effect modal-close">Cerrar</button></div>
        </div>

        <div id="provFormModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title" id="pfTitulo">Proveedor</h5>
                <div class="input-field"><input type="text" id="pfNombre" maxlength="120" autocomplete="off"><label for="pfNombre">Nombre o razón social</label></div>
                <div class="input-field"><input type="text" id="pfIdent" maxlength="30" autocomplete="off"><label for="pfIdent">RTN o identidad (opcional)</label></div>
                <div class="input-field"><input type="text" id="pfTel" maxlength="30" autocomplete="off"><label for="pfTel">Teléfono (opcional)</label></div>
                <div class="input-field"><input type="text" id="pfContacto" maxlength="100" autocomplete="off"><label for="pfContacto">Persona de contacto (opcional)</label></div>
                <div class="input-field"><input type="text" id="pfObs" maxlength="255" autocomplete="off"><label for="pfObs">Observación (opcional)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarProv">Guardar</button>
            </div>
        </div>

        <div id="adjModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title">Adjuntar voucher</h5>
                <p class="grey-text" style="font-size:.9em;">Pegue la captura con <b>Ctrl+V</b> o elija un archivo (PDF, JPG o PNG, máx. 10 MB).</p>
                <button type="button" class="btn-flat waves-effect" id="btnElegirAdj"><i class="bi bi-paperclip"></i> Elegir archivo</button>
                <div id="adjVista" class="grey-text" style="margin-top:10px;min-height:24px;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnArchivarAdj" disabled><i class="bi bi-check2-circle"></i> Archivar</button>
            </div>
        </div>

        <div id="motModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title" id="motTitulo">Motivo</h5>
                <p id="motAviso" class="grey-text" style="font-size:.9em;"></p>
                <div class="input-field"><input type="text" id="motTexto" maxlength="255" autocomplete="off"><label for="motTexto">Texto (mínimo 5 caracteres)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Volver</button>
                <button type="button" class="btn red waves-effect waves-light" id="btnMotivo">Confirmar</button>
            </div>
        </div>

        <div id="docModal" class="modal" style="width:96%;max-width:900px;height:92%;max-height:92%;">
            <div class="modal-content" style="padding:0;height:100%;overflow:hidden;">
                <iframe id="docMarco" title="Comprobante" allow="clipboard-write; web-share" style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>
        <input type="file" id="fileVoucherTabla" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" style="display:none;">
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CuentaPagarController.php';
        const URL_PAGO = '../../reports/pago_proveedor.php';
        const METODOS = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        const REQ_VOUCHER = ['TRANSFERENCIA', 'DEPOSITO'];
        let cfg = {},
            ficha = null,
            idCxp = 0,
            idProv = 0,
            accion = null,
            idAcc = 0,
            idPagoVoucher = 0,
            peticion = 0,
            tBuscar = null,
            guardando = false;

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
            displayLength: 3800
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const num = v => parseFloat(v) || 0;
        const dinero = n => 'L ' + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#cxWrap select'));
        const opciones = (lista, v, t, vacio) => (vacio ? `<option value="">${vacio}</option>` : '') + lista.map(x => `<option value="${x[v]}">${esc(typeof t === 'function' ? t(x) : x[t])}</option>`).join('');

        const mNueva = M.Modal.init(document.getElementById('nuevaModal'), {
            dismissible: false
        });
        const mFicha = M.Modal.init(document.getElementById('fichaModal'));
        const mEdit = M.Modal.init(document.getElementById('editModal'));
        const mPag = M.Modal.init(document.getElementById('pagModal'), {
            dismissible: false
        });
        const mProv = M.Modal.init(document.getElementById('provModal'));
        const mProvForm = M.Modal.init(document.getElementById('provFormModal'));
        const mMot = M.Modal.init(document.getElementById('motModal'));
        const mDoc = M.Modal.init(document.getElementById('docModal'), {
            onCloseEnd: () => $('#docMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', function(e) {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-reporte') mDoc.close();
        });

        function chip(c) {
            if (c.Estado === 'ABIERTA') return c.MontoTotal === null ? '<span class="chip chip-sm orange lighten-4">Monto por definir</span>' : '<span class="chip chip-sm blue lighten-4">Abierta</span>';
            if (c.Estado === 'SALDADA') return `<span class="chip chip-sm green lighten-4">Saldada</span>${c.NotaCierre ? '<br><small class="grey-text">' + esc(c.NotaCierre) + '</small>' : ''}`;
            return `<span class="chip chip-sm red lighten-4">Anulada</span><br><small class="grey-text">${esc(c.MotivoAnulacion || '')}</small>`;
        }

        function pintar(r) {
            const k = r.kpi;
            $('#cxKpis').html(
                `<div><small>Cuentas abiertas</small><b>${k.abiertas}</b></div>` +
                `<div class="${k.debe > 0 ? 'rojo' : ''}"><small>Se debe (montos conocidos)</small><b>${dinero(k.debe)}</b></div>` +
                `<div class="${k.sinMonto ? 'naranja' : ''}"><small>Con monto por definir</small><b>${k.sinMonto}</b></div>` +
                `<div class="verde"><small>Pagado este mes</small><b>${dinero(k.pagadoMes)}</b></div>`);
            const tb = $('#dgvDatos tbody');
            if (!r.data.length) {
                tb.html('<tr><td colspan="8" class="res-vacio"><i class="bi bi-inbox"></i>No hay cuentas con esos filtros.</td></tr>');
                return;
            }
            tb.html(r.data.map(c => `<tr class="${c.Estado === 'ABIERTA' ? '' : 'cx-cerrada'}">
                <td><b>${esc(c.Proveedor)}</b></td>
                <td>${esc(c.Descripcion)}<br><small class="grey-text">${fecha(c.Fecha)} · ${esc(c.Categoria)}</small></td>
                <td>${esc(c.Proyecto)}<br><small class="grey-text">${esc(c.Etapa)}</small></td>
                <td class="text-end">${c.MontoTotal === null ? '<i class="grey-text">Por definir</i>' : dinero(c.MontoTotal)}</td>
                <td class="text-end">${dinero(c.Pagado)}${c.UltimoPago ? '<br><small class="grey-text">últ. ' + fecha(c.UltimoPago) + '</small>' : ''}</td>
                <td class="text-end">${c.Saldo === null ? '<i class="grey-text">—</i>' : `<b class="${c.Saldo > 0.004 ? 'red-text' : 'green-text'}">${dinero(c.Saldo)}</b>`}</td>
                <td>${chip(c)}</td>
                <td class="text-center nowrap"><button class="btn-small blue waves-effect waves-light btn-ficha" data-id="${c.IdCuentaPagar}" title="Ver y pagar"><i class="bi bi-journal-text"></i></button></td></tr>`).join(''));
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                q: $('#fQ').val().trim(),
                estado: $('#fEstado').val(),
                proveedor: $('#fProveedor').val(),
                proyecto: $('#fProyecto').val()
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar las cuentas'));
            });
        }
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#fEstado, #fProveedor, #fProyecto').on('change', cargar);

        function llenarFiltros() {
            $('#fProveedor').html(opciones(cfg.proveedores, 'IdProveedor', 'Nombre', 'Todos'));
            $('#fProyecto').html(opciones(cfg.proyectos, 'IdProyecto', 'Nombre', 'Todos'));
            refrescarSelect();
        }

        function recargarCatalogos(cb) {
            $.getJSON(API, {
                action: 'inicio'
            }, function(r) {
                if (r.success) {
                    cfg = r;
                    llenarFiltros();
                }
                if (cb) cb();
            });
        }

        $('#nProyecto').on('change', function() {
            const p = cfg.proyectos.find(x => String(x.IdProyecto) === $(this).val());
            $('#nEtapa').html(opciones(p ? p.Etapas : [], 'IdEtapa', 'Nombre', 'Seleccione la etapa'));
            refrescarSelect();
        });
        $('#btnNueva').on('click', function() {
            $('#nDesc, #nMonto').val('');
            $('#nFecha').val(cfg.hoy);
            $('#nProveedor').html(opciones(cfg.proveedores, 'IdProveedor', 'Nombre', 'Seleccione el proveedor'));
            $('#nProyecto').html(opciones(cfg.proyectos, 'IdProyecto', 'Nombre', 'Seleccione el proyecto'));
            $('#nEtapa').html('<option value="">Seleccione la etapa</option>');
            $('#nCuenta').html(opciones(cfg.cuentas, 'IdCuenta', x => x.Codigo + ' · ' + x.Nombre, 'Seleccione la categoría'));
            refrescarSelect();
            M.updateTextFields();
            mNueva.open();
        });
        $('#btnGuardarN').on('click', function() {
            if (guardando) return;
            if (!$('#nProveedor').val()) return toast('Seleccione el proveedor.');
            if (!$('#nProyecto').val()) return toast('Seleccione el proyecto.');
            if (!$('#nEtapa').val()) return toast('Seleccione la etapa.');
            if (!$('#nCuenta').val()) return toast('Seleccione la categoría del gasto.');
            if ($('#nDesc').val().trim().length < 3) return toast('Escriba qué se compró.');
            guardando = true;
            const btn = $(this).prop('disabled', true);
            $.post(API, {
                action: 'crear',
                proveedor: $('#nProveedor').val(),
                proyecto: $('#nProyecto').val(),
                etapa: $('#nEtapa').val(),
                cuenta: $('#nCuenta').val(),
                descripcion: $('#nDesc').val(),
                monto: $('#nMonto').val().replace(/,/g, ''),
                fecha: $('#nFecha').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg);
                mNueva.close();
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => {
                guardando = false;
                btn.prop('disabled', false);
            });
        });

        function abrirFicha(id, abrir) {
            $.getJSON(API, {
                action: 'ficha',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                ficha = r;
                idCxp = id;
                const c = r.cuenta;
                $('#fiTitulo').text(c.Proveedor + ' · ' + c.Descripcion);
                $('#fiDatos').text(`${fecha(c.Fecha)} · ${c.Proyecto} / ${c.Etapa} · ${c.Categoria}`);
                $('#fiKpis').html(
                    `<div><small>Total de la cuenta</small><b>${c.MontoTotal === null ? 'Por definir' : dinero(c.MontoTotal)}</b></div>` +
                    `<div class="verde"><small>Pagado</small><b>${dinero(c.Pagado)}</b></div>` +
                    `<div class="${c.Saldo !== null && c.Saldo > 0.004 ? 'rojo' : ''}"><small>Saldo</small><b>${c.Saldo === null ? '—' : dinero(c.Saldo)}</b></div>`);
                let a = '';
                if (cfg.puedeGestionar) {
                    if (c.Estado === 'ABIERTA') a += '<button class="btn-small green waves-effect waves-light" id="btnPagar"><i class="bi bi-cash-coin"></i> Registrar pago</button> ';
                    if (c.Estado !== 'ANULADA') a += '<button class="btn-small teal waves-effect waves-light" id="btnEditar"><i class="bi bi-pencil"></i> Editar / definir monto</button> ';
                    if (c.Estado === 'ABIERTA') a += '<button class="btn-small orange darken-2 waves-effect waves-light" id="btnCerrar" title="Dar la cuenta por saldada sin más pagos"><i class="bi bi-check2-all"></i> Dar por saldada</button> ';
                    if (c.Estado === 'SALDADA') a += '<button class="btn-small blue-grey waves-effect waves-light" id="btnReabrir"><i class="bi bi-arrow-counterclockwise"></i> Reabrir</button> ';
                    if (c.Estado !== 'ANULADA') a += '<button class="btn-small red waves-effect waves-light" id="btnAnularC"><i class="bi bi-x-lg"></i> Anular cuenta</button>';
                }
                $('#fiAcciones').html(a);
                $('#tblPag tbody').html(r.pagos.length ? r.pagos.map(p => {
                    const an = p.Estado !== 'VIGENTE';
                    return `<tr class="${an ? 'cx-cerrada cx-anulada' : ''}"><td><b>${esc(p.Numero)}</b>${an ? `<br><small class="red-text">Anulado: ${esc(p.MotivoAnulacion)}</small>` : ''}</td><td>${fecha(p.Fecha)}</td>
                        <td>${esc(METODOS[p.MetodoPago] || p.MetodoPago)}${p.Referencia ? '<br><small class="grey-text">' + esc(p.Referencia) + '</small>' : ''}</td><td>${esc(p.Caja || '—')}</td>
                        <td class="text-end"><b class="monto">${dinero(p.Monto)}</b></td>
                        <td class="text-center nowrap"><button class="btn-small blue waves-effect waves-light btn-docp" data-id="${p.IdPago}" title="Comprobante"><i class="bi bi-receipt"></i></button>
                        ${p.TieneVoucher ? `<a class="btn-small grey darken-1 waves-effect waves-light" target="_blank" rel="noopener" href="${API}?action=verVoucher&id=${p.IdPago}" title="Voucher"><i class="bi bi-paperclip"></i></a>` :
                            (!an && cfg.puedeGestionar && p.MetodoPago !== 'EFECTIVO' ? `<button class="btn-small orange waves-effect waves-light btn-adjuntar" data-id="${p.IdPago}" title="Adjuntar voucher pendiente"><i class="bi bi-upload"></i></button>` : '')}
                        ${!an && cfg.puedeGestionar ? `<button class="btn-small red waves-effect waves-light btn-anp" data-id="${p.IdPago}" data-num="${esc(p.Numero)}" title="Anular pago"><i class="bi bi-x-lg"></i></button>` : ''}</td></tr>`;
                }).join('') : '<tr><td colspan="6" class="res-vacio">Todavía no hay pagos.</td></tr>');
                if (abrir) mFicha.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar la cuenta')));
        }
        $('#dgvDatos tbody').on('click', '.btn-ficha', function() {
            abrirFicha($(this).data('id'), true);
        });

        $('#fiAcciones').on('click', '#btnEditar', function() {
            $('#eDesc').val(ficha.cuenta.Descripcion);
            $('#eMonto').val(ficha.cuenta.MontoTotal === null ? '' : ficha.cuenta.MontoTotal.toFixed(2));
            M.updateTextFields();
            mEdit.open();
        });
        $('#btnGuardarE').on('click', function() {
            const btn = $(this).prop('disabled', true);
            $.post(API, {
                action: 'editar',
                id: idCxp,
                descripcion: $('#eDesc').val(),
                monto: $('#eMonto').val().replace(/,/g, '')
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg);
                mEdit.close();
                abrirFicha(idCxp, false);
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => btn.prop('disabled', false));
        });

        function ajustarMetodo() {
            const m = $('#pMetodo').val();
            $('#rowVoucher').toggle(m !== 'EFECTIVO');
            $('#notaVoucher').text((REQ_VOUCHER.indexOf(m) >= 0 ? 'Obligatorio para transferencias y depósitos.' : 'Opcional: puede archivar el comprobante.') + ' También puede pegar una captura con Ctrl+V.');
            if (m === 'EFECTIVO') {
                $('#pVoucher').val('');
                $('#lblVoucher').val('');
            }
        }
        $('#pMetodo').on('change', ajustarMetodo);
        $('#fiAcciones').on('click', '#btnPagar', function() {
            const c = ficha.cuenta;
            $('#pagInfo').text(`${c.Proveedor} · ${c.Descripcion} · ` + (c.Saldo === null ? `Total por definir, abonado ${dinero(c.Pagado)}.` : `saldo ${dinero(c.Saldo)}.`));
            $('#btnTodo').toggle(c.Saldo !== null && c.Saldo > 0.004);
            $('#pMonto, #pRef, #pObs, #lblVoucher').val('');
            $('#pVoucher').val('');
            $('#pFecha').val(cfg.hoy);
            $('#pMetodo').html(opciones(cfg.metodos.map(m => ({
                v: m,
                t: METODOS[m] || m
            })), 'v', 't'));
            $('#pCaja').html(opciones(cfg.cajas, 'IdCajaBanco', 'Nombre'));
            refrescarSelect();
            ajustarMetodo();
            M.updateTextFields();
            mPag.open();
        });
        $('#btnTodo').on('click', function() {
            $('#pMonto').val(ficha.cuenta.Saldo.toFixed(2));
            M.updateTextFields();
        });
        $('#btnGuardarP').on('click', function() {
            if (guardando) return;
            const monto = num($('#pMonto').val().replace(/,/g, ''));
            if (monto <= 0) return toast('Escriba el monto a pagar.');
            const c = ficha.cuenta;
            if (c.Saldo !== null && monto > c.Saldo + 0.004) return toast('El monto supera el saldo de la cuenta.');
            const metodo = $('#pMetodo').val();
            const arch = document.getElementById('pVoucher').files[0];
            if (metodo !== 'EFECTIVO' && !$('#pRef').val().trim()) return toast('Escriba la referencia del pago.');
            if (REQ_VOUCHER.indexOf(metodo) >= 0 && !arch) return toast('Adjunte el voucher del pago.');
            if (arch && arch.size > 10485760) return toast('El voucher debe pesar como máximo 10 MB.');
            const fd = new FormData();
            fd.append('action', 'pagar');
            fd.append('id', idCxp);
            fd.append('monto', monto.toFixed(2));
            fd.append('fecha', $('#pFecha').val());
            fd.append('metodo', metodo);
            fd.append('caja', $('#pCaja').val());
            fd.append('referencia', $('#pRef').val().trim());
            fd.append('observacion', $('#pObs').val().trim());
            if (arch) fd.append('voucher', arch);
            guardando = true;
            $('#btnGuardarP').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(function(r) {
                if (!r.success) return toast(r.error || 'No se pudo registrar el pago');
                toast(r.msg);
                mPag.close();
                abrirFicha(idCxp, false);
                cargar();
                $('#docMarco').attr('src', URL_PAGO + '?id=' + r.pago.IdPago + '&embed=1');
                mDoc.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al registrar el pago'))).always(() => {
                guardando = false;
                $('#btnGuardarP').prop('disabled', false);
            });
        });

        $('#tblPag').on('click', '.btn-docp', function() {
            $('#docMarco').attr('src', URL_PAGO + '?id=' + $(this).data('id') + '&embed=1');
            mDoc.open();
        });

        function motivo(tipo, id, titulo, aviso, boton) {
            accion = tipo;
            idAcc = id;
            $('#motTitulo').text(titulo);
            $('#motAviso').text(aviso);
            $('#btnMotivo').text(boton);
            $('#motTexto').val('');
            M.updateTextFields();
            mMot.open();
            setTimeout(() => $('#motTexto').trigger('focus'), 250);
        }
        $('#tblPag').on('click', '.btn-anp', function() {
            motivo('anularPago', $(this).data('id'), 'Anular pago ' + $(this).data('num'), 'El dinero vuelve a la caja o banco y la cuenta recupera el saldo.', 'Anular');
        });
        $('#fiAcciones').on('click', '#btnAnularC', function() {
            motivo('anular', idCxp, 'Anular cuenta', 'Solo se puede si no tiene pagos vigentes.', 'Anular');
        });
        $('#fiAcciones').on('click', '#btnCerrar', function() {
            motivo('cerrar', idCxp, 'Dar por saldada', 'Escriba la razón (ej.: arreglo verbal, el proveedor dio por pagada la cuenta). Puede reabrirla después.', 'Saldar');
        });
        $('#fiAcciones').on('click', '#btnReabrir', function() {
            $.post(API, {
                action: 'reabrir',
                id: idCxp
            }, function(r) {
                toast(r.success ? r.msg : (r.error || 'No se pudo reabrir'));
                if (r.success) {
                    abrirFicha(idCxp, false);
                    cargar();
                }
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al reabrir')));
        });
        $('#btnMotivo').on('click', function() {
            const m = $('#motTexto').val().trim();
            if (m.length < 5) return toast('Escriba el texto (mínimo 5 caracteres).');
            const datos = {
                action: accion,
                id: idAcc
            };
            datos[accion === 'cerrar' ? 'nota' : 'motivo'] = m;
            const btn = $(this).prop('disabled', true);
            $.post(API, datos, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo completar');
                toast(r.msg);
                mMot.close();
                abrirFicha(idCxp, false);
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => btn.prop('disabled', false));
        });

        const TIPOS_OK = ['image/png', 'image/jpeg', 'application/pdf'];
        const MAX_VOUCHER = 10485760;
        let archAdj = null;
        const mAdj = M.Modal.init(document.getElementById('adjModal'), {
            onCloseEnd: () => {
                archAdj = null;
            }
        });

        function nombrePegado(f) {
            const d = new Date();
            const p = n => String(n).padStart(2, '0');
            const ext = f.type === 'image/jpeg' ? 'jpg' : 'png';
            return `voucher_pegado_${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}.${ext}`;
        }

        function elegirAdj(f) {
            if (f.size > MAX_VOUCHER) return toast('El voucher debe pesar como máximo 10 MB.');
            archAdj = f;
            $('#adjVista').html(`<i class="bi bi-file-earmark-check"></i> ${esc(f.name)} · ${Math.max(1, Math.round(f.size / 1024))} KB`);
            $('#btnArchivarAdj').prop('disabled', false);
        }

        $('#tblPag').on('click', '.btn-adjuntar', function() {
            idPagoVoucher = $(this).data('id');
            archAdj = null;
            $('#adjVista').text('');
            $('#btnArchivarAdj').prop('disabled', true);
            mAdj.open();
        });
        $('#btnElegirAdj').on('click', () => $('#fileVoucherTabla').val('').trigger('click'));
        $('#fileVoucherTabla').on('change', function() {
            const f = this.files[0];
            if (f) elegirAdj(f);
        });
        $('#btnArchivarAdj').on('click', function() {
            if (!archAdj || !idPagoVoucher) return;
            const btn = $(this).prop('disabled', true);
            const fd = new FormData();
            fd.append('action', 'subirVoucher');
            fd.append('id', idPagoVoucher);
            fd.append('voucher', archAdj);
            $.ajax({
                url: API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(r => {
                toast(r.success ? r.msg : (r.error || 'No se pudo subir'));
                if (r.success) {
                    mAdj.close();
                    abrirFicha(idCxp, false);
                } else btn.prop('disabled', false);
            }).fail(xhr => {
                toast(errorDe(xhr, 'Error al subir el voucher'));
                btn.prop('disabled', false);
            });
        });

        if (window.__cxpPegar) document.removeEventListener('paste', window.__cxpPegar);
        window.__cxpPegar = function(e) {
            if (!document.getElementById('pagModal')) {
                document.removeEventListener('paste', window.__cxpPegar);
                return;
            }
            const items = (e.clipboardData && e.clipboardData.items) || [];
            let archivo = null;
            for (let i = 0; i < items.length; i++) {
                if (items[i].kind === 'file' && TIPOS_OK.indexOf(items[i].type) >= 0) {
                    archivo = items[i].getAsFile();
                    break;
                }
            }
            if (!archivo) return;
            const enAdj = M.Modal.getInstance(document.getElementById('adjModal')).isOpen;
            const enPago = M.Modal.getInstance(document.getElementById('pagModal')).isOpen;
            if (!enAdj && !enPago) return;
            if (enPago && !enAdj && !$('#rowVoucher').is(':visible')) return toast('Para adjuntar el comprobante cambie el método a transferencia, depósito, cheque o tarjeta.');
            e.preventDefault();
            if (archivo.size > MAX_VOUCHER) return toast('El voucher debe pesar como máximo 10 MB.');
            const f = new File([archivo], archivo.name && archivo.name !== 'image.png' ? archivo.name : nombrePegado(archivo), {
                type: archivo.type
            });
            if (enAdj) {
                elegirAdj(f);
                return toast('Captura pegada. Pulse Archivar.');
            }
            const dt = new DataTransfer();
            dt.items.add(f);
            document.getElementById('pVoucher').files = dt.files;
            $('#lblVoucher').val(f.name);
            toast('Captura pegada como comprobante.');
        };
        document.addEventListener('paste', window.__cxpPegar);

        function cargarProv() {
            $.getJSON(API, {
                action: 'proveedores',
                estado: 'TODOS'
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                $('#tblProv tbody').html(r.data.length ? r.data.map(p => `<tr>
                    <td><b>${esc(p.Nombre)}</b>${p.Activo ? '' : ' <span class="chip chip-sm grey lighten-3">Inactivo</span>'}${p.Identificacion ? '<br><small class="grey-text">' + esc(p.Identificacion) + '</small>' : ''}</td>
                    <td>${esc([p.Contacto, p.Telefono].filter(Boolean).join(' · ') || '—')}</td>
                    <td class="text-center">${p.Abiertas}</td>
                    <td class="text-end"><b class="${p.Debe > 0.004 ? 'red-text' : ''}">${dinero(p.Debe)}</b></td>
                    <td class="text-center nowrap">${cfg.puedeGestionar ? `<button class="btn-small teal waves-effect waves-light btn-editp" data-i='${esc(JSON.stringify({id: p.IdProveedor, n: p.Nombre, i: p.Identificacion, t: p.Telefono, c: p.Contacto, o: p.Observacion}))}'><i class="bi bi-pencil"></i></button>
                    <button class="btn-small ${p.Activo ? 'grey' : 'green'} waves-effect waves-light btn-activop" data-id="${p.IdProveedor}" data-a="${p.Activo ? 0 : 1}" title="${p.Activo ? 'Desactivar' : 'Activar'}"><i class="bi bi-${p.Activo ? 'slash-circle' : 'check-circle'}"></i></button>` : ''}</td></tr>`).join('') : '<tr><td colspan="5" class="res-vacio">Todavía no hay proveedores.</td></tr>');
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar proveedores')));
        }
        $('#btnProveedores').on('click', function() {
            $('#btnNuevoProv').toggle(!!cfg.puedeGestionar);
            cargarProv();
            mProv.open();
        });

        function abrirProvForm(p) {
            idProv = p.id || 0;
            $('#pfTitulo').text(idProv ? 'Editar proveedor' : 'Nuevo proveedor');
            $('#pfNombre').val(p.n || '');
            $('#pfIdent').val(p.i || '');
            $('#pfTel').val(p.t || '');
            $('#pfContacto').val(p.c || '');
            $('#pfObs').val(p.o || '');
            M.updateTextFields();
            mProvForm.open();
        }
        $('#btnNuevoProv').on('click', () => abrirProvForm({}));
        $('#tblProv').on('click', '.btn-editp', function() {
            abrirProvForm($(this).data('i'));
        });
        $('#tblProv').on('click', '.btn-activop', function() {
            $.post(API, {
                action: 'activarProveedor',
                id: $(this).data('id'),
                activo: $(this).data('a')
            }, function(r) {
                toast(r.success ? r.msg : (r.error || 'No se pudo cambiar'));
                if (r.success) {
                    cargarProv();
                    recargarCatalogos();
                }
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });
        $('#btnGuardarProv').on('click', function() {
            const btn = $(this).prop('disabled', true);
            $.post(API, {
                action: 'guardarProveedor',
                id: idProv,
                nombre: $('#pfNombre').val(),
                identificacion: $('#pfIdent').val(),
                telefono: $('#pfTel').val(),
                contacto: $('#pfContacto').val(),
                observacion: $('#pfObs').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg);
                mProvForm.close();
                cargarProv();
                recargarCatalogos();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => btn.prop('disabled', false));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            cfg = r;
            if (r.puedeGestionar) $('#btnNueva').show();
            llenarFiltros();
            M.updateTextFields();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>