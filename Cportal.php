<?php
date_default_timezone_set('America/Tegucigalpa');
ini_set('display_errors', '0');

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/models/PagoModel.php';
require_once __DIR__ . '/models/EstadoCuentaModel.php';

const PORTAL_IDLE = 600;
const PORTAL_MAX_FALLOS = 5;
const PORTAL_MAX_FALLOS_IP = 15;
const PORTAL_VENTANA = 900;

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('CPORTAL');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

function pdo(): PDO
{
    return Conexion::conectar();
}

function ahora(int $delta = 0): string
{
    return date('Y-m-d H:i:s', time() + $delta);
}

function ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function salir_json(array $d, int $http = 200): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fallar(string $m, int $http = 422): void
{
    salir_json(['ok' => false, 'error' => $m], $http);
}

function normIdent($v): string
{
    return preg_replace('/\D+/', '', (string) $v);
}

function campo(string $k, int $max = 200): string
{
    $v = (string) ($_POST[$k] ?? '');
    return preg_match('/^.{0,' . $max . '}/us', $v, $m) ? $m[0] : '';
}

function bitacora(?int $idEmpresa, string $accion, ?int $idCliente, string $detalle): void
{
    try {
        pdo()->prepare("INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, NULL, :a, 'Cliente', :r, :d, :ip)")
            ->execute([':e' => $idEmpresa, ':a' => $accion, ':r' => $idCliente, ':d' => substr($detalle, 0, 500), ':ip' => ip()]);
    } catch (Throwable $e) {
    }
}

function candidatos(string $ident): array
{
    if (strlen($ident) < 6) {
        return [];
    }
    $st = pdo()->prepare(
        "SELECT IdCliente, IdEmpresa, Correo, Nombres FROM Cliente
          WHERE deleted_at IS NULL AND Estado <> 'BLOQUEADO'
            AND REPLACE(REPLACE(REPLACE(Identificacion, '-', ''), ' ', ''), '.', '') = :i"
    );
    $st->execute([':i' => $ident]);
    return $st->fetchAll();
}

function bloqueado(string $ident): bool
{
    $desde = ahora(-PORTAL_VENTANA);
    $st = pdo()->prepare('SELECT COUNT(*) FROM PortalIntento WHERE Ident = :i AND Fecha > :d');
    $st->execute([':i' => $ident, ':d' => $desde]);
    if ((int) $st->fetchColumn() >= PORTAL_MAX_FALLOS) {
        return true;
    }
    $st = pdo()->prepare('SELECT COUNT(*) FROM PortalIntento WHERE Ip = :p AND Fecha > :d');
    $st->execute([':p' => ip(), ':d' => $desde]);
    return (int) $st->fetchColumn() >= PORTAL_MAX_FALLOS_IP;
}

function registrarFallo(string $ident): void
{
    pdo()->prepare('INSERT INTO PortalIntento (Ip, Ident, Fecha) VALUES (:p, :i, :f)')->execute([':p' => ip(), ':i' => $ident, ':f' => ahora()]);
    pdo()->prepare('DELETE FROM PortalIntento WHERE Fecha < :d')->execute([':d' => ahora(-86400)]);
}

function limpiarFallos(string $ident): void
{
    pdo()->prepare('DELETE FROM PortalIntento WHERE Ident = :i')->execute([':i' => $ident]);
}

function requerirSesion(): array
{
    $ids = $_SESSION['ids'] ?? null;
    if (!is_array($ids) || !$ids || (time() - (int) ($_SESSION['last'] ?? 0)) > PORTAL_IDLE) {
        $csrf = $_SESSION['csrf'];
        $_SESSION = ['csrf' => $csrf];
        salir_json(['ok' => false, 'error' => 'Su sesión terminó. Ingrese de nuevo.', 'sesion' => false], 401);
    }
    $_SESSION['last'] = time();
    return array_map('intval', $ids);
}

function ocultarIdent(string $s): string
{
    $d = normIdent($s);
    return strlen($d) > 4 ? str_repeat('•', strlen($d) - 4) . substr($d, -4) : $d;
}

