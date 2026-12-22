<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/PagoModel.php';

class MorososModel
{
    private const MAX_CANDIDATOS = 1500;
    private const RANGOS = [
        '1-30' => [1, 30],
        '31-60' => [31, 60],
        '61-90' => [61, 90],
        '91+' => [91, 100000],
    ];

    private const PLANTILLA_DEFECTO = "{saludo}, {primer_nombre}. Le saludamos de {empresa}.\n\nLe recordamos que su contrato {contrato} ({inmueble}, {proyecto}) tiene {cuotas} con {dias} de atraso, por un total de {vencido}.\n\nPuede ponerse al día en nuestras oficinas o por transferencia, enviándonos su comprobante por este medio. Si ya realizó su pago, por favor ignore este mensaje.\n\n{contacto}\nGracias por su confianza.";

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function plantilla(PDO $pdo, int $idEmpresa): string
    {
        try {
            $st = $pdo->prepare("SELECT Texto FROM PlantillaMensaje WHERE IdEmpresa = :e AND Codigo = 'MOROSO_RECORDATORIO' AND Activa = 1");
            $st->execute([':e' => $idEmpresa]);
            $t = $st->fetchColumn();
            return is_string($t) && trim($t) !== '' ? $t : self::PLANTILLA_DEFECTO;
        } catch (Throwable $e) {
            return self::PLANTILLA_DEFECTO;
        }
    }

    private static function dinero($n): string
    {
        return 'L ' . number_format((float) $n, 2, '.', ',');
    }

