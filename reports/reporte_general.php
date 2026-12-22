<?php
require_once __DIR__ . '/../models/ReporteGeneralModel.php';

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
function fecha($s): string
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string) $s;
}
function fallo(string $msg, int $codigo): void
{
    http_response_code($codigo);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Reporte general</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}
function celda($v, string $fmt): string
{
    if ($v === null || $v === '') {
        return '';
    }
    switch ($fmt) {
        case 'money':
            return l($v);
        case 'fecha':
            return fecha($v);
        case 'pct':
            return rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.') . '%';
        case 'int':
            return (string) (int) $v;
        default:
            return (string) $v;
    }
}

$roles = ['ADMIN', 'GERENTE', 'CONSULTA'];
if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), $roles, true)) {
    fallo('No tiene permiso para ver este reporte.', 403);
}
$idEmpresa = (int) $_SESSION['IdEmpresa'];
$seccion = (string) ($_GET['seccion'] ?? '');
if (!in_array($seccion, ['esperado', 'atrasados', 'puntuales', 'lotes'], true)) {
    fallo('Sección no indicada.', 422);
}
$mesesTxt = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$estadoTxt = ['PAGADA' => 'Pagada', 'ATRASADA' => 'Atrasada', 'PARCIAL' => 'Pago parcial', 'PENDIENTE' => 'Por cobrar'];
$grupoTxt = ['15' => 'Día 15', '30' => 'Día 30', 'OTRO' => 'Otro día'];

