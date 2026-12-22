<?php
require_once __DIR__ . '/../config/conexion.php';

class AcreedorModel
{
    private const METODOS = ['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia', 'CHEQUE' => 'Cheque', 'DEPOSITO' => 'Depósito', 'TARJETA' => 'Tarjeta', 'OTRO' => 'Otro'];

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

    private static function limpiar($v, int $max): string
    {
        return self::cortar(trim((string) preg_replace('/\s+/u', ' ', (string) $v)), $max);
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

    private static function monto($v): float
    {
        $t = str_replace(',', '', trim((string) $v));
        if ($t === '' || !is_numeric($t) || (float) $t <= 0 || (float) $t > 9999999999999.99) {
            throw self::error('El monto debe ser mayor que cero.');
        }
        return round((float) $t, 2);
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, string $tabla, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare('INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, :u, :a, :t, :r, :d, :ip)')->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':t' => $tabla,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[AcreedorModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function metodos(): array
    {
        $r = [];
        foreach (self::METODOS as $k => $v) {
            $r[] = ['Codigo' => $k, 'Nombre' => $v];
        }
        return $r;
    }

    private static function acreedor(PDO $pdo, int $idEmpresa, int $id): array
    {
        $st = $pdo->prepare('SELECT * FROM Acreedor WHERE IdEmpresa = :e AND IdAcreedor = :a');
        $st->execute([':e' => $idEmpresa, ':a' => $id]);
        $f = $st->fetch(PDO::FETCH_ASSOC);
        if (!$f) {
            throw self::error('El acreedor no existe.');
        }
        return $f;
    }

    private static function prestamo(PDO $pdo, int $idEmpresa, int $id, bool $bloquear = false): array
    {
        $st = $pdo->prepare('SELECT * FROM Prestamo WHERE IdEmpresa = :e AND IdPrestamo = :p' . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $idEmpresa, ':p' => $id]);
        $f = $st->fetch(PDO::FETCH_ASSOC);
        if (!$f) {
            throw self::error('El préstamo no existe.');
        }
        return $f;
    }

    private static function pagado(PDO $pdo, int $idEmpresa, int $idPrestamo): float
    {
        $st = $pdo->prepare("SELECT COALESCE(SUM(Monto), 0) FROM PrestamoPago WHERE IdEmpresa = :e AND IdPrestamo = :p AND Estado = 'VIGENTE'");
        $st->execute([':e' => $idEmpresa, ':p' => $idPrestamo]);
        return round((float) $st->fetchColumn(), 2);
    }

    public static function listar(int $idEmpresa, string $q, string $filtro): array
    {
        $pdo = self::pdo();
        $w = 'a.IdEmpresa = :e';
        $p = [':e' => $idEmpresa];
        if ($filtro === 'INACTIVOS') {
            $w .= ' AND a.Activo = 0';
        } elseif ($filtro !== 'TODOS') {
            $w .= ' AND a.Activo = 1';
        }
        if ($q !== '') {
            $w .= ' AND (a.Nombre LIKE :q OR a.Identificacion LIKE :q OR a.Contacto LIKE :q)';
            $p[':q'] = '%' . $q . '%';
        }
        $st = $pdo->prepare(
            "SELECT a.IdAcreedor, a.Nombre, a.Identificacion, a.Telefono, a.Contacto, a.Observacion, a.Activo,
                    COALESCE(SUM(CASE WHEN pr.Estado = 'VIGENTE' THEN pr.Monto END), 0) AS Prestado,
                    COALESCE(SUM(CASE WHEN pr.Estado = 'VIGENTE' THEN COALESCE(pg.Pagado, 0) END), 0) AS Pagado,
                    COALESCE(SUM(CASE WHEN pr.Estado = 'VIGENTE' AND pr.Monto - COALESCE(pg.Pagado, 0) > 0.004 THEN 1 END), 0) AS Abiertos,
                    MIN(CASE WHEN pr.Estado = 'VIGENTE' AND pr.Monto - COALESCE(pg.Pagado, 0) > 0.004 THEN pr.FechaVence END) AS ProximoVence
               FROM Acreedor a
               LEFT JOIN Prestamo pr ON pr.IdEmpresa = a.IdEmpresa AND pr.IdAcreedor = a.IdAcreedor
               LEFT JOIN (SELECT IdEmpresa, IdPrestamo, SUM(Monto) AS Pagado FROM PrestamoPago WHERE Estado = 'VIGENTE' GROUP BY IdEmpresa, IdPrestamo) pg
                      ON pg.IdEmpresa = pr.IdEmpresa AND pg.IdPrestamo = pr.IdPrestamo
              WHERE $w
              GROUP BY a.IdAcreedor, a.Nombre, a.Identificacion, a.Telefono, a.Contacto, a.Observacion, a.Activo
              ORDER BY a.Nombre"
        );
        $st->execute($p);
        $filas = [];
        $debe = 0.0;
        $conSaldo = 0;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $f['Prestado'] = round((float) $f['Prestado'], 2);
            $f['Pagado'] = round((float) $f['Pagado'], 2);
            $f['Saldo'] = round($f['Prestado'] - $f['Pagado'], 2);
            $f['Abiertos'] = (int) $f['Abiertos'];
            $f['Activo'] = (int) $f['Activo'];
            if ($filtro === 'SALDO' && $f['Saldo'] <= 0.004) {
                continue;
            }
            if ($f['Saldo'] > 0.004) {
                $debe += $f['Saldo'];
                $conSaldo++;
            }
            $filas[] = $f;
        }

        $mes = date('Y-m-01');
        $st = $pdo->prepare("SELECT COALESCE(SUM(pg.Monto), 0) FROM PrestamoPago pg JOIN Prestamo pr ON pr.IdEmpresa = pg.IdEmpresa AND pr.IdPrestamo = pg.IdPrestamo
                              WHERE pg.IdEmpresa = :e AND pg.Estado = 'VIGENTE' AND pr.Estado = 'VIGENTE' AND pg.Fecha >= :m");
        $st->execute([':e' => $idEmpresa, ':m' => $mes]);
        $pagadoMes = round((float) $st->fetchColumn(), 2);

        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM Prestamo pr
              WHERE pr.IdEmpresa = :e AND pr.Estado = 'VIGENTE' AND pr.FechaVence IS NOT NULL AND pr.FechaVence < CURDATE()
                AND pr.Monto - COALESCE((SELECT SUM(Monto) FROM PrestamoPago WHERE IdEmpresa = pr.IdEmpresa AND IdPrestamo = pr.IdPrestamo AND Estado = 'VIGENTE'), 0) > 0.004"
        );
        $st->execute([':e' => $idEmpresa]);

        return ['data' => $filas, 'kpi' => ['debe' => round($debe, 2), 'conSaldo' => $conSaldo, 'pagadoMes' => $pagadoMes, 'vencidos' => (int) $st->fetchColumn()]];
    }

    public static function ficha(int $idEmpresa, int $idAcreedor): array
    {
        $pdo = self::pdo();
        $a = self::acreedor($pdo, $idEmpresa, $idAcreedor);
        $st = $pdo->prepare(
            "SELECT pr.IdPrestamo, pr.Fecha, pr.Monto, pr.Descripcion, pr.FechaVence, pr.Estado, pr.MotivoAnulacion,
                    COALESCE(SUM(CASE WHEN pg.Estado = 'VIGENTE' THEN pg.Monto END), 0) AS Pagado,
                    COUNT(CASE WHEN pg.Estado = 'VIGENTE' THEN 1 END) AS NumPagos
               FROM Prestamo pr
               LEFT JOIN PrestamoPago pg ON pg.IdEmpresa = pr.IdEmpresa AND pg.IdPrestamo = pr.IdPrestamo
              WHERE pr.IdEmpresa = :e AND pr.IdAcreedor = :a
              GROUP BY pr.IdPrestamo, pr.Fecha, pr.Monto, pr.Descripcion, pr.FechaVence, pr.Estado, pr.MotivoAnulacion
              ORDER BY pr.Fecha DESC, pr.IdPrestamo DESC"
        );
        $st->execute([':e' => $idEmpresa, ':a' => $idAcreedor]);
        $prestamos = [];
        $prestado = 0.0;
        $pagado = 0.0;
        $hoy = date('Y-m-d');
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $f['Monto'] = round((float) $f['Monto'], 2);
            $f['Pagado'] = round((float) $f['Pagado'], 2);
            $f['Saldo'] = round($f['Monto'] - $f['Pagado'], 2);
            $f['NumPagos'] = (int) $f['NumPagos'];
            if ($f['Estado'] === 'ANULADO') {
                $f['Situacion'] = 'ANULADO';
            } elseif ($f['Saldo'] <= 0.004) {
                $f['Situacion'] = 'PAGADO';
            } elseif ($f['FechaVence'] !== null && $f['FechaVence'] < $hoy) {
                $f['Situacion'] = 'VENCIDO';
            } else {
                $f['Situacion'] = 'VIGENTE';
            }
            if ($f['Estado'] === 'VIGENTE') {
                $prestado += $f['Monto'];
                $pagado += $f['Pagado'];
            }
            $prestamos[] = $f;
        }
        $st = $pdo->prepare(
            "SELECT pg.IdPrestamoPago, pg.IdPrestamo, pg.Fecha, pg.Monto, pg.Metodo, pg.Referencia, pg.Observacion, pg.Estado, pg.MotivoAnulacion, pr.Descripcion AS Prestamo, u.Usuario
               FROM PrestamoPago pg
               JOIN Prestamo pr ON pr.IdEmpresa = pg.IdEmpresa AND pr.IdPrestamo = pg.IdPrestamo
               JOIN Usuario u ON u.IdEmpresa = pg.IdEmpresa AND u.IdUsuario = pg.IdUsuario
              WHERE pg.IdEmpresa = :e AND pr.IdAcreedor = :a
              ORDER BY pg.Fecha DESC, pg.IdPrestamoPago DESC"
        );
        $st->execute([':e' => $idEmpresa, ':a' => $idAcreedor]);
        $pagos = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pagos as &$g) {
            $g['Monto'] = round((float) $g['Monto'], 2);
        }
        unset($g);
        $a['Activo'] = (int) $a['Activo'];
        return ['acreedor' => $a, 'prestamos' => $prestamos, 'pagos' => $pagos, 'totales' => ['prestado' => round($prestado, 2), 'pagado' => round($pagado, 2), 'saldo' => round($prestado - $pagado, 2)]];
    }

    public static function guardarAcreedor(int $idEmpresa, int $idUsuario, int $id, array $d): int
    {
        $nombre = self::limpiar($d['nombre'] ?? '', 120);
        if (self::largo($nombre) < 3) {
            throw self::error('Escriba el nombre del acreedor (mínimo 3 caracteres).');
        }
        $campos = [
            ':i' => self::limpiar($d['identificacion'] ?? '', 30),
            ':t' => self::limpiar($d['telefono'] ?? '', 30),
            ':c' => self::limpiar($d['contacto'] ?? '', 100),
            ':o' => self::limpiar($d['observacion'] ?? '', 255),
        ];
        foreach ($campos as $k => $v) {
            $campos[$k] = $v !== '' ? $v : null;
        }
        $pdo = self::pdo();
        try {
            if ($id > 0) {
                self::acreedor($pdo, $idEmpresa, $id);
                $pdo->prepare('UPDATE Acreedor SET Nombre = :n, Identificacion = :i, Telefono = :t, Contacto = :c, Observacion = :o WHERE IdEmpresa = :e AND IdAcreedor = :a')
                    ->execute([':n' => $nombre, ':e' => $idEmpresa, ':a' => $id] + $campos);
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'ACREEDOR_EDITAR', 'Acreedor', $id, $nombre);
                return $id;
            }
            $pdo->prepare('INSERT INTO Acreedor (IdEmpresa, Nombre, Identificacion, Telefono, Contacto, Observacion) VALUES (:e, :n, :i, :t, :c, :o)')
                ->execute([':e' => $idEmpresa, ':n' => $nombre] + $campos);
            $nuevo = (int) $pdo->lastInsertId();
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'ACREEDOR_CREAR', 'Acreedor', $nuevo, $nombre);
            return $nuevo;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'uq_acreedor_ident') !== false) {
                throw self::error('Ya existe un acreedor con esa identificación o RTN.');
            }
            throw $e;
        }
    }

    public static function activarAcreedor(int $idEmpresa, int $idUsuario, int $id, bool $activo): void
    {
        $pdo = self::pdo();
        self::acreedor($pdo, $idEmpresa, $id);
        $pdo->prepare('UPDATE Acreedor SET Activo = :a WHERE IdEmpresa = :e AND IdAcreedor = :id')->execute([':a' => $activo ? 1 : 0, ':e' => $idEmpresa, ':id' => $id]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, $activo ? 'ACREEDOR_ACTIVAR' : 'ACREEDOR_DESACTIVAR', 'Acreedor', $id, '');
    }

    public static function crearPrestamo(int $idEmpresa, int $idUsuario, int $idAcreedor, array $d): int
    {
        $pdo = self::pdo();
        $a = self::acreedor($pdo, $idEmpresa, $idAcreedor);
        if ((int) $a['Activo'] !== 1) {
            throw self::error('El acreedor está inactivo. Actívelo para registrar un préstamo.');
        }
        $desc = self::limpiar($d['descripcion'] ?? '', 255);
        if (self::largo($desc) < 3) {
            throw self::error('Escriba una descripción del préstamo (mínimo 3 caracteres).');
        }
        $monto = self::monto($d['monto'] ?? '');
        $fecha = trim((string) ($d['fecha'] ?? ''));
        if (!self::fechaValida($fecha) || $fecha > date('Y-m-d')) {
            throw self::error('La fecha del préstamo no es válida.');
        }
        $vence = trim((string) ($d['vence'] ?? ''));
        if ($vence !== '') {
            if (!self::fechaValida($vence) || $vence < $fecha) {
                throw self::error('La fecha de vencimiento no es válida.');
            }
        }
        $pdo->prepare('INSERT INTO Prestamo (IdEmpresa, IdAcreedor, Fecha, Monto, Descripcion, FechaVence, IdUsuario) VALUES (:e, :a, :f, :m, :d, :v, :u)')
            ->execute([':e' => $idEmpresa, ':a' => $idAcreedor, ':f' => $fecha, ':m' => $monto, ':d' => $desc, ':v' => $vence !== '' ? $vence : null, ':u' => $idUsuario]);
        $id = (int) $pdo->lastInsertId();
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PRESTAMO_CREAR', 'Prestamo', $id, $a['Nombre'] . ': ' . number_format($monto, 2, '.', ',') . ' - ' . $desc);
        return $id;
    }

    public static function editarPrestamo(int $idEmpresa, int $idUsuario, int $id, array $d): void
    {
        $pdo = self::pdo();
        $p = self::prestamo($pdo, $idEmpresa, $id);
        if ($p['Estado'] !== 'VIGENTE') {
            throw self::error('El préstamo está anulado.');
        }
        $desc = self::limpiar($d['descripcion'] ?? '', 255);
        if (self::largo($desc) < 3) {
            throw self::error('Escriba una descripción del préstamo (mínimo 3 caracteres).');
        }
        $vence = trim((string) ($d['vence'] ?? ''));
        if ($vence !== '' && (!self::fechaValida($vence) || $vence < $p['Fecha'])) {
            throw self::error('La fecha de vencimiento no es válida.');
        }
        $monto = (float) $p['Monto'];
        $nuevoMonto = trim((string) ($d['monto'] ?? ''));
        if ($nuevoMonto !== '') {
            $m = self::monto($nuevoMonto);
            if (abs($m - $monto) > 0.004) {
                if (self::pagado($pdo, $idEmpresa, $id) > $m + 0.004) {
                    throw self::error('El monto no puede ser menor a lo que ya se ha pagado.');
                }
                $monto = $m;
            }
        }
        $pdo->prepare('UPDATE Prestamo SET Descripcion = :d, FechaVence = :v, Monto = :m WHERE IdEmpresa = :e AND IdPrestamo = :p')
            ->execute([':d' => $desc, ':v' => $vence !== '' ? $vence : null, ':m' => $monto, ':e' => $idEmpresa, ':p' => $id]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PRESTAMO_EDITAR', 'Prestamo', $id, $desc . ' / ' . number_format($monto, 2, '.', ','));
    }

    public static function anularPrestamo(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (self::largo($motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $p = self::prestamo($pdo, $idEmpresa, $id, true);
            if ($p['Estado'] !== 'VIGENTE') {
                throw self::error('El préstamo ya está anulado.');
            }
            if (self::pagado($pdo, $idEmpresa, $id) > 0.004) {
                throw self::error('El préstamo tiene pagos registrados. Anule primero los pagos.');
            }
            $pdo->prepare("UPDATE Prestamo SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = NOW(), IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdPrestamo = :p")
                ->execute([':m' => $motivo, ':u' => $idUsuario, ':e' => $idEmpresa, ':p' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PRESTAMO_ANULAR', 'Prestamo', $id, $motivo);
    }

    public static function pagar(int $idEmpresa, int $idUsuario, int $idPrestamo, array $d): int
    {
        $monto = self::monto($d['monto'] ?? '');
        $fecha = trim((string) ($d['fecha'] ?? ''));
        if (!self::fechaValida($fecha) || $fecha > date('Y-m-d')) {
            throw self::error('La fecha del pago no es válida.');
        }
        $metodo = strtoupper(trim((string) ($d['metodo'] ?? 'EFECTIVO')));
        if (!isset(self::METODOS[$metodo])) {
            throw self::error('Seleccione el método de pago.');
        }
        $ref = self::limpiar($d['referencia'] ?? '', 60);
        $obs = self::limpiar($d['observacion'] ?? '', 255);
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $p = self::prestamo($pdo, $idEmpresa, $idPrestamo, true);
            if ($p['Estado'] !== 'VIGENTE') {
                throw self::error('El préstamo está anulado.');
            }
            if ($fecha < $p['Fecha']) {
                throw self::error('El pago no puede ser anterior a la fecha del préstamo.');
            }
            $saldo = round((float) $p['Monto'] - self::pagado($pdo, $idEmpresa, $idPrestamo), 2);
            if ($monto > $saldo + 0.004) {
                throw self::error('El pago (L ' . number_format($monto, 2) . ') supera el saldo del préstamo (L ' . number_format($saldo, 2) . ').');
            }
            $pdo->prepare('INSERT INTO PrestamoPago (IdEmpresa, IdPrestamo, Fecha, Monto, Metodo, Referencia, Observacion, IdUsuario) VALUES (:e, :p, :f, :m, :me, :r, :o, :u)')
                ->execute([':e' => $idEmpresa, ':p' => $idPrestamo, ':f' => $fecha, ':m' => $monto, ':me' => $metodo, ':r' => $ref !== '' ? $ref : null, ':o' => $obs !== '' ? $obs : null, ':u' => $idUsuario]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PRESTAMO_PAGO', 'PrestamoPago', $id, 'Préstamo ' . $idPrestamo . ': L ' . number_format($monto, 2, '.', ','));
        return $id;
    }

    public static function anularPago(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (self::largo($motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT Estado, Monto FROM PrestamoPago WHERE IdEmpresa = :e AND IdPrestamoPago = :id');
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $g = $st->fetch(PDO::FETCH_ASSOC);
        if (!$g) {
            throw self::error('El pago no existe.');
        }
        if ($g['Estado'] !== 'VIGENTE') {
            throw self::error('El pago ya está anulado.');
        }
        $pdo->prepare("UPDATE PrestamoPago SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = NOW(), IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdPrestamoPago = :id AND Estado = 'VIGENTE'")
            ->execute([':m' => $motivo, ':u' => $idUsuario, ':e' => $idEmpresa, ':id' => $id]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PRESTAMO_PAGO_ANULAR', 'PrestamoPago', $id, 'L ' . number_format((float) $g['Monto'], 2, '.', ',') . ': ' . $motivo);
    }
}
