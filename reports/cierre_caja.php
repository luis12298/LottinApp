<?php
require_once __DIR__ . '/../models/CierreCajaModel.php';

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
function l($n, $mon = 'HNL'): string
{
    return ($mon === 'USD' ? 'US$ ' : 'L ') . number_format((float) $n, 2, '.', ',');
}
function fecha($s): string
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string) $s;
}
function fallo(string $msg, int $codigo): void
{
    http_response_code($codigo);
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Cierre de caja</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}

if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'], true)) {
    fallo('No tiene permiso para ver cierres de caja.', 403);
}
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    fallo('Cierre no indicado.', 422);
}
try {
    $r = CierreCajaModel::obtener((int) $_SESSION['IdEmpresa'], $id);
} catch (Throwable $e) {
    fallo('No se pudo cargar el cierre.', 500);
}
if (!$r) {
    fallo('Cierre no encontrado.', 404);
}
$mon = $r['Moneda'];
$anulado = $r['Estado'] === 'ANULADO';
$dif = (float) $r['Diferencia'];
$dens = $r['DetalleArr'];
krsort($dens, SORT_NUMERIC);
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Cierre de caja <?= h(fecha($r['Fecha'])) ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #222;
            margin: 24px auto;
            max-width: 720px;
            position: relative
        }

        h2 {
            margin: 0 0 2px
        }

        h3 {
            margin: 18px 0 6px;
            font-size: 14px
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        td,
        th {
            border: 1px solid #bbb;
            padding: 5px 8px
        }

        th {
            background: #eee;
            text-align: left
        }

        .d {
            text-align: right
        }

        .sub {
            color: #666
        }

        .tot td {
            font-weight: bold;
            background: #f5f5f5
        }

        .sello {
            position: absolute;
            top: 120px;
            left: 140px;
            font-size: 64px;
            color: rgba(200, 0, 0, .25);
            transform: rotate(-20deg);
            font-weight: bold;
            border: 6px solid rgba(200, 0, 0, .25);
            padding: 0 18px
        }

        .firmas {
            display: flex;
            gap: 40px;
            margin-top: 60px
        }

        .firmas div {
            flex: 1;
            border-top: 1px solid #333;
            text-align: center;
            padding-top: 4px
        }

        .dif {
            font-size: 15px
        }

        .neg {
            color: #c62828
        }

        .pos {
            color: #e65100
        }

        .ok {
            color: #2e7d32
        }

        @media print {
            body {
                margin: 8mm
            }
        }
    </style>
</head>
<body<?= isset($_GET['imprimir']) ? ' onload="window.print()"' : '' ?>>
    <?php if ($anulado): ?><div class="sello">ANULADO</div><?php endif; ?>
    <h2><?= h($r['Empresa']) ?></h2>
    <div class="sub">Cierre de caja y arqueo · <?= h($r['Caja']) ?> (<?= h($r['Tipo'] === 'CAJA' ? 'Caja' : 'Banco') ?>, <?= h($mon) ?>)</div>
    <p>Fecha del cierre: <b><?= h(fecha($r['Fecha'])) ?></b> · Registrado por <?= h($r['Usuario']) ?> el <?= h(fecha($r['created_at'])) ?> <?= h(substr((string) $r['created_at'], 11, 5)) ?></p>

    <h3>Resumen del día</h3>
    <table>
        <tr>
            <td>Saldo de apertura</td>
            <td class="d"><?= h(l($r['SaldoApertura'], $mon)) ?></td>
        </tr>
        <tr>
            <td>(+) Ingresos del día</td>
            <td class="d"><?= h(l($r['Ingresos'], $mon)) ?></td>
        </tr>
        <tr>
            <td>(−) Gastos y pagos del día</td>
            <td class="d"><?= h(l($r['Gastos'], $mon)) ?></td>
        </tr>
        <tr class="tot">
            <td>Saldo esperado según el sistema</td>
            <td class="d"><?= h(l($r['SaldoEsperado'], $mon)) ?></td>
        </tr>
        <tr class="tot">
            <td>Total contado</td>
            <td class="d"><?= h(l($r['SaldoContado'], $mon)) ?></td>
        </tr>
        <tr class="tot">
            <td>Diferencia (contado − esperado)</td>
            <td class="d dif <?= $dif < -0.004 ? 'neg' : ($dif > 0.004 ? 'pos' : 'ok') ?>"><?= h(l($dif, $mon)) ?><?= abs($dif) < 0.005 ? ' · Cuadra' : ($dif < 0 ? ' · Faltante' : ' · Sobrante') ?></td>
        </tr>
    </table>

    <?php if ($dens): ?>
        <h3>Conteo por denominación</h3>
        <table>
            <tr>
                <th>Denominación</th>
                <th class="d">Cantidad</th>
                <th class="d">Subtotal</th>
            </tr>
            <?php foreach ($dens as $den => $cant): ?>
                <tr>
                    <td><?= h(number_format((float) $den, 2)) ?></td>
                    <td class="d"><?= (int) $cant ?></td>
                    <td class="d"><?= h(number_format((float) $den * (int) $cant, 2)) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if ($r['Observacion']): ?><h3>Observaciones</h3>
        <p><?= h($r['Observacion']) ?></p><?php endif; ?>
    <?php if ($anulado): ?><p class="neg"><b>Anulado</b> por <?= h($r['UsuarioAnula']) ?>: <?= h($r['MotivoAnulacion']) ?></p><?php endif; ?>

    <div class="firmas">
        <div>Cajero</div>
        <div>Revisó</div>
    </div>
    </body>

</html>