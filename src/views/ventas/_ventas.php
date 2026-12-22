<?php $id = $routeParams['id'] ?? null; ?>
<style>
    body {
        height: 100vh;
        overflow: hidden;
        margin: 0;
    }

    #app {
        display: flex;
        height: 100vh;
    }

    #left {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #f8f9fa;
    }

    #products {
        flex: 1;
        overflow-y: auto;
    }

    #categories {
        overflow-x: auto;
        flex-shrink: 0;
        white-space: nowrap;
        scrollbar-width: none;
    }

    #categories::-webkit-scrollbar {
        display: none;
    }

    #right {
        width: 320px;
        display: flex;
        flex-direction: column;
        border-left: 1px solid #dee2e6;
        background: #fff;
        height: calc(100% - 100px);
    }

    #ticket-items {
        flex: 1 1 auto;
        overflow-y: auto;
        min-height: 0;
    }

    .product-card {
        cursor: pointer;
        user-select: none;
        transition: transform .1s, box-shadow .1s;
    }

    .product-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, .12);
    }

    .product-card:active {
        opacity: .75;
        transform: scale(.97);
    }

    .note-toggle {
        font-size: .72rem;
        color: #6c757d;
        cursor: pointer;
        background: none;
        border: none;
        padding: 0;
        display: inline-flex;
        align-items: center;
        gap: 3px;
    }

    .note-toggle:hover {
        color: #333;
    }

    .note-saved {
        font-size: .72rem;
        color: #6c757d;
        font-style: italic;
    }
</style>

<div id="app">

    <!-- IZQUIERDA -->
    <div id="left">

        <button class="btn btn-outline-light d-inline-flex align-items-center justify-content-center gap-2 px-3 py-2" onclick="openMesaModal()">
            <img src="/src/assets/images/dining-table.svg" alt="mesa" height="20">
            <span id="mesa-label" style="color:#333">Elija su Mesa</span>
        </button>
        <div id="categories" class="d-flex gap-2 px-3 py-2 bg-white border-bottom flex-shrink-0"></div>

        <div class="px-3 py-2 bg-white border-bottom flex-shrink-0">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-primary text-white"><i class="bi bi-search"></i></span>
                <input id="search-input" type="text" class="form-control" placeholder="Buscar producto..." oninput="renderProducts()">
                <button class="btn btn-outline-secondary" onclick="clearSearch()"><i class="bi bi-x"></i></button>
            </div>
        </div>

        <div id="products" class="p-3">
            <div class="row g-2" id="products-grid"></div>
        </div>
    </div>

    <!-- DERECHA: TICKET -->
    <div id="right">
        <div class="px-3 py-2 border-bottom bg-light flex-shrink-0">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-primary text-white"><i class="bi bi-person-fill"></i></span>
                <input id="client-name-input" type="search" class="form-control" placeholder="Nombre del cliente..." maxlength="30">

            </div>
            <div class="input-group input-group-sm mt-2">
                <span class="input-group-text bg-primary text-white"><i class="bi bi-pencil"></i></span>
                <input id="notas-input" type="text" class="form-control" placeholder="Notas..." maxlength="100">

            </div>
        </div>

        <div id="ticket-items" class="p-2"></div>
        <div class="px-3 py-2 border-top bg-light flex-shrink-0">
            <div class="d-flex justify-content-between fw-bold fs-6">
                <span>ISV</span><span id="total-isv">L 0.00</span>
            </div>
        </div>
        <div class="px-3 py-2 border-top bg-light flex-shrink-0">
            <div class="d-flex justify-content-between fw-bold fs-6">
                <span>TOTAL</span><span id="total-val">L 0.00</span>
            </div>
        </div>

        <div class="px-3 pb-3 pt-2 border-top flex-shrink-0">
            <button id="btn-terminar" class="btn btn-success w-100 fw-bold" onclick="terminarPedido()" disabled>
                <i class="bi bi-check2-circle me-1"></i>TERMINAR PEDIDO
            </button>
        </div>
    </div>
</div>

