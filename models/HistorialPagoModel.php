<?php
require_once __DIR__ . '/../config/conexion.php';

class HistorialPagoModel
{
    private const POR_PAGINA = 50;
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
        $st = $pdo->prepare('SELECT IdCajaBanco, Tipo, Nombre FROM CajaBanco WHERE IdEmpresa = :e ORDER BY Tipo, Nombre');
        $st->execute([':e' => $idEmpresa]);
        $cajas = $st->fetchAll();
        $st = $pdo->prepare('SELECT DISTINCT u.IdUsuario, u.Nombre FROM Recibo r JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuario WHERE r.IdEmpresa = :e ORDER BY u.Nombre');
        $st->execute([':e' => $idEmpresa]);
        return ['cajas' => $cajas, 'usuarios' => $st->fetchAll(), 'metodos' => self::METODOS];
    }

    private static function where(int $idEmpresa, array $f, array &$p): string
    {
        $hoy = date('Y-m-d');
        $desde = isset($f['desde']) && self::fechaValida((string) $f['desde']) ? $f['desde'] : date('Y-m-01');
        $hasta = isset($f['hasta']) && self::fechaValida((string) $f['hasta']) ? $f['hasta'] : $hoy;
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        $w = 'r.IdEmpresa = :e AND r.FechaPago BETWEEN :d AND :h';
        $p = [':e' => $idEmpresa, ':d' => $desde, ':h' => $hasta];
        $estado = (string) ($f['estado'] ?? '');
        if (in_array($estado, ['EMITIDO', 'ANULADO'], true)) {
            $w .= ' AND r.Estado = :s';
            $p[':s'] = $estado;
        }
        $metodo = (string) ($f['metodo'] ?? '');
        if (in_array($metodo, self::METODOS, true)) {
            $w .= ' AND r.MetodoPago = :m';
            $p[':m'] = $metodo;
        }
        if ((int) ($f['caja'] ?? 0) > 0) {
            $w .= ' AND r.IdCajaBanco = :cb';
            $p[':cb'] = (int) $f['caja'];
        }
        if ((int) ($f['usuario'] ?? 0) > 0) {
            $w .= ' AND r.IdUsuario = :us';
            $p[':us'] = (int) $f['usuario'];
        }
        if (($f['voucher'] ?? '') === 'SIN') {
            $w .= " AND r.MetodoPago IN ('TRANSFERENCIA','DEPOSITO') AND (r.ComprobanteRuta IS NULL OR r.ComprobanteRuta = '') AND r.Estado = 'EMITIDO'";
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '' && $q[0] === '#') {
            $lote = trim(substr($q, 1));
            $w .= ' AND (i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx OR CONCAT(i.Bloque, " ", i.Codigo) = :qx)';
            $p[':qx'] = $lote;
        } elseif ($q !== '') {
            $esc = addcslashes($q, '%_\\');
            $qi = addcslashes(str_replace(['-', ' '], '', $q), '%_\\');
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :qi
                     OR c.NoContrato LIKE :q OR r.Referencia LIKE :q
                     OR CONCAT(r.Serie, "-", LPAD(r.NoRecibo, 6, "0")) LIKE :q
                     OR i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx)';
            $p[':q'] = '%' . $esc . '%';
            $p[':qi'] = '%' . $qi . '%';
            $p[':qx'] = $q;
        }
        return $w;
    }

    private const DESDE = "FROM Recibo r
        JOIN Contrato c ON c.IdEmpresa = r.IdEmpresa AND c.IdContrato = r.IdContrato
        JOIN Cliente cl ON cl.IdEmpresa = r.IdEmpresa AND cl.IdCliente = r.IdCliente
        JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
        LEFT JOIN CajaBanco cb ON cb.IdEmpresa = r.IdEmpresa AND cb.IdCajaBanco = r.IdCajaBanco
        LEFT JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuario
        LEFT JOIN Usuario ua ON ua.IdEmpresa = r.IdEmpresa AND ua.IdUsuario = r.IdUsuarioAnula";

    public static function listar(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $p = [];
        $w = self::where($idEmpresa, $f, $p);
        $pagina = max(1, (int) ($f['pagina'] ?? 1));

        $st = $pdo->prepare("SELECT COUNT(*) n,
                COALESCE(SUM(r.Estado = 'EMITIDO'), 0) emitidos, COALESCE(SUM(r.Estado = 'ANULADO'), 0) anulados,
                COALESCE(SUM(CASE WHEN r.Estado = 'EMITIDO' THEN r.Monto END), 0) total,
                COALESCE(SUM(CASE WHEN r.Estado = 'ANULADO' THEN r.Monto END), 0) total_anulado
              " . self::DESDE . " WHERE $w");
        $st->execute($p);
        $t = $st->fetch();

        $st = $pdo->prepare("SELECT r.MetodoPago, COUNT(*) n, SUM(r.Monto) total " . self::DESDE . " WHERE $w AND r.Estado = 'EMITIDO' GROUP BY r.MetodoPago ORDER BY total DESC");
        $st->execute($p);
        $porMetodo = array_map(function ($m) {
            return ['Metodo' => $m['MetodoPago'], 'N' => (int) $m['n'], 'Total' => round((float) $m['total'], 2)];
        }, $st->fetchAll());

        $total = (int) $t['n'];
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min($pagina, $paginas);
        $off = ($pagina - 1) * self::POR_PAGINA;

        $st = $pdo->prepare(
            "SELECT r.IdRecibo, r.Serie, r.NoRecibo, r.FechaPago, r.FechaEmision, r.Monto, r.MetodoPago, r.Referencia, r.Estado,
                    r.MotivoAnulacion, r.FechaAnulacion, (r.ComprobanteRuta IS NOT NULL AND r.ComprobanteRuta <> '') AS TieneVoucher,
                    r.IdContrato, r.IdCliente, c.NoContrato, i.TipoInmueble, i.Bloque, i.Codigo,
                    TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion,
                    cb.Nombre AS Caja, u.Nombre AS Cobrador, ua.Nombre AS Anulador
               " . self::DESDE . " WHERE $w ORDER BY r.FechaPago DESC, r.IdRecibo DESC LIMIT " . self::POR_PAGINA . " OFFSET " . $off
        );
        $st->execute($p);
        $data = array_map(function ($r) {
            $r['IdRecibo'] = (int) $r['IdRecibo'];
            $r['IdContrato'] = (int) $r['IdContrato'];
            $r['IdCliente'] = (int) $r['IdCliente'];
            $r['Monto'] = (float) $r['Monto'];
            $r['TieneVoucher'] = (int) $r['TieneVoucher'];
            $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']);
            $r['Inmueble'] = ($r['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($r['Bloque'] !== null && $r['Bloque'] !== '' ? $r['Bloque'] . '-' : '') . $r['Codigo'];
            unset($r['TipoInmueble'], $r['Bloque'], $r['Codigo'], $r['Serie'], $r['NoRecibo']);
            return $r;
        }, $st->fetchAll());

        return [
            'data' => $data,
            'resumen' => [
                'Total' => round((float) $t['total'], 2),
                'Emitidos' => (int) $t['emitidos'],
                'Anulados' => (int) $t['anulados'],
                'TotalAnulado' => round((float) $t['total_anulado'], 2),
                'PorMetodo' => $porMetodo,
            ],
            'pagina' => $pagina,
            'paginas' => $paginas,
            'registros' => $total,
            'desde' => $p[':d'],
            'hasta' => $p[':h'],
        ];
    }
}
