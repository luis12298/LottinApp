<style>
    #caiWrap select {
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

    .alerta-cai {
        border-left: 4px solid #1e88e5;
        background: #e3f2fd;
        border-radius: 4px;
        padding: 8px 14px;
        margin-bottom: 8px;
    }

    .alerta-cai.rojo {
        border-color: #c62828;
        background: #ffebee;
    }

    .alerta-cai.naranja {
        border-color: #ef6c00;
        background: #fff3e0;
    }

    .sig-card {
        display: inline-block;
        vertical-align: top;
        min-width: 270px;
        margin: 0 10px 10px 0;
        padding: 10px 14px;
        border-radius: 6px;
        background: #e8f5e9;
    }

    .sig-card small {
        display: block;
        color: #607d8b;
    }

    .sig-card b {
        font-size: 1.15rem;
        letter-spacing: .3px;
    }

    .barra-cai {
        height: 8px;
        border-radius: 4px;
        background: #e0e0e0;
        overflow: hidden;
        min-width: 110px;
    }

    .barra-cai div {
        height: 100%;
        background: #43a047;
    }

    .barra-cai.alta div {
        background: #ef6c00;
    }

    .cai-sub {
        font-size: 12px;
        color: #78909c;
    }

    .cai-anulado td {
        color: #9e9e9e;
    }

    .cai-codigo {
        font-family: monospace;
        font-size: 13px;
        white-space: nowrap;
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

    .prev-rango {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 12px;
        margin: 4px 0 10px;
        min-height: 40px;
        font-size: 13px;
    }

    .prev-rango.mal {
        background: #ffebee;
        color: #c62828;
    }

    .prev-rango span.dato {
        display: inline-block;
        margin-right: 16px;
    }

    .prev-rango span.dato small {
        display: block;
        color: #90a4ae;
        text-transform: uppercase;
        font-size: 10px;
    }

    .nota-cai {
        font-size: 12px;
        color: #78909c;
        margin: 2px 0 8px;
    }
</style>

<div class="row" id="caiWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="fa-solid fa-file-invoice me-2"></i>CAI y rangos autorizados <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn green waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nuevo CAI</button>
            </div>
            <div class="card-content">
                <div id="alertas"></div>
                <div id="kpis"></div>

                <div id="boxSig" style="display:none;margin-bottom:6px;">
                    <h6 style="margin:6px 0;"><b>Próximo número a emitir</b></h6>
                    <div id="siguientes"></div>
                </div>

                <div class="row" style="margin-bottom:0;">
                    <div class="input-field col s12 m3"><select id="fEstado">
                            <option value="">Todos</option>
                            <option value="VIGENTE">Vigentes</option>
                            <option value="AGOTADO">Agotados</option>
                            <option value="VENCIDO">Vencidos</option>
                            <option value="ANULADO">Anulados</option>
                        </select><label>Estado</label></div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Estado</th>
                                <th>CAI</th>
                                <th>Rango autorizado</th>
                                <th>Uso</th>
                                <th>Siguiente</th>
                                <th>Fecha límite de emisión</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div id="caiModal" class="modal modal-md modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="caiTitulo">Nuevo CAI</h5>
                        <div class="row mb-0">
                            <div class="input-field col s12"><input type="text" id="txtCodigo" maxlength="40" autocomplete="off" style="font-family:monospace;"><label for="txtCodigo">CAI autorizado por el SAR *</label></div>
                            <div class="input-field col s12 m6"><input type="text" id="txtInicial" maxlength="19" inputmode="numeric" autocomplete="off" style="font-family:monospace;"><label for="txtInicial">Rango inicial * (000-001-01-00000001)</label></div>
                            <div class="input-field col s12 m6"><input type="text" id="txtFinal" maxlength="19" inputmode="numeric" autocomplete="off" style="font-family:monospace;"><label for="txtFinal">Rango final * (000-001-01-00000500)</label></div>
                            <div class="col s12">
                                <div class="prev-rango" id="prevRango">Escriba el rango inicial y final tal como aparecen en la autorización del SAR.</div>
                            </div>
                            <div class="input-field col s12 m6"><input type="date" id="txtAut"><label class="active" for="txtAut">Fecha de autorización *</label></div>
                            <div class="input-field col s12 m6"><input type="date" id="txtVence"><label class="active" for="txtVence">Fecha límite de emisión *</label></div>
                            <div class="input-field col s12" id="rowUltimo"><input type="text" id="txtUltimo" maxlength="19" autocomplete="off" style="font-family:monospace;"><label for="txtUltimo">Último número ya emitido con este CAI (opcional)</label>
                                <div class="nota-cai">Solo si ya usó parte del rango en otro sistema o talonario. Puede escribir el número completo o solo el correlativo.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                    </div>
                </div>

                <div id="anuModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title">Anular CAI</h5>
                        <p class="grey-text" style="margin-top:0;" id="lblAnu"></p>
                        <div class="input-field"><input type="text" id="txtMotivo" maxlength="255" autocomplete="off"><label for="txtMotivo">Motivo de la anulación *</label></div>
                        <div class="nota-cai">El CAI no se borra: queda anulado, deja de usarse para emitir y se conserva como respaldo.</div>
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
        const API = '../../controllers/CaiController.php';
        let puedeGestionar = false;
        let lista = [];
        let editId = 0;
        let anuId = 0;
        let guardando = false;
        let hoyIso = '';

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
            displayLength: 4000
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const i = M.FormSelect.getInstance(el);
            if (i) i.destroy();
            M.FormSelect.init(el);
        };
        const miles = n => Number(n).toLocaleString('en-US');
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };
        const ESTADO = {
            VIGENTE: ['Vigente', 'green lighten-4'],
            AGOTADO: ['Agotado', 'grey lighten-2'],
            VENCIDO: ['Vencido', 'red lighten-4'],
            ANULADO: ['Anulado', 'grey lighten-2']
        };

        const modalCai = M.Modal.init(document.getElementById('caiModal'), {
            dismissible: false
        });
        const modalAnu = M.Modal.init(document.getElementById('anuModal'), {
            dismissible: false
        });
        refrescarSelect('fEstado');

        function maskNum(v) {
            const d = String(v).replace(/\D/g, '').slice(0, 16);
            let o = d.slice(0, 3);
            if (d.length > 3) o += '-' + d.slice(3, 6);
            if (d.length > 6) o += '-' + d.slice(6, 8);
            if (d.length > 8) o += '-' + d.slice(8);
            return o;
        }

        function maskCai(v) {
            const h = String(v).toUpperCase().replace(/[^0-9A-F]/g, '').slice(0, 32);
            const p = [6, 6, 6, 6, 6, 2];
            const out = [];
            let i = 0;
            p.forEach(n => {
                if (h.length > i) {
                    out.push(h.substr(i, n));
                    i += n;
                }
            });
            return out.join('-');
        }

        function parteNum(t) {
            const m = String(t).match(/^(\d{3})-(\d{3})-(\d{2})-(\d{8})$/);
            return m ? {
                est: m[1],
                punto: m[2],
                tipo: m[3],
                n: parseInt(m[4], 10)
            } : null;
        }

        function prevRango() {
            const a = parteNum($('#txtInicial').val());
            const b = parteNum($('#txtFinal').val());
            const $p = $('#prevRango').removeClass('mal');
            if (!a || !b) return $p.text('Escriba el rango inicial y final tal como aparecen en la autorización del SAR.');
            if (a.est !== b.est || a.punto !== b.punto || a.tipo !== b.tipo) return $p.addClass('mal').text('El rango inicial y final deben tener el mismo establecimiento, punto de emisión y tipo.');
            if (b.n < a.n || a.n < 1) return $p.addClass('mal').text('El rango final debe ser mayor o igual al inicial.');
            const tipo = a.tipo === '01' ? 'Factura' : 'Tipo ' + a.tipo;
            $p.html(`<span class="dato"><small>Establecimiento</small>${a.est}</span><span class="dato"><small>Punto de emisión</small>${a.punto}</span><span class="dato"><small>Documento</small>${a.tipo} · ${tipo}</span><span class="dato"><small>Documentos autorizados</small><b>${miles(b.n - a.n + 1)}</b></span>`);
        }

        $('#txtCodigo').on('input', function() {
            $(this).val(maskCai($(this).val()));
        });
        $('#txtInicial, #txtFinal, #txtUltimo').on('input', function() {
            const v = $(this).val();
            if ($(this).attr('id') === 'txtUltimo' && /^\d{1,8}$/.test(v.replace(/\s/g, ''))) return;
            $(this).val(maskNum(v));
            prevRango();
        });

        function cargar() {
            $.getJSON(API, {
                action: 'listar',
                estado: $('#fEstado').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                lista = r.data;
                $('#alertas').html(r.alertas.map(a => `<div class="alerta-cai ${a.nivel}"><i class="bi bi-exclamation-triangle"></i> ${esc(a.texto)}</div>`).join(''));
                const s = r.resumen;
                $('#kpis').html(
                    `<span class="kpi-chip">CAI vigentes<b>${s.Vigentes}</b></span>` +
                    `<span class="kpi-chip">Documentos disponibles<b>${miles(s.Disponibles)}</b></span>` +
                    `<span class="kpi-chip">Próximo vencimiento<b>${s.ProximoVencimiento ? fecha(s.ProximoVencimiento) : '—'}</b></span>`);
                $('#boxSig').toggle(r.siguientes.length > 0);
                $('#siguientes').html(r.siguientes.map(x => `<div class="sig-card"><small>${esc(x.TipoNombre)} · quedan ${miles(x.Restantes)} · vence ${fecha(x.FechaVencimiento)}</small><b class="cai-codigo">${esc(x.Siguiente)}</b></div>`).join(''));
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function pintar() {
            const tb = $('#dgvDatos tbody');
            if (!lista.length) {
                tb.html('<tr><td colspan="7" class="vacio"><i class="bi bi-inbox"></i>No hay CAI registrados con ese filtro.</td></tr>');
                return;
            }
            tb.html(lista.map(c => {
                const e = ESTADO[c.Estado] || [c.Estado, ''];
                let chips = `<span class="chip chip-sm ${e[1]}">${e[0]}</span>`;
                if (c.PorVencer) chips += ' <span class="chip chip-sm orange lighten-4">Por vencer</span>';
                if (c.Pocos) chips += ' <span class="chip chip-sm orange lighten-4">Pocos números</span>';
                let acc = '';
                if (puedeGestionar) {
                    if (c.Editable) acc += `<button class="btn-small blue waves-effect waves-light btn-editar" data-id="${c.IdCai}" title="Editar"><i class="bi bi-pencil"></i></button> <button class="btn-small grey darken-1 waves-effect waves-light btn-eliminar" data-id="${c.IdCai}" title="Eliminar"><i class="bi bi-trash"></i></button> `;
                    if (c.Estado !== 'ANULADO') acc += `<button class="btn-small red waves-effect waves-light btn-anular" data-id="${c.IdCai}" title="Anular"><i class="bi bi-x-circle"></i></button>`;
                }
                const dias = c.Estado === 'VIGENTE' ? (c.Dias <= 0 ? 'vence hoy' : 'faltan ' + c.Dias + ' días') : '';
                return `<tr class="${c.Estado === 'ANULADO' ? 'cai-anulado' : ''}">
                    <td>${chips}</td>
                    <td><span class="cai-codigo">${esc(c.CodigoCAI)}</span><div class="cai-sub">${esc(c.TipoDocumento)} · ${esc(c.TipoNombre)} · autorizado ${fecha(c.FechaAutorizacion)}</div></td>
                    <td class="cai-codigo">${esc(c.Inicial)}<br>${esc(c.Final)}</td>
                    <td><div class="barra-cai ${c.Pct >= 90 ? 'alta' : ''}"><div style="width:${Math.min(100, c.Pct)}%"></div></div><div class="cai-sub">${miles(c.Emitidos)} de ${miles(c.Total)} · quedan ${miles(c.Restantes)}</div></td>
                    <td class="cai-codigo">${c.Siguiente ? esc(c.Siguiente) : '—'}</td>
                    <td class="nowrap">${fecha(c.FechaVencimiento)}<div class="cai-sub">${dias}</div></td>
                    <td class="text-center nowrap">${acc || '—'}</td></tr>`;
            }).join(''));
        }

        $('#fEstado').on('change', cargar);

        function abrir(c) {
            editId = c ? c.IdCai : 0;
            $('#caiTitulo').text(c ? 'Editar CAI' : 'Nuevo CAI');
            $('#txtCodigo').val(c ? c.CodigoCAI : '');
            $('#txtInicial').val(c ? c.Inicial : '');
            $('#txtFinal').val(c ? c.Final : '');
            $('#txtAut').val(c ? c.FechaAutorizacion : '').attr('max', hoyIso);
            $('#txtVence').val(c ? c.FechaVencimiento : '');
            $('#txtUltimo').val('');
            $('#rowUltimo').toggle(!c);
            prevRango();
            M.updateTextFields();
            modalCai.open();
            setTimeout(() => $('#txtCodigo').trigger('focus'), 250);
        }

        $('#btnNuevo').on('click', () => abrir(null));
        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            const c = lista.find(x => x.IdCai === $(this).data('id'));
            if (c) abrir(c);
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#txtCodigo').val().trim()) return toast('Escriba el CAI autorizado por el SAR.');
            if (!parteNum($('#txtInicial').val()) || !parteNum($('#txtFinal').val())) return toast('Escriba el rango inicial y final completos (000-001-01-00000001).');
            if (!$('#txtAut').val() || !$('#txtVence').val()) return toast('Indique la fecha de autorización y la fecha límite de emisión.');
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    id: editId,
                    codigo: $('#txtCodigo').val().trim(),
                    inicial: $('#txtInicial').val().trim(),
                    final: $('#txtFinal').val().trim(),
                    fechaAutorizacion: $('#txtAut').val(),
                    fechaVencimiento: $('#txtVence').val(),
                    ultimo: $('#txtUltimo').val().trim()
                }, function(r) {
                    if (r.success) {
                        modalCai.close();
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
            const c = lista.find(x => x.IdCai === $(this).data('id'));
            if (!c) return;
            anuId = c.IdCai;
            $('#lblAnu').text(`${c.CodigoCAI} · ${c.Inicial} al ${c.Final}` + (c.Emitidos > 0 ? ` · ya se emitieron ${miles(c.Emitidos)} documentos` : ''));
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

        $('#dgvDatos tbody').on('click', '.btn-eliminar', function() {
            const c = lista.find(x => x.IdCai === $(this).data('id'));
            if (!c || !confirm(`¿Eliminar el CAI ${c.CodigoCAI}? Solo es posible porque aún no emitió ningún documento.`)) return;
            $.post(API, {
                action: 'eliminar',
                id: c.IdCai
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    cargar();
                } else toast(r.error || 'No se pudo eliminar');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al eliminar')));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            puedeGestionar = !!r.puedeGestionar;
            hoyIso = r.hoy;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnNuevo').toggle(puedeGestionar);
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>