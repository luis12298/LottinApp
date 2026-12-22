<?php
require_once __DIR__ . '/../models/ApartadoModel.php';

class ApartadoController
{
    private const DEBUG = true;

    private const VER      = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const GESTIONAR = ['ADMIN', 'GERENTE', 'CAJERO'];
    private const ANULAR   = ['ADMIN', 'GERENTE'];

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
                        'success'     => true,
                        'rol'         => self::rol(),
                        'puedeCrear'  => in_array(self::rol(), self::GESTIONAR, true),
                        'puedeAnular' => in_array(self::rol(), self::ANULAR, true),
                        'cajas'       => ApartadoModel::cajasActivas(self::idEmpresa()),
                        'metodos'     => ApartadoModel::metodos(),
                        'diasDefecto' => ApartadoModel::diasDefecto(),
                        'hoy'         => date('Y-m-d'),
                    ]);

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ApartadoModel::listar(self::idEmpresa(), [
                        'estado' => self::consulta('estado', 20),
                        'q' => self::consulta('q'),
                        'desde' => self::consulta('desde', 10),
                        'hasta' => self::consulta('hasta', 10),
                    ]));

                case 'buscarInmuebles':
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'data' => ApartadoModel::buscarInmuebles(self::idEmpresa(), self::consulta('q'))]);

                case 'buscarClientes':
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'data' => ApartadoModel::buscarClientes(self::idEmpresa(), self::consulta('q'))]);

                case 'crear':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $r = ApartadoModel::crear(self::idEmpresa(), self::idUsuario(), [
                        'inmueble'    => (int) ($_POST['inmueble'] ?? 0),
                        'cliente'     => (int) ($_POST['cliente'] ?? 0),
                        'monto'       => self::texto('monto', 30),
                        'fecha'       => self::texto('fecha', 10),
                        'limite'      => self::texto('limite', 10),
                        'metodo'      => self::texto('metodo', 20),
                        'caja'        => (int) ($_POST['caja'] ?? 0),
                        'referencia'  => self::texto('referencia', 100),
                        'observacion' => self::texto('observacion', 400),
                        'voucher'     => self::archivoSubido('voucher', false),
                    ]);
                    self::responder(['success' => true, 'apartado' => $r, 'msg' => 'Apartado ' . $r['Numero'] . ' registrado.']);

                case 'plazo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ApartadoModel::cambiarPlazo(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('limite', 10));
                    self::responder(['success' => true, 'msg' => 'Plazo actualizado.']);

                case 'cancelar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ApartadoModel::cancelar(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Apartado cancelado. El monto queda retenido y el inmueble vuelve a estar disponible.']);

                case 'anular':
                    self::soloPost();
                    self::exigir(self::ANULAR);
                    ApartadoModel::anular(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Apartado anulado: el ingreso se revirtió y el inmueble quedó disponible.']);

                case 'contratos':
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'data' => ApartadoModel::contratosAplicables(self::idEmpresa(), self::id())]);

                case 'aplicar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $r = ApartadoModel::aplicar(self::idEmpresa(), self::idUsuario(), self::id(), self::id('contrato'));
                    self::responder(['success' => true, 'recibo' => $r, 'msg' => 'Apartado aplicado al contrato ' . $r['NoContrato'] . ' con el recibo ' . $r['Numero'] . '.']);

                case 'verVoucher':
                    self::exigir(self::VER);
                    $v = ApartadoModel::voucher(self::idEmpresa(), self::id());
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
                    ApartadoModel::subirVoucher(self::idEmpresa(), self::idUsuario(), self::id(), self::archivoSubido('voucher', true));
                    self::responder(['success' => true, 'msg' => 'Voucher archivado.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[ApartadoController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
ApartadoController::procesarPeticion();
