<?php
require_once __DIR__ . '/../models/BitacoraModel.php';

class BitacoraController
{
    private const DEBUG = true;

    private const ADMIN = ['ADMIN'];

    private static function sesion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private static function idUsuario(): int
    {
        return (int) ($_SESSION['IdUsuario'] ?? 0);
    }
    private static function idEmpresa(): int
    {
        return (int) ($_SESSION['IdEmpresa'] ?? 0);
    }
    private static function rol(): string
    {
        return (string) ($_SESSION['rol'] ?? '');
    }

    private static function exigir(array $roles): void
    {
        if (!self::idUsuario() || !self::idEmpresa()) {
            self::responder(['success' => false, 'error' => 'Sesión no válida.'], 401);
        }
        if (!in_array(self::rol(), $roles, true)) {
            self::responder(['success' => false, 'error' => 'No tiene permiso para esta acción.'], 403);
        }
    }

    private static function soloPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::responder(['success' => false, 'error' => 'Método no permitido.'], 405);
        }
    }

    private static function responder(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    private static function texto(string $clave, int $max): string
    {
        $v = trim((string) ($_POST[$clave] ?? ''));
        return preg_match('/^.{0,' . $max . '}/us', $v, $m) ? $m[0] : substr($v, 0, $max);
    }

    private static function id(string $clave = 'id'): int
    {
        $id = (int) ($_POST[$clave] ?? $_GET[$clave] ?? 0);
        if ($id <= 0) {
            self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
        }
        return $id;
    }

    public static function procesarPeticion()
    {
        header('Content-Type: application/json; charset=utf-8');
        ini_set('display_errors', '0');
        date_default_timezone_set('America/Tegucigalpa');
        self::sesion();

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            switch ($action) {

                case 'inicio':
                    self::exigir(self::ADMIN);
                    self::responder(['success' => true, 'empresa' => $_SESSION['empresa'] ?? '', 'hoy' => date('Y-m-d'), 'desde' => date('Y-m-d', strtotime('-6 days'))]);

                case 'filtros':
                    self::exigir(self::ADMIN);
                    self::responder(['success' => true, 'data' => BitacoraModel::filtros(self::idEmpresa())]);

                case 'listar':
                    self::exigir(self::ADMIN);
                    self::responder(['success' => true] + BitacoraModel::listar(self::idEmpresa(), $_GET));

                case 'exportar':
                    self::exigir(self::ADMIN);
                    $filas = BitacoraModel::exportar(self::idEmpresa(), $_GET);
                    session_write_close();
                    header_remove('Content-Type');
                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename="bitacora_' . date('Ymd_His') . '.csv"');
                    header('X-Content-Type-Options: nosniff');
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    $limpio = function ($v) {
                        $v = (string) $v;
                        return $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v;
                    };
                    fputcsv($out, ['Fecha', 'Usuario', 'Nombre', 'Acción', 'Módulo', 'Registro', 'Detalle', 'IP']);
                    foreach ($filas as $f) {
                        fputcsv($out, array_map($limpio, [$f['Fecha'], $f['Usuario'], $f['Nombre'], $f['AccionTxt'], $f['Modulo'], $f['IdRegistro'], $f['Detalle'], $f['Ip']]));
                    }
                    fclose($out);
                    exit;

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = (int) $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            self::responder(['success' => false, 'error' => self::DEBUG ? $e->getMessage() : 'Error interno del servidor.'], 500);
        }
    }
}

BitacoraController::procesarPeticion();
