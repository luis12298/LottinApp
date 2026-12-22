<?php
require_once __DIR__ . '/../config/conexion.php';

class PlanCuentasModel
{
    private const SISTEMA     = ['1.01', '1.02', '1.03', '1.04', '1.05'];
    private const MAX_NIVEL   = 6;
    private const NATURALEZAS = ['INGRESO', 'GASTO'];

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
                 VALUES (:e, :u, :a, 'CuentaContable', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[PlanCuentasModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function sistema(): array
    {
        return self::SISTEMA;
    }

    public static function maxNivel(): int
    {
        return self::MAX_NIVEL;
    }

    private static function filas(PDO $pdo, int $idEmpresa): array
    {
        $st = $pdo->prepare(
            'SELECT c.IdCuenta, c.IdCuentaPadre, c.Codigo, c.Nombre, c.Naturaleza, c.Nivel, c.AceptaMovimientos, c.Activa,
                    (SELECT COUNT(*) FROM CuentaContable h WHERE h.IdEmpresa = c.IdEmpresa AND h.IdCuentaPadre = c.IdCuenta) AS Hijos,
                    (SELECT COUNT(*) FROM MovimientoContable m WHERE m.IdEmpresa = c.IdEmpresa AND m.IdCuenta = c.IdCuenta) AS Movimientos
               FROM CuentaContable c WHERE c.IdEmpresa = :e ORDER BY c.Codigo LIMIT 3000'
        );
        $st->execute([':e' => $idEmpresa]);
        $r = [];
        foreach ($st->fetchAll() as $f) {
            $id = (int) $f['IdCuenta'];
            $r[$id] = [
                'IdCuenta'          => $id,
                'IdCuentaPadre'     => $f['IdCuentaPadre'] === null ? null : (int) $f['IdCuentaPadre'],
                'Codigo'            => $f['Codigo'],
                'Nombre'            => $f['Nombre'],
                'Naturaleza'        => $f['Naturaleza'],
                'Nivel'             => (int) $f['Nivel'],
                'AceptaMovimientos' => (int) $f['AceptaMovimientos'],
                'Activa'            => (int) $f['Activa'],
                'Hijos'             => (int) $f['Hijos'],
                'Movimientos'       => (int) $f['Movimientos'],
                'Sistema'           => in_array($f['Codigo'], self::SISTEMA, true),
            ];
        }
        return $r;
    }

    private static function bloquear(PDO $pdo, int $idEmpresa): array
    {
        $pdo->prepare('SELECT IdCuenta FROM CuentaContable WHERE IdEmpresa = :e FOR UPDATE')->execute([':e' => $idEmpresa]);
        return self::filas($pdo, $idEmpresa);
    }

    private static function ordenar(array $filas): array
    {
        $hijos = [];
        foreach ($filas as $f) {
            $p = $f['IdCuentaPadre'];
            $k = ($p !== null && isset($filas[$p])) ? $p : 0;
            $hijos[$k][] = $f;
        }
        foreach ($hijos as $k => $l) {
            usort($l, function ($a, $b) {
                return strnatcmp($a['Codigo'], $b['Codigo']);
            });
            $hijos[$k] = $l;
        }
        $out = [];
        $rec = function (int $k) use (&$rec, &$hijos, &$out) {
            if (empty($hijos[$k])) {
                return;
            }
            foreach ($hijos[$k] as $f) {
                $out[] = $f;
                $rec($f['IdCuenta']);
            }
        };
        $rec(0);
        return $out;
    }

    private static function descendientes(array $filas, int $id): array
    {
        $r = [];
        $pend = [$id];
        while ($pend) {
            $x = array_pop($pend);
            foreach ($filas as $f) {
                if ($f['IdCuentaPadre'] === $x && !isset($r[$f['IdCuenta']])) {
                    $r[$f['IdCuenta']] = true;
                    $pend[] = $f['IdCuenta'];
                }
            }
        }
        return $r;
    }

    public static function listar(int $idEmpresa): array
    {
        $pdo = self::pdo();
        $filas = self::filas($pdo, $idEmpresa);
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM MovimientoContable m JOIN CuentaContable c ON c.IdEmpresa = m.IdEmpresa AND c.IdCuenta = m.IdCuenta
              WHERE m.IdEmpresa = :e AND m.Estado = 'VIGENTE' AND (c.Codigo = '2.99' OR c.Codigo LIKE '2.99.%')"
        );
        $st->execute([':e' => $idEmpresa]);
        $res = ['Ingresos' => 0, 'Gastos' => 0, 'Inactivas' => 0, 'PorReclasificar' => (int) $st->fetchColumn()];
        foreach ($filas as $f) {
            if ($f['Naturaleza'] === 'INGRESO') {
                $res['Ingresos']++;
            } else {
                $res['Gastos']++;
            }
            if (!$f['Activa']) {
                $res['Inactivas']++;
            }
        }
        return ['data' => self::ordenar($filas), 'resumen' => $res];
    }

    public static function obtener(int $id, int $idEmpresa): ?array
    {
        $f = self::filas(self::pdo(), $idEmpresa);
        return $f[$id] ?? null;
    }

    public static function siguienteCodigo(int $idEmpresa, int $idPadre): string
    {
        $f = self::filas(self::pdo(), $idEmpresa);
        $codigos = [];
        foreach ($f as $x) {
            $codigos[strtolower($x['Codigo'])] = true;
        }
        if ($idPadre > 0) {
            if (!isset($f[$idPadre])) {
                throw self::error('La cuenta padre no existe.', 404);
            }
            $base = $f[$idPadre]['Codigo'];
            $max = 0;
            foreach ($f as $x) {
                if ($x['IdCuentaPadre'] === $idPadre && strpos($x['Codigo'], $base . '.') === 0) {
                    $seg = substr($x['Codigo'], strlen($base) + 1);
                    if (ctype_digit($seg)) {
                        $max = max($max, (int) $seg);
                    }
                }
            }
            $n = $max + 1;
            do {
                $c = $base . '.' . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
                $n++;
            } while (isset($codigos[strtolower($c)]));
            return $c;
        }
        $max = 0;
        foreach ($f as $x) {
            if ($x['IdCuentaPadre'] === null && ctype_digit($x['Codigo'])) {
                $max = max($max, (int) $x['Codigo']);
            }
        }
        $n = $max + 1;
        while (isset($codigos[(string) $n])) {
            $n++;
        }
        return (string) $n;
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $id, array $d): int
    {
        $cod = trim((string) ($d['codigo'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9.\-]{0,29}$/', $cod)) {
            throw self::error('El código solo puede llevar letras, números, puntos y guiones (máximo 30).');
        }
        $nombre = self::limpiar($d['nombre'] ?? '', 120);
        if ($nombre === '') {
            throw self::error('El nombre es obligatorio.');
        }
        $padreId = (int) ($d['padre'] ?? 0);
        $acepta  = !empty($d['acepta']) ? 1 : 0;
        $nat     = strtoupper(trim((string) ($d['naturaleza'] ?? '')));

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $f = self::bloquear($pdo, $idEmpresa);
            foreach ($f as $x) {
                if (strcasecmp($x['Codigo'], $cod) === 0 && $x['IdCuenta'] !== $id) {
                    throw self::error('Ya existe la cuenta ' . $x['Codigo'] . ' · ' . $x['Nombre'] . '.');
                }
            }
            $padre = null;
            if ($padreId > 0) {
                if (!isset($f[$padreId])) {
                    throw self::error('La cuenta padre no existe.');
                }
                $padre = $f[$padreId];
                if (!$padre['Activa']) {
                    throw self::error('La cuenta padre está inactiva.');
                }
                if ($padre['AceptaMovimientos']) {
                    throw self::error('La cuenta padre recibe movimientos; elija una cuenta de agrupación.');
                }
            }

            if ($id > 0) {
                if (!isset($f[$id])) {
                    throw self::error('Cuenta no encontrada.', 404);
                }
                $act  = $f[$id];
                $desc = self::descendientes($f, $id);
                if ($padreId === $id || isset($desc[$padreId])) {
                    throw self::error('La cuenta padre no puede ser la misma cuenta ni una de sus subcuentas.');
                }
                $nat = $padre ? $padre['Naturaleza'] : ($nat === '' ? $act['Naturaleza'] : $nat);
                if (!in_array($nat, self::NATURALEZAS, true)) {
                    throw self::error('La naturaleza no es válida.');
                }
                if ($act['Sistema']) {
                    if ($cod !== $act['Codigo'] || $padreId !== (int) $act['IdCuentaPadre'] || $acepta !== 1 || $nat !== $act['Naturaleza']) {
                        throw self::error('Es una cuenta del sistema (la usan los recibos): solo puede cambiar su nombre.');
                    }
                }
                if ($nat !== $act['Naturaleza'] && ($act['Hijos'] > 0 || $act['Movimientos'] > 0)) {
                    throw self::error('No se puede cambiar entre ingreso y gasto una cuenta con subcuentas o movimientos.');
                }
                if ($acepta === 0 && $act['Movimientos'] > 0) {
                    throw self::error('La cuenta tiene movimientos, debe seguir recibiéndolos.');
                }
                if ($acepta === 1 && $act['Hijos'] > 0) {
                    throw self::error('La cuenta tiene subcuentas, debe ser de agrupación.');
                }
                $nivel = $padre ? $padre['Nivel'] + 1 : 1;
                $delta = $nivel - $act['Nivel'];
                $prof = $act['Nivel'];
                foreach (array_keys($desc) as $di) {
                    $prof = max($prof, $f[$di]['Nivel']);
                }
                if ($prof + $delta > self::MAX_NIVEL) {
                    throw self::error('El plan permite hasta ' . self::MAX_NIVEL . ' niveles.');
                }
                $pdo->prepare(
                    'UPDATE CuentaContable SET IdCuentaPadre = :p, Codigo = :c, Nombre = :n, Naturaleza = :na, Nivel = :ni, AceptaMovimientos = :a
                      WHERE IdCuenta = :id AND IdEmpresa = :e'
                )->execute([':p' => $padreId > 0 ? $padreId : null, ':c' => $cod, ':n' => $nombre, ':na' => $nat, ':ni' => $nivel, ':a' => $acepta, ':id' => $id, ':e' => $idEmpresa]);
                if ($delta !== 0 && $desc) {
                    $ids = array_keys($desc);
                    $ph = implode(',', array_fill(0, count($ids), '?'));
                    $pdo->prepare("UPDATE CuentaContable SET Nivel = Nivel + ($delta) WHERE IdEmpresa = ? AND IdCuenta IN ($ph)")
                        ->execute(array_merge([$idEmpresa], $ids));
                }
                $accion = 'CUENTA_EDITAR';
                $detalle = $cod . ' ' . $nombre . ($padreId !== (int) $act['IdCuentaPadre'] ? ' (movida)' : '');
            } else {
                $nat = $padre ? $padre['Naturaleza'] : $nat;
                if (!in_array($nat, self::NATURALEZAS, true)) {
                    throw self::error('Elija si la cuenta es de ingreso o de gasto.');
                }
                $nivel = $padre ? $padre['Nivel'] + 1 : 1;
                if ($nivel > self::MAX_NIVEL) {
                    throw self::error('El plan permite hasta ' . self::MAX_NIVEL . ' niveles.');
                }
                $pdo->prepare(
                    'INSERT INTO CuentaContable (IdEmpresa, IdCuentaPadre, Codigo, Nombre, Naturaleza, Nivel, AceptaMovimientos)
                     VALUES (:e, :p, :c, :n, :na, :ni, :a)'
                )->execute([':e' => $idEmpresa, ':p' => $padreId > 0 ? $padreId : null, ':c' => $cod, ':n' => $nombre, ':na' => $nat, ':ni' => $nivel, ':a' => $acepta]);
                $id = (int) $pdo->lastInsertId();
                $accion = 'CUENTA_CREAR';
                $detalle = $cod . ' ' . $nombre;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, $accion, $id, $detalle);
        return $id;
    }

    public static function cambiarEstado(int $idEmpresa, int $idUsuario, int $id, bool $activa): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $f = self::bloquear($pdo, $idEmpresa);
            if (!isset($f[$id])) {
                throw self::error('Cuenta no encontrada.', 404);
            }
            $c = $f[$id];
            if ((bool) $c['Activa'] === $activa) {
                throw self::error('La cuenta ya está ' . ($activa ? 'activa' : 'inactiva') . '.');
            }
            if (!$activa) {
                if ($c['Sistema']) {
                    throw self::error('Es una cuenta del sistema (la usan los recibos) y no se puede inactivar.');
                }
                foreach ($f as $x) {
                    if ($x['IdCuentaPadre'] === $id && $x['Activa']) {
                        throw self::error('Tiene subcuentas activas; inactívelas primero.');
                    }
                }
            } elseif ($c['IdCuentaPadre'] !== null && isset($f[$c['IdCuentaPadre']]) && !$f[$c['IdCuentaPadre']]['Activa']) {
                throw self::error('La cuenta padre está inactiva; actívela primero.');
            }
            $pdo->prepare('UPDATE CuentaContable SET Activa = :a WHERE IdCuenta = :id AND IdEmpresa = :e')
                ->execute([':a' => $activa ? 1 : 0, ':id' => $id, ':e' => $idEmpresa]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, $activa ? 'CUENTA_ACTIVAR' : 'CUENTA_INACTIVAR', $id, $c['Codigo'] . ' ' . $c['Nombre']);
    }

    public static function eliminar(int $idEmpresa, int $idUsuario, int $id): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $f = self::bloquear($pdo, $idEmpresa);
            if (!isset($f[$id])) {
                throw self::error('Cuenta no encontrada.', 404);
            }
            $c = $f[$id];
            if ($c['Sistema']) {
                throw self::error('Es una cuenta del sistema (la usan los recibos) y no se puede eliminar.');
            }
            if ($c['Hijos'] > 0) {
                throw self::error('Tiene subcuentas; no se puede eliminar.');
            }
            if ($c['Movimientos'] > 0) {
                throw self::error('Tiene movimientos registrados; inactívela en lugar de eliminarla.');
            }
            $pdo->prepare('DELETE FROM CuentaContable WHERE IdCuenta = :id AND IdEmpresa = :e')->execute([':id' => $id, ':e' => $idEmpresa]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CUENTA_ELIMINAR', $id, $c['Codigo'] . ' ' . $c['Nombre']);
    }

    public static function reclasificar(int $idEmpresa, int $idUsuario, int $idOrigen, int $idDestino, string $motivo): int
    {
        $motivo = self::limpiar($motivo, 200);
        if (preg_match_all('/./us', $motivo) < 5) {
            throw self::error('Escriba el motivo de la reclasificación (mínimo 5 caracteres).');
        }
        if ($idOrigen === $idDestino) {
            throw self::error('La cuenta de destino debe ser distinta a la de origen.');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $f = self::bloquear($pdo, $idEmpresa);
            if (!isset($f[$idOrigen]) || !isset($f[$idDestino])) {
                throw self::error('Cuenta no encontrada.', 404);
            }
            $o = $f[$idOrigen];
            $t = $f[$idDestino];
            if ($o['Sistema']) {
                throw self::error('Los movimientos de las cuentas del sistema nacen de recibos y no se reclasifican.');
            }
            if ($o['Naturaleza'] !== $t['Naturaleza']) {
                throw self::error('Solo se puede reclasificar entre cuentas de la misma naturaleza (ingreso o gasto).');
            }
            if (!$t['Activa'] || !$t['AceptaMovimientos']) {
                throw self::error('La cuenta de destino debe estar activa y recibir movimientos.');
            }
            $st = $pdo->prepare('SELECT COUNT(*) FROM MovimientoContable WHERE IdEmpresa = :e AND IdCuenta = :c AND IdRecibo IS NULL');
            $st->execute([':e' => $idEmpresa, ':c' => $idOrigen]);
            $n = (int) $st->fetchColumn();
            if ($n === 0) {
                throw self::error('La cuenta de origen no tiene movimientos para reclasificar.');
            }
            $pdo->prepare('UPDATE MovimientoContable SET IdCuenta = :d WHERE IdEmpresa = :e AND IdCuenta = :o AND IdRecibo IS NULL')
                ->execute([':d' => $idDestino, ':e' => $idEmpresa, ':o' => $idOrigen]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CUENTA_RECLASIFICAR', $idOrigen, "$n movimientos de {$o['Codigo']} a {$t['Codigo']}: $motivo");
        return $n;
    }
}
