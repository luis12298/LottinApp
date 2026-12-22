<?php
require_once __DIR__ . '/../models/CuentaPagarModel.php';

class CuentaPagarController
{
    private const DEBUG = true;

    private const VER      = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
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

    private static function archivoSubido(string $clave, bool $obligatorio): string
    {
        $f = $_FILES[$clave] ?? null;
        if (!$f || !is_array($f) || !isset($f['error']) || (int) $f['error'] === UPLOAD_ERR_NO_FILE) {
            if ($obligatorio) {
                self::responder(['success' => false, 'error' => 'Seleccione el voucher.'], 422);
            }
            return '';
        }
        if ((int) $f['error'] !== UPLOAD_ERR_OK) {
            $m = in_array((int) $f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'El voucher supera el tamaño permitido por el servidor.' : 'No se pudo recibir el voucher, intente de nuevo.';
            self::responder(['success' => false, 'error' => $m], 422);
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            self::responder(['success' => false, 'error' => 'Archivo no válido.'], 422);
        }
        return (string) $f['tmp_name'];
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
                        'rol' => self::rol(),
                        'puedeGestionar' => in_array(self::rol(), self::GESTIONAR, true),
                        'cajas' => CuentaPagarModel::cajasActivas(self::idEmpresa()),
                        'metodos' => CuentaPagarModel::metodos(),
                        'hoy' => date('Y-m-d'),
                    ] + CuentaPagarModel::catalogos(self::idEmpresa()));

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + CuentaPagarModel::listar(self::idEmpresa(), [
                        'estado' => self::consulta('estado', 12),
                        'q' => self::consulta('q'),
                        'proveedor' => (int) ($_GET['proveedor'] ?? 0),
                        'proyecto' => (int) ($_GET['proyecto'] ?? 0),
                    ]));

                case 'ficha':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + CuentaPagarModel::ficha(self::idEmpresa(), self::id()));

                case 'proveedores':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => CuentaPagarModel::listarProveedores(self::idEmpresa(), strtoupper(self::consulta('estado', 10)))]);

                case 'guardarProveedor':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = CuentaPagarModel::guardarProveedor(self::idEmpresa(), self::idUsuario(), (int) ($_POST['id'] ?? 0), [
                        'nombre' => self::texto('nombre', 120),
                        'identificacion' => self::texto('identificacion', 30),
                        'telefono' => self::texto('telefono', 30),
                        'contacto' => self::texto('contacto', 100),
                        'observacion' => self::texto('observacion', 255),
                    ]);
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Proveedor guardado.']);

                case 'activarProveedor':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    CuentaPagarModel::activarProveedor(self::idEmpresa(), self::idUsuario(), self::id(), (int) ($_POST['activo'] ?? 0) === 1);
                    self::responder(['success' => true, 'msg' => 'Estado del proveedor actualizado.']);

                case 'crear':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = CuentaPagarModel::crear(self::idEmpresa(), self::idUsuario(), [
                        'proveedor' => (int) ($_POST['proveedor'] ?? 0),
                        'proyecto' => (int) ($_POST['proyecto'] ?? 0),
                        'etapa' => (int) ($_POST['etapa'] ?? 0),
                        'cuenta' => (int) ($_POST['cuenta'] ?? 0),
                        'fecha' => self::texto('fecha', 10),
                        'descripcion' => self::texto('descripcion', 255),
                        'monto' => self::texto('monto', 30),
                    ]);
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Cuenta por pagar registrada.']);

                case 'editar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    CuentaPagarModel::editar(self::idEmpresa(), self::idUsuario(), self::id(), ['descripcion' => self::texto('descripcion', 255), 'monto' => self::texto('monto', 30)]);
                    self::responder(['success' => true, 'msg' => 'Cuenta actualizada.']);

                case 'cerrar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    CuentaPagarModel::cerrar(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('nota', 300));
                    self::responder(['success' => true, 'msg' => 'Cuenta marcada como saldada.']);

                case 'reabrir':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    CuentaPagarModel::reabrir(self::idEmpresa(), self::idUsuario(), self::id());
                    self::responder(['success' => true, 'msg' => 'Cuenta reabierta.']);

                case 'anular':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    CuentaPagarModel::anular(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Cuenta anulada.']);

                case 'pagar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $r = CuentaPagarModel::pagar(self::idEmpresa(), self::idUsuario(), self::id(), [
                        'monto' => self::texto('monto', 30),
                        'fecha' => self::texto('fecha', 10),
                        'metodo' => self::texto('metodo', 20),
                        'caja' => (int) ($_POST['caja'] ?? 0),
                        'referencia' => self::texto('referencia', 100),
                        'observacion' => self::texto('observacion', 400),
                        'voucher' => self::archivoSubido('voucher', false),
                    ]);
                    self::responder(['success' => true, 'pago' => $r, 'msg' => 'Pago ' . $r['Numero'] . ' registrado.']);

                case 'anularPago':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    CuentaPagarModel::anularPago(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Pago anulado: el dinero vuelve a la caja y la cuenta recupera el saldo.']);

                case 'verVoucher':
                    self::exigir(self::VER);
                    $v = CuentaPagarModel::voucher(self::idEmpresa(), self::id());
                    session_write_close();
                    header_remove('Content-Type');
                    header('Content-Type: ' . $v['mime']);
                    header('Content-Length: ' . $v['tam']);
                    header('Content-Disposition: inline; filename="' . $v['nombre'] . '"');
                    header('Cache-Control: private, max-age=0');
                    header('X-Content-Type-Options: nosniff');
                    readfile($v['ruta']);
                    exit;

                case 'subirVoucher':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    CuentaPagarModel::subirVoucher(self::idEmpresa(), self::idUsuario(), self::id(), self::archivoSubido('voucher', true));
                    self::responder(['success' => true, 'msg' => 'Voucher archivado.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[CuentaPagarController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
CuentaPagarController::procesarPeticion();
