<?php
session_start();
require_once __DIR__ . '/../models/CajaModel.php';

/**
 * Controlador de Caja.
 *
 * Variables de sesión que debe dejar el login:
 *   $_SESSION['IdUsuario']   int      usuario autenticado
 *   $_SESSION['IdSucursal']  int      sucursal en la que trabaja (los niveles globales la eligen al entrar)
 *   $_SESSION['permisos']    string[] códigos de permiso del nivel (tabla permiso / nivelpermiso)
 *
 * Permisos que usa este módulo:
 *   caja.abrir        abrir, mover dinero y cerrar SU caja (los cajeros)
 *   reporte.sucursal  ver el historial y el detalle de las cajas de TODOS los usuarios de la sucursal
 */
class CajaController
{
    /**
     * MODO DEPURACIÓN: mientras sea true, el error real de PHP/MySQL se muestra
     * en el mensaje (y en la consola del navegador). Ponlo en false en producción.
     */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $idUsuario = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($idUsuario <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }
        $idSucursal = (int) ($_SESSION['IdSucursal'] ?? 0);

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'estado'               => self::estado($idUsuario),
                'abrir'                => self::abrir($idUsuario, $idSucursal),
                'resumen'              => self::resumen($idUsuario),
                'movimientos'          => self::movimientos($idUsuario),
                'registrar_movimiento' => self::registrarMovimiento($idUsuario),
                'anular_movimiento'    => self::anularMovimiento($idUsuario),
                'cerrar'               => self::cerrar($idUsuario),
                'historial'            => self::historial($idUsuario, $idSucursal),
                'obtener'              => self::obtener($idUsuario, $idSucursal),
                default                => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            // Errores de validación o reglas de negocio: se muestran al usuario
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CajaController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    /* ---------------------------- acciones ---------------------------- */

    /**
     * Lo consulta el layout al cargar cada pantalla.
     * requiereCaja = false para quien no maneja dinero (técnicos, bodegueros...): el layout no le pide apertura.
     */
    private static function estado(int $idUsuario): void
    {
        if (!self::puede('caja.abrir')) {
            self::responder(['success' => true, 'requiereCaja' => false, 'abierta' => false, 'caja' => null]);
        }
        $caja   = CajaModel::estado($idUsuario);
        $turnos = $caja ? [] : CajaModel::turnos();
        self::responder([
            'success'       => true,
            'requiereCaja'  => true,
            'abierta'       => $caja !== null,
            'caja'          => $caja,
            'turnos'        => array_map(fn($t) => ['IdTurno' => $t['IdTurno'], 'Nombre' => $t['Nombre']], $turnos),
            'turnoSugerido' => $caja ? null : CajaModel::turnoSugerido($turnos),
        ]);
    }

    private static function abrir(int $idUsuario, int $idSucursal): void
    {
        self::exigir('caja.abrir');
        if ($idSucursal <= 0) {
            throw new InvalidArgumentException('Seleccione la sucursal en la que va a trabajar.');
        }
        $monto   = self::monto('monto', 'El monto inicial');
        $idTurno = (int) ($_POST['idTurno'] ?? 0);
        $id      = CajaModel::abrir($idUsuario, $idSucursal, $monto, $idTurno > 0 ? $idTurno : null);
        self::responder(['success' => true, 'IdCaja' => $id]);
    }

    private static function resumen(int $idUsuario): void
    {
        self::exigir('caja.abrir');
        $caja = self::miCaja($idUsuario);
        self::responder(['success' => true] + CajaModel::resumen((int) $caja['IdCaja']));
    }

    private static function movimientos(int $idUsuario): void
    {
        self::exigir('caja.abrir');
        $caja = self::miCaja($idUsuario);
        self::responder(['success' => true, 'data' => CajaModel::movimientos((int) $caja['IdCaja'])]);
    }

    private static function registrarMovimiento(int $idUsuario): void
    {
        self::exigir('caja.abrir');
        $caja = self::miCaja($idUsuario);

        $tipo = $_POST['tipo'] ?? '';
        if (!in_array($tipo, ['Entrada', 'Salida'], true)) {
            throw new InvalidArgumentException('Tipo de movimiento no válido.');
        }
        $monto = self::monto('monto', 'El monto', false);
        $detalle = trim($_POST['detalle'] ?? '');
        if (CajaModel::largo($detalle) < 3 || CajaModel::largo($detalle) > 250) {
            throw new InvalidArgumentException('Explique el motivo del movimiento (3 a 250 caracteres).');
        }

        $id = CajaModel::registrarMovimiento((int) $caja['IdCaja'], $idUsuario, $tipo, $monto, $detalle);
        self::responder(['success' => true, 'id' => $id]);
    }

    private static function anularMovimiento(int $idUsuario): void
    {
        self::exigir('caja.abrir');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Movimiento no válido.');
        }
        $motivo = trim($_POST['motivo'] ?? '');
        if (CajaModel::largo($motivo) < 3 || CajaModel::largo($motivo) > 250) {
            throw new InvalidArgumentException('Escriba el motivo de la anulación (3 a 250 caracteres).');
        }
        CajaModel::anularMovimiento($id, $idUsuario, $motivo);
        self::responder(['success' => true]);
    }

    private static function cerrar(int $idUsuario): void
    {
        self::exigir('caja.abrir');
        $caja      = self::miCaja($idUsuario);
        $contado   = self::monto('contado', 'El efectivo contado');
        $observacion = trim($_POST['observacion'] ?? '');
        if (CajaModel::largo($observacion) > 250) {
            throw new InvalidArgumentException('La observación es muy larga (máx. 250 caracteres).');
        }
        $r = CajaModel::cerrar((int) $caja['IdCaja'], $idUsuario, $contado, $observacion);
        self::responder(['success' => true] + $r);
    }

    private static function historial(int $idUsuario, int $idSucursal): void
    {
        self::exigir('caja.abrir', 'reporte.sucursal'); // cajero (lo suyo) o supervisor (todo)
        if ($idSucursal <= 0) {
            throw new InvalidArgumentException('Seleccione la sucursal.');
        }
        $hoy   = date('Y-m-d');
        $desde = self::fecha($_GET['desde'] ?? '', date('Y-m-d', strtotime('-7 days')));
        $hasta = self::fecha($_GET['hasta'] ?? '', $hoy);
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        $veTodas = self::puede('reporte.sucursal');
        self::responder([
            'success' => true,
            'veTodas' => $veTodas,
            'data'    => CajaModel::historial($idSucursal, $desde, $hasta, $veTodas ? null : $idUsuario),
        ]);
    }

    private static function obtener(int $idUsuario, int $idSucursal): void
    {
        self::exigir('caja.abrir', 'reporte.sucursal');
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $r  = $id > 0 ? CajaModel::obtener($id, $idSucursal, self::puede('reporte.sucursal') ? null : $idUsuario) : null;
        if (!$r) {
            self::responder(['success' => false, 'error' => 'Caja no encontrada.']);
        }
        self::responder(['success' => true] + $r);
    }

    /* -------------------------- utilidades ---------------------------- */

    private static function puede(string $codigo): bool
    {
        return in_array($codigo, $_SESSION['permisos'] ?? [], true);
    }

    /** Exige al menos UNO de los permisos indicados. */
    private static function exigir(string ...$codigos): void
    {
        foreach ($codigos as $c) {
            if (self::puede($c)) {
                return;
            }
        }
        http_response_code(403);
        self::responder(['success' => false, 'error' => 'No tiene permiso para esta acción.']);
    }

    /** Caja abierta del usuario o error de negocio. */
    private static function miCaja(int $idUsuario): array
    {
        $caja = CajaModel::estado($idUsuario);
        if (!$caja) {
            throw new InvalidArgumentException('No tiene una caja abierta.');
        }
        return $caja;
    }

    /** Monto con 2 decimales. $permiteCero = false exige un valor mayor que cero (movimientos manuales). */
    private static function monto(string $campo, string $etiqueta, bool $permiteCero = true): float
    {
        $raw = trim((string) ($_POST[$campo] ?? ''));
        $v   = filter_var($raw, FILTER_VALIDATE_FLOAT);
        if ($raw === '' || $v === false || $v < 0 || $v > 9999999.99) {
            throw new InvalidArgumentException("$etiqueta no es válido.");
        }
        $v = round($v, 2);
        if (!$permiteCero && $v <= 0) {
            throw new InvalidArgumentException("$etiqueta debe ser mayor que cero.");
        }
        return $v;
    }

    private static function fecha(string $raw, string $porDefecto): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return $porDefecto;
        }
        $d = DateTime::createFromFormat('Y-m-d', $raw);
        if (!$d || $d->format('Y-m-d') !== $raw) {
            throw new InvalidArgumentException('Fecha no válida.');
        }
        return $raw;
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
CajaController::handle();
