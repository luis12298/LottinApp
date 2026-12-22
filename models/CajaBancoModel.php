<?php
require_once __DIR__ . '/../config/conexion.php';

class CajaBancoModel
{
    private const TIPOS   = ['CAJA', 'BANCO'];
    private const MONEDAS = ['HNL', 'USD'];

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

    private static function limpiar($v, int $max): string
    {
        return self::cortar(trim((string) preg_replace('/\s+/u', ' ', (string) $v)), $max);
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'CajaBanco', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[CajaBancoModel] bitácora: ' . $e->getMessage());
        }
    }

    private static function sql(string $where): string
    {
        return "SELECT c.IdCajaBanco, c.Tipo, c.Nombre, c.Banco, c.NumeroCuenta, c.Moneda, c.SaldoInicial, c.Activa,
                    COALESCE(SUM(CASE WHEN m.Estado = 'VIGENTE' AND m.TipoMovimiento = 'INGRESO' THEN m.Monto END), 0) AS Ingresos,
                    COALESCE(SUM(CASE WHEN m.Estado = 'VIGENTE' AND m.TipoMovimiento = 'GASTO' THEN m.Monto END), 0) AS Gastos,
                    COUNT(m.IdMovimiento) AS Movimientos,
                    (SELECT COUNT(*) FROM Recibo r WHERE r.IdEmpresa = c.IdEmpresa AND r.IdCajaBanco = c.IdCajaBanco) AS Recibos
                  FROM CajaBanco c
                  LEFT JOIN MovimientoContable m ON m.IdEmpresa = c.IdEmpresa AND m.IdCajaBanco = c.IdCajaBanco
                 WHERE c.IdEmpresa = :e $where
                 GROUP BY c.IdCajaBanco, c.Tipo, c.Nombre, c.Banco, c.NumeroCuenta, c.Moneda, c.SaldoInicial, c.Activa, c.IdEmpresa
                 ORDER BY c.Activa DESC, c.Tipo, c.Nombre";
    }

    private static function dar(array $f): array
    {
        $ini = (float) $f['SaldoInicial'];
        $ing = (float) $f['Ingresos'];
        $gas = (float) $f['Gastos'];
        return [
            'IdCajaBanco'  => (int) $f['IdCajaBanco'],
            'Tipo'         => $f['Tipo'],
            'Nombre'       => $f['Nombre'],
            'Banco'        => $f['Banco'],
            'NumeroCuenta' => $f['NumeroCuenta'],
            'Moneda'       => $f['Moneda'],
            'SaldoInicial' => $ini,
            'Ingresos'     => $ing,
            'Gastos'       => $gas,
            'Saldo'        => round($ini + $ing - $gas, 2),
            'Movimientos'  => (int) $f['Movimientos'],
            'Recibos'      => (int) $f['Recibos'],
            'Activa'       => (int) $f['Activa'],
        ];
    }

    public static function listar(int $idEmpresa, string $tipo, string $estado, string $q): array
    {
        $w = '';
        $p = [':e' => $idEmpresa];
        if (in_array($tipo, self::TIPOS, true)) {
            $w .= ' AND c.Tipo = :t';
            $p[':t'] = $tipo;
        }
        if ($estado === 'ACTIVA') {
            $w .= ' AND c.Activa = 1';
        } elseif ($estado === 'INACTIVA') {
            $w .= ' AND c.Activa = 0';
        }
        if ($q !== '') {
            $w .= ' AND (c.Nombre LIKE :q OR c.Banco LIKE :q OR c.NumeroCuenta LIKE :q)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $st = self::pdo()->prepare(self::sql($w));
        $st->execute($p);
        $data = array_map([self::class, 'dar'], $st->fetchAll());
        $res = ['Cajas' => 0, 'Bancos' => 0, 'Inactivas' => 0, 'Total' => []];
        foreach ($data as $d) {
            if ($d['Tipo'] === 'CAJA') {
                $res['Cajas']++;
            } else {
                $res['Bancos']++;
            }
            if (!$d['Activa']) {
                $res['Inactivas']++;
            } else {
                $res['Total'][$d['Moneda']] = round(($res['Total'][$d['Moneda']] ?? 0) + $d['Saldo'], 2);
            }
        }
        return ['data' => $data, 'resumen' => $res];
    }

    public static function obtener(int $id, int $idEmpresa): ?array
    {
        $st = self::pdo()->prepare(self::sql(' AND c.IdCajaBanco = :id'));
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $f = $st->fetch();
        return $f ? self::dar($f) : null;
    }

    public static function movimientos(int $id, int $idEmpresa): array
    {
        if (!self::obtener($id, $idEmpresa)) {
            throw self::error('Caja o banco no encontrado.', 404);
        }
        $st = self::pdo()->prepare(
            "SELECT m.IdMovimiento, m.Fecha, m.TipoMovimiento, m.Concepto, m.Monto, m.MetodoPago, m.Referencia, m.Estado,
                    cc.Codigo AS CuentaCodigo, cc.Nombre AS CuentaNombre
               FROM MovimientoContable m
               JOIN CuentaContable cc ON cc.IdEmpresa = m.IdEmpresa AND cc.IdCuenta = m.IdCuenta
              WHERE m.IdEmpresa = :e AND m.IdCajaBanco = :c
              ORDER BY m.Fecha DESC, m.IdMovimiento DESC LIMIT 100"
        );
        $st->execute([':e' => $idEmpresa, ':c' => $id]);
        return array_map(function ($f) {
            $f['IdMovimiento'] = (int) $f['IdMovimiento'];
            $f['Monto'] = (float) $f['Monto'];
            return $f;
        }, $st->fetchAll());
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $id, array $d): int
    {
        $tipo = strtoupper((string) ($d['tipo'] ?? ''));
        if (!in_array($tipo, self::TIPOS, true)) {
            throw self::error('Elija si es caja o banco.');
        }
        $nombre = self::limpiar($d['nombre'] ?? '', 100);
        if ($nombre === '') {
            throw self::error('El nombre es obligatorio.');
        }
        $banco = self::limpiar($d['banco'] ?? '', 80);
        $num   = self::limpiar($d['numero'] ?? '', 40);
        if ($tipo === 'BANCO' && $banco === '') {
            throw self::error('Indique el nombre del banco.');
        }
        if ($tipo === 'CAJA') {
            $banco = '';
            $num = '';
        }
        $moneda = strtoupper(trim((string) ($d['moneda'] ?? ''))) ?: 'HNL';
        if (!in_array($moneda, self::MONEDAS, true)) {
            throw self::error('La moneda no es válida.');
        }
        $saldoTxt = str_replace(',', '', trim((string) ($d['saldo'] ?? '0')));
        if ($saldoTxt === '') {
            $saldoTxt = '0';
        }
        if (!is_numeric($saldoTxt) || abs((float) $saldoTxt) > 9999999999999.99) {
            throw self::error('El saldo inicial no es válido.');
        }
        $saldo = round((float) $saldoTxt, 2);

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT IdCajaBanco FROM CajaBanco WHERE IdEmpresa = :e FOR UPDATE')->execute([':e' => $idEmpresa]);
            $st = $pdo->prepare('SELECT IdCajaBanco FROM CajaBanco WHERE IdEmpresa = :e AND Nombre = :n AND IdCajaBanco <> :id');
            $st->execute([':e' => $idEmpresa, ':n' => $nombre, ':id' => $id]);
            if ($st->fetch()) {
                throw self::error('Ya existe una caja o banco con ese nombre.');
            }
            if ($id > 0) {
                $act = self::obtener($id, $idEmpresa);
                if (!$act) {
                    throw self::error('Caja o banco no encontrado.', 404);
                }
                $uso = $act['Movimientos'] > 0 || $act['Recibos'] > 0;
                if ($uso && ($tipo !== $act['Tipo'] || $moneda !== $act['Moneda'])) {
                    throw self::error('Ya tiene movimientos: no se puede cambiar el tipo ni la moneda.');
                }
                if ($uso && abs($saldo - $act['SaldoInicial']) > 0.001) {
                    throw self::error('Ya tiene movimientos: no se puede cambiar el saldo inicial.');
                }
                $pdo->prepare(
                    'UPDATE CajaBanco SET Tipo = :t, Nombre = :n, Banco = :b, NumeroCuenta = :c, Moneda = :m, SaldoInicial = :s
                      WHERE IdCajaBanco = :id AND IdEmpresa = :e'
                )->execute([':t' => $tipo, ':n' => $nombre, ':b' => $banco ?: null, ':c' => $num ?: null, ':m' => $moneda, ':s' => $saldo, ':id' => $id, ':e' => $idEmpresa]);
                $accion = 'CAJA_EDITAR';
            } else {
                $pdo->prepare(
                    'INSERT INTO CajaBanco (IdEmpresa, Tipo, Nombre, Banco, NumeroCuenta, Moneda, SaldoInicial)
                     VALUES (:e, :t, :n, :b, :c, :m, :s)'
                )->execute([':e' => $idEmpresa, ':t' => $tipo, ':n' => $nombre, ':b' => $banco ?: null, ':c' => $num ?: null, ':m' => $moneda, ':s' => $saldo]);
                $id = (int) $pdo->lastInsertId();
                $accion = 'CAJA_CREAR';
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, $accion, $id, "$tipo $nombre");
        return $id;
    }

    public static function cambiarEstado(int $idEmpresa, int $idUsuario, int $id, bool $activa): void
    {
        $c = self::obtener($id, $idEmpresa);
        if (!$c) {
            throw self::error('Caja o banco no encontrado.', 404);
        }
        if ((bool) $c['Activa'] === $activa) {
            throw self::error('Ya está ' . ($activa ? 'activa' : 'inactiva') . '.');
        }
        $pdo = self::pdo();
        $pdo->prepare('UPDATE CajaBanco SET Activa = :a WHERE IdCajaBanco = :id AND IdEmpresa = :e')
            ->execute([':a' => $activa ? 1 : 0, ':id' => $id, ':e' => $idEmpresa]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, $activa ? 'CAJA_ACTIVAR' : 'CAJA_INACTIVAR', $id, $c['Nombre']);
    }

    public static function eliminar(int $idEmpresa, int $idUsuario, int $id): void
    {
        $c = self::obtener($id, $idEmpresa);
        if (!$c) {
            throw self::error('Caja o banco no encontrado.', 404);
        }
        if ($c['Movimientos'] > 0 || $c['Recibos'] > 0) {
            throw self::error('Tiene movimientos o recibos registrados; inactívela en lugar de eliminarla.');
        }
        $pdo = self::pdo();
        $pdo->prepare('DELETE FROM CajaBanco WHERE IdCajaBanco = :id AND IdEmpresa = :e')->execute([':id' => $id, ':e' => $idEmpresa]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CAJA_ELIMINAR', $id, $c['Nombre']);
    }
}
