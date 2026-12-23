<style>
    #ccWrap select {
        display: none !important;
    }

    .cc-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .cc-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .cc-kpis small {
        display: block;
        color: #78909c;
    }

    .cc-kpis b {
        font-size: 1.15rem;
    }

    .cc-kpis .rojo {
        background: #ffebee;
    }

    .cc-kpis .naranja {
        background: #fff3e0;
    }

    .cc-kpis .verde {
        background: #e8f5e9;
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

    .nowrap {
        white-space: nowrap;
    }

    .cc-anulado td {
        background: #fafafa;
        color: #9e9e9e;
    }

    .cc-anulado .monto {
        text-decoration: line-through;
    }

    .cc-den {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 6px 14px;
        margin-bottom: 6px;
    }

    .cc-den label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: .9rem;
        color: #455a64;
    }

    .cc-den label span {
        min-width: 46px;
        text-align: right;
        font-weight: 600;
    }

    .cc-den input {
        height: 2rem !important;
        margin: 0 !important;
        text-align: right;
    }

    .cc-dif {
        font-size: 1.2rem;
        font-weight: 700;
    }

    .cc-dif.neg {
        color: #c62828;
    }

    .cc-dif.pos {
        color: #e65100;
    }

    .cc-dif.ok {
        color: #2e7d32;
    }

    .cc-sec {
        margin: 14px 0 4px;
        font-weight: 600;
    }
</style>