try {
    $emp = ReporteGeneralModel::empresa($idEmpresa);
    $nombreProy = '';
    $pr = (int) ($_GET['proyecto'] ?? 0);
    if ($pr > 0) {
        foreach (ReporteGeneralModel::filtros($idEmpresa)['proyectos'] as $x) {
            if ((int) $x['IdProyecto'] === $pr) {
                $nombreProy = $x['Nombre'];
            }
        }
    }
    $doc = ['titulo' => '', 'sub' => '', 'kpis' => [], 'resumenes' => [], 'cols' => [], 'rows' => [], 'nota' => ''];

    if ($seccion === 'esperado') {
        $d = ReporteGeneralModel::esperado($idEmpresa, $_GET);
        $mm = explode('-', $d['mes']);
        $doc['titulo'] = 'LO QUE ESPERO COBRAR';
        $doc['sub'] = 'Cuotas que vencen en ' . $mesesTxt[(int) $mm[1]] . ' de ' . $mm[0];
        $t = $d['total'];
        $doc['kpis'] = [['Esperado del mes', l($t['Esperado']), 1], ['Ya cobrado', l($t['Cobrado']), 0], ['Falta por cobrar', l($t['Falta']), 0], ['Clientes', (string) $t['Clientes'], 0]];
        $rs = [];
        foreach ($d['grupos'] as $g) {
            $rs[] = [$g['Nombre'], $g['Clientes'], $g['Cuotas'], $g['Esperado'], $g['Cobrado'], $g['Falta']];
        }
        $doc['resumenes'][] = ['Por fecha de pago', [['Grupo', 'text'], ['Clientes', 'int'], ['Cuotas', 'int'], ['Esperado', 'money'], ['Cobrado', 'money'], ['Falta', 'money']], $rs];
        $doc['cols'] = [['Fecha de pago', 'text'], ['Cliente', 'text'], ['Teléfono', 'text'], ['Lote', 'text'], ['Cuota', 'text'], ['Vence', 'fecha'], ['Esperado', 'money'], ['Pagado', 'money'], ['Falta', 'money'], ['Estado', 'text']];
        foreach ($d['detalle'] as $x) {
            $doc['rows'][] = [['v' => [$grupoTxt[$x['Grupo']] . ($x['Grupo'] === 'OTRO' ? ' (' . $x['DiaPago'] . ')' : ''), $x['Cliente'], $x['Telefono'], $x['Lote'], $x['Cuota'], $x['Vence'], $x['Programado'], $x['Pagado'], $x['Falta'], $estadoTxt[$x['Estado']] ?? $x['Estado']]]];
        }
        $doc['nota'] = 'El monto esperado es capital más interés de cada cuota; no incluye mora. La fecha de pago se toma del día en que vencen las cuotas de cada contrato.';
    } elseif ($seccion === 'atrasados') {
        $d = ReporteGeneralModel::atrasados($idEmpresa, $_GET);
        $r = $d['resumen'];
        $doc['titulo'] = 'CLIENTES ATRASADOS';
        $doc['sub'] = 'Al ' . fecha($d['hoy']) . ($d['incluir'] ? ' · incluye las cuotas que vencen hasta el ' . fecha($d['finMes']) : ' · solo cuotas ya vencidas');
        $doc['kpis'] = [['Total atrasado', l($r['MontoVencido']), 1], ['Clientes atrasados', (string) $r['Clientes'], 0], ['Cuotas vencidas', (string) $r['CuotasVencidas'], 0]];
        if ($d['incluir']) {
            $doc['kpis'][] = ['Vence este mes (aún sin atraso)', l($r['MontoDelMes']) . ' · ' . $r['CuotasDelMes'] . ' cuotas', 0];
            $doc['kpis'][] = ['Total con la cuota del mes', l($r['MontoTotal']), 1];
        }
        $doc['resumenes'][] = ['Por antigüedad', [['Atraso', 'text'], ['Cuotas', 'int'], ['Monto', 'money']], array_map(function ($x) {
            return [$x['Rango'], $x['Cuotas'], $x['Monto']];
        }, $r['PorRango'])];
        $doc['resumenes'][] = ['Por proyecto', [['Proyecto', 'text'], ['Cuotas', 'int'], ['Monto', 'money']], array_map(function ($x) {
            return [$x['Proyecto'], $x['Cuotas'], $x['Monto']];
        }, $r['PorProyecto'])];
        $doc['cols'] = [['Cliente', 'text'], ['Teléfono', 'text'], ['Lote', 'text'], ['Cuotas que debe', 'int'], ['Fechas de las cuotas', 'text'], ['Días de atraso', 'int'], ['Total', 'money']];
        foreach ($d['detalle'] as $x) {
            $fs = [];
            foreach ($x['Cuotas'] as $q) {
                $fs[] = fecha($q['Fecha']) . ($q['Vencida'] ? '' : ' (vence este mes)');
            }
            $doc['rows'][] = [['v' => [$x['Cliente'], $x['Telefono'], $x['Lote'], $x['NumCuotas'], implode(' · ', $fs), $x['DiasAtraso'], $x['Total']]]];
        }
        $doc['nota'] = 'Los montos son capital más interés pendiente de cada cuota; no incluyen mora.';
    } elseif ($seccion === 'puntuales') {
        $d = ReporteGeneralModel::puntuales($idEmpresa, $_GET);
        $r = $d['resumen'];
        $doc['titulo'] = 'CLIENTES MÁS PUNTUALES';
        $doc['sub'] = 'Clientes con al menos ' . $d['minimo'] . ' cuotas vencidas o pagadas';
        $doc['kpis'] = [['Clientes evaluados', (string) $r['Clientes'], 1], ['Excelente (95% o más)', (string) $r['Excelente'], 0], ['Bueno (80% a 94%)', (string) $r['Bueno'], 0], ['Regular (50% a 79%)', (string) $r['Regular'], 0], ['Deficiente (menos de 50%)', (string) $r['Deficiente'], 0]];
        $doc['cols'] = [['#', 'int'], ['Cliente', 'text'], ['Teléfono', 'text'], ['Pagó a tiempo', 'int'], ['Pagó tarde', 'int'], ['Sin pagar (vencidas)', 'int'], ['% puntual', 'pct'], ['Atraso promedio (días)', 'text'], ['Calificación', 'text']];
        $i = 0;
        foreach ($d['detalle'] as $x) {
            $i++;
            $doc['rows'][] = [['v' => [$i, $x['Cliente'], $x['Telefono'], $x['ATiempo'], $x['Tarde'], $x['SinPagar'], $x['Porcentaje'], $x['Tarde'] > 0 ? $x['PromDiasTarde'] : '', $x['Calificacion']]]];
        }
        $doc['nota'] = 'Una cuota se considera puntual si se pagó completa en o antes de su fecha de vencimiento. Solo cuentan cuotas ordinarias (no la prima).';
    } else {
        $d = ReporteGeneralModel::lotes($idEmpresa, $_GET);
        $r = $d['resumen'];
        $solo = !empty($_GET['solo_varios']) && (string) $_GET['solo_varios'] !== '0';
        $doc['titulo'] = 'CLIENTES Y SUS LOTES';
        $doc['sub'] = $solo ? 'Solo clientes con 2 o más lotes' : 'Todos los clientes con contrato vigente';
        $doc['kpis'] = [['Clientes', (string) $r['Clientes'], 1], ['Lotes / viviendas', (string) $r['Lotes'], 0], ['Clientes con 2 o más', (string) $r['ConVarios'], 0], ['Total pagado', l($r['Pagado']), 0], ['Saldo pendiente', l($r['Saldo']), 0]];
        $doc['cols'] = [['Cliente', 'text'], ['Lote', 'text'], ['Proyecto', 'text'], ['Contrato', 'text'], ['Precio', 'money'], ['Pagado', 'money'], ['Saldo', 'money'], ['% pagado', 'pct']];
        foreach ($d['detalle'] as $c) {
            foreach ($c['Lotes'] as $x) {
                $doc['rows'][] = [['v' => [$c['Cliente'], $x['Lote'], $x['Proyecto'], $x['Contrato'], $x['Precio'], $x['Pagado'], $x['Saldo'], $x['Porcentaje']]]];
            }
            if ($c['NumLotes'] > 1) {
                $doc['rows'][] = [['sub' => true, 'v' => ['Total de ' . $c['Cliente'] . ' (' . $c['NumLotes'] . ' lotes)', '', '', '', $c['Precio'], $c['Pagado'], $c['Saldo'], $c['Porcentaje']]]];
            }
        }
        $doc['nota'] = 'Lo pagado suma todos los recibos vigentes del contrato (prima, cuotas y abonos). El saldo es lo que aún debe el cliente.';
    }
} catch (InvalidArgumentException $e) {
    fallo($e->getMessage(), 422);
} catch (Throwable $e) {
    fallo('No se pudo generar el reporte.', 500);
}

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reporte_' . $seccion . '_' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF";
    $o = fopen('php://output', 'w');
    fputcsv($o, array_map(function ($c) {
        return $c[0];
    }, $doc['cols']));
    foreach ($doc['rows'] as $row) {
        $x = $row[0];
        if (!empty($x['sub'])) {
            continue;
        }
        $linea = [];
        foreach ($x['v'] as $k => $v) {
            $fmt = $doc['cols'][$k][1];
            $linea[] = $fmt === 'money' && $v !== '' && $v !== null ? number_format((float) $v, 2, '.', '') : ($fmt === 'fecha' ? $v : $v);
        }
        fputcsv($o, $linea);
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
$imprimir = isset($_GET['imprimir']);
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($doc['titulo']) ?></title>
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
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 8px 0 12px;
        }

        .kpis div {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 6px 12px;
            min-width: 150px;
        }

        .kpis small {
            display: block;
            color: #666;
        }

        .kpis b {
            font-size: 1.2em;
        }

        .kpis .grande {
            background: #fce4ec;
            border-color: #f8bbd0;
        }

        .res {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 12px;
        }

        .res>div {
            flex: 1 1 320px;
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
            vertical-align: top;
        }

        th {
            background: #f7f7f7;
        }

        td.n,
        th.n {
            text-align: right;
            white-space: nowrap;
        }

        tr.sub td {
            font-weight: 700;
            background: #f1f4f6;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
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
                    <b><?= h($doc['titulo']) ?></b>
                    <div><?= h($doc['sub']) ?></div>
                    <?php if ($nombreProy !== '') : ?><div>Proyecto: <?= h($nombreProy) ?></div><?php endif; ?>
                    <div>Generado: <?= h(date('d/m/Y H:i')) ?> por <?= h($_SESSION['nombre'] ?? '') ?></div>
                </div>
            </div>

            <div class="kpis">
                <?php foreach ($doc['kpis'] as $k) : ?>
                    <div class="<?= $k[2] ? 'grande' : '' ?>"><small><?= h($k[0]) ?></small><b><?= h($k[1]) ?></b></div>
                <?php endforeach; ?>
            </div>

            <?php if ($doc['resumenes']) : ?>
                <div class="res">
                    <?php foreach ($doc['resumenes'] as $rs) : ?>
                        <div>
                            <h6><?= h($rs[0]) ?></h6>
                            <table>
                                <thead>
                                    <tr><?php foreach ($rs[1] as $c) : ?><th class="<?= $c[1] === 'text' ? '' : 'n' ?>"><?= h($c[0]) ?></th><?php endforeach; ?></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rs[2] as $row) : ?>
                                        <tr><?php foreach ($row as $k => $v) : ?><td class="<?= $rs[1][$k][1] === 'text' ? '' : 'n' ?>"><?= h(celda($v, $rs[1][$k][1])) ?></td><?php endforeach; ?></tr>
                                    <?php endforeach; ?>
                                    <?php if (!$rs[2]) : ?><tr>
                                            <td colspan="<?= count($rs[1]) ?>">Sin datos</td>
                                        </tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h6>Detalle</h6>
            <table>
                <thead>
                    <tr><?php foreach ($doc['cols'] as $c) : ?><th class="<?= in_array($c[1], ['money', 'pct', 'int'], true) ? 'n' : '' ?>"><?= h($c[0]) ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($doc['rows'] as $row) : $x = $row[0]; ?>
                        <tr class="<?= !empty($x['sub']) ? 'sub' : '' ?>">
                            <?php foreach ($x['v'] as $k => $v) : $fmt = $doc['cols'][$k][1]; ?>
                                <td class="<?= in_array($fmt, ['money', 'pct', 'int'], true) ? 'n' : '' ?>"><?= h(celda($v, $fmt)) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$doc['rows']) : ?><tr>
                            <td colspan="<?= count($doc['cols']) ?>" style="text-align:center;padding:14px;">No hay información para mostrar.</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
            <div class="nota"><?= h($doc['nota']) ?></div>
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