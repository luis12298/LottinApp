<style>
    #smWrap select {
        display: none !important;
    }

    #smWrap .tabs .tab a {
        color: #455a64;
        text-transform: none;
        font-weight: 600;
    }

    #smWrap .tabs .tab a.active,
    #smWrap .tabs .tab a:hover {
        color: #1565c0;
    }

    #smWrap .tabs .indicator {
        background-color: #1565c0;
    }

    .sm-panel {
        padding: 14px 4px 4px;
    }

    .sm-sec {
        margin: 4px 0 0;
        font-weight: 600;
        color: #455a64;
    }

    .sm-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 14px 0;
    }

    .sm-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 140px;
    }

    .sm-kpis small {
        display: block;
        color: #78909c;
    }

    .sm-kpis b {
        font-size: 1.1em;
    }

    .sm-kpis .cuota b {
        color: #1565c0;
        font-size: 1.35em;
    }

    .sm-aviso {
        background: #fff8e1;
        border-left: 3px solid #ffb300;
        padding: 8px 12px;
        border-radius: 4px;
        margin: 8px 0;
    }

    .sm-plan {
        max-height: 420px;
        overflow: auto;
        border: 1px solid #eceff1;
        border-radius: 6px;
    }

    .sm-plan table {
        margin: 0;
    }

    .sm-plan thead th {
        position: sticky;
        top: 0;
        background: #f5f7f9;
        z-index: 1;
    }

    .sm-plan td.num,
    .sm-plan th.num {
        text-align: right;
    }

    .sm-plan tr.prima td {
        background: #e8f5e9;
        font-weight: 600;
    }

    .sm-acciones .btn,
    .sm-acciones .btn-flat {
        margin-right: 6px;
    }

    .sm-calc {
        background: #eff6ff;
        border-radius: 4px;
        padding: 10px 14px;
        color: #1d4ed8;
        font-weight: 600;
        min-height: 44px;
    }

    .sm-calc small {
        display: block;
        color: #64748b;
        font-weight: 400;
    }

    #smWrap .num {
        text-align: right;
    }

    .sm-rowlink {
        cursor: pointer;
    }

    .sm-rowlink:hover {
        background: #f5f9ff;
    }
</style>

