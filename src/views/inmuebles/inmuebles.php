<style>
    #inmWrap select {
        display: none !important;
    }

    .rep-kpi {
        padding: 12px 14px !important;
        margin: 0 0 12px !important;
        cursor: pointer;
        border: 2px solid transparent;
    }

    .rep-kpi.activo {
        border-color: #1976d2;
    }

    .rep-kpi .k-label {
        color: #78909c;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .rep-kpi .k-valor {
        font-size: 22px;
        font-weight: 700;
        margin: 2px 0;
        line-height: 1.2;
    }

    .rep-kpi .k-sub {
        color: #90a4ae;
        font-size: 12px;
    }

    .kpis {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .kpis>div {
        flex: 1 1 140px;
    }

    .modal-ancho {
        width: 92% !important;
        max-width: 860px !important;
    }

    .det-tabla td:first-child {
        color: #78909c;
        width: 38%;
    }

    .sec-titulo {
        margin: 14px 0 4px;
        font-weight: 700;
        color: #455a64;
    }

    .car-fila {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .car-fila .input-field {
        flex: 1;
        margin: 6px 0;
    }

    .vista-toggle {
        display: inline-block;
        margin-right: 8px;
    }

    .vista-toggle .btn-flat {
        border-radius: 6px;
    }

    .vista-toggle .btn-flat.activo {
        background: #e3f2fd;
        color: #1565c0;
    }

    .plano-layout {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: flex-start;
    }

    .plano-card {
        flex: 1 1 560px;
        min-width: 0;
        border: 1px solid #cfd8dc;
        border-radius: 10px;
        background: #fff;
        overflow: hidden;
    }

    .plano-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        padding: 6px 12px;
        background: #f3f1ea;
        border-bottom: 1px solid #e0ddd2;
        font-weight: 600;
    }

    .plano-top .btn-flat {
        padding: 0 8px;
        min-width: 0;
    }

    .plano-scroll {
        overflow: auto;
        max-height: 76vh;
        background: #fafaf7;
    }

    .plano-wrap {
        position: relative;
        line-height: 0;
    }

    .plano-wrap img {
        width: 100%;
        display: block;
        user-select: none;
        -webkit-user-drag: none;
    }

    .plano-wrap svg {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
    }

    .plano-wrap.editando svg {
        cursor: crosshair;
        touch-action: none;
    }

    .plano-wrap.editando .zona {
        pointer-events: none;
    }

    .zona {
        cursor: pointer;
        stroke-width: 1.5;
        vector-effect: non-scaling-stroke;
    }

    .zona.est-DISPONIBLE {
        fill: #66bb6a;
        fill-opacity: .45;
        stroke: #2e7d32;
    }

    .zona.est-APARTADO {
        fill: #ffca28;
        fill-opacity: .5;
        stroke: #f9a825;
    }

    .zona.est-VENDIDO {
        fill: #ef5350;
        fill-opacity: .45;
        stroke: #c62828;
    }

    .zona.est-NO_DISPONIBLE {
        fill: #90a4ae;
        fill-opacity: .55;
        stroke: #546e7a;
    }

    .zona:hover,
    .zona.hov {
        fill-opacity: .8;
    }

    .zona.sel {
        stroke: #0d47a1;
        stroke-width: 3.5;
    }

    .zona.activa {
        stroke: #0d47a1;
        stroke-width: 3;
        stroke-dasharray: 7 4;
        fill-opacity: .75;
    }

    .zona.oculta {
        display: none;
    }

    .zona-lbl {
        fill: #1b1b1b;
        font-family: monospace;
        pointer-events: none;
    }

    .trazo {
        fill: rgba(25, 118, 210, .22);
        stroke: #1976d2;
        stroke-width: 2;
        vector-effect: non-scaling-stroke;
        pointer-events: none;
    }

    .trazo-pt {
        fill: #1976d2;
        pointer-events: none;
    }

    #gTrazo {
        pointer-events: none;
    }

    .plano-leyenda {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 16px;
        align-items: center;
        padding: 8px 12px;
        border-top: 1px solid #e0ddd2;
        font-size: 13px;
    }

    .ley {
        cursor: pointer;
        user-select: none;
    }

    .ley.off {
        opacity: .4;
        text-decoration: line-through;
    }

    .ley-c {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 2px;
        margin-right: 5px;
        vertical-align: -1px;
        border: 1px solid rgba(0, 0, 0, .4);
    }

    .ley-c.est-DISPONIBLE {
        background: #a5d6a7;
    }

    .ley-c.est-APARTADO {
        background: #ffe082;
    }

    .ley-c.est-VENDIDO {
        background: #ef9a9a;
    }

    .ley-c.est-NO_DISPONIBLE {
        background: #b0bec5;
    }

    .ley-info {
        margin-left: auto;
        color: #78909c;
    }

    .plano-panel {
        flex: 0 0 340px;
        max-width: 100%;
        border: 1px solid #cfd8dc;
        border-radius: 10px;
        background: #fff;
        padding: 16px;
    }

    .pl-sub {
        font-size: 12px;
        letter-spacing: .6px;
        color: #78909c;
        text-transform: uppercase;
    }

    .pl-titulo {
        font-size: 1.8rem;
        font-weight: 700;
        font-family: monospace;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    .pl-datos {
        display: flex;
        border: 1px solid #cfd8dc;
        border-radius: 8px;
        margin: 12px 0;
    }

    .pl-datos>div {
        flex: 1;
        padding: 8px 12px;
    }

    .pl-datos>div+div {
        border-left: 1px solid #cfd8dc;
    }

    .pl-datos small {
        color: #78909c;
        display: block;
    }

    .pl-datos b {
        font-family: monospace;
    }

    .pl-vacio {
        text-align: center;
        color: #90a4ae;
        padding: 30px 10px;
    }

    .pl-vacio i {
        font-size: 2.2rem;
        display: block;
        margin-bottom: 6px;
    }

    .pl-etq {
        display: flex;
        justify-content: space-between;
        color: #607d8b;
        margin-top: 10px;
    }

    .pl-plazos {
        display: flex;
        gap: 6px;
        margin: 8px 0;
    }

    .pl-plazos button {
        flex: 1;
        border: 1px solid #cfd8dc;
        background: #fff;
        border-radius: 6px;
        padding: 8px 0;
        cursor: pointer;
        font-family: monospace;
    }

    .pl-plazos button.on {
        background: #607d8b;
        color: #fff;
        border-color: #607d8b;
    }

    .pl-cuota {
        font-size: 2rem;
        font-weight: 700;
        font-family: monospace;
        color: #2e7d32;
        margin: 2px 0;
    }

    .pl-nota {
        background: #f5f5f0;
        border: 1px solid #e0ddd2;
        border-radius: 8px;
        padding: 10px 12px;
        margin: 12px 0;
    }

    #rngPrima {
        width: 100%;
    }

    .pl-acc {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
    }

    .ed-herr {
        display: flex;
        gap: 6px;
        margin: 8px 0;
    }

    .ed-herr button {
        flex: 1;
        border: 1px solid #cfd8dc;
        background: #fff;
        border-radius: 6px;
        padding: 8px 4px;
        cursor: pointer;
    }

    .ed-herr button.on {
        background: #1976d2;
        color: #fff;
        border-color: #1976d2;
    }

    .ed-lista {
        max-height: 46vh;
        overflow: auto;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        margin: 8px 0;
    }

    .ed-fila {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 10px;
        cursor: pointer;
        border-bottom: 1px solid #f0f0f0;
    }

    .ed-fila:hover {
        background: #f5f9ff;
    }

    .ed-fila.on {
        background: #e3f2fd;
        font-weight: 700;
    }

    .ed-fila .grow {
        flex: 1;
    }

    .ed-fila .ed-quitar {
        border: 0;
        background: none;
        cursor: pointer;
        color: #c62828;
    }

    .ed-ayuda {
        font-size: 12px;
        color: #78909c;
        margin: 4px 0;
    }
</style>

