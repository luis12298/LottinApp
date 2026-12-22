<style>
    #biWrap select {
        display: none !important;
    }

    .bi-kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 6px 0 10px;
    }

    .bi-kpis div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 140px;
    }

    .bi-kpis small {
        display: block;
        color: #78909c;
    }

    .bi-kpis b {
        font-size: 1.1rem;
    }

    .bi-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 10px;
        align-items: center;
    }

    .bi-chips .lbl {
        color: #78909c;
        font-size: .8rem;
        margin-right: 4px;
    }

    .bi-chip {
        cursor: pointer;
        border: 1px solid #cfd8dc;
        background: #fff;
        border-radius: 14px;
        padding: 2px 10px;
        font-size: .8rem;
    }

    .bi-chip:hover {
        background: #e3f2fd;
    }

    .bi-chip.activo {
        background: #1976d2;
        color: #fff;
        border-color: #1976d2;
    }

    .bi-perfil {
        background: #e3f2fd;
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 10px;
        display: none;
    }

    .bi-perfil b {
        font-size: 1.05rem;
    }

    .bi-perfil span {
        margin-right: 18px;
        font-size: .88rem;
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

    .bi-det {
        max-width: 420px;
        word-break: break-word;
    }

    .bi-sub {
        color: #78909c;
        font-size: .78rem;
        display: block;
    }
</style>

<div class="row" id="biWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-journal-text me-2"></i>Bitácora por usuario <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn-flat waves-effect" id="btnExportar" title="Descargar los resultados filtrados en CSV (Excel)"><i class="bi bi-download"></i> Exportar CSV</button>
            </div>
            <div class="card-content">
                <div class="row filtros-row">
                    <div class="input-field col s12 m4">
                        <select id="fUsuario">
                            <option value="">Todos los usuarios</option>
                        </select>
                        <label>Usuario</label>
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
                        <select id="fModulo">
                            <option value="">Todos</option>
                        </select>
                        <label>Módulo</label>
                    </div>
                    <div class="input-field col s6 m2">
                        <select id="fAccion">
                            <option value="">Todas</option>
                        </select>
                        <label>Acción</label>
                    </div>
                    <div class="input-field col s12 m8">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Buscar en el detalle, IP o N.º de registro</label>
                    </div>
                    <div class="col s12 m4" style="padding-top:14px;">
                        <button type="button" class="btn-flat waves-effect" id="btnHoy">Hoy</button>
                        <button type="button" class="btn-flat waves-effect" id="btn7">7 días</button>
                        <button type="button" class="btn-flat waves-effect" id="btn30">30 días</button>
                        <button type="button" class="btn-flat waves-effect" id="btnLimpiar"><i class="bi bi-eraser"></i></button>
                    </div>
                </div>

                <div class="bi-perfil" id="biPerfil"></div>
                <div class="bi-kpis" id="biKpis"></div>
                <div class="bi-chips" id="biChipsUsr"></div>
                <div class="bi-chips" id="biChipsMod"></div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Fecha y hora</th>
                                <th>Usuario</th>
                                <th>Acción</th>
                                <th>Módulo</th>
                                <th class="text-center">Registro</th>
                                <th>Detalle</th>
                                <th>IP</th>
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
        const API = '../../controllers/BitacoraController.php';
        let pagina = 1,
            paginas = 1,
            hoy = '',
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
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#biWrap select'));
        const fechaHora = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]} ${m[4]}:${m[5]}:${m[6]}` : (s || '');
        };
        const restar = n => {
            const d = new Date(hoy + 'T12:00:00');
            d.setDate(d.getDate() - n);
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        };

        function params() {
            return {
                usuario: $('#fUsuario').val(),
                desde: $('#fDesde').val(),
                hasta: $('#fHasta').val(),
                modulo: $('#fModulo').val(),
                accion: $('#fAccion').val(),
                q: $('#fQ').val().trim()
            };
        }

        function pintar(r) {
            const s = r.resumen;
            if (r.perfil) {
                const p = r.perfil;
                $('#biPerfil').show().html(`<b>${esc(p.Nombre)}</b> <span class="grey-text">(${esc(p.Usuario)} · ${esc(p.NombreRol)})</span><br>` +
                    `<span>${p.Eliminado ? 'Eliminado' : (p.Activo ? 'Activo' : 'Inactivo')}</span>` +
                    `<span>Último acceso: ${p.UltimoAcceso ? fechaHora(p.UltimoAcceso) : (p.UltimoLogin ? fechaHora(p.UltimoLogin.Fecha) : 'sin registro')}</span>` +
                    (p.UltimoLogin && p.UltimoLogin.Ip ? `<span>Última IP: ${esc(p.UltimoLogin.Ip)}</span>` : ''));
            } else {
                $('#biPerfil').hide().empty();
            }
            $('#biKpis').html(
                `<div><small>Eventos en el período</small><b>${s.Eventos}</b></div>` +
                `<div><small>Inicios de sesión</small><b>${s.Logins}</b></div>` +
                (r.perfil ? '' : `<div><small>Usuarios activos en el período</small><b>${s.Usuarios}</b></div>`) +
                `<div><small>Primer evento</small><b style="font-size:.95rem">${s.Primero ? fechaHora(s.Primero) : '—'}</b></div>` +
                `<div><small>Último evento</small><b style="font-size:.95rem">${s.Ultimo ? fechaHora(s.Ultimo) : '—'}</b></div>`);
            $('#biChipsUsr').html(s.PorUsuario.length ? '<span class="lbl">Por usuario:</span>' + s.PorUsuario.map(u => `<span class="bi-chip chip-usr" data-id="${u.IdUsuario}">${esc(u.Nombre)} · ${u.N}</span>`).join('') : '');
            const mod = $('#fModulo').val();
            $('#biChipsMod').html(s.PorModulo.length ? '<span class="lbl">Por módulo:</span>' + s.PorModulo.map(m => `<span class="bi-chip chip-mod ${mod === m.Codigo ? 'activo' : ''}" data-cod="${esc(m.Codigo)}">${esc(m.Etiqueta)} · ${m.N}</span>`).join('') : '');

            const tbody = $('#dgvDatos tbody');
            if (!r.data.length) {
                tbody.html('<tr><td colspan="7" class="res-vacio"><i class="bi bi-journal-x"></i>No hay actividad con esos filtros.</td></tr>');
            } else {
                tbody.html(r.data.map(b => `<tr>
                    <td class="nowrap">${fechaHora(b.Fecha)}</td>
                    <td><b>${esc(b.Nombre)}</b><span class="bi-sub">${esc(b.Usuario)}</span></td>
                    <td>${esc(b.AccionTxt)}<span class="bi-sub">${esc(b.Accion)}</span></td>
                    <td>${esc(b.Modulo)}</td>
                    <td class="text-center">${b.IdRegistro === null ? '—' : b.IdRegistro}</td>
                    <td class="bi-det">${esc(b.Detalle || '')}</td>
                    <td>${esc(b.Ip || '')}</td></tr>`).join(''));
            }
            pagina = r.pagina;
            paginas = r.paginas;
            $('#lblPag').text(`${r.registros} evento(s) · página ${r.pagina} de ${r.paginas}`);
            $('#btnAnt').prop('disabled', pagina <= 1);
            $('#btnSig').prop('disabled', pagina >= paginas);
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, Object.assign({
                action: 'listar',
                pagina: pagina
            }, params()), function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                pintar(r);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar la bitácora'));
            });
        }

        function nueva() {
            pagina = 1;
            cargar();
        }
        $('#fUsuario, #fDesde, #fHasta, #fModulo, #fAccion').on('change', nueva);
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(nueva, 300);
        });
        $('#btnHoy').on('click', () => {
            $('#fDesde').val(hoy);
            $('#fHasta').val(hoy);
            nueva();
        });
        $('#btn7').on('click', () => {
            $('#fDesde').val(restar(6));
            $('#fHasta').val(hoy);
            nueva();
        });
        $('#btn30').on('click', () => {
            $('#fDesde').val(restar(29));
            $('#fHasta').val(hoy);
            nueva();
        });
        $('#btnLimpiar').on('click', () => {
            $('#fUsuario, #fModulo, #fAccion').val('');
            $('#fQ').val('');
            $('#fDesde').val(restar(6));
            $('#fHasta').val(hoy);
            refrescarSelect();
            M.updateTextFields();
            nueva();
        });
        $('#biChipsUsr').on('click', '.chip-usr', function() {
            $('#fUsuario').val($(this).data('id'));
            refrescarSelect();
            nueva();
        });
        $('#biChipsMod').on('click', '.chip-mod', function() {
            const c = String($(this).data('cod'));
            $('#fModulo').val($('#fModulo').val() === c ? '' : c);
            refrescarSelect();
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
        $('#btnExportar').on('click', () => {
            window.location.href = API + '?' + $.param(Object.assign({
                action: 'exportar'
            }, params()));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            hoy = r.hoy;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#fDesde').val(r.desde);
            $('#fHasta').val(r.hoy);
            $.getJSON(API, {
                action: 'filtros'
            }, function(f) {
                if (f.success) {
                    $('#fUsuario').append(f.data.usuarios.map(u => `<option value="${u.IdUsuario}">${esc(u.Nombre)} (${esc(u.Usuario)})${u.Eliminado ? ' · eliminado' : (u.Activo ? '' : ' · inactivo')}</option>`).join(''));
                    $('#fModulo').append(f.data.modulos.map(m => `<option value="${esc(m.Codigo)}">${esc(m.Etiqueta)}</option>`).join(''));
                    $('#fAccion').append(f.data.acciones.map(a => `<option value="${esc(a.Codigo)}">${esc(a.Etiqueta)}</option>`).join(''));
                }
                refrescarSelect();
                M.updateTextFields();
                cargar();
            });
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>