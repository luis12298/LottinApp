<style>
    #rpWrap select {
        display: none !important;
    }

    .rp-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 8px 0 14px;
    }

    .rp-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .rp-kpis small {
        display: block;
        color: #78909c;
    }

    .rp-kpis b {
        font-size: 1.1rem;
    }

    .rp-kpis .total {
        background: #e3f2fd;
    }

    .rp-kpis .total b {
        color: #1565c0;
        font-size: 1.35rem;
    }

    .rp-kpis .rojo {
        background: #ffebee;
    }

    .rp-grupos {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 14px;
        margin-bottom: 14px;
    }

    .rp-grupos h6 {
        margin: 0 0 4px;
        font-weight: 700;
        color: #455a64;
    }

    .rp-grupos table td {
        padding: 4px 8px;
    }

    .rp-grupos td.num,
    #rpWrap td.num,
    #rpWrap th.num {
        text-align: right;
        white-space: nowrap;
    }

    .rp-detalle {
        max-height: 440px;
        overflow: auto;
        border: 1px solid #eceff1;
        border-radius: 6px;
    }

    .rp-detalle table {
        margin: 0;
    }

    .rp-detalle thead th {
        position: sticky;
        top: 0;
        background: #f5f7f9;
        z-index: 1;
    }

    .rp-detalle tr.anulado td {
        color: #b71c1c;
        text-decoration: line-through;
        background: #fff5f5;
    }

    .rp-vacio {
        text-align: center;
        color: #90a4ae;
        padding: 34px 0;
    }

    .rp-vacio i {
        font-size: 2.4rem;
        display: block;
        margin-bottom: 6px;
    }

    .rp-acc .btn,
    .rp-acc .btn-flat {
        margin-right: 6px;
    }
</style>

<div class="row" id="rpWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-file-earmark-bar-graph me-2"></i>Reporte de pagos <small class="grey-text" id="rpEmpresa"></small></h3>
            </div>
            <div class="card-content">
                <div class="row">
                    <div class="input-field col s6 m3">
                        <input type="date" id="fDesde">
                        <label for="fDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <input type="date" id="fHasta">
                        <label for="fHasta" class="active">Hasta</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <select id="fProyecto">
                            <option value="0">Todos los proyectos</option>
                        </select>
                        <label>Proyecto</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fMetodo">
                            <option value="">Todos</option>
                        </select>
                        <label>Método de pago</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fCaja">
                            <option value="0">Todas</option>
                        </select>
                        <label>Caja / banco</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fUsuario">
                            <option value="0">Todos</option>
                        </select>
                        <label>Cobrado por</label>
                    </div>
                    <div class="col s6 m3" style="padding-top:14px;">
                        <label><input type="checkbox" id="fAnulados"><span>Mostrar anulados</span></label>
                    </div>
                    <div class="col s12 rp-acc">
                        <button type="button" class="btn blue waves-effect waves-light" id="btnGenerar"><i class="bi bi-search"></i> Generar</button>
                        <button type="button" class="btn-flat waves-effect" id="btnHoy">Hoy</button>
                        <button type="button" class="btn-flat waves-effect" id="btnMes">Este mes</button>
                        <button type="button" class="btn-flat waves-effect" id="btnMesAnt">Mes anterior</button>
                        <span style="margin-left:14px;">
                            <button type="button" class="btn blue-grey waves-effect waves-light" id="btnImprimir" disabled><i class="bi bi-printer"></i> Imprimir / PDF</button>
                            <button type="button" class="btn green waves-effect waves-light" id="btnExcel" disabled><i class="bi bi-file-earmark-excel"></i> Excel</button>
                        </span>
                    </div>
                </div>

                <div id="rpResultado"></div>
            </div>
        </div>

        <div id="docModal" class="modal" style="width:98%;max-width:1150px;height:94%;max-height:94%;">
            <div class="modal-content" style="padding:0;height:100%;">
                <iframe id="docMarco" title="Reporte de pagos" style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ReportePagosController.php';
        const URL_DOC = '../../reports/pagos_periodo.php';
        const METODOS = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        let hoy = '',
            hayDatos = false;

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const money = n => 'L ' + Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const num = n => Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => /^(\d{4})-(\d{2})-(\d{2})/.test(s) ? s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(0, 4) : (s || '');
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark'
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

        const mDoc = M.Modal.init(document.getElementById('docModal'), {
            dismissible: true,
            onCloseEnd: () => $('#docMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', e => {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-reporte') mDoc.close();
        });

        function refrescarSelects() {
            M.FormSelect.init(document.querySelectorAll('#rpWrap select'));
        }

        function parametros() {
            return {
                desde: $('#fDesde').val(),
                hasta: $('#fHasta').val(),
                proyecto: $('#fProyecto').val() || 0,
                metodo: $('#fMetodo').val() || '',
                caja: $('#fCaja').val() || 0,
                usuario: $('#fUsuario').val() || 0,
                anulados: $('#fAnulados').prop('checked') ? 1 : 0
            };
        }

        function tablaGrupo(titulo, lista, etiqueta) {
            if (!lista.length) return `<div><h6>${titulo}</h6><div class="grey-text">Sin pagos</div></div>`;
            const filas = lista.map(x => `<tr><td>${esc(etiqueta ? etiqueta(x.Clave) : x.Clave)}${x.N !== undefined ? ' <span class="grey-text">(' + x.N + ')</span>' : ''}</td><td class="num">${money(x.Total)}</td></tr>`).join('');
            return `<div><h6>${titulo}</h6><table class="table table-bordered table-sm"><tbody>${filas}</tbody></table></div>`;
        }

        function pintar(r) {
            const s = r.resumen;
            const conc = s.PorConcepto.slice();
            if (Math.abs(s.SinDesglose) >= 0.01) conc.push({
                Clave: 'Sin desglose',
                Total: s.SinDesglose
            });
            const kpis = `<div class="rp-kpis">
                <div class="total"><small>Total cobrado</small><b>${money(s.Total)}</b></div>
                <div><small>Recibos emitidos</small><b>${s.Emitidos}</b></div>
                <div><small>Promedio por recibo</small><b>${money(s.Promedio)}</b></div>
                ${s.Anulados > 0 ? `<div class="rojo"><small>Anulados (no suman)</small><b>${s.Anulados} · ${money(s.TotalAnulado)}</b></div>` : ''}
            </div>`;
            const grupos = `<div class="rp-grupos">
                ${tablaGrupo('Por concepto', conc)}
                ${tablaGrupo('Por método de pago', s.PorMetodo, k => METODOS[k] || k)}
                ${tablaGrupo('Por caja o banco', s.PorCaja)}
                ${tablaGrupo('Por proyecto', s.PorProyecto)}
                ${tablaGrupo('Por cobrador', s.PorCobrador)}
                ${tablaGrupo('Por día', s.PorDia, fecha)}
            </div>`;
            let detalle;
            if (!r.detalle.length) {
                detalle = '<div class="rp-vacio"><i class="bi bi-inbox"></i>No hay pagos en el rango seleccionado.</div>';
            } else {
                const filas = r.detalle.map(x => `<tr class="${x.Estado === 'ANULADO' ? 'anulado' : ''}">
                    <td>${fecha(x.Fecha)}</td><td>${esc(x.Numero)}</td><td>${esc(x.Cliente)}</td><td>${esc(x.Inmueble)}</td>
                    <td>${esc(METODOS[x.Metodo] || x.Metodo)}</td><td>${esc(x.Caja)}</td>
                    <td class="num">${num(x.Prima)}</td><td class="num">${num(x.Capital)}</td><td class="num">${num(x.Interes)}</td>
                    <td class="num">${num(x.Mora)}</td><td class="num">${num(x.Extra)}</td><td class="num"><b>${num(x.Monto)}</b></td></tr>`).join('');
                detalle = `<h6 style="font-weight:700;color:#455a64;">Detalle de pagos <span class="grey-text">(${r.detalle.length})</span></h6>
                <div class="rp-detalle"><table class="table table-bordered table-hover table-sm"><thead><tr>
                    <th>Fecha</th><th>Recibo</th><th>Cliente</th><th>Inmueble</th><th>Método</th><th>Caja / banco</th>
                    <th class="num">Prima</th><th class="num">Capital</th><th class="num">Interés</th><th class="num">Mora</th><th class="num">Extra</th><th class="num">Total</th>
                </tr></thead><tbody>${filas}</tbody></table></div>`;
            }
            $('#rpResultado').html(kpis + grupos + detalle);
        }

        function generar() {
            const p = parametros();
            if (!p.desde || !p.hasta) return toast('Indique las dos fechas.');
            if (p.desde > p.hasta) return toast('La fecha inicial no puede ser mayor que la final.');
            $('#btnGenerar').prop('disabled', true);
            $.getJSON(API, Object.assign({
                action: 'generar'
            }, p), r => {
                if (!r.success) return toast(r.error || 'No se pudo generar');
                pintar(r);
                hayDatos = true;
                $('#btnImprimir, #btnExcel').prop('disabled', false);
            }).fail(xhr => toast(errorDe(xhr, 'Error al generar el reporte'))).always(() => $('#btnGenerar').prop('disabled', false));
        }

        function rango(d, h) {
            $('#fDesde').val(d);
            $('#fHasta').val(h);
            M.updateTextFields();
            generar();
        }

        $('#btnGenerar').on('click', generar);
        $('#btnHoy').on('click', () => rango(hoy, hoy));
        $('#btnMes').on('click', () => {
            const f = new Date(hoy + 'T12:00:00');
            rango(iso(new Date(f.getFullYear(), f.getMonth(), 1)), hoy);
        });
        $('#btnMesAnt').on('click', () => {
            const f = new Date(hoy + 'T12:00:00');
            rango(iso(new Date(f.getFullYear(), f.getMonth() - 1, 1)), iso(new Date(f.getFullYear(), f.getMonth(), 0)));
        });
        $('#fDesde, #fHasta, #fProyecto, #fMetodo, #fCaja, #fUsuario, #fAnulados').on('change', () => {
            hayDatos = false;
            $('#btnImprimir, #btnExcel').prop('disabled', true);
        });

        $('#btnImprimir').on('click', () => {
            if (!hayDatos) return;
            $('#docMarco').attr('src', URL_DOC + '?' + $.param(Object.assign(parametros(), {
                embed: 1
            })));
            mDoc.open();
        });
        $('#btnExcel').on('click', () => {
            if (!hayDatos) return;
            window.location.href = URL_DOC + '?' + $.param(Object.assign(parametros(), {
                csv: 1
            }));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, r => {
            if (!r.success) return toast(r.error || 'No se pudo cargar');
            hoy = r.hoy;
            $('#rpEmpresa').text(r.empresa || '');
            $('#fDesde').val(r.inicioMes);
            $('#fHasta').val(r.hoy);
            M.updateTextFields();
            $.getJSON(API, {
                action: 'filtros'
            }, f => {
                if (!f.success) return toast(f.error || 'No se pudieron cargar los filtros');
                $('#fProyecto').html('<option value="0">Todos los proyectos</option>' + f.data.proyectos.map(x => `<option value="${x.IdProyecto}">${esc(x.Nombre)}</option>`).join(''));
                $('#fMetodo').html('<option value="">Todos</option>' + f.data.metodos.map(k => `<option value="${k}">${esc(METODOS[k] || k)}</option>`).join(''));
                $('#fCaja').html('<option value="0">Todas</option>' + f.data.cajas.map(x => `<option value="${x.IdCajaBanco}">${esc(x.Nombre)}</option>`).join(''));
                $('#fUsuario').html('<option value="0">Todos</option>' + f.data.usuarios.map(x => `<option value="${x.IdUsuario}">${esc(x.Nombre)}</option>`).join(''));
                refrescarSelects();
                generar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los filtros')));
        }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el reporte')));
    };
</script>