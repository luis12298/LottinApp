<style>
    #cliWrap select {
        display: none !important;
    }

    #cliWrap select.browser-default {
        display: block !important;
    }

    .kpi-chip {
        display: inline-block;
        cursor: pointer;
        border-radius: 6px;
        padding: 6px 14px;
        margin: 0 8px 8px 0;
        background: #f5f7f9;
    }

    .kpi-chip b {
        font-size: 1.15rem;
        margin-left: 6px;
    }

    .kpi-chip.activo {
        outline: 2px solid #1976d2;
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

    .modal-ancho {
        width: 94% !important;
        max-width: 980px !important;
        max-height: 92% !important;
    }

    .sec-titulo {
        margin: 18px 0 4px;
        font-weight: 600;
        color: #1565c0;
        border-bottom: 1px solid #cfd8dc;
        padding-bottom: 3px;
    }

    .tel-grp {
        display: flex;
        gap: 8px;
        align-items: flex-end;
    }

    .tel-grp select.browser-default {
        width: 46%;
        max-width: 190px;
        height: 3rem;
        border: 0;
        border-bottom: 1px solid #9e9e9e;
        background: transparent;
    }

    .tel-grp input {
        flex: 1;
    }

    .lbl-peq {
        display: block;
        font-size: .8rem;
        color: #9e9e9e;
        margin-bottom: 2px;
    }

    .ref-fila {
        background: #f7f9fa;
        border-radius: 6px;
        padding: 8px 10px 0;
        margin-bottom: 10px;
        position: relative;
    }

    .ref-fila select.browser-default {
        height: 3rem;
        border: 0;
        border-bottom: 1px solid #9e9e9e;
        background: transparent;
        width: 100%;
    }

    .ref-quitar {
        position: absolute;
        right: 6px;
        top: 4px;
    }

    .tel-link {
        white-space: nowrap;
    }
</style>

<div class="row" id="cliWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-users me-2"></i>Clientes
                    <small class="grey-text" id="lblEmpresa"></small>
                </h3>
                <button type="button" class="btn waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-person-plus"></i> Nuevo cliente</button>
            </div>

            <div class="card-content">

                <div id="kpis"></div>

                <div class="row filtros-row">
                    <div class="col s12 m8">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">Nombre, identidad o teléfono...</label>
                        </div>
                    </div>
                    <div class="col s12 m4">
                        <div class="input-field">
                            <select id="selFiltroEstado">
                                <option value="">Todos</option>
                                <option value="ACTIVO">Activos</option>
                                <option value="INACTIVO">Inactivos</option>
                                <option value="BLOQUEADO">Bloqueados</option>
                            </select>
                            <label>Estado</label>
                        </div>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Cliente</th>
                                <th>Identidad</th>
                                <th>Teléfono</th>
                                <th class="text-center">Contratos activos</th>
                                <th class="text-end">Saldo pendiente</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="grey-text" id="lblLimite" style="display:none;"></div>

                <div id="cliModal" class="modal modal-ancho modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="cliTitulo">Nuevo cliente</h5>

                        <div class="sec-titulo">Datos personales</div>
                        <div class="row mb-0">
                            <div class="input-field col s12 m6"><input type="text" id="txtNombre" maxlength="100" autocomplete="off"><label for="txtNombre">Nombre *</label></div>
                            <div class="input-field col s12 m6"><input type="text" id="txtApellido" maxlength="100" autocomplete="off"><label for="txtApellido">Apellido</label></div>
                            <div class="input-field col s12 m4"><input type="text" id="txtIdentidad" maxlength="20" autocomplete="off"><label for="txtIdentidad">Identidad *</label></div>
                            <div class="input-field col s12 m3"><input type="date" id="txtNacimiento"><label for="txtNacimiento" class="active">Fecha de nacimiento</label></div>
                            <div class="input-field col s6 m2">
                                <select id="selSexo">
                                    <option value="">—</option>
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                </select>
                                <label>Sexo</label>
                            </div>
                            <div class="input-field col s6 m3"><select id="selEstadoCivil"></select><label>Estado civil</label></div>
                        </div>

                        <div class="sec-titulo">Contacto</div>
                        <div class="row mb-0">
                            <div class="col s12 m6">
                                <span class="lbl-peq">Teléfono principal *</span>
                                <div class="tel-grp"><select class="browser-default sel-pais" id="selPais1"></select><input type="text" id="txtTel1" inputmode="tel" autocomplete="off"></div>
                            </div>
                            <div class="col s12 m6">
                                <span class="lbl-peq">Teléfono 2 (opcional)</span>
                                <div class="tel-grp"><select class="browser-default sel-pais" id="selPais2"></select><input type="text" id="txtTel2" inputmode="tel" autocomplete="off"></div>
                            </div>
                            <div class="input-field col s12 m6"><input type="email" id="txtEmail" maxlength="150" autocomplete="off"><label for="txtEmail">Correo</label></div>
                        </div>

                        <div class="sec-titulo">Ubicación</div>
                        <div class="row mb-0">
                            <div class="input-field col s12 m6"><input type="text" id="txtDireccion" maxlength="255" autocomplete="off"><label for="txtDireccion">Dirección</label></div>
                            <div class="input-field col s12 m6"><input type="text" id="txtReferencia" maxlength="250" autocomplete="off"><label for="txtReferencia">Cómo llegar a la casa (referencia)</label></div>
                        </div>

                        <div class="sec-titulo">Trabajo</div>
                        <div class="row mb-0">
                            <div class="input-field col s12 m4"><input type="text" id="txtOcupacion" maxlength="100" autocomplete="off"><label for="txtOcupacion">Ocupación</label></div>
                            <div class="input-field col s12 m5"><input type="text" id="txtLugarTrabajo" maxlength="150" autocomplete="off"><label for="txtLugarTrabajo">Lugar de trabajo</label></div>
                            <div class="input-field col s12 m3"><input type="text" id="txtIngreso" inputmode="decimal" autocomplete="off"><label for="txtIngreso">Ingreso mensual</label></div>
                        </div>

                        <div class="sec-titulo d-flex justify-content-between align-items-center">
                            <span>Referencias</span>
                            <button type="button" class="btn-small btn-flat waves-effect" id="btnAddRef"><i class="bi bi-plus-circle"></i> Agregar</button>
                        </div>
                        <div id="refs"></div>

                        <div id="bloqueEstado" style="display:none;">
                            <div class="sec-titulo">Estado y observaciones</div>
                            <div class="row mb-0">
                                <div class="input-field col s12 m4"><select id="selEstado"></select><label>Estado</label></div>
                                <div class="input-field col s12 m8"><input type="text" id="txtObservacion" maxlength="250" autocomplete="off"><label for="txtObservacion">Observación</label></div>
                            </div>
                        </div>

                        <div id="bloqueContratos" style="display:none;">
                            <div class="sec-titulo">Contratos</div>
                            <div class="table-wrap">
                                <table class="table table-bordered table-sm" id="dgvContratos">
                                    <thead class="thead-primary">
                                        <tr>
                                            <th>Contrato</th>
                                            <th>Inmueble</th>
                                            <th>Modalidad</th>
                                            <th class="text-center">Estado</th>
                                            <th class="text-end">Precio</th>
                                            <th class="text-end">Saldo</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check2"></i> Guardar</button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ClienteController.php';
        const MONEDA = 'L';
        const CHIPE = {
            ACTIVO: 'green lighten-4',
            INACTIVO: 'grey lighten-2',
            BLOQUEADO: 'red lighten-4'
        };
        const CHIPC = {
            BORRADOR: 'grey lighten-2',
            ACTIVO: 'green lighten-4',
            PAGADO: 'teal lighten-4',
            CANCELADO: 'red lighten-4',
            REFINANCIADO: 'purple lighten-4',
            RESCINDIDO: 'red lighten-4'
        };
        const MODALIDAD = {
            CONTADO: 'Contado',
            FINANCIADO_CON_INTERES: 'Financiado con interés',
            FINANCIADO_SIN_INTERES: 'Financiado sin interés'
        };
        const TIPOS_REF = {
            PERSONAL: 'Personal',
            FAMILIAR: 'Familiar',
            LABORAL: 'Laboral',
            AVAL: 'Aval (fiador)'
        };
        const ESTADOS_CIVILES = {
            SOLTERO: 'Soltero/a',
            CASADO: 'Casado/a',
            UNION_LIBRE: 'Unión libre',
            DIVORCIADO: 'Divorciado/a',
            VIUDO: 'Viudo/a'
        };
        const MAX_REFS = 5;

        let cfg = {
            paises: [],
            estados: [],
            puedeEditar: false,
            puedeEstado: false,
            limite: 200
        };
        let editandoId = 0;
        let guardando = false;
        let tBuscar = null;
        let peticion = 0;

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
        const refrescarSelect = id => {
            const el = document.getElementById(id);
            const inst = M.FormSelect.getInstance(el);
            if (inst) inst.destroy();
            M.FormSelect.init(el);
        };
        const num = v => parseFloat(v) || 0;
        const dinero = n => MONEDA + ' ' + num(n).toLocaleString('es-HN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = f => f ? String(f).substr(0, 10).split('-').reverse().join('/') : '';
        const modal = M.Modal.init(document.getElementById('cliModal'), {
            dismissible: false
        });
        const pais = cod => cfg.paises.find(p => p.Codigo === String(cod)) || cfg.paises[0] || {
            Codigo: '504',
            Nombre: 'Honduras',
            Min: 8,
            Max: 8
        };

        const opcionesPais = sel => cfg.paises.map(p => `<option value="${p.Codigo}" ${p.Codigo === String(sel || '504') ? 'selected' : ''}>+${p.Codigo} ${esc(p.Nombre)}</option>`).join('');

        function formatearTel(valor, codigo) {
            const p = pais(codigo);
            let d = String(valor || '').replace(/\D/g, '');
            if (d.length > p.Max && d.indexOf(p.Codigo) === 0) d = d.substr(p.Codigo.length);
            d = d.substr(0, p.Max);
            if (p.Max === 8) return d.length > 4 ? d.substr(0, 4) + '-' + d.substr(4) : d;
            if (p.Max === 10) {
                if (d.length > 6) return d.substr(0, 3) + '-' + d.substr(3, 3) + '-' + d.substr(6);
                if (d.length > 3) return d.substr(0, 3) + '-' + d.substr(3);
            }
            return d;
        }
        const placeholderTel = codigo => {
            const p = pais(codigo);
            return p.Max === 8 ? '9999-9999' : (p.Max === 10 ? '999-999-9999' : '9'.repeat(p.Max));
        };

        function enlazarTel($sel, $inp) {
            const aplicar = () => {
                $inp.val(formatearTel($inp.val(), $sel.val())).attr('placeholder', placeholderTel($sel.val()));
            };
            $inp.on('input', aplicar);
            $sel.on('change', aplicar);
            aplicar();
        }
        const waLink = (cod, tel) => 'https://wa.me/' + cod + String(tel || '').replace(/\D/g, '');

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                q: $('#txtBuscar').val().trim(),
                estado: $('#selFiltroEstado').val() || ''
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar la lista');
                pintarKpis(r.resumen);
                $('#lblLimite').toggle(!!r.truncado).text(`Se muestran los primeros ${cfg.limite} clientes; use el buscador para acotar.`);
                const tbody = $('#dgvDatos tbody');
                if (!r.data.length) {
                    tbody.html('<tr><td colspan="7" class="vacio"><i class="bi bi-person-x"></i>No hay clientes con esos filtros.</td></tr>');
                    return;
                }
                tbody.html(r.data.map(c => {
                    const saldo = num(c.Saldo);
                    return `<tr>
                    <td><b>${esc(c.Cliente)}</b><br><small class="grey-text">#${c.IdCliente}</small></td>
                    <td>${esc(c.Identificacion)}</td>
                    <td class="tel-link">${c.Telefono ? `+${esc(c.CodigoPais)} ${esc(c.Telefono)}
                        <a href="${waLink(c.CodigoPais, c.Telefono)}" target="_blank" rel="noopener" title="WhatsApp"><i class="bi bi-whatsapp green-text"></i></a>` : '—'}
                        ${c.Telefono2 ? `<br><small class="grey-text">+${esc(c.CodigoPais2)} ${esc(c.Telefono2)}</small>` : ''}</td>
                    <td class="text-center">${parseInt(c.ContratosActivos) || 0}</td>
                    <td class="text-end ${saldo > 0 ? 'red-text' : ''}">${dinero(saldo)}</td>
                    <td class="text-center"><span class="chip chip-sm ${CHIPE[c.Estado] || ''}">${esc(c.Estado)}</span></td>
                    <td class="text-center nowrap"><button class="btn-small waves-effect waves-light btn-editar" data-id="${c.IdCliente}" title="${cfg.puedeEditar ? 'Editar' : 'Ver'}"><i class="bi ${cfg.puedeEditar ? 'bi-pencil' : 'bi-eye'}"></i></button></td></tr>`;
                }).join(''));
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar los clientes'));
            });
        }

        function pintarKpis(s) {
            const act = $('#selFiltroEstado').val();
            const chip = (est, txt, n) => `<span class="kpi-chip ${act === est ? 'activo' : ''}" data-estado="${est}">${txt}<b>${n}</b></span>`;
            $('#kpis').html(chip('', 'Total', s.Total) + chip('ACTIVO', 'Activos', s.ACTIVO) + chip('INACTIVO', 'Inactivos', s.INACTIVO) + chip('BLOQUEADO', 'Bloqueados', s.BLOQUEADO));
        }
        $('#kpis').on('click', '.kpi-chip', function() {
            $('#selFiltroEstado').val($(this).data('estado'));
            refrescarSelect('selFiltroEstado');
            cargar();
        });
        $('#txtBuscar').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#selFiltroEstado').on('change', cargar);

        function filaRef(r) {
            r = r || {};
            const $f = $(`<div class="ref-fila">
                <button type="button" class="btn-flat btn-small ref-quitar" title="Quitar"><i class="bi bi-x-lg"></i></button>
                <div class="row mb-0">
                    <div class="col s12 m3"><span class="lbl-peq">Tipo</span><select class="browser-default ref-tipo">${Object.keys(TIPOS_REF).map(k => `<option value="${k}" ${k === (r.Tipo || 'PERSONAL') ? 'selected' : ''}>${TIPOS_REF[k]}</option>`).join('')}</select></div>
                    <div class="input-field col s12 m5"><input type="text" class="ref-nombre" maxlength="120" autocomplete="off" value="${esc(r.Nombre || '')}"><label class="active">Nombre</label></div>
                    <div class="col s12 m4"><span class="lbl-peq">Teléfono</span><div class="tel-grp"><select class="browser-default ref-pais">${opcionesPais(r.CodigoPais)}</select><input type="text" class="ref-tel" inputmode="tel" autocomplete="off" value="${esc(r.Telefono || '')}"></div></div>
                    <div class="input-field col s12 m4"><input type="text" class="ref-parentesco" maxlength="40" autocomplete="off" value="${esc(r.Parentesco || '')}"><label class="active">Parentesco</label></div>
                    <div class="input-field col s12 m8"><input type="text" class="ref-direccion" maxlength="250" autocomplete="off" value="${esc(r.Direccion || '')}"><label class="active">Dirección</label></div>
                </div></div>`);
            enlazarTel($f.find('.ref-pais'), $f.find('.ref-tel'));
            return $f;
        }
        $('#btnAddRef').on('click', function() {
            if ($('#refs .ref-fila').length >= MAX_REFS) return toast('Máximo ' + MAX_REFS + ' referencias.');
            $('#refs').append(filaRef());
        });
        $('#refs').on('click', '.ref-quitar', function() {
            $(this).closest('.ref-fila').remove();
        });

        function limpiarForm() {
            $('#cliModal input[type=text], #cliModal input[type=email], #cliModal input[type=number], #cliModal input[type=date]').val('');
            $('#refs').empty();
            $('#dgvContratos tbody').empty();
            $('#bloqueContratos').hide();
            $('#selSexo').val('');
            $('#selEstadoCivil').val('');
            $('#selPais1').html(opcionesPais('504'));
            $('#selPais2').html(opcionesPais('504'));
            $('#selEstado').val('ACTIVO');
            ['selSexo', 'selEstadoCivil', 'selEstado'].forEach(refrescarSelect);
            $('#txtTel1').attr('placeholder', placeholderTel('504'));
            $('#txtTel2').attr('placeholder', placeholderTel('504'));
        }

        function soloLectura(ro) {
            $('#cliModal input, #cliModal button.ref-quitar').prop('disabled', ro);
            $('#cliModal select').prop('disabled', ro);
            ['selSexo', 'selEstadoCivil', 'selEstado'].forEach(refrescarSelect);
            $('#btnGuardar, #btnAddRef').toggle(!ro);
        }

        function pintarContratos(lista) {
            const cuerpo = $('#dgvContratos tbody');
            if (!lista.length) {
                cuerpo.html('<tr><td colspan="6" class="vacio" style="padding:14px 0;">Este cliente aún no tiene contratos.</td></tr>');
                return;
            }
            cuerpo.html(lista.map(k => {
                const inm = (k.TipoInmueble === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') + (k.Bloque ? k.Bloque + '-' : '') + k.Codigo;
                return `<tr>
                    <td>${esc(k.NoContrato || '#' + k.IdContrato)}<br><small class="grey-text">${esc(fecha(k.FechaInicio))}</small></td>
                    <td>${esc(inm)}<br><small class="grey-text">${esc(k.Proyecto)} › ${esc(k.Etapa)}</small></td>
                    <td>${esc(MODALIDAD[k.Modalidad] || k.Modalidad)}</td>
                    <td class="text-center"><span class="chip chip-sm ${CHIPC[k.Estado] || ''}">${esc(k.Estado)}</span></td>
                    <td class="text-end">${dinero(k.PrecioTotal)}</td>
                    <td class="text-end">${dinero(k.Saldo)}</td></tr>`;
            }).join(''));
        }

        $('#btnNuevo').on('click', function() {
            editandoId = 0;
            limpiarForm();
            soloLectura(false);
            $('#cliTitulo').text('Nuevo cliente');
            $('#bloqueEstado').hide();
            M.updateTextFields();
            modal.open();
            setTimeout(() => $('#txtNombre').trigger('focus'), 300);
        });

        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            $.getJSON(API, {
                action: 'obtener',
                id: $(this).data('id')
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el cliente');
                const c = r.data;
                editandoId = parseInt(c.IdCliente);
                limpiarForm();
                $('#cliTitulo').text((cfg.puedeEditar ? 'Editar cliente #' : 'Cliente #') + c.IdCliente);
                $('#txtNombre').val(c.Nombres);
                $('#txtApellido').val(c.Apellidos);
                $('#txtIdentidad').val(c.Identificacion);
                $('#txtNacimiento').val(c.FechaNacimiento);
                $('#selSexo').val(c.Sexo || '');
                $('#selEstadoCivil').val(c.EstadoCivil || '');
                $('#selPais1').html(opcionesPais(c.CodigoPais));
                $('#txtTel1').val(c.Telefono);
                $('#selPais2').html(opcionesPais(c.CodigoPais2));
                $('#txtTel2').val(c.Telefono2);
                $('#txtEmail').val(c.Correo);
                $('#txtDireccion').val(c.Direccion);
                $('#txtReferencia').val(c.Referencia);
                $('#txtOcupacion').val(c.Ocupacion);
                $('#txtLugarTrabajo').val(c.LugarTrabajo);
                $('#txtIngreso').val(c.IngresoMensual);
                $('#txtObservacion').val(c.Observacion);
                $('#selEstado').val(c.Estado);
                (c.referencias || []).forEach(x => $('#refs').append(filaRef(x)));
                pintarContratos(c.contratos || []);
                $('#bloqueContratos').show();
                $('#txtTel1').trigger('input');
                $('#txtTel2').trigger('input');
                $('#bloqueEstado').toggle(cfg.puedeEstado);
                ['selSexo', 'selEstadoCivil', 'selEstado'].forEach(refrescarSelect);
                soloLectura(!cfg.puedeEditar);
                M.updateTextFields();
                modal.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el cliente')));
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            const refs = $('#refs .ref-fila').map(function() {
                const $r = $(this);
                return {
                    tipo: $r.find('.ref-tipo').val(),
                    nombre: $r.find('.ref-nombre').val().trim(),
                    telefono: $r.find('.ref-tel').val().trim(),
                    codigoPais: $r.find('.ref-pais').val(),
                    parentesco: $r.find('.ref-parentesco').val().trim(),
                    direccion: $r.find('.ref-direccion').val().trim()
                };
            }).get();
            const datos = {
                action: editandoId ? 'actualizar' : 'guardar',
                id: editandoId,
                nombre: $('#txtNombre').val().trim(),
                apellido: $('#txtApellido').val().trim(),
                identidad: $('#txtIdentidad').val().trim(),
                fechaNacimiento: $('#txtNacimiento').val(),
                sexo: $('#selSexo').val() || '',
                estadoCivil: $('#selEstadoCivil').val() || '',
                codigoPais: $('#selPais1').val(),
                telefono: $('#txtTel1').val().trim(),
                codigoPais2: $('#selPais2').val(),
                telefono2: $('#txtTel2').val().trim(),
                email: $('#txtEmail').val().trim(),
                direccion: $('#txtDireccion').val().trim(),
                referencia: $('#txtReferencia').val().trim(),
                ocupacion: $('#txtOcupacion').val().trim(),
                lugarTrabajo: $('#txtLugarTrabajo').val().trim(),
                ingresoMensual: $('#txtIngreso').val().trim(),
                observacion: $('#txtObservacion').val().trim(),
                estado: cfg.puedeEstado && editandoId ? $('#selEstado').val() : '',
                referencias: JSON.stringify(refs)
            };
            if (!datos.nombre) return toast('El nombre es obligatorio.');
            if (!datos.identidad) return toast('La identidad es obligatoria.');
            if (!datos.telefono) return toast('El teléfono principal es obligatorio.');

            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, datos, function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo guardar');
                    toast(r.msg);
                    modal.close();
                    cargar();
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar el cliente')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar el módulo');
            cfg = r;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnNuevo').toggle(!!r.puedeEditar);
            $('#selEstadoCivil').html('<option value="">—</option>' + Object.keys(ESTADOS_CIVILES).map(k => `<option value="${k}">${ESTADOS_CIVILES[k]}</option>`).join(''));
            $('#selEstado').html(r.estados.map(e => `<option value="${e}">${e.charAt(0) + e.slice(1).toLowerCase()}</option>`).join(''));
            ['selFiltroEstado', 'selEstadoCivil', 'selEstado', 'selSexo'].forEach(refrescarSelect);
            $('#selPais1').html(opcionesPais('504'));
            $('#selPais2').html(opcionesPais('504'));
            enlazarTel($('#selPais1'), $('#txtTel1'));
            enlazarTel($('#selPais2'), $('#txtTel2'));
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar el módulo')));
    };
</script>