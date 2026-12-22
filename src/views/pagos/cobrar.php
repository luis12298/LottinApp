<style>
    #pagoWrap select {
        display: none !important;
    }

    .kpi-box {
        border-radius: 6px;
        padding: 8px 12px;
        background: #f5f7f9;
        margin-bottom: 8px;
    }

    .kpi-box small {
        display: block;
        color: #78909c;
    }

    .kpi-box b {
        font-size: 1.1rem;
    }

    .kpi-rojo {
        background: #ffebee;
    }

    .kpi-rojo b {
        color: #c62828;
    }

    .kpi-verde {
        background: #e8f5e9;
    }

    .vencida td {
        background: #ffebee;
    }

    .anulado td {
        color: #9e9e9e;
        text-decoration: line-through;
    }

    .anulado td:last-child {
        text-decoration: none;
    }

    .plan-wrap {
        max-height: 300px;
        overflow: auto;
    }

    .atajos .btn-small {
        margin: 0 4px 6px 0;
    }

    .monto-grande input {
        font-size: 2.2rem !important;
        height: 3.6rem !important;
        font-weight: 500;
    }

    .dist-card {
        border-top: 4px solid #43a047;
    }

    .pct-linea {
        margin: 4px 0 10px;
    }

    .barra {
        background: #eceff1;
        border-radius: 10px;
        height: 12px;
        overflow: hidden;
        display: flex;
        max-width: 420px;
    }

    .barra .a {
        background: #2e7d32;
        height: 100%;
        transition: width .25s;
    }

    .barra .d {
        background: #a5d6a7;
        height: 100%;
        transition: width .25s;
    }

    .dist-vacio {
        text-align: center;
        color: #90a4ae;
        padding: 46px 10px;
    }

    .dist-vacio i {
        font-size: 2.6rem;
        display: block;
        margin-bottom: 6px;
    }

    .dist-err {
        background: #ffebee;
        color: #c62828;
        padding: 14px;
        border-radius: 4px;
    }

    #tblDist td,
    #tblDist th {
        padding: 8px 6px;
    }

    #tblDist tfoot td {
        font-weight: 600;
        border-top: 2px solid #455a64;
        font-size: 1.05rem;
    }

    .dist-resumen {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 12px;
    }

    .dist-resumen div {
        flex: 1;
        min-width: 150px;
        background: #f1f8e9;
        border-radius: 6px;
        padding: 8px 12px;
    }

    .dist-resumen small {
        display: block;
        color: #78909c;
    }

    .dist-resumen b {
        font-size: 1.15rem;
    }

    .info-cab {
        background: #fff;
        border: 1px solid #eceff1;
        border-radius: 6px;
        padding: 12px 16px 6px;
        margin-bottom: 10px;
    }

    @media (max-width: 992px) {
        #rowPrincipal {
            display: flex;
            flex-direction: column;
        }

        #colInfo {
            order: -1;
        }
    }

    .ficha {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 8px 14px;
        margin: 8px 0 10px;
    }

    .ficha div {
        min-width: 0;
    }

    .ficha small {
        display: block;
        color: #90a4ae;
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    .ficha b {
        display: block;
        color: #263238;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .ficha .ancho {
        grid-column: 1 / -1;
    }

    .ficha .inmueble {
        background: #e3f2fd;
        border-radius: 6px;
        padding: 6px 10px;
    }

    .ficha .inmueble b {
        color: #1565c0;
        font-size: 1.1rem;
    }

    .ficha .plan {
        grid-column: span 2;
        background: #f5f7f9;
        border-radius: 6px;
        padding: 6px 10px;
    }

    .modo-cont {
        margin: 6px 0 2px
    }

    .modo-cont label {
        display: block;
        margin: 2px 0
    }

    .continua-box {
        background: #fff8e1;
        border-left: 3px solid #ffb300;
        border-radius: 4px;
        padding: 6px 10px;
        margin: 4px 0 10px;
    }

    .continua-box.activa {
        background: #e8f5e9;
        border-left-color: #43a047;
    }

    .continua-box .grey-text {
        font-size: 12px;
        margin-top: 2px;
    }

    .pegar-zona {
        border: 2px dashed #90a4ae;
        border-radius: 6px;
        padding: 12px;
        text-align: center;
        color: #607d8b;
        background: #fafbfc;
    }

    .pegar-zona.lista {
        border-color: #43a047;
        background: #f1f8e9;
    }

    .pegar-zona img {
        max-width: 100%;
        max-height: 150px;
        border-radius: 4px;
        display: block;
        margin: 6px auto 0;
    }

    .pegar-zona .btn-quitar {
        margin-top: 6px;
    }
</style>

<div class="row" id="pagoWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-cash-register me-2"></i>Aplicar pago
                    <small class="grey-text" id="lblContrato"></small>
                </h3>
                <button type="button" class="btn-flat waves-effect" id="btnBuscar"><i class="bi bi-search"></i> Buscar otro contrato</button>
            </div>

            <div class="card-content">
                <div id="sinContrato" class="card-panel orange lighten-4" style="display:none;">
                    No se indicó el contrato a cobrar. Búsquelo y pulse <b>Cobrar</b>.
                    <button type="button" class="btn-small waves-effect waves-light" id="btnIrBuscar" style="margin-left:10px;">Buscar contrato</button>
                </div>

                <div id="conContrato" style="display:none;">
                    <div class="row" id="rowPrincipal">
                        <div class="col s12 l4" id="formPago">
                            <div class="card-panel" style="padding:14px 18px;">
                                <div class="input-field monto-grande">
                                    <i class="bi bi-cash prefix"></i>
                                    <input type="text" id="txtMonto" inputmode="decimal" autocomplete="off" maxlength="15">
                                    <label for="txtMonto">Monto recibido</label>
                                </div>
                                <div class="atajos" id="atajos"></div>
                                <div class="continua-box" id="boxContinua">
                                    <label><input type="checkbox" id="chkContinua"><span>Facturar cuotas siguientes (autoriza el jefe)</span></label>
                                    <div class="modo-cont" id="modoCont" style="display:none">
                                        <label><input name="modoCont" type="radio" value="1" checked><span>Solo una cuota (la siguiente)</span></label>
                                        <label><input name="modoCont" type="radio" value="2"><span>Cuotas continuas (todas las que alcance el monto)</span></label>
                                    </div>
                                    <div class="grey-text" id="notaContinua"></div>
                                </div>
                                <div class="input-field"><input type="date" id="txtFecha"><label class="active" for="txtFecha">Fecha del pago</label></div>
                                <div class="input-field"><select id="selMetodo"></select><label>Método</label></div>
                                <div class="input-field"><select id="selCaja"></select><label>Entra a</label></div>
                                <div class="input-field" id="rowRef" style="display:none;">
                                    <input type="text" id="txtRef" maxlength="60" autocomplete="off">
                                    <label for="txtRef">Referencia (transferencia, depósito, cheque o voucher)</label>
                                </div>
                                <div id="rowVoucher" style="display:none;">
                                    <div class="file-field input-field">
                                        <div class="btn blue-grey"><span><i class="bi bi-paperclip"></i> Voucher</span><input type="file" id="fileVoucherPago" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png"></div>
                                        <div class="file-path-wrapper"><input class="file-path" type="text" id="lblVoucher" placeholder="PDF, JPG o PNG (máx. 10 MB)"></div>
                                    </div>
                                    <div class="pegar-zona" id="zonaPegar"><i class="bi bi-clipboard-image"></i> O presione <b>Ctrl + V</b> para pegar una captura<div id="prevPegado"></div>
                                    </div>
                                    <div class="grey-text" id="notaVoucher" style="font-size:12px;margin:6px 0 8px;"></div>
                                </div>
                                <div class="input-field"><input type="text" id="txtObs" maxlength="255" autocomplete="off"><label for="txtObs">Observación (opcional)</label></div>
                                <button type="button" class="btn btn-large green waves-effect waves-light" id="btnPagar" style="width:100%;margin-top:6px;">
                                    <i class="bi bi-check2-circle"></i> Registrar pago</button>
                            </div>
                        </div>

                        <div class="col s12 l8" id="colInfo">
                            <div class="info-cab">
                                <h5 style="margin:0;" id="hCliente"></h5>
                                <div class="ficha" id="hDatos"></div>
                                <div class="pct-linea">
                                    <div><b>% pagado:</b> <span id="pctTexto"></span></div>
                                    <div class="barra">
                                        <div class="a" id="pctA"></div>
                                        <div class="d" id="pctD"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="row" style="margin-bottom:0;">
                                <div class="col s6 l3">
                                    <div class="kpi-box"><small>Saldo del contrato</small><b id="kSaldo"></b></div>
                                </div>
                                <div class="col s6 l3">
                                    <div class="kpi-box" id="kAtrasoBox"><small>Vencido</small><b id="kAtraso"></b></div>
                                </div>
                                <div class="col s6 l3">
                                    <div class="kpi-box"><small id="kProxLbl">Próxima cuota</small><b id="kProx"></b></div>
                                </div>
                                <div class="col s6 l3">
                                    <div class="kpi-box"><small>Mora incluida</small><b id="kMora"></b></div>
                                </div>
                            </div>

                            <div id="avisoEstado" class="card-panel orange lighten-4" style="display:none;"></div>

                            <div id="colDist">
                                <div class="card dist-card">
                                    <div class="card-content">
                                        <h6 style="margin-top:0;"><b><i class="bi bi-diagram-3"></i> Distribución del monto recibido</b></h6>
                                        <div id="distVacio" class="dist-vacio"><i class="bi bi-calculator"></i>Escriba el monto recibido para ver cómo se aplica a cada cuota.</div>
                                        <div id="distError" class="dist-err" style="display:none;"></div>
                                        <div id="distTabla" style="display:none;">
                                            <div class="table-wrap">
                                                <table class="table table-sm" id="tblDist">
                                                    <thead class="thead-primary">
                                                        <tr>
                                                            <th>Cuota</th>
                                                            <th>Vence</th>
                                                            <th class="text-end">Mora</th>
                                                            <th class="text-end">Interés</th>
                                                            <th class="text-end">Capital</th>
                                                            <th class="text-end">Aplicado</th>
                                                            <th class="text-center">Queda</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody></tbody>
                                                    <tfoot></tfoot>
                                                </table>
                                            </div>
                                            <div class="dist-resumen" id="distResumen"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row" style="margin-top:10px;">
                        <div class="col s12 l7">
                            <h6><b>Cuotas del contrato</b></h6>
                            <div class="table-wrap plan-wrap">
                                <table class="table table-bordered table-sm" id="dgvCuotas">
                                    <thead class="thead-primary">
                                        <tr>
                                            <th>N.º</th>
                                            <th>Vence</th>
                                            <th class="text-end">Cuota</th>
                                            <th class="text-end">Pendiente</th>
                                            <th class="text-center">Atraso</th>
                                            <th class="text-center">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col s12 l5">
                            <h6><b>Recibos del contrato</b></h6>
                            <div class="table-wrap plan-wrap">
                                <table class="table table-bordered table-sm" id="dgvPagos">
                                    <thead class="thead-primary">
                                        <tr>
                                            <th>Recibo</th>
                                            <th>Fecha</th>
                                            <th class="text-end">Monto</th>
                                            <th>Método</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="file" id="fileVoucherTabla" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" style="display:none;">
                <div id="autModal" class="modal modal-sm">
                    <div class="modal-content">
                        <h5 class="modal-title">Autorización del jefe</h5>
                        <p class="grey-text" style="margin-top:0;">Pagar cuotas siguientes necesita la orden del administrador o gerente. Debe escribir sus propios datos.</p>
                        <div class="input-field"><input type="text" id="autUsuario" autocomplete="off" maxlength="50"><label for="autUsuario">Usuario del jefe</label></div>
                        <div class="input-field"><input type="password" id="autClave" autocomplete="new-password" maxlength="100"><label for="autClave">Contraseña del jefe</label></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnAutorizar">Autorizar</button>
                    </div>
                </div>
                <div id="vModal" class="modal modal-sm">
                    <div class="modal-content">
                        <h5 class="modal-title">Archivar voucher <small class="grey-text" id="vNumero"></small></h5>
                        <button type="button" class="btn blue-grey waves-effect waves-light" id="btnElegirV"><i class="bi bi-paperclip"></i> Elegir archivo</button>
                        <div class="pegar-zona" id="zonaPegarV" style="margin-top:12px;"><i class="bi bi-clipboard-image"></i> O presione <b>Ctrl + V</b> para pegar una captura<div id="prevPegadoV"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
                        <button type="button" class="btn green waves-effect waves-light" id="btnArchivarV" disabled>Archivar</button>
                    </div>
                </div>
                <div id="recModal" class="modal" style="width:96%;max-width:940px;height:92%;max-height:92%;">
                    <div class="modal-content" style="padding:0;height:100%;overflow:hidden;">
                        <iframe id="recMarco" title="Recibo" allow="clipboard-write; web-share" style="width:100%;height:100%;border:0;display:block;"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/PagoController.php';
        const METODOS = {
            EFECTIVO: 'Efectivo',
            TRANSFERENCIA: 'Transferencia',
            CHEQUE: 'Cheque',
            DEPOSITO: 'Depósito',
            TARJETA: 'Tarjeta',
            OTRO: 'Otro'
        };
        const CHIPC = {
            PENDIENTE: 'orange lighten-4',
            PARCIAL: 'blue lighten-4',
            PAGADA: 'green lighten-4',
            ANULADA: 'grey lighten-2'
        };

        let cfg = {
            puedeCobrar: false,
            puedeAnular: false
        };
        let idContrato = 0;
        let datos = null;
        let guardando = false;
        let tPrev = null;
        let peticion = 0;
        let ultimoRecibo = null;
        let autorizadoPor = '';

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
        const dinero = n => 'L ' + num(n).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fecha = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (s || '');
        };
        const chip = (e, mapa) => `<span class="chip chip-sm ${mapa[e] || ''}">${esc(e.charAt(0) + e.slice(1).toLowerCase())}</span>`;
        const montoInput = () => $('#txtMonto').val().replace(/,/g, '').trim();
        const montoValido = () => /^\d{1,12}(\.\d{1,2})?$/.test(montoInput()) && num(montoInput()) > 0;
        const nombreInm = i => (i.TipoInmueble === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') + (i.Bloque ? i.Bloque + '-' : '') + i.Inmueble;
        const cuotaTxt = q => (q.TipoCuota === 'PRIMA' ? 'Prima' : 'Cuota ' + q.NoCuota);

        const modalRec = M.Modal.init(document.getElementById('recModal'), {
            onCloseEnd: () => $('#recMarco').attr('src', 'about:blank')
        });
        const modalAut = M.Modal.init(document.getElementById('autModal'), {
            onCloseEnd: () => $('#autClave').val('')
        });
        const modalV = M.Modal.init(document.getElementById('vModal'), {
            onCloseEnd: () => limpiarV()
        });
        const MAX_VOUCHER = 10485760;
        const TIPOS_OK = ['image/png', 'image/jpeg', 'application/pdf'];
        let fileV = null;

        function prevHtml(f, quitarId) {
            const img = f.type.indexOf('image/') === 0 ? `<img src="${URL.createObjectURL(f)}" alt="">` : '';
            return `<div class="green-text text-darken-2"><i class="bi bi-check-circle"></i> ${esc(f.name)} · ${(f.size / 1024).toFixed(0)} KB</div>${img}<button type="button" class="btn-small btn-flat red-text btn-quitar" id="${quitarId}"><i class="bi bi-x-lg"></i> Quitar</button>`;
        }

        function nombrePegado(f) {
            const d = new Date();
            const p = n => String(n).padStart(2, '0');
            const ext = f.type === 'image/jpeg' ? 'jpg' : 'png';
            return `voucher_pegado_${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}.${ext}`;
        }

        function asignarPago(f) {
            const dt = new DataTransfer();
            dt.items.add(f);
            document.getElementById('fileVoucherPago').files = dt.files;
            $('#lblVoucher').val(f.name);
            pintarPago();
        }

        function pintarPago() {
            const f = document.getElementById('fileVoucherPago').files[0];
            $('#zonaPegar').toggleClass('lista', !!f);
            $('#prevPegado').html(f ? prevHtml(f, 'btnQuitarP') : '');
        }

        function limpiarV() {
            fileV = null;
            $('#fileVoucherTabla').val('');
            $('#prevPegadoV').html('');
            $('#zonaPegarV').removeClass('lista');
            $('#btnArchivarV').prop('disabled', true);
        }

        function asignarV(f) {
            fileV = f;
            $('#zonaPegarV').addClass('lista');
            $('#prevPegadoV').html(prevHtml(f, 'btnQuitarV'));
            $('#btnArchivarV').prop('disabled', false);
        }

        $('#fileVoucherPago').on('change', pintarPago);
        $('#pagoWrap').on('click', '#btnQuitarP', function() {
            $('#fileVoucherPago').val('');
            $('#lblVoucher').val('');
            pintarPago();
        });
        $('#vModal').on('click', '#btnQuitarV', limpiarV);

        if (window.__pagoPegar) document.removeEventListener('paste', window.__pagoPegar);
        window.__pagoPegar = function(e) {
            if (!document.getElementById('pagoWrap')) {
                document.removeEventListener('paste', window.__pagoPegar);
                return;
            }
            const items = (e.clipboardData && e.clipboardData.items) || [];
            let archivo = null;
            for (let i = 0; i < items.length; i++) {
                if (items[i].kind === 'file' && TIPOS_OK.indexOf(items[i].type) >= 0) {
                    archivo = items[i].getAsFile();
                    break;
                }
            }
            if (!archivo) return;
            const enModal = M.Modal.getInstance(document.getElementById('vModal')).isOpen;
            if (!enModal && (!$('#formPago').is(':visible') || !idContrato)) return;
            e.preventDefault();
            if (archivo.size > MAX_VOUCHER) return toast('El voucher debe pesar como máximo 10 MB.');
            const f = new File([archivo], archivo.name && archivo.name !== 'image.png' ? archivo.name : nombrePegado(archivo), {
                type: archivo.type
            });
            if (enModal) {
                asignarV(f);
                return toast('Captura pegada. Pulse Archivar.');
            }
            if ($('#selMetodo').val() === 'EFECTIVO') return toast('Para adjuntar el voucher cambie el método a transferencia, depósito, cheque o tarjeta.');
            asignarPago(f);
            toast('Captura pegada como voucher.');
        };
        document.addEventListener('paste', window.__pagoPegar);

        function idDeLaRuta() {
            if (window.__moduleParam) return parseInt(window.__moduleParam) || 0;
            const q = new URLSearchParams(location.search).get('id');
            if (q) return parseInt(q) || 0;
            const m = (location.pathname.replace(/\/+$/, '') || '').match(/cobrar\/(\d+)$/i) || (location.hash || '').match(/(\d+)\s*$/);
            return m ? parseInt(m[1]) : 0;
        }

        $('#btnBuscar').on('click', function() {
            if (typeof irA === 'function') irA('cobros');
            else window.location.href = '../cobros';
        });
        $('#btnIrBuscar').on('click', () => $('#btnBuscar').trigger('click'));

        function cargar(id) {
            $.getJSON(API, {
                action: 'ficha',
                id: id
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo cargar el contrato');
                idContrato = id;
                datos = r;
                pintar();
            }).fail(xhr => {
                toast(errorDe(xhr, 'Error al cargar el contrato'));
                if (!datos) $('#sinContrato').show();
            });
        }

        function capitalPendiente() {
            let pend = 0;
            datos.cuotas.forEach(q => {
                if (q.Estado !== 'ANULADA') pend += Math.max(0, q.CapitalProgramado - q.CapitalPagado);
            });
            return pend;
        }

        function pctDespues(pagoCapital) {
            const precio = num(datos.contrato.PrecioTotal);
            if (precio <= 0) return 0;
            return Math.max(0, Math.min(100, (1 - Math.max(0, capitalPendiente() - pagoCapital) / precio) * 100));
        }

        function pctPagado() {
            return pctDespues(0);
        }

        function pintar() {
            const c = datos.contrato,
                pl = datos.plan;
            $('#sinContrato').hide();
            $('#conContrato').show();
            $('#lblContrato').text('· Contrato ' + c.NoContrato);
            $('#hCliente').text(c.Cliente);
            const tipo = c.TipoInmueble === 'VIVIENDA' ? 'Vivienda' : 'Lote';
            const celda = (t, v, cls) => v ? `<div class="${cls || ''}"><small>${t}</small><b>${esc(v)}</b></div>` : '';
            $('#hDatos').html(
                celda('Identidad', c.Identificacion) +
                celda('Teléfono', c.Telefono) +
                celda('Proyecto', c.Proyecto) +
                celda('Etapa', c.Etapa) +
                celda('Bloque', c.Bloque) +
                celda(tipo, c.Inmueble, 'inmueble') +
                celda('Precio total', dinero(c.PrecioTotal)) +
                celda('Plan de pago', c.Modalidad === 'CONTADO' ? 'Contado' : c.NumCuotas + ' cuotas de ' + dinero(c.ValorCuota), 'plan'));
            pintarPct(pctPagado(), null);
            $('#kSaldo').text(dinero(pl.deuda));
            const atr = num(pl.vencido) > 0;
            $('#kAtraso').text(atr ? dinero(pl.vencido) : 'Al día');
            $('#kAtrasoBox').toggleClass('kpi-rojo', atr).toggleClass('kpi-verde', !atr);
            const px = pl.proxima;
            $('#kProxLbl').text(px ? `${cuotaTxt(px)} · ${fecha(px.Fecha)}` : 'Próxima cuota');
            $('#kProx').text(px ? dinero(px.Total) : '—');
            $('#kMora').text(dinero(pl.mora));

            const activo = c.Estado === 'ACTIVO' && cfg.puedeCobrar && pl.deuda > 0;
            $('#formPago, #colDist').toggle(activo);
            pintarContinua();
            $('#colInfo').toggleClass('l8', activo).toggleClass('l12', !activo);
            const aviso = c.Estado !== 'ACTIVO' ? `Este contrato está ${c.Estado}; no admite pagos.` :
                (pl.deuda <= 0 ? 'Este contrato no tiene saldo pendiente.' : (!cfg.puedeCobrar ? 'Su rol' + (cfg.rol ? ' (' + cfg.rol + ')' : '') + ' solo puede consultar los cobros.' : ''));
            $('#avisoEstado').toggle(!!aviso).text(aviso);

            $('#txtFecha').val(datos.hoy).attr({
                min: c.FechaInicio,
                max: datos.hoy
            });

            $('#dgvCuotas tbody').html(datos.cuotas.map(q => {
                const pag = q.CapitalPagado + q.InteresPagado + q.MoraPagada;
                const tot = q.CapitalProgramado + q.InteresProgramado + q.MoraGenerada;
                const pen = q.Estado === 'ANULADA' ? 0 : Math.max(0, tot - pag);
                const dias = (q.Estado !== 'PAGADA' && q.Estado !== 'ANULADA' && q.FechaVencimiento < datos.hoy) ? Math.round((Date.parse(datos.hoy) - Date.parse(q.FechaVencimiento)) / 86400000) : 0;
                return `<tr class="${dias > 0 ? 'vencida' : ''}"><td>${q.TipoCuota === 'PRIMA' ? 'Prima' : q.NoCuota}</td><td>${fecha(q.FechaVencimiento)}</td>
                    <td class="text-end">${tot.toFixed(2)}</td>
                    <td class="text-end"><b>${pen.toFixed(2)}</b>${q.MoraGenerada > 0 ? `<br><small class="orange-text text-darken-3">incl. mora ${q.MoraGenerada.toFixed(2)}</small>` : ''}</td>
                    <td class="text-center red-text">${dias > 0 ? dias + ' d' : ''}</td><td class="text-center">${chip(q.Estado, CHIPC)}</td></tr>`;
            }).join(''));

            $('#dgvPagos tbody').html(datos.recibos.length ? datos.recibos.map(g => {
                const anulado = g.Estado === 'ANULADO';
                const puede = cfg.puedeAnular && !anulado;
                return `<tr class="${anulado ? 'anulado' : ''}" ${anulado ? `title="Anulado: ${esc(g.MotivoAnulacion || '')}"` : ''}>
                    <td>${esc(g.Numero)}</td><td>${fecha(g.FechaPago)}</td><td class="text-end">${num(g.Monto).toFixed(2)}</td>
                    <td>${esc(METODOS[g.MetodoPago] || g.MetodoPago)}<br><small class="grey-text">${esc(g.Caja || '')}${g.Referencia ? ' · ' + esc(g.Referencia) : ''}</small></td>
                    <td class="text-center nowrap">
                        <button class="btn-small waves-effect waves-light btn-recibo" data-id="${g.IdRecibo}" title="Recibo"><i class="bi bi-receipt"></i></button>
                        ${g.TieneVoucher ? `<a class="btn-small teal waves-effect waves-light" href="${API}?action=verVoucher&id=${g.IdRecibo}" target="_blank" rel="noopener" title="Ver voucher archivado"><i class="bi bi-paperclip"></i></a>` :
                            (!anulado && g.MetodoPago !== 'EFECTIVO' && cfg.puedeCobrar ? `<button class="btn-small orange waves-effect waves-light btn-adjuntar" data-id="${g.IdRecibo}" title="Adjuntar voucher pendiente"><i class="bi bi-upload"></i></button>` : '')}
                        ${puede ? `<button class="btn-small red waves-effect waves-light btn-anular" data-id="${g.IdRecibo}" data-num="${esc(g.Numero)}" title="Anular recibo"><i class="bi bi-x-circle"></i></button>` : ''}
                    </td></tr>`;
            }).join('') : '<tr><td colspan="5" class="center-align grey-text">Sin recibos todavía.</td></tr>');

            armarAtajos();
            ocultarPrev();
        }

        function continuaOn() {
            return $('#chkContinua').prop('checked');
        }

        function modoCont() {
            return continuaOn() ? (parseInt($('input[name=modoCont]:checked').val(), 10) || 1) : 0;
        }

        function armarAtajos() {
            const pl = datos.plan,
                h = [],
                mesHoy = datos.hoy.slice(0, 7),
                cont = continuaOn();
            if (pl.proxima && (cont || pl.proxima.Fecha.slice(0, 7) <= mesHoy)) h.push([cuotaTxt(pl.proxima), pl.proxima.Total]);
            if (num(pl.vencido) > 0 && (!pl.proxima || Math.abs(pl.vencido - pl.proxima.Total) > 0.004)) h.push(['Ponerse al día', pl.vencido]);
            if (modoCont() === 2) h.push(['Liquidar todo', pl.deuda]);
            $('#atajos').html(h.filter(x => num(x[1]) > 0).map(x =>
                `<button type="button" class="btn-small btn-flat grey lighten-3 waves-effect btn-atajo" data-m="${num(x[1]).toFixed(2)}">${esc(x[0])}: ${dinero(x[1])}</button>`).join(''));
        }

        function pintarContinua() {
            const on = continuaOn();
            $('#boxContinua').toggleClass('activa', on);
            $('#modoCont').toggle(on);
            $('#notaContinua').text(on ? 'Autorizado por ' + autorizadoPor + '. ' + (modoCont() === 2 ? 'Se aplica a las cuotas en orden, todas las que alcance el monto.' : 'Solo se factura la cuota siguiente; el resto va a capital.') : 'Si el cliente ya pagó este mes, lo que reciba se abona al capital. Pagar la cuota siguiente requiere la orden del jefe.');
        }

        function quitarContinua() {
            autorizadoPor = '';
            $('#chkContinua').prop('checked', false);
            $('input[name=modoCont][value=1]').prop('checked', true);
            pintarContinua();
            if (datos) armarAtajos();
        }

        $('input[name=modoCont]').on('change', function() {
            pintarContinua();
            armarAtajos();
            previsualizar();
        });

        $('#chkContinua').on('change', function() {
            if (!this.checked) {
                quitarContinua();
                return previsualizar();
            }
            if (cfg.puedeAutorizar) {
                $.post(API, {
                    action: 'autorizar',
                    id: idContrato
                }, r => {
                    if (!r.success) {
                        quitarContinua();
                        return toast(r.error || 'No se pudo autorizar');
                    }
                    autorizadoPor = r.nombre || 'usted';
                    pintarContinua();
                    armarAtajos();
                    previsualizar();
                }, 'json').fail(xhr => {
                    quitarContinua();
                    toast(errorDe(xhr, 'No se pudo autorizar'));
                });
                return;
            }
            $('#chkContinua').prop('checked', false);
            $('#autUsuario').val('');
            $('#autClave').val('');
            M.updateTextFields();
            modalAut.open();
            setTimeout(() => $('#autUsuario').trigger('focus'), 250);
        });

        function enviarAutorizacion() {
            const u = $('#autUsuario').val().trim();
            const c = $('#autClave').val();
            if (!u || !c) return toast('Escriba el usuario y la contraseña del jefe.');
            const $b = $('#btnAutorizar').prop('disabled', true);
            $.post(API, {
                action: 'autorizar',
                id: idContrato,
                usuario: u,
                clave: c
            }, r => {
                if (!r.success) return toast(r.error || 'No se pudo autorizar');
                autorizadoPor = r.nombre;
                $('#chkContinua').prop('checked', true);
                modalAut.close();
                pintarContinua();
                armarAtajos();
                previsualizar();
                toast('Cuota continua autorizada por ' + r.nombre + '.');
            }, 'json').fail(xhr => toast(errorDe(xhr, 'No se pudo autorizar'))).always(() => {
                $('#autClave').val('');
                $b.prop('disabled', false);
            });
        }
        $('#btnAutorizar').on('click', enviarAutorizacion);
        $('#autClave, #autUsuario').on('keydown', e => {
            if (e.key === 'Enter') enviarAutorizacion();
        });
        $('#atajos').on('click', '.btn-atajo', function() {
            $('#txtMonto').val($(this).data('m')).trigger('input');
            M.updateTextFields();
        });

        function pintarPct(antes, despues) {
            antes = num(antes);
            if (despues === null) {
                $('#pctTexto').html(`<b>${antes.toFixed(2)} %</b>`);
                $('#pctA').css('width', Math.min(100, antes) + '%');
                $('#pctD').css('width', '0%');
            } else {
                despues = num(despues);
                $('#pctTexto').html(`${antes.toFixed(2)} % <i class="bi bi-arrow-right"></i> <b class="green-text text-darken-2">${despues.toFixed(2)} %</b>`);
                $('#pctA').css('width', Math.min(100, antes) + '%');
                $('#pctD').css('width', Math.max(0, Math.min(100, despues) - Math.min(100, antes)) + '%');
            }
        }

        function ocultarPrev() {
            $('#distTabla, #distError').hide();
            $('#distVacio').show();
            if (datos) pintarPct(pctPagado(), null);
        }

        function previsualizar() {
            if (!idContrato || !montoValido()) return ocultarPrev();
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'simular',
                id: idContrato,
                monto: montoInput(),
                fecha: $('#txtFecha').val(),
                continua: modoCont()
            }, function(r) {
                if (mio !== peticion) return;
                if (!r.success) return mostrarPrevError(r.error);
                const d = r.data || r;
                let tm = 0,
                    ti = 0,
                    tc = 0,
                    tt = 0;
                $('#tblDist tbody').html(d.lineas.map(a => {
                    const tot = a.AplMora + a.AplInteres + a.AplCapital;
                    tm += a.AplMora;
                    ti += a.AplInteres;
                    tc += a.AplCapital;
                    tt += tot;
                    const resta = Math.round((a.Pendiente - tot) * 100) / 100;
                    return `<tr>
                        <td><b>${cuotaTxt(a)}</b>${a.DiasAtraso > 0 ? `<br><small class="red-text">${a.DiasAtraso} d de atraso</small>` : ''}${a.Futura ? '<br><small class="blue-text">cuota siguiente</small>' : ''}</td><td>${fecha(a.Fecha)}</td>
                        <td class="text-end">${a.AplMora > 0 ? a.AplMora.toFixed(2) : '—'}</td>
                        <td class="text-end">${a.AplInteres > 0 ? a.AplInteres.toFixed(2) : '—'}</td>
                        <td class="text-end">${a.AplCapital > 0 ? a.AplCapital.toFixed(2) : '—'}</td>
                        <td class="text-end"><b>${tot.toFixed(2)}</b></td>
                        <td class="text-center">${resta <= 0.004 ? '<span class="chip chip-sm green lighten-4">Pagada</span>'
                            : `<span class="chip chip-sm blue lighten-4">Parcial</span><br><small class="grey-text">resta ${resta.toFixed(2)}</small>`}</td></tr>`;
                }).join(''));
                (d.abonos || []).forEach(a => {
                    tc += a.Monto;
                    tt += a.Monto;
                });
                $('#tblDist tbody').append((d.abonos || []).map(a => `<tr>
                        <td><b>Abono a capital</b><br><small class="grey-text">a la cuota ${a.NoCuota} (última)</small></td><td>${fecha(a.Fecha)}</td>
                        <td class="text-end">—</td><td class="text-end">—</td><td class="text-end">${a.Monto.toFixed(2)}</td>
                        <td class="text-end"><b>${a.Monto.toFixed(2)}</b></td>
                        <td class="text-center"><span class="chip chip-sm blue lighten-4">Reduce capital</span><br><small class="grey-text">cuota queda ${(a.CapitalDespues).toFixed(2)}</small></td></tr>`).join(''));
                $('#tblDist tfoot').html(`<tr><td colspan="2">TOTAL</td><td class="text-end">${tm.toFixed(2)}</td>
                    <td class="text-end">${ti.toFixed(2)}</td><td class="text-end">${tc.toFixed(2)}</td>
                    <td class="text-end">${dinero(tt)}</td><td></td></tr>`);
                const antes = pctPagado();
                const despues = pctDespues(tc);
                const saldoDespues = Math.max(0, datos.plan.deuda - tt);
                const liquida = saldoDespues <= 0.004;
                $('#distResumen').html(
                    `<div><small>% pagado después del pago</small><b class="green-text text-darken-2">${despues.toFixed(2)} %</b></div>
                     <div><small>Saldo actual</small><b>${dinero(datos.plan.deuda)}</b></div>
                     <div><small>Saldo después</small><b class="green-text text-darken-2">${dinero(saldoDespues)}</b></div>
                     ${liquida ? '<div style="background:#c8e6c9;"><small>Resultado</small><b>Liquida el contrato</b></div>' : ''}`);
                pintarPct(antes, despues);
                $('#distVacio, #distError').hide();
                $('#distTabla').show();
            }).fail(xhr => {
                if (mio === peticion) mostrarPrevError(errorDe(xhr, 'No se pudo calcular'));
            });
        }

        function mostrarPrevError(msg) {
            $('#distVacio, #distTabla').hide();
            $('#distError').text(msg).show();
            if (datos) pintarPct(pctPagado(), null);
        }

        $('#txtMonto').on('input', function() {
            clearTimeout(tPrev);
            tPrev = setTimeout(previsualizar, 300);
        });
        $('#txtFecha').on('change', previsualizar);
        const REQ_VOUCHER = ['TRANSFERENCIA', 'DEPOSITO'];
        $('#selMetodo').on('change', function() {
            const m = $(this).val();
            $('#rowRef').toggle(m !== 'EFECTIVO');
            $('#rowVoucher').toggle(m !== 'EFECTIVO');
            $('#notaVoucher').text(REQ_VOUCHER.indexOf(m) >= 0 ? 'Obligatorio: por ley el voucher de transferencias y depósitos se archiva.' : 'Opcional: puede archivar el comprobante.');
            if (m === 'EFECTIVO') {
                $('#fileVoucherPago').val('');
                $('#lblVoucher').val('');
                pintarPago();
            } else $('#txtRef').trigger('focus');
        });

        $('#btnPagar').on('click', function() {
            if (guardando || !idContrato) return;
            if (!montoValido()) return toast('Escriba un monto válido (máximo 2 decimales).');
            if (!$('#selCaja').val()) return toast('Seleccione dónde entra el dinero.');
            const metodo = $('#selMetodo').val();
            if (metodo !== 'EFECTIVO' && !$('#txtRef').val().trim()) return toast('Escriba la referencia del pago.');
            const arch = document.getElementById('fileVoucherPago').files[0];
            if (REQ_VOUCHER.indexOf(metodo) >= 0 && !arch) return toast('Adjunte el voucher del pago: es obligatorio para transferencias y depósitos.');
            if (arch && arch.size > 10485760) return toast('El voucher debe pesar como máximo 10 MB.');
            if (!confirm(`¿Registrar el pago de ${dinero(montoInput())} (${METODOS[metodo]})?`)) return;

            guardando = true;
            const $b = $(this).prop('disabled', true);
            const fd = new FormData();
            fd.append('action', 'cobrar');
            fd.append('id', idContrato);
            fd.append('monto', montoInput());
            fd.append('fecha', $('#txtFecha').val());
            fd.append('metodo', metodo);
            fd.append('continua', modoCont());
            fd.append('caja', $('#selCaja').val());
            fd.append('referencia', $('#txtRef').val().trim());
            fd.append('observacion', $('#txtObs').val().trim());
            if (arch) fd.append('voucher', arch);
            $.ajax({
                    url: API,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                }).done(function(r) {
                    if (!r.success) return toast(r.error || 'No se pudo registrar el pago');
                    toast(r.msg);
                    $('#txtMonto, #txtRef, #txtObs, #lblVoucher').val('');
                    $('#fileVoucherPago').val('');
                    pintarPago();
                    quitarContinua();
                    M.updateTextFields();
                    cargar(idContrato);
                    verRecibo(r.recibo.IdRecibo);
                }).fail(xhr => toast(errorDe(xhr, 'Error al registrar el pago')))
                .always(() => {
                    guardando = false;
                    $b.prop('disabled', false);
                });
        });

        const URL_RECIBO = '../../reports/recibo.php';

        function verRecibo(id) {
            ultimoRecibo = id;
            $('#recMarco').attr('src', URL_RECIBO + '?id=' + id + '&embed=1');
            modalRec.open();
        }

        let idVoucherPend = 0;
        $('#dgvPagos tbody').on('click', '.btn-adjuntar', function() {
            idVoucherPend = $(this).data('id');
            $('#vNumero').text($(this).closest('tr').find('td').first().text());
            limpiarV();
            modalV.open();
        });
        $('#btnElegirV').on('click', () => $('#fileVoucherTabla').val('').trigger('click'));
        $('#fileVoucherTabla').on('change', function() {
            const f = this.files[0];
            if (!f) return;
            if (f.size > MAX_VOUCHER) return toast('El voucher debe pesar como máximo 10 MB.');
            asignarV(f);
        });
        $('#btnArchivarV').on('click', function() {
            if (!fileV || !idVoucherPend) return;
            const $b = $(this).prop('disabled', true);
            const fd = new FormData();
            fd.append('action', 'subirVoucher');
            fd.append('id', idVoucherPend);
            fd.append('voucher', fileV);
            $.ajax({
                url: API,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(r => {
                if (!r.success) {
                    $b.prop('disabled', false);
                    return toast(r.error || 'No se pudo archivar el voucher');
                }
                toast(r.msg);
                modalV.close();
                cargar(idContrato);
            }).fail(xhr => {
                $b.prop('disabled', false);
                toast(errorDe(xhr, 'Error al archivar el voucher'));
            });
        });
        $('#dgvPagos tbody').on('click', '.btn-recibo', function() {
            verRecibo($(this).data('id'));
        });
        window.addEventListener('message', function(e) {
            if (e.origin === window.location.origin && e.data && e.data.tipo === 'cerrar-recibo') modalRec.close();
        });

        $('#dgvPagos tbody').on('click', '.btn-anular', function() {
            const id = $(this).data('id');
            const motivo = prompt('Motivo de la anulación del recibo ' + $(this).data('num') + ' (mínimo 5 caracteres):');
            if (motivo === null) return;
            if (motivo.trim().length < 5) return toast('Escriba el motivo de la anulación (mínimo 5 caracteres).');
            $.post(API, {
                action: 'anular',
                id: id,
                motivo: motivo.trim()
            }, function(r) {
                if (!r.success) return toast(r.error || 'No se pudo anular');
                toast(r.msg);
                cargar(idContrato);
            }, 'json').fail(xhr => toast(errorDe(xhr, 'Error al anular el recibo')));
        });

        $.getJSON(API, {
            action: 'inicio'
        }, function(r) {
            if (!r.success) return toast(r.error || 'No se pudo iniciar el módulo');
            cfg = r;
            if (r.puedeCobrar === undefined) toast('PagoController.php está desactualizado: reemplácelo por la versión completa.');
            r.metodos = Array.isArray(r.metodos) && r.metodos.length ? r.metodos : ['EFECTIVO', 'TRANSFERENCIA', 'CHEQUE', 'DEPOSITO', 'TARJETA', 'OTRO'];
            r.cajas = Array.isArray(r.cajas) ? r.cajas : [];
            $('#selMetodo').html(r.metodos.map(m => `<option value="${m}">${esc(METODOS[m] || m)}</option>`).join(''));
            $('#selCaja').html((r.cajas.length > 1 ? '<option value="" disabled selected>Seleccione</option>' : '') + r.cajas.map(c => `<option value="${c.IdCajaBanco}">${esc(c.Nombre)}</option>`).join(''));
            refrescarSelect('selMetodo');
            refrescarSelect('selCaja');
            if (!r.cajas.length) toast('No hay cajas o bancos activos para recibir el pago.');
            const id = idDeLaRuta();
            if (id > 0) cargar(id);
            else $('#sinContrato').show();
        }).fail(xhr => toast(errorDe(xhr, 'Error al iniciar el módulo')));
    };
</script>