<?php
require_once __DIR__ . '/../models/ConciliacionModel.php';

class ConciliacionController
{
    private const DEBUG = false;

    private const VER       = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const CONCILIAR = ['ADMIN', 'GERENTE'];
    private const ANULAR    = ['ADMIN', 'GERENTE'];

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

    private static function consulta(string $clave, int $max = 100): string
    {
        $v = trim((string) ($_GET[$clave] ?? ''));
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
        $e = self::idEmpresa();
        $u = self::idUsuario();

        try {
            switch ($action) {
                case 'inicio':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'rol' => self::rol(), 'puedeConciliar' => in_array(self::rol(), self::CONCILIAR, true), 'bancos' => ConciliacionModel::bancos($e), 'hoy' => date('Y-m-d')]);

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => ConciliacionModel::listar($e, (int) ($_GET['caja'] ?? 0))]);

                case 'pendientes':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ConciliacionModel::pendientes($e, self::id('caja'), self::consulta('corte', 10)));

                case 'guardar':
                    self::soloPost();
                    self::exigir(self::CONCILIAR);
                    $ids = isset($_POST['ids']) ? json_decode((string) $_POST['ids'], true) : [];
                    $id = ConciliacionModel::guardar($e, $u, self::id('caja'), self::texto('corte', 10), self::texto('saldoBanco', 30), is_array($ids) ? $ids : [], self::texto('observacion', 255));
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Conciliación registrada.']);

                case 'anular':
                    self::soloPost();
                    self::exigir(self::ANULAR);
                    ConciliacionModel::anular($e, $u, self::id(), self::texto('motivo', 255));
                    self::responder(['success' => true, 'msg' => 'Conciliación anulada: los movimientos vuelven a quedar pendientes.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $ex) {
            self::responder(['success' => false, 'error' => $ex->getMessage()], 422);
        } catch (Throwable $ex) {
            error_log('[ConciliacionController] ' . $ex->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? $ex->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
ConciliacionController::procesarPeticion();