<div class="row" id="ccWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-calculator me-2"></i>Cierre de caja <small class="grey-text">Arqueo diario</small></h3>
                <button type="button" class="btn blue waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nuevo cierre</button>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m4"><select id="fCaja"></select><label>Caja o banco</label></div>
                    <div class="input-field col s6 m3"><input type="date" id="fDesde"><label class="active" for="fDesde">Desde</label></div>
                    <div class="input-field col s6 m3"><input type="date" id="fHasta"><label class="active" for="fHasta">Hasta</label></div>
                </div>
                <div class="cc-kpis" id="ccKpis"></div>
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Fecha</th>
                                <th>Caja / banco</th>
                                <th class="text-end">Apertura</th>
                                <th class="text-end">Ingresos</th>
                                <th class="text-end">Gastos</th>
                                <th class="text-end">Esperado</th>
                                <th class="text-end">Contado</th>
                                <th class="text-end">Diferencia</th>
                                <th>Registró</th>
                                <th class="text-center"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="cierreModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Nuevo cierre de caja</h5>
                <div class="row mb-0">
                    <div class="input-field col s12 m7"><select id="cCaja"></select><label>Caja o banco</label></div>
                    <div class="input-field col s12 m5"><input type="date" id="cFecha"><label class="active" for="cFecha">Fecha a cerrar</label></div>
                </div>
                <div class="cc-kpis" id="cResumen"></div>
                <div id="cMetodos" class="grey-text" style="margin-bottom:8px;"></div>
                <div class="cc-sec">Conteo por denominación <small class="grey-text">(opcional: también puede escribir el total directamente)</small></div>
                <div class="cc-den" id="cDen"></div>
                <div class="row mb-0">
                    <div class="input-field col s12 m4"><input type="text" id="cContado" inputmode="decimal" autocomplete="off" maxlength="18"><label for="cContado">Total contado</label></div>
                    <div class="col s12 m8" style="padding-top:18px;">Diferencia: <span class="cc-dif ok" id="cDif">—</span></div>
                </div>
                <div class="row mb-0">
                    <div class="input-field col s12"><input type="text" id="cObs" maxlength="255" autocomplete="off"><label for="cObs">Observaciones (obligatorio si hay diferencia)</label></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect" id="btnCancelar">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check2-circle"></i> Registrar cierre</button>
            </div>
        </div>

        <div id="motModal" class="modal">
            <div class="modal-content">
                <h5 class="modal-title">Anular cierre</h5>
                <div class="input-field"><input type="text" id="mMotivo" maxlength="255" autocomplete="off"><label for="mMotivo">Motivo (mínimo 5 caracteres)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat modal-close waves-effect">Cancelar</button>
                <button type="button" class="btn red waves-effect waves-light" id="btnAnular">Anular</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CierreCajaController.php';
        const REP = '../../reports/cierre_caja.php';
        const DEN_HNL = [500, 200, 100, 50, 20, 10, 5, 2, 1, 0.5];
        const DEN_USD = [100, 50, 20, 10, 5, 2, 1];
        const METODO = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        let cfg = {},
            cajas = {},
            esperado = 0,
            idAnular = 0,
            guardando = false,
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
            displayLength: 3800
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const num = v => parseFloat(String(v).replace(/,/g, '')) || 0;
        const dinero = (n, mon) => (mon === 'USD' ? 'US$ ' : 'L ') + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };

        const mCierre = M.Modal.init(document.getElementById('cierreModal'), {
            dismissible: false
        });
        const mMot = M.Modal.init(document.getElementById('motModal'));
        M.FormSelect.init(document.querySelectorAll('#ccWrap select'));

        function pintar(r) {
            $('#ccKpis').html(
                `<div><small>Cierres vigentes</small><b>${r.kpi.cierres}</b></div>` +
                `<div class="${Math.abs(r.kpi.diferencia) > 0.004 ? 'naranja' : 'verde'}"><small>Diferencia acumulada</small><b>${dinero(r.kpi.diferencia)}</b></div>`);
            const $tb = $('#dgvDatos tbody').empty();
            if (!r.data.length) return $tb.html('<tr><td colspan="10"><div class="res-vacio"><i class="bi bi-calculator"></i>No hay cierres de caja en este rango.</div></td></tr>');
            $tb.html(r.data.map(c => {
                const an = c.Estado === 'ANULADO',
                    d = c.Diferencia;
                const cls = an ? '' : (Math.abs(d) < 0.005 ? 'green-text' : (d < 0 ? 'red-text' : 'orange-text'));
                return `<tr class="${an ? 'cc-anulado' : ''}">
                    <td class="nowrap">${fecha(c.Fecha)}${an ? ' <span class="red-text">ANULADO</span>' : ''}${c.Cambio ? ' <i class="bi bi-exclamation-triangle-fill orange-text" title="Hubo movimientos registrados o cambiados después de este cierre"></i>' : ''}</td>
                    <td>${esc(c.Caja)}</td>
                    <td class="text-end monto">${dinero(c.SaldoApertura, c.Moneda)}</td>
                    <td class="text-end monto">${dinero(c.Ingresos, c.Moneda)}</td>
                    <td class="text-end monto">${dinero(c.Gastos, c.Moneda)}</td>
                    <td class="text-end monto">${dinero(c.SaldoEsperado, c.Moneda)}</td>
                    <td class="text-end monto">${dinero(c.SaldoContado, c.Moneda)}</td>
                    <td class="text-end ${cls}"><b>${dinero(d, c.Moneda)}</b></td>
                    <td>${esc(c.Usuario || '')}${c.Observacion ? `<div class="grey-text" style="font-size:.8rem;">${esc(c.Observacion)}</div>` : ''}${an ? `<div class="red-text" style="font-size:.8rem;">${esc(c.MotivoAnulacion)}</div>` : ''}</td>
                    <td class="text-center nowrap">
                        <a class="btn-small blue-grey waves-effect waves-light" target="_blank" rel="noopener" href="${REP}?id=${c.IdCierre}&imprimir=1" title="Imprimir"><i class="bi bi-printer"></i></a>
                        ${!an && cfg.puedeAnular ? `<button class="btn-small red waves-effect waves-light btn-anular" data-id="${c.IdCierre}" title="Anular"><i class="bi bi-x-lg"></i></button>` : ''}
                    </td></tr>`;
            }).join(''));
        }

        function cargar() {
            const n = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                caja: $('#fCaja').val() || 0,
                desde: $('#fDesde').val(),
                hasta: $('#fHasta').val()
            }, r => {
                if (n === peticion) pintar(r);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los cierres')));
        }
        $('#fCaja, #fDesde, #fHasta').on('change', cargar);

        function monedaActual() {
            const c = cajas[$('#cCaja').val()];
            return c ? c.Moneda : 'HNL';
        }

        function pintarDen() {
            const lista = monedaActual() === 'USD' ? DEN_USD : DEN_HNL;
            $('#cDen').html(lista.map(d => `<label><span>${d.toFixed(2).replace(/\.00$/, '')}</span><input type="number" min="0" step="1" class="den" data-den="${d}" placeholder="0"></label>`).join(''));
        }

        function difActual() {
            const mon = monedaActual();
            const t = $('#cContado').val().trim();
            if (t === '') return $('#cDif').attr('class', 'cc-dif').text('—');
            const d = Math.round((num(t) - esperado) * 100) / 100;
            $('#cDif').attr('class', 'cc-dif ' + (Math.abs(d) < 0.005 ? 'ok' : (d < 0 ? 'neg' : 'pos')))
                .text(dinero(d, mon) + (Math.abs(d) < 0.005 ? ' · Cuadra' : (d < 0 ? ' · Faltante' : ' · Sobrante')));
        }

        function sumarDen() {
            let t = 0,
                hay = false;
            $('#cDen .den').each(function() {
                const q = parseInt(this.value, 10) || 0;
                if (q > 0) hay = true;
                t += q * parseFloat(this.dataset.den);
            });
            if (hay) $('#cContado').val(t.toFixed(2));
            M.updateTextFields();
            difActual();
        }
        $(document).on('input', '#cDen .den', sumarDen);
        $('#cContado').on('input', difActual);

        function resumen() {
            const caja = $('#cCaja').val(),
                f = $('#cFecha').val();
            if (!caja || !f) return;
            $.getJSON(API, {
                action: 'resumen',
                caja: caja,
                fecha: f
            }, r => {
                esperado = r.esperado;
                const mon = r.caja.Moneda;
                $('#cResumen').html(
                    `<div><small>Apertura</small><b>${dinero(r.apertura, mon)}</b></div>` +
                    `<div class="verde"><small>Ingresos del día</small><b>${dinero(r.ingresos, mon)}</b></div>` +
                    `<div class="naranja"><small>Gastos del día</small><b>${dinero(r.gastos, mon)}</b></div>` +
                    `<div><small>Saldo esperado</small><b>${dinero(r.esperado, mon)}</b></div>`);
                $('#cMetodos').html(r.metodos.length ? 'Movimientos del día: ' + r.metodos.map(m => `${METODO[m.Metodo] || m.Metodo}: +${dinero(m.Ingresos, mon)} / −${dinero(m.Gastos, mon)}`).join(' · ') : 'Sin movimientos en esta fecha.');
                $('#btnGuardar').prop('disabled', r.yaCerrado > 0);
                if (r.yaCerrado > 0) toast('Esta caja ya tiene un cierre vigente en esa fecha.');
                difActual();
            }).fail(xhr => toast(errorDe(xhr, 'No se pudo calcular el resumen')));
        }
        $('#cCaja').on('change', function() {
            pintarDen();
            $('#cContado').val('');
            resumen();
        });
        $('#cFecha').on('change', resumen);

        $('#btnNuevo').on('click', function() {
            $('#cCaja').html(cfg.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}${c.Tipo === 'BANCO' ? ' (banco)' : ''} · ${c.Moneda}</option>`).join(''));
            const f = $('#fCaja').val();
            if (f && f !== '0') $('#cCaja').val(f);
            M.FormSelect.init(document.getElementById('cCaja'));
            $('#cFecha').val(cfg.hoy).attr('max', cfg.hoy);
            $('#cContado, #cObs').val('');
            $('#cDif').attr('class', 'cc-dif').text('—');
            pintarDen();
            M.updateTextFields();
            mCierre.open();
            resumen();
        });
        $('#btnCancelar').on('click', () => mCierre.close());

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if ($('#cContado').val().trim() === '') return toast('Indique el total contado (puede ser 0).');
            const det = {};
            $('#cDen .den').each(function() {
                const q = parseInt(this.value, 10) || 0;
                if (q > 0) det[this.dataset.den] = q;
            });
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    caja: $('#cCaja').val(),
                    fecha: $('#cFecha').val(),
                    contado: $('#cContado').val(),
                    detalle: JSON.stringify(det),
                    observacion: $('#cObs').val()
                }, r => {
                    if (r.success) {
                        toast(r.msg);
                        mCierre.close();
                        cargar();
                        window.open(REP + '?id=' + r.id + '&imprimir=1', '_blank');
                    } else toast(r.error || 'No se pudo registrar el cierre');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al registrar el cierre')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $(document).on('click', '.btn-anular', function() {
            idAnular = parseInt(this.dataset.id, 10);
            $('#mMotivo').val('');
            M.updateTextFields();
            mMot.open();
        });
        $('#btnAnular').on('click', function() {
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'anular',
                    id: idAnular,
                    motivo: $('#mMotivo').val()
                }, r => {
                    if (r.success) {
                        toast(r.msg);
                        mMot.close();
                        cargar();
                    } else toast(r.error || 'No se pudo anular');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al anular')))
                .always(() => $b.prop('disabled', false));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            cfg = r;
            r.cajas.forEach(c => cajas[c.IdCajaBanco] = c);
            $('#fCaja').html('<option value="0">Todas</option>' + r.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}</option>`).join(''));
            M.FormSelect.init(document.getElementById('fCaja'));
            const d = new Date(r.hoy + 'T00:00:00');
            d.setDate(d.getDate() - 30);
            $('#fDesde').val(d.toISOString().slice(0, 10));
            $('#fHasta').val(r.hoy);
            M.updateTextFields();
            if (r.puedeCerrar) $('#btnNuevo').show();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'No se pudo cargar el módulo (' + xhr.status + '). Verifique que controllers/CierreCajaController.php y models/CierreCajaModel.php estén subidos y que se ejecutó el parche 02z.')));
    };
</script>