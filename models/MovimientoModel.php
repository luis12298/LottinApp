<?php
require_once __DIR__ . '/../config/conexion.php';

class MovimientoModel
{
    private const TIPOS   = ['INGRESO', 'GASTO'];
    private const METODOS = ['EFECTIVO', 'TRANSFERENCIA', 'CHEQUE', 'DEPOSITO', 'TARJETA', 'OTRO'];
    private const LIMITE  = 300;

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

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'MovimientoContable', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[MovimientoModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function catalogos(int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT IdCuenta, Codigo, Nombre, Naturaleza, Nivel, AceptaMovimientos, Activa FROM CuentaContable WHERE IdEmpresa = :e ORDER BY Codigo LIMIT 3000');
        $st->execute([':e' => $idEmpresa]);
        $cuentas = $st->fetchAll();
        usort($cuentas, function ($a, $b) {
            return strnatcmp($a['Codigo'], $b['Codigo']);
        });
        $cuentas = array_map(function ($c) {
            return [
                'IdCuenta' => (int) $c['IdCuenta'],
                'Codigo' => $c['Codigo'],
                'Nombre' => $c['Nombre'],
                'Naturaleza' => $c['Naturaleza'],
                'Nivel' => (int) $c['Nivel'],
                'Acepta' => (int) $c['AceptaMovimientos'],
                'Activa' => (int) $c['Activa'],
            ];
        }, $cuentas);

        $st = $pdo->prepare('SELECT IdCajaBanco, Tipo, Nombre, Moneda FROM CajaBanco WHERE IdEmpresa = :e AND Activa = 1 ORDER BY Tipo, Nombre');
        $st->execute([':e' => $idEmpresa]);
        $cajas = array_map(function ($c) {
            $c['IdCajaBanco'] = (int) $c['IdCajaBanco'];
            return $c;
        }, $st->fetchAll());

        $st = $pdo->prepare("SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND Estado = 'ACTIVO' AND deleted_at IS NULL ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        $proyectos = array_map(function ($p) {
            $p['IdProyecto'] = (int) $p['IdProyecto'];
            return $p;
        }, $st->fetchAll());

        $st = $pdo->prepare("SELECT IdEtapa, IdProyecto, Nombre FROM Etapa WHERE IdEmpresa = :e AND Estado = 'ACTIVA' AND deleted_at IS NULL ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        $etapas = array_map(function ($p) {
            $p['IdEtapa'] = (int) $p['IdEtapa'];
            $p['IdProyecto'] = (int) $p['IdProyecto'];
            return $p;
        }, $st->fetchAll());

