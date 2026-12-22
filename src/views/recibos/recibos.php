<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-receipt me-2"></i>Recibos
                </h3>
            </div><!-- /card-header -->

            <div class="card-content">

                <!-- Filtros -->
                <div class="row filtros-row">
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
                    <div class="col s6 m2">
                        <div class="input-field">
                            <select id="selMetodo">
                                <option value="" selected>Todos</option>
                                <option value="EFECTIVO">Efectivo</option>
                                <option value="TRANSFERENCIA">Transferencia</option>
                                <option value="DEPOSITO">Depósito</option>
                                <option value="TARJETA">Tarjeta</option>
                                <option value="CHEQUE">Cheque</option>
                            </select>
                            <label>Método</label>
                        </div>
                    </div>
                    <div class="col s6 m2">
                        <div class="input-field">
                            <select id="selEstado">
                                <option value="" selected>Todos</option>
                                <option value="VALIDO">Válidos</option>
                                <option value="ANULADO">Anulados</option>
                            </select>
                            <label>Estado</label>
                        </div>
                    </div>
                    <div class="col s12 m4">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtTexto" autocomplete="off">
                            <label for="txtTexto">Recibo, código o alumno...</label>
                        </div>
                    </div>
                </div>

                <!-- Resumen -->
                <div class="row mb-0">
                    <div class="col s4">
                        <div class="card-panel center-align" style="padding:10px;">
                            <div class="grey-text">Recibos válidos</div>
                            <h5 style="margin:2px 0;" id="kValidos">0</h5>
                        </div>
                    </div>
                    <div class="col s4">
                        <div class="card-panel center-align" style="padding:10px;">
                            <div class="grey-text">Total cobrado</div>
                            <h5 style="margin:2px 0;" class="green-text text-darken-2" id="kTotal">L 0.00</h5>
                        </div>
                    </div>
                    <div class="col s4">
                        <div class="card-panel center-align" style="padding:10px;">
                            <div class="grey-text">Anulados</div>
                            <h5 style="margin:2px 0;" class="red-text text-darken-2" id="kAnulados">0</h5>
                        </div>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Recibo</th>
                                <th>Fecha</th>
                                <th>Alumno</th>
                                <th>Grado</th>
                                <th>Método</th>
                                <th>Referencia</th>
                                <th>Cobró</th>
                                <th class="text-end">Monto</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="grey-text" id="lblLimite" style="display:none;">Se muestran los primeros 1000 recibos; acote las fechas para ver el resto.</div>

            </div><!-- /card-content -->
        </div><!-- /card -->
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ReciboController.php'; // listado
        const API_PAGO = '../../controllers/PagoController.php'; // reimprimir y anular
        // ---------- datos del colegio (encabezado de lo que se imprime; se editan en "Datos del colegio") ----------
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
        let timer = null;

        // ---------- utilidades ----------
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const money = n => parseFloat(n || 0).toFixed(2);
        const lempiras = n => 'L ' + parseFloat(n || 0).toLocaleString('es-HN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const toast = msg => M.toast({
            html: esc(msg),
            classes: 'toast-dark',
            displayLength: 3000
        });
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;
        const hoy = () => {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        };
        const primeroDeMes = () => hoy().slice(0, 8) + '01';

        // ---------- listado ----------
        $('#txtDesde, #txtHasta, #selMetodo, #selEstado').on('change', cargar);
        $('#txtTexto').on('input', function() {
            clearTimeout(timer);
            timer = setTimeout(cargar, 300);
        });

        function cargar() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'listar',
                    desde: $('#txtDesde').val(),
                    hasta: $('#txtHasta').val(),
                    metodo: $('#selMetodo').val(),
                    estado: $('#selEstado').val(),
                    texto: $('#txtTexto').val().trim()
                },
                dataType: 'json',
                success: function(data) {
                    if (!Array.isArray(data)) {
                        toast((data && data.error) || 'No se pudo cargar el listado de recibos');
                        return;
                    }
                    const validos = data.filter(p => parseInt(p.anulado) !== 1);
                    $('#kValidos').text(validos.length);
                    $('#kTotal').text(lempiras(validos.reduce((s, p) => s + parseFloat(p.monto_total), 0)));
                    $('#kAnulados').text(data.length - validos.length);
                    $('#lblLimite').toggle(data.length >= 1000);

                    const tbody = $('#dgvDatos tbody');
                    if (!data.length) {
                        tbody.html('<tr><td colspan="10" class="empty-row"><i class="bi bi-inbox"></i> No hay recibos con ese filtro.</td></tr>');
                        return;
                    }
                    tbody.html(data.map(p => {
                        const anul = parseInt(p.anulado) === 1;
                        return `
                        <tr style="${anul ? 'color:#999;' : ''}">
                            <td>${esc(p.numero_recibo)}</td>
                            <td>${esc(p.fecha_pago)}</td>
                            <td>${esc(p.codigo)} — ${esc(p.alumno)}</td>
                            <td>${esc(p.grado)} ${esc(p.anio)}</td>
                            <td>${esc(p.metodo)}</td>
                            <td>${esc(p.referencia || '')}</td>
                            <td>${esc(p.usuario)}</td>
                            <td class="text-end" style="${anul ? 'text-decoration:line-through;' : ''}">${money(p.monto_total)}</td>
                            <td class="text-center">${anul
                                ? `<span class="chip chip-sm grey lighten-2" title="${esc(p.observacion || '')}">ANULADO</span>`
                                : '<span class="chip chip-sm green lighten-4">VÁLIDO</span>'}</td>
                            <td class="text-center nowrap">
                                <button class="btn-small waves-effect waves-light btn-recibo" data-id="${p.id}" title="Reimprimir"><i class="bi bi-printer"></i></button>
                                ${anul ? '' : `<button class="btn-small red waves-effect waves-light btn-anular" data-id="${p.id}" data-recibo="${esc(p.numero_recibo)}" title="Anular recibo"><i class="bi bi-x-circle"></i></button>`}
                            </td>
                        </tr>`;
                    }).join(''));
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al cargar recibos'));
                }
            });
        }

        // ---------- anular ----------
        $('#dgvDatos tbody').on('click', '.btn-anular', function() {
            const motivo = prompt('Anular el recibo ' + $(this).data('recibo') + '.\nEscriba el motivo de la anulación:');
            if (motivo === null) return;
            $.ajax({
                url: API_PAGO,
                method: 'POST',
                data: {
                    action: 'anular',
                    id: $(this).data('id'),
                    motivo: motivo
                },
                dataType: 'json',
                success: function(r) {
                    if (r.success) {
                        toast('Recibo anulado. El saldo volvió a las cuotas.');
                        cargar();
                    } else {
                        toast(r.error || 'No se pudo anular el recibo');
                    }
                },
                error: function(xhr) {
                    toast(errorDe(xhr, 'Error al anular el recibo'));
                }
            });
        });

        // ---------- reimprimir ----------
        $('#dgvDatos tbody').on('click', '.btn-recibo', function() {
            imprimirRecibo($(this).data('id'));
        });

        // ---------- recibo ----------
        function imprimirRecibo(id) {
            $.getJSON(API_PAGO, {
                action: 'recibo',
                id: id
            }, function(r) {
                if (!r.success) {
                    toast(r.error || 'No se pudo cargar el recibo');
                    return;
                }
                const p = r.data;
                const filas = p.detalle.map(d => `<tr><td>${esc(d.descripcion)}</td><td style="text-align:right">L ${money(d.monto_aplicado)}</td></tr>`).join('');
                const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Recibo ${esc(p.numero_recibo)}</title>
                    <style>
                        body{font-family:Arial,sans-serif;font-size:13px;margin:24px;max-width:420px}
                        h2,h3,p{margin:2px 0;text-align:center} h3{font-size:14px} hr{margin:10px 0}
                        table{width:100%;border-collapse:collapse} td{padding:3px 0} .t td{border-top:1px solid #000;font-weight:bold}
                        .anulado{color:#c00;text-align:center;font-weight:bold;font-size:18px;margin:8px 0}
                        .firma{margin-top:38px;border-top:1px solid #000;text-align:center;padding-top:3px}
                    </style></head><body>
                    ${encabezado()}
                    <h3>RECIBO DE PAGO ${esc(p.numero_recibo)}</h3>
                    ${parseInt(p.anulado) ? '<div class="anulado">*** ANULADO ***</div>' : ''}
                    <hr>
                    <p style="text-align:left">Fecha: ${esc(p.fecha_pago)}</p>
                    <p style="text-align:left">Recibí de: ${esc(p.responsable || '—')}</p>
                    <p style="text-align:left">Alumno: ${esc(p.codigo)} — ${esc(p.alumno)}</p>
                    <p style="text-align:left">Grado: ${esc(p.grado)}${p.seccion ? ' "' + esc(p.seccion) + '"' : ''} · Año ${esc(p.anio)}</p>
                    <hr>
                    <table>${filas}<tr class="t"><td>TOTAL</td><td style="text-align:right">L ${money(p.monto_total)}</td></tr></table>
                    <hr>
                    <p style="text-align:left">Método: ${esc(p.metodo)}${p.referencia ? ' · Ref: ' + esc(p.referencia) : ''}</p>
                    ${p.observacion ? `<p style="text-align:left">Obs: ${esc(p.observacion)}</p>` : ''}
                    <p style="text-align:left">Atendió: ${esc(p.usuario)}</p>
                    <div class="firma">Firma y sello</div>
                    ${COLEGIO.pie_recibo ? `<p style="margin-top:10px;font-size:11px">${esc(COLEGIO.pie_recibo)}</p>` : ''}
                    <script>window.onload=function(){window.print();}<\/script>
                    </body></html>`;
                const w = window.open('', '_blank', 'width=520,height=700');
                if (!w) {
                    toast('El navegador bloqueó la ventana del recibo. Permita las ventanas emergentes.');
                    return;
                }
                w.document.open();
                w.document.write(html);
                w.document.close();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el recibo')));
        }

        // ---------- arranque ----------
        $('#txtDesde').val(primeroDeMes());
        $('#txtHasta').val(hoy());
        M.FormSelect.init(document.querySelectorAll('#selMetodo, #selEstado'));
        cargar();
    };
</script>