<style>
    #rcWrap select {
        display: none !important;
    }

    .rc-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
        align-items: center;
    }

    .rc-chip {
        cursor: pointer;
        border: 1px solid #cfd8dc;
        background: #fff;
        border-radius: 16px;
        padding: 4px 14px;
        font-size: .85rem;
    }

    .rc-chip:hover {
        background: #e3f2fd;
    }

    .rc-chip.activo {
        background: #1976d2;
        color: #fff;
        border-color: #1976d2;
    }

    .rc-chip b {
        margin-left: 4px;
    }

    .rc-item {
        border: 1px solid #e0e6ea;
        border-left: 5px solid #1976d2;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 12px;
        background: #fff;
    }

    .rc-item.NUEVO {
        border-left-color: #e53935;
        background: #fff8f8;
    }

    .rc-item.EN_PROCESO {
        border-left-color: #fb8c00;
    }

    .rc-item.RESUELTO {
        border-left-color: #43a047;
    }

    .rc-cab {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    .rc-cab b {
        font-size: 1.05rem;
    }

    .rc-sub {
        color: #78909c;
        font-size: .82rem;
    }

    .rc-msg {
        margin: 8px 0;
        white-space: pre-line;
        word-break: break-word;
    }

    .rc-nota {
        background: #f1f8e9;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: .88rem;
        margin-bottom: 8px;
    }

    .rc-tag {
        display: inline-block;
        border-radius: 10px;
        padding: 1px 10px;
        font-size: .75rem;
        font-weight: 700;
        background: #eceff1;
        color: #455a64;
        margin-right: 6px;
    }

    .rc-tag.NUEVO {
        background: #ffebee;
        color: #c62828;
    }

    .rc-tag.EN_PROCESO {
        background: #fff3e0;
        color: #e65100;
    }

    .rc-tag.RESUELTO {
        background: #e8f5e9;
        color: #2e7d32;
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
</style>

<div class="row" id="rcWrap">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-chat-left-text me-2"></i>Reclamos de clientes <small class="grey-text">desde el portal</small></h3>
            </div>
            <div class="card-content">
                <div class="rc-chips" id="rcChips"></div>
                <div class="input-field">
                    <i class="bi bi-search prefix"></i>
                    <input type="text" id="rcQ" autocomplete="off" maxlength="60">
                    <label for="rcQ">Buscar por cliente, identidad, contrato o mensaje</label>
                </div>
                <div id="rcLista"></div>
            </div>
        </div>
    </div>
</div>

<div id="rcModal" class="modal">
    <div class="modal-content">
        <h5 id="rcTitulo">Atender reclamo</h5>
        <div class="input-field">
            <select id="rcEstado">
                <option value="EN_PROCESO">En proceso</option>
                <option value="RESUELTO">Resuelto</option>
                <option value="NUEVO">Volver a nuevo</option>
            </select>
            <label>Estado</label>
        </div>
        <div class="input-field">
            <textarea id="rcNota" class="materialize-textarea" maxlength="500"></textarea>
            <label for="rcNota">Nota (obligatoria al resolver)</label>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="modal-close btn-flat waves-effect">Cancelar</button>
        <button type="button" class="btn waves-effect" id="rcGuardar">Guardar</button>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ReclamoController.php';
        let estado = 'NUEVO',
            datos = [],
            actual = 0,
            tBuscar = null,
            peticion = 0;
        const TIPO = {
            PAGO: 'Pago no reflejado',
            SALDO: 'Saldo o cuotas',
            RECIBO: 'Recibo',
            OTRO: 'Consulta'
        };
        const NOMBRE = {
            NUEVO: 'Nuevo',
            EN_PROCESO: 'En proceso',
            RESUELTO: 'Resuelto'
        };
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
        const fh = s => {
            const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/);
            return m ? `${m[3]}/${m[2]}/${m[1]} ${m[4]}:${m[5]}` : (s || '');
        };
        const modal = M.Modal.init(document.getElementById('rcModal'));

        function chips(c) {
            const def = [
                ['NUEVO', 'Nuevos'],
                ['EN_PROCESO', 'En proceso'],
                ['RESUELTO', 'Resueltos'],
                ['', 'Todos']
            ];
            const total = (c.NUEVO || 0) + (c.EN_PROCESO || 0) + (c.RESUELTO || 0);
            $('#rcChips').html(def.map(d => `<span class="rc-chip ${estado === d[0] ? 'activo' : ''}" data-e="${d[0]}">${d[1]}<b>${d[0] === '' ? total : (c[d[0]] || 0)}</b></span>`).join(''));
        }

        function pintar(rows) {
            if (!rows.length) {
                $('#rcLista').html('<div class="res-vacio"><i class="bi bi-inbox"></i>No hay reclamos en esta vista.</div>');
                return;
            }
            $('#rcLista').html(rows.map(r => {
                const tel = r.Telefono || r.TelefonoFicha || '';
                const num = tel.replace(/\D/g, '');
                const wa = num.length >= 8 ? `<a class="btn-flat waves-effect" target="_blank" rel="noopener" href="https://wa.me/${num.length === 8 ? '504' + num : num}"><i class="bi bi-whatsapp"></i> WhatsApp</a>` : '';
                return `<div class="rc-item ${r.Estado}">
                    <div class="rc-cab"><div><b>${esc(r.Cliente)}</b> <span class="rc-sub">${esc(r.Identificacion)}</span><br>
                    <span class="rc-tag ${r.Estado}">${NOMBRE[r.Estado]}</span><span class="rc-tag">${esc(TIPO[r.Tipo] || r.Tipo)}</span>
                    <span class="rc-sub">${esc(r.Inmueble ? r.Inmueble + ' · ' + (r.Proyecto || '') + ' · ' + (r.NoContrato || '') : 'Consulta general')}</span></div>
                    <div class="rc-sub">${fh(r.created_at)}${tel ? '<br><i class="bi bi-telephone"></i> ' + esc(tel) : ''}</div></div>
                    <div class="rc-msg">${esc(r.Mensaje)}</div>
                    ${r.Nota ? `<div class="rc-nota"><b>Nota:</b> ${esc(r.Nota)} <span class="rc-sub">· ${esc(r.Atiende || '')} ${fh(r.FechaAtiende)}</span></div>` : ''}
                    <button type="button" class="btn-flat waves-effect" data-atender="${r.IdReclamo}"><i class="bi bi-check2-square"></i> Atender</button>${wa}</div>`;
            }).join(''));
        }

        function cargar() {
            const mio = ++peticion;
            $.getJSON(API, {
                action: 'listar',
                estado: estado,
                q: $('#rcQ').val().trim()
            }).done(r => {
                if (mio !== peticion) return;
                if (!r.success) return toast(r.error || 'No se pudo cargar');
                datos = r.data;
                chips(r.contadores);
                pintar(datos);
            }).fail(xhr => {
                if (mio === peticion) toast(errorDe(xhr, 'Error al cargar los reclamos'));
            });
        }

        $('#rcChips').on('click', '.rc-chip', function() {
            estado = $(this).data('e');
            cargar();
        });
        $('#rcQ').on('input', () => {
            clearTimeout(tBuscar);
            tBuscar = setTimeout(cargar, 300);
        });
        $('#rcLista').on('click', '[data-atender]', function() {
            actual = parseInt($(this).data('atender'), 10);
            const r = datos.find(x => x.IdReclamo === actual);
            if (!r) return;
            $('#rcTitulo').text('Atender reclamo de ' + r.Cliente);
            $('#rcEstado').val(r.Estado === 'NUEVO' ? 'EN_PROCESO' : r.Estado);
            $('#rcNota').val(r.Nota || '');
            M.FormSelect.init(document.querySelectorAll('#rcWrap select, #rcModal select'));
            M.updateTextFields();
            modal.open();
        });
        $('#rcGuardar').on('click', function() {
            const b = $(this).prop('disabled', true);
            $.post(API, {
                action: 'atender',
                id: actual,
                estado: $('#rcEstado').val(),
                nota: $('#rcNota').val()
            }).done(r => {
                if (!r.success) return toast(r.error || 'No se pudo guardar');
                modal.close();
                toast(r.msg);
                cargar();
            }).fail(xhr => toast(errorDe(xhr, 'Error al guardar'))).always(() => b.prop('disabled', false));
        });

        M.FormSelect.init(document.querySelectorAll('#rcModal select'));
        cargar();
    };
</script>