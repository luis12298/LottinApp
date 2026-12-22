<div class="row">
    <div class="col s12 m8 l6">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-user-gear me-2"></i>Editar perfil
                </h3>
            </div><!-- /card-header -->

            <div class="card-content">
                <form id="perfilForm" novalidate onsubmit="return false;" autocomplete="off">
                    <div class="row mb-0">
                        <div class="col s12 grey-text" id="lblInfo" style="margin-bottom:6px;"></div>

                        <div class="input-field col s12">
                            <input type="text" id="txtNombre" maxlength="100" autocomplete="off">
                            <label for="txtNombre">Nombre completo *</label>
                        </div>
                        <div class="input-field col s12">
                            <input type="text" id="txtUsuario" maxlength="50" autocomplete="off">
                            <label for="txtUsuario">Usuario *</label>
                            <span class="helper-text" id="helpUsuario" data-error="Este usuario ya existe">Con este nombre inicia sesión (sin espacios).</span>
                        </div>
                        <div class="input-field col s12">
                            <input type="password" id="txtClave" maxlength="50" autocomplete="new-password">
                            <label for="txtClave">Nueva contraseña</label>
                            <span class="helper-text">Déjela vacía si no quiere cambiarla (de 4 a 50 caracteres).</span>
                        </div>
                        <div class="input-field col s12">
                            <input type="password" id="txtClave2" maxlength="50" autocomplete="new-password">
                            <label for="txtClave2">Confirmar contraseña</label>
                        </div>
                        <div class="col s12">
                            <label>
                                <input type="checkbox" id="chkVer">
                                <span>Mostrar las contraseñas</span>
                            </label>
                        </div>
                    </div>

                    <div style="margin-top:18px;">
                        <button type="button" class="btn waves-effect waves-light" id="btnGuardar">
                            <i class="bi bi-save"></i> Guardar cambios
                        </button>
                    </div>
                </form>
            </div><!-- /card-content -->
        </div><!-- /card -->
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/PerfilController.php';
        let guardando = false;
        let usuarioOk = true;

        // ---------- utilidades ----------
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
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;

        // ---------- cargar mis datos ----------
        function cargar() {
            $.getJSON(API, {
                action: 'obtener'
            }, function(r) {
                if (!r.success) {
                    toast(r.error || 'No se pudo cargar su perfil');
                    return;
                }
                const u = r.data;
                $('#txtNombre').val(u.nombre);
                $('#txtUsuario').val(u.usuario);
                $('#txtClave, #txtClave2').val('');
                $('#lblInfo').text('Rol: ' + (u.rol === 'ADMIN' ? 'Administrador' : 'Caja') + ' · Último acceso: ' + (u.ultimo_acceso || '—'));
                marcarUsuario(true);
                M.updateTextFields();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar su perfil')));
        }

        $('#chkVer').on('change', function() {
            $('#txtClave, #txtClave2').attr('type', this.checked ? 'text' : 'password');
        });

        // ---------- usuario único (al salir del campo) ----------
        function marcarUsuario(ok) {
            usuarioOk = ok;
            $('#txtUsuario').toggleClass('invalid', !ok).toggleClass('valid', false);
            $('#btnGuardar').prop('disabled', !ok);
            $('#helpUsuario').text(ok ? 'Con este nombre inicia sesión (sin espacios).' : 'Ese usuario ya existe, elija otro.')
                .toggleClass('red-text', !ok);
        }

        $('#txtUsuario').on('blur', function() {
            const usuario = $(this).val().trim();
            if (!usuario) return;
            $.getJSON(API, {
                action: 'validarUsuario',
                usuario: usuario
            }, function(r) {
                marcarUsuario(!!r.valid);
            }).fail(xhr => toast(errorDe(xhr, 'Error al validar el usuario')));
        });
        $('#txtUsuario').on('input', () => marcarUsuario(true));

        // ---------- guardar ----------
        $('#btnGuardar').on('click', function() {
            if (guardando || !usuarioOk) return;
            if (!$('#txtNombre').val().trim()) {
                toast('Escriba su nombre.');
                return;
            }
            if (!$('#txtUsuario').val().trim()) {
                toast('Escriba su usuario.');
                return;
            }
            if ($('#txtClave').val() !== $('#txtClave2').val()) {
                toast('Las contraseñas no coinciden.');
                return;
            }
            guardando = true;
            const $btn = $(this).prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'actualizar',
                    nombre: $('#txtNombre').val().trim(),
                    usuario: $('#txtUsuario').val().trim(),
                    clave: $('#txtClave').val(),
                    clave2: $('#txtClave2').val()
                },
                success: function(r) {
                    if (r.success) {
                        toast('Perfil actualizado.');
                        cargar();
                    } else {
                        toast(r.error || 'No se pudo guardar el perfil');
                    }
                },
                error: xhr => toast(errorDe(xhr, 'Error al guardar el perfil')),
                complete: function() {
                    guardando = false;
                    $btn.prop('disabled', !usuarioOk);
                }
            });
        });

        cargar();
    };
</script>