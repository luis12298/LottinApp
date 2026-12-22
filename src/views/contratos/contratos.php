<style>
    #ctWrap select {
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

    .ct-sub {
        font-size: 12px;
        color: #78909c;
    }

    .ct-nota {
        font-size: 12px;
        color: #78909c;
        margin: 2px 0 8px;
    }

    .ct-sec {
        font-weight: 700;
        color: #37474f;
        margin: 14px 0 4px;
        border-bottom: 1px solid #eceff1;
        padding-bottom: 4px;
    }

    .ct-res {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 8px 0;
    }

    .ct-res div {
        background: #f5f7f9;
        border-radius: 6px;
        padding: 8px 14px;
        min-width: 130px;
    }

    .ct-res small {
        display: block;
        color: #78909c;
    }

    .ct-res b {
        font-size: 1.05rem;
    }

    .ct-lista {
        border: 1px solid #cfd8dc;
        border-radius: 4px;
        max-height: 190px;
        overflow: auto;
        margin-bottom: 8px;
    }

    .ct-lista div {
        padding: 6px 10px;
        cursor: pointer;
        border-bottom: 1px solid #eceff1;
    }

    .ct-lista div:hover {
        background: #e3f2fd;
    }

    .ct-sel {
        background: #e8f5e9;
        border-radius: 4px;
        padding: 6px 10px;
        margin-bottom: 8px;
        display: none;
    }

    .ct-err {
        background: #ffebee;
        color: #b71c1c;
        border-radius: 4px;
        padding: 8px 12px;
        margin: 8px 0;
        display: none;
    }

    .ct-crono {
        max-height: 280px;
        overflow: auto;
    }
</style>

