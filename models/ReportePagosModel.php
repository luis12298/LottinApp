<?php
require_once __DIR__ . '/../config/conexion.php';

class ReportePagosModel
{
    private const MAX_FILAS = 20000;
    private const METODOS = ['EFECTIVO', 'TRANSFERENCIA', 'CHEQUE', 'DEPOSITO', 'TARJETA', 'OTRO'];

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    public static function filtros(int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare("SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        $proyectos = $st->fetchAll();
        $st = $pdo->prepare('SELECT IdCajaBanco, Tipo, Nombre FROM CajaBanco WHERE IdEmpresa = :e ORDER BY Tipo, Nombre');
        $st->execute([':e' => $idEmpresa]);
        $cajas = $st->fetchAll();
        $st = $pdo->prepare('SELECT DISTINCT u.IdUsuario, u.Nombre FROM Recibo r JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuario WHERE r.IdEmpresa = :e ORDER BY u.Nombre');
        $st->execute([':e' => $idEmpresa]);
        return ['proyectos' => $proyectos, 'cajas' => $cajas, 'usuarios' => $st->fetchAll(), 'metodos' => self::METODOS];
    }

    public static function empresa(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT Nombre, RazonSocial, RTN, Direccion, Telefonos, Correo, Logo FROM Empresa WHERE IdEmpresa = :e');
        $st->execute([':e' => $idEmpresa]);
        return $st->fetch() ?: [];
    }

    private static function parametros(array $f): array
    {
        $desde = isset($f['desde']) && self::fechaValida((string) $f['desde']) ? (string) $f['desde'] : date('Y-m-01');
        $hasta = isset($f['hasta']) && self::fechaValida((string) $f['hasta']) ? (string) $f['hasta'] : date('Y-m-d');
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        $metodo = (string) ($f['metodo'] ?? '');
        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'proyecto' => max(0, (int) ($f['proyecto'] ?? 0)),
            'caja' => max(0, (int) ($f['caja'] ?? 0)),
            'usuario' => max(0, (int) ($f['usuario'] ?? 0)),
            'metodo' => in_array($metodo, self::METODOS, true) ? $metodo : '',
            'anulados' => !empty($f['anulados']) && (string) $f['anulados'] !== '0',
        ];
    }

