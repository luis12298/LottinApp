<?php
require_once __DIR__ . '/../models/AcreedorModel.php';

class AcreedorController
{
    private const DEBUG = false;

    private const VER       = ['ADMIN', 'GERENTE', 'CONSULTA'];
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
                    self::responder(['success' => true, 'rol' => self::rol(), 'puedeGestionar' => in_array(self::rol(), self::GESTIONAR, true), 'metodos' => AcreedorModel::metodos(), 'hoy' => date('Y-m-d')]);

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + AcreedorModel::listar($e, self::consulta('q'), strtoupper(self::consulta('filtro', 10))));

                case 'ficha':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + AcreedorModel::ficha($e, self::id()));

                case 'guardarAcreedor':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = AcreedorModel::guardarAcreedor($e, $u, (int) ($_POST['id'] ?? 0), [
                        'nombre' => self::texto('nombre', 120),
                        'identificacion' => self::texto('identificacion', 30),
                        'telefono' => self::texto('telefono', 30),
                        'contacto' => self::texto('contacto', 100),
                        'observacion' => self::texto('observacion', 255),
                    ]);
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Acreedor guardado.']);

                case 'activarAcreedor':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    AcreedorModel::activarAcreedor($e, $u, self::id(), (int) ($_POST['activo'] ?? 0) === 1);
                    self::responder(['success' => true, 'msg' => 'Estado del acreedor actualizado.']);

                case 'crearPrestamo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = AcreedorModel::crearPrestamo($e, $u, self::id('acreedor'), [
                        'descripcion' => self::texto('descripcion', 255),
                        'monto' => self::texto('monto', 30),
                        'fecha' => self::texto('fecha', 10),
                        'vence' => self::texto('vence', 10),
                    ]);
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Préstamo registrado.']);

                case 'editarPrestamo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    AcreedorModel::editarPrestamo($e, $u, self::id(), [
                        'descripcion' => self::texto('descripcion', 255),
                        'monto' => self::texto('monto', 30),
                        'vence' => self::texto('vence', 10),
                    ]);
                    self::responder(['success' => true, 'msg' => 'Préstamo actualizado.']);

                case 'anularPrestamo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    AcreedorModel::anularPrestamo($e, $u, self::id(), self::texto('motivo', 255));
                    self::responder(['success' => true, 'msg' => 'Préstamo anulado.']);

                case 'pagar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    AcreedorModel::pagar($e, $u, self::id(), [
                        'monto' => self::texto('monto', 30),
                        'fecha' => self::texto('fecha', 10),
                        'metodo' => self::texto('metodo', 20),
                        'referencia' => self::texto('referencia', 60),
                        'observacion' => self::texto('observacion', 255),
                    ]);
                    self::responder(['success' => true, 'msg' => 'Pago registrado.']);

                case 'anularPago':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    AcreedorModel::anularPago($e, $u, self::id(), self::texto('motivo', 255));
                    self::responder(['success' => true, 'msg' => 'Pago anulado: el préstamo recupera el saldo.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $ex) {
            self::responder(['success' => false, 'error' => $ex->getMessage()], 422);
        } catch (Throwable $ex) {
            error_log('[AcreedorController] ' . $ex->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? $ex->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
AcreedorController::procesarPeticion();
