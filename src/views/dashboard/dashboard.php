<style>
    #dashWrap select {
        display: none !important;
    }

    .dash-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }

    .dash-top h4 {
        margin: 0;
    }

    .dash-top .fecha {
        color: #78909c;
        display: inline-block;
    }

    .dash-top .fecha::first-letter {
        text-transform: uppercase;
    }

    #kpisFin {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -.75rem 14px;
    }

    #kpisFin.oculto {
        display: none;
    }

    #kpisFin>div {
        flex: 1 1 190px;
        padding: 0 .75rem;
    }

    .alerta-d {
        border-left: 4px solid #ef6c00;
        background: #fff3e0;
        border-radius: 4px;
        padding: 8px 14px;
        margin-bottom: 8px;
    }

    .alerta-d.rojo {
        border-color: #c62828;
        background: #ffebee;
    }

    .kpi {
        background: #fff;
        border-radius: 8px;
        padding: 14px 16px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, .12);
        border-top: 4px solid #90a4ae;
        height: 100%;
        margin-bottom: 12px;
    }

    .kpi small.t {
        display: block;
        color: #78909c;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: .4px;
    }

    .kpi .v {
        display: block;
        font-size: 1.7rem;
        font-weight: 600;
        line-height: 1.25;
    }

    .kpi .s {
        color: #78909c;
        font-size: 12px;
    }

    .kpi.verde {
        border-top-color: #43a047;
    }

    .kpi.verde .v {
        color: #2e7d32;
    }

    .kpi.rojo {
        border-top-color: #e53935;
    }

    .kpi.rojo .v {
        color: #c62828;
    }

    .kpi.azul {
        border-top-color: #1e88e5;
    }

    .kpi.azul .v {
        color: #1565c0;
    }

    .kpi.mini .v {
        font-size: 1.25rem;
    }

    .progreso {
        height: 7px;
        border-radius: 4px;
        background: #e0e0e0;
        margin: 8px 0 3px;
        overflow: hidden;
    }

    .progreso div {
        height: 100%;
        background: #43a047;
    }

    .caja-d {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, .12);
        padding: 14px 16px;
        margin-bottom: 14px;
    }

    .caja-d h6 {
        margin: 0 0 8px;
        font-weight: 600;
    }

    .caja-d table td,
    .caja-d table th {
        padding: 5px 6px;
        font-size: 13px;
    }

    .leyenda {
        font-size: 12px;
        color: #546e7a;
        margin-top: 4px;
    }

    .leyenda i {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 2px;
        margin: 0 4px 0 12px;
    }

    .inv-barra {
        display: flex;
        height: 26px;
        border-radius: 5px;
        overflow: hidden;
        background: #eceff1;
        margin: 6px 0 10px;
    }

    .inv-barra div {
        height: 100%;
    }

    .inv-fila {
        display: flex;
        justify-content: space-between;
        font-size: 13px;
        padding: 3px 0;
        border-bottom: 1px dashed #eceff1;
    }

    .inv-fila i {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 2px;
        margin-right: 6px;
    }

    .vacio-d {
        text-align: center;
        color: #90a4ae;
        padding: 18px 0;
        font-size: 13px;
    }

    .sub-d {
        display: block;
        font-size: 11px;
        color: #90a4ae;
    }

    .anulado-d td {
        color: #9e9e9e;
        text-decoration: line-through;
    }
</style>

