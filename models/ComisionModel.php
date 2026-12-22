<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/PagoModel.php';

class ComisionModel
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
            error_log('[ComisionModel] bitácora: ' . $e->getMessage());
        }
    }

    private static function carpeta(): string
    {
        $c = __DIR__ . '/../media/comisiones';
        if (!is_dir($c) && !@mkdir($c, 0755, true) && !is_dir($c)) {
            throw new RuntimeException('No se pudo crear la carpeta media/comisiones.');
        }
        if (!is_writable($c)) {
            throw new RuntimeException('La carpeta media/comisiones no tiene permiso de escritura.');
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
        $nombre = 'comision_' . $idEmpresa . '_' . preg_replace('/[^A-Za-z0-9]+/', '', $numero) . '_' . bin2hex(random_bytes(8)) . '.' . $t[0];
        $destino = $dir . '/' . $nombre;
        if (!@move_uploaded_file($tmp, $destino) && !@copy($tmp, $destino)) {
            throw new RuntimeException('No se pudo guardar el voucher en media/comisiones.');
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
        if ($nombre === null || !preg_match('/^comision_\d+_[A-Za-z0-9]+_[a-f0-9]{16}\.(pdf|jpg|png)$/', $nombre)) {
            return null;
        }
        return __DIR__ . '/../media/comisiones/' . $nombre;
    }

    public static function voucher(int $idEmpresa, int $idPago): array
    {
        $st = self::pdo()->prepare('SELECT ComprobanteRuta FROM PagoComision WHERE IdEmpresa = :e AND IdPago = :p');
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
            $st = $pdo->prepare('SELECT Serie, NoPago, Estado, ComprobanteRuta FROM PagoComision WHERE IdEmpresa = :e AND IdPago = :p FOR UPDATE');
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
            $pdo->prepare('UPDATE PagoComision SET ComprobanteRuta = :c WHERE IdEmpresa = :e AND IdPago = :p')->execute([':c' => $nombre, ':e' => $idEmpresa, ':p' => $idPago]);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'COMISION_VOUCHER', 'PagoComision', $idPago, $num . ' · ' . $nombre);
    }

    public static function metodos(): array
    {
        return self::METODOS;
    }

    public static function cajasActivas(int $idEmpresa): array
    {
        return PagoModel::cajasActivas($idEmpresa);
    }

    public static function listar(int $idEmpresa, string $q, string $estado, bool $soloConSaldo): array
    {
        $w = 'v.IdEmpresa = :e AND v.deleted_at IS NULL';
        $p = [':e' => $idEmpresa];
        if ($estado === 'ACTIVO') {
            $w .= ' AND v.Activo = 1';
        } elseif ($estado === 'INACTIVO') {
            $w .= ' AND v.Activo = 0';
        }
        $q = trim($q);
        if ($q !== '') {
            $w .= ' AND (v.Nombre LIKE :q OR REPLACE(v.Identificacion, "-", "") LIKE :qi OR v.Telefono LIKE :q)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
            $p[':qi'] = '%' . addcslashes(str_replace('-', '', $q), '%_\\') . '%';
        }
        $st = self::pdo()->prepare(
            "SELECT v.IdVendedor, v.Nombre, v.Identificacion, v.Telefono, v.Observacion, v.Activo,
                    COALESCE((SELECT SUM(c.Monto) FROM ComisionVenta c WHERE c.IdEmpresa = v.IdEmpresa AND c.IdVendedor = v.IdVendedor AND c.Estado = 'VIGENTE'), 0) AS Comisiones,
                    COALESCE((SELECT SUM(g.Monto) FROM PagoComision g WHERE g.IdEmpresa = v.IdEmpresa AND g.IdVendedor = v.IdVendedor AND g.Estado = 'VIGENTE'), 0) AS Pagado,
                    (SELECT MAX(g.Fecha) FROM PagoComision g WHERE g.IdEmpresa = v.IdEmpresa AND g.IdVendedor = v.IdVendedor AND g.Estado = 'VIGENTE') AS UltimoPago
               FROM Vendedor v WHERE $w ORDER BY v.Nombre LIMIT 500"
        );
        $st->execute($p);
        $tot = ['comisiones' => 0.0, 'pagado' => 0.0, 'saldo' => 0.0, 'conSaldo' => 0];
        $data = [];
        foreach ($st->fetchAll() as $r) {
            $r['IdVendedor'] = (int) $r['IdVendedor'];
            $r['Activo'] = (int) $r['Activo'];
            $r['Comisiones'] = round((float) $r['Comisiones'], 2);
            $r['Pagado'] = round((float) $r['Pagado'], 2);
            $r['Saldo'] = round($r['Comisiones'] - $r['Pagado'], 2);
            $tot['comisiones'] += $r['Comisiones'];
            $tot['pagado'] += $r['Pagado'];
            $tot['saldo'] += $r['Saldo'];
            if ($r['Saldo'] > 0.004) {
                $tot['conSaldo']++;
            }
            if ($soloConSaldo && $r['Saldo'] <= 0.004) {
                continue;
            }
            $data[] = $r;
        }
        foreach (['comisiones', 'pagado', 'saldo'] as $k) {
            $tot[$k] = round($tot[$k], 2);
        }
        return ['data' => $data, 'resumen' => $tot];
    }

    public static function guardarVendedor(int $idEmpresa, int $idUsuario, int $id, array $d): int
    {
        $nombre = self::limpiar($d['nombre'] ?? '', 120);
        if (self::largo($nombre) < 3) {
            throw self::error('Escriba el nombre del vendedor (mínimo 3 caracteres).');
        }
        $ident = self::limpiar($d['identificacion'] ?? '', 30);
        $tel = self::limpiar($d['telefono'] ?? '', 30);
        $obs = self::limpiar($d['observacion'] ?? '', 255);
        $pdo = self::pdo();
        try {
            if ($id > 0) {
                $st = $pdo->prepare('SELECT IdVendedor FROM Vendedor WHERE IdEmpresa = :e AND IdVendedor = :v AND deleted_at IS NULL');
                $st->execute([':e' => $idEmpresa, ':v' => $id]);
                if (!$st->fetch()) {
                    throw self::error('Vendedor no encontrado.', 404);
                }
                $pdo->prepare('UPDATE Vendedor SET Nombre = :n, Identificacion = :i, Telefono = :t, Observacion = :o WHERE IdEmpresa = :e AND IdVendedor = :v')
                    ->execute([':n' => $nombre, ':i' => $ident !== '' ? $ident : null, ':t' => $tel !== '' ? $tel : null, ':o' => $obs !== '' ? $obs : null, ':e' => $idEmpresa, ':v' => $id]);
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'VENDEDOR_EDITAR', 'Vendedor', $id, $nombre);
                return $id;
            }
            $pdo->prepare('INSERT INTO Vendedor (IdEmpresa, Nombre, Identificacion, Telefono, Observacion) VALUES (:e, :n, :i, :t, :o)')
                ->execute([':e' => $idEmpresa, ':n' => $nombre, ':i' => $ident !== '' ? $ident : null, ':t' => $tel !== '' ? $tel : null, ':o' => $obs !== '' ? $obs : null]);
            $nuevo = (int) $pdo->lastInsertId();
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'VENDEDOR_CREAR', 'Vendedor', $nuevo, $nombre);
            return $nuevo;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'uq_vendedor_ident') !== false) {
                throw self::error('Ya existe un vendedor con esa identidad.');
            }
            throw $e;
        }
    }

    public static function activarVendedor(int $idEmpresa, int $idUsuario, int $id, bool $activo): void
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('UPDATE Vendedor SET Activo = :a WHERE IdEmpresa = :e AND IdVendedor = :v AND deleted_at IS NULL');
        $st->execute([':a' => $activo ? 1 : 0, ':e' => $idEmpresa, ':v' => $id]);
        $ex = $pdo->prepare('SELECT 1 FROM Vendedor WHERE IdEmpresa = :e AND IdVendedor = :v AND deleted_at IS NULL');
        $ex->execute([':e' => $idEmpresa, ':v' => $id]);
        if (!$ex->fetch()) {
            throw self::error('Vendedor no encontrado.', 404);
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, $activo ? 'VENDEDOR_ACTIVAR' : 'VENDEDOR_DESACTIVAR', 'Vendedor', $id, '');
    }

    private static function vendedor(PDO $pdo, int $idEmpresa, int $id, bool $bloquear, bool $exigirActivo): array
    {
        $st = $pdo->prepare('SELECT IdVendedor, Nombre, Identificacion, Telefono, Activo FROM Vendedor WHERE IdEmpresa = :e AND IdVendedor = :v AND deleted_at IS NULL' . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $idEmpresa, ':v' => $id]);
        $v = $st->fetch();
        if (!$v) {
            throw self::error('Vendedor no encontrado.', 404);
        }
        if ($exigirActivo && !$v['Activo']) {
            throw self::error('El vendedor está inactivo.');
        }
        return $v;
    }

    private static function saldo(PDO $pdo, int $idEmpresa, int $idVendedor): array
    {
        $st = $pdo->prepare(
            "SELECT COALESCE((SELECT SUM(Monto) FROM ComisionVenta WHERE IdEmpresa = :e AND IdVendedor = :v AND Estado = 'VIGENTE'), 0),
                    COALESCE((SELECT SUM(Monto) FROM PagoComision WHERE IdEmpresa = :e2 AND IdVendedor = :v2 AND Estado = 'VIGENTE'), 0)"
        );
        $st->execute([':e' => $idEmpresa, ':v' => $idVendedor, ':e2' => $idEmpresa, ':v2' => $idVendedor]);
        $f = $st->fetch(PDO::FETCH_NUM);
        $c = round((float) $f[0], 2);
        $p = round((float) $f[1], 2);
        return ['comisiones' => $c, 'pagado' => $p, 'saldo' => round($c - $p, 2)];
    }

    public static function ficha(int $idEmpresa, int $idVendedor): array
    {
        $pdo = self::pdo();
        $v = self::vendedor($pdo, $idEmpresa, $idVendedor, false, false);
        $v['IdVendedor'] = (int) $v['IdVendedor'];
        $st = $pdo->prepare(
            "SELECT c.IdComision, c.Fecha, c.Descripcion, c.Monto, c.Estado, c.MotivoAnulacion, c.created_at, u.Nombre AS Usuario
               FROM ComisionVenta c LEFT JOIN Usuario u ON u.IdEmpresa = c.IdEmpresa AND u.IdUsuario = c.IdUsuario
              WHERE c.IdEmpresa = :e AND c.IdVendedor = :v ORDER BY c.Fecha DESC, c.IdComision DESC LIMIT 300"
        );
        $st->execute([':e' => $idEmpresa, ':v' => $idVendedor]);
        $comisiones = array_map(function ($r) {
            $r['IdComision'] = (int) $r['IdComision'];
            $r['Monto'] = (float) $r['Monto'];
            return $r;
        }, $st->fetchAll());
        $st = $pdo->prepare(
            "SELECT g.IdPago, g.Serie, g.NoPago, g.Fecha, g.Monto, g.MetodoPago, g.Referencia, g.Observacion, g.Estado, g.MotivoAnulacion, (g.ComprobanteRuta IS NOT NULL) AS TieneVoucher, cb.Nombre AS Caja, u.Nombre AS Usuario
               FROM PagoComision g LEFT JOIN CajaBanco cb ON cb.IdEmpresa = g.IdEmpresa AND cb.IdCajaBanco = g.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = g.IdEmpresa AND u.IdUsuario = g.IdUsuario
              WHERE g.IdEmpresa = :e AND g.IdVendedor = :v ORDER BY g.Fecha DESC, g.IdPago DESC LIMIT 300"
        );
        $st->execute([':e' => $idEmpresa, ':v' => $idVendedor]);
        $pagos = array_map(function ($r) {
            $r['IdPago'] = (int) $r['IdPago'];
            $r['Monto'] = (float) $r['Monto'];
            $r['TieneVoucher'] = (int) $r['TieneVoucher'];
            $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoPago']);
            return $r;
        }, $st->fetchAll());
        return ['vendedor' => $v, 'comisiones' => $comisiones, 'pagos' => $pagos, 'saldo' => self::saldo($pdo, $idEmpresa, $idVendedor)];
    }

    public static function crearComision(int $idEmpresa, int $idUsuario, int $idVendedor, array $d): int
    {
        $monto = self::monto($d['monto'] ?? '');
        $hoy = date('Y-m-d');
        $fecha = trim((string) ($d['fecha'] ?? '')) ?: $hoy;
        if (!self::fechaValida($fecha) || $fecha > $hoy) {
            throw self::error('La fecha no es válida ni puede ser futura.');
        }
        $desc = self::limpiar($d['descripcion'] ?? '', 255);
        if (self::largo($desc) < 3) {
            throw self::error('Describa la venta (por ejemplo: Lote 12, bloque A, cliente Juan Pérez).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            self::vendedor($pdo, $idEmpresa, $idVendedor, true, true);
            $pdo->prepare('INSERT INTO ComisionVenta (IdEmpresa, IdVendedor, Fecha, Descripcion, Monto, IdUsuario) VALUES (:e, :v, :f, :d, :m, :u)')
                ->execute([':e' => $idEmpresa, ':v' => $idVendedor, ':f' => $fecha, ':d' => $desc, ':m' => $monto, ':u' => $idUsuario]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'COMISION_CREAR', 'ComisionVenta', $id, 'L ' . number_format($monto, 2, '.', '') . ' · ' . $desc);
        return $id;
    }

    public static function anularComision(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (self::largo($motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT IdVendedor, Monto, Estado, Descripcion FROM ComisionVenta WHERE IdEmpresa = :e AND IdComision = :c FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':c' => $id]);
            $c = $st->fetch();
            if (!$c) {
                throw self::error('Comisión no encontrada.', 404);
            }
            if ($c['Estado'] !== 'VIGENTE') {
                throw self::error('La comisión ya está anulada.');
            }
            self::vendedor($pdo, $idEmpresa, (int) $c['IdVendedor'], true, false);
            $s = self::saldo($pdo, $idEmpresa, (int) $c['IdVendedor']);
            if ($s['saldo'] - (float) $c['Monto'] < -0.004) {
                throw self::error('No se puede anular: el vendedor ya recibió pagos que cubren esta comisión. Anule primero el pago correspondiente.');
            }
            $pdo->prepare("UPDATE ComisionVenta SET Estado = 'ANULADA', MotivoAnulacion = :m, IdUsuarioAnula = :u, anulado_at = :n WHERE IdEmpresa = :e AND IdComision = :c")
                ->execute([':m' => $motivo, ':u' => $idUsuario, ':n' => date('Y-m-d H:i:s'), ':e' => $idEmpresa, ':c' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'COMISION_ANULAR', 'ComisionVenta', $id, 'L ' . number_format((float) $c['Monto'], 2, '.', '') . ' · ' . $c['Descripcion'] . ' · ' . $motivo);
    }

    private static function cuentaComisiones(PDO $pdo, int $idEmpresa): int
    {
        $st = $pdo->prepare("SELECT IdCuenta FROM CuentaContable WHERE IdEmpresa = :e AND Codigo = '2.05' AND Activa = 1 AND AceptaMovimientos = 1");
        $st->execute([':e' => $idEmpresa]);
        $id = $st->fetchColumn();
        if (!$id) {
            throw self::error('Falta o está inactiva la cuenta 2.05 (Comisiones de ventas) en el plan de cuentas. Ejecute el parche 02o.');
        }
        return (int) $id;
    }

    private static function numero(PDO $pdo, int $idEmpresa): array
    {
        $pdo->prepare("INSERT IGNORE INTO SecuenciaDocumento (IdEmpresa, Tipo, Serie, Actual) VALUES (:e, 'COMISION', 'CP', 0)")->execute([':e' => $idEmpresa]);
        $st = $pdo->prepare("SELECT Actual FROM SecuenciaDocumento WHERE IdEmpresa = :e AND Tipo = 'COMISION' AND Serie = 'CP' FOR UPDATE");
        $st->execute([':e' => $idEmpresa]);
        $n = (int) $st->fetchColumn() + 1;
        $ex = $pdo->prepare("SELECT 1 FROM PagoComision WHERE IdEmpresa = :e AND Serie = 'CP' AND NoPago = :n");
        do {
            $ex->execute([':e' => $idEmpresa, ':n' => $n]);
            $existe = (bool) $ex->fetch();
            if ($existe) {
                $n++;
            }
        } while ($existe);
        $pdo->prepare("UPDATE SecuenciaDocumento SET Actual = :a WHERE IdEmpresa = :e AND Tipo = 'COMISION' AND Serie = 'CP'")->execute([':a' => $n, ':e' => $idEmpresa]);
        return ['Serie' => 'CP', 'No' => $n, 'Texto' => 'CP-' . sprintf('%06d', $n)];
    }

    public static function pagar(int $idEmpresa, int $idUsuario, int $idVendedor, array $d): array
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
            $v = self::vendedor($pdo, $idEmpresa, $idVendedor, true, true);
            $s = self::saldo($pdo, $idEmpresa, $idVendedor);
            if ($monto > $s['saldo'] + 0.004) {
                throw self::error('El pago (L ' . number_format($monto, 2) . ') supera lo que se le debe al vendedor (L ' . number_format(max(0, $s['saldo']), 2) . ').');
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
            $cuenta = self::cuentaComisiones($pdo, $idEmpresa);
            $num = self::numero($pdo, $idEmpresa);
            $nombre = $tmp !== '' ? self::guardarVoucher($tmp, $idEmpresa, $num['Texto']) : null;
            $pdo->prepare(
                'INSERT INTO PagoComision (IdEmpresa, IdVendedor, Serie, NoPago, Fecha, Monto, MetodoPago, IdCajaBanco, Referencia, ComprobanteRuta, Observacion, IdUsuario)
                 VALUES (:e, :v, :s, :n, :f, :m, :me, :cj, :re, :cr, :ob, :u)'
            )->execute([
                ':e' => $idEmpresa,
                ':v' => $idVendedor,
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
                "INSERT INTO MovimientoContable (IdEmpresa, IdCuenta, TipoMovimiento, Fecha, Concepto, Proveedor, Monto, MetodoPago, IdCajaBanco, Referencia, IdPagoComision, IdUsuario)
                 VALUES (:e, :cu, 'GASTO', :f, :co, :pr, :m, :me, :cj, :re, :p, :u)"
            )->execute([
                ':e' => $idEmpresa,
                ':cu' => $cuenta,
                ':f' => $fecha,
                ':co' => 'Pago de comisión ' . $num['Texto'] . ' · ' . $v['Nombre'],
                ':pr' => self::cortar($v['Nombre'], 100),
                ':m' => $monto,
                ':me' => $metodo,
                ':cj' => $idCaja,
                ':re' => $ref !== '' ? $ref : null,
                ':p' => $id,
                ':u' => $idUsuario,
            ]);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'COMISION_PAGAR', 'PagoComision', $id, $num['Texto'] . ' · ' . $v['Nombre'] . ' · L ' . number_format($monto, 2, '.', ''));
        return ['IdPago' => $id, 'Numero' => $num['Texto'], 'Monto' => $monto, 'Saldo' => round($s['saldo'] - $monto, 2)];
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
            $st = $pdo->prepare('SELECT IdVendedor, Serie, NoPago, Monto, Estado FROM PagoComision WHERE IdEmpresa = :e AND IdPago = :p FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':p' => $id]);
            $g = $st->fetch();
            if (!$g) {
                throw self::error('Pago no encontrado.', 404);
            }
            if ($g['Estado'] !== 'VIGENTE') {
                throw self::error('El pago ya está anulado.');
            }
            $num = $g['Serie'] . '-' . sprintf('%06d', $g['NoPago']);
            $now = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE MovimientoContable SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = :n, IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdPagoComision = :p AND Estado = 'VIGENTE'")
                ->execute([':m' => self::cortar('Anulación del pago ' . $num . ': ' . $motivo, 255), ':n' => $now, ':u' => $idUsuario, ':e' => $idEmpresa, ':p' => $id]);
            $pdo->prepare("UPDATE PagoComision SET Estado = 'ANULADO', MotivoAnulacion = :m, IdUsuarioAnula = :u, anulado_at = :n WHERE IdEmpresa = :e AND IdPago = :p")
                ->execute([':m' => $motivo, ':u' => $idUsuario, ':n' => $now, ':e' => $idEmpresa, ':p' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'COMISION_PAGO_ANULAR', 'PagoComision', $id, $num . ' · L ' . number_format((float) $g['Monto'], 2, '.', '') . ' · ' . $motivo);
    }

    public static function comprobante(int $idPago, int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT g.IdPago, g.IdVendedor, g.Serie, g.NoPago, g.Fecha, g.Monto, g.MetodoPago, g.Referencia, g.Observacion, g.Estado, g.MotivoAnulacion, g.anulado_at, g.created_at AS FechaEmision,
                    (g.ComprobanteRuta IS NOT NULL) AS TieneVoucher, v.Nombre AS Vendedor, v.Identificacion, v.Telefono, cb.Nombre AS Caja, u.Nombre AS Usuario,
                    em.Nombre AS Empresa, em.RazonSocial, em.RTN, em.Direccion AS EmpDireccion, em.Telefonos AS EmpTelefonos, em.Correo AS EmpCorreo, em.Logo AS EmpLogo
               FROM PagoComision g
               JOIN Vendedor v ON v.IdEmpresa = g.IdEmpresa AND v.IdVendedor = g.IdVendedor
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
        $st = $pdo->prepare(
            "SELECT COALESCE((SELECT SUM(Monto) FROM ComisionVenta WHERE IdEmpresa = :e AND IdVendedor = :v AND Estado = 'VIGENTE' AND created_at <= :t), 0)
                  - COALESCE((SELECT SUM(Monto) FROM PagoComision WHERE IdEmpresa = :e2 AND IdVendedor = :v2 AND Estado = 'VIGENTE' AND IdPago <= :p), 0)"
        );
        $st->execute([':e' => $idEmpresa, ':v' => (int) $r['IdVendedor'], ':t' => $r['FechaEmision'], ':e2' => $idEmpresa, ':v2' => (int) $r['IdVendedor'], ':p' => $idPago]);
        $r['SaldoDespues'] = round((float) $st->fetchColumn(), 2);
        $r['SaldoActual'] = self::saldo($pdo, $idEmpresa, (int) $r['IdVendedor'])['saldo'];
        return $r;
    }
}
