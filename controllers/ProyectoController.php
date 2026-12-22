<?php
require_once __DIR__ . '/../models/ProyectoModel.php';

class ProyectoController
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
                        'success'         => true,
                        'empresa'         => $_SESSION['empresa'] ?? '',
                        'puedeGestionar'  => in_array(self::rol(), self::GESTIONAR, true),
                        'resumen'         => ProyectoModel::resumen(self::idEmpresa()),
                    ]);

                case 'listar':
                    self::exigir(self::VER);
                    $estado = strtoupper(trim((string) ($_GET['estado'] ?? '')));
                    $buscar = trim((string) ($_GET['buscar'] ?? ''));
                    self::responder([
                        'success' => true,
                        'data'    => ProyectoModel::listar(
                            self::idEmpresa(),
                            in_array($estado, ['ACTIVO', 'INACTIVO'], true) ? $estado : '',
                            preg_match('/^.{0,60}/us', $buscar, $m) ? $m[0] : ''
                        ),
                        'resumen' => ProyectoModel::resumen(self::idEmpresa()),
                    ]);

                case 'obtener':
                    self::exigir(self::VER);
                    $id = (int) ($_GET['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    $p = ProyectoModel::obtener($id, self::idEmpresa());
                    if (!$p) {
                        self::responder(['success' => false, 'error' => 'Proyecto no encontrado.'], 404);
                    }
                    self::responder(['success' => true, 'data' => $p]);

                case 'guardar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    $nuevoId = ProyectoModel::guardar(self::idEmpresa(), self::idUsuario(), $id, [
                        'nombre'    => self::texto('nombre', 100),
                        'ubicacion' => self::texto('ubicacion', 200),
                        'contacto'  => self::texto('contacto', 80),
                        'telefono'  => self::texto('telefono', 20),
                    ]);
                    self::responder(['success' => true, 'id' => $nuevoId, 'msg' => $id > 0 ? 'Proyecto actualizado.' : 'Proyecto creado con su Etapa 1.']);

                case 'estado':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    $estado = strtoupper(trim((string) ($_POST['estado'] ?? '')));
                    ProyectoModel::cambiarEstado(self::idEmpresa(), self::idUsuario(), $id, $estado);
                    self::responder(['success' => true, 'msg' => $estado === 'ACTIVO' ? 'Proyecto activado.' : 'Proyecto inactivado.']);

                case 'etapas':
                    self::exigir(self::VER);
                    $id = (int) ($_GET['idProyecto'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'Proyecto requerido.'], 422);
                    }
                    self::responder(['success' => true, 'data' => ProyectoModel::etapas(self::idEmpresa(), $id)]);

                case 'guardarEtapa':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    $idProyecto = (int) ($_POST['idProyecto'] ?? 0);
                    if ($idProyecto <= 0) {
                        self::responder(['success' => false, 'error' => 'Proyecto requerido.'], 422);
                    }
                    $nuevoId = ProyectoModel::guardarEtapa(
                        self::idEmpresa(),
                        self::idUsuario(),
                        $id,
                        $idProyecto,
                        self::texto('nombre', 80),
                        self::texto('descripcion', 255)
                    );
                    self::responder(['success' => true, 'id' => $nuevoId, 'msg' => $id > 0 ? 'Etapa actualizada.' : 'Etapa creada.']);

                case 'estadoEtapa':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    $estado = strtoupper(trim((string) ($_POST['estado'] ?? '')));
                    ProyectoModel::cambiarEstadoEtapa(self::idEmpresa(), self::idUsuario(), $id, $estado);
                    self::responder(['success' => true, 'msg' => $estado === 'ACTIVA' ? 'Etapa activada.' : 'Etapa inactivada.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[ProyectoController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
ProyectoController::procesarPeticion();