<div class="row" id="dashWrap">
    <div class="col s12">
        <div class="dash-top">
            <div>
                <h4 id="hSaludo">Resumen</h4>
                <span class="fecha" id="hFecha"></span>
            </div>
            <div class="d-flex align-items-center">
                <a href="#!" class="btn waves-effect waves-light" id="btnCobrarRapido" style="background:#fb8c00;margin-right:14px;display:none;"><i class="bi bi-cash-coin" style="margin-right:6px;"></i>Cobrar</a>
                <div class="input-field" style="margin:0 10px 0 0;min-width:230px;"><select id="selProyecto">
                        <option value="">Todos los proyectos</option>
                    </select></div>
                <button type="button" class="btn-flat waves-effect" id="btnRefrescar" title="Actualizar"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
        </div>

        <div id="alertas"></div>

        <div class="row" id="kpisCobro" style="margin-bottom:0;"></div>
        <div id="kpisFin" class="oculto"></div>

        <div class="row" style="margin-bottom:0;">
            <div class="col s12 l7">
                <div class="caja-d">
                    <h6>Cobros de los últimos 6 meses</h6>
                    <div id="chCobros"></div>
                    <div class="leyenda"><i style="background:#b0bec5"></i>Cuotas que vencían<i style="background:#43a047"></i>Recibos cobrados</div>
                </div>
            </div>
            <div class="col s12 l5">
                <div class="caja-d">
                    <h6>Inventario</h6>
                    <div id="inventario"></div>
                </div>
            </div>
        </div>

        <div class="row" id="filaFin" style="margin-bottom:0;display:none;">
            <div class="col s12 l7">
                <div class="caja-d">
                    <h6>Ingresos y gastos de los últimos 6 meses</h6>
                    <div id="chFin"></div>
                    <div class="leyenda"><i style="background:#43a047"></i>Ingresos<i style="background:#e53935"></i>Gastos</div>
                </div>
            </div>
            <div class="col s12 l5">
                <div class="caja-d">
                    <h6>Cajas y bancos</h6>
                    <div id="cajas"></div>
                </div>
            </div>
        </div>

        <div class="row" style="margin-bottom:0;">
            <div class="col s12 l7">
                <div class="caja-d">
                    <h6>Clientes con más atraso</h6>
                    <div id="topAtraso"></div>
                </div>
            </div>
            <div class="col s12 l5">
                <div class="caja-d">
                    <h6>Vencen en los próximos 7 días</h6>
                    <div id="proximos"></div>
                </div>
            </div>
        </div>

        <div class="row" style="margin-bottom:0;">
            <div class="col s12 l7">
                <div class="caja-d">
                    <h6 id="tUltimos">Últimos recibos</h6>
                    <div id="ultimos"></div>
                </div>
            </div>
            <div class="col s12 l5">
                <div class="caja-d">
                    <h6>Apartados por vencer</h6>
                    <div id="apartados"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/DashboardController.php';
        let rol = '';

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
        const dinero = n => 'L ' + Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const corto = n => {
            const a = Math.abs(n);
            if (a >= 1e6) return (n / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
            if (a >= 1e3) return (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
            return String(Math.round(n));
        };
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };
        const MES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        const etqMes = ym => MES[parseInt(ym.slice(5, 7), 10) - 1] + ' ' + ym.slice(2, 4);
        const METODOS = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const i = M.FormSelect.getInstance(el);
            if (i) i.destroy();
            M.FormSelect.init(el);
        };

        function kpi(clase, titulo, valor, sub, extra) {
            return `<div class="col s12 m6 l3"><div class="kpi ${clase}"><small class="t">${titulo}</small><span class="v">${valor}</span><span class="s">${sub || ''}</span>${extra || ''}</div></div>`;
        }

        function kpiMini(clase, titulo, valor, sub) {
            return `<div><div class="kpi mini ${clase}"><small class="t">${titulo}</small><span class="v">${valor}</span><span class="s">${sub || ''}</span></div></div>`;
        }

        function barras(el, etiquetas, series) {
            const W = 620,
                H = 250,
                L = 46,
                R = 8,
                T = 14,
                B = 30;
            const max = Math.max(1, ...series.flatMap(s => s.valores));
            const paso = Math.pow(10, Math.floor(Math.log10(max)));
            const tope = [1, 2, 2.5, 5, 10].map(m => m * paso).find(v => v >= max);
            const n = etiquetas.length;
            const gw = (W - L - R) / n;
            const bw = Math.min(34, (gw - 14) / series.length);
            let s = `<svg viewBox="0 0 ${W} ${H}" width="100%" role="img" style="display:block;">`;
            for (let k = 0; k <= 4; k++) {
                const y = T + (H - T - B) * (1 - k / 4);
                s += `<line x1="${L}" x2="${W - R}" y1="${y}" y2="${y}" stroke="#eceff1"/><text x="${L - 6}" y="${y + 4}" text-anchor="end" font-size="11" fill="#90a4ae">${corto(tope * k / 4)}</text>`;
            }
            etiquetas.forEach((lab, i) => {
                const x0 = L + gw * i + (gw - bw * series.length) / 2;
                series.forEach((sr, j) => {
                    const v = sr.valores[i];
                    const h = (H - T - B) * v / tope;
                    const x = x0 + bw * j;
                    s += `<rect x="${x}" y="${H - B - h}" width="${bw - 2}" height="${Math.max(h, v > 0 ? 1 : 0)}" fill="${sr.color}" rx="2"><title>${esc(sr.nombre)}: ${dinero(v)}</title></rect>`;
                    if (v > 0) s += `<text x="${x + (bw - 2) / 2}" y="${H - B - h - 4}" text-anchor="middle" font-size="10" fill="#546e7a">${corto(v)}</text>`;
                });
                s += `<text x="${L + gw * i + gw / 2}" y="${H - 10}" text-anchor="middle" font-size="11" fill="#78909c">${esc(lab)}</text>`;
            });
            el.html(s + '</svg>');
        }

        function tabla(cols, filas, vacio) {
            if (!filas.length) return `<div class="vacio-d">${vacio}</div>`;
            return `<table class="table table-sm"><thead><tr>${cols.map(c => `<th class="${c[1] || ''}">${c[0]}</th>`).join('')}</tr></thead><tbody>${filas.join('')}</tbody></table>`;
        }

        function pintar(d) {
            rol = d.rol;
            $('#btnCobrarRapido').toggle(rol !== 'CONSULTA');
            $('#alertas').html(d.alertas.map(a => `<div class="alerta-d ${a.nivel === 'rojo' ? 'rojo' : ''}"><i class="bi bi-exclamation-triangle"></i> ${esc(a.texto)}</div>`).join(''));
            const c = d.cobros;
            const pct = c.MesProgramado > 0 ? Math.min(100, Math.round(c.MesPagadoCuotas * 100 / c.MesProgramado)) : 0;
            $('#kpisCobro').html(
                kpi('verde', 'Cobrado hoy', dinero(c.HoyMonto), c.HoyN + ' recibo(s)') +
                kpi('verde', 'Cobrado en el mes', dinero(c.MesMonto), c.MesN + ' recibo(s)',
                    `<div class="progreso"><div style="width:${pct}%"></div></div><span class="s">Cuotas del mes: ${dinero(c.MesPagadoCuotas)} de ${dinero(c.MesProgramado)} (${pct}%)</span>`) +
                kpi('rojo', 'Atrasado', dinero(d.atrasados.Monto), d.atrasados.Clientes + ' cliente(s) · ' + d.atrasados.Cuotas + ' cuota(s)') +
                kpi('azul', 'Capital por cobrar', dinero(d.cartera.Capital), d.cartera.ContratosActivos + ' contratos activos'));

            const f = d.finanzasDatos;
            $('#kpisFin').toggleClass('oculto', !f);
            $('#filaFin').toggle(!!f);
            if (f) {
                $('#kpisFin').html(
                    kpiMini('verde', 'Ingresos del mes', dinero(f.IngresosMes)) +
                    kpiMini('rojo', 'Gastos del mes', dinero(f.GastosMes)) +
                    kpiMini(f.NetoMes >= 0 ? 'azul' : 'rojo', 'Resultado del mes', dinero(f.NetoMes), 'ingresos menos gastos') +
                    kpiMini('azul', 'En cajas y bancos', dinero(f.TotalLempiras), 'solo lempiras') +
                    kpiMini('', 'Cuentas por pagar', dinero(f.cxpDebe), f.cxpN + ' abierta(s)'));
                barras($('#chFin'), d.meses.map(etqMes), [{
                    nombre: 'Ingresos',
                    color: '#43a047',
                    valores: f.serieIngresos
                }, {
                    nombre: 'Gastos',
                    color: '#e53935',
                    valores: f.serieGastos
                }]);
                $('#cajas').html(tabla([
                    ['Caja o banco'],
                    ['Saldo', 'text-end']
                ], f.cajas.map(x => `<tr><td>${esc(x.Nombre)}<span class="sub-d">${x.Tipo === 'BANCO' ? 'Banco' : 'Caja'} · ${esc(x.Moneda)}</span></td><td class="text-end"><b>${dinero(x.Saldo)}</b></td></tr>`), 'No hay cajas ni bancos activos.'));
            }

            barras($('#chCobros'), d.meses.map(etqMes), [{
                nombre: 'Cuotas que vencían',
                color: '#b0bec5',
                valores: d.serieEsperado
            }, {
                nombre: 'Recibos cobrados',
                color: '#43a047',
                valores: d.serieCobros
            }]);

            const I = d.inventario;
            const defs = [
                ['DISPONIBLE', 'Disponibles', '#43a047'],
                ['RESERVADO', 'Reservados', '#fbc02d'],
                ['VENDIDO', 'Vendidos', '#1e88e5'],
                ['FINANCIADO', 'Financiados', '#5e35b1'],
                ['PAGADO', 'Pagados', '#00897b'],
                ['RETIRADO', 'Retirados', '#9e9e9e']
            ];
            const tot = defs.reduce((a, x) => a + I[x[0]], 0);
            $('#inventario').html(tot ? `<div><b style="font-size:1.5rem;">${tot}</b> <span class="grey-text">lotes y viviendas</span></div>
                <div class="inv-barra">${defs.map(x => I[x[0]] ? `<div style="width:${I[x[0]] * 100 / tot}%;background:${x[2]}" title="${x[1]}: ${I[x[0]]}"></div>` : '').join('')}</div>` +
                defs.map(x => `<div class="inv-fila"><span><i style="background:${x[2]}"></i>${x[1]}</span><b>${I[x[0]]}</b></div>`).join('') +
                `<div class="inv-fila"><span><i style="background:#fff;border:1px solid #bdbdbd"></i>Apartados vigentes</span><b>${d.apartadosVigentes}</b></div>` : '<div class="vacio-d">Aún no hay lotes ni viviendas registrados.</div>');

            $('#topAtraso').html(tabla([
                ['Cliente'],
                ['Lote'],
                ['Cuotas', 'text-center'],
                ['Desde hace', 'text-center'],
                ['Atrasado', 'text-end']
            ], d.topAtraso.map(x => `<tr><td>${esc(x.Cliente)}<span class="sub-d">${esc(x.Contrato)}</span></td><td>${esc(x.Lote)}</td><td class="text-center">${x.Cuotas}</td><td class="text-center">${x.Dias} ${x.Dias === 1 ? 'día' : 'días'}</td><td class="text-end red-text text-darken-2"><b>${dinero(x.Monto)}</b></td></tr>`), '<i class="bi bi-emoji-smile"></i> Nadie con cuotas atrasadas.'));

            $('#proximos').html(tabla([
                ['Vence'],
                ['Cliente'],
                ['Monto', 'text-end']
            ], d.proximos.map(x => `<tr><td class="nowrap">${fecha(x.Vence)}<span class="sub-d">cuota ${esc(x.Cuota)}</span></td><td>${esc(x.Cliente)}<span class="sub-d">${esc(x.Lote)}</span></td><td class="text-end">${dinero(x.Monto)}</td></tr>`), 'No hay cuotas por vencer esta semana.'));

            $('#tUltimos').text(rol === 'CAJERO' ? 'Mis últimos recibos' : 'Últimos recibos');
            $('#ultimos').html(tabla([
                ['Recibo'],
                ['Cliente'],
                ['Método'],
                ['Monto', 'text-end']
            ], d.ultimosRecibos.map(x => `<tr class="${x.Estado === 'ANULADO' ? 'anulado-d' : ''}"><td class="nowrap">${esc(x.Numero)}<span class="sub-d">${fecha(x.Fecha)}</span></td><td>${esc(x.Cliente)}<span class="sub-d">${esc(x.Lote)}</span></td><td>${esc(METODOS[x.Metodo] || x.Metodo)}</td><td class="text-end"><b>${dinero(x.Monto)}</b></td></tr>`), 'Aún no hay recibos.'));

            $('#apartados').html(tabla([
                ['Límite'],
                ['Cliente'],
                ['Monto', 'text-end']
            ], d.apartadosPorVencer.map(x => `<tr><td class="nowrap ${x.Vencido ? 'red-text text-darken-2' : ''}">${fecha(x.Limite)}<span class="sub-d">${x.Vencido ? 'vencido' : 'por vencer'}</span></td><td>${esc(x.Cliente)}<span class="sub-d">${esc(x.Lote)}</span></td><td class="text-end">${dinero(x.Monto)}</td></tr>`), 'No hay apartados por vencer.'));
        }

        function cargar() {
            $.getJSON(API, {
                action: 'resumen',
                proyecto: $('#selProyecto').val() || 0
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el resumen');
                pintar(r.data);
            }).fail(xhr => toast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al cargar el resumen'));
        }

        $('#selProyecto').on('change', cargar);
        $('#btnRefrescar').on('click', cargar);
        $('#btnCobrarRapido').on('click', function(e) {
            e.preventDefault();
            if (typeof irA === 'function') irA('cobros');
            else window.location.href = 'cobros';
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            const h = new Date().getHours();
            const saludo = h < 12 ? 'Buenos días' : (h < 19 ? 'Buenas tardes' : 'Buenas noches');
            $('#hSaludo').text(saludo + (r.nombre ? ', ' + r.nombre : ''));
            $('#hFecha').text(new Date().toLocaleDateString('es-HN', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            }) + (r.empresa ? ' · ' + r.empresa : ''));
            $('#selProyecto').html('<option value="">Todos los proyectos</option>' + r.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join(''));
            refrescarSelect('selProyecto');
            cargar();
            clearInterval(window.__dashTimer);
            window.__dashTimer = setInterval(function() {
                if (!document.getElementById('dashWrap')) return clearInterval(window.__dashTimer);
                cargar();
            }, 300000);
        }).fail(xhr => toast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al iniciar'));
    };
</script>