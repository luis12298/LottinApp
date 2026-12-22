<?php
require_once __DIR__ . '/../models/PagoModel.php';
require_once __DIR__ . '/../models/ConfiguracionModel.php';

date_default_timezone_set('America/Tegucigalpa');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
function l($n): string
{
    return 'L ' . number_format((float) $n, 2, '.', ',');
}
function fecha($s): string
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string) $s;
}
function fallo(string $msg, int $codigo): void
{
    http_response_code($codigo);
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Recibo</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}

$roles = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), $roles, true)) {
    fallo('No tiene permiso para ver recibos.', 403);
}
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    fallo('Recibo no indicado.', 422);
}
try {
    $d = PagoModel::recibo($id, (int) $_SESSION['IdEmpresa']);
} catch (InvalidArgumentException $e) {
    fallo($e->getMessage(), 404);
} catch (Throwable $e) {
    fallo('No se pudo cargar el recibo.', 500);
}
$r = $d['recibo'];
$det = $d['detalle'];
$vista = isset($_GET['vista']);
$imprimir = isset($_GET['imprimir']);
$embed = isset($_GET['embed']);
$anulado = $r['Estado'] === 'ANULADO';
$mensaje = 'Buenas, adjunto enviamos su recibo ' . $r['Numero'] . ' por ' . l($r['Monto']) . ' del contrato ' . $r['NoContrato'] . '. Gracias.';
$mensaje = ConfiguracionModel::mensaje((int) $_SESSION['IdEmpresa'], 'RECIBO_COMPARTIR', ['{numero}' => $r['Numero'], '{monto}' => l($r['Monto']), '{contrato}' => $r['NoContrato']], $mensaje);
$conceptos = ['PRIMA' => 'Prima', 'CAPITAL' => 'Capital', 'INTERES' => 'Interés', 'MORA' => 'Mora', 'ABONO_EXTRA' => 'Abono a capital'];
$metodos = ['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia', 'CHEQUE' => 'Cheque', 'DEPOSITO' => 'Depósito', 'TARJETA' => 'Tarjeta', 'OTRO' => 'Otro'];
$logo = (string) ($r['EmpLogo'] ?? '');
if ($logo !== '' && !preg_match('#^(https?:)?//|^/|^data:image/#i', $logo)) {
    $logo = '../' . $logo;
}
$tamPedido = strtolower((string) ($_GET['tam'] ?? ''));
$tamPedido = in_array($tamPedido, ['carta', 'media', 'ticket'], true) ? $tamPedido : '';
$cuotaTxt = function ($x) {
    return $x['TipoCuota'] === 'PRIMA' ? 'Prima' : ($x['NoCuota'] !== null ? 'Cuota ' . (int) $x['NoCuota'] : 'Abono');
};
$inmueble = ($r['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($r['Bloque'] !== null && $r['Bloque'] !== '' ? $r['Bloque'] . '-' : '') . $r['Inmueble'];
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo <?= h($r['Numero']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <style id="paginaImpresion"></style>
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            background: #e8e8e8;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .barra-acciones {
            background: #fff;
            box-shadow: 0 0 16px rgba(0, 0, 0, .15);
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            align-items: center;
            padding: 10px;
        }

        .barra-acciones select {
            width: auto;
        }

        .vista-previa .barra-acciones {
            display: none;
        }

        .lienzo {
            padding: 18px 0;
            overflow-x: auto;
        }

        .barra-acciones {
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .hoja {
            background: #fff;
            color: #000;
            margin: 0 auto;
            box-shadow: 0 0 15px rgba(0, 0, 0, .15);
            position: relative;
            box-sizing: border-box;
        }

        .hoja.carta {
            width: 816px;
            min-height: 1056px;
            padding: 30px 38px;
            font-size: 14px;
        }

        .hoja.media {
            width: 816px;
            min-height: 528px;
            padding: 18px 34px;
            font-size: 12.5px;
        }

        .hoja.media .firmas {
            margin-top: 26px;
        }

        .hoja.carta .firmas {
            margin-top: 70px;
        }

        .encabezado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            border-bottom: 2px solid #c2185b;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .encabezado img {
            max-height: 70px;
            border-radius: 50%;
        }

        .empresa-nombre {
            font-weight: 800;
            color: #c2185b;
            font-size: 1.3em;
        }

        .titulo-doc {
            text-align: right;
        }

        .titulo-doc b {
            color: #c2185b;
            font-size: 1.3em;
            display: block;
        }

        .bloque {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 8px;
        }

        .bloque h6 {
            font-size: 1em;
            font-weight: 700;
            border-bottom: 1px solid #ddd;
            padding-bottom: 3px;
        }

        .tabla-conceptos {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .tabla-conceptos th,
        .tabla-conceptos td {
            border: 1px solid #ddd;
            padding: 6px 8px;
        }

        .tabla-conceptos th {
            background: #f7f7f7;
        }

        .totales {
            text-align: right;
            margin-top: 10px;
        }

        .totales .total {
            font-size: 1.5em;
            font-weight: 800;
        }

        .totales .saldo {
            color: #c62828;
            font-weight: 700;
        }

        .firmas {
            display: flex;
            justify-content: space-around;
            gap: 20px;
        }

        .firmas div {
            border-top: 1px solid #000;
            width: 40%;
            text-align: center;
            padding-top: 4px;
            font-size: .9em;
        }

        .sello {
            position: absolute;
            top: 34%;
            left: 14%;
            font-size: 110px;
            font-weight: 800;
            color: rgba(200, 0, 0, .22);
            transform: rotate(-20deg);
            pointer-events: none;
        }

        .hoja.ticket {
            width: 72mm;
            padding: 3mm 4mm 6mm 4mm;
            font-family: "Courier New", monospace;
            font-size: 12.5px;
            line-height: 1.35;
            box-sizing: content-box;
        }

        .hoja.ticket .sello {
            font-size: 44px;
            top: 38%;
            left: 8%;
        }

        .c {
            text-align: center;
        }

        .fila {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .fila span:last-child,
        .fila b:last-child {
            text-align: right;
        }

        .hoja.ticket hr {
            border: 0;
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .firma-t {
            margin-top: 26px;
            border-top: 1px solid #000;
            text-align: center;
            padding-top: 3px;
        }

        @media print {

            html,
            body {
                background: #fff;
            }

            .barra-acciones {
                display: none !important;
            }

            .lienzo {
                padding: 0;
                overflow: visible;
            }

            .hoja {
                margin: 0;
                box-shadow: none;
                transform: none !important;
            }

            .hoja.carta {
                min-height: 11in;
                width: 8.5in;
            }

            .hoja.media {
                min-height: 5.5in;
                width: 8.5in;
            }

            .oculto {
                display: none !important;
            }
        }

        .oculto {
            display: none;
        }
    </style>
</head>

<body class="<?= $vista ? 'vista-previa' : '' ?>">
    <?php if (!$vista) : ?>
        <div class="barra-acciones">
            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="cerrarRecibo()"><i class="bi bi-x-lg me-1"></i>Cerrar</button>
            <select id="selTam" class="form-select form-select-sm" title="Tamaño del recibo">
                <option value="carta">Carta</option>
                <option value="media">Media carta</option>
                <option value="ticket">Ticket 80 mm</option>
            </select>
            <button class="btn btn-primary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir</button>
            <button class="btn btn-success btn-sm" type="button" onclick="compartirRecibo()"><i class="bi bi-share me-1"></i>Compartir</button>
            <button class="btn btn-info btn-sm text-white" type="button" onclick="copiarRecibo()" id="btnCopiar"><i class="bi bi-clipboard me-1"></i>Copiar</button>
            <button class="btn btn-secondary btn-sm" type="button" onclick="copiarMensaje()" id="btnCopiarMensaje"><i class="bi bi-chat-text me-1"></i>Copiar mensaje</button>
            <button class="btn btn-warning btn-sm" type="button" onclick="zoomRecibo()" id="btnZoom"><i class="bi bi-zoom-in me-1"></i></button>
        </div>
    <?php endif; ?>

    <div class="lienzo">
        <div class="hoja carta oculto" id="docFormal">
            <?php if ($anulado) : ?><div class="sello">ANULADO</div><?php endif; ?>
            <div class="encabezado">
                <div style="display:flex;gap:14px;align-items:center;">
                    <?php if ($logo !== '') : ?><img src="<?= h($logo) ?>" alt="" crossorigin="anonymous"><?php endif; ?>
                    <div>
                        <div class="empresa-nombre"><?= h($r['RazonSocial'] ?: $r['Empresa']) ?></div>
                        <?php if ($r['RTN']) : ?><div>RTN <?= h($r['RTN']) ?></div><?php endif; ?>
                        <?php if ($r['EmpDireccion']) : ?><div><?= h($r['EmpDireccion']) ?></div><?php endif; ?>
                        <div><?= $r['EmpTelefonos'] ? 'Tel: ' . h($r['EmpTelefonos']) : '' ?><?= $r['EmpCorreo'] ? ' · ' . h($r['EmpCorreo']) : '' ?></div>
                    </div>
                </div>
                <div class="titulo-doc">
                    <b>RECIBO DE PAGO</b>
                    <div>N.º <?= h($r['Numero']) ?></div>
                    <div>Fecha: <?= h(fecha($r['FechaPago'])) ?></div>
                    <?php if ($anulado) : ?><div style="color:#c62828;font-weight:700;">ANULADO</div><?php endif; ?>
                </div>
            </div>
            <div class="bloque">
                <div style="flex:1;">
                    <h6>Datos del cliente</h6>
                    <div><strong>Nombre:</strong> <?= h($r['Cliente']) ?></div>
                    <div><strong>Identidad:</strong> <?= h($r['Identificacion']) ?></div>
                </div>
                <div style="flex:1;">
                    <h6>Contrato</h6>
                    <div><strong>Contrato:</strong> <?= h($r['NoContrato']) ?></div>
                    <div><strong>Inmueble:</strong> <?= h($inmueble) ?> · <?= h($r['Proyecto'] . ' / ' . $r['Etapa']) ?></div>
                </div>
            </div>
            <table class="tabla-conceptos">
                <thead>
                    <tr>
                        <th>Concepto</th>
                        <th>Aplicado a</th>
                        <th style="text-align:right;">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($det as $x) : ?>
                        <tr>
                            <td><?= h($conceptos[$x['Concepto']] ?? $x['Concepto']) ?></td>
                            <td><?= h($cuotaTxt($x)) ?></td>
                            <td style="text-align:right;"><?= h(l($x['Monto'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="totales">
                <div class="total">Total pagado: <?= h(l($r['Monto'])) ?></div>
                <div>Forma de pago: <?= h($metodos[$r['MetodoPago']] ?? $r['MetodoPago']) ?><?= $r['Referencia'] ? ' · Ref. ' . h($r['Referencia']) : '' ?><?= $r['TieneVoucher'] ? ' · Voucher archivado' : '' ?></div>
                <div class="saldo">Saldo del contrato: <?= h(l($r['SaldoContrato'])) ?></div>
                <?php if ($r['Observacion']) : ?><div><strong>Observaciones:</strong> <?= h($r['Observacion']) ?></div><?php endif; ?>
                <?php if ($anulado) : ?><div><strong>Anulado el <?= h(fecha($r['FechaAnulacion'])) ?>:</strong> <?= h($r['MotivoAnulacion']) ?></div><?php endif; ?>
            </div>
            <div class="firmas">
                <div>Firma del cliente</div>
                <div>Firma y sello autorizado<br><small>Recibió: <?= h($r['Usuario']) ?></small></div>
            </div>
        </div>

        <div class="hoja ticket oculto" id="docTicket">
            <?php if ($anulado) : ?><div class="sello">ANULADO</div><?php endif; ?>
            <div class="c">
                <b><?= h($r['RazonSocial'] ?: $r['Empresa']) ?></b><br>
                <?php if ($r['RTN']) : ?>RTN <?= h($r['RTN']) ?><br><?php endif; ?>
            <?php if ($r['EmpDireccion']) : ?><?= h($r['EmpDireccion']) ?><br><?php endif; ?>
        <?php if ($r['EmpTelefonos']) : ?>Tel. <?= h($r['EmpTelefonos']) ?><br><?php endif; ?>
    <b>RECIBO DE PAGO N.º <?= h($r['Numero']) ?></b>
    <?php if ($anulado) : ?><br><b>*** ANULADO ***</b><?php endif; ?>
            </div>
            <hr>
            <div class="fila"><span>Fecha de pago</span><span><?= h(fecha($r['FechaPago'])) ?></span></div>
            <div class="fila"><span>Emitido</span><span><?= h(fecha($r['FechaEmision']) . ' ' . substr((string) $r['FechaEmision'], 11, 5)) ?></span></div>
            <div class="fila"><span>Cliente</span><span><?= h($r['Cliente']) ?></span></div>
            <div class="fila"><span>Identidad</span><span><?= h($r['Identificacion']) ?></span></div>
            <div class="fila"><span>Contrato</span><span><?= h($r['NoContrato']) ?></span></div>
            <div class="fila"><span>Inmueble</span><span><?= h($inmueble) ?></span></div>
            <div class="fila"><span>Proyecto</span><span><?= h($r['Proyecto'] . ' / ' . $r['Etapa']) ?></span></div>
            <hr>
            <div class="fila"><span>Método</span><span><?= h($metodos[$r['MetodoPago']] ?? $r['MetodoPago']) ?></span></div>
            <?php if ($r['Referencia']) : ?><div class="fila"><span>Referencia</span><span><?= h($r['Referencia']) ?></span></div><?php endif; ?>
            <?php if ($r['TieneVoucher']) : ?><div class="fila"><span>Voucher</span><span>Archivado</span></div><?php endif; ?>
            <hr>
            <?php foreach ($det as $x) : ?>
                <div class="fila"><span><?= h($cuotaTxt($x)) ?> · <?= h($conceptos[$x['Concepto']] ?? $x['Concepto']) ?></span><span><?= h(l($x['Monto'])) ?></span></div>
            <?php endforeach; ?>
            <hr>
            <div class="fila"><b>TOTAL PAGADO</b><b><?= h(l($r['Monto'])) ?></b></div>
            <div class="fila"><span>Saldo del contrato</span><span><?= h(l($r['SaldoContrato'])) ?></span></div>
            <?php if ($r['Observacion']) : ?>
                <hr>
                <div>Obs.: <?= h($r['Observacion']) ?></div><?php endif; ?>
            <?php if ($anulado) : ?>
                <hr>
                <div>Anulado el <?= h(fecha($r['FechaAnulacion'])) ?>: <?= h($r['MotivoAnulacion']) ?></div><?php endif; ?>
            <hr>
            <div class="fila"><span>Recibió</span><span><?= h($r['Usuario']) ?></span></div>
            <div class="firma-t">Firma del cliente</div>
        </div>
    </div>

    <script>
        const MENSAJE = <?= json_encode($mensaje, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const NUMERO = <?= json_encode(preg_replace('/[^A-Za-z0-9-]/', '', (string) $r['Numero'])) ?>;
        const VISTA = <?= $vista ? 'true' : 'false' ?>;
        const EMBED = <?= $embed ? 'true' : 'false' ?>;
        const IMPRIMIR = <?= $imprimir ? 'true' : 'false' ?>;
        const PAGINAS = {
            carta: '@page { size: 8.5in 11in; margin: 0; }',
            media: '@page { size: 8.5in 5.5in; margin: 0; }',
            ticket: '@page { size: 80mm auto; margin: 0; }'
        };
        const niveles = [1, 0.8, 0.75, 0.5];
        let zoomNivel = 1;
        let tam = <?= json_encode($tamPedido) ?>;

        function cerrarRecibo() {
            if (EMBED && window.parent !== window) window.parent.postMessage({
                tipo: 'cerrar-recibo'
            }, window.location.origin);
            else window.close();
        }

        function guardado() {
            try {
                return localStorage.getItem('recibo_tam');
            } catch (e) {
                return null;
            }
        }

        function docActivo() {
            return document.getElementById(tam === 'ticket' ? 'docTicket' : 'docFormal');
        }

        function aplicarTam(t) {
            if (!PAGINAS[t]) t = 'carta';
            tam = t;
            const f = document.getElementById('docFormal');
            const k = document.getElementById('docTicket');
            f.classList.toggle('oculto', t === 'ticket');
            k.classList.toggle('oculto', t !== 'ticket');
            f.classList.remove('carta', 'media');
            if (t !== 'ticket') f.classList.add(t);
            document.getElementById('paginaImpresion').textContent = PAGINAS[t];
            const sel = document.getElementById('selTam');
            if (sel) sel.value = t;
            try {
                localStorage.setItem('recibo_tam', t);
            } catch (e) {}
            zoomNivel = 1;
            quitarZoom();
        }

        function quitarZoom() {
            ['docFormal', 'docTicket'].forEach(id => {
                const e = document.getElementById(id);
                e.style.transform = '';
                e.style.marginBottom = '';
            });
            const b = document.getElementById('btnZoom');
            if (b) b.innerHTML = '<i class="bi bi-zoom-in me-1"></i>';
        }

        function zoomRecibo() {
            const e = docActivo();
            zoomNivel = niveles[(niveles.indexOf(zoomNivel) + 1) % niveles.length];
            e.style.transform = `scale(${zoomNivel})`;
            e.style.transformOrigin = 'top center';
            e.style.transition = 'transform 0.2s ease';
            e.style.marginBottom = zoomNivel < 1 ? `-${(1 - zoomNivel) * e.offsetHeight}px` : '';
            document.getElementById('btnZoom').innerHTML = `<i class="bi bi-zoom-in me-1"></i>${Math.round(zoomNivel * 100)}%`;
        }

        async function generarCanvas() {
            if (typeof html2canvas === 'undefined') throw new Error('No se pudo cargar la librería para generar la imagen (revise la conexión a internet).');
            const e = docActivo();
            const t = e.style.transform;
            const m = e.style.marginBottom;
            e.style.transform = 'none';
            e.style.marginBottom = '';
            await new Promise(r => requestAnimationFrame(r));
            try {
                return await html2canvas(e, {
                    scale: 2,
                    useCORS: true,
                    backgroundColor: '#ffffff'
                });
            } finally {
                e.style.transform = t;
                e.style.marginBottom = m;
            }
        }

        async function compartirRecibo() {
            try {
                const canvas = await generarCanvas();
                const blob = await new Promise(r => canvas.toBlob(r, 'image/png'));
                const file = new File([blob], 'recibo-' + NUMERO + '.png', {
                    type: 'image/png'
                });
                if (navigator.canShare && navigator.canShare({
                        files: [file]
                    })) {
                    try {
                        await navigator.share({
                            title: 'Recibo de pago',
                            text: MENSAJE,
                            files: [file]
                        });
                    } catch (e) {}
                } else {
                    const a = document.createElement('a');
                    a.href = canvas.toDataURL('image/png');
                    a.download = 'recibo-' + NUMERO + '.png';
                    a.click();
                }
            } catch (e) {
                alert(e.message || 'No se pudo generar la imagen del recibo.');
            }
        }

        async function copiarRecibo() {
            const btn = document.getElementById('btnCopiar');
            const original = btn.innerHTML;
            try {
                if (!navigator.clipboard || !window.ClipboardItem) {
                    alert('Su navegador no permite copiar imágenes al portapapeles. Use el botón Compartir.');
                    return;
                }
                const canvas = await generarCanvas();
                const blob = await new Promise(r => canvas.toBlob(r, 'image/png'));
                try {
                    await navigator.clipboard.write([new ClipboardItem({
                        'image/png': blob,
                        'text/plain': new Blob([MENSAJE], {
                            type: 'text/plain'
                        })
                    })]);
                } catch (err) {
                    await navigator.clipboard.write([new ClipboardItem({
                        'image/png': blob
                    })]);
                }
                btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>¡Copiado!';
                setTimeout(() => {
                    btn.innerHTML = original;
                }, 1800);
            } catch (e) {
                alert(e.message || 'No se pudo copiar la imagen. Intente con Compartir.');
                btn.innerHTML = original;
            }
        }

        async function copiarMensaje() {
            const btn = document.getElementById('btnCopiarMensaje');
            const original = btn.innerHTML;
            try {
                await navigator.clipboard.writeText(MENSAJE);
                btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>¡Copiado!';
                setTimeout(() => {
                    btn.innerHTML = original;
                }, 1800);
            } catch (e) {
                alert('No se pudo copiar el mensaje.');
            }
        }

        const sel = document.getElementById('selTam');
        if (sel) sel.addEventListener('change', () => aplicarTam(sel.value));
        aplicarTam(tam || guardado() || ((VISTA || EMBED) ? 'ticket' : 'carta'));

        if (IMPRIMIR) {
            window.addEventListener('load', () => {
                window.focus();
                window.print();
            });
            window.addEventListener('afterprint', () => window.close());
        } else if (!VISTA && !EMBED) {
            let cuenta = 45;
            const cierre = setInterval(() => {
                document.title = `La ventana se cerrará en ${cuenta} segundos...`;
                if (--cuenta < 0) {
                    clearInterval(cierre);
                    window.close();
                }
            }, 1000);
        }
    </script>
</body>

</html>