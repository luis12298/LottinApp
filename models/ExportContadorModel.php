<?php
require_once __DIR__ . '/../config/conexion.php';

class ExportContadorModel
{
    private const MAX_FILAS = 20000;
    private const MAX_DIAS  = 800;

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    public static function periodo(array $q): array
    {
        $desde = isset($q['desde']) && self::fechaValida((string) $q['desde']) ? (string) $q['desde'] : date('Y-m-01');
        $hasta = isset($q['hasta']) && self::fechaValida((string) $q['hasta']) ? (string) $q['hasta'] : date('Y-m-d');
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        if ((strtotime($hasta) - strtotime($desde)) / 86400 > self::MAX_DIAS) {
            throw new InvalidArgumentException('El período es demasiado largo. Exporte por años.');
        }
        return [$desde, $hasta, !isset($q['anulados']) || (string) $q['anulados'] !== '0'];
    }

    public static function empresa(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT Nombre, RazonSocial, RTN FROM Empresa WHERE IdEmpresa = :e');
        $st->execute([':e' => $idEmpresa]);
        return $st->fetch() ?: [];
    }

    public static function generar(int $idEmpresa, string $desde, string $hasta, bool $anulados): array
    {
        $pdo = self::pdo();

        $w = 'm.IdEmpresa = :e AND m.Fecha BETWEEN :d AND :h' . ($anulados ? '' : " AND m.Estado = 'VIGENTE'");
        $st = $pdo->prepare(
            "SELECT m.IdMovimiento, m.Fecha, m.TipoMovimiento, m.Estado, cc.Codigo AS CuentaCodigo, cc.Nombre AS CuentaNombre,
                    m.Concepto, m.Proveedor, m.Referencia, m.MetodoPago, cb.Nombre AS Caja, cb.Banco, cb.NumeroCuenta, cb.Moneda,
                    pr.Nombre AS Proyecto, et.Nombre AS Etapa, m.IdRecibo, m.IdApartado, m.IdPagoComision, m.IdPagoProveedor,
                    CONCAT(r.Serie, '-', LPAD(r.NoRecibo, 6, '0')) AS NumRecibo, r.NumeroFiscal, m.Monto, m.MotivoAnulacion
               FROM MovimientoContable m
               JOIN CuentaContable cc ON cc.IdEmpresa = m.IdEmpresa AND cc.IdCuenta = m.IdCuenta
               LEFT JOIN CajaBanco cb ON cb.IdEmpresa = m.IdEmpresa AND cb.IdCajaBanco = m.IdCajaBanco
               LEFT JOIN Proyecto pr ON pr.IdEmpresa = m.IdEmpresa AND pr.IdProyecto = m.IdProyecto
               LEFT JOIN Etapa et ON et.IdEmpresa = m.IdEmpresa AND et.IdEtapa = m.IdEtapa
               LEFT JOIN Recibo r ON r.IdEmpresa = m.IdEmpresa AND r.IdRecibo = m.IdRecibo
              WHERE $w ORDER BY m.Fecha, m.IdMovimiento LIMIT " . (self::MAX_FILAS + 1)
        );
        $st->execute([':e' => $idEmpresa, ':d' => $desde, ':h' => $hasta]);
        $mov = $st->fetchAll();
        if (count($mov) > self::MAX_FILAS) {
            throw new InvalidArgumentException('El período tiene demasiados movimientos. Reduzca las fechas.');
        }
        foreach ($mov as &$m) {
            if ($m['IdRecibo'] !== null) {
                $m['Origen'] = 'Recibo de cliente';
            } elseif ($m['IdApartado'] !== null) {
                $m['Origen'] = 'Apartado';
            } elseif ($m['IdPagoComision'] !== null) {
                $m['Origen'] = 'Pago de comisión';
            } elseif ($m['IdPagoProveedor'] !== null) {
                $m['Origen'] = 'Pago a proveedor';
            } else {
                $m['Origen'] = 'Manual';
            }
            $m['Monto'] = (float) $m['Monto'];
            $m['MontoVigente'] = $m['Estado'] === 'VIGENTE' ? $m['Monto'] : 0.0;
        }
        unset($m);

        $st = $pdo->prepare(
            "SELECT r.FechaPago, CONCAT(r.Serie, '-', LPAD(r.NoRecibo, 6, '0')) AS Numero, r.NumeroFiscal, r.Estado, r.MotivoAnulacion,
                    TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, c.NoContrato,
                    CONCAT(CASE WHEN i.TipoInmueble = 'VIVIENDA' THEN 'Vivienda ' ELSE 'Lote ' END, COALESCE(CONCAT(i.Bloque, '-'), ''), i.Codigo) AS Inmueble,
                    pr.Nombre AS Proyecto, r.MetodoPago, r.Referencia, cb.Nombre AS Caja, u.Nombre AS Cobrador, (r.ComprobanteRuta IS NOT NULL) AS Voucher, r.Monto,
                    COALESCE(d.prima, 0) AS Prima, COALESCE(d.capital, 0) AS Capital, COALESCE(d.interes, 0) AS Interes, COALESCE(d.mora, 0) AS Mora, COALESCE(d.extra, 0) AS Extra
               FROM Recibo r
               JOIN Contrato c ON c.IdEmpresa = r.IdEmpresa AND c.IdContrato = r.IdContrato
               JOIN Cliente cl ON cl.IdEmpresa = r.IdEmpresa AND cl.IdCliente = r.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
               LEFT JOIN CajaBanco cb ON cb.IdEmpresa = r.IdEmpresa AND cb.IdCajaBanco = r.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuario
               LEFT JOIN (
                    SELECT IdEmpresa, IdRecibo,
                        SUM(CASE WHEN Concepto = 'PRIMA' THEN Monto END) AS prima,
                        SUM(CASE WHEN Concepto = 'CAPITAL' THEN Monto END) AS capital,
                        SUM(CASE WHEN Concepto = 'INTERES' THEN Monto END) AS interes,
                        SUM(CASE WHEN Concepto = 'MORA' THEN Monto END) AS mora,
                        SUM(CASE WHEN Concepto = 'ABONO_EXTRA' THEN Monto END) AS extra
                      FROM ReciboDetalle WHERE IdEmpresa = :e2 GROUP BY IdEmpresa, IdRecibo
               ) d ON d.IdEmpresa = r.IdEmpresa AND d.IdRecibo = r.IdRecibo
              WHERE r.IdEmpresa = :e AND r.FechaPago BETWEEN :d AND :h" . ($anulados ? '' : " AND r.Estado = 'EMITIDO'") . '
              ORDER BY r.FechaPago, r.IdRecibo LIMIT ' . (self::MAX_FILAS + 1)
        );
        $st->execute([':e' => $idEmpresa, ':e2' => $idEmpresa, ':d' => $desde, ':h' => $hasta]);
        $rec = $st->fetchAll();
        if (count($rec) > self::MAX_FILAS) {
            throw new InvalidArgumentException('El período tiene demasiados recibos. Reduzca las fechas.');
        }
        $cobros = ['Total' => 0.0, 'Prima' => 0.0, 'Capital' => 0.0, 'Interes' => 0.0, 'Mora' => 0.0, 'Extra' => 0.0, 'N' => 0, 'AnuladosN' => 0, 'AnuladosMonto' => 0.0];
        foreach ($rec as &$r) {
            foreach (['Monto', 'Prima', 'Capital', 'Interes', 'Mora', 'Extra'] as $k) {
                $r[$k] = (float) $r[$k];
            }
            if ($r['Estado'] === 'EMITIDO') {
                $cobros['N']++;
                $cobros['Total'] += $r['Monto'];
                foreach (['Prima', 'Capital', 'Interes', 'Mora', 'Extra'] as $k) {
                    $cobros[$k] += $r[$k];
                }
            } else {
                $cobros['AnuladosN']++;
                $cobros['AnuladosMonto'] += $r['Monto'];
            }
        }
        unset($r);

        $st = $pdo->prepare(
            "SELECT c.IdCajaBanco, c.Tipo, c.Nombre, c.Banco, c.NumeroCuenta, c.Moneda, c.SaldoInicial, c.Activa,
                    COALESCE(SUM(CASE WHEN m.Fecha < :d1 AND m.TipoMovimiento = 'INGRESO' THEN m.Monto END), 0) AS IngAnt,
                    COALESCE(SUM(CASE WHEN m.Fecha < :d2 AND m.TipoMovimiento = 'GASTO' THEN m.Monto END), 0) AS GasAnt,
                    COALESCE(SUM(CASE WHEN m.Fecha BETWEEN :d3 AND :h1 AND m.TipoMovimiento = 'INGRESO' THEN m.Monto END), 0) AS Ing,
                    COALESCE(SUM(CASE WHEN m.Fecha BETWEEN :d4 AND :h2 AND m.TipoMovimiento = 'GASTO' THEN m.Monto END), 0) AS Gas
               FROM CajaBanco c
               LEFT JOIN MovimientoContable m ON m.IdEmpresa = c.IdEmpresa AND m.IdCajaBanco = c.IdCajaBanco AND m.Estado = 'VIGENTE' AND m.Fecha <= :h3
              WHERE c.IdEmpresa = :e GROUP BY c.IdCajaBanco, c.Tipo, c.Nombre, c.Banco, c.NumeroCuenta, c.Moneda, c.SaldoInicial, c.Activa ORDER BY c.Tipo, c.Nombre"
        );
        $st->execute([':e' => $idEmpresa, ':d1' => $desde, ':d2' => $desde, ':d3' => $desde, ':d4' => $desde, ':h1' => $hasta, ':h2' => $hasta, ':h3' => $hasta]);
        $cajas = array_map(function ($c) {
            $ini = round((float) $c['SaldoInicial'] + (float) $c['IngAnt'] - (float) $c['GasAnt'], 2);
            $c['SaldoAnterior'] = $ini;
            $c['Ing'] = (float) $c['Ing'];
            $c['Gas'] = (float) $c['Gas'];
            $c['SaldoFinal'] = round($ini + $c['Ing'] - $c['Gas'], 2);
            return $c;
        }, $st->fetchAll());

        $porMes = [];
        $porCuenta = [];
        $ingRec = 0.0;
        foreach ($mov as $m) {
            if ($m['Estado'] !== 'VIGENTE') {
                continue;
            }
            $mes = substr($m['Fecha'], 0, 7);
            $porMes[$mes] = $porMes[$mes] ?? ['Ing' => 0.0, 'Gas' => 0.0];
            $porMes[$mes][$m['TipoMovimiento'] === 'INGRESO' ? 'Ing' : 'Gas'] += $m['Monto'];
            $k = $m['CuentaCodigo'] . '|' . $m['TipoMovimiento'];
            $porCuenta[$k] = $porCuenta[$k] ?? ['Codigo' => $m['CuentaCodigo'], 'Nombre' => $m['CuentaNombre'], 'Tipo' => $m['TipoMovimiento'], 'N' => 0, 'Total' => 0.0];
            $porCuenta[$k]['N']++;
            $porCuenta[$k]['Total'] += $m['Monto'];
            if ($m['IdRecibo'] !== null && $m['TipoMovimiento'] === 'INGRESO') {
                $ingRec += $m['Monto'];
            }
        }
        ksort($porMes);
        uasort($porCuenta, function ($a, $b) {
            return strnatcmp($a['Codigo'], $b['Codigo']) ?: strcmp($a['Tipo'], $b['Tipo']);
        });

        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'anulados' => $anulados,
            'movimientos' => $mov,
            'recibos' => $rec,
            'cajas' => $cajas,
            'porMes' => $porMes,
            'porCuenta' => array_values($porCuenta),
            'cobros' => $cobros,
            'ingresosPorRecibo' => round($ingRec, 2),
        ];
    }
}
