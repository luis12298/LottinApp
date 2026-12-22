/**
 * TicketPrinter
 * 
 * Uso mínimo:
 *   const printer = new TicketPrinter(empresa, data);
 *   printer.imprimir();
 * 
 * @param {Object} empresa  - Objeto con al menos { Nombre }
 * @param {Object} data     - Objeto con { encabezado, detalle } tal como lo devuelve el servidor
 */
class TicketPrinter {
    constructor(empresa, data) {
        this.empresa = empresa;
        this.data = data;          // { encabezado, detalle }
    }

    // ─── API pública ──────────────────────────────────────────────────────────

    /** Construye el HTML y lanza la impresión. */
    imprimir() {
        const html = this._construirHTML(this.empresa, this.data.encabezado, this.data.detalle);
        this._enviarAImpresora(html);
    }

    // ─── Helpers estáticos (fetching independiente de la clase) ───────────────

    /**
     * Obtiene el data desde el servidor.
     * Úsalo FUERA de la clase para separar la capa de datos de la de impresión.
     * 
     * @param {string} url  - URL completa, ej: '../../controllers/CompraController.php?action=ticket&id=5'
     * @returns {Promise<Object>}  Retorna directamente `json.data` ({ encabezado, detalle })
     */
    static async fetchData(url) {
        const res = await $.get(url);
        const json = typeof res === 'string' ? JSON.parse(res) : res;

        if (!json.success) {
            throw new Error(json.error || 'Respuesta inesperada del servidor.');
        }

        return json.data;   // { encabezado, detalle }
    }

    // ─── Internos ─────────────────────────────────────────────────────────────

    _construirHTML(empresa, enc, det) {
        const items = det.map(item => `
        <div class="t-row">
            <span class="t-cant t-bold">x${item.Cantidad}</span>
            <span class="t-desc">${item.Producto}</span>
            <span class="t-precio">L. ${parseFloat(item.PrecioCompra).toFixed(2)}</span>
            <span class="t-isv">L. ${parseFloat(item.Impuesto).toFixed(2)}</span>
            <span class="t-check">☐</span>
        </div>
    `).join('');

        return `
        <div class="t-center">
            <div class="t-logo">★ COMPRA ★</div>
            <div class="t-sub">${empresa.Nombre}</div>
        </div>
        <hr class="t-hr">
        <div class="t-row"><span>Compra #:</span><span class="t-bold">${enc.IdCompra}</span></div>
        <div class="t-row"><span>Proveedor:</span><span class="t-bold">${enc.Proveedor}</span></div>
        <div class="t-row"><span>Usuario:</span><span>${enc.Usuario}</span></div>
        <div class="t-row"><span>Fecha:</span><span>${enc.Fecha}</span></div>
        <hr class="t-hr">
        <div class="t-row t-bold">
            <span class="t-cant">CANT</span>
            <span class="t-desc">PRODUCTO</span>
            <span class="t-precio">PRECIO C.</span>
            <span class="t-isv">ISV</span>
            <span class="t-check">✓</span>
        </div>
        <hr class="t-hr">
        ${items}
        <hr class="t-hr">
        <div class="t-row t-bold">
            <span>TOTAL:</span>
            <span>L. ${parseFloat(enc.Total).toFixed(2)}</span>
        </div>
        <hr class="t-hr">
        <div class="t-center t-sub" style="margin-top:6px">— Firma / Recibido —</div>
    `;
    }

    get _estilosCSS() {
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
            .t-isv   { min-width: 38px; text-align: right; padding-left: 4px; }
.t-check { min-width: 16px; text-align: center; padding-left: 4px; font-size: 16px; }
            @media print {
                @page { margin: 0; size: 80mm auto; }
                body  { width: 80mm; }
            }
        `;
    }

    _enviarAImpresora(contenido) {
        const iframe = document.createElement('iframe');
        iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:80mm;height:1px;border:none;';
        document.body.appendChild(iframe);

        const doc = iframe.contentDocument || iframe.contentWindow.document;
        doc.open();
        doc.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>${this._estilosCSS}</style>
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
                    if (document.body.contains(iframe)) document.body.removeChild(iframe);
                }, 2000);
            }, 300);
        };

        const estadoEl = document.getElementById('estado');
        if (estadoEl) {
            estadoEl.innerHTML = '<p style="color:#fff;font-family:Arial">✓ Enviando a impresora...</p>';
        }
    }
}


/* ═══════════════════════════════════════════════════════════════════
   EJEMPLOS DE USO
   ═══════════════════════════════════════════════════════════════════

   1) Caso más común: traer datos del servidor e imprimir
   ──────────────────────────────────────────────────────
   async function imprimirOrden(id, empresa) {
       try {
           const data = await TicketPrinter.fetchData(id);
           new TicketPrinter(empresa, data).imprimir();
       } catch (error) {
           Swal.fire('Error', error.message, 'error');
       }
   }

   2) Ya tienes el data (p.ej. de otro fetch tuyo): solo 2 parámetros
   ──────────────────────────────────────────────────────────────────
   new TicketPrinter(empresa, data).imprimir();

═══════════════════════════════════════════════════════════════════ */

/* ═══════════════════════════════════════════════════════════════════
   EJEMPLOS DE USO (URL como parámetro — reutilizable para cualquier controlador)
   ═══════════════════════════════════════════════════════════════════

   1) Ticket de compra
   ───────────────────
   const url  = `../../controllers/CompraController.php?action=ticket&id=${idCompra}`;
   const data = await TicketPrinter.fetchData(url);
   new TicketPrinter(empresa, data).imprimir();

   2) Comanda de orden
   ───────────────────
   const url  = `../../controllers/OrdenController.php?action=comanda&id=${idOrden}`;
   const data = await TicketPrinter.fetchData(url);
   new TicketPrinter(empresa, data).imprimir();

   3) Ya tienes el data (de otro fetch tuyo): sin fetchData
   ─────────────────────────────────────────────────────────
   new TicketPrinter(empresa, data).imprimir();

═══════════════════════════════════════════════════════════════════ */