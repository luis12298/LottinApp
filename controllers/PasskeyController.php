<?php
require_once __DIR__ . '/../models/PasskeyModel.php';
require_once __DIR__ . '/../models/AuthModel.php';

class PasskeyController
{
    private const DEBUG = false;

    private static function responder($d, int $code = 200): void
    {
        http_response_code($code);
        echo json_encode($d, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private static function soloPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            self::responder(['ok' => false, 'msg' => 'Método no permitido.'], 405);
        }
    }

    private static function usuario(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
            self::responder(['ok' => false, 'msg' => 'Sesión no válida.'], 401);
        }
        return [(int) $_SESSION['IdEmpresa'], (int) $_SESSION['IdUsuario'], ($_SESSION['rol'] ?? '') === 'ADMIN'];
    }

    public static function procesarPeticion(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $action = $_POST['action'] ?? $_GET['action'] ?? '';
        try {
            switch ($action) {
                case 'reto_login':
                    self::soloPost();
                    self::responder(['ok' => true, 'opciones' => PasskeyModel::opcionesLogin()]);
                case 'entrar':
                    self::soloPost();
                    $id = PasskeyModel::verificarLogin($_POST);
                    self::responder(AuthModel::loginPasskey($id));
                case 'reto_registro':
                    self::soloPost();
                    [$e, $u] = self::usuario();
                    self::responder(['ok' => true, 'opciones' => PasskeyModel::opcionesRegistro($e, $u)]);
                case 'registrar':
                    self::soloPost();
                    [$e, $u] = self::usuario();
                    self::responder(PasskeyModel::registrar($e, $u, $_POST));
                case 'listar':
                    [$e, $u, $adm] = self::usuario();
                    self::responder(['ok' => true, 'mias' => PasskeyModel::listar($e, $u), 'todas' => $adm ? PasskeyModel::todas($e) : []]);
                case 'quitar':
                    self::soloPost();
                    [$e, $u, $adm] = self::usuario();
                    self::responder(PasskeyModel::quitar($e, $u, $adm, (int) ($_POST['id'] ?? 0)));
                default:
                    self::responder(['ok' => false, 'msg' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $ex) {
            self::responder(['ok' => false, 'msg' => $ex->getMessage()], 422);
        } catch (Throwable $ex) {
            error_log('[PasskeyController] ' . $ex->getMessage());
            self::responder(['ok' => false, 'msg' => self::DEBUG ? $ex->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
PasskeyController::procesarPeticion();
