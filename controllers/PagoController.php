<?php
require_once __DIR__ . '/../models/PagoModel.php';

class PagoController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const COBRAR = ['ADMIN', 'GERENTE', 'CAJERO'];
    private const ANULAR = ['ADMIN', 'GERENTE'];
    private const JEFES = ['ADMIN', 'GERENTE'];
    private const AUT_MINUTOS = 10;
    private const AUT_MAX_FALLOS = 5;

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

    private static function autorizacion(int $idContrato): ?array
    {
        if (in_array(self::rol(), self::JEFES, true)) {
            return ['uid' => self::idUsuario(), 'nombre' => (string) ($_SESSION['nombre'] ?? $_SESSION['usuario'] ?? '')];
        }
        $a = $_SESSION['pago_aut'][$idContrato] ?? null;
        if (is_array($a) && ($a['exp'] ?? 0) >= time()) {
            return ['uid' => (int) $a['uid'], 'nombre' => (string) $a['nombre']];
        }
        return null;
    }

    private static function autorizar(int $idContrato): void
    {
        if (in_array(self::rol(), self::JEFES, true)) {
            self::responder(['success' => true, 'nombre' => (string) ($_SESSION['nombre'] ?? $_SESSION['usuario'] ?? ''), 'propia' => true]);
        }
        $ahora = time();
        $fallos = array_values(array_filter((array) ($_SESSION['pago_aut_fallos'] ?? []), function ($t) use ($ahora) {
            return $t > $ahora - 300;
        }));
        if (count($fallos) >= self::AUT_MAX_FALLOS) {
            self::responder(['success' => false, 'error' => 'Demasiados intentos fallidos. Espere unos minutos.'], 429);
        }
        $usuario = self::texto('usuario', 50);
        $clave = (string) ($_POST['clave'] ?? '');
        if ($usuario === '' || $clave === '') {
            self::responder(['success' => false, 'error' => 'Escriba el usuario y la contraseña del jefe.'], 422);
        }
        try {
            $j = PagoModel::autorizar(self::idEmpresa(), $usuario, $clave);
        } catch (InvalidArgumentException $e) {
            $fallos[] = $ahora;
            $_SESSION['pago_aut_fallos'] = $fallos;
            throw $e;
        }
        $_SESSION['pago_aut_fallos'] = [];
        $_SESSION['pago_aut'][$idContrato] = ['uid' => $j['IdUsuario'], 'nombre' => $j['Nombre'], 'exp' => $ahora + self::AUT_MINUTOS * 60];
        self::responder(['success' => true, 'nombre' => $j['Nombre'], 'minutos' => self::AUT_MINUTOS]);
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
                        'puedeAnular' => in_array(self::rol(), self::ANULAR, true),
                        'puedeAutorizar' => in_array(self::rol(), self::JEFES, true),
                        'cajas'       => PagoModel::cajasActivas(self::idEmpresa()),
                        'metodos'     => PagoModel::metodos(),
                    ]);

                case 'buscar':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + PagoModel::buscar(self::idEmpresa(), trim((string) ($_GET['q'] ?? '')), (int) ($_GET['atraso'] ?? 0) === 1));

                case 'ficha':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + PagoModel::ficha(self::id(), self::idEmpresa()));

                case 'simular':
                    self::exigir(self::COBRAR);
                    self::responder(['success' => true, 'data' => PagoModel::simular(self::idEmpresa(), self::id(), (string) ($_GET['monto'] ?? $_POST['monto'] ?? ''), (string) ($_GET['fecha'] ?? $_POST['fecha'] ?? ''), max(0, min(2, (int) ($_GET['continua'] ?? $_POST['continua'] ?? 0))))]);

                case 'autorizar':
                    self::soloPost();
                    self::exigir(self::COBRAR);
                    self::autorizar(self::id());

                case 'cobrar':
                    self::soloPost();
                    self::exigir(self::COBRAR);
                    $idContrato = self::id();
                    $continua = max(0, min(2, (int) ($_POST['continua'] ?? 0)));
                    $aut = $continua > 0 ? self::autorizacion($idContrato) : null;
                    $r = PagoModel::cobrar(self::idEmpresa(), self::idUsuario(), $idContrato, [
                        'continua'    => $continua,
                        'autoriza'    => $aut ? $aut['uid'] : 0,
                        'autoriza_nombre' => $aut ? $aut['nombre'] : '',
                        'monto'       => self::texto('monto', 30),
                        'fecha'       => self::texto('fecha', 10),
                        'metodo'      => self::texto('metodo', 20),
                        'caja'        => (int) ($_POST['caja'] ?? 0),
                        'referencia'  => self::texto('referencia', 100),
                        'observacion' => self::texto('observacion', 400),
                        'voucher'     => self::archivoSubido('voucher', false),
                    ]);
                    unset($_SESSION['pago_aut'][$idContrato]);
                    self::responder(['success' => true, 'recibo' => $r, 'msg' => 'Recibo ' . $r['Numero'] . ' emitido.' . ($r['Liquidado'] ? ' El contrato quedó totalmente pagado.' : '')]);

                case 'recibo':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + PagoModel::recibo(self::id(), self::idEmpresa()));

                case 'recientes':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + PagoModel::recientes(
                        self::idEmpresa(),
                        trim((string) ($_GET['desde'] ?? '')),
                        trim((string) ($_GET['hasta'] ?? '')),
                        strtoupper(trim((string) ($_GET['estado'] ?? ''))),
                        trim((string) ($_GET['q'] ?? ''))
                    ));

                case 'verVoucher':
                    self::exigir(self::VER);
                    $v = PagoModel::voucher(self::idEmpresa(), self::id());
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
                    self::exigir(self::COBRAR);
                    PagoModel::subirVoucher(self::idEmpresa(), self::idUsuario(), self::id(), self::archivoSubido('voucher', true));
                    self::responder(['success' => true, 'msg' => 'Voucher archivado.']);

                case 'anular':
                    self::soloPost();
                    self::exigir(self::ANULAR);
                    PagoModel::anular(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Recibo anulado y saldo restaurado.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[PagoController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
PagoController::procesarPeticion();
