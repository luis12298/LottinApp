<style>
    #mpWrap select {
        display: none !important;
    }

    .kpi-box {
        border-radius: 6px;
        padding: 8px 12px;
        background: #f5f7f9;
        margin-bottom: 8px;
    }

    .kpi-box small {
        display: block;
        color: #78909c;
    }

    .kpi-box b {
        font-size: 1.1rem;
    }

    .kpi-verde {
        background: #e8f5e9;
    }

    .kpi-rojo {
        background: #ffebee;
    }

    .kpi-rojo b {
        color: #c62828;
    }

    .cab-cliente {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 12px 16px;
        margin-bottom: 12px;
    }

    .cab-cliente h5 {
        margin: 0 0 4px;
    }

    .cab-cliente .dato {
        display: inline-block;
        margin-right: 22px;
        color: #546e7a;
    }

    .cab-cliente .dato small {
        display: block;
        font-size: 11px;
        text-transform: uppercase;
        color: #90a4ae;
    }

    #dgvLotes td {
        vertical-align: top;
    }

    #dgvLotes .inp-monto {
        margin: 0 0 4px;
        text-align: right;
        font-size: 1.2rem;
        font-weight: 500;
        height: 2.6rem;
    }

    #dgvLotes .btn-small {
        margin: 0 3px 3px 0;
        padding: 0 8px;
        height: 24px;
        line-height: 24px;
        font-size: 11px;
    }

    #dgvLotes tr.con-monto td {
        background: #f1f8e9;
    }

    .res-txt {
        font-size: 12px;
        line-height: 1.35;
        min-width: 170px;
    }

    .pegar-zona {
        border: 2px dashed #90a4ae;
        border-radius: 6px;
        padding: 12px;
        text-align: center;
        color: #607d8b;
        background: #fafbfc;
    }

    .pegar-zona.lista {
        border-color: #43a047;
        background: #f1f8e9;
    }

    .pegar-zona img {
        max-width: 100%;
        max-height: 150px;
        border-radius: 4px;
        display: block;
        margin: 6px auto 0;
    }

    .pegar-zona .btn-quitar {
        margin-top: 6px;
    }

    .resumen-pago {
        border-radius: 6px;
        background: #e8f5e9;
        padding: 10px 14px;
        margin: 6px 0 10px;
    }

    .resumen-pago .fila {
        display: flex;
        justify-content: space-between;
        padding: 2px 0;
    }

    .resumen-pago .grande {
        font-size: 1.5rem;
        font-weight: 600;
        color: #2e7d32;
    }

    .resumen-pago.alerta {
        background: #fff3e0;
    }

    .resumen-pago.alerta .grande {
        color: #e65100;
    }

    .panel-recibos {
        border-left: 4px solid #43a047;
        background: #f1f8e9;
        padding: 12px 16px;
        border-radius: 4px;
        margin-bottom: 14px;
    }

    .panel-recibos table td {
        padding: 4px 8px;
    }
</style>

