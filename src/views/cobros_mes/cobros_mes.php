<style>
    #cmWrap select {
        display: none !important;
    }

    .cm-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .cm-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .cm-kpis small {
        display: block;
        color: #78909c;
    }

    .cm-kpis b {
        font-size: 1.15rem;
    }

    .cm-kpis .verde {
        background: #e8f5e9;
    }

    .cm-kpis .rojo {
        background: #ffebee;
    }

    .cm-kpis .rojo b {
        color: #c62828;
    }

    .cm-barra {
        background: #eceff1;
        border-radius: 8px;
        height: 14px;
        overflow: hidden;
        margin: 4px 0 14px;
    }

    .cm-barra i {
        display: block;
        height: 100%;
        background: #2e7d32;
        transition: width .3s;
    }

    .cm-mes {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .cm-mes b {
        min-width: 150px;
        text-align: center;
        font-size: 1.15rem;
        text-transform: capitalize;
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

    .vencida-fila td {
        background: #fff5f5;
    }

    .pagada-fila td {
        color: #78909c;
    }
</style>

<div class="row" id="cmWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-calendar-check me-2"></i>Cobros del mes <small class="grey-text" id="lblEmpresa"></small></h3>
                <div class="cm-mes">
                    <button type="button" class="btn-small btn-flat waves-effect" id="btnMesAnt" title="Mes anterior"><i class="bi bi-chevron-left"></i></button>
                    <b id="lblMes"></b>
                    <button type="button" class="btn-small btn-flat waves-effect" id="btnMesSig" title="Mes siguiente"><i class="bi bi-chevron-right"></i></button>
                    <button type="button" class="btn-small btn-flat waves-effect" id="btnMesHoy">Hoy</button>
                </div>
            </div>
            <div class="card-content">
                <div class="cm-kpis" id="cmKpis"></div>
                <div class="cm-barra" title="Avance de la meta del mes"><i id="cmAvance" style="width:0%"></i></div>

                <div class="row filtros-row">
                    <div class="input-field col s12 m5">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Cliente, identidad, contrato o #lote</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fProyecto">
                            <option value="">Todos</option>
                        </select>
                        <label>Proyecto</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <select id="fEstado">
                            <option value="">Todas</option>
                            <option value="PENDIENTE">Pendientes</option>
                            <option value="PARCIAL">Parciales</option>
                            <option value="VENCIDA">Vencidas</option>
                            <option value="PAGADA">Pagadas</option>
                        </select>
                        <label>Estado de la cuota</label>
                    </div>
                    <div class="col s12 m2" style="padding-top:14px;">
                        <button type="button" class="btn-flat waves-effect" id="btnLimpiar"><i class="bi bi-eraser"></i> Limpiar</button>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Vence</th>
                                <th>Cliente</th>
                                <th>Contrato</th>
                                <th class="text-center">Cuota</th>
                                <th class="text-end">A cobrar</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Pendiente</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center" style="margin-top:8px;">
                    <span class="grey-text" id="lblPag"></span>
                    <div>
                        <button type="button" class="btn-small btn-flat waves-effect" id="btnAnt"><i class="bi bi-chevron-left"></i> Anterior</button>
                        <button type="button" class="btn-small btn-flat waves-effect" id="btnSig">Siguiente <i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CobrosMesController.php';
        const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        const ESTADOS = {
            PAGADA: ['Pagada', 'green lighten-4'],
            PARCIAL: ['Parcial', 'amber lighten-4'],
            VENCIDA: ['Vencida', 'red lighten-4'],
            PENDIENTE: ['Pendiente', 'blue lighten-4']
        };
        let mes = '',
            mesActual = '',
            pagina = 1,
            paginas = 1,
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
        const num = v => parseFloat(v) || 0;
        const dinero = n => 'L ' + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#cmWrap select'));

        function mover(delta) {
            const [a, m] = mes.split('-').map(Number);
            const d = new Date(a, m - 1 + delta, 1);
            mes = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            pagina = 1;
            cargar();
        }

        function pintar(r) {
            mes = r.mes;
            const [a, m] = r.mes.split('-').map(Number);
            $('#lblMes').text(MESES[m - 1] + ' ' + a);
            const s = r.resumen;
            $('#cmKpis').html(
                `<div><small>Meta del mes (${s.Cuotas} cuotas)</small><b>${dinero(s.Meta)}</b></div>` +
                `<div class="verde"><small>Cobrado de la meta (${s.Pagadas} pagadas)</small><b>${dinero(s.Cobrado)}</b></div>` +
                `<div><small>Pendiente por cobrar</small><b>${dinero(s.Pendiente)}</b></div>` +
                `<div class="${s.Vencidas ? 'rojo' : ''}"><small>Vencido (${s.Vencidas} cuotas)</small><b>${dinero(s.MontoVencido)}</b></div>` +
                `<div class="verde"><small>Recaudado en el mes (todos los recibos)</small><b>${dinero(s.RecaudadoMes)}</b></div>` +
                `<div><small>Cumplimiento</small><b>${num(s.Porcentaje).toFixed(1)} %</b></div>`);
            $('#cmAvance').css('width', Math.min(100, num(s.Porcentaje)) + '%');
            const tbody = $('#dgvDatos tbody');
            if (!r.data.length) {
                tbody.html('<tr><td colspan="9" class="res-vacio"><i class="bi bi-calendar-x"></i>No hay cuotas con esos filtros en este mes.</td></tr>');
            } else {
                tbody.html(r.data.map(p => {
                    const e = ESTADOS[p.Estado] || [p.Estado, ''];
                    return `<tr class="${p.Estado === 'VENCIDA' ? 'vencida-fila' : (p.Estado === 'PAGADA' ? 'pagada-fila' : '')}">
                        <td>${fecha(p.Vence)}</td>
                        <td><b>${esc(p.Cliente)}</b><br><small class="grey-text">${esc(p.Identificacion)}${p.Telefono ? ' · ' + esc(p.Telefono) : ''}</small></td>
                        <td>${esc(p.NoContrato)}<br><small class="grey-text">${esc(p.Inmueble)} · ${esc(p.Proyecto)}</small></td>
                        <td class="text-center">${esc(p.Cuota)}</td>
                        <td class="text-end">${dinero(p.Programado)}</td>
                        <td class="text-end">${dinero(p.Pagado)}</td>
                        <td class="text-end"><b>${dinero(p.Pendiente)}</b></td>
                        <td class="text-center"><span class="chip chip-sm ${e[1]}">${e[0]}</span></td>
                        <td class="text-center nowrap">${p.Estado === 'PAGADA' ? '' : `<button class="btn-small green waves-effect waves-light btn-cobrar" data-id="${p.IdContrato}" title="Cobrar"><i class="bi bi-cash-coin"></i> Cobrar</button>`}</td></tr>`;
                }).join(''));
            }
            pagina = r.pagina;
            paginas = r.paginas;
            $('#lblPag').text(`${r.registros} cuota(s) · página ${r.pagina} de ${r.paginas}`);
            $('#btnAnt').prop('disabled', pagina <= 1);
            $('#btnSig').prop('disabled', pagina >= paginas);
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                mes: mes,
                q: $('#fQ').val().trim(),
                proyecto: $('#fProyecto').val(),
                estado: $('#fEstado').val(),
                pagina: pagina
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar'));
            });
        }

        function nueva() {
            pagina = 1;
            cargar();
        }
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(nueva, 300);
        });
        $('#fProyecto, #fEstado').on('change', nueva);
        $('#btnLimpiar').on('click', () => {
            $('#fQ').val('');
            $('#fProyecto, #fEstado').val('');
            refrescarSelect();
            M.updateTextFields();
            nueva();
        });
        $('#btnMesAnt').on('click', () => mover(-1));
        $('#btnMesSig').on('click', () => mover(1));
        $('#btnMesHoy').on('click', () => {
            mes = mesActual;
            nueva();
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
        $('#dgvDatos tbody').on('click', '.btn-cobrar', function() {
            const id = $(this).data('id');
            if (typeof irA === 'function') irA('cobrar/' + id);
            else window.location.href = 'cobrar/' + id;
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            mes = mesActual = r.mes;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $.getJSON(API, {
                action: 'filtros'
            }, function(f) {
                if (f.success) $('#fProyecto').append(f.data.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join(''));
                refrescarSelect();
                cargar();
            });
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>