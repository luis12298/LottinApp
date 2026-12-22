<?php
require_once __DIR__ . '/../models/ClienteModel.php';

class ClienteController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const EDITAR    = ['ADMIN', 'GERENTE', 'CAJERO'];
    private const ESTADO    = ['ADMIN', 'GERENTE'];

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

    private static function referencias(): array
    {
        $j = json_decode((string) ($_POST['referencias'] ?? '[]'), true);
        return is_array($j) ? array_slice($j, 0, 20) : [];
    }

    private static function datos(): array
    {
        return [
            'nombre'          => self::texto('nombre', 150),
            'apellido'        => self::texto('apellido', 150),
            'identidad'       => self::texto('identidad', 40),
            'fechaNacimiento' => self::texto('fechaNacimiento', 10),
            'sexo'            => self::texto('sexo', 1),
            'estadoCivil'     => self::texto('estadoCivil', 20),
            'codigoPais'      => self::texto('codigoPais', 5),
            'telefono'        => self::texto('telefono', 30),
            'codigoPais2'     => self::texto('codigoPais2', 5),
            'telefono2'       => self::texto('telefono2', 30),
            'email'           => self::texto('email', 200),
            'direccion'       => self::texto('direccion', 400),
            'referencia'      => self::texto('referencia', 400),
            'ocupacion'       => self::texto('ocupacion', 150),
            'lugarTrabajo'    => self::texto('lugarTrabajo', 200),
            'ingresoMensual'  => self::texto('ingresoMensual', 20),
            'observacion'     => self::texto('observacion', 400),
            'estado'          => self::texto('estado', 12),
            'referencias'     => self::referencias(),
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
                        'success'      => true,
                        'empresa'      => $_SESSION['empresa'] ?? '',
                        'paises'       => ClienteModel::paises(),
                        'estados'      => ClienteModel::estados(),
                        'puedeEditar'  => in_array(self::rol(), self::EDITAR, true),
                        'puedeEstado'  => in_array(self::rol(), self::ESTADO, true),
                        'limite'       => ClienteModel::LIMITE,
                    ]);

                case 'listar':
                    self::exigir(self::VER);
                    $filas = ClienteModel::listar(
                        self::idEmpresa(),
                        preg_match('/^.{0,60}/us', trim((string) ($_GET['q'] ?? '')), $m) ? $m[0] : '',
                        strtoupper(trim((string) ($_GET['estado'] ?? '')))
                    );
                    $truncado = count($filas) > ClienteModel::LIMITE;
                    self::responder([
                        'success'  => true,
                        'data'     => array_slice($filas, 0, ClienteModel::LIMITE),
                        'truncado' => $truncado,
                        'resumen'  => ClienteModel::resumen(self::idEmpresa()),
                    ]);

                case 'obtener':
                    self::exigir(self::VER);
                    $id = (int) ($_GET['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    $c = ClienteModel::obtener($id, self::idEmpresa());
                    if (!$c) {
                        self::responder(['success' => false, 'error' => 'Cliente no encontrado.'], 404);
                    }
                    self::responder(['success' => true, 'data' => $c]);

                case 'guardar':
                    self::soloPost();
                    self::exigir(self::EDITAR);
                    $d = self::datos();
                    $d['estado'] = '';
                    $id = ClienteModel::guardar(self::idEmpresa(), self::idUsuario(), 0, $d, false);
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Cliente registrado.']);

                case 'actualizar':
                    self::soloPost();
                    self::exigir(self::EDITAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    ClienteModel::guardar(self::idEmpresa(), self::idUsuario(), $id, self::datos(), in_array(self::rol(), self::ESTADO, true));
                    self::responder(['success' => true, 'id' => $id, 'msg' => 'Cliente actualizado.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[ClienteController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
ClienteController::procesarPeticion();
