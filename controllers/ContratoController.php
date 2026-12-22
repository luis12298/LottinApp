<?php
require_once __DIR__ . '/../models/ContratoModel.php';
require_once __DIR__ . '/../models/ContratoDocumentoModel.php';

class ContratoController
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

    private static function mensajeSubida(int $codigo): string
    {
        switch ($codigo) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'El archivo supera el tamaño permitido por el servidor.';
            case UPLOAD_ERR_PARTIAL:
                return 'El archivo se subió incompleto, intente de nuevo.';
            case UPLOAD_ERR_NO_FILE:
                return 'Seleccione el PDF del contrato.';
            default:
                return 'No se pudo recibir el archivo.';
        }
    }

    private static function datos(): array
    {
        return [
            'modalidad'    => self::texto('modalidad', 30),
            'inmueble'     => (int) ($_POST['inmueble'] ?? 0),
            'cliente'      => (int) ($_POST['cliente'] ?? 0),
            'fechaInicio'  => self::texto('fechaInicio', 10),
            'precio'       => self::texto('precio', 30),
            'conPrima'     => (int) ($_POST['conPrima'] ?? 0) === 1,
            'prima'        => self::texto('prima', 30),
            'frecuencia'   => self::texto('frecuencia', 15),
            'numCuotas'    => (int) ($_POST['numCuotas'] ?? 0),
            'tasa'         => self::texto('tasa', 15),
            'metodo'       => self::texto('metodo', 15),
            'fechaPrimera' => self::texto('fechaPrimera', 10),
            'condiciones'  => self::texto('condiciones', 2000),
        ];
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
                    ] + ContratoModel::inicio(self::idEmpresa()));

                case 'configuracion':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => ContratoModel::configuracion(self::idEmpresa(), (int) ($_GET['proyecto'] ?? 0))]);

                case 'buscarInmuebles':
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'data' => ContratoModel::buscarInmuebles(self::idEmpresa(), trim((string) ($_GET['q'] ?? '')), (int) ($_GET['proyecto'] ?? 0))]);

                case 'buscarClientes':
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'data' => ContratoModel::buscarClientes(self::idEmpresa(), trim((string) ($_GET['q'] ?? '')))]);

                case 'listar':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ContratoModel::listar(self::idEmpresa(), [
                        'estado'    => strtoupper(trim((string) ($_GET['estado'] ?? ''))),
                        'modalidad' => strtoupper(trim((string) ($_GET['modalidad'] ?? ''))),
                        'proyecto'  => (int) ($_GET['proyecto'] ?? 0),
                        'cliente'   => (int) ($_GET['cliente'] ?? 0),
                        'q'         => trim((string) ($_GET['q'] ?? '')),
                    ]));

                case 'detalle':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ContratoModel::detalle(self::id(), self::idEmpresa()));

                case 'simular':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    self::responder(['success' => true, 'data' => ContratoModel::simular(self::idEmpresa(), self::datos())]);

                case 'crear':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $r = ContratoModel::crear(self::idEmpresa(), self::idUsuario(), self::datos());
                    self::responder(['success' => true, 'id' => $r['id'], 'numero' => $r['numero'], 'msg' => 'Contrato ' . $r['numero'] . ' creado.']);

                case 'cancelar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ContratoModel::cancelar(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Contrato cancelado; el inmueble quedó disponible.']);

                case 'documentos':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => ContratoDocumentoModel::listar(self::idEmpresa(), self::id())]);

                case 'verDocumento':
                    self::exigir(self::VER);
                    $a = ContratoDocumentoModel::archivo(self::idEmpresa(), self::id());
                    session_write_close();
                    $nombre = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $a['nombre']);
                    header_remove('Content-Type');
                    header('Content-Type: application/pdf');
                    header('Content-Length: ' . $a['tam']);
                    header('Content-Disposition: inline; filename="' . $nombre . '"');
                    header('Cache-Control: private, max-age=0');
                    header('X-Content-Type-Options: nosniff');
                    readfile($a['ruta']);
                    exit;

                case 'subirDocumento':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $f = $_FILES['archivo'] ?? null;
                    if (!$f || !is_array($f) || !isset($f['error'])) {
                        self::responder(['success' => false, 'error' => 'Seleccione el PDF del contrato.'], 422);
                    }
                    if ($f['error'] !== UPLOAD_ERR_OK) {
                        self::responder(['success' => false, 'error' => self::mensajeSubida((int) $f['error'])], 422);
                    }
                    if (!is_uploaded_file($f['tmp_name'])) {
                        self::responder(['success' => false, 'error' => 'Archivo no válido.'], 422);
                    }
                    $idDoc = ContratoDocumentoModel::guardar(self::idEmpresa(), self::idUsuario(), self::id(), $f['tmp_name'], (string) $f['name'], strtoupper(self::texto('tipo', 20)), self::texto('descripcion', 300));
                    self::responder(['success' => true, 'id' => $idDoc, 'msg' => 'Documento guardado.']);

                case 'quitarDocumento':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    ContratoDocumentoModel::quitar(self::idEmpresa(), self::idUsuario(), self::id(), self::texto('motivo', 300));
                    self::responder(['success' => true, 'msg' => 'Documento retirado del contrato.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[ContratoController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
ContratoController::procesarPeticion();
