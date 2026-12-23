<style>
    #coWrap select {
        display: none !important;
    }

    .co-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .co-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .co-kpis small {
        display: block;
        color: #78909c;
    }

    .co-kpis b {
        font-size: 1.15rem;
    }

    .co-kpis .rojo {
        background: #ffebee;
    }

    .co-kpis .verde {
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

    .co-anulada td {
        background: #fafafa;
        color: #9e9e9e;
    }

    .co-anulada .monto {
        text-decoration: line-through;
    }

    .co-saldo {
        font-size: 1.6rem;
        font-weight: 700;
    }

    .co-saldo.debe {
        color: #c62828;
    }

    .co-saldo.cero {
        color: #2e7d32;
    }

    .co-sec {
        margin: 14px 0 4px;
        font-weight: 600;
    }
</style>

<div class="row" id="coWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-cash-stack me-2"></i>Comisiones de vendedores <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn blue waves-effect waves-light" id="btnNuevoV" style="display:none;"><i class="bi bi-person-plus"></i> Nuevo vendedor</button>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m5">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Nombre, identidad o teléfono</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fEstado">
                            <option value="ACTIVO">Activos</option>
                            <option value="INACTIVO">Inactivos</option>
                            <option value="TODOS">Todos</option>
                        </select>
                        <label>Estado</label>
                    </div>
                    <div class="col s6 m4" style="padding-top:22px;">
                        <label><input type="checkbox" id="fSaldo" class="filled-in"><span>Solo con saldo pendiente</span></label>
                    </div>
                </div>
                <div class="co-kpis" id="coKpis"></div>
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Vendedor</th>
                                <th>Contacto</th>
                                <th class="text-end">Comisiones</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Se le debe</th>
                                <th>Último pago</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="vendModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title" id="vendTitulo">Vendedor</h5>
                <div class="input-field"><input type="text" id="vNombre" maxlength="120" autocomplete="off"><label for="vNombre">Nombre completo</label></div>
                <div class="input-field"><input type="text" id="vIdent" maxlength="30" autocomplete="off"><label for="vIdent">Identidad (opcional)</label></div>
                <div class="input-field"><input type="text" id="vTel" maxlength="30" autocomplete="off"><label for="vTel">Teléfono (opcional)</label></div>
                <div class="input-field"><input type="text" id="vObs" maxlength="255" autocomplete="off"><label for="vObs">Observación (opcional)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarV">Guardar</button>
            </div>
        </div>

        <div id="fichaModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title" id="fiNombre">Vendedor</h5>
                <div class="grey-text" id="fiDatos"></div>
                <div class="co-kpis" id="fiKpis" style="margin-top:10px;"></div>
                <div class="co-sec">Comisiones por ventas <button type="button" class="btn-small blue waves-effect waves-light" id="btnNuevaC" style="margin-left:10px;display:none;"><i class="bi bi-plus-lg"></i> Agregar comisión</button></div>
                <div class="table-wrap">
                    <table class="table table-bordered table-sm" id="tblCom">
                        <thead class="thead-primary">
                            <tr>
                                <th>Fecha</th>
                                <th>Venta</th>
                                <th class="text-end">Comisión</th>
                                <th class="text-center"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="co-sec">Pagos al vendedor <button type="button" class="btn-small green waves-effect waves-light" id="btnPagar" style="margin-left:10px;display:none;"><i class="bi bi-cash-coin"></i> Registrar pago</button></div>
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

        <div id="comModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title">Agregar comisión</h5>
                <div class="input-field"><input type="text" id="cDesc" maxlength="255" autocomplete="off"><label for="cDesc">Venta (ej.: Lote 12, bloque A, cliente Juan Pérez)</label></div>
                <div class="row" style="margin-bottom:0;">
                    <div class="input-field col s6"><input type="text" id="cMonto" inputmode="decimal" maxlength="15" autocomplete="off"><label for="cMonto">Comisión (L)</label></div>
                    <div class="input-field col s6"><input type="date" id="cFecha"><label for="cFecha" class="active">Fecha de la venta</label></div>
                </div>
                <p class="grey-text" style="font-size:.85em;">Solo aumenta lo que se le debe al vendedor; no mueve dinero hasta que se le pague.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarC">Guardar</button>
            </div>
        </div>

        <div id="pagModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Registrar pago de comisión</h5>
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
                <button type="button" class="btn-flat waves-effect" id="btnTodo"><i class="bi bi-arrow-down-circle"></i> Pagar todo el saldo</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarP"><i class="bi bi-check2-circle"></i> Pagar</button>
            </div>
        </div>

        <div id="adjModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title">Adjuntar comprobante</h5>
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
                <h5 class="modal-title" id="motTitulo">Anular</h5>
                <p id="motAviso" class="grey-text" style="font-size:.9em;"></p>
                <div class="input-field"><input type="text" id="motTexto" maxlength="255" autocomplete="off"><label for="motTexto">Motivo (mínimo 5 caracteres)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Volver</button>
                <button type="button" class="btn red waves-effect waves-light" id="btnMotivo">Anular</button>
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
        const API = '../../controllers/ComisionController.php';
        const URL_PAGO = '../../reports/pago_comision.php';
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
            idVend = 0,
            fichaAct = null,
            tBuscar = null,
            peticion = 0,
            accion = null,
            idAcc = 0,
            idPagoVoucher = 0,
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
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#coWrap select'));

        const mVend = M.Modal.init(document.getElementById('vendModal'));
        const mFicha = M.Modal.init(document.getElementById('fichaModal'));
        const mCom = M.Modal.init(document.getElementById('comModal'));
        const mPag = M.Modal.init(document.getElementById('pagModal'), {
            dismissible: false
        });
        const mMot = M.Modal.init(document.getElementById('motModal'));
        const mDoc = M.Modal.init(document.getElementById('docModal'), {
            onCloseEnd: () => $('#docMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', function(e) {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-reporte') mDoc.close();
        });

        function pintar(r) {
            const t = r.resumen;
            $('#coKpis').html(
                `<div><small>Comisiones registradas</small><b>${dinero(t.comisiones)}</b></div>` +
                `<div class="verde"><small>Pagado</small><b>${dinero(t.pagado)}</b></div>` +
                `<div class="${t.saldo > 0 ? 'rojo' : ''}"><small>Se debe en total (${t.conSaldo} vendedor/es)</small><b>${dinero(t.saldo)}</b></div>`);
            const tb = $('#dgvDatos tbody');
            if (!r.data.length) {
                tb.html('<tr><td colspan="7" class="res-vacio"><i class="bi bi-people"></i>No hay vendedores con esos filtros.</td></tr>');
                return;
            }
            tb.html(r.data.map(v => `<tr>
                <td><b>${esc(v.Nombre)}</b>${v.Activo ? '' : ' <span class="chip chip-sm grey lighten-3">Inactivo</span>'}${v.Identificacion ? '<br><small class="grey-text">' + esc(v.Identificacion) + '</small>' : ''}</td>
                <td>${esc(v.Telefono || '—')}</td>
                <td class="text-end">${dinero(v.Comisiones)}</td>
                <td class="text-end">${dinero(v.Pagado)}</td>
                <td class="text-end"><b class="${v.Saldo > 0.004 ? 'red-text' : 'green-text'}">${dinero(v.Saldo)}</b></td>
                <td>${v.UltimoPago ? fecha(v.UltimoPago) : '—'}</td>
                <td class="text-center nowrap">
                    <button class="btn-small blue waves-effect waves-light btn-ficha" data-id="${v.IdVendedor}" title="Ver detalle"><i class="bi bi-journal-text"></i></button>
                    ${cfg.puedeGestionar ? `<button class="btn-small teal waves-effect waves-light btn-editv" data-i='${esc(JSON.stringify({id: v.IdVendedor, n: v.Nombre, i: v.Identificacion, t: v.Telefono, o: v.Observacion}))}' title="Editar"><i class="bi bi-pencil"></i></button>
                    <button class="btn-small ${v.Activo ? 'grey' : 'green'} waves-effect waves-light btn-activo" data-id="${v.IdVendedor}" data-a="${v.Activo ? 0 : 1}" title="${v.Activo ? 'Desactivar' : 'Activar'}"><i class="bi bi-${v.Activo ? 'person-dash' : 'person-check'}"></i></button>` : ''}
                </td></tr>`).join(''));
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                q: $('#fQ').val().trim(),
                estado: $('#fEstado').val(),
                conSaldo: $('#fSaldo').is(':checked') ? 1 : 0
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar los vendedores'));
            });
        }
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#fEstado, #fSaldo').on('change', cargar);

        $('#btnNuevoV').on('click', () => abrirVend({}));

        function abrirVend(v) {
            idVend = v.id || 0;
            $('#vendTitulo').text(idVend ? 'Editar vendedor' : 'Nuevo vendedor');
            $('#vNombre').val(v.n || '');
            $('#vIdent').val(v.i || '');
            $('#vTel').val(v.t || '');
            $('#vObs').val(v.o || '');
            M.updateTextFields();
            mVend.open();
        }
        $('#dgvDatos tbody').on('click', '.btn-editv', function() {
            abrirVend($(this).data('i'));
        });
        $('#btnGuardarV').on('click', function() {
            const btn = $(this).prop('disabled', true);
            $.post(API, {
                action: 'guardarVendedor',
                id: idVend,
                nombre: $('#vNombre').val(),
                identificacion: $('#vIdent').val(),
                telefono: $('#vTel').val(),
                observacion: $('#vObs').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg);
                mVend.close();
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => btn.prop('disabled', false));
        });
        $('#dgvDatos tbody').on('click', '.btn-activo', function() {
            $.post(API, {
                action: 'activarVendedor',
                id: $(this).data('id'),
                activo: $(this).data('a')
            }, function(r) {
                toast(r.success ? r.msg : (r.error || 'No se pudo cambiar'));
                if (r.success) cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        function abrirFicha(id, abrir) {
            $.getJSON(API, {
                action: 'ficha',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                fichaAct = r;
                idVend = id;
                const v = r.vendedor,
                    s = r.saldo;
                $('#fiNombre').text(v.Nombre);
                $('#fiDatos').text([v.Identificacion, v.Telefono].filter(Boolean).join(' · '));
                $('#fiKpis').html(
                    `<div><small>Comisiones</small><b>${dinero(s.comisiones)}</b></div><div class="verde"><small>Pagado</small><b>${dinero(s.pagado)}</b></div>` +
                    `<div class="${s.saldo > 0.004 ? 'rojo' : 'verde'}"><small>Se le debe</small><b>${dinero(s.saldo)}</b></div>`);
                $('#btnNuevaC').toggle(!!cfg.puedeGestionar && !!v.Activo);
                $('#btnPagar').toggle(!!cfg.puedeGestionar && !!v.Activo && s.saldo > 0.004);
                $('#tblCom tbody').html(r.comisiones.length ? r.comisiones.map(c => {
                    const an = c.Estado !== 'VIGENTE';
                    return `<tr class="${an ? 'co-anulada' : ''}"><td>${fecha(c.Fecha)}</td><td>${esc(c.Descripcion)}${an ? `<br><small class="red-text">Anulada: ${esc(c.MotivoAnulacion)}</small>` : ''}</td>
                        <td class="text-end"><b class="monto">${dinero(c.Monto)}</b></td>
                        <td class="text-center">${!an && cfg.puedeGestionar ? `<button class="btn-small red waves-effect waves-light btn-anc" data-id="${c.IdComision}" title="Anular"><i class="bi bi-x-lg"></i></button>` : ''}</td></tr>`;
                }).join('') : '<tr><td colspan="4" class="res-vacio">Sin comisiones registradas.</td></tr>');
                $('#tblPag tbody').html(r.pagos.length ? r.pagos.map(p => {
                    const an = p.Estado !== 'VIGENTE';
                    return `<tr class="${an ? 'co-anulada' : ''}"><td><b>${esc(p.Numero)}</b>${an ? `<br><small class="red-text">Anulado: ${esc(p.MotivoAnulacion)}</small>` : ''}</td><td>${fecha(p.Fecha)}</td>
                        <td>${esc(METODOS[p.MetodoPago] || p.MetodoPago)}${p.Referencia ? '<br><small class="grey-text">' + esc(p.Referencia) + '</small>' : ''}</td><td>${esc(p.Caja || '—')}</td>
                        <td class="text-end"><b class="monto">${dinero(p.Monto)}</b></td>
                        <td class="text-center nowrap"><button class="btn-small blue waves-effect waves-light btn-docp" data-id="${p.IdPago}" title="Comprobante"><i class="bi bi-receipt"></i></button>
                        ${p.TieneVoucher ? `<a class="btn-small grey darken-1 waves-effect waves-light" target="_blank" rel="noopener" href="${API}?action=verVoucher&id=${p.IdPago}" title="Voucher"><i class="bi bi-paperclip"></i></a>` :
                            (!an && cfg.puedeGestionar && p.MetodoPago !== 'EFECTIVO' ? `<button class="btn-small orange waves-effect waves-light btn-adjuntar" data-id="${p.IdPago}" title="Adjuntar voucher pendiente"><i class="bi bi-upload"></i></button>` : '')}
                        ${!an && cfg.puedeGestionar ? `<button class="btn-small red waves-effect waves-light btn-anp" data-id="${p.IdPago}" data-num="${esc(p.Numero)}" title="Anular pago"><i class="bi bi-x-lg"></i></button>` : ''}</td></tr>`;
                }).join('') : '<tr><td colspan="6" class="res-vacio">Sin pagos registrados.</td></tr>');
                if (abrir) mFicha.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el vendedor')));
        }
        $('#dgvDatos tbody').on('click', '.btn-ficha', function() {
            abrirFicha($(this).data('id'), true);
        });

        $('#btnNuevaC').on('click', function() {
            $('#cDesc, #cMonto').val('');
            $('#cFecha').val(cfg.hoy);
            M.updateTextFields();
            mCom.open();
        });
        $('#btnGuardarC').on('click', function() {
            const btn = $(this).prop('disabled', true);
            $.post(API, {
                action: 'crearComision',
                vendedor: idVend,
                descripcion: $('#cDesc').val(),
                monto: $('#cMonto').val().replace(/,/g, ''),
                fecha: $('#cFecha').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg);
                mCom.close();
                abrirFicha(idVend, false);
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
        $('#btnPagar').on('click', function() {
            const s = fichaAct.saldo.saldo;
            $('#pagInfo').text(`${fichaAct.vendedor.Nombre} · se le debe ${dinero(s)}. Puede pagar una parte o todo.`);
            $('#pMonto, #pRef, #pObs, #lblVoucher').val('');
            $('#pVoucher').val('');
            $('#pFecha').val(cfg.hoy);
            $('#pMetodo').html(cfg.metodos.map(m => `<option value="${m}">${esc(METODOS[m] || m)}</option>`).join(''));
            $('#pCaja').html(cfg.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}</option>`).join(''));
            refrescarSelect();
            ajustarMetodo();
            M.updateTextFields();
            mPag.open();
        });
        $('#btnTodo').on('click', function() {
            $('#pMonto').val(fichaAct.saldo.saldo.toFixed(2));
            M.updateTextFields();
        });
        $('#btnGuardarP').on('click', function() {
            if (guardando) return;
            const monto = num($('#pMonto').val().replace(/,/g, ''));
            if (monto <= 0) return toast('Escriba el monto a pagar.');
            if (monto > fichaAct.saldo.saldo + 0.004) return toast('El monto supera lo que se le debe al vendedor.');
            const metodo = $('#pMetodo').val();
            const arch = document.getElementById('pVoucher').files[0];
            if (metodo !== 'EFECTIVO' && !$('#pRef').val().trim()) return toast('Escriba la referencia del pago.');
            if (REQ_VOUCHER.indexOf(metodo) >= 0 && !arch) return toast('Adjunte el voucher del pago.');
            if (arch && arch.size > 10485760) return toast('El voucher debe pesar como máximo 10 MB.');
            const fd = new FormData();
            fd.append('action', 'pagar');
            fd.append('vendedor', idVend);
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
                abrirFicha(idVend, false);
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

        function motivo(tipo, id, titulo, aviso) {
            accion = tipo;
            idAcc = id;
            $('#motTitulo').text(titulo);
            $('#motAviso').text(aviso);
            $('#motTexto').val('');
            M.updateTextFields();
            mMot.open();
            setTimeout(() => $('#motTexto').trigger('focus'), 250);
        }
        $('#tblCom').on('click', '.btn-anc', function() {
            motivo('anularComision', $(this).data('id'), 'Anular comisión', 'Se descuenta de lo que se le debe al vendedor. No se puede anular si los pagos ya la cubren.');
        });
        $('#tblPag').on('click', '.btn-anp', function() {
            motivo('anularPago', $(this).data('id'), 'Anular pago ' + $(this).data('num'), 'El dinero vuelve a la caja o banco y la deuda con el vendedor se restaura.');
        });
        $('#btnMotivo').on('click', function() {
            const m = $('#motTexto').val().trim();
            if (m.length < 5) return toast('Escriba el motivo (mínimo 5 caracteres).');
            const btn = $(this).prop('disabled', true);
            $.post(API, {
                action: accion,
                id: idAcc,
                motivo: m
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo anular');
                toast(r.msg);
                mMot.close();
                abrirFicha(idVend, false);
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al anular'))).always(() => btn.prop('disabled', false));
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
            return `comprobante_pegado_${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}.${ext}`;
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
                    abrirFicha(idVend, false);
                } else btn.prop('disabled', false);
            }).fail(xhr => {
                toast(errorDe(xhr, 'Error al subir el voucher'));
                btn.prop('disabled', false);
            });
        });

        if (window.__comisionPegar) document.removeEventListener('paste', window.__comisionPegar);
        window.__comisionPegar = function(e) {
            if (!document.getElementById('pagModal')) {
                document.removeEventListener('paste', window.__comisionPegar);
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
        document.addEventListener('paste', window.__comisionPegar);

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            cfg = r;
            if (r.puedeGestionar) $('#btnNuevoV').show();
            refrescarSelect();
            M.updateTextFields();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>