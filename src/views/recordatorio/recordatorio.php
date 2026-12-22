<style>
    #rcWrap select {
        display: none !important;
    }

    .rc-layout {
        display: flex;
        gap: 24px;
        flex-wrap: wrap;
    }

    .rc-cal {
        flex: 1 1 640px;
        min-width: 0;
    }

    .rc-lado {
        flex: 0 0 260px;
    }

    .rc-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
    }

    .rc-nav {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .rc-nav b {
        min-width: 170px;
        text-align: center;
        font-size: 1.25rem;
        text-transform: capitalize;
    }

    .rc-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        border-top: 1px solid #eceff1;
        border-left: 1px solid #eceff1;
    }

    .rc-dow {
        font-size: .72rem;
        color: #78909c;
        text-align: center;
        padding: 6px 0;
        border-right: 1px solid #eceff1;
        border-bottom: 1px solid #eceff1;
        background: #fafafa;
    }

    .rc-dia {
        min-height: 92px;
        border-right: 1px solid #eceff1;
        border-bottom: 1px solid #eceff1;
        padding: 3px 4px;
        cursor: pointer;
        overflow: hidden;
    }

    .rc-dia:hover {
        background: #f5f9ff;
    }

    .rc-dia.fuera {
        background: #fafafa;
        color: #b0bec5;
    }

    .rc-num {
        font-size: .8rem;
        display: inline-block;
        min-width: 22px;
        height: 22px;
        line-height: 22px;
        text-align: center;
        border-radius: 50%;
    }

    .rc-dia.hoy .rc-num {
        background: #16a34a;
        color: #fff;
        font-weight: 700;
    }

    .rc-ev {
        display: block;
        font-size: .72rem;
        line-height: 1.25;
        padding: 1px 5px;
        margin-top: 2px;
        border-radius: 4px;
        background: #e3f2fd;
        color: #0d47a1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        cursor: pointer;
    }

    .rc-ev.COMPLETADO {
        background: #e8f5e9;
        color: #1b5e20;
    }

    .rc-ev.CANCELADO {
        background: #eceff1;
        color: #78909c;
        text-decoration: line-through;
    }

    .rc-ev.proy {
        opacity: .6;
        border: 1px dashed #90caf9;
    }

    .rc-mas {
        font-size: .7rem;
        color: #546e7a;
        margin-top: 2px;
    }

    .rc-prox h6 {
        font-weight: 700;
        margin: 0 0 8px;
    }

    .rc-prox .it {
        padding: 6px 0;
        border-bottom: 1px solid #eceff1;
        cursor: pointer;
    }

    .rc-prox .it small {
        display: block;
        color: #78909c;
    }

    .rc-vacio {
        color: #90a4ae;
        font-size: .9rem;
    }

    .rc-env {
        font-size: .82rem;
        color: #546e7a;
    }

    .rc-env div {
        padding: 2px 0;
    }

    @media (max-width: 700px) {
        .rc-dia {
            min-height: 64px;
        }

        .rc-lado {
            flex: 1 1 100%;
        }

        .rc-ev {
            font-size: .62rem;
        }
    }
</style>