<div class="row" id="ctWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="fa-solid fa-file-signature me-2"></i>Contratos <small class="grey-text" id="lblEmpresa"></small></h3>
                <button type="button" class="btn green waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nuevo contrato</button>
            </div>
            <div class="card-content">
                <div id="kpis"></div>
                <div class="row filtros-row">
                    <div class="col s12 m5">
                        <div class="input-field input-search">
                            <i class="bi bi-search prefix"></i>
                            <input type="text" id="txtBuscar" autocomplete="off" maxlength="60">
                            <label for="txtBuscar">No. de contrato, cliente, identidad o lote...</label>
                        </div>
                    </div>
                    <div class="input-field col s6 m2"><select id="fEstado">
                            <option value="">Todos</option>
                            <option value="ACTIVO" selected>Activos</option>
                            <option value="PAGADO">Pagados</option>
                            <option value="CANCELADO">Cancelados</option>
                            <option value="RESCINDIDO">Rescindidos</option>
                            <option value="REFINANCIADO">Refinanciados</option>
                        </select><label>Estado</label></div>
                    <div class="input-field col s6 m2"><select id="fModalidad">
                            <option value="">Todas</option>
                            <option value="CONTADO">Contado</option>
                            <option value="FINANCIADO_SIN_INTERES">Sin interés</option>
                            <option value="FINANCIADO_CON_INTERES">Con interés</option>
                        </select><label>Modalidad</label></div>
                    <div class="input-field col s12 m3"><select id="fProyecto"></select><label>Proyecto</label></div>
                </div>

                <div class="table-wrap">
                    <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                        <thead class="thead-primary">
                            <tr>
                                <th>Contrato</th>
                                <th>Cliente</th>
                                <th>Inmueble</th>
                                <th class="text-center">Modalidad</th>
                                <th class="text-right">Precio</th>
                                <th class="text-right">Saldo</th>
                                <th class="text-center">Cuotas</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="ct-nota" id="lblTrunc" style="display:none;">Se muestran los 300 contratos más recientes; afine los filtros para ver otros.</div>

                <div id="nuevoModal" class="modal modal-lg modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title">Nuevo contrato</h5>

                        <div class="ct-sec">1. Inmueble</div>
                        <div class="ct-sel" id="selInmBox"></div>
                        <div id="buscaInm">
                            <div class="row mb-0">
                                <div class="input-field col s12 m4"><select id="nProyecto"></select><label>Proyecto</label></div>
                                <div class="input-field col s12 m8"><input type="text" id="nBuscaInm" autocomplete="off" maxlength="40"><label for="nBuscaInm">Buscar lote o vivienda disponible (código, bloque, etapa)</label></div>
                            </div>
                            <div class="ct-lista" id="listaInm"></div>
                        </div>

                        <div class="ct-sec">2. Cliente</div>
                        <div class="ct-sel" id="selCliBox"></div>
                        <div id="buscaCli">
                            <div class="input-field"><input type="text" id="nBuscaCli" autocomplete="off" maxlength="40"><label for="nBuscaCli">Buscar cliente activo (nombre o identidad)</label></div>
                            <div class="ct-lista" id="listaCli"></div>
                        </div>

                        <div class="ct-sec">3. Condiciones de pago</div>
                        <div class="row mb-0">
                            <div class="input-field col s12 m4"><select id="nModalidad">
                                    <option value="CONTADO">De contado</option>
                                    <option value="FINANCIADO_SIN_INTERES" selected>Financiado sin interés</option>
                                    <option value="FINANCIADO_CON_INTERES">Financiado con interés</option>
                                </select><label>Modalidad *</label></div>
                            <div class="input-field col s6 m4"><input type="date" id="nFecha"><label class="active" for="nFecha">Fecha del contrato *</label></div>
                            <div class="input-field col s6 m4"><input type="text" id="nPrecio" inputmode="decimal" maxlength="18" autocomplete="off"><label for="nPrecio" class="active">Precio total (L) *</label></div>
                        </div>

                        <div id="bloqueFin">
                            <div class="row mb-0">
                                <div class="col s12" style="margin-bottom:6px;">
                                    <label><input type="checkbox" id="nConPrima"><span>El cliente paga prima</span></label>
                                </div>
                                <div id="bloquePrima">
                                    <div class="input-field col s7 m3"><input type="text" id="nPrima" inputmode="decimal" maxlength="18" autocomplete="off"><label for="nPrima" class="active">Prima (L)</label></div>
                                    <div class="input-field col s5 m2"><input type="text" id="nPrimaPct" inputmode="decimal" maxlength="6" autocomplete="off"><label for="nPrimaPct" class="active">% del precio</label></div>
                                </div>
                                <div class="input-field col s6 m3"><select id="nFrecuencia">
                                        <option value="MENSUAL">Mensual</option>
                                        <option value="TRIMESTRAL">Trimestral</option>
                                        <option value="SEMESTRAL">Semestral</option>
                                        <option value="ANUAL">Anual</option>
                                    </select><label>Frecuencia de pago</label></div>
                                <div class="input-field col s6 m2"><input type="number" id="nCuotas" min="1" max="360" value="12"><label for="nCuotas" class="active">No. de cuotas *</label></div>
                                <div class="input-field col s12 m4"><input type="date" id="nPrimeraCuota"><label class="active" for="nPrimeraCuota">Primera cuota (vacío = automática)</label></div>
                            </div>
                            <div class="row mb-0" id="bloqueInteres">
                                <div class="input-field col s6 m3"><input type="text" id="nTasa" inputmode="decimal" maxlength="7" autocomplete="off"><label for="nTasa" class="active">Tasa de interés anual (%) *</label></div>
                                <div class="input-field col s6 m5"><select id="nMetodo">
                                        <option value="PLANO">Interés simple: cuota fija, interés repartido</option>
                                        <option value="FRANCES">Cuota nivelada: interés sobre saldo</option>
                                    </select><label>Cálculo del interés</label></div>
                            </div>
                        </div>
                        <div class="ct-nota" id="lblCfg"></div>

                        <div class="ct-sec">4. Resumen y cronograma</div>
                        <div class="ct-err" id="ctErr"></div>
                        <div class="ct-res" id="ctRes"></div>
                        <div class="ct-crono" id="ctCronoBox" style="display:none;">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-primary">
                                    <tr>
                                        <th class="text-center">No.</th>
                                        <th>Vencimiento</th>
                                        <th class="text-right">Capital</th>
                                        <th class="text-right">Interés</th>
                                        <th class="text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody id="ctCrono"></tbody>
                            </table>
                        </div>
                        <div class="ct-sec">5. Documento del contrato (opcional)</div>
                        <div class="file-field input-field">
                            <div class="btn blue-grey"><span><i class="bi bi-paperclip"></i> PDF</span><input type="file" id="nArchivo" accept="application/pdf,.pdf"></div>
                            <div class="file-path-wrapper"><input class="file-path" type="text" placeholder="Contrato firmado en PDF (máx. 15 MB). También puede subirlo después."></div>
                        </div>
                        <div class="input-field"><textarea id="nCondiciones" class="materialize-textarea" maxlength="2000"></textarea><label for="nCondiciones">Condiciones u observaciones del contrato</label></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnCrear" disabled><i class="bi bi-check-lg"></i> Crear contrato</button>
                    </div>
                </div>

                <div id="detModal" class="modal modal-lg modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="detTitulo">Contrato</h5>
                        <div id="detInfo"></div>
                        <div class="ct-sec">Documentos archivados</div>
                        <div id="detDocs"></div>
                        <div id="docSubir" style="display:none;">
                            <div class="row mb-0">
                                <div class="input-field col s12 m4"><select id="dTipo">
                                        <option value="CONTRATO_FIRMADO">Contrato firmado</option>
                                        <option value="ANEXO">Anexo</option>
                                        <option value="OTRO">Otro</option>
                                    </select><label>Tipo</label></div>
                                <div class="input-field col s12 m8"><input type="text" id="dDesc" maxlength="150" autocomplete="off"><label for="dDesc">Descripción (opcional)</label></div>
                            </div>
                            <div class="file-field input-field">
                                <div class="btn blue-grey"><span><i class="bi bi-paperclip"></i> PDF</span><input type="file" id="dArchivo" accept="application/pdf,.pdf"></div>
                                <div class="file-path-wrapper"><input class="file-path" type="text" placeholder="Seleccione el PDF (máx. 15 MB)"></div>
                            </div>
                            <button type="button" class="btn green waves-effect waves-light" id="btnSubirDoc"><i class="bi bi-upload"></i> Subir documento</button>
                        </div>
                        <div class="ct-sec">Cronograma de cuotas</div>
                        <div class="ct-crono">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-primary">
                                    <tr>
                                        <th class="text-center">No.</th>
                                        <th>Vencimiento</th>
                                        <th class="text-right">Capital</th>
                                        <th class="text-right">Interés</th>
                                        <th class="text-right">Pagado</th>
                                        <th class="text-center">Estado</th>
                                    </tr>
                                </thead>
                                <tbody id="detCuotas"></tbody>
                            </table>
                        </div>
                        <div class="ct-sec">Historial financiero</div>
                        <div class="ct-crono">
                            <table class="table table-bordered table-sm">
                                <thead class="thead-primary">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Concepto</th>
                                        <th class="text-right">Cargo</th>
                                        <th class="text-right">Abono</th>
                                        <th class="text-right">Saldo</th>
                                    </tr>
                                </thead>
                                <tbody id="detMovs"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn red waves-effect waves-light" id="btnCancelarCt" style="display:none;float:left;"><i class="bi bi-x-circle"></i> Cancelar contrato</button>
                        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
                    </div>
                </div>

                <div id="canModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title">Cancelar contrato</h5>
                        <p class="grey-text" style="margin-top:0;" id="lblCan"></p>
                        <div class="input-field"><input type="text" id="txtMotivo" maxlength="255" autocomplete="off"><label for="txtMotivo">Motivo *</label></div>
                        <div class="ct-nota">El contrato no se borra: queda cancelado con su historial, las cuotas se anulan y el inmueble vuelve a estar disponible. Solo es posible si no tiene recibos emitidos.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Volver</button>
                        <button type="button" class="btn red waves-effect waves-light" id="btnConfirmarCan">Cancelar contrato</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ContratoController.php';
        const ETQ_MOD = {
            CONTADO: 'Contado',
            FINANCIADO_SIN_INTERES: 'Sin interés',
            FINANCIADO_CON_INTERES: 'Con interés'
        };
        const ETQ_FREC = {
            MENSUAL: 'mensual',
            TRIMESTRAL: 'trimestral',
            SEMESTRAL: 'semestral',
            ANUAL: 'anual'
        };
        const CHIP_EST = {
            ACTIVO: 'green lighten-4',
            PAGADO: 'blue lighten-4',
            CANCELADO: 'grey lighten-2',
            RESCINDIDO: 'red lighten-4',
            REFINANCIADO: 'amber lighten-4',
            BORRADOR: 'grey lighten-3'
        };
        let puedeGestionar = false;
        let lista = [];
        let inmSel = null,
            cliSel = null,
            cfg = null,
            detId = 0,
            detCt = null;
        let guardando = false,
            timerSim = null,
            seqSim = 0,
            simOk = false;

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
        const numero = v => {
            const x = parseFloat(String(v ?? '').replace(/,/g, ''));
            return isNaN(x) ? 0 : x;
        };
        const hoy = () => {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        };

        const modalNuevo = M.Modal.init(document.getElementById('nuevoModal'), {
            dismissible: false
        });
        const modalDet = M.Modal.init(document.getElementById('detModal'));
        const modalCan = M.Modal.init(document.getElementById('canModal'), {
            dismissible: false
        });
        ['fEstado', 'fModalidad', 'nModalidad', 'nFrecuencia', 'nMetodo', 'dTipo'].forEach(refrescarSelect);

        function cargar() {
            $.getJSON(API, {
                action: 'listar',
                estado: $('#fEstado').val(),
                modalidad: $('#fModalidad').val(),
                proyecto: $('#fProyecto').val() || 0,
                q: $('#txtBuscar').val().trim()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                lista = r.data;
                $('#kpis').html(`<span class="kpi-chip">Contratos activos<b>${r.resumen.Activos}</b></span><span class="kpi-chip">Saldo por cobrar (activos)<b>${dinero(r.resumen.Saldo)}</b></span>`);
                $('#lblTrunc').toggle(!!r.truncado);
                pintar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar')));
        }

        function pintar() {
            const tbody = $('#dgvDatos tbody');
            if (!lista.length) {
                tbody.html('<tr><td colspan="9" class="vacio"><i class="bi bi-file-earmark-text"></i>No hay contratos con esos filtros.</td></tr>');
                return;
            }
            tbody.html(lista.map(c => {
                const cuotas = c.Modalidad === 'CONTADO' ? 'Contado' : `${c.CuotasPagadas}/${c.NumCuotas}`;
                return `<tr>
                    <td><b>${esc(c.NoContrato)}</b>${c.Documentos > 0 ? ' <i class="bi bi-paperclip grey-text" title="Tiene documento archivado"></i>' : ''}<div class="ct-sub">${esc(c.FechaInicio)}</div></td>
                    <td>${esc(c.Cliente)}<div class="ct-sub">${esc(c.Identificacion)}</div></td>
                    <td>${esc(c.Inmueble)}${c.Bloque ? ' · ' + esc(c.Bloque) : ''}<div class="ct-sub">${esc(c.Proyecto)} · ${esc(c.Etapa)}</div></td>
                    <td class="text-center">${ETQ_MOD[c.Modalidad]}</td>
                    <td class="text-right">${dinero(c.PrecioTotal)}</td>
                    <td class="text-right"><b>${dinero(c.Saldo)}</b>${c.ProximoVence && c.Estado === 'ACTIVO' ? '<div class="ct-sub">Próx. ' + esc(c.ProximoVence) + '</div>' : ''}</td>
                    <td class="text-center">${cuotas}</td>
                    <td class="text-center"><span class="chip chip-sm ${CHIP_EST[c.Estado] || ''}">${esc(c.Estado.charAt(0) + c.Estado.slice(1).toLowerCase())}</span></td>
                    <td class="text-center"><button class="btn-small indigo waves-effect waves-light btn-ver" data-id="${c.IdContrato}" title="Ver contrato"><i class="bi bi-eye"></i></button></td></tr>`;
            }).join(''));
        }
        $('#fEstado, #fModalidad, #fProyecto').on('change', cargar);
        let tb = null;
        $('#txtBuscar').on('input', () => {
            clearTimeout(tb);
            tb = setTimeout(cargar, 250);
        });

        function verDetalle(id) {
            detId = id;
            $.getJSON(API, {
                action: 'detalle',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el contrato');
                const c = r.contrato;
                detCt = c;
                $('#detTitulo').html(`${esc(c.NoContrato)} <span class="chip chip-sm ${CHIP_EST[c.Estado] || ''}">${esc(c.Estado)}</span>`);
                const lin = (k, v) => `<div><small class="grey-text">${k}</small><br><b>${v}</b></div>`;
                $('#detInfo').html(`<div class="ct-res">
                    ${lin('Cliente', esc(c.Cliente) + ' · ' + esc(c.Identificacion))}
                    ${lin('Inmueble', esc(c.Inmueble) + (c.Bloque ? ' · ' + esc(c.Bloque) : '') + ' — ' + esc(c.Proyecto) + ' / ' + esc(c.Etapa))}
                    ${lin('Modalidad', ETQ_MOD[c.Modalidad])}
                    ${lin('Fecha', esc(c.FechaInicio))}
                    ${lin('Precio', dinero(c.PrecioTotal))}
                    ${c.Modalidad !== 'CONTADO' ? lin('Prima', dinero(c.Prima)) + lin('Financiado', dinero(c.MontoFinanciado)) + lin('Cuota ' + ETQ_FREC[c.FrecuenciaPago], dinero(c.ValorCuota)) + lin('Cuotas', c.NumCuotas) : ''}
                    ${c.Modalidad === 'FINANCIADO_CON_INTERES' ? lin('Interés anual', c.TasaInteresAnual + '% · ' + (c.MetodoInteres === 'FRANCES' ? 'cuota nivelada' : 'interés simple')) : ''}
                    ${lin('Saldo pendiente', dinero(c.Saldo))}
                    ${lin('Registrado por', esc(c.Usuario || ''))}
                </div>${c.Condiciones ? '<div class="ct-nota">' + esc(c.Condiciones) + '</div>' : ''}`);
                $('#detCuotas').html(r.cuotas.map(q => {
                    const pag = q.CapitalPagado + q.InteresPagado + q.MoraPagada;
                    return `<tr><td class="text-center">${q.TipoCuota === 'PRIMA' ? 'Prima' : q.NoCuota}</td><td>${esc(q.FechaVencimiento)}</td>
                        <td class="text-right">${dinero(q.CapitalProgramado)}</td><td class="text-right">${dinero(q.InteresProgramado)}</td>
                        <td class="text-right">${dinero(pag)}</td><td class="text-center">${esc(q.Estado.charAt(0) + q.Estado.slice(1).toLowerCase())}</td></tr>`;
                }).join(''));
                $('#detMovs').html(r.movimientos.map(m => `<tr><td>${esc(m.Fecha.substr(0, 10))}</td><td>${esc(m.Concepto)}</td>
                    <td class="text-right">${m.Cargo ? dinero(m.Cargo) : ''}</td><td class="text-right">${m.Abono ? dinero(m.Abono) : ''}</td><td class="text-right">${dinero(m.Saldo)}</td></tr>`).join(''));
                $('#btnCancelarCt').toggle(puedeGestionar && c.Estado === 'ACTIVO' && c.Recibos === 0);
                $('#docSubir').toggle(puedeGestionar);
                $('#dArchivo').val('');
                $('#docSubir .file-path').val('');
                $('#dDesc').val('');
                M.updateTextFields();
                cargarDocs();
                modalDet.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el contrato')));
        }
        const ETQ_DOC = {
            CONTRATO_FIRMADO: 'Contrato firmado',
            ANEXO: 'Anexo',
            OTRO: 'Otro'
        };
        const tamano = b => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';

        function cargarDocs() {
            $.getJSON(API, {
                action: 'documentos',
                id: detId
            }, function(r) {
                const l = r.data || [];
                $('#detDocs').html(l.length ? '<table class="table table-bordered table-sm"><tbody>' + l.map(d => `<tr>
                    <td><i class="bi bi-file-earmark-pdf red-text"></i> <a href="${API}?action=verDocumento&id=${d.IdDocumento}" target="_blank" rel="noopener"><b>${esc(d.NombreOriginal)}</b></a>
                        <div class="ct-sub">${ETQ_DOC[d.Tipo] || d.Tipo}${d.Descripcion ? ' · ' + esc(d.Descripcion) : ''} · ${tamano(d.Tamano)} · ${esc(d.created_at.substr(0, 10))} · ${esc(d.Usuario || '')}</div></td>
                    <td class="text-center nowrap">${puedeGestionar ? `<button class="btn-small red waves-effect waves-light btn-quitar-doc" data-id="${d.IdDocumento}" title="Retirar del contrato"><i class="bi bi-trash"></i></button>` : ''}</td></tr>`).join('') + '</tbody></table>' : '<div class="ct-sub" style="margin-bottom:8px;">Aún no hay documentos archivados en este contrato.</div>');
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los documentos')));
        }

        function subirArchivo(idContrato, input, tipo, desc) {
            const f = input.files && input.files[0];
            const fd = new FormData();
            fd.append('action', 'subirDocumento');
            fd.append('id', idContrato);
            fd.append('tipo', tipo);
            fd.append('descripcion', desc);
            fd.append('archivo', f);
            return $.ajax({
                url: API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            });
        }

        $('#btnSubirDoc').on('click', function() {
            if (guardando) return;
            const input = document.getElementById('dArchivo');
            if (!input.files || !input.files[0]) return toast('Seleccione el PDF.');
            if (input.files[0].size > 15 * 1024 * 1024) return toast('El PDF no puede pesar más de 15 MB.');
            guardando = true;
            const $b = $(this).prop('disabled', true);
            subirArchivo(detId, input, $('#dTipo').val(), $('#dDesc').val().trim()).done(function(r) {
                    if (r.success) {
                        toast(r.msg);
                        $('#dArchivo').val('');
                        $('#docSubir .file-path').val('');
                        $('#dDesc').val('');
                        M.updateTextFields();
                        cargarDocs();
                        cargar();
                    } else toast(r.error || 'No se pudo subir el documento');
                }).fail(xhr => toast(errorDe(xhr, 'Error al subir el documento')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        $('#detDocs').on('click', '.btn-quitar-doc', function() {
            const id = $(this).data('id');
            const motivo = prompt('Motivo para retirar el documento (mínimo 5 caracteres). El archivo se conserva en el servidor:');
            if (motivo === null) return;
            if (motivo.trim().length < 5) return toast('Escriba el motivo (mínimo 5 caracteres).');
            $.post(API, {
                action: 'quitarDocumento',
                id: id,
                motivo: motivo.trim()
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    cargarDocs();
                    cargar();
                } else toast(r.error || 'No se pudo retirar el documento');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al retirar el documento')));
        });

        $('#dgvDatos tbody').on('click', '.btn-ver', function() {
            verDetalle($(this).data('id'));
        });

        $('#btnCancelarCt').on('click', function() {
            if (!detCt) return;
            $('#lblCan').text(`${detCt.NoContrato} · ${detCt.Cliente} · ${detCt.Inmueble}`);
            $('#txtMotivo').val('');
            M.updateTextFields();
            modalDet.close();
            modalCan.open();
            setTimeout(() => $('#txtMotivo').trigger('focus'), 250);
        });
        $('#btnConfirmarCan').on('click', function() {
            if (guardando) return;
            if ($('#txtMotivo').val().trim().length < 5) return toast('Escriba el motivo (mínimo 5 caracteres).');
            if (!confirm('¿Cancelar el contrato ' + detCt.NoContrato + '?')) return;
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'cancelar',
                    id: detId,
                    motivo: $('#txtMotivo').val().trim()
                }, function(r) {
                    if (r.success) {
                        modalCan.close();
                        toast(r.msg);
                        cargar();
                    } else toast(r.error || 'No se pudo cancelar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cancelar')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        function buscarInm() {
            $.getJSON(API, {
                action: 'buscarInmuebles',
                q: $('#nBuscaInm').val().trim(),
                proyecto: $('#nProyecto').val() || 0
            }, function(r) {
                const l = r.data || [];
                $('#listaInm').html(l.length ? l.map(i => `<div data-id="${i.IdInmueble}"><b>${i.TipoInmueble === 'LOTE' ? 'N° ' + esc(i.Codigo) : esc(i.Codigo)}</b>${i.Bloque ? ' · ' + esc(i.Bloque) : ''} <span class="ct-sub">${esc(i.Proyecto)} / ${esc(i.Etapa)} · ${i.TipoInmueble === 'LOTE' ? 'Lote' : 'Vivienda'} · ${dinero(i.PrecioVenta)}</span></div>`).join('') : '<div class="ct-sub" style="cursor:default;">Sin inmuebles disponibles con ese criterio.</div>');
                $('#listaInm').data('items', l);
            }).fail(xhr => toast(errorDe(xhr, 'Error al buscar inmuebles')));
        }

        function buscarCli() {
            $.getJSON(API, {
                action: 'buscarClientes',
                q: $('#nBuscaCli').val().trim()
            }, function(r) {
                const l = r.data || [];
                $('#listaCli').html(l.length ? l.map(c => `<div data-id="${c.IdCliente}"><b>${esc(c.Nombre)}</b> <span class="ct-sub">${esc(c.Identificacion)}${c.Telefono ? ' · ' + esc(c.Telefono) : ''}</span></div>`).join('') : '<div class="ct-sub" style="cursor:default;">Sin clientes activos con ese criterio.</div>');
                $('#listaCli').data('items', l);
            }).fail(xhr => toast(errorDe(xhr, 'Error al buscar clientes')));
        }
        let t1 = null,
            t2 = null;
        $('#nBuscaInm').on('input', () => {
            clearTimeout(t1);
            t1 = setTimeout(buscarInm, 250);
        });
        $('#nProyecto').on('change', buscarInm);
        $('#nBuscaCli').on('input', () => {
            clearTimeout(t2);
            t2 = setTimeout(buscarCli, 250);
        });

        function mostrarSeleccion() {
            if (inmSel) {
                $('#selInmBox').show().html(`<b>${esc(inmSel.Codigo)}</b>${inmSel.Bloque ? ' · ' + esc(inmSel.Bloque) : ''} — ${esc(inmSel.Proyecto)} / ${esc(inmSel.Etapa)} <a href="#!" id="quitInm" style="float:right;">Cambiar</a>`);
                $('#buscaInm').hide();
            } else {
                $('#selInmBox').hide();
                $('#buscaInm').show();
            }
            if (cliSel) {
                $('#selCliBox').show().html(`<b>${esc(cliSel.Nombre)}</b> · ${esc(cliSel.Identificacion)} <a href="#!" id="quitCli" style="float:right;">Cambiar</a>`);
                $('#buscaCli').hide();
            } else {
                $('#selCliBox').hide();
                $('#buscaCli').show();
            }
        }
        $('#nuevoModal').on('click', '#quitInm', function(e) {
            e.preventDefault();
            inmSel = null;
            cfg = null;
            mostrarSeleccion();
            programarSim();
        });
        $('#nuevoModal').on('click', '#quitCli', function(e) {
            e.preventDefault();
            cliSel = null;
            mostrarSeleccion();
            programarSim();
        });
        $('#listaInm').on('click', 'div[data-id]', function() {
            const id = $(this).data('id');
            inmSel = ($('#listaInm').data('items') || []).find(i => i.IdInmueble === id);
            if (!inmSel) return;
            $('#nPrecio').val(Number(inmSel.PrecioVenta).toFixed(2));
            mostrarSeleccion();
            $.getJSON(API, {
                action: 'configuracion',
                proyecto: inmSel.IdProyecto
            }, function(r) {
                if (!r.success) return;
                cfg = r.data;
                $('#nFrecuencia').val(cfg.frecuencia);
                refrescarSelect('nFrecuencia');
                $('#nMetodo').val(cfg.metodo);
                refrescarSelect('nMetodo');
                if (cfg.tasa > 0 && !$('#nTasa').val()) $('#nTasa').val(cfg.tasa);
                $('#nCuotas').attr('max', cfg.cuotasMax);
                let n = [];
                if (cfg.primaMinPct > 0) {
                    n.push('Prima mínima del proyecto: ' + cfg.primaMinPct + '%');
                    $('#nConPrima').prop('checked', true);
                    if (!numero($('#nPrima').val())) {
                        $('#nPrimaPct').val(cfg.primaMinPct);
                        sincPct();
                    }
                }
                n.push('Máximo de cuotas: ' + cfg.cuotasMax);
                $('#lblCfg').text(n.join(' · '));
                alternar();
                M.updateTextFields();
                programarSim();
            });
            programarSim();
        });
        $('#listaCli').on('click', 'div[data-id]', function() {
            const id = $(this).data('id');
            cliSel = ($('#listaCli').data('items') || []).find(i => i.IdCliente === id);
            mostrarSeleccion();
            programarSim();
        });

        function alternar() {
            const mod = $('#nModalidad').val();
            $('#bloqueFin').toggle(mod !== 'CONTADO');
            $('#bloqueInteres').toggle(mod === 'FINANCIADO_CON_INTERES');
            const prima = $('#nConPrima').is(':checked');
            $('#bloquePrima').toggle(prima);
            $('#nConPrima').prop('disabled', !!(cfg && cfg.primaMinPct > 0));
        }

        function sincPct() {
            const precio = numero($('#nPrecio').val());
            const pct = numero($('#nPrimaPct').val());
            if (precio > 0) $('#nPrima').val((Math.round(precio * pct) / 100).toFixed(2));
        }

        function sincMonto() {
            const precio = numero($('#nPrecio').val());
            const m = numero($('#nPrima').val());
            if (precio > 0) $('#nPrimaPct').val((Math.round(m / precio * 10000) / 100).toString());
        }

        function datos() {
            const mod = $('#nModalidad').val();
            return {
                modalidad: mod,
                inmueble: inmSel ? inmSel.IdInmueble : 0,
                cliente: cliSel ? cliSel.IdCliente : 0,
                fechaInicio: $('#nFecha').val(),
                precio: $('#nPrecio').val().trim(),
                conPrima: mod !== 'CONTADO' && $('#nConPrima').is(':checked') ? 1 : 0,
                prima: $('#nPrima').val().trim(),
                frecuencia: $('#nFrecuencia').val(),
                numCuotas: $('#nCuotas').val(),
                tasa: $('#nTasa').val().trim(),
                metodo: $('#nMetodo').val(),
                fechaPrimera: $('#nPrimeraCuota').val(),
                condiciones: $('#nCondiciones').val().trim()
            };
        }

        function programarSim() {
            simOk = false;
            $('#btnCrear').prop('disabled', true);
            clearTimeout(timerSim);
            timerSim = setTimeout(simular, 400);
        }

        function simular() {
            if (!inmSel || !cliSel) {
                $('#ctErr').hide();
                $('#ctRes').empty();
                $('#ctCronoBox').hide();
                return;
            }
            const mi = ++seqSim;
            $.post(API, Object.assign({
                action: 'simular'
            }, datos()), function(r) {
                if (mi !== seqSim) return;
                if (!r.success) return mostrarErrorSim(r.error);
                const d = r.data;
                $('#ctErr').hide();
                const box = (k, v) => `<div><small>${k}</small><b>${v}</b></div>`;
                const fin = $('#nModalidad').val() !== 'CONTADO';
                $('#ctRes').html(
                    (fin ? box('Prima', dinero(d.prima)) + box('Monto a financiar', dinero(d.financiado)) + box('Cuota ' + ETQ_FREC[$('#nFrecuencia').val()], dinero(d.valorCuota)) + box('Intereses totales', dinero(d.interesTotal)) : '') +
                    box('Total a pagar', dinero(d.totalPagar)) + box(fin ? 'Última cuota' : 'Vence', esc(d.fechaFinal)));
                $('#ctCrono').html(d.cuotas.map(q => `<tr><td class="text-center">${q.TipoCuota === 'PRIMA' ? 'Prima' : q.NoCuota}</td><td>${esc(q.Fecha)}</td>
                    <td class="text-right">${dinero(q.Capital)}</td><td class="text-right">${dinero(q.Interes)}</td><td class="text-right">${dinero(q.Total)}</td></tr>`).join(''));
                $('#ctCronoBox').show();
                simOk = true;
                $('#btnCrear').prop('disabled', false);
            }, 'json').fail(xhr => {
                if (mi === seqSim) mostrarErrorSim(errorDe(xhr, 'No se pudo calcular el cronograma'));
            });
        }

        function mostrarErrorSim(msg) {
            $('#ctErr').text(msg).show();
            $('#ctRes').empty();
            $('#ctCronoBox').hide();
            simOk = false;
            $('#btnCrear').prop('disabled', true);
        }

        $('#nModalidad').on('change', function() {
            alternar();
            programarSim();
        });
        $('#nConPrima').on('change', function() {
            alternar();
            programarSim();
        });
        $('#nPrimaPct').on('input', () => {
            sincPct();
            programarSim();
        });
        $('#nPrima').on('input', () => {
            sincMonto();
            programarSim();
        });
        $('#nPrecio').on('input', () => {
            if (numero($('#nPrimaPct').val()) > 0 && $('#nConPrima').is(':checked')) sincPct();
            programarSim();
        });
        $('#nFecha, #nFrecuencia, #nCuotas, #nTasa, #nMetodo, #nPrimeraCuota').on('input change', programarSim);

        function abrirNuevo() {
            inmSel = null;
            cliSel = null;
            cfg = null;
            $('#nModalidad').val('FINANCIADO_SIN_INTERES');
            refrescarSelect('nModalidad');
            $('#nFecha').val(hoy());
            $('#nPrecio, #nPrima, #nPrimaPct, #nTasa, #nPrimeraCuota, #nBuscaInm, #nBuscaCli, #nCondiciones, #nArchivo').val('');
            $('#nuevoModal .file-path').val('');
            $('#nCuotas').val(12).attr('max', 360);
            $('#nConPrima').prop('checked', false).prop('disabled', false);
            $('#nFrecuencia').val('MENSUAL');
            refrescarSelect('nFrecuencia');
            $('#nMetodo').val('PLANO');
            refrescarSelect('nMetodo');
            $('#lblCfg').text('');
            $('#ctErr').hide();
            $('#ctRes').empty();
            $('#ctCronoBox').hide();
            $('#btnCrear').prop('disabled', true);
            alternar();
            mostrarSeleccion();
            M.updateTextFields();
            modalNuevo.open();
            buscarInm();
            buscarCli();
        }
        $('#btnNuevo').on('click', abrirNuevo);

        $('#btnCrear').on('click', function() {
            if (guardando || !simOk) return;
            if (!confirm('¿Crear el contrato? El cronograma no se podrá modificar después; si hay un error, deberá cancelarlo y crear otro.')) return;
            guardando = true;
            const $b = $(this).prop('disabled', true);
            $.post(API, Object.assign({
                    action: 'crear'
                }, datos()), function(r) {
                    if (r.success) {
                        modalNuevo.close();
                        toast(r.msg);
                        $('#fEstado').val('ACTIVO');
                        refrescarSelect('fEstado');
                        const inp = document.getElementById('nArchivo');
                        if (inp.files && inp.files[0]) {
                            subirArchivo(r.id, inp, 'CONTRATO_FIRMADO', '').done(function(u) {
                                toast(u.success ? 'Documento del contrato guardado.' : 'El contrato se creó, pero el PDF no se guardó: ' + (u.error || 'error'));
                                cargar();
                            }).fail(xhr => {
                                toast('El contrato se creó, pero el PDF no se guardó: ' + errorDe(xhr, 'error al subir'));
                                cargar();
                            });
                        } else cargar();
                    } else {
                        toast(r.error || 'No se pudo crear el contrato');
                        $b.prop('disabled', false);
                    }
                }, 'json').fail(xhr => {
                    toast(errorDe(xhr, 'Error al crear el contrato'));
                    $b.prop('disabled', false);
                })
                .always(() => {
                    guardando = false;
                });
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar');
            puedeGestionar = !!r.puedeGestionar;
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnNuevo').toggle(puedeGestionar);
            $('#fProyecto').html('<option value="">Todos</option>' + r.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join(''));
            $('#nProyecto').html('<option value="">Todos</option>' + r.proyectos.map(p => `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`).join(''));
            ['fProyecto', 'nProyecto'].forEach(refrescarSelect);
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar')));
    };
</script>