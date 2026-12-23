<style>
    #apWrap select {
        display: none !important;
    }

    .ap-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .ap-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .ap-kpis small {
        display: block;
        color: #78909c;
    }

    .ap-kpis b {
        font-size: 1.15rem;
    }

    .ap-kpis .verde {
        background: #e8f5e9;
    }

    .ap-kpis .naranja {
        background: #fff3e0;
    }

    .ap-kpis .rojo {
        background: #ffebee;
    }

    .ap-cerrado td {
        background: #fafafa;
        color: #9e9e9e;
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

    .ap-lista {
        max-height: 190px;
        overflow-y: auto;
        border: 1px solid #eceff1;
        border-radius: 4px;
        margin-bottom: 8px;
    }

    .ap-lista>div {
        padding: 7px 10px;
        cursor: pointer;
        border-bottom: 1px solid #f1f1f1;
    }

    .ap-lista>div:hover {
        background: #e3f2fd;
    }

    .ap-sub {
        color: #78909c;
        font-size: .85em;
    }

    .ap-sel {
        background: #e8f5e9;
        border-radius: 4px;
        padding: 8px 10px;
        margin-bottom: 8px;
    }

    .ap-plazo {
        font-size: .85em;
    }

    .ap-plazo.vencido {
        color: #c62828;
        font-weight: 600;
    }

    .ap-plazo.pronto {
        color: #ef6c00;
        font-weight: 600;
    }

    .nowrap {
        white-space: nowrap;
    }
</style>

<div class="row" id="apWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-bookmark-check me-2"></i>Apartados <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn blue waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nuevo apartado</button>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m4">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Cliente, identidad, #lote, apartado o referencia</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fEstado">
                            <option value="VIGENTE">Vigentes</option>
                            <option value="POR_VENCER">Por vencer (3 días)</option>
                            <option value="VENCIDO">Vencidos</option>
                            <option value="CONTRATADO">Aplicados a contrato</option>
                            <option value="CANCELADO">Cancelados (retenidos)</option>
                            <option value="ANULADO">Anulados</option>
                            <option value="TODOS">Todos</option>
                        </select>
                        <label>Estado</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="fDesde">
                        <label for="fDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="fHasta">
                        <label for="fHasta" class="active">Hasta</label>
                    </div>
                    <div class="col s6 m1" style="padding-top:14px;">
                        <button type="button" class="btn-flat waves-effect" id="btnLimpiar" title="Limpiar"><i class="bi bi-eraser"></i></button>
                    </div>
                </div>

                <div class="ap-kpis" id="apKpis"></div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Apartado</th>
                                <th>Cliente</th>
                                <th>Inmueble</th>
                                <th>Plazo</th>
                                <th class="text-end">Monto</th>
                                <th>Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="grey-text" id="lblTotal" style="margin-top:6px;"></div>
            </div>
        </div>

        <div id="nuevoModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Nuevo apartado</h5>
                <div class="row">
                    <div class="col s12 m6">
                        <label>Lote o vivienda disponible</label>
                        <div id="selInm" class="ap-sel" style="display:none;"></div>
                        <div id="buscaInm">
                            <input type="text" id="nBuscaInm" placeholder="Buscar por número, bloque, etapa o proyecto" autocomplete="off">
                            <div class="ap-lista" id="listaInm"></div>
                        </div>
                    </div>
                    <div class="col s12 m6">
                        <label>Cliente</label>
                        <div id="selCli" class="ap-sel" style="display:none;"></div>
                        <div id="buscaCli">
                            <input type="text" id="nBuscaCli" placeholder="Buscar por nombre o identidad" autocomplete="off">
                            <div class="ap-lista" id="listaCli"></div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="input-field col s12 m4">
                        <input type="text" id="nMonto" inputmode="decimal" autocomplete="off" maxlength="15">
                        <label for="nMonto">Monto del apartado (L)</label>
                    </div>
                    <div class="input-field col s6 m4">
                        <input type="date" id="nFecha">
                        <label for="nFecha" class="active">Fecha del apartado</label>
                    </div>
                    <div class="input-field col s6 m4">
                        <input type="date" id="nLimite">
                        <label for="nLimite" class="active">Fecha límite</label>
                    </div>
                    <div class="input-field col s6 m4">
                        <select id="nMetodo"></select>
                        <label>Método de pago</label>
                    </div>
                    <div class="input-field col s6 m4">
                        <select id="nCaja"></select>
                        <label>Entra a caja / banco</label>
                    </div>
                    <div class="input-field col s12 m4">
                        <input type="text" id="nRef" maxlength="60" autocomplete="off">
                        <label for="nRef">Referencia (transferencia, cheque o boleta)</label>
                    </div>
                    <div class="col s12" id="rowVoucher" style="display:none;">
                        <div class="file-field input-field">
                            <div class="btn blue-grey"><span><i class="bi bi-paperclip"></i> Voucher</span><input type="file" id="nVoucher" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png"></div>
                            <div class="file-path-wrapper"><input class="file-path" type="text" id="lblVoucher" placeholder="PDF, JPG o PNG (máx. 10 MB)"></div>
                        </div>
                        <div class="grey-text" id="notaVoucher" style="font-size:12px;margin:-8px 0 8px;"></div>
                    </div>
                    <div class="input-field col s12">
                        <input type="text" id="nObs" maxlength="255" autocomplete="off">
                        <label for="nObs">Observación (opcional)</label>
                    </div>
                </div>
                <p class="grey-text" style="font-size:.85em;">Si el apartado vence o el cliente se retira, el monto queda a favor de la empresa. Al firmar el contrato se aplica como prima.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check2-circle"></i> Registrar apartado</button>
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
                <h5 class="modal-title" id="motTitulo">Cancelar apartado</h5>
                <p id="motAviso" class="grey-text" style="font-size:.9em;"></p>
                <div class="input-field">
                    <input type="text" id="motTexto" maxlength="255" autocomplete="off">
                    <label for="motTexto">Motivo (mínimo 5 caracteres)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Volver</button>
                <button type="button" class="btn red waves-effect waves-light" id="btnMotivo">Confirmar</button>
            </div>
        </div>

        <div id="plazoModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title">Cambiar plazo</h5>
                <div class="input-field">
                    <input type="date" id="pLimite">
                    <label for="pLimite" class="active">Nueva fecha límite</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Volver</button>
                <button type="button" class="btn blue waves-effect waves-light" id="btnPlazo">Guardar</button>
            </div>
        </div>

        <div id="aplModal" class="modal modal-md">
            <div class="modal-content">
                <h5 class="modal-title">Aplicar a contrato</h5>
                <p class="grey-text" id="aplInfo" style="font-size:.9em;"></p>
                <div class="ap-lista" id="listaCtr"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
            </div>
        </div>

        <div id="docModal" class="modal" style="width:96%;max-width:900px;height:92%;max-height:92%;">
            <div class="modal-content" style="padding:0;height:100%;overflow:hidden;">
                <iframe id="docMarco" title="Documento" allow="clipboard-write; web-share" style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>

        <input type="file" id="fileVoucherTabla" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" style="display:none;">
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ApartadoController.php';
        const URL_APARTADO = '../../reports/apartado.php';
        const URL_RECIBO = '../../reportes/recibo.php';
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
            inmSel = null,
            cliSel = null,
            accion = null,
            idAcc = 0,
            idVoucherPend = 0,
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
        const sumarDias = (iso, d) => {
            const f = new Date(iso + 'T12:00:00');
            f.setDate(f.getDate() + d);
            return f.toISOString().slice(0, 10);
        };
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#apWrap select'));
        const lote = i => (i.TipoInmueble === 'LOTE' ? 'N° ' : '') + i.Codigo;

        const modalNuevo = M.Modal.init(document.getElementById('nuevoModal'), {
            dismissible: false
        });
        const modalMot = M.Modal.init(document.getElementById('motModal'));
        const modalPlazo = M.Modal.init(document.getElementById('plazoModal'));
        const modalApl = M.Modal.init(document.getElementById('aplModal'));
        const modalDoc = M.Modal.init(document.getElementById('docModal'), {
            onCloseEnd: () => $('#docMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', function(e) {
            if (e.origin === window.location.origin && e.data && (e.data.tipo === 'cerrar-recibo' || e.data.tipo === 'cerrar-reporte')) modalDoc.close();
        });

        function abrirDoc(url) {
            $('#docMarco').attr('src', url);
            modalDoc.open();
        }

        function plazoHtml(a) {
            if (a.Estado !== 'VIGENTE') return a.FechaLimite ? fecha(a.FechaLimite) : '—';
            if (!a.FechaLimite) return 'Sin fecha límite';
            let t = '',
                c = '';
            if (a.Vencido) {
                t = `Vencido hace ${Math.abs(a.DiasRestantes)} día(s)`;
                c = 'vencido';
            } else if (a.DiasRestantes === 0) {
                t = 'Vence hoy';
                c = 'pronto';
            } else {
                t = `Quedan ${a.DiasRestantes} día(s)`;
                if (a.DiasRestantes <= 3) c = 'pronto';
            }
            return `${fecha(a.FechaLimite)}<br><span class="ap-plazo ${c}">${t}</span>`;
        }

        function chipEstado(a) {
            if (a.Estado === 'VIGENTE') return a.Vencido ? '<span class="chip chip-sm red lighten-4">Vencido</span>' : '<span class="chip chip-sm green lighten-4">Vigente</span>';
            if (a.Estado === 'CONTRATADO') return `<span class="chip chip-sm blue lighten-4">Aplicado</span><br><small class="grey-text">${esc(a.NoContrato || '')}</small>`;
            if (a.Estado === 'CANCELADO') return `<span class="chip chip-sm orange lighten-4">Cancelado</span><br><small class="grey-text">${esc(a.MotivoCierre || '')}</small>`;
            return `<span class="chip chip-sm red lighten-4">Anulado</span><br><small class="grey-text">${esc(a.MotivoCierre || '')}</small>`;
        }

        function pintar(r) {
            const k = r.kpi;
            $('#apKpis').html(
                `<div class="verde"><small>Vigentes</small><b>${k.vigentes} · ${dinero(k.montoVigente)}</b></div>` +
                `<div class="${k.vencidos ? 'rojo' : ''}"><small>Vencidos sin liberar</small><b>${k.vencidos}</b></div>` +
                `<div><small>Aplicados a contrato</small><b>${k.contratados}</b></div>` +
                `<div class="naranja"><small>Retenido por la empresa</small><b>${dinero(k.montoRetenido)}</b></div>`);
            const tbody = $('#dgvDatos tbody');
            if (!r.data.length) {
                tbody.html('<tr><td colspan="7" class="res-vacio"><i class="bi bi-bookmark"></i>No hay apartados con esos filtros.</td></tr>');
            } else {
                tbody.html(r.data.map(a => {
                    const vig = a.Estado === 'VIGENTE';
                    const gest = cfg.puedeCrear;
                    return `<tr class="${vig ? '' : 'ap-cerrado'}">
                        <td><b>${esc(a.Numero)}</b><br><small class="grey-text">${fecha(a.FechaApartado)}</small></td>
                        <td>${esc(a.Cliente)}<br><small class="grey-text">${esc(a.Identificacion)}${a.Telefono ? ' · ' + esc(a.Telefono) : ''}</small></td>
                        <td><b>${esc(lote(a))}</b>${a.Bloque ? ' · ' + esc(a.Bloque) : ''}<br><small class="grey-text">${esc(a.Proyecto)} / ${esc(a.Etapa)}</small></td>
                        <td>${plazoHtml(a)}</td>
                        <td class="text-end"><b>${dinero(a.Monto)}</b><br><small class="grey-text">${esc(METODOS[a.MetodoPago] || a.MetodoPago)}</small></td>
                        <td>${chipEstado(a)}</td>
                        <td class="text-center nowrap">
                            <button class="btn-small blue waves-effect waves-light btn-doc" data-id="${a.IdApartado}" title="Ver comprobante"><i class="bi bi-receipt"></i></button>
                            ${a.TieneVoucher ? `<a class="btn-small grey darken-1 waves-effect waves-light" target="_blank" rel="noopener" href="${API}?action=verVoucher&id=${a.IdApartado}" title="Ver voucher"><i class="bi bi-paperclip"></i></a>` :
                                (gest && (vig || a.Estado === 'CONTRATADO') && a.MetodoPago !== 'EFECTIVO' ? `<button class="btn-small orange waves-effect waves-light btn-adjuntar" data-id="${a.IdApartado}" title="Adjuntar voucher pendiente"><i class="bi bi-upload"></i></button>` : '')}
                            ${vig && gest ? `<button class="btn-small green waves-effect waves-light btn-aplicar" data-id="${a.IdApartado}" data-num="${esc(a.Numero)}" data-monto="${a.Monto}" title="Aplicar a contrato"><i class="bi bi-file-earmark-check"></i></button>
                            <button class="btn-small teal waves-effect waves-light btn-plazo" data-id="${a.IdApartado}" data-lim="${esc(a.FechaLimite || '')}" title="Cambiar plazo"><i class="bi bi-calendar-event"></i></button>
                            <button class="btn-small orange darken-3 waves-effect waves-light btn-cancelar" data-id="${a.IdApartado}" data-num="${esc(a.Numero)}" data-vencido="${a.Vencido ? 1 : 0}" title="${a.Vencido ? 'Liberar (el monto se retiene)' : 'Cancelar (el monto se retiene)'}"><i class="bi bi-x-circle"></i></button>` : ''}
                            ${vig && cfg.puedeAnular ? `<button class="btn-small red waves-effect waves-light btn-anular" data-id="${a.IdApartado}" data-num="${esc(a.Numero)}" title="Anular por error (revierte el ingreso)"><i class="bi bi-trash3"></i></button>` : ''}
                            ${a.Estado === 'CONTRATADO' && a.IdContrato ? `<button class="btn-small blue-grey waves-effect waves-light btn-contrato" data-id="${a.IdContrato}" title="Ir a cobros del contrato"><i class="bi bi-cash-coin"></i></button>` : ''}
                        </td></tr>`;
                }).join(''));
            }
            $('#lblTotal').text(r.data.length >= r.limite ? `Se muestran los primeros ${r.limite}; afine el filtro para ver más.` : `${r.data.length} apartado(s)`);
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                q: $('#fQ').val().trim(),
                estado: $('#fEstado').val(),
                desde: $('#fDesde').val(),
                hasta: $('#fHasta').val()
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar los apartados'));
            });
        }
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#fEstado, #fDesde, #fHasta').on('change', cargar);
        $('#btnLimpiar').on('click', () => {
            $('#fQ, #fDesde, #fHasta').val('');
            $('#fEstado').val('VIGENTE');
            refrescarSelect();
            M.updateTextFields();
            cargar();
        });

        function pintarSel() {
            if (inmSel) {
                $('#selInm').show().html(`<b>${esc(lote(inmSel))}</b>${inmSel.Bloque ? ' · ' + esc(inmSel.Bloque) : ''} — ${esc(inmSel.Proyecto)} / ${esc(inmSel.Etapa)}<br><span class="ap-sub">Precio ${dinero(inmSel.PrecioVenta)}</span> <a href="#!" id="quitInm" style="float:right;">Cambiar</a>`);
                $('#buscaInm').hide();
            } else {
                $('#selInm').hide();
                $('#buscaInm').show();
            }
            if (cliSel) {
                $('#selCli').show().html(`<b>${esc(cliSel.Nombre)}</b><br><span class="ap-sub">${esc(cliSel.Identificacion)}</span> <a href="#!" id="quitCli" style="float:right;">Cambiar</a>`);
                $('#buscaCli').hide();
            } else {
                $('#selCli').hide();
                $('#buscaCli').show();
            }
        }

        function buscarInm() {
            $.getJSON(API, {
                action: 'buscarInmuebles',
                q: $('#nBuscaInm').val().trim()
            }, function(r) {
                const l = r.data || [];
                $('#listaInm').html(l.length ? l.map((i, n) => `<div data-n="${n}"><b>${esc(lote(i))}</b>${i.Bloque ? ' · ' + esc(i.Bloque) : ''} <span class="ap-sub">${esc(i.Proyecto)} / ${esc(i.Etapa)} · ${dinero(i.PrecioVenta)}</span></div>`).join('') : '<div class="ap-sub" style="cursor:default;">No hay inmuebles disponibles con ese criterio.</div>');
                $('#listaInm').data('items', l);
            }).fail(xhr => toast(errorDe(xhr, 'Error al buscar inmuebles')));
        }

        function buscarCli() {
            $.getJSON(API, {
                action: 'buscarClientes',
                q: $('#nBuscaCli').val().trim()
            }, function(r) {
                const l = r.data || [];
                $('#listaCli').html(l.length ? l.map((c, n) => `<div data-n="${n}"><b>${esc(c.Nombre)}</b> <span class="ap-sub">${esc(c.Identificacion)}${c.Telefono ? ' · ' + esc(c.Telefono) : ''}</span></div>`).join('') : '<div class="ap-sub" style="cursor:default;">Sin clientes activos con ese criterio.</div>');
                $('#listaCli').data('items', l);
            }).fail(xhr => toast(errorDe(xhr, 'Error al buscar clientes')));
        }
        let t1 = null,
            t2 = null;
        $('#nBuscaInm').on('input', () => {
            clearTimeout(t1);
            t1 = setTimeout(buscarInm, 250);
        });
        $('#nBuscaCli').on('input', () => {
            clearTimeout(t2);
            t2 = setTimeout(buscarCli, 250);
        });
        $('#listaInm').on('click', '[data-n]', function() {
            inmSel = ($('#listaInm').data('items') || [])[$(this).data('n')] || null;
            pintarSel();
        });
        $('#listaCli').on('click', '[data-n]', function() {
            cliSel = ($('#listaCli').data('items') || [])[$(this).data('n')] || null;
            pintarSel();
        });
        $('#selInm').on('click', '#quitInm', () => {
            inmSel = null;
            pintarSel();
        });
        $('#selCli').on('click', '#quitCli', () => {
            cliSel = null;
            pintarSel();
        });

        function ajustarMetodo() {
            const m = $('#nMetodo').val();
            $('#rowVoucher').toggle(m !== 'EFECTIVO');
            $('#notaVoucher').text((REQ_VOUCHER.indexOf(m) >= 0 ? 'Obligatorio: por ley el voucher de transferencias y depósitos se archiva.' : 'Opcional: puede archivar el comprobante.') + ' También puede pegar una captura con Ctrl+V.');
            if (m === 'EFECTIVO') {
                $('#nVoucher').val('');
                $('#lblVoucher').val('');
            }
        }
        $('#nMetodo').on('change', ajustarMetodo);
        $('#nFecha').on('change', function() {
            if ($(this).val()) {
                $('#nLimite').val(sumarDias($(this).val(), cfg.diasDefecto));
                M.updateTextFields();
            }
        });

        $('#btnNuevo').on('click', function() {
            inmSel = null;
            cliSel = null;
            $('#nBuscaInm, #nBuscaCli, #nMonto, #nRef, #nObs, #lblVoucher').val('');
            $('#nVoucher').val('');
            $('#nFecha').val(cfg.hoy);
            $('#nLimite').val(sumarDias(cfg.hoy, cfg.diasDefecto));
            $('#nMetodo').html(cfg.metodos.map(m => `<option value="${m}">${esc(METODOS[m] || m)}</option>`).join(''));
            $('#nCaja').html(cfg.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}</option>`).join(''));
            refrescarSelect();
            ajustarMetodo();
            pintarSel();
            M.updateTextFields();
            buscarInm();
            buscarCli();
            modalNuevo.open();
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!inmSel) return toast('Seleccione el lote o la vivienda.');
            if (!cliSel) return toast('Seleccione el cliente.');
            const monto = num($('#nMonto').val().replace(/,/g, ''));
            if (monto <= 0) return toast('Escriba el monto del apartado.');
            const metodo = $('#nMetodo').val();
            const arch = document.getElementById('nVoucher').files[0];
            if ($('#nMetodo').val() !== 'EFECTIVO' && !$('#nRef').val().trim()) return toast('Escriba la referencia del pago.');
            if (REQ_VOUCHER.indexOf(metodo) >= 0 && !arch) return toast('Adjunte el voucher del pago: es obligatorio para transferencias y depósitos.');
            if (arch && arch.size > 10485760) return toast('El voucher debe pesar como máximo 10 MB.');
            const fd = new FormData();
            fd.append('action', 'crear');
            fd.append('inmueble', inmSel.IdInmueble);
            fd.append('cliente', cliSel.IdCliente);
            fd.append('monto', monto.toFixed(2));
            fd.append('fecha', $('#nFecha').val());
            fd.append('limite', $('#nLimite').val());
            fd.append('metodo', metodo);
            fd.append('caja', $('#nCaja').val());
            fd.append('referencia', $('#nRef').val().trim());
            fd.append('observacion', $('#nObs').val().trim());
            if (arch) fd.append('voucher', arch);
            guardando = true;
            $('#btnGuardar').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(function(r) {
                if (!r.success) return toast(r.error || 'No se pudo registrar');
                toast(r.msg);
                modalNuevo.close();
                $('#fEstado').val('VIGENTE');
                refrescarSelect();
                cargar();
                abrirDoc(URL_APARTADO + '?id=' + r.apartado.IdApartado + '&embed=1');
            }).fail(xhr => toast(errorDe(xhr, 'Error al registrar el apartado'))).always(() => {
                guardando = false;
                $('#btnGuardar').prop('disabled', false);
            });
        });

        $('#dgvDatos tbody').on('click', '.btn-doc', function() {
            abrirDoc(URL_APARTADO + '?id=' + $(this).data('id') + '&embed=1');
        });

        $('#dgvDatos tbody').on('click', '.btn-contrato', function() {
            const ruta = 'cobrar/' + $(this).data('id');
            if (typeof irA === 'function') irA(ruta);
            else window.location.href = ruta;
        });

        function abrirMotivo(tipo, id, num, aviso, titulo, boton, previo) {
            accion = tipo;
            idAcc = id;
            $('#motTitulo').text(titulo + ' ' + num);
            $('#motAviso').text(aviso);
            $('#btnMotivo').text(boton);
            $('#motTexto').val(previo || '');
            M.updateTextFields();
            modalMot.open();
            setTimeout(() => $('#motTexto').trigger('focus'), 250);
        }
        $('#dgvDatos tbody').on('click', '.btn-cancelar', function() {
            const v = +$(this).data('vencido') === 1;
            abrirMotivo('cancelar', $(this).data('id'), $(this).data('num'), 'El monto queda a favor de la empresa y el inmueble vuelve a estar disponible.', v ? 'Liberar apartado' : 'Cancelar apartado', 'Confirmar', v ? 'Apartado vencido' : '');
        });
        $('#dgvDatos tbody').on('click', '.btn-anular', function() {
            abrirMotivo('anular', $(this).data('id'), $(this).data('num'), 'Use esto solo para corregir un error de registro: se revierte el ingreso de caja y el inmueble queda disponible.', 'Anular apartado', 'Anular', '');
        });
        $('#btnMotivo').on('click', function() {
            const motivo = $('#motTexto').val().trim();
            if (motivo.length < 5) return toast('Escriba el motivo (mínimo 5 caracteres).');
            const btn = $(this).prop('disabled', true);
            $.post(API, {
                action: accion,
                id: idAcc,
                motivo: motivo
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo completar');
                toast(r.msg);
                modalMot.close();
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => btn.prop('disabled', false));
        });

        $('#dgvDatos tbody').on('click', '.btn-plazo', function() {
            idAcc = $(this).data('id');
            $('#pLimite').val($(this).data('lim') || sumarDias(cfg.hoy, cfg.diasDefecto));
            M.updateTextFields();
            modalPlazo.open();
        });
        $('#btnPlazo').on('click', function() {
            $.post(API, {
                action: 'plazo',
                id: idAcc,
                limite: $('#pLimite').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cambiar el plazo');
                toast(r.msg);
                modalPlazo.close();
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el plazo')));
        });

        $('#dgvDatos tbody').on('click', '.btn-aplicar', function() {
            idAcc = $(this).data('id');
            $('#aplInfo').text(`Apartado ${$(this).data('num')} por ${dinero($(this).data('monto'))}. Se aplica como prima y se emite un recibo normal. Solo aparecen contratos activos del mismo cliente y del mismo inmueble.`);
            $('#listaCtr').html('<div class="ap-sub">Cargando…</div>');
            modalApl.open();
            $.getJSON(API, {
                action: 'contratos',
                id: idAcc
            }, function(r) {
                const l = r.data || [];
                $('#listaCtr').html(l.length ? l.map(c => `<div data-id="${c.IdContrato}"><b>${esc(c.NoContrato)}</b> <span class="ap-sub">${fecha(c.FechaInicio)} · ${dinero(c.PrecioTotal)}</span></div>`).join('') : '<div class="ap-sub" style="cursor:default;">Todavía no hay un contrato activo para este cliente e inmueble. Cree el contrato en el módulo de Contratos y vuelva aquí.</div>');
            }).fail(xhr => toast(errorDe(xhr, 'Error al buscar contratos')));
        });
        $('#listaCtr').on('click', '[data-id]', function() {
            const idc = $(this).data('id');
            if (!confirm('¿Aplicar este apartado como pago de prima del contrato seleccionado?')) return;
            $.post(API, {
                action: 'aplicar',
                id: idAcc,
                contrato: idc
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo aplicar');
                toast(r.msg);
                modalApl.close();
                cargar();
                abrirDoc(URL_RECIBO + '?id=' + r.recibo.IdRecibo + '&embed=1');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al aplicar el apartado')));
        });

        const TIPOS_OK = ['image/png', 'image/jpeg', 'application/pdf'];
        const MAX_VOUCHER = 10485760;
        const mAdj = M.Modal.init(document.getElementById('adjModal'), {
            onCloseEnd: () => {
                archAdj = null;
            }
        });
        let archAdj = null;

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

        $('#dgvDatos tbody').on('click', '.btn-adjuntar', function() {
            idVoucherPend = $(this).data('id');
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
            if (!archAdj || !idVoucherPend || guardando) return;
            guardando = true;
            const fd = new FormData();
            fd.append('action', 'subirVoucher');
            fd.append('id', idVoucherPend);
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
                    cargar();
                }
            }).fail(xhr => toast(errorDe(xhr, 'Error al subir el voucher'))).always(() => guardando = false);
        });

        if (window.__apartadoPegar) document.removeEventListener('paste', window.__apartadoPegar);
        window.__apartadoPegar = function(e) {
            if (!document.getElementById('nuevoModal')) {
                document.removeEventListener('paste', window.__apartadoPegar);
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
            const enNuevo = M.Modal.getInstance(document.getElementById('nuevoModal')).isOpen;
            if (!enAdj && !enNuevo) return;
            if (enNuevo && !$('#rowVoucher').is(':visible')) return toast('Para adjuntar el voucher cambie el método a transferencia, depósito, cheque o tarjeta.');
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
            document.getElementById('nVoucher').files = dt.files;
            $('#lblVoucher').val(f.name);
            toast('Captura pegada como voucher.');
        };
        document.addEventListener('paste', window.__apartadoPegar);

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            cfg = r;
            if (r.puedeCrear) $('#btnNuevo').show();
            refrescarSelect();
            M.updateTextFields();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>