<?php
require_once __DIR__ . '/../models/MovimientoModel.php';

class MovimientoController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const REGISTRAR = ['ADMIN', 'GERENTE', 'CAJERO'];
    private const GESTIONAR = ['ADMIN', 'GERENTE'];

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
                    self::exigir(self::VER);
                    self::responder([
                        'success'        => true,
                        'empresa'        => $_SESSION['empresa'] ?? '',
                        'puedeRegistrar' => in_array(self::rol(), self::REGISTRAR, true),
                        'puedeGestionar' => in_array(self::rol(), self::GESTIONAR, true),
                    ] + MovimientoModel::catalogos(self::idEmpresa()));

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + MovimientoModel::listar(self::idEmpresa(), [
                        'desde'    => trim((string) ($_GET['desde'] ?? '')),
                        'hasta'    => trim((string) ($_GET['hasta'] ?? '')),
                        'tipo'     => strtoupper(trim((string) ($_GET['tipo'] ?? ''))),
                        'estado'   => strtoupper(trim((string) ($_GET['estado'] ?? ''))),
                        'proyecto' => (int) ($_GET['proyecto'] ?? 0),
                        'caja'     => (int) ($_GET['caja'] ?? 0),
                        'cuenta'   => (int) ($_GET['cuenta'] ?? 0),
                        'q'        => trim((string) ($_GET['q'] ?? '')),
                    ]));

                case 'obtener':
                    self::exigir(self::VER);
                    $m = MovimientoModel::obtener(self::id(), self::idEmpresa());
                    if (!$m) {
                        self::responder(['success' => false, 'error' => 'Movimiento no encontrado.'], 404);
                    }
                    self::responder(['success' => true, 'data' => $m]);

                case 'guardar':
                    self::soloPost();
                    $id = (int) ($_POST['id'] ?? 0);
                    self::exigir($id > 0 ? self::GESTIONAR : self::REGISTRAR);
                    $nuevo = MovimientoModel::guardar(self::idEmpresa(), self::idUsuario(), $id, [
                        'tipo'       => self::texto('tipo', 10),
                        'fecha'      => self::texto('fecha', 10),
                        'cuenta'     => (int) ($_POST['cuenta'] ?? 0),
                        'caja'       => (int) ($_POST['caja'] ?? 0),
                        'proyecto'   => (int) ($_POST['proyecto'] ?? 0),
                        'etapa'      => (int) ($_POST['etapa'] ?? 0),
                        'concepto'   => self::texto('concepto', 400),
                        'proveedor'  => self::texto('proveedor', 200),
                        'monto'      => self::texto('monto', 30),
                        'metodo'     => self::texto('metodo', 20),
                        'referencia' => self::texto('referencia', 100),
                    ]);
                    self::responder(['success' => true, 'id' => $nuevo, 'msg' => $id > 0 ? 'Movimiento actualizado.' : 'Movimiento registrado.']);

                case 'anular':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    MovimientoModel::anular(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Movimiento anulado.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[MovimientoController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
MovimientoController::procesarPeticion();