function datosPortal(array $ids): array
{
    $clientes = [];
    $contratos = [];
    $tot = ['Precio' => 0.0, 'Pagado' => 0.0, 'Saldo' => 0.0, 'Vencido' => 0.0, 'Mora' => 0.0];
    $empresas = [];
    $st = pdo()->prepare("SELECT IdCliente, IdEmpresa FROM Cliente WHERE IdCliente = :c AND deleted_at IS NULL AND Estado <> 'BLOQUEADO'");
    foreach ($ids as $id) {
        $st->execute([':c' => $id]);
        $c = $st->fetch();
        if (!$c) {
            continue;
        }
        try {
            $d = EstadoCuentaModel::detalle((int) $c['IdEmpresa'], (int) $c['IdCliente']);
        } catch (InvalidArgumentException $e) {
            continue;
        }
        $emp = $d['empresa'];
        $empresas[(int) $c['IdEmpresa']] = [
            'Nombre' => $emp['Nombre'] ?? '',
            'RazonSocial' => $emp['RazonSocial'] ?? '',
            'Telefonos' => $emp['Telefonos'] ?? '',
            'Correo' => $emp['Correo'] ?? '',
            'Direccion' => $emp['Direccion'] ?? '',
            'Logo' => $emp['Logo'] ?? '',
        ];
        $clientes[$d['cliente']['Cliente']] = true;
        foreach ($d['contratos'] as $k) {
            $cuotas = [];
            foreach ($k['Cuotas'] as $q) {
                if ($q['Estado'] === 'ANULADA') {
                    continue;
                }
                $total = (float) $q['CapitalProgramado'] + (float) $q['InteresProgramado'] + (float) $q['MoraGenerada'];
                $pag = (float) $q['CapitalPagado'] + (float) $q['InteresPagado'] + (float) $q['MoraPagada'];
                $cuotas[] = [
                    'No' => (int) $q['NoCuota'],
                    'Tipo' => $q['TipoCuota'],
                    'Fecha' => $q['FechaVencimiento'],
                    'Total' => round($total, 2),
                    'Pagado' => round($pag, 2),
                    'Pendiente' => round(max(0, $total - $pag), 2),
                    'Estado' => $q['Estado'],
                ];
            }
            $recibos = [];
            foreach (array_reverse($k['Recibos']) as $r) {
                $recibos[] = ['Id' => (int) $r['IdRecibo'], 'Numero' => $r['Numero'], 'Fecha' => $r['FechaPago'], 'Monto' => $r['Monto'], 'Metodo' => $r['MetodoPago']];
            }
            $tot['Precio'] += $k['PrecioTotal'];
            $tot['Pagado'] += $k['Pagado'];
            $tot['Saldo'] += $k['Saldo'];
            $tot['Vencido'] += $k['Vencido'];
            $tot['Mora'] += $k['Mora'];
            $contratos[] = [
                'Id' => (int) $k['IdContrato'],
                'NoContrato' => $k['NoContrato'],
                'Estado' => $k['Estado'],
                'Inmueble' => $k['Inmueble'],
                'Proyecto' => $k['Proyecto'],
                'Etapa' => $k['Etapa'],
                'Empresa' => $emp['Nombre'] ?? '',
                'FechaInicio' => $k['FechaInicio'],
                'PrecioTotal' => $k['PrecioTotal'],
                'Prima' => $k['Prima'],
                'NumCuotas' => $k['NumCuotas'],
                'ValorCuota' => $k['ValorCuota'],
                'Pagado' => $k['Pagado'],
                'Saldo' => $k['Saldo'],
                'Vencido' => $k['Vencido'],
                'Mora' => $k['Mora'],
                'Porcentaje' => $k['Porcentaje'],
                'CuotasPagadas' => $k['CuotasPagadas'],
                'CuotasTotal' => $k['CuotasTotal'],
                'Proxima' => $k['Proxima'],
                'Cuotas' => $cuotas,
                'Recibos' => $recibos,
            ];
        }
    }
    foreach ($tot as $k => $v) {
        $tot[$k] = round($v, 2);
    }
    return [
        'cliente' => implode(' / ', array_keys($clientes)),
        'identificacion' => ocultarIdent($_SESSION['ident'] ?? ''),
        'empresas' => array_values($empresas),
        'contratos' => $contratos,
        'totales' => $tot,
        'hoy' => date('Y-m-d'),
    ];
}

function datosRecibo(array $ids, int $idRecibo): array
{
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = pdo()->prepare(
        "SELECT r.IdRecibo, r.IdEmpresa, r.Serie, r.NoRecibo, r.FechaPago, r.Monto, r.MetodoPago, r.Referencia, r.NumeroFiscal, c.NoContrato
           FROM Recibo r JOIN Contrato c ON c.IdEmpresa = r.IdEmpresa AND c.IdContrato = r.IdContrato
          WHERE r.IdRecibo = ? AND r.Estado = 'EMITIDO' AND c.IdCliente IN ($in)"
    );
    $st->execute(array_merge([$idRecibo], $ids));
    $r = $st->fetch();
    if (!$r) {
        fallar('Recibo no encontrado.', 404);
    }
    $sd = pdo()->prepare(
        "SELECT d.Concepto, d.Monto, q.NoCuota FROM ReciboDetalle d LEFT JOIN Cuota q ON q.IdEmpresa = d.IdEmpresa AND q.IdCuota = d.IdCuota
          WHERE d.IdEmpresa = :e AND d.IdRecibo = :r ORDER BY q.NoCuota, d.IdDetalle"
    );
    $sd->execute([':e' => $r['IdEmpresa'], ':r' => $r['IdRecibo']]);
    $det = array_map(function ($x) {
        return ['Concepto' => $x['Concepto'], 'Monto' => (float) $x['Monto'], 'NoCuota' => $x['NoCuota'] === null ? null : (int) $x['NoCuota']];
    }, $sd->fetchAll());
    return [
        'Numero' => $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']),
        'Fecha' => $r['FechaPago'],
        'Monto' => (float) $r['Monto'],
        'Metodo' => $r['MetodoPago'],
        'Referencia' => $r['Referencia'],
        'NumeroFiscal' => $r['NumeroFiscal'],
        'NoContrato' => $r['NoContrato'],
        'Detalle' => $det,
    ];
}

