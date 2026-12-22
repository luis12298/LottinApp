<?php
require_once __DIR__ . '/PagoModel.php';

class PagoMultipleModel
{
    private const MAX_LOTES = 10;

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function error(string $msg, int $code = 0): InvalidArgumentException
    {
        return new InvalidArgumentException($msg, $code);
    }

    private static function cortar(string $s, int $max): string
    {
        return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : substr($s, 0, $max);
    }

    public static function clientes(int $idEmpresa, string $q, bool $todos): array
    {
        $pdo = self::pdo();
        $w = "cl.IdEmpresa = :e AND cl.deleted_at IS NULL AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO'";
        $p = [':e' => $idEmpresa];
        $q = trim($q);
        if ($q !== '') {
            $esc = '%' . addcslashes($q, '%_\\') . '%';
            $qi = '%' . addcslashes(str_replace(['-', ' '], '', $q), '%_\\') . '%';
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :qi
                     OR REPLACE(REPLACE(cl.Telefono, "-", ""), " ", "") LIKE :qi OR c.NoContrato LIKE :q)';
            $p[':q'] = $esc;
            $p[':qi'] = $qi;
        }
        $st = $pdo->prepare(
            'SELECT cl.IdCliente, TRIM(CONCAT(cl.Nombres, " ", cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono, COUNT(c.IdContrato) AS Lotes
               FROM Cliente cl JOIN Contrato c ON c.IdEmpresa = cl.IdEmpresa AND c.IdCliente = cl.IdCliente
              WHERE ' . $w . ' GROUP BY cl.IdCliente, cl.Nombres, cl.Apellidos, cl.Identificacion, cl.Telefono'
                . ($todos ? '' : ' HAVING COUNT(c.IdContrato) >= 2') . ' ORDER BY Lotes DESC, Cliente LIMIT 31'
        );
        $st->execute($p);
        $f = $st->fetchAll();
        $trunc = count($f) > 30;
        $f = array_slice($f, 0, 30);
        foreach ($f as &$r) {
            $r['IdCliente'] = (int) $r['IdCliente'];
            $r['Lotes'] = (int) $r['Lotes'];
        }
        unset($r);
        return ['data' => $f, 'truncado' => $trunc];
    }

    public static function cliente(int $idEmpresa, int $idCliente): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            'SELECT IdCliente, TRIM(CONCAT(Nombres, " ", Apellidos)) AS Cliente, Identificacion, Telefono FROM Cliente
              WHERE IdEmpresa = :e AND IdCliente = :c AND deleted_at IS NULL'
        );
        $st->execute([':e' => $idEmpresa, ':c' => $idCliente]);
        $cl = $st->fetch();
        if (!$cl) {
            throw self::error('Cliente no encontrado.', 404);
        }
        $cl['IdCliente'] = (int) $cl['IdCliente'];
        $st = $pdo->prepare("SELECT IdContrato FROM Contrato WHERE IdEmpresa = :e AND IdCliente = :c AND Estado = 'ACTIVO' AND deleted_at IS NULL ORDER BY IdContrato");
        $st->execute([':e' => $idEmpresa, ':c' => $idCliente]);
        $lotes = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $idc) {
            $f = PagoModel::ficha((int) $idc, $idEmpresa);
            $c = $f['contrato'];
            $pl = $f['plan'];
            $delMes = 0.0;
            $atras = 0;
            $dias = 0;
            foreach ($pl['lineas'] as $l) {
                if (!$l['Futura']) {
                    $delMes += $l['Pendiente'];
                }
                if ($l['DiasAtraso'] > 0) {
                    $atras++;
                    $dias = max($dias, $l['DiasAtraso']);
                }
            }
            $lotes[] = [
                'IdContrato' => (int) $c['IdContrato'],
                'NoContrato' => $c['NoContrato'],
                'Inmueble' => ($c['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($c['Bloque'] !== null && $c['Bloque'] !== '' ? $c['Bloque'] . '-' : '') . $c['Inmueble'],
                'Proyecto' => $c['Proyecto'],
                'Etapa' => $c['Etapa'],
                'PrecioTotal' => (float) $c['PrecioTotal'],
                'Saldo' => (float) $pl['deuda'],
                'Vencido' => (float) $pl['vencido'],
                'DelMes' => round($delMes, 2),
                'CuotasAtrasadas' => $atras,
                'DiasAtraso' => $dias,
                'Proxima' => $pl['proxima'],
            ];
        }
        return ['cliente' => $cl, 'lotes' => $lotes, 'hoy' => date('Y-m-d')];
    }

    private static function validarItems(PDO $pdo, int $idEmpresa, int $idCliente, array $items): array
    {
        if (!$items) {
            throw self::error('Seleccione al menos un lote con monto.');
        }
        if (count($items) > self::MAX_LOTES) {
            throw self::error('Máximo ' . self::MAX_LOTES . ' lotes por pago.');
        }
        $vistos = [];
        $out = [];
        foreach ($items as $it) {
            $id = (int) ($it['id'] ?? 0);
            $monto = trim((string) ($it['monto'] ?? ''));
            if ($id <= 0 || isset($vistos[$id])) {
                throw self::error('La lista de lotes no es válida.');
            }
            $vistos[$id] = true;
            $out[] = ['id' => $id, 'monto' => $monto];
        }
        $ph = implode(',', array_fill(0, count($out), '?'));
        $st = $pdo->prepare("SELECT COUNT(*) FROM Contrato WHERE IdEmpresa = ? AND IdCliente = ? AND IdContrato IN ($ph)");
        $st->execute(array_merge([$idEmpresa, $idCliente], array_column($out, 'id')));
        if ((int) $st->fetchColumn() !== count($out)) {
            throw self::error('Alguno de los lotes no pertenece a este cliente.', 403);
        }
        return $out;
    }

    public static function simular(int $idEmpresa, int $idCliente, string $fecha, array $items): array
    {
        $pdo = self::pdo();
        $items = self::validarItems($pdo, $idEmpresa, $idCliente, $items);
        $res = [];
        $total = 0.0;
        $ok = true;
        foreach ($items as $it) {
            try {
                $d = PagoModel::simular($idEmpresa, $it['id'], $it['monto'], $fecha, 0);
                $total += (float) $d['monto'];
                $res[] = ['IdContrato' => $it['id'], 'ok' => true, 'lineas' => $d['lineas'], 'abonos' => $d['abonos'], 'monto' => (float) $d['monto'], 'saldoDespues' => round($d['deuda'] - $d['monto'], 2)];
            } catch (InvalidArgumentException $e) {
                $ok = false;
                $res[] = ['IdContrato' => $it['id'], 'ok' => false, 'error' => $e->getMessage()];
            }
        }
        return ['items' => $res, 'total' => round($total, 2), 'ok' => $ok];
    }

    public static function cobrar(int $idEmpresa, int $idUsuario, int $idCliente, array $d, array $items): array
    {
        $pdo = self::pdo();
        $items = self::validarItems($pdo, $idEmpresa, $idCliente, $items);
        $n = count($items);
        $obsBase = self::cortar(trim((string) preg_replace('/\s+/u', ' ', (string) ($d['observacion'] ?? ''))), 200);
        $orig = (string) ($d['voucher'] ?? '');
        $temporales = [];
        $recibos = [];
        $total = 0.0;
        $pdo->beginTransaction();
        try {
            foreach ($items as $i => $it) {
                $dd = $d;
                $dd['monto'] = $it['monto'];
                $dd['continua'] = 0;
                $dd['observacion'] = trim($obsBase . ' · Pago múltiple ' . ($i + 1) . ' de ' . $n, ' ·');
                if ($orig !== '') {
                    $t = tempnam(sys_get_temp_dir(), 'pm');
                    if ($t === false || !@copy($orig, $t)) {
                        throw new RuntimeException('No se pudo preparar el voucher.');
                    }
                    $temporales[] = $t;
                    $dd['voucher'] = $t;
                }
                $r = PagoModel::aplicar($pdo, $idEmpresa, $idUsuario, $it['id'], $dd);
                $r['IdContrato'] = $it['id'];
                $total += (float) $r['Monto'];
                $recibos[] = $r;
            }
            $pdo->commit();
            PagoModel::confirmarArchivos();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            PagoModel::descartarArchivos();
            foreach ($temporales as $t) {
                @unlink($t);
            }
            throw $e;
        }
        foreach ($temporales as $t) {
            @unlink($t);
        }
        return ['recibos' => $recibos, 'total' => round($total, 2)];
    }
}
