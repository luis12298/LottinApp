<?php
require_once __DIR__ . '/../models/ReclamoModel.php';

class ReclamoController
{
    private const DEBUG = true;

    private const ROLES = ['ADMIN', 'GERENTE', 'CAJERO'];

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

    private static function exigir(): void
    {
        if (!self::idUsuario() || !self::idEmpresa()) {
            self::responder(['success' => false, 'error' => 'Sesión no válida.'], 401);
        }
        if (!in_array((string) ($_SESSION['rol'] ?? ''), self::ROLES, true)) {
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
        $v = trim((string) ($_POST[$clave] ?? $_GET[$clave] ?? ''));
        return preg_match('/^.{0,' . $max . '}/us', $v, $m) ? $m[0] : substr($v, 0, $max);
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
                case 'listar':
                    self::exigir();
                    self::responder(['success' => true] + ReclamoModel::listar(self::idEmpresa(), strtoupper(self::texto('estado', 12)), self::texto('q', 60)));

                case 'atender':
                    self::soloPost();
                    self::exigir();
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    ReclamoModel::atender(self::idEmpresa(), self::idUsuario(), $id, strtoupper(self::texto('estado', 12)), self::texto('nota', 500));
                    self::responder(['success' => true, 'msg' => 'Reclamo actualizado.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[ReclamoController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
ReclamoController::procesarPeticion();
