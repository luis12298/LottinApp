<?php
date_default_timezone_set('America/Tegucigalpa');
ini_set('display_errors', '0');

require_once __DIR__ . '/config/conexion.php';

const VP_IDLE = 1800;
const VP_MAX_FALLOS = 5;
const VP_MAX_FALLOS_IP = 15;
const VP_VENTANA = 900;
const VP_MAX_ZONAS = 3000;

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('VPORTAL');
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
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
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

function bitacora(?int $idEmpresa, string $accion, ?int $id, string $detalle): void
{
    try {
        pdo()->prepare("INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, NULL, :a, 'Vendedor', :r, :d, :ip)")
            ->execute([':e' => $idEmpresa, ':a' => $accion, ':r' => $id, ':d' => substr($detalle, 0, 500), ':ip' => ip()]);
    } catch (Throwable $e) {
    }
}

function bloqueado(string $ident): bool
{
    $desde = ahora(-VP_VENTANA);
    $st = pdo()->prepare('SELECT COUNT(*) FROM PortalIntento WHERE Ident = :i AND Fecha > :d');
    $st->execute([':i' => $ident, ':d' => $desde]);
    if ((int) $st->fetchColumn() >= VP_MAX_FALLOS) {
        return true;
    }
    $st = pdo()->prepare('SELECT COUNT(*) FROM PortalIntento WHERE Ip = :p AND Fecha > :d');
    $st->execute([':p' => ip(), ':d' => $desde]);
    return (int) $st->fetchColumn() >= VP_MAX_FALLOS_IP;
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

function vendedoresHabilitados(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = pdo()->prepare(
        "SELECT v.IdVendedor, v.IdEmpresa, v.Nombre, e.Nombre AS Empresa, e.Logo, e.Telefonos, e.PortalVendedoresPrecio AS Precio, e.PortalVendedoresVaraMin AS VaraMin
           FROM Vendedor v JOIN Empresa e ON e.IdEmpresa = v.IdEmpresa
          WHERE v.IdVendedor IN ($in) AND v.Activo = 1 AND v.deleted_at IS NULL AND e.PortalVendedores = 1"
    );
    $st->execute($ids);
    return $st->fetchAll();
}

function requerirSesion(): array
{
    $ids = $_SESSION['ids'] ?? null;
    $ok = is_array($ids) && $ids && (time() - (int) ($_SESSION['last'] ?? 0)) <= VP_IDLE;
    $vend = $ok ? vendedoresHabilitados(array_map('intval', $ids)) : [];
    if (!$vend) {
        $csrf = $_SESSION['csrf'];
        $_SESSION = ['csrf' => $csrf];
        return [];
    }
    $_SESSION['last'] = time();
    return $vend;
}

function exigirSesion(): array
{
    $v = requerirSesion();
    if (!$v) {
        salir_json(['ok' => false, 'error' => 'Su sesión terminó o el acceso fue deshabilitado. Ingrese de nuevo.', 'sesion' => false], 401);
    }
    return $v;
}

function empresaDe(array $vend, int $idEmpresa): array
{
    foreach ($vend as $v) {
        if ((int) $v['IdEmpresa'] === $idEmpresa) {
            return $v;
        }
    }
    return [];
}

function empresasMapa(array $vend): array
{
    $m = [];
    foreach ($vend as $v) {
        $m[(int) $v['IdEmpresa']] = (bool) $v['Precio'];
    }
    return $m;
}

const SQL_ESTADO = "CASE
    WHEN i.EstadoComercial IN ('VENDIDO','FINANCIADO','PAGADO') OR i.SituacionAdmin = 'VENDIDO' THEN 'VENDIDO'
    WHEN i.EstadoComercial = 'RETIRADO' OR i.SituacionAdmin = 'NO_DISPONIBLE' THEN 'NO_DISPONIBLE'
    WHEN i.EstadoComercial = 'RESERVADO' OR i.SituacionAdmin = 'APARTADO' THEN 'APARTADO'
    ELSE 'DISPONIBLE' END";

function datosInicio(array $vend): array
{
    $emp = empresasMapa($vend);
    $ids = array_keys($emp);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = pdo()->prepare("SELECT IdProyecto, IdEmpresa, Nombre, Ubicacion FROM Proyecto WHERE IdEmpresa IN ($in) AND Estado = 'ACTIVO' AND deleted_at IS NULL ORDER BY Nombre");
    $st->execute($ids);
    $proy = [];
    foreach ($st->fetchAll() as $p) {
        $proy[(int) $p['IdProyecto']] = ['IdProyecto' => (int) $p['IdProyecto'], 'Nombre' => $p['Nombre'], 'Ubicacion' => (string) $p['Ubicacion'], 'Empresa' => (int) $p['IdEmpresa'], 'etapas' => []];
    }
    if ($proy) {
        $pin = implode(',', array_fill(0, count($proy), '?'));
        $st = pdo()->prepare(
            "SELECT e.IdEtapa, e.IdProyecto, e.Nombre, e.Descripcion, e.PlanoArchivo, e.PlanoAncho, e.PlanoAlto, e.PlanoActualizado,
                    " . SQL_ESTADO . " AS Est, COUNT(i.IdInmueble) AS N
               FROM Etapa e LEFT JOIN Inmueble i ON i.IdEtapa = e.IdEtapa AND i.IdEmpresa = e.IdEmpresa AND i.deleted_at IS NULL
              WHERE e.IdProyecto IN ($pin) AND e.Estado = 'ACTIVA' AND e.deleted_at IS NULL
              GROUP BY e.IdEtapa, Est ORDER BY e.Nombre"
        );
        $st->execute(array_keys($proy));
        $et = [];
        foreach ($st->fetchAll() as $r) {
            $id = (int) $r['IdEtapa'];
            if (!isset($et[$id])) {
                $tiene = (bool) preg_match('/^plano_\d+_\d+_[a-f0-9]{12}\.(png|jpg|webp)$/', (string) $r['PlanoArchivo']);
                $et[$id] = [
                    'IdEtapa' => $id,
                    'IdProyecto' => (int) $r['IdProyecto'],
                    'Nombre' => $r['Nombre'],
                    'Descripcion' => (string) $r['Descripcion'],
                    'tienePlano' => $tiene,
                    'version' => $tiene && $r['PlanoActualizado'] ? strtotime($r['PlanoActualizado']) : 0,
                    'conteo' => ['DISPONIBLE' => 0, 'APARTADO' => 0, 'VENDIDO' => 0, 'NO_DISPONIBLE' => 0],
                ];
            }
            if ($r['Est'] !== null && (int) $r['N'] > 0) {
                $et[$id]['conteo'][$r['Est']] = (int) $r['N'];
            }
        }
        foreach ($et as $e) {
            $proy[$e['IdProyecto']]['etapas'][] = $e;
        }
    }
    $nombres = array_values(array_unique(array_column($vend, 'Nombre')));
    $empresas = [];
    foreach ($vend as $v) {
        $empresas[(int) $v['IdEmpresa']] = ['IdEmpresa' => (int) $v['IdEmpresa'], 'Nombre' => $v['Empresa'], 'Logo' => (string) $v['Logo'], 'Telefonos' => (string) $v['Telefonos']];
    }
    return ['vendedor' => implode(' / ', $nombres), 'empresas' => array_values($empresas), 'proyectos' => array_values($proy)];
}

function etapaPermitida(array $vend, int $idEtapa): ?array
{
    $emp = empresasMapa($vend);
    $st = pdo()->prepare(
        "SELECT e.IdEtapa, e.IdEmpresa, e.Nombre, e.PlanoArchivo, e.PlanoAncho, e.PlanoAlto, pr.Nombre AS Proyecto
           FROM Etapa e JOIN Proyecto pr ON pr.IdEmpresa = e.IdEmpresa AND pr.IdProyecto = e.IdProyecto
          WHERE e.IdEtapa = ? AND e.Estado = 'ACTIVA' AND e.deleted_at IS NULL AND pr.Estado = 'ACTIVO' AND pr.deleted_at IS NULL"
    );
    $st->execute([$idEtapa]);
    $e = $st->fetch();
    return $e && isset($emp[(int) $e['IdEmpresa']]) ? $e : null;
}

function datosEtapa(array $vend, int $idEtapa): array
{
    $e = etapaPermitida($vend, $idEtapa);
    if (!$e) {
        fallar('Etapa no disponible.', 404);
    }
    $precio = empresasMapa($vend)[(int) $e['IdEmpresa']];
    $st = pdo()->prepare(
        "SELECT i.IdInmueble, i.TipoInmueble, i.Bloque, i.Codigo, i.AreaM2, i.AreaV2, i.PrecioVenta, i.Observaciones, i.Caracteristicas, i.PlanoZona,
                " . SQL_ESTADO . " AS Estado, v.AreaConstruccionM2, v.Habitaciones, v.Banos, v.Niveles, v.Parqueos, v.ModeloCasa, v.Acabados
           FROM Inmueble i LEFT JOIN InmuebleVivienda v ON v.IdInmueble = i.IdInmueble
          WHERE i.IdEtapa = :et AND i.IdEmpresa = :e AND i.deleted_at IS NULL
          ORDER BY i.Bloque, CAST(i.Codigo AS UNSIGNED), i.Codigo LIMIT " . VP_MAX_ZONAS
    );
    $st->execute([':et' => $idEtapa, ':e' => $e['IdEmpresa']]);
    $lista = [];
    foreach ($st->fetchAll() as $r) {
        $car = [];
        $j = $r['Caracteristicas'] !== null && $r['Caracteristicas'] !== '' ? json_decode($r['Caracteristicas'], true) : null;
        if (is_array($j)) {
            foreach ($j as $k => $v) {
                $car[] = ['k' => (string) $k, 'v' => (string) $v];
            }
        }
        $z = $r['PlanoZona'] !== null && $r['PlanoZona'] !== '' ? json_decode($r['PlanoZona'], true) : null;
        $viv = null;
        if ($r['TipoInmueble'] === 'VIVIENDA') {
            $viv = [
                'Construccion' => $r['AreaConstruccionM2'] === null ? null : (float) $r['AreaConstruccionM2'],
                'Habitaciones' => $r['Habitaciones'],
                'Banos' => $r['Banos'],
                'Niveles' => $r['Niveles'],
                'Parqueos' => $r['Parqueos'],
                'Modelo' => (string) $r['ModeloCasa'],
                'Acabados' => (string) $r['Acabados'],
            ];
        }
        $lista[] = [
            'Id' => (int) $r['IdInmueble'],
            'Tipo' => $r['TipoInmueble'],
            'Bloque' => (string) $r['Bloque'],
            'Codigo' => (string) $r['Codigo'],
            'AreaM2' => $r['AreaM2'] === null ? null : (float) $r['AreaM2'],
            'AreaV2' => $r['AreaV2'] === null ? null : (float) $r['AreaV2'],
            'Precio' => $precio ? (float) $r['PrecioVenta'] : null,
            'Estado' => $r['Estado'],
            'Descripcion' => (string) $r['Observaciones'],
            'Caracteristicas' => $car,
            'Vivienda' => $viv,
            'zona' => is_array($z) ? $z : null,
        ];
    }
    $tiene = (bool) preg_match('/^plano_\d+_\d+_[a-f0-9]{12}\.(png|jpg|webp)$/', (string) $e['PlanoArchivo']);
    return [
        'etapa' => ['IdEtapa' => (int) $e['IdEtapa'], 'Nombre' => $e['Nombre'], 'Proyecto' => $e['Proyecto'], 'tienePlano' => $tiene, 'ancho' => $tiene ? (int) $e['PlanoAncho'] : null, 'alto' => $tiene ? (int) $e['PlanoAlto'] : null],
        'precio' => $precio,
        'varaMin' => (float) (empresaDe($vend, (int) $e['IdEmpresa'])['VaraMin'] ?? 0),
        'empresa' => (string) (empresaDe($vend, (int) $e['IdEmpresa'])['Empresa'] ?? ''),
        'inmuebles' => $lista,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['plano'])) {
    $vend = requerirSesion();
    if (!$vend) {
        http_response_code(401);
        exit;
    }
    $e = etapaPermitida($vend, (int) $_GET['plano']);
    $nombre = $e ? (string) $e['PlanoArchivo'] : '';
    if (!$e || !preg_match('/^plano_\d+_\d+_[a-f0-9]{12}\.(png|jpg|webp)$/', $nombre) || !is_file(__DIR__ . '/images/planos/' . $nombre)) {
        http_response_code(404);
        exit;
    }
    $ruta = __DIR__ . '/images/planos/' . $nombre;
    $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
    session_write_close();
    header_remove('Cache-Control');
    header('Cache-Control: private, max-age=600');
    header('Content-Type: ' . ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][$ext]);
    header('Content-Length: ' . filesize($ruta));
    readfile($ruta);
    exit;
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
            if (strlen($ident) < 6) {
                fallar('Escriba su número de identidad completo.');
            }
            $clave = 'V' . $ident;
            if (bloqueado($clave)) {
                fallar('Demasiados intentos. Espere 15 minutos e intente de nuevo.', 429);
            }
            $st = pdo()->prepare(
                "SELECT v.IdVendedor, v.IdEmpresa FROM Vendedor v JOIN Empresa e ON e.IdEmpresa = v.IdEmpresa
                  WHERE v.Activo = 1 AND v.deleted_at IS NULL AND e.PortalVendedores = 1
                    AND REPLACE(REPLACE(REPLACE(v.Identificacion, '-', ''), ' ', ''), '.', '') = :i"
            );
            $st->execute([':i' => $ident]);
            $filas = $st->fetchAll();
            if (!$filas) {
                registrarFallo($clave);
                fallar('No encontramos un vendedor habilitado con esa identidad. Verifique el número o comuníquese con la empresa.', 404);
            }
            limpiarFallos($clave);
            $csrf = $_SESSION['csrf'];
            session_regenerate_id(true);
            $_SESSION = ['csrf' => $csrf, 'ids' => array_map('intval', array_column($filas, 'IdVendedor')), 'last' => time()];
            foreach ($filas as $f) {
                bitacora((int) $f['IdEmpresa'], 'PORTAL_VENDEDOR', (int) $f['IdVendedor'], 'Ingreso al portal de vendedores');
            }
            salir_json(['ok' => true]);
        }

        if ($a === 'datos') {
            $vend = exigirSesion();
            salir_json(['ok' => true, 'data' => datosInicio($vend)]);
        }

        if ($a === 'etapa') {
            $vend = exigirSesion();
            salir_json(['ok' => true, 'data' => datosEtapa($vend, (int) ($_POST['id'] ?? 0))]);
        }

        if ($a === 'salir') {
            $csrf = $_SESSION['csrf'];
            $_SESSION = ['csrf' => $csrf];
            salir_json(['ok' => true]);
        }

        fallar('Acción no válida.', 400);
    } catch (Throwable $e) {
        error_log('Vportal: ' . $e->getMessage());
        fallar('No se pudo completar la operación. Intente más tarde.', 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    http_response_code(405);
    exit;
}

$csrfPagina = $_SESSION['csrf'];
$conSesion = (bool) requerirSesion();
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Portal de vendedores</title>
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
            max-width: 1100px;
            margin: 0 auto;
            padding: 16px
        }

        .tarjeta {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(13, 71, 161, .08);
            padding: 18px;
            margin-bottom: 16px
        }

        .login {
            max-width: 420px;
            margin: 8vh auto 0
        }

        .login h1 {
            margin: 0 0 4px;
            font-size: 24px;
            color: #00695c
        }

        .login p.sub {
            margin: 0 0 18px;
            color: #607d8b
        }

        label {
            display: block;
            font-size: 13px;
            color: #546e7a;
            margin: 12px 0 4px
        }

        input,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #b0bec5;
            border-radius: 8px;
            font-size: 16px;
            background: #fff;
            font-family: inherit
        }

        input:focus,
        select:focus {
            outline: 2px solid #00897b;
            border-color: #00897b
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border: 0;
            border-radius: 8px;
            background: #00695c;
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
            background: #e0f2f1;
            color: #00695c
        }

        .btn:disabled {
            opacity: .6;
            cursor: wait
        }

        .msg {
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 14px;
            background: #ffebee;
            color: #b71c1c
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
            margin-bottom: 14px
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
            color: #00695c
        }

        .top .s {
            color: #607d8b;
            font-size: 13px
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 12px
        }

        .card-et {
            background: #fff;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .06);
            cursor: pointer;
            border-top: 4px solid #00897b
        }

        .card-et:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, .12)
        }

        .card-et h4 {
            margin: 0 0 2px
        }

        .card-et .s {
            color: #78909c;
            font-size: 13px
        }

        .conteo {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 10px
        }

        .pill {
            display: inline-block;
            border-radius: 12px;
            padding: 2px 10px;
            font-size: 12px;
            font-weight: 700
        }

        .pill.DISPONIBLE {
            background: #e8f5e9;
            color: #1b5e20
        }

        .pill.APARTADO {
            background: #fff8e1;
            color: #e65100
        }

        .pill.VENDIDO {
            background: #ffebee;
            color: #b71c1c
        }

        .pill.NO_DISPONIBLE {
            background: #eceff1;
            color: #546e7a
        }

        h3.proy {
            margin: 22px 0 8px;
            color: #37474f
        }

        h3.proy small {
            color: #78909c;
            font-weight: 400;
            font-size: 13px
        }

        .barra {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
            margin-bottom: 12px
        }

        .chip {
            cursor: pointer;
            border: 1px solid #cfd8dc;
            background: #fff;
            border-radius: 16px;
            padding: 5px 14px;
            font-size: 13px
        }

        .chip.act {
            background: #00695c;
            color: #fff;
            border-color: #00695c
        }

        .vista {
            display: flex;
            gap: 6px
        }

        .tablaw {
            overflow-x: auto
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
            border-bottom: 2px solid #e0f2f1;
            white-space: nowrap
        }

        td {
            padding: 9px 6px;
            border-bottom: 1px solid #eceff1
        }

        tr.click {
            cursor: pointer
        }

        tr.click:hover td {
            background: #f1f8f7
        }

        .der {
            text-align: right;
            white-space: nowrap
        }

        .planow {
            position: relative;
            width: 100%;
            background: #fafafa;
            border: 1px solid #cfd8dc;
            border-radius: 8px;
            overflow: hidden
        }

        .planow img {
            display: block;
            width: 100%;
            height: auto
        }

        .planow svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%
        }

        .planow polygon {
            stroke-width: 2;
            fill-opacity: .42;
            cursor: pointer;
            vector-effect: non-scaling-stroke
        }

        .planow polygon:hover {
            fill-opacity: .7
        }

        .planow polygon.DISPONIBLE {
            fill: #43a047;
            stroke: #1b5e20
        }

        .planow polygon.APARTADO {
            fill: #fb8c00;
            stroke: #e65100
        }

        .planow polygon.VENDIDO {
            fill: #e53935;
            stroke: #b71c1c
        }

        .planow polygon.NO_DISPONIBLE {
            fill: #78909c;
            stroke: #455a64
        }

        .planow polygon.sel {
            stroke: #000;
            stroke-width: 4;
            fill-opacity: .8
        }

        .leyenda {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin: 8px 0;
            font-size: 13px;
            color: #546e7a
        }

        .leyenda i {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 3px;
            margin-right: 4px;
            vertical-align: -1px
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
            max-width: 480px;
            width: 100%;
            max-height: 90vh;
            overflow: auto
        }

        .modal h3 {
            margin: 0 0 6px;
            color: #00695c
        }

        .dato {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 6px 0;
            border-bottom: 1px solid #eceff1;
            font-size: 14px
        }

        .dato span {
            color: #78909c
        }

        .desc {
            background: #f1f8f7;
            border-radius: 8px;
            padding: 10px 12px;
            margin: 10px 0;
            white-space: pre-line;
            font-size: 14px
        }

        .vacio {
            color: #90a4ae;
            text-align: center;
            padding: 20px
        }

        .pie {
            text-align: center;
            color: #78909c;
            font-size: 12px;
            margin: 20px 0
        }

        .acc {
            display: flex;
            gap: 8px;
            flex-wrap: wrap
        }

        .cot {
            background: #f1f8f7;
            border: 1px solid #b2dfdb;
            border-radius: 10px;
            padding: 12px;
            margin-top: 12px
        }

        .cot h4 {
            margin: 0 0 8px;
            color: #00695c
        }

        .cot .fila {
            display: flex;
            gap: 10px;
            align-items: center;
            margin: 6px 0;
            flex-wrap: wrap
        }

        .cot .fila label {
            margin: 0;
            flex: 1 1 120px
        }

        .cot .fila select,
        .cot .fila input[type=text] {
            flex: 1 1 140px;
            padding: 8px
        }

        .cot .res {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 14px
        }

        .cot .res b.g {
            color: #00695c;
            font-size: 18px
        }

        .cot .nota {
            font-size: 12px;
            color: #78909c;
            margin-top: 6px
        }
    </style>
