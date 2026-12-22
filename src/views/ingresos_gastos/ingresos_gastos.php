<style>
    #mvWrap select {
        display: none !important;
    }

    .kpi-chip {
        display: inline-block;
        border-radius: 6px;
        padding: 6px 14px;
        margin: 0 8px 8px 0;
        background: #f5f7f9;
    }

    .kpi-chip b {
        font-size: 1.15rem;
        margin-left: 6px;
    }

    .kpi-chip.ing b {
        color: #2e7d32;
    }

    .kpi-chip.gas b {
        color: #c62828;
    }

    .vacio {
        text-align: center;
        color: #90a4ae;
        padding: 34px 0;
    }

    .vacio i {
        font-size: 2.4rem;
        display: block;
        margin-bottom: 6px;
    }

    .mv-anulado td {
        color: #9e9e9e;
        text-decoration: line-through;
    }

    .mv-sub {
        font-size: 12px;
        color: #78909c;
    }

    .mv-nota {
        font-size: 12px;
        color: #78909c;
        margin: 2px 0 8px;
    }
</style>

<div class="row" id="mvWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="fa-solid fa-scale-balanced me-2"></i>Ingresos y gastos <small class="grey-text" id="lblEmpresa"></small></h3>
                <div class="d-flex align-items-center">
                    <button type="button" class="btn blue-grey waves-effect waves-light" id="btnExportar"><i class="bi bi-file-earmark-excel"></i> Exportar para el contador</button>
                    <div id="btnsNuevo" style="display:none;margin-left:8px;">
                        <button type="button" class="btn green waves-effect waves-light" id="btnNuevoIng"><i class="bi bi-plus-lg"></i> Ingreso</button>
                        <button type="button" class="btn red waves-effect waves-light" id="btnNuevoGas"><i class="bi bi-dash-lg"></i> Gasto</button>
                    </div>
                </div>
            </div>
            <div class="card-content">
                <div id="kpis"></div>

                <div class="row filtros-row">
                    <div class="input-field col s6 m2"><input type="date" id="fDesde"><label class="active" for="fDesde">Desde</label></div>
                    <div class="input-field col s6 m2"><input type="date" id="fHasta"><label class="active" for="fHasta">Hasta</label></div>
                    <div class="input-field col s6 m2"><select id="fTipo">
                            <option value="">Todos</option>
                            <option value="INGRESO">Ingresos</option>
                            <option value="GASTO">Gastos</option>
                        </select><label>Tipo</label></div>
                    <div class="input-field col s6 m3"><select id="fCuenta"></select><label>Cuenta</label></div>
                    <div class="input-field col s6 m3"><select id="fCaja"></select><label>Caja o banco</label></div>
                    <div class="input-field col s6 m3"><select id="fProyecto"></select><label>Proyecto</label></div>
                    <div class="input-field col s6 m2"><select id="fEstado">
                            <option value="VIGENTE">Vigentes</option>
                            <option value="ANULADO">Anulados</option>
                            <option value="">Todos</option>
                        </select><label>Estado</label></div>
                    <div class="col s12 m7">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">Concepto, proveedor o referencia...</label>
                        </div>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Fecha</th>
                                <th>Concepto</th>
                                <th>Cuenta</th>
                                <th>Caja / banco</th>
                                <th>Proyecto</th>
                                <th class="text-right">Monto</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="mv-nota" id="lblTrunc" style="display:none;">Se muestran los 300 movimientos más recientes; afine los filtros para ver otros. Los totales incluyen todos.</div>

                <div id="mvModal" class="modal modal-md modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="mvTitulo">Nuevo movimiento</h5>
                        <div class="row mb-0">
                            <div class="input-field col s6 m4"><select id="selTipo">
                                    <option value="INGRESO">Ingreso</option>
                                    <option value="GASTO">Gasto</option>
                                </select><label>Tipo *</label></div>
                            <div class="input-field col s6 m4"><input type="date" id="txtFecha"><label class="active" for="txtFecha">Fecha *</label></div>
                            <div class="input-field col s12 m4"><input type="text" id="txtMonto" inputmode="decimal" maxlength="18" autocomplete="off"><label for="txtMonto">Monto *</label></div>
                            <div class="input-field col s12"><select id="selCuenta"></select><label>Cuenta contable *</label></div>
                            <div class="input-field col s12"><input type="text" id="txtConcepto" maxlength="255" autocomplete="off"><label for="txtConcepto">Concepto *</label></div>
                            <div class="input-field col s12 m6"><input type="text" id="txtProveedor" maxlength="100" autocomplete="off"><label for="txtProveedor" id="lblProv">Proveedor</label></div>
                            <div class="input-field col s12 m6"><input type="text" id="txtReferencia" maxlength="60" autocomplete="off"><label for="txtReferencia">Referencia (factura, cheque, boleta)</label></div>
                            <div class="input-field col s12 m6"><select id="selCaja"></select><label>Caja o banco *</label></div>
                            <div class="input-field col s12 m6"><select id="selMetodo"></select><label>Método de pago</label></div>
                            <div class="input-field col s12 m6"><select id="selProyecto"></select><label>Proyecto *</label></div>
                            <div class="input-field col s12 m6"><select id="selEtapa"></select><label>Etapa *</label></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                    </div>
                </div>

                <div id="expModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title">Exportar para el contador</h5>
                        <p class="grey-text" style="margin-top:0;">Se genera un Excel con cuatro hojas: resumen, cajas y bancos (para conciliar), movimientos y recibos de clientes. No depende de los filtros de la pantalla.</p>
                        <div class="row mb-0">
                            <div class="input-field col s6"><input type="date" id="expDesde"><label class="active" for="expDesde">Desde</label></div>
                            <div class="input-field col s6"><input type="date" id="expHasta"><label class="active" for="expHasta">Hasta</label></div>
                        </div>
                        <div style="margin-bottom:10px;">
                            <button type="button" class="btn-small btn-flat grey lighten-3 waves-effect btn-per" data-p="mes">Este mes</button>
                            <button type="button" class="btn-small btn-flat grey lighten-3 waves-effect btn-per" data-p="mesant">Mes anterior</button>
                            <button type="button" class="btn-small btn-flat grey lighten-3 waves-effect btn-per" data-p="anio">Este año</button>
                            <button type="button" class="btn-small btn-flat grey lighten-3 waves-effect btn-per" data-p="anioant">Año anterior</button>
                        </div>
                        <label><input type="checkbox" id="expAnulados" checked><span>Incluir anulados (marcados, no suman)</span></label>
                        <div class="mv-nota">Con los anulados el contador puede revisar el correlativo de recibos.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnDescargar"><i class="bi bi-download"></i> Descargar Excel</button>
                    </div>
                </div>

                <div id="anuModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title">Anular movimiento</h5>
                        <p class="grey-text" style="margin-top:0;" id="lblAnu"></p>
                        <div class="input-field"><input type="text" id="txtMotivo" maxlength="255" autocomplete="off"><label for="txtMotivo">Motivo de la anulación *</label></div>
                        <div class="mv-nota">El movimiento no se borra: queda anulado con su motivo y deja de sumar al saldo.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn red waves-effect waves-light" id="btnAnular"><i class="bi bi-x-circle"></i> Anular</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/MovimientoController.php';
        let puedeRegistrar = false,
            puedeGestionar = false;
        let cat = {
            cuentas: [],
            cajas: [],
            proyectos: [],
            etapas: [],
            metodos: []
        };
        let lista = [];
        let editId = 0,
            anuId = 0,
            guardando = false;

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
        const dinero = n => 'L ' + Number(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const sangria = n => '\u00A0\u00A0'.repeat(Math.max(0, n - 1));
        const hoy = () => {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        };
        const ETQ_METODO = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };

        const modalMv = M.Modal.init(document.getElementById('mvModal'), {
            dismissible: false
        });
        const modalAnu = M.Modal.init(document.getElementById('anuModal'), {
            dismissible: false
        });
        ['fTipo', 'fEstado', 'selTipo'].forEach(refrescarSelect);
        const modalExp = M.Modal.init(document.getElementById('expModal'));
        const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

        $('#btnExportar').on('click', function() {
            $('#expDesde').val($('#fDesde').val() || iso(new Date()));
            $('#expHasta').val($('#fHasta').val() || iso(new Date()));
            M.updateTextFields();
            modalExp.open();
        });
        $('#expModal').on('click', '.btn-per', function() {
            const n = new Date();
            const p = $(this).data('p');
            let d1, d2;
            if (p === 'mes') {
                d1 = new Date(n.getFullYear(), n.getMonth(), 1);
                d2 = n;
            } else if (p === 'mesant') {
                d1 = new Date(n.getFullYear(), n.getMonth() - 1, 1);
                d2 = new Date(n.getFullYear(), n.getMonth(), 0);
            } else if (p === 'anio') {
                d1 = new Date(n.getFullYear(), 0, 1);
                d2 = n;
            } else {
                d1 = new Date(n.getFullYear() - 1, 0, 1);
                d2 = new Date(n.getFullYear() - 1, 11, 31);
            }
            $('#expDesde').val(iso(d1));
            $('#expHasta').val(iso(d2));
            M.updateTextFields();
        });
        $('#btnDescargar').on('click', function() {
            const d1 = $('#expDesde').val();
            const d2 = $('#expHasta').val();
            if (!d1 || !d2) return toast('Indique las fechas del período.');
            if (d1 > d2) return toast('La fecha inicial no puede ser mayor que la final.');
            const $b = $(this).prop('disabled', true);
            const url = '../../reports/contador.php?desde=' + d1 + '&hasta=' + d2 + '&anulados=' + ($('#expAnulados').prop('checked') ? 1 : 0);
            fetch(url, {
                credentials: 'same-origin'
            }).then(async r => {
                const ct = r.headers.get('Content-Type') || '';
                if (!r.ok || ct.indexOf('text/html') === 0) {
                    const t = await r.text();
                    throw new Error(new DOMParser().parseFromString(t, 'text/html').body.textContent.trim() || 'No se pudo generar el archivo.');
                }
                const mm = (r.headers.get('Content-Disposition') || '').match(/filename="([^"]+)"/);
                const b = await r.blob();
                return {
                    b: b,
                    n: mm ? mm[1] : 'contador.xlsx'
                };
            }).then(x => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(x.b);
                a.download = x.n;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(a.href), 4000);
                modalExp.close();
                toast('Archivo generado: ' + x.n);
            }).catch(e => toast(e.message || 'No se pudo generar el archivo.')).finally(() => $b.prop('disabled', false));
        });

        function llenarFiltros() {
            let h = '<option value="">Todas</option>';
            cat.cuentas.forEach(c => {
                h += `<option value="${c.IdCuenta}">${sangria(c.Nivel)}${esc(c.Codigo)} · ${esc(c.Nombre)}</option>`;
            });
            $('#fCuenta').html(h);
            $('#fCaja').html('<option value="">Todas</option>' + cat.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}</option>`).join(''));
            $('#fProyecto').html('<option value="">Todos</option>' + cat.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join(''));
            ['fCuenta', 'fCaja', 'fProyecto'].forEach(refrescarSelect);
        }

        function filtros() {
            return {
                action: 'listar',
                desde: $('#fDesde').val(),
                hasta: $('#fHasta').val(),
                tipo: $('#fTipo').val(),
                cuenta: $('#fCuenta').val() || 0,
                caja: $('#fCaja').val() || 0,
                proyecto: $('#fProyecto').val() || 0,
                estado: $('#fEstado').val(),
                q: $('#txtBuscar').val().trim()
            };
        }

        function cargar() {
            $.getJSON(API, filtros(), function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                lista = r.data;
                const s = r.resumen;
                $('#kpis').html(
                    `<span class="kpi-chip ing">Ingresos<b>${dinero(s.Ingresos)}</b></span>` +
                    `<span class="kpi-chip gas">Gastos<b>${dinero(s.Gastos)}</b></span>` +
                    `<span class="kpi-chip">Neto<b>${dinero(s.Neto)}</b></span>` +
                    `<span class="kpi-chip">Movimientos<b>${s.Total}</b></span>`);
                $('#lblTrunc').toggle(!!r.truncado);
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function pintar() {
            const tbody = $('#dgvDatos tbody');
            if (!lista.length) {
                tbody.html('<tr><td colspan="7" class="vacio"><i class="bi bi-inbox"></i>No hay movimientos con esos filtros.</td></tr>');
                return;
            }
            tbody.html(lista.map(m => {
                const ing = m.TipoMovimiento === 'INGRESO';
                const anul = m.Estado === 'ANULADO';
                const manual = m.IdRecibo === null;
                let acc = '';
                if (!manual) acc = '<span class="chip chip-sm blue lighten-4" title="Nace de un recibo de cliente">Recibo</span>';
                else if (anul) acc = `<span class="mv-sub" title="${esc(m.MotivoAnulacion || '')}">Anulado</span>`;
                else if (puedeGestionar) acc = `<button class="btn-small blue waves-effect waves-light btn-editar" data-id="${m.IdMovimiento}" title="Editar"><i class="bi bi-pencil"></i></button> <button class="btn-small red waves-effect waves-light btn-anular" data-id="${m.IdMovimiento}" title="Anular"><i class="bi bi-x-circle"></i></button>`;
                const sub = [m.Proveedor, m.Referencia ? 'Ref. ' + m.Referencia : '', ETQ_METODO[m.MetodoPago] || ''].filter(Boolean).map(esc).join(' · ');
                return `<tr class="${anul ? 'mv-anulado' : ''}">
                    <td class="nowrap">${esc(m.Fecha)}</td>
                    <td>${esc(m.Concepto)}<div class="mv-sub">${sub}</div></td>
                    <td>${esc(m.CuentaCodigo)} · ${esc(m.CuentaNombre)}</td>
                    <td>${esc(m.CajaNombre || '—')}</td>
                    <td>${esc(m.ProyectoNombre || '—')}${m.EtapaNombre ? '<div class="mv-sub">' + esc(m.EtapaNombre) + '</div>' : ''}</td>
                    <td class="text-right nowrap" style="color:${anul ? '#9e9e9e' : ing ? '#2e7d32' : '#c62828'};"><b>${ing ? '+' : '-'} ${dinero(m.Monto)}</b></td>
                    <td class="text-center nowrap">${acc || '—'}</td></tr>`;
            }).join(''));
        }

        $('#fDesde, #fHasta, #fTipo, #fCuenta, #fCaja, #fProyecto, #fEstado').on('change', cargar);
        let t = null;
        $('#txtBuscar').on('input', () => {
            clearTimeout(t);
            t = setTimeout(cargar, 250);
        });

        function llenarCuentasForm(tipo, sel) {
            let h = '<option value="" disabled selected>Seleccione la cuenta</option>';
            cat.cuentas.forEach(c => {
                if (!c.Activa || !c.Acepta || c.Naturaleza !== tipo) return;
                h += `<option value="${c.IdCuenta}">${esc(c.Codigo)} · ${esc(c.Nombre)}</option>`;
            });
            $('#selCuenta').html(h);
            if (sel) $('#selCuenta').val(String(sel));
            refrescarSelect('selCuenta');
        }

        function llenarEtapas(idProy, sel) {
            const es = cat.etapas.filter(e => e.IdProyecto === idProy);
            let h = '<option value="" disabled selected>Seleccione la etapa</option>';
            es.forEach(e => {
                h += `<option value="${e.IdEtapa}">${esc(e.Nombre)}</option>`;
            });
            $('#selEtapa').html(h).val(sel ? String(sel) : (es.length === 1 ? String(es[0].IdEtapa) : '')).prop('disabled', !idProy);
            refrescarSelect('selEtapa');
        }

        function textoTipo() {
            $('#lblProv').text($('#selTipo').val() === 'INGRESO' ? 'Pagador' : 'Proveedor');
        }

        function abrir(tipo, m) {
            editId = m ? m.IdMovimiento : 0;
            $('#mvTitulo').text(m ? 'Editar movimiento' : (tipo === 'INGRESO' ? 'Nuevo ingreso' : 'Nuevo gasto'));
            $('#selTipo').val(tipo);
            refrescarSelect('selTipo');
            $('#txtFecha').val(m ? m.Fecha : hoy()).attr('max', hoy());
            $('#txtMonto').val(m ? Number(m.Monto).toFixed(2) : '');
            $('#txtConcepto').val(m ? m.Concepto : '');
            $('#txtProveedor').val(m ? m.Proveedor || '' : '');
            $('#txtReferencia').val(m ? m.Referencia || '' : '');
            llenarCuentasForm(tipo, m ? m.IdCuenta : 0);
            let hc = '<option value="" disabled selected>Seleccione</option>' + cat.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)} (${esc(c.Moneda)})</option>`).join('');
            $('#selCaja').html(hc).val(m && m.IdCajaBanco ? String(m.IdCajaBanco) : (cat.cajas.length === 1 ? String(cat.cajas[0].IdCajaBanco) : ''));
            refrescarSelect('selCaja');
            $('#selMetodo').html(cat.metodos.map(x => `<option value="${x}">${ETQ_METODO[x] || x}</option>`).join('')).val(m ? m.MetodoPago : 'EFECTIVO');
            refrescarSelect('selMetodo');
            $('#selProyecto').html('<option value="" disabled selected>Seleccione el proyecto</option>' + cat.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join('')).val(m && m.IdProyecto ? String(m.IdProyecto) : (cat.proyectos.length === 1 ? String(cat.proyectos[0].IdProyecto) : ''));
            refrescarSelect('selProyecto');
            llenarEtapas(parseInt($('#selProyecto').val(), 10) || 0, m ? m.IdEtapa : 0);
            textoTipo();
            M.updateTextFields();
            modalMv.open();
            setTimeout(() => $('#txtMonto').trigger('focus'), 250);
        }

        $('#selTipo').on('change', function() {
            llenarCuentasForm($(this).val(), 0);
            textoTipo();
        });
        $('#selProyecto').on('change', function() {
            llenarEtapas(parseInt($(this).val(), 10) || 0, 0);
        });
        $('#btnNuevoIng').on('click', () => abrir('INGRESO', null));
        $('#btnNuevoGas').on('click', () => abrir('GASTO', null));
        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            const id = $(this).data('id');
            const m = lista.find(x => x.IdMovimiento === id);
            if (m) abrir(m.TipoMovimiento, m);
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#selCuenta').val()) return toast('Seleccione la cuenta contable.');
            if (!$('#txtMonto').val().trim()) return toast('Escriba el monto.');
            if (!$('#txtConcepto').val().trim()) return toast('Escriba el concepto.');
            if (!$('#selCaja').val()) return toast('Seleccione la caja o el banco.');
            if (!$('#selProyecto').val()) return toast('Seleccione el proyecto.');
            if (!$('#selEtapa').val()) return toast('Seleccione la etapa.');
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    id: editId,
                    tipo: $('#selTipo').val(),
                    fecha: $('#txtFecha').val(),
                    monto: $('#txtMonto').val().trim(),
                    cuenta: $('#selCuenta').val(),
                    concepto: $('#txtConcepto').val().trim(),
                    proveedor: $('#txtProveedor').val().trim(),
                    referencia: $('#txtReferencia').val().trim(),
                    caja: $('#selCaja').val(),
                    metodo: $('#selMetodo').val(),
                    proyecto: $('#selProyecto').val(),
                    etapa: $('#selEtapa').val()
                }, function(r) {
                    if (r.success) {
                        modalMv.close();
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo guardar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $('#dgvDatos tbody').on('click', '.btn-anular', function() {
            const id = $(this).data('id');
            const m = lista.find(x => x.IdMovimiento === id);
            if (!m) return;
            anuId = id;
            $('#lblAnu').text(`${m.Fecha} · ${m.Concepto} · ${dinero(m.Monto)}`);
            $('#txtMotivo').val('');
            M.updateTextFields();
            modalAnu.open();
            setTimeout(() => $('#txtMotivo').trigger('focus'), 250);
        });

        $('#btnAnular').on('click', function() {
            if (guardando) return;
            if ($('#txtMotivo').val().trim().length < 5) return toast('Escriba el motivo (mínimo 5 caracteres).');
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'anular',
                    id: anuId,
                    motivo: $('#txtMotivo').val().trim()
                }, function(r) {
                    if (r.success) {
                        modalAnu.close();
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo anular');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al anular')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            puedeRegistrar = !!r.puedeRegistrar;
            puedeGestionar = !!r.puedeGestionar;
            cat = {
                cuentas: r.cuentas,
                cajas: r.cajas,
                proyectos: r.proyectos,
                etapas: r.etapas,
                metodos: r.metodos
            };
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnsNuevo').toggle(puedeRegistrar);
            const d = new Date();
            $('#fDesde').val(d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-01');
            $('#fHasta').val(hoy());
            llenarFiltros();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>