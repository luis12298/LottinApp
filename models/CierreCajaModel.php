<?php
require_once __DIR__ . '/../config/conexion.php';

class CierreCajaModel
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
                ':e' => $e, ':u' => $u, ':a' => $accion, ':t' => 'CierreCaja', ':r' => $id,
                ':d' => self::cortar($detalle, 500), ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $ex) {
            error_log('[CierreCajaModel] bitácora: ' . $ex->getMessage());
        }
    }

    public static function cajas(int $e): array
    {
        $st = self::pdo()->prepare("SELECT IdCajaBanco, Tipo, Nombre, Moneda FROM CajaBanco WHERE IdEmpresa = :e AND Activa = 1 ORDER BY Tipo, Nombre");
        $st->execute([':e' => $e]);
        return array_map(function ($r) {
            $r['IdCajaBanco'] = (int) $r['IdCajaBanco'];
            return $r;
        }, $st->fetchAll());
    }

    public static function resumen(int $e, int $idCaja, string $fecha): array
    {
        if (!self::fechaValida($fecha)) {
            throw self::error('Fecha no válida.');
        }
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT IdCajaBanco, Tipo, Nombre, Moneda, SaldoInicial FROM CajaBanco WHERE IdEmpresa = :e AND IdCajaBanco = :c AND Activa = 1');
        $st->execute([':e' => $e, ':c' => $idCaja]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Caja o banco no encontrado.');
        }
        $st = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN Fecha < :f1 AND TipoMovimiento = 'INGRESO' THEN Monto END), 0) AS IngAnt,
                COALESCE(SUM(CASE WHEN Fecha < :f2 AND TipoMovimiento = 'GASTO' THEN Monto END), 0) AS GasAnt,
                COALESCE(SUM(CASE WHEN Fecha = :f3 AND TipoMovimiento = 'INGRESO' THEN Monto END), 0) AS Ing,
                COALESCE(SUM(CASE WHEN Fecha = :f4 AND TipoMovimiento = 'GASTO' THEN Monto END), 0) AS Gas,
                COALESCE(SUM(CASE WHEN Fecha = :f5 THEN 1 END), 0) AS Movs
               FROM MovimientoContable
              WHERE IdEmpresa = :e AND IdCajaBanco = :c AND Estado = 'VIGENTE' AND Fecha <= :f6"
        );
        $st->execute([':f1' => $fecha, ':f2' => $fecha, ':f3' => $fecha, ':f4' => $fecha, ':f5' => $fecha, ':f6' => $fecha, ':e' => $e, ':c' => $idCaja]);
        $m = $st->fetch();
        $apertura = round((float) $c['SaldoInicial'] + (float) $m['IngAnt'] - (float) $m['GasAnt'], 2);
        $ing = round((float) $m['Ing'], 2);
        $gas = round((float) $m['Gas'], 2);

        $st = $pdo->prepare(
            "SELECT MetodoPago, TipoMovimiento, SUM(Monto) AS Total FROM MovimientoContable
              WHERE IdEmpresa = :e AND IdCajaBanco = :c AND Estado = 'VIGENTE' AND Fecha = :f GROUP BY MetodoPago, TipoMovimiento ORDER BY MetodoPago"
        );
        $st->execute([':e' => $e, ':c' => $idCaja, ':f' => $fecha]);
        $metodos = [];
        foreach ($st->fetchAll() as $r) {
            $k = $r['MetodoPago'];
            if (!isset($metodos[$k])) {
                $metodos[$k] = ['Metodo' => $k, 'Ingresos' => 0.0, 'Gastos' => 0.0];
            }
            $metodos[$k][$r['TipoMovimiento'] === 'INGRESO' ? 'Ingresos' : 'Gastos'] = round((float) $r['Total'], 2);
        }

        $st = $pdo->prepare("SELECT IdCierre FROM CierreCaja WHERE IdEmpresa = :e AND IdCajaBanco = :c AND Fecha = :f AND Estado = 'VIGENTE'");
        $st->execute([':e' => $e, ':c' => $idCaja, ':f' => $fecha]);
        $ya = $st->fetchColumn();

        return [
            'caja' => ['IdCajaBanco' => (int) $c['IdCajaBanco'], 'Tipo' => $c['Tipo'], 'Nombre' => $c['Nombre'], 'Moneda' => $c['Moneda']],
            'fecha' => $fecha,
            'apertura' => $apertura,
            'ingresos' => $ing,
            'gastos' => $gas,
            'esperado' => round($apertura + $ing - $gas, 2),
            'movimientos' => (int) $m['Movs'],
            'metodos' => array_values($metodos),
            'yaCerrado' => $ya ? (int) $ya : 0,
        ];
    }

    public static function listar(int $e, int $idCaja, string $desde, string $hasta): array
    {
        $w = 'cc.IdEmpresa = :e';
        $p = [':e' => $e];
        if ($idCaja > 0) {
            $w .= ' AND cc.IdCajaBanco = :c';
            $p[':c'] = $idCaja;
        }
        if ($desde !== '' && self::fechaValida($desde)) {
            $w .= ' AND cc.Fecha >= :d';
            $p[':d'] = $desde;
        }
        if ($hasta !== '' && self::fechaValida($hasta)) {
            $w .= ' AND cc.Fecha <= :h';
            $p[':h'] = $hasta;
        }
        $st = self::pdo()->prepare(
            "SELECT cc.IdCierre, cc.IdCajaBanco, cb.Nombre AS Caja, cb.Moneda, cc.Fecha, cc.SaldoApertura, cc.Ingresos, cc.Gastos, cc.SaldoEsperado, cc.SaldoContado, cc.Diferencia,
                    cc.Observacion, cc.Estado, cc.MotivoAnulacion, u.Nombre AS Usuario,
                    (SELECT COALESCE(SUM(CASE WHEN m.TipoMovimiento = 'INGRESO' THEN m.Monto ELSE -m.Monto END), 0) FROM MovimientoContable m
                      WHERE m.IdEmpresa = cc.IdEmpresa AND m.IdCajaBanco = cc.IdCajaBanco AND m.Estado = 'VIGENTE' AND m.Fecha <= cc.Fecha) + cb.SaldoInicial AS EsperadoActual
               FROM CierreCaja cc
               JOIN CajaBanco cb ON cb.IdEmpresa = cc.IdEmpresa AND cb.IdCajaBanco = cc.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = cc.IdEmpresa AND u.IdUsuario = cc.IdUsuario
              WHERE $w ORDER BY cc.Fecha DESC, cc.IdCierre DESC LIMIT 300"
        );
        $st->execute($p);
        $filas = [];
        $difTot = 0.0;
        $cierres = 0;
        foreach ($st->fetchAll() as $r) {
            $esp = (float) $r['SaldoEsperado'];
            $r['IdCierre'] = (int) $r['IdCierre'];
            foreach (['SaldoApertura', 'Ingresos', 'Gastos', 'SaldoEsperado', 'SaldoContado', 'Diferencia'] as $k) {
                $r[$k] = (float) $r[$k];
            }
            $r['Cambio'] = $r['Estado'] === 'VIGENTE' && abs(round((float) $r['EsperadoActual'], 2) - $esp) > 0.004;
            unset($r['EsperadoActual']);
            if ($r['Estado'] === 'VIGENTE') {
                $cierres++;
                $difTot += $r['Diferencia'];
            }
            $filas[] = $r;
        }
        return ['data' => $filas, 'kpi' => ['cierres' => $cierres, 'diferencia' => round($difTot, 2)]];
    }

    public static function guardar(int $e, int $u, int $idCaja, string $fecha, $contado, array $detalle, string $obs): int
    {
        $pdo = self::pdo();
        $hoy = date('Y-m-d');
        if (!self::fechaValida($fecha) || $fecha > $hoy) {
            throw self::error('La fecha del cierre no es válida ni puede ser futura.');
        }
        $t = str_replace(',', '', trim((string) $contado));
        if ($t === '' || !is_numeric($t) || (float) $t < 0 || (float) $t > 9999999999999.99) {
            throw self::error('Indique el total contado (puede ser 0).');
        }
        $contado = round((float) $t, 2);
        $obs = self::cortar(trim((string) preg_replace('/\s+/u', ' ', $obs)), 255);

        $limpio = [];
        foreach ($detalle as $den => $cant) {
            if (is_numeric($den) && is_numeric($cant) && (int) $cant > 0 && (int) $cant < 1000000) {
                $limpio[(string) (float) $den] = (int) $cant;
            }
        }
        $json = $limpio ? json_encode($limpio) : null;

        $pdo->beginTransaction();
        try {
            $r = self::resumen($e, $idCaja, $fecha);
            if ($r['yaCerrado']) {
                throw self::error('Esta caja ya tiene un cierre vigente en esa fecha. Anúlelo si debe rehacerlo.');
            }
            $dif = round($contado - $r['esperado'], 2);
            if (abs($dif) > 0.004 && self::largo($obs) < 5) {
                throw self::error('Hay diferencia de ' . number_format($dif, 2) . ': escriba una observación que la explique (mínimo 5 caracteres).');
            }
            $pdo->prepare(
                'INSERT INTO CierreCaja (IdEmpresa, IdCajaBanco, Fecha, SaldoApertura, Ingresos, Gastos, SaldoEsperado, SaldoContado, Diferencia, Detalle, Observacion, IdUsuario)
                 VALUES (:e, :c, :f, :a, :i, :g, :x, :n, :d, :j, :o, :u)'
            )->execute([
                ':e' => $e, ':c' => $idCaja, ':f' => $fecha, ':a' => $r['apertura'], ':i' => $r['ingresos'], ':g' => $r['gastos'], ':x' => $r['esperado'],
                ':n' => $contado, ':d' => $dif, ':j' => $json, ':o' => $obs ?: null, ':u' => $u,
            ]);
            $id = (int) $pdo->lastInsertId();
            self::bitacora($pdo, $e, $u, 'CIERRE_CAJA', $id, $r['caja']['Nombre'] . ' ' . $fecha . ' esperado ' . $r['esperado'] . ' contado ' . $contado . ' dif ' . $dif);
            $pdo->commit();
            return $id;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($ex instanceof PDOException && (int) ($ex->errorInfo[1] ?? 0) === 1062) {
                throw self::error('Esta caja ya tiene un cierre vigente en esa fecha.');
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
        $st = $pdo->prepare("UPDATE CierreCaja SET Estado = 'ANULADO', MotivoAnulacion = :m, IdUsuarioAnula = :u, anulado_at = NOW() WHERE IdCierre = :id AND IdEmpresa = :e AND Estado = 'VIGENTE'");
        $st->execute([':m' => $motivo, ':u' => $u, ':id' => $id, ':e' => $e]);
        if ($st->rowCount() === 0) {
            throw self::error('El cierre no existe o ya está anulado.');
        }
        self::bitacora($pdo, $e, $u, 'CIERRE_ANULAR', $id, $motivo);
    }

    public static function obtener(int $e, int $id): ?array
    {
        $st = self::pdo()->prepare(
            "SELECT cc.*, cb.Nombre AS Caja, cb.Tipo, cb.Moneda, u.Nombre AS Usuario, ua.Nombre AS UsuarioAnula, em.Nombre AS Empresa
               FROM CierreCaja cc
               JOIN CajaBanco cb ON cb.IdEmpresa = cc.IdEmpresa AND cb.IdCajaBanco = cc.IdCajaBanco
               JOIN Empresa em ON em.IdEmpresa = cc.IdEmpresa
               LEFT JOIN Usuario u ON u.IdEmpresa = cc.IdEmpresa AND u.IdUsuario = cc.IdUsuario
               LEFT JOIN Usuario ua ON ua.IdEmpresa = cc.IdEmpresa AND ua.IdUsuario = cc.IdUsuarioAnula
              WHERE cc.IdCierre = :id AND cc.IdEmpresa = :e"
        );
        $st->execute([':id' => $id, ':e' => $e]);
        $r = $st->fetch();
        if (!$r) {
            return null;
        }
        $r['DetalleArr'] = $r['Detalle'] ? (json_decode($r['Detalle'], true) ?: []) : [];
        return $r;
    }
}