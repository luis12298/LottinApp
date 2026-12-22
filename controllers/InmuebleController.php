<?php
require_once __DIR__ . '/../models/InmuebleModel.php';

class InmuebleController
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

    private static function numero(string $clave, string $nombre): ?float
    {
        $v = trim((string) ($_POST[$clave] ?? ''));
        if ($v === '') {
            return null;
        }
        $v = str_replace(',', '', $v);
        if (!is_numeric($v) || (float) $v > 999999999999.99) {
            throw new InvalidArgumentException($nombre . ' no es un número válido.');
        }
        return round((float) $v, 4);
    }

    private static function entero(string $clave, string $nombre): ?int
    {
        $n = self::numero($clave, $nombre);
        return $n === null ? null : (int) round($n);
    }

    private static function filtros(): array
    {
        $tipo   = strtoupper(trim((string) ($_GET['tipo'] ?? '')));
        $estado = strtoupper(trim((string) ($_GET['estado'] ?? '')));
        $buscar = trim((string) ($_GET['buscar'] ?? ''));
        return [
            'proyecto' => (int) ($_GET['proyecto'] ?? 0),
            'etapa'    => (int) ($_GET['etapa'] ?? 0),
            'tipo'     => in_array($tipo, ['LOTE', 'VIVIENDA'], true) ? $tipo : '',
            'estado'   => in_array($estado, ['DISPONIBLE', 'RESERVADO', 'VENDIDO', 'FINANCIADO', 'PAGADO', 'RETIRADO'], true) ? $estado : '',
            'buscar'   => preg_match('/^.{0,60}/us', $buscar, $m) ? $m[0] : '',
        ];
    }

    private static function caracteristicas(): array
    {
        $j = json_decode((string) ($_POST['caracteristicas'] ?? '[]'), true);
        return is_array($j) ? $j : [];
    }

    private static function datosInmueble(): array
    {
        $tipo = strtoupper(self::texto('tipo', 10));
        return [
            'tipo'          => $tipo,
            'codigo'        => self::texto('codigo', 30),
            'bloque'        => self::texto('bloque', 50),
            'areaM2'        => self::numero('areaM2', 'El área en m²'),
            'precio'        => self::numero('precio', 'El precio'),
            'situacion'     => strtoupper(self::texto('situacion', 20)) ?: 'DISPONIBLE',
            'observaciones' => self::texto('observaciones', 500),
            'caracteristicas' => self::caracteristicas(),
            'vivienda'      => $tipo === 'VIVIENDA' ? [
                'construccion' => self::numero('construccion', 'El área de construcción'),
                'habitaciones' => self::entero('habitaciones', 'Las habitaciones'),
                'banos'        => self::numero('banos', 'Los baños'),
                'niveles'      => self::entero('niveles', 'Los niveles'),
                'parqueos'     => self::entero('parqueos', 'Los parqueos'),
                'modelo'       => self::texto('modelo', 50),
                'acabados'     => self::texto('acabados', 255),
            ] : null,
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
                        'success' => true,
                        'empresa' => $_SESSION['empresa'] ?? '',
                        'moneda' => 'L',
                        'factorV2' => InmuebleModel::factorV2(self::idEmpresa()),
                        'puedeGestionar' => in_array(self::rol(), self::GESTIONAR, true)
                    ] + InmuebleModel::catalogo(self::idEmpresa()));

                case 'listar':
                    self::exigir(self::VER);
                    $f = self::filtros();
                    self::responder([
                        'success' => true,
                        'data'    => InmuebleModel::listar(self::idEmpresa(), $f),
                        'resumen' => InmuebleModel::resumen(self::idEmpresa(), $f),
                    ]);

                case 'obtener':
                    self::exigir(self::VER);
                    $id = (int) ($_GET['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    $i = InmuebleModel::obtener($id, self::idEmpresa());
                    if (!$i) {
                        self::responder(['success' => false, 'error' => 'Inmueble no encontrado.'], 404);
                    }
                    self::responder(['success' => true, 'data' => $i]);

                case 'guardar':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    $idEtapa = (int) ($_POST['idEtapa'] ?? 0);
                    if ($idEtapa <= 0) {
                        self::responder(['success' => false, 'error' => 'Seleccione la etapa.'], 422);
                    }
                    $nuevo = InmuebleModel::guardar(self::idEmpresa(), self::idUsuario(), $id, $idEtapa, self::datosInmueble());
                    self::responder(['success' => true, 'id' => $nuevo, 'msg' => $id > 0 ? 'Inmueble actualizado.' : 'Inmueble creado.']);

                case 'serie':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $idEtapa = (int) ($_POST['idEtapa'] ?? 0);
                    if ($idEtapa <= 0) {
                        self::responder(['success' => false, 'error' => 'Seleccione la etapa.'], 422);
                    }
                    $n = InmuebleModel::serie(self::idEmpresa(), self::idUsuario(), $idEtapa, [
                        'tipo'    => strtoupper(self::texto('tipo', 10)),
                        'bloque'  => self::texto('bloque', 50),
                        'desde'   => self::entero('desde', 'El número inicial'),
                        'hasta'   => self::entero('hasta', 'El número final'),
                        'digitos' => self::entero('digitos', 'Los dígitos'),
                        'areaM2'  => self::numero('areaM2', 'El área en m²'),
                        'precio'  => self::numero('precio', 'El precio'),
                    ]);
                    self::responder(['success' => true, 'cantidad' => $n, 'msg' => "Se crearon $n inmuebles."]);

                case 'guardarFactor':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $factor = self::numero('factor', 'El factor');
                    if ($factor === null) {
                        self::responder(['success' => false, 'error' => 'Escriba el factor.'], 422);
                    }
                    InmuebleModel::guardarFactor(self::idEmpresa(), self::idUsuario(), $factor);
                    self::responder(['success' => true, 'factor' => $factor, 'msg' => 'Factor de varas cuadradas actualizado.']);

                case 'estado':
                    self::soloPost();
                    self::exigir(self::GESTIONAR);
                    $id = (int) ($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        self::responder(['success' => false, 'error' => 'ID requerido.'], 422);
                    }
                    $estado = strtoupper(trim((string) ($_POST['estado'] ?? '')));
                    InmuebleModel::cambiarEstado(self::idEmpresa(), self::idUsuario(), $id, $estado);
                    self::responder(['success' => true, 'msg' => 'Estado actualizado a ' . strtolower($estado) . '.']);

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            error_log('[InmuebleController] ' . $e->getMessage());
            self::responder(['success' => false, 'error' => self::DEBUG ? 'Error: ' . $e->getMessage() : 'Error del servidor, intente de nuevo.'], 500);
        }
    }
}
InmuebleController::procesarPeticion();
