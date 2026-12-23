<style>
    #efWrap select {
        display: none !important;
    }

    .ef-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
    }

    .ef-tabs .btn {
        box-shadow: none;
    }

    .ef-tabs .btn.off {
        background: #eceff1 !important;
        color: #546e7a !important;
    }

    .ef-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .ef-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 170px;
    }

    .ef-kpis small {
        display: block;
        color: #78909c;
    }

    .ef-kpis b {
        font-size: 1.15rem;
    }

    .ef-kpis .verde {
        background: #e8f5e9;
    }

    .ef-kpis .rojo {
        background: #ffebee;
    }

    .ef-kpis .naranja {
        background: #fff3e0;
    }

    .ef-tabla {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
    }

    .ef-tabla td,
    .ef-tabla th {
        padding: 5px 10px;
        border-bottom: 1px solid #eceff1;
    }

    .ef-tabla th {
        background: #eceff1;
        text-align: left;
    }

    .ef-tabla .d {
        text-align: right;
        white-space: nowrap;
    }

    .ef-tabla .n1 td {
        font-weight: 700;
        background: #f5f7f9;
    }

    .ef-tabla .n2 td:first-child {
        padding-left: 24px;
        font-weight: 600;
    }

    .ef-tabla .n3 td:first-child,
    .ef-tabla .n4 td:first-child {
        padding-left: 44px;
    }

    .ef-tabla .tot td {
        font-weight: 700;
        background: #e3f2fd;
    }

    .ef-tabla .sub td:first-child {
        padding-left: 24px;
        color: #546e7a;
    }

    .res-vacio {
        text-align: center;
        color: #90a4ae;
        padding: 30px 0;
    }

    .ef-nota {
        color: #78909c;
        font-size: .85rem;
        margin-top: 4px;
    }
</style>

