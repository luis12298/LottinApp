/**
 * TicketCierreCaja
 *
 * Imprime un ticket de cierre de caja con los resúmenes de:
 * Total ventas, Total vendido, Efectivo, Tarjeta,
 * Transferencias, Compras, Entradas, Salidas.
 *
 * Uso mínimo:
 *   const printer = new TicketCierreCaja(empresa, data);
 *   printer.imprimir();
 *
 * @param {Object} empresa  - Objeto con al menos { Nombre }
 * @param {Object} data     - Objeto con { encabezado, resumen }
 *
 * Estructura esperada de data:
 * {
 *   encabezado: {
 *     Usuario: "Juan",
 *     Fecha:   "18/05/2026 10:30",
 *     IdCierre: 12          // opcional
 *   },
 *   resumen: {
 *     TotalVentas:      1,
 *     TotalVendido:     200.00,
 *     Efectivo:         200.00,
 *     Tarjeta:          0.00,
 *     Transferencias:   0.00,
 *     Compras:          80.00,
 *     Entradas:         0.00,
 *     Salidas:          100.00
 *   }
 * }
 */
class TicketCierreCaja {
    constructor(empresa, idCaja, data) {
        this.empresa = empresa;
        this.idCaja = idCaja;
        this.data = data;
    }

    // ─── API pública ──────────────────────────────────────────────────────────

    /** Construye el HTML y lanza la impresión. */
    imprimir() {
        const html = this._construirHTML(
            this.empresa,
            this.data.encabezado,
            this.data.resumen
        );
        this._enviarAImpresora(html);
    }

    // ─── Helpers estáticos ────────────────────────────────────────────────────

    /**
     * Obtiene el data desde el servidor.
     * @param {string} url  - URL completa del endpoint de cierre de caja
     * @returns {Promise<Object>}  Retorna directamente `json.data` ({ encabezado, resumen })
     */
    static async fetchData(url) {
        const res = await $.get(url);
        const json = typeof res === 'string' ? JSON.parse(res) : res;

        if (!json.success) {
            throw new Error(json.error || 'Respuesta inesperada del servidor.');
        }

        return json.data; // { encabezado, resumen }
    }

    // ─── Internos ─────────────────────────────────────────────────────────────

    _fmt(valor) {
        return `L. ${parseFloat(valor || 0).toFixed(2)}`;
    }

    _construirHTML(empresa, enc, res) {

        enc = enc || {};
        res = res || {};

        const idCajaHTML = enc.IdCaja
            ? `<div class="t-row"><span>Caja #:</span><span class="t-bold">${enc.IdCaja}</span></div>`
            : '';
        const montoApertura = parseFloat(res.montoApertura || 0);
        const totalVentas = parseInt(res.contarVentasPorCaja || 0);
        const totalVendido = parseFloat(res.totalVendidoPorCaja || 0);
        const efectivo = parseFloat(res.totalEfectivoPorCaja || 0);
        const tarjeta = parseFloat(res.totalTarjetaPorCaja || 0);
        const transferencia = parseFloat(res.totalTransferenciaPorCaja || 0);
        const compras = parseFloat(res.totalComprasPorCaja || 0);
        const gastos = parseFloat(res.totalGastosPorCaja || 0);
        const ingresos = parseFloat(res.totalIngresosPorCaja || 0);

        return `
        <div class="t-center">
            <div class="t-logo">★ CIERRE DE CAJA ★</div>
            <div class="t-sub">${empresa.Nombre}</div>
        </div>

        <hr class="t-hr">

        ${idCajaHTML}

        <div class="t-row"><span>Usuario:</span><span class="t-bold">${enc.Usuario || ''}</span></div>
        <div class="t-row"><span>Fecha:</span><span>${enc.Fecha || ''}</span></div>
        <hr class="t-hr">
        <div class="t-section-title">MONTO DE APERTURA</div>
        <hr class="t-hr">
        <div class="t-row">
            <span>Monto de apertura:</span>
            <span class="t-bold t-blue">${this._fmt(montoApertura)}</span>
        </div>
        <hr class="t-hr">
        <div class="t-section-title">VENTAS</div>
        <hr class="t-hr">

        <div class="t-row">
            <span>Total ventas:</span>
            <span class="t-bold">${totalVentas}</span>
        </div>

        <div class="t-row">
            <span>Total vendido:</span>
            <span class="t-bold t-green">${this._fmt(totalVendido)}</span>
        </div>

        <hr class="t-hr">
        <div class="t-section-title">FORMAS DE PAGO</div>
        <hr class="t-hr">

        <div class="t-row">
            <span>Efectivo:</span>
            <span class="t-bold t-blue">${this._fmt(efectivo)}</span>
        </div>

        <div class="t-row">
            <span>Tarjeta:</span>
            <span class="t-bold t-yellow">${this._fmt(tarjeta)}</span>
        </div>

        <div class="t-row">
            <span>Transferencias:</span>
            <span class="t-bold t-yellow">${this._fmt(transferencia)}</span>
        </div>

        <hr class="t-hr">
        <div class="t-section-title">MOVIMIENTOS</div>
        <hr class="t-hr">

        <div class="t-row">
            <span>Compras:</span>
            <span class="t-bold t-yellow">${this._fmt(compras)}</span>
        </div>

        <div class="t-row">
            <span>Gastos:</span>
            <span class="t-bold t-red">${this._fmt(gastos)}</span>
        </div>

        <div class="t-row">
            <span>Ingresos:</span>
            <span class="t-bold t-blue">${this._fmt(ingresos)}</span>
        </div>

        <hr class="t-hr">

        <div class="t-row t-bold t-total">
            <span>SALDO FINAL:</span>
            <span>${this._fmt(totalVendido - compras - gastos + ingresos)}</span>
        </div>

        <hr class="t-hr">

        <div class="t-center t-sub">— Firma / Responsable —</div>
        <div class="t-cuadrado"></div>
        <div class="t-center t-sub">Nombre: ________________________</div>
    `;
    }

    get _estilosCSS() {
        return `
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Courier New', monospace;
                font-size: 10.5px;
                line-height: 1.6;
                color: #000;
                width: 80mm;
                padding: 6mm 7mm;
            }
            .t-center        { text-align: center; }
            .t-bold          { font-weight: bold; }
            .t-hr            { border: none; border-top: 1px dashed #333; margin: 5px 0; }
            .t-row           { display: flex; justify-content: space-between; margin: 2px 0; }
            .t-logo          { font-size: 14px; font-weight: 900; letter-spacing: 2px; }
            .t-sub           { font-size: 9px; color: #444; }
            .t-section-title { font-size: 9px; font-weight: bold; text-align: center;
                               letter-spacing: 1.5px; text-transform: uppercase;
                               color: #333; margin: 2px 0; }
            .t-total         { font-size: 12px; margin: 3px 0; }
            .t-green         { /* negro en impresión térmica */ }
            .t-blue          { /* negro en impresión térmica */ }
            .t-yellow        { /* negro en impresión térmica */ }
            .t-red           { /* negro en impresión térmica */ }
            .t-cuadrado      { width: 100%; height: 50px; border: 1px solid #333; margin: 6px 0; }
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

