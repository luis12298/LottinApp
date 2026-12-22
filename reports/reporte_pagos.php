<?php
require_once __DIR__ . '/../models/ReportePagosModel.php';

date_default_timezone_set('America/Tegucigalpa');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('X-Content-Type-Options: nosniff');

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
function l($n): string
{
    return 'L ' . number_format((float) $n, 2, '.', ',');
}
function n2($n): string
{
    return number_format((float) $n, 2, '.', ',');
}
function nc($n): string
{
    return number_format((float) $n, 2, '.', '');
}
function fecha($s): string
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string) $s;
}
function fallo(string $msg, int $codigo): void
{
    http_response_code($codigo);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Reporte de pagos</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}

$roles = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), $roles, true)) {
    fallo('No tiene permiso para ver este reporte.', 403);
}
$idEmpresa = (int) $_SESSION['IdEmpresa'];
try {
    $d = ReportePagosModel::generar($idEmpresa, $_GET);
    $emp = ReportePagosModel::empresa($idEmpresa);
    $fl = ReportePagosModel::filtros($idEmpresa);
} catch (InvalidArgumentException $e) {
    fallo($e->getMessage(), 422);
} catch (Throwable $e) {
    fallo('No se pudo generar el reporte.', 500);
}
$f = $d['filtros'];
$r = $d['resumen'];
$metodosTxt = ['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia', 'CHEQUE' => 'Cheque', 'DEPOSITO' => 'Depósito', 'TARJETA' => 'Tarjeta', 'OTRO' => 'Otro'];

if (isset($_GET['csv'])) {
    $nombre = 'pagos_' . $f['desde'] . '_a_' . $f['hasta'] . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    echo "\xEF\xBB\xBF";
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Fecha', 'Recibo', 'Estado', 'Cliente', 'Contrato', 'Inmueble', 'Proyecto', 'Metodo', 'Referencia', 'Caja o banco', 'Cobrador', 'Prima', 'Capital', 'Interes', 'Mora', 'Abono extra', 'Total']);
    foreach ($d['detalle'] as $x) {
        fputcsv($o, [
            $x['Fecha'],
            $x['Numero'],
            $x['Estado'],
            $x['Cliente'],
            $x['Contrato'],
            $x['Inmueble'],
            $x['Proyecto'],
            $metodosTxt[$x['Metodo']] ?? $x['Metodo'],
            $x['Referencia'],
            $x['Caja'],
            $x['Cobrador'],
            nc($x['Prima']),
            nc($x['Capital']),
            nc($x['Interes']),
            nc($x['Mora']),
            nc($x['Extra']),
            nc($x['Monto']),
        ]);
    }
    fclose($o);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
$logo = (string) ($emp['Logo'] ?? '');
if ($logo !== '' && !preg_match('#^(https?:)?//|^/|^data:image/#i', $logo)) {
    $logo = '../' . $logo;
}
$nombreEmp = ($emp['RazonSocial'] ?? '') ?: ($emp['Nombre'] ?? '');
$embed = isset($_GET['embed']);
$imprimir = isset($_GET['imprimir']);

$filtrosTxt = [];
foreach ($fl['proyectos'] as $x) {
    if ((int) $x['IdProyecto'] === $f['proyecto']) {
        $filtrosTxt[] = 'Proyecto: ' . $x['Nombre'];
    }
}
foreach ($fl['cajas'] as $x) {
    if ((int) $x['IdCajaBanco'] === $f['caja']) {
        $filtrosTxt[] = 'Caja/banco: ' . $x['Nombre'];
    }
}
foreach ($fl['usuarios'] as $x) {
    if ((int) $x['IdUsuario'] === $f['usuario']) {
        $filtrosTxt[] = 'Cobrador: ' . $x['Nombre'];
    }
}
if ($f['metodo'] !== '') {
    $filtrosTxt[] = 'Método: ' . ($metodosTxt[$f['metodo']] ?? $f['metodo']);
}
if ($f['anulados']) {
    $filtrosTxt[] = 'Incluye recibos anulados (no suman al total)';
}
$sumaDetalle = ['Prima' => 0, 'Capital' => 0, 'Interes' => 0, 'Mora' => 0, 'Extra' => 0, 'Monto' => 0];
foreach ($d['detalle'] as $x) {
    if ($x['Estado'] !== 'EMITIDO') {
        continue;
    }
    foreach ($sumaDetalle as $k => $_) {
        $sumaDetalle[$k] += $x[$k];
    }
}
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reporte de pagos <?= h(fecha($f['desde'])) ?> al <?= h(fecha($f['hasta'])) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            background: #e8e8e8;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .barra-acciones {
            position: sticky;
            top: 0;
            z-index: 10;
            background: #fff;
            box-shadow: 0 0 16px rgba(0, 0, 0, .15);
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            align-items: center;
            padding: 10px;
        }

        .lienzo {
            padding: 18px 0;
            overflow-x: auto;
        }

        .hoja {
            background: #fff;
            color: #000;
            margin: 0 auto;
            width: 1056px;
            min-height: 700px;
            padding: 26px 30px;
            font-size: 11.5px;
            box-shadow: 0 0 15px rgba(0, 0, 0, .15);
            box-sizing: border-box;
        }

        .encabezado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            border-bottom: 2px solid #c2185b;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .encabezado img {
            max-height: 62px;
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

        .kpis {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin: 8px 0 12px;
        }

        .kpis div {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 6px 10px;
        }

        .kpis small {
            display: block;
            color: #666;
        }

        .kpis b {
            font-size: 1.15em;
        }

        .kpis .total {
            background: #fce4ec;
            border-color: #f8bbd0;
        }

        .grupos {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 12px;
        }

        h6 {
            margin: 0 0 4px;
            font-weight: 700;
            color: #c2185b;
            font-size: 1em;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 2px 6px;
        }

        th {
            background: #f7f7f7;
        }

        td.n,
        th.n {
            text-align: right;
            white-space: nowrap;
        }

        tfoot td {
            font-weight: 700;
            background: #f7f7f7;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        tr.anulado td {
            color: #b71c1c;
            text-decoration: line-through;
            background: #fff5f5;
        }

        .nota {
            margin-top: 10px;
            color: #555;
            border-top: 1px solid #ddd;
            padding-top: 6px;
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
                width: auto;
                min-height: 0;
                padding: 0;
            }

            @page {
                size: letter landscape;
                margin: 10mm;
            }
        }
    </style>
