<?php
require_once __DIR__ . '/../models/PlanCuentasModel.php';

class PlanCuentasController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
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
                        'puedeGestionar' => in_array(self::rol(), self::GESTIONAR, true),
                        'maxNivel'       => PlanCuentasModel::maxNivel(),
                    ]);

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + PlanCuentasModel::listar(self::idEmpresa()));

                case 'obtener':
                    self::exigir(self::VER);
                    $c = PlanCuentasModel::obtener(self::id(), self::idEmpresa());
                    if (!$c) {
                        self::responder(['success' => false, 'error' => 'Cuenta no encontrada.'], 404);
                    }
                    self::responder(['success' => true, 'data' => $c]);

                case 'siguienteCodigo':
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'codigo' => PlanCuentasModel::siguienteCodigo(self::idEmpresa(), (int) ($_GET['padre'] ?? 0))]);

                case 'guardar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    $nuevo = PlanCuentasModel::guardar(self::idEmpresa(), self::idUsuario(), $id, [
                        'codigo'     => self::texto('codigo', 40),
                        'nombre'     => self::texto('nombre', 200),
                        'padre'      => (int) ($_POST['padre'] ?? 0),
                        'naturaleza' => strtoupper(self::texto('naturaleza', 10)),
                        'acepta'     => (int) ($_POST['acepta'] ?? 1) === 1,
                    ]);
                    self::responder(['success' => true, 'id' => $nuevo, 'msg' => $id > 0 ? 'Cuenta actualizada.' : 'Cuenta creada.']);

                case 'estado':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $activa = (int) ($_POST['activa'] ?? 0) === 1;
                    PlanCuentasModel::cambiarEstado(self::idEmpresa(), self::idUsuario(), self::id(), $activa);
                    self::responder(['success' => true, 'msg' => $activa ? 'Cuenta activada.' : 'Cuenta inactivada.']);

                case 'eliminar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    PlanCuentasModel::eliminar(self::idEmpresa(), self::idUsuario(), self::id());
                    self::responder(['success' => true, 'msg' => 'Cuenta eliminada.']);

                case 'reclasificar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $n = PlanCuentasModel::reclasificar(self::idEmpresa(), self::idUsuario(), self::id('origen'), self::id('destino'), self::texto('motivo', 300));
                    self::responder(['success' => true, 'cantidad' => $n, 'msg' => $n === 1 ? 'Se reclasificó 1 movimiento.' : "Se reclasificaron $n movimientos."]);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[PlanCuentasController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
PlanCuentasController::procesarPeticion();
