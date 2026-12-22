<?php
require_once __DIR__ . '/../config/conexion.php';

class CobrosMesModel
{
    private const POR_PAGINA = 50;
    private const ESTADOS = ['PAGADA', 'PARCIAL', 'VENCIDA', 'PENDIENTE'];

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    public static function filtros(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $idEmpresa]);
        return ['proyectos' => $st->fetchAll()];
    }

    private const DESDE = "FROM Cuota q
        JOIN Contrato c ON c.IdEmpresa = q.IdEmpresa AND c.IdContrato = q.IdContrato
        JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
        JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
        JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
        JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto";

    private static function estadoSql(string $hoy): string
    {
        return "CASE
        WHEN (q.CapitalProgramado + q.InteresProgramado) - (q.CapitalPagado + q.InteresPagado) <= 0.005 THEN 'PAGADA'
        WHEN q.FechaVencimiento < '" . $hoy . "' THEN 'VENCIDA'
        WHEN (q.CapitalPagado + q.InteresPagado) > 0 THEN 'PARCIAL'
        ELSE 'PENDIENTE' END";
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');
        $ES = self::estadoSql($hoy);
        $mes = (string) ($f['mes'] ?? '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            $mes = date('Y-m');
        }
        $ini = $mes . '-01';
        $fin = date('Y-m-t', strtotime($ini));

        $w = "q.IdEmpresa = :e AND q.Estado <> 'ANULADA' AND q.FechaVencimiento BETWEEN :ini AND :fin
              AND c.deleted_at IS NULL AND c.Estado IN ('ACTIVO','PAGADO') AND cl.deleted_at IS NULL";
        $p = [':e' => $idEmpresa, ':ini' => $ini, ':fin' => $fin];
        if ((int) ($f['proyecto'] ?? 0) > 0) {
            $w .= ' AND pr.IdProyecto = :pr';
            $p[':pr'] = (int) $f['proyecto'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '' && $q[0] === '#') {
            $w .= ' AND (i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx OR CONCAT(i.Bloque, " ", i.Codigo) = :qx)';
            $p[':qx'] = trim(substr($q, 1));
        } elseif ($q !== '') {
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :qi OR c.NoContrato LIKE :q
                     OR i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
            $p[':qi'] = '%' . addcslashes(str_replace(['-', ' '], '', $q), '%_\\') . '%';
            $p[':qx'] = $q;
        }

        $st = $pdo->prepare("SELECT SUM(q.CapitalProgramado + q.InteresProgramado) meta, SUM(LEAST(q.CapitalPagado + q.InteresPagado, q.CapitalProgramado + q.InteresProgramado)) cobrado,
                COUNT(*) n, SUM(" . $ES . " = 'PAGADA') pagadas, SUM(" . $ES . " = 'VENCIDA') vencidas,
                SUM(CASE WHEN " . $ES . " = 'VENCIDA' THEN (q.CapitalProgramado + q.InteresProgramado) - (q.CapitalPagado + q.InteresPagado) ELSE 0 END) monto_vencido
              " . self::DESDE . " WHERE $w");
        $st->execute($p);
        $t = $st->fetch();

        $st = $pdo->prepare("SELECT COALESCE(SUM(r.Monto), 0) FROM Recibo r WHERE r.IdEmpresa = :e AND r.Estado = 'EMITIDO' AND r.FechaPago BETWEEN :ini AND :fin");
        $st->execute([':e' => $idEmpresa, ':ini' => $ini, ':fin' => $fin]);
        $recaudado = (float) $st->fetchColumn();

        $est = (string) ($f['estado'] ?? '');
        $wf = $w;
        $pf = $p;
        if (in_array($est, self::ESTADOS, true)) {
            $wf .= ' AND ' . $ES . ' = :est';
            $pf[':est'] = $est;
        }

        $st = $pdo->prepare("SELECT COUNT(*) " . self::DESDE . " WHERE $wf");
        $st->execute($pf);
        $registros = (int) $st->fetchColumn();
        $paginas = max(1, (int) ceil($registros / self::POR_PAGINA));
        $pagina = min($paginas, max(1, (int) ($f['pagina'] ?? 1)));

        $st = $pdo->prepare(
            "SELECT q.IdCuota, q.NoCuota, q.TipoCuota, q.FechaVencimiento, q.CapitalProgramado + q.InteresProgramado AS Programado,
                    q.CapitalPagado + q.InteresPagado AS Pagado, " . $ES . " AS EstadoCobro,
                    c.IdContrato, c.NoContrato, c.NumCuotas, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono,
                    i.TipoInmueble, i.Bloque, i.Codigo, pr.Nombre AS Proyecto
               " . self::DESDE . " WHERE $wf ORDER BY q.FechaVencimiento, cl.Apellidos, cl.Nombres, q.NoCuota LIMIT " . self::POR_PAGINA . " OFFSET " . (($pagina - 1) * self::POR_PAGINA)
        );
        $st->execute($pf);
        $data = array_map(function ($r) {
            $prog = round((float) $r['Programado'], 2);
            $pag = min($prog, round((float) $r['Pagado'], 2));
            return [
                'IdContrato' => (int) $r['IdContrato'],
                'NoContrato' => $r['NoContrato'],
                'Cliente' => $r['Cliente'],
                'Identificacion' => $r['Identificacion'],
                'Telefono' => $r['Telefono'],
                'Inmueble' => ($r['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($r['Bloque'] !== null && $r['Bloque'] !== '' ? $r['Bloque'] . '-' : '') . $r['Codigo'],
                'Proyecto' => $r['Proyecto'],
                'Cuota' => $r['TipoCuota'] === 'PRIMA' ? 'Prima' : ((int) $r['NoCuota'] . ' de ' . (int) $r['NumCuotas']),
                'Vence' => $r['FechaVencimiento'],
                'Programado' => $prog,
                'Pagado' => $pag,
                'Pendiente' => round(max(0, $prog - $pag), 2),
                'Estado' => $r['EstadoCobro'],
            ];
        }, $st->fetchAll());

        $meta = round((float) $t['meta'], 2);
        $cobrado = round((float) $t['cobrado'], 2);
        return [
            'data' => $data,
            'resumen' => [
                'Meta' => $meta,
                'Cobrado' => $cobrado,
                'Pendiente' => round(max(0, $meta - $cobrado), 2),
                'Porcentaje' => $meta > 0 ? round($cobrado * 100 / $meta, 1) : 0,
                'Cuotas' => (int) $t['n'],
                'Pagadas' => (int) $t['pagadas'],
                'Vencidas' => (int) $t['vencidas'],
                'MontoVencido' => round((float) $t['monto_vencido'], 2),
                'RecaudadoMes' => round($recaudado, 2),
            ],
            'mes' => $mes,
            'desde' => $ini,
            'hasta' => $fin,
            'hoy' => $hoy,
            'pagina' => $pagina,
            'paginas' => $paginas,
            'registros' => $registros,
        ];
    }
}