</head>

<body>
    <div class="barra-acciones">
        <button class="btn btn-outline-secondary btn-sm" type="button" onclick="cerrarDoc()"><i class="bi bi-x-lg me-1"></i>Cerrar</button>
        <button class="btn btn-primary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir / PDF</button>
        <?php $qs = $_GET;
        unset($qs['embed'], $qs['imprimir']);
        $qs['csv'] = 1; ?>
        <a class="btn btn-success btn-sm" href="?<?= h(http_build_query($qs)) ?>"><i class="bi bi-file-earmark-excel me-1"></i>Exportar a Excel</a>
    </div>
    <div class="lienzo">
        <div class="hoja">
            <div class="encabezado">
                <div style="display:flex;gap:14px;align-items:center;">
                    <?php if ($logo !== '') : ?><img src="<?= h($logo) ?>" alt=""><?php endif; ?>
                    <div>
                        <div class="empresa-nombre"><?= h($nombreEmp) ?></div>
                        <?php if (!empty($emp['RTN'])) : ?><div>RTN <?= h($emp['RTN']) ?></div><?php endif; ?>
                        <div><?= !empty($emp['Telefonos']) ? 'Tel: ' . h($emp['Telefonos']) : '' ?><?= !empty($emp['Correo']) ? ' · ' . h($emp['Correo']) : '' ?></div>
                    </div>
                </div>
                <div class="titulo-doc">
                    <b>REPORTE DE PAGOS</b>
                    <div>Del <?= h(fecha($f['desde'])) ?> al <?= h(fecha($f['hasta'])) ?></div>
                    <div>Generado: <?= h(date('d/m/Y H:i')) ?> por <?= h($_SESSION['nombre'] ?? '') ?></div>
                </div>
            </div>
            <?php if ($filtrosTxt) : ?><div style="margin-bottom:6px;"><b>Filtros:</b> <?= h(implode(' · ', $filtrosTxt)) ?></div><?php endif; ?>

            <div class="kpis">
                <div class="total"><small>Total cobrado</small><b><?= h(l($r['Total'])) ?></b></div>
                <div><small>Recibos emitidos</small><b><?= (int) $r['Emitidos'] ?></b></div>
                <div><small>Promedio por recibo</small><b><?= h(l($r['Promedio'])) ?></b></div>
                <div><small>Recibos anulados</small><b><?= (int) $r['Anulados'] ?> · <?= h(l($r['TotalAnulado'])) ?></b></div>
            </div>

            <div class="grupos">
                <div>
                    <h6>Por concepto</h6>
                    <table>
                        <tbody>
                            <?php foreach ($r['PorConcepto'] as $x) : ?>
                                <tr>
                                    <td><?= h($x['Clave']) ?></td>
                                    <td class="n"><?= h(l($x['Total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (abs($r['SinDesglose']) >= 0.01) : ?>
                                <tr>
                                    <td>Sin desglose</td>
                                    <td class="n"><?= h(l($r['SinDesglose'])) ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>Total</td>
                                <td class="n"><?= h(l($r['Total'])) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div>
                    <h6>Por método de pago</h6>
                    <table>
                        <tbody>
                            <?php foreach ($r['PorMetodo'] as $x) : ?>
                                <tr>
                                    <td><?= h($metodosTxt[$x['Clave']] ?? $x['Clave']) ?> (<?= (int) $x['N'] ?>)</td>
                                    <td class="n"><?= h(l($x['Total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$r['PorMetodo']) : ?><tr>
                                    <td colspan="2">Sin pagos</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h6>Por caja o banco</h6>
                    <table>
                        <tbody>
                            <?php foreach ($r['PorCaja'] as $x) : ?>
                                <tr>
                                    <td><?= h($x['Clave']) ?> (<?= (int) $x['N'] ?>)</td>
                                    <td class="n"><?= h(l($x['Total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$r['PorCaja']) : ?><tr>
                                    <td colspan="2">Sin pagos</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h6>Por proyecto</h6>
                    <table>
                        <tbody>
                            <?php foreach ($r['PorProyecto'] as $x) : ?>
                                <tr>
                                    <td><?= h($x['Clave']) ?> (<?= (int) $x['N'] ?>)</td>
                                    <td class="n"><?= h(l($x['Total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$r['PorProyecto']) : ?><tr>
                                    <td colspan="2">Sin pagos</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h6>Por cobrador</h6>
                    <table>
                        <tbody>
                            <?php foreach ($r['PorCobrador'] as $x) : ?>
                                <tr>
                                    <td><?= h($x['Clave']) ?> (<?= (int) $x['N'] ?>)</td>
                                    <td class="n"><?= h(l($x['Total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$r['PorCobrador']) : ?><tr>
                                    <td colspan="2">Sin pagos</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h6>Por día</h6>
                    <table>
                        <tbody>
                            <?php foreach ($r['PorDia'] as $x) : ?>
                                <tr>
                                    <td><?= h(fecha($x['Clave'])) ?> (<?= (int) $x['N'] ?>)</td>
                                    <td class="n"><?= h(l($x['Total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$r['PorDia']) : ?><tr>
                                    <td colspan="2">Sin pagos</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <h6>Detalle de pagos</h6>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Recibo</th>
                        <th>Cliente</th>
                        <th>Inmueble</th>
                        <th>Método</th>
                        <th>Caja / banco</th>
                        <th class="n">Prima</th>
                        <th class="n">Capital</th>
                        <th class="n">Interés</th>
                        <th class="n">Mora</th>
                        <th class="n">Extra</th>
                        <th class="n">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($d['detalle'] as $x) : ?>
                        <tr class="<?= $x['Estado'] === 'ANULADO' ? 'anulado' : '' ?>">
                            <td><?= h(fecha($x['Fecha'])) ?></td>
                            <td><?= h($x['Numero']) ?></td>
                            <td><?= h($x['Cliente']) ?></td>
                            <td><?= h($x['Inmueble']) ?></td>
                            <td><?= h($metodosTxt[$x['Metodo']] ?? $x['Metodo']) ?></td>
                            <td><?= h($x['Caja']) ?></td>
                            <td class="n"><?= h(n2($x['Prima'])) ?></td>
                            <td class="n"><?= h(n2($x['Capital'])) ?></td>
                            <td class="n"><?= h(n2($x['Interes'])) ?></td>
                            <td class="n"><?= h(n2($x['Mora'])) ?></td>
                            <td class="n"><?= h(n2($x['Extra'])) ?></td>
                            <td class="n"><?= h(n2($x['Monto'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$d['detalle']) : ?><tr>
                            <td colspan="12" style="text-align:center;padding:14px;">No hay pagos en el rango seleccionado.</td>
                        </tr><?php endif; ?>
                </tbody>
                <?php if ($d['detalle']) : ?>
                    <tfoot>
                        <tr>
                            <td colspan="6">Total (sin anulados)</td>
                            <td class="n"><?= h(n2($sumaDetalle['Prima'])) ?></td>
                            <td class="n"><?= h(n2($sumaDetalle['Capital'])) ?></td>
                            <td class="n"><?= h(n2($sumaDetalle['Interes'])) ?></td>
                            <td class="n"><?= h(n2($sumaDetalle['Mora'])) ?></td>
                            <td class="n"><?= h(n2($sumaDetalle['Extra'])) ?></td>
                            <td class="n"><?= h(n2($sumaDetalle['Monto'])) ?></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
            <div class="nota">Incluye pagos de cuotas, prima y abonos de contratos. Los recibos anulados no se suman a los totales.</div>
        </div>
    </div>
    <script>
        const IMPRIMIR = <?= $imprimir ? 'true' : 'false' ?>;

        function cerrarDoc() {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({
                    tipo: 'cerrar-reporte'
                }, window.location.origin);
            } else {
                window.close();
            }
        }
        if (IMPRIMIR) {
            window.addEventListener('load', () => {
                window.focus();
                window.print();
            });
        }
    </script>
</body>

</html>