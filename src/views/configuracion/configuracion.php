<style>
    #cfWrap select {
        display: none !important;
    }

    #cfWrap .tabs .tab a {
        color: #455a64;
        text-transform: none;
        font-weight: 600;
    }

    #cfWrap .tabs .tab a.active,
    #cfWrap .tabs .tab a:hover {
        color: #1565c0;
    }

    #cfWrap .tabs .indicator {
        background-color: #1565c0;
    }

    .cf-panel {
        padding: 16px 4px 4px;
    }

    .cf-sec {
        margin: 6px 0 2px;
        font-weight: 600;
        color: #455a64;
    }

    .cf-logo {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        background: #f5f7f9;
        border-radius: 6px;
        padding: 12px 16px;
        margin-bottom: 14px;
    }

    .cf-logo .caja {
        width: 150px;
        height: 90px;
        background: #fff;
        border: 1px dashed #b0bec5;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        color: #90a4ae;
    }

    .cf-logo .caja img {
        max-width: 100%;
        max-height: 100%;
    }

    .cf-msg-lista a {
        display: block;
        padding: 10px 14px;
        border-bottom: 1px solid #eceff1;
        color: #37474f;
        cursor: pointer;
    }

    .cf-msg-lista a.sel {
        background: #e3f2fd;
        border-left: 3px solid #1565c0;
    }

    .cf-msg-lista small {
        display: block;
        color: #78909c;
    }

    .cf-vars {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin: 6px 0 12px;
    }

    .cf-vars .chip {
        cursor: pointer;
        margin: 0;
        background: #eceff1;
        font-size: 12px;
        height: 26px;
        line-height: 26px;
    }

    .cf-vars .chip:hover {
        background: #cfd8dc;
    }

    #msgTexto {
        min-height: 190px;
        font-family: inherit;
    }

    .cf-previa {
        background: #dcf8c6;
        border-radius: 8px;
        padding: 12px 14px;
        white-space: pre-wrap;
        max-width: 520px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, .15);
    }

    .cf-estado {
        margin: 4px 0 12px;
    }

    .cf-aviso {
        background: #fff8e1;
        border-left: 3px solid #ffb300;
        padding: 8px 12px;
        border-radius: 4px;
        margin: 10px 0;
        font-size: .9em;
    }
</style>