<div class="row" id="mpWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-layer-group me-2"></i>Cobro de varios lotes
                    <small class="grey-text" id="lblCliente"></small>
                </h3>
                <button type="button" class="btn-flat waves-effect" id="btnCambiar" style="display:none;"><i class="bi bi-search"></i> Cambiar cliente</button>
            </div>

            <div class="card-content">
                <div id="pasoBuscar">
                    <p class="grey-text" style="margin-top:0;">Para clientes que pagan dos o más lotes a la vez. Busque al cliente, escriba cuánto paga por cada lote y se emite un recibo por lote.</p>
                    <div class="row" style="margin-bottom:0;">
                        <div class="input-field col s12 m8">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">Nombre, identidad, teléfono o No. de contrato</label>
                        </div>
                        <div class="col s12 m4" style="padding-top:22px;">
                            <label><input type="checkbox" id="chkTodos"><span>Incluir clientes con un solo lote</span></label>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="table table-bordered table-sm" id="dgvClientes">
                            <thead class="thead-primary">
                                <tr>
                                    <th>Cliente</th>
                                    <th>Identidad</th>
                                    <th>Teléfono</th>
                                    <th class="text-center">Lotes activos</th>
                                    <th class="text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="grey-text" id="notaTrunc" style="display:none;font-size:12px;">Hay más resultados: escriba más del nombre para acotar.</div>
                </div>

                <div id="conCliente" style="display:none;">
                    <div class="cab-cliente">
                        <h5 id="hCliente"></h5>
                        <span class="dato"><small>Identidad</small><span id="hIdent"></span></span>
                        <span class="dato"><small>Teléfono</small><span id="hTel"></span></span>
                        <span class="dato"><small>Lotes activos</small><span id="hLotes"></span></span>
                    </div>

                    <div id="panelRecibos" class="panel-recibos" style="display:none;"></div>

                    <div class="row">
                        <div class="col s12 l8">
                            <div class="d-flex justify-content-between align-items-center" style="margin-bottom:6px;">
                                <h6 style="margin:0;"><b>Lotes del cliente</b></h6>
                                <div>
                                    <button type="button" class="btn-small blue-grey waves-effect waves-light" id="btnTodosAlDia"><i class="bi bi-calendar-check"></i> Todos al día</button>
                                    <button type="button" class="btn-small btn-flat waves-effect" id="btnLimpiar">Limpiar</button>
                                </div>
                            </div>
                            <div class="table-wrap">
                                <table class="table table-bordered table-sm" id="dgvLotes">
                                    <thead class="thead-primary">
                                        <tr>
                                            <th>Lote</th>
                                            <th class="text-end">Saldo</th>
                                            <th class="text-end">Vencido</th>
                                            <th class="text-end">Al día (hasta fin de mes)</th>
                                            <th style="width:190px;">Monto a pagar</th>
                                            <th>Cómo se aplica</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <div class="grey-text" style="font-size:12px;margin-top:6px;">
                                "Al día" es lo atrasado más la cuota de este mes. Si paga más, el sobrante se abona al capital de las últimas cuotas. Facturar cuotas siguientes se hace por separado, en Aplicar pago, con la orden del jefe.
                            </div>
                        </div>

                        <div class="col s12 l4">
                            <div class="card-panel" style="padding:14px 18px;">
                                <div class="input-field">
                                    <i class="bi bi-cash-stack prefix"></i>
                                    <input type="text" id="txtTotal" inputmode="decimal" autocomplete="off" maxlength="15">
                                    <label for="txtTotal">Total recibido (opcional)</label>
                                </div>
                                <button type="button" class="btn-small blue-grey waves-effect waves-light" id="btnRepartir" style="margin-bottom:10px;"><i class="bi bi-diagram-3"></i> Repartir entre los lotes</button>
                                <div class="input-field"><input type="date" id="txtFecha"><label class="active" for="txtFecha">Fecha del pago</label></div>
                                <div class="input-field"><select id="selMetodo"></select><label>Método</label></div>
                                <div class="input-field"><select id="selCaja"></select><label>Entra a</label></div>
                                <div class="input-field" id="rowRef" style="display:none;">
                                    <input type="text" id="txtRef" maxlength="60" autocomplete="off">
                                    <label for="txtRef">Referencia (transferencia, depósito, cheque)</label>
                                </div>
                                <div id="rowVoucher" style="display:none;">
                                    <div class="file-field input-field">
                                        <div class="btn blue-grey"><span><i class="bi bi-paperclip"></i> Voucher</span><input type="file" id="fileVoucher" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png"></div>
                                        <div class="file-path-wrapper"><input class="file-path" type="text" id="lblVoucher" placeholder="PDF, JPG o PNG (máx. 10 MB)"></div>
                                    </div>
                                    <div class="pegar-zona" id="zonaPegar"><i class="bi bi-clipboard-image"></i> O presione <b>Ctrl + V</b> para pegar una captura<div id="prevPegado"></div>
                                    </div>
                                    <div class="grey-text" id="notaVoucher" style="font-size:12px;margin:6px 0 8px;"></div>
                                </div>
                                <div class="input-field"><input type="text" id="txtObs" maxlength="200" autocomplete="off"><label for="txtObs">Observación (opcional)</label></div>

                                <div class="resumen-pago" id="boxResumen">
                                    <div class="fila"><span>Lotes a pagar</span><b id="rLotes">0</b></div>
                                    <div class="fila"><span>Recibido</span><b id="rRecibido">—</b></div>
                                    <div class="fila"><span id="rDifTxt">Sin asignar</span><b id="rDif">—</b></div>
                                    <div class="fila" style="align-items:flex-end;"><span>Total a cobrar</span><span class="grande" id="rTotal">L 0.00</span></div>
                                </div>
                                <button type="button" class="btn btn-large green waves-effect waves-light" id="btnPagar" style="width:100%;" disabled>
                                    <i class="bi bi-check2-circle"></i> Registrar pago</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="recModal" class="modal" style="width:96%;max-width:940px;height:92%;max-height:92%;">
                    <div class="modal-content" style="padding:0;height:100%;overflow:hidden;">
                        <iframe id="recMarco" title="Recibo" allow="clipboard-write; web-share" style="width:100%;height:100%;border:0;display:block;"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/PagoMultipleController.php';
        const URL_RECIBO = '../../reports/recibo.php';
        const METODOS = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        const REQ_VOUCHER = ['TRANSFERENCIA', 'DEPOSITO'];
        const MAX_VOUCHER = 10485760;
        const TIPOS_OK = ['image/png', 'image/jpeg', 'application/pdf'];

        let cfg = {
            puedeCobrar: false
        };
        let idCliente = 0;
        let lotes = [];
        let resultados = {};
        let peticion = 0;
        let tPrev = null;
        let tBus = null;
        let guardando = false;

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
        const limpioMonto = t => String(t || '').replace(/,/g, '').trim();
        const montoOk = t => /^\d{1,12}(\.\d{1,2})?$/.test(t) && num(t) > 0;
        const cuotaTxt = q => (q.TipoCuota === 'PRIMA' ? 'Prima' : 'Cuota ' + q.NoCuota);
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const inst = M.FormSelect.getInstance(el);
            if (inst) inst.destroy();
            M.FormSelect.init(el);
        };

        const modalRec = M.Modal.init(document.getElementById('recModal'), {
            onCloseEnd: () => $('#recMarco').attr('src', 'about:blank')
        });

        function verRecibo(id) {
            $('#recMarco').attr('src', URL_RECIBO + '?id=' + id + '&embed=1');
            modalRec.open();
        }
        window.addEventListener('message', function(e) {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-recibo') modalRec.close();
        });

        function buscarClientes() {
            $.getJSON(API, {
                action: 'clientes',
                q: $('#txtBuscar').val().trim(),
                todos: $('#chkTodos').prop('checked') ? 1 : 0
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo buscar');
                const h = r.data.map(c => `<tr>
                    <td><b>${esc(c.Cliente)}</b></td>
                    <td>${esc(c.Identificacion)}</td>
                    <td>${esc(c.Telefono)}</td>
                    <td class="text-center"><span class="chip chip-sm ${c.Lotes > 1 ? 'green lighten-4' : 'grey lighten-3'}">${c.Lotes}</span></td>
                    <td class="text-center"><button type="button" class="btn-small green waves-effect waves-light btn-elegir" data-id="${c.IdCliente}">Elegir</button></td>
                </tr>`).join('');
                $('#dgvClientes tbody').html(h || `<tr><td colspan="5" class="center-align grey-text">${$('#chkTodos').prop('checked') ? 'Sin resultados.' : 'Sin clientes con dos o más lotes activos. Marque "Incluir clientes con un solo lote" si lo necesita.'}</td></tr>`);
                $('#notaTrunc').toggle(!!r.truncado);
            }).fail(xhr => toast(errorDe(xhr, 'Error al buscar clientes')));
        }

        $('#txtBuscar').on('input', function() {
            clearTimeout(tBus);
            tBus = setTimeout(buscarClientes, 300);
        });
        $('#chkTodos').on('change', buscarClientes);
        $('#dgvClientes tbody').on('click', '.btn-elegir', function() {
            cargarCliente($(this).data('id'), true);
        });
        $('#btnCambiar').on('click', function() {
            idCliente = 0;
            lotes = [];
            $('#conCliente, #btnCambiar').hide();
            $('#pasoBuscar').show();
            $('#lblCliente').text('');
            $('#panelRecibos').hide().empty();
            buscarClientes();
        });

        function cargarCliente(id, limpiarPanel) {
            $.getJSON(API, {
                action: 'cliente',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el cliente');
                idCliente = r.cliente.IdCliente;
                lotes = r.lotes;
                resultados = {};
                if (limpiarPanel) $('#panelRecibos').hide().empty();
                $('#lblCliente').text('· ' + r.cliente.Cliente);
                $('#hCliente').text(r.cliente.Cliente);
                $('#hIdent').text(r.cliente.Identificacion || '—');
                $('#hTel').text(r.cliente.Telefono || '—');
                $('#hLotes').text(lotes.length);
                $('#pasoBuscar').hide();
                $('#conCliente, #btnCambiar').show();
                if (!$('#txtFecha').val()) $('#txtFecha').val(r.hoy);
                pintarLotes();
                resumen();
                M.updateTextFields();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el cliente')));
        }

        function pintarLotes() {
            const h = lotes.map(l => {
                const atraso = l.Vencido > 0.004 ? `<div class="red-text text-darken-2" style="font-size:11px;">${l.CuotasAtrasadas} cuota(s) · ${l.DiasAtraso} días</div>` : '';
                const alDia = l.DelMes > 0.004 ? dinero(l.DelMes) : '<span class="chip chip-sm green lighten-4">Al día</span>';
                const atajos = (l.DelMes > 0.004 ? `<button type="button" class="btn-small btn-flat grey lighten-3 waves-effect btn-fill" data-id="${l.IdContrato}" data-m="${l.DelMes.toFixed(2)}">Al día</button>` : '') +
                    (l.Vencido > 0.004 && Math.abs(l.Vencido - l.DelMes) > 0.004 ? `<button type="button" class="btn-small btn-flat grey lighten-3 waves-effect btn-fill" data-id="${l.IdContrato}" data-m="${l.Vencido.toFixed(2)}">Solo atraso</button>` : '') +
                    `<button type="button" class="btn-small btn-flat red-text waves-effect btn-borrar" data-id="${l.IdContrato}"><i class="bi bi-x-lg"></i></button>`;
                return `<tr data-id="${l.IdContrato}">
                    <td><b>${esc(l.Inmueble)}</b><br><small class="grey-text">${esc(l.Proyecto)} · ${esc(l.Etapa)}<br>${esc(l.NoContrato)}</small></td>
                    <td class="text-end">${dinero(l.Saldo)}</td>
                    <td class="text-end ${l.Vencido > 0.004 ? 'red-text text-darken-2' : ''}">${dinero(l.Vencido)}${atraso}</td>
                    <td class="text-end">${alDia}</td>
                    <td><input type="text" class="inp-monto" data-id="${l.IdContrato}" inputmode="decimal" autocomplete="off" maxlength="15" placeholder="0.00"><div>${atajos}</div></td>
                    <td class="res-txt" data-id="${l.IdContrato}"></td>
                </tr>`;
            }).join('');
            $('#dgvLotes tbody').html(h);
        }

        function items() {
            const out = [];
            $('.inp-monto').each(function() {
                const t = limpioMonto($(this).val());
                if (t !== '' && num(t) > 0) out.push({
                    id: $(this).data('id'),
                    monto: t
                });
            });
            return out;
        }

        function textoRes(r) {
            if (!r.ok) return `<span class="red-text text-darken-2">${esc(r.error)}</span>`;
            const p = r.lineas.map(l => {
                const apl = num(l.AplMora) + num(l.AplInteres) + num(l.AplCapital);
                return cuotaTxt(l) + (apl + 0.004 >= num(l.Pendiente) ? ' completa' : ' parcial');
            });
            r.abonos.forEach(a => p.push('abono a capital ' + dinero(a.Monto)));
            return `<span class="green-text text-darken-2">${esc(p.join(' · '))}</span><br><span class="grey-text">Saldo después: ${dinero(r.saldoDespues)}</span>`;
        }

        function pintarRes() {
            $('#dgvLotes tbody tr').each(function() {
                const id = $(this).data('id');
                const t = limpioMonto($(this).find('.inp-monto').val());
                const conMonto = t !== '';
                $(this).toggleClass('con-monto', conMonto);
                let html = '';
                if (conMonto && !montoOk(t)) html = '<span class="red-text text-darken-2">Monto no válido (máximo 2 decimales).</span>';
                else if (conMonto && resultados[id]) html = textoRes(resultados[id]);
                else if (conMonto) html = '<span class="grey-text">Calculando…</span>';
                $(this).find('.res-txt').html(html);
            });
        }

        function hayInvalidos() {
            let mal = false;
            $('.inp-monto').each(function() {
                const t = limpioMonto($(this).val());
                if (t !== '' && !montoOk(t)) mal = true;
            });
            return mal;
        }

        function sumaLocal() {
            return items().filter(i => montoOk(i.monto)).reduce((s, i) => s + num(i.monto), 0);
        }

        function resumen() {
            const its = items().filter(i => montoOk(i.monto));
            const suma = sumaLocal();
            const rec = limpioMonto($('#txtTotal').val());
            const hayRec = montoOk(rec);
            const dif = hayRec ? Math.round((num(rec) - suma) * 100) / 100 : 0;
            $('#rLotes').text(its.length);
            $('#rTotal').text(dinero(suma));
            $('#rRecibido').text(hayRec ? dinero(rec) : '—');
            $('#rDifTxt').text(dif < 0 ? 'Se pasa por' : 'Sin asignar');
            $('#rDif').text(hayRec ? dinero(Math.abs(dif)) : '—');
            $('#boxResumen').toggleClass('alerta', hayRec && Math.abs(dif) > 0.004);
            const hayError = its.some(i => resultados[i.id] && !resultados[i.id].ok);
            $('#btnPagar').prop('disabled', !cfg.puedeCobrar || !its.length || hayInvalidos() || hayError || (hayRec && Math.abs(dif) > 0.004));
        }

        function previsualizar() {
            pintarRes();
            resumen();
            const its = items().filter(i => montoOk(i.monto));
            if (!its.length) {
                resultados = {};
                return;
            }
            const mio = ++peticion;
            $.post(API, {
                action: 'simular',
                id: idCliente,
                fecha: $('#txtFecha').val(),
                items: JSON.stringify(its)
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo calcular');
                resultados = {};
                r.data.items.forEach(x => resultados[x.IdContrato] = x);
                pintarRes();
                resumen();
            }, 'json').fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al calcular el pago'));
            });
        }

        function programar() {
            clearTimeout(tPrev);
            resultados = {};
            pintarRes();
            resumen();
            tPrev = setTimeout(previsualizar, 350);
        }

        $('#dgvLotes tbody').on('input', '.inp-monto', programar);
        $('#dgvLotes tbody').on('click', '.btn-fill', function() {
            $('.inp-monto[data-id=' + $(this).data('id') + ']').val($(this).data('m'));
            programar();
        });
        $('#dgvLotes tbody').on('click', '.btn-borrar', function() {
            $('.inp-monto[data-id=' + $(this).data('id') + ']').val('');
            programar();
        });
        $('#btnTodosAlDia').on('click', function() {
            lotes.forEach(l => $('.inp-monto[data-id=' + l.IdContrato + ']').val(l.DelMes > 0.004 ? l.DelMes.toFixed(2) : ''));
            programar();
        });
        $('#btnLimpiar').on('click', function() {
            $('.inp-monto').val('');
            $('#txtTotal').val('');
            M.updateTextFields();
            programar();
        });
        $('#txtTotal').on('input', resumen);
        $('#txtFecha').on('change', programar);

        $('#btnRepartir').on('click', function() {
            const t = limpioMonto($('#txtTotal').val());
            if (!montoOk(t)) return toast('Escriba primero el total recibido.');
            let resto = Math.round(num(t) * 100) / 100;
            $('.inp-monto').val('');
            lotes.slice().sort((a, b) => (b.Vencido - a.Vencido) || (b.DelMes - a.DelMes)).forEach(l => {
                if (resto <= 0.004 || l.DelMes <= 0.004) return;
                const a = Math.round(Math.min(resto, l.DelMes) * 100) / 100;
                $('.inp-monto[data-id=' + l.IdContrato + ']').val(a.toFixed(2));
                resto = Math.round((resto - a) * 100) / 100;
            });
            if (resto > 0.004) toast('Quedaron ' + dinero(resto) + ' sin asignar: escríbalos en el lote que corresponda (se abonan al capital).');
            programar();
        });

        function prevHtml(f) {
            const img = f.type.indexOf('image/') === 0 ? `<img src="${URL.createObjectURL(f)}" alt="">` : '';
            return `<div class="green-text text-darken-2"><i class="bi bi-check-circle"></i> ${esc(f.name)} · ${(f.size / 1024).toFixed(0)} KB</div>${img}<button type="button" class="btn-small btn-flat red-text btn-quitar" id="btnQuitarP"><i class="bi bi-x-lg"></i> Quitar</button>`;
        }

        function pintarVoucher() {
            const f = document.getElementById('fileVoucher').files[0];
            $('#zonaPegar').toggleClass('lista', !!f);
            $('#prevPegado').html(f ? prevHtml(f) : '');
        }

        function nombrePegado(f) {
            const d = new Date();
            const p = n => String(n).padStart(2, '0');
            return `voucher_pegado_${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}.${f.type === 'image/jpeg' ? 'jpg' : 'png'}`;
        }

        $('#fileVoucher').on('change', pintarVoucher);
        $('#mpWrap').on('click', '#btnQuitarP', function() {
            $('#fileVoucher').val('');
            $('#lblVoucher').val('');
            pintarVoucher();
        });

        if (window.__mpPegar) document.removeEventListener('paste', window.__mpPegar);
        window.__mpPegar = function(e) {
            if (!document.getElementById('mpWrap')) {
                document.removeEventListener('paste', window.__mpPegar);
                return;
            }
            const its = (e.clipboardData && e.clipboardData.items) || [];
            let archivo = null;
            for (let i = 0; i < its.length; i++) {
                if (its[i].kind === 'file' && TIPOS_OK.indexOf(its[i].type) >= 0) {
                    archivo = its[i].getAsFile();
                    break;
                }
            }
            if (!archivo || !idCliente || !$('#conCliente').is(':visible')) return;
            e.preventDefault();
            if (archivo.size > MAX_VOUCHER) return toast('El voucher debe pesar como máximo 10 MB.');
            if ($('#selMetodo').val() === 'EFECTIVO') return toast('Para adjuntar el voucher cambie el método a transferencia, depósito, cheque o tarjeta.');
            const f = new File([archivo], archivo.name && archivo.name !== 'image.png' ? archivo.name : nombrePegado(archivo), {
                type: archivo.type
            });
            const dt = new DataTransfer();
            dt.items.add(f);
            document.getElementById('fileVoucher').files = dt.files;
            $('#lblVoucher').val(f.name);
            pintarVoucher();
            toast('Captura pegada como voucher.');
        };
        document.addEventListener('paste', window.__mpPegar);

        $('#selMetodo').on('change', function() {
            const m = $(this).val();
            $('#rowRef, #rowVoucher').toggle(m !== 'EFECTIVO');
            $('#notaVoucher').text(REQ_VOUCHER.indexOf(m) >= 0 ? 'Obligatorio: se archiva en cada recibo emitido.' : 'Opcional: puede archivar el comprobante.');
            if (m === 'EFECTIVO') {
                $('#fileVoucher').val('');
                $('#lblVoucher').val('');
                pintarVoucher();
            } else $('#txtRef').trigger('focus');
        });

        function panelRecibos(r) {
            const nombre = {};
            lotes.forEach(l => nombre[l.IdContrato] = l.Inmueble);
            const filas = r.recibos.map(x => `<tr>
                <td><b>${esc(x.Numero)}</b></td>
                <td>${esc(nombre[x.IdContrato] || '')}${x.Liquidado ? ' <span class="chip chip-sm green lighten-4">Pagado totalmente</span>' : ''}</td>
                <td class="text-end">${dinero(x.Monto)}</td>
                <td><button type="button" class="btn-small teal waves-effect waves-light btn-ver" data-id="${x.IdRecibo}"><i class="bi bi-receipt"></i> Ver recibo</button></td>
            </tr>`).join('');
            $('#panelRecibos').html(`<b><i class="bi bi-check-circle"></i> ${r.recibos.length} recibos emitidos por ${dinero(r.total)}</b>
                <table class="table-sm" style="margin-top:6px;"><tbody>${filas}</tbody></table>`).show();
        }
        $('#panelRecibos').on('click', '.btn-ver', function() {
            verRecibo($(this).data('id'));
        });

        $('#btnPagar').on('click', function() {
            if (guardando || !idCliente) return;
            const its = items().filter(i => montoOk(i.monto));
            if (!its.length) return toast('Escriba el monto de al menos un lote.');
            if (!$('#selCaja').val()) return toast('Seleccione dónde entra el dinero.');
            const metodo = $('#selMetodo').val();
            if (metodo !== 'EFECTIVO' && !$('#txtRef').val().trim()) return toast('Escriba la referencia del pago.');
            const arch = document.getElementById('fileVoucher').files[0];
            if (REQ_VOUCHER.indexOf(metodo) >= 0 && !arch) return toast('Adjunte el voucher: es obligatorio para transferencias y depósitos.');
            if (arch && arch.size > MAX_VOUCHER) return toast('El voucher debe pesar como máximo 10 MB.');
            const nombre = {};
            lotes.forEach(l => nombre[l.IdContrato] = l.Inmueble);
            const lista = its.map(i => '• ' + nombre[i.id] + ': ' + dinero(i.monto)).join('\n');
            if (!confirm(`¿Registrar este pago (${METODOS[metodo]})?\n\n${lista}\n\nTotal: ${dinero(sumaLocal())}`)) return;

            guardando = true;
            const $b = $(this).prop('disabled', true);
            const fd = new FormData();
            fd.append('action', 'cobrar');
            fd.append('id', idCliente);
            fd.append('fecha', $('#txtFecha').val());
            fd.append('metodo', metodo);
            fd.append('caja', $('#selCaja').val());
            fd.append('referencia', $('#txtRef').val().trim());
            fd.append('observacion', $('#txtObs').val().trim());
            fd.append('items', JSON.stringify(its));
            if (arch) fd.append('voucher', arch);
            $.ajax({
                    url: API,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                }).done(function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo registrar el pago');
                    toast(r.msg);
                    $('.inp-monto, #txtTotal, #txtRef, #txtObs, #lblVoucher').val('');
                    $('#fileVoucher').val('');
                    pintarVoucher();
                    M.updateTextFields();
                    cargarCliente(idCliente, false);
                    panelRecibos(r.data);
                }).fail(xhr => toast(errorDe(xhr, 'Error al registrar el pago')))
                .always(() => {
                    guardando = false;
                    resumen();
                });
        });

        function idDeLaRuta() {
            if (window.__moduleParam) return parseInt(window.__moduleParam) || 0;
            return parseInt(new URLSearchParams(location.search).get('id')) || 0;
        }

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar el módulo');
            cfg = r;
            r.metodos = Array.isArray(r.metodos) && r.metodos.length ? r.metodos : Object.keys(METODOS);
            r.cajas = Array.isArray(r.cajas) ? r.cajas : [];
            $('#selMetodo').html(r.metodos.map(m => `<option value="${m}">${esc(METODOS[m] || m)}</option>`).join(''));
            $('#selCaja').html((r.cajas.length > 1 ? '<option value="" disabled selected>Seleccione</option>' : '') + r.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}</option>`).join(''));
            refrescarSelect('selMetodo');
            refrescarSelect('selCaja');
            $('#txtFecha').val(r.hoy);
            if (!r.cajas.length) toast('No hay cajas o bancos activos para recibir el pago.');
            const id = idDeLaRuta();
            if (id > 0) cargarCliente(id, true);
            else buscarClientes();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar el módulo')));
    };
</script>