<div class="row" id="rcWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-bell me-2"></i>Recordatorios <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn-flat waves-effect" id="btnProbar" title="Enviar un correo de prueba a su dirección"><i class="bi bi-envelope-check"></i> Probar correo</button>
            </div>
            <div class="card-content">
                <div class="rc-layout">
                    <div class="rc-cal">
                        <div class="rc-top">
                            <div class="rc-nav">
                                <button type="button" class="btn-small btn-flat waves-effect" id="btnAnt"><i class="bi bi-chevron-left"></i></button>
                                <b id="lblMes"></b>
                                <button type="button" class="btn-small btn-flat waves-effect" id="btnSig"><i class="bi bi-chevron-right"></i></button>
                                <button type="button" class="btn-small btn-flat waves-effect" id="btnHoy">Hoy</button>
                            </div>
                            <button type="button" class="btn green waves-effect waves-light" id="btnNuevo"><i class="bi bi-plus-lg"></i> Nuevo recordatorio</button>
                        </div>
                        <div class="rc-grid" id="rcGrid"></div>
                    </div>
                    <div class="rc-lado rc-prox">
                        <h6>Próximos</h6>
                        <div id="rcProx"></div>
                    </div>
                </div>
            </div>
        </div>

        <div id="rcModal" class="modal modal-fixed-footer" style="max-width:620px;">
            <div class="modal-content">
                <h5 id="mTitulo">Nuevo recordatorio</h5>
                <div class="row" style="margin-bottom:0;">
                    <div class="input-field col s12">
                        <input type="text" id="mTit" maxlength="120" autocomplete="off">
                        <label for="mTit">Título</label>
                    </div>
                    <div class="input-field col s12">
                        <textarea id="mDesc" class="materialize-textarea" maxlength="1000"></textarea>
                        <label for="mDesc">Descripción (opcional)</label>
                    </div>
                    <div class="input-field col s6">
                        <input type="date" id="mFecha">
                        <label for="mFecha" class="active">Fecha</label>
                    </div>
                    <div class="input-field col s6">
                        <input type="time" id="mHora" value="08:00">
                        <label for="mHora" class="active">Hora</label>
                    </div>
                    <div class="input-field col s6">
                        <select id="mAnticipo">
                            <option value="0">A la hora indicada</option>
                            <option value="15">15 minutos antes</option>
                            <option value="30">30 minutos antes</option>
                            <option value="60">1 hora antes</option>
                            <option value="120">2 horas antes</option>
                            <option value="1440">1 día antes</option>
                            <option value="2880">2 días antes</option>
                            <option value="10080">1 semana antes</option>
                        </select>
                        <label>Enviar correo</label>
                    </div>
                    <div class="input-field col s6">
                        <select id="mRep">
                            <option value="NINGUNA">No se repite</option>
                            <option value="DIARIA">Todos los días</option>
                            <option value="SEMANAL">Cada semana</option>
                            <option value="MENSUAL">Cada mes</option>
                            <option value="ANUAL">Cada año</option>
                        </select>
                        <label>Repetición</label>
                    </div>
                    <div class="input-field col s12">
                        <input type="text" id="mDest" maxlength="590" autocomplete="off">
                        <label for="mDest" id="lblDest">Correos destinatarios (separados por coma)</label>
                    </div>
                    <div class="col s12 rc-env" id="mEstado"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat red-text waves-effect left" id="btnEliminar"><i class="bi bi-trash"></i> Eliminar</button>
                <button type="button" class="btn-flat waves-effect left" id="btnCancelarRec">Cancelar recordatorio</button>
                <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/RecordatorioController.php';
        const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        const DOW = ['DOM', 'LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB'];
        const ESTADO_TXT = {
            ACTIVO: 'Pendiente de envío',
            COMPLETADO: 'Enviado',
            CANCELADO: 'Cancelado'
        };
        let mes = '',
            mesActual = '',
            hoy = '',
            items = [],
            correoPropio = '',
            editando = 0,
            enviando = false;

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
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#rcWrap select'));
        const hora12 = h => {
            const [H, m] = h.split(':').map(Number);
            return (H % 12 || 12) + ':' + String(m).padStart(2, '0') + (H < 12 ? ' a. m.' : ' p. m.');
        };
        const fechaCorta = f => {
            const [a, m, d] = f.split('-').map(Number);
            return d + ' ' + MESES[m - 1].slice(0, 3) + ' ' + a;
        };

        const modal = M.Modal.init(document.getElementById('rcModal'), {
            dismissible: true
        });

        function dibujar() {
            const [a, m] = mes.split('-').map(Number);
            $('#lblMes').text(MESES[m - 1] + ' ' + a);
            const primero = new Date(a, m - 1, 1);
            const inicio = new Date(a, m - 1, 1 - primero.getDay());
            const filas = Math.ceil((primero.getDay() + new Date(a, m, 0).getDate()) / 7);
            const porDia = {};
            items.forEach(i => {
                (porDia[i.Fecha] = porDia[i.Fecha] || []).push(i);
            });
            let h = DOW.map(d => `<div class="rc-dow">${d}</div>`).join('');
            for (let n = 0; n < filas * 7; n++) {
                const d = new Date(inicio.getFullYear(), inicio.getMonth(), inicio.getDate() + n);
                const f = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
                const ev = porDia[f] || [];
                h += `<div class="rc-dia ${d.getMonth() !== m - 1 ? 'fuera' : ''} ${f === hoy ? 'hoy' : ''}" data-f="${f}"><span class="rc-num">${d.getDate()}</span>` +
                    ev.slice(0, 3).map(i => `<span class="rc-ev ${i.Estado} ${i.Proyectado ? 'proy' : ''}" data-id="${i.IdRecordatorio}" title="${esc(i.Titulo)} · ${hora12(i.Hora)}">${hora12(i.Hora).replace(/ [ap]\. m\./, '')} ${esc(i.Titulo)}</span>`).join('') +
                    (ev.length > 3 ? `<div class="rc-mas">+${ev.length - 3} más</div>` : '') + '</div>';
            }
            $('#rcGrid').html(h);
        }

        function dibujarProximos(l) {
            $('#rcProx').html(l.length ? l.map(p => `<div class="it" data-id="${p.IdRecordatorio}"><b>${esc(p.Titulo)}</b><small>${fechaCorta(p.Fecha)} · ${hora12(p.Hora)}${p.Repeticion !== 'NINGUNA' ? ' · se repite' : ''}</small></div>`).join('') :
                '<div class="rc-vacio">No tienes recordatorios próximos.</div>');
        }

        function cargar() {
            $.getJSON(API, {
                action: 'mes',
                mes: mes
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                mes = r.mes;
                items = r.items;
                dibujar();
                dibujarProximos(r.proximos);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los recordatorios')));
        }

        function mover(delta) {
            const [a, m] = mes.split('-').map(Number);
            const d = new Date(a, m - 1 + delta, 1);
            mes = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            cargar();
        }

        function abrirNuevo(fecha) {
            editando = 0;
            $('#mTitulo').text('Nuevo recordatorio');
            $('#mTit, #mDesc').val('');
            $('#mFecha').val(fecha && fecha >= hoy ? fecha : hoy);
            $('#mHora').val('08:00');
            $('#mAnticipo').val('0');
            $('#mRep').val('NINGUNA');
            $('#mDest').val(correoPropio);
            $('#mEstado').empty();
            $('#btnEliminar, #btnCancelarRec').hide();
            refrescarSelect();
            M.updateTextFields();
            M.textareaAutoResize(document.getElementById('mDesc'));
            modal.open();
            $('#mTit').trigger('focus');
        }

        function abrirEditar(id) {
            $.getJSON(API, {
                action: 'ver',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo abrir');
                const d = r.data;
                editando = d.IdRecordatorio;
                $('#mTitulo').text('Recordatorio');
                $('#mTit').val(d.Titulo);
                $('#mDesc').val(d.Descripcion || '');
                $('#mFecha').val(d.Fecha);
                $('#mHora').val(d.Hora);
                $('#mAnticipo').val(String(d.AnticipoMin));
                $('#mRep').val(d.Repeticion);
                $('#mDest').val(d.Destinatarios);
                let e = `<div><b>Estado:</b> ${ESTADO_TXT[d.Estado] || d.Estado}</div>`;
                if (d.UltimoError) e += `<div class="red-text">Último error: ${esc(d.UltimoError)}</div>`;
                if (d.Estado !== 'ACTIVO') e += '<div class="grey-text">Al guardar con una fecha futura se vuelve a activar.</div>';
                e += (d.Envios || []).map(v => `<div>${v.Resultado === 'ENVIADO' ? '<i class="bi bi-check-circle green-text"></i>' : '<i class="bi bi-x-circle red-text"></i>'} ${esc(v.FechaEnvio)} · ${esc(v.Detalle || '')}</div>`).join('');
                $('#mEstado').html(e);
                $('#btnEliminar').show();
                $('#btnCancelarRec').toggle(d.Estado === 'ACTIVO');
                refrescarSelect();
                M.updateTextFields();
                M.textareaAutoResize(document.getElementById('mDesc'));
                modal.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al abrir el recordatorio')));
        }

        function accion(nombre, msgOk) {
            $.post(API, {
                action: nombre,
                id: editando
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo completar');
                toast(r.msg || msgOk);
                modal.close();
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error en la operación')));
        }

        $('#btnAnt').on('click', () => mover(-1));
        $('#btnSig').on('click', () => mover(1));
        $('#btnHoy').on('click', () => {
            mes = mesActual;
            cargar();
        });
        $('#btnNuevo').on('click', () => abrirNuevo(hoy));
        $('#rcGrid').on('click', '.rc-ev', function(e) {
            e.stopPropagation();
            abrirEditar($(this).data('id'));
        });
        $('#rcGrid').on('click', '.rc-dia', function() {
            abrirNuevo($(this).data('f'));
        });
        $('#rcProx').on('click', '.it', function() {
            abrirEditar($(this).data('id'));
        });
        $('#btnEliminar').on('click', () => {
            if (confirm('¿Eliminar este recordatorio definitivamente?')) accion('eliminar', 'Recordatorio eliminado.');
        });
        $('#btnCancelarRec').on('click', () => accion('cancelar', 'Recordatorio cancelado.'));
        $('#btnGuardar').on('click', function() {
            const $b = $(this);
            $b.prop('disabled', true);
            $.post(API, {
                action: 'guardar',
                IdRecordatorio: editando,
                Titulo: $('#mTit').val(),
                Descripcion: $('#mDesc').val(),
                Fecha: $('#mFecha').val(),
                Hora: $('#mHora').val(),
                AnticipoMin: $('#mAnticipo').val(),
                Repeticion: $('#mRep').val(),
                Destinatarios: $('#mDest').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg || 'Guardado');
                modal.close();
                const f = $('#mFecha').val();
                if (f) mes = f.slice(0, 7);
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => $b.prop('disabled', false));
        });
        $('#btnProbar').on('click', function() {
            if (enviando) return;
            let destino = correoPropio;
            if (!destino) {
                destino = (window.prompt('Su usuario no tiene correo registrado. ¿A qué correo envío la prueba?', '') || '').trim();
                if (!destino) return;
            }
            enviando = true;
            toast('Enviando correo de prueba…');
            $.post(API, {
                action: 'probarCorreo',
                correo: destino
            }, function(r) {
                toast(r.success ? r.msg : (r.error || 'No se pudo enviar'));
            }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo enviar el correo de prueba'))).always(() => {
                enviando = false;
            });
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            mes = mesActual = r.mes;
            hoy = r.hoy;
            correoPropio = r.correo || '';
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            if (r.esAdmin) $('#lblDest').text('Correos destinatarios (separados por coma) · como administrador ve los de todos');
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>