<div class="row" id="smWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-calculator me-2"></i>Simulador de cuotas <small class="grey-text" id="smTitulo"></small></h3>
            </div>
            <div class="card-content">
                <ul class="tabs" id="smTabs">
                    <li class="tab"><a href="#tabCalc" class="active"><i class="bi bi-calculator"></i> Calculadora</a></li>
                    <li class="tab"><a href="#tabGuardadas"><i class="bi bi-bookmarks"></i> Guardadas <span class="badge-count" id="cntGuardadas"></span></a></li>
                </ul>

                <div id="tabCalc" class="sm-panel">
                    <div class="row">
                        <div class="input-field col s12 m4"><input type="text" id="cPrecio" inputmode="decimal" maxlength="18" autocomplete="off"><label for="cPrecio">Precio del inmueble (L)</label></div>
                        <div class="input-field col s12 m4"><input type="text" id="cPrima" inputmode="decimal" maxlength="18" autocomplete="off"><label for="cPrima">Prima (L)</label></div>
                        <div class="col s12 m4">
                            <div class="sm-calc" id="cFinanciado">—<small>Monto a financiar</small></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="input-field col s6 m2"><input type="text" id="cTasa" inputmode="decimal" maxlength="7" autocomplete="off"><label for="cTasa">Tasa de interés %</label></div>
                        <div class="input-field col s6 m2"><select id="cTasaTipo">
                                <option value="anual">Anual</option>
                                <option value="mensual">Mensual</option>
                            </select><label>Tipo de tasa</label></div>
                        <div class="input-field col s12 m4"><select id="cMetodo"></select><label>Método de interés</label></div>
                        <div class="input-field col s12 m4"><input type="date" id="cFecha"><label for="cFecha" class="active">Fecha de inicio</label></div>
                    </div>
                    <div class="row">
                        <div class="input-field col s6 m2"><input type="text" id="cPlazo" inputmode="numeric" maxlength="4" autocomplete="off"><label for="cPlazo">Plazo</label></div>
                        <div class="input-field col s6 m2"><select id="cPlazoTipo">
                                <option value="anios">Año(s)</option>
                                <option value="meses" selected>Mes(es)</option>
                            </select><label>Unidad</label></div>
                        <div class="input-field col s12 m4"><select id="cFrecuencia"></select><label>Frecuencia de pago</label></div>
                        <div class="col s12 m4">
                            <div class="sm-calc" id="cNCuotas">—<small>Número de cuotas</small></div>
                        </div>
                    </div>

                    <div class="sm-acciones">
                        <button type="button" class="btn blue waves-effect waves-light" id="btnCalcular"><i class="bi bi-calculator"></i> Calcular</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar" style="display:none;"><i class="bi bi-bookmark-plus"></i> Guardar</button>
                        <button type="button" class="btn-flat waves-effect" id="btnImprimir" style="display:none;"><i class="bi bi-printer"></i> Imprimir</button>
                        <button type="button" class="btn-flat waves-effect" id="btnNueva"><i class="bi bi-eraser"></i> Nueva</button>
                    </div>

                    <div id="smResultado" style="display:none;">
                        <div class="sm-kpis" id="smKpis"></div>
                        <div id="smAvisos"></div>
                        <div class="sm-plan">
                            <table class="striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Fecha</th>
                                        <th class="num">Cuota</th>
                                        <th class="num">Capital</th>
                                        <th class="num">Interés</th>
                                        <th class="num">Saldo</th>
                                    </tr>
                                </thead>
                                <tbody id="smPlan"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="tabGuardadas" class="sm-panel" style="display:none;">
                    <div class="row">
                        <div class="input-field col s12 m5"><input type="text" id="gBuscar" maxlength="60" autocomplete="off"><label for="gBuscar">Buscar por nombre, cliente o lote</label></div>
                        <div class="input-field col s12 m4"><select id="gProyecto"></select><label>Proyecto</label></div>
                        <div class="col s12 m3" style="padding-top:14px;"><label><input type="checkbox" id="gMias" class="filled-in"><span>Solo las mías</span></label></div>
                    </div>
                    <div class="table-responsive">
                        <table class="striped highlight" id="dgvDatos">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Cliente</th>
                                    <th>Lote / referencia</th>
                                    <th>Proyecto</th>
                                    <th class="num">Precio</th>
                                    <th class="num">Cuota</th>
                                    <th>Plazo</th>
                                    <th>Fecha</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div id="guardarModal" class="modal modal-sm">
            <div class="modal-content">
                <h5 class="modal-title" id="gmTitulo">Guardar simulación</h5>
                <div class="row">
                    <div class="input-field col s12"><input type="text" id="gNombre" maxlength="100" autocomplete="off"><label for="gNombre">Nombre (ej.: Lote B-14, 10 años)</label></div>
                    <div class="input-field col s12 m6"><input type="text" id="gCliente" maxlength="120" autocomplete="off"><label for="gCliente">Cliente (opcional)</label></div>
                    <div class="input-field col s12 m6"><input type="text" id="gReferencia" maxlength="100" autocomplete="off"><label for="gReferencia">Lote / inmueble (opcional)</label></div>
                    <div class="input-field col s12"><select id="gmProyecto"></select><label>Proyecto (opcional)</label></div>
                    <div class="input-field col s12"><input type="text" id="gNota" maxlength="255" autocomplete="off"><label for="gNota">Nota (opcional)</label></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn blue-grey waves-effect waves-light" id="btnGuardarNueva" style="display:none;">Guardar como nueva</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnConfirmarGuardar">Guardar</button>
            </div>
        </div>

        <div id="confModal" class="modal modal-sm">
            <div class="modal-content">
                <h5 class="modal-title">Eliminar simulación</h5>
                <p id="confTexto"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn red waves-effect waves-light" id="btnConf">Eliminar</button>
            </div>
        </div>

        <div id="docModal" class="modal" style="width:96%;max-width:900px;height:92%;max-height:92%;">
            <div class="modal-content" style="padding:0;height:100%;">
                <iframe id="docMarco" title="Plan de pagos" style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/SimulacionController.php';
        const URL_DOC = '../../reports/simulacion.php';
        const PASO = {
            MENSUAL: 1,
            TRIMESTRAL: 3,
            SEMESTRAL: 6,
            ANUAL: 12
        };
        const FREC = {
            MENSUAL: 'Mensual',
            TRIMESTRAL: 'Trimestral',
            SEMESTRAL: 'Semestral',
            ANUAL: 'Anual'
        };
        let puedeGuardar = false,
            idActual = 0,
            puedeEditarActual = true,
            sucio = false,
            hayPlan = false,
            idBorrar = 0,
            cfgInicio = null,
            tBuscar = null;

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
            displayLength: 4200
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const L = n => 'L ' + Number(n).toLocaleString('es-HN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const F = s => s ? String(s).slice(8, 10) + '/' + String(s).slice(5, 7) + '/' + String(s).slice(0, 4) : '';
        const limpio = v => String(v || '').replace(/,/g, '');
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#smWrap select'));

        M.Tabs.init(document.getElementById('smTabs'), {
            onShow: el => {
                $('#smWrap .sm-panel').hide();
                $(el).show();
                if (el.id === 'tabGuardadas') cargarLista();
            }
        });
        const mGuardar = M.Modal.init(document.getElementById('guardarModal'));
        const mConf = M.Modal.init(document.getElementById('confModal'));
        const mDoc = M.Modal.init(document.getElementById('docModal'), {
            onCloseEnd: () => $('#docMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', e => {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-reporte') mDoc.close();
        });

        function formatear(el) {
            let v = el.value.replace(/[^\d.]/g, '');
            const p = v.split('.');
            if (p.length > 2) v = p[0] + '.' + p.slice(1).join('');
            let [ent, dec] = v.split('.');
            ent = (ent || '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            el.value = dec !== undefined ? ent + '.' + dec.slice(0, 2) : ent;
        }

        function nCuotas() {
            const p = parseFloat($('#cPlazo').val());
            if (!(p > 0)) return 0;
            const meses = $('#cPlazoTipo').val() === 'anios' ? p * 12 : p;
            return Math.round(meses / PASO[$('#cFrecuencia').val()]);
        }

        function actualizarCalculados() {
            const precio = parseFloat(limpio($('#cPrecio').val())) || 0;
            const prima = parseFloat(limpio($('#cPrima').val())) || 0;
            const fin = precio - prima;
            $('#cFinanciado').html((precio > 0 && fin > 0 ? esc(L(fin)) : '—') + '<small>Monto a financiar' + (precio > 0 && prima > 0 ? ' · prima ' + (prima / precio * 100).toFixed(1) + '%' : '') + '</small>');
            const n = nCuotas();
            $('#cNCuotas').html((n > 0 ? n + (n === 1 ? ' cuota' : ' cuotas') : '—') + '<small>Número de cuotas</small>');
        }

        function marcarSucio() {
            actualizarCalculados();
            sucio = true;
            $('#btnImprimir').toggle(idActual > 0 && !sucio);
        }

        function datos() {
            return {
                precio: limpio($('#cPrecio').val()),
                prima: limpio($('#cPrima').val()),
                tasa: $('#cTasa').val(),
                tasaTipo: $('#cTasaTipo').val(),
                metodo: $('#cMetodo').val(),
                plazoNum: $('#cPlazo').val(),
                plazoTipo: $('#cPlazoTipo').val(),
                frecuencia: $('#cFrecuencia').val(),
                fechaInicio: $('#cFecha').val()
            };
        }

        function pintarPlan(d) {
            const r = d.resumen;
            $('#smKpis').html(
                `<div class="cuota"><small>Cuota ${esc((FREC[r.frecuencia] || '').toLowerCase())}</small><b>${esc(L(r.valorCuota))}</b></div>` +
                `<div><small>Financiado</small><b>${esc(L(r.financiado))}</b></div>` +
                `<div><small>Total intereses</small><b>${esc(L(r.interesTotal))}</b></div>` +
                `<div><small>Total a pagar</small><b>${esc(L(r.totalPagar))}</b></div>` +
                `<div><small>Cuotas</small><b>${r.numCuotas}</b></div>` +
                `<div><small>Primera cuota</small><b>${esc(F(r.fechaPrimera))}</b></div>` +
                `<div><small>Última cuota</small><b>${esc(F(r.fechaFinal))}</b></div>`);
            $('#smAvisos').html((d.avisos || []).map(a => `<div class="sm-aviso"><i class="bi bi-exclamation-triangle"></i> ${esc(a)}</div>`).join(''));
            $('#smPlan').html(d.cuotas.map(q => `<tr class="${q.Tipo === 'PRIMA' ? 'prima' : ''}"><td>${q.Tipo === 'PRIMA' ? 'Prima' : q.No}</td><td>${esc(F(q.Fecha))}</td>` +
                `<td class="num">${esc(L(q.Cuota))}</td><td class="num">${esc(L(q.Capital))}</td><td class="num">${esc(L(q.Interes))}</td><td class="num">${esc(L(q.Saldo))}</td></tr>`).join(''));
            $('#smResultado').show();
            hayPlan = true;
            sucio = false;
            $('#btnGuardar').toggle(puedeGuardar);
            $('#btnImprimir').toggle(idActual > 0);
        }

        function calcular() {
            $.post(API, Object.assign({
                action: 'calcular'
            }, datos()), r => {
                if (!r.success) return toast(r.error || 'No se pudo calcular');
                pintarPlan(r.data);
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al calcular')));
        }

        function nueva() {
            idActual = 0;
            puedeEditarActual = true;
            hayPlan = false;
            sucio = false;
            $('#cPrecio, #cPrima').val('');
            $('#cTasa').val(cfgInicio ? cfgInicio.defecto.tasa || '' : '');
            $('#cTasaTipo').val('anual');
            $('#cMetodo').val(cfgInicio ? cfgInicio.defecto.metodo : 'FRANCES');
            $('#cPlazo').val('');
            $('#cPlazoTipo').val('anios');
            $('#cFrecuencia').val(cfgInicio ? cfgInicio.defecto.frecuencia : 'MENSUAL');
            $('#cFecha').val(cfgInicio ? cfgInicio.hoy : '');
            $('#smResultado').hide();
            $('#btnGuardar, #btnImprimir').hide();
            $('#smTitulo').text('');
            refrescarSelect();
            M.updateTextFields();
            actualizarCalculados();
        }

        function abrir(id) {
            $.getJSON(API, {
                action: 'ver',
                id: id
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo abrir');
                const f = r.data.form;
                idActual = f.IdSimulacion;
                puedeEditarActual = r.data.puedeEditar;
                $('#cPrecio').val(f.precio);
                formatear(document.getElementById('cPrecio'));
                $('#cPrima').val(f.prima > 0 ? f.prima : '');
                formatear(document.getElementById('cPrima'));
                $('#cTasa').val(f.tasa || '');
                $('#cTasaTipo').val('anual');
                $('#cMetodo').val(f.metodo);
                $('#cPlazo').val(f.plazoNum);
                $('#cPlazoTipo').val(f.plazoTipo);
                $('#cFrecuencia').val(f.frecuencia);
                $('#cFecha').val(f.fechaInicio);
                $('#gNombre').val(f.nombre);
                $('#gCliente').val(f.cliente);
                $('#gReferencia').val(f.referencia);
                $('#gmProyecto').val(String(f.proyecto));
                $('#gNota').val(f.nota);
                $('#smTitulo').text('· ' + f.nombre);
                refrescarSelect();
                M.updateTextFields();
                actualizarCalculados();
                pintarPlan(r.data.plan);
                M.Tabs.getInstance(document.getElementById('smTabs')).select('tabCalc');
            }).fail(xhr => toast(errorDe(xhr, 'No se pudo abrir la simulación')));
        }

        function cargarLista() {
            $.getJSON(API, {
                action: 'listar',
                q: $('#gBuscar').val(),
                proyecto: $('#gProyecto').val() || 0,
                mias: $('#gMias').is(':checked') ? '1' : '0'
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                $('#cntGuardadas').text(r.data.length ? r.data.length : '');
                const tb = $('#dgvDatos tbody');
                if (!r.data.length) {
                    tb.html('<tr><td colspan="9" class="center-align grey-text" style="padding:24px;">No hay simulaciones guardadas.</td></tr>');
                    return;
                }
                tb.html(r.data.map(s => `<tr class="sm-rowlink" data-id="${s.IdSimulacion}"><td><b>${esc(s.Nombre)}</b><br><small class="grey-text">${esc(s.Creador)}</small></td>` +
                    `<td>${esc(s.Cliente)}</td><td>${esc(s.Referencia)}</td><td>${esc(s.Proyecto)}</td><td class="num">${esc(L(s.Precio))}</td>` +
                    `<td class="num"><b>${esc(L(s.ValorCuota))}</b></td><td>${s.NumCuotas} · ${esc((FREC[s.Frecuencia] || '').toLowerCase())}</td><td>${esc(F(s.Fecha))}</td>` +
                    `<td style="white-space:nowrap;"><button class="btn-flat btn-small btn-abrir" title="Abrir"><i class="bi bi-box-arrow-in-right"></i></button>` +
                    `<button class="btn-flat btn-small btn-imp" title="Imprimir"><i class="bi bi-printer"></i></button>` +
                    (puedeGuardar && s.puedeEditar ? `<button class="btn-flat btn-small btn-del red-text" title="Eliminar" data-n="${esc(s.Nombre)}"><i class="bi bi-trash"></i></button>` : '') + `</td></tr>`).join(''));
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar las simulaciones')));
        }

        $('#cPrecio, #cPrima').on('input', function() {
            formatear(this);
            marcarSucio();
        });
        $('#cTasa, #cPlazo, #cFecha').on('input change', marcarSucio);
        $('#cTasaTipo, #cMetodo, #cPlazoTipo, #cFrecuencia').on('change', marcarSucio);
        $('#tabCalc').on('keydown', 'input', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                calcular();
            }
        });
        $('#btnCalcular').on('click', calcular);
        $('#btnNueva').on('click', nueva);

        $('#btnGuardar').on('click', () => {
            if (!hayPlan || sucio) return toast('Calcule primero con los datos actuales.');
            const edit = idActual > 0 && puedeEditarActual;
            $('#gmTitulo').text(edit ? 'Actualizar simulación' : 'Guardar simulación');
            $('#btnGuardarNueva').toggle(edit);
            $('#btnConfirmarGuardar').text(edit ? 'Guardar cambios' : 'Guardar');
            if (!edit && idActual === 0) {
                $('#gNombre, #gCliente, #gReferencia, #gNota').val('');
                $('#gmProyecto').val('0');
                refrescarSelect();
            }
            M.updateTextFields();
            mGuardar.open();
            setTimeout(() => $('#gNombre').trigger('focus'), 300);
        });

        function guardar(comoNueva) {
            const nombre = $('#gNombre').val().trim();
            if (nombre.length < 2) return toast('Escriba un nombre para la simulación.');
            const id = comoNueva ? 0 : (puedeEditarActual ? idActual : 0);
            $('#btnConfirmarGuardar, #btnGuardarNueva').prop('disabled', true);
            $.post(API, Object.assign({
                action: 'guardar',
                id: id,
                nombre: nombre,
                cliente: $('#gCliente').val(),
                referencia: $('#gReferencia').val(),
                proyecto: $('#gmProyecto').val() || 0,
                nota: $('#gNota').val()
            }, datos()), r => {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg);
                idActual = r.id;
                puedeEditarActual = true;
                $('#smTitulo').text('· ' + nombre);
                $('#btnImprimir').show();
                mGuardar.close();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => $('#btnConfirmarGuardar, #btnGuardarNueva').prop('disabled', false));
        }
        $('#btnConfirmarGuardar').on('click', () => guardar(false));
        $('#btnGuardarNueva').on('click', () => guardar(true));

        function imprimir(id) {
            $('#docMarco').attr('src', URL_DOC + '?id=' + id + '&embed=1');
            mDoc.open();
        }
        $('#btnImprimir').on('click', () => {
            if (idActual > 0 && !sucio) imprimir(idActual);
        });

        $('#dgvDatos').on('click', 'tbody tr.sm-rowlink', function(e) {
            const id = $(this).data('id');
            const t = $(e.target);
            if (t.closest('.btn-imp').length) return imprimir(id);
            if (t.closest('.btn-del').length) {
                idBorrar = id;
                $('#confTexto').text('Se eliminará la simulación "' + t.closest('.btn-del').data('n') + '". Esta acción no se puede deshacer.');
                return mConf.open();
            }
            abrir(id);
        });
        $('#btnConf').on('click', () => {
            mConf.close();
            $.post(API, {
                action: 'eliminar',
                id: idBorrar
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo eliminar');
                toast(r.msg);
                if (idBorrar === idActual) nueva();
                cargarLista();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al eliminar')));
        });

        $('#gBuscar').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargarLista, 350);
        });
        $('#gProyecto').on('change', cargarLista);
        $('#gMias').on('change', cargarLista);

        $.getJSON(API, {
            action: 'inicio'
        }, r => {
            if (!r.success) return toast(r.error || 'No se pudo cargar');
            cfgInicio = r;
            puedeGuardar = !!r.puedeGuardar;
            $('#cMetodo').html(Object.keys(r.metodos).map(k => `<option value="${esc(k)}">${esc(r.metodos[k])}</option>`).join(''));
            $('#cFrecuencia').html(r.frecuencias.map(k => `<option value="${k}">${esc(FREC[k])}</option>`).join(''));
            const proy = r.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join('');
            $('#gProyecto').html('<option value="0">Todos los proyectos</option>' + proy);
            $('#gmProyecto').html('<option value="0">Sin proyecto</option>' + proy);
            nueva();
            cargarLista();
        }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el simulador')));
    };
</script>