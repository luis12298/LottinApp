<?php
require_once __DIR__ . '/../config/conexion.php';

class DashboardModel
{
    private const MESES = 6;
    private const LOTE = "CONCAT(CASE WHEN i.TipoInmueble = 'VIVIENDA' THEN 'Vivienda ' ELSE 'Lote ' END, COALESCE(CONCAT(i.Bloque, '-'), ''), i.Codigo)";
    private const CLIENTE = "TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos))";
    private const PEND = '((q.CapitalProgramado + q.InteresProgramado) - (q.CapitalPagado + q.InteresPagado))';

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    public static function proyectos(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $idEmpresa]);
        return $st->fetchAll();
    }

    private static function q(PDO $pdo, string $sql, array $p, int $pr): array
    {
        $sql = str_replace('{PR}', $pr > 0 ? ' AND et.IdProyecto = :pr' : '', $sql);
        if ($pr > 0) {
            $p[':pr'] = $pr;
        }
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    private static function meses(string $hoy): array
    {
        $out = [];
        $base = strtotime(substr($hoy, 0, 7) . '-01');
        for ($i = self::MESES - 1; $i >= 0; $i--) {
            $out[] = date('Y-m', strtotime('-' . $i . ' month', $base));
        }
        return $out;
    }

    public static function resumen(int $idEmpresa, int $idUsuario, string $rol, int $pr): array
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');
        $mesIni = date('Y-m-01');
        $mesFin = date('Y-m-t');
        $meses = self::meses($hoy);
        $desde = $meses[0] . '-01';
        $finanzas = $rol !== 'CAJERO';
        $e = [':e' => $idEmpresa];

        $baseRecibo = "FROM Recibo r JOIN Contrato c ON c.IdEmpresa = r.IdEmpresa AND c.IdContrato = r.IdContrato
            JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
            JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa";
        $baseCuota = "FROM Cuota q JOIN Contrato c ON c.IdEmpresa = q.IdEmpresa AND c.IdContrato = q.IdContrato
            JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
            JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
            JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa";

        $r = self::q(
            $pdo,
            "SELECT COALESCE(SUM(CASE WHEN r.FechaPago = :h THEN r.Monto END), 0) AS HoyMonto, COALESCE(SUM(CASE WHEN r.FechaPago = :h2 THEN 1 END), 0) AS HoyN,
                COALESCE(SUM(CASE WHEN r.FechaPago BETWEEN :mi AND :mf THEN r.Monto END), 0) AS MesMonto, COALESCE(SUM(CASE WHEN r.FechaPago BETWEEN :mi2 AND :mf2 THEN 1 END), 0) AS MesN
                $baseRecibo WHERE r.IdEmpresa = :e AND r.Estado = 'EMITIDO' AND c.deleted_at IS NULL {PR}",
            $e + [':h' => $hoy, ':h2' => $hoy, ':mi' => $mesIni, ':mf' => $mesFin, ':mi2' => $mesIni, ':mf2' => $mesFin],
            $pr
        )[0];
        $cobros = ['HoyMonto' => (float) $r['HoyMonto'], 'HoyN' => (int) $r['HoyN'], 'MesMonto' => (float) $r['MesMonto'], 'MesN' => (int) $r['MesN']];

        $serieCobro = array_fill_keys($meses, 0.0);
        foreach (
            self::q($pdo, "SELECT DATE_FORMAT(r.FechaPago, '%Y-%m') AS m, SUM(r.Monto) AS t $baseRecibo
                WHERE r.IdEmpresa = :e AND r.Estado = 'EMITIDO' AND c.deleted_at IS NULL AND r.FechaPago BETWEEN :d AND :f {PR} GROUP BY m", $e + [':d' => $desde, ':f' => $mesFin], $pr) as $f
        ) {
            if (isset($serieCobro[$f['m']])) {
                $serieCobro[$f['m']] = (float) $f['t'];
            }
        }
        $serieEsp = array_fill_keys($meses, 0.0);
        $mesProg = 0.0;
        $mesPag = 0.0;
        foreach (
            self::q($pdo, "SELECT DATE_FORMAT(q.FechaVencimiento, '%Y-%m') AS m, SUM(q.CapitalProgramado + q.InteresProgramado) AS prog,
                SUM(LEAST(q.CapitalPagado + q.InteresPagado, q.CapitalProgramado + q.InteresProgramado)) AS pag $baseCuota
                WHERE q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND c.deleted_at IS NULL AND c.Estado IN ('ACTIVO','PAGADO') AND q.FechaVencimiento BETWEEN :d AND :f {PR} GROUP BY m", $e + [':d' => $desde, ':f' => $mesFin], $pr) as $f
        ) {
            if (isset($serieEsp[$f['m']])) {
                $serieEsp[$f['m']] = (float) $f['prog'];
            }
            if ($f['m'] === substr($hoy, 0, 7)) {
                $mesProg = (float) $f['prog'];
                $mesPag = (float) $f['pag'];
            }
        }

        $a = self::q($pdo, "SELECT COALESCE(SUM(" . self::PEND . "), 0) AS Monto, COUNT(*) AS Cuotas, COUNT(DISTINCT c.IdContrato) AS Contratos, COUNT(DISTINCT c.IdCliente) AS Clientes $baseCuota
                WHERE q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO' AND q.FechaVencimiento < :h AND " . self::PEND . " > 0.005 {PR}", $e + [':h' => $hoy], $pr)[0];
        $atrasados = ['Monto' => round((float) $a['Monto'], 2), 'Cuotas' => (int) $a['Cuotas'], 'Contratos' => (int) $a['Contratos'], 'Clientes' => (int) $a['Clientes']];
        $topAtraso = array_map(function ($f) use ($hoy) {
            return [
                'Cliente' => $f['Cliente'],
                'Lote' => $f['Lote'],
                'Contrato' => $f['NoContrato'],
                'Cuotas' => (int) $f['Cuotas'],
                'Monto' => round((float) $f['Monto'], 2),
                'Dias' => (int) floor((strtotime($hoy) - strtotime($f['Primera'])) / 86400)
            ];
        }, self::q($pdo, "SELECT c.IdContrato, c.NoContrato, " . self::CLIENTE . " AS Cliente, " . self::LOTE . " AS Lote, COUNT(*) AS Cuotas, SUM(" . self::PEND . ") AS Monto, MIN(q.FechaVencimiento) AS Primera $baseCuota
                WHERE q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO' AND q.FechaVencimiento < :h AND " . self::PEND . " > 0.005 {PR}
                GROUP BY c.IdContrato, c.NoContrato, Cliente, Lote ORDER BY Monto DESC LIMIT 6", $e + [':h' => $hoy], $pr));

        $proximos = array_map(function ($f) {
            return ['Cliente' => $f['Cliente'], 'Lote' => $f['Lote'], 'Vence' => $f['FechaVencimiento'], 'Cuota' => $f['TipoCuota'] === 'PRIMA' ? 'Prima' : (string) (int) $f['NoCuota'], 'Monto' => round((float) $f['Monto'], 2)];
        }, self::q($pdo, "SELECT q.FechaVencimiento, q.TipoCuota, q.NoCuota, " . self::PEND . " AS Monto, " . self::CLIENTE . " AS Cliente, " . self::LOTE . " AS Lote $baseCuota
                WHERE q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO' AND q.FechaVencimiento BETWEEN :h AND :f AND " . self::PEND . " > 0.005 {PR}
                ORDER BY q.FechaVencimiento, Cliente LIMIT 8", $e + [':h' => $hoy, ':f' => date('Y-m-d', strtotime('+7 day'))], $pr));

        $cap = self::q($pdo, "SELECT COALESCE(SUM(GREATEST(q.CapitalProgramado - q.CapitalPagado, 0)), 0) AS Capital $baseCuota
                WHERE q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO' {PR}", $e, $pr)[0];
        $ct = self::q($pdo, "SELECT COUNT(*) AS n FROM Contrato c JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
                WHERE c.IdEmpresa = :e AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO' {PR}", $e, $pr)[0];

        $inv = array_fill_keys(['DISPONIBLE', 'RESERVADO', 'VENDIDO', 'FINANCIADO', 'PAGADO', 'RETIRADO'], 0);
        foreach (
            self::q($pdo, "SELECT i.EstadoComercial AS s, COUNT(*) AS n FROM Inmueble i JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
                WHERE i.IdEmpresa = :e AND i.deleted_at IS NULL {PR} GROUP BY s", $e, $pr) as $f
        ) {
            $inv[$f['s']] = (int) $f['n'];
        }

        $apartados = array_map(function ($f) use ($hoy) {
            return ['Cliente' => $f['Cliente'], 'Lote' => $f['Lote'], 'Limite' => $f['FechaLimite'], 'Monto' => (float) $f['Monto'], 'Vencido' => $f['FechaLimite'] < $hoy];
        }, self::q($pdo, "SELECT a.FechaLimite, a.Monto, " . self::CLIENTE . " AS Cliente, " . self::LOTE . " AS Lote FROM Apartado a
                JOIN Cliente cl ON cl.IdEmpresa = a.IdEmpresa AND cl.IdCliente = a.IdCliente
                JOIN Inmueble i ON i.IdEmpresa = a.IdEmpresa AND i.IdInmueble = a.IdInmueble
                JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
                WHERE a.IdEmpresa = :e AND a.Estado = 'VIGENTE' AND a.FechaLimite IS NOT NULL AND a.FechaLimite <= :f {PR} ORDER BY a.FechaLimite LIMIT 6", $e + [':f' => date('Y-m-d', strtotime('+7 day'))], $pr));
        $nApart = (int) self::q($pdo, "SELECT COUNT(*) AS n FROM Apartado a JOIN Inmueble i ON i.IdEmpresa = a.IdEmpresa AND i.IdInmueble = a.IdInmueble JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
                WHERE a.IdEmpresa = :e AND a.Estado = 'VIGENTE' {PR}", $e, $pr)[0]['n'];

        $pU = $e;
        $filtroUsuario = '';
        if ($rol === 'CAJERO') {
            $filtroUsuario = ' AND r.IdUsuario = :u';
            $pU[':u'] = $idUsuario;
        }
        $ultimos = array_map(function ($f) {
            return ['Numero' => $f['Numero'], 'Fecha' => $f['FechaPago'], 'Cliente' => $f['Cliente'], 'Lote' => $f['Lote'], 'Monto' => (float) $f['Monto'], 'Metodo' => $f['MetodoPago'], 'Estado' => $f['Estado']];
        }, self::q($pdo, "SELECT CONCAT(r.Serie, '-', LPAD(r.NoRecibo, 6, '0')) AS Numero, r.FechaPago, r.Monto, r.MetodoPago, r.Estado, " . self::CLIENTE . " AS Cliente, " . self::LOTE . " AS Lote $baseRecibo
                JOIN Cliente cl ON cl.IdEmpresa = r.IdEmpresa AND cl.IdCliente = r.IdCliente
                WHERE r.IdEmpresa = :e AND c.deleted_at IS NULL $filtroUsuario {PR} ORDER BY r.IdRecibo DESC LIMIT 8", $pU, $pr));

        $out = [
            'rol' => $rol,
            'finanzas' => $finanzas,
            'hoy' => $hoy,
            'mes' => substr($hoy, 0, 7),
            'meses' => $meses,
            'cobros' => $cobros + ['MesProgramado' => round($mesProg, 2), 'MesPagadoCuotas' => round($mesPag, 2), 'MesFalta' => round(max(0, $mesProg - $mesPag), 2)],
            'serieCobros' => array_values($serieCobro),
            'serieEsperado' => array_values($serieEsp),
            'atrasados' => $atrasados,
            'topAtraso' => $topAtraso,
            'proximos' => $proximos,
            'cartera' => ['Capital' => round((float) $cap['Capital'], 2), 'ContratosActivos' => (int) $ct['n']],
            'inventario' => $inv,
            'apartadosVigentes' => $nApart,
            'apartadosPorVencer' => $apartados,
            'ultimosRecibos' => $ultimos,
            'alertas' => [],
        ];
        if ($atrasados['Cuotas'] > 0) {
            $out['alertas'][] = ['nivel' => 'naranja', 'texto' => $atrasados['Clientes'] . ' cliente(s) con ' . $atrasados['Cuotas'] . ' cuota(s) atrasada(s) por L ' . number_format($atrasados['Monto'], 2) . '.'];
        }
        foreach ($apartados as $ap) {
            if ($ap['Vencido']) {
                $out['alertas'][] = ['nivel' => 'naranja', 'texto' => 'Apartado vencido: ' . $ap['Lote'] . ' de ' . $ap['Cliente'] . ' (límite ' . $ap['Limite'] . ').'];
            }
        }

        if ($finanzas) {
            $mv = self::q($pdo, "SELECT DATE_FORMAT(m.Fecha, '%Y-%m') AS mes, m.TipoMovimiento AS t, SUM(m.Monto) AS total FROM MovimientoContable m
                LEFT JOIN Etapa et ON et.IdEmpresa = m.IdEmpresa AND et.IdEtapa = m.IdEtapa
                WHERE m.IdEmpresa = :e AND m.Estado = 'VIGENTE' AND m.Fecha BETWEEN :d AND :f {PR} GROUP BY mes, t", $e + [':d' => $desde, ':f' => $mesFin], $pr);
            $ing = array_fill_keys($meses, 0.0);
            $gas = array_fill_keys($meses, 0.0);
            foreach ($mv as $f) {
                if (!isset($ing[$f['mes']])) {
                    continue;
                }
                if ($f['t'] === 'INGRESO') {
                    $ing[$f['mes']] = (float) $f['total'];
                } else {
                    $gas[$f['mes']] = (float) $f['total'];
                }
            }
            $cajas = self::q($pdo, "SELECT c.IdCajaBanco, c.Tipo, c.Nombre, c.Moneda, c.SaldoInicial + COALESCE(SUM(CASE WHEN m.TipoMovimiento = 'INGRESO' THEN m.Monto WHEN m.TipoMovimiento = 'GASTO' THEN -m.Monto END), 0) AS Saldo
                FROM CajaBanco c LEFT JOIN MovimientoContable m ON m.IdEmpresa = c.IdEmpresa AND m.IdCajaBanco = c.IdCajaBanco AND m.Estado = 'VIGENTE'
                WHERE c.IdEmpresa = :e AND c.Activa = 1 GROUP BY c.IdCajaBanco, c.Tipo, c.Nombre, c.Moneda, c.SaldoInicial ORDER BY c.Tipo, c.Nombre", $e, 0);
            $totalHnl = 0.0;
            $cajas = array_map(function ($c) use (&$totalHnl) {
                $c['Saldo'] = round((float) $c['Saldo'], 2);
                if ($c['Moneda'] === 'HNL') {
                    $totalHnl += $c['Saldo'];
                }
                return $c;
            }, $cajas);
            $cxp = self::q($pdo, "SELECT COUNT(*) AS n, COALESCE(SUM(GREATEST(c.MontoTotal - COALESCE((SELECT SUM(g.Monto) FROM PagoProveedor g WHERE g.IdEmpresa = c.IdEmpresa AND g.IdCuentaPagar = c.IdCuentaPagar AND g.Estado = 'VIGENTE'), 0), 0)), 0) AS Debe
                FROM CuentaPagar c LEFT JOIN Etapa et ON et.IdEmpresa = c.IdEmpresa AND et.IdEtapa = c.IdEtapa WHERE c.IdEmpresa = :e AND c.Estado = 'ABIERTA' {PR}", $e, $pr)[0];
            $im = $ing[substr($hoy, 0, 7)];
            $gm = $gas[substr($hoy, 0, 7)];
            $out['finanzasDatos'] = [
                'IngresosMes' => round($im, 2),
                'GastosMes' => round($gm, 2),
                'NetoMes' => round($im - $gm, 2),
                'serieIngresos' => array_values($ing),
                'serieGastos' => array_values($gas),
                'cajas' => $cajas,
                'TotalLempiras' => round($totalHnl, 2),
                'cxpN' => (int) $cxp['n'],
                'cxpDebe' => round((float) $cxp['Debe'], 2),
            ];
            if (in_array($rol, ['ADMIN', 'GERENTE'], true)) {
                try {
                    require_once __DIR__ . '/CaiModel.php';
                    foreach (CaiModel::listar($idEmpresa, '')['alertas'] as $al) {
                        if ($al['nivel'] !== 'azul') {
                            $out['alertas'][] = $al;
                        }
                    }
                } catch (Throwable $t) {
                    error_log('[DashboardModel] cai: ' . $t->getMessage());
                }
            }
        }
        return $out;
    }
}