<div class="row" id="efWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-graph-up-arrow me-2"></i>Estados financieros</h3>
                <button type="button" class="btn blue-grey waves-effect waves-light" id="btnImprimir"><i class="bi bi-printer"></i> Imprimir</button>
            </div>
            <div class="card-content">
                <div class="ef-tabs">
                    <button type="button" class="btn blue waves-effect waves-light" id="tabRes">Estado de resultados</button>
                    <button type="button" class="btn off waves-effect waves-light" id="tabPos">Posición financiera</button>
                </div>

                <div id="panRes">
                    <div class="row filtros-row">
                        <div class="input-field col s6 m3"><input type="date" id="fDesde"><label class="active" for="fDesde">Desde</label></div>
                        <div class="input-field col s6 m3"><input type="date" id="fHasta"><label class="active" for="fHasta">Hasta</label></div>
                        <div class="input-field col s12 m4"><select id="fProyecto"></select><label>Proyecto</label></div>
                    </div>
                    <div class="ef-kpis" id="resKpis"></div>
                    <div id="resCuerpo"></div>
                    <div class="ef-nota">Los valores salen de los ingresos y gastos registrados (cobros, comisiones, pagos a proveedores y movimientos manuales) en el periodo, sin contar los anulados.</div>
                </div>

                <div id="panPos" style="display:none;">
                    <div class="ef-kpis" id="posKpis"></div>
                    <div id="posCuerpo"></div>
                    <div class="ef-nota">Cifras a la fecha de hoy. Las cuentas en dólares se muestran aparte y no se suman a la posición neta en lempiras.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/EstadoFinancieroController.php';
        let cfg = {},
            res = null,
            pos = null,
            tab = 'res',
            p1 = 0,
            p2 = 0;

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
        const num = v => parseFloat(v) || 0;
        const dinero = (n, mon) => (mon === 'USD' ? 'US$ ' : 'L ') + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };

        M.FormSelect.init(document.querySelectorAll('#efWrap select'));

        function filasCuentas(l) {
            return l.map(c => `<tr class="n${Math.min(c.Nivel, 4)}"><td>${esc(c.Codigo)} · ${esc(c.Nombre)}</td><td class="d">${dinero(c.Total)}</td></tr>`).join('');
        }

        function htmlRes(r) {
            return `<table class="ef-tabla"><thead><tr><th>Ingresos</th><th class="d">Monto</th></tr></thead><tbody>${r.ingresos.length ? filasCuentas(r.ingresos) : '<tr><td colspan="2" class="grey-text">Sin ingresos en el periodo.</td></tr>'}<tr class="tot"><td>Total ingresos</td><td class="d">${dinero(r.totalIngresos)}</td></tr></tbody></table>` +
                `<table class="ef-tabla"><thead><tr><th>Gastos</th><th class="d">Monto</th></tr></thead><tbody>${r.gastos.length ? filasCuentas(r.gastos) : '<tr><td colspan="2" class="grey-text">Sin gastos en el periodo.</td></tr>'}<tr class="tot"><td>Total gastos</td><td class="d">${dinero(r.totalGastos)}</td></tr></tbody></table>` +
                `<table class="ef-tabla"><tbody><tr class="tot"><td>${r.utilidad >= 0 ? 'Utilidad del periodo' : 'Pérdida del periodo'}</td><td class="d">${dinero(r.utilidad)}</td></tr></tbody></table>`;
        }

        function pintarRes(r) {
            res = r;
            $('#resKpis').html(
                `<div class="verde"><small>Ingresos</small><b>${dinero(r.totalIngresos)}</b></div>` +
                `<div class="naranja"><small>Gastos</small><b>${dinero(r.totalGastos)}</b></div>` +
                `<div class="${r.utilidad >= 0 ? 'verde' : 'rojo'}"><small>${r.utilidad >= 0 ? 'Utilidad' : 'Pérdida'}</small><b>${dinero(r.utilidad)}</b></div>` +
                `<div><small>Margen</small><b>${r.margen === null ? '—' : r.margen + ' %'}</b></div>`);
            $('#resCuerpo').html(htmlRes(r));
        }

        function cargarRes() {
            const n = ++p1;
            $.getJSON(API, {
                action: 'resultados',
                desde: $('#fDesde').val(),
                hasta: $('#fHasta').val(),
                proyecto: $('#fProyecto').val() || 0
            }, r => {
                if (n === p1) pintarRes(r);
            }).fail(xhr => toast(errorDe(xhr, 'No se pudo calcular el estado de resultados')));
        }
        $('#fDesde, #fHasta, #fProyecto').on('change', cargarRes);

        function htmlPos(r) {
            const cajas = r.cajas.map(c => `<tr class="sub"><td>${esc(c.Nombre)} <span class="grey-text">(${c.Tipo === 'BANCO' ? 'banco' : 'caja'}${c.Moneda === 'USD' ? ', USD' : ''})</span></td><td class="d">${dinero(c.Saldo, c.Moneda)}</td></tr>`).join('');
            const x = r.porCobrar;
            return `<table class="ef-tabla"><thead><tr><th>Lo que la empresa tiene</th><th class="d">Monto</th></tr></thead><tbody>
                <tr class="n1"><td>Disponible en cajas y bancos (lempiras)</td><td class="d">${dinero(r.disponible)}</td></tr>${cajas || '<tr><td colspan="2" class="grey-text">Sin cajas ni bancos.</td></tr>'}
                ${r.disponibleUsd ? `<tr class="sub"><td>Total en dólares (aparte)</td><td class="d">${dinero(r.disponibleUsd, 'USD')}</td></tr>` : ''}
                <tr class="n1"><td>Por cobrar a clientes (capital de cuotas pendientes, ${x.contratos} contratos)</td><td class="d">${dinero(x.capital)}</td></tr>
                <tr class="sub"><td>De ese capital, ya vencido</td><td class="d">${dinero(x.vencido)}</td></tr>
                <tr class="sub"><td>Intereses programados pendientes (informativo)</td><td class="d">${dinero(x.interes)}</td></tr>
                <tr class="tot"><td>Total disponible + por cobrar</td><td class="d">${dinero(r.disponible + x.capital)}</td></tr></tbody></table>
                <table class="ef-tabla"><thead><tr><th>Lo que la empresa debe</th><th class="d">Monto</th></tr></thead><tbody>
                <tr class="n2"><td>Proveedores (cuentas por pagar abiertas)</td><td class="d">${dinero(r.proveedores)}</td></tr>
                ${r.proveedoresSinMonto ? `<tr class="sub"><td>Hay ${r.proveedoresSinMonto} cuenta(s) por pagar sin monto definido, no incluidas</td><td class="d"></td></tr>` : ''}
                <tr class="n2"><td>Comisiones pendientes a vendedores</td><td class="d">${dinero(r.comisiones)}</td></tr>
                <tr class="n2"><td>Préstamos de acreedores</td><td class="d">${dinero(r.acreedores)}</td></tr>
                <tr class="tot"><td>Total obligaciones</td><td class="d">${dinero(r.obligaciones)}</td></tr></tbody></table>
                <table class="ef-tabla"><tbody><tr class="tot"><td>Posición neta (disponible + por cobrar − obligaciones)</td><td class="d">${dinero(r.posicionNeta)}</td></tr></tbody></table>`;
        }

        function cargarPos() {
            const n = ++p2;
            $.getJSON(API, {
                action: 'posicion'
            }, r => {
                if (n !== p2) return;
                pos = r;
                $('#posKpis').html(
                    `<div class="verde"><small>Disponible (L)</small><b>${dinero(r.disponible)}</b></div>` +
                    `<div><small>Por cobrar a clientes</small><b>${dinero(r.porCobrar.capital)}</b></div>` +
                    `<div class="naranja"><small>Obligaciones</small><b>${dinero(r.obligaciones)}</b></div>` +
                    `<div class="${r.posicionNeta >= 0 ? 'verde' : 'rojo'}"><small>Posición neta</small><b>${dinero(r.posicionNeta)}</b></div>`);
                $('#posCuerpo').html(htmlPos(r));
            }).fail(xhr => toast(errorDe(xhr, 'No se pudo calcular la posición financiera')));
        }

        function mostrar(t) {
            tab = t;
            $('#panRes').toggle(t === 'res');
            $('#panPos').toggle(t === 'pos');
            $('#tabRes').toggleClass('off', t !== 'res').toggleClass('blue', t === 'res');
            $('#tabPos').toggleClass('off', t !== 'pos').toggleClass('blue', t === 'pos');
            if (t === 'pos') cargarPos();
        }
        $('#tabRes').on('click', () => mostrar('res'));
        $('#tabPos').on('click', () => mostrar('pos'));

        $('#btnImprimir').on('click', function() {
            const data = tab === 'res' ? res : pos;
            if (!data) return toast('Todavía no hay datos para imprimir.');
            const w = window.open('', '_blank');
            if (!w) return toast('Permita las ventanas emergentes para imprimir.');
            const titulo = tab === 'res' ? 'Estado de resultados' : 'Posición financiera';
            const sub = tab === 'res' ? `Del ${fecha(res.desde)} al ${fecha(res.hasta)}${$('#fProyecto').val() ? ' · Proyecto: ' + esc($('#fProyecto option:selected').text()) : ' · Todos los proyectos'}` : `Al ${fecha(pos.hoy)}`;
            w.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>${titulo}</title><style>body{font-family:Arial,sans-serif;font-size:13px;margin:24px auto;max-width:760px;color:#222}h2{margin:0}.s{color:#666;margin-bottom:14px}table{width:100%;border-collapse:collapse;margin-bottom:14px}td,th{padding:4px 8px;border-bottom:1px solid #ddd;text-align:left}th{background:#eee}.d{text-align:right;white-space:nowrap}.n1 td,.tot td{font-weight:bold}.tot td{background:#f0f0f0}.n2 td:first-child{padding-left:22px}.n3 td:first-child,.n4 td:first-child{padding-left:40px}.sub td:first-child{padding-left:22px;color:#555}</style></head><body><h2>${esc(cfg.empresa || '')}</h2><div class="s"><b>${titulo}</b> · ${sub}</div>${tab === 'res' ? htmlRes(res) : htmlPos(pos)}</body></html>`);
            w.document.close();
            w.focus();
            setTimeout(() => w.print(), 300);
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            cfg = r;
            $('#fProyecto').html('<option value="">Todos los proyectos</option>' + r.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join(''));
            M.FormSelect.init(document.getElementById('fProyecto'));
            const d = new Date(r.hoy + 'T00:00:00');
            $('#fDesde').val(r.hoy.slice(0, 8) + '01');
            $('#fHasta').val(r.hoy);
            M.updateTextFields();
            cargarRes();
        }).fail(xhr => toast(errorDe(xhr, 'No se pudo cargar el módulo (' + xhr.status + '). Verifique que controllers/EstadoFinancieroController.php y models/EstadoFinancieroModel.php estén subidos.')));
    };
</script>