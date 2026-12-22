<style>
    #moWrap select {
        display: none !important;
    }

    .mo-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 12px;
    }

    .mo-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 150px;
    }

    .mo-kpis small {
        display: block;
        color: #78909c;
    }

    .mo-kpis b {
        font-size: 1.15rem;
    }

    .mo-kpis .rojo {
        background: #ffebee;
    }

    .mo-kpis .rojo b {
        color: #c62828;
    }

    .mo-kpis .rango {
        cursor: pointer;
        border: 2px solid transparent;
    }

    .mo-kpis .rango.activo {
        border-color: #1976d2;
        background: #e3f2fd;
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

    .dias {
        font-weight: 700;
    }

    .dias.d1 {
        color: #ef6c00;
    }

    .dias.d2 {
        color: #e53935;
    }

    .dias.d3 {
        color: #b71c1c;
    }
</style>

<div class="row" id="moWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-exclamation-triangle me-2"></i>Morosos <small class="grey-text" id="lblEmpresa"></small></h3>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m5">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Cliente, identidad, teléfono, contrato o #lote</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fProyecto">
                            <option value="">Todos</option>
                        </select>
                        <label>Proyecto</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <select id="fCuotas">
                            <option value="">Cualquiera</option>
                            <option value="2">2 o más</option>
                            <option value="3">3 o más</option>
                            <option value="6">6 o más</option>
                        </select>
                        <label>Cuotas atrasadas</label>
                    </div>
                    <div class="col s12 m2" style="padding-top:14px;">
                        <button type="button" class="btn-flat waves-effect" id="btnLimpiar"><i class="bi bi-eraser"></i> Limpiar</button>
                    </div>
                </div>

                <div class="mo-kpis" id="moKpis"></div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Cliente</th>
                                <th>Contrato</th>
                                <th class="text-center">Atraso</th>
                                <th class="text-end">Vencido</th>
                                <th class="text-end">Saldo total</th>
                                <th>Último pago</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="grey-text" id="lblLimite" style="display:none;">Hay más contratos de los que se pueden analizar de una vez; use los filtros para acotar.</div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/MorososController.php';
        let rango = '',
            tBuscar = null,
            peticion = 0,
            filas = [];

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
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#moWrap select'));
        const claseDias = d => d > 60 ? 'd3' : (d > 30 ? 'd2' : 'd1');

        function telWhatsapp(t) {
            const d = String(t || '').replace(/\D/g, '');
            if (d.length === 8) return '504' + d;
            return d.length >= 10 ? d : '';
        }

        function pintar(r) {
            const s = r.resumen;
            $('#moKpis').html(
                `<div class="rojo"><small>Contratos morosos</small><b>${s.Morosos}</b></div>` +
                `<div class="rojo"><small>Total vencido</small><b>${dinero(s.Vencido)}</b></div>` +
                `<div><small>Saldo total de morosos</small><b>${dinero(s.Saldo)}</b></div>` +
                s.Rangos.map(g => `<div class="rango ${rango === g.Rango ? 'activo' : ''}" data-rango="${g.Rango}" title="Filtrar por este rango"><small>${g.Rango} días (${g.N})</small><b>${dinero(g.Vencido)}</b></div>`).join(''));
            const tbody = $('#dgvDatos tbody');
            filas = r.data;
            $('#lblLimite').toggle(!!r.truncado);
            if (!filas.length) {
                tbody.html('<tr><td colspan="7" class="res-vacio"><i class="bi bi-emoji-smile"></i>No hay contratos morosos con esos filtros.</td></tr>');
                return;
            }
            tbody.html(filas.map((p, i) => {
                const wa = telWhatsapp(p.Telefono);
                return `<tr>
                    <td><b>${esc(p.Cliente)}</b><br><small class="grey-text">${esc(p.Identificacion)}${p.Telefono ? ' · ' + esc(p.Telefono) : ''}</small></td>
                    <td>${esc(p.NoContrato)}<br><small class="grey-text">${esc(p.Inmueble)} · ${esc(p.Proyecto)}</small></td>
                    <td class="text-center"><span class="dias ${claseDias(p.DiasAtraso)}">${p.DiasAtraso} día(s)</span><br><small>${p.CuotasAtrasadas} cuota(s)</small></td>
                    <td class="text-end"><b class="red-text text-darken-2">${dinero(p.Vencido)}</b></td>
                    <td class="text-end">${dinero(p.Saldo)}</td>
                    <td>${p.UltimoPago ? fecha(p.UltimoPago) : '<span class="grey-text">Nunca</span>'}</td>
                    <td class="text-center nowrap">
                        <button class="btn-small green waves-effect waves-light btn-cobrar" data-id="${p.IdContrato}" title="Cobrar"><i class="bi bi-cash-coin"></i></button>
                        <button class="btn-small blue waves-effect waves-light btn-estado" data-i="${i}" title="Estado de cuenta"><i class="bi bi-file-earmark-text"></i></button>
                        ${wa ? `<a class="btn-small teal waves-effect waves-light" target="_blank" rel="noopener" href="https://wa.me/${wa}?text=${encodeURIComponent(p.Mensaje)}" title="Recordatorio por WhatsApp"><i class="bi bi-whatsapp"></i></a>` : ''}
                        <button class="btn-small grey darken-1 waves-effect waves-light btn-copiar" data-i="${i}" title="Copiar mensaje de cobro"><i class="bi bi-clipboard"></i></button>
                    </td></tr>`;
            }).join(''));
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                q: $('#fQ').val().trim(),
                proyecto: $('#fProyecto').val(),
                cuotas: $('#fCuotas').val(),
                rango: rango
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar'));
            });
        }

        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#fProyecto, #fCuotas').on('change', cargar);
        $('#btnLimpiar').on('click', () => {
            $('#fQ').val('');
            $('#fProyecto, #fCuotas').val('');
            rango = '';
            refrescarSelect();
            M.updateTextFields();
            cargar();
        });
        $('#moKpis').on('click', '.rango', function() {
            const r = $(this).data('rango');
            rango = rango === r ? '' : r;
            cargar();
        });
        $('#dgvDatos tbody').on('click', '.btn-cobrar', function() {
            const id = $(this).data('id');
            if (typeof irA === 'function') irA('cobrar/' + id);
            else window.location.href = 'cobrar/' + id;
        });
        $('#dgvDatos tbody').on('click', '.btn-estado', function() {
            const p = filas[$(this).data('i')];
            const ruta = 'estado_cuenta';
            if (typeof irA === 'function') irA(ruta);
            else window.location.href = ruta;
            try {
                sessionStorage.setItem('estado_cuenta_buscar', p.Identificacion || p.Cliente);
            } catch (e) {}
        });
        $('#dgvDatos tbody').on('click', '.btn-copiar', function() {
            const texto = filas[$(this).data('i')].Mensaje;
            const ok = () => toast('Mensaje copiado');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(texto).then(ok, () => toast('No se pudo copiar'));
            } else {
                const t = document.createElement('textarea');
                t.value = texto;
                document.body.appendChild(t);
                t.select();
                try {
                    document.execCommand('copy');
                    ok();
                } catch (e) {
                    toast('No se pudo copiar');
                }
                t.remove();
            }
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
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