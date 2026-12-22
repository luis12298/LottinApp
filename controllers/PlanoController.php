<?php
require_once __DIR__ . '/../models/PlanoModel.php';

class PlanoController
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
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($codigo);
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    private static function idEtapa(): int
    {
        $id = (int) ($_POST['etapa'] ?? $_GET['etapa'] ?? 0);
        if ($id <= 0) {
            self::responder(['success' => false, 'error' => 'Seleccione la etapa.'], 422);
        }
        return $id;
    }

    private static function mensajeSubida(int $codigo): string
    {
        switch ($codigo) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'El archivo supera el tamaño permitido por el servidor.';
            case UPLOAD_ERR_PARTIAL:
                return 'El archivo se subió incompleto, intente de nuevo.';
            case UPLOAD_ERR_NO_FILE:
                return 'Seleccione el archivo del plano.';
            default:
                return 'No se pudo recibir el archivo.';
        }
    }

    public static function procesarPeticion()
    {
        ini_set('display_errors', '0');
        date_default_timezone_set('America/Tegucigalpa');
        self::sesion();

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            switch ($action) {

                case 'datos':
                    self::exigir(self::VER);
                    self::responder([
                        'success'        => true,
                        'puedeGestionar' => in_array(self::rol(), self::GESTIONAR, true),
                    ] + PlanoModel::datos(self::idEmpresa(), self::idEtapa()));

                case 'imagen':
                    self::exigir(self::VER);
                    $img = PlanoModel::imagen(self::idEmpresa(), self::idEtapa());
                    session_write_close();
                    header('Content-Type: ' . $img['mime']);
                    header('Content-Length: ' . $img['tam']);
                    header('Cache-Control: private, max-age=86400');
                    header('X-Content-Type-Options: nosniff');
                    readfile($img['ruta']);
                    exit;

                case 'subir':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $f = $_FILES['plano'] ?? null;
                    if (!$f || !is_array($f) || !isset($f['error'])) {
                        self::responder(['success' => false, 'error' => 'Seleccione el archivo del plano.'], 422);
                    }
                    if ($f['error'] !== UPLOAD_ERR_OK) {
                        self::responder(['success' => false, 'error' => self::mensajeSubida((int) $f['error'])], 422);
                    }
                    if (!is_uploaded_file($f['tmp_name'])) {
                        self::responder(['success' => false, 'error' => 'Archivo no válido.'], 422);
                    }
                    $r = PlanoModel::guardarPlano(self::idEmpresa(), self::idUsuario(), self::idEtapa(), $f['tmp_name']);
                    self::responder(['success' => true, 'aviso' => $r['aviso'], 'msg' => 'Plano guardado.']);

                case 'quitar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    PlanoModel::quitarPlano(self::idEmpresa(), self::idUsuario(), self::idEtapa());
                    self::responder(['success' => true, 'msg' => 'Plano eliminado.']);

                case 'guardarZonas':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $z = json_decode((string) ($_POST['zonas'] ?? ''), true);
                    if (!is_array($z)) {
                        self::responder(['success' => false, 'error' => 'No hay zonas para guardar.'], 422);
                    }
                    $n = PlanoModel::guardarZonas(self::idEmpresa(), self::idUsuario(), self::idEtapa(), $z);
                    self::responder(['success' => true, 'cantidad' => $n, 'msg' => $n === 1 ? 'Se guardó 1 zona.' : "Se guardaron $n zonas."]);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[PlanoController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
PlanoController::procesarPeticion();
