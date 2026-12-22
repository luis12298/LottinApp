<?php
require_once __DIR__ . '/../models/ConfiguracionModel.php';
require_once __DIR__ . '/../models/LicenciaModel.php';

class ConfiguracionController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE'];
    private const GESTIONAR = ['ADMIN'];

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
                    self::responder(['success' => true, 'rol' => self::rol(), 'puedeGestionar' => in_array(self::rol(), self::GESTIONAR, true)] + ConfiguracionModel::obtener($e, $u));

                case 'guardarEmpresa':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $r = ConfiguracionModel::guardarEmpresa($e, $u, [
                        'nombre' => self::texto('nombre', 100),
                        'razon' => self::texto('razon', 150),
                        'rtn' => self::texto('rtn', 30),
                        'direccion' => self::texto('direccion', 150),
                        'telefonos' => self::texto('telefonos', 80),
                        'correo' => self::texto('correo', 150),
                    ]);
                    $_SESSION['empresa'] = $r['nombre'];
                    self::responder(['success' => true, 'rtn' => $r['rtn'], 'msg' => 'Datos de la empresa guardados.']);

                case 'guardarPortal':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ConfiguracionModel::guardarPortal($e, $u, ($_POST['vendedores'] ?? '0') === '1', ($_POST['precio'] ?? '0') === '1', (float) str_replace(',', '', (string) ($_POST['varaMin'] ?? '0')));
                    self::responder(['success' => true, 'msg' => 'Portal de vendedores guardado.']);

                case 'subirLogo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $ruta = ConfiguracionModel::subirLogo($e, $u, self::archivoSubido('logo', true));
                    self::responder(['success' => true, 'logo' => $ruta, 'msg' => 'Logo actualizado.']);

                case 'quitarLogo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ConfiguracionModel::quitarLogo($e, $u);
                    self::responder(['success' => true, 'msg' => 'Logo quitado.']);

                case 'guardarFinanzas':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ConfiguracionModel::guardarFinanzas($e, $u, (int) ($_POST['proyecto'] ?? 0), [
                        'tipoMora' => self::texto('tipoMora', 40),
                        'valorMora' => self::texto('valorMora', 15),
                        'diasGracia' => self::texto('diasGracia', 5),
                        'tasa' => self::texto('tasa', 10),
                        'metodo' => self::texto('metodo', 20),
                        'frecuencia' => self::texto('frecuencia', 20),
                        'cuotasMax' => self::texto('cuotasMax', 5),
                        'primaMinPct' => self::texto('primaMinPct', 10),
                        'diasVenc' => self::texto('diasVenc', 5),
                        'abonoExtra' => ($_POST['abonoExtra'] ?? '') === '1',
                    ]);
                    self::responder(['success' => true, 'msg' => 'Configuración financiera guardada.']);

                case 'quitarFinanzas':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ConfiguracionModel::quitarFinanzasProyecto($e, $u, (int) ($_POST['proyecto'] ?? 0));
                    self::responder(['success' => true, 'msg' => 'El proyecto vuelve a usar la configuración general.']);

                case 'guardarPlantilla':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ConfiguracionModel::guardarPlantilla($e, $u, self::texto('codigo', 40), self::texto('texto', 2100));
                    self::responder(['success' => true, 'msg' => 'Mensaje guardado.']);

                case 'restaurarPlantilla':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ConfiguracionModel::restaurarPlantilla($e, $u, self::texto('codigo', 40));
                    self::responder(['success' => true, 'msg' => 'Se restauró el mensaje original.']);

                case 'vistaPrevia':
                    self::soloPost();
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'texto' => ConfiguracionModel::vistaPrevia($e, self::texto('codigo', 40), self::texto('texto', 2100))]);

                case 'guardarCorreo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ConfiguracionModel::guardarCorreo($u, $e, [
                        'host' => self::texto('host', 150),
                        'puerto' => self::texto('puerto', 6),
                        'seguridad' => self::texto('seguridad', 5),
                        'usuario' => self::texto('usuario', 150),
                        'clave' => (string) ($_POST['clave'] ?? ''),
                        'remitenteCorreo' => self::texto('remitenteCorreo', 150),
                        'remitenteNombre' => self::texto('remitenteNombre', 80),
                    ]);
                    self::responder(['success' => true, 'msg' => 'Configuración de correo guardada.']);

                case 'probarCorreo':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'msg' => ConfiguracionModel::probarCorreo($e, $u, self::texto('destino', 150))]);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $ex) {
            $c = $ex->getCode();
            self::responder(['success' => false, 'error' => $ex->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $ex) {
            error_log('[ConfiguracionController] ' . $ex->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $ex->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
ConfiguracionController::procesarPeticion();
