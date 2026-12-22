<style>
    #acWrap select {
        display: none !important;
    }

    .ac-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .ac-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .ac-kpis small {
        display: block;
        color: #78909c;
    }

    .ac-kpis b {
        font-size: 1.15rem;
    }

    .ac-kpis .rojo {
        background: #ffebee;
    }

    .ac-kpis .naranja {
        background: #fff3e0;
    }

    .ac-kpis .verde {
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

    .ac-inactivo td {
        background: #fafafa;
        color: #9e9e9e;
    }

    .ac-anulado td {
        background: #fafafa;
        color: #9e9e9e;
    }

    .ac-anulado .monto {
        text-decoration: line-through;
    }

    .ac-sec {
        margin: 14px 0 4px;
        font-weight: 600;
    }
</style>

<div class="row" id="acWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-bank me-2"></i>Acreedores <small class="grey-text">Préstamos que la empresa debe</small></h3>
                <button type="button" class="btn blue waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nuevo acreedor</button>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m6">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Nombre, identificación o contacto</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <select id="fFiltro">
                            <option value="ACTIVOS">Todos los activos</option>
                            <option value="SALDO">Con saldo pendiente</option>
                            <option value="INACTIVOS">Inactivos</option>
                            <option value="TODOS">Todos</option>
                        </select>
                        <label>Mostrar</label>
                    </div>
                </div>
                <div class="ac-kpis" id="acKpis"></div>
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Acreedor</th>
                                <th>Contacto</th>
                                <th class="text-center">Préstamos abiertos</th>
                                <th class="text-end">Prestado</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Saldo</th>
                                <th>Próximo vencimiento</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="fichaModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title" id="fiTitulo">Acreedor</h5>
                <div class="grey-text" id="fiDatos"></div>
                <div class="ac-kpis" id="fiKpis" style="margin-top:10px;"></div>
                <div id="fiAcciones" style="margin-bottom:6px;"></div>
                <div class="ac-sec">Préstamos</div>
                <div class="table-wrap">
                    <table class="table table-bordered table-sm" id="tblPre">
                        <thead class="thead-primary">
                            <tr>
                                <th>Fecha</th>
                                <th>Descripción</th>
                                <th>Vence</th>
                                <th class="text-end">Monto</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Saldo</th>
                                <th>Estado</th>
                                <th class="text-center"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="ac-sec">Pagos</div>
                <div class="table-wrap">
                    <table class="table table-bordered table-sm" id="tblPag">
                        <thead class="thead-primary">
                            <tr>
                                <th>Fecha</th>
                                <th>Préstamo</th>
                                <th>Método</th>
                                <th>Referencia</th>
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

        <div id="acrModal" class="modal modal-md modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title" id="acrTitulo">Acreedor</h5>
                <div class="input-field"><input type="text" id="aNombre" maxlength="120" autocomplete="off"><label for="aNombre">Nombre o razón social</label></div>
                <div class="input-field"><input type="text" id="aIdent" maxlength="30" autocomplete="off"><label for="aIdent">Identidad o RTN (opcional)</label></div>
                <div class="input-field"><input type="text" id="aTel" maxlength="30" autocomplete="off"><label for="aTel">Teléfono (opcional)</label></div>
                <div class="input-field"><input type="text" id="aContacto" maxlength="100" autocomplete="off"><label for="aContacto">Persona de contacto (opcional)</label></div>
                <div class="input-field"><input type="text" id="aObs" maxlength="255" autocomplete="off"><label for="aObs">Observación (opcional)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarA">Guardar</button>
            </div>
        </div>

        <div id="preModal" class="modal modal-md modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title" id="preTitulo">Nuevo préstamo</h5>
                <div class="input-field"><input type="text" id="rDesc" maxlength="255" autocomplete="off"><label for="rDesc">Descripción (ej.: préstamo para compra del terreno)</label></div>
                <div class="row">
                    <div class="input-field col s12 m4"><input type="text" id="rMonto" inputmode="decimal" maxlength="15" autocomplete="off"><label for="rMonto">Monto (L)</label></div>
                    <div class="input-field col s6 m4"><input type="date" id="rFecha"><label for="rFecha" class="active">Fecha del préstamo</label></div>
                    <div class="input-field col s6 m4"><input type="date" id="rVence"><label for="rVence" class="active">Vence (opcional)</label></div>
                </div>
                <p class="grey-text" style="font-size:.85em;" id="rAviso"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarR">Guardar</button>
            </div>
        </div>

        <div id="pagModal" class="modal modal-md modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Registrar pago</h5>
                <p id="pagInfo" class="grey-text"></p>
                <div class="row">
                    <div class="input-field col s12 m4"><input type="text" id="pMonto" inputmode="decimal" maxlength="15" autocomplete="off"><label for="pMonto">Monto a pagar (L)</label></div>
                    <div class="input-field col s6 m4"><input type="date" id="pFecha"><label for="pFecha" class="active">Fecha del pago</label></div>
                    <div class="input-field col s6 m4"><select id="pMetodo"></select><label>Método</label></div>
                    <div class="input-field col s12 m6"><input type="text" id="pRef" maxlength="60" autocomplete="off"><label for="pRef">Referencia (opcional)</label></div>
                    <div class="input-field col s12 m6"><input type="text" id="pObs" maxlength="255" autocomplete="off"><label for="pObs">Observación (opcional)</label></div>
                </div>
                <button type="button" class="btn-flat waves-effect" id="btnTodo"><i class="bi bi-arrow-down-circle"></i> Pagar todo el saldo</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarP"><i class="bi bi-check2-circle"></i> Pagar</button>
            </div>
        </div>

        <div id="motModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title" id="motTitulo">Motivo</h5>
                <p id="motAviso" class="grey-text" style="font-size:.9em;"></p>
                <div class="input-field"><input type="text" id="motTexto" maxlength="255" autocomplete="off"><label for="motTexto">Motivo (mínimo 5 caracteres)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Volver</button>
                <button type="button" class="btn red waves-effect waves-light" id="btnMotivo">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/AcreedorController.php';
        let cfg = {},
            ficha = null,
            idAcr = 0,
            idPre = 0,
            saldoPre = 0,
            accion = null,
            idAcc = 0,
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
        const METODO = {};

        const mFicha = M.Modal.init(document.getElementById('fichaModal'));
        const mAcr = M.Modal.init(document.getElementById('acrModal'), {
            dismissible: false
        });
        const mPre = M.Modal.init(document.getElementById('preModal'), {
            dismissible: false
        });
        const mPag = M.Modal.init(document.getElementById('pagModal'), {
            dismissible: false
        });
        const mMot = M.Modal.init(document.getElementById('motModal'));
        M.FormSelect.init(document.querySelectorAll('#acWrap select'));

        function pintar(r) {
            const k = r.kpi;
            $('#acKpis').html(
                `<div class="${k.debe > 0 ? 'rojo' : ''}"><small>Total que se debe</small><b>${dinero(k.debe)}</b></div>` +
                `<div><small>Acreedores con saldo</small><b>${k.conSaldo}</b></div>` +
                `<div class="${k.vencidos ? 'naranja' : ''}"><small>Préstamos vencidos</small><b>${k.vencidos}</b></div>` +
                `<div class="verde"><small>Pagado este mes</small><b>${dinero(k.pagadoMes)}</b></div>`);
            const tb = $('#dgvDatos tbody');
            if (!r.data.length) {
                tb.html('<tr><td colspan="8" class="res-vacio"><i class="bi bi-inbox"></i>No hay acreedores con esos filtros.</td></tr>');
                return;
            }
            const hoy = cfg.hoy;
            tb.html(r.data.map(a => `<tr class="${a.Activo ? '' : 'ac-inactivo'}">
                <td><b>${esc(a.Nombre)}</b>${a.Identificacion ? '<br><small class="grey-text">' + esc(a.Identificacion) + '</small>' : ''}${a.Activo ? '' : ' <span class="chip chip-sm grey lighten-2">Inactivo</span>'}</td>
                <td>${esc(a.Contacto || '')}${a.Telefono ? '<br><small class="grey-text">' + esc(a.Telefono) + '</small>' : ''}</td>
                <td class="text-center">${a.Abiertos}</td>
                <td class="text-end">${dinero(a.Prestado)}</td>
                <td class="text-end">${dinero(a.Pagado)}</td>
                <td class="text-end"><b class="${a.Saldo > 0.004 ? 'red-text' : 'green-text'}">${dinero(a.Saldo)}</b></td>
                <td>${a.ProximoVence ? `<span class="${a.ProximoVence < hoy ? 'red-text' : ''}">${fecha(a.ProximoVence)}</span>` : '<span class="grey-text">—</span>'}</td>
                <td class="text-center nowrap"><button class="btn-small blue waves-effect waves-light btn-ficha" data-id="${a.IdAcreedor}" title="Ver préstamos y pagos"><i class="bi bi-journal-text"></i></button></td></tr>`).join(''));
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                q: $('#fQ').val().trim(),
                filtro: $('#fFiltro').val()
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar los acreedores'));
            });
        }
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#fFiltro').on('change', cargar);

        function verFicha(id, abrir) {
            idAcr = id;
            $.getJSON(API, {
                action: 'ficha',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                ficha = r;
                const a = r.acreedor;
                $('#fiTitulo').text(a.Nombre);
                $('#fiDatos').html([a.Identificacion, a.Telefono, a.Contacto, a.Observacion].filter(Boolean).map(esc).join(' · ') || '&nbsp;');
                $('#fiKpis').html(`<div><small>Prestado</small><b>${dinero(r.totales.prestado)}</b></div><div class="verde"><small>Pagado</small><b>${dinero(r.totales.pagado)}</b></div><div class="${r.totales.saldo > 0.004 ? 'rojo' : ''}"><small>Saldo que se debe</small><b>${dinero(r.totales.saldo)}</b></div>`);
                let b = '<button type="button" class="btn-flat waves-effect" id="btnImprimir"><i class="bi bi-printer"></i> Estado de cuenta</button>';
                if (cfg.puedeGestionar) {
                    b = (a.Activo ? '<button type="button" class="btn blue waves-effect waves-light" id="btnNuevoPre"><i class="bi bi-plus-lg"></i> Nuevo préstamo</button> ' : '') +
                        '<button type="button" class="btn-flat waves-effect" id="btnEditarA"><i class="bi bi-pencil"></i> Editar datos</button> ' +
                        `<button type="button" class="btn-flat waves-effect" id="btnActivarA">${a.Activo ? '<i class="bi bi-slash-circle"></i> Desactivar' : '<i class="bi bi-check-circle"></i> Activar'}</button> ` + b;
                }
                $('#fiAcciones').html(b);
                const chip = p => ({
                    VIGENTE: '<span class="chip chip-sm blue lighten-4">Vigente</span>',
                    VENCIDO: '<span class="chip chip-sm red lighten-4">Vencido</span>',
                    PAGADO: '<span class="chip chip-sm green lighten-4">Pagado</span>',
                    ANULADO: '<span class="chip chip-sm grey lighten-2">Anulado</span>'
                } [p.Situacion]) + (p.Situacion === 'ANULADO' ? `<br><small class="grey-text">${esc(p.MotivoAnulacion || '')}</small>` : '');
                $('#tblPre tbody').html(r.prestamos.length ? r.prestamos.map(p => `<tr class="${p.Estado === 'ANULADO' ? 'ac-anulado' : ''}">
                    <td class="nowrap">${fecha(p.Fecha)}</td><td>${esc(p.Descripcion)}</td><td class="nowrap">${p.FechaVence ? fecha(p.FechaVence) : '—'}</td>
                    <td class="text-end monto">${dinero(p.Monto)}</td><td class="text-end">${dinero(p.Pagado)}</td>
                    <td class="text-end"><b class="${p.Saldo > 0.004 && p.Estado !== 'ANULADO' ? 'red-text' : ''}">${p.Estado === 'ANULADO' ? '—' : dinero(p.Saldo)}</b></td>
                    <td>${chip(p)}</td>
                    <td class="text-center nowrap">${cfg.puedeGestionar && p.Estado === 'VIGENTE' ? `${p.Saldo > 0.004 ? `<button class="btn-small green waves-effect waves-light btn-pagar" data-id="${p.IdPrestamo}" title="Registrar pago"><i class="bi bi-cash-coin"></i></button> ` : ''}<button class="btn-small btn-flat waves-effect btn-edit-pre" data-id="${p.IdPrestamo}" title="Editar"><i class="bi bi-pencil"></i></button>${p.NumPagos === 0 ? ` <button class="btn-small btn-flat waves-effect red-text btn-anu-pre" data-id="${p.IdPrestamo}" title="Anular"><i class="bi bi-x-circle"></i></button>` : ''}` : ''}</td></tr>`).join('') : '<tr><td colspan="8" class="res-vacio">Sin préstamos registrados.</td></tr>');
                $('#tblPag tbody').html(r.pagos.length ? r.pagos.map(g => `<tr class="${g.Estado === 'ANULADO' ? 'ac-anulado' : ''}">
                    <td class="nowrap">${fecha(g.Fecha)}</td><td>${esc(g.Prestamo)}</td><td>${esc(METODO[g.Metodo] || g.Metodo)}</td>
                    <td>${esc(g.Referencia || '')}${g.Observacion ? '<br><small class="grey-text">' + esc(g.Observacion) + '</small>' : ''}${g.Estado === 'ANULADO' ? '<br><small class="red-text">Anulado: ' + esc(g.MotivoAnulacion || '') + '</small>' : ''}</td>
                    <td class="text-end monto">${dinero(g.Monto)}</td>
                    <td class="text-center">${cfg.puedeGestionar && g.Estado === 'VIGENTE' ? `<button class="btn-small btn-flat waves-effect red-text btn-anu-pag" data-id="${g.IdPrestamoPago}" title="Anular pago"><i class="bi bi-x-circle"></i></button>` : ''}</td></tr>`).join('') : '<tr><td colspan="6" class="res-vacio">Sin pagos registrados.</td></tr>');
                if (abrir !== false) mFicha.open();
            }).fail(xhr => toast(errorDe(xhr, 'No se pudo cargar el acreedor')));
        }
        $(document).on('click', '#dgvDatos .btn-ficha', function() {
            verFicha(parseInt($(this).data('id'), 10));
        });
        const refrescar = () => {
            cargar();
            verFicha(idAcr, false);
        };

        function formAcreedor(a) {
            idAcc = a ? a.IdAcreedor : 0;
            $('#acrTitulo').text(a ? 'Editar acreedor' : 'Nuevo acreedor');
            $('#aNombre').val(a ? a.Nombre : '');
            $('#aIdent').val(a ? a.Identificacion || '' : '');
            $('#aTel').val(a ? a.Telefono || '' : '');
            $('#aContacto').val(a ? a.Contacto || '' : '');
            $('#aObs').val(a ? a.Observacion || '' : '');
            M.updateTextFields();
            mAcr.open();
            setTimeout(() => $('#aNombre').focus(), 250);
        }
        $('#btnNuevo').on('click', () => formAcreedor(null));
        $(document).on('click', '#btnEditarA', () => formAcreedor(ficha.acreedor));
        $('#btnGuardarA').on('click', function() {
            if (guardando) return;
            guardando = true;
            $.post(API, {
                action: 'guardarAcreedor',
                id: idAcc,
                nombre: $('#aNombre').val(),
                identificacion: $('#aIdent').val(),
                telefono: $('#aTel').val(),
                contacto: $('#aContacto').val(),
                observacion: $('#aObs').val()
            }, function(r) {
                toast(r.msg);
                mAcr.close();
                cargar();
                if (idAcc > 0) verFicha(idAcc, false);
                else verFicha(r.id);
            }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo guardar'))).always(() => guardando = false);
        });
        $(document).on('click', '#btnActivarA', function() {
            $.post(API, {
                action: 'activarAcreedor',
                id: idAcr,
                activo: ficha.acreedor.Activo ? 0 : 1
            }, function(r) {
                toast(r.msg);
                refrescar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo actualizar')));
        });

        function formPrestamo(p) {
            idPre = p ? p.IdPrestamo : 0;
            $('#preTitulo').text(p ? 'Editar préstamo' : 'Nuevo préstamo');
            $('#rDesc').val(p ? p.Descripcion : '');
            $('#rMonto').val(p ? p.Monto : '');
            $('#rFecha').val(p ? p.Fecha : cfg.hoy).prop('disabled', !!p);
            $('#rVence').val(p && p.FechaVence ? p.FechaVence : '');
            $('#rAviso').text(p && p.Pagado > 0 ? 'El monto no puede ser menor a lo ya pagado (' + dinero(p.Pagado) + ').' : '');
            M.updateTextFields();
            mPre.open();
            setTimeout(() => $('#rDesc').focus(), 250);
        }
        $(document).on('click', '#btnNuevoPre', () => formPrestamo(null));
        $(document).on('click', '.btn-edit-pre', function() {
            formPrestamo(ficha.prestamos.find(x => x.IdPrestamo == $(this).data('id')));
        });
        $('#btnGuardarR').on('click', function() {
            if (guardando) return;
            guardando = true;
            const d = {
                descripcion: $('#rDesc').val(),
                monto: $('#rMonto').val(),
                vence: $('#rVence').val()
            };
            const datos = idPre ? {
                action: 'editarPrestamo',
                id: idPre,
                ...d
            } : {
                action: 'crearPrestamo',
                acreedor: idAcr,
                fecha: $('#rFecha').val(),
                ...d
            };
            $.post(API, datos, function(r) {
                toast(r.msg);
                mPre.close();
                refrescar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo guardar'))).always(() => guardando = false);
        });

        $(document).on('click', '.btn-pagar', function() {
            const p = ficha.prestamos.find(x => x.IdPrestamo == $(this).data('id'));
            idPre = p.IdPrestamo;
            saldoPre = p.Saldo;
            $('#pagInfo').html(`${esc(ficha.acreedor.Nombre)} · ${esc(p.Descripcion)}<br>Saldo del préstamo: <b>${dinero(p.Saldo)}</b>`);
            $('#pMonto, #pRef, #pObs').val('');
            $('#pFecha').val(cfg.hoy);
            $('#pMetodo').val('EFECTIVO');
            M.FormSelect.init(document.getElementById('pMetodo'));
            M.updateTextFields();
            mPag.open();
            setTimeout(() => $('#pMonto').focus(), 250);
        });
        $('#btnTodo').on('click', () => {
            $('#pMonto').val(saldoPre.toFixed(2));
            M.updateTextFields();
        });
        $('#btnGuardarP').on('click', function() {
            if (guardando) return;
            guardando = true;
            $.post(API, {
                action: 'pagar',
                id: idPre,
                monto: $('#pMonto').val(),
                fecha: $('#pFecha').val(),
                metodo: $('#pMetodo').val(),
                referencia: $('#pRef').val(),
                observacion: $('#pObs').val()
            }, function(r) {
                toast(r.msg);
                mPag.close();
                refrescar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo registrar el pago'))).always(() => guardando = false);
        });

        function pedirMotivo(tipo, id, titulo, aviso) {
            accion = tipo;
            idAcc = id;
            $('#motTitulo').text(titulo);
            $('#motAviso').text(aviso);
            $('#motTexto').val('');
            M.updateTextFields();
            mMot.open();
            setTimeout(() => $('#motTexto').focus(), 250);
        }
        $(document).on('click', '.btn-anu-pre', function() {
            pedirMotivo('anularPrestamo', $(this).data('id'), 'Anular préstamo', 'El préstamo dejará de contar en lo que se debe.');
        });
        $(document).on('click', '.btn-anu-pag', function() {
            pedirMotivo('anularPago', $(this).data('id'), 'Anular pago', 'El préstamo recupera el saldo de este pago.');
        });
        $('#btnMotivo').on('click', function() {
            if (guardando) return;
            guardando = true;
            $.post(API, {
                action: accion,
                id: idAcc,
                motivo: $('#motTexto').val()
            }, function(r) {
                toast(r.msg);
                mMot.close();
                refrescar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo anular'))).always(() => guardando = false);
        });

        $(document).on('click', '#btnImprimir', function() {
            const a = ficha.acreedor;
            const w = window.open('', '_blank');
            if (!w) return toast('Permita las ventanas emergentes para imprimir.');
            const pre = ficha.prestamos.filter(p => p.Estado === 'VIGENTE').map(p => `<tr><td>${fecha(p.Fecha)}</td><td>${esc(p.Descripcion)}</td><td>${p.FechaVence ? fecha(p.FechaVence) : ''}</td><td class="d">${dinero(p.Monto)}</td><td class="d">${dinero(p.Pagado)}</td><td class="d">${dinero(p.Saldo)}</td></tr>`).join('');
            const pag = ficha.pagos.filter(g => g.Estado === 'VIGENTE').map(g => `<tr><td>${fecha(g.Fecha)}</td><td>${esc(g.Prestamo)}</td><td>${esc(METODO[g.Metodo] || g.Metodo)}</td><td>${esc(g.Referencia || '')}</td><td class="d">${dinero(g.Monto)}</td></tr>`).join('');
            w.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Estado de cuenta - ${esc(a.Nombre)}</title><style>body{font-family:Arial,sans-serif;font-size:13px;margin:24px;color:#222}h2{margin:0}table{width:100%;border-collapse:collapse;margin:8px 0 18px}th,td{border:1px solid #bbb;padding:5px 7px;text-align:left}th{background:#eee}.d{text-align:right}.t{font-size:15px}</style></head><body>
                <h2>Estado de cuenta del acreedor</h2><p><b>${esc(a.Nombre)}</b>${a.Identificacion ? ' · ' + esc(a.Identificacion) : ''}<br>Emitido el ${fecha(cfg.hoy)}</p>
                <h3>Préstamos</h3><table><tr><th>Fecha</th><th>Descripción</th><th>Vence</th><th class="d">Monto</th><th class="d">Pagado</th><th class="d">Saldo</th></tr>${pre || '<tr><td colspan="6">Sin préstamos</td></tr>'}</table>
                <h3>Pagos</h3><table><tr><th>Fecha</th><th>Préstamo</th><th>Método</th><th>Referencia</th><th class="d">Monto</th></tr>${pag || '<tr><td colspan="5">Sin pagos</td></tr>'}</table>
                <p class="t">Prestado: <b>${dinero(ficha.totales.prestado)}</b> · Pagado: <b>${dinero(ficha.totales.pagado)}</b> · Saldo: <b>${dinero(ficha.totales.saldo)}</b></p></body></html>`);
            w.document.close();
            w.focus();
            setTimeout(() => w.print(), 300);
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            cfg = r;
            r.metodos.forEach(m => METODO[m.Codigo] = m.Nombre);
            $('#pMetodo').html(r.metodos.map(m => `<option value="${m.Codigo}">${esc(m.Nombre)}</option>`).join(''));
            M.FormSelect.init(document.getElementById('pMetodo'));
            if (r.puedeGestionar) $('#btnNuevo').show();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'No se pudo cargar el módulo (' + xhr.status + '). Verifique que controllers/AcreedorController.php y models/AcreedorModel.php estén subidos y que se ejecutó el parche 02y.')));
    };
</script>