<?php
require_once __DIR__ . '/../config/conexion.php';

class ConciliacionModel
{
    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function error(string $m): InvalidArgumentException
    {
        return new InvalidArgumentException($m);
    }

    private static function cortar(string $s, int $max): string
    {
        return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : substr($s, 0, $max);
    }

    private static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    private static function bitacora(PDO $pdo, int $e, int $u, string $accion, int $id, string $detalle): void
    {
        try {
            $pdo->prepare('INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, :u, :a, :t, :r, :d, :ip)')->execute([
                ':e' => $e,
                ':u' => $u,
                ':a' => $accion,
                ':t' => 'ConciliacionBanco',
                ':r' => $id,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $ex) {
            error_log('[ConciliacionModel] bitácora: ' . $ex->getMessage());
        }
    }

    public static function bancos(int $e): array
    {
        $st = self::pdo()->prepare("SELECT IdCajaBanco, Nombre, Banco, NumeroCuenta, Moneda FROM CajaBanco WHERE IdEmpresa = :e AND Tipo = 'BANCO' AND Activa = 1 ORDER BY Nombre");
        $st->execute([':e' => $e]);
        return array_map(function ($r) {
            $r['IdCajaBanco'] = (int) $r['IdCajaBanco'];
            return $r;
        }, $st->fetchAll());
    }

    private static function banco(PDO $pdo, int $e, int $idCaja, bool $bloquear = false): array
    {
        $st = $pdo->prepare("SELECT IdCajaBanco, Nombre, Moneda, SaldoInicial FROM CajaBanco WHERE IdEmpresa = :e AND IdCajaBanco = :c AND Tipo = 'BANCO' AND Activa = 1" . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $e, ':c' => $idCaja]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Cuenta de banco no encontrada.');
        }
        return $c;
    }

    public static function pendientes(int $e, int $idCaja, string $corte): array
    {
        if (!self::fechaValida($corte)) {
            throw self::error('Fecha de corte no válida.');
        }
        $pdo = self::pdo();
        $c = self::banco($pdo, $e, $idCaja);

        $st = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN m.TipoMovimiento = 'INGRESO' THEN m.Monto ELSE -m.Monto END), 0)
               FROM ConciliacionMov cm
               JOIN ConciliacionBanco cb ON cb.IdConciliacion = cm.IdConciliacion AND cb.Estado = 'VIGENTE'
               JOIN MovimientoContable m ON m.IdMovimiento = cm.IdMovimiento AND m.Estado = 'VIGENTE'
              WHERE cb.IdEmpresa = :e AND cb.IdCajaBanco = :c"
        );
        $st->execute([':e' => $e, ':c' => $idCaja]);
        $previo = round((float) $c['SaldoInicial'] + (float) $st->fetchColumn(), 2);

        $st = $pdo->prepare(
            "SELECT m.IdMovimiento, m.Fecha, m.TipoMovimiento, m.Concepto, m.Proveedor, m.MetodoPago, m.Referencia, m.Monto
               FROM MovimientoContable m
              WHERE m.IdEmpresa = :e AND m.IdCajaBanco = :c AND m.Estado = 'VIGENTE' AND m.Fecha <= :f
                AND NOT EXISTS (SELECT 1 FROM ConciliacionMov cm JOIN ConciliacionBanco cb ON cb.IdConciliacion = cm.IdConciliacion AND cb.Estado = 'VIGENTE' WHERE cm.IdMovimiento = m.IdMovimiento)
              ORDER BY m.Fecha, m.IdMovimiento"
        );
        $st->execute([':e' => $e, ':c' => $idCaja, ':f' => $corte]);
        $items = array_map(function ($r) {
            $r['IdMovimiento'] = (int) $r['IdMovimiento'];
            $r['Monto'] = (float) $r['Monto'];
            return $r;
        }, $st->fetchAll());

        $st = $pdo->prepare("SELECT MAX(FechaCorte) FROM ConciliacionBanco WHERE IdEmpresa = :e AND IdCajaBanco = :c AND Estado = 'VIGENTE'");
        $st->execute([':e' => $e, ':c' => $idCaja]);

        return ['banco' => ['IdCajaBanco' => (int) $c['IdCajaBanco'], 'Nombre' => $c['Nombre'], 'Moneda' => $c['Moneda']], 'conciliadoPrevio' => $previo, 'ultimoCorte' => $st->fetchColumn() ?: null, 'items' => $items];
    }

    public static function listar(int $e, int $idCaja): array
    {
        $w = 'cb.IdEmpresa = :e';
        $p = [':e' => $e];
        if ($idCaja > 0) {
            $w .= ' AND cb.IdCajaBanco = :c';
            $p[':c'] = $idCaja;
        }
        $st = self::pdo()->prepare(
            "SELECT cb.IdConciliacion, cb.IdCajaBanco, c.Nombre AS Banco, c.Moneda, cb.FechaCorte, cb.SaldoBanco, cb.SaldoLibros, cb.IngTransito, cb.GasTransito, cb.Observacion,
                    cb.Estado, cb.MotivoAnulacion, u.Nombre AS Usuario, cb.created_at,
                    (SELECT COUNT(*) FROM ConciliacionMov cm WHERE cm.IdConciliacion = cb.IdConciliacion) AS Movs
               FROM ConciliacionBanco cb
               JOIN CajaBanco c ON c.IdEmpresa = cb.IdEmpresa AND c.IdCajaBanco = cb.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = cb.IdEmpresa AND u.IdUsuario = cb.IdUsuario
              WHERE $w ORDER BY cb.FechaCorte DESC, cb.IdConciliacion DESC LIMIT 200"
        );
        $st->execute($p);
        return array_map(function ($r) {
            $r['IdConciliacion'] = (int) $r['IdConciliacion'];
            $r['Movs'] = (int) $r['Movs'];
            foreach (['SaldoBanco', 'SaldoLibros', 'IngTransito', 'GasTransito'] as $k) {
                $r[$k] = (float) $r[$k];
            }
            return $r;
        }, $st->fetchAll());
    }

    public static function guardar(int $e, int $u, int $idCaja, string $corte, $saldoBanco, array $ids, string $obs): int
    {
        if (!self::fechaValida($corte) || $corte > date('Y-m-d')) {
            throw self::error('La fecha de corte no es válida ni puede ser futura.');
        }
        $t = str_replace(',', '', trim((string) $saldoBanco));
        if ($t === '' || !is_numeric($t) || abs((float) $t) > 9999999999999.99) {
            throw self::error('Indique el saldo según el estado de cuenta del banco.');
        }
        $saldoBanco = round((float) $t, 2);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) {
            return $v > 0;
        })));
        $obs = self::cortar(trim((string) preg_replace('/\s+/u', ' ', $obs)), 255);

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            self::banco($pdo, $e, $idCaja, true);
            $d = self::pendientes($e, $idCaja, $corte);
            $mapa = [];
            foreach ($d['items'] as $it) {
                $mapa[$it['IdMovimiento']] = $it;
            }
            $marcados = 0.0;
            foreach ($ids as $id) {
                if (!isset($mapa[$id])) {
                    throw self::error('Hay movimientos marcados que ya no están disponibles. Recargue e intente de nuevo.');
                }
                $marcados += $mapa[$id]['TipoMovimiento'] === 'INGRESO' ? $mapa[$id]['Monto'] : -$mapa[$id]['Monto'];
            }
            $libros = round($d['conciliadoPrevio'] + $marcados, 2);
            if (abs($libros - $saldoBanco) > 0.004) {
                throw self::error('No cuadra: el saldo conciliado en libros es ' . number_format($libros, 2) . ' y el banco indica ' . number_format($saldoBanco, 2) . '. Revise los movimientos marcados.');
            }
            $ing = 0.0;
            $gas = 0.0;
            foreach ($mapa as $id => $it) {
                if (!in_array($id, $ids, true)) {
                    if ($it['TipoMovimiento'] === 'INGRESO') {
                        $ing += $it['Monto'];
                    } else {
                        $gas += $it['Monto'];
                    }
                }
            }
            $pdo->prepare(
                'INSERT INTO ConciliacionBanco (IdEmpresa, IdCajaBanco, FechaCorte, SaldoBanco, SaldoLibros, IngTransito, GasTransito, Observacion, IdUsuario)
                 VALUES (:e, :c, :f, :b, :l, :i, :g, :o, :u)'
            )->execute([':e' => $e, ':c' => $idCaja, ':f' => $corte, ':b' => $saldoBanco, ':l' => $libros, ':i' => round($ing, 2), ':g' => round($gas, 2), ':o' => $obs ?: null, ':u' => $u]);
            $idC = (int) $pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO ConciliacionMov (IdMovimiento, IdConciliacion) VALUES (:m, :c)');
            foreach ($ids as $id) {
                $ins->execute([':m' => $id, ':c' => $idC]);
            }
            self::bitacora($pdo, $e, $u, 'CONCILIAR', $idC, $d['banco']['Nombre'] . ' corte ' . $corte . ' banco ' . $saldoBanco . ' movimientos ' . count($ids));
            $pdo->commit();
            return $idC;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($ex instanceof PDOException && (int) ($ex->errorInfo[1] ?? 0) === 1062) {
                throw self::error('Ya existe una conciliación vigente para esa cuenta y fecha de corte.');
            }
            throw $ex;
        }
    }

    public static function anular(int $e, int $u, int $id, string $motivo): void
    {
        $motivo = self::cortar(trim((string) preg_replace('/\s+/u', ' ', $motivo)), 255);
        if (self::largo($motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT IdCajaBanco, FechaCorte FROM ConciliacionBanco WHERE IdConciliacion = :id AND IdEmpresa = :e AND Estado = 'VIGENTE' FOR UPDATE");
            $st->execute([':id' => $id, ':e' => $e]);
            $c = $st->fetch();
            if (!$c) {
                throw self::error('La conciliación no existe o ya está anulada.');
            }
            $st = $pdo->prepare("SELECT COUNT(*) FROM ConciliacionBanco WHERE IdEmpresa = :e AND IdCajaBanco = :c AND Estado = 'VIGENTE' AND IdConciliacion > :id");
            $st->execute([':e' => $e, ':c' => $c['IdCajaBanco'], ':id' => $id]);
            if ((int) $st->fetchColumn() > 0) {
                throw self::error('Solo se puede anular la última conciliación de la cuenta. Anule primero las posteriores.');
            }
            $pdo->prepare('DELETE FROM ConciliacionMov WHERE IdConciliacion = :id')->execute([':id' => $id]);
            $pdo->prepare("UPDATE ConciliacionBanco SET Estado = 'ANULADO', MotivoAnulacion = :m, IdUsuarioAnula = :u, anulado_at = NOW() WHERE IdConciliacion = :id")->execute([':m' => $motivo, ':u' => $u, ':id' => $id]);
            self::bitacora($pdo, $e, $u, 'CONCILIAR_ANULAR', $id, $motivo);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    public static function obtener(int $e, int $id): ?array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT cb.*, c.Nombre AS Banco, c.Banco AS Entidad, c.NumeroCuenta, c.Moneda, em.Nombre AS Empresa, u.Nombre AS Usuario, ua.Nombre AS UsuarioAnula
               FROM ConciliacionBanco cb
               JOIN CajaBanco c ON c.IdEmpresa = cb.IdEmpresa AND c.IdCajaBanco = cb.IdCajaBanco
               JOIN Empresa em ON em.IdEmpresa = cb.IdEmpresa
               LEFT JOIN Usuario u ON u.IdEmpresa = cb.IdEmpresa AND u.IdUsuario = cb.IdUsuario
               LEFT JOIN Usuario ua ON ua.IdEmpresa = cb.IdEmpresa AND ua.IdUsuario = cb.IdUsuarioAnula
              WHERE cb.IdConciliacion = :id AND cb.IdEmpresa = :e"
        );
        $st->execute([':id' => $id, ':e' => $e]);
        $r = $st->fetch();
        if (!$r) {
            return null;
        }
        $st = $pdo->prepare(
            "SELECT m.Fecha, m.TipoMovimiento, m.Concepto, m.MetodoPago, m.Referencia, m.Monto
               FROM ConciliacionMov cm JOIN MovimientoContable m ON m.IdMovimiento = cm.IdMovimiento
              WHERE cm.IdConciliacion = :id ORDER BY m.Fecha, m.IdMovimiento"
        );
        $st->execute([':id' => $id]);
        $r['Movs'] = $st->fetchAll();
        return $r;
    }
}
