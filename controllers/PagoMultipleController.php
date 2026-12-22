<?php
require_once __DIR__ . '/../models/PagoMultipleModel.php';

class PagoMultipleController
{
    private const DEBUG = true;

    private const VER    = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const COBRAR = ['ADMIN', 'GERENTE', 'CAJERO'];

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

    private static function items(): array
    {
        $j = json_decode((string) ($_POST['items'] ?? ''), true);
        return is_array($j) ? array_values(array_filter($j, 'is_array')) : [];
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
                        'empresa'     => $_SESSION['empresa'] ?? '',
                        'rol'         => self::rol(),
                        'puedeCobrar' => in_array(self::rol(), self::COBRAR, true),
                        'cajas'       => PagoModel::cajasActivas(self::idEmpresa()),
                        'metodos'     => PagoModel::metodos(),
                        'hoy'         => date('Y-m-d'),
                    ]);

                case 'clientes':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + PagoMultipleModel::clientes(self::idEmpresa(), trim((string) ($_GET['q'] ?? '')), (int) ($_GET['todos'] ?? 0) === 1));

                case 'cliente':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + PagoMultipleModel::cliente(self::idEmpresa(), self::id()));

                case 'simular':
                    self::soloPost();
                    self::exigir(self::COBRAR);
                    self::responder(['success' => true, 'data' => PagoMultipleModel::simular(self::idEmpresa(), self::id(), self::texto('fecha', 10), self::items())]);

                case 'cobrar':
                    self::soloPost();
                    self::exigir(self::COBRAR);
                    $r = PagoMultipleModel::cobrar(self::idEmpresa(), self::idUsuario(), self::id(), [
                        'fecha'       => self::texto('fecha', 10),
                        'metodo'      => self::texto('metodo', 20),
                        'caja'        => (int) ($_POST['caja'] ?? 0),
                        'referencia'  => self::texto('referencia', 100),
                        'observacion' => self::texto('observacion', 400),
                        'voucher'     => self::archivoSubido('voucher', false),
                    ], self::items());
                    self::responder(['success' => true, 'data' => $r, 'msg' => count($r['recibos']) . ' recibos emitidos por L ' . number_format($r['total'], 2) . '.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[PagoMultipleController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
PagoMultipleController::procesarPeticion();
