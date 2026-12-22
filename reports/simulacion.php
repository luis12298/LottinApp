<?php
require_once __DIR__ . '/../models/SimulacionModel.php';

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
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Simulación</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}

$roles = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), $roles, true)) {
    fallo('No tiene permiso para ver simulaciones.', 403);
}
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    fallo('Simulación no indicada.', 422);
}
try {
    $d = SimulacionModel::documento($id, (int) $_SESSION['IdEmpresa']);
} catch (InvalidArgumentException $e) {
    fallo($e->getMessage(), 404);
} catch (Throwable $e) {
    fallo('No se pudo cargar la simulación.', 500);
}
$s = $d['sim'];
$r = $d['plan']['resumen'];
$emp = $d['empresa'];
$logo = (string) ($emp['Logo'] ?? '');
if ($logo !== '' && !preg_match('#^(https?:)?//|^/|^data:image/#i', $logo)) {
    $logo = '../' . $logo;
}
$nombreEmp = ($emp['RazonSocial'] ?? '') ?: ($emp['Nombre'] ?? '');
$embed = isset($_GET['embed']);
$imprimir = isset($_GET['imprimir']);
$frecuencias = ['MENSUAL' => 'Mensual', 'TRIMESTRAL' => 'Trimestral', 'SEMESTRAL' => 'Semestral', 'ANUAL' => 'Anual'];
$metodos = ['FRANCES' => 'Cuota nivelada (saldo insoluto)', 'PLANO' => 'Interés plano', 'SIN_INTERES' => 'Sin interés'];
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Simulación <?= h($s['Nombre']) ?></title>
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
            width: 816px;
            min-height: 1056px;
            padding: 30px 38px;
            font-size: 13px;
            box-shadow: 0 0 15px rgba(0, 0, 0, .15);
            box-sizing: border-box;
        }

        .encabezado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            border-bottom: 2px solid #c2185b;
            padding-bottom: 10px;
            margin-bottom: 12px;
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
            font-size: 1.25em;
            display: block;
        }

        .datos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3px 24px;
            margin-bottom: 10px;
        }

        .resumen {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin: 10px 0 14px;
        }

        .resumen div {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 6px 10px;
        }

        .resumen small {
            display: block;
            color: #666;
            font-size: .85em;
        }

        .resumen b {
            font-size: 1.1em;
        }

        .resumen .cuota {
            background: #fce4ec;
            border-color: #f8bbd0;
        }

        table.plan {
            width: 100%;
            border-collapse: collapse;
        }

        table.plan th,
        table.plan td {
            border: 1px solid #ddd;
            padding: 3px 8px;
            text-align: right;
        }

        table.plan th {
            background: #f7f7f7;
        }

        table.plan td:nth-child(1),
        table.plan td:nth-child(2),
        table.plan th:nth-child(1),
        table.plan th:nth-child(2) {
            text-align: center;
        }

        table.plan tr.prima td {
            background: #e8f5e9;
            font-weight: 600;
        }

        table.plan thead {
            display: table-header-group;
        }

        table.plan tr {
            page-break-inside: avoid;
        }

        .nota {
            margin-top: 14px;
            color: #555;
            font-size: .9em;
            border-top: 1px solid #ddd;
            padding-top: 8px;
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
                size: letter;
                margin: 14mm;
            }
        }
    </style>
</head>

<body>
    <div class="barra-acciones">
        <button class="btn btn-outline-secondary btn-sm" type="button" onclick="cerrarDoc()"><i class="bi bi-x-lg me-1"></i>Cerrar</button>
        <button class="btn btn-primary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimir / PDF</button>
    </div>
    <div class="lienzo">
        <div class="hoja">
            <div class="encabezado">
                <div style="display:flex;gap:14px;align-items:center;">
                    <?php if ($logo !== '') : ?><img src="<?= h($logo) ?>" alt=""><?php endif; ?>
                    <div>
                        <div class="empresa-nombre"><?= h($nombreEmp) ?></div>
                        <?php if (!empty($emp['RTN'])) : ?><div>RTN <?= h($emp['RTN']) ?></div><?php endif; ?>
                        <?php if (!empty($emp['Direccion'])) : ?><div><?= h($emp['Direccion']) ?></div><?php endif; ?>
                        <div><?= !empty($emp['Telefonos']) ? 'Tel: ' . h($emp['Telefonos']) : '' ?><?= !empty($emp['Correo']) ? ' · ' . h($emp['Correo']) : '' ?></div>
                    </div>
                </div>
                <div class="titulo-doc">
                    <b>PROYECCIÓN DE CUOTAS</b>
                    <div>Fecha: <?= h(fecha($s['FechaInicio'])) ?></div>
                </div>
            </div>

            <div class="datos">
                <div><b>Simulación:</b> <?= h($s['Nombre']) ?></div>
                <div><b>Cliente:</b> <?= h($s['Cliente'] ?: '—') ?></div>
                <div><b>Lote / inmueble:</b> <?= h($s['Referencia'] ?: '—') ?></div>
                <div><b>Proyecto:</b> <?= h($d['proyecto'] ?: '—') ?></div>
                <div><b>Precio:</b> <?= h(l($r['precio'])) ?></div>
                <div><b>Prima:</b> <?= h(l($r['prima'])) ?></div>
                <div><b>Interés:</b> <?= $r['tasa'] > 0 ? h(rtrim(rtrim(number_format($r['tasa'], 4, '.', ''), '0'), '.')) . '% anual · ' . h($metodos[$r['metodo']] ?? $r['metodo']) : 'Sin interés' ?></div>
                <div><b>Frecuencia:</b> <?= h($frecuencias[$r['frecuencia']] ?? $r['frecuencia']) ?> · <?= (int) $r['numCuotas'] ?> cuotas</div>
            </div>

            <div class="resumen">
                <div class="cuota"><small>Cuota</small><b><?= h(l($r['valorCuota'])) ?></b></div>
                <div><small>Monto financiado</small><b><?= h(l($r['financiado'])) ?></b></div>
                <div><small>Total intereses</small><b><?= h(l($r['interesTotal'])) ?></b></div>
                <div><small>Total a pagar</small><b><?= h(l($r['totalPagar'])) ?></b></div>
            </div>

            <table class="plan">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Cuota</th>
                        <th>Capital</th>
                        <th>Interés</th>
                        <th>Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($d['plan']['cuotas'] as $q) : ?>
                        <tr class="<?= $q['Tipo'] === 'PRIMA' ? 'prima' : '' ?>">
                            <td><?= $q['Tipo'] === 'PRIMA' ? 'Prima' : (int) $q['No'] ?></td>
                            <td><?= h(fecha($q['Fecha'])) ?></td>
                            <td><?= h(l($q['Cuota'])) ?></td>
                            <td><?= h(l($q['Capital'])) ?></td>
                            <td><?= h(l($q['Interes'])) ?></td>
                            <td><?= h(l($q['Saldo'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="nota">
                <?php if (!empty($s['Nota'])) : ?><div><b>Nota:</b> <?= h($s['Nota']) ?></div><?php endif; ?>
                <div>Proyección informativa preparada por <?= h($d['creador']) ?>. No constituye contrato ni garantiza el precio o las condiciones indicadas.</div>
            </div>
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