<div class="row" id="cfWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-gear me-2"></i>Configuración <small class="grey-text" id="lblEmpresa"></small></h3>
                <span class="chip chip-sm orange lighten-4" id="chipSoloVer" style="display:none;">Solo lectura</span>
            </div>
            <div class="card-content">
                <ul class="tabs" id="cfTabs">
                    <li class="tab"><a href="#tabEmpresa" class="active"><i class="bi bi-building"></i> Empresa</a></li>
                    <li class="tab"><a href="#tabFinanzas"><i class="bi bi-percent"></i> Finanzas</a></li>
                    <li class="tab"><a href="#tabMensajes"><i class="bi bi-chat-text"></i> Mensajes</a></li>
                    <li class="tab"><a href="#tabCorreo"><i class="bi bi-envelope-at"></i> Correo</a></li>
                    <li class="tab"><a href="#tabPortal"><i class="bi bi-people"></i> Portal</a></li>
                </ul>

                <div id="tabEmpresa" class="cf-panel">
                    <div class="cf-logo">
                        <div class="caja" id="logoCaja"><i class="bi bi-image" style="font-size:2rem;"></i></div>
                        <div>
                            <div class="cf-sec">Logo de la empresa</div>
                            <div class="grey-text" style="font-size:.85em;margin-bottom:8px;">Aparece en recibos, comprobantes y estados de cuenta. PNG o JPG, máx. 2 MB.</div>
                            <div class="soloAdmin">
                                <input type="file" id="logoArchivo" accept="image/png,image/jpeg,.png,.jpg,.jpeg" style="display:none;">
                                <button type="button" class="btn-small blue-grey waves-effect waves-light" id="btnLogo"><i class="bi bi-upload"></i> Subir logo</button>
                                <button type="button" class="btn-flat btn-small waves-effect" id="btnQuitarLogo" style="display:none;"><i class="bi bi-trash"></i> Quitar</button>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="input-field col s12 m6"><input type="text" id="eNombre" maxlength="100" autocomplete="off"><label for="eNombre">Nombre comercial</label></div>
                        <div class="input-field col s12 m6"><input type="text" id="eRazon" maxlength="150" autocomplete="off"><label for="eRazon">Razón social</label></div>
                        <div class="input-field col s12 m4"><input type="text" id="eRtn" maxlength="20" inputmode="numeric" autocomplete="off"><label for="eRtn">RTN (14 dígitos)</label></div>
                        <div class="input-field col s12 m4"><input type="text" id="eTel" maxlength="80" autocomplete="off"><label for="eTel">Teléfonos</label></div>
                        <div class="input-field col s12 m4"><input type="email" id="eCorreo" maxlength="150" autocomplete="off"><label for="eCorreo">Correo de la empresa</label></div>
                        <div class="input-field col s12"><input type="text" id="eDir" maxlength="150" autocomplete="off"><label for="eDir">Dirección</label></div>
                    </div>
                    <div class="soloAdmin"><button type="button" class="btn green waves-effect waves-light" id="btnGuardarEmpresa"><i class="bi bi-check2"></i> Guardar datos</button></div>
                </div>

                <div id="tabFinanzas" class="cf-panel" style="display:none;">
                    <div class="row">
                        <div class="input-field col s12 m6"><select id="fAlcance"></select><label>Configuración de</label></div>
                        <div class="col s12 m6 grey-text" id="fNota" style="padding-top:18px;"></div>
                    </div>
                    <div class="cf-sec">Mora</div>
                    <div class="row">
                        <div class="input-field col s12 m6"><select id="fTipoMora"></select><label>Cómo se calcula</label></div>
                        <div class="input-field col s6 m3"><input type="text" id="fValorMora" inputmode="decimal" maxlength="10" autocomplete="off"><label for="fValorMora" id="lblValorMora">Valor</label></div>
                        <div class="input-field col s6 m3"><input type="text" id="fGracia" inputmode="numeric" maxlength="3" autocomplete="off"><label for="fGracia">Días de gracia</label></div>
                    </div>
                    <div class="cf-sec">Valores por defecto al crear un contrato</div>
                    <div class="row">
                        <div class="input-field col s12 m4"><select id="fMetodo"></select><label>Interés</label></div>
                        <div class="input-field col s6 m2"><input type="text" id="fTasa" inputmode="decimal" maxlength="7" autocomplete="off"><label for="fTasa">Tasa anual %</label></div>
                        <div class="input-field col s6 m3"><select id="fFrecuencia"></select><label>Frecuencia de cuotas</label></div>
                        <div class="input-field col s6 m3"><input type="text" id="fCuotasMax" inputmode="numeric" maxlength="3" autocomplete="off"><label for="fCuotasMax">Máximo de cuotas (vacío = 360)</label></div>
                        <div class="input-field col s6 m3"><input type="text" id="fPrima" inputmode="decimal" maxlength="7" autocomplete="off"><label for="fPrima">Prima mínima %</label></div>
                        <div class="input-field col s6 m3"><input type="text" id="fVenc" inputmode="numeric" maxlength="3" autocomplete="off"><label for="fVenc">Días para vencer la cuota</label></div>
                        <div class="col s12 m6" style="padding-top:12px;"><label><input type="checkbox" id="fAbono" class="filled-in"><span>Permitir abonos extra a capital</span></label></div>
                    </div>
                    <div class="cf-aviso">Un cambio en la mora se aplica al cálculo de todas las cuotas que aún no están pagadas en su alcance. Los contratos ya creados conservan sus cuotas y su plan de pagos.</div>
                    <div class="soloAdmin">
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardarFin"><i class="bi bi-check2"></i> Guardar</button>
                        <button type="button" class="btn-flat waves-effect" id="btnQuitarFin" style="display:none;"><i class="bi bi-arrow-counterclockwise"></i> Usar la configuración general</button>
                    </div>
                </div>

                <div id="tabMensajes" class="cf-panel" style="display:none;">
                    <div class="row">
                        <div class="col s12 m4">
                            <div class="cf-msg-lista" id="msgLista"></div>
                        </div>
                        <div class="col s12 m8">
                            <div class="cf-sec" id="msgNombre"></div>
                            <div class="grey-text" id="msgUso" style="font-size:.9em;"></div>
                            <div class="cf-sec" style="margin-top:12px;">Mensaje</div>
                            <textarea id="msgTexto" class="materialize-textarea" maxlength="2000"></textarea>
                            <div class="cf-sec">Datos que puede insertar <small class="grey-text">(clic para agregar)</small></div>
                            <div class="cf-vars" id="msgVars"></div>
                            <div id="msgPrevia" style="display:none;margin-bottom:12px;">
                                <div class="cf-sec">Vista previa con datos de ejemplo</div>
                                <div class="cf-previa" id="msgPreviaTxt"></div>
                            </div>
                            <button type="button" class="btn-flat waves-effect" id="btnPrevia"><i class="bi bi-eye"></i> Vista previa</button>
                            <span class="soloAdmin">
                                <button type="button" class="btn green waves-effect waves-light" id="btnGuardarMsg"><i class="bi bi-check2"></i> Guardar</button>
                                <button type="button" class="btn-flat waves-effect" id="btnRestaurarMsg"><i class="bi bi-arrow-counterclockwise"></i> Restaurar original</button>
                            </span>
                        </div>
                    </div>
                </div>

                <div id="tabPortal" class="cf-panel" style="display:none;">
                    <div class="cf-sec">Portal de vendedores</div>
                    <div class="grey-text" style="font-size:.9em;margin-bottom:12px;">Permite que los vendedores registrados de esta empresa entren con su número de identidad a <b id="pvUrl">Vportal.php</b> y vean los lotes y viviendas, sus descripciones, el plano y si están disponibles. No ven datos de clientes ni de contratos.</div>
                    <p><label><input type="checkbox" id="pvActivo"><span>Habilitar el portal de vendedores en esta empresa</span></label></p>
                    <p><label><input type="checkbox" id="pvPrecio"><span>Mostrar el precio de venta a los vendedores</span></label></p>
                    <div class="row">
                        <div class="input-field col s12 m6"><input type="text" id="pvVaraMin" inputmode="decimal" maxlength="12" autocomplete="off"><label for="pvVaraMin" class="active">Precio mínimo por vara² (L). 0 = el vendedor no puede cambiar la cuota</label></div>
                    </div>
                    <div class="grey-text" style="font-size:.85em;margin-bottom:10px;">El vendedor debe estar registrado y activo en Comisiones con su número de identidad.</div>
                    <div class="soloAdmin"><button type="button" class="btn green waves-effect waves-light" id="btnGuardarPortal"><i class="bi bi-check2"></i> Guardar</button></div>
                </div>

                <div id="tabCorreo" class="cf-panel" style="display:none;">
                    <div class="cf-estado" id="coEstado"></div>
                    <div class="row">
                        <div class="input-field col s12 m6"><input type="text" id="coHost" maxlength="150" autocomplete="off" placeholder="smtp.hostinger.com"><label for="coHost" class="active">Servidor SMTP</label></div>
                        <div class="input-field col s6 m3"><input type="text" id="coPuerto" inputmode="numeric" maxlength="5" autocomplete="off"><label for="coPuerto" class="active">Puerto</label></div>
                        <div class="input-field col s6 m3"><select id="coSeg"></select><label>Seguridad</label></div>
                        <div class="input-field col s12 m6"><input type="text" id="coUsuario" maxlength="150" autocomplete="off"><label for="coUsuario" class="active">Usuario (correo)</label></div>
                        <div class="input-field col s12 m6"><input type="password" id="coClave" maxlength="150" autocomplete="new-password"><label for="coClave" class="active">Contraseña</label></div>
                        <div class="input-field col s12 m6"><input type="email" id="coRem" maxlength="150" autocomplete="off"><label for="coRem" class="active">Correo remitente</label></div>
                        <div class="input-field col s12 m6"><input type="text" id="coRemNombre" maxlength="80" autocomplete="off"><label for="coRemNombre" class="active">Nombre del remitente</label></div>
                    </div>
                    <div class="grey-text" style="font-size:.85em;margin-bottom:10px;">Hostinger: servidor smtp.hostinger.com, puerto 465, seguridad SSL. La contraseña nunca se muestra; si deja el campo vacío se conserva la actual. Si deja el servidor vacío, el sistema usa el correo nativo del hosting.</div>
                    <div class="soloAdmin">
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardarCorreo"><i class="bi bi-check2"></i> Guardar</button>
                        <div class="row" style="margin-top:18px;">
                            <div class="cf-sec col s12">Enviar un correo de prueba</div>
                            <div class="input-field col s12 m6"><input type="email" id="coDestino" maxlength="150" autocomplete="off"><label for="coDestino" class="active">Enviar a</label></div>
                            <div class="col s12 m6" style="padding-top:14px;"><button type="button" class="btn blue-grey waves-effect waves-light" id="btnProbar"><i class="bi bi-send"></i> Probar envío</button></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="confModal" class="modal modal-sm">
            <div class="modal-content">
                <h5 class="modal-title" id="confTitulo"></h5>
                <p id="confTexto"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                <button type="button" class="btn red waves-effect waves-light" id="btnConf">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ConfiguracionController.php';
        let D = null,
            puede = false,
            codigoSel = '',
            ocupado = false;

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
        const opciones = obj => Object.keys(obj).map(k => `<option value="${esc(k)}">${esc(obj[k])}</option>`).join('');
        const refrescarSelect = () => M.FormSelect.init(document.querySelectorAll('#cfWrap select'));
        const mConf = M.Modal.init(document.getElementById('confModal'));
        M.Tabs.init(document.getElementById('cfTabs'), {
            onShow: el => {
                $('#cfWrap .cf-panel').hide();
                $(el).show();
            }
        });
        let accionConf = null;
        const confirmar = (t, x, fn) => {
            $('#confTitulo').text(t);
            $('#confTexto').text(x);
            accionConf = fn;
            mConf.open();
        };
        $('#btnConf').on('click', () => {
            mConf.close();
            if (accionConf) accionConf();
        });

        const enviar = (accion, datos, btn, ok) => {
            if (ocupado) return;
            ocupado = true;
            if (btn) btn.prop('disabled', true);
            $.post(API, Object.assign({
                action: accion
            }, datos), r => {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                toast(r.msg);
                if (ok) ok(r);
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => {
                ocupado = false;
                if (btn) btn.prop('disabled', false);
            });
        };

        function pintarLogo() {
            const l = D.empresa.Logo;
            $('#logoCaja').html(l ? `<img src="../../${esc(l)}?v=${Date.now()}" alt="Logo">` : '<i class="bi bi-image" style="font-size:2rem;"></i>');
            $('#btnQuitarLogo').toggle(!!l && puede);
        }

        function pintarEmpresa() {
            const e = D.empresa;
            $('#eNombre').val(e.Nombre);
            $('#eRazon').val(e.RazonSocial);
            $('#eRtn').val(e.RTN);
            $('#eTel').val(e.Telefonos);
            $('#eCorreo').val(e.Correo);
            $('#eDir').val(e.Direccion);
            $('#lblEmpresa').text('· ' + e.Nombre);
            pintarLogo();
            M.updateTextFields();
        }

        function alcanceActual() {
            return parseInt($('#fAlcance').val() || '0', 10);
        }

        function datosAlcance(id) {
            if (id === 0) return D.finanzas.general;
            return D.finanzas.proyectos.find(p => p.IdProyecto === id) || null;
        }

        function pintarAlcance() {
            const id = alcanceActual();
            const propio = datosAlcance(id);
            const f = propio || D.finanzas.general;
            $('#fTipoMora').val(f.tipoMora);
            $('#fValorMora').val(f.tipoMora === 'NINGUNA' ? '' : f.valorMora);
            $('#fGracia').val(f.diasGracia);
            $('#fMetodo').val(f.metodo);
            $('#fTasa').val(f.metodo === 'SIN_INTERES' ? '' : f.tasa);
            $('#fFrecuencia').val(f.frecuencia);
            $('#fCuotasMax').val(f.cuotasMax === null ? '' : f.cuotasMax);
            $('#fPrima').val(f.primaMinPct || '');
            $('#fVenc').val(f.diasVenc);
            $('#fAbono').prop('checked', f.abonoExtra);
            $('#fNota').text(id === 0 ? 'Aplica a todos los proyectos que no tengan una configuración propia.' : (propio ? 'Este proyecto tiene su propia configuración.' : 'Este proyecto usa la configuración general. Si guarda, tendrá la suya.'));
            $('#btnQuitarFin').toggle(id !== 0 && !!propio && puede);
            reglasFin();
            refrescarSelect();
            M.updateTextFields();
        }

        function reglasFin() {
            const t = $('#fTipoMora').val();
            $('#fValorMora').prop('disabled', t === 'NINGUNA');
            $('#fGracia').prop('disabled', t === 'NINGUNA');
            $('#lblValorMora').text(t === 'MONTO_FIJO' ? 'Monto fijo (L, máx. 999.99)' : (t === 'NINGUNA' ? 'Valor' : 'Porcentaje (%)'));
            $('#fTasa').prop('disabled', $('#fMetodo').val() === 'SIN_INTERES');
        }

        function pintarFinanzas(mantener) {
            const prev = mantener ? alcanceActual() : 0;
            const c = D.catalogos;
            $('#fTipoMora').html(opciones(c.moras));
            $('#fMetodo').html(opciones(c.metodos));
            $('#fFrecuencia').html(opciones(c.frecuencias));
            const proy = D.finanzas.catProyectos.map(p => {
                const propio = D.finanzas.proyectos.some(x => x.IdProyecto === p.IdProyecto);
                return `<option value="${p.IdProyecto}">${esc(p.Nombre)}${propio ? ' (personalizada)' : ''}</option>`;
            }).join('');
            $('#fAlcance').html('<option value="0">General (todos los proyectos)</option>' + proy).val(String(prev));
            pintarAlcance();
        }

        function pintarMensajes(mantener) {
            if (!mantener || !D.plantillas.some(p => p.codigo === codigoSel)) codigoSel = D.plantillas[0].codigo;
            $('#msgLista').html(D.plantillas.map(p => `<a data-c="${esc(p.codigo)}" class="${p.codigo === codigoSel ? 'sel' : ''}">${esc(p.nombre)}<small>${p.personalizada ? 'Personalizado' : 'Texto original'}</small></a>`).join(''));
            const p = D.plantillas.find(x => x.codigo === codigoSel);
            $('#msgNombre').text(p.nombre);
            $('#msgUso').text(p.uso);
            $('#msgTexto').val(p.texto);
            M.textareaAutoResize(document.getElementById('msgTexto'));
            $('#msgVars').html(p.vars.map(v => `<span class="chip" data-v="${esc(v.var)}" title="${esc(v.desc)}">${esc(v.var)}</span>`).join(''));
            $('#msgPrevia').hide();
            $('#btnRestaurarMsg').toggle(p.personalizada);
        }

        function pintarCorreo() {
            const c = D.correo;
            $('#coSeg').html(opciones(D.catalogos.seguridades)).val(c.seguridad);
            $('#coHost').val(c.host);
            $('#coPuerto').val(c.configurado || c.host ? c.puerto : 465);
            $('#coUsuario').val(c.usuario);
            $('#coClave').val('').attr('placeholder', c.tieneClave ? '•••••••• (guardada, vacío = no cambiar)' : '');
            $('#coRem').val(c.remitenteCorreo);
            $('#coRemNombre').val(c.remitenteNombre);
            $('#coDestino').val(D.miCorreo || '');
            $('#coEstado').html((c.configurado ? '<span class="chip chip-sm green lighten-4">SMTP configurado</span>' : '<span class="chip chip-sm orange lighten-4">Sin SMTP: se usa el correo nativo del hosting</span>') +
                (c.escribible ? '' : ' <span class="chip chip-sm red lighten-4">config/correo.php sin permiso de escritura</span>'));
            refrescarSelect();
            M.updateTextFields();
        }

        function pintarPortal() {
            $('#pvActivo').prop('checked', D.portal.vendedores);
            $('#pvPrecio').prop('checked', D.portal.precio);
            $('#pvVaraMin').val(D.portal.varaMin || 0);
            M.updateTextFields();
            $('#pvUrl').text(location.origin + '/Vportal.php');
        }

        function cargar(mantener) {
            $.getJSON(API, {
                action: 'inicio'
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                D = r;
                puede = !!r.puedeGestionar;
                $('.soloAdmin').toggle(puede);
                $('#chipSoloVer').toggle(!puede);
                $('#cfWrap input:not([type=file]):not(#coDestino), #cfWrap textarea').prop('disabled', !puede);
                pintarEmpresa();
                pintarFinanzas(mantener);
                pintarMensajes(mantener);
                pintarCorreo();
                pintarPortal();
                reglasFin();
                if (!puede) {
                    $('#cfWrap input:not([type=file]):not(#coDestino), #cfWrap textarea').prop('disabled', true);
                    $('#cfWrap .cf-vars .chip').css('cursor', 'default');
                }
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar la configuración')));
        }

        $('#btnLogo').on('click', () => $('#logoArchivo').trigger('click'));
        $('#logoArchivo').on('change', function() {
            const f = this.files[0];
            if (!f) return;
            if (f.size > 2 * 1024 * 1024) {
                this.value = '';
                return toast('El logo no puede pesar más de 2 MB.');
            }
            const fd = new FormData();
            fd.append('action', 'subirLogo');
            fd.append('logo', f);
            const el = this;
            $.ajax({
                url: API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(r => {
                if (!r.success) return toast(r.error || 'No se pudo subir');
                toast(r.msg);
                D.empresa.Logo = r.logo;
                pintarLogo();
            }).fail(xhr => toast(errorDe(xhr, 'No se pudo subir el logo'))).always(() => {
                el.value = '';
            });
        });
        $('#btnQuitarLogo').on('click', () => confirmar('Quitar el logo', 'Los recibos y comprobantes saldrán sin logo.', () => enviar('quitarLogo', {}, null, () => {
            D.empresa.Logo = '';
            pintarLogo();
        })));

        $('#btnGuardarEmpresa').on('click', function() {
            if ($('#eNombre').val().trim().length < 2) return toast('Escriba el nombre de la empresa.');
            if ($('#eDir').val().trim().length < 3) return toast('Escriba la dirección.');
            if (!/^\S+@\S+\.\S+$/.test($('#eCorreo').val().trim())) return toast('Escriba un correo válido.');
            enviar('guardarEmpresa', {
                nombre: $('#eNombre').val(),
                razon: $('#eRazon').val(),
                rtn: $('#eRtn').val(),
                telefonos: $('#eTel').val(),
                correo: $('#eCorreo').val(),
                direccion: $('#eDir').val()
            }, $(this), r => {
                $('#eRtn').val(r.rtn);
                $('#lblEmpresa').text('· ' + $('#eNombre').val().trim());
                M.updateTextFields();
            });
        });

        $('#btnGuardarPortal').on('click', function() {
            enviar('guardarPortal', {
                vendedores: $('#pvActivo').is(':checked') ? '1' : '0',
                precio: $('#pvPrecio').is(':checked') ? '1' : '0',
                varaMin: $('#pvVaraMin').val() || '0'
            }, $(this), null);
        });

        $('#fAlcance').on('change', pintarAlcance);
        $('#fTipoMora, #fMetodo').on('change', reglasFin);
        $('#btnGuardarFin').on('click', function() {
            const t = $('#fTipoMora').val();
            if (t !== 'NINGUNA' && !(parseFloat($('#fValorMora').val()) > 0)) return toast('Escriba el valor de la mora o elija "Sin mora".');
            enviar('guardarFinanzas', {
                proyecto: alcanceActual(),
                tipoMora: t,
                valorMora: $('#fValorMora').val(),
                diasGracia: $('#fGracia').val(),
                metodo: $('#fMetodo').val(),
                tasa: $('#fTasa').val(),
                frecuencia: $('#fFrecuencia').val(),
                cuotasMax: $('#fCuotasMax').val(),
                primaMinPct: $('#fPrima').val(),
                diasVenc: $('#fVenc').val(),
                abonoExtra: $('#fAbono').is(':checked') ? '1' : '0'
            }, $(this), () => cargar(true));
        });
        $('#btnQuitarFin').on('click', () => confirmar('Usar la configuración general', 'Este proyecto dejará de tener configuración propia.', () => enviar('quitarFinanzas', {
            proyecto: alcanceActual()
        }, null, () => cargar(true))));

        $('#msgLista').on('click', 'a', function() {
            codigoSel = $(this).data('c');
            pintarMensajes(true);
        });
        $('#msgVars').on('click', '.chip', function() {
            if (!puede) return;
            const ta = document.getElementById('msgTexto');
            const v = $(this).data('v');
            const i = ta.selectionStart ?? ta.value.length,
                j = ta.selectionEnd ?? i;
            ta.value = ta.value.slice(0, i) + v + ta.value.slice(j);
            ta.focus();
            ta.selectionStart = ta.selectionEnd = i + v.length;
            M.textareaAutoResize(ta);
        });
        $('#btnPrevia').on('click', function() {
            $.post(API, {
                action: 'vistaPrevia',
                codigo: codigoSel,
                texto: $('#msgTexto').val()
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo generar la vista previa');
                $('#msgPreviaTxt').text(r.texto);
                $('#msgPrevia').show();
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error en la vista previa')));
        });
        $('#btnGuardarMsg').on('click', function() {
            enviar('guardarPlantilla', {
                codigo: codigoSel,
                texto: $('#msgTexto').val()
            }, $(this), () => cargar(true));
        });
        $('#btnRestaurarMsg').on('click', () => confirmar('Restaurar mensaje original', 'Se perderá el texto personalizado de este mensaje.', () => enviar('restaurarPlantilla', {
            codigo: codigoSel
        }, null, () => cargar(true))));

        $('#btnGuardarCorreo').on('click', function() {
            enviar('guardarCorreo', {
                host: $('#coHost').val(),
                puerto: $('#coPuerto').val(),
                seguridad: $('#coSeg').val(),
                usuario: $('#coUsuario').val(),
                clave: $('#coClave').val(),
                remitenteCorreo: $('#coRem').val(),
                remitenteNombre: $('#coRemNombre').val()
            }, $(this), () => cargar(true));
        });
        $('#btnProbar').on('click', function() {
            if (!/^\S+@\S+\.\S+$/.test($('#coDestino').val().trim())) return toast('Escriba un correo de destino válido.');
            const b = $(this);
            b.html('<i class="bi bi-hourglass-split"></i> Enviando...');
            enviar('probarCorreo', {
                destino: $('#coDestino').val()
            }, b, null);
            const t = setInterval(() => {
                if (!ocupado) {
                    clearInterval(t);
                    b.html('<i class="bi bi-send"></i> Probar envío');
                }
            }, 300);
        });
        $('#coSeg').on('change', function() {
            const p = $('#coPuerto').val();
            if (p === '' || p === '465' || p === '587') $('#coPuerto').val(this.value === 'ssl' ? 465 : (this.value === 'tls' ? 587 : p));
            M.updateTextFields();
        });

        cargar(false);
    };
</script>