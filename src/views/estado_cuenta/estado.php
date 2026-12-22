<style>
    #ecWrap select {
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

    .ec-sec {
        font-weight: 700;
        color: #37474f;
        margin: 14px 0 4px;
        border-bottom: 1px solid #eceff1;
        padding-bottom: 4px;
    }

    .ec-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 8px 0;
    }

    .ec-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 140px;
    }

    .ec-kpis small {
        display: block;
        color: #78909c;
    }

    .ec-kpis b {
        font-size: 1.1rem;
    }

    .ec-kpis .rojo {
        background: #ffebee;
    }

    .ec-kpis .rojo b {
        color: #c62828;
    }

    .ec-kpis .verde {
        background: #e8f5e9;
    }

    .ec-datos {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 28px;
        margin-bottom: 6px;
    }

    .ec-datos small {
        display: block;
        color: #78909c;
    }

    .ec-barra {
        background: #eceff1;
        border-radius: 8px;
        height: 8px;
        overflow: hidden;
        min-width: 90px;
    }

    .ec-barra i {
        display: block;
        height: 100%;
        background: #2e7d32;
    }

    .ec-tabla {
        max-height: 320px;
        overflow: auto;
    }
</style>

<div class="row" id="ecWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-file-earmark-text me-2"></i>Estado de cuenta <small class="grey-text" id="lblEmpresa"></small></h3>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="col s12">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" class="buscador" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">Identidad, nombre, teléfono o contrato · escriba #1 para filtrar por N.º de lote</label>
                        </div>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Cliente</th>
                                <th>Inmuebles</th>
                                <th class="text-end">Saldo</th>
                                <th>Vencido</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="grey-text" id="lblLimite" style="display:none;">Hay más resultados; escriba más datos para acotar la búsqueda.</div>
            </div>
        </div>

        <div class="card card-top-primary" id="cardCli" style="display:none;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title" id="cliTitulo"></h3>
                <div>
                    <button type="button" class="btn blue waves-effect waves-light" id="btnEstadoTodo"><i class="bi bi-file-earmark-text"></i> Estado de cuenta</button>
                    <button type="button" class="btn-flat waves-effect" id="btnCerrarCard"><i class="bi bi-x-lg"></i> Cerrar</button>
                </div>
            </div>
            <div class="card-content">
                <div class="ec-datos" id="cliDatos"></div>
                <div class="ec-kpis" id="cliKpis"></div>
                <div class="ec-sec">Contratos</div>
                <div class="ec-tabla">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-primary">
                            <tr>
                                <th>Contrato</th>
                                <th>Inmueble</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Saldo</th>
                                <th>Avance</th>
                                <th>Próxima</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="ctoTabla"></tbody>
                    </table>
                </div>
                <div class="ec-sec">Últimos pagos</div>
                <div class="ec-tabla">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-primary">
                            <tr>
                                <th>Recibo</th>
                                <th>Fecha</th>
                                <th>Contrato</th>
                                <th>Método</th>
                                <th class="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody id="pagTabla"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="repModal" class="modal" style="width:96%;max-width:940px;height:92%;max-height:92%;">
            <div class="modal-content" style="padding:0;height:100%;overflow:hidden;">
                <iframe id="repMarco" title="Estado de cuenta" allow="clipboard-write; web-share" style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/EstadoCuentaController.php';
        const URL_REP = '../../reportes/estado_cuenta.php';
        const METODOS = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        let filas = [],
            tBuscar = null,
            peticion = 0,
            clienteActual = 0;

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
        const num = v => parseFloat(v) || 0;
        const dinero = n => 'L ' + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };

        const modalRep = M.Modal.init(document.getElementById('repModal'), {
            onCloseEnd: () => $('#repMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', function(e) {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-reporte') modalRep.close();
        });

        function abrirReporte(cliente, contrato) {
            $('#repMarco').attr('src', URL_REP + '?cliente=' + cliente + (contrato ? '&contrato=' + contrato : '') + '&embed=1');
            modalRep.open();
        }

        function pintarBusqueda(msg) {
            const tbody = $('#dgvDatos tbody');
            $('#lblLimite').hide();
            if (!filas.length) {
                tbody.html(`<tr><td colspan="5" class="res-vacio"><i class="bi bi-search"></i>${esc(msg)}</td></tr>`);
                return;
            }
            tbody.html(filas.map(p => {
                const atr = p.Vencido > 0;
                return `<tr class="${atr ? 'atraso-fila' : ''}">
                    <td><b>${esc(p.Cliente)}</b><br><small class="grey-text">${esc(p.Identificacion)}${p.Telefono ? ' · ' + esc(p.Telefono) : ''}</small></td>
                    <td>${esc(p.Inmuebles)}<br><small class="grey-text">${p.Contratos} contrato(s), ${p.Activos} activo(s)</small></td>
                    <td class="text-end"><b>${dinero(p.Saldo)}</b></td>
                    <td>${atr ? `<b class="red-text text-darken-2">${dinero(p.Vencido)}</b><br><small class="red-text">${p.DiasAtraso} día(s)</small>` : '<span class="green-text text-darken-2">Al día</span>'}</td>
                    <td class="text-center nowrap"><button class="btn-small blue waves-effect waves-light btn-ver" data-id="${p.IdCliente}"><i class="bi bi-eye"></i> Ver</button>
                    <button class="btn-small green waves-effect waves-light btn-estado" data-id="${p.IdCliente}"><i class="bi bi-file-earmark-text"></i> Estado de cuenta</button></td></tr>`;
            }).join(''));
        }

        function buscar() {
            const q = $('#txtBuscar').val().trim();
            if (q === '#') {
                filas = [];
                pintarBusqueda('Escriba el número del lote después de #.');
                return;
            }
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'buscar',
                q: q
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo buscar');
                filas = r.data;
                pintarBusqueda(q ? 'No se encontraron clientes con contratos con ese dato.' : 'Todavía no hay clientes con contratos.');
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
            if (filas.length === 1) return abrirFicha(filas[0].IdCliente);
            buscar();
        });
        $('#dgvDatos tbody').on('click', '.btn-ver', function() {
            abrirFicha($(this).data('id'));
        });
        $('#dgvDatos tbody').on('click', '.btn-estado', function() {
            abrirReporte($(this).data('id'), 0);
        });
        $('#btnEstadoTodo').on('click', () => {
            if (clienteActual) abrirReporte(clienteActual, 0);
        });
        $('#cardCli').on('click', '.btn-estado-ct', function() {
            abrirReporte(clienteActual, $(this).data('id'));
        });
        $('#btnCerrarCard').on('click', () => {
            $('#cardCli').hide();
            clienteActual = 0;
            $('#txtBuscar').trigger('focus');
        });

        function abrirFicha(id) {
            $.getJSON(API, {
                action: 'detalle',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el cliente');
                clienteActual = id;
                pintarFicha(r.data);
                $('#cardCli').show();
                $('html, body').animate({
                    scrollTop: $('#cardCli').offset().top - 70
                }, 250);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el cliente')));
        }

        function pintarFicha(d) {
            const c = d.cliente,
                t = d.totales;
            $('#cliTitulo').html(`<i class="bi bi-person-vcard me-2"></i>${esc(c.Cliente)}`);
            const x = (k, v) => `<div><small>${k}</small><b>${v || '—'}</b></div>`;
            $('#cliDatos').html(x('Identidad', esc(c.Identificacion)) + x('Teléfono', esc(c.Telefono)) + x('Correo', esc(c.Correo)) + x('Dirección', esc(c.Direccion)));
            $('#cliKpis').html(
                `<div><small>Total contratado</small><b>${dinero(t.Precio)}</b></div>` +
                `<div class="verde"><small>Total pagado</small><b>${dinero(t.Pagado)}</b></div>` +
                `<div><small>Saldo pendiente</small><b>${dinero(t.Saldo)}</b></div>` +
                `<div class="${t.Vencido > 0 ? 'rojo' : 'verde'}"><small>Vencido</small><b>${t.Vencido > 0 ? dinero(t.Vencido) : 'Al día'}</b></div>`);
            $('#ctoTabla').html(d.contratos.map(k => {
                const px = k.Proxima;
                return `<tr><td><b>${esc(k.NoContrato)}</b></td><td>${esc(k.Inmueble)}<br><small class="grey-text">${esc(k.Proyecto)} · ${esc(k.Etapa)}</small></td>
                    <td class="text-end">${dinero(k.PrecioTotal)}</td><td class="text-end">${dinero(k.Pagado)}</td><td class="text-end"><b>${dinero(k.Saldo)}</b>${k.Vencido > 0 ? `<br><small class="red-text">vencido ${dinero(k.Vencido)}</small>` : ''}</td>
                    <td><div class="ec-barra"><i style="width:${k.Porcentaje}%"></i></div><small>${num(k.Porcentaje).toFixed(2)} % · ${k.CuotasPagadas}/${k.CuotasTotal}</small></td>
                    <td>${px ? (px.TipoCuota === 'PRIMA' ? 'Prima' : 'Cuota ' + px.NoCuota) + '<br><small>' + fecha(px.Fecha) + ' · ' + dinero(px.Total) + '</small>' : '—'}</td>
                    <td class="text-center"><span class="chip chip-sm ${k.Estado === 'ACTIVO' ? 'green lighten-4' : 'blue lighten-4'}">${k.Estado === 'ACTIVO' ? 'Activo' : 'Pagado'}</span></td>
                    <td class="text-center"><button class="btn-small green waves-effect waves-light btn-estado-ct" data-id="${k.IdContrato}" title="Estado de cuenta de este contrato"><i class="bi bi-file-earmark-text"></i></button></td></tr>`;
            }).join(''));
            const pagos = [];
            d.contratos.forEach(k => k.Recibos.forEach(r => pagos.push(Object.assign({
                NoContrato: k.NoContrato
            }, r))));
            pagos.sort((a, b) => (b.FechaPago + b.IdRecibo).localeCompare(a.FechaPago + a.IdRecibo));
            $('#pagTabla').html(pagos.length ? pagos.slice(0, 15).map(r => `<tr><td><b>${esc(r.Numero)}</b></td><td>${fecha(r.FechaPago)}</td><td>${esc(r.NoContrato)}</td>
                <td>${esc(METODOS[r.MetodoPago] || r.MetodoPago)}${r.Referencia ? '<br><small class="grey-text">' + esc(r.Referencia) + '</small>' : ''}</td><td class="text-end">${dinero(r.Monto)}</td></tr>`).join('') :
                '<tr><td colspan="5" class="res-vacio">Sin pagos registrados.</td></tr>');
        }

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            try {
                const previo = sessionStorage.getItem('estado_cuenta_buscar');
                if (previo) {
                    sessionStorage.removeItem('estado_cuenta_buscar');
                    $('#txtBuscar').val(previo);
                    M.updateTextFields();
                }
            } catch (e) {}
            buscar();
            $('#txtBuscar').trigger('focus');
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>