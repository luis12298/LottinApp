<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/PagoModel.php';

class CuentaPagarModel
{
    private const METODOS = ['EFECTIVO', 'TRANSFERENCIA', 'CHEQUE', 'DEPOSITO', 'TARJETA', 'OTRO'];
    private const REQUIEREN_VOUCHER = ['TRANSFERENCIA', 'DEPOSITO'];
    private const MAX_VOUCHER = 10485760;
    private static $archivosNuevos = [];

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
            error_log('[CuentaPagarModel] bitácora: ' . $e->getMessage());
        }
    }

    private static function carpeta(): string
    {
        $c = __DIR__ . '/../media/proveedores';
        if (!is_dir($c) && !@mkdir($c, 0755, true) && !is_dir($c)) {
            throw new RuntimeException('No se pudo crear la carpeta media/proveedores.');
        }
        if (!is_writable($c)) {
            throw new RuntimeException('La carpeta media/proveedores no tiene permiso de escritura.');
        }
        $ht = __DIR__ . '/../media/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
        return $c;
    }

    private static function tipoVoucher(string $tmp): array
    {
        if ($tmp === '' || !is_file($tmp)) {
            throw self::error('No se recibió el voucher.');
        }
        $tam = (int) filesize($tmp);
        if ($tam <= 0 || $tam > self::MAX_VOUCHER) {
            throw self::error('El voucher debe pesar como máximo 10 MB.');
        }
        $fh = @fopen($tmp, 'rb');
        $cab = $fh ? (string) fread($fh, 12) : '';
        if ($fh) {
            fclose($fh);
        }
        $mime = function_exists('finfo_open') ? (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmp) : '';
        if (strncmp($cab, '%PDF-', 5) === 0 && ($mime === '' || $mime === 'application/pdf')) {
            return ['pdf', 'application/pdf'];
        }
        if (strncmp($cab, "\xFF\xD8\xFF", 3) === 0 && ($mime === '' || $mime === 'image/jpeg')) {
            return ['jpg', 'image/jpeg'];
        }
        if (strncmp($cab, "\x89PNG\r\n\x1a\n", 8) === 0 && ($mime === '' || $mime === 'image/png')) {
            return ['png', 'image/png'];
        }
        throw self::error('El voucher debe ser un PDF, JPG o PNG válido.');
    }

    private static function guardarVoucher(string $tmp, int $idEmpresa, string $numero): string
    {
        $t = self::tipoVoucher($tmp);
        $dir = self::carpeta();
        $nombre = 'pagoprov_' . $idEmpresa . '_' . preg_replace('/[^A-Za-z0-9]+/', '', $numero) . '_' . bin2hex(random_bytes(8)) . '.' . $t[0];
        $destino = $dir . '/' . $nombre;
        if (!@move_uploaded_file($tmp, $destino) && !@copy($tmp, $destino)) {
            throw new RuntimeException('No se pudo guardar el voucher en media/proveedores.');
        }
        self::$archivosNuevos[] = $destino;
        return $nombre;
    }

    private static function limpiarArchivosNuevos(): void
    {
        foreach (self::$archivosNuevos as $a) {
            @unlink($a);
        }
        self::$archivosNuevos = [];
    }

    private static function rutaVoucher(?string $nombre): ?string
    {
        if ($nombre === null || !preg_match('/^pagoprov_\d+_[A-Za-z0-9]+_[a-f0-9]{16}\.(pdf|jpg|png)$/', $nombre)) {
            return null;
        }
        return __DIR__ . '/../media/proveedores/' . $nombre;
    }

    public static function voucher(int $idEmpresa, int $idPago): array
    {
        $st = self::pdo()->prepare('SELECT ComprobanteRuta FROM PagoProveedor WHERE IdEmpresa = :e AND IdPago = :p');
        $st->execute([':e' => $idEmpresa, ':p' => $idPago]);
        $nombre = $st->fetchColumn();
        $ruta = $nombre ? self::rutaVoucher((string) $nombre) : null;
        if ($ruta === null || !is_file($ruta)) {
            throw self::error('Este pago no tiene voucher archivado.', 404);
        }
        $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        return ['ruta' => $ruta, 'nombre' => (string) $nombre, 'mime' => $ext === 'pdf' ? 'application/pdf' : ($ext === 'png' ? 'image/png' : 'image/jpeg'), 'tam' => (int) filesize($ruta)];
    }

    public static function subirVoucher(int $idEmpresa, int $idUsuario, int $idPago, string $tmp): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT Serie, NoPago, Estado, ComprobanteRuta FROM PagoProveedor WHERE IdEmpresa = :e AND IdPago = :p FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':p' => $idPago]);
            $r = $st->fetch();
            if (!$r) {
                throw self::error('Pago no encontrado.', 404);
            }
            if ($r['Estado'] !== 'VIGENTE') {
                throw self::error('El pago está anulado.');
            }
            if ($r['ComprobanteRuta']) {
                throw self::error('El pago ya tiene voucher archivado; no se reemplaza.');
            }
            $num = $r['Serie'] . '-' . sprintf('%06d', $r['NoPago']);
            $nombre = self::guardarVoucher($tmp, $idEmpresa, $num);
            $pdo->prepare('UPDATE PagoProveedor SET ComprobanteRuta = :c WHERE IdEmpresa = :e AND IdPago = :p')->execute([':c' => $nombre, ':e' => $idEmpresa, ':p' => $idPago]);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_VOUCHER', 'PagoProveedor', $idPago, $num . ' · ' . $nombre);
    }

    public static function metodos(): array
    {
        return self::METODOS;
    }

    public static function cajasActivas(int $idEmpresa): array
    {
        return PagoModel::cajasActivas($idEmpresa);
    }

    private static function proveedor(PDO $pdo, int $idEmpresa, int $id, bool $bloquear, bool $exigirActivo): array
    {
        $st = $pdo->prepare('SELECT IdProveedor, Nombre, Identificacion, Telefono, Activo FROM Proveedor WHERE IdEmpresa = :e AND IdProveedor = :p AND deleted_at IS NULL' . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $idEmpresa, ':p' => $id]);
        $v = $st->fetch();
        if (!$v) {
            throw self::error('Proveedor no encontrado.', 404);
        }
        if ($exigirActivo && !$v['Activo']) {
            throw self::error('El proveedor está inactivo.');
        }
        return $v;
    }

    public static function catalogos(int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT IdProveedor, Nombre FROM Proveedor WHERE IdEmpresa = :e AND Activo = 1 AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $idEmpresa]);
        $prov = array_map(function ($r) {
            $r['IdProveedor'] = (int) $r['IdProveedor'];
            return $r;
        }, $st->fetchAll());
        $st = $pdo->prepare("SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND Estado = 'ACTIVO' AND deleted_at IS NULL ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        $proy = $st->fetchAll();
        $st = $pdo->prepare("SELECT IdEtapa, IdProyecto, Nombre FROM Etapa WHERE IdEmpresa = :e AND Estado = 'ACTIVA' AND deleted_at IS NULL ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        $etapas = $st->fetchAll();
        foreach ($proy as &$p) {
            $p['IdProyecto'] = (int) $p['IdProyecto'];
            $p['Etapas'] = [];
            foreach ($etapas as $e) {
                if ((int) $e['IdProyecto'] === $p['IdProyecto']) {
                    $p['Etapas'][] = ['IdEtapa' => (int) $e['IdEtapa'], 'Nombre' => $e['Nombre']];
                }
            }
        }
        unset($p);
        $st = $pdo->prepare("SELECT IdCuenta, Codigo, Nombre FROM CuentaContable WHERE IdEmpresa = :e AND Naturaleza = 'GASTO' AND AceptaMovimientos = 1 AND Activa = 1");
        $st->execute([':e' => $idEmpresa]);
        $cuentas = $st->fetchAll();
        usort($cuentas, function ($a, $b) {
            return strnatcmp($a['Codigo'], $b['Codigo']);
        });
        $cuentas = array_map(function ($c) {
            $c['IdCuenta'] = (int) $c['IdCuenta'];
            return $c;
        }, $cuentas);
        return ['proveedores' => $prov, 'proyectos' => $proy, 'cuentas' => $cuentas];
    }

    public static function listarProveedores(int $idEmpresa, string $estado): array
    {
        $w = 'p.IdEmpresa = :e AND p.deleted_at IS NULL';
        if ($estado === 'ACTIVO') {
            $w .= ' AND p.Activo = 1';
        } elseif ($estado === 'INACTIVO') {
            $w .= ' AND p.Activo = 0';
        }
        $st = self::pdo()->prepare(
            "SELECT p.IdProveedor, p.Nombre, p.Identificacion, p.Telefono, p.Contacto, p.Observacion, p.Activo,
                    (SELECT COUNT(*) FROM CuentaPagar c WHERE c.IdEmpresa = p.IdEmpresa AND c.IdProveedor = p.IdProveedor AND c.Estado = 'ABIERTA') AS Abiertas,
                    COALESCE((SELECT SUM(c.MontoTotal) FROM CuentaPagar c WHERE c.IdEmpresa = p.IdEmpresa AND c.IdProveedor = p.IdProveedor AND c.Estado = 'ABIERTA' AND c.MontoTotal IS NOT NULL), 0)
                  - COALESCE((SELECT SUM(g.Monto) FROM PagoProveedor g JOIN CuentaPagar c ON c.IdEmpresa = g.IdEmpresa AND c.IdCuentaPagar = g.IdCuentaPagar WHERE g.IdEmpresa = p.IdEmpresa AND g.IdProveedor = p.IdProveedor AND g.Estado = 'VIGENTE' AND c.Estado = 'ABIERTA' AND c.MontoTotal IS NOT NULL), 0) AS Debe
               FROM Proveedor p WHERE $w ORDER BY p.Nombre LIMIT 500"
        );
        $st->execute([':e' => $idEmpresa]);
        return array_map(function ($r) {
            $r['IdProveedor'] = (int) $r['IdProveedor'];
            $r['Activo'] = (int) $r['Activo'];
            $r['Abiertas'] = (int) $r['Abiertas'];
            $r['Debe'] = round((float) $r['Debe'], 2);
            return $r;
        }, $st->fetchAll());
    }

    public static function guardarProveedor(int $idEmpresa, int $idUsuario, int $id, array $d): int
    {
        $nombre = self::limpiar($d['nombre'] ?? '', 120);
        if (self::largo($nombre) < 3) {
            throw self::error('Escriba el nombre del proveedor (mínimo 3 caracteres).');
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
                self::proveedor($pdo, $idEmpresa, $id, false, false);
                $pdo->prepare('UPDATE Proveedor SET Nombre = :n, Identificacion = :i, Telefono = :t, Contacto = :c, Observacion = :o WHERE IdEmpresa = :e AND IdProveedor = :p')
                    ->execute([':n' => $nombre, ':e' => $idEmpresa, ':p' => $id] + $campos);
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'PROVEEDOR_EDITAR', 'Proveedor', $id, $nombre);
                return $id;
            }
            $pdo->prepare('INSERT INTO Proveedor (IdEmpresa, Nombre, Identificacion, Telefono, Contacto, Observacion) VALUES (:e, :n, :i, :t, :c, :o)')
                ->execute([':e' => $idEmpresa, ':n' => $nombre] + $campos);
            $nuevo = (int) $pdo->lastInsertId();
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'PROVEEDOR_CREAR', 'Proveedor', $nuevo, $nombre);
            return $nuevo;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'uq_proveedor_ident') !== false) {
                throw self::error('Ya existe un proveedor con ese RTN o identidad.');
            }
            throw $e;
        }
    }

    public static function activarProveedor(int $idEmpresa, int $idUsuario, int $id, bool $activo): void
    {
        $pdo = self::pdo();
        self::proveedor($pdo, $idEmpresa, $id, false, false);
        $pdo->prepare('UPDATE Proveedor SET Activo = :a WHERE IdEmpresa = :e AND IdProveedor = :p')->execute([':a' => $activo ? 1 : 0, ':e' => $idEmpresa, ':p' => $id]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, $activo ? 'PROVEEDOR_ACTIVAR' : 'PROVEEDOR_DESACTIVAR', 'Proveedor', $id, '');
    }

    private static function montoOpcional($v): ?float
    {
        $t = str_replace(',', '', trim((string) $v));
        if ($t === '') {
            return null;
        }
        return self::monto($t);
    }

    private static function pagado(PDO $pdo, int $idEmpresa, int $idCxp): float
    {
        $st = $pdo->prepare("SELECT COALESCE(SUM(Monto), 0) FROM PagoProveedor WHERE IdEmpresa = :e AND IdCuentaPagar = :c AND Estado = 'VIGENTE'");
        $st->execute([':e' => $idEmpresa, ':c' => $idCxp]);
        return round((float) $st->fetchColumn(), 2);
    }

    private static function cuenta(PDO $pdo, int $idEmpresa, int $id, bool $bloquear): array
    {
        $st = $pdo->prepare('SELECT * FROM CuentaPagar WHERE IdEmpresa = :e AND IdCuentaPagar = :c' . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $idEmpresa, ':c' => $id]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Cuenta por pagar no encontrada.', 404);
        }
        return $c;
    }

    private static function formatear(array $r): array
    {
        $r['IdCuentaPagar'] = (int) $r['IdCuentaPagar'];
        $r['MontoTotal'] = $r['MontoTotal'] === null ? null : round((float) $r['MontoTotal'], 2);
        $r['Pagado'] = round((float) ($r['Pagado'] ?? 0), 2);
        $r['Saldo'] = $r['MontoTotal'] === null ? null : round($r['MontoTotal'] - $r['Pagado'], 2);
        return $r;
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $w = 'c.IdEmpresa = :e';
        $p = [':e' => $idEmpresa];
        $estado = strtoupper(trim((string) ($f['estado'] ?? 'ABIERTA')));
        if (in_array($estado, ['ABIERTA', 'SALDADA', 'ANULADA'], true)) {
            $w .= ' AND c.Estado = :es';
            $p[':es'] = $estado;
        } elseif ($estado === 'SIN_MONTO') {
            $w .= " AND c.Estado = 'ABIERTA' AND c.MontoTotal IS NULL";
        }
        if ((int) ($f['proveedor'] ?? 0) > 0) {
            $w .= ' AND c.IdProveedor = :pv';
            $p[':pv'] = (int) $f['proveedor'];
        }
        if ((int) ($f['proyecto'] ?? 0) > 0) {
            $w .= ' AND c.IdProyecto = :py';
            $p[':py'] = (int) $f['proyecto'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $w .= ' AND (pv.Nombre LIKE :q OR c.Descripcion LIKE :q)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT c.IdCuentaPagar, c.Fecha, c.Descripcion, c.MontoTotal, c.Estado, c.NotaCierre, c.MotivoAnulacion, pv.IdProveedor, pv.Nombre AS Proveedor, pr.Nombre AS Proyecto, et.Nombre AS Etapa, cc.Nombre AS Categoria,
                    COALESCE((SELECT SUM(g.Monto) FROM PagoProveedor g WHERE g.IdEmpresa = c.IdEmpresa AND g.IdCuentaPagar = c.IdCuentaPagar AND g.Estado = 'VIGENTE'), 0) AS Pagado,
                    (SELECT MAX(g.Fecha) FROM PagoProveedor g WHERE g.IdEmpresa = c.IdEmpresa AND g.IdCuentaPagar = c.IdCuentaPagar AND g.Estado = 'VIGENTE') AS UltimoPago
               FROM CuentaPagar c
               JOIN Proveedor pv ON pv.IdEmpresa = c.IdEmpresa AND pv.IdProveedor = c.IdProveedor
               JOIN Proyecto pr ON pr.IdEmpresa = c.IdEmpresa AND pr.IdProyecto = c.IdProyecto
               JOIN Etapa et ON et.IdEmpresa = c.IdEmpresa AND et.IdEtapa = c.IdEtapa
               JOIN CuentaContable cc ON cc.IdEmpresa = c.IdEmpresa AND cc.IdCuenta = c.IdCuenta
              WHERE $w ORDER BY c.Fecha DESC, c.IdCuentaPagar DESC LIMIT 300"
        );
        $st->execute($p);
        $data = array_map([self::class, 'formatear'], $st->fetchAll());

        $st = $pdo->prepare(
            "SELECT COUNT(*) AS Abiertas,
                    COALESCE(SUM(c.MontoTotal IS NULL), 0) AS SinMonto,
                    COALESCE(SUM(CASE WHEN c.MontoTotal IS NOT NULL THEN c.MontoTotal ELSE 0 END), 0) AS Conocido,
                    COALESCE(SUM((SELECT COALESCE(SUM(g.Monto), 0) FROM PagoProveedor g WHERE g.IdEmpresa = c.IdEmpresa AND g.IdCuentaPagar = c.IdCuentaPagar AND g.Estado = 'VIGENTE' AND c.MontoTotal IS NOT NULL)), 0) AS PagadoConocido
               FROM CuentaPagar c WHERE c.IdEmpresa = :e AND c.Estado = 'ABIERTA'"
        );
        $st->execute([':e' => $idEmpresa]);
        $k = $st->fetch();
        $mes = date('Y-m-01');
        $st = $pdo->prepare("SELECT COALESCE(SUM(Monto), 0) FROM PagoProveedor WHERE IdEmpresa = :e AND Estado = 'VIGENTE' AND Fecha >= :m");
        $st->execute([':e' => $idEmpresa, ':m' => $mes]);
        return ['data' => $data, 'kpi' => [
            'abiertas' => (int) $k['Abiertas'],
            'sinMonto' => (int) $k['SinMonto'],
            'debe' => round((float) $k['Conocido'] - (float) $k['PagadoConocido'], 2),
            'pagadoMes' => round((float) $st->fetchColumn(), 2),
        ]];
    }

    public static function ficha(int $idEmpresa, int $id): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT c.IdCuentaPagar, c.IdProveedor, c.Fecha, c.Descripcion, c.MontoTotal, c.Estado, c.NotaCierre, c.MotivoAnulacion, pv.Nombre AS Proveedor, pr.Nombre AS Proyecto, et.Nombre AS Etapa, cc.Nombre AS Categoria,
                    COALESCE((SELECT SUM(g.Monto) FROM PagoProveedor g WHERE g.IdEmpresa = c.IdEmpresa AND g.IdCuentaPagar = c.IdCuentaPagar AND g.Estado = 'VIGENTE'), 0) AS Pagado
               FROM CuentaPagar c JOIN Proveedor pv ON pv.IdEmpresa = c.IdEmpresa AND pv.IdProveedor = c.IdProveedor
               JOIN Proyecto pr ON pr.IdEmpresa = c.IdEmpresa AND pr.IdProyecto = c.IdProyecto
               JOIN Etapa et ON et.IdEmpresa = c.IdEmpresa AND et.IdEtapa = c.IdEtapa
               JOIN CuentaContable cc ON cc.IdEmpresa = c.IdEmpresa AND cc.IdCuenta = c.IdCuenta
              WHERE c.IdEmpresa = :e AND c.IdCuentaPagar = :c"
        );
        $st->execute([':e' => $idEmpresa, ':c' => $id]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Cuenta por pagar no encontrada.', 404);
        }
        $st = $pdo->prepare(
            "SELECT g.IdPago, g.Serie, g.NoPago, g.Fecha, g.Monto, g.MetodoPago, g.Referencia, g.Observacion, g.Estado, g.MotivoAnulacion, (g.ComprobanteRuta IS NOT NULL) AS TieneVoucher, cb.Nombre AS Caja, u.Nombre AS Usuario
               FROM PagoProveedor g LEFT JOIN CajaBanco cb ON cb.IdEmpresa = g.IdEmpresa AND cb.IdCajaBanco = g.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = g.IdEmpresa AND u.IdUsuario = g.IdUsuario
              WHERE g.IdEmpresa = :e AND g.IdCuentaPagar = :c ORDER BY g.Fecha DESC, g.IdPago DESC"
        );
        $st->execute([':e' => $idEmpresa, ':c' => $id]);
        $pagos = array_map(function ($r) {
            $r['IdPago'] = (int) $r['IdPago'];
            $r['Monto'] = (float) $r['Monto'];
            $r['TieneVoucher'] = (int) $r['TieneVoucher'];
            $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoPago']);
            return $r;
        }, $st->fetchAll());
        return ['cuenta' => self::formatear($c), 'pagos' => $pagos];
    }

    public static function crear(int $idEmpresa, int $idUsuario, array $d): int
    {
        $desc = self::limpiar($d['descripcion'] ?? '', 255);
        if (self::largo($desc) < 3) {
            throw self::error('Describa la cuenta (por ejemplo: cemento y varilla para la etapa 1).');
        }
        $total = self::montoOpcional($d['monto'] ?? '');
        $hoy = date('Y-m-d');
        $fecha = trim((string) ($d['fecha'] ?? '')) ?: $hoy;
        if (!self::fechaValida($fecha) || $fecha > $hoy) {
            throw self::error('La fecha no es válida ni puede ser futura.');
        }
        $idProv = (int) ($d['proveedor'] ?? 0);
        $idProy = (int) ($d['proyecto'] ?? 0);
        $idEt = (int) ($d['etapa'] ?? 0);
        $idCta = (int) ($d['cuenta'] ?? 0);
        if ($idProv <= 0) {
            throw self::error('Seleccione el proveedor.');
        }
        if ($idProy <= 0) {
            throw self::error('Seleccione el proyecto.');
        }
        if ($idEt <= 0) {
            throw self::error('Seleccione la etapa.');
        }
        if ($idCta <= 0) {
            throw self::error('Seleccione la categoría del gasto.');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            self::proveedor($pdo, $idEmpresa, $idProv, true, true);
            $st = $pdo->prepare("SELECT 1 FROM Etapa et JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto WHERE et.IdEmpresa = :e AND et.IdEtapa = :et AND et.IdProyecto = :p AND et.Estado = 'ACTIVA' AND et.deleted_at IS NULL AND pr.Estado = 'ACTIVO' AND pr.deleted_at IS NULL");
            $st->execute([':e' => $idEmpresa, ':et' => $idEt, ':p' => $idProy]);
            if (!$st->fetch()) {
                throw self::error('La etapa no pertenece al proyecto o no está activa.');
            }
            $st = $pdo->prepare("SELECT 1 FROM CuentaContable WHERE IdEmpresa = :e AND IdCuenta = :c AND Naturaleza = 'GASTO' AND AceptaMovimientos = 1 AND Activa = 1");
            $st->execute([':e' => $idEmpresa, ':c' => $idCta]);
            if (!$st->fetch()) {
                throw self::error('La categoría de gasto no es válida.');
            }
            $pdo->prepare('INSERT INTO CuentaPagar (IdEmpresa, IdProveedor, IdProyecto, IdEtapa, IdCuenta, Fecha, Descripcion, MontoTotal, IdUsuario) VALUES (:e, :pv, :py, :et, :c, :f, :d, :m, :u)')
                ->execute([':e' => $idEmpresa, ':pv' => $idProv, ':py' => $idProy, ':et' => $idEt, ':c' => $idCta, ':f' => $fecha, ':d' => $desc, ':m' => $total, ':u' => $idUsuario]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_CREAR', 'CuentaPagar', $id, ($total === null ? 'monto por definir' : 'L ' . number_format($total, 2, '.', '')) . ' · ' . $desc);
        return $id;
    }

    private static function sincronizarEstado(PDO $pdo, int $idEmpresa, array $c, ?float $total): void
    {
        $pag = self::pagado($pdo, $idEmpresa, (int) $c['IdCuentaPagar']);
        if ($total !== null && $pag >= $total - 0.004) {
            if ($c['Estado'] === 'ABIERTA') {
                $pdo->prepare("UPDATE CuentaPagar SET Estado = 'SALDADA', NotaCierre = 'Pagada por completo' WHERE IdEmpresa = :e AND IdCuentaPagar = :c")->execute([':e' => $idEmpresa, ':c' => (int) $c['IdCuentaPagar']]);
            }
        } elseif ($c['Estado'] === 'SALDADA' && $c['NotaCierre'] === 'Pagada por completo') {
            $pdo->prepare("UPDATE CuentaPagar SET Estado = 'ABIERTA', NotaCierre = NULL WHERE IdEmpresa = :e AND IdCuentaPagar = :c")->execute([':e' => $idEmpresa, ':c' => (int) $c['IdCuentaPagar']]);
        }
    }

    public static function editar(int $idEmpresa, int $idUsuario, int $id, array $d): void
    {
        $desc = self::limpiar($d['descripcion'] ?? '', 255);
        if (self::largo($desc) < 3) {
            throw self::error('Describa la cuenta.');
        }
        $total = self::montoOpcional($d['monto'] ?? '');
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $c = self::cuenta($pdo, $idEmpresa, $id, true);
            if ($c['Estado'] === 'ANULADA') {
                throw self::error('La cuenta está anulada.');
            }
            $pag = self::pagado($pdo, $idEmpresa, $id);
            if ($total !== null && $total < $pag - 0.004) {
                throw self::error('El monto total (L ' . number_format($total, 2) . ') no puede ser menor a lo ya pagado (L ' . number_format($pag, 2) . ').');
            }
            $antes = $c['MontoTotal'] === null ? 'por definir' : 'L ' . number_format((float) $c['MontoTotal'], 2, '.', '');
            $pdo->prepare('UPDATE CuentaPagar SET Descripcion = :d, MontoTotal = :m WHERE IdEmpresa = :e AND IdCuentaPagar = :c')->execute([':d' => $desc, ':m' => $total, ':e' => $idEmpresa, ':c' => $id]);
            self::sincronizarEstado($pdo, $idEmpresa, $c, $total);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_EDITAR', 'CuentaPagar', $id, 'monto ' . $antes . ' → ' . ($total === null ? 'por definir' : 'L ' . number_format($total, 2, '.', '')) . ' · ' . $desc);
    }

    public static function cerrar(int $idEmpresa, int $idUsuario, int $id, string $nota): void
    {
        $nota = self::limpiar($nota, 255);
        if (self::largo($nota) < 5) {
            throw self::error('Escriba una nota del cierre (mínimo 5 caracteres), por ejemplo: "Arreglo verbal, proveedor dio por pagada la cuenta".');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $c = self::cuenta($pdo, $idEmpresa, $id, true);
            if ($c['Estado'] !== 'ABIERTA') {
                throw self::error('Solo se puede cerrar una cuenta abierta.');
            }
            $pdo->prepare("UPDATE CuentaPagar SET Estado = 'SALDADA', NotaCierre = :n WHERE IdEmpresa = :e AND IdCuentaPagar = :c")->execute([':n' => $nota, ':e' => $idEmpresa, ':c' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_CERRAR', 'CuentaPagar', $id, $nota);
    }

    public static function reabrir(int $idEmpresa, int $idUsuario, int $id): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $c = self::cuenta($pdo, $idEmpresa, $id, true);
            if ($c['Estado'] !== 'SALDADA') {
                throw self::error('Solo se puede reabrir una cuenta saldada.');
            }
            $pag = self::pagado($pdo, $idEmpresa, $id);
            if ($c['MontoTotal'] !== null && $pag >= (float) $c['MontoTotal'] - 0.004) {
                throw self::error('La cuenta está pagada por completo; para reabrirla aumente primero el monto total.');
            }
            $pdo->prepare("UPDATE CuentaPagar SET Estado = 'ABIERTA', NotaCierre = NULL WHERE IdEmpresa = :e AND IdCuentaPagar = :c")->execute([':e' => $idEmpresa, ':c' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_REABRIR', 'CuentaPagar', $id, '');
    }

    public static function anular(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (self::largo($motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $c = self::cuenta($pdo, $idEmpresa, $id, true);
            if ($c['Estado'] === 'ANULADA') {
                throw self::error('La cuenta ya está anulada.');
            }
            if (self::pagado($pdo, $idEmpresa, $id) > 0.004) {
                throw self::error('La cuenta tiene pagos vigentes. Anule primero los pagos.');
            }
            $pdo->prepare("UPDATE CuentaPagar SET Estado = 'ANULADA', MotivoAnulacion = :m, IdUsuarioAnula = :u, anulado_at = :n WHERE IdEmpresa = :e AND IdCuentaPagar = :c")
                ->execute([':m' => $motivo, ':u' => $idUsuario, ':n' => date('Y-m-d H:i:s'), ':e' => $idEmpresa, ':c' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_ANULAR', 'CuentaPagar', $id, $motivo);
    }

    private static function numero(PDO $pdo, int $idEmpresa): array
    {
        $pdo->prepare("INSERT IGNORE INTO SecuenciaDocumento (IdEmpresa, Tipo, Serie, Actual) VALUES (:e, 'PAGOPROV', 'PP', 0)")->execute([':e' => $idEmpresa]);
        $st = $pdo->prepare("SELECT Actual FROM SecuenciaDocumento WHERE IdEmpresa = :e AND Tipo = 'PAGOPROV' AND Serie = 'PP' FOR UPDATE");
        $st->execute([':e' => $idEmpresa]);
        $n = (int) $st->fetchColumn() + 1;
        $ex = $pdo->prepare("SELECT 1 FROM PagoProveedor WHERE IdEmpresa = :e AND Serie = 'PP' AND NoPago = :n");
        do {
            $ex->execute([':e' => $idEmpresa, ':n' => $n]);
            $existe = (bool) $ex->fetch();
            if ($existe) {
                $n++;
            }
        } while ($existe);
        $pdo->prepare("UPDATE SecuenciaDocumento SET Actual = :a WHERE IdEmpresa = :e AND Tipo = 'PAGOPROV' AND Serie = 'PP'")->execute([':a' => $n, ':e' => $idEmpresa]);
        return ['Serie' => 'PP', 'No' => $n, 'Texto' => 'PP-' . sprintf('%06d', $n)];
    }

    public static function pagar(int $idEmpresa, int $idUsuario, int $idCxp, array $d): array
    {
        $monto = self::monto($d['monto'] ?? '');
        $hoy = date('Y-m-d');
        $fecha = trim((string) ($d['fecha'] ?? '')) ?: $hoy;
        if (!self::fechaValida($fecha) || $fecha > $hoy) {
            throw self::error('La fecha del pago no es válida ni puede ser futura.');
        }
        $metodo = strtoupper(trim((string) ($d['metodo'] ?? ''))) ?: 'EFECTIVO';
        if (!in_array($metodo, self::METODOS, true)) {
            throw self::error('El método de pago no es válido.');
        }
        $ref = self::limpiar($d['referencia'] ?? '', 60);
        if ($metodo !== 'EFECTIVO' && $ref === '') {
            throw self::error('Indique la referencia (No. de transferencia, cheque o boleta).');
        }
        $tmp = (string) ($d['voucher'] ?? '');
        if ($tmp === '' && in_array($metodo, self::REQUIEREN_VOUCHER, true)) {
            throw self::error('Debe adjuntar el voucher del pago (PDF, JPG o PNG).');
        }
        if ($tmp !== '') {
            self::tipoVoucher($tmp);
        }
        $obs = self::limpiar($d['observacion'] ?? '', 255);
        $idCaja = (int) ($d['caja'] ?? 0);
        if ($idCaja <= 0) {
            throw self::error('Seleccione la caja o el banco de donde sale el dinero.');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $c = self::cuenta($pdo, $idEmpresa, $idCxp, true);
            if ($c['Estado'] !== 'ABIERTA') {
                throw self::error('La cuenta está ' . strtolower($c['Estado']) . ' y no recibe pagos.' . ($c['Estado'] === 'SALDADA' ? ' Reábrala primero.' : ''));
            }
            $prov = self::proveedor($pdo, $idEmpresa, (int) $c['IdProveedor'], true, false);
            $pag = self::pagado($pdo, $idEmpresa, $idCxp);
            if ($c['MontoTotal'] !== null && $monto > (float) $c['MontoTotal'] - $pag + 0.004) {
                throw self::error('El pago (L ' . number_format($monto, 2) . ') supera lo que se debe en esta cuenta (L ' . number_format((float) $c['MontoTotal'] - $pag, 2) . ').');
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
            $num = self::numero($pdo, $idEmpresa);
            $nombre = $tmp !== '' ? self::guardarVoucher($tmp, $idEmpresa, $num['Texto']) : null;
            $pdo->prepare(
                'INSERT INTO PagoProveedor (IdEmpresa, IdCuentaPagar, IdProveedor, Serie, NoPago, Fecha, Monto, MetodoPago, IdCajaBanco, Referencia, ComprobanteRuta, Observacion, IdUsuario)
                 VALUES (:e, :c, :pv, :s, :n, :f, :m, :me, :cj, :re, :cr, :ob, :u)'
            )->execute([
                ':e' => $idEmpresa,
                ':c' => $idCxp,
                ':pv' => (int) $c['IdProveedor'],
                ':s' => $num['Serie'],
                ':n' => $num['No'],
                ':f' => $fecha,
                ':m' => $monto,
                ':me' => $metodo,
                ':cj' => $idCaja,
                ':re' => $ref !== '' ? $ref : null,
                ':cr' => $nombre,
                ':ob' => $obs !== '' ? $obs : null,
                ':u' => $idUsuario,
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare(
                "INSERT INTO MovimientoContable (IdEmpresa, IdProyecto, IdEtapa, IdCuenta, TipoMovimiento, Fecha, Concepto, Proveedor, Monto, MetodoPago, IdCajaBanco, Referencia, IdPagoProveedor, IdUsuario)
                 VALUES (:e, :py, :et, :cu, 'GASTO', :f, :co, :pr, :m, :me, :cj, :re, :p, :u)"
            )->execute([
                ':e' => $idEmpresa,
                ':py' => (int) $c['IdProyecto'],
                ':et' => (int) $c['IdEtapa'],
                ':cu' => (int) $c['IdCuenta'],
                ':f' => $fecha,
                ':co' => self::cortar('Pago a proveedor ' . $num['Texto'] . ' · ' . $c['Descripcion'], 255),
                ':pr' => self::cortar($prov['Nombre'], 100),
                ':m' => $monto,
                ':me' => $metodo,
                ':cj' => $idCaja,
                ':re' => $ref !== '' ? $ref : null,
                ':p' => $id,
                ':u' => $idUsuario,
            ]);
            self::sincronizarEstado($pdo, $idEmpresa, $c, $c['MontoTotal'] === null ? null : (float) $c['MontoTotal']);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_PAGAR', 'PagoProveedor', $id, $num['Texto'] . ' · ' . $prov['Nombre'] . ' · L ' . number_format($monto, 2, '.', ''));
        return ['IdPago' => $id, 'Numero' => $num['Texto'], 'Monto' => $monto];
    }

    public static function anularPago(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (self::largo($motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT IdCuentaPagar, Serie, NoPago, Monto, Estado FROM PagoProveedor WHERE IdEmpresa = :e AND IdPago = :p FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':p' => $id]);
            $g = $st->fetch();
            if (!$g) {
                throw self::error('Pago no encontrado.', 404);
            }
            if ($g['Estado'] !== 'VIGENTE') {
                throw self::error('El pago ya está anulado.');
            }
            $c = self::cuenta($pdo, $idEmpresa, (int) $g['IdCuentaPagar'], true);
            $num = $g['Serie'] . '-' . sprintf('%06d', $g['NoPago']);
            $now = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE MovimientoContable SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = :n, IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdPagoProveedor = :p AND Estado = 'VIGENTE'")
                ->execute([':m' => self::cortar('Anulación del pago ' . $num . ': ' . $motivo, 255), ':n' => $now, ':u' => $idUsuario, ':e' => $idEmpresa, ':p' => $id]);
            $pdo->prepare("UPDATE PagoProveedor SET Estado = 'ANULADO', MotivoAnulacion = :m, IdUsuarioAnula = :u, anulado_at = :n WHERE IdEmpresa = :e AND IdPago = :p")
                ->execute([':m' => $motivo, ':u' => $idUsuario, ':n' => $now, ':e' => $idEmpresa, ':p' => $id]);
            self::sincronizarEstado($pdo, $idEmpresa, $c, $c['MontoTotal'] === null ? null : (float) $c['MontoTotal']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CXP_PAGO_ANULAR', 'PagoProveedor', $id, $num . ' · L ' . number_format((float) $g['Monto'], 2, '.', '') . ' · ' . $motivo);
    }

    public static function comprobante(int $idPago, int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT g.IdPago, g.IdCuentaPagar, g.Serie, g.NoPago, g.Fecha, g.Monto, g.MetodoPago, g.Referencia, g.Observacion, g.Estado, g.MotivoAnulacion, g.anulado_at, g.created_at AS FechaEmision,
                    (g.ComprobanteRuta IS NOT NULL) AS TieneVoucher, pv.Nombre AS Proveedor, pv.Identificacion, pv.Telefono, cb.Nombre AS Caja, u.Nombre AS Usuario,
                    c.Descripcion AS Cuenta, c.MontoTotal, pr.Nombre AS Proyecto, et.Nombre AS Etapa,
                    em.Nombre AS Empresa, em.RazonSocial, em.RTN, em.Direccion AS EmpDireccion, em.Telefonos AS EmpTelefonos, em.Correo AS EmpCorreo, em.Logo AS EmpLogo
               FROM PagoProveedor g
               JOIN CuentaPagar c ON c.IdEmpresa = g.IdEmpresa AND c.IdCuentaPagar = g.IdCuentaPagar
               JOIN Proveedor pv ON pv.IdEmpresa = g.IdEmpresa AND pv.IdProveedor = g.IdProveedor
               JOIN Proyecto pr ON pr.IdEmpresa = c.IdEmpresa AND pr.IdProyecto = c.IdProyecto
               JOIN Etapa et ON et.IdEmpresa = c.IdEmpresa AND et.IdEtapa = c.IdEtapa
               JOIN Empresa em ON em.IdEmpresa = g.IdEmpresa
               LEFT JOIN CajaBanco cb ON cb.IdEmpresa = g.IdEmpresa AND cb.IdCajaBanco = g.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = g.IdEmpresa AND u.IdUsuario = g.IdUsuario
              WHERE g.IdEmpresa = :e AND g.IdPago = :p"
        );
        $st->execute([':e' => $idEmpresa, ':p' => $idPago]);
        $r = $st->fetch();
        if (!$r) {
            throw self::error('Pago no encontrado.', 404);
        }
        $r['Monto'] = (float) $r['Monto'];
        $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoPago']);
        $r['Pagado'] = self::pagado($pdo, $idEmpresa, (int) $r['IdCuentaPagar']);
        $r['Saldo'] = $r['MontoTotal'] === null ? null : round((float) $r['MontoTotal'] - $r['Pagado'], 2);
        return $r;
    }
}