</head>

<body>
    <div class="wrap">

        <div id="vLogin" class="login <?= $conSesion ? 'oculto' : '' ?>">
            <div class="tarjeta">
                <h1>Portal de vendedores</h1>
                <p class="sub">Consulte los lotes y viviendas, sus descripciones y el plano.</p>
                <form id="fIngresar" autocomplete="off">
                    <label for="liIdent">Número de identidad</label>
                    <input id="liIdent" inputmode="numeric" maxlength="25" placeholder="0801-1990-00000" required autofocus>
                    <button class="btn bloque" type="submit">Ingresar</button>
                </form>
                <div id="lgMsg"></div>
                <p class="aviso">Acceso solo para vendedores registrados en la empresa. Si no puede entrar, comuníquese con la administración.</p>
            </div>
        </div>

        <div id="vPortal" class="<?= $conSesion ? '' : 'oculto' ?>">
            <div class="top">
                <img id="pLogo" class="oculto" alt="">
                <div class="t">
                    <h2 id="pEmpresa">Portal de vendedores</h2>
                    <div class="s" id="pVendedor"></div>
                </div>
                <div class="acc">
                    <button class="btn sec oculto" type="button" id="bVolver">← Proyectos</button>
                    <button class="btn" type="button" id="bSalir">Salir</button>
                </div>
            </div>

            <div id="sInicio"></div>

            <div id="sEtapa" class="oculto">
                <div class="tarjeta">
                    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
                        <div>
                            <h3 id="eTitulo" style="margin:0"></h3>
                            <div class="s" id="eSub" style="color:#78909c;font-size:13px"></div>
                        </div>
                        <div class="vista"><button class="chip act" type="button" id="vLista">Lista</button><button class="chip" type="button" id="vPlano">Plano</button></div>
                    </div>
                    <div class="barra" style="margin-top:12px">
                        <span class="chip act" data-f="">Todos</span>
                        <span class="chip" data-f="DISPONIBLE">Disponibles</span>
                        <span class="chip" data-f="APARTADO">Apartados</span>
                        <span class="chip" data-f="VENDIDO">Vendidos</span>
                        <input id="eBuscar" placeholder="Buscar bloque o número" style="max-width:220px;padding:8px" autocomplete="off">
                    </div>
                    <div id="eLista" class="tablaw"></div>
                    <div id="ePlano" class="oculto">
                        <div class="leyenda"><span><i style="background:#43a047"></i>Disponible</span><span><i style="background:#fb8c00"></i>Apartado</span><span><i style="background:#e53935"></i>Vendido</span><span><i style="background:#78909c"></i>No disponible</span></div>
                        <div class="planow" id="planoCaja"></div>
                    </div>
                </div>
            </div>

            <div class="pie">La disponibilidad se muestra a la fecha de consulta. Confirme siempre con la administración antes de ofrecer un lote.</div>
        </div>
    </div>

    <div id="mInm" class="modal oculto">
        <div class="caja">
            <h3 id="iTitulo"></h3>
            <div id="iCuerpo"></div>
            <div class="acc" style="margin-top:14px"><button class="btn sec oculto" type="button" id="iPlano">Ver en el plano</button><button class="btn sec" type="button" id="iCerrar">Cerrar</button></div>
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
            const N = n => n == null ? '' : Number(n).toLocaleString('en-US', {
                maximumFractionDigits: 2
            });
            const EST = {
                DISPONIBLE: 'Disponible',
                APARTADO: 'Apartado',
                VENDIDO: 'Vendido',
                NO_DISPONIBLE: 'No disponible'
            };
            let INI = null,
                ET = null,
                filtro = '',
                vista = 'lista',
                seleccion = 0,
                tipoPlano = null;

            function api(a, datos) {
                const fd = new FormData();
                Object.keys(datos || {}).forEach(k => fd.append(k, datos[k]));
                return fetch('Vportal.php?a=' + a, {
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

            function mostrarLogin(msg) {
                $('vPortal').classList.add('oculto');
                $('vLogin').classList.remove('oculto');
                $('lgMsg').innerHTML = msg ? '<div class="msg">' + esc(msg) + '</div>' : '';
            }

            function errorApi(j) {
                if (j.sesion === false) {
                    mostrarLogin(j.error);
                    return true;
                }
                return false;
            }

            function cargar() {
                api('datos').then(j => {
                    if (!j.ok) {
                        mostrarLogin(j.error);
                        return;
                    }
                    INI = j.data;
                    pintarInicio();
                    $('vLogin').classList.add('oculto');
                    $('vPortal').classList.remove('oculto');
                    irInicio();
                });
            }

            function irInicio() {
                $('sEtapa').classList.add('oculto');
                $('sInicio').classList.remove('oculto');
                $('bVolver').classList.add('oculto');
            }

            function pintarInicio() {
                const e = INI.empresas[0] || {};
                $('pEmpresa').textContent = INI.empresas.length === 1 ? (e.Nombre || 'Portal de vendedores') : 'Portal de vendedores';
                $('pVendedor').textContent = 'Vendedor: ' + INI.vendedor;
                const lg = $('pLogo');
                if (INI.empresas.length === 1 && e.Logo && /^[\w\/.\-]+$/.test(e.Logo) && e.Logo.indexOf('..') < 0) {
                    lg.src = e.Logo;
                    lg.classList.remove('oculto');
                } else {
                    lg.classList.add('oculto');
                }
                if (!INI.proyectos.length) {
                    $('sInicio').innerHTML = '<div class="tarjeta vacio">No hay proyectos activos para mostrar.</div>';
                    return;
                }
                $('sInicio').innerHTML = INI.proyectos.map(p =>
                    '<h3 class="proy">' + esc(p.Nombre) + (p.Ubicacion ? ' <small>· ' + esc(p.Ubicacion) + '</small>' : '') + '</h3><div class="grid">' +
                    (p.etapas.length ? p.etapas.map(et => '<div class="card-et" data-et="' + et.IdEtapa + '"><h4>' + esc(et.Nombre) + '</h4><div class="s">' + esc(et.Descripcion || (et.tienePlano ? 'Con plano' : '')) + '</div><div class="conteo">' + ['DISPONIBLE', 'APARTADO', 'VENDIDO'].map(k => '<span class="pill ' + k + '">' + et.conteo[k] + ' ' + EST[k].toLowerCase() + (et.conteo[k] === 1 ? '' : 's') + '</span>').join('') + '</div></div>').join('') : '<div class="vacio">Sin etapas activas.</div>') + '</div>').join('');
                document.querySelectorAll('[data-et]').forEach(c => c.addEventListener('click', () => abrirEtapa(parseInt(c.dataset.et, 10))));
            }

            function abrirEtapa(id) {
                api('etapa', {
                    id: id
                }).then(j => {
                    if (!j.ok) {
                        if (!errorApi(j)) alert(j.error);
                        return;
                    }
                    ET = j.data;
                    filtro = '';
                    vista = 'lista';
                    seleccion = 0;
                    $('eBuscar').value = '';
                    $('eTitulo').textContent = ET.etapa.Nombre;
                    $('eSub').textContent = ET.etapa.Proyecto + ' · ' + ET.inmuebles.length + ' lotes y viviendas';
                    $('vPlano').classList.toggle('oculto', !ET.etapa.tienePlano);
                    document.querySelectorAll('.barra [data-f]').forEach(c => c.classList.toggle('act', c.dataset.f === ''));
                    $('sInicio').classList.add('oculto');
                    $('sEtapa').classList.remove('oculto');
                    $('bVolver').classList.remove('oculto');
                    cambiarVista('lista');
                });
            }

            function filtrados() {
                const q = $('eBuscar').value.trim().toLowerCase();
                return ET.inmuebles.filter(i => (!filtro || i.Estado === filtro) && (!q || (i.Bloque + ' ' + i.Codigo + ' ' + (i.Bloque ? i.Bloque + '-' : '') + i.Codigo).toLowerCase().indexOf(q) >= 0));
            }

            const nombreInm = i => (i.Tipo === 'LOTE' ? 'Lote ' : 'Vivienda ') + (i.Bloque ? i.Bloque + '-' : '') + i.Codigo;

            function pintarLista() {
                const f = filtrados();
                if (!f.length) {
                    $('eLista').innerHTML = '<div class="vacio">No hay resultados.</div>';
                    return;
                }
                $('eLista').innerHTML = '<table><thead><tr><th>Lote</th><th class="der">Área m²</th><th class="der">Área v²</th>' + (ET.precio ? '<th class="der">Precio</th>' : '') + '<th>Estado</th></tr></thead><tbody>' +
                    f.map(i => '<tr class="click" data-i="' + i.Id + '"><td><b>' + esc(nombreInm(i)) + '</b></td><td class="der">' + N(i.AreaM2) + '</td><td class="der">' + N(i.AreaV2) + '</td>' +
                        (ET.precio ? '<td class="der">' + L(i.Precio) + '</td>' : '') + '<td><span class="pill ' + i.Estado + '">' + EST[i.Estado] + '</span></td></tr>').join('') + '</tbody></table>';
                document.querySelectorAll('tr[data-i]').forEach(tr => tr.addEventListener('click', () => detalle(parseInt(tr.dataset.i, 10))));
            }

            function pintarPlano() {
                const caja = $('planoCaja');
                const W = ET.etapa.ancho,
                    H = ET.etapa.alto;
                const fs = Math.max(12, Math.round(W / 40));
                const f = new Set(filtrados().map(i => i.Id));
                let poly = '';
                ET.inmuebles.forEach(i => {
                    if (!i.zona || !f.has(i.Id)) return;
                    const pts = i.zona.map(p => (p[0] * W).toFixed(1) + ',' + (p[1] * H).toFixed(1)).join(' ');
                    const cx = i.zona.reduce((a, p) => a + p[0], 0) / i.zona.length * W,
                        cy = i.zona.reduce((a, p) => a + p[1], 0) / i.zona.length * H;
                    poly += '<polygon class="' + i.Estado + (i.Id === seleccion ? ' sel' : '') + '" data-i="' + i.Id + '" points="' + pts + '"></polygon>' +
                        '<text x="' + cx.toFixed(1) + '" y="' + cy.toFixed(1) + '" font-size="' + fs + '" text-anchor="middle" dominant-baseline="middle" fill="#000" style="pointer-events:none;font-weight:700">' + esc(i.Codigo) + '</text>';
                });
                caja.innerHTML = '<img alt="Plano" src="Vportal.php?plano=' + ET.etapa.IdEtapa + '"><svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="xMidYMid meet">' + poly + '</svg>';
                caja.querySelectorAll('polygon').forEach(p => p.addEventListener('click', () => detalle(parseInt(p.dataset.i, 10), true)));
            }

            function cambiarVista(v) {
                vista = v;
                $('vLista').classList.toggle('act', v === 'lista');
                $('vPlano').classList.toggle('act', v === 'plano');
                $('eLista').classList.toggle('oculto', v !== 'lista');
                $('ePlano').classList.toggle('oculto', v !== 'plano');
                if (v === 'lista') pintarLista();
                else pintarPlano();
            }

            function detalle(id, desdePlano) {
                const i = ET.inmuebles.find(x => x.Id === id);
                if (!i) return;
                seleccion = id;
                $('iTitulo').textContent = nombreInm(i);
                const d = (k, v) => v === null || v === undefined || v === '' ? '' : '<div class="dato"><span>' + esc(k) + '</span><b>' + esc(v) + '</b></div>';
                let h = '<div style="margin-bottom:6px"><span class="pill ' + i.Estado + '">' + EST[i.Estado] + '</span> <span style="color:#78909c;font-size:13px">' + esc(ET.etapa.Proyecto + ' · ' + ET.etapa.Nombre) + '</span></div>' +
                    d('Área', i.AreaM2 != null ? N(i.AreaM2) + ' m²' : '') + d('Área en varas²', i.AreaV2 != null ? N(i.AreaV2) + ' v²' : '') + (ET.precio ? d('Precio de venta', L(i.Precio)) : '');
                if (i.Vivienda) {
                    const v = i.Vivienda;
                    h += d('Construcción', v.Construccion != null ? N(v.Construccion) + ' m²' : '') + d('Modelo', v.Modelo) + d('Habitaciones', v.Habitaciones) + d('Baños', v.Banos) + d('Niveles', v.Niveles) + d('Parqueos', v.Parqueos) + d('Acabados', v.Acabados);
                }
                h += i.Caracteristicas.map(c => d(c.k, c.v)).join('');
                if (i.Descripcion) h += '<div class="desc">' + esc(i.Descripcion) + '</div>';
                const cotiza = ET.precio && i.Estado === 'DISPONIBLE' && i.Precio > 0;
                if (cotiza) {
                    h += '<div class="cot"><h4>Cotización</h4>' +
                        '<div class="fila"><label for="ctAnios">Años de financiamiento</label><select id="ctAnios">' + [5, 6, 7, 8, 10].map(a => '<option value="' + a + '"' + (a === 10 ? ' selected' : '') + '>' + a + ' años</option>').join('') + '</select></div>' +
                        (ET.varaMin > 0 && i.AreaV2 > 0 ? '<div class="fila"><label><input type="checkbox" id="ctMod" style="width:auto;margin-right:6px">Modificar la cuota</label><input type="text" id="ctCuotaIn" inputmode="decimal" class="oculto"></div>' : '') +
                        '<div class="res"><span>Precio total financiado</span><b id="ctPrecio"></b></div>' +
                        '<div class="res"><span>Plazo</span><b id="ctMeses"></b></div>' +
                        '<div class="res"><span>Cuota mensual</span><b class="g" id="ctCuota"></b></div>' +
                        '<div class="acc" style="margin-top:10px"><button class="btn sec" type="button" id="ctImg">Copiar imagen</button><button class="btn" type="button" id="ctWa">Enviar por WhatsApp</button></div>' +
                        '<div class="nota" id="ctNota">Cotización informativa sin intereses, sujeta a confirmación de la empresa.</div></div>';
                }
                $('iCuerpo').innerHTML = h;
                if (cotiza) iniciarCotizacion(i);
                $('iPlano').classList.toggle('oculto', !(ET.etapa.tienePlano && i.zona) || !!desdePlano);
                $('mInm').classList.remove('oculto');
            }

            function iniciarCotizacion(i) {
                let precio = i.Precio;
                const anios = () => parseInt($('ctAnios').value, 10);
                const meses = () => anios() * 12;
                const cuota = () => precio / meses();

                function pintar() {
                    $('ctPrecio').textContent = L(precio);
                    $('ctMeses').textContent = anios() + ' años · ' + meses() + ' meses';
                    $('ctCuota').textContent = L(cuota());
                    const ci = $('ctCuotaIn');
                    if (ci && !$('ctMod').checked) ci.value = cuota().toFixed(2);
                }

                function restaurar() {
                    precio = i.Precio;
                    if ($('ctMod')) {
                        $('ctMod').checked = false;
                        $('ctCuotaIn').classList.add('oculto');
                    }
                    pintar();
                }
                $('ctAnios').addEventListener('change', () => {
                    if ($('ctMod') && $('ctMod').checked) {
                        precio = i.Precio;
                        $('ctMod').checked = false;
                        $('ctCuotaIn').classList.add('oculto');
                    }
                    pintar();
                });
                if ($('ctMod')) {
                    $('ctMod').addEventListener('change', () => {
                        const on = $('ctMod').checked;
                        $('ctCuotaIn').classList.toggle('oculto', !on);
                        if (on) {
                            $('ctCuotaIn').value = cuota().toFixed(2);
                            $('ctCuotaIn').focus();
                            $('ctCuotaIn').select();
                        } else {
                            restaurar();
                        }
                    });
                    $('ctCuotaIn').addEventListener('change', () => {
                        const c = parseFloat($('ctCuotaIn').value.replace(/,/g, ''));
                        if (isNaN(c) || c <= 0) {
                            $('ctNota').textContent = 'Escriba una cuota válida.';
                            $('ctCuotaIn').value = cuota().toFixed(2);
                            return;
                        }
                        const nuevo = c * meses();
                        const vara = nuevo / i.AreaV2;
                        if (vara < ET.varaMin) {
                            $('ctNota').textContent = 'No se permite esa cuota: el precio por vara² (' + L(vara) + ') sería menor al mínimo de ' + L(ET.varaMin) + '.';
                            $('ctCuotaIn').value = cuota().toFixed(2);
                            return;
                        }
                        $('ctNota').textContent = 'Cotización informativa sin intereses, sujeta a confirmación de la empresa.';
                        precio = nuevo;
                        $('ctPrecio').textContent = L(precio);
                        $('ctCuota').textContent = L(c);
                    });
                }
                const filas = () => {
                    const c = $('ctMod') && $('ctMod').checked ? parseFloat($('ctCuotaIn').value.replace(/,/g, '')) : cuota();
                    return [
                        ['Proyecto', ET.etapa.Proyecto],
                        ['Etapa', ET.etapa.Nombre],
                        [i.Tipo === 'LOTE' ? 'Lote' : 'Vivienda', (i.Bloque ? 'Bloque ' + i.Bloque + ' · ' : '') + i.Codigo],
                        ['Metros cuadrados', i.AreaM2 != null ? N(i.AreaM2) + ' m²' : '—'],
                        ['Varas cuadradas', i.AreaV2 != null ? N(i.AreaV2) + ' v²' : '—'],
                        ['Estado', EST[i.Estado]],
                        ['Precio total financiado', L(precio)],
                        ['Años financiado', anios() + ' años (' + meses() + ' meses)'],
                        ['Cuota mensual', L(c)]
                    ];
                };

                function dibujar() {
                    const f = filas(),
                        esc2 = 2,
                        w = 520,
                        hd = 78,
                        rh = 36,
                        ft = 46,
                        h = hd + f.length * rh + ft;
                    const cv = document.createElement('canvas');
                    cv.width = w * esc2;
                    cv.height = h * esc2;
                    const x = cv.getContext('2d');
                    x.scale(esc2, esc2);
                    x.fillStyle = '#fff';
                    x.fillRect(0, 0, w, h);
                    x.fillStyle = '#00695c';
                    x.fillRect(0, 0, w, hd - 8);
                    x.fillStyle = '#fff';
                    x.font = 'bold 22px Arial, sans-serif';
                    x.textBaseline = 'middle';
                    x.fillText('Cotización', 20, 28);
                    x.font = '14px Arial, sans-serif';
                    x.fillText(ET.empresa || '', 20, 54);
                    f.forEach((r, k) => {
                        const y = hd + k * rh;
                        if (k % 2 === 0) {
                            x.fillStyle = '#f1f8f7';
                            x.fillRect(0, y, w, rh);
                        }
                        const fin = k >= f.length - 3;
                        x.fillStyle = '#546e7a';
                        x.font = '14px Arial, sans-serif';
                        x.textAlign = 'left';
                        x.fillText(r[0], 20, y + rh / 2);
                        x.fillStyle = k === f.length - 1 ? '#00695c' : '#263238';
                        x.font = (fin ? 'bold ' : '') + (k === f.length - 1 ? '17' : '14') + 'px Arial, sans-serif';
                        x.textAlign = 'right';
                        x.fillText(r[1], w - 20, y + rh / 2);
                    });
                    x.textAlign = 'center';
                    x.fillStyle = '#90a4ae';
                    x.font = '11px Arial, sans-serif';
                    x.fillText('Cotización informativa, sin intereses, sujeta a confirmación de la empresa.', w / 2, h - 18);
                    return cv;
                }

                function bajar(blob) {
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'cotizacion-' + (i.Bloque ? i.Bloque + '-' : '') + i.Codigo + '.png';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(a.href), 2000);
                }
                $('ctImg').addEventListener('click', () => {
                    const b = $('ctImg'),
                        ori = b.textContent;
                    dibujar().toBlob(blob => {
                        if (!blob) {
                            alert('No se pudo generar la imagen.');
                            return;
                        }
                        if (navigator.clipboard && window.ClipboardItem && window.isSecureContext) {
                            navigator.clipboard.write([new ClipboardItem({
                                'image/png': blob
                            })]).then(() => {
                                b.textContent = 'Copiada';
                                setTimeout(() => b.textContent = ori, 1500);
                            }).catch(() => {
                                bajar(blob);
                                b.textContent = 'Descargada';
                                setTimeout(() => b.textContent = ori, 1500);
                            });
                        } else {
                            bajar(blob);
                            b.textContent = 'Descargada';
                            setTimeout(() => b.textContent = ori, 1500);
                        }
                    }, 'image/png');
                });
                $('ctWa').addEventListener('click', () => {
                    const f = filas();
                    const m = '*Cotización' + (ET.empresa ? ' - ' + ET.empresa : '') + '*\n\n' + f.map(r => '*' + r[0] + ':* ' + r[1]).join('\n') + '\n\n_Cotización informativa, sin intereses, sujeta a confirmación._';
                    window.open('https://wa.me/?text=' + encodeURIComponent(m), '_blank');
                });
                pintar();
            }

            document.querySelectorAll('.barra [data-f]').forEach(c => c.addEventListener('click', () => {
                filtro = c.dataset.f;
                document.querySelectorAll('.barra [data-f]').forEach(x => x.classList.toggle('act', x === c));
                cambiarVista(vista);
            }));
            $('eBuscar').addEventListener('input', () => cambiarVista(vista));
            $('vLista').addEventListener('click', () => cambiarVista('lista'));
            $('vPlano').addEventListener('click', () => cambiarVista('plano'));
            $('iCerrar').addEventListener('click', () => $('mInm').classList.add('oculto'));
            $('iPlano').addEventListener('click', () => {
                $('mInm').classList.add('oculto');
                cambiarVista('plano');
            });
            $('bVolver').addEventListener('click', irInicio);

            $('fIngresar').addEventListener('submit', ev => {
                ev.preventDefault();
                const b = ev.target.querySelector('button[type=submit]');
                b.disabled = true;
                api('login', {
                    ident: $('liIdent').value
                }).then(j => {
                    b.disabled = false;
                    if (!j.ok) {
                        $('lgMsg').innerHTML = '<div class="msg">' + esc(j.error) + '</div>';
                        return;
                    }
                    cargar();
                });
            });
            $('bSalir').addEventListener('click', () => api('salir').then(() => {
                $('sInicio').innerHTML = '';
                ET = null;
                INI = null;
                $('liIdent').value = '';
                mostrarLogin('');
            }));

            <?php if ($conSesion): ?>cargar();
        <?php endif; ?>
        })();
    </script>
</body>

</html>