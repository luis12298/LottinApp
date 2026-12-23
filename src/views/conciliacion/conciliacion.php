<style>
    #coWrap select {
        display: none !important;
    }

    .co-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .co-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .co-kpis small {
        display: block;
        color: #78909c;
    }

    .co-kpis b {
        font-size: 1.1rem;
    }

    .co-kpis .verde {
        background: #e8f5e9;
    }

    .co-kpis .rojo {
        background: #ffebee;
    }

    .co-kpis .naranja {
        background: #fff3e0;
    }

    .res-vacio {
        text-align: center;
        color: #90a4ae;
        padding: 30px 0;
    }

    .res-vacio i {
        font-size: 2.2rem;
        display: block;
        margin-bottom: 6px;
    }

    .nowrap {
        white-space: nowrap;
    }

    .co-anulado td {
        background: #fafafa;
        color: #9e9e9e;
    }

    .co-anulado .monto {
        text-decoration: line-through;
    }

    #tblPend td,
    #tblPend th {
        padding: 4px 8px;
    }

    #tblPend [type=checkbox]+span {
        padding-left: 22px;
        height: 18px;
    }

    .co-scroll {
        max-height: 300px;
        overflow: auto;
        border: 1px solid #eceff1;
    }

    .co-dif {
        font-weight: 700;
    }

    .co-dif.ok {
        color: #2e7d32;
    }

    .co-dif.mal {
        color: #c62828;
    }
</style>

