<?php
session_start();
require_once __DIR__ . '/../models/VentaModel.php';
require_once __DIR__ . '/../models/CajaModel.php'; // la venta se asienta en la caja abierta del usuario

/**
 * Controlador de Ventas (POS).
 *
 * Variables de sesión que deja el login: IdUsuario, IdSucursal, permisos (string[]).
 *
 * Permisos que usa este módulo:
 *   venta.crear   usar el POS (catálogo, cobrar)
 *
 * Precios, ISV y totales los calcula sp_crearVenta; este controlador solo valida lo que llega
 * y exige que el usuario tenga su caja abierta EN la sucursal de la sesión.
 */
class VentaController
{
    /** MODO DEPURACIÓN: true muestra el error real en el mensaje. Ponlo en false en producción. */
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
                'inicio'   => self::inicio($idUsuario, $idSucursal),
                'factura'  => self::factura($idSucursal),
                'catalogo' => self::catalogo($idSucursal),
                'cobrar'   => self::cobrar($idUsuario, $idSucursal),
                default    => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[VentaController] ' . $e->getMessage());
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

    /** Configuración del POS: ISV, métodos de pago y si el usuario tiene caja abierta en esta sucursal. */
    private static function inicio(int $idUsuario, int $idSucursal): void
    {
        self::exigir('venta.crear');
        $caja = CajaModel::estado($idUsuario);
        self::responder([
            'success' => true,
            'caja'    => $caja ? ['IdCaja' => (int) $caja['IdCaja'], 'Sucursal' => $caja['Sucursal']] : null,
            'sucursal' => (string) ($_SESSION['sucursal'] ?? ''),
            'puedeDescuento' => self::puede('venta.descuento'),
        ] + VentaModel::inicio($idSucursal));
    }

    /** Datos para imprimir una factura de esta sucursal (la venta recién cobrada o una reimpresión). */
    private static function factura(int $idSucursal): void
    {
        self::exigir('venta.crear');
        self::exigirSucursal($idSucursal);
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $d  = $id > 0 ? VentaModel::facturaParaImprimir($id, $idSucursal) : null;
        if ($d === null) {
            throw new InvalidArgumentException('Factura no encontrada en esta sucursal.');
        }
        self::responder(['success' => true] + $d);
    }

    /** Productos (con el disponible de la sucursal) y servicios. */
    private static function catalogo(int $idSucursal): void
    {
        self::exigir('venta.crear');
        self::exigirSucursal($idSucursal);
        self::responder(['success' => true, 'data' => VentaModel::catalogo($idSucursal)]);
    }