<div class="row" id="inmWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-map-location-dot me-2"></i>Lotes y viviendas
                    <small class="grey-text" id="lblEmpresa"></small>
                </h3>
                <div>
                    <span class="vista-toggle">
                        <button type="button" class="btn-flat waves-effect activo" id="btnVistaLista"><i class="bi bi-list-ul"></i> Lista</button>
                        <button type="button" class="btn-flat waves-effect" id="btnVistaPlano"><i class="bi bi-map"></i> Plano</button>
                    </span>
                    <button type="button" class="btn-flat waves-effect" id="btnFactor" style="display:none;" title="Configurar vara cuadrada"><i class="bi bi-rulers"></i> Vara²</button>
                    <button type="button" class="btn blue waves-effect waves-light" id="btnSerie" style="display:none;"><i class="bi bi-collection"></i> Crear en serie</button>
                    <button type="button" class="btn green waves-effect waves-light" id="btnNuevo" style="display:none;"><i class="bi bi-plus-lg"></i> Nuevo inmueble</button>
                </div>
            </div>

            <div class="card-content">
                <div id="vistaLista">
                    <div class="kpis" id="kpis"></div>

                    <div class="row filtros-row">
                        <div class="col s12 m3">
                            <div class="input-field input-search">
                                <i class="bi bi-search prefix"></i>
                                <input type="text" id="txtFiltro" autocomplete="off">
                                <label for="txtFiltro">Buscar código, bloque u observación...</label>
                            </div>
                        </div>
                        <div class="col s6 m2">
                            <div class="input-field"><select id="selProyF"></select><label>Proyecto</label></div>
                        </div>
                        <div class="col s6 m2">
                            <div class="input-field"><select id="selEtapaF"></select><label>Etapa</label></div>
                        </div>
                        <div class="col s6 m2">
                            <div class="input-field">
                                <select id="selTipoF">
                                    <option value="">Todos</option>
                                    <option value="LOTE">Lotes</option>
                                    <option value="VIVIENDA">Viviendas</option>
                                </select>
                                <label>Tipo</label>
                            </div>
                        </div>
                        <div class="col s6 m2">
                            <div class="input-field">
                                <select id="selEstadoF">
                                    <option value="">Todos</option>
                                    <option value="DISPONIBLE">Disponible</option>
                                    <option value="RESERVADO">Reservado</option>
                                    <option value="VENDIDO">Vendido</option>
                                    <option value="FINANCIADO">Financiado</option>
                                    <option value="PAGADO">Pagado</option>
                                    <option value="RETIRADO">Retirado</option>
                                </select>
                                <label>Estado</label>
                            </div>
                        </div>
                        <div class="col s12 m1" style="padding-top:18px;">
                            <button type="button" class="btn-flat waves-effect" id="btnLimpiar" title="Limpiar filtros"><i class="bi bi-eraser"></i></button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="table table-bordered table-hover table-sm" id="dgvDatos">
                            <thead class="thead-primary">
                                <tr>
                                    <th>Proyecto / Etapa</th>
                                    <th>Tipo</th>
                                    <th>Bloque</th>
                                    <th>Código</th>
                                    <th class="text-end">m²</th>
                                    <th class="text-end">v²</th>
                                    <th class="text-end">Precio</th>
                                    <th class="text-center">Estado</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="grey-text" id="lblLimite" style="display:none;">Se muestran los primeros 300 inmuebles; use los filtros para acotar.</div>
                </div>

                <div id="vistaPlano" style="display:none;">
                    <div class="row filtros-row">
                        <div class="col s12 m4">
                            <div class="input-field"><select id="selProyP"></select><label>Proyecto</label></div>
                        </div>
                        <div class="col s12 m4">
                            <div class="input-field"><select id="selEtapaP"></select><label>Etapa</label></div>
                        </div>
                        <div class="col s12 m4" id="barraPlano" style="padding-top:18px;display:none;">
                            <button type="button" class="btn-small blue waves-effect waves-light" id="btnEditarZonas"><i class="bi bi-vector-pen"></i> Ubicar lotes</button>
                            <button type="button" class="btn-small waves-effect waves-light" id="btnSubirPlano"><i class="bi bi-upload"></i> Cambiar plano</button>
                            <button type="button" class="btn-small red waves-effect waves-light" id="btnQuitarPlano" title="Quitar plano"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                    <input type="file" id="filePlano" accept="image/png,image/jpeg,image/webp" style="display:none;">

                    <div id="planoVacio" class="pl-vacio">
                        <i class="bi bi-map"></i>
                        <span id="planoVacioMsg">Seleccione un proyecto y una etapa para ver su plano.</span>
                        <div style="margin-top:12px;"><button type="button" class="btn waves-effect waves-light" id="btnSubirPlano2" style="display:none;"><i class="bi bi-upload"></i> Subir plano</button></div>
                    </div>

                    <div class="plano-layout" id="planoLayout" style="display:none;">
                        <div class="plano-card">
                            <div class="plano-top">
                                <span id="lblPlanoTitulo"></span>
                                <span>
                                    <button type="button" class="btn-flat waves-effect" id="btnCodigos" title="Mostrar u ocultar códigos"><i class="bi bi-fonts"></i></button>
                                    <button type="button" class="btn-flat waves-effect" id="btnZoomMenos" title="Alejar"><i class="bi bi-dash-lg"></i></button>
                                    <span id="lblZoom" class="grey-text">100%</span>
                                    <button type="button" class="btn-flat waves-effect" id="btnZoomMas" title="Acercar"><i class="bi bi-plus-lg"></i></button>
                                </span>
                            </div>
                            <div class="plano-scroll">
                                <div class="plano-wrap" id="planoWrap">
                                    <img id="imgPlano" alt="Plano de la etapa" draggable="false">
                                    <svg id="svgPlano" xmlns="http://www.w3.org/2000/svg"></svg>
                                </div>
                            </div>
                            <div class="plano-leyenda" id="leyenda"></div>
                        </div>
                        <div class="plano-panel" id="panelLote"></div>
                        <div class="plano-panel" id="panelEditor" style="display:none;"></div>
                    </div>
                </div>


                <div id="inmModal" class="modal modal-md modal-ancho modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="inmTitulo">Nuevo inmueble</h5>
                        <div class="row mb-0">
                            <div class="input-field col s12 m4"><select id="selProyecto"></select><label>Proyecto *</label></div>
                            <div class="input-field col s12 m4"><select id="selEtapa"></select><label>Etapa *</label></div>
                            <div class="input-field col s12 m4">
                                <select id="selTipo">
                                    <option value="LOTE">Lote</option>
                                    <option value="VIVIENDA">Vivienda</option>
                                </select>
                                <label>Tipo *</label>
                            </div>
                            <div class="input-field col s6 m3">
                                <input type="text" id="txtBloque" maxlength="50" autocomplete="off">
                                <label for="txtBloque">Bloque o manzana</label>
                            </div>
                            <div class="input-field col s6 m3">
                                <input type="text" id="txtCodigo" maxlength="30" autocomplete="off">
                                <label for="txtCodigo" id="lblCodigo">N.º de lote *</label>
                            </div>
                            <div class="input-field col s4 m2">
                                <input type="number" id="txtM2" min="0" step="0.01">
                                <label for="txtM2">Área m²</label>
                            </div>
                            <div class="input-field col s4 m2">
                                <input type="number" id="txtV2" readonly tabindex="-1">
                                <label for="txtV2" class="active">Área v² (auto)</label>
                            </div>
                            <div class="input-field col s4 m2">
                                <input type="number" id="txtPrecio" min="0" step="0.01">
                                <label for="txtPrecio">Precio *</label>
                            </div>
                            <div class="input-field col s12 m4">
                                <select id="selSituacion">
                                    <option value="DISPONIBLE">Disponible</option>
                                    <option value="NO_DISPONIBLE">No disponible</option>
                                    <option value="VENDIDO">Vendido</option>
                                    <option value="APARTADO">Apartado</option>
                                </select>
                                <label>Situación administrativa</label>
                            </div>
                            <div class="input-field col s12 m8">
                                <input type="text" id="txtObs" maxlength="500" autocomplete="off">
                                <label for="txtObs">Observaciones</label>
                            </div>
                        </div>

                        <div id="boxVivienda" style="display:none;">
                            <h6 class="sec-titulo">Datos de la vivienda</h6>
                            <div class="row mb-0">
                                <div class="input-field col s6 m3"><input type="number" id="txtConstr" min="0" step="0.01"><label for="txtConstr">Construcción m²</label></div>
                                <div class="input-field col s6 m2"><input type="number" id="txtHab" min="0" step="1"><label for="txtHab">Habitaciones</label></div>
                                <div class="input-field col s6 m2"><input type="number" id="txtBanos" min="0" step="0.5"><label for="txtBanos">Baños</label></div>
                                <div class="input-field col s6 m2"><input type="number" id="txtNiv" min="0" step="1"><label for="txtNiv">Niveles</label></div>
                                <div class="input-field col s6 m3"><input type="number" id="txtParq" min="0" step="1"><label for="txtParq">Parqueos</label></div>
                                <div class="input-field col s12 m4"><input type="text" id="txtModelo" maxlength="50"><label for="txtModelo">Modelo</label></div>
                                <div class="input-field col s12 m8"><input type="text" id="txtAcab" maxlength="255"><label for="txtAcab">Acabados</label></div>
                            </div>
                        </div>

                        <h6 class="sec-titulo">Características adicionales</h6>
                        <div id="boxCar"></div>
                        <button type="button" class="btn-flat waves-effect" id="btnAddCar"><i class="bi bi-plus-lg"></i> Agregar característica</button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                    </div>
                </div>

                <div id="serModal" class="modal modal-md modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title">Crear inmuebles en serie</h5>
                        <p class="grey-text" style="margin-top:0;">Crea varios inmuebles con el mismo bloque, área y precio. Máximo 500 por serie. Si algún código ya existe, no se crea ninguno.</p>
                        <div class="row mb-0">
                            <div class="input-field col s12 m4"><select id="selSerProy"></select><label>Proyecto *</label></div>
                            <div class="input-field col s12 m4"><select id="selSerEtapa"></select><label>Etapa *</label></div>
                            <div class="input-field col s12 m4">
                                <select id="selSerTipo">
                                    <option value="LOTE">Lotes</option>
                                    <option value="VIVIENDA">Viviendas</option>
                                </select>
                                <label>Tipo *</label>
                            </div>
                            <div class="input-field col s12 m4"><input type="text" id="txtSerBloque" maxlength="50"><label for="txtSerBloque">Bloque o manzana</label></div>
                            <div class="input-field col s4 m2"><input type="number" id="txtSerDesde" min="1" step="1"><label for="txtSerDesde">Desde *</label></div>
                            <div class="input-field col s4 m2"><input type="number" id="txtSerHasta" min="1" step="1"><label for="txtSerHasta">Hasta *</label></div>
                            <div class="input-field col s4 m4"><input type="number" id="txtSerDig" min="0" max="6" step="1" value="0"><label for="txtSerDig" class="active">Dígitos (ej. 3 → 001)</label></div>
                            <div class="input-field col s4 m4"><input type="number" id="txtSerM2" min="0" step="0.01"><label for="txtSerM2">Área m²</label></div>
                            <div class="input-field col s4 m4"><input type="number" id="txtSerV2" readonly tabindex="-1"><label for="txtSerV2" class="active">Área v² (auto)</label></div>
                            <div class="input-field col s4 m4"><input type="number" id="txtSerPrecio" min="0" step="0.01"><label for="txtSerPrecio">Precio *</label></div>
                        </div>
                        <div class="grey-text" id="lblSerResumen"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnSerGuardar"><i class="bi bi-collection"></i> Crear</button>
                    </div>
                </div>

                <div id="facModal" class="modal modal-md">
                    <div class="modal-content">
                        <h5 class="modal-title">Vara cuadrada</h5>
                        <p class="grey-text" style="margin-top:0;">Las varas cuadradas de cada inmueble se calculan a partir de los metros cuadrados con este factor.</p>
                        <div class="row mb-0">
                            <div class="input-field col s12 m6">
                                <input type="number" id="txtFactor" min="0.5" max="3" step="0.0001">
                                <label for="txtFactor" class="active">1 m² equivale a (v²)</label>
                            </div>
                            <div class="col s12 m6 grey-text" id="lblEquiv" style="padding-top:22px;"></div>
                        </div>
                        <p class="grey-text">Al cambiarlo, los inmuebles ya guardados conservan su valor de v² hasta que se edite su área en m².</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnFacGuardar"><i class="bi bi-check-lg"></i> Guardar</button>
                    </div>
                </div>

                <div id="detModal" class="modal modal-md modal-fixed-footer">
                    <div class="modal-content">
                        <h5 class="modal-title" id="detTitulo"></h5>
                        <div class="table-wrap">
                            <table class="table table-bordered table-sm det-tabla">
                                <tbody id="detCuerpo"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/InmuebleController.php';
        const ESTADOS = ['DISPONIBLE', 'RESERVADO', 'VENDIDO', 'FINANCIADO', 'PAGADO', 'RETIRADO'];
        const ETIQ = {
            DISPONIBLE: 'Disponibles',
            RESERVADO: 'Reservados',
            VENDIDO: 'Vendidos',
            FINANCIADO: 'Financiados',
            PAGADO: 'Pagados',
            RETIRADO: 'Retirados'
        };
        const CHIP = {
            DISPONIBLE: 'green lighten-4',
            RESERVADO: 'orange lighten-4',
            VENDIDO: 'blue lighten-4',
            FINANCIADO: 'purple lighten-4',
            PAGADO: 'teal lighten-4',
            RETIRADO: 'grey lighten-2'
        };
        const SITUACION = {
            DISPONIBLE: 'Disponible',
            NO_DISPONIBLE: 'No disponible',
            VENDIDO: 'Vendido',
            APARTADO: 'Apartado'
        };

        let moneda = 'L';
        let factorV2 = 1.4309;
        let puedeGestionar = false;
        let cat = {
            proyectos: [],
            etapas: []
        };
        let filas = [];
        let editId = 0;
        let guardando = false;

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
        const dinero = n => moneda + ' ' + num(n).toLocaleString('es-HN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const area = v => v === null || v === '' || v === undefined ? '—' : num(v).toLocaleString('es-HN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const chip = e => `<span class="chip chip-sm ${CHIP[e] || ''}">${esc(e)}</span>`;
        const fila = (k, v) => (v === '' || v == null) ? '' : `<tr><td>${k}</td><td>${v}</td></tr>`;

        const modalInm = M.Modal.init(document.getElementById('inmModal'), {
            dismissible: false
        });
        const modalSer = M.Modal.init(document.getElementById('serModal'), {
            dismissible: false
        });
        const modalDet = M.Modal.init(document.getElementById('detModal'));
        const modalFac = M.Modal.init(document.getElementById('facModal'));
        const calcV2 = m2 => m2 === '' || m2 === null || isNaN(parseFloat(m2)) ? '' : (Math.round(parseFloat(m2) * factorV2 * 10000) / 10000).toString();
        ['selTipoF', 'selEstadoF', 'selTipo', 'selSituacion', 'selSerTipo'].forEach(refrescarSelect);

        function llenarProyectos(sel, soloActivos, conTodos, incluirId) {
            let h = conTodos ? '<option value="">Todos</option>' : '<option value="" disabled selected>Seleccione</option>';
            cat.proyectos.forEach(p => {
                if (soloActivos && p.Estado !== 'ACTIVO' && String(p.IdProyecto) !== String(incluirId)) return;
                h += `<option value="${p.IdProyecto}">${esc(p.Nombre)}</option>`;
            });
            $('#' + sel).html(h);
            refrescarSelect(sel);
        }

        function llenarEtapas(sel, idProyecto, soloActivas, conTodas, incluirId) {
            let h = conTodas ? '<option value="">Todas</option>' : '<option value="" disabled selected>Seleccione</option>';
            cat.etapas.forEach(e => {
                if (idProyecto && String(e.IdProyecto) !== String(idProyecto)) return;
                if (!idProyecto && !conTodas) return;
                if (soloActivas && e.Estado !== 'ACTIVA' && String(e.IdEtapa) !== String(incluirId)) return;
                const p = cat.proyectos.find(x => x.IdProyecto === e.IdProyecto);
                const nombre = idProyecto || !p ? e.Nombre : p.Nombre + ' › ' + e.Nombre;
                h += `<option value="${e.IdEtapa}">${esc(nombre)}</option>`;
            });
            $('#' + sel).html(h);
            refrescarSelect(sel);
        }

        function filtros() {
            return {
                action: 'listar',
                buscar: $('#txtFiltro').val().trim(),
                proyecto: $('#selProyF').val() || 0,
                etapa: $('#selEtapaF').val() || 0,
                tipo: $('#selTipoF').val() || '',
                estado: $('#selEstadoF').val() || ''
            };
        }

        function cargar() {
            $.getJSON(API, filtros(), function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el listado');
                filas = r.data;
                pintarKpis(r.resumen || {});
                pintar();
                $('#lblLimite').toggle(filas.length >= 300);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar los inmuebles')));
        }

        function pintarKpis(res) {
            const actual = $('#selEstadoF').val();
            $('#kpis').html(ESTADOS.map(e => {
                const d = res[e] || {
                    Cantidad: 0,
                    Monto: 0
                };
                return `<div><div class="card-panel rep-kpi ${actual === e ? 'activo' : ''}" data-e="${e}">
                    <div class="k-label">${ETIQ[e]}</div><div class="k-valor">${d.Cantidad}</div><div class="k-sub">${dinero(d.Monto)}</div></div></div>`;
            }).join(''));
        }

        function tieneContrato(i) {
            return i.PrecioContrato !== null && i.PrecioContrato !== undefined;
        }

        function precioCelda(p) {
            if (!tieneContrato(p)) return dinero(p.PrecioVenta);
            const dif = Math.abs(Number(p.PrecioContrato) - Number(p.PrecioVenta)) > 0.004;
            return `<b>${dinero(p.PrecioContrato)}</b>${dif ? '<br><small class="grey-text" title="Precio de lista">Lista: ' + dinero(p.PrecioVenta) + '</small>' : ''}`;
        }

        function botonesEstado(p) {
            if (!puedeGestionar) return '';
            const b = (e, cls, ico, tit) => ` <button class="btn-small ${cls} waves-effect waves-light btn-estado" data-id="${p.IdInmueble}" data-e="${e}" title="${tit}"><i class="bi ${ico}"></i></button>`;
            if (p.EstadoComercial === 'DISPONIBLE') return b('RESERVADO', 'orange', 'bi-bookmark', 'Reservar') + b('RETIRADO', 'grey', 'bi-archive', 'Retirar de la venta');
            if (p.EstadoComercial === 'RESERVADO') return b('DISPONIBLE', 'green', 'bi-unlock', 'Liberar reserva');
            if (p.EstadoComercial === 'RETIRADO') return b('DISPONIBLE', 'green', 'bi-arrow-counterclockwise', 'Volver a disponible');
            return '';
        }

        function pintar() {
            const tbody = $('#dgvDatos tbody');
            if (!filas.length) {
                tbody.html('<tr><td colspan="9" class="empty-row"><i class="bi bi-inbox"></i> No hay inmuebles con esos filtros.</td></tr>');
                return;
            }
            tbody.html(filas.map(p => {
                let acc = `<button class="btn-small waves-effect waves-light btn-ver" data-id="${p.IdInmueble}" title="Ver detalle"><i class="bi bi-eye"></i></button>`;
                if (puedeGestionar) acc += ` <button class="btn-small blue waves-effect waves-light btn-editar" data-id="${p.IdInmueble}" title="Editar"><i class="bi bi-pencil"></i></button>`;
                acc += botonesEstado(p);
                const sit = p.SituacionAdmin === 'NO_DISPONIBLE' ? ` <i class="bi bi-exclamation-triangle orange-text" title="${esc(SITUACION[p.SituacionAdmin] || '')}"></i>` : '';
                return `<tr>
                    <td>${esc(p.Proyecto)}<br><small class="grey-text">${esc(p.Etapa)}</small></td>
                    <td>${p.TipoInmueble === 'VIVIENDA' ? 'Vivienda' : 'Lote'}</td>
                    <td>${esc(p.Bloque || '—')}</td>
                    <td><b>${esc(p.Codigo)}</b></td>
                    <td class="text-end">${area(p.AreaM2)}</td>
                    <td class="text-end">${area(p.AreaV2)}</td>
                    <td class="text-end">${precioCelda(p)}</td>
                    <td class="text-center">${chip(p.EstadoComercial)}${sit}</td>
                    <td class="text-center nowrap">${acc}</td></tr>`;
            }).join(''));
        }

        $('#selTipoF, #selEstadoF, #txtFiltro').on('change', cargar);
        $('#selProyF').on('change', function() {
            llenarEtapas('selEtapaF', $(this).val(), false, true);
            cargar();
        });
        $('#selEtapaF').on('change', cargar);
        let t = null;
        $('#txtFiltro').on('input', () => {
            clearTimeout(t);
            t = setTimeout(cargar, 300);
        });
        $('#btnLimpiar').on('click', function() {
            $('#txtFiltro').val('');
            $('#selTipoF, #selEstadoF').val('');
            refrescarSelect('selTipoF');
            refrescarSelect('selEstadoF');
            llenarProyectos('selProyF', false, true);
            llenarEtapas('selEtapaF', '', false, true);
            M.updateTextFields();
            cargar();
        });
        $('#kpis').on('click', '.rep-kpi', function() {
            const e = $(this).data('e');
            $('#selEstadoF').val($('#selEstadoF').val() === e ? '' : e);
            refrescarSelect('selEstadoF');
            cargar();
        });

        // ---------- detalle ----------
        $('#dgvDatos tbody').on('click', '.btn-ver', function() {
            $.getJSON(API, {
                action: 'obtener',
                id: $(this).data('id')
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el inmueble');
                const i = r.data;
                const esViv = i.TipoInmueble === 'VIVIENDA';
                $('#detTitulo').html(`${esViv ? 'Vivienda' : 'Lote'} ${esc(i.Bloque ? i.Bloque + '-' : '')}${esc(i.Codigo)} ${chip(i.EstadoComercial)}`);
                const car = (i.caracteristicas || []).map(c => `${esc(c.k)}: ${esc(c.v)}`).join('<br>');
                $('#detCuerpo').html(
                    fila('Proyecto / Etapa', `${esc(i.Proyecto)} › ${esc(i.Etapa)}`) +
                    fila('Bloque', esc(i.Bloque)) +
                    fila('Área', `${area(i.AreaM2)} m² · ${area(i.AreaV2)} v²`) +
                    fila('Precio de lista', `<b>${dinero(i.PrecioVenta)}</b>`) +
                    (i.PrecioContrato !== null && i.PrecioContrato !== undefined ? fila('Precio del contrato ' + esc(i.NoContrato || ''), `<b>${dinero(i.PrecioContrato)}</b>`) : '') +
                    fila('Situación', esc(SITUACION[i.SituacionAdmin] || i.SituacionAdmin)) +
                    (esViv ? fila('Construcción', i.AreaConstruccionM2 !== null ? area(i.AreaConstruccionM2) + ' m²' : '') +
                        fila('Habitaciones / baños', `${i.Habitaciones ?? '—'} / ${i.Banos ?? '—'}`) +
                        fila('Niveles / parqueos', `${i.Niveles ?? '—'} / ${i.Parqueos ?? '—'}`) +
                        fila('Modelo', esc(i.ModeloCasa)) + fila('Acabados', esc(i.Acabados)) : '') +
                    fila('Características', car) +
                    fila('Observaciones', esc(i.Observaciones)) +
                    fila('Contrato vigente', i.contrato ? `${esc(i.contrato.NoContrato || '#' + i.contrato.IdContrato)} · ${esc(i.contrato.Cliente)} · ${esc(i.contrato.Estado)}` : 'Ninguno')
                );
                modalDet.open();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el inmueble')));
        });

        // ---------- cambio de estado ----------
        $('#dgvDatos tbody').on('click', '.btn-estado', function() {
            const id = $(this).data('id');
            const e = $(this).data('e');
            const p = filas.find(x => String(x.IdInmueble) === String(id));
            const nom = p ? (p.Bloque ? p.Bloque + '-' : '') + p.Codigo : '';
            if (!confirm(`¿Cambiar ${nom} a ${e}?`)) return;
            $.post(API, {
                action: 'estado',
                id: id,
                estado: e
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    refrescar();
                } else toast(r.error || 'No se pudo cambiar el estado');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        // ---------- formulario ----------
        function filaCar(k, v) {
            return `<div class="car-fila"><div class="input-field"><input type="text" class="car-k" maxlength="60" value="${esc(k || '')}"><label class="active">Característica</label></div>
                <div class="input-field"><input type="text" class="car-v" maxlength="200" value="${esc(v || '')}"><label class="active">Detalle</label></div>
                <button type="button" class="btn-flat waves-effect btn-quitar-car" title="Quitar"><i class="bi bi-x-lg"></i></button></div>`;
        }
        $('#btnAddCar').on('click', () => $('#boxCar').append(filaCar('', '')));
        $('#boxCar').on('click', '.btn-quitar-car', function() {
            $(this).closest('.car-fila').remove();
        });

        function tipoCambiado() {
            const viv = $('#selTipo').val() === 'VIVIENDA';
            $('#boxVivienda').toggle(viv);
            $('#lblCodigo').text(viv ? 'Identificación de la vivienda *' : 'N.º de lote *');
        }
        $('#selTipo').on('change', tipoCambiado);
        $('#selProyecto').on('change', function() {
            llenarEtapas('selEtapa', $(this).val(), true, false);
        });

        function abrirFormulario(i) {
            editId = i ? i.IdInmueble : 0;
            $('#inmTitulo').text(i ? 'Editar inmueble' : 'Nuevo inmueble');
            llenarProyectos('selProyecto', true, false, i ? i.IdProyecto : '');
            if (i) {
                $('#selProyecto').val(i.IdProyecto);
                refrescarSelect('selProyecto');
            }
            llenarEtapas('selEtapa', i ? i.IdProyecto : '', true, false, i ? i.IdEtapa : '');
            if (i) {
                $('#selEtapa').val(i.IdEtapa);
                refrescarSelect('selEtapa');
            }
            $('#selTipo').val(i ? i.TipoInmueble : 'LOTE');
            $('#selSituacion').val(i ? i.SituacionAdmin : 'DISPONIBLE');
            $('#txtBloque').val(i ? i.Bloque : '');
            $('#txtCodigo').val(i ? i.Codigo : '');
            $('#txtM2').val(i ? i.AreaM2 : '').data('orig', i && i.AreaM2 !== null ? i.AreaM2 : '');
            $('#txtV2').val(i ? i.AreaV2 : '');
            $('#txtPrecio').val(i ? i.PrecioVenta : '');
            $('#txtObs').val(i ? i.Observaciones : '');
            $('#txtConstr').val(i ? i.AreaConstruccionM2 : '');
            $('#txtHab').val(i ? i.Habitaciones : '');
            $('#txtBanos').val(i ? i.Banos : '');
            $('#txtNiv').val(i ? i.Niveles : '');
            $('#txtParq').val(i ? i.Parqueos : '');
            $('#txtModelo').val(i ? i.ModeloCasa : '');
            $('#txtAcab').val(i ? i.Acabados : '');
            $('#boxCar').html(i ? (i.caracteristicas || []).map(c => filaCar(c.k, c.v)).join('') : '');
            const bloqueado = !!(i && i.TieneContratos);
            const conContrato = !!(i && i.contrato);
            $('#selProyecto, #selEtapa, #selTipo').prop('disabled', bloqueado);
            $('#txtPrecio').prop('disabled', conContrato);
            ['selProyecto', 'selEtapa', 'selTipo', 'selSituacion'].forEach(refrescarSelect);
            tipoCambiado();
            M.updateTextFields();
            modalInm.open();
            setTimeout(() => $('#txtCodigo').trigger('focus'), 250);
        }

        $('#txtM2').on('input', function() {
            if (editId === 0 || $(this).data('orig') === undefined || parseFloat($(this).val()) !== parseFloat($(this).data('orig'))) {
                $('#txtV2').val(calcV2($(this).val()));
            }
        });
        $('#txtSerM2').on('input', function() {
            $('#txtSerV2').val(calcV2($(this).val()));
        });
        $('#btnNuevo').on('click', () => abrirFormulario(null));
        $('#dgvDatos tbody').on('click', '.btn-editar', function() {
            $.getJSON(API, {
                action: 'obtener',
                id: $(this).data('id')
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el inmueble');
                abrirFormulario(r.data);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el inmueble')));
        });

        $('#btnGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#selEtapa').val()) return toast('Seleccione el proyecto y la etapa.');
            if (!$('#txtCodigo').val().trim()) return toast('Escriba el número o identificación.');
            if ($('#txtPrecio').val() === '') return toast('Escriba el precio de venta.');
            const car = [];
            $('#boxCar .car-fila').each(function() {
                const k = $(this).find('.car-k').val().trim();
                if (k) car.push({
                    k: k,
                    v: $(this).find('.car-v').val().trim()
                });
            });
            guardando = true;
            const $btn = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardar',
                    id: editId,
                    idEtapa: $('#selEtapa').val(),
                    tipo: $('#selTipo').val(),
                    codigo: $('#txtCodigo').val().trim(),
                    bloque: $('#txtBloque').val().trim(),
                    areaM2: $('#txtM2').val(),
                    precio: $('#txtPrecio').val(),
                    situacion: $('#selSituacion').val(),
                    observaciones: $('#txtObs').val().trim(),
                    caracteristicas: JSON.stringify(car),
                    construccion: $('#txtConstr').val(),
                    habitaciones: $('#txtHab').val(),
                    banos: $('#txtBanos').val(),
                    niveles: $('#txtNiv').val(),
                    parqueos: $('#txtParq').val(),
                    modelo: $('#txtModelo').val().trim(),
                    acabados: $('#txtAcab').val().trim()
                }, function(r) {
                    if (r.success) {
                        modalInm.close();
                        toast(r.msg || 'Guardado.');
                        refrescar();
                    } else toast(r.error || 'No se pudo guardar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar el inmueble')))
                .always(() => {
                    guardando = false;
                    $btn.prop('disabled', false);
                });
        });

        // ---------- serie ----------
        function resumenSerie() {
            const d = parseInt($('#txtSerDesde').val(), 10),
                h = parseInt($('#txtSerHasta').val(), 10),
                g = parseInt($('#txtSerDig').val(), 10) || 0;
            if (!d || !h || h < d) return $('#lblSerResumen').text('');
            const f = n => g > 0 ? String(n).padStart(g, '0') : String(n);
            $('#lblSerResumen').text(`Se crearán ${h - d + 1} inmuebles: ${f(d)} … ${f(h)}`);
        }
        $('#txtSerDesde, #txtSerHasta, #txtSerDig').on('input', resumenSerie);
        $('#selSerProy').on('change', function() {
            llenarEtapas('selSerEtapa', $(this).val(), true, false);
        });

        $('#btnSerie').on('click', function() {
            $('#serModal input[type=text], #serModal input[type=number]').val('');
            $('#txtSerDig').val(0);
            $('#selSerTipo').val('LOTE');
            refrescarSelect('selSerTipo');
            llenarProyectos('selSerProy', true, false);
            llenarEtapas('selSerEtapa', '', true, false);
            $('#lblSerResumen').text('');
            M.updateTextFields();
            $('#txtSerV2').val('');
            modalSer.open();
        });

        $('#btnSerGuardar').on('click', function() {
            if (guardando) return;
            if (!$('#selSerEtapa').val()) return toast('Seleccione el proyecto y la etapa.');
            if (!$('#txtSerDesde').val() || !$('#txtSerHasta').val()) return toast('Indique el rango desde - hasta.');
            if ($('#txtSerPrecio').val() === '') return toast('Escriba el precio.');
            const n = parseInt($('#txtSerHasta').val(), 10) - parseInt($('#txtSerDesde').val(), 10) + 1;
            if (!confirm(`¿Crear ${n} inmuebles?`)) return;
            guardando = true;
            const $btn = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'serie',
                    idEtapa: $('#selSerEtapa').val(),
                    tipo: $('#selSerTipo').val(),
                    bloque: $('#txtSerBloque').val().trim(),
                    desde: $('#txtSerDesde').val(),
                    hasta: $('#txtSerHasta').val(),
                    digitos: $('#txtSerDig').val(),
                    areaM2: $('#txtSerM2').val(),
                    precio: $('#txtSerPrecio').val()
                }, function(r) {
                    if (r.success) {
                        modalSer.close();
                        toast(r.msg);
                        refrescar();
                    } else toast(r.error || 'No se pudo crear la serie');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al crear la serie')))
                .always(() => {
                    guardando = false;
                    $btn.prop('disabled', false);
                });
        });

        // ---------- factor vara cuadrada ----------
        function equivalencia() {
            const f = parseFloat($('#txtFactor').val());
            $('#lblEquiv').text(f > 0 ? `1 v² = ${(1 / f).toFixed(4)} m²  ·  1 vara = ${Math.sqrt(1 / f).toFixed(4)} m` : '');
        }
        $('#txtFactor').on('input', equivalencia);
        $('#btnFactor').on('click', function() {
            $('#txtFactor').val(factorV2);
            equivalencia();
            M.updateTextFields();
            modalFac.open();
        });
        $('#btnFacGuardar').on('click', function() {
            const f = parseFloat($('#txtFactor').val());
            if (!(f >= 0.5 && f <= 3)) return toast('El factor debe estar entre 0.5 y 3.');
            const $btn = $(this).prop('disabled', true);
            $.post(API, {
                    action: 'guardarFactor',
                    factor: f
                }, function(r) {
                    if (r.success) {
                        factorV2 = r.factor;
                        modalFac.close();
                        toast(r.msg);
                    } else toast(r.error || 'No se pudo guardar');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar el factor')))
                .always(() => $btn.prop('disabled', false));
        });

        // ---------- plano interactivo ----------
        const PLANO_API = '../../controllers/PlanoController.php';
        const EST_PLANO = {
            DISPONIBLE: 'Disponible',
            APARTADO: 'Apartado',
            VENDIDO: 'Vendido',
            NO_DISPONIBLE: 'No disponible'
        };
        const EST_ORDEN = ['DISPONIBLE', 'APARTADO', 'VENDIDO', 'NO_DISPONIBLE'];
        const CHIP_PLANO = {
            DISPONIBLE: 'green lighten-4',
            APARTADO: 'amber lighten-4',
            VENDIDO: 'red lighten-4',
            NO_DISPONIBLE: 'blue-grey lighten-4'
        };

        let vistaPlano = false;
        let pl = null;
        let plSel = 0;
        let plOcultos = {};
        let plZoom = 1;
        let plCodigos = true;
        let plPrima = null;
        let plPlazo = 36;
        let plProy = '';
        let plEtapaSel = '';
        let editor = null;
        let cargandoPlano = 0;
        let imgMostrada = '';

        const nombreInm = i => (i.Bloque ? i.Bloque + '-' : '') + i.Codigo;
        const etapaPlano = () => parseInt($('#selEtapaP').val(), 10) || 0;
        const zonaDe = i => (editor && Object.prototype.hasOwnProperty.call(editor.zonas, i.IdInmueble)) ? editor.zonas[i.IdInmueble] : i.zona;
        const cambiosEditor = () => editor ? Object.keys(editor.cambios).length : 0;
        const confirmarSalirEditor = () => !cambiosEditor() || confirm('Tiene cambios sin guardar en el plano. ¿Descartarlos?');

        function refrescar() {
            cargar();
            if (vistaPlano && etapaPlano()) cargarPlano(true);
        }

        function cambiarVista(plano) {
            if (plano === vistaPlano) return;
            if (editor) {
                if (!confirmarSalirEditor()) return;
                salirEditor(true);
            }
            vistaPlano = plano;
            $('#vistaLista').toggle(!plano);
            $('#vistaPlano').toggle(plano);
            $('#btnVistaLista').toggleClass('activo', !plano);
            $('#btnVistaPlano').toggleClass('activo', plano);
            if (plano) iniciarPlano();
            else cargar();
        }
        $('#btnVistaLista').on('click', () => cambiarVista(false));
        $('#btnVistaPlano').on('click', () => cambiarVista(true));

        function iniciarPlano() {
            if (!$('#selProyP option').length) {
                llenarProyectos('selProyP', false, false);
                llenarEtapas('selEtapaP', '', false, false);
            }
            if (!etapaPlano()) {
                const pr = $('#selProyF').val() || (cat.proyectos.length === 1 ? cat.proyectos[0].IdProyecto : '');
                if (pr) {
                    $('#selProyP').val(pr);
                    refrescarSelect('selProyP');
                    llenarEtapas('selEtapaP', pr, false, false);
                    let et = $('#selEtapaF').val();
                    if (!et) {
                        const es = cat.etapas.filter(x => String(x.IdProyecto) === String(pr));
                        if (es.length === 1) et = es[0].IdEtapa;
                    }
                    if (et) {
                        $('#selEtapaP').val(et);
                        refrescarSelect('selEtapaP');
                    }
                }
            }
            plProy = $('#selProyP').val() || '';
            plEtapaSel = $('#selEtapaP').val() || '';
            cargarPlano(true);
        }

        $('#selProyP').on('change', function() {
            if (editor && !confirmarSalirEditor()) {
                $(this).val(plProy);
                refrescarSelect('selProyP');
                return;
            }
            if (editor) salirEditor(true);
            plProy = $(this).val() || '';
            llenarEtapas('selEtapaP', plProy, false, false);
            plEtapaSel = '';
            cargarPlano(false);
        });
        $('#selEtapaP').on('change', function() {
            if (editor && !confirmarSalirEditor()) {
                $(this).val(plEtapaSel);
                refrescarSelect('selEtapaP');
                return;
            }
            if (editor) salirEditor(true);
            plEtapaSel = $(this).val() || '';
            cargarPlano(false);
        });

        function mostrarVacio(msg, conSubir) {
            $('#planoLayout').hide();
            $('#planoVacioMsg').text(msg);
            $('#btnSubirPlano2').toggle(!!conSubir);
            $('#planoVacio').show();
        }

        function cargarPlano(conservar) {
            const id = etapaPlano();
            if (!id) {
                pl = null;
                $('#barraPlano').hide();
                return mostrarVacio('Seleccione un proyecto y una etapa para ver su plano.', false);
            }
            const mio = ++cargandoPlano;
            $.getJSON(PLANO_API, {
                action: 'datos',
                etapa: id
            }, function(r) {
                if (mio !== cargandoPlano) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar el plano');
                r.inmuebles.forEach(i => {
                    i.IdInmueble = parseInt(i.IdInmueble, 10);
                });
                pl = r;
                if (!conservar) {
                    plSel = 0;
                    plZoom = 1;
                    plOcultos = {};
                } else if (!pl.inmuebles.some(i => i.IdInmueble === plSel)) plSel = 0;
                renderPlano();
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el plano')));
        }

        function actualizarBarra() {
            const tiene = !!(pl && pl.etapa.tienePlano);
            const g = !!(pl && pl.puedeGestionar && !editor);
            $('#barraPlano').toggle(g);
            $('#btnEditarZonas, #btnQuitarPlano').toggle(tiene);
            $('#btnSubirPlano').html(tiene ? '<i class="bi bi-upload"></i> Cambiar plano' : '<i class="bi bi-upload"></i> Subir plano');
        }

        function renderPlano() {
            const e = pl.etapa;
            actualizarBarra();
            if (!e.tienePlano) {
                return mostrarVacio(pl.puedeGestionar ? 'Esta etapa aún no tiene plano. Suba una imagen PNG, JPG o WEBP del plano.' : 'Esta etapa aún no tiene plano.', pl.puedeGestionar && e.Estado === 'ACTIVA');
            }
            $('#planoVacio').hide();
            $('#planoLayout').css('display', 'flex');
            const src = `${PLANO_API}?action=imagen&etapa=${e.IdEtapa}&v=${e.version}`;
            if (imgMostrada !== src) {
                imgMostrada = src;
                $('#imgPlano').attr('src', src);
            }
            $('#lblPlanoTitulo').text(`${e.Proyecto} › ${e.Nombre}`);
            $('#svgPlano').attr('viewBox', `0 0 ${e.ancho} ${e.alto}`);
            aplicarZoom();
            dibujarZonas();
            pintarLeyenda();
            pintarPanel();
        }

        function aplicarZoom() {
            $('#planoWrap').css('width', (plZoom * 100) + '%');
            $('#lblZoom').text(Math.round(plZoom * 100) + '%');
        }
        $('#btnZoomMas').on('click', () => {
            plZoom = Math.min(3, plZoom + 0.25);
            aplicarZoom();
        });
        $('#btnZoomMenos').on('click', () => {
            plZoom = Math.max(1, plZoom - 0.25);
            aplicarZoom();
        });
        $('#btnCodigos').on('click', () => {
            plCodigos = !plCodigos;
            dibujarZonas();
        });

        function dibujarZonas() {
            if (!pl || !pl.etapa.tienePlano) return;
            const W = pl.etapa.ancho,
                H = pl.etapa.alto;
            let h = `<rect x="0" y="0" width="${W}" height="${H}" fill="transparent"></rect>`;
            let lbl = '';
            pl.inmuebles.forEach(i => {
                const z = zonaDe(i);
                if (!z) return;
                const oculto = !editor && plOcultos[i.EstadoPlano];
                const xs = z.map(p => p[0] * W),
                    ys = z.map(p => p[1] * H);
                const pts = xs.map((x, k) => x.toFixed(1) + ',' + ys[k].toFixed(1)).join(' ');
                const cls = 'zona est-' + i.EstadoPlano + (!editor && i.IdInmueble === plSel ? ' sel' : '') +
                    (editor && editor.activo === i.IdInmueble ? ' activa' : '') + (oculto ? ' oculta' : '');
                h += `<polygon class="${cls}" data-id="${i.IdInmueble}" points="${pts}"><title>${esc(nombreInm(i))} · ${EST_PLANO[i.EstadoPlano]} · ${dinero(i.PrecioVenta)}</title></polygon>`;
                if (plCodigos && !oculto) {
                    const x0 = Math.min.apply(null, xs),
                        x1 = Math.max.apply(null, xs),
                        y0 = Math.min.apply(null, ys),
                        y1 = Math.max.apply(null, ys);
                    const txt = nombreInm(i);
                    const fs = Math.min((y1 - y0) * 0.5, (x1 - x0) / (txt.length * 0.62 + 0.4), W * 0.02);
                    if (fs >= W * 0.004) lbl += `<text class="zona-lbl" x="${((x0 + x1) / 2).toFixed(1)}" y="${((y0 + y1) / 2).toFixed(1)}" font-size="${fs.toFixed(1)}" text-anchor="middle" dominant-baseline="central">${esc(txt)}</text>`;
                }
            });
            $('#svgPlano').html(h + lbl);
            if (editor) dibujarTrazo();
        }

        function pintarLeyenda() {
            const cnt = {};
            EST_ORDEN.forEach(k => cnt[k] = 0);
            pl.inmuebles.forEach(i => cnt[i.EstadoPlano]++);
            const ubic = pl.inmuebles.filter(i => zonaDe(i)).length;
            $('#leyenda').html(EST_ORDEN.map(k => `<span class="ley ${plOcultos[k] ? 'off' : ''}" data-e="${k}" title="Clic para mostrar u ocultar"><i class="ley-c est-${k}"></i>${EST_PLANO[k]} <b>${cnt[k]}</b></span>`).join('') +
                `<span class="ley-info">${ubic} de ${pl.inmuebles.length} ubicados en el plano</span>`);
        }
        $('#leyenda').on('click', '.ley', function() {
            const k = $(this).data('e');
            plOcultos[k] = !plOcultos[k];
            pintarLeyenda();
            dibujarZonas();
        });

        $('#svgPlano').on('click', '.zona', function() {
            if (editor) return;
            plSel = parseInt($(this).data('id'), 10);
            dibujarZonas();
            pintarPanel();
        });

        // ---------- panel del lote y simulador ----------
        function plazosDisponibles() {
            const mx = pl.config.cuotasMax;
            let p = [12, 24, 36, 48, 60];
            if (mx) {
                p = p.filter(x => x <= mx);
                if (!p.length) p = [mx];
            }
            return p;
        }

        function calcular(precio, primaPct, n) {
            const prima = Math.round(precio * primaPct) / 100;
            const fin = Math.max(0, precio - prima);
            const tasa = num(pl.config.tasa);
            const metodo = pl.config.metodo;
            let cuota;
            if (tasa <= 0 || metodo === 'SIN_INTERES') cuota = fin / n;
            else if (metodo === 'PLANO') cuota = (fin + fin * (tasa / 100) * (n / 12)) / n;
            else {
                const r = tasa / 100 / 12;
                cuota = fin * r / (1 - Math.pow(1 + r, -n));
            }
            return {
                prima: prima,
                fin: fin,
                cuota: Math.round(cuota * 100) / 100
            };
        }

        function textoSimulador(i) {
            const precio = num(i.PrecioVenta);
            const plazos = plazosDisponibles();
            if (plazos.indexOf(plPlazo) < 0) plPlazo = plazos.reduce((a, b) => Math.abs(b - 36) < Math.abs(a - 36) ? b : a);
            const pm = Math.min(num(pl.config.primaMin), 90);
            if (plPrima === null || plPrima < pm) plPrima = Math.max(pm, Math.min(10, 90));
            const c = calcular(precio, plPrima, plPlazo);
            const conInteres = num(pl.config.tasa) > 0 && pl.config.metodo !== 'SIN_INTERES';
            return `<div class="pl-etq"><span>Prima</span><span id="lblPrima">${dinero(c.prima)} (${plPrima}%)</span></div>
                <input type="range" id="rngPrima" min="${pm}" max="90" step="1" value="${plPrima}">
                <div class="pl-etq"><span>Plazo en meses</span></div>
                <div class="pl-plazos">${plazos.map(p => `<button type="button" class="btn-plazo ${p === plPlazo ? 'on' : ''}" data-p="${p}">${p}</button>`).join('')}</div>
                <hr style="border:0;border-top:1px solid #e0e0e0;margin:10px 0;">
                <div class="grey-text" id="lblCuotaEtq">${conInteres ? `Cuota mensual, con ${num(pl.config.tasa)}% de interés anual` : 'Cuota mensual, sin interés'}</div>
                <div class="pl-cuota" id="lblCuota">${dinero(c.cuota)}</div>
                <div class="grey-text" id="lblFin">A financiar: ${dinero(c.fin)} en ${plPlazo} cuotas.</div>
                <div class="grey-text" style="font-size:12px;margin-top:6px;">Cálculo de referencia; la cuota final se define en el contrato.</div>`;
        }

        function actualizarCuota() {
            const i = pl.inmuebles.find(x => x.IdInmueble === plSel);
            if (!i) return;
            const c = calcular(num(i.PrecioVenta), plPrima, plPlazo);
            $('#lblPrima').text(`${dinero(c.prima)} (${plPrima}%)`);
            $('#lblCuota').text(dinero(c.cuota));
            $('#lblFin').text(`A financiar: ${dinero(c.fin)} en ${plPlazo} cuotas.`);
        }

        $('#panelLote').on('input', '#rngPrima', function() {
            plPrima = parseInt($(this).val(), 10);
            actualizarCuota();
        });
        $('#panelLote').on('click', '.btn-plazo', function() {
            plPlazo = parseInt($(this).data('p'), 10);
            $('#panelLote .btn-plazo').removeClass('on');
            $(this).addClass('on');
            actualizarCuota();
        });

        function botonesPanel(i) {
            if (!pl.puedeGestionar) return '';
            const b = (e, cls, ico, tit) => `<button type="button" class="btn-small ${cls} waves-effect waves-light btn-pl-estado" data-e="${e}"><i class="bi ${ico}"></i> ${tit}</button>`;
            let h = '<button type="button" class="btn-small blue waves-effect waves-light" id="btnPlEditar"><i class="bi bi-pencil"></i> Editar</button>';
            if (i.EstadoComercial === 'DISPONIBLE') h += b('RESERVADO', 'orange', 'bi-bookmark', 'Reservar') + b('RETIRADO', 'grey', 'bi-archive', 'Retirar');
            else if (i.EstadoComercial === 'RESERVADO') h += b('DISPONIBLE', 'green', 'bi-unlock', 'Liberar reserva');
            else if (i.EstadoComercial === 'RETIRADO') h += b('DISPONIBLE', 'green', 'bi-arrow-counterclockwise', 'Volver a disponible');
            return `<div class="pl-acc">${h}</div>`;
        }

        function pintarPanel() {
            if (editor) return;
            $('#panelEditor').hide();
            const $p = $('#panelLote').show();
            const i = pl.inmuebles.find(x => x.IdInmueble === plSel);
            if (!i) {
                $p.html('<div class="pl-vacio"><i class="bi bi-hand-index"></i>Seleccione un lote en el plano para ver su detalle.</div>');
                return;
            }
            const viv = i.TipoInmueble === 'VIVIENDA';
            const disp = i.EstadoPlano === 'DISPONIBLE';
            let msg = '';
            if (!disp) {
                const pal = {
                    VENDIDO: viv ? 'vendida' : 'vendido',
                    APARTADO: viv ? 'apartada' : 'apartado',
                    NO_DISPONIBLE: 'no disponible por ahora'
                } [i.EstadoPlano];
                msg = `<div class="pl-nota">${viv ? 'Esta vivienda' : 'Este lote'} está ${pal}. Elija uno en verde para armar su cuota.</div>`;
            }
            $p.html(`<div class="pl-sub">${viv ? 'Vivienda' : 'Lote'}</div>
                <div class="pl-titulo"><span>${esc(nombreInm(i))}</span><span class="chip chip-sm ${CHIP_PLANO[i.EstadoPlano]}" style="font-family:inherit;font-size:13px;">${EST_PLANO[i.EstadoPlano]}</span></div>
                <div class="pl-datos">
                    <div><small>Área</small><b>${area(i.AreaM2)} m²</b><br><small>${area(i.AreaV2)} v²</small></div>
                    <div><small>${tieneContrato(i) ? 'Precio del contrato' : 'Precio'}</small><b>${dinero(tieneContrato(i) ? i.PrecioContrato : i.PrecioVenta)}</b>${tieneContrato(i) && Math.abs(num(i.PrecioContrato) - num(i.PrecioVenta)) > 0.004 ? '<br><small>Lista: ' + dinero(i.PrecioVenta) + '</small>' : ''}</div>
                </div>
                ${disp ? (num(i.PrecioVenta) > 0 ? textoSimulador(i) : '<div class="pl-nota">Este inmueble no tiene precio definido.</div>') : msg}
                ${botonesPanel(i)}`);
        }

        $('#panelLote').on('click', '#btnPlEditar', function() {
            $.getJSON(API, {
                action: 'obtener',
                id: plSel
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el inmueble');
                abrirFormulario(r.data);
            }).fail(xhr => toast(errorDe(xhr, 'Error al cargar el inmueble')));
        });
        $('#panelLote').on('click', '.btn-pl-estado', function() {
            const i = pl.inmuebles.find(x => x.IdInmueble === plSel);
            if (!i) return;
            const e = $(this).data('e');
            if (!confirm(`¿Cambiar ${nombreInm(i)} a ${e}?`)) return;
            $.post(API, {
                action: 'estado',
                id: i.IdInmueble,
                estado: e
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    refrescar();
                } else toast(r.error || 'No se pudo cambiar el estado');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al cambiar el estado')));
        });

        // ---------- subir y quitar plano ----------
        function elegirPlano() {
            if (!etapaPlano()) return toast('Seleccione la etapa.');
            if (pl && pl.etapa.tienePlano && !confirm('Se reemplazará el plano actual. Las zonas ya ubicadas se conservan. ¿Continuar?')) return;
            $('#filePlano').val('').trigger('click');
        }
        $('#btnSubirPlano, #btnSubirPlano2').on('click', elegirPlano);
        $('#filePlano').on('change', function() {
            const f = this.files[0];
            if (!f) return;
            if (!/^image\/(png|jpeg|webp)$/.test(f.type)) return toast('Use una imagen PNG, JPG o WEBP.');
            if (f.size > 10 * 1024 * 1024) return toast('El plano no puede pesar más de 10 MB.');
            const fd = new FormData();
            fd.append('action', 'subir');
            fd.append('etapa', etapaPlano());
            fd.append('plano', f);
            toast('Subiendo plano...');
            $.ajax({
                url: PLANO_API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(function(r) {
                if (!r.success) return toast(r.error || 'No se pudo subir el plano');
                toast(r.msg);
                if (r.aviso) setTimeout(() => toast(r.aviso), 3700);
                cargarPlano(true);
            }).fail(xhr => toast(errorDe(xhr, 'Error al subir el plano')));
        });
        $('#btnQuitarPlano').on('click', function() {
            if (!confirm('Se eliminará el plano y la ubicación de todos los lotes sobre él. ¿Continuar?')) return;
            $.post(PLANO_API, {
                action: 'quitar',
                etapa: etapaPlano()
            }, function(r) {
                if (r.success) {
                    toast(r.msg);
                    cargarPlano(true);
                } else toast(r.error || 'No se pudo quitar el plano');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al quitar el plano')));
        });

        // ---------- editor de zonas ----------
        const AYUDA_ED = {
            rect: 'Elija un inmueble de la lista y arrastre sobre el plano para marcar su lote.',
            poly: 'Elija un inmueble y haga clic en cada esquina. Doble clic, Enter o clic en el primer punto cierran la zona. Esc cancela y Retroceso quita el último punto.'
        };

        function entrarEditor() {
            if (!pl || !pl.etapa.tienePlano) return;
            if (pl.etapa.Estado !== 'ACTIVA') return toast('La etapa está inactiva.');
            if (!pl.inmuebles.length) return toast('Esta etapa aún no tiene inmuebles. Créelos primero.');
            editor = {
                zonas: {},
                cambios: {},
                activo: 0,
                herr: 'rect',
                trazo: null,
                puntos: [],
                cursor: null
            };
            const primero = pl.inmuebles.find(i => !i.zona);
            editor.activo = primero ? primero.IdInmueble : 0;
            $('#planoWrap').addClass('editando');
            $('#panelLote').hide();
            $('#panelEditor').html(`<div class="pl-sub">Modo edición</div>
                <div class="pl-titulo" style="font-size:1.2rem;">Ubicar inmuebles</div>
                <div class="ed-herr">
                    <button type="button" class="btn-herr on" data-h="rect"><i class="bi bi-bounding-box-circles"></i> Rectángulo</button>
                    <button type="button" class="btn-herr" data-h="poly"><i class="bi bi-pentagon"></i> Polígono</button>
                </div>
                <div class="ed-ayuda" id="edAyuda">${AYUDA_ED.rect}</div>
                <div class="input-field" style="margin:6px 0 0;"><input type="text" id="txtBuscarEd" autocomplete="off"><label for="txtBuscarEd">Buscar inmueble...</label></div>
                <div class="ed-lista" id="edLista"></div>
                <div class="grey-text" id="edContador"></div>
                <div class="pl-acc">
                    <button type="button" class="btn-small green waves-effect waves-light" id="btnEdGuardar"><i class="bi bi-check-lg"></i> Guardar zonas</button>
                    <button type="button" class="btn-small btn-flat waves-effect" id="btnEdCancelar">Cancelar</button>
                </div>`).show();
            actualizarBarra();
            pintarListaEditor();
            dibujarZonas();
            pintarLeyenda();
        }
        $('#btnEditarZonas').on('click', entrarEditor);

        function salirEditor(silencioso) {
            editor = null;
            $('#planoWrap').removeClass('editando');
            $('#panelEditor').hide().empty();
            actualizarBarra();
            if (!silencioso && pl) {
                dibujarZonas();
                pintarLeyenda();
                pintarPanel();
            }
        }

        function pintarListaEditor() {
            if (!editor) return;
            const q = ($('#txtBuscarEd').val() || '').trim().toLowerCase();
            const filas = pl.inmuebles.filter(i => !q || nombreInm(i).toLowerCase().indexOf(q) >= 0);
            $('#edLista').html(filas.map(i => {
                const ub = !!zonaDe(i);
                return `<div class="ed-fila ${editor.activo === i.IdInmueble ? 'on' : ''}" data-id="${i.IdInmueble}">
                    <i class="bi ${ub ? 'bi-check-circle-fill green-text' : 'bi-circle grey-text'}"></i>
                    <span>${esc(nombreInm(i))}</span><span class="grow"></span>
                    <small class="grey-text">${EST_PLANO[i.EstadoPlano]}</small>
                    ${ub ? '<button type="button" class="ed-quitar" title="Quitar zona"><i class="bi bi-x-lg"></i></button>' : ''}</div>`;
            }).join('') || '<div class="pl-vacio" style="padding:14px;">Sin resultados.</div>');
            const ubic = pl.inmuebles.filter(i => zonaDe(i)).length;
            $('#edContador').text(`Ubicados ${ubic} de ${pl.inmuebles.length}` + (cambiosEditor() ? ` · ${cambiosEditor()} cambio(s) sin guardar` : ''));
            const fila = $('#edLista .ed-fila.on')[0];
            if (fila && fila.scrollIntoView) fila.scrollIntoView({
                block: 'nearest'
            });
        }

        $('#panelEditor').on('input', '#txtBuscarEd', pintarListaEditor);
        $('#panelEditor').on('click', '.ed-fila', function(ev) {
            if ($(ev.target).closest('.ed-quitar').length) return;
            cancelarTrazo();
            editor.activo = parseInt($(this).data('id'), 10);
            pintarListaEditor();
            dibujarZonas();
        });
        $('#panelEditor').on('click', '.ed-quitar', function() {
            const id = parseInt($(this).closest('.ed-fila').data('id'), 10);
            editor.zonas[id] = null;
            editor.cambios[id] = true;
            pintarListaEditor();
            dibujarZonas();
            pintarLeyenda();
        });
        $('#panelEditor').on('mouseenter', '.ed-fila', function() {
            $('#svgPlano polygon[data-id="' + $(this).data('id') + '"]').addClass('hov');
        }).on('mouseleave', '.ed-fila', function() {
            $('#svgPlano polygon.hov').removeClass('hov');
        });
        $('#panelEditor').on('click', '.btn-herr', function() {
            cancelarTrazo();
            editor.herr = $(this).data('h');
            $('#panelEditor .btn-herr').removeClass('on');
            $(this).addClass('on');
            $('#edAyuda').text(AYUDA_ED[editor.herr]);
        });
        $('#panelEditor').on('click', '#btnEdCancelar', function() {
            if (!confirmarSalirEditor()) return;
            salirEditor();
        });
        $('#panelEditor').on('click', '#btnEdGuardar', function() {
            const payload = {};
            Object.keys(editor.cambios).forEach(id => {
                payload[id] = editor.zonas[id];
            });
            if (!Object.keys(payload).length) return salirEditor();
            const $b = $(this).prop('disabled', true);
            $.post(PLANO_API, {
                    action: 'guardarZonas',
                    etapa: etapaPlano(),
                    zonas: JSON.stringify(payload)
                }, function(r) {
                    if (r.success) {
                        toast(r.msg);
                        salirEditor(true);
                        cargarPlano(true);
                    } else toast(r.error || 'No se pudieron guardar las zonas');
                }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al guardar las zonas')))
                .always(() => $b.prop('disabled', false));
        });

        function ptFrac(ev) {
            const r = document.getElementById('svgPlano').getBoundingClientRect();
            const c = v => Math.max(0, Math.min(1, v));
            return [c((ev.clientX - r.left) / r.width), c((ev.clientY - r.top) / r.height)];
        }
        const distPx = (a, b) => {
            const r = document.getElementById('svgPlano').getBoundingClientRect();
            return Math.hypot((a[0] - b[0]) * r.width, (a[1] - b[1]) * r.height);
        };

        function cancelarTrazo() {
            if (!editor) return;
            editor.trazo = null;
            editor.puntos = [];
            editor.cursor = null;
            dibujarTrazo();
        }

        function dibujarTrazo() {
            const svg = document.getElementById('svgPlano');
            const g = svg.querySelector('#gTrazo');
            if (g) g.remove();
            if (!editor || !pl) return;
            const W = pl.etapa.ancho,
                H = pl.etapa.alto;
            let h = '';
            if (editor.herr === 'rect' && editor.trazo) {
                const a = editor.trazo.ini,
                    b = editor.trazo.fin;
                h = `<rect class="trazo" x="${Math.min(a[0], b[0]) * W}" y="${Math.min(a[1], b[1]) * H}" width="${Math.abs(a[0] - b[0]) * W}" height="${Math.abs(a[1] - b[1]) * H}"></rect>`;
            } else if (editor.herr === 'poly' && editor.puntos.length) {
                const pts = editor.puntos.concat(editor.cursor ? [editor.cursor] : []);
                h = `<polyline class="trazo" points="${pts.map(p => (p[0] * W).toFixed(1) + ',' + (p[1] * H).toFixed(1)).join(' ')}"></polyline>` +
                    editor.puntos.map(p => `<circle class="trazo-pt" cx="${(p[0] * W).toFixed(1)}" cy="${(p[1] * H).toFixed(1)}" r="${(W * 0.003).toFixed(1)}"></circle>`).join('');
            }
            svg.insertAdjacentHTML('beforeend', `<g id="gTrazo">${h}</g>`);
        }

        function asignarZona(pts) {
            const id = editor.activo;
            editor.zonas[id] = pts;
            editor.cambios[id] = true;
            const lista = pl.inmuebles;
            const idx = lista.findIndex(i => i.IdInmueble === id);
            let sig = lista.slice(idx + 1).find(i => !zonaDe(i)) || lista.find(i => !zonaDe(i));
            editor.activo = sig ? sig.IdInmueble : 0;
            cancelarTrazo();
            pintarListaEditor();
            dibujarZonas();
            pintarLeyenda();
        }

        function cerrarPoligono() {
            if (!editor || editor.puntos.length < 3) return;
            const pts = editor.puntos.slice();
            asignarZona(pts);
        }

        $('#svgPlano').on('pointerdown', function(ev) {
            if (!editor || ev.button > 0) return;
            if (!editor.activo) return toast('Elija primero el inmueble en la lista de la derecha.');
            const p = ptFrac(ev);
            if (editor.herr === 'rect') {
                editor.trazo = {
                    ini: p,
                    fin: p
                };
                this.setPointerCapture(ev.pointerId);
                ev.preventDefault();
                dibujarTrazo();
            } else {
                const pts = editor.puntos;
                if (pts.length >= 3 && distPx(p, pts[0]) < 10) return cerrarPoligono();
                if (pts.length && distPx(p, pts[pts.length - 1]) < 4) return;
                pts.push(p);
                editor.cursor = p;
                dibujarTrazo();
            }
        });
        $('#svgPlano').on('pointermove', function(ev) {
            if (!editor) return;
            const p = ptFrac(ev);
            if (editor.herr === 'rect' && editor.trazo) {
                editor.trazo.fin = p;
                dibujarTrazo();
            } else if (editor.herr === 'poly' && editor.puntos.length) {
                editor.cursor = p;
                dibujarTrazo();
            }
        });
        $('#svgPlano').on('pointerup pointercancel', function(ev) {
            if (!editor || editor.herr !== 'rect' || !editor.trazo) return;
            const a = editor.trazo.ini,
                b = ptFrac(ev);
            const x0 = Math.min(a[0], b[0]),
                x1 = Math.max(a[0], b[0]),
                y0 = Math.min(a[1], b[1]),
                y1 = Math.max(a[1], b[1]);
            if (distPx([x0, 0], [x1, 0]) < 6 || distPx([0, y0], [0, y1]) < 6) return cancelarTrazo();
            asignarZona([
                [x0, y0],
                [x1, y0],
                [x1, y1],
                [x0, y1]
            ]);
        });
        $('#svgPlano').on('dblclick', function() {
            if (editor && editor.herr === 'poly') cerrarPoligono();
        });
        $(document).off('keydown.plano').on('keydown.plano', function(ev) {
            if (!editor || $(ev.target).is('input, textarea, select')) return;
            if (ev.key === 'Enter') {
                cerrarPoligono();
            } else if (ev.key === 'Escape') {
                cancelarTrazo();
            } else if (ev.key === 'Backspace' && editor.herr === 'poly' && editor.puntos.length) {
                ev.preventDefault();
                editor.puntos.pop();
                dibujarTrazo();
            }
        });

        // ---------- arranque ----------
        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar el módulo');
            moneda = r.moneda || 'L';
            puedeGestionar = !!r.puedeGestionar;
            factorV2 = parseFloat(r.factorV2) || factorV2;
            cat = {
                proyectos: r.proyectos,
                etapas: r.etapas
            };
            $('#lblEmpresa').text('· ' + (r.empresa || ''));
            $('#btnNuevo, #btnSerie, #btnFactor').toggle(puedeGestionar);
            llenarProyectos('selProyF', false, true);
            llenarEtapas('selEtapaF', '', false, true);
            cargar();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar el módulo')));
    };
</script>