function iniciarSesion(array $ids, string $ident): void
{
    $csrf = $_SESSION['csrf'];
    session_regenerate_id(true);
    $_SESSION = ['csrf' => $csrf, 'ids' => $ids, 'ident' => $ident, 'last' => time()];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tok = (string) ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals($_SESSION['csrf'], $tok)) {
        fallar('Solicitud no válida. Recargue la página.', 403);
    }
    $a = (string) ($_GET['a'] ?? '');

    try {
        if ($a === 'login') {
            $ident = normIdent(campo('ident', 40));
            if (strlen($ident) < 8) {
                fallar('Escriba su número de identidad completo.');
            }
            if (bloqueado($ident)) {
                fallar('Demasiados intentos. Espere 15 minutos e intente de nuevo.', 429);
            }
            $cand = array_filter(candidatos($ident), function ($c) {
                $st = pdo()->prepare("SELECT 1 FROM Contrato WHERE IdEmpresa = :e AND IdCliente = :c AND deleted_at IS NULL AND Estado IN ('ACTIVO','PAGADO') LIMIT 1");
                $st->execute([':e' => $c['IdEmpresa'], ':c' => $c['IdCliente']]);
                return (bool) $st->fetchColumn();
            });
            if (!$cand) {
                registrarFallo($ident);
                fallar('No encontramos contratos con esa identidad. Verifique el número o comuníquese con la empresa.', 404);
            }
            limpiarFallos($ident);
            iniciarSesion(array_map('intval', array_column($cand, 'IdCliente')), $ident);
            foreach ($cand as $c) {
                bitacora((int) $c['IdEmpresa'], 'PORTAL_LOGIN', (int) $c['IdCliente'], 'Consulta en el portal del cliente');
            }
            salir_json(['ok' => true]);
        }

        if ($a === 'datos') {
            $ids = requerirSesion();
            salir_json(['ok' => true, 'data' => datosPortal($ids)]);
        }

        if ($a === 'recibo') {
            $ids = requerirSesion();
            salir_json(['ok' => true, 'data' => datosRecibo($ids, (int) ($_POST['id'] ?? 0))]);
        }

        if ($a === 'reclamo') {
            $ids = requerirSesion();
            $tipo = strtoupper(campo('tipo', 10));
            $tipo = in_array($tipo, ['PAGO', 'SALDO', 'RECIBO', 'OTRO'], true) ? $tipo : 'OTRO';
            $msg = trim(campo('mensaje', 1000));
            $tel = trim(preg_replace('/[^\d+\- ]/', '', campo('telefono', 25)));
            if (preg_match_all('/./us', $msg) < 10) {
                fallar('Cuéntenos con un poco más de detalle (mínimo 10 letras).');
            }
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = pdo()->prepare("SELECT COUNT(*) FROM ReclamoPortal WHERE IdCliente IN ($in) AND created_at > ?");
            $st->execute(array_merge($ids, [ahora(-3600)]));
            if ((int) $st->fetchColumn() >= 3) {
                fallar('Ya envió varios reclamos en la última hora. Espere un momento o llame a la empresa.', 429);
            }
            $idc = (int) ($_POST['contrato'] ?? 0);
            $idProyecto = null;
            if ($idc > 0) {
                $st = pdo()->prepare(
                    "SELECT c.IdContrato, c.IdEmpresa, c.IdCliente, et.IdProyecto FROM Contrato c
                       JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
                       JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
                      WHERE c.IdContrato = ? AND c.deleted_at IS NULL AND c.IdCliente IN ($in)"
                );
                $st->execute(array_merge([$idc], $ids));
                $ct = $st->fetch();
                if (!$ct) {
                    fallar('Contrato no válido.');
                }
                $idEmpresa = (int) $ct['IdEmpresa'];
                $idCliente = (int) $ct['IdCliente'];
                $idProyecto = (int) $ct['IdProyecto'];
            } else {
                $st = pdo()->prepare('SELECT IdEmpresa, IdCliente FROM Cliente WHERE IdCliente = ?');
                $st->execute([$ids[0]]);
                $cl = $st->fetch();
                if (!$cl) {
                    fallar('Cliente no válido.');
                }
                $idEmpresa = (int) $cl['IdEmpresa'];
                $idCliente = (int) $cl['IdCliente'];
                $idc = 0;
            }
            $st = pdo()->prepare("SELECT TRIM(CONCAT(Nombres, ' ', Apellidos)) FROM Cliente WHERE IdCliente = ?");
            $st->execute([$idCliente]);
            $nombre = (string) $st->fetchColumn();
            pdo()->beginTransaction();
            pdo()->prepare('INSERT INTO ReclamoPortal (IdEmpresa, IdCliente, IdContrato, Tipo, Mensaje, Telefono, Ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$idEmpresa, $idCliente, $idc > 0 ? $idc : null, $tipo, $msg, $tel !== '' ? $tel : null, ip(), ahora()]);
            $idReclamo = (int) pdo()->lastInsertId();
            $base = "SELECT u.IdUsuario FROM Usuario u JOIN Rol r ON r.IdRol = u.IdRol WHERE u.IdEmpresa = ? AND u.Activo = 1 AND u.deleted_at IS NULL AND r.Codigo IN ('ADMIN','GERENTE','CAJERO')";
            $dest = [];
            if ($idProyecto) {
                $st = pdo()->prepare($base . ' AND (u.IdProyecto IS NULL OR u.IdProyecto = ?)');
                $st->execute([$idEmpresa, $idProyecto]);
                $dest = $st->fetchAll(PDO::FETCH_COLUMN);
            }
            if (!$dest) {
                $st = pdo()->prepare($base);
                $st->execute([$idEmpresa]);
                $dest = $st->fetchAll(PDO::FETCH_COLUMN);
            }
            $etiqueta = ['PAGO' => 'pago no reflejado', 'SALDO' => 'saldo', 'RECIBO' => 'recibo', 'OTRO' => 'consulta'][$tipo];
            $titulo = preg_match('/^.{0,120}/us', 'Reclamo de ' . $nombre . ' · ' . $etiqueta, $m) ? $m[0] : 'Reclamo de cliente';
            $ins = pdo()->prepare("INSERT INTO RecordatorioAviso (IdEmpresa, IdUsuario, IdRecordatorio, Titulo, FechaEvento, FechaAviso, Tipo, IdReclamo) VALUES (?, ?, NULL, ?, ?, ?, 'RECLAMO', ?)");
            foreach ($dest as $u) {
                $ins->execute([$idEmpresa, (int) $u, $titulo, ahora(), ahora(), $idReclamo]);
            }
            pdo()->commit();
            bitacora($idEmpresa, 'PORTAL_RECLAMO', $idCliente, 'Reclamo #' . $idReclamo . ' desde el portal (' . $tipo . ')');
            salir_json(['ok' => true, 'mensaje' => 'Recibimos su reclamo. La empresa se comunicará con usted.']);
        }

        if ($a === 'salir') {
            $csrf = $_SESSION['csrf'];
            $_SESSION = ['csrf' => $csrf];
            salir_json(['ok' => true]);
        }

        fallar('Acción no válida.', 400);
    } catch (InvalidArgumentException $e) {
        fallar($e->getMessage());
    } catch (Throwable $e) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        error_log('Cportal: ' . $e->getMessage());
        fallar('No se pudo completar la operación. Intente más tarde.', 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    http_response_code(405);
    exit;
}

$csrfPagina = $_SESSION['csrf'];
$conSesion = !empty($_SESSION['ids']) && (time() - (int) ($_SESSION['last'] ?? 0)) <= PORTAL_IDLE;
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Portal de clientes</title>
    <style>
        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            background: #eef2f7;
            color: #263238;
            font-size: 15px
        }

        .oculto {
            display: none !important
        }

        .wrap {
            max-width: 980px;
            margin: 0 auto;
            padding: 16px
        }

        .tarjeta {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(13, 71, 161, .08);
            padding: 20px;
            margin-bottom: 16px
        }

        .login {
            max-width: 420px;
            margin: 7vh auto 0
        }

        .login h1 {
            margin: 0 0 4px;
            font-size: 24px;
            color: #0d47a1
        }

        .login p.sub {
            margin: 0 0 18px;
            color: #607d8b
        }

        .tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 16px
        }

        .tabs button {
            flex: 1;
            padding: 10px;
            border: 0;
            border-radius: 8px;
            background: #e3eaf3;
            color: #37474f;
            font-weight: 600;
            cursor: pointer
        }

        .tabs button.act {
            background: #0d47a1;
            color: #fff
        }

        textarea {
            font-family: inherit;
            resize: vertical
        }

        label {
            display: block;
            font-size: 13px;
            color: #546e7a;
            margin: 12px 0 4px
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #b0bec5;
            border-radius: 8px;
            font-size: 16px;
            background: #fff
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid #1976d2;
            border-color: #1976d2
        }

        .btn {
            display: inline-block;
            padding: 12px 18px;
            border: 0;
            border-radius: 8px;
            background: #0d47a1;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer
        }

        .btn.bloque {
            width: 100%;
            margin-top: 18px
        }

        .btn.sec {
            background: #e3eaf3;
            color: #0d47a1
        }

        .btn:disabled {
            opacity: .6;
            cursor: wait
        }

        .msg {
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 14px
        }

        .msg.err {
            background: #ffebee;
            color: #b71c1c
        }

        .msg.ok {
            background: #e8f5e9;
            color: #1b5e20
        }

        .aviso {
            font-size: 12px;
            color: #78909c;
            margin-top: 16px;
            line-height: 1.5
        }

        .top {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px
        }

        .top img {
            height: 44px;
            border-radius: 6px
        }

        .top .t {
            flex: 1;
            min-width: 180px
        }

        .top h2 {
            margin: 0;
            font-size: 20px;
            color: #0d47a1
        }

        .top .s {
            color: #607d8b;
            font-size: 13px
        }

        .kpis {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 16px
        }

        .kpi {
            background: #fff;
            border-radius: 12px;
            padding: 16px;
            border-top: 4px solid #1976d2;
            box-shadow: 0 2px 10px rgba(13, 71, 161, .08)
        }

        .kpi small {
            display: block;
            color: #78909c;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: .5px
        }

        .kpi b {
            font-size: 24px
        }

        .kpi.rojo {
            border-color: #e53935
        }

        .kpi.rojo b {
            color: #c62828
        }

        .kpi.verde {
            border-color: #43a047
        }

        .kpi.verde b {
            color: #2e7d32
        }

        .cab {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            align-items: flex-start
        }

        .cab h3 {
            margin: 0;
            font-size: 18px
        }

        .cab .s {
            color: #607d8b;
            font-size: 13px
        }

        .chip {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            background: #e3f2fd;
            color: #0d47a1
        }

        .chip.pagado {
            background: #e8f5e9;
            color: #1b5e20
        }

        .barra {
            height: 10px;
            background: #e3eaf3;
            border-radius: 6px;
            overflow: hidden;
            margin: 14px 0 4px
        }

        .barra i {
            display: block;
            height: 100%;
            background: #43a047
        }

        .cifras {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin: 14px 0
        }

        .cifras div small {
            display: block;
            color: #78909c;
            font-size: 12px
        }

        .cifras div b {
            font-size: 16px
        }

        .cifras .rojo b {
            color: #c62828
        }

        .prox {
            background: #fff8e1;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 14px;
            margin-bottom: 10px
        }

        .acc {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 6px
        }

        .tablaw {
            overflow-x: auto;
            margin-top: 12px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px
        }

        th {
            text-align: left;
            color: #546e7a;
            font-size: 12px;
            text-transform: uppercase;
            padding: 8px 6px;
            border-bottom: 2px solid #e3eaf3;
            white-space: nowrap
        }

        td {
            padding: 9px 6px;
            border-bottom: 1px solid #eceff1;
            white-space: nowrap
        }

        .der {
            text-align: right
        }

        tr.venc td {
            background: #ffebee
        }

        tr.click {
            cursor: pointer
        }

        tr.click:hover td {
            background: #f5f9ff
        }

        .est {
            font-size: 12px;
            font-weight: 700
        }

        .est.PAGADA {
            color: #2e7d32
        }

        .est.PARCIAL {
            color: #ef6c00
        }

        .est.PENDIENTE {
            color: #607d8b
        }

        .est.VENCIDA {
            color: #c62828
        }

        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .5);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 10
        }

        .modal .caja {
            background: #fff;
            border-radius: 12px;
            padding: 22px;
            max-width: 440px;
            width: 100%;
            max-height: 90vh;
            overflow: auto
        }

        .modal h3 {
            margin: 0 0 10px;
            color: #0d47a1
        }

        .pie {
            text-align: center;
            color: #78909c;
            font-size: 12px;
            margin: 20px 0
        }

        .vacio {
            color: #90a4ae;
            text-align: center;
            padding: 14px
        }

        @media print {
            body {
                background: #fff
            }

            .top .acc,
            .acc,
            .btn,
            .modal {
                display: none !important
            }

            .tarjeta,
            .kpi {
                box-shadow: none;
                border: 1px solid #cfd8dc
            }

            .tablaw.plan {
                display: block !important
            }
        }
    </style>
