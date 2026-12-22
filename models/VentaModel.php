<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Ventas (POS multisucursal).
 *
 * Reglas del esquema que este modelo respeta:
 *  - La venta completa la hace el procedimiento sp_crearVenta en UNA transacción (correlativo, precios,
 *    stock de la sucursal, kardex, factura, pago + caja, o crédito). Aquí solo se llama y se traducen errores.
 *  - El navegador NO manda precios, ISV ni totales: solo QUÉ se vende y CUÁNTO. La base los calcula.
 *    (Única excepción: el precio de un servicio marcado PrecioEditable, que el SP acepta solo en esos servicios.)
 *  - El stock que se muestra y se valida es el de LA SUCURSAL de la sesión (disponible = Stock - Reservado).
 */
class VentaModel
{
    /** Unidades que se venden con decimales (a granel, por metro, litro...). */
    private const REGEX_FRACCIONABLE = '/granel|metro|litro|libra|kilo|gal[oó]n|yarda/iu';

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Cantidad de caracteres de un texto UTF-8 ("Lápiz" = 5). */
    public static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    /* =====================================================================
     *  CONFIGURACIÓN Y CATÁLOGO DEL POS
     * ===================================================================== */

    public static function inicio(int $idSucursal = 0): array
    {
        $pdo = self::pdo();
        return [
            'impresion'     => self::impresion($pdo, $idSucursal),
            'descuentoPct'  => self::descuentoPct($idSucursal),
            'porcentajeISV' => (float) $pdo->query('SELECT PorcentajeISV FROM empresa WHERE IdEmpresa = 1')->fetchColumn(),
            'metodosPago'   => $pdo->query(
                'SELECT IdMetodoPago, Nombre FROM metodopago WHERE Estado = 1 AND date_delete IS NULL ORDER BY IdMetodoPago'
            )->fetchAll(),
        ];
    }

    /** Parámetros de impresión (tabla configuracion): de la sucursal → global → por defecto. Sin la tabla, usa los por defecto. */
    private static function impresion(PDO $pdo, int $idSucursal): array
    {
        $v = ['imprimir_factura' => '0', 'formato_impresion' => '80mm', 'pie_factura' => '', 'garantia_texto' => ''];
        try {
            $st = $pdo->prepare(
                "SELECT Clave, Valor FROM configuracion
                  WHERE Clave IN ('imprimir_factura', 'formato_impresion', 'pie_factura', 'garantia_texto') AND IdSucursal IN (0, :s)
                  ORDER BY IdSucursal ASC"
            );
            $st->execute([':s' => $idSucursal]);
            foreach ($st->fetchAll() as $r) {   // la fila de la sucursal llega al final y pisa a la global
                $v[$r['Clave']] = (string) $r['Valor'];
            }
        } catch (PDOException $e) {
            // la tabla configuracion aún no existe: valores por defecto
        }
        return [
            'imprimir' => $v['imprimir_factura'] === '1',
            'formato'  => in_array($v['formato_impresion'], ['carta', '80mm', '58mm'], true) ? $v['formato_impresion'] : '80mm',
            'pie'      => $v['pie_factura'],
            'garantia' => $v['garantia_texto'],
        ];
    }

    /**
     * Porcentaje del botón "Descuento" del POS y de las cotizaciones (Configuración › Parámetros › Ventas,
     * clave descuento_boton_pct: sucursal → global → 3). Nunca pasa del tope descuento_max_pct. 0 = sin botón.
     * Es el ÚNICO porcentaje que acepta el servidor: el navegador solo dice "con descuento" sí o no.
     */
    public static function descuentoPct(int $idSucursal): float
    {
        $v = ['descuento_boton_pct' => '3', 'descuento_max_pct' => '100'];
        try {
            $st = self::pdo()->prepare(
                "SELECT Clave, Valor FROM configuracion
                  WHERE Clave IN ('descuento_boton_pct', 'descuento_max_pct') AND IdSucursal IN (0, :s)
                  ORDER BY IdSucursal ASC"
            );
            $st->execute([':s' => $idSucursal]);
            foreach ($st->fetchAll() as $r) {
                $v[$r['Clave']] = (string) $r['Valor'];
            }
        } catch (PDOException $e) {
            // la tabla configuracion aún no existe: valores por defecto
        }
        $pct = is_numeric($v['descuento_boton_pct']) ? (float) $v['descuento_boton_pct'] : 3.0;
        $max = is_numeric($v['descuento_max_pct']) ? (float) $v['descuento_max_pct'] : 100.0;
        return round(max(0.0, min($pct, $max, 99.99)), 2);
    }