    private static function nombreInmueble(array $r): string
    {
        return ($r['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($r['Bloque'] !== null && $r['Bloque'] !== '' ? $r['Bloque'] . '-' : '') . $r['Codigo'];
    }

    private static function acumular(array &$mapa, string $clave, float $monto): void
    {
        if (!isset($mapa[$clave])) {
            $mapa[$clave] = ['Clave' => $clave, 'N' => 0, 'Total' => 0.0];
        }
        $mapa[$clave]['N']++;
        $mapa[$clave]['Total'] += $monto;
    }

    private static function lista(array $mapa, bool $ordenarPorTotal): array
    {
        $l = array_values($mapa);
        foreach ($l as &$x) {
            $x['Total'] = round($x['Total'], 2);
        }
        unset($x);
        if ($ordenarPorTotal) {
            usort($l, function ($a, $b) {
                return $b['Total'] <=> $a['Total'];
            });
        } else {
            usort($l, function ($a, $b) {
                return strcmp($a['Clave'], $b['Clave']);
            });
        }
        return $l;
    }

    public static function generar(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $p = self::parametros($f);

        $w = 'r.IdEmpresa = :e AND r.FechaPago BETWEEN :d AND :h';
        $b = [':e' => $idEmpresa, ':d' => $p['desde'], ':h' => $p['hasta']];
        if (!$p['anulados']) {
            $w .= " AND r.Estado = 'EMITIDO'";
        }
        if ($p['proyecto'] > 0) {
            $w .= ' AND et.IdProyecto = :pr';
            $b[':pr'] = $p['proyecto'];
        }
        if ($p['caja'] > 0) {
            $w .= ' AND r.IdCajaBanco = :cb';
            $b[':cb'] = $p['caja'];
        }
        if ($p['usuario'] > 0) {
            $w .= ' AND r.IdUsuario = :us';
            $b[':us'] = $p['usuario'];
        }
        if ($p['metodo'] !== '') {
            $w .= ' AND r.MetodoPago = :m';
            $b[':m'] = $p['metodo'];
        }

        $sql = "SELECT r.IdRecibo, r.Serie, r.NoRecibo, r.FechaPago, r.Monto, r.MetodoPago, r.Referencia, r.Estado, r.MotivoAnulacion,
                    c.NoContrato, i.TipoInmueble, i.Bloque, i.Codigo, et.IdProyecto, pr.Nombre AS Proyecto,
                    TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cb.Nombre AS Caja, u.Nombre AS Cobrador,
                    COALESCE(d.prima, 0) AS Prima, COALESCE(d.capital, 0) AS Capital, COALESCE(d.interes, 0) AS Interes,
                    COALESCE(d.mora, 0) AS Mora, COALESCE(d.extra, 0) AS Extra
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
                WHERE $w
                ORDER BY r.FechaPago, r.IdRecibo
                LIMIT " . (self::MAX_FILAS + 1);
        $b[':e2'] = $idEmpresa;
        $st = $pdo->prepare($sql);
        $st->execute($b);
        $filas = $st->fetchAll();
        if (count($filas) > self::MAX_FILAS) {
            throw new InvalidArgumentException('El rango tiene demasiados pagos. Reduzca las fechas o use más filtros.');
        }

        $detalle = [];
        $conceptos = ['Prima' => 0.0, 'Capital' => 0.0, 'Interés' => 0.0, 'Mora' => 0.0, 'Abono extra' => 0.0];
        $metodos = $cajas = $proyectos = $dias = $cobradores = [];
        $total = 0.0;
        $emitidos = 0;
        $anulados = 0;
        $totalAnulado = 0.0;

        foreach ($filas as $r) {
            $monto = (float) $r['Monto'];
            $anulado = $r['Estado'] === 'ANULADO';
            $x = [
                'IdRecibo' => (int) $r['IdRecibo'],
                'Numero' => $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']),
                'Fecha' => $r['FechaPago'],
                'Cliente' => $r['Cliente'],
                'Contrato' => $r['NoContrato'],
                'Inmueble' => self::nombreInmueble($r),
                'Proyecto' => $r['Proyecto'],
                'Metodo' => $r['MetodoPago'],
                'Referencia' => $r['Referencia'],
                'Caja' => $r['Caja'] ?: 'Sin caja',
                'Cobrador' => $r['Cobrador'] ?: '',
                'Prima' => (float) $r['Prima'],
                'Capital' => (float) $r['Capital'],
                'Interes' => (float) $r['Interes'],
                'Mora' => (float) $r['Mora'],
                'Extra' => (float) $r['Extra'],
                'Monto' => $monto,
                'Estado' => $r['Estado'],
                'Motivo' => $r['MotivoAnulacion'],
            ];
            $detalle[] = $x;
            if ($anulado) {
                $anulados++;
                $totalAnulado += $monto;
                continue;
            }
            $emitidos++;
            $total += $monto;
            $conceptos['Prima'] += $x['Prima'];
            $conceptos['Capital'] += $x['Capital'];
            $conceptos['Interés'] += $x['Interes'];
            $conceptos['Mora'] += $x['Mora'];
            $conceptos['Abono extra'] += $x['Extra'];
            self::acumular($metodos, $x['Metodo'], $monto);
            self::acumular($cajas, $x['Caja'], $monto);
            self::acumular($proyectos, $x['Proyecto'], $monto);
            self::acumular($dias, $x['Fecha'], $monto);
            self::acumular($cobradores, $x['Cobrador'] !== '' ? $x['Cobrador'] : 'Sin cobrador', $monto);
        }

        $conc = [];
        foreach ($conceptos as $k => $v) {
            $conc[] = ['Clave' => $k, 'Total' => round($v, 2)];
        }

        $dif = round($total - array_sum($conceptos), 2);

        return [
            'filtros' => $p,
            'resumen' => [
                'Total' => round($total, 2),
                'Emitidos' => $emitidos,
                'Anulados' => $anulados,
                'TotalAnulado' => round($totalAnulado, 2),
                'SinDesglose' => $dif,
                'Promedio' => $emitidos > 0 ? round($total / $emitidos, 2) : 0.0,
                'PorConcepto' => $conc,
                'PorMetodo' => self::lista($metodos, true),
                'PorCaja' => self::lista($cajas, true),
                'PorProyecto' => self::lista($proyectos, true),
                'PorCobrador' => self::lista($cobradores, true),
                'PorDia' => self::lista($dias, false),
            ],
            'detalle' => $detalle,
        ];
    }
}
