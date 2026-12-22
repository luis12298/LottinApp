<?php
require_once __DIR__ . '/../models/UsuarioModel.php';

class UsuarioController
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
                    self::responder(['success' => true, 'empresa' => $_SESSION['empresa'] ?? '', 'yo' => self::idUsuario()] + ['data' => UsuarioModel::catalogos(self::idEmpresa())]);

                case 'listar':
                    self::exigir(self::ADMIN);
                    self::responder(['success' => true, 'data' => UsuarioModel::listar(self::idEmpresa(), $_GET)]);

                case 'guardar':
                    self::exigir(self::ADMIN);
                    self::soloPost();
                    $id = UsuarioModel::guardar(self::idEmpresa(), self::idUsuario(), $_POST);
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Usuario guardado.']);

                case 'cambiarClave':
                    self::exigir(self::ADMIN);
                    self::soloPost();
                    UsuarioModel::cambiarClave(self::idEmpresa(), self::idUsuario(), self::id(), (string) ($_POST['Clave'] ?? ''), (string) ($_POST['Confirma'] ?? ''));
                    self::responder(['success' => true, 'msg' => 'Contraseña actualizada.']);

                case 'activar':
                    self::exigir(self::ADMIN);
                    self::soloPost();
                    $on = (string) ($_POST['activo'] ?? '1') !== '0';
                    UsuarioModel::activar(self::idEmpresa(), self::idUsuario(), self::id(), $on);
                    self::responder(['success' => true, 'msg' => $on ? 'Usuario activado.' : 'Usuario desactivado.']);

                case 'eliminar':
                    self::exigir(self::ADMIN);
                    self::soloPost();
                    UsuarioModel::eliminar(self::idEmpresa(), self::idUsuario(), self::id());
                    self::responder(['success' => true, 'msg' => 'Usuario eliminado.']);

                case 'restaurar':
                    self::exigir(self::ADMIN);
                    self::soloPost();
                    UsuarioModel::restaurar(self::idEmpresa(), self::idUsuario(), self::id());
                    self::responder(['success' => true, 'msg' => 'Usuario restaurado (queda inactivo).']);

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

UsuarioController::procesarPeticion();