<div class="row" id="coWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-bank2 me-2"></i>Conciliación bancaria</h3>
                <button type="button" class="btn blue waves-effect waves-light" id="btnNueva" style="display:none;"><i class="bi bi-plus-lg"></i> Nueva conciliación</button>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m4"><select id="fBanco"></select><label>Cuenta de banco</label></div>
                </div>
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Corte</th>
                                <th>Banco</th>
                                <th class="text-end">Saldo del banco</th>
                                <th class="text-end">Movimientos conciliados</th>
                                <th class="text-end">Depósitos en tránsito</th>
                                <th class="text-end">Pagos en tránsito</th>
                                <th>Registró</th>
                                <th class="text-center"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="nuevaModal" class="modal modal-lg modal-fixed-footer">
            <div class="modal-content">
                <h5 class="modal-title">Nueva conciliación</h5>
                <div class="row mb-0">
                    <div class="input-field col s12 m5"><select id="nBanco"></select><label>Cuenta de banco</label></div>
                    <div class="input-field col s6 m3"><input type="date" id="nCorte"><label class="active" for="nCorte">Fecha de corte</label></div>
                    <div class="input-field col s6 m4"><input type="text" id="nSaldoBanco" inputmode="decimal" autocomplete="off" maxlength="18"><label for="nSaldoBanco">Saldo final del estado de cuenta</label></div>
                </div>
                <div class="grey-text" style="margin-bottom:6px;">Marque los movimientos que aparecen en el estado de cuenta del banco. Los que no marque quedan "en tránsito" (cheques sin cobrar, depósitos sin acreditar).</div>
                <div class="co-scroll">
                    <table class="table table-sm" id="tblPend">
                        <thead class="thead-primary">
                            <tr>
                                <th style="width:36px;"><label><input type="checkbox" id="chkTodos"><span></span></label></th>
                                <th>Fecha</th>
                                <th>Concepto</th>
                                <th>Método</th>
                                <th>Referencia</th>
                                <th class="text-end">Ingreso</th>
                                <th class="text-end">Gasto</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="co-kpis" id="nKpis" style="margin-top:10px;"></div>
                <div class="row mb-0">
                    <div class="input-field col s12"><input type="text" id="nObs" maxlength="255" autocomplete="off"><label for="nObs">Observaciones (opcional)</label></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect" id="btnCancelar">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check2-circle"></i> Registrar conciliación</button>
            </div>
        </div>

        <div id="motModal" class="modal">
            <div class="modal-content">
                <h5 class="modal-title">Anular conciliación</h5>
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
        const API = '../../controllers/ConciliacionController.php';
        const REP = '../../reports/conciliacion.php';
        const METODO = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        let cfg = {},
            datos = null,
            idAnular = 0,
            guardando = false,
            peticion = 0,
            pet2 = 0;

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
        const num = v => parseFloat(String(v).replace(/,/g, '')) || 0;
        const dinero = (n, mon) => (mon === 'USD' ? 'US$ ' : 'L ') + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };

        const mNueva = M.Modal.init(document.getElementById('nuevaModal'), {
            dismissible: false
        });
        const mMot = M.Modal.init(document.getElementById('motModal'));
        M.FormSelect.init(document.querySelectorAll('#coWrap select'));

        function cargar() {
            const n = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                caja: $('#fBanco').val() || 0
            }, r => {
                if (n !== peticion) return;
                const $tb = $('#dgvDatos tbody').empty();
                if (!r.data.length) return $tb.html('<tr><td colspan="8"><div class="res-vacio"><i class="bi bi-bank2"></i>Todavía no hay conciliaciones.</div></td></tr>');
                $tb.html(r.data.map(c => {
                    const an = c.Estado === 'ANULADO';
                    return `<tr class="${an ? 'co-anulado' : ''}">
                        <td class="nowrap">${fecha(c.FechaCorte)}${an ? ' <span class="red-text">ANULADA</span>' : ''}</td>
                        <td>${esc(c.Banco)}</td>
                        <td class="text-end monto">${dinero(c.SaldoBanco, c.Moneda)}</td>
                        <td class="text-end">${c.Movs}</td>
                        <td class="text-end monto">${dinero(c.IngTransito, c.Moneda)}</td>
                        <td class="text-end monto">${dinero(c.GasTransito, c.Moneda)}</td>
                        <td>${esc(c.Usuario || '')}${c.Observacion ? `<div class="grey-text" style="font-size:.8rem;">${esc(c.Observacion)}</div>` : ''}${an ? `<div class="red-text" style="font-size:.8rem;">${esc(c.MotivoAnulacion)}</div>` : ''}</td>
                        <td class="text-center nowrap">
                            <a class="btn-small blue-grey waves-effect waves-light" target="_blank" rel="noopener" href="${REP}?id=${c.IdConciliacion}&imprimir=1" title="Imprimir"><i class="bi bi-printer"></i></a>
                            ${!an && cfg.puedeConciliar ? `<button class="btn-small red waves-effect waves-light btn-anular" data-id="${c.IdConciliacion}" title="Anular"><i class="bi bi-x-lg"></i></button>` : ''}
                        </td></tr>`;
                }).join(''));
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar las conciliaciones')));
        }
        $('#fBanco').on('change', cargar);

        function marcados() {
            return $('#tblPend .chk:checked').map(function() {
                return parseInt(this.dataset.id, 10);
            }).get();
        }

        function calcular() {
            if (!datos) return;
            const mon = datos.banco.Moneda;
            let tot = 0,
                ingT = 0,
                gasT = 0;
            datos.items.forEach(i => {
                const on = $(`#tblPend .chk[data-id="${i.IdMovimiento}"]`).prop('checked');
                const v = i.TipoMovimiento === 'INGRESO' ? i.Monto : -i.Monto;
                if (on) tot += v;
                else if (i.TipoMovimiento === 'INGRESO') ingT += i.Monto;
                else gasT += i.Monto;
            });
            const libros = Math.round((datos.conciliadoPrevio + tot) * 100) / 100;
            const t = $('#nSaldoBanco').val().trim();
            const dif = t === '' ? null : Math.round((num(t) - libros) * 100) / 100;
            const ok = dif !== null && Math.abs(dif) < 0.005;
            $('#nKpis').html(
                `<div><small>Conciliado antes</small><b>${dinero(datos.conciliadoPrevio, mon)}</b></div>` +
                `<div><small>Marcados ahora</small><b>${dinero(tot, mon)}</b></div>` +
                `<div><small>Saldo conciliado (libros)</small><b>${dinero(libros, mon)}</b></div>` +
                `<div class="naranja"><small>En tránsito (no marcados)</small><b>+${dinero(ingT, mon)} / −${dinero(gasT, mon)}</b></div>` +
                `<div class="${dif === null ? '' : (ok ? 'verde' : 'rojo')}"><small>Diferencia con el banco</small><b class="co-dif ${ok ? 'ok' : 'mal'}">${dif === null ? '—' : dinero(dif, mon) + (ok ? ' · Cuadra' : '')}</b></div>`);
            $('#btnGuardar').prop('disabled', !ok);
        }

        function pendientes() {
            const caja = $('#nBanco').val(),
                corte = $('#nCorte').val();
            if (!caja || !corte) return;
            const n = ++pet2;
            $.getJSON(API, {
                action: 'pendientes',
                caja: caja,
                corte: corte
            }, r => {
                if (n !== pet2) return;
                datos = r;
                const mon = r.banco.Moneda;
                const $tb = $('#tblPend tbody');
                $tb.html(r.items.length ? r.items.map(i => `<tr>
                    <td><label><input type="checkbox" class="chk" data-id="${i.IdMovimiento}"><span></span></label></td>
                    <td class="nowrap">${fecha(i.Fecha)}</td>
                    <td>${esc(i.Concepto)}${i.Proveedor ? ` <span class="grey-text">· ${esc(i.Proveedor)}</span>` : ''}</td>
                    <td>${esc(METODO[i.MetodoPago] || i.MetodoPago)}</td>
                    <td>${esc(i.Referencia || '')}</td>
                    <td class="text-end green-text">${i.TipoMovimiento === 'INGRESO' ? dinero(i.Monto, mon) : ''}</td>
                    <td class="text-end red-text">${i.TipoMovimiento === 'GASTO' ? dinero(i.Monto, mon) : ''}</td></tr>`).join('') :
                    '<tr><td colspan="7"><div class="res-vacio">No hay movimientos pendientes de conciliar hasta esta fecha.</div></td></tr>');
                $('#chkTodos').prop('checked', false);
                calcular();
            }).fail(xhr => toast(errorDe(xhr, 'No se pudieron cargar los movimientos')));
        }
        $('#nBanco, #nCorte').on('change', pendientes);
        $('#nSaldoBanco').on('input', calcular);
        $(document).on('change', '#tblPend .chk', calcular);
        $('#chkTodos').on('change', function() {
            $('#tblPend .chk').prop('checked', this.checked);
            calcular();
        });

        $('#btnNueva').on('click', function() {
            $('#nBanco').html(cfg.bancos.map(b => `<option value="${b.IdCajaBanco}">${esc(b.Nombre)} · ${b.Moneda}</option>`).join(''));
            const f = $('#fBanco').val();
            if (f && f !== '0') $('#nBanco').val(f);
            M.FormSelect.init(document.getElementById('nBanco'));
            $('#nCorte').val(cfg.hoy).attr('max', cfg.hoy);
            $('#nSaldoBanco, #nObs').val('');
            $('#tblPend tbody').empty();
            datos = null;
            $('#nKpis').empty();
            $('#btnGuardar').prop('disabled', true);
            M.updateTextFields();
            mNueva.open();
            pendientes();
        });
        $('#btnCancelar').on('click', () => mNueva.close());

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    caja: $('#nBanco').val(),
                    corte: $('#nCorte').val(),
                    saldoBanco: $('#nSaldoBanco').val(),
                    ids: JSON.stringify(marcados()),
                    observacion: $('#nObs').val()
                }, r => {
                    if (r.success) {
                        toast(r.msg);
                        mNueva.close();
                        cargar();
                        window.open(REP + '?id=' + r.id + '&imprimir=1', '_blank');
                    } else toast(r.error || 'No se pudo registrar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al registrar la conciliación')))
                .always(() => {
                    guardando = false;
                    calcular();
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
            $('#fBanco').html('<option value="0">Todas</option>' + r.bancos.map(b => `<option value="${b.IdCajaBanco}">${esc(b.Nombre)}</option>`).join(''));
            M.FormSelect.init(document.getElementById('fBanco'));
            if (r.puedeConciliar && r.bancos.length) $('#btnNueva').show();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'No se pudo cargar el módulo (' + xhr.status + '). Verifique que controllers/ConciliacionController.php y models/ConciliacionModel.php estén subidos y que se ejecutó el parche 02za.')));
    };
</script>