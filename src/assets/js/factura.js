class TicketPrinter {
    constructor(empresas) {
        this.empresas = empresas;
    }

    // Carga la factura desde el servidor
    async cargarFactura(id, empresaId = 2) {
        try {
            const [resEnc, resDet] = await Promise.all([
                $.get(`../../controllers/FacturaController.php?action=encabezado&id=${id}`),
                $.get(`../../controllers/FacturaController.php?action=detalle&id=${id}`)
            ]);

            const enc = typeof resEnc === 'string' ? JSON.parse(resEnc) : resEnc;
            const det = typeof resDet === 'string' ? JSON.parse(resDet) : resDet;

            if (!enc.success || !det.success) {
                throw new Error(enc.error || det.error || 'Respuesta inesperada.');
            }

            const empresa = this.empresas.find(e => e.id === empresaId) || this.empresas[0];
            const encabezado = enc.data[0];
            const detalle = Array.isArray(det.data) ? det.data : [];

            const html = this.construirHTML(empresa, encabezado, detalle);
            this.imprimir(html);

        } catch (error) {
            Swal.fire('Error', error.message || 'No se pudo conectar con el servidor.', 'error');
        }
    }

    // Construye el HTML del ticket
    // Construye el HTML del ticket
    construirHTML(empresa, enc, det) {
        console.log(det);
        let isv = 0;

        const items = det.map(item => {
            const precio = parseFloat(item.PrecioUnitario || 0);
            const cant = parseFloat(item.Cantidad || 0);
            const impuesto = parseFloat(item.impuesto || 0);

            const subtotalLinea = precio;
            const impuestoLinea = impuesto * cant;
            const totalLinea = subtotalLinea + impuestoLinea;
            isv += impuestoLinea;

            return `
            <div class="t-row">
                <span class="t-desc">${item.Producto}</span>
                <span class="t-cant">x${cant}</span>
                <span class="t-precio">L. ${totalLinea.toFixed(2)}</span>
            </div>
        `;
        }).join('');

        const subtotal = parseFloat(enc.subtotal || 0);
        const total = parseFloat(enc.Total || 0);
        const cambio = parseFloat(enc.Cambio || 0);

        return `
        <div class="t-center">
            <div class="t-logo">${empresa.Nombre}</div>
            <div class="t-sub">${empresa.Dirrecion}</div>
            <div class="t-sub">Tel: ${empresa.Telefono} &nbsp;|&nbsp; RTN: ${empresa.RTN}</div>
        </div>

        <hr class="t-hr">

        <div class="t-row"><span>Orden #:</span><span class="t-bold">${enc.IdOrden}</span></div>
        <div class="t-row"><span>Fecha:</span><span>${enc.Fecha}</span></div>
        <div class="t-row"><span>Cajero:</span><span>${enc.Usuario || '---'}</span></div>
        <div class="t-row"><span>Cliente:</span><span>${enc.Cliente}</span></div>
         <div class="t-row"><span>Mesa:</span><span>${enc.Mesa}</span></div>
        <hr class="t-hr">

        <div class="t-row t-bold">
            <span class="t-desc">DESCRIPCIÓN</span>
            <span class="t-cant">CANT</span>
            <span class="t-precio">IMPORTE</span>
        </div>

        <hr class="t-hr">

        ${items}

        <hr class="t-hr">

        <div class="t-row">
            <span>Sub-Total:</span>
            <span>L. ${subtotal.toFixed(2)}</span>
        </div>

        <div class="t-row">
            <span>ISV:</span>
            <span>L. ${isv.toFixed(2)}</span>
        </div>

        <hr class="t-hr">

        <div class="t-row t-total">
            <span>TOTAL A PAGAR:</span>
            <span>L. ${total.toFixed(2)}</span>
        </div>

        <hr class="t-hr">

        <div class="t-row">
            <span>Pago:</span>
            <span>${enc.MetodoPago}</span>
        </div>

        <div class="t-row">
            <span>Cambio:</span>
            <span>L. ${cambio.toFixed(2)}</span>
        </div>

        <hr class="t-hr" style="margin-top:8px">

        <div class="t-center t-sub" style="margin-top:6px">
            ¡Gracias por su compra!
        </div>
    `;
    }

    // Estilos CSS del ticket
    get estilosCSS() {
        return `
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Courier New', monospace;
                font-size: 10.5px;
                line-height: 1.5;
                color: #000;
                width: 80mm;
                padding: 6mm 7mm;
            }
            .t-center { text-align: center; }
            .t-bold   { font-weight: bold; }
            .t-hr     { border: none; border-top: 1px dashed #333; margin: 5px 0; }
            .t-row    { display: flex; justify-content: space-between; margin: 1.5px 0; }
            .t-desc   { flex: 1; padding-right: 4px; word-break: break-word; }
            .t-cant   { min-width: 28px; text-align: center; }
            .t-precio { min-width: 60px; text-align: right; }
            .t-logo   { font-size: 15px; font-weight: 900; letter-spacing: 2px; }
            .t-sub    { font-size: 9px; color: #444; }
            .t-total  { font-size: 12.5px; font-weight: bold; }
            @media print {
                @page { margin: 0; size: 80mm auto; }
                body  { width: 80mm; }
            }
        `;
    }

    // Inyecta el ticket en un iframe y lanza la impresión
    imprimir(contenido) {
        const iframe = document.createElement('iframe');
        iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:80mm;height:1px;border:none;';
        document.body.appendChild(iframe);

        const doc = iframe.contentDocument || iframe.contentWindow.document;
        doc.open();
        doc.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>${this.estilosCSS}</style>
</head>
<body>${contenido}</body>
</html>`);
        doc.close();

        iframe.onload = () => {
            setTimeout(() => {
                iframe.contentWindow.focus();
                iframe.contentWindow.addEventListener('afterprint', () => {
                    window.close();
                });
                iframe.contentWindow.print();
                setTimeout(() => document.body.removeChild(iframe), 2000);
            }, 300);
        };

        document.getElementById('estado').innerHTML =
            '<p style="color:#fff;font-family:Arial">✓ Enviando a impresora...</p>';
    }
}