</head>

<body>
    <div class="wrap">

        <div id="vLogin" class="login <?= $conSesion ? 'oculto' : '' ?>">
            <div class="tarjeta">
                <h1>Portal de clientes</h1>
                <p class="sub">Consulte su estado de cuenta, su plan de pagos y sus recibos.</p>
                <form id="fIngresar" autocomplete="off">
                    <label for="liIdent">Número de identidad</label>
                    <input id="liIdent" inputmode="numeric" maxlength="25" placeholder="0801-1990-00000" required autofocus>
                    <button class="btn bloque" type="submit">Consultar</button>
                </form>

                <div id="lgMsg"></div>
                <p class="aviso">Información confidencial. Si su identidad no aparece, comuníquese con la empresa.</p>
            </div>
        </div>

        <div id="vPortal" class="<?= $conSesion ? '' : 'oculto' ?>">
            <div class="top">
                <img id="pLogo" class="oculto" alt="">
                <div class="t">
                    <h2 id="pEmpresa">Portal de clientes</h2>
                    <div class="s" id="pCliente"></div>
                </div>
                <div class="acc">
                    <button class="btn sec" type="button" id="bReclamo">Hacer un reclamo</button>
                    <button class="btn sec" type="button" id="bImprimir">Imprimir</button>
                    <button class="btn" type="button" id="bSalir">Salir</button>
                </div>
            </div>
            <div id="pMsg"></div>
            <div class="kpis" id="pKpis"></div>
            <div id="pContratos"></div>
            <div class="tarjeta" id="pContacto"></div>
            <div class="pie">La información mostrada corresponde a la fecha de consulta y es solo informativa. Para pagos o aclaraciones comuníquese con la empresa.</div>
        </div>

    </div>

    <div id="mRecibo" class="modal oculto">
        <div class="caja">
            <h3 id="rTitulo">Recibo</h3>
            <div id="rCuerpo"></div>
            <div class="acc" style="margin-top:14px"><button class="btn sec" type="button" id="rCerrar">Cerrar</button></div>
        </div>
    </div>

    <div id="mReclamo" class="modal oculto">
        <div class="caja">
            <h3>Hacer un reclamo o consulta</h3>
            <form id="fReclamo" autocomplete="off">
                <label for="rcContrato">¿Sobre qué lote o vivienda?</label>
                <select id="rcContrato"></select>
                <label for="rcTipo">¿Qué ocurre?</label>
                <select id="rcTipo">
                    <option value="PAGO">Hice un pago y no aparece</option>
                    <option value="SALDO">Mi saldo o mis cuotas no son correctos</option>
                    <option value="RECIBO">Problema con un recibo</option>
                    <option value="OTRO">Otra consulta</option>
                </select>
                <label for="rcMensaje">Cuéntenos (fecha, monto, banco o referencia si fue un pago)</label>
                <textarea id="rcMensaje" rows="4" maxlength="1000" required></textarea>
                <label for="rcTel">Teléfono para comunicarnos con usted</label>
                <input id="rcTel" inputmode="tel" maxlength="25">
                <div id="rcMsg"></div>
                <div class="acc" style="margin-top:14px"><button class="btn" type="submit">Enviar</button><button class="btn sec" type="button" id="rcCerrar">Cancelar</button></div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            const CSRF = <?= json_encode($csrfPagina) ?>;
            const $ = id => document.getElementById(id);
            const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const L = n => 'L ' + Number(n || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            const F = s => {
                if (!s) return '';
                const p = String(s).slice(0, 10).split('-');
                return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : s;
            };
            const METODO = {
                EFECTIVO: 'Efectivo',
                TRANSFERENCIA: 'Transferencia',
                DEPOSITO: 'Depósito',
                CHEQUE: 'Cheque',
                TARJETA: 'Tarjeta'
            };
            const CONCEPTO = {
                PRIMA: 'Prima',
                CAPITAL: 'Capital',
                INTERES: 'Interés',
                MORA: 'Mora',
                ABONO_EXTRA: 'Abono extra'
            };
            const ESTADO = {
                ACTIVO: 'Activo',
                PAGADO: 'Pagado'
            };
            let hoy = '';

            function api(a, datos) {
                const fd = new FormData();
                Object.keys(datos || {}).forEach(k => fd.append(k, datos[k]));
                return fetch('Cportal.php?a=' + a, {
                        method: 'POST',
                        headers: {
                            'X-CSRF': CSRF
                        },
                        body: fd,
                        credentials: 'same-origin'
                    })
                    .then(r => r.json().catch(() => ({
                        ok: false,
                        error: 'Respuesta no válida.'
                    })).then(j => {
                        j._http = r.status;
                        return j;
                    }))
                    .catch(() => ({
                        ok: false,
                        error: 'Sin conexión con el servidor.'
                    }));
            }

            function aviso(el, texto, tipo) {
                el.innerHTML = texto ? '<div class="msg ' + (tipo || 'err') + '">' + esc(texto) + '</div>' : '';
            }

            function mostrarLogin(msg) {
                $('vPortal').classList.add('oculto');
                $('vLogin').classList.remove('oculto');
                aviso($('lgMsg'), msg || '', 'err');
            }

            function cargar() {
                api('datos').then(j => {
                    if (!j.ok) {
                        mostrarLogin(j.sesion === false ? j.error : j.error);
                        return;
                    }
                    pintar(j.data);
                    $('vLogin').classList.add('oculto');
                    $('vPortal').classList.remove('oculto');
                });
            }

            function pintar(d) {
                hoy = d.hoy;
                contratosCache = d.contratos;
                const e = d.empresas[0] || {};
                $('pEmpresa').textContent = d.empresas.length === 1 ? (e.Nombre || 'Portal de clientes') : 'Portal de clientes';
                $('pCliente').textContent = d.cliente + ' · Identidad ' + d.identificacion;
                const lg = $('pLogo');
                if (d.empresas.length === 1 && e.Logo && /^[\w\/.\-]+$/.test(e.Logo) && e.Logo.indexOf('..') < 0) {
                    lg.src = e.Logo;
                    lg.classList.remove('oculto');
                } else {
                    lg.classList.add('oculto');
                }
                const t = d.totales;
                $('pKpis').innerHTML =
                    '<div class="kpi"><small>Saldo pendiente</small><b>' + L(t.Saldo) + '</b></div>' +
                    '<div class="kpi ' + (t.Vencido > 0 ? 'rojo' : 'verde') + '"><small>Vencido a hoy</small><b>' + L(t.Vencido) + '</b></div>' +
                    '<div class="kpi verde"><small>Total pagado</small><b>' + L(t.Pagado) + '</b></div>';
                if (!d.contratos.length) {
                    $('pContratos').innerHTML = '<div class="tarjeta vacio">No encontramos contratos activos a su nombre.</div>';
                } else {
                    $('pContratos').innerHTML = d.contratos.map(contrato).join('');
                }
                $('pContacto').innerHTML = '<b>Contacto</b><div class="s" style="margin-top:6px;line-height:1.7">' + d.empresas.map(x =>
                    '<div><b>' + esc(x.RazonSocial || x.Nombre) + '</b>' + (x.Telefonos ? ' · Tel. ' + esc(x.Telefonos) : '') + (x.Correo ? ' · ' + esc(x.Correo) : '') + (x.Direccion ? '<br>' + esc(x.Direccion) : '') + '</div>').join('') + '</div>';
                document.querySelectorAll('[data-plan]').forEach(b => b.addEventListener('click', () => {
                    const w = $('plan' + b.dataset.plan);
                    w.classList.toggle('oculto');
                }));
                document.querySelectorAll('[data-pagos]').forEach(b => b.addEventListener('click', () => {
                    const w = $('pagos' + b.dataset.pagos);
                    w.classList.toggle('oculto');
                }));
                document.querySelectorAll('tr[data-recibo]').forEach(tr => tr.addEventListener('click', () => verRecibo(tr.dataset.recibo)));
            }

            function contrato(k, i) {
                const pend = k.Proxima ? '<div class="prox">Próxima cuota: <b>' + esc(k.Proxima.TipoCuota === 'PRIMA' ? 'Prima' : '#' + k.Proxima.NoCuota) + '</b> · vence <b>' + F(k.Proxima.Fecha) + '</b> · <b>' + L(k.Proxima.Total) + '</b></div>' : '';
                const planFilas = k.Cuotas.map(q => {
                    const venc = q.Estado !== 'PAGADA' && q.Fecha < hoy && q.Pendiente > 0;
                    const est = venc ? 'VENCIDA' : q.Estado;
                    const txt = {
                        PAGADA: 'Pagada',
                        PARCIAL: 'Parcial',
                        PENDIENTE: 'Pendiente',
                        VENCIDA: 'Vencida'
                    } [est] || est;
                    return '<tr class="' + (venc ? 'venc' : '') + '"><td>' + (q.Tipo === 'PRIMA' ? 'Prima' : q.No) + '</td><td>' + F(q.Fecha) + '</td><td class="der">' + L(q.Total) + '</td><td class="der">' + L(q.Pagado) + '</td><td class="der">' + L(q.Pendiente) + '</td><td><span class="est ' + est + '">' + txt + '</span></td></tr>';
                }).join('');
                const pagosFilas = k.Recibos.length ? k.Recibos.map(r =>
                        '<tr class="click" data-recibo="' + r.Id + '"><td>' + esc(r.Numero) + '</td><td>' + F(r.Fecha) + '</td><td>' + esc(METODO[r.Metodo] || r.Metodo) + '</td><td class="der">' + L(r.Monto) + '</td></tr>').join('') :
                    '<tr><td colspan="4" class="vacio">Aún no hay pagos registrados.</td></tr>';
                return '<div class="tarjeta">' +
                    '<div class="cab"><div><h3>' + esc(k.Inmueble) + '</h3><div class="s">' + esc(k.Proyecto) + ' · ' + esc(k.Etapa) + ' · Contrato ' + esc(k.NoContrato || '') + '</div></div>' +
                    '<span class="chip ' + (k.Estado === 'PAGADO' ? 'pagado' : '') + '">' + esc(ESTADO[k.Estado] || k.Estado) + '</span></div>' +
                    '<div class="barra"><i style="width:' + Math.max(0, Math.min(100, k.Porcentaje)) + '%"></i></div>' +
                    '<div class="s" style="color:#607d8b;font-size:13px">' + k.Porcentaje.toFixed(1) + '% pagado · ' + k.CuotasPagadas + ' de ' + k.CuotasTotal + ' cuotas</div>' +
                    '<div class="cifras"><div><small>Precio total</small><b>' + L(k.PrecioTotal) + '</b></div><div><small>Total pagado</small><b>' + L(k.Pagado) + '</b></div>' +
                    '<div><small>Saldo pendiente</small><b>' + L(k.Saldo) + '</b></div><div class="' + (k.Vencido > 0 ? 'rojo' : '') + '"><small>Vencido a hoy</small><b>' + L(k.Vencido) + '</b></div>' +
                    '<div><small>Valor de la cuota</small><b>' + L(k.ValorCuota) + '</b></div></div>' + pend +
                    '<div class="acc"><button class="btn sec" type="button" data-plan="' + i + '">Plan de pagos</button><button class="btn sec" type="button" data-pagos="' + i + '">Mis pagos</button></div>' +
                    '<div id="plan' + i + '" class="tablaw plan oculto"><table><thead><tr><th>Cuota</th><th>Vence</th><th class="der">Total</th><th class="der">Pagado</th><th class="der">Pendiente</th><th>Estado</th></tr></thead><tbody>' + planFilas + '</tbody></table></div>' +
                    '<div id="pagos' + i + '" class="tablaw plan oculto"><table><thead><tr><th>Recibo</th><th>Fecha</th><th>Método</th><th class="der">Monto</th></tr></thead><tbody>' + pagosFilas + '</tbody></table><div class="s" style="font-size:12px;color:#90a4ae;margin-top:6px">Toque un pago para ver su detalle.</div></div>' +
                    '</div>';
            }

            function verRecibo(id) {
                api('recibo', {
                    id: id
                }).then(j => {
                    if (!j.ok) {
                        if (j.sesion === false) {
                            mostrarLogin(j.error);
                        } else {
                            aviso($('pMsg'), j.error, 'err');
                        }
                        return;
                    }
                    const r = j.data;
                    $('rTitulo').textContent = 'Recibo ' + r.Numero;
                    const det = r.Detalle.map(x => '<tr><td>' + esc(CONCEPTO[x.Concepto] || x.Concepto) + (x.NoCuota !== null ? ' (cuota ' + x.NoCuota + ')' : '') + '</td><td class="der">' + L(x.Monto) + '</td></tr>').join('');
                    $('rCuerpo').innerHTML =
                        '<div style="line-height:1.8"><div>Fecha de pago: <b>' + F(r.Fecha) + '</b></div><div>Contrato: <b>' + esc(r.NoContrato || '') + '</b></div>' +
                        '<div>Método: <b>' + esc(METODO[r.Metodo] || r.Metodo) + '</b></div>' + (r.Referencia ? '<div>Referencia: <b>' + esc(r.Referencia) + '</b></div>' : '') +
                        (r.NumeroFiscal ? '<div>No. fiscal: <b>' + esc(r.NumeroFiscal) + '</b></div>' : '') + '</div>' +
                        '<div class="tablaw"><table><thead><tr><th>Concepto</th><th class="der">Monto</th></tr></thead><tbody>' + det + '<tr><td><b>Total</b></td><td class="der"><b>' + L(r.Monto) + '</b></td></tr></tbody></table></div>';
                    $('mRecibo').classList.remove('oculto');
                });
            }

            $('fIngresar').addEventListener('submit', ev => {
                ev.preventDefault();
                const b = ev.target.querySelector('button[type=submit]');
                b.disabled = true;
                api('login', {
                    ident: $('liIdent').value
                }).then(j => {
                    b.disabled = false;
                    if (!j.ok) {
                        aviso($('lgMsg'), j.error, 'err');
                        return;
                    }
                    cargar();
                });
            });

            let contratosCache = [];
            $('bReclamo').addEventListener('click', () => {
                $('rcContrato').innerHTML = '<option value="0">Consulta general</option>' + contratosCache.map(k => '<option value="' + k.Id + '">' + esc(k.Inmueble + ' · ' + k.Proyecto) + '</option>').join('');
                if (contratosCache.length === 1) $('rcContrato').value = String(contratosCache[0].Id);
                $('fReclamo').querySelectorAll('textarea,input').forEach(x => x.value = '');
                aviso($('rcMsg'), '');
                $('mReclamo').classList.remove('oculto');
            });
            $('rcCerrar').addEventListener('click', () => $('mReclamo').classList.add('oculto'));
            $('fReclamo').addEventListener('submit', ev => {
                ev.preventDefault();
                const b = ev.target.querySelector('button[type=submit]');
                b.disabled = true;
                api('reclamo', {
                    contrato: $('rcContrato').value,
                    tipo: $('rcTipo').value,
                    mensaje: $('rcMensaje').value,
                    telefono: $('rcTel').value
                }).then(j => {
                    b.disabled = false;
                    if (!j.ok) {
                        if (j.sesion === false) {
                            $('mReclamo').classList.add('oculto');
                            mostrarLogin(j.error);
                        } else {
                            aviso($('rcMsg'), j.error, 'err');
                        }
                        return;
                    }
                    $('mReclamo').classList.add('oculto');
                    aviso($('pMsg'), j.mensaje, 'ok');
                    setTimeout(() => aviso($('pMsg'), ''), 8000);
                });
            });

            $('bSalir').addEventListener('click', () => api('salir').then(() => {
                $('pContratos').innerHTML = '';
                $('pKpis').innerHTML = '';
                mostrarLogin('');
                $('liIdent').value = '';
            }));
            $('bImprimir').addEventListener('click', () => {
                document.querySelectorAll('.plan').forEach(x => x.classList.remove('oculto'));
                window.print();
            });
            $('rCerrar').addEventListener('click', () => $('mRecibo').classList.add('oculto'));
            <?php if ($conSesion): ?>cargar();
        <?php endif; ?>
        })();
    </script>
</body>

</html>