    private static function cobrar(int $idUsuario, int $idSucursal): void
    {
        self::exigir('venta.crear');
        self::exigirSucursal($idSucursal);

        $caja = CajaModel::estado($idUsuario);
        if (!$caja) {
            throw new InvalidArgumentException('No tiene una caja abierta. Abra su caja para poder cobrar.');
        }
        if ((int) $caja['IdSucursal'] !== $idSucursal) {
            throw new InvalidArgumentException('Su caja abierta es de otra sucursal (' . $caja['Sucursal'] . '). Ciérrela o cambie de sucursal.');
        }

        $tipoVenta = $_POST['tipoVenta'] ?? 'Contado';
        if (!in_array($tipoVenta, ['Contado', 'Credito'], true)) {
            throw new InvalidArgumentException('Tipo de venta no válido.');
        }

        $idCliente = (int) ($_POST['idCliente'] ?? 0);
        if ($idCliente === 1) {
            $idCliente = 0; // el cliente 1 es "Consumidor Final": la factura va con cliente NULL
        }
        if ($tipoVenta === 'Credito' && $idCliente <= 0) {
            throw new InvalidArgumentException('Una venta a crédito requiere un cliente registrado.');
        }

        $idMetodo = null;
        $recibido = null;
        $dias     = null;
        if ($tipoVenta === 'Contado') {
            $idMetodo = (int) ($_POST['idMetodoPago'] ?? 0);
            if ($idMetodo <= 0) {
                throw new InvalidArgumentException('Seleccione el método de pago.');
            }
            $raw = trim((string) ($_POST['montoRecibido'] ?? ''));
            if ($raw !== '' && $raw !== '0') {
                $v = filter_var($raw, FILTER_VALIDATE_FLOAT);
                if ($v === false || $v < 0 || $v > 9999999.99) {
                    throw new InvalidArgumentException('El monto recibido no es válido.');
                }
                $recibido = round($v, 2); // el SP verifica que alcance; vacío/0 = pago exacto
            }
        } else {
            $dias = self::diasCredito(trim((string) ($_POST['fechaVencimiento'] ?? '')));
        }

        $referencia = trim((string) ($_POST['referencia'] ?? ''));
        if (VentaModel::largo($referencia) > 100) {
            throw new InvalidArgumentException('La referencia es muy larga (máx. 100 caracteres).');
        }

        $idCot = (int) ($_POST['idCotizacion'] ?? 0);
        $venta = VentaModel::cobrar([
            'idSucursal'    => $idSucursal,
            'idCaja'        => (int) $caja['IdCaja'],
            'idCliente'     => $idCliente > 0 ? $idCliente : null,
            'tipoVenta'     => $tipoVenta,
            'idMetodoPago'  => $idMetodo,
            'montoRecibido' => $recibido,
            'referencia'    => $referencia === '' ? null : $referencia,
            'diasCredito'   => $dias,
            'items'         => VentaModel::normalizarItems((string) ($_POST['items'] ?? '')),
            'idUsuario'     => $idUsuario,
            'usarMayorista' => ($_POST['usarMayorista'] ?? '1') === '0' ? 0 : 1,
            'idCotizacion'  => $idCot > 0 ? $idCot : null,
            'descuentoPct'  => self::descuentoSolicitado($idSucursal),
        ]);
        self::responder(['success' => true, 'venta' => $venta]);
    }

    /* -------------------------- utilidades ---------------------------- */

    /**
     * El navegador solo manda conDescuento = 1; el porcentaje sale de Configuración, no de la petición.
     * Requiere el permiso venta.descuento. Devuelve 0 si no se pidió descuento.
     */
    private static function descuentoSolicitado(int $idSucursal): float
    {
        if (empty($_POST['conDescuento'])) {
            return 0.0;
        }
        if (!self::puede('venta.descuento')) {
            throw new InvalidArgumentException('No tiene permiso para aplicar descuentos.');
        }
        $pct = VentaModel::descuentoPct($idSucursal);
        if ($pct <= 0) {
            throw new InvalidArgumentException('El descuento no está habilitado (Configuración › Parámetros › Ventas).');
        }
        return $pct;
    }

    /** Fecha de vencimiento (opcional) a días desde hoy. Vacío = 30 días. */
    private static function diasCredito(string $fecha): int
    {
        if ($fecha === '') {
            return 30;
        }
        $f = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$f || $f->format('Y-m-d') !== $fecha) {
            throw new InvalidArgumentException('La fecha de vencimiento no es válida.');
        }
        $dias = VentaModel::diasHasta($fecha); // "hoy" lo decide la base de datos, igual que el SP (evita desfases de zona horaria)
        if ($dias < 0) {
            throw new InvalidArgumentException('La fecha de vencimiento no puede ser anterior a hoy.');
        }
        if ($dias > 730) {
            throw new InvalidArgumentException('El plazo de crédito no puede pasar de 2 años.');
        }
        return $dias;
    }

    private static function puede(string $codigo): bool
    {
        return in_array($codigo, $_SESSION['permisos'] ?? [], true);
    }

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

    private static function exigirSucursal(int $idSucursal): void
    {
        if ($idSucursal <= 0) {
            throw new InvalidArgumentException('Seleccione la sucursal en la que va a trabajar.');
        }
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
VentaController::handle();
