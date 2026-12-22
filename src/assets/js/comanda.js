class TicketPrinter {
    constructor(empresas) {
        this.empresas = empresas;
    }

    async cargarFactura(id, empresaId = 2) {
        try {
            const res = await $.get(`../../controllers/OrdenController.php?action=comanda&id=${id}`);
            const json = typeof res === 'string' ? JSON.parse(res) : res;
            console.log(json); // ← agrega esto y dime qué sale

            if (!json.success) {
                throw new Error(json.error || 'Respuesta inesperada.');
            }

            const empresa = this.empresas.find(e => e.id === empresaId) || this.empresas[0];
            const encabezado = json.data.encabezado;
            const detalle = json.data.detalle;

            const html = this.construirHTML(empresa, encabezado, detalle);
            this.imprimir(html);

        } catch (error) {
            Swal.fire('Error', error.message || 'No se pudo conectar con el servidor.', 'error');
            console.error('Error al cargar comanda:', error);
        }
    }

    construirHTML(empresa, enc, det) {
        const items = det.map(item => `
            <div class="t-row">
                <span class="t-cant t-bold">x${item.Cantidad}</span>
                <span class="t-desc">${item.Producto}</span>
                <span class="t-precio">L. ${parseFloat(item.PrecioUnitario).toFixed(2)}</span>
            </div>
            ${item.Comentario ? `<div class="t-comentario">※ ${item.Comentario}</div>` : ''}
        `).join('');

        return `
            <div class="t-center">
                <div class="t-logo">★ COMANDA ★</div>
                <div class="t-sub">${empresa.Nombre}</div>
            </div>
            <hr class="t-hr">
            <div class="t-row"><span>Orden #:</span><span class="t-bold">${enc.IdOrden}</span></div>
            <div class="t-row"><span>Mesa:</span><span class="t-bold">${enc.Mesa}</span></div>
            <div class="t-row"><span>Cliente:</span><span>${enc.Cliente}</span></div>
            <div class="t-row"><span>Fecha:</span><span>${enc.Fecha}</span></div>
            ${enc.notaGeneral ? `<div class="t-row"><span>Nota:</span><span>${enc.notaGeneral}</span></div>` : ''}
            <hr class="t-hr">
            <div class="t-row t-bold">
                <span class="t-cant">CANT</span>
                <span class="t-desc">PRODUCTO</span>
                <span class="t-precio">PRECIO</span>
            </div>
            <hr class="t-hr">
            ${items}
            <hr class="t-hr">
            <div class="t-cuadrado"></div>
            <div class="t-center t-sub" style="margin-top:6px">— Cocina —</div>
        `;
    }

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
            .t-center     { text-align: center; }
            .t-bold       { font-weight: bold; }
            .t-hr         { border: none; border-top: 1px dashed #333; margin: 5px 0; }
            .t-row        { display: flex; justify-content: space-between; margin: 1.5px 0; }
            .t-desc       { flex: 1; padding-left: 8px; word-break: break-word; }
            .t-cant       { min-width: 28px; text-align: left; }
            .t-logo       { font-size: 15px; font-weight: 900; letter-spacing: 2px; }
            .t-sub        { font-size: 9px; color: #444; }
            .t-comentario { font-size: 9px; color: #555; padding-left: 36px; font-style: italic; margin-bottom: 3px; }
            .t-cuadrado   { width: 100%; height: 150px; border: 1px solid #333; margin: 5px 0; }
            @media print {
                @page { margin: 0; size: 80mm auto; }
                body  { width: 80mm; }
            }
        `;
    }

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
                setTimeout(() => {
                    if (document.body.contains(iframe)) {
                        document.body.removeChild(iframe);
                    }
                }, 2000);
            }, 300);
        };

        document.getElementById('estado').innerHTML =
            '<p style="color:#fff;font-family:Arial">✓ Enviando a impresora...</p>';
    }
}