    private static function fechaTxt($s): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : '';
    }

    private static function mensaje(string $plantilla, array $emp, array $f): string
    {
        $h = (int) date('G');
        $nombres = trim((string) $f['Cliente']);
        $primer = $nombres === '' ? '' : preg_split('/\s+/u', $nombres)[0];
        $n = (int) $f['CuotasAtrasadas'];
        $d = (int) $f['DiasAtraso'];
        $tel = trim((string) ($emp['Telefonos'] ?? ''));
        $v = [
            '{saludo}' => $h < 12 ? 'Buenos días' : ($h < 19 ? 'Buenas tardes' : 'Buenas noches'),
            '{cliente}' => $nombres,
            '{primer_nombre}' => $primer,
            '{empresa}' => (string) ($emp['Nombre'] ?? ''),
            '{telefono_empresa}' => $tel,
            '{contacto}' => $tel !== '' ? 'Para cualquier consulta, llámenos al ' . $tel . '.' : 'Para cualquier consulta, visítenos en nuestras oficinas.',
            '{contrato}' => $f['NoContrato'],
            '{inmueble}' => $f['Inmueble'],
            '{proyecto}' => $f['Proyecto'],
            '{etapa}' => $f['Etapa'],
            '{cuotas}' => $n . ($n === 1 ? ' cuota vencida' : ' cuotas vencidas'),
            '{dias}' => $d . ($d === 1 ? ' día' : ' días'),
            '{vencido}' => self::dinero($f['Vencido']),
            '{saldo}' => self::dinero($f['Saldo']),
            '{ultimo_pago}' => $f['UltimoPago'] ? self::fechaTxt($f['UltimoPago']) : 'sin pagos registrados',
            '{fecha}' => date('d/m/Y'),
        ];
        return strtr(str_replace(["\r\n", "\r"], "\n", $plantilla), $v);
    }

    public static function filtros(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $idEmpresa]);
        return ['proyectos' => $st->fetchAll(), 'rangos' => array_keys(self::RANGOS)];
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');
        $w = "c.IdEmpresa = :e AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO' AND cl.deleted_at IS NULL
              AND EXISTS (SELECT 1 FROM Cuota q WHERE q.IdEmpresa = c.IdEmpresa AND q.IdContrato = c.IdContrato AND q.Estado IN ('PENDIENTE','PARCIAL') AND q.FechaVencimiento < :hoy)";
        $p = [':e' => $idEmpresa, ':hoy' => $hoy];
        if ((int) ($f['proyecto'] ?? 0) > 0) {
            $w .= ' AND et.IdProyecto = :pr';
            $p[':pr'] = (int) $f['proyecto'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '' && $q[0] === '#') {
            $w .= ' AND (i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx OR CONCAT(i.Bloque, " ", i.Codigo) = :qx)';
            $p[':qx'] = trim(substr($q, 1));
        } elseif ($q !== '') {
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :qi
                     OR REPLACE(REPLACE(cl.Telefono, "-", ""), " ", "") LIKE :qi OR c.NoContrato LIKE :q
                     OR i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
            $p[':qi'] = '%' . addcslashes(str_replace(['-', ' '], '', $q), '%_\\') . '%';
            $p[':qx'] = $q;
        }
        $st = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.IdCliente, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono,
                    i.TipoInmueble, i.Bloque, i.Codigo, et.Nombre AS Etapa, pr.Nombre AS Proyecto,
                    (SELECT MAX(r.FechaPago) FROM Recibo r WHERE r.IdEmpresa = c.IdEmpresa AND r.IdContrato = c.IdContrato AND r.Estado = 'EMITIDO') AS UltimoPago
               FROM Contrato c
               JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
              WHERE $w LIMIT " . self::MAX_CANDIDATOS
        );
        $st->execute($p);

        $se = $pdo->prepare('SELECT Nombre, Telefonos FROM Empresa WHERE IdEmpresa = :e');
        $se->execute([':e' => $idEmpresa]);
        $emp = $se->fetch() ?: [];
        $plantilla = self::plantilla($pdo, $idEmpresa);
        $rango = (string) ($f['rango'] ?? '');
        $minCuotas = max(0, (int) ($f['cuotas'] ?? 0));
        $filas = [];
        $buckets = [];
        foreach (array_keys(self::RANGOS) as $k) {
            $buckets[$k] = ['Rango' => $k, 'N' => 0, 'Vencido' => 0.0];
        }
        $totalVencido = 0.0;
        $totalSaldo = 0.0;
        $cand = $st->fetchAll();
        foreach ($cand as $c) {
            $r = PagoModel::resumenRapido($idEmpresa, (int) $c['IdContrato']);
            if ($r['Vencido'] <= 0 || $r['DiasAtraso'] <= 0) {
                continue;
            }
            foreach (self::RANGOS as $k => $lim) {
                if ($r['DiasAtraso'] >= $lim[0] && $r['DiasAtraso'] <= $lim[1]) {
                    $buckets[$k]['N']++;
                    $buckets[$k]['Vencido'] += $r['Vencido'];
                    break;
                }
            }
            if ($rango !== '' && isset(self::RANGOS[$rango]) && ($r['DiasAtraso'] < self::RANGOS[$rango][0] || $r['DiasAtraso'] > self::RANGOS[$rango][1])) {
                continue;
            }
            if ($minCuotas > 0 && $r['CuotasAtrasadas'] < $minCuotas) {
                continue;
            }
            $totalVencido += $r['Vencido'];
            $totalSaldo += $r['Saldo'];
            $fila = [
                'IdContrato' => (int) $c['IdContrato'],
                'IdCliente' => (int) $c['IdCliente'],
                'NoContrato' => $c['NoContrato'],
                'Cliente' => $c['Cliente'],
                'Identificacion' => $c['Identificacion'],
                'Telefono' => $c['Telefono'],
                'Inmueble' => ($c['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($c['Bloque'] !== null && $c['Bloque'] !== '' ? $c['Bloque'] . '-' : '') . $c['Codigo'],
                'Proyecto' => $c['Proyecto'],
                'Etapa' => $c['Etapa'],
                'UltimoPago' => $c['UltimoPago'],
                'Saldo' => round($r['Saldo'], 2),
                'Vencido' => round($r['Vencido'], 2),
                'CuotasAtrasadas' => (int) $r['CuotasAtrasadas'],
                'DiasAtraso' => (int) $r['DiasAtraso'],
            ];
            $fila['Mensaje'] = self::mensaje($plantilla, $emp, $fila);
            $filas[] = $fila;
        }
        usort($filas, function ($a, $b) {
            return $b['DiasAtraso'] <=> $a['DiasAtraso'] ?: $b['Vencido'] <=> $a['Vencido'];
        });
        foreach ($buckets as &$b) {
            $b['Vencido'] = round($b['Vencido'], 2);
        }
        unset($b);

        return [
            'data' => $filas,
            'resumen' => [
                'Morosos' => count($filas),
                'Vencido' => round($totalVencido, 2),
                'Saldo' => round($totalSaldo, 2),
                'Rangos' => array_values($buckets),
            ],
            'hoy' => $hoy,
            'truncado' => count($cand) >= self::MAX_CANDIDATOS,
        ];
    }
}
