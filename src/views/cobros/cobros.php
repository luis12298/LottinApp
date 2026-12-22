<style>
    #cobWrap select {
        display: none !important;
    }

    .buscador {
        font-size: 1.25rem !important;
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

    .atraso-fila td {
        background: #fff5f5;
    }

    .cb-sub {
        font-size: 12px;
        color: #78909c;
    }

    .cb-sec {
        font-weight: 700;
        color: #37474f;
        margin: 14px 0 4px;
        border-bottom: 1px solid #eceff1;
        padding-bottom: 4px;
    }

    .cb-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 8px 0;
    }

    .cb-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 140px;
    }

    .cb-kpis small {
        display: block;
        color: #78909c;
    }

    .cb-kpis b {
        font-size: 1.1rem;
    }

    .cb-kpis .rojo {
        background: #ffebee;
    }

    .cb-kpis .rojo b {
        color: #c62828;
    }

    .cb-kpis .verde {
        background: #e8f5e9;
    }

    .cb-datos {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 28px;
        margin-bottom: 6px;
    }

    .cb-datos div small {
        display: block;
        color: #78909c;
    }

    .cb-tabla {
        max-height: 300px;
        overflow: auto;
    }

    .cb-rapidos .btn-small {
        margin: 0 6px 6px 0;
    }

    .cb-err {
        background: #ffebee;
        color: #b71c1c;
        border-radius: 4px;
        padding: 8px 12px;
        margin: 8px 0;
        display: none;
    }

    .cb-venc td {
        background: #ffebee;
    }

    .cb-anulado td {
        color: #9e9e9e;
        text-decoration: line-through;
    }
</style>

<div class="row" id="cobWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="fa-solid fa-magnifying-glass-dollar me-2"></i>Cobros <small class="grey-text" id="lblEmpresa"></small></h3>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="col s12 m8">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" class="buscador" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">Identidad, nombre, teléfono o contrato · escriba #1 para filtrar por N.º de lote</label>
                        </div>
                    </div>
                    <div class="col s12 m4" style="padding-top:22px;">
                        <label><input type="checkbox" id="chkAtraso"><span>Solo con atraso</span></label>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Contrato</th>
                                <th>Cliente</th>
                                <th>Inmueble</th>
                                <th class="text-end">Saldo</th>
                                <th class="text-center">Cuotas</th>
                                <th>Próxima cuota</th>
                                <th>Atraso</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="grey-text" id="lblLimite" style="display:none;">Hay más resultados; escriba más datos para acotar la búsqueda.</div>
            </div>
        </div>

        <div class="card card-top-primary" id="cardCobro" style="display:none;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title" id="cobTitulo"></h3>
                <button type="button" class="btn-flat waves-effect" id="btnCerrarCard"><i class="bi bi-x-lg"></i> Cerrar</button>
            </div>
            <div class="card-content">
                <div class="cb-datos" id="cobDatos"></div>
                <div class="cb-kpis" id="cobKpis"></div>
                <div class="cb-sec">Cuotas del contrato</div>
                <div class="cb-tabla">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-primary">
                            <tr>
                                <th class="text-center">No.</th>
                                <th>Vence</th>
                                <th class="text-end">Capital</th>
                                <th class="text-end">Interés</th>
                                <th class="text-end">Mora</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Pendiente</th>
                                <th class="text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody id="cuoTabla"></tbody>
                    </table>
                </div>
                <div class="right-align" style="margin-top:10px;"><button type="button" class="btn green waves-effect waves-light" id="btnCobrarCard"><i class="bi bi-cash-coin"></i> Cobrar</button></div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/PagoController.php';
        let filas = [],
            consultaMostrada = null,
            tBuscar = null,
            peticion = 0;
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
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const i = M.FormSelect.getInstance(el);
            if (i) i.destroy();
            M.FormSelect.init(el);
        };
        const num = v => parseFloat(v) || 0;
        const dinero = n => 'L ' + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };
        const hoy = () => {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        };
        const nombreInm = i => (i.TipoInmueble === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') + (i.Bloque ? i.Bloque + '-' : '') + i.Inmueble;

        function irACobrar(id) {
            if (typeof irA === 'function') return irA('cobrar/' + id);
            window.location.href = 'cobrar/' + id;
        }

        function pintarBusqueda(msg) {
            const tbody = $('#dgvDatos tbody');
            $('#lblLimite').hide();
            if (!filas.length) {
                tbody.html(`<tr><td colspan="8" class="res-vacio"><i class="bi bi-search"></i>${esc(msg)}</td></tr>`);
                return;
            }
            tbody.html(filas.map(p => {
                const atr = p.CuotasAtrasadas > 0;
                const prox = p.Proxima ? `${p.Proxima.TipoCuota === 'PRIMA' ? 'Prima' : 'Cuota ' + p.Proxima.NoCuota} · ${fecha(p.Proxima.Fecha)}<br><b>${dinero(p.Proxima.Total)}</b>` : '—';
                const tel = p.Telefono ? `<br><small class="grey-text"><i class="bi bi-telephone"></i> ${esc(p.Telefono)}</small>` : '';
                return `<tr class="${atr ? 'atraso-fila' : ''}">
                    <td><b>${esc(p.NoContrato)}</b></td>
                    <td><b>${esc(p.Cliente)}</b><br><small class="grey-text">${esc(p.Identificacion)}</small>${tel}</td>
                    <td>${esc(nombreInm(p))}<br><small class="grey-text">${esc(p.Proyecto)} · ${esc(p.Etapa)}</small></td>
                    <td class="text-end"><b>${dinero(p.Saldo)}</b></td>
                    <td class="text-center">${p.CuotasPagadas}/${p.NumCuotas}</td>
                    <td>${prox}</td>
                    <td>${atr ? `<b class="red-text text-darken-2">${dinero(p.Vencido)}</b><br><small class="red-text">${p.CuotasAtrasadas} cuota(s) · ${p.DiasAtraso} día(s)</small>` : '<span class="green-text text-darken-2">Al día</span>'}</td>
                    <td class="text-center nowrap"><button class="btn-small blue waves-effect waves-light btn-ver" data-id="${p.IdContrato}" title="Ver contrato"><i class="bi bi-eye"></i> Ver</button> <button class="btn-small green waves-effect waves-light btn-abrir" data-id="${p.IdContrato}"><i class="bi bi-cash-coin"></i> Cobrar</button></td></tr>`;
            }).join(''));
        }

        function buscar() {
            const q = $('#txtBuscar').val().trim();
            if (q === '#') {
                filas = [];
                consultaMostrada = null;
                pintarBusqueda('Escriba el número del lote después de #.');
                return;
            }
            const atr = $('#chkAtraso').is(':checked') ? 1 : 0;
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'buscar',
                q: q,
                atraso: atr
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo buscar');
                filas = r.data;
                consultaMostrada = q + '|' + atr;
                pintarBusqueda(q ? 'No se encontraron contratos activos con ese dato.' : 'No hay contratos activos.');
                $('#lblLimite').toggle(!!r.truncado);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al buscar'));
            });
        }
        $('#txtBuscar').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(buscar, 300);
        });
        $('#txtBuscar').on('keydown', function(e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            clearTimeout(tBuscar);
            const actual = $('#txtBuscar').val().trim() + '|' + ($('#chkAtraso').is(':checked') ? 1 : 0);
            if (filas.length === 1 && consultaMostrada === actual) return irACobrar(filas[0].IdContrato);
            buscar();
        });
        $('#chkAtraso').on('change', buscar);
        $('#dgvDatos tbody').on('click', '.btn-ver', function() {
            abrirFicha($(this).data('id'));
        });
        $('#dgvDatos tbody').on('click', '.btn-abrir', function() {
            irACobrar($(this).data('id'));
        });
        const CHIP = {
            PENDIENTE: 'orange lighten-4',
            PARCIAL: 'blue lighten-4',
            PAGADA: 'green lighten-4',
            ANULADA: 'grey lighten-2'
        };
        let fichaActual = null;

        function abrirFicha(id) {
            $.getJSON(API, {
                action: 'ficha',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el contrato');
                fichaActual = r;
                pintarFicha(r);
                $('#cardCobro').show();
                $('html, body').animate({
                    scrollTop: $('#cardCobro').offset().top - 70
                }, 250);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el contrato')));
        }

        function pintarFicha(r) {
            const c = r.contrato,
                pl = r.plan;
            $('#cobTitulo').html(`<i class="bi bi-person-vcard me-2"></i>${esc(c.Cliente)} · ${esc(c.NoContrato)} <span class="chip chip-sm ${c.Estado === 'ACTIVO' ? 'green lighten-4' : 'grey lighten-2'}">${esc(c.Estado)}</span>`);
            $('#btnCobrarCard').toggle(c.Estado === 'ACTIVO');
            const d = (k, v) => `<div><small>${k}</small><b>${v || '—'}</b></div>`;
            $('#cobDatos').html(
                d('Identidad', esc(c.Identificacion)) + d('Teléfono', esc(c.Telefono)) + d('Dirección', esc(c.Direccion)) +
                d('Inmueble', esc(nombreInm(c))) + d('Proyecto / etapa', esc(c.Proyecto) + ' · ' + esc(c.Etapa)) +
                d('Modalidad', c.Modalidad === 'CONTADO' ? 'Contado' : (c.Modalidad === 'FINANCIADO_CON_INTERES' ? 'Financiado con interés' : 'Financiado sin interés')) +
                d('Precio', dinero(c.PrecioTotal)) + (c.Modalidad !== 'CONTADO' ? d('Cuota', dinero(c.ValorCuota) + ' × ' + c.NumCuotas) : ''));
            const prox = pl.proxima;
            $('#cobKpis').html(
                `<div class="${pl.deuda > 0 ? '' : 'verde'}"><small>Saldo total</small><b>${dinero(pl.deuda)}</b></div>` +
                `<div class="${pl.vencido > 0 ? 'rojo' : 'verde'}"><small>Vencido a hoy</small><b>${dinero(pl.vencido)}</b></div>` +
                `<div><small>Mora incluida</small><b>${dinero(pl.mora)}</b></div>` +
                `<div><small>Próxima</small><b>${prox ? (prox.TipoCuota === 'PRIMA' ? 'Prima' : 'Cuota ' + prox.NoCuota) + ' · ' + dinero(prox.Total) : '—'}</b>${prox ? '<small>Vence ' + fecha(prox.Fecha) + '</small>' : ''}</div>`);
            $('#cuoTabla').html(r.cuotas.map(q => {
                const pag = q.CapitalPagado + q.InteresPagado + q.MoraPagada;
                const pen = Math.max(0, q.CapitalProgramado + q.InteresProgramado + q.MoraGenerada - pag);
                const venc = q.Estado !== 'PAGADA' && q.Estado !== 'ANULADA' && q.FechaVencimiento < r.hoy;
                return `<tr class="${venc ? 'cb-venc' : ''}"><td class="text-center">${q.TipoCuota === 'PRIMA' ? 'Prima' : q.NoCuota}</td><td>${fecha(q.FechaVencimiento)}</td>
                    <td class="text-end">${dinero(q.CapitalProgramado)}</td><td class="text-end">${dinero(q.InteresProgramado)}</td><td class="text-end">${q.MoraGenerada ? dinero(q.MoraGenerada) : ''}</td>
                    <td class="text-end">${dinero(pag)}</td><td class="text-end">${q.Estado === 'ANULADA' ? '—' : dinero(pen)}</td>
                    <td class="text-center"><span class="chip chip-sm ${CHIP[q.Estado] || ''}">${esc(q.Estado.charAt(0) + q.Estado.slice(1).toLowerCase())}</span></td></tr>`;
            }).join(''));
        }

        $('#btnCerrarCard').on('click', () => {
            $('#cardCobro').hide();
            fichaActual = null;
            $('#txtBuscar').trigger('focus');
        });
        $('#btnCobrarCard').on('click', () => {
            if (fichaActual) irACobrar(fichaActual.contrato.IdContrato);
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            buscar();
            $('#txtBuscar').trigger('focus');
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>