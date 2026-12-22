<?php
require_once __DIR__ . '/../models/RecordatorioModel.php';
require_once __DIR__ . '/../models/LicenciaModel.php';

class RecordatorioController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];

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
    private static function esAdmin(): bool
    {
        return in_array((string) ($_SESSION['rol'] ?? ''), ['ADMIN', 'GERENTE'], true);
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
        if (!LicenciaModel::activa(self::idEmpresa())) {
            self::responder(['success' => false, 'error' => 'Licencia inactiva. Contacte a su proveedor del sistema.', 'licencia' => false], 402);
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
                    self::exigir(self::VER);
                    self::responder([
                        'success' => true,
                        'empresa' => $_SESSION['empresa'] ?? '',
                        'mes' => date('Y-m'),
                        'hoy' => date('Y-m-d'),
                        'esAdmin' => self::esAdmin(),
                        'correo' => RecordatorioModel::correoUsuario(self::idEmpresa(), self::idUsuario()),
                    ]);

                case 'mes':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + RecordatorioModel::mes(self::idEmpresa(), self::idUsuario(), self::esAdmin(), (string) ($_GET['mes'] ?? '')));

                case 'ver':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => RecordatorioModel::ver(self::idEmpresa(), self::idUsuario(), self::esAdmin(), self::id())]);

                case 'guardar':
                    self::exigir(self::VER);
                    self::soloPost();
                    $id = RecordatorioModel::guardar(self::idEmpresa(), self::idUsuario(), self::esAdmin(), $_POST);
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Recordatorio guardado.']);

                case 'cancelar':
                    self::exigir(self::VER);
                    self::soloPost();
                    RecordatorioModel::cancelar(self::idEmpresa(), self::idUsuario(), self::esAdmin(), self::id());
                    self::responder(['success' => true, 'msg' => 'Recordatorio cancelado.']);

                case 'eliminar':
                    self::exigir(self::VER);
                    self::soloPost();
                    RecordatorioModel::eliminar(self::idEmpresa(), self::idUsuario(), self::esAdmin(), self::id());
                    self::responder(['success' => true, 'msg' => 'Recordatorio eliminado.']);

                case 'avisos':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + RecordatorioModel::avisos(self::idEmpresa(), self::idUsuario()));

                case 'marcarVisto':
                    self::exigir(self::VER);
                    self::soloPost();
                    RecordatorioModel::marcarVisto(self::idEmpresa(), self::idUsuario(), (int) ($_POST['id'] ?? 0));
                    self::responder(['success' => true]);

                case 'probarCorreo':
                    self::exigir(self::VER);
                    self::soloPost();
                    $c = RecordatorioModel::probarCorreo(self::idEmpresa(), self::idUsuario(), self::texto('correo', 120));
                    self::responder(['success' => true, 'msg' => 'Correo de prueba enviado a ' . $c . '.']);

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

RecordatorioController::procesarPeticion();