        return ['cuentas' => $cuentas, 'cajas' => $cajas, 'proyectos' => $proyectos, 'etapas' => $etapas, 'metodos' => self::METODOS];
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $w = 'm.IdEmpresa = :e';
        $p = [':e' => $idEmpresa];
        if (!empty($f['desde']) && self::fechaValida($f['desde'])) {
            $w .= ' AND m.Fecha >= :d1';
            $p[':d1'] = $f['desde'];
        }
        if (!empty($f['hasta']) && self::fechaValida($f['hasta'])) {
            $w .= ' AND m.Fecha <= :d2';
            $p[':d2'] = $f['hasta'];
        }
        if (in_array($f['tipo'] ?? '', self::TIPOS, true)) {
            $w .= ' AND m.TipoMovimiento = :t';
            $p[':t'] = $f['tipo'];
        }
        if (in_array($f['estado'] ?? '', ['VIGENTE', 'ANULADO'], true)) {
            $w .= ' AND m.Estado = :s';
            $p[':s'] = $f['estado'];
        }
        if (($f['proyecto'] ?? 0) > 0) {
            $w .= ' AND m.IdProyecto = :pr';
            $p[':pr'] = (int) $f['proyecto'];
        }
        if (($f['caja'] ?? 0) > 0) {
            $w .= ' AND m.IdCajaBanco = :cj';
            $p[':cj'] = (int) $f['caja'];
        }
        if (($f['cuenta'] ?? 0) > 0) {
            $st = self::pdo()->prepare('SELECT Codigo FROM CuentaContable WHERE IdEmpresa = :e AND IdCuenta = :c');
            $st->execute([':e' => $idEmpresa, ':c' => (int) $f['cuenta']]);
            $cod = $st->fetchColumn();
            if ($cod === false) {
                throw self::error('La cuenta no existe.', 404);
            }
            $w .= ' AND (cc.Codigo = :cod OR cc.Codigo LIKE :codh)';
            $p[':cod'] = $cod;
            $p[':codh'] = addcslashes($cod, '%_\\') . '.%';
        }
        if (($f['q'] ?? '') !== '') {
            $w .= ' AND (m.Concepto LIKE :q OR m.Proveedor LIKE :q OR m.Referencia LIKE :q)';
            $p[':q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        $from = 'FROM MovimientoContable m
                 JOIN CuentaContable cc ON cc.IdEmpresa = m.IdEmpresa AND cc.IdCuenta = m.IdCuenta
                 LEFT JOIN CajaBanco cb ON cb.IdEmpresa = m.IdEmpresa AND cb.IdCajaBanco = m.IdCajaBanco
                 LEFT JOIN Proyecto pr ON pr.IdEmpresa = m.IdEmpresa AND pr.IdProyecto = m.IdProyecto
                 LEFT JOIN Etapa et ON et.IdEmpresa = m.IdEmpresa AND et.IdEtapa = m.IdEtapa
                 WHERE ' . $w;
        $pdo = self::pdo();

        $st = $pdo->prepare("SELECT
                COALESCE(SUM(CASE WHEN m.Estado = 'VIGENTE' AND m.TipoMovimiento = 'INGRESO' THEN m.Monto END), 0) AS Ingresos,
                COALESCE(SUM(CASE WHEN m.Estado = 'VIGENTE' AND m.TipoMovimiento = 'GASTO' THEN m.Monto END), 0) AS Gastos,
                COUNT(*) AS Total $from");
        $st->execute($p);
        $t = $st->fetch();

        $st = $pdo->prepare("SELECT m.IdMovimiento, m.Fecha, m.TipoMovimiento, m.Concepto, m.Proveedor, m.Monto, m.MetodoPago, m.Referencia,
                m.IdCuenta, cc.Codigo AS CuentaCodigo, cc.Nombre AS CuentaNombre, m.IdCajaBanco, cb.Nombre AS CajaNombre, cb.Moneda,
                m.IdProyecto, pr.Nombre AS ProyectoNombre, m.IdEtapa, et.Nombre AS EtapaNombre,
                m.IdRecibo, m.Estado, m.MotivoAnulacion
                $from ORDER BY m.Fecha DESC, m.IdMovimiento DESC LIMIT " . self::LIMITE);
        $st->execute($p);
        $data = array_map(function ($r) {
            foreach (['IdMovimiento', 'IdCuenta'] as $k) {
                $r[$k] = (int) $r[$k];
            }
            foreach (['IdCajaBanco', 'IdProyecto', 'IdEtapa', 'IdRecibo'] as $k) {
                $r[$k] = $r[$k] === null ? null : (int) $r[$k];
            }
            $r['Monto'] = (float) $r['Monto'];
            return $r;
        }, $st->fetchAll());

        $ing = (float) $t['Ingresos'];
        $gas = (float) $t['Gastos'];
        return [
            'data'    => $data,
            'resumen' => ['Ingresos' => $ing, 'Gastos' => $gas, 'Neto' => round($ing - $gas, 2), 'Total' => (int) $t['Total']],
            'truncado' => (int) $t['Total'] > self::LIMITE,
        ];
    }

    private static function validar(PDO $pdo, int $idEmpresa, array $d): array
    {
        $tipo = strtoupper((string) ($d['tipo'] ?? ''));
        if (!in_array($tipo, self::TIPOS, true)) {
            throw self::error('Elija si es ingreso o gasto.');
        }
        $fecha = (string) ($d['fecha'] ?? '');
        if (!self::fechaValida($fecha)) {
            throw self::error('La fecha no es válida.');
        }
        if ($fecha > date('Y-m-d')) {
            throw self::error('La fecha no puede ser futura.');
        }
        $concepto = self::limpiar($d['concepto'] ?? '', 255);
        if ($concepto === '') {
            throw self::error('El concepto es obligatorio.');
        }
        $montoTxt = str_replace(',', '', trim((string) ($d['monto'] ?? '')));
        if (!is_numeric($montoTxt) || (float) $montoTxt <= 0 || (float) $montoTxt > 9999999999999.99) {
            throw self::error('El monto debe ser mayor que cero.');
        }
        $monto = round((float) $montoTxt, 2);
        if ($monto <= 0) {
            throw self::error('El monto debe ser mayor que cero.');
        }
        $metodo = strtoupper(trim((string) ($d['metodo'] ?? ''))) ?: 'EFECTIVO';
        if (!in_array($metodo, self::METODOS, true)) {
            throw self::error('El método de pago no es válido.');
        }

        $st = $pdo->prepare('SELECT Naturaleza, AceptaMovimientos, Activa, Codigo FROM CuentaContable WHERE IdEmpresa = :e AND IdCuenta = :c');
        $st->execute([':e' => $idEmpresa, ':c' => (int) ($d['cuenta'] ?? 0)]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Seleccione la cuenta contable.');
        }
        if (!$c['Activa'] || !$c['AceptaMovimientos']) {
            throw self::error('La cuenta debe estar activa y recibir movimientos.');
        }
        if ($c['Naturaleza'] !== $tipo) {
            throw self::error('La cuenta elegida no es de ' . ($tipo === 'INGRESO' ? 'ingreso' : 'gasto') . '.');
        }

        $idCaja = (int) ($d['caja'] ?? 0);
        if ($idCaja <= 0) {
            throw self::error('Seleccione la caja o el banco.');
        }
        $st = $pdo->prepare('SELECT Activa FROM CajaBanco WHERE IdEmpresa = :e AND IdCajaBanco = :c');
        $st->execute([':e' => $idEmpresa, ':c' => $idCaja]);
        $cj = $st->fetch();
        if (!$cj) {
            throw self::error('La caja o banco no existe.');
        }
        if (!$cj['Activa']) {
            throw self::error('La caja o banco está inactivo.');
        }

        $idProy = (int) ($d['proyecto'] ?? 0);
        $idEtapa = (int) ($d['etapa'] ?? 0);
        if ($idProy <= 0) {
            throw self::error('Seleccione el proyecto.');
        }
        $st = $pdo->prepare("SELECT 1 FROM Proyecto WHERE IdEmpresa = :e AND IdProyecto = :p AND Estado = 'ACTIVO' AND deleted_at IS NULL");
        $st->execute([':e' => $idEmpresa, ':p' => $idProy]);
        if (!$st->fetch()) {
            throw self::error('El proyecto no existe o está inactivo.');
        }
        if ($idEtapa <= 0) {
            throw self::error('Seleccione la etapa.');
        }
        $st = $pdo->prepare("SELECT 1 FROM Etapa WHERE IdEmpresa = :e AND IdEtapa = :t AND IdProyecto = :p AND Estado = 'ACTIVA' AND deleted_at IS NULL");
        $st->execute([':e' => $idEmpresa, ':t' => $idEtapa, ':p' => $idProy]);
        if (!$st->fetch()) {
            throw self::error('La etapa no existe, está inactiva o no pertenece al proyecto.');
        }

        return [
            'tipo' => $tipo,
            'fecha' => $fecha,
            'concepto' => $concepto,
            'monto' => $monto,
            'metodo' => $metodo,
            'cuenta' => (int) $d['cuenta'],
            'caja' => $idCaja,
            'proyecto' => $idProy,
            'etapa' => $idEtapa,
            'proveedor' => self::limpiar($d['proveedor'] ?? '', 100) ?: null,
            'referencia' => self::limpiar($d['referencia'] ?? '', 60) ?: null,
        ];
    }

    public static function obtener(int $id, int $idEmpresa): ?array
    {
        $st = self::pdo()->prepare('SELECT * FROM MovimientoContable WHERE IdEmpresa = :e AND IdMovimiento = :id');
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $r = $st->fetch();
        if (!$r) {
            return null;
        }
        $r['Monto'] = (float) $r['Monto'];
        return $r;
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $id, array $d): int
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $v = self::validar($pdo, $idEmpresa, $d);
            if ($id > 0) {
                $st = $pdo->prepare('SELECT IdRecibo, IdApartado, IdPagoComision, IdPagoProveedor, Estado FROM MovimientoContable WHERE IdEmpresa = :e AND IdMovimiento = :id FOR UPDATE');
                $st->execute([':e' => $idEmpresa, ':id' => $id]);
                $m = $st->fetch();
                if (!$m) {
                    throw self::error('Movimiento no encontrado.', 404);
                }
                if ($m['IdRecibo'] !== null) {
                    throw self::error('Este movimiento nace de un recibo de cliente y no se edita aquí.');
                }
                if ($m['IdApartado'] !== null || $m['IdPagoComision'] !== null || $m['IdPagoProveedor'] !== null) {
                    throw self::error('Este movimiento nace de un apartado, de una comisión o de un pago a proveedor y no se edita aquí.');
                }
                if ($m['Estado'] !== 'VIGENTE') {
                    throw self::error('Un movimiento anulado no se puede editar.');
                }
                $pdo->prepare(
                    'UPDATE MovimientoContable SET IdProyecto = :pr, IdEtapa = :et, IdCuenta = :cu, TipoMovimiento = :t, Fecha = :f, Concepto = :co,
                            Proveedor = :pv, Monto = :mo, MetodoPago = :me, IdCajaBanco = :cj, Referencia = :re
                      WHERE IdEmpresa = :e AND IdMovimiento = :id'
                )->execute([
                    ':pr' => $v['proyecto'],
                    ':et' => $v['etapa'],
                    ':cu' => $v['cuenta'],
                    ':t' => $v['tipo'],
                    ':f' => $v['fecha'],
                    ':co' => $v['concepto'],
                    ':pv' => $v['proveedor'],
                    ':mo' => $v['monto'],
                    ':me' => $v['metodo'],
                    ':cj' => $v['caja'],
                    ':re' => $v['referencia'],
                    ':e' => $idEmpresa,
                    ':id' => $id,
                ]);
                $accion = 'MOVIMIENTO_EDITAR';
            } else {
                $pdo->prepare(
                    'INSERT INTO MovimientoContable (IdEmpresa, IdProyecto, IdEtapa, IdCuenta, TipoMovimiento, Fecha, Concepto, Proveedor, Monto, MetodoPago, IdCajaBanco, Referencia, IdUsuario)
                     VALUES (:e, :pr, :et, :cu, :t, :f, :co, :pv, :mo, :me, :cj, :re, :u)'
                )->execute([
                    ':e' => $idEmpresa,
                    ':pr' => $v['proyecto'],
                    ':et' => $v['etapa'],
                    ':cu' => $v['cuenta'],
                    ':t' => $v['tipo'],
                    ':f' => $v['fecha'],
                    ':co' => $v['concepto'],
                    ':pv' => $v['proveedor'],
                    ':mo' => $v['monto'],
                    ':me' => $v['metodo'],
                    ':cj' => $v['caja'],
                    ':re' => $v['referencia'],
                    ':u' => $idUsuario,
                ]);
                $id = (int) $pdo->lastInsertId();
                $accion = 'MOVIMIENTO_CREAR';
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, $accion, $id, $v['tipo'] . ' ' . number_format($v['monto'], 2, '.', '') . ' · ' . $v['concepto']);
        return $id;
    }

    public static function anular(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (preg_match_all('/./us', $motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT IdRecibo, IdApartado, IdPagoComision, IdPagoProveedor, Estado, Monto, Concepto FROM MovimientoContable WHERE IdEmpresa = :e AND IdMovimiento = :id FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':id' => $id]);
            $m = $st->fetch();
            if (!$m) {
                throw self::error('Movimiento no encontrado.', 404);
            }
            if ($m['IdRecibo'] !== null) {
                throw self::error('Este movimiento nace de un recibo: se anula anulando el recibo.');
            }
            if ($m['IdApartado'] !== null || $m['IdPagoComision'] !== null || $m['IdPagoProveedor'] !== null) {
                throw self::error('Este movimiento nace de un apartado, una comisión o un pago a proveedor: se anula desde su módulo.');
            }
            if ($m['Estado'] !== 'VIGENTE') {
                throw self::error('El movimiento ya está anulado.');
            }
            $pdo->prepare("UPDATE MovimientoContable SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = NOW(), IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdMovimiento = :id")
                ->execute([':m' => $motivo, ':u' => $idUsuario, ':e' => $idEmpresa, ':id' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'MOVIMIENTO_ANULAR', $id, $m['Concepto'] . ': ' . $motivo);
    }
}