    /** Factura lista para imprimir (cabecera, líneas, negocio, CAI y ajustes de impresión). Solo de la sucursal indicada. */
    public static function facturaParaImprimir(int $idFactura, int $idSucursal): ?array
    {
        $pdo = self::pdo();
        $q = $pdo->prepare(
            "SELECT f.IdFactura, f.NoFactura, f.Fecha, f.Estado, f.TipoVenta, f.ClienteNombre, f.ClienteIdentificacion,
                    f.Subtotal, f.Descuento, f.Impuesto, f.Total, f.AnticipoAplicado, f.MontoRecibido, f.Cambio,
                    IF(f.TipoVenta = 'Credito', 'Crédito',
                       COALESCE((SELECT GROUP_CONCAT(DISTINCT mp.Nombre ORDER BY mp.Nombre SEPARATOR ', ')
                                   FROM pagofactura pf JOIN metodopago mp ON mp.IdMetodoPago = pf.IdMetodoPago
                                  WHERE pf.IdFactura = f.IdFactura), '—')) AS MetodoPago,
                    u.Usuario AS Cajero
               FROM factura f JOIN usuario u ON u.IdUsuario = f.user_create
              WHERE f.IdFactura = :i AND f.IdSucursal = :s"
        );
        $q->execute([':i' => $idFactura, ':s' => $idSucursal]);
        $f = $q->fetch();
        if (!$f) {
            return null;
        }
        $q = $pdo->prepare(
            "SELECT COALESCE(p.Codigo, s.Codigo, '') AS Codigo, d.Descripcion AS Producto, pp.Nombre AS Presentacion,
                    d.Cantidad, d.PrecioUnitario, d.Descuento, d.Impuesto, d.Subtotal
               FROM detallefactura d
          LEFT JOIN producto p              ON p.IdProducto = d.IdProducto
          LEFT JOIN servicio s              ON s.IdServicio = d.IdServicio
          LEFT JOIN productopresentacion pp ON pp.IdPresentacion = d.IdPresentacion
              WHERE d.IdFactura = :i ORDER BY d.IdDetalleFactura"
        );
        $q->execute([':i' => $idFactura]);
        $detalle = $q->fetchAll();

        $q = $pdo->prepare(
            "SELECT COALESCE(e.NombreComercial, e.Nombre) AS Nombre, e.RTN, e.Moneda,
                    COALESCE(s.Telefono, e.Telefono) AS Telefono, COALESCE(s.Direccion, e.Direccion) AS Direccion, s.Nombre AS Sucursal
               FROM empresa e JOIN sucursal s ON s.IdSucursal = :s WHERE e.IdEmpresa = 1"
        );
        $q->execute([':s' => $idSucursal]);
        $negocio = $q->fetch() ?: [];

        $q = $pdo->prepare(
            "SELECT CAI, RangoInicial, RangoFinal, FechaLimiteEmision, Prefijo FROM correlativo WHERE IdSucursal = :s AND TipoDocumento = 'Factura'"
        );
        $q->execute([':s' => $idSucursal]);
        return [
            'factura'    => $f,
            'detalle'    => $detalle,
            'negocio'    => $negocio,
            'cai'        => $q->fetch() ?: null,
            'impresion'  => self::impresion($pdo, $idSucursal),
        ];
    }

    /**
     * Todo lo vendible en la sucursal: productos (unidad base y presentaciones) y servicios.
     * stock viene en UNIDAD BASE (para las presentaciones el POS divide entre el factor).
     */
    public static function catalogo(int $idSucursal): array
    {
        $pdo = self::pdo();

        $stmt = $pdo->prepare(
            "SELECT p.IdProducto, pp.IdPresentacion, p.Codigo AS CodigoBase, pp.Codigo AS CodigoPres,
                    p.Nombre, pp.Nombre AS NombrePres, c.Descripcion AS Categoria,
                    u.Prefijo, u.Nombre AS UnidadNombre,
                    p.PrecioVenta, p.PrecioMayorista, p.AplicaISV,
                    pp.Factor, pp.PrecioVenta AS PrecioPres, pp.PrecioMayorista AS PrecioMayPres,
                    GREATEST(COALESCE(i.Stock - i.Reservado, 0), 0) AS Stock
             FROM producto p
             JOIN categoria c ON c.IdCategoria = p.IdCategoria
             JOIN unidad    u ON u.IdUnidad    = p.IdUnidad
             LEFT JOIN inventario i ON i.IdProducto = p.IdProducto AND i.IdSucursal = :s
             LEFT JOIN productopresentacion pp ON pp.IdProducto = p.IdProducto AND pp.Estado = 1 AND pp.date_delete IS NULL
             WHERE p.Estado = 1 AND p.date_delete IS NULL
             ORDER BY p.Nombre, pp.Factor"
        );
        $stmt->execute([':s' => $idSucursal]);

        $out  = [];
        $base = [];
        foreach ($stmt as $r) {
            $fraccionable = (bool) preg_match(self::REGEX_FRACCIONABLE, $r['UnidadNombre'] . ' ' . $r['Prefijo']);
            if (!isset($base[$r['IdProducto']])) { // la fila de la unidad base, una sola vez por producto
                $base[$r['IdProducto']] = true;
                $out[] = [
                    'tipo' => 'Producto',
                    'id' => (int) $r['IdProducto'],
                    'idPresentacion' => null,
                    'code' => (string) $r['CodigoBase'],
                    'name' => $r['Nombre'],
                    'category' => $r['Categoria'],
                    'unit' => $r['UnidadNombre'],
                    'price' => (float) $r['PrecioVenta'],
                    'priceMay' => (float) $r['PrecioMayorista'],
                    'stock' => (float) $r['Stock'],
                    'factor' => 1.0,
                    'aplicaISV' => (int) $r['AplicaISV'],
                    'bulk' => $fraccionable,
                    'editable' => 0,
                ];
            }
            if ($r['IdPresentacion'] !== null) {
                $out[] = [
                    'tipo' => 'Producto',
                    'id' => (int) $r['IdProducto'],
                    'idPresentacion' => (int) $r['IdPresentacion'],
                    'code' => (string) ($r['CodigoPres'] ?? ''),
                    'name' => $r['Nombre'] . ' - ' . $r['NombrePres'],
                    'category' => $r['Categoria'],
                    'unit' => $r['NombrePres'],
                    'price' => (float) $r['PrecioPres'],
                    'priceMay' => (float) $r['PrecioMayPres'],
                    'stock' => (float) $r['Stock'],
                    'factor' => (float) $r['Factor'],
                    'aplicaISV' => (int) $r['AplicaISV'],
                    'bulk' => false,
                    'editable' => 0,
                ];
            }
        }

        $sv = $pdo->query(
            "SELECT s.IdServicio, s.Codigo, s.Nombre, c.Descripcion AS Categoria, s.Precio, s.PrecioMayorista,
                    s.PrecioEditable, s.AplicaISV
             FROM servicio s JOIN categoria c ON c.IdCategoria = s.IdCategoria
             WHERE s.Estado = 1 AND s.date_delete IS NULL
             ORDER BY s.Nombre"
        );
        foreach ($sv as $r) {
            $out[] = [
                'tipo' => 'Servicio',
                'id' => (int) $r['IdServicio'],
                'idPresentacion' => null,
                'code' => (string) $r['Codigo'],
                'name' => $r['Nombre'],
                'category' => $r['Categoria'],
                'unit' => 'Servicio',
                'price' => (float) $r['Precio'],
                'priceMay' => (float) $r['PrecioMayorista'],
                'stock' => null,
                'factor' => 1.0,
                'aplicaISV' => (int) $r['AplicaISV'],
                'bulk' => false,
                'editable' => (int) $r['PrecioEditable'],
            ];
        }
        return $out;
    }

    /** Días desde HOY hasta la fecha, contados por la base de datos (la misma hora que usa el procedimiento). */
    public static function diasHasta(string $fecha): int
    {
        $st = self::pdo()->prepare('SELECT DATEDIFF(:f, CURDATE())');
        $st->execute([':f' => $fecha]);
        return (int) $st->fetchColumn();
    }

    /* =====================================================================
     *  COBRAR
     * ===================================================================== */

    /**
     * Llama a sp_crearVenta. $d: idSucursal, idCaja, idCliente|null, tipoVenta, idMetodoPago|null,
     * montoRecibido|null, referencia|null, diasCredito|null, items[], idUsuario, usarMayorista|null, idCotizacion|null,
     * descuentoPct (opcional: % de descuento sobre cada línea; el monto lo calcula sp_crearVenta).
     * Devuelve los datos de la factura creada. Los errores del SP (SQLSTATE 45000) salen como InvalidArgumentException.
     */
    public static function cobrar(array $d): array
    {
        $pdo = self::pdo(); // una sola conexión: las variables @fid / @nofac viven en ella
        $pct = (float) ($d['descuentoPct'] ?? 0);
        if ($pct > 0) {
            foreach ($d['items'] as &$it) {
                $it['descuentoPct'] = $pct;
            }
            unset($it);
        }
        try {
            $st = $pdo->prepare(
                'CALL sp_crearVenta(:s, :caja, :cli, :tipo, :met, :rec, :ref, :dias, :items, :u, :may, :cot, @fid, @nofac)'
            );
            $st->execute([
                ':s'     => $d['idSucursal'],
                ':caja'  => $d['idCaja'],
                ':cli'   => $d['idCliente'],
                ':tipo'  => $d['tipoVenta'],
                ':met'   => $d['idMetodoPago'],
                ':rec'   => $d['montoRecibido'],
                ':ref'   => $d['referencia'],
                ':dias'  => $d['diasCredito'],
                ':items' => json_encode($d['items'], JSON_UNESCAPED_UNICODE),
                ':u'     => $d['idUsuario'],
                ':may'   => $d['usarMayorista'],
                ':cot'   => $d['idCotizacion'],
            ]);
            $st->closeCursor();
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') === '45000') {
                throw new InvalidArgumentException((string) ($e->errorInfo[2] ?? 'No se pudo registrar la venta.'));
            }
            throw $e;
        }

        $out = $pdo->query('SELECT @fid AS IdFactura, @nofac AS NoFactura')->fetch();
        if (!$out || !$out['IdFactura']) {
            throw new RuntimeException('El procedimiento no devolvió la factura creada.');
        }
        $stmt = $pdo->prepare(
            'SELECT IdFactura, NoFactura, TipoVenta, ClienteNombre, Subtotal, Impuesto, Total, MontoRecibido, Cambio
             FROM factura WHERE IdFactura = :i'
        );
        $stmt->execute([':i' => $out['IdFactura']]);
        return $stmt->fetch();
    }

    /* =====================================================================
     *  VALIDACIÓN DE LÍNEAS (la usan Venta y Cotización)
     * ===================================================================== */

    /**
     * Convierte el JSON que manda el navegador en líneas seguras para el SP / la cotización.
     * Solo se aceptan: tipo, id, cantidad, idPresentacion (productos) y precio (servicios).
     */
    public static function normalizarItems(string $json): array
    {
        $arr = json_decode($json, true);
        if (!is_array($arr) || !array_is_list($arr) || count($arr) === 0) {
            throw new InvalidArgumentException('La venta no tiene artículos.');
        }
        if (count($arr) > 200) {
            throw new InvalidArgumentException('Demasiados artículos en una sola venta (máx. 200).');
        }
        $out = [];
        foreach ($arr as $i) {
            if (!is_array($i)) {
                throw new InvalidArgumentException('Artículo no válido.');
            }
            $tipo = $i['tipo'] ?? '';
            if (!in_array($tipo, ['Producto', 'Servicio'], true)) {
                throw new InvalidArgumentException('Tipo de artículo no válido.');
            }
            $id = filter_var($i['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                throw new InvalidArgumentException('Artículo no válido.');
            }
            $cant = filter_var($i['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($cant === false || $cant <= 0 || $cant > 999999) {
                throw new InvalidArgumentException('La cantidad debe ser mayor que cero.');
            }
            $cant = round($cant, 3);
            $linea = ['tipo' => $tipo, 'id' => $id, 'cantidad' => $cant];

            if ($tipo === 'Producto') {
                $pres = $i['idPresentacion'] ?? null;
                if ($pres !== null && $pres !== '') {
                    $pres = filter_var($pres, FILTER_VALIDATE_INT);
                    if ($pres === false || $pres <= 0) {
                        throw new InvalidArgumentException('Presentación no válida.');
                    }
                    if ($cant != floor($cant)) {
                        throw new InvalidArgumentException('Las presentaciones (cajas) se venden en cantidades enteras.');
                    }
                    $linea['idPresentacion'] = $pres;
                }
            } else {
                if ($cant != floor($cant)) {
                    throw new InvalidArgumentException('Los servicios se cobran en cantidades enteras.');
                }
                if (isset($i['precio']) && $i['precio'] !== '') {
                    $p = filter_var($i['precio'], FILTER_VALIDATE_FLOAT);
                    if ($p === false || $p <= 0 || $p > 9999999.99) {
                        throw new InvalidArgumentException('El precio del servicio no es válido.');
                    }
                    $linea['precio'] = round($p, 2);
                }
            }
            $out[] = $linea;
        }
        return $out;
    }
}
