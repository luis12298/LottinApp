<?php
require_once __DIR__ . '/../config/conexion.php';

class EstadoFinancieroModel
{
    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function error(string $m): InvalidArgumentException
    {
        return new InvalidArgumentException($m);
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    public static function proyectos(int $e): array
    {
        $st = self::pdo()->prepare('SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $e]);
        return $st->fetchAll();
    }

    public static function resultados(int $e, string $desde, string $hasta, int $idProyecto): array
    {
        if (!self::fechaValida($desde) || !self::fechaValida($hasta) || $desde > $hasta) {
            throw self::error('El rango de fechas no es válido.');
        }
        $pdo = self::pdo();
        $w = "m.IdEmpresa = :e AND m.Estado = 'VIGENTE' AND m.Fecha BETWEEN :d AND :h";
        $p = [':e' => $e, ':d' => $desde, ':h' => $hasta];
        if ($idProyecto > 0) {
            $w .= ' AND m.IdProyecto = :p';
            $p[':p'] = $idProyecto;
        }
        $st = $pdo->prepare("SELECT m.IdCuenta, SUM(m.Monto) AS Total FROM MovimientoContable m WHERE $w GROUP BY m.IdCuenta");
        $st->execute($p);
        $hoja = [];
        foreach ($st->fetchAll() as $r) {
            $hoja[(int) $r['IdCuenta']] = (float) $r['Total'];
        }

        $st = $pdo->prepare('SELECT IdCuenta, IdCuentaPadre, Codigo, Nombre, Naturaleza, Nivel FROM CuentaContable WHERE IdEmpresa = :e ORDER BY Codigo');
        $st->execute([':e' => $e]);
        $cuentas = [];
        foreach ($st->fetchAll() as $c) {
            $c['IdCuenta'] = (int) $c['IdCuenta'];
            $c['IdCuentaPadre'] = $c['IdCuentaPadre'] === null ? null : (int) $c['IdCuentaPadre'];
            $c['Nivel'] = (int) $c['Nivel'];
            $c['Total'] = 0.0;
            $cuentas[$c['IdCuenta']] = $c;
        }
        foreach ($hoja as $id => $monto) {
            $cur = $id;
            $guard = 0;
            while ($cur !== null && isset($cuentas[$cur]) && $guard++ < 10) {
                $cuentas[$cur]['Total'] += $monto;
                $cur = $cuentas[$cur]['IdCuentaPadre'];
            }
        }
        $ing = [];
        $gas = [];
        $tI = 0.0;
        $tG = 0.0;
        foreach ($cuentas as $c) {
            if (abs($c['Total']) < 0.005) {
                continue;
            }
            $fila = ['Codigo' => $c['Codigo'], 'Nombre' => $c['Nombre'], 'Nivel' => $c['Nivel'], 'Total' => round($c['Total'], 2)];
            if ($c['Naturaleza'] === 'INGRESO') {
                $ing[] = $fila;
                if ($c['IdCuentaPadre'] === null) {
                    $tI += $c['Total'];
                }
            } else {
                $gas[] = $fila;
                if ($c['IdCuentaPadre'] === null) {
                    $tG += $c['Total'];
                }
            }
        }
        $tI = round($tI, 2);
        $tG = round($tG, 2);
        $util = round($tI - $tG, 2);
        return [
            'ingresos' => $ing,
            'gastos' => $gas,
            'totalIngresos' => $tI,
            'totalGastos' => $tG,
            'utilidad' => $util,
            'margen' => $tI > 0 ? round($util / $tI * 100, 1) : null,
            'desde' => $desde,
            'hasta' => $hasta,
        ];
    }

    public static function posicion(int $e): array
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');

        $st = $pdo->prepare(
            "SELECT c.IdCajaBanco, c.Tipo, c.Nombre, c.Moneda,
                    c.SaldoInicial + COALESCE(SUM(CASE WHEN m.Estado = 'VIGENTE' THEN CASE WHEN m.TipoMovimiento = 'INGRESO' THEN m.Monto ELSE -m.Monto END END), 0) AS Saldo
               FROM CajaBanco c LEFT JOIN MovimientoContable m ON m.IdEmpresa = c.IdEmpresa AND m.IdCajaBanco = c.IdCajaBanco
              WHERE c.IdEmpresa = :e AND c.Activa = 1
              GROUP BY c.IdCajaBanco, c.Tipo, c.Nombre, c.Moneda, c.SaldoInicial ORDER BY c.Tipo, c.Nombre"
        );
        $st->execute([':e' => $e]);
        $cajas = [];
        $disp = 0.0;
        $dispUsd = 0.0;
        foreach ($st->fetchAll() as $r) {
            $r['Saldo'] = round((float) $r['Saldo'], 2);
            if ($r['Moneda'] === 'USD') {
                $dispUsd += $r['Saldo'];
            } else {
                $disp += $r['Saldo'];
            }
            $cajas[] = ['Tipo' => $r['Tipo'], 'Nombre' => $r['Nombre'], 'Moneda' => $r['Moneda'], 'Saldo' => $r['Saldo']];
        }

        $st = $pdo->prepare(
            "SELECT COUNT(DISTINCT c.IdContrato) AS Contratos,
                    COALESCE(SUM(q.CapitalProgramado - q.CapitalPagado), 0) AS Capital,
                    COALESCE(SUM(CASE WHEN q.FechaVencimiento < :h THEN q.CapitalProgramado - q.CapitalPagado END), 0) AS Vencido,
                    COALESCE(SUM(q.InteresProgramado - q.InteresPagado), 0) AS Interes
               FROM Cuota q JOIN Contrato c ON c.IdEmpresa = q.IdEmpresa AND c.IdContrato = q.IdContrato
              WHERE q.IdEmpresa = :e AND q.Estado IN ('PENDIENTE','PARCIAL') AND c.Estado = 'ACTIVO' AND c.deleted_at IS NULL"
        );
        $st->execute([':e' => $e, ':h' => $hoy]);
        $cxc = $st->fetch();
        $cxc = ['contratos' => (int) $cxc['Contratos'], 'capital' => round((float) $cxc['Capital'], 2), 'vencido' => round((float) $cxc['Vencido'], 2), 'interes' => round((float) $cxc['Interes'], 2)];

        $st = $pdo->prepare(
            "SELECT COALESCE(SUM(c.MontoTotal), 0) - COALESCE(SUM((SELECT COALESCE(SUM(g.Monto), 0) FROM PagoProveedor g WHERE g.IdEmpresa = c.IdEmpresa AND g.IdCuentaPagar = c.IdCuentaPagar AND g.Estado = 'VIGENTE')), 0) AS Debe,
                    COALESCE(SUM(c.MontoTotal IS NULL), 0) AS SinMonto
               FROM CuentaPagar c WHERE c.IdEmpresa = :e AND c.Estado = 'ABIERTA' AND c.MontoTotal IS NOT NULL"
        );
        $st->execute([':e' => $e]);
        $prov = round((float) $st->fetchColumn(), 2);
        $st = $pdo->prepare("SELECT COUNT(*) FROM CuentaPagar WHERE IdEmpresa = :e AND Estado = 'ABIERTA' AND MontoTotal IS NULL");
        $st->execute([':e' => $e]);
        $sinMonto = (int) $st->fetchColumn();

        $st = $pdo->prepare(
            "SELECT (SELECT COALESCE(SUM(Monto), 0) FROM ComisionVenta WHERE IdEmpresa = :e1 AND Estado = 'VIGENTE')
                  - (SELECT COALESCE(SUM(Monto), 0) FROM PagoComision WHERE IdEmpresa = :e2 AND Estado = 'VIGENTE')"
        );
        $st->execute([':e1' => $e, ':e2' => $e]);
        $com = round((float) $st->fetchColumn(), 2);

        $st = $pdo->prepare(
            "SELECT (SELECT COALESCE(SUM(Monto), 0) FROM Prestamo WHERE IdEmpresa = :e1 AND Estado = 'VIGENTE')
                  - (SELECT COALESCE(SUM(pg.Monto), 0) FROM PrestamoPago pg JOIN Prestamo pr ON pr.IdEmpresa = pg.IdEmpresa AND pr.IdPrestamo = pg.IdPrestamo
                      WHERE pg.IdEmpresa = :e2 AND pg.Estado = 'VIGENTE' AND pr.Estado = 'VIGENTE')"
        );
        try {
            $st->execute([':e1' => $e, ':e2' => $e]);
            $acr = round((float) $st->fetchColumn(), 2);
        } catch (Throwable $ex) {
            $acr = 0.0;
        }

        $oblig = round(max($prov, 0) + max($com, 0) + max($acr, 0), 2);
        return [
            'hoy' => $hoy,
            'cajas' => $cajas,
            'disponible' => round($disp, 2),
            'disponibleUsd' => round($dispUsd, 2),
            'porCobrar' => $cxc,
            'proveedores' => $prov,
            'proveedoresSinMonto' => $sinMonto,
            'comisiones' => $com,
            'acreedores' => $acr,
            'obligaciones' => $oblig,
            'posicionNeta' => round($disp + $cxc['capital'] - $oblig, 2),
        ];
    }
}
