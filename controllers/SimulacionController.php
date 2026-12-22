<?php
require_once __DIR__ . '/../models/SimulacionModel.php';

class SimulacionController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const GESTIONAR = ['ADMIN', 'GERENTE', 'CAJERO'];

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

    private static function archivoSubido(string $clave, bool $obligatorio): string
    {
        $f = $_FILES[$clave] ?? null;
        if (!$f || !is_array($f) || !isset($f['error']) || (int) $f['error'] === UPLOAD_ERR_NO_FILE) {
            if ($obligatorio) {
                self::responder(['success' => false, 'error' => 'Seleccione el logo.'], 422);
            }
            return '';
        }
        if ((int) $f['error'] !== UPLOAD_ERR_OK) {
            $m = in_array((int) $f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'El logo supera el tamaño permitido por el servidor.' : 'No se pudo recibir el logo, intente de nuevo.';
            self::responder(['success' => false, 'error' => $m], 422);
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            self::responder(['success' => false, 'error' => 'Archivo no válido.'], 422);
        }
        return (string) $f['tmp_name'];
    }

    private static function datos(): array
    {
        return [
            'nombre' => self::texto('nombre', 100),
            'cliente' => self::texto('cliente', 120),
            'referencia' => self::texto('referencia', 100),
            'nota' => self::texto('nota', 255),
            'proyecto' => (int) ($_POST['proyecto'] ?? 0),
            'precio' => self::texto('precio', 25),
            'prima' => self::texto('prima', 25),
            'tasa' => self::texto('tasa', 10),
            'tasaTipo' => self::texto('tasaTipo', 10),
            'metodo' => self::texto('metodo', 10),
            'plazoNum' => self::texto('plazoNum', 8),
            'plazoTipo' => self::texto('plazoTipo', 8),
            'frecuencia' => self::texto('frecuencia', 12),
            'fechaInicio' => self::texto('fechaInicio', 10),
        ];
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
                    self::responder(['success' => true, 'puedeGuardar' => in_array(self::rol(), self::GESTIONAR, true), 'hoy' => date('Y-m-d')] + SimulacionModel::inicio($e));

                case 'calcular':
                    self::soloPost();
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => SimulacionModel::calcular($e, self::datos())]);

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => SimulacionModel::listar($e, $u, self::rol(), ['q' => self::consulta('q', 60), 'proyecto' => (int) ($_GET['proyecto'] ?? 0), 'mias' => self::consulta('mias', 1)])]);

                case 'ver':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => SimulacionModel::ver($e, $u, self::rol(), (int) ($_GET['id'] ?? 0))]);

                case 'guardar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = SimulacionModel::guardar($e, $u, self::rol(), (int) ($_POST['id'] ?? 0), self::datos());
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Simulación guardada.']);

                case 'eliminar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    SimulacionModel::eliminar($e, $u, self::rol(), (int) ($_POST['id'] ?? 0));
                    self::responder(['success' => true, 'msg' => 'Simulación eliminada.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $ex) {
            $c = $ex->getCode();
            self::responder(['success' => false, 'error' => $ex->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $ex) {
            error_log('[SimulacionController] ' . $ex->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $ex->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
SimulacionController::procesarPeticion();
