<?php
require_once __DIR__ . '/../models/EstadoCuentaModel.php';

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
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Estado de cuenta</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}

$roles = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), $roles, true)) {
    fallo('No tiene permiso para ver estados de cuenta.', 403);
}
$idCliente = (int) ($_GET['cliente'] ?? 0);
if ($idCliente <= 0) {
    fallo('Cliente no indicado.', 422);
}
try {
    $d = EstadoCuentaModel::detalle((int) $_SESSION['IdEmpresa'], $idCliente, (int) ($_GET['contrato'] ?? 0));
} catch (InvalidArgumentException $e) {
    fallo($e->getMessage(), 404);
} catch (Throwable $e) {
    fallo('No se pudo cargar el estado de cuenta.', 500);
}
$cli = $d['cliente'];
$emp = $d['empresa'];
$tot = $d['totales'];
$cts = $d['contratos'];
$imprimir = isset($_GET['imprimir']);
$embed = isset($_GET['embed']);
$vista = isset($_GET['vista']);
$tamPedido = strtolower((string) ($_GET['tam'] ?? ''));
$tamPedido = in_array($tamPedido, ['carta', 'resumen'], true) ? $tamPedido : '';
$logo = (string) ($emp['Logo'] ?? '');
if ($logo !== '' && !preg_match('#^(https?:)?//|^/|^data:image/#i', $logo)) {
    $logo = '../' . $logo;
}
$metodos = ['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia', 'CHEQUE' => 'Cheque', 'DEPOSITO' => 'Depósito', 'TARJETA' => 'Tarjeta', 'OTRO' => 'Otro'];
$estadoCuota = ['PENDIENTE' => 'Pendiente', 'PARCIAL' => 'Parcial', 'PAGADA' => 'Pagada', 'ANULADA' => 'Anulada'];
$cuotaTxt = function ($q) {
    return $q['TipoCuota'] === 'PRIMA' ? 'Prima' : (string) (int) $q['NoCuota'];
};
$proxTxt = function ($p) {
    return $p ? ($p['TipoCuota'] === 'PRIMA' ? 'Prima' : 'Cuota ' . $p['NoCuota']) . ' · ' . fecha($p['Fecha']) . ' · ' . l($p['Total']) : '—';
};
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estado de cuenta - <?= h($cli['Cliente']) ?></title>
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
            position: sticky;
            top: 0;
            z-index: 10;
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
            font-size: 13px;
        }

        .hoja.resumen {
            width: 460px;
            padding: 20px 22px;
            font-size: 14px;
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

        h6.sec {
            font-size: 1em;
            font-weight: 700;
            border-bottom: 1px solid #ddd;
            padding-bottom: 3px;
            margin: 12px 0 6px;
        }

        table.t {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        table.t th,
        table.t td {
            border: 1px solid #ddd;
            padding: 4px 7px;
        }

        table.t th {
            background: #f7f7f7;
        }

        .r {
            text-align: right;
        }

        .ctr {
            text-align: center;
        }

        .kpis {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 8px 0;
        }

        .kpis div {
            flex: 1;
            min-width: 120px;
            background: #f5f7f9;
            border-radius: 6px;
            padding: 6px 10px;
        }

        .kpis small {
            display: block;
            color: #78909c;
        }

        .kpis b {
            font-size: 1.1em;
        }

        .kpis .rojo {
            background: #ffebee;
        }

        .kpis .rojo b {
            color: #c62828;
        }

        .kpis .verde {
            background: #e8f5e9;
        }

        .barra-pct {
            background: #eceff1;
            border-radius: 8px;
            height: 10px;
            overflow: hidden;
            margin: 4px 0;
        }

        .barra-pct i {
            display: block;
            height: 100%;
            background: #2e7d32;
        }

        .contrato-r {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        .contrato-r h5 {
            font-size: 1.05em;
            margin: 0 0 4px;
        }

        .vencida td {
            background: #ffebee;
        }

        .pie {
            margin-top: 12px;
            font-size: .85em;
            color: #666;
            text-align: center;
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
                margin: 0 auto;
                box-shadow: none;
                transform: none !important;
            }

            .hoja.carta {
                min-height: 0;
                width: 100%;
            }

            .contrato-r,
            table.t tr {
                page-break-inside: avoid;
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
            <select id="selTam" class="form-select form-select-sm" title="Formato">
                <option value="resumen">Resumen para compartir</option>
                <option value="carta">Carta (detallado)</option>
            </select>
            <button class="btn btn-primary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir</button>
            <button class="btn btn-success btn-sm" type="button" onclick="compartirRecibo()"><i class="bi bi-share me-1"></i>Compartir</button>
            <button class="btn btn-info btn-sm text-white" type="button" onclick="copiarRecibo()" id="btnCopiar"><i class="bi bi-clipboard me-1"></i>Copiar</button>
            <button class="btn btn-secondary btn-sm" type="button" onclick="copiarMensaje()" id="btnCopiarMensaje"><i class="bi bi-chat-text me-1"></i>Copiar mensaje</button>
            <button class="btn btn-warning btn-sm" type="button" onclick="zoomRecibo()" id="btnZoom"><i class="bi bi-zoom-in me-1"></i></button>
        </div>
    <?php endif; ?>

    <div class="lienzo">
        <div class="hoja carta oculto" id="docCarta">
            <div class="encabezado">
                <div style="display:flex;gap:14px;align-items:center;">
                    <?php if ($logo !== '') : ?><img src="<?= h($logo) ?>" alt="" crossorigin="anonymous"><?php endif; ?>
                    <div>
                        <div class="empresa-nombre"><?= h($emp['RazonSocial'] ?? '' ?: ($emp['Nombre'] ?? '')) ?></div>
                        <?php if (!empty($emp['RTN'])) : ?><div>RTN <?= h($emp['RTN']) ?></div><?php endif; ?>
                        <?php if (!empty($emp['Direccion'])) : ?><div><?= h($emp['Direccion']) ?></div><?php endif; ?>
                        <div><?= !empty($emp['Telefonos']) ? 'Tel: ' . h($emp['Telefonos']) : '' ?><?= !empty($emp['Correo']) ? ' · ' . h($emp['Correo']) : '' ?></div>
                    </div>
                </div>
                <div class="titulo-doc"><b>ESTADO DE CUENTA</b>
                    <div>Al <?= h(fecha($d['hoy'])) ?></div>
                </div>
            </div>
            <div><strong>Cliente:</strong> <?= h($cli['Cliente']) ?> · <strong>Identidad:</strong> <?= h($cli['Identificacion']) ?><?= $cli['Telefono'] ? ' · <strong>Tel:</strong> ' . h($cli['Telefono']) : '' ?></div>
            <div class="kpis">
                <div><small>Total contratado</small><b><?= h(l($tot['Precio'])) ?></b></div>
                <div class="verde"><small>Total pagado</small><b><?= h(l($tot['Pagado'])) ?></b></div>
                <div><small>Saldo pendiente</small><b><?= h(l($tot['Saldo'])) ?></b></div>
                <div class="<?= $tot['Vencido'] > 0 ? 'rojo' : 'verde' ?>"><small>Vencido</small><b><?= $tot['Vencido'] > 0 ? h(l($tot['Vencido'])) : 'Al día' ?></b></div>
            </div>
            <?php foreach ($cts as $c) : ?>
                <div class="contrato-r">
                    <h5><?= h($c['Inmueble']) ?> · Contrato <?= h($c['NoContrato']) ?> <small style="color:#666;">(<?= h($c['Proyecto'] . ' / ' . $c['Etapa']) ?>)</small><?= $c['Estado'] === 'PAGADO' ? ' <span style="color:#2e7d32;">· PAGADO</span>' : '' ?></h5>
                    <div>Precio <?= h(l($c['PrecioTotal'])) ?> · Pagado <b><?= h(l($c['Pagado'])) ?></b> · Saldo <b><?= h(l($c['Saldo'])) ?></b> · Cuotas <?= (int) $c['CuotasPagadas'] ?> de <?= (int) $c['CuotasTotal'] ?><?= $c['Vencido'] > 0 ? ' · <span style="color:#c62828;">Vencido ' . h(l($c['Vencido'])) . '</span>' : '' ?></div>
                    <div class="barra-pct"><i style="width:<?= h($c['Porcentaje']) ?>%"></i></div>
                    <div style="font-size:.9em;color:#555;"><?= h(number_format($c['Porcentaje'], 2)) ?> % pagado<?= $c['Proxima'] ? ' · Próxima: ' . h($proxTxt($c['Proxima'])) : '' ?></div>
                    <table class="t">
                        <thead>
                            <tr>
                                <th class="ctr">Cuota</th>
                                <th>Vence</th>
                                <th class="r">Capital</th>
                                <th class="r">Interés</th>
                                <th class="r">Mora</th>
                                <th class="r">Pagado</th>
                                <th class="r">Pendiente</th>
                                <th class="ctr">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($c['Cuotas'] as $q) :
                                if ($q['Estado'] === 'ANULADA') {
                                    continue;
                                }
                                $pag = $q['CapitalPagado'] + $q['InteresPagado'] + $q['MoraPagada'];
                                $pen = max(0, $q['CapitalProgramado'] + $q['InteresProgramado'] + $q['MoraGenerada'] - $pag);
                                $venc = $q['Estado'] !== 'PAGADA' && $q['FechaVencimiento'] < $d['hoy'];
                            ?>
                                <tr class="<?= $venc ? 'vencida' : '' ?>">
                                    <td class="ctr"><?= h($cuotaTxt($q)) ?></td>
                                    <td><?= h(fecha($q['FechaVencimiento'])) ?></td>
                                    <td class="r"><?= number_format($q['CapitalProgramado'], 2) ?></td>
                                    <td class="r"><?= number_format($q['InteresProgramado'], 2) ?></td>
                                    <td class="r"><?= $q['MoraGenerada'] > 0 ? number_format($q['MoraGenerada'], 2) : '' ?></td>
                                    <td class="r"><?= number_format($pag, 2) ?></td>
                                    <td class="r"><b><?= number_format($pen, 2) ?></b></td>
                                    <td class="ctr"><?= h($estadoCuota[$q['Estado']] ?? $q['Estado']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <h6 class="sec">Pagos registrados</h6>
                    <?php if ($c['Recibos']) : ?>
                        <table class="t">
                            <thead>
                                <tr>
                                    <th>Recibo</th>
                                    <th>Fecha</th>
                                    <th>Método</th>
                                    <th class="r">Monto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($c['Recibos'] as $r) : ?>
                                    <tr>
                                        <td><?= h($r['Numero']) ?></td>
                                        <td><?= h(fecha($r['FechaPago'])) ?></td>
                                        <td><?= h(($metodos[$r['MetodoPago']] ?? $r['MetodoPago']) . ($r['Referencia'] ? ' · ' . $r['Referencia'] : '')) ?></td>
                                        <td class="r"><?= h(l($r['Monto'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <div style="color:#777;">Sin pagos registrados.</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="pie">Documento informativo. Los saldos incluyen la mora calculada a la fecha.</div>
        </div>

        <div class="hoja resumen oculto" id="docResumen">
            <div class="encabezado" style="flex-direction:column;align-items:flex-start;gap:4px;">
                <div style="display:flex;gap:10px;align-items:center;width:100%;justify-content:space-between;">
                    <div class="empresa-nombre" style="font-size:1.15em;"><?= h($emp['Nombre'] ?? '') ?></div>
                    <?php if ($logo !== '') : ?><img src="<?= h($logo) ?>" alt="" crossorigin="anonymous" style="max-height:44px;"><?php endif; ?>
                </div>
                <div><b style="color:#c2185b;">ESTADO DE CUENTA</b> · al <?= h(fecha($d['hoy'])) ?></div>
            </div>
            <div><b><?= h($cli['Cliente']) ?></b><br><span style="color:#666;"><?= h($cli['Identificacion']) ?></span></div>
            <?php foreach ($cts as $c) : ?>
                <div class="contrato-r" style="margin-top:10px;">
                    <h5><?= h($c['Inmueble']) ?> <small style="color:#666;">· <?= h($c['NoContrato']) ?></small></h5>
                    <div class="barra-pct"><i style="width:<?= h($c['Porcentaje']) ?>%"></i></div>
                    <div style="font-size:.85em;color:#555;"><?= h(number_format($c['Porcentaje'], 2)) ?> % pagado · cuotas <?= (int) $c['CuotasPagadas'] ?> de <?= (int) $c['CuotasTotal'] ?></div>
                    <table class="t" style="margin-top:6px;">
                        <tr>
                            <td>Precio</td>
                            <td class="r"><?= h(l($c['PrecioTotal'])) ?></td>
                        </tr>
                        <tr>
                            <td>Pagado</td>
                            <td class="r"><b><?= h(l($c['Pagado'])) ?></b></td>
                        </tr>
                        <?php if ($c['Estado'] === 'PAGADO') : ?>
                            <tr>
                                <td colspan="2" class="ctr" style="color:#2e7d32;"><b>Contrato totalmente pagado</b></td>
                            </tr>
                        <?php else : ?>
                            <tr>
                                <td>Saldo pendiente</td>
                                <td class="r"><b><?= h(l($c['Saldo'])) ?></b></td>
                            </tr>
                            <?php if ($c['Vencido'] > 0) : ?><tr class="vencida">
                                    <td>Vencido</td>
                                    <td class="r"><b style="color:#c62828;"><?= h(l($c['Vencido'])) ?></b></td>
                                </tr><?php endif; ?>
                            <tr>
                                <td colspan="2" style="font-size:.9em;">Próxima: <?= h($proxTxt($c['Proxima'])) ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            <?php endforeach; ?>
            <?php if (count($cts) > 1) : ?>
                <div class="kpis">
                    <div class="verde"><small>Total pagado</small><b><?= h(l($tot['Pagado'])) ?></b></div>
                    <div><small>Saldo total</small><b><?= h(l($tot['Saldo'])) ?></b></div>
                </div>
            <?php endif; ?>
            <div class="pie"><?= h($emp['Nombre'] ?? '') ?><?= !empty($emp['Telefonos']) ? ' · Tel. ' . h($emp['Telefonos']) : '' ?></div>
        </div>
    </div>

    <script>
        const MENSAJE = <?= json_encode($d['mensaje'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const NUMERO = <?= json_encode('estado-cuenta-' . $d['hoy']) ?>;
        const VISTA = <?= $vista ? 'true' : 'false' ?>;
        const EMBED = <?= $embed ? 'true' : 'false' ?>;
        const IMPRIMIR = <?= $imprimir ? 'true' : 'false' ?>;
        const PAGINAS = {
            carta: '@page { size: 8.5in 11in; margin: 0; }',
            resumen: '@page { size: auto; margin: 8mm; }'
        };
        const niveles = [1, 0.8, 0.75, 0.5];
        let zoomNivel = 1;
        let tam = <?= json_encode($tamPedido) ?>;

        function cerrarRecibo() {
            if (EMBED && window.parent !== window) window.parent.postMessage({
                tipo: 'cerrar-reporte'
            }, window.location.origin);
            else window.close();
        }

        function guardado() {
            try {
                return localStorage.getItem('estado_tam');
            } catch (e) {
                return null;
            }
        }

        function docActivo() {
            return document.getElementById(tam === 'resumen' ? 'docResumen' : 'docCarta');
        }

        function aplicarTam(t) {
            if (!PAGINAS[t]) t = 'carta';
            tam = t;
            document.getElementById('docCarta').classList.toggle('oculto', t !== 'carta');
            document.getElementById('docResumen').classList.toggle('oculto', t !== 'resumen');
            document.getElementById('paginaImpresion').textContent = PAGINAS[t];
            const sel = document.getElementById('selTam');
            if (sel) sel.value = t;
            try {
                localStorage.setItem('estado_tam', t);
            } catch (e) {}
            zoomNivel = 1;
            quitarZoom();
        }

        function quitarZoom() {
            ['docCarta', 'docResumen'].forEach(id => {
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
                const file = new File([blob], NUMERO + '.png', {
                    type: 'image/png'
                });
                if (navigator.canShare && navigator.canShare({
                        files: [file]
                    })) {
                    try {
                        await navigator.share({
                            title: 'Estado de cuenta',
                            text: MENSAJE,
                            files: [file]
                        });
                    } catch (e) {}
                } else {
                    const a = document.createElement('a');
                    a.href = canvas.toDataURL('image/png');
                    a.download = NUMERO + '.png';
                    a.click();
                }
            } catch (e) {
                alert(e.message || 'No se pudo generar la imagen del estado de cuenta.');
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
        aplicarTam(tam || guardado() || 'resumen');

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