<style>
    #usWrap select {
        display: none !important;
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

    .fila-inactiva td {
        color: #9e9e9e;
        background: #fafafa;
    }

    .us-aviso {
        background: #fff8e1;
        border-left: 4px solid #ffb300;
        padding: 8px 12px;
        margin-bottom: 12px;
        font-size: .88rem;
        display: none;
    }

    .us-sub {
        color: #78909c;
        font-size: .8rem;
        display: block;
    }

    .us-ayuda {
        color: #78909c;
        font-size: .8rem;
        margin: -6px 0 10px;
    }
</style>

<div class="row" id="usWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-people me-2"></i>Usuarios <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn green waves-effect waves-light" id="btnNuevo"><i class="bi bi-person-plus"></i> Nuevo usuario</button>
            </div>
            <div class="card-content">
                <div class="us-aviso" id="avisoRoles"></div>
                <div class="row filtros-row">
                    <div class="input-field col s12 m5">
                        <i class="bi bi-search prefix"></i>
                        <input type="text" id="fQ" autocomplete="off" maxlength="60">
                        <label for="fQ">Nombre, usuario o correo</label>
                    </div>
                    <div class="input-field col s6 m3">
                        <select id="fEstado">
                            <option value="ACTIVO">Activos</option>
                            <option value="INACTIVO">Inactivos</option>
                            <option value="TODOS">Todos</option>
                            <option value="ELIMINADO">Eliminados</option>
                        </select>
                        <label>Estado</label>
                    </div>
                    <div class="input-field col s6 m4">
                        <select id="fRol">
                            <option value="">Todos los roles</option>
                        </select>
                        <label>Rol</label>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Nombre</th>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Proyecto</th>
                                <th>Último acceso</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="usModal" class="modal modal-fixed-footer" style="max-width:640px;">
            <div class="modal-content">
                <h5 id="mTitulo">Nuevo usuario</h5>
                <div class="row" style="margin-bottom:0;">
                    <div class="input-field col s12">
                        <input type="text" id="mNombre" maxlength="100" autocomplete="off">
                        <label for="mNombre">Nombre completo</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <input type="text" id="mUsuario" maxlength="50" autocomplete="off" autocapitalize="off">
                        <label for="mUsuario">Usuario (para iniciar sesión)</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <input type="email" id="mCorreo" maxlength="150" autocomplete="off">
                        <label for="mCorreo">Correo (para recordatorios)</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <select id="mRol"></select>
                        <label>Rol</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <select id="mProyecto">
                            <option value="">Todos los proyectos</option>
                        </select>
                        <label>Proyecto de trabajo</label>
                    </div>
                    <div class="col s12 us-ayuda" id="mRolAyuda"></div>
                    <div id="bloqueClave">
                        <div class="input-field col s12 m6">
                            <input type="password" id="mClave" autocomplete="new-password" maxlength="72">
                            <label for="mClave" id="lblClave">Contraseña</label>
                        </div>
                        <div class="input-field col s12 m6">
                            <input type="password" id="mConfirma" autocomplete="new-password" maxlength="72">
                            <label for="mConfirma">Confirmar contraseña</label>
                        </div>
                    </div>
                    <div class="col s12">
                        <label><input type="checkbox" id="mActivo" checked><span>Usuario activo (puede iniciar sesión)</span></label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
            </div>
        </div>

        <div id="claveModal" class="modal" style="max-width:460px;">
            <div class="modal-content">
                <h5>Restablecer contraseña</h5>
                <p class="grey-text" id="cNombre"></p>
                <div class="row" style="margin-bottom:0;">
                    <div class="input-field col s12">
                        <input type="password" id="cClave" autocomplete="new-password" maxlength="72">
                        <label for="cClave">Nueva contraseña</label>
                    </div>
                    <div class="input-field col s12">
                        <input type="password" id="cConfirma" autocomplete="new-password" maxlength="72">
                        <label for="cConfirma">Confirmar contraseña</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn blue waves-effect waves-light" id="btnClave"><i class="bi bi-key"></i> Actualizar</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/UsuarioController.php';
        let roles = [],
            yo = 0,
            minClave = 8,
            filas = [],
            editando = 0,
            claveId = 0,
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
            displayLength: 3800
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#usWrap select'));
        const fechaHora = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]} ${m[4]}:${m[5]}` : '';
        };

        const modal = M.Modal.init(document.getElementById('usModal'), {
            dismissible: true
        });
        const modalClave = M.Modal.init(document.getElementById('claveModal'), {
            dismissible: true
        });

        function pintar() {
            const tbody = $('#dgvDatos tbody');
            if (!filas.length) {
                tbody.html('<tr><td colspan="7" class="res-vacio"><i class="bi bi-people"></i>No hay usuarios con esos filtros.</td></tr>');
                return;
            }
            const eliminado = $('#fEstado').val() === 'ELIMINADO';
            tbody.html(filas.map((u, i) => {
                const soyYo = u.IdUsuario === yo;
                let acc = '';
                if (eliminado) {
                    acc = `<button class="btn-small blue waves-effect waves-light btn-restaurar" data-i="${i}" title="Restaurar"><i class="bi bi-arrow-counterclockwise"></i> Restaurar</button>`;
                } else {
                    acc = `<button class="btn-small blue waves-effect waves-light btn-editar" data-i="${i}" title="Editar"><i class="bi bi-pencil"></i></button>
                        <button class="btn-small amber darken-2 waves-effect waves-light btn-clave" data-i="${i}" title="Restablecer contraseña"><i class="bi bi-key"></i></button>` +
                        (soyYo ? '' : `<button class="btn-small ${u.Activo ? 'grey darken-1' : 'green'} waves-effect waves-light btn-activar" data-i="${i}" title="${u.Activo ? 'Desactivar' : 'Activar'}"><i class="bi ${u.Activo ? 'bi-person-slash' : 'bi-person-check'}"></i></button>
                        <button class="btn-small red waves-effect waves-light btn-eliminar" data-i="${i}" title="Eliminar"><i class="bi bi-trash"></i></button>`);
                }
                return `<tr class="${u.Activo ? '' : 'fila-inactiva'}">
                    <td><b>${esc(u.Nombre)}</b>${soyYo ? ' <span class="chip chip-sm blue lighten-4">Usted</span>' : ''}<span class="us-sub">${esc(u.Correo || 'Sin correo')}</span></td>
                    <td>${esc(u.Usuario)}</td>
                    <td>${esc(u.Rol)}${u.RolReconocido ? '' : ' <i class="bi bi-exclamation-triangle amber-text text-darken-2" title="Este rol no tiene permisos en el sistema"></i>'}<span class="us-sub">${esc(u.RolCodigo)}</span></td>
                    <td>${esc(u.Proyecto || 'Todos')}</td>
                    <td>${u.UltimoAcceso ? fechaHora(u.UltimoAcceso) : '<span class="grey-text">Nunca</span>'}</td>
                    <td class="text-center">${eliminado ? '<span class="chip chip-sm red lighten-4">Eliminado</span>' : (u.Activo ? '<span class="chip chip-sm green lighten-4">Activo</span>' : '<span class="chip chip-sm grey lighten-2">Inactivo</span>')}</td>
                    <td class="text-center nowrap">${acc}</td></tr>`;
            }).join(''));
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                q: $('#fQ').val().trim(),
                estado: $('#fEstado').val(),
                rol: $('#fRol').val()
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                filas = r.data;
                pintar();
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar los usuarios'));
            });
        }

        function ayudaRol() {
            const r = roles.find(x => String(x.IdRol) === String($('#mRol').val()));
            $('#mRolAyuda').html(r ? `<b>${esc(r.NombreRol)}</b> (${esc(r.Codigo)})${r.Descripcion ? ': ' + esc(r.Descripcion) : ''}${r.Reconocido ? '' : ' <span class="amber-text text-darken-3">· Este rol no tiene permisos en el sistema.</span>'}` : '');
        }
        $('#mRol').on('change', ayudaRol);

        function abrirForm(u) {
            editando = u ? u.IdUsuario : 0;
            const soyYo = u && u.IdUsuario === yo;
            $('#mTitulo').text(u ? 'Editar usuario' : 'Nuevo usuario');
            $('#mNombre').val(u ? u.Nombre : '');
            $('#mUsuario').val(u ? u.Usuario : '');
            $('#mCorreo').val(u ? (u.Correo || '') : '');
            $('#mRol').val(u ? u.IdRol : '').prop('disabled', !!soyYo);
            if (!u) $('#mRol').val($('#mRol option[data-cod="CONSULTA"]').val() || $('#mRol option:first').val());
            $('#mProyecto').val(u && u.IdProyecto ? u.IdProyecto : '');
            $('#mClave, #mConfirma').val('');
            $('#lblClave').text(u ? 'Nueva contraseña (dejar vacío para no cambiarla)' : 'Contraseña (mínimo ' + minClave + ' caracteres)');
            $('#mActivo').prop('checked', u ? !!u.Activo : true).prop('disabled', !!soyYo);
            refrescarSelect();
            M.updateTextFields();
            ayudaRol();
            modal.open();
            $('#mNombre').trigger('focus');
        }

        function accion(nombre, id, extra, msg) {
            $.post(API, Object.assign({
                action: nombre,
                id: id
            }, extra || {}), function(r) {
                if (!r.success) return toast(r.error || 'No se pudo completar');
                toast(r.msg || msg);
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error en la operación')));
        }

        $('#btnNuevo').on('click', () => abrirForm(null));
        $('#fQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#fEstado, #fRol').on('change', cargar);
        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            abrirForm(filas[$(this).data('i')]);
        });
        $('#dgvDatos tbody').on('click', '.btn-clave', function() {
            const u = filas[$(this).data('i')];
            claveId = u.IdUsuario;
            $('#cNombre').text(u.Nombre + ' · ' + u.Usuario);
            $('#cClave, #cConfirma').val('');
            M.updateTextFields();
            modalClave.open();
            $('#cClave').trigger('focus');
        });
        $('#dgvDatos tbody').on('click', '.btn-activar', function() {
            const u = filas[$(this).data('i')];
            accion('activar', u.IdUsuario, {
                activo: u.Activo ? 0 : 1
            });
        });
        $('#dgvDatos tbody').on('click', '.btn-eliminar', function() {
            const u = filas[$(this).data('i')];
            if (confirm('¿Eliminar al usuario "' + u.Usuario + '"?\nDejará de poder iniciar sesión. Podrá restaurarlo desde el filtro "Eliminados".')) accion('eliminar', u.IdUsuario);
        });
        $('#dgvDatos tbody').on('click', '.btn-restaurar', function() {
            accion('restaurar', filas[$(this).data('i')].IdUsuario);
        });

        $('#btnGuardar').on('click', function() {
            const $b = $(this);
            $b.prop('disabled', true);
            $.post(API, {
                action: 'guardar',
                IdUsuario: editando,
                Nombre: $('#mNombre').val(),
                Usuario: $('#mUsuario').val(),
                Correo: $('#mCorreo').val(),
                IdRol: $('#mRol').val(),
                IdProyecto: $('#mProyecto').val(),
                Activo: $('#mActivo').is(':checked') ? 1 : 0,
                Clave: $('#mClave').val(),
                Confirma: $('#mConfirma').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg || 'Guardado');
                modal.close();
                cargar();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => $b.prop('disabled', false));
        });
        $('#btnClave').on('click', function() {
            const $b = $(this);
            $b.prop('disabled', true);
            $.post(API, {
                action: 'cambiarClave',
                id: claveId,
                Clave: $('#cClave').val(),
                Confirma: $('#cConfirma').val()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo actualizar');
                toast(r.msg);
                modalClave.close();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al actualizar'))).always(() => $b.prop('disabled', false));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            yo = r.yo;
            minClave = r.data.minClave;
            roles = r.data.roles;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#mRol').html(roles.map(x => `<option value="${x.IdRol}" data-cod="${esc(x.Codigo)}">${esc(x.NombreRol)}${x.Reconocido ? '' : ' (sin permisos)'}</option>`).join(''));
            $('#fRol').append(roles.map(x => `<option value="${x.IdRol}">${esc(x.NombreRol)}</option>`).join(''));
            $('#mProyecto').append(r.data.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join(''));
            const raros = roles.filter(x => !x.Reconocido);
            if (raros.length) {
                $('#avisoRoles').show().html('<b>Atención:</b> estos roles no coinciden con ADMIN, GERENTE, CAJERO ni CONSULTA, por lo que sus usuarios no tendrán permisos en los módulos nuevos: ' + raros.map(x => esc(x.NombreRol) + ' (' + esc(x.Codigo) + ')').join(', ') + '.');
            }
            refrescarSelect();
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>