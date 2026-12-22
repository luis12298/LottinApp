<style>
    /* ═══ Estilos propios del Punto de Venta ═══ */
    body {
        background-color: #f1f3f5;
    }

    .font-mono,
    #barcode {
        font-family: ui-monospace, Consolas, monospace;
    }

    .qty-input {
        -moz-appearance: textfield;
    }

    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    /* Fila input + botón (reemplaza input-group) */
    .pos-row {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pos-row .input-field {
        flex: 1;
        margin-top: .5rem;
        margin-bottom: .5rem;
    }

    .pos-row .input-field .prefix {
        font-size: 1.4rem;
        top: .85rem;
        color: var(--text-muted);
    }

    /* Autocompletado de clientes */
    .client-list {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 100%;
        margin-bottom: 4px !important;
        z-index: 1050;
        max-height: 260px;
        overflow: auto;
        margin: 0;
        background: #fff;
        box-shadow: var(--shadow-md);
    }

    .client-list .collection-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 12px;
        cursor: pointer;
        color: var(--text) !important;
        line-height: 1.4;
    }

    .client-list .collection-item:hover {
        background: var(--accent-soft) !important;
    }

    .client-list .disp {
        margin-left: auto;
        font-size: 12px;
        color: var(--text-muted);
    }

    .client-info {
        font-size: 13px;
        color: var(--text-muted);
        margin: 0;
    }

    /* Código de barras: grande y bien visible */
    .barcode-box {
        margin-bottom: 14px;
    }

    .barcode-label {
        display: block;
        margin-bottom: 6px;
        font-size: 14px;
        font-weight: 600;
        color: var(--accent);
    }

    .barcode-box #barcode {
        flex: 1;
        height: 64px;
        margin: 0;
        padding: 0 18px;
        font-size: 1.7rem;
        letter-spacing: .5px;
        background: #fff;
        border: 2px solid var(--accent);
        border-radius: 8px;
        box-shadow: 0 0 0 4px var(--accent-soft);
        box-sizing: border-box;
        outline: none;
    }

    .barcode-box #barcode:focus {
        box-shadow: 0 0 0 5px var(--accent-soft), 0 2px 8px rgba(0, 0, 0, .12);
    }

    .barcode-box #barcode::placeholder {
        font-size: 1.1rem;
        letter-spacing: 0;
    }

    .barcode-box .btn-large {
        height: 64px;
        line-height: 64px;
        padding: 0 26px;
        font-size: 1rem;
    }

    /* Cliente en el pie */
    .pos-client {
        padding: 14px 20px 10px;
        border-top: 1px solid var(--border);
        background: #f8fafc;
    }

    .pos-client-row {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .pos-client-label {
        font-size: 15px;
        font-weight: 600;
        color: var(--accent);
        white-space: nowrap;
    }

    .pos-client-field {
        position: relative;
        flex: 1;
    }

    .pos-client-field #clientSearch {
        width: 100%;
        height: 48px;
        margin: 0;
        padding: 0 14px;
        font-size: 1.15rem;
        background: #fff;
        border: 2px solid var(--border);
        border-radius: 8px;
        box-sizing: border-box;
        outline: none;
    }

    .pos-client-field #clientSearch:focus {
        border-color: var(--accent);
    }

    .pos-client-clear {
        height: 48px;
        font-size: 1.4rem;
    }

    .pos-client-sub {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 24px;
        margin-top: 8px;
        min-height: 20px;
    }

    .pos-client-sub .client-info.hide {
        display: none;
    }

    .key-hint {
        opacity: .65;
        font-size: .85em;
        margin-left: 2px;
    }

    /* Pestañas de tickets (antes nav-tabs; NO usar .nav-link: es la clase del sidebar) */
    .card-header.tabs-header {
        padding: 10px 16px 0;
        background: #fff;
    }

    .ticket-tabs {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 4px;
        margin: 0;
    }

    .ticket-tab {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border: 1px solid transparent;
        border-bottom: none;
        border-radius: 6px 6px 0 0;
        margin-bottom: -1px;
        color: var(--text-muted);
        cursor: pointer;
        white-space: nowrap;
    }

    .ticket-tab:hover {
        background: rgba(0, 0, 0, .04);
    }

    .ticket-tab.active {
        background: #fff;
        border-color: var(--border);
        color: var(--accent);
        font-weight: 500;
    }

    .ticket-tab small {
        color: var(--text-muted);
        font-weight: 400;
    }

    .tab-close {
        cursor: pointer;
        font-size: 18px;
        line-height: 1;
        color: var(--text-muted);
    }

    .tab-close:hover {
        color: var(--danger);
    }

    .ticket-tabs .tab-add {
        align-self: center;
        margin-left: 8px;
        margin-bottom: 6px;
    }

    /* Tabla del ticket */
    .pos-table th:first-child,
    .pos-table td:first-child {
        padding-left: 16px;
    }

    .pos-table th:last-child,
    .pos-table td:last-child {
        padding-right: 16px;
    }

    /* Tabla más grande y cómoda de leer (ticket y buscador) */
    #ticketTable,
    #searchModal .pos-table {
        font-size: 1.1rem;
    }

    #ticketTable th,
    #ticketTable td,
    #searchModal .pos-table th,
    #searchModal .pos-table td {
        padding-top: 14px;
        padding-bottom: 14px;
    }

    #ticketTable .qty-box input {
        height: 38px;
        font-size: 1.05rem;
    }

    #ticketTable .qty-unit {
        font-size: 13px;
    }

    #ticketTable .font-mono {
        font-size: 1rem;
    }

    .pos-table tr.row-warning td {
        background: #fff8e1;
    }

    .pos-table tr.row-active td {
        background: var(--accent-soft);
    }

    .qty-box {
        display: flex;
        border: 1px solid var(--border);
        border-radius: var(--radius);
        overflow: hidden;
        background: #fff;
    }

    .qty-box:focus-within {
        border-color: var(--accent);
    }

    .qty-box input {
        flex: 1;
        min-width: 0;
        border: none;
        outline: none;
        height: 30px;
        padding: 0 8px;
        text-align: right;
        background: transparent;
    }

    .qty-unit {
        display: flex;
        align-items: center;
        padding: 0 8px;
        font-size: 12px;
        color: var(--text-muted);
        background: #f5f5f5;
        border-left: 1px solid var(--border);
    }

    .empty-state {
        text-align: center;
        color: var(--text-muted);
        padding: 48px 16px;
    }

    .empty-state p {
        margin: 0 0 4px;
    }

    /* Layout: la tarjeta del ticket ocupa el alto de la pantalla y el bloque Cliente + totales queda abajo
       (pegado al borde inferior aunque el carrito esté vacío o tenga muchas líneas). */
    .pos-wrap {
        display: flex;
        flex-direction: column;
        min-height: calc(100vh - 110px);
    }

    .pos-wrap>.card {
        overflow: visible;
        /* necesario para que el pie "sticky" funcione dentro de la tarjeta */
    }

    .pos-wrap>.card.pos-ticket {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
    }

    .pos-ticket>.table-wrap {
        flex: 0 0 auto;
    }

    .pos-ticket>.empty-state {
        flex: 1 1 auto;
        /* sin display propio: así sigue funcionando la clase .hide */
    }

    .pos-bottom {
        margin-top: auto;
        position: sticky;
        bottom: 0;
        z-index: 20;
        background: #fff;
        box-shadow: 0 -4px 10px rgba(0, 0, 0, .06);
    }

    /* Pie con totales */
    .pos-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 14px 20px;
        border-top: 1px solid var(--border);
        background: #fff;
    }

    .totals {
        display: flex;
        flex-wrap: wrap;
        gap: 28px;
    }

    .tot-label {
        font-size: 12px;
        color: var(--text-muted);
    }

    .tot-val {
        font-size: 1.25rem;
    }

    .tot-total {
        font-size: 1.5rem;
        font-weight: 700;
    }

    /* Última venta cobrada: separada de los totales del carrito */
    .tot-ultimo {
        padding-left: 28px;
        border-left: 1px solid var(--border);
    }

    /* Modal de cobro */
    .pay-total {
        font-size: 2.4rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .pay-quick {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .pay-result {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 16px;
    }

    .pay-result-val {
        font-size: 1.5rem;
        font-weight: 700;
    }

    .pay-footer {
        flex-direction: column;
        align-items: stretch !important;
    }

    .pay-print {
        margin-top: 14px;
        padding: 10px 12px;
        border: 1px solid var(--border);
        border-radius: 6px;
        background: #f8fafc;
    }

    .pay-print .form-hint {
        margin: 2px 0 0 32px;
    }

    .key-help {
        font-size: 12px;
        color: var(--text-muted);
        text-align: center;
        margin-top: 6px;
    }

    /* Modal de cantidad */
    .qty-name {
        text-align: center;
        font-size: 1.25rem;
        font-weight: 600;
    }

    .qty-meta {
        text-align: center;
        font-size: 12px;
        color: var(--text-muted);
        margin-bottom: 8px;
    }

    .qty-modal input {
        text-align: right;
    }

    /* Modal de búsqueda: buscador fijo arriba al hacer scroll */
    .search-sticky {
        position: sticky;
        top: -24px;
        background: #fff;
        z-index: 2;
        padding-top: 4px;
    }

    #searchBody tr {
        cursor: pointer;
    }
</style>


<div class="pos-wrap">

    <section class="card">
        <div class="card-content">

            <!-- Sucursal y caja del usuario -->
            <p id="posInfo" class="client-info mb-2"></p>

            <!-- Código de barras -->
            <div class="barcode-box">
                <label for="barcode" class="barcode-label"><i class="fas fa-barcode"></i> Escanee o escriba el código (producto o servicio)</label>
                <div class="pos-row">
                    <input id="barcode" type="text" class="browser-default" autocomplete="off"
                        placeholder="Escanee el código o escríbalo y presione Enter">
                    <button class="btn btn-large waves-effect waves-light" type="button" onclick="addByBarcode()">
                        <i class="fas fa-plus"></i> Agregar
                    </button>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button class="btn-flat btn-sm btn-outline waves-effect" onclick="openSearch()">
                    <i class="fas fa-search"></i> Buscar <span class="key-hint">(F10)</span>
                </button>
                <button class="btn-flat btn-sm btn-outline-red waves-effect waves-red" onclick="cancelTicket()">
                    <i class="fas fa-ban"></i> Cancelar todo <span class="key-hint">(F5)</span>
                </button>
                <button class="btn-flat btn-sm btn-outline waves-effect hide" id="descBtn" type="button" onclick="toggleDescuento()"
                    title="Aplica el descuento a toda la venta (porcentaje en Configuración › Parámetros › Ventas)">
                    <i class="bi bi-percent"></i> <span id="descBtnTxt">Descuento</span> <span class="key-hint">(F6)</span>
                </button>
            </div>
        </div>
    </section>

    <section class="card pos-ticket">
        <div class="card-header tabs-header">
            <div class="ticket-tabs" id="tabsHolder"></div>
        </div>

        <div class="table-wrap">
            <table class="table table-hover table-sm pos-table mb-0" id="ticketTable">
                <thead class="thead-light">
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Código de barras</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th class="text-end">Precio</th>
                        <th class="text-center" style="width:200px;">Cantidad</th>
                        <th class="text-end">Importe</th>
                        <th style="width:50px;"></th>
                    </tr>
                </thead>
                <tbody id="ticketBody"></tbody>
            </table>
        </div>
        <div id="emptyState" class="empty-state">
            <p>El carrito está vacío.</p>
            <small>Escanee un código o use Buscar (F10) para agregar productos y servicios.</small>
        </div>

        <!-- Pie fijo abajo: cliente + totales + botones -->
        <div class="pos-bottom">
            <!-- Cliente (en el pie, junto a los totales y al botón Cobrar) -->
            <div class="pos-client">
                <div class="pos-client-row">
                    <label for="clientSearch" class="pos-client-label"><i class="fas fa-user"></i> Cliente</label>
                    <div class="pos-client-field">
                        <input id="clientSearch" type="text" class="browser-default" autocomplete="off"
                            placeholder="Consumidor Final — escriba nombre o identificación para buscar">
                        <div id="clientList" class="collection client-list hide"></div>
                    </div>
                    <button class="btn-flat btn-outline waves-effect pos-client-clear" type="button" onclick="clearCliente()"
                        title="Volver a Consumidor Final">&times;</button>
                </div>
                <div class="pos-client-sub">
                    <div id="clientInfo" class="client-info"></div>
                    <div id="mayRow" class="client-info hide">
                        <div class="switch">
                            <label>
                                Precio normal
                                <input type="checkbox" id="chkMayorista" checked>
                                <span class="lever"></span>
                                Precio mayorista
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pos-footer">
                <div class="totals">
                    <div>
                        <div class="tot-label">Artículos</div>
                        <div class="tot-val fw-semibold" id="artVal">0</div>
                    </div>
                    <div>
                        <div class="tot-label">Subtotal</div>
                        <div class="tot-val" id="subVal">L 0.00</div>
                    </div>
                    <div id="descBox" class="hide">
                        <div class="tot-label" id="descLabel">Descuento</div>
                        <div class="tot-val text-success" id="descVal">L 0.00</div>
                    </div>
                    <div>
                        <div class="tot-label">ISV</div>
                        <div class="tot-val" id="isvVal">L 0.00</div>
                    </div>
                    <div>
                        <div class="tot-label">Total</div>
                        <div class="tot-total" id="totalVal">L 0.00</div>
                    </div>
                    <div class="tot-ultimo">
                        <div class="tot-label">Pagó con</div>
                        <div class="tot-val fw-semibold" id="pagoConVal">L 0.00</div>
                    </div>
                    <div>
                        <div class="tot-label">Último cambio</div>
                        <div class="tot-val fw-semibold" id="cambioVal">L 0.00</div>
                    </div>
                    <div id="reimpBox" class="hide">
                        <div class="tot-label">Última factura</div>
                        <button type="button" class="btn-flat btn-sm btn-outline waves-effect" onclick="reimprimirUltima()" title="Volver a imprimir la última factura cobrada">
                            <i class="bi bi-printer"></i> Reimprimir
                        </button>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <button class="btn btn-large blue-grey darken-1 waves-effect waves-light" id="cotBtn" onclick="openCot()">
                        <i class="bi bi-file-earmark-text"></i> Cotizar <span class="key-hint">(F8)</span>
                    </button>
                    <button class="btn btn-large green darken-1 waves-effect waves-light" id="chargeBtn" onclick="openPay()">
                        <i class="fas fa-cash-register"></i> Cobrar <span class="key-hint">(F9)</span>
                    </button>
                </div>
            </div>
        </div><!-- /pos-bottom -->
    </section>
</div>

<!-- ═══ Modal: Guardar cotización ═══ -->
<div id="cotModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Guardar cotización</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>
        <p class="mb-2" id="cotResumen"></p>
        <div class="input-field" id="cotNombreBox">
            <input type="text" id="cotNombre" maxlength="100" autocomplete="off">
            <label for="cotNombre">Nombre del cliente (opcional)</label>
        </div>
        <div class="input-field">
            <input type="number" id="cotDias" min="1" max="365" step="1" value="15">
            <label for="cotDias" class="active">Válida por (días)</label>
        </div>
        <div class="input-field">
            <input type="text" id="cotObs" maxlength="250" autocomplete="off">
            <label for="cotObs">Observaciones (opcional)</label>
        </div>
        <p class="form-hint">No descuenta inventario ni registra dinero en caja.</p>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="cotGuardarBtn" onclick="guardarCot()">Guardar cotización</button>
    </div>
</div>

<!-- ═══ Modal: Cobrar ═══ -->
<div id="payModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Cobrar venta</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>

        <div class="tot-label">Total a cobrar</div>
        <div class="pay-total" id="payTotal">L 0.00</div>
        <div class="tot-label text-success hide" id="payDescInfo"></div>
        <div class="tot-label mb-3" id="payCliente">Consumidor Final</div>

        <!-- Selector de método (reemplaza btn-group) -->
        <div class="seg-group mb-3" id="payTabs">
            <button type="button" class="seg-btn active" data-mode="efectivo" onclick="setPayMode('efectivo')">Efectivo</button>
            <button type="button" class="seg-btn" data-mode="tarjeta" onclick="setPayMode('tarjeta')">Tarjeta</button>
            <button type="button" class="seg-btn" data-mode="transferencia" onclick="setPayMode('transferencia')">Transferencia</button>
            <button type="button" class="seg-btn" id="btnCredito" data-mode="credito" onclick="setPayMode('credito')">Crédito</button>
            <button type="button" class="seg-btn" disabled title="Aún no disponible">Mixto</button>
        </div>

        <div id="payPanel-efectivo">
            <div class="input-field input-lg mb-2">
                <input id="cashInput" type="number" min="0" step="0.01" placeholder="0.00" oninput="updatePay()">
                <label for="cashInput" class="active">Efectivo recibido (vacío = exacto)</label>
            </div>
            <div class="pay-quick">
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(null)">Exacto</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(100)">L 100</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(200)">L 200</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(500)">L 500</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(1000)">L 1,000</button>
            </div>
        </div>

        <div id="payPanel-tarjeta" class="hide">
            <div class="alert-box alert-light mb-0">Se cobrará el total con tarjeta.</div>
        </div>

        <div id="payPanel-transferencia" class="hide">
            <div class="alert-box alert-light mb-0">Se cobrará el total por transferencia.</div>
        </div>

        <!-- Referencia (solo tarjeta / transferencia) -->
        <div class="input-field hide" id="payRefBox">
            <input id="payRef" type="text" maxlength="100" autocomplete="off">
            <label for="payRef">No. de autorización / referencia (opcional)</label>
        </div>

        <div id="payPanel-credito" class="hide">
            <div class="alert-box alert-light mb-2" id="creditInfo"></div>
            <div class="input-field">
                <input id="creditDue" type="date">
                <label for="creditDue" class="active">Fecha de vencimiento (opcional)</label>
            </div>
        </div>

        <div id="payResult" class="pay-result">
            <span class="text-muted" id="payResultLabel">Cambio</span>
            <span class="pay-result-val text-success" id="payResultVal">L 0.00</span>
        </div>

        <!-- Imprimir factura: valor inicial desde Configuración › Parámetros › Impresión -->
        <div class="pay-print">
            <label>
                <input type="checkbox" id="payPrint">
                <span><i class="bi bi-printer"></i> Imprimir factura <span class="key-hint">(F7)</span></span>
            </label>
            <div class="form-hint" id="payPrintHint"></div>
        </div>
    </div>
    <div class="modal-footer pay-footer">
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cancelar (Esc)</button>
            <button type="button" class="btn green darken-1 waves-effect waves-light" id="payConfirmBtn" onclick="confirmPay()">Cobrar (Enter)</button>
        </div>
        <div class="key-help">F1 Efectivo &middot; F2 Tarjeta &middot; F3 Transferencia &middot; F4 Crédito &middot; F7 Imprimir &middot; Mixto: próximamente</div>
    </div>
</div>

<!-- ═══ Modal: Buscar producto (modal-fixed-footer = scroll interno, antes modal-dialog-scrollable) ═══ -->
<div id="searchModal" class="modal modal-lg modal-fixed-footer">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Buscar producto o servicio</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>
        <div class="search-sticky">
            <div class="input-field mt-0">
                <i class="fas fa-search prefix"></i>
                <input id="searchInput" type="text" autocomplete="off" placeholder="Nombre, código o categoría (productos y servicios)" oninput="renderSearch()">
                <label for="searchInput" class="active">Buscar</label>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-hover table-sm pos-table mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>Unidad</th>
                        <th class="text-end">Precio</th>
                        <th class="text-end">Existencia</th>
                    </tr>
                </thead>
                <tbody id="searchBody"></tbody>
            </table>
        </div>
        <div id="searchEmpty" class="empty-state hide">No se encontraron productos ni servicios.</div>
    </div>
    <div class="modal-footer">
        <small class="text-muted footer-hint">Use ↑ ↓ y Enter, o haga clic en un producto</small>
        <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cerrar</button>
    </div>
</div>

<!-- ═══ Modal: Cantidad (productos a granel) ═══ -->
<div id="qtyModal" class="modal modal-sm qty-modal">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Cantidad del producto</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>

        <div class="qty-name" id="mName"></div>
        <div class="qty-meta">
            <span id="mCategory"></span> &middot; Existencia: <span id="mStock"></span>
        </div>

        <div class="row mb-0">
            <div class="input-field input-lg col s6">
                <input id="mQty" type="number" min="0" step="0.001" class="qty-input" oninput="modalFromQty()">
                <label for="mQty" class="active">Cantidad (<span id="mUnit"></span>)</label>
            </div>
            <div class="input-field input-lg col s6">
                <input id="mAmount" type="number" min="0" step="0.01" class="qty-input" oninput="modalFromAmount()">
                <label for="mAmount" class="active">Importe actual (L)</label>
            </div>
        </div>

        <div class="text-center">
            <span class="text-muted">Precio unitario:</span>
            <strong class="tot-val" id="mPrice"></strong>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" onclick="acceptQtyModal()">Aceptar</button>
    </div>
</div>

<!-- El toast de Bootstrap ya no hace falta: M.toast() crea su propio contenedor -->

<script>
    window.__moduleInit = function() {
        const API_VENTA = '../../controllers/VentaController.php';
        const API_CLIENTE = '../../controllers/ClienteController.php';
        const API_COT = '../../controllers/CotizacionController.php';

        let PRODUCTS = [];
        let BASE_STOCK = {}; // IdProducto -> stock en unidad base
        let ISV_PCT = 0;
        let METODOS = {}; // efectivo|tarjeta|transferencia -> IdMetodoPago
        let IMPRESION = {
            imprimir: false,
            formato: '80mm',
            pie: '',
            garantia: ''
        }; // viene de Configuración › Parámetros › Impresión
        let DESC = {
            pct: 0,
            puede: false
        }; // botón de descuento: % de Configuración y si el usuario tiene el permiso venta.descuento
        let CAJA = null; // caja abierta del usuario en esta sucursal (null = no puede cobrar todavía)
        let lineaSeq = 0; // las líneas de servicios "a convenir" son siempre líneas nuevas (cada una con su precio)
        let cobrando = false;

        // Última venta cobrada (se conserva al cambiar de módulo y volver, mientras dure la pestaña)
        let ultimoPago = {
            pagoCon: 0,
            cambio: 0,
            idFactura: 0
        };
        try {
            const g = JSON.parse(sessionStorage.getItem('pos_ultimo_pago') || 'null');
            if (g && isFinite(g.pagoCon) && isFinite(g.cambio)) ultimoPago = g;
        } catch (e) {}

        function pintarUltimoPago() {
            document.getElementById('pagoConVal').textContent = money(ultimoPago.pagoCon);
            document.getElementById('cambioVal').textContent = money(ultimoPago.cambio);
            document.getElementById('reimpBox').classList.toggle('hide', !(ultimoPago.idFactura > 0));
        }

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const round2 = x => Math.round((x + Number.EPSILON) * 100) / 100;
        const qtyTxt = n => Number.isInteger(n) ? String(n) : String(parseFloat(n.toFixed(3)));
        // Clave de catálogo: 'P3-0' producto 3 (unidad base), 'P3-1' su presentación 1, 'S5-0' servicio 5
        const keyDe = p => (p.tipo === 'Servicio' ? 'S' : 'P') + p.id + '-' + (p.idPresentacion || 0);
        // Una línea es inválida si no tiene cantidad, o es un servicio a convenir sin precio escrito
        const lineaInvalida = i => i.qty <= 0 || (i.editable && !(i.precio > 0));
        const focusBarcode = () => {
            const b = document.getElementById('barcode');
            if (b) b.focus();
        };

        function pintarInfo(sucursal) {
            const el = document.getElementById('posInfo');
            if (!el) return;
            el.innerHTML = (sucursal ? '<strong>' + esc(sucursal) + '</strong> · ' : '') + (CAJA ?
                'Caja #' + CAJA.IdCaja + ' abierta' :
                '<span class="text-danger fw-semibold">No tiene una caja abierta: ábrala para poder cobrar.</span>');
        }

        function loadInicio(cb) {
            $.getJSON(API_VENTA, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) {
                    showToast(r.error || 'No se pudo cargar la configuración');
                    return;
                }
                ISV_PCT = parseFloat(r.porcentajeISV) || 0;
                METODOS = {};
                r.metodosPago.forEach(m => {
                    METODOS[String(m.Nombre).toLowerCase()] = parseInt(m.IdMetodoPago);
                });
                CAJA = r.caja || null;
                if (r.impresion) IMPRESION = r.impresion;
                DESC = {
                    pct: parseFloat(r.descuentoPct) || 0,
                    puede: !!r.puedeDescuento
                };
                pintarInfo(r.sucursal);
                renderAll();
                if (typeof cb === 'function') cb();
            }).fail(xhr => showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al cargar la configuración'));
        }

        // Catálogo de la sucursal: productos (unidad base y presentaciones) y servicios, en una sola lista
        function loadProducts() {
            $.ajax({
                url: API_VENTA,
                type: 'GET',
                data: {
                    action: 'catalogo'
                },
                dataType: 'json',
                success: function(json) {
                    if (!json || !json.success || !Array.isArray(json.data)) {
                        showToast((json && json.error) || 'No se pudo cargar el catálogo');
                        return;
                    }
                    PRODUCTS = json.data.map(function(p) {
                        const esProd = p.tipo === 'Producto';
                        const pres = p.idPresentacion ? parseInt(p.idPresentacion) : null;
                        return {
                            tipo: p.tipo,
                            id: parseInt(p.id),
                            idProducto: esProd ? parseInt(p.id) : null,
                            idPresentacion: pres,
                            code: String(p.code ?? ''),
                            name: p.name,
                            category: p.category || '',
                            unit: p.unit || 'Unidad',
                            price: Number(p.price) || 0,
                            priceMay: Number(p.priceMay) || 0,
                            stock: p.stock === null ? null : Number(p.stock),
                            factor: Number(p.factor) || 1,
                            isv: parseInt(p.aplicaISV) === 1,
                            bulk: !!p.bulk,
                            editable: parseInt(p.editable) === 1
                        };
                    });
                    BASE_STOCK = {};
                    PRODUCTS.filter(p => p.tipo === 'Producto' && !p.idPresentacion).forEach(p => BASE_STOCK[p.idProducto] = p.stock);

                    // Los tickets abiertos se actualizan con el stock/precio real (no se toca el precio escrito a mano)
                    tickets.forEach(t => t.items.forEach(i => {
                        const p = PRODUCTS.find(x => keyDe(x) === i.refKey);
                        if (p) Object.assign(i, {
                            price: p.price,
                            priceMay: p.priceMay,
                            stock: p.stock,
                            isv: p.isv
                        });
                    }));
                    renderAll();
                    cargarCotizacionPendiente();
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast((xhr.responseJSON && xhr.responseJSON.error) || 'No se pudo cargar el catálogo');
                }
            });
        }

        // Unidades base que consume un ticket de un producto (cajas x factor + sueltas)
        function consumoBase(t, idProducto, exceptoKey) {
            return t.items.filter(i => i.idProducto === idProducto && i.key !== exceptoKey)
                .reduce((s, i) => s + i.qty * i.factor, 0);
        }

        // Máximo vendible de esta línea según el stock compartido caja/unidad
        function maxQty(t, idProducto, idPresentacion, factor, exceptoKey) {
            const libre = (BASE_STOCK[idProducto] ?? 0) - consumoBase(t, idProducto, exceptoKey);
            const max = libre / factor;
            return idPresentacion ? Math.floor(max + 1e-9) : Math.floor(max * 1000 + 1e-9) / 1000;
        }

        let tickets = [{
            id: 1,
            label: "Ticket 1",
            items: [],
            cliente: null,
            usarMayorista: false,
            descuento: false
        }];
        let activeTicketId = 1;
        let nextTicketId = 2;

        function activeTicket() {
            return tickets.find(t => t.id === activeTicketId);
        }

        function itemCount(t) {
            return t.items.reduce((a, i) => a + (i.bulk ? 1 : i.qty), 0);
        }

        // Antes: bootstrap.Toast. Se cierra el anterior para que no se apilen (igual que el toast único).
        function showToast(msg) {
            M.Toast.dismissAll();
            M.toast({
                html: esc(msg),
                displayLength: 1800,
                classes: 'toast-dark'
            });
        }

        function renderTabs() {
            const holder = document.getElementById('tabsHolder');
            holder.innerHTML = "";
            tickets.forEach(t => {
                const totalItems = itemCount(t);
                const totalMoney = ticketTotals(t).total;
                const a = document.createElement('a');
                a.href = '#';
                a.className = 'ticket-tab' + (t.id === activeTicketId ? ' active' : '');
                a.onclick = e => {
                    e.preventDefault();
                    switchTicket(t.id);
                };
                a.innerHTML =
                    `<span>${t.label} <small>${qtyTxt(totalItems)} art. · L ${totalMoney.toFixed(2)}</small></span>` +
                    (tickets.length > 1 ? `<span class="tab-close" onclick="closeTicket(event, ${t.id})" title="Cerrar ticket">&times;</span>` : '');
                holder.appendChild(a);
            });
            const add = document.createElement('button');
            add.type = 'button';
            add.className = 'btn-flat btn-sm btn-outline-blue tab-add';
            add.textContent = '+ Nuevo ticket';
            add.onclick = newTicket;
            holder.appendChild(add);
        }

        function newTicket() {
            const id = nextTicketId++;
            tickets.push({
                id,
                label: `Ticket ${id}`,
                items: [],
                cliente: null,
                usarMayorista: false,
                descuento: false
            });
            activeTicketId = id;
            renderAll();
            showToast('Nuevo ticket creado');
        }

        function switchTicket(id) {
            activeTicketId = id;
            renderAll();
        }

        function closeTicket(evt, id) {
            evt.preventDefault();
            evt.stopPropagation();
            if (tickets.length === 1) return;
            const cerrar = tickets.find(t => t.id === id);
            // un ticket con artículos NO se cierra de un clic: se pierde lo que se había agregado
            if (cerrar && cerrar.items.length > 0 &&
                !confirm('¿Cerrar ' + cerrar.label + '?\nTiene ' + qtyTxt(itemCount(cerrar)) + ' artículo(s) por L ' + ticketTotal(cerrar).toFixed(2) + ' que se perderán.')) {
                return;
            }
            tickets = tickets.filter(t => t.id !== id);
            if (activeTicketId === id) {
                activeTicketId = tickets[0].id;
            }
            renderAll();
        }

        function renderTable() {
            const t = activeTicket();
            const body = document.getElementById('ticketBody');
            const empty = document.getElementById('emptyState');
            const table = document.getElementById('ticketTable');
            body.innerHTML = "";

            if (t.items.length === 0) {
                empty.classList.remove('hide');
                table.classList.add('hide');
                return;
            }
            empty.classList.add('hide');
            table.classList.remove('hide');

            t.items.forEach((item, idx) => {
                const tr = document.createElement('tr');
                if (lineaInvalida(item)) tr.className = 'row-warning';
                tr.innerHTML = `
                        <td>${idx + 1}</td>
                        <td class="font-mono text-muted">${esc(item.code)}</td>
                        <td>${esc(item.name)}${item.idPresentacion ? ` <small class="text-muted">(${qtyTxt(item.factor)} und)</small>` : ''}${item.tipo === 'Servicio' ? ' <span class="chip chip-sm">Servicio</span>' : ''}</td>
                        <td class="text-muted">${esc(item.category)}</td>
                        <td class="text-end">${item.editable ?
                            `<div class="qty-box"><span class="qty-unit">L</span>
                                <input type="number" class="browser-default qty-input" min="0" step="0.01" placeholder="Precio"
                                    value="${item.precio > 0 ? item.precio : ''}" title="Servicio a convenir: escriba el precio"
                                    onchange="setPrecio(${idx}, this.value)"
                                    onkeydown="if(event.key==='Enter'){this.blur();document.getElementById('barcode').focus();}"></div>` :
                            `L ${pv(item, t).toFixed(2)}${pv(item, t) !== item.price ? ' <span class="chip chip-sm chip-warning" title="Precio mayorista">May.</span>' : ''}`}</td>
                        <td>
                            <div class="qty-box">
                                <input type="number" class="browser-default qty-input" min="0"
                                    step="${item.bulk ? '0.001' : '1'}" placeholder="0.00"
                                    value="${item.qty > 0 ? item.qty : ''}"
                                    onchange="setQty(${idx}, this.value)"
                                    onkeydown="if(event.key==='Enter'){this.blur();document.getElementById('barcode').focus();}">
                                <span class="qty-unit">${esc(item.unit)}</span>
                            </div>
                        </td>
                        <td class="text-end fw-semibold">L ${round2(item.qty * pv(item, t)).toFixed(2)}</td>
                        <td class="text-end">
                            <button type="button" class="btn-flat btn-xs btn-outline-red" onclick="removeRow(${idx})" title="Quitar este artículo">&times;</button>
                        </td>`;
                body.appendChild(tr);
            });
        }

        function money(n) {
            return 'L ' + (n < 0 ? '-' : '') + Math.abs(n).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // El cliente es mayorista Y el cajero dejó activado el interruptor de este ticket.
        function aplicaMayorista(t) {
            return !!(t.cliente && t.cliente.mayorista && t.usarMayorista);
        }

        // Precio que se cobra: el mayorista si aplica en el ticket y el artículo lo tiene.
        // (El precio real lo decide la base al cobrar; esto es solo para mostrarlo.)
        function pv(x, t = activeTicket()) {
            if (x.editable) return x.precio > 0 ? x.precio : 0; // servicio a convenir: el precio que escribió el cajero
            return (aplicaMayorista(t) && x.priceMay > 0) ? x.priceMay : x.price;
        }

        // El descuento (botón) se aplica a toda la venta, línea por línea y antes del ISV: igual que sp_crearVenta
        const descActivo = t => !!(t.descuento && DESC.puede && DESC.pct > 0);
        const pctTxt = n => String(parseFloat(Number(n).toFixed(2)));

        function ticketTotals(t) {
            let sub = 0,
                desc = 0,
                isv = 0;
            const pct = descActivo(t) ? DESC.pct : 0;
            t.items.forEach(i => {
                const s = round2(i.qty * pv(i, t));
                const d = pct > 0 ? round2(s * pct / 100) : 0;
                sub += s;
                desc += d;
                if (i.isv) isv += round2((s - d) * ISV_PCT / 100);
            });
            sub = round2(sub);
            desc = round2(desc);
            isv = round2(isv);
            return {
                sub,
                desc,
                isv,
                total: round2(sub - desc + isv)
            };
        }

        function toggleDescuento() {
            if (!DESC.puede || !(DESC.pct > 0)) return;
            const t = activeTicket();
            t.descuento = !t.descuento;
            renderAll();
            showToast(t.descuento ? 'Descuento de ' + pctTxt(DESC.pct) + '% aplicado a la venta' : 'Descuento quitado');
            focusBarcode();
        }

        function pintarDescuento(tt) {
            const t = activeTicket();
            const btn = document.getElementById('descBtn');
            const ok = DESC.puede && DESC.pct > 0;
            btn.classList.toggle('hide', !ok);
            if (ok) {
                const on = !!t.descuento;
                btn.classList.toggle('btn-flat', !on);
                btn.classList.toggle('btn-outline', !on);
                btn.classList.toggle('btn', on);
                btn.classList.toggle('green', on);
                btn.classList.toggle('darken-1', on);
                document.getElementById('descBtnTxt').textContent = 'Descuento ' + pctTxt(DESC.pct) + '%' + (on ? ' aplicado' : '');
            }
            document.getElementById('descBox').classList.toggle('hide', !(tt.desc > 0));
            document.getElementById('descLabel').textContent = 'Descuento ' + pctTxt(DESC.pct) + '%';
            document.getElementById('descVal').textContent = money(-tt.desc);
        }

        function ticketTotal(t) {
            return ticketTotals(t).total;
        }

        function recalc() {
            const t = activeTicket();
            const tt = ticketTotals(t);
            document.getElementById('subVal').textContent = money(tt.sub);
            pintarDescuento(tt);
            document.getElementById('isvVal').textContent = money(tt.isv);
            document.getElementById('totalVal').textContent = money(tt.total);
            document.getElementById('artVal').textContent = itemCount(t);
            document.getElementById('chargeBtn').disabled = cobrando || t.items.length === 0 || t.items.some(lineaInvalida);
            renderTabs();
        }

        function addByBarcode() {
            const input = document.getElementById('barcode');
            const raw = input.value.trim();
            if (!raw) return;

            const product = PRODUCTS.find(p => p.code !== '' && p.code === raw) ||
                PRODUCTS.find(p => p.name.toLowerCase().includes(raw.toLowerCase()));

            input.value = "";
            if (!product) {
                showToast('Producto no encontrado: ' + raw);
                input.focus();
                return;
            }
            addProduct(product);
        }

        function nuevaLinea(p, qty) {
            return {
                key: keyDe(p) + (p.editable ? '#' + (++lineaSeq) : ''), // a convenir: cada línea es independiente
                refKey: keyDe(p),
                tipo: p.tipo,
                id: p.id,
                editable: p.editable,
                precio: p.editable && p.price > 0 ? p.price : null, // precio escrito (servicio a convenir)
                idProducto: p.idProducto,
                idPresentacion: p.idPresentacion,
                factor: p.factor,
                code: p.code,
                name: p.name,
                category: p.category,
                unit: p.unit,
                bulk: p.bulk,
                price: p.price,
                priceMay: p.priceMay,
                stock: p.stock,
                isv: p.isv,
                qty
            };
        }

        function addProduct(product) {
            const input = document.getElementById('barcode');
            if (product.bulk) {
                openQtyModal(product);
                return;
            }

            const t = activeTicket();
            const key = keyDe(product);
            const existing = t.items.find(i => i.key === key);
            const nueva = (existing ? existing.qty : 0) + 1;
            if (product.tipo === 'Producto' && nueva > maxQty(t, product.idProducto, product.idPresentacion, product.factor, key)) {
                showToast('Stock insuficiente de ' + product.name);
                input.focus();
                return;
            }
            if (existing) existing.qty = nueva;
            else t.items.push(nuevaLinea(product, 1));
            input.focus();
            renderAll();
            showToast(product.name + ' agregado');
        }

        document.getElementById('barcode').addEventListener('keydown', e => {
            if (e.key === 'Enter') addByBarcode();
        });

        function setQty(idx, raw) {
            const t = activeTicket();
            const item = t.items[idx];
            const n = parseFloat(String(raw).replace(',', '.'));
            if (isNaN(n) || n <= 0) {
                showToast('Digite una cantidad mayor a 0');
                renderAll();
                return;
            }
            if (!item.bulk && !Number.isInteger(n)) {
                showToast('Este producto se vende por unidad entera');
                renderAll();
                return;
            }
            const q = item.bulk ? Math.round(n * 1000) / 1000 : n;
            const max = item.tipo === 'Servicio' ? Infinity : maxQty(t, item.idProducto, item.idPresentacion, item.factor, item.key);
            if (q > max) {
                showToast('Stock máximo disponible: ' + qtyTxt(max));
                renderAll();
                return;
            }
            item.qty = q;
            renderAll();
        }

        // Precio de un servicio "a convenir" (el cajero lo escribe en la fila)
        function setPrecio(idx, raw) {
            const item = activeTicket().items[idx];
            const n = parseFloat(String(raw).replace(',', '.'));
            if (isNaN(n) || n <= 0 || n > 9999999.99) {
                item.precio = null;
                showToast('Escriba un precio mayor a 0');
            } else {
                item.precio = round2(n);
            }
            renderAll();
        }

        /* ---------------- Modal de cantidad ---------------- */
        let pendingProduct = null;
        const mQty = document.getElementById('mQty');
        const mAmount = document.getElementById('mAmount');
        // onOpenEnd / onCloseEnd reemplazan a shown.bs.modal / hidden.bs.modal
        const qtyModal = M.Modal.init(document.getElementById('qtyModal'), {
            onOpenEnd: () => {
                mQty.focus();
                mQty.select();
            },
            onCloseEnd: focusBarcode
        });

        function openQtyModal(product) {
            pendingProduct = product;
            document.getElementById('mName').textContent = product.name;
            document.getElementById('mCategory').textContent = product.category;
            document.getElementById('mStock').textContent = qtyTxt(product.stock);
            document.getElementById('mUnit').textContent = product.unit;
            document.getElementById('mPrice').textContent = 'L ' + pv(product).toFixed(2);
            mQty.value = 1;
            mAmount.value = pv(product).toFixed(2);
            qtyModal.open();
        }

        function modalFromQty() {
            const q = parseFloat(mQty.value);
            mAmount.value = isNaN(q) ? '' : (q * pv(pendingProduct)).toFixed(2);
        }

        function modalFromAmount() {
            const a = parseFloat(mAmount.value);
            mQty.value = isNaN(a) ? '' : (a / pv(pendingProduct)).toFixed(3);
        }

        function acceptQtyModal() {
            const q = Math.round(parseFloat(mQty.value) * 1000) / 1000;
            if (isNaN(q) || q <= 0) {
                showToast('Digite una cantidad mayor a 0');
                mQty.focus();
                return;
            }
            const t = activeTicket();
            const p = pendingProduct;
            const key = keyDe(p);
            const existing = t.items.find(i => i.key === key);
            const total = Math.round(((existing ? existing.qty : 0) + q) * 1000) / 1000;
            if (total > maxQty(t, p.idProducto, p.idPresentacion, p.factor, key)) {
                showToast('Stock insuficiente de ' + p.name);
                return;
            }
            if (existing) existing.qty = total;
            else t.items.push(nuevaLinea(p, q));
            qtyModal.close();
            renderAll();
            showToast(p.name + ' agregado');
        }

        [mQty, mAmount].forEach(el => el.addEventListener('keydown', e => {
            if (e.key === 'Enter') acceptQtyModal();
        }));

        // Quitar una línea con la x: queda un aviso con "Deshacer" para recuperarla en su mismo lugar
        let lineaQuitada = null; // {ticketId, idx, item}

        function removeRow(idx) {
            const t = activeTicket();
            const item = t.items[idx];
            if (!item) return;
            t.items.splice(idx, 1);
            lineaQuitada = {
                ticketId: t.id,
                idx,
                item
            };
            renderAll();
            M.Toast.dismissAll();
            M.toast({
                html: '<span>' + esc(item.name) + ' quitado</span><button type="button" class="btn-flat toast-action" onclick="undoRemove()">Deshacer</button>',
                displayLength: 5000,
                classes: 'toast-dark'
            });
            focusBarcode();
        }

        function undoRemove() {
            const q = lineaQuitada;
            lineaQuitada = null;
            M.Toast.dismissAll();
            const t = q && tickets.find(x => x.id === q.ticketId);
            if (!t) return;
            const dup = t.items.find(i => i.key === q.item.key); // se volvió a agregar mientras tanto
            if (dup) dup.qty = Math.round((dup.qty + q.item.qty) * 1000) / 1000;
            else t.items.splice(Math.min(q.idx, t.items.length), 0, q.item);
            activeTicketId = t.id;
            renderAll();
            showToast(q.item.name + ' recuperado');
            focusBarcode();
        }

        function cancelTicket() {
            const t = activeTicket();
            if (t.items.length === 0) return;
            if (confirm('¿Cancelar todos los artículos de ' + t.label + '?')) {
                t.items = [];
                t.descuento = false;
                if (t.idCotizacion) {
                    t.idCotizacion = null;
                    t.label = 'Ticket ' + t.id;
                }
                renderAll();
                showToast('Ticket cancelado');
            }
        }

        /* ---------------- Modal de cobro ---------------- */
        const payModal = M.Modal.init(document.getElementById('payModal'), {
            onOpenEnd: focusPay,
            onCloseEnd: focusBarcode
        });
        const cashInput = document.getElementById('cashInput');
        const PAY_NAMES = {
            efectivo: 'Efectivo',
            tarjeta: 'Tarjeta',
            transferencia: 'Transferencia',
            credito: 'Crédito'
        };
        let payMode = 'efectivo';
        let payTotal = 0;

        function openPay() {
            const t = activeTicket();
            if (t.items.length === 0 || t.items.some(lineaInvalida)) {
                showToast(t.items.some(i => i.editable && !(i.precio > 0)) ? 'Escriba el precio de los servicios a convenir' : 'Agregue productos con cantidad válida');
                return;
            }
            if (!CAJA) { // quizá la abrió hace un momento: se vuelve a consultar antes de rechazar
                loadInicio(() => CAJA ? openPay() : showToast('Abra su caja para poder cobrar'));
                return;
            }
            payTotal = ticketTotal(t);
            document.getElementById('payTotal').textContent = money(payTotal);
            const dd = ticketTotals(t).desc;
            const di = document.getElementById('payDescInfo');
            di.textContent = dd > 0 ? 'Incluye descuento de ' + pctTxt(DESC.pct) + '% (' + money(dd) + ')' : '';
            di.classList.toggle('hide', !(dd > 0));
            document.getElementById('payCliente').textContent = (t.cliente ? nombreCliente(t.cliente) : 'Consumidor Final') + (aplicaMayorista(t) ? ' · Precio mayorista' : '');
            document.getElementById('btnCredito').disabled = !t.cliente;
            document.getElementById('creditDue').value = '';
            document.getElementById('payRef').value = '';
            cashInput.value = '';
            document.getElementById('payPrint').checked = !!IMPRESION.imprimir;
            document.getElementById('payPrintHint').textContent = 'Valor inicial según Configuración › Parámetros › Impresión (' +
                (IMPRESION.imprimir ? 'imprimir' : 'no imprimir') + ', formato ' + ({
                    carta: 'carta',
                    '80mm': 'ticket 80 mm',
                    '58mm': 'ticket 58 mm'
                } [IMPRESION.formato] || IMPRESION.formato) + ').';
            setPayMode('efectivo');
            payModal.open();
        }

        function setPayMode(mode) {
            payMode = mode;
            document.querySelectorAll('#payTabs [data-mode]').forEach(b => {
                b.classList.toggle('active', b.dataset.mode === mode);
            });
            Object.keys(PAY_NAMES).forEach(m => {
                document.getElementById('payPanel-' + m).classList.toggle('hide', m !== mode);
            });
            document.getElementById('payRefBox').classList.toggle('hide', mode !== 'tarjeta' && mode !== 'transferencia');
            updatePay();
            if (payModal.isOpen) focusPay();
        }

        function focusPay() {
            const el = payMode === 'efectivo' ? cashInput : null;
            if (el) {
                el.focus();
                el.select();
            }
        }

        function quickCash(v) {
            cashInput.value = v === null ? '' : v;
            updatePay();
            cashInput.focus();
        }

        function computePay() {
            const num = el => parseFloat(el.value) || 0;
            const total = payTotal;
            if (payMode === 'efectivo') {
                const rec = cashInput.value === '' ? total : num(cashInput);
                const diff = Math.round((rec - total) * 100) / 100;
                return {
                    valid: diff >= 0,
                    change: Math.max(0, diff),
                    show: true,
                    label: diff >= 0 ? 'Cambio' : 'Falta',
                    value: Math.abs(diff)
                };
            }
            if (payMode === 'credito') {
                const c = activeTicket().cliente;
                const disp = c ? disponible(c) : 0;
                const ok = !!c && total <= disp + 0.001;
                document.getElementById('creditInfo').innerHTML = c ?
                    `<strong>${esc(nombreCliente(c))}</strong><br>Límite ${money(c.limite)} · Saldo pendiente ${money(c.saldo)} · Disponible ${money(disp)}` +
                    (ok ? '' : '<br><span class="text-danger fw-semibold">El total excede el crédito disponible.</span>') :
                    'Seleccione un cliente registrado para vender a crédito.';
                return {
                    valid: ok,
                    change: 0,
                    show: false
                };
            }
            return {
                valid: true,
                change: 0,
                show: false
            };
        }

        function updatePay() {
            const r = computePay();
            document.getElementById('payResult').classList.toggle('hide', !r.show);
            if (r.show) {
                document.getElementById('payResultLabel').textContent = r.label;
                const val = document.getElementById('payResultVal');
                val.textContent = money(r.value);
                val.classList.toggle('text-success', r.valid);
                val.classList.toggle('text-danger', !r.valid);
            }
            document.getElementById('payConfirmBtn').disabled = !r.valid;
        }

        function confirmPay() {
            if (cobrando) return;
            const r = computePay();
            if (!r.valid) return;
            const credito = payMode === 'credito';
            // En crédito aún no se cobra: el método solo queda como referencia (Efectivo)
            const idMetodoPago = credito ? (METODOS['efectivo'] || Object.values(METODOS)[0]) : METODOS[payMode];
            if (!idMetodoPago) {
                showToast('No existe el método de pago "' + PAY_NAMES[payMode] + '" en la base');
                return;
            }
            const t = activeTicket();
            const total = ticketTotal(t);
            const imprimir = document.getElementById('payPrint').checked;
            const recibido = payMode === 'efectivo' ? (cashInput.value === '' ? total : parseFloat(cashInput.value) || 0) : 0;

            // Solo se envía QUÉ se vende y CUÁNTO: precios, ISV y totales los calcula la base
            // (única excepción: el precio escrito en un servicio a convenir)
            const payload = {
                action: 'cobrar',
                idMetodoPago,
                tipoVenta: credito ? 'Credito' : 'Contado',
                idCliente: t.cliente ? t.cliente.id : '',
                usarMayorista: aplicaMayorista(t) ? 1 : 0,
                conDescuento: descActivo(t) ? 1 : 0, // el porcentaje lo decide el servidor (Configuración)
                idCotizacion: t.idCotizacion || '',
                fechaVencimiento: credito ? document.getElementById('creditDue').value : '',
                montoRecibido: recibido,
                referencia: (payMode === 'tarjeta' || payMode === 'transferencia') ? document.getElementById('payRef').value.trim() : '',
                items: JSON.stringify(t.items.map(i => ({
                    tipo: i.tipo,
                    id: i.id,
                    idPresentacion: i.idPresentacion,
                    cantidad: i.qty,
                    precio: i.editable ? i.precio : undefined // solo los servicios a convenir mandan precio
                })))
            };

            cobrando = true;
            document.getElementById('payConfirmBtn').disabled = true;
            $.ajax({
                url: API_VENTA,
                method: 'POST',
                dataType: 'json',
                data: payload,
                success: function(resp) {
                    if (!resp.success) {
                        if (t.idCotizacion && /cotizaci/i.test(resp.error || '')) {
                            // la cotización ya no está disponible: se suelta y la venta puede cobrarse normal
                            t.idCotizacion = null;
                            t.label = 'Ticket ' + t.id;
                            showToast(resp.error + ' Se desvinculó del ticket; puede cobrarlo como venta normal.');
                        } else {
                            showToast(resp.error || 'Error al cobrar');
                        }
                        loadProducts(); // el stock pudo cambiar en otra caja
                        return;
                    }
                    const v = resp.venta;
                    const cliente = t.cliente;
                    t.items = [];
                    t.cliente = null;
                    t.usarMayorista = false;
                    t.descuento = false;
                    if (t.idCotizacion) {
                        t.idCotizacion = null;
                        t.label = 'Ticket ' + t.id;
                    }
                    payModal.close();
                    renderAll();
                    loadProducts();
                    const cambio = parseFloat(v.Cambio) || 0;
                    // Pagó con: lo recibido en efectivo; tarjeta/transferencia = el total; crédito = 0
                    ultimoPago = {
                        pagoCon: credito ? 0 : (payMode === 'efectivo' ? recibido : (parseFloat(v.Total) || 0)),
                        cambio: credito ? 0 : cambio,
                        idFactura: parseInt(v.IdFactura) || 0
                    };
                    try {
                        sessionStorage.setItem('pos_ultimo_pago', JSON.stringify(ultimoPago));
                    } catch (e) {}
                    pintarUltimoPago();
                    showToast('Venta ' + v.NoFactura + ' · ' + money(parseFloat(v.Total)) +
                        (credito ? ' · A crédito de ' + nombreCliente(cliente) : (cambio > 0 ? ' · Cambio ' + money(cambio) : '')));
                    if (imprimir) imprimirFactura(ultimoPago.idFactura);
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error de red al cobrar');
                },
                complete: function() {
                    cobrando = false;
                    updatePay();
                    recalc();
                }
            });
        }

        function handlePayKeys(e) {
            const modes = {
                F1: 'efectivo',
                F2: 'tarjeta',
                F3: 'transferencia'
            };
            if (modes[e.key]) {
                e.preventDefault();
                setPayMode(modes[e.key]);
            } else if (e.key === 'F4') {
                e.preventDefault();
                if (activeTicket().cliente) setPayMode('credito');
                else showToast('Seleccione un cliente registrado para vender a crédito');
            } else if (e.key === 'F7') {
                e.preventDefault();
                const c = document.getElementById('payPrint');
                c.checked = !c.checked;
            } else if (e.key === 'F6') {
                e.preventDefault();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                confirmPay();
            }
            // Esc lo maneja Materialize (cierra el modal)
        }

        /* ---------------- Modal de búsqueda ---------------- */
        const searchInput = document.getElementById('searchInput');
        let searchResults = [];
        let searchActive = 0;
        let selectedFromSearch = null;

        const searchModal = M.Modal.init(document.getElementById('searchModal'), {
            onOpenEnd: () => searchInput.focus(),
            onCloseEnd: () => {
                const p = selectedFromSearch;
                selectedFromSearch = null;
                if (p) {
                    addProduct(p);
                } else {
                    focusBarcode();
                }
            }
        });

        function openSearch() {
            searchInput.value = "";
            renderSearch();
            searchModal.open();
        }

        function renderSearch() {
            const q = searchInput.value.trim().toLowerCase();
            searchResults = PRODUCTS.filter(p => !q ||
                p.name.toLowerCase().includes(q) ||
                p.code.toLowerCase().includes(q) ||
                p.category.toLowerCase().includes(q));
            searchActive = 0;
            drawSearch();
        }

        function drawSearch() {
            const body = document.getElementById('searchBody');
            body.innerHTML = "";
            document.getElementById('searchEmpty').classList.toggle('hide', searchResults.length > 0);
            searchResults.forEach((p, i) => {
                const tr = document.createElement('tr');
                if (i === searchActive) tr.className = 'row-active';
                tr.innerHTML = `
                    <td class="font-mono text-muted">${esc(p.code)}</td>
                    <td class="fw-semibold">${esc(p.name)}${p.tipo === 'Servicio' ? ' <span class="chip chip-sm">Servicio</span>' : ''}</td>
                    <td class="text-muted">${esc(p.category)}</td>
                    <td>${esc(p.unit)}</td>
                    <td class="text-end">${p.editable ? '<span class="text-muted">A convenir</span>' : 'L ' + pv(p).toFixed(2)}</td>
                    <td class="text-end">${p.tipo === 'Servicio' ? '<span class="text-muted">—</span>' : qtyTxt(p.idPresentacion ? Math.floor(p.stock / p.factor + 1e-9) : p.stock)}</td>`;
                tr.onclick = () => selectSearch(i);
                body.appendChild(tr);
            });
            const active = body.children[searchActive];
            if (active) active.scrollIntoView({
                block: 'nearest'
            });
        }

        function selectSearch(i) {
            selectedFromSearch = searchResults[i];
            searchModal.close();
        }

        searchInput.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                searchActive = Math.min(searchResults.length - 1, searchActive + 1);
                drawSearch();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                searchActive = Math.max(0, searchActive - 1);
                drawSearch();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (searchResults.length) selectSearch(searchActive);
            }
        });

        /* ---------------- Atajos globales ----------------
           Se guarda el handler en window para quitar el anterior si el módulo se vuelve a cargar
           (si no, cada visita al módulo agrega otro listener y los atajos se ejecutan varias veces). */
        if (window.__posKeydown) document.removeEventListener('keydown', window.__posKeydown);
        window.__posKeydown = function(e) {
            if (!document.getElementById('ticketBody')) return; // ya se navegó a otro módulo
            if (payModal.isOpen) {
                handlePayKeys(e);
                return;
            }
            if (document.querySelector('.modal.open')) return; // antes: .modal.show
            if (e.key === 'F5') {
                e.preventDefault();
                cancelTicket();
            }
            if (e.key === 'F10') {
                e.preventDefault();
                openSearch();
            }
            if (e.key === 'F6') {
                e.preventDefault();
                toggleDescuento();
            }
            if (e.key === 'F8') {
                e.preventDefault();
                openCot();
            }
            if (e.key === 'F9') {
                e.preventDefault();
                openPay();
            }
        };
        document.addEventListener('keydown', window.__posKeydown);

        /* ---------------- Cliente del ticket ---------------- */
        const clientInput = document.getElementById('clientSearch');
        const clientList = document.getElementById('clientList');
        let clientTimer = null;
        let clientReq = 0;

        const nombreCliente = c => c.nombre;
        const disponible = c => Math.max(round2(c.limite - c.saldo), 0);

        function renderCliente() {
            const t = activeTicket();
            const cid = t.cliente ? String(t.cliente.id) : '0';
            // No pisar lo que se está escribiendo: solo se repone al cambiar de ticket o de cliente
            if (clientInput.dataset.tid !== String(t.id) || clientInput.dataset.cid !== cid) {
                clientInput.value = t.cliente ? t.cliente.nombre : '';
                clientInput.dataset.tid = String(t.id);
                clientInput.dataset.cid = cid;
                clientList.classList.add('hide');
            }
            const esMay = !!(t.cliente && t.cliente.mayorista);
            document.getElementById('mayRow').classList.toggle('hide', !esMay);
            document.getElementById('chkMayorista').checked = !!t.usarMayorista;
            document.getElementById('clientInfo').textContent = t.cliente ?
                (esMay ? 'CLIENTE MAYORISTA' + (t.usarMayorista ? ': se aplican precios mayoristas. ' : ': precios normales en esta venta. ') : '') +
                `Crédito disponible: ${money(disponible(t.cliente))} (límite ${money(t.cliente.limite)}, saldo ${money(t.cliente.saldo)})` :
                'Venta a Consumidor Final (sin crédito).';
        }

        function setCliente(c) {
            const t = activeTicket();
            t.cliente = c ? {
                id: parseInt(c.IdCliente),
                nombre: (c.Nombre + ' ' + (c.Apellido || '')).trim(),
                limite: parseFloat(c.LimiteCredito) || 0,
                saldo: parseFloat(c.SaldoPendiente) || 0,
                mayorista: parseInt(c.EsMayorista) === 1
            } : null;
            if (t.cliente && t.cliente.id === 1) t.cliente = null; // Consumidor Final
            t.usarMayorista = !!(t.cliente && t.cliente.mayorista); // por defecto activo; se puede apagar
            clientList.classList.add('hide');
            renderAll(); // los precios pueden cambiar a mayorista
            focusBarcode();
        }

        function clearCliente() {
            activeTicket().cliente = null;
            activeTicket().usarMayorista = false;
            clientInput.dataset.cid = 'x'; // fuerza a reponer el texto vacío
            renderAll();
            focusBarcode();
        }

        clientInput.addEventListener('input', () => {
            const t = activeTicket();
            if (t.cliente) { // al escribir otra cosa deja de ser ese cliente
                t.cliente = null;
                t.usarMayorista = false;
                document.getElementById('mayRow').classList.add('hide');
                clientInput.dataset.cid = '0';
                document.getElementById('clientInfo').textContent = 'Venta a Consumidor Final (sin crédito).';
                renderTable();
                recalc();
            }
            clearTimeout(clientTimer);
            const term = clientInput.value.trim();
            if (term.length < 2) {
                clientList.classList.add('hide');
                return;
            }
            clientTimer = setTimeout(() => {
                const req = ++clientReq;
                $.getJSON(API_CLIENTE, {
                    action: 'buscar',
                    term
                }, function(r) {
                    if (req !== clientReq) return; // llegó una respuesta vieja
                    if (!Array.isArray(r) || !r.length) {
                        clientList.innerHTML = '<div class="collection-item text-muted">Sin resultados</div>';
                    } else {
                        clientList.innerHTML = r.map((c, i) => {
                            const nom = (c.Nombre + ' ' + (c.Apellido || '')).trim();
                            const disp = Math.max((parseFloat(c.LimiteCredito) || 0) - (parseFloat(c.SaldoPendiente) || 0), 0);
                            return `<a href="#!" class="collection-item" data-i="${i}">
                                <span class="fw-semibold">${esc(nom)}</span>
                                <small class="text-muted">${esc(c.Identificacion || '')}</small>
                                <span class="disp">Disponible ${money(disp)}</span></a>`;
                        }).join('');
                        clientList.querySelectorAll('[data-i]').forEach(b => {
                            // mousedown: se ejecuta antes de que el input pierda el foco
                            b.addEventListener('mousedown', ev => {
                                ev.preventDefault();
                                setCliente(r[parseInt(b.dataset.i)]);
                            });
                        });
                    }
                    clientList.classList.remove('hide');
                }).fail(() => {
                    clientList.innerHTML = '<div class="collection-item text-danger">No se pudo buscar clientes</div>';
                    clientList.classList.remove('hide');
                });
            }, 250);
        });
        clientInput.addEventListener('blur', () => setTimeout(() => clientList.classList.add('hide'), 150));
        clientInput.addEventListener('keydown', e => {
            if (e.key === 'Escape') clientList.classList.add('hide');
        });

        // Interruptor "Precio mayorista": solo cambia este ticket
        document.getElementById('chkMayorista').addEventListener('change', function() {
            activeTicket().usarMayorista = this.checked;
            renderAll();
            focusBarcode();
        });

        function renderAll() {
            renderTable();
            recalc();
            renderCliente();
        }

        /* ---------------- Cotizaciones ---------------- */
        const cotModal = M.Modal.init(document.getElementById('cotModal'), {
            onOpenEnd: () => {
                const n = document.getElementById('cotNombreBox');
                (n.classList.contains('hide') ? document.getElementById('cotDias') : document.getElementById('cotNombre')).focus();
            },
            onCloseEnd: focusBarcode
        });
        let guardandoCot = false;

        function openCot() {
            const t = activeTicket();
            if (t.items.length === 0 || t.items.some(lineaInvalida)) {
                showToast('Agregue productos o servicios con cantidad y precio válidos para cotizar');
                return;
            }
            document.getElementById('cotResumen').textContent = qtyTxt(itemCount(t)) + ' artículos · Total ' + money(ticketTotal(t)) +
                (aplicaMayorista(t) ? ' · Precio mayorista' : '') + (descActivo(t) ? ' · Descuento ' + pctTxt(DESC.pct) + '%' : '') + ' (precios de hoy)';
            document.getElementById('cotNombreBox').classList.toggle('hide', !!t.cliente);
            document.getElementById('cotNombre').value = '';
            document.getElementById('cotDias').value = 15;
            document.getElementById('cotObs').value = '';
            M.updateTextFields();
            cotModal.open();
        }

        function guardarCot() {
            if (guardandoCot) return;
            const t = activeTicket();
            const dias = parseInt(document.getElementById('cotDias').value, 10);
            if (isNaN(dias) || dias < 1 || dias > 365) {
                showToast('La validez debe estar entre 1 y 365 días');
                return;
            }
            guardandoCot = true;
            document.getElementById('cotGuardarBtn').disabled = true;
            $.ajax({
                url: API_COT,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'crear',
                    idCliente: t.cliente ? t.cliente.id : '',
                    clienteNombre: t.cliente ? '' : document.getElementById('cotNombre').value.trim(),
                    usarMayorista: aplicaMayorista(t) ? 1 : 0,
                    conDescuento: descActivo(t) ? 1 : 0,
                    diasValidez: dias,
                    observacion: document.getElementById('cotObs').value.trim(),
                    // solo QUÉ y CUÁNTO: precios, ISV y totales los calcula la base
                    items: JSON.stringify(t.items.map(i => ({
                        tipo: i.tipo,
                        id: i.id,
                        idPresentacion: i.idPresentacion,
                        cantidad: i.qty,
                        precio: i.editable ? i.precio : undefined
                    })))
                },
                success: function(r) {
                    if (!r.success) {
                        showToast(r.error || 'No se pudo guardar la cotización');
                        return;
                    }
                    const c = r.cotizacion;
                    t.items = [];
                    t.cliente = null;
                    t.usarMayorista = false;
                    t.descuento = false;
                    t.idCotizacion = null;
                    t.label = 'Ticket ' + t.id;
                    cotModal.close();
                    renderAll();
                    showToast('Cotización ' + c.NoCotizacion + ' guardada · ' + money(parseFloat(c.Total)));
                    if (confirm('Cotización ' + c.NoCotizacion + ' guardada.\n¿Imprimirla ahora?')) {
                        $.getJSON(API_COT, {
                            action: 'obtener',
                            id: c.IdCotizacion
                        }, d => d.success && imprimirCotizacionDoc(d));
                    }
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error de red al guardar la cotización');
                },
                complete: function() {
                    guardandoCot = false;
                    document.getElementById('cotGuardarBtn').disabled = false;
                }
            });
        }
        document.getElementById('cotModal').addEventListener('keydown', e => {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
                e.preventDefault();
                guardarCot();
            }
        });

        // Viene de "Convertir en venta" en el módulo de Cotizaciones: se carga en un ticket
        function cargarCotizacionPendiente() {
            let id = 0;
            try {
                id = parseInt(sessionStorage.getItem('pos_cotizacion_cargar') || '0', 10) || 0;
                sessionStorage.removeItem('pos_cotizacion_cargar');
            } catch (e) {}
            if (!id) return;
            $.getJSON(API_COT, {
                action: 'obtener',
                id
            }, function(r) {
                if (!r.success) return showToast(r.error || 'No se pudo cargar la cotización');
                const c = r.cotizacion;
                if (c.Estado === 'Facturada' || c.Estado === 'Anulada') {
                    return showToast('La cotización ' + c.NoCotizacion + ' ya está ' + (c.Estado === 'Facturada' ? 'facturada' : 'anulada'));
                }
                let t = activeTicket();
                if (t.items.length || t.cliente || t.idCotizacion) {
                    newTicket();
                    t = activeTicket();
                }
                const avisos = [];
                r.detalle.forEach(l => {
                    const esServ = l.TipoItem === 'Servicio';
                    const pidPres = l.IdPresentacion ? parseInt(l.IdPresentacion) : null;
                    const p = esServ ?
                        PRODUCTS.find(x => x.tipo === 'Servicio' && x.id === parseInt(l.IdServicio)) :
                        PRODUCTS.find(x => keyDe(x) === 'P' + parseInt(l.IdProducto) + '-' + (pidPres || 0));
                    if (!p) {
                        avisos.push(l.Nombre + ' ya no está disponible');
                        return;
                    }
                    let q = parseFloat(l.Cantidad);
                    if (esServ) { // los servicios no tienen stock; los "a convenir" conservan el precio cotizado
                        const linea = nuevaLinea(p, q);
                        if (p.editable) linea.precio = parseFloat(l.PrecioUnitario) || null;
                        const ex = !p.editable && t.items.find(i => i.key === keyDe(p));
                        if (ex) ex.qty += q;
                        else t.items.push(linea);
                        return;
                    }
                    const max = maxQty(t, p.idProducto, p.idPresentacion, p.factor, keyDe(p));
                    if (max <= 0) {
                        avisos.push(p.name + ': sin existencias');
                        return;
                    }
                    if (q > max) {
                        avisos.push(p.name + ': solo hay ' + qtyTxt(max));
                        q = max;
                    }
                    const ex = t.items.find(i => i.key === keyDe(p));
                    if (ex) ex.qty = Math.round((ex.qty + q) * 1000) / 1000;
                    else t.items.push(nuevaLinea(p, q));
                });
                if (!t.items.length) return showToast('Ningún artículo de la cotización está disponible');
                if (parseInt(c.IdCliente) !== 1) {
                    t.cliente = {
                        id: parseInt(c.IdCliente),
                        nombre: c.ClienteNombre,
                        limite: parseFloat(c.LimiteCredito) || 0,
                        saldo: parseFloat(c.SaldoPendiente) || 0,
                        mayorista: parseInt(c.ClienteEsMayorista) === 1
                    };
                    t.usarMayorista = !!(t.cliente.mayorista && parseInt(c.EsMayorista) === 1);
                }
                t.descuento = parseFloat(c.DescuentoPct) > 0;
                if (t.descuento && !(DESC.puede && DESC.pct > 0)) avisos.push('la cotización tenía descuento de ' + pctTxt(c.DescuentoPct) + '% y usted no puede aplicarlo');
                t.idCotizacion = id;
                t.label = c.NoCotizacion;
                activeTicketId = t.id;
                renderAll();
                const ahora = ticketTotal(t);
                let msg = 'Cotización ' + c.NoCotizacion + ' cargada.';
                if (c.Estado === 'Vencida') msg += ' Está vencida.';
                if (Math.abs(ahora - parseFloat(c.Total)) > 0.009) msg += ' Total cotizado ' + money(parseFloat(c.Total)) + ', hoy ' + money(ahora) + '.';
                if (avisos.length) msg += ' Aviso: ' + avisos.join('; ') + '.';
                M.toast({
                    html: esc(msg),
                    displayLength: 7000,
                    classes: 'toast-dark'
                });
            }).fail(xhr => showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al cargar la cotización'));
        }

        function imprimirCotizacionDoc(r) {
            const dinero = n => (Number(n) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            const qty = n => String(parseFloat(Number(n).toFixed(3)));
            const fecha = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') : '—';
            const c = r.cotizacion;
            const n = r.negocio || {};
            const css = `body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:28px;font-size:12px}
                .top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #333;padding-bottom:10px;margin-bottom:12px}
                h1{font-size:20px;margin:0}.sub{color:#555;margin-top:3px}h2{font-size:18px;margin:0;text-align:right}
                .meta{color:#444;text-align:right;margin-top:3px}.box{border:1px solid #bbb;border-radius:4px;padding:8px 10px;margin-bottom:12px}
                table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #ccc;padding:5px 6px;text-align:left}
                th{background:#eee;border-top:1px solid #999;border-bottom:1px solid #999}.r{text-align:right}
                .tot{width:260px;margin-left:auto;margin-top:10px}.tot td{border:0;padding:3px 6px}.tot .g td{font-size:15px;font-weight:bold;border-top:2px solid #333}
                .pie{margin-top:26px;color:#555;font-size:11px;border-top:1px solid #ccc;padding-top:8px}
                .anul{color:#c00;font-weight:bold;font-size:16px;text-align:center;margin:6px 0}
                tr{page-break-inside:avoid}thead{display:table-header-group}`;
            const filas = r.detalle.map(l => `<tr><td>${esc(l.Codigo)}</td><td>${esc(l.Nombre)}</td><td>${esc(l.Unidad)}</td>
                <td class="r">${qty(l.Cantidad)}</td><td class="r">${dinero(l.PrecioUnitario)}</td><td class="r">${dinero(Number(l.Subtotal) + Number(l.Descuento || 0))}</td></tr>`).join('');
            const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(c.NoCotizacion)}</title><style>${css}</style></head><body>
                <div class="top"><div><h1>${esc(n.Nombre || '')}</h1>
                    <div class="sub">${esc([n.RTN ? 'RTN ' + n.RTN : '', n.Telefono, n.Correo].filter(Boolean).join(' · '))}</div>
                    <div class="sub">${esc(n.Direccion || '')}</div></div>
                    <div><h2>COTIZACIÓN</h2><div class="meta"><strong>${esc(c.NoCotizacion)}</strong></div>
                    <div class="meta">Fecha: ${esc(fecha(c.Fecha))}</div><div class="meta">Válida hasta: <strong>${esc(fecha(c.ValidaHasta))}</strong></div></div></div>
                ${c.Estado === 'Anulada' ? '<div class="anul">COTIZACIÓN ANULADA</div>' : ''}
                <div class="box"><strong>Cliente:</strong> ${esc(c.ClienteNombre)}
                    ${c.ClienteIdentificacion && c.IdCliente != 1 ? ' · ID ' + esc(c.ClienteIdentificacion) : ''}${c.ClienteTelefono ? ' · Tel. ' + esc(c.ClienteTelefono) : ''}
                    <br><span style="color:#555">Atendió: ${esc(c.Vendedor)}${Number(c.EsMayorista) ? ' · Precios de mayorista' : ''}</span></div>
                <table><thead><tr><th>Código</th><th>Descripción</th><th>Unidad</th><th class="r">Cantidad</th><th class="r">Precio</th><th class="r">Importe</th></tr></thead><tbody>${filas}</tbody></table>
                <table class="tot"><tr><td>Subtotal</td><td class="r">${money(c.Subtotal)}</td></tr>
                    ${Number(c.Descuento) > 0 ? `<tr><td>Descuento${Number(c.DescuentoPct) > 0 ? ' ' + parseFloat(Number(c.DescuentoPct).toFixed(2)) + '%' : ''}</td><td class="r">-${money(c.Descuento)}</td></tr>` : ''}
                    <tr><td>ISV</td><td class="r">${money(c.Impuesto)}</td></tr>
                    <tr class="g"><td>TOTAL</td><td class="r">${money(c.Total)}</td></tr></table>
                ${c.Observacion ? `<div class="box" style="margin-top:14px"><strong>Observaciones:</strong> ${esc(c.Observacion)}</div>` : ''}
                <div class="pie">Cotización válida hasta el ${esc(fecha(c.ValidaHasta))}. Precios y existencias sujetos a cambio sin previo aviso. Este documento no es una factura.</div>
                </body></html>`;
            let fr = document.getElementById('cotPrintFrame');
            if (fr) fr.remove();
            fr = document.createElement('iframe');
            fr.id = 'cotPrintFrame';
            fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            document.body.appendChild(fr);
            fr.contentDocument.open();
            fr.contentDocument.write(html);
            fr.contentDocument.close();
            setTimeout(() => {
                fr.contentWindow.focus();
                fr.contentWindow.print();
            }, 250);
        }

        /* ---------------- Impresión de la factura ---------------- */
        function imprimirHtml(html) {
            let fr = document.getElementById('facPrintFrame');
            if (fr) fr.remove();
            fr = document.createElement('iframe');
            fr.id = 'facPrintFrame';
            fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            document.body.appendChild(fr);
            fr.contentDocument.open();
            fr.contentDocument.write(html);
            fr.contentDocument.close();
            setTimeout(() => {
                fr.contentWindow.focus();
                fr.contentWindow.print();
            }, 250);
        }

        // Pide los datos de la factura al servidor y la imprime en el formato configurado
        function imprimirFactura(idFactura) {
            if (!idFactura) return;
            $.getJSON(API_VENTA, {
                action: 'factura',
                id: idFactura
            }, function(r) {
                if (!r.success) return showToast((r.error || 'No se pudo preparar la factura') + ' Use "Reimprimir".');
                imprimirFacturaDoc(r);
            }).fail(xhr => showToast(((xhr.responseJSON && xhr.responseJSON.error) || 'No se pudo preparar la factura') + ' Use "Reimprimir".'));
        }

        function reimprimirUltima() {
            if (ultimoPago.idFactura > 0) imprimirFactura(ultimoPago.idFactura);
        }

        function imprimirFacturaDoc(r) {
            const f = r.factura;
            const n = r.negocio || {};
            const cai = r.cai || {};
            const imp = r.impresion || IMPRESION;
            const fmt = imp.formato || '80mm';
            const moneda = n.Moneda || 'L';
            const dinero = x => (Number(x) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            const qty = x => String(parseFloat(Number(x).toFixed(3)));
            const fecha = s => s ? String(s).substring(0, 10).split('-').reverse().join('/') : '';
            const fechaHora = s => s ? fecha(s) + ' ' + String(s).substring(11, 16) : '';
            const ticket = fmt !== 'carta';
            const ancho = fmt === '58mm' ? '48mm' : '72mm';
            const caiTxt = cai.CAI ? `CAI: ${esc(cai.CAI)}` : '';
            const rango = cai.RangoInicial && cai.RangoFinal ?
                `Rango autorizado: ${esc(cai.Prefijo || '')}${String(cai.RangoInicial).padStart(8, '0')} a ${esc(cai.Prefijo || '')}${String(cai.RangoFinal).padStart(8, '0')}` : '';
            const limite = cai.FechaLimiteEmision ? `Fecha límite de emisión: ${fecha(cai.FechaLimiteEmision)}` : '';
            const credito = f.TipoVenta === 'Credito';
            const pie = [imp.pie, imp.garantia].filter(Boolean).map(t => `<div class="pie">${esc(t).replace(/\n/g, '<br>')}</div>`).join('');
            let html;
            if (ticket) {
                const lineas = r.detalle.map(d => `<tr><td colspan="2">${esc(d.Producto)}${d.Presentacion ? ' (' + esc(d.Presentacion) + ')' : ''}</td></tr>
                    <tr><td>${qty(d.Cantidad)} x ${dinero(d.PrecioUnitario)}</td><td class="r">${dinero(Number(d.Subtotal) + Number(d.Impuesto))}</td></tr>`).join('');
                html = `<!doctype html><html><head><meta charset="utf-8"><title>Factura ${esc(f.NoFactura)}</title><style>
                    @page{size:${fmt === '58mm' ? '58mm' : '80mm'} auto;margin:3mm}
                    body{font:${fmt === '58mm' ? '10px' : '12px'}/1.35 monospace;width:${ancho};margin:0 auto;color:#000}
                    h1{font-size:${fmt === '58mm' ? '12px' : '14px'};text-align:center;margin:0}.c{text-align:center}.r{text-align:right}
                    table{width:100%;border-collapse:collapse}hr{border:0;border-top:1px dashed #000;margin:5px 0}.pie{text-align:center;margin-top:6px}
                    .anulada{border:2px solid #000;text-align:center;font-weight:bold;margin:6px 0;padding:2px}</style></head><body>
                    <h1>${esc(n.Nombre || '')}</h1>
                    <div class="c">${n.RTN ? 'RTN: ' + esc(n.RTN) + '<br>' : ''}${esc(n.Direccion || '')}${n.Telefono ? '<br>Tel: ' + esc(n.Telefono) : ''}</div>
                    <div class="c">${caiTxt}${caiTxt && rango ? '<br>' : ''}${rango}${limite ? '<br>' + limite : ''}</div><hr>
                    <div>Factura: <b>${esc(f.NoFactura)}</b><br>Fecha: ${fechaHora(f.Fecha)}<br>Cliente: ${esc(f.ClienteNombre || 'Consumidor final')}${f.ClienteIdentificacion ? '<br>ID: ' + esc(f.ClienteIdentificacion) : ''}<br>Cajero: ${esc(f.Cajero)}</div>
                    ${f.Estado === 'Anulada' ? '<div class="anulada">*** ANULADA ***</div>' : ''}<hr>
                    <table>${lineas}</table><hr>
                    <table><tr><td>Subtotal</td><td class="r">${dinero(f.Subtotal)}</td></tr>
                    ${Number(f.Descuento) > 0 ? `<tr><td>Descuento</td><td class="r">${dinero(f.Descuento)}</td></tr>` : ''}
                    <tr><td>ISV</td><td class="r">${dinero(f.Impuesto)}</td></tr>
                    <tr><td><b>TOTAL ${esc(moneda)}</b></td><td class="r"><b>${dinero(f.Total)}</b></td></tr>
                    <tr><td>Pago</td><td class="r">${esc(f.MetodoPago)}</td></tr>
                    ${!credito && Number(f.MontoRecibido) > 0 ? `<tr><td>Recibido</td><td class="r">${dinero(f.MontoRecibido)}</td></tr><tr><td>Cambio</td><td class="r">${dinero(f.Cambio)}</td></tr>` : ''}</table><hr>
                    ${pie}<div class="c">${imp.pie ? '' : '¡Gracias por su compra!'}</div></body></html>`;
            } else {
                const filas = r.detalle.map(d => `<tr><td>${esc(d.Codigo)}</td><td>${esc(d.Producto)}${d.Presentacion ? ' (' + esc(d.Presentacion) + ')' : ''}</td>
                    <td class="r">${qty(d.Cantidad)}</td><td class="r">${dinero(d.PrecioUnitario)}</td><td class="r">${dinero(Number(d.Subtotal) + Number(d.Descuento || 0))}</td></tr>`).join('');
                html = `<!doctype html><html><head><meta charset="utf-8"><title>Factura ${esc(f.NoFactura)}</title><style>
                    @page{size:letter;margin:14mm}body{font-family:Arial,Helvetica,sans-serif;color:#222;font-size:12px;margin:0}
                    .top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #333;padding-bottom:10px;margin-bottom:12px}
                    h1{font-size:20px;margin:0}h2{font-size:18px;margin:0;text-align:right}.sub{color:#555;margin-top:3px}.meta{text-align:right;margin-top:3px}
                    .box{border:1px solid #bbb;border-radius:4px;padding:8px 10px;margin-bottom:12px}table{width:100%;border-collapse:collapse}
                    th,td{border-bottom:1px solid #ccc;padding:5px 6px;text-align:left}th{background:#eee;border-top:1px solid #999;border-bottom:1px solid #999}.r{text-align:right}
                    .tot{width:280px;margin-left:auto;margin-top:10px}.tot td{border:0;padding:3px 6px}.tot .g td{font-size:15px;font-weight:bold;border-top:2px solid #333}
                    .pie{margin-top:14px;color:#555;font-size:11px;border-top:1px solid #ccc;padding-top:8px}.legal{margin-top:18px;font-size:11px;color:#444}
                    .anul{color:#c00;font-weight:bold;font-size:16px;text-align:center;margin:6px 0}tr{page-break-inside:avoid}thead{display:table-header-group}</style></head><body>
                    <div class="top"><div><h1>${esc(n.Nombre || '')}</h1><div class="sub">${esc([n.RTN ? 'RTN ' + n.RTN : '', n.Telefono].filter(Boolean).join(' · '))}</div>
                    <div class="sub">${esc(n.Direccion || '')}</div></div>
                    <div><h2>FACTURA</h2><div class="meta"><strong>${esc(f.NoFactura)}</strong></div><div class="meta">Fecha: ${fechaHora(f.Fecha)}</div></div></div>
                    ${f.Estado === 'Anulada' ? '<div class="anul">FACTURA ANULADA</div>' : ''}
                    <div class="box"><strong>Cliente:</strong> ${esc(f.ClienteNombre || 'Consumidor final')}${f.ClienteIdentificacion ? ' · ID ' + esc(f.ClienteIdentificacion) : ''}
                    <br><span style="color:#555">Atendió: ${esc(f.Cajero)} · Pago: ${esc(f.MetodoPago)}</span></div>
                    <table><thead><tr><th>Código</th><th>Descripción</th><th class="r">Cant.</th><th class="r">Precio</th><th class="r">Importe</th></tr></thead><tbody>${filas}</tbody></table>
                    <table class="tot"><tr><td>Subtotal</td><td class="r">${esc(moneda)} ${dinero(f.Subtotal)}</td></tr>
                    ${Number(f.Descuento) > 0 ? `<tr><td>Descuento</td><td class="r">${esc(moneda)} ${dinero(f.Descuento)}</td></tr>` : ''}
                    <tr><td>ISV</td><td class="r">${esc(moneda)} ${dinero(f.Impuesto)}</td></tr><tr class="g"><td>TOTAL</td><td class="r">${esc(moneda)} ${dinero(f.Total)}</td></tr></table>
                    <div class="legal">${[caiTxt, rango, limite].filter(Boolean).join('<br>')}</div>${pie}</body></html>`;
            }
            imprimirHtml(html);
        }

        Object.assign(window, {
            reimprimirUltima,
            addByBarcode,
            clearCliente,
            openSearch,
            cancelTicket,
            openPay,
            newTicket,
            switchTicket,
            closeTicket,
            setQty,
            setPrecio,
            removeRow,
            undoRemove,
            modalFromQty,
            modalFromAmount,
            acceptQtyModal,
            renderSearch,
            setPayMode,
            updatePay,
            quickCash,
            confirmPay,
            openCot,
            guardarCot,
            toggleDescuento
        });

        renderAll();
        pintarUltimoPago();
        focusBarcode();
        loadInicio();
        loadProducts();
    }
</script>