<style>
    #rgWrap select {
        display: none !important;
    }

    #rgWrap .tabs .tab a {
        color: #455a64;
        text-transform: none;
        font-weight: 600;
    }

    #rgWrap .tabs .tab a.active,
    #rgWrap .tabs .tab a:hover {
        color: #1565c0;
    }

    #rgWrap .tabs .indicator {
        background-color: #1565c0;
    }

    .rg-panel {
        padding: 14px 4px 4px;
    }

    .rg-ayuda {
        background: #eff6ff;
        border-left: 3px solid #1976d2;
        border-radius: 4px;
        padding: 8px 12px;
        margin: 0 0 12px;
        color: #37474f;
    }

    .rg-tira {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 10px;
        margin: 6px 0 14px;
    }

    .rg-tira div {
        border-radius: 8px;
        padding: 10px 14px;
        background: #f5f7f9;
    }

    .rg-tira small {
        display: block;
        color: #607d8b;
    }

    .rg-tira b {
        font-size: 1.5rem;
    }

    .rg-tira span {
        display: block;
        color: #78909c;
        font-size: .85rem;
    }

    .rg-tira .azul {
        background: #e3f2fd;
    }

    .rg-tira .azul b {
        color: #1565c0;
    }

    .rg-tira .verde {
        background: #e8f5e9;
    }

    .rg-tira .verde b {
        color: #2e7d32;
    }

    .rg-tira .rojo {
        background: #ffebee;
    }

    .rg-tira .rojo b {
        color: #c62828;
    }

    .rg-tira .naranja {
        background: #fff3e0;
    }

    .rg-tira .naranja b {
        color: #e65100;
    }

    .rg-grupos {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 12px;
        margin-bottom: 14px;
    }

    .rg-g {
        border: 1px solid #e0e6ea;
        border-radius: 8px;
        padding: 12px 14px;
        cursor: pointer;
    }

    .rg-g.activo {
        border-color: #1976d2;
        box-shadow: 0 0 0 2px #bbdefb;
    }

    .rg-g h6 {
        margin: 0 0 6px;
        font-weight: 700;
        color: #455a64;
        font-size: 1rem;
    }

    .rg-g .monto {
        font-size: 1.4rem;
        font-weight: 700;
        color: #1565c0;
    }

    .rg-g .linea {
        display: flex;
        justify-content: space-between;
        color: #607d8b;
    }

    .rg-barra {
        height: 8px;
        background: #eceff1;
        border-radius: 4px;
        margin: 8px 0 6px;
        overflow: hidden;
    }

    .rg-barra i {
        display: block;
        height: 100%;
        background: #43a047;
    }

    .rg-tabla {
        max-height: 460px;
        overflow: auto;
        border: 1px solid #eceff1;
        border-radius: 6px;
    }

    .rg-tabla table {
        margin: 0;
    }

    .rg-tabla thead th {
        position: sticky;
        top: 0;
        background: #f5f7f9;
        z-index: 1;
    }

    #rgWrap td.num,
    #rgWrap th.num {
        text-align: right;
        white-space: nowrap;
    }

    .rg-chip {
        display: inline-block;
        border-radius: 10px;
        padding: 1px 9px;
        font-size: .8rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .rg-chip.verde {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .rg-chip.rojo {
        background: #ffebee;
        color: #c62828;
    }

    .rg-chip.naranja {
        background: #fff3e0;
        color: #e65100;
    }

    .rg-chip.gris {
        background: #eceff1;
        color: #546e7a;
    }

    .rg-chip.azul {
        background: #e3f2fd;
        color: #1565c0;
    }

    .rg-fechas {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }

    .rg-fechas .rg-chip {
        font-weight: 500;
    }

    .rg-vacio {
        text-align: center;
        color: #90a4ae;
        padding: 34px 0;
    }

    .rg-vacio i {
        font-size: 2.4rem;
        display: block;
        margin-bottom: 6px;
    }

    .rg-sub {
        background: #fafbfc;
    }

    .rg-lotes td {
        background: #fafbfc;
    }

    .rg-ver {
        cursor: pointer;
    }

    .rg-opciones {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 22px;
        align-items: center;
        margin: 4px 0 10px;
    }

    .rg-sec {
        font-weight: 700;
        color: #455a64;
        margin: 12px 0 6px;
    }

    .rg-acc .btn,
    .rg-acc .btn-flat {
        margin-right: 6px;
    }
</style>

<div class="row" id="rgWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-clipboard-data me-2"></i>Reporte general <small class="grey-text" id="rgEmpresa"></small></h3>
            </div>
            <div class="card-content">
                <div class="row" style="margin-bottom:0;">
                    <div class="input-field col s12 m6">
                        <select id="fProyecto">
                            <option value="0">Todos los proyectos</option>
                        </select>
                        <label>Proyecto</label>
                    </div>
                    <div class="col s12 m6" style="padding-top:14px;">
                        <button type="button" class="btn-flat waves-effect" id="btnActualizar"><i class="bi bi-arrow-clockwise"></i> Actualizar</button>
                    </div>
                </div>

                <div class="rg-tira" id="rgTira"></div>

                <ul class="tabs" id="rgTabs">
                    <li class="tab"><a href="#tabEsperado" class="active"><i class="bi bi-cash-coin"></i> Lo que espero cobrar</a></li>
                    <li class="tab"><a href="#tabAtrasados"><i class="bi bi-exclamation-triangle"></i> Atrasados</a></li>
                    <li class="tab"><a href="#tabPuntuales"><i class="bi bi-award"></i> Más puntuales</a></li>
                    <li class="tab"><a href="#tabLotes"><i class="bi bi-houses"></i> Clientes y sus lotes</a></li>
                </ul>

                <div id="tabEsperado" class="rg-panel">
                    <div class="rg-ayuda">Aquí ve cuánto dinero debería entrar en el mes, separado entre los clientes que pagan el 15 y los que pagan el 30. Toque una tarjeta para ver solo esos clientes.</div>
                    <div class="row" style="margin-bottom:0;">
                        <div class="input-field col s12 m3">
                            <input type="month" id="eMes">
                            <label for="eMes" class="active">Mes</label>
                        </div>
                        <div class="col s12 m9 rg-acc" style="padding-top:14px;">
                            <button type="button" class="btn blue waves-effect waves-light" id="btnEsperado"><i class="bi bi-search"></i> Ver</button>
                            <button type="button" class="btn-flat waves-effect" id="btnMesAnt"><i class="bi bi-chevron-left"></i> Mes anterior</button>
                            <button type="button" class="btn-flat waves-effect" id="btnMesSig">Mes siguiente <i class="bi bi-chevron-right"></i></button>
                            <button type="button" class="btn blue-grey waves-effect waves-light btn-imp" data-sec="esperado"><i class="bi bi-printer"></i> Imprimir</button>
                        </div>
                    </div>
                    <div id="eResultado"></div>
                </div>

                <div id="tabAtrasados" class="rg-panel" style="display:none;">
                    <div class="rg-ayuda">Aquí ve quién está atrasado, cuántas cuotas debe y de qué fechas. Marque la casilla si quiere sumar también la cuota que vence este mes y todavía no está atrasada.</div>
                    <div class="rg-opciones">
                        <label><input type="checkbox" id="aIncluir"><span>Incluir la cuota que vence este mes (<b id="aFinMes"></b>)</span></label>
                        <button type="button" class="btn blue waves-effect waves-light" id="btnAtrasados"><i class="bi bi-search"></i> Ver</button>
                        <button type="button" class="btn blue-grey waves-effect waves-light btn-imp" data-sec="atrasados"><i class="bi bi-printer"></i> Imprimir</button>
                    </div>
                    <div id="aResultado"></div>
                </div>

                <div id="tabPuntuales" class="rg-panel" style="display:none;">
                    <div class="rg-ayuda">Ordena a los clientes de mejor a peor pagador. "Puntual" significa que pagó su cuota completa en o antes de la fecha en que vencía.</div>
                    <div class="row" style="margin-bottom:0;">
                        <div class="input-field col s12 m4">
                            <select id="pMinimo">
                                <option value="1">Desde 1 cuota</option>
                                <option value="3" selected>Mínimo 3 cuotas</option>
                                <option value="6">Mínimo 6 cuotas</option>
                                <option value="12">Mínimo 12 cuotas</option>
                            </select>
                            <label>Cuotas para evaluar</label>
                        </div>
                        <div class="col s12 m8 rg-acc" style="padding-top:14px;">
                            <button type="button" class="btn blue waves-effect waves-light" id="btnPuntuales"><i class="bi bi-search"></i> Ver</button>
                            <button type="button" class="btn blue-grey waves-effect waves-light btn-imp" data-sec="puntuales"><i class="bi bi-printer"></i> Imprimir</button>
                        </div>
                    </div>
                    <div id="pResultado"></div>
                </div>

                <div id="tabLotes" class="rg-panel" style="display:none;">
                    <div class="rg-ayuda">Muestra cuántos lotes o viviendas tiene cada cliente y cuánto ha pagado por cada uno. Toque un cliente para ver el detalle de sus lotes.</div>
                    <div class="row" style="margin-bottom:0;">
                        <div class="input-field col s12 m5">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="lBuscar" autocomplete="off" maxlength="60">
                            <label for="lBuscar">Nombre o identidad del cliente</label>
                        </div>
                        <div class="col s12 m7" style="padding-top:14px;">
                            <label style="margin-right:14px;"><input type="checkbox" id="lVarios"><span>Solo clientes con 2 o más lotes</span></label>
                            <button type="button" class="btn blue waves-effect waves-light" id="btnLotes"><i class="bi bi-search"></i> Ver</button>
                            <button type="button" class="btn blue-grey waves-effect waves-light btn-imp" data-sec="lotes"><i class="bi bi-printer"></i> Imprimir</button>
                        </div>
                    </div>
                    <div id="lResultado"></div>
                </div>
            </div>
        </div>

        <div id="docModal" class="modal" style="width:98%;max-width:1150px;height:94%;max-height:94%;">
            <div class="modal-content" style="padding:0;height:100%;">
                <iframe id="docMarco" title="Reporte" style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ReporteGeneralController.php';
        const URL_DOC = '../../reports/reporte_general.php';
        const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        let tab = 'esperado',
            grupoSel = '',
            datosEsperado = null,
            datosLotes = null;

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
        const fecha = s => /^(\d{4})-(\d{2})-(\d{2})/.test(s) ? s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(0, 4) : (s || '');
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark'
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const proyecto = () => $('#fProyecto').val() || 0;
        const vacio = t => `<div class="rg-vacio"><i class="bi bi-inbox"></i>${esc(t)}</div>`;
        const tel = t => t ? esc(t) : '<span class="grey-text">—</span>';
        const mesTxt = m => MESES[parseInt(m.slice(5, 7), 10) - 1] + ' de ' + m.slice(0, 4);

        const mDoc = M.Modal.init(document.getElementById('docModal'), {
            dismissible: true,
            onCloseEnd: () => $('#docMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', e => {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-reporte') mDoc.close();
        });
        M.Tabs.init(document.getElementById('rgTabs'), {
            onShow: el => {
                $('.rg-panel').hide();
                $(el).show();
                tab = {
                    tabEsperado: 'esperado',
                    tabAtrasados: 'atrasados',
                    tabPuntuales: 'puntuales',
                    tabLotes: 'lotes'
                } [el.id];
                cargarTab(tab, false);
            }
        });

        function tira(r) {
            $('#rgTira').html(`
                <div class="azul"><small>Espero cobrar en ${esc(mesTxt(r.mes))}</small><b>${money(r.Esperado)}</b><span>Ya cobrado ${money(r.Cobrado)}</span></div>
                <div class="naranja"><small>Falta por cobrar este mes</small><b>${money(r.Falta)}</b></div>
                <div class="rojo"><small>Total atrasado hoy</small><b>${money(r.Atrasado)}</b><span>${r.ClientesAtrasados} clientes · ${r.CuotasAtrasadas} cuotas vencidas</span></div>`);
        }

        function cargarResumen() {
            $.getJSON(API, {
                action: 'resumen',
                proyecto: proyecto()
            }, r => {
                if (r.success) tira(r.data);
            });
        }

        function cargarEsperado() {
            const mes = $('#eMes').val();
            if (!mes) return toast('Elija el mes.');
            $.getJSON(API, {
                action: 'esperado',
                mes: mes,
                proyecto: proyecto()
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                datosEsperado = r;
                grupoSel = '';
                pintarEsperado();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function pintarEsperado() {
            const r = datosEsperado;
            const t = r.total;
            const tarjetas = r.grupos.map(g => {
                const pct = g.Esperado > 0 ? Math.min(100, Math.round(g.Cobrado * 100 / g.Esperado)) : 0;
                return `<div class="rg-g ${grupoSel === g.Grupo ? 'activo' : ''}" data-g="${g.Grupo}">
                    <h6>${esc(g.Nombre)}</h6>
                    <div class="monto">${money(g.Esperado)}</div>
                    <div class="rg-barra"><i style="width:${pct}%"></i></div>
                    <div class="linea"><span>Cobrado ${money(g.Cobrado)}</span><span>${pct}%</span></div>
                    <div class="linea"><span>Falta</span><b>${money(g.Falta)}</b></div>
                    <div class="linea"><span>${g.Clientes} clientes</span><span>${g.Cuotas} cuotas</span></div>
                </div>`;
            }).join('');
            const estado = {
                PAGADA: '<span class="rg-chip verde">Pagada</span>',
                ATRASADA: '<span class="rg-chip rojo">Atrasada</span>',
                PARCIAL: '<span class="rg-chip naranja">Pago parcial</span>',
                PENDIENTE: '<span class="rg-chip gris">Por cobrar</span>'
            };
            const filas = r.detalle.filter(x => !grupoSel || x.Grupo === grupoSel);
            const grupoNom = {
                '15': 'Día 15',
                '30': 'Día 30',
                OTRO: 'Otro día'
            };
            let tabla;
            if (!filas.length) tabla = vacio('No hay cuotas que venzan en este mes.');
            else tabla = `<div class="rg-tabla"><table class="table table-bordered table-hover table-sm"><thead><tr>
                <th>Fecha de pago</th><th>Cliente</th><th>Teléfono</th><th>Lote</th><th>Cuota</th><th>Vence</th><th class="num">Esperado</th><th class="num">Pagado</th><th class="num">Falta</th><th>Estado</th></tr></thead><tbody>` +
                filas.map(x => `<tr><td>${grupoNom[x.Grupo]}${x.Grupo === 'OTRO' ? ' (' + x.DiaPago + ')' : ''}</td><td>${esc(x.Cliente)}</td><td>${tel(x.Telefono)}</td><td>${esc(x.Lote)}</td><td>${esc(x.Cuota)}</td><td>${fecha(x.Vence)}</td>
                <td class="num">${money(x.Programado)}</td><td class="num">${money(x.Pagado)}</td><td class="num"><b>${money(x.Falta)}</b></td><td>${estado[x.Estado]}</td></tr>`).join('') + '</tbody></table></div>';
            $('#eResultado').html(`<div class="rg-tira">
                <div class="azul"><small>Total esperado en ${esc(mesTxt(r.mes))}</small><b>${money(t.Esperado)}</b><span>${t.Clientes} clientes · ${t.Cuotas} cuotas</span></div>
                <div class="verde"><small>Ya cobrado</small><b>${money(t.Cobrado)}</b></div>
                <div class="naranja"><small>Falta por cobrar</small><b>${money(t.Falta)}</b></div></div>
                <div class="rg-grupos">${tarjetas}</div>${grupoSel ? '<p><a href="#" id="quitarGrupo">Ver todos los clientes</a></p>' : ''}${tabla}`);
        }

        function cargarAtrasados() {
            const inc = $('#aIncluir').prop('checked') ? 1 : 0;
            $.getJSON(API, {
                action: 'atrasados',
                proyecto: proyecto(),
                incluir: inc
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                $('#aFinMes').text(fecha(r.finMes));
                const s = r.resumen;
                let kp = `<div class="rg-tira">
                    <div class="rojo"><small>Total atrasado</small><b>${money(s.MontoVencido)}</b><span>${s.CuotasVencidas} cuotas vencidas</span></div>
                    <div class="naranja"><small>Clientes atrasados</small><b>${s.Clientes}</b></div>`;
                if (r.incluir) kp += `<div class="azul"><small>Vence este mes (aún sin atraso)</small><b>${money(s.MontoDelMes)}</b><span>${s.CuotasDelMes} cuotas</span></div>
                    <div class="rojo"><small>Total con la cuota del mes</small><b>${money(s.MontoTotal)}</b></div>`;
                kp += '</div>';
                const rangos = s.PorRango.map(x => `<tr><td>${esc(x.Rango)}</td><td class="num">${x.Cuotas}</td><td class="num">${money(x.Monto)}</td></tr>`).join('');
                const proy = s.PorProyecto.map(x => `<tr><td>${esc(x.Proyecto)}</td><td class="num">${x.Cuotas}</td><td class="num">${money(x.Monto)}</td></tr>`).join('');
                const res = `<div class="rg-grupos"><div><div class="rg-sec">Qué tan viejos son los atrasos</div><table class="table table-bordered table-sm"><thead><tr><th>Atraso</th><th class="num">Cuotas</th><th class="num">Monto</th></tr></thead><tbody>${rangos}</tbody></table></div>
                    <div><div class="rg-sec">Por proyecto</div><table class="table table-bordered table-sm"><thead><tr><th>Proyecto</th><th class="num">Cuotas</th><th class="num">Monto</th></tr></thead><tbody>${proy || '<tr><td colspan="3" class="grey-text">Sin atrasos</td></tr>'}</tbody></table></div></div>`;
                let tabla;
                if (!r.detalle.length) tabla = vacio('No hay clientes atrasados. ¡Todo al día!');
                else tabla = '<div class="rg-sec">Cliente por cliente</div><div class="rg-tabla"><table class="table table-bordered table-hover table-sm"><thead><tr><th>Cliente</th><th>Teléfono</th><th>Lote</th><th class="num">Cuotas que debe</th><th>Fechas de las cuotas</th><th class="num">Días de atraso</th><th class="num">Total</th></tr></thead><tbody>' +
                    r.detalle.map(x => `<tr><td>${esc(x.Cliente)}</td><td>${tel(x.Telefono)}</td><td>${esc(x.Lote)}</td><td class="num"><b>${x.NumCuotas}</b></td>
                    <td><div class="rg-fechas">${x.Cuotas.map(q => `<span class="rg-chip ${q.Vencida ? 'rojo' : 'azul'}" title="${esc(money(q.Monto))}">${fecha(q.Fecha)}${q.Vencida ? '' : ' · este mes'}</span>`).join('')}</div></td>
                    <td class="num">${x.DiasAtraso > 0 ? x.DiasAtraso : '—'}</td><td class="num"><b>${money(x.Total)}</b></td></tr>`).join('') + '</tbody></table></div>';
                $('#aResultado').html(kp + res + tabla);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function cargarPuntuales() {
            $.getJSON(API, {
                action: 'puntuales',
                proyecto: proyecto(),
                minimo: $('#pMinimo').val() || 3
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                const s = r.resumen;
                const kp = `<div class="rg-tira">
                    <div class="azul"><small>Clientes evaluados</small><b>${s.Clientes}</b></div>
                    <div class="verde"><small>Excelentes (95% o más)</small><b>${s.Excelente}</b></div>
                    <div class="verde"><small>Buenos (80% a 94%)</small><b>${s.Bueno}</b></div>
                    <div class="naranja"><small>Regulares (50% a 79%)</small><b>${s.Regular}</b></div>
                    <div class="rojo"><small>Deficientes (menos de 50%)</small><b>${s.Deficiente}</b></div></div>`;
                const color = {
                    Excelente: 'verde',
                    Bueno: 'verde',
                    Regular: 'naranja',
                    Deficiente: 'rojo'
                };
                let tabla;
                if (!r.detalle.length) tabla = vacio('Todavía no hay clientes con suficientes cuotas para evaluar.');
                else tabla = '<div class="rg-tabla"><table class="table table-bordered table-hover table-sm"><thead><tr><th class="num">#</th><th>Cliente</th><th>Teléfono</th><th class="num">Pagó a tiempo</th><th class="num">Pagó tarde</th><th class="num">Sin pagar</th><th class="num">% puntual</th><th class="num">Atraso promedio</th><th>Calificación</th></tr></thead><tbody>' +
                    r.detalle.map((x, i) => `<tr><td class="num">${i + 1}</td><td>${esc(x.Cliente)}</td><td>${tel(x.Telefono)}</td><td class="num">${x.ATiempo}</td><td class="num">${x.Tarde}</td><td class="num">${x.SinPagar}</td>
                    <td class="num"><b>${x.Porcentaje}%</b></td><td class="num">${x.Tarde > 0 ? x.PromDiasTarde + ' días' : '—'}</td><td><span class="rg-chip ${color[x.Calificacion]}">${x.Calificacion}</span></td></tr>`).join('') + '</tbody></table></div>';
                $('#pResultado').html(kp + tabla);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function cargarLotes() {
            $.getJSON(API, {
                action: 'lotes',
                proyecto: proyecto(),
                q: $('#lBuscar').val(),
                solo_varios: $('#lVarios').prop('checked') ? 1 : 0
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                datosLotes = r;
                const s = r.resumen;
                const kp = `<div class="rg-tira">
                    <div class="azul"><small>Clientes</small><b>${s.Clientes}</b><span>${s.Lotes} lotes o viviendas</span></div>
                    <div class="naranja"><small>Clientes con 2 o más lotes</small><b>${s.ConVarios}</b></div>
                    <div class="verde"><small>Total pagado</small><b>${money(s.Pagado)}</b></div>
                    <div class="rojo"><small>Saldo pendiente</small><b>${money(s.Saldo)}</b></div></div>`;
                let tabla;
                if (!r.detalle.length) tabla = vacio('No se encontraron clientes.');
                else tabla = '<div class="rg-tabla"><table class="table table-bordered table-sm" id="rgLotesTabla"><thead><tr><th>Cliente</th><th class="num">Lotes</th><th class="num">Precio total</th><th class="num">Ha pagado</th><th class="num">Debe</th><th class="num">% pagado</th></tr></thead><tbody>' +
                    r.detalle.map((c, i) => `<tr class="rg-ver" data-i="${i}"><td><i class="bi bi-chevron-right"></i> <b>${esc(c.Cliente)}</b> <span class="grey-text">${esc(c.Identificacion || '')}</span></td>
                    <td class="num">${c.NumLotes > 1 ? '<span class="rg-chip azul">' + c.NumLotes + ' lotes</span>' : '1'}</td><td class="num">${money(c.Precio)}</td><td class="num"><b>${money(c.Pagado)}</b></td><td class="num">${money(c.Saldo)}</td><td class="num">${c.Porcentaje}%</td></tr>`).join('') + '</tbody></table></div>';
                $('#lResultado').html(kp + tabla);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function cargarTab(t, forzar) {
            if (t === 'esperado' && (forzar || !datosEsperado)) cargarEsperado();
            if (t === 'atrasados' && (forzar || !$('#aResultado').children().length)) cargarAtrasados();
            if (t === 'puntuales' && (forzar || !$('#pResultado').children().length)) cargarPuntuales();
            if (t === 'lotes' && (forzar || !datosLotes)) cargarLotes();
        }

        function mover(delta) {
            const v = $('#eMes').val();
            if (!v) return;
            const d = new Date(parseInt(v.slice(0, 4), 10), parseInt(v.slice(5, 7), 10) - 1 + delta, 1);
            $('#eMes').val(d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'));
            cargarEsperado();
        }

        $('#btnEsperado').on('click', cargarEsperado);
        $('#btnMesAnt').on('click', () => mover(-1));
        $('#btnMesSig').on('click', () => mover(1));
        $('#btnAtrasados').on('click', cargarAtrasados);
        $('#aIncluir').on('change', cargarAtrasados);
        $('#btnPuntuales').on('click', cargarPuntuales);
        $('#pMinimo').on('change', cargarPuntuales);
        $('#btnLotes').on('click', cargarLotes);
        $('#lVarios').on('change', cargarLotes);
        let tB = null;
        $('#lBuscar').on('input', () => {
            clearTimeout(tB);
            tB = setTimeout(cargarLotes, 400);
        });
        $('#btnActualizar').on('click', () => {
            cargarResumen();
            cargarTab(tab, true);
        });
        $('#fProyecto').on('change', () => {
            datosEsperado = null;
            datosLotes = null;
            $('#aResultado, #pResultado').empty();
            cargarResumen();
            cargarTab(tab, true);
        });

        $('#eResultado').on('click', '.rg-g', function() {
            const g = String($(this).data('g'));
            grupoSel = grupoSel === g ? '' : g;
            pintarEsperado();
        });
        $('#eResultado').on('click', '#quitarGrupo', function(e) {
            e.preventDefault();
            grupoSel = '';
            pintarEsperado();
        });

        $('#lResultado').on('click', 'tr.rg-ver', function() {
            const i = $(this).data('i');
            const sig = $(this).next();
            if (sig.hasClass('rg-lotes')) {
                sig.remove();
                $(this).find('i.bi').attr('class', 'bi bi-chevron-right');
                return;
            }
            const c = datosLotes.detalle[i];
            const filas = c.Lotes.map(x => `<tr><td>${esc(x.Lote)} <span class="grey-text">· ${esc(x.Proyecto)} · ${esc(x.Contrato)}</span></td><td class="num">${money(x.Precio)}</td><td class="num"><b>${money(x.Pagado)}</b></td><td class="num">${money(x.Saldo)}</td><td class="num">${x.Porcentaje}%</td></tr>`).join('');
            $(this).after(`<tr class="rg-lotes"><td colspan="6" style="padding:0 0 0 28px;"><table class="table table-sm" style="margin:0;"><thead><tr><th>Lote</th><th class="num">Precio</th><th class="num">Pagado</th><th class="num">Debe</th><th class="num">%</th></tr></thead><tbody>${filas}</tbody></table></td></tr>`);
            $(this).find('i.bi').attr('class', 'bi bi-chevron-down');
        });

        $('.btn-imp').on('click', function() {
            const sec = $(this).data('sec');
            const p = {
                seccion: sec,
                proyecto: proyecto(),
                embed: 1
            };
            if (sec === 'esperado') p.mes = $('#eMes').val();
            if (sec === 'atrasados') p.incluir = $('#aIncluir').prop('checked') ? 1 : 0;
            if (sec === 'puntuales') p.minimo = $('#pMinimo').val() || 3;
            if (sec === 'lotes') {
                p.q = $('#lBuscar').val();
                p.solo_varios = $('#lVarios').prop('checked') ? 1 : 0;
            }
            $('#docMarco').attr('src', URL_DOC + '?' + $.param(p));
            mDoc.open();
        });

        $.getJSON(API, {
            action: 'inicio'
        }, r => {
            if (!r.success) return toast(r.error || 'No se pudo cargar');
            $('#rgEmpresa').text(r.empresa || '');
            $('#eMes').val(r.mes);
            $('#aFinMes').text(fecha(r.finMes));
            M.updateTextFields();
            $.getJSON(API, {
                action: 'filtros'
            }, f => {
                if (!f.success) return toast(f.error || 'No se pudieron cargar los filtros');
                $('#fProyecto').html('<option value="0">Todos los proyectos</option>' + f.data.proyectos.map(x => `<option value="${x.IdProyecto}">${esc(x.Nombre)}</option>`).join(''));
                M.FormSelect.init(document.querySelectorAll('#rgWrap select'));
                cargarResumen();
                cargarEsperado();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los filtros')));
        }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el reporte')));
    };
</script>