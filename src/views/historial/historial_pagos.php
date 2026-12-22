<style>
    #hpWrap select {
        display: none !important;
    }

    .hp-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .hp-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .hp-kpis small {
        display: block;
        color: #78909c;
    }

    .hp-kpis b {
        font-size: 1.15rem;
    }

    .hp-kpis .verde {
        background: #e8f5e9;
    }

    .hp-kpis .rojo {
        background: #ffebee;
    }

    .anulado-fila td {
        background: #fafafa;
        color: #9e9e9e;
    }

    .anulado-fila .monto {
        text-decoration: line-through;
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

    .hp-pag {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 8px;
    }
</style>

<div class="row" id="hpWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-clock-history me-2"></i>Historial de pagos <small class="grey-text" id="lblEmpresa"></small></h3>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m4">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Cliente, identidad, recibo, contrato, referencia o #lote</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="fDesde">
                        <label for="fDesde" class="active">Desde</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <input type="date" id="fHasta">
                        <label for="fHasta" class="active">Hasta</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <select id="fEstado">
                            <option value="">Todos</option>
                            <option value="EMITIDO">Vigentes</option>
                            <option value="ANULADO">Anulados</option>
                        </select>
                        <label>Estado</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <select id="fMetodo">
                            <option value="">Todos</option>
                        </select>
                        <label>Método</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fCaja">
                            <option value="">Todas</option>
                        </select>
                        <label>Caja / Banco</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fUsuario">
                            <option value="">Todos</option>
                        </select>
                        <label>Cobrado por</label>
                    </div>
                    <div class="input-field col s12 m3">
                        <select id="fVoucher">
                            <option value="">Todos</option>
                            <option value="SIN">Transferencias/depósitos sin voucher</option>
                        </select>
                        <label>Voucher</label>
                    </div>
                    <div class="col s12 m3" style="padding-top:14px;">
                        <button type="button" class="btn-flat waves-effect" id="btnLimpiar"><i class="bi bi-eraser"></i> Limpiar</button>
                        <button type="button" class="btn blue waves-effect waves-light" id="btnFiltrar"><i class="bi bi-funnel"></i> Filtrar</button>
                    </div>
                </div>

                <div class="hp-kpis" id="hpKpis"></div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Recibo</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Contrato</th>
                                <th>Método</th>
                                <th>Entró a</th>
                                <th class="text-end">Monto</th>
                                <th>Cobrado por</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="hp-pag">
                    <span class="grey-text" id="lblPag"></span>
                    <div>
                        <button type="button" class="btn-small btn-flat waves-effect" id="btnAnt"><i class="bi bi-chevron-left"></i> Anterior</button>
                        <button type="button" class="btn-small btn-flat waves-effect" id="btnSig">Siguiente <i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <div id="reciboModal" class="modal" style="width:96%;max-width:900px;height:92%;max-height:92%;">
            <div class="modal-content" style="padding:0;height:100%;overflow:hidden;">
                <iframe id="reciboMarco" title="Recibo" allow="clipboard-write; web-share" style="width:100%;height:100%;border:0;display:block;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/HistorialPagoController.php';
        const API_PAGO = '../../controllers/PagoController.php';
        const URL_RECIBO = '../../reports/recibo.php';
        const METODOS = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        let pagina = 1,
            paginas = 1,
            tBuscar = null,
            peticion = 0,
            inicio = {};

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
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#hpWrap select'));

        const modalRecibo = M.Modal.init(document.getElementById('reciboModal'), {
            onCloseEnd: () => $('#reciboMarco').attr('src', 'about:blank')
        });
        window.addEventListener('message', function(e) {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-recibo') modalRecibo.close();
        });

        function filtros() {
            return {
                action: 'listar',
                q: $('#fQ').val().trim(),
                desde: $('#fDesde').val(),
                hasta: $('#fHasta').val(),
                estado: $('#fEstado').val(),
                metodo: $('#fMetodo').val(),
                caja: $('#fCaja').val(),
                usuario: $('#fUsuario').val(),
                voucher: $('#fVoucher').val(),
                pagina: pagina
            };
        }

        function pintar(r) {
            const s = r.resumen;
            $('#hpKpis').html(
                `<div class="verde"><small>Total cobrado (vigentes)</small><b>${dinero(s.Total)}</b></div>` +
                `<div><small>Recibos vigentes</small><b>${s.Emitidos}</b></div>` +
                `<div class="${s.Anulados ? 'rojo' : ''}"><small>Anulados</small><b>${s.Anulados}${s.Anulados ? ' · ' + dinero(s.TotalAnulado) : ''}</b></div>` +
                s.PorMetodo.map(m => `<div><small>${esc(METODOS[m.Metodo] || m.Metodo)} (${m.N})</small><b>${dinero(m.Total)}</b></div>`).join(''));
            const tbody = $('#dgvDatos tbody');
            if (!r.data.length) {
                tbody.html('<tr><td colspan="9" class="res-vacio"><i class="bi bi-inbox"></i>No hay pagos con esos filtros.</td></tr>');
            } else {
                tbody.html(r.data.map(p => {
                    const an = p.Estado === 'ANULADO';
                    return `<tr class="${an ? 'anulado-fila' : ''}">
                        <td><b>${esc(p.Numero)}</b>${an ? '<br><span class="chip chip-sm red lighten-4">Anulado</span>' : ''}</td>
                        <td>${fecha(p.FechaPago)}</td>
                        <td>${esc(p.Cliente)}<br><small class="grey-text">${esc(p.Identificacion)}</small></td>
                        <td>${esc(p.NoContrato)}<br><small class="grey-text">${esc(p.Inmueble)}</small></td>
                        <td>${esc(METODOS[p.MetodoPago] || p.MetodoPago)}${p.Referencia ? '<br><small class="grey-text">' + esc(p.Referencia) + '</small>' : ''}</td>
                        <td>${esc(p.Caja || '—')}</td>
                        <td class="text-end"><b class="monto">${dinero(p.Monto)}</b></td>
                        <td>${esc(p.Cobrador || '—')}${an ? `<br><small class="red-text" title="${esc(p.MotivoAnulacion)}">Anuló: ${esc(p.Anulador || '—')} · ${fecha(p.FechaAnulacion)}<br>${esc(p.MotivoAnulacion)}</small>` : ''}</td>
                        <td class="text-center nowrap">
                            <button class="btn-small blue waves-effect waves-light btn-recibo" data-id="${p.IdRecibo}" title="Ver recibo"><i class="bi bi-receipt"></i></button>
                            ${p.TieneVoucher ? `<a class="btn-small grey darken-1 waves-effect waves-light" target="_blank" rel="noopener" href="${API_PAGO}?action=verVoucher&id=${p.IdRecibo}" title="Ver voucher"><i class="bi bi-paperclip"></i></a>` : ''}
                        </td></tr>`;
                }).join(''));
            }
            pagina = r.pagina;
            paginas = r.paginas;
            $('#lblPag').text(`${r.registros} pago(s) · página ${r.pagina} de ${r.paginas}`);
            $('#btnAnt').prop('disabled', pagina <= 1);
            $('#btnSig').prop('disabled', pagina >= paginas);
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, filtros(), function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar el historial');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar el historial'));
            });
        }

        function nuevaBusqueda() {
            pagina = 1;
            cargar();
        }
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(nuevaBusqueda, 300);
        });
        $('#fDesde, #fHasta, #fEstado, #fMetodo, #fCaja, #fUsuario, #fVoucher').on('change', nuevaBusqueda);
        $('#btnFiltrar').on('click', nuevaBusqueda);
        $('#btnLimpiar').on('click', () => {
            $('#fQ').val('');
            $('#fDesde').val(inicio.inicioMes);
            $('#fHasta').val(inicio.hoy);
            $('#fEstado, #fMetodo, #fCaja, #fUsuario, #fVoucher').val('');
            refrescarSelect();
            M.updateTextFields();
            nuevaBusqueda();
        });
        $('#btnAnt').on('click', () => {
            if (pagina > 1) {
                pagina--;
                cargar();
            }
        });
        $('#btnSig').on('click', () => {
            if (pagina < paginas) {
                pagina++;
                cargar();
            }
        });
        $('#dgvDatos tbody').on('click', '.btn-recibo', function() {
            $('#reciboMarco').attr('src', URL_RECIBO + '?id=' + $(this).data('id') + '&embed=1');
            modalRecibo.open();
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            inicio = r;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#fDesde').val(r.inicioMes);
            $('#fHasta').val(r.hoy);
            $.getJSON(API, {
                action: 'filtros'
            }, function(f) {
                if (f.success) {
                    $('#fMetodo').append(f.data.metodos.map(m => `<option value="${m}">${esc(METODOS[m] || m)}</option>`).join(''));
                    $('#fCaja').append(f.data.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}</option>`).join(''));
                    $('#fUsuario').append(f.data.usuarios.map(u => `<option value="${u.IdUsuario}">${esc(u.Nombre)}</option>`).join(''));
                }
                refrescarSelect();
                M.updateTextFields();
                cargar();
            });
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>