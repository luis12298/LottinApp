<style>
    #tabsMov {
        border-bottom: 1px solid #e0e0e0;
    }

    #tabsMov .tab a {
        color: #546e7a;
        font-weight: 600;
    }

    #tabsMov .tab a:hover {
        color: #1976d2;
    }

    #tabsMov .tab a.active,
    #tabsMov .tab a:focus.active {
        color: #1976d2;
        background-color: rgba(25, 118, 210, .08);
    }

    #tabsMov .indicator {
        background-color: #1976d2;
        height: 3px;
    }

    .rep-kpi {
        padding: 12px 14px !important;
        margin: 0 0 12px !important;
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

    .rep-kpi .k-sub {
        color: #90a4ae;
        font-size: 12px;
    }

    .rep-card {
        padding: 14px !important;
        margin: 0 0 14px !important;
    }

    .rep-card h6 {
        margin: 0 0 10px;
        font-weight: 700;
        color: #455a64;
    }

    .hbar {
        margin: 7px 0;
        font-size: 13px;
    }

    .hbar .fila {
        display: flex;
        justify-content: space-between;
        gap: 8px;
    }

    .hbar .pista {
        background: #eceff1;
        border-radius: 4px;
        height: 10px;
        margin-top: 3px;
        overflow: hidden;
    }

    .hbar .relleno {
        height: 10px;
        border-radius: 4px;
    }

    .vacio-mini {
        color: #90a4ae;
        text-align: center;
        padding: 18px 0;
    }

    .anulado-fila td {
        color: #9e9e9e;
        text-decoration: line-through;
    }

    .anulado-fila td.sin-tachar {
        text-decoration: none;
    }
</style>

<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-scale-balanced me-2"></i>Ingresos y gastos
                </h3>
            </div><!-- /card-header -->

            <div class="card-content">

                <!-- Período (aplica a las dos pestañas) -->
                <div class="row filtros-row" style="margin-bottom:0;">
                    <div class="col s6 m2">
                        <div class="input-field">
                            <input type="date" id="txtDesde">
                            <label for="txtDesde" class="active">Desde</label>
                        </div>
                    </div>
                    <div class="col s6 m2">
                        <div class="input-field">
                            <input type="date" id="txtHasta">
                            <label for="txtHasta" class="active">Hasta</label>
                        </div>
                    </div>
                    <div class="col s12 m8" style="padding-top:18px;">
                        <button type="button" class="btn-small btn-flat waves-effect btn-rango" data-r="hoy">Hoy</button>
                        <button type="button" class="btn-small btn-flat waves-effect btn-rango" data-r="semana">Esta semana</button>
                        <button type="button" class="btn-small btn-flat waves-effect btn-rango" data-r="mes">Este mes</button>
                        <button type="button" class="btn-small btn-flat waves-effect btn-rango" data-r="mespas">Mes pasado</button>
                        <button type="button" class="btn-small btn-flat waves-effect btn-rango" data-r="anio">Este año</button>
                    </div>
                </div>

                <ul class="tabs" id="tabsMov">
                    <li class="tab col s6"><a class="active" href="#tabMov">Movimientos</a></li>
                    <li class="tab col s6"><a href="#tabRes">Resumen y balance</a></li>
                </ul>

                <!-- ===================== MOVIMIENTOS ===================== -->
                <div id="tabMov" class="col s12" style="padding-top:16px;">
                    <div class="row filtros-row">
                        <div class="col s12 m3">
                            <div class="input-field input-search">
                                <i class="bi bi-search prefix"></i>
                                <input type="text" id="txtFiltro" autocomplete="off">
                                <label for="txtFiltro">Buscar concepto o comprobante...</label>
                            </div>
                        </div>
                        <div class="col s6 m2">
                            <div class="input-field">
                                <select id="selTipoF">
                                    <option value="">Todos</option>
                                    <option value="INGRESO">Ingresos</option>
                                    <option value="GASTO">Gastos</option>
                                </select>
                                <label>Tipo</label>
                            </div>
                        </div>
                        <div class="col s6 m3">
                            <div class="input-field"><select id="selCatF"></select><label>Categoría</label></div>
                        </div>
                        <div class="col s12 m4 right-align">
                            <button type="button" class="btn green waves-effect waves-light" id="btnIngreso"><i class="bi bi-plus-lg"></i> Ingreso</button>
                            <button type="button" class="btn red waves-effect waves-light" id="btnGasto"><i class="bi bi-dash-lg"></i> Gasto</button>
                        </div>
                    </div>
                    <div class="row filtros-row" style="margin-top:-6px;">
                        <div class="col s12 right-align">
                            <button type="button" class="btn-flat waves-effect" id="btnCategorias"><i class="bi bi-tags"></i> Categorías</button>
                            <button type="button" class="btn-flat waves-effect" id="btnImprimir"><i class="bi bi-printer"></i> Imprimir</button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                            <thead class="thead-primary">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Categoría</th>
                                    <th>Concepto</th>
                                    <th>Método</th>
                                    <th>Comprobante</th>
                                    <th>Registró</th>
                                    <th class="text-end">Monto</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="7" class="text-end">Ingresos (sin anulados)</th>
                                    <th class="text-end green-text text-darken-2" id="ftIng">0.00</th>
                                    <th></th>
                                </tr>
                                <tr>
                                    <th colspan="7" class="text-end">Gastos (sin anulados)</th>
                                    <th class="text-end red-text text-darken-2" id="ftGas">0.00</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="grey-text" id="lblLimite" style="display:none;"></div>
                </div>

                <!-- ===================== RESUMEN ===================== -->
                <div id="tabRes" class="col s12" style="padding-top:16px;">
                    <div class="row mb-0">
                        <div class="col s6 m3">
                            <div class="card-panel rep-kpi">
                                <div class="k-label">Cobros de alumnos</div>
                                <div class="k-valor" id="kCobros">L 0.00</div>
                                <div class="k-sub">matrículas y mensualidades</div>
                            </div>
                        </div>
                        <div class="col s6 m3">
                            <div class="card-panel rep-kpi">
                                <div class="k-label">Otros ingresos</div>
                                <div class="k-valor green-text text-darken-2" id="kIng">L 0.00</div>
                                <div class="k-sub" id="kIngSub">&nbsp;</div>
                            </div>
                        </div>
                        <div class="col s6 m3">
                            <div class="card-panel rep-kpi">
                                <div class="k-label">Gastos</div>
                                <div class="k-valor red-text text-darken-2" id="kGas">L 0.00</div>
                                <div class="k-sub" id="kGasSub">&nbsp;</div>
                            </div>
                        </div>
                        <div class="col s6 m3">
                            <div class="card-panel rep-kpi">
                                <div class="k-label">Balance</div>
                                <div class="k-valor" id="kBal">L 0.00</div>
                                <div class="k-sub">cobros + otros ingresos - gastos</div>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-0">
                        <div class="col s12 m6">
                            <div class="card-panel rep-card">
                                <h6>Otros ingresos por categoría</h6>
                                <div id="chIng"></div>
                            </div>
                        </div>
                        <div class="col s12 m6">
                            <div class="card-panel rep-card">
                                <h6>Gastos por categoría</h6>
                                <div id="chGas"></div>
                            </div>
                        </div>
                    </div>

                    <div class="card-panel rep-card">
                        <h6>Por mes</h6>
                        <div class="table-wrap">
                            <table class="table table-bordered table-sm" id="dgvMeses">
                                <thead class="thead-primary">
                                    <tr>
                                        <th>Mes</th>
                                        <th class="text-end">Cobros alumnos</th>
                                        <th class="text-end">Otros ingresos</th>
                                        <th class="text-end">Gastos</th>
                                        <th class="text-end">Balance</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal: nuevo / editar movimiento -->
                <div id="movModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title" id="movModalLabel">Nuevo ingreso</h5>
                        <form id="movForm" novalidate onsubmit="return false;" autocomplete="off">
                            <input type="hidden" id="idMovEdit">
                            <input type="hidden" id="tipoMov" value="INGRESO">
                            <div class="row mb-0">
                                <div class="input-field col s12 m4">
                                    <input type="date" id="txtFecha">
                                    <label for="txtFecha" class="active">Fecha *</label>
                                </div>
                                <div class="input-field col s12 m8">
                                    <select id="selCat"></select>
                                    <label>Categoría *</label>
                                </div>
                                <div class="input-field col s12">
                                    <input type="text" id="txtConcepto" maxlength="200" autocomplete="off">
                                    <label for="txtConcepto">Concepto * (ej.: 10 yardas de tela azul, almuerzos del viernes)</label>
                                </div>
                                <div class="input-field col s6">
                                    <input type="number" id="txtMonto" min="0" step="0.01" inputmode="decimal">
                                    <label for="txtMonto">Monto (L) *</label>
                                </div>
                                <div class="input-field col s6">
                                    <select id="selMetodo">
                                        <option value="EFECTIVO">Efectivo</option>
                                        <option value="TRANSFERENCIA">Transferencia</option>
                                        <option value="DEPOSITO">Depósito</option>
                                        <option value="TARJETA">Tarjeta</option>
                                        <option value="CHEQUE">Cheque</option>
                                    </select>
                                    <label>Método</label>
                                </div>
                                <div class="input-field col s6">
                                    <input type="text" id="txtComprobante" maxlength="40" autocomplete="off">
                                    <label for="txtComprobante">N.º de factura / recibo</label>
                                </div>
                                <div class="input-field col s6">
                                    <input type="text" id="txtReferencia" maxlength="60" autocomplete="off">
                                    <label for="txtReferencia">Referencia (depósito, cheque...)</label>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn waves-effect waves-light" id="btnGuardar">Guardar</button>
                    </div>
                </div>

                <!-- Modal: categorías -->
                <div id="catModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title">Categorías</h5>
                        <div class="row mb-0">
                            <div class="input-field col s12 m6">
                                <input type="text" id="txtCatNombre" maxlength="80" autocomplete="off">
                                <label for="txtCatNombre">Nueva categoría</label>
                            </div>
                            <div class="input-field col s8 m4">
                                <select id="selCatTipo">
                                    <option value="INGRESO">Ingreso</option>
                                    <option value="GASTO">Gasto</option>
                                </select>
                                <label>Tipo</label>
                            </div>
                            <div class="col s4 m2" style="padding-top:18px;">
                                <button type="button" class="btn waves-effect waves-light" id="btnCatAgregar"><i class="bi bi-plus-lg"></i></button>
                            </div>
                        </div>
                        <div class="table-wrap" style="max-height:340px;overflow:auto;">
                            <table class="table table-bordered table-sm" id="dgvCats">
                                <thead class="thead-primary">
                                    <tr>
                                        <th>Nombre</th>
                                        <th class="text-center">Tipo</th>
                                        <th class="text-center">Movs.</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
                    </div>
                </div>

            </div><!-- /card-content -->
        </div><!-- /card -->
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/MovimientoController.php';
        let movs = [];
        let resumen = null;
        let categorias = [];
        let guardando = false;

        // ---------- utilidades ----------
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
        const num = v => parseFloat(v) || 0;
        const lempiras = n => 'L ' + num(n).toLocaleString('es-HN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const fechaCorta = s => s ? s.split('-').reverse().join('/') : '';
        const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        const nombreMes = k => MESES[parseInt(k.slice(5, 7)) - 1] + ' ' + k.slice(0, 4);

        // ---------- datos del colegio (encabezado de lo que se imprime) ----------
        const API_COLEGIO = '../../controllers/ColegioController.php';
        let COLEGIO = {
            nombre: 'COLEGIO'
        };
        $.getJSON(API_COLEGIO, {
            action: 'obtener'
        }, r => {
            if (r.success && r.data) COLEGIO = r.data;
        });
        const encabezado = () => {
            const l2 = [COLEGIO.rtn ? 'RTN: ' + COLEGIO.rtn : '', COLEGIO.telefono ? 'Tel. ' + COLEGIO.telefono : ''].filter(Boolean).join(' · ');
            return `<div style="text-align:center;margin-bottom:4px;">
                ${COLEGIO.logo ? `<img src="${COLEGIO.logo}" style="max-height:60px;max-width:100%;display:block;margin:0 auto 4px;">` : ''}
                <div style="font-size:18px;font-weight:bold;">${esc(COLEGIO.nombre)}</div>
                ${COLEGIO.lema ? `<div style="font-style:italic;font-size:11px;">${esc(COLEGIO.lema)}</div>` : ''}
                ${COLEGIO.direccion ? `<div style="font-size:11px;">${esc(COLEGIO.direccion)}</div>` : ''}
                ${l2 ? `<div style="font-size:11px;">${esc(l2)}</div>` : ''}
                ${COLEGIO.correo ? `<div style="font-size:11px;">${esc(COLEGIO.correo)}</div>` : ''}
            </div>`;
        };

        M.Tabs.init(document.getElementById('tabsMov'));
        const modal = M.Modal.init(document.getElementById('movModal'), {
            onCloseEnd: limpiar
        });
        const modalCat = M.Modal.init(document.getElementById('catModal'));
        M.FormSelect.init(document.getElementById('selTipoF'));

        // ---------- rangos rápidos ----------
        $('.btn-rango').on('click', function() {
            const h = new Date();
            let d = new Date(h),
                f = new Date(h);
            switch ($(this).data('r')) {
                case 'semana':
                    d.setDate(h.getDate() - ((h.getDay() + 6) % 7));
                    break;
                case 'mes':
                    d = new Date(h.getFullYear(), h.getMonth(), 1);
                    break;
                case 'mespas':
                    d = new Date(h.getFullYear(), h.getMonth() - 1, 1);
                    f = new Date(h.getFullYear(), h.getMonth(), 0);
                    break;
                case 'anio':
                    d = new Date(h.getFullYear(), 0, 1);
                    break;
            }
            $('#txtDesde').val(iso(d));
            $('#txtHasta').val(iso(f));
            cargar();
        });
        $('#txtDesde, #txtHasta').on('change', cargar);
        $('#selTipoF, #selCatF').on('change', cargarMovs);
        let t = null;
        $('#txtFiltro').on('input', () => {
            clearTimeout(t);
            t = setTimeout(cargarMovs, 300);
        });

        // ---------- categorías ----------
        function cargarCategorias() {
            return $.getJSON(API, {
                action: 'categorias'
            }, function(r) {
                if (!r.success) {
                    toast(r.error || 'No se pudieron cargar las categorías');
                    return;
                }
                categorias = r.data;
                const v = $('#selCatF').val() || '0';
                $('#selCatF').html('<option value="0">Todas</option>' + categorias.map(c =>
                    `<option value="${c.id}">${esc(c.nombre)} (${c.tipo === 'INGRESO' ? 'ingreso' : 'gasto'})</option>`).join('')).val(v);
                if (!$('#selCatF').val()) $('#selCatF').val('0');
                refrescarSelect('selCatF');
                pintarCategorias();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar categorías')));
        }

        function pintarCategorias() {
            $('#dgvCats tbody').html(categorias.map(c => {
                const act = parseInt(c.activo) === 1;
                return `<tr style="${act ? '' : 'color:#999;'}">
                    <td>${esc(c.nombre)}</td>
                    <td class="text-center"><span class="chip chip-sm ${c.tipo === 'INGRESO' ? 'green lighten-4' : 'red lighten-4'}">${c.tipo === 'INGRESO' ? 'INGRESO' : 'GASTO'}</span></td>
                    <td class="text-center">${esc(c.usos)}</td>
                    <td class="text-center nowrap">
                        <button class="btn-small waves-effect waves-light btn-cat-ren" data-id="${c.id}" data-nombre="${esc(c.nombre)}" data-tipo="${c.tipo}" title="Renombrar"><i class="bi bi-pencil"></i></button>
                        <button class="btn-small ${act ? 'red' : 'green'} waves-effect waves-light btn-cat-est" data-id="${c.id}" data-act="${act ? 0 : 1}" title="${act ? 'Desactivar' : 'Activar'}"><i class="bi ${act ? 'bi-eye-slash' : 'bi-eye'}"></i></button>
                    </td></tr>`;
            }).join('') || '<tr><td colspan="4" class="empty-row">Sin categorías.</td></tr>');
        }

        $('#btnCategorias').on('click', () => {
            refrescarSelect('selCatTipo');
            modalCat.open();
        });
        $('#btnCatAgregar').on('click', function() {
            const nombre = $('#txtCatNombre').val().trim();
            if (!nombre) {
                toast('Escriba el nombre de la categoría.');
                return;
            }
            $.post(API, {
                action: 'guardarCategoria',
                nombre: nombre,
                tipo: $('#selCatTipo').val()
            }, function(r) {
                if (r.success) {
                    $('#txtCatNombre').val('');
                    M.updateTextFields();
                    toast('Categoría agregada.');
                    cargarCategorias();
                } else toast(r.error || 'No se pudo guardar');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar la categoría')));
        });
        $('#dgvCats tbody').on('click', '.btn-cat-ren', function() {
            const nuevo = prompt('Nuevo nombre de la categoría:', $(this).data('nombre'));
            if (nuevo === null || !nuevo.trim()) return;
            $.post(API, {
                action: 'guardarCategoria',
                id: $(this).data('id'),
                nombre: nuevo.trim(),
                tipo: $(this).data('tipo')
            }, function(r) {
                if (r.success) {
                    toast('Categoría actualizada.');
                    cargarCategorias().then(cargarMovs);
                } else toast(r.error || 'No se pudo guardar');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar la categoría')));
        });
        $('#dgvCats tbody').on('click', '.btn-cat-est', function() {
            $.post(API, {
                action: 'estadoCategoria',
                id: $(this).data('id'),
                activo: $(this).data('act')
            }, function(r) {
                if (r.success) cargarCategorias();
                else toast(r.error || 'No se pudo cambiar el estado');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        // ---------- carga ----------
        function rango() {
            return {
                desde: $('#txtDesde').val(),
                hasta: $('#txtHasta').val()
            };
        }

        function cargar() {
            const r = rango();
            if (!r.desde || !r.hasta) return;
            if (r.desde > r.hasta) {
                toast('La fecha inicial no puede ser mayor que la final.');
                return;
            }
            cargarMovs();
            cargarResumen();
        }

        function cargarMovs() {
            const r = rango();
            if (!r.desde || !r.hasta || r.desde > r.hasta) return;
            $.getJSON(API, {
                action: 'listar',
                desde: r.desde,
                hasta: r.hasta,
                tipo: $('#selTipoF').val(),
                categoria: $('#selCatF').val() || 0,
                texto: $('#txtFiltro').val().trim()
            }, function(d) {
                if (!d.success) {
                    toast(d.error || 'No se pudo cargar el listado');
                    return;
                }
                movs = d.data;
                pintarMovs();
                $('#lblLimite').toggle(!!d.truncado).text('Se muestran los primeros ' + d.limite + ' movimientos; acote el rango de fechas.');
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los movimientos')));
        }

        function pintarMovs() {
            let ing = 0,
                gas = 0;
            const tbody = $('#dgvDatos tbody');
            if (!movs.length) {
                tbody.html('<tr><td colspan="9" class="empty-row"><i class="bi bi-inbox"></i> No hay movimientos en este período.</td></tr>');
            } else {
                tbody.html(movs.map(m => {
                    const anul = parseInt(m.anulado) === 1;
                    const esIng = m.tipo === 'INGRESO';
                    if (!anul) {
                        if (esIng) ing += num(m.monto);
                        else gas += num(m.monto);
                    }
                    return `<tr class="${anul ? 'anulado-fila' : ''}">
                        <td>${esc(fechaCorta(m.fecha))}</td>
                        <td class="sin-tachar"><span class="chip chip-sm ${esIng ? 'green lighten-4' : 'red lighten-4'}">${esIng ? 'INGRESO' : 'GASTO'}</span></td>
                        <td>${esc(m.categoria)}</td>
                        <td>${esc(m.concepto)}${anul ? ` <span class="sin-tachar red-text">(ANULADO: ${esc(m.motivo_anulacion)})</span>` : ''}</td>
                        <td>${esc(m.metodo)}</td>
                        <td>${esc(m.comprobante || '')}</td>
                        <td>${esc(m.usuario)}</td>
                        <td class="text-end ${esIng ? 'green-text text-darken-2' : 'red-text text-darken-2'}">${num(m.monto).toFixed(2)}</td>
                        <td class="text-center nowrap sin-tachar">
                            ${anul ? '' : `<button class="btn-small waves-effect waves-light btn-editar" data-id="${m.id}" title="Editar"><i class="bi bi-pencil"></i></button>
                            <button class="btn-small red waves-effect waves-light btn-anular" data-id="${m.id}" title="Anular"><i class="bi bi-x-circle"></i></button>`}
                        </td></tr>`;
                }).join(''));
            }
            $('#ftIng').text(num(ing).toFixed(2));
            $('#ftGas').text(num(gas).toFixed(2));
        }

        function barras(lista, color) {
            if (!lista.length) return '<div class="vacio-mini">Sin datos en este período.</div>';
            const max = Math.max(...lista.map(x => num(x.total)), 1);
            return lista.map(x => `<div class="hbar"><div class="fila"><span>${esc(x.categoria)} <span class="grey-text">(${x.n})</span></span><b>${lempiras(x.total)}</b></div>
                <div class="pista"><div class="relleno" style="width:${(num(x.total) / max * 100).toFixed(1)}%;background:${color};"></div></div></div>`).join('');
        }

        function cargarResumen() {
            const r = rango();
            $.getJSON(API, {
                action: 'resumen',
                desde: r.desde,
                hasta: r.hasta
            }, function(d) {
                if (!d.success) {
                    toast(d.error || 'No se pudo cargar el resumen');
                    return;
                }
                resumen = d.data;
                const s = resumen;
                $('#kCobros').text(lempiras(s.cobros_alumnos));
                $('#kIng').text(lempiras(s.otros_ingresos));
                $('#kIngSub').text(s.n_ingresos + ' movimiento(s)');
                $('#kGas').text(lempiras(s.gastos));
                $('#kGasSub').text(s.n_gastos + ' movimiento(s)');
                $('#kBal').text(lempiras(s.balance)).toggleClass('green-text text-darken-2', num(s.balance) >= 0).toggleClass('red-text text-darken-2', num(s.balance) < 0);
                $('#chIng').html(barras(s.categorias.filter(c => c.tipo === 'INGRESO'), '#2e7d32'));
                $('#chGas').html(barras(s.categorias.filter(c => c.tipo === 'GASTO'), '#c62828'));
                $('#dgvMeses tbody').html(s.meses.map(m => `<tr><td>${esc(nombreMes(m.mes))}</td>
                    <td class="text-end">${num(m.cobros).toFixed(2)}</td><td class="text-end">${num(m.ingresos).toFixed(2)}</td><td class="text-end">${num(m.gastos).toFixed(2)}</td>
                    <td class="text-end ${num(m.balance) < 0 ? 'red-text' : ''}"><b>${num(m.balance).toFixed(2)}</b></td></tr>`).join(''));
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el resumen')));
        }

        // ---------- nuevo / editar ----------
        function abrirNuevo(tipo) {
            limpiar();
            prepararCategorias(tipo, null);
            $('#tipoMov').val(tipo);
            $('#movModalLabel').text(tipo === 'INGRESO' ? 'Nuevo ingreso' : 'Nuevo gasto');
            $('#txtFecha').val(iso(new Date()));
            M.updateTextFields();
            modal.open();
        }
        $('#btnIngreso').on('click', () => abrirNuevo('INGRESO'));
        $('#btnGasto').on('click', () => abrirNuevo('GASTO'));

        // categorías activas del tipo (más la actual si se está editando y ya está desactivada)
        function prepararCategorias(tipo, actual) {
            const lista = categorias.filter(c => c.tipo === tipo && (parseInt(c.activo) === 1 || String(c.id) === String(actual)));
            $('#selCat').html('<option value="" disabled selected>Seleccione...</option>' + lista.map(c => `<option value="${c.id}">${esc(c.nombre)}</option>`).join(''));
            if (actual) $('#selCat').val(String(actual));
            refrescarSelect('selCat');
        }

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#txtFecha').val()) return toast('Seleccione la fecha.');
            if (!$('#selCat').val()) return toast('Seleccione la categoría.');
            if (!$('#txtConcepto').val().trim()) return toast('Escriba el concepto.');
            if (!(num($('#txtMonto').val()) > 0)) return toast('El monto debe ser mayor que cero.');
            guardando = true;
            const $btn = $(this).prop('disabled', true);
            const id = $('#idMovEdit').val();
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: id ? 'actualizar' : 'guardar',
                    id: id || null,
                    fecha: $('#txtFecha').val(),
                    tipo: $('#tipoMov').val(),
                    categoria_id: $('#selCat').val(),
                    concepto: $('#txtConcepto').val().trim(),
                    monto: $('#txtMonto').val(),
                    metodo: $('#selMetodo').val(),
                    comprobante: $('#txtComprobante').val().trim(),
                    referencia: $('#txtReferencia').val().trim()
                },
                success: function(r) {
                    if (r.success) {
                        modal.close();
                        toast(id ? 'Movimiento actualizado.' : 'Movimiento registrado.');
                        cargar();
                    } else toast(r.error || 'No se pudo guardar el movimiento');
                },
                error: xhr => toast(errorDe(xhr, 'Error al guardar el movimiento')),
                complete: function() {
                    guardando = false;
                    $btn.prop('disabled', false);
                }
            });
        });

        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            $.getJSON(API, {
                action: 'obtener',
                id: $(this).data('id')
            }, function(r) {
                if (!r.success) {
                    toast(r.error || 'No se pudo cargar el movimiento');
                    return;
                }
                const m = r.data;
                limpiar();
                $('#idMovEdit').val(m.id);
                $('#tipoMov').val(m.tipo);
                prepararCategorias(m.tipo, m.categoria_id);
                $('#txtFecha').val(m.fecha);
                $('#txtConcepto').val(m.concepto);
                $('#txtMonto').val(num(m.monto).toFixed(2));
                $('#selMetodo').val(m.metodo);
                refrescarSelect('selMetodo');
                $('#txtComprobante').val(m.comprobante || '');
                $('#txtReferencia').val(m.referencia || '');
                $('#movModalLabel').text(m.tipo === 'INGRESO' ? 'Editar ingreso' : 'Editar gasto');
                M.updateTextFields();
                modal.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el movimiento')));
        });

        $('#dgvDatos tbody').on('click', '.btn-anular', function() {
            const motivo = prompt('Motivo de la anulación (el movimiento queda registrado pero no suma):');
            if (motivo === null) return;
            if (!motivo.trim()) {
                toast('Debe escribir el motivo.');
                return;
            }
            $.post(API, {
                action: 'anular',
                id: $(this).data('id'),
                motivo: motivo.trim()
            }, function(r) {
                if (r.success) {
                    toast('Movimiento anulado.');
                    cargar();
                } else toast(r.error || 'No se pudo anular');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al anular el movimiento')));
        });

        function limpiar() {
            $('#movForm')[0].reset();
            $('#idMovEdit').val('');
            $('#selMetodo').val('EFECTIVO');
            refrescarSelect('selMetodo');
            M.updateTextFields();
        }

        // ---------- imprimir ----------
        $('#btnImprimir').on('click', function() {
            if (!resumen) {
                toast('Espere a que carguen los datos.');
                return;
            }
            const s = resumen;
            const filtro = [$('#selTipoF').val() ? 'Tipo: ' + $('#selTipoF option:selected').text() : '',
                ($('#selCatF').val() > 0) ? 'Categoría: ' + $('#selCatF option:selected').text() : '',
                $('#txtFiltro').val().trim() ? 'Búsqueda: ' + $('#txtFiltro').val().trim() : ''
            ].filter(Boolean).join(' · ');
            const tCat = (titulo, tipo) => {
                const l = s.categorias.filter(c => c.tipo === tipo);
                return `<h4>${titulo}</h4><table><thead><tr><th>Categoría</th><th>Movs.</th><th>Total</th></tr></thead><tbody>` +
                    (l.map(c => `<tr><td>${esc(c.categoria)}</td><td style="text-align:center">${c.n}</td><td style="text-align:right">${num(c.total).toFixed(2)}</td></tr>`).join('') || '<tr><td colspan="3">Sin datos.</td></tr>') + '</tbody></table>';
            };
            const filasM = s.meses.map(m => `<tr><td>${esc(nombreMes(m.mes))}</td><td style="text-align:right">${num(m.cobros).toFixed(2)}</td><td style="text-align:right">${num(m.ingresos).toFixed(2)}</td><td style="text-align:right">${num(m.gastos).toFixed(2)}</td><td style="text-align:right"><b>${num(m.balance).toFixed(2)}</b></td></tr>`).join('');
            const filasD = movs.filter(m => parseInt(m.anulado) !== 1).map(m => `<tr><td>${esc(fechaCorta(m.fecha))}</td><td>${m.tipo === 'INGRESO' ? 'Ingreso' : 'Gasto'}</td><td>${esc(m.categoria)}</td><td>${esc(m.concepto)}</td><td>${esc(m.comprobante || '')}</td><td style="text-align:right">${num(m.monto).toFixed(2)}</td></tr>`).join('');
            const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Ingresos y gastos</title>
                <style>
                    body{font-family:Arial,sans-serif;font-size:12px;margin:20px}
                    h3{text-align:center;margin:2px 0} h4{margin:14px 0 4px}
                    table{width:100%;border-collapse:collapse} th,td{border:1px solid #555;padding:3px 6px} th{background:#eee;text-align:left}
                    .res{margin:8px 0;font-size:13px}
                </style></head><body>
                ${encabezado()}<h3>INGRESOS Y GASTOS</h3>
                <p style="text-align:center;margin:2px 0">Del ${esc(fechaCorta($('#txtDesde').val()))} al ${esc(fechaCorta($('#txtHasta').val()))}</p>
                <div class="res">Cobros de alumnos: <b>${lempiras(s.cobros_alumnos)}</b> &nbsp;|&nbsp; Otros ingresos: <b>${lempiras(s.otros_ingresos)}</b> &nbsp;|&nbsp;
                    Gastos: <b>${lempiras(s.gastos)}</b> &nbsp;|&nbsp; Balance: <b>${lempiras(s.balance)}</b></div>
                <h4>Por mes</h4><table><thead><tr><th>Mes</th><th>Cobros alumnos</th><th>Otros ingresos</th><th>Gastos</th><th>Balance</th></tr></thead><tbody>${filasM}</tbody></table>
                ${tCat('Otros ingresos por categoría', 'INGRESO')}${tCat('Gastos por categoría', 'GASTO')}
                <h4>Detalle de movimientos (sin anulados)${filtro ? ' — ' + esc(filtro) : ''}</h4>
                <table><thead><tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Concepto</th><th>Comprobante</th><th>Monto</th></tr></thead>
                <tbody>${filasD || '<tr><td colspan="6">Sin movimientos.</td></tr>'}</tbody></table>
                <script>window.onload=function(){window.print();}<\/script></body></html>`;
            const w = window.open('', '_blank', 'width=900,height=700');
            if (!w) {
                toast('El navegador bloqueó la ventana. Permita las ventanas emergentes.');
                return;
            }
            w.document.open();
            w.document.write(html);
            w.document.close();
        });

        // ---------- arranque ----------
        const hoy = new Date();
        $('#txtDesde').val(iso(new Date(hoy.getFullYear(), hoy.getMonth(), 1)));
        $('#txtHasta').val(iso(hoy));
        refrescarSelect('selCatTipo');
        refrescarSelect('selMetodo');
        cargarCategorias().then(cargar);
    };
</script>