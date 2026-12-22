<?php
require_once __DIR__ . '/../config/conexion.php';

class ReporteGeneralModel
{
    private const MAX_FILAS = 30000;

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function falta(): string
    {
        return '((q.CapitalProgramado + q.InteresProgramado) - (q.CapitalPagado + q.InteresPagado))';
    }

    private static function desdeCuota(): string
    {
        return "FROM Cuota q
            JOIN Contrato c ON c.IdEmpresa = q.IdEmpresa AND c.IdContrato = q.IdContrato
            JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
            JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
            JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
            JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
            LEFT JOIN (SELECT IdEmpresa, IdContrato, MAX(DAY(FechaVencimiento)) AS dia FROM Cuota
                        WHERE IdEmpresa = :e2 AND TipoCuota = 'ORDINARIA' AND Estado <> 'ANULADA' GROUP BY IdEmpresa, IdContrato) dc
                   ON dc.IdEmpresa = c.IdEmpresa AND dc.IdContrato = c.IdContrato";
    }

    private static function grupo($dia): string
    {
        $d = (int) $dia;
        if ($d === 15) {
            return '15';
        }
        if ($d >= 28) {
            return '30';
        }
        return 'OTRO';
    }

    private static function lote(array $r): string
    {
        return ($r['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($r['Bloque'] !== null && $r['Bloque'] !== '' ? $r['Bloque'] . '-' : '') . $r['Codigo'];
    }

    public static function filtros(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $idEmpresa]);
        return ['proyectos' => $st->fetchAll()];
    }

    public static function empresa(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT Nombre, RazonSocial, RTN, Direccion, Telefonos, Correo, Logo FROM Empresa WHERE IdEmpresa = :e');
        $st->execute([':e' => $idEmpresa]);
        return $st->fetch() ?: [];
    }

    private static function proyecto(array $f): int
    {
        return max(0, (int) ($f['proyecto'] ?? 0));
    }

    private static function mes(array $f): string
    {
        $m = (string) ($f['mes'] ?? '');
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : date('Y-m');
    }

    public static function esperado(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');
        $mes = self::mes($f);
        $ini = $mes . '-01';
        $fin = date('Y-m-t', strtotime($ini));
        $pr = self::proyecto($f);

        $w = "q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND q.FechaVencimiento BETWEEN :ini AND :fin
              AND c.deleted_at IS NULL AND c.Estado IN ('ACTIVO','PAGADO') AND cl.deleted_at IS NULL";
        $p = [':e' => $idEmpresa, ':e2' => $idEmpresa, ':ini' => $ini, ':fin' => $fin];
        if ($pr > 0) {
            $w .= ' AND pr.IdProyecto = :pr';
            $p[':pr'] = $pr;
        }
        $st = $pdo->prepare(
            "SELECT q.IdCuota, q.NoCuota, q.TipoCuota, q.FechaVencimiento, (q.CapitalProgramado + q.InteresProgramado) AS Programado,
                    (q.CapitalPagado + q.InteresPagado) AS Pagado, c.IdContrato, c.NoContrato, c.IdCliente, dc.dia,
                    TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Telefono, i.TipoInmueble, i.Bloque, i.Codigo, pr.Nombre AS Proyecto
               " . self::desdeCuota() . " WHERE $w ORDER BY dc.dia, Cliente, q.FechaVencimiento LIMIT " . (self::MAX_FILAS + 1)
        );
        $st->execute($p);
        $filas = $st->fetchAll();
        if (count($filas) > self::MAX_FILAS) {
            throw new InvalidArgumentException('Hay demasiadas cuotas en el mes. Filtre por proyecto.');
        }

        $grupos = [
            '15' => ['Grupo' => '15', 'Nombre' => 'Clientes que pagan el 15', 'Clientes' => [], 'Cuotas' => 0, 'Esperado' => 0.0, 'Cobrado' => 0.0, 'Falta' => 0.0],
            '30' => ['Grupo' => '30', 'Nombre' => 'Clientes que pagan el 30 (fin de mes)', 'Clientes' => [], 'Cuotas' => 0, 'Esperado' => 0.0, 'Cobrado' => 0.0, 'Falta' => 0.0],
            'OTRO' => ['Grupo' => 'OTRO', 'Nombre' => 'Clientes con otra fecha', 'Clientes' => [], 'Cuotas' => 0, 'Esperado' => 0.0, 'Cobrado' => 0.0, 'Falta' => 0.0],
        ];
        $detalle = [];
        foreach ($filas as $r) {
            $g = self::grupo($r['dia']);
            $prog = (float) $r['Programado'];
            $pag = min((float) $r['Pagado'], $prog);
            $falta = max(0.0, round($prog - $pag, 2));
            $estado = $falta <= 0.005 ? 'PAGADA' : ($r['FechaVencimiento'] < $hoy ? 'ATRASADA' : ($pag > 0 ? 'PARCIAL' : 'PENDIENTE'));
            $grupos[$g]['Clientes'][(int) $r['IdCliente']] = true;
            $grupos[$g]['Cuotas']++;
            $grupos[$g]['Esperado'] += $prog;
            $grupos[$g]['Cobrado'] += $pag;
            $grupos[$g]['Falta'] += $falta;
            $detalle[] = [
                'Grupo' => $g,
                'DiaPago' => (int) $r['dia'],
                'Cliente' => $r['Cliente'],
                'Telefono' => $r['Telefono'],
                'Contrato' => $r['NoContrato'],
                'Lote' => self::lote($r),
                'Proyecto' => $r['Proyecto'],
                'Cuota' => $r['TipoCuota'] === 'PRIMA' ? 'Prima' : (string) (int) $r['NoCuota'],
                'Vence' => $r['FechaVencimiento'],
                'Programado' => round($prog, 2),
                'Pagado' => round($pag, 2),
                'Falta' => $falta,
                'Estado' => $estado,
            ];
        }
        $tot = ['Clientes' => [], 'Cuotas' => 0, 'Esperado' => 0.0, 'Cobrado' => 0.0, 'Falta' => 0.0];
        $lista = [];
        foreach ($grupos as $g) {
            foreach ($g['Clientes'] as $k => $_) {
                $tot['Clientes'][$k] = true;
            }
            $tot['Cuotas'] += $g['Cuotas'];
            $tot['Esperado'] += $g['Esperado'];
            $tot['Cobrado'] += $g['Cobrado'];
            $tot['Falta'] += $g['Falta'];
            $g['Clientes'] = count($g['Clientes']);
            foreach (['Esperado', 'Cobrado', 'Falta'] as $k) {
                $g[$k] = round($g[$k], 2);
            }
            $lista[] = $g;
        }
        return [
            'mes' => $mes,
            'grupos' => $lista,
            'total' => [
                'Clientes' => count($tot['Clientes']),
                'Cuotas' => $tot['Cuotas'],
                'Esperado' => round($tot['Esperado'], 2),
                'Cobrado' => round($tot['Cobrado'], 2),
                'Falta' => round($tot['Falta'], 2),
            ],
            'detalle' => $detalle,
        ];
    }

    public static function atrasados(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');
        $incluir = !empty($f['incluir']) && (string) $f['incluir'] !== '0';
        $limite = $incluir ? date('Y-m-t') : date('Y-m-d', strtotime('-1 day'));
        $pr = self::proyecto($f);

        $w = "q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND " . self::falta() . " > 0.005 AND q.FechaVencimiento <= :lim
              AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO' AND cl.deleted_at IS NULL";
        $p = [':e' => $idEmpresa, ':e2' => $idEmpresa, ':lim' => $limite];
        if ($pr > 0) {
            $w .= ' AND pr.IdProyecto = :pr';
            $p[':pr'] = $pr;
        }
        $st = $pdo->prepare(
            "SELECT q.NoCuota, q.TipoCuota, q.FechaVencimiento, " . self::falta() . " AS Falta, c.IdContrato, c.NoContrato, c.IdCliente, dc.dia,
                    TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Telefono, i.TipoInmueble, i.Bloque, i.Codigo, pr.Nombre AS Proyecto
               " . self::desdeCuota() . " WHERE $w ORDER BY c.IdContrato, q.FechaVencimiento LIMIT " . (self::MAX_FILAS + 1)
        );
        $st->execute($p);
        $filas = $st->fetchAll();
        if (count($filas) > self::MAX_FILAS) {
            throw new InvalidArgumentException('Hay demasiadas cuotas atrasadas. Filtre por proyecto.');
        }

        $rangos = ['1-30' => ['Rango' => '1 a 30 días', 'Cuotas' => 0, 'Monto' => 0.0], '31-60' => ['Rango' => '31 a 60 días', 'Cuotas' => 0, 'Monto' => 0.0], '61-90' => ['Rango' => '61 a 90 días', 'Cuotas' => 0, 'Monto' => 0.0], '91+' => ['Rango' => 'Más de 90 días', 'Cuotas' => 0, 'Monto' => 0.0]];
        $porProyecto = [];
        $contratos = [];
        $vencidoMonto = 0.0;
        $vencidoCuotas = 0;
        $mesMonto = 0.0;
        $mesCuotas = 0;
        $tHoy = strtotime($hoy);

        foreach ($filas as $r) {
            $monto = round((float) $r['Falta'], 2);
            $vencida = $r['FechaVencimiento'] < $hoy;
            $dias = $vencida ? (int) floor(($tHoy - strtotime($r['FechaVencimiento'])) / 86400) : 0;
            $id = (int) $r['IdContrato'];
            if (!isset($contratos[$id])) {
                $contratos[$id] = [
                    'IdCliente' => (int) $r['IdCliente'],
                    'Cliente' => $r['Cliente'],
                    'Telefono' => $r['Telefono'],
                    'Contrato' => $r['NoContrato'],
                    'Lote' => self::lote($r),
                    'Proyecto' => $r['Proyecto'],
                    'DiaPago' => (int) $r['dia'],
                    'Cuotas' => [],
                    'CuotasVencidas' => 0,
                    'Total' => 0.0,
                    'TotalVencido' => 0.0,
                    'DiasAtraso' => 0,
                ];
            }
            $contratos[$id]['Cuotas'][] = [
                'No' => $r['TipoCuota'] === 'PRIMA' ? 'Prima' : (string) (int) $r['NoCuota'],
                'Fecha' => $r['FechaVencimiento'],
                'Monto' => $monto,
                'Vencida' => $vencida,
            ];
            $contratos[$id]['Total'] += $monto;
            if ($vencida) {
                $contratos[$id]['CuotasVencidas']++;
                $contratos[$id]['TotalVencido'] += $monto;
                $contratos[$id]['DiasAtraso'] = max($contratos[$id]['DiasAtraso'], $dias);
                $vencidoMonto += $monto;
                $vencidoCuotas++;
                $k = $dias <= 30 ? '1-30' : ($dias <= 60 ? '31-60' : ($dias <= 90 ? '61-90' : '91+'));
                $rangos[$k]['Cuotas']++;
                $rangos[$k]['Monto'] += $monto;
                if (!isset($porProyecto[$r['Proyecto']])) {
                    $porProyecto[$r['Proyecto']] = ['Proyecto' => $r['Proyecto'], 'Cuotas' => 0, 'Monto' => 0.0];
                }
                $porProyecto[$r['Proyecto']]['Cuotas']++;
                $porProyecto[$r['Proyecto']]['Monto'] += $monto;
            } else {
                $mesMonto += $monto;
                $mesCuotas++;
            }
        }

        $lista = array_values($contratos);
        $clientes = [];
        foreach ($lista as &$c) {
            $c['Total'] = round($c['Total'], 2);
            $c['TotalVencido'] = round($c['TotalVencido'], 2);
            $c['NumCuotas'] = count($c['Cuotas']);
            $clientes[$c['IdCliente']] = true;
        }
        unset($c);
        usort($lista, function ($a, $b) {
            return [$b['DiasAtraso'], $b['Total']] <=> [$a['DiasAtraso'], $a['Total']];
        });
        $rg = array_values($rangos);
        foreach ($rg as &$x) {
            $x['Monto'] = round($x['Monto'], 2);
        }
        unset($x);
        $pp = array_values($porProyecto);
        foreach ($pp as &$x) {
            $x['Monto'] = round($x['Monto'], 2);
        }
        unset($x);
        usort($pp, function ($a, $b) {
            return $b['Monto'] <=> $a['Monto'];
        });

        return [
            'incluir' => $incluir,
            'hoy' => $hoy,
            'finMes' => date('Y-m-t'),
            'resumen' => [
                'Clientes' => count($clientes),
                'Contratos' => count($lista),
                'CuotasVencidas' => $vencidoCuotas,
                'MontoVencido' => round($vencidoMonto, 2),
                'CuotasDelMes' => $mesCuotas,
                'MontoDelMes' => round($mesMonto, 2),
                'MontoTotal' => round($vencidoMonto + $mesMonto, 2),
                'PorRango' => $rg,
                'PorProyecto' => $pp,
            ],
            'detalle' => $lista,
        ];
    }

    public static function puntuales(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');
        $pr = self::proyecto($f);
        $min = max(1, min(60, (int) ($f['minimo'] ?? 3)));
        $pagada = '(' . self::falta() . ' <= 0.005)';

        $w = "q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND q.TipoCuota = 'ORDINARIA' AND c.deleted_at IS NULL AND c.Estado IN ('ACTIVO','PAGADO') AND cl.deleted_at IS NULL
              AND ($pagada OR q.FechaVencimiento < :hoy)";
        $p = [':e' => $idEmpresa, ':e3' => $idEmpresa, ':hoy' => $hoy, ':min' => $min];
        if ($pr > 0) {
            $w .= ' AND pr.IdProyecto = :pr';
            $p[':pr'] = $pr;
        }
        $st = $pdo->prepare(
            "SELECT cl.IdCliente, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Telefono, COUNT(DISTINCT c.IdContrato) AS Contratos,
                    SUM($pagada AND pf.fp IS NOT NULL AND pf.fp <= q.FechaVencimiento) AS ATiempo,
                    SUM($pagada AND pf.fp IS NOT NULL AND pf.fp > q.FechaVencimiento) AS Tarde,
                    SUM(NOT $pagada AND q.FechaVencimiento < :hoy) AS SinPagar,
                    AVG(CASE WHEN $pagada AND pf.fp > q.FechaVencimiento THEN DATEDIFF(pf.fp, q.FechaVencimiento) END) AS PromDiasTarde
               FROM Cuota q
               JOIN Contrato c ON c.IdEmpresa = q.IdEmpresa AND c.IdContrato = q.IdContrato
               JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
               LEFT JOIN (SELECT rd.IdEmpresa, rd.IdCuota, MAX(r.FechaPago) AS fp
                            FROM ReciboDetalle rd JOIN Recibo r ON r.IdEmpresa = rd.IdEmpresa AND r.IdRecibo = rd.IdRecibo AND r.Estado = 'EMITIDO'
                           WHERE rd.IdEmpresa = :e3 AND rd.Concepto IN ('CAPITAL','INTERES') GROUP BY rd.IdEmpresa, rd.IdCuota) pf
                      ON pf.IdEmpresa = q.IdEmpresa AND pf.IdCuota = q.IdCuota
              WHERE $w
              GROUP BY cl.IdCliente, Cliente, cl.Telefono
             HAVING (ATiempo + Tarde + SinPagar) >= :min
              LIMIT 5000"
        );
        $st->execute($p);
        $lista = [];
        $nExc = $nBue = $nReg = $nDef = 0;
        foreach ($st->fetchAll() as $r) {
            $a = (int) $r['ATiempo'];
            $t = (int) $r['Tarde'];
            $s = (int) $r['SinPagar'];
            $total = $a + $t + $s;
            $pct = $total > 0 ? round($a * 100 / $total, 1) : 0.0;
            if ($pct >= 95) {
                $cal = 'Excelente';
                $nExc++;
            } elseif ($pct >= 80) {
                $cal = 'Bueno';
                $nBue++;
            } elseif ($pct >= 50) {
                $cal = 'Regular';
                $nReg++;
            } else {
                $cal = 'Deficiente';
                $nDef++;
            }
            $lista[] = [
                'IdCliente' => (int) $r['IdCliente'],
                'Cliente' => $r['Cliente'],
                'Telefono' => $r['Telefono'],
                'Contratos' => (int) $r['Contratos'],
                'ATiempo' => $a,
                'Tarde' => $t,
                'SinPagar' => $s,
                'Total' => $total,
                'Porcentaje' => $pct,
                'PromDiasTarde' => $r['PromDiasTarde'] !== null ? round((float) $r['PromDiasTarde'], 1) : 0.0,
                'Calificacion' => $cal,
            ];
        }
        usort($lista, function ($a, $b) {
            return [$b['Porcentaje'], $b['Total'], $a['Tarde']] <=> [$a['Porcentaje'], $a['Total'], $b['Tarde']];
        });
        return [
            'minimo' => $min,
            'resumen' => ['Clientes' => count($lista), 'Excelente' => $nExc, 'Bueno' => $nBue, 'Regular' => $nReg, 'Deficiente' => $nDef],
            'detalle' => $lista,
        ];
    }