<!-- MODAL MESA -->
<div class="modal fade" id="mesaModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header py-2 d-flex align-items-center">

                <h6 class="modal-title d-flex align-items-center gap-2 mb-0">
                    <img src="/src/assets/images/dining-table.svg" alt="mesa" height="20">
                    <span>Seleccionar Mesa</span>
                </h6>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2" id="mesas-grid"></div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {

        window.setCategory = setCategory;
        window.clearSearch = clearSearch;
        window.renderProducts = renderProducts;
        window.addItem = addItem;
        window.changeQty = changeQty;
        window.removeItem = removeItem;
        window.toggleNote = toggleNote;
        window.saveNote = saveNote;
        window.cancelNote = cancelNote;
        window.openMesaModal = openMesaModal;
        window.selectMesa = selectMesa;
        window.terminarPedido = terminarPedido;

        const API = '../../controllers/ProductoController.php';

        let categories = [];
        let products = [];
        let currentCat = 'todos';
        let ticket = [];
        let selectedMesa = null;
        let mesaModalInstance;

        const mesas = [
            ...Array.from({
                length: 20
            }, (_, i) => `Mesa ${i + 1}`),
            'Barra 1', 'Barra 2', 'Para llevar', 'Delivery'
        ];

        mesaModalInstance = new bootstrap.Modal(document.getElementById('mesaModal'));

        /* ---------- INIT ---------- */
        $(document).ready(function() {
            cargarCategorias();
            cargarProductos();
            renderTicket();
            cargarClientes();
            const params = window.__routeParams ?? {};
            const id = parseInt(params.action); // ventas/5 → action='5'
            if (!isNaN(id) && id > 0) {
                cargarPedido(id);
            }
        });

        /* ---------- AJAX ---------- */
        function cargarCategorias() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'categorias'
                },
                dataType: 'json',
                success: function(data) {
                    categories = [{
                            id: 'todos',
                            label: 'Todos'
                        },
                        ...data.map(c => ({
                            id: c.Categoria,
                            label: c.Categoria
                        }))
                    ];
                    renderCategories();
                },
                error: function(xhr, status, error) {
                    console.error('Error categorías:', status, error);
                    alert('Error al cargar categorías');
                }
            });
        }

        function cargarProductos() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'listar'
                },
                dataType: 'json',
                success: function(data) {
                    products = data.map(p => ({
                        id: p.IdProducto,
                        name: p.Producto,
                        price: parseFloat(p.precio),
                        description: p.Descripcion,
                        isv: parseFloat(p.impuesto),
                        cat: p.categoria
                    }));
                    renderProducts();
                },
                error: function(xhr, status, error) {
                    console.error('Error productos:', status, error);
                    alert('Error al cargar productos');
                }
            });
        }

        /* ---------- CATEGORÍAS ---------- */
        function renderCategories() {
            document.getElementById('categories').innerHTML = categories.map(c => `
                <button class="btn btn-sm ${c.id === currentCat ? 'btn-primary' : 'btn-outline-secondary'} flex-shrink-0"
                    onclick="setCategory('${c.id}')">${c.label}</button>
            `).join('');
        }

        function setCategory(id) {
            currentCat = id;
            renderCategories();
            renderProducts();
        }

        /* ---------- PRODUCTOS ---------- */
        function clearSearch() {
            document.getElementById('search-input').value = '';
            renderProducts();
        }

        function renderProducts() {
            const query = document.getElementById('search-input').value.trim().toLowerCase();
            let list = currentCat === 'todos' ?
                products :
                products.filter(p => p.cat === currentCat);
            if (query) list = list.filter(p => p.name.toLowerCase().includes(query));

            document.getElementById('products-grid').innerHTML = list.length ?
                list.map(p => `
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card product-card h-100 text-center border" onclick="addItem(${p.id})">
                          <div class="position-absolute top-0 start-0 m-2">
                                 <img src="/src/assets/images/plate-utensils.svg" width="22" height="22" alt="icono">
                          </div>
                            <div class="card-body p-2">
                                <div class="small fw-semibold lh-sm mb-1">${p.name}</div>
                                <div class="small text-primary fw-bold">L ${p.price.toFixed(2)}</div>
                                ${p.description ? `<div class="small text-secondary">${p.description}</div>` : ''}
                                 <div class="small text-secondary">ISV: ${p.isv.toFixed(2)}</div>
                            </div>
                        </div>
                    </div>`).join('') :
                '<div class="col-12 text-center text-muted py-5"><i class="bi bi-search fs-3 d-block mb-2"></i>Sin resultados</div>';
        }

        /* ---------- TICKET ---------- */
        function addItem(id) {
            const prod = products.find(p => p.id === id);
            const existing = ticket.find(i => i.id === id);
            if (existing) {
                existing.qty++;
            } else {
                ticket.push({
                    id,
                    product: prod,
                    qty: 1,
                    note: '',
                    showNote: false
                });
            }
            renderTicket();
        }

        function changeQty(idx, delta) {
            ticket[idx].qty += delta;
            if (ticket[idx].qty <= 0) ticket.splice(idx, 1);
            renderTicket();
        }

        function removeItem(idx) {
            ticket.splice(idx, 1);
            renderTicket();
        }

        function toggleNote(idx) {
            ticket[idx].showNote = !ticket[idx].showNote;
            renderTicket();
            if (ticket[idx]?.showNote) {
                const ta = document.getElementById('note-' + idx);
                if (ta) {
                    ta.focus();
                    ta.setSelectionRange(ta.value.length, ta.value.length);
                }
            }
        }

        function saveNote(idx) {
            const ta = document.getElementById('note-' + idx);
            if (ta) ticket[idx].note = ta.value.trim();
            ticket[idx].showNote = false;
            renderTicket();
        }

        function cancelNote(idx) {
            ticket[idx].showNote = false;
            renderTicket();
        }

        function renderTicket() {
            const el = document.getElementById('ticket-items');

            if (!ticket.length) {
                el.innerHTML = `<div class="text-center text-muted mt-5">
                    <i class="bi bi-receipt fs-3 d-block mb-2"></i>Sin productos aún</div>`;
                document.getElementById('total-val').textContent = 'L 0.00';
                document.getElementById('btn-terminar').disabled = true;
                return;
            }

            el.innerHTML = ticket.map((i, idx) => {
                const hasNote = i.note && i.note.trim() !== '';
                return `
                <div class="border-bottom py-1 px-1">
                    <div class="d-flex align-items-center gap-1">
                        <span class="small fw-semibold flex-grow-1">${i.product.name}</span>
                        <button class="btn btn-outline-secondary btn-sm py-0 px-1" onclick="changeQty(${idx}, -1)">−</button>
                        <span class="small px-1">${i.qty}</span>
                        <button class="btn btn-outline-secondary btn-sm py-0 px-1" onclick="changeQty(${idx}, 1)">+</button>
                        <span class="small text-primary fw-bold" style="min-width:58px;text-align:right">L ${(i.product.price * i.qty).toFixed(2)}</span>
                        <button class="btn btn-link text-danger p-0" onclick="removeItem(${idx})"><i class="bi bi-x"></i></button>
                    </div>
                    ${i.showNote
                        ? `<div class="mt-1">
                            <textarea id="note-${idx}" class="form-control form-control-sm" rows="2"
                                placeholder="Ej: sin cebolla, sin picante, extra salsa...">${i.note}</textarea>
                            <div class="d-flex gap-2 mt-1">
                                <button class="note-toggle text-success" onclick="saveNote(${idx})"><i class="bi bi-check2"></i> Guardar</button>
                                <button class="note-toggle" onclick="cancelNote(${idx})">Cancelar</button>
                            </div>
                        </div>`
                        : `<div class="d-flex align-items-center gap-2 mt-1">
                            <button class="note-toggle" onclick="toggleNote(${idx})">
                                <i class="bi bi-pencil" style="font-size:.65rem"></i>
                                ${hasNote ? 'Editar nota' : 'Agregar nota'}
                            </button>
                            ${hasNote ? `<span class="note-saved">${i.note}</span>` : ''}
                        </div>`
                    }
                </div>`;
            }).join('');

            const subTotal = ticket.reduce((s, i) => s + (i.product.price * i.qty), 0);
            const isvTotal = ticket.reduce((s, i) => s + (i.product.isv * i.qty), 0);
            // suma de subtotales + isv para total general
            const totalGeneral = subTotal + isvTotal;

            document.getElementById('total-isv').textContent = `L ${isvTotal.toFixed(2)}`;
            document.getElementById('total-val').textContent = `L ${totalGeneral.toFixed(2)}`;
            document.getElementById('btn-terminar').disabled = false;
        }

        /* ---------- MESAS ---------- */
        function openMesaModal() {
            document.getElementById('mesas-grid').innerHTML = mesas.map(m => `
                <div class="col-6 col-md-3 col-lg-2">
                    <button class="btn w-100 ${m === selectedMesa ? 'btn-primary' : 'btn-outline-secondary'}"
                        onclick="selectMesa('${m}')">${m.replace('Mesa ', 'M')}</button>
                </div>
            `).join('');
            mesaModalInstance.show();
        }

        function selectMesa(m) {
            selectedMesa = m;
            document.getElementById('mesa-label').textContent = m;
            mesaModalInstance.hide();
        }

        function getIdCaja() {
            let idCaja = null;
            $.ajax({
                url: '../../controllers/CajaController.php?action=estado',
                method: 'GET',
                dataType: 'json',
                async: false, // ← espera la respuesta antes de continuar
                success: function(response) {
                    if (response.success) idCaja = response.data.IdCaja;
                }
            });
            return idCaja;
        }

        /* ---------- TERMINAR PEDIDO ---------- */
        function terminarPedido() {

            if (!ticket.length) return;

            if (!selectedMesa) {
                alert('Debes seleccionar una mesa antes de terminar el pedido.');
                openMesaModal();
                return;
            }

            // 🔹 Construir items correctamente
            const items = ticket.map(i => ({
                producto_id: i.id,
                nombre: i.product.name,
                precio: parseFloat(i.product.price),
                isv: parseFloat(i.product.isv),
                cantidad: parseInt(i.qty),
                nota: i.note ? i.note.trim() : ''
            }));

            const esActualizar = window.pedidoActivoId ? true : false;
            console.log('Datos a enviar:', {
                action: esActualizar ? 'actualizar' : 'crear',
                id: window.pedidoActivoId || null,
                mesa: selectedMesa,
                idCaja: getIdCaja(),
                cliente: $('#client-name-input').val().trim() || 'Consumidor Final',
                notas: $('#notas-input').val().trim() || 'ninguna',
                items
            });
            $.ajax({
                url: '../../controllers/OrdenController.php',
                method: 'POST',
                dataType: 'json',

                data: {
                    action: esActualizar ? 'actualizar' : 'crear',
                    id: window.pedidoActivoId || null,
                    mesa: selectedMesa,
                    idCaja: getIdCaja(),
                    cliente: $('#client-name-input').val().trim() || 'Consumidor Final',
                    notas: $('#notas-input').val().trim() || 'ninguna',
                    items: JSON.stringify(items)
                },

                success: function(data) {

                    if (!data.success) {
                        alert(data.error || 'Error al guardar pedido');
                        return;
                    }

                    // 🔹 Limpiar ticket
                    ticket = [];

                    $('#client-name-input').val('');
                    $('#notas-input').val('');
                    window.pedidoActivoId = null;
                    window.history.replaceState({},
                        document.title,
                        '/ventas'
                    );

                    selectedMesa = null;
                    window.pedidoActivoId = null;

                    $('#mesa-label').text('— Mesa');

                    renderTicket();

                    const btn = $('#btn-terminar');

                    btn.html(`
                <i class="bi bi-check-circle-fill me-1"></i>
                ${esActualizar ? '¡Pedido actualizado!' : '¡Enviado a cocina!'}
            `);

                    btn.removeClass('btn-success btn-warning')
                        .addClass('btn-secondary');

                    setTimeout(() => {

                        btn.html(`
                    <i class="bi bi-check2-circle me-1"></i>
                    TERMINAR PEDIDO
                `);

                        btn.removeClass('btn-secondary btn-warning')
                            .addClass('btn-success');

                    }, 1800);
                },

                error: function(xhr) {
                    console.log('Respuesta cruda:', xhr.responseText);
                    alert('Error de red: ' + xhr.responseText);
                }
            });
        }


        /* ---------- CARGAR PEDIDO ---------- */
        function cargarPedido(pedidoId) {

            $.ajax({
                url: '../../controllers/OrdenController.php',
                method: 'GET',
                dataType: 'json',

                data: {
                    action: 'obtener',
                    id: pedidoId
                },

                success: function(data) {

                    if (!data.success) {
                        alert('Error: ' + data.error);
                        return;
                    }

                    const pedido = data.data;

                    // 🔹 Datos generales
                    selectedMesa = pedido.Mesa;

                    $('#mesa-label').text(pedido.Mesa);

                    $('#client-name-input').val(
                        pedido.Cliente || ''
                    );

                    $('#notas-input').val(
                        pedido.Notas || ''
                    );

                    // 🔹 Cargar detalle
                    ticket = pedido.detalle.map(i => ({

                        id: parseInt(i.producto_id),

                        product: {
                            name: i.nombre,
                            price: parseFloat(i.precio_unitario),
                            isv: parseFloat(i.impuesto)
                        },

                        qty: parseInt(i.cantidad),

                        // 🔹 IMPORTANTE
                        note: i.comentario ? i.comentario.trim() : '',

                        showNote: false
                    }));

                    // 🔹 Guardar ID del pedido activo
                    window.pedidoActivoId = pedido.IdOrden;

                    renderTicket();

                    // 🔹 Cambiar botón
                    $('#btn-terminar')
                        .html(`
                    <i class="bi bi-pencil-square me-1"></i>
                    ACTUALIZAR PEDIDO
                `)
                        .removeClass('btn-success')
                        .addClass('btn-warning');
                },

                error: function(xhr) {

                    console.error(
                        'Respuesta cruda:',
                        xhr.responseText
                    );

                    alert(
                        'Error al cargar pedido: ' +
                        xhr.responseText
                    );
                }
            });
        }
        // listado de clientes
        let clientes = [];

        function cargarClientes() {
            const API = '../../controllers/ClienteController.php';

            $.get(API + '?action=listar', function(res) {

                clientes = typeof res === "string" ? JSON.parse(res) : res;
                // console.log('Clientes cargados:', clientes);
                const lista = clientes.map(c => c.Nombres + " " + c.Apellidos);

                $("#client-name-input").autocomplete({
                    source: lista,
                    minLength: 1
                });

                $("#client-name-input").on("blur", function() {
                    let valor = $(this).val().trim();

                    if (
                        valor &&
                        !lista.includes(valor.replace(" (Nuevo)", "")) &&
                        !valor.endsWith(" (Nuevo)")
                    ) {
                        $(this).val(valor + " (Nuevo)");
                    }
                });

            });
        }

    };
</script>