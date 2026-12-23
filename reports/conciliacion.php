<?php
require_once __DIR__ . '/../models/ConciliacionModel.php';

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
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Conciliación bancaria</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}

if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'], true)) {
    fallo('No tiene permiso para ver conciliaciones bancarias.', 403);
}
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    fallo('Conciliación no indicada.', 422);
}
try {
    $r = ConciliacionModel::obtener((int) $_SESSION['IdEmpresa'], $id);
} catch (Throwable $e) {
    fallo('No se pudo cargar la conciliación.', 500);
}
if (!$r) {
    fallo('Conciliación no encontrada.', 404);
}
$mon = $r['Moneda'];
$anulado = $r['Estado'] === 'ANULADO';
$metodos = ['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia', 'CHEQUE' => 'Cheque', 'DEPOSITO' => 'Depósito', 'TARJETA' => 'Tarjeta', 'OTRO' => 'Otro'];
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Conciliación bancaria <?= h(fecha($r['FechaCorte'])) ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #222;
            margin: 24px auto;
            max-width: 780px;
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
            padding: 4px 8px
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

        .neg {
            color: #c62828
        }

        @media print {
            body {
                margin: 8mm
            }
        }
    </style>
</head>
<body<?= isset($_GET['imprimir']) ? ' onload="window.print()"' : '' ?>>
    <?php if ($anulado): ?><div class="sello">ANULADA</div><?php endif; ?>
    <h2><?= h($r['Empresa']) ?></h2>
    <div class="sub">Conciliación bancaria · <?= h($r['Banco']) ?><?= $r['Entidad'] ? ' · ' . h($r['Entidad']) : '' ?><?= $r['NumeroCuenta'] ? ' · Cuenta ' . h($r['NumeroCuenta']) : '' ?> (<?= h($mon) ?>)</div>
    <p>Fecha de corte: <b><?= h(fecha($r['FechaCorte'])) ?></b> · Registrada por <?= h($r['Usuario']) ?> el <?= h(fecha($r['created_at'])) ?> <?= h(substr((string) $r['created_at'], 11, 5)) ?></p>

    <h3>Resumen</h3>
    <table>
        <tr>
            <td>Saldo según estado de cuenta del banco</td>
            <td class="d"><?= h(l($r['SaldoBanco'], $mon)) ?></td>
        </tr>
        <tr>
            <td>Saldo conciliado en libros</td>
            <td class="d"><?= h(l($r['SaldoLibros'], $mon)) ?></td>
        </tr>
        <tr>
            <td>Depósitos e ingresos en tránsito (registrados, aún no en el banco)</td>
            <td class="d"><?= h(l($r['IngTransito'], $mon)) ?></td>
        </tr>
        <tr>
            <td>Cheques y pagos en tránsito (registrados, aún no en el banco)</td>
            <td class="d"><?= h(l($r['GasTransito'], $mon)) ?></td>
        </tr>
        <tr class="tot">
            <td>Saldo en libros al corte (conciliado + tránsito)</td>
            <td class="d"><?= h(l((float) $r['SaldoLibros'] + (float) $r['IngTransito'] - (float) $r['GasTransito'], $mon)) ?></td>
        </tr>
    </table>

    <h3>Movimientos conciliados en esta conciliación (<?= count($r['Movs']) ?>)</h3>
    <table>
        <tr>
            <th>Fecha</th>
            <th>Concepto</th>
            <th>Método</th>
            <th>Referencia</th>
            <th class="d">Ingreso</th>
            <th class="d">Gasto</th>
        </tr>
        <?php foreach ($r['Movs'] as $m): ?>
            <tr>
                <td><?= h(fecha($m['Fecha'])) ?></td>
                <td><?= h($m['Concepto']) ?></td>
                <td><?= h($metodos[$m['MetodoPago']] ?? $m['MetodoPago']) ?></td>
                <td><?= h($m['Referencia']) ?></td>
                <td class="d"><?= $m['TipoMovimiento'] === 'INGRESO' ? h(number_format((float) $m['Monto'], 2)) : '' ?></td>
                <td class="d"><?= $m['TipoMovimiento'] === 'GASTO' ? h(number_format((float) $m['Monto'], 2)) : '' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$r['Movs']): ?><tr>
                <td colspan="6">Sin movimientos.</td>
            </tr><?php endif; ?>
    </table>

    <?php if ($r['Observacion']): ?><h3>Observaciones</h3>
        <p><?= h($r['Observacion']) ?></p><?php endif; ?>
    <?php if ($anulado): ?><p class="neg"><b>Anulada</b> por <?= h($r['UsuarioAnula']) ?>: <?= h($r['MotivoAnulacion']) ?></p><?php endif; ?>

    <div class="firmas">
        <div>Elaboró</div>
        <div>Revisó</div>
    </div>
    </body>

</html>