    public static function lotes(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $pr = self::proyecto($f);
        $solo = !empty($f['solo_varios']) && (string) $f['solo_varios'] !== '0';
        $w = "c.IdEmpresa = :e AND c.deleted_at IS NULL AND c.Estado IN ('ACTIVO','PAGADO') AND cl.deleted_at IS NULL";
        $p = [':e' => $idEmpresa];
        if ($pr > 0) {
            $w .= ' AND pr.IdProyecto = :pr';
            $p[':pr'] = $pr;
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :qi)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
            $p[':qi'] = '%' . addcslashes(str_replace(['-', ' '], '', $q), '%_\\') . '%';
        }
        $st = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.IdCliente, c.Estado, c.PrecioTotal, c.FechaInicio,
                    TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono,
                    i.TipoInmueble, i.Bloque, i.Codigo, pr.Nombre AS Proyecto,
                    (SELECT COALESCE(SUM(r.Monto), 0) FROM Recibo r WHERE r.IdEmpresa = c.IdEmpresa AND r.IdContrato = c.IdContrato AND r.Estado = 'EMITIDO') AS Pagado,
                    (SELECT COALESCE(SUM(m.Cargo - m.Abono), 0) FROM ContratoMovimiento m WHERE m.IdEmpresa = c.IdEmpresa AND m.IdContrato = c.IdContrato) AS Saldo
               FROM Contrato c
               JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
              WHERE $w ORDER BY Cliente, c.IdContrato LIMIT " . (self::MAX_FILAS + 1)
        );
        $st->execute($p);
        $filas = $st->fetchAll();
        if (count($filas) > self::MAX_FILAS) {
            throw new InvalidArgumentException('Hay demasiados contratos. Filtre por proyecto o busque un cliente.');
        }
        $clientes = [];
        foreach ($filas as $r) {
            $id = (int) $r['IdCliente'];
            if (!isset($clientes[$id])) {
                $clientes[$id] = ['IdCliente' => $id, 'Cliente' => $r['Cliente'], 'Identificacion' => $r['Identificacion'], 'Telefono' => $r['Telefono'], 'NumLotes' => 0, 'Precio' => 0.0, 'Pagado' => 0.0, 'Saldo' => 0.0, 'Lotes' => []];
            }
            $precio = (float) $r['PrecioTotal'];
            $pagado = (float) $r['Pagado'];
            $saldo = max(0.0, (float) $r['Saldo']);
            $clientes[$id]['NumLotes']++;
            $clientes[$id]['Precio'] += $precio;
            $clientes[$id]['Pagado'] += $pagado;
            $clientes[$id]['Saldo'] += $saldo;
            $clientes[$id]['Lotes'][] = [
                'Contrato' => $r['NoContrato'],
                'Lote' => self::lote($r),
                'Proyecto' => $r['Proyecto'],
                'Estado' => $r['Estado'],
                'Desde' => $r['FechaInicio'],
                'Precio' => round($precio, 2),
                'Pagado' => round($pagado, 2),
                'Saldo' => round($saldo, 2),
                'Porcentaje' => $precio > 0 ? round(min(100, $pagado * 100 / $precio), 1) : 0.0,
            ];
        }
        $lista = [];
        $tot = ['Clientes' => 0, 'Lotes' => 0, 'Pagado' => 0.0, 'Saldo' => 0.0, 'ConVarios' => 0];
        foreach ($clientes as $c) {
            if ($c['NumLotes'] > 1) {
                $tot['ConVarios']++;
            }
            if ($solo && $c['NumLotes'] < 2) {
                continue;
            }
            foreach (['Precio', 'Pagado', 'Saldo'] as $k) {
                $c[$k] = round($c[$k], 2);
            }
            $c['Porcentaje'] = $c['Precio'] > 0 ? round(min(100, $c['Pagado'] * 100 / $c['Precio']), 1) : 0.0;
            $tot['Clientes']++;
            $tot['Lotes'] += $c['NumLotes'];
            $tot['Pagado'] += $c['Pagado'];
            $tot['Saldo'] += $c['Saldo'];
            $lista[] = $c;
        }
        if ($solo) {
            usort($lista, function ($a, $b) {
                return [$b['NumLotes'], $b['Pagado']] <=> [$a['NumLotes'], $a['Pagado']];
            });
        }
        return [
            'resumen' => ['Clientes' => $tot['Clientes'], 'Lotes' => $tot['Lotes'], 'ConVarios' => $tot['ConVarios'], 'Pagado' => round($tot['Pagado'], 2), 'Saldo' => round($tot['Saldo'], 2)],
            'detalle' => $lista,
        ];
    }

    public static function resumen(int $idEmpresa, array $f): array
    {
        $e = self::esperado($idEmpresa, $f);
        $a = self::atrasados($idEmpresa, ['proyecto' => $f['proyecto'] ?? 0]);
        return [
            'mes' => $e['mes'],
            'Esperado' => $e['total']['Esperado'],
            'Cobrado' => $e['total']['Cobrado'],
            'Falta' => $e['total']['Falta'],
            'Atrasado' => $a['resumen']['MontoVencido'],
            'ClientesAtrasados' => $a['resumen']['Clientes'],
            'CuotasAtrasadas' => $a['resumen']['CuotasVencidas'],
        ];
    }
}
