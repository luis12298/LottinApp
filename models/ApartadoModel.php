<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/PagoModel.php';

class ApartadoModel
{
    private const METODOS = ['EFECTIVO', 'TRANSFERENCIA', 'CHEQUE', 'DEPOSITO', 'TARJETA', 'OTRO'];
    private const REQUIEREN_VOUCHER = ['TRANSFERENCIA', 'DEPOSITO'];
    private const MAX_VOUCHER = 10485760;
    private const DIAS_DEFECTO = 15;
    private const LIMITE = 100;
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

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'Apartado', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[ApartadoModel] bitácora: ' . $e->getMessage());
        }
    }

    private static function carpeta(): string
    {
        $c = __DIR__ . '/../media/apartados';
        if (!is_dir($c) && !@mkdir($c, 0755, true) && !is_dir($c)) {
            throw new RuntimeException('No se pudo crear la carpeta media/apartados.');
        }
        if (!is_writable($c)) {
            throw new RuntimeException('La carpeta media/apartados no tiene permiso de escritura.');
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
        $nombre = 'apartado_' . $idEmpresa . '_' . preg_replace('/[^A-Za-z0-9]+/', '', $numero) . '_' . bin2hex(random_bytes(8)) . '.' . $t[0];
        $destino = $dir . '/' . $nombre;
        if (!@move_uploaded_file($tmp, $destino) && !@copy($tmp, $destino)) {
            throw new RuntimeException('No se pudo guardar el voucher en media/apartados.');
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
        if ($nombre === null || !preg_match('/^apartado_\d+_[A-Za-z0-9]+_[a-f0-9]{16}\.(pdf|jpg|png)$/', $nombre)) {
            return null;
        }
        return __DIR__ . '/../media/apartados/' . $nombre;
    }

    public static function voucher(int $idEmpresa, int $idApartado): array
    {
        $st = self::pdo()->prepare('SELECT ComprobanteRuta FROM Apartado WHERE IdEmpresa = :e AND IdApartado = :a');
        $st->execute([':e' => $idEmpresa, ':a' => $idApartado]);
        $nombre = $st->fetchColumn();
        $ruta = $nombre ? self::rutaVoucher((string) $nombre) : null;
        if ($ruta === null || !is_file($ruta)) {
            throw self::error('Este apartado no tiene voucher archivado.', 404);
        }
        $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        return ['ruta' => $ruta, 'nombre' => (string) $nombre, 'mime' => $ext === 'pdf' ? 'application/pdf' : ($ext === 'png' ? 'image/png' : 'image/jpeg'), 'tam' => (int) filesize($ruta)];
    }

    public static function subirVoucher(int $idEmpresa, int $idUsuario, int $idApartado, string $tmp): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT Serie, NoApartado, Estado, ComprobanteRuta FROM Apartado WHERE IdEmpresa = :e AND IdApartado = :a FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':a' => $idApartado]);
            $r = $st->fetch();
            if (!$r) {
                throw self::error('Apartado no encontrado.', 404);
            }
            if (!in_array($r['Estado'], ['VIGENTE', 'CONTRATADO'], true)) {
                throw self::error('El apartado está cerrado.');
            }
            if ($r['ComprobanteRuta']) {
                throw self::error('El apartado ya tiene voucher archivado; no se reemplaza.');
            }
            $num = $r['Serie'] . '-' . sprintf('%06d', $r['NoApartado']);
            $nombre = self::guardarVoucher($tmp, $idEmpresa, $num);
            $pdo->prepare('UPDATE Apartado SET ComprobanteRuta = :c WHERE IdEmpresa = :e AND IdApartado = :a')->execute([':c' => $nombre, ':e' => $idEmpresa, ':a' => $idApartado]);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'APARTADO_VOUCHER', $idApartado, $num . ' · ' . $nombre);
    }

    public static function metodos(): array
    {
        return self::METODOS;
    }

    public static function diasDefecto(): int
    {
        return self::DIAS_DEFECTO;
    }

    public static function cajasActivas(int $idEmpresa): array
    {
        return PagoModel::cajasActivas($idEmpresa);
    }

    public static function buscarInmuebles(int $idEmpresa, string $q): array
    {
        $w = "i.IdEmpresa = :e AND i.deleted_at IS NULL AND et.deleted_at IS NULL AND et.Estado = 'ACTIVA' AND pr.deleted_at IS NULL
              AND i.EstadoComercial = 'DISPONIBLE' AND i.SituacionAdmin = 'DISPONIBLE'
              AND NOT EXISTS (SELECT 1 FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.IdInmueble = i.IdInmueble AND c.Estado IN ('BORRADOR','ACTIVO','PAGADO') AND c.deleted_at IS NULL)
              AND NOT EXISTS (SELECT 1 FROM Apartado a WHERE a.IdEmpresa = i.IdEmpresa AND a.IdInmueble = i.IdInmueble AND a.Estado = 'VIGENTE')";
        $p = [':e' => $idEmpresa];
        $q = trim($q);
        if ($q !== '') {
            $w .= ' AND (i.Codigo LIKE :q OR i.Bloque LIKE :q OR et.Nombre LIKE :q OR pr.Nombre LIKE :q)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $st = self::pdo()->prepare(
            "SELECT i.IdInmueble, i.Codigo, i.Bloque, i.TipoInmueble, i.PrecioVenta, pr.Nombre AS Proyecto, et.Nombre AS Etapa
               FROM Inmueble i
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
              WHERE $w ORDER BY pr.Nombre, et.Nombre, i.Bloque, i.Codigo LIMIT 30"
        );
        $st->execute($p);
        return array_map(function ($r) {
            $r['IdInmueble'] = (int) $r['IdInmueble'];
            $r['PrecioVenta'] = (float) $r['PrecioVenta'];
            return $r;
        }, $st->fetchAll());
    }

    public static function buscarClientes(int $idEmpresa, string $q): array
    {
        require_once __DIR__ . '/ContratoModel.php';
        return ContratoModel::buscarClientes($idEmpresa, trim($q));
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $hoy = date('Y-m-d');
        $w = 'a.IdEmpresa = :e';
        $p = [':e' => $idEmpresa];
        $estado = strtoupper(trim((string) ($f['estado'] ?? 'VIGENTE')));
        if ($estado === 'VENCIDO') {
            $w .= " AND a.Estado = 'VIGENTE' AND a.FechaLimite IS NOT NULL AND a.FechaLimite < '$hoy'";
        } elseif ($estado === 'POR_VENCER') {
            $lim = date('Y-m-d', strtotime('+3 days'));
            $w .= " AND a.Estado = 'VIGENTE' AND a.FechaLimite IS NOT NULL AND a.FechaLimite >= '$hoy' AND a.FechaLimite <= '$lim'";
        } elseif (in_array($estado, ['VIGENTE', 'CONTRATADO', 'CANCELADO', 'ANULADO'], true)) {
            $w .= ' AND a.Estado = :es';
            $p[':es'] = $estado;
        }
        $desde = trim((string) ($f['desde'] ?? ''));
        $hasta = trim((string) ($f['hasta'] ?? ''));
        if ($desde !== '' && self::fechaValida($desde)) {
            $w .= ' AND a.FechaApartado >= :d';
            $p[':d'] = $desde;
        }
        if ($hasta !== '' && self::fechaValida($hasta)) {
            $w .= ' AND a.FechaApartado <= :h';
            $p[':h'] = $hasta;
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $w .= " AND (CONCAT(cl.Nombres, ' ', cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, '-', '') LIKE :qi OR i.Codigo LIKE :q OR CONCAT(a.Serie, '-', LPAD(a.NoApartado, 6, '0')) LIKE :q OR a.Referencia LIKE :q)";
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
            $p[':qi'] = '%' . addcslashes(str_replace('-', '', $q), '%_\\') . '%';
        }
        $sql = "FROM Apartado a
                JOIN Cliente cl ON cl.IdEmpresa = a.IdEmpresa AND cl.IdCliente = a.IdCliente
                JOIN Inmueble i ON i.IdEmpresa = a.IdEmpresa AND i.IdInmueble = a.IdInmueble
                JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
                JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
                LEFT JOIN Contrato c ON c.IdEmpresa = a.IdEmpresa AND c.IdContrato = a.IdContrato
                WHERE $w";
        $pdo = self::pdo();
        $st = $pdo->prepare("SELECT a.IdApartado, a.Serie, a.NoApartado, a.FechaApartado, a.FechaLimite, a.Monto, a.MetodoPago, a.Estado, a.MotivoCierre, (a.ComprobanteRuta IS NOT NULL) AS TieneVoucher,
                    a.IdCliente, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono,
                    i.IdInmueble, i.Codigo, i.Bloque, i.TipoInmueble, i.PrecioVenta, et.Nombre AS Etapa, pr.Nombre AS Proyecto,
                    a.IdContrato, c.NoContrato
               $sql ORDER BY (a.Estado = 'VIGENTE') DESC, a.FechaLimite IS NULL, a.FechaLimite, a.IdApartado DESC LIMIT " . self::LIMITE);
        $st->execute($p);
        $filas = array_map(function ($r) use ($hoy) {
            $r['IdApartado'] = (int) $r['IdApartado'];
            $r['IdCliente'] = (int) $r['IdCliente'];
            $r['IdInmueble'] = (int) $r['IdInmueble'];
            $r['Monto'] = (float) $r['Monto'];
            $r['PrecioVenta'] = (float) $r['PrecioVenta'];
            $r['TieneVoucher'] = (int) $r['TieneVoucher'];
            $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoApartado']);
            $r['DiasRestantes'] = null;
            $r['Vencido'] = false;
            if ($r['Estado'] === 'VIGENTE' && $r['FechaLimite']) {
                $dif = (int) (new DateTime($hoy))->diff(new DateTime($r['FechaLimite']))->format('%r%a');
                $r['DiasRestantes'] = $dif;
                $r['Vencido'] = $dif < 0;
            }
            return $r;
        }, $st->fetchAll());

        $st = $pdo->prepare(
            "SELECT COALESCE(SUM(Estado = 'VIGENTE'), 0) AS Vigentes, COALESCE(SUM(Estado = 'VIGENTE' AND FechaLimite IS NOT NULL AND FechaLimite < '$hoy'), 0) AS Vencidos,
                    COALESCE(SUM(CASE WHEN Estado = 'VIGENTE' THEN Monto ELSE 0 END), 0) AS MontoVigente,
                    COALESCE(SUM(CASE WHEN Estado = 'CANCELADO' THEN Monto ELSE 0 END), 0) AS MontoRetenido,
                    COALESCE(SUM(Estado = 'CONTRATADO'), 0) AS Contratados
               FROM Apartado WHERE IdEmpresa = :e"
        );
        $st->execute([':e' => $idEmpresa]);
        $k = $st->fetch();
        return ['data' => $filas, 'kpi' => [
            'vigentes' => (int) $k['Vigentes'],
            'vencidos' => (int) $k['Vencidos'],
            'contratados' => (int) $k['Contratados'],
            'montoVigente' => round((float) $k['MontoVigente'], 2),
            'montoRetenido' => round((float) $k['MontoRetenido'], 2),
        ], 'limite' => self::LIMITE];
    }

    private static function cuentaApartados(PDO $pdo, int $idEmpresa): int
    {
        $st = $pdo->prepare("SELECT IdCuenta FROM CuentaContable WHERE IdEmpresa = :e AND Codigo = '1.06' AND Activa = 1 AND AceptaMovimientos = 1");
        $st->execute([':e' => $idEmpresa]);
        $id = $st->fetchColumn();
        if (!$id) {
            throw self::error('Falta o está inactiva la cuenta 1.06 (Apartados de inmuebles) en el plan de cuentas. Ejecute el parche 02n.');
        }
        return (int) $id;
    }

    private static function numero(PDO $pdo, int $idEmpresa): array
    {
        $pdo->prepare("INSERT IGNORE INTO SecuenciaDocumento (IdEmpresa, Tipo, Serie, Actual) VALUES (:e, 'APARTADO', 'AP', 0)")->execute([':e' => $idEmpresa]);
        $st = $pdo->prepare("SELECT Actual FROM SecuenciaDocumento WHERE IdEmpresa = :e AND Tipo = 'APARTADO' AND Serie = 'AP' FOR UPDATE");
        $st->execute([':e' => $idEmpresa]);
        $n = (int) $st->fetchColumn() + 1;
        $ex = $pdo->prepare("SELECT 1 FROM Apartado WHERE IdEmpresa = :e AND Serie = 'AP' AND NoApartado = :n");
        do {
            $ex->execute([':e' => $idEmpresa, ':n' => $n]);
            $existe = (bool) $ex->fetch();
            if ($existe) {
                $n++;
            }
        } while ($existe);
        $pdo->prepare("UPDATE SecuenciaDocumento SET Actual = :a WHERE IdEmpresa = :e AND Tipo = 'APARTADO' AND Serie = 'AP'")->execute([':a' => $n, ':e' => $idEmpresa]);
        return ['Serie' => 'AP', 'No' => $n, 'Texto' => 'AP-' . sprintf('%06d', $n)];
    }

    public static function crear(int $idEmpresa, int $idUsuario, array $d): array
    {
        $monto = str_replace(',', '', trim((string) ($d['monto'] ?? '')));
        if ($monto === '' || !is_numeric($monto) || (float) $monto <= 0 || (float) $monto > 9999999999999.99) {
            throw self::error('El monto del apartado debe ser mayor que cero.');
        }
        $monto = round((float) $monto, 2);
        $hoy = date('Y-m-d');
        $fecha = trim((string) ($d['fecha'] ?? '')) ?: $hoy;
        if (!self::fechaValida($fecha) || $fecha > $hoy) {
            throw self::error('La fecha del apartado no es válida ni puede ser futura.');
        }
        $limite = trim((string) ($d['limite'] ?? ''));
        if ($limite === '') {
            $limite = date('Y-m-d', strtotime($fecha . ' +' . self::DIAS_DEFECTO . ' days'));
        }
        if (!self::fechaValida($limite)) {
            throw self::error('La fecha límite no es válida.');
        }
        if ($limite < $fecha) {
            throw self::error('La fecha límite no puede ser anterior a la fecha del apartado.');
        }
        if ($limite < $hoy) {
            throw self::error('La fecha límite ya pasó; elija una fecha de hoy en adelante.');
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
            throw self::error('Debe adjuntar el voucher del pago (PDF, JPG o PNG): por ley se archiva.');
        }
        if ($tmp !== '') {
            self::tipoVoucher($tmp);
        }
        $obs = self::limpiar($d['observacion'] ?? '', 255);
        $idCaja = (int) ($d['caja'] ?? 0);
        $idInm = (int) ($d['inmueble'] ?? 0);
        $idCli = (int) ($d['cliente'] ?? 0);
        if ($idInm <= 0) {
            throw self::error('Seleccione el lote o la vivienda a apartar.');
        }
        if ($idCli <= 0) {
            throw self::error('Seleccione el cliente.');
        }
        if ($idCaja <= 0) {
            throw self::error('Seleccione la caja o el banco donde entra el dinero.');
        }

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                "SELECT i.IdInmueble, i.Codigo, i.Bloque, i.TipoInmueble, i.EstadoComercial, i.SituacionAdmin, i.deleted_at, et.IdEtapa, et.IdProyecto, et.Estado AS EtapaEstado
                   FROM Inmueble i JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
                  WHERE i.IdEmpresa = :e AND i.IdInmueble = :i FOR UPDATE"
            );
            $st->execute([':e' => $idEmpresa, ':i' => $idInm]);
            $inm = $st->fetch();
            if (!$inm || $inm['deleted_at'] !== null) {
                throw self::error('El inmueble no existe.', 404);
            }
            if ($inm['EtapaEstado'] !== 'ACTIVA') {
                throw self::error('La etapa del inmueble no está activa.');
            }
            if ($inm['EstadoComercial'] !== 'DISPONIBLE' || $inm['SituacionAdmin'] !== 'DISPONIBLE') {
                throw self::error('El inmueble ' . $inm['Codigo'] . ' no está disponible para apartar.');
            }
            $st = $pdo->prepare("SELECT 1 FROM Contrato WHERE IdEmpresa = :e AND IdInmueble = :i AND Estado IN ('BORRADOR','ACTIVO','PAGADO') AND deleted_at IS NULL");
            $st->execute([':e' => $idEmpresa, ':i' => $idInm]);
            if ($st->fetch()) {
                throw self::error('El inmueble ya tiene un contrato vigente.');
            }
            $st = $pdo->prepare("SELECT 1 FROM Apartado WHERE IdEmpresa = :e AND IdInmueble = :i AND Estado = 'VIGENTE'");
            $st->execute([':e' => $idEmpresa, ':i' => $idInm]);
            if ($st->fetch()) {
                throw self::error('El inmueble ya tiene un apartado vigente.');
            }
            $st = $pdo->prepare('SELECT Estado, deleted_at FROM Cliente WHERE IdEmpresa = :e AND IdCliente = :c FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':c' => $idCli]);
            $cl = $st->fetch();
            if (!$cl || $cl['deleted_at'] !== null) {
                throw self::error('El cliente no existe.', 404);
            }
            if ($cl['Estado'] !== 'ACTIVO') {
                throw self::error('El cliente no está activo.');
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
            $cuenta = self::cuentaApartados($pdo, $idEmpresa);
            $num = self::numero($pdo, $idEmpresa);
            $nombre = $tmp !== '' ? self::guardarVoucher($tmp, $idEmpresa, $num['Texto']) : null;
            $pdo->prepare(
                "INSERT INTO Apartado (IdEmpresa, IdInmueble, IdCliente, Serie, NoApartado, FechaApartado, FechaLimite, Monto, MetodoPago, IdCajaBanco, Referencia, ComprobanteRuta, Observacion, Estado, IdUsuario)
                 VALUES (:e, :i, :c, :s, :n, :f, :l, :m, :me, :cj, :re, :cr, :ob, 'VIGENTE', :u)"
            )->execute([
                ':e' => $idEmpresa,
                ':i' => $idInm,
                ':c' => $idCli,
                ':s' => $num['Serie'],
                ':n' => $num['No'],
                ':f' => $fecha,
                ':l' => $limite,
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
                "INSERT INTO MovimientoContable (IdEmpresa, IdProyecto, IdEtapa, IdCuenta, TipoMovimiento, Fecha, Concepto, Monto, MetodoPago, IdCajaBanco, Referencia, IdApartado, IdUsuario)
                 VALUES (:e, :p, :et, :cu, 'INGRESO', :f, :co, :m, :me, :cj, :re, :a, :u)"
            )->execute([
                ':e' => $idEmpresa,
                ':p' => (int) $inm['IdProyecto'],
                ':et' => (int) $inm['IdEtapa'],
                ':cu' => $cuenta,
                ':f' => $fecha,
                ':co' => 'Apartado ' . $num['Texto'] . ' · ' . ($inm['TipoInmueble'] === 'VIVIENDA' ? 'vivienda ' : 'lote ') . $inm['Codigo'],
                ':m' => $monto,
                ':me' => $metodo,
                ':cj' => $idCaja,
                ':re' => $ref !== '' ? $ref : null,
                ':a' => $id,
                ':u' => $idUsuario,
            ]);
            $pdo->prepare("UPDATE Inmueble SET EstadoComercial = 'RESERVADO', SituacionAdmin = 'APARTADO' WHERE IdEmpresa = :e AND IdInmueble = :i")
                ->execute([':e' => $idEmpresa, ':i' => $idInm]);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            if ($e instanceof PDOException && strpos($e->getMessage(), 'uq_apartado_inmueble_vigente') !== false) {
                throw self::error('El inmueble ya tiene un apartado vigente.');
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'APARTADO_CREAR', $id, $num['Texto'] . ' · L ' . number_format($monto, 2, '.', '') . ' · inmueble ' . $inm['Codigo'] . ' · límite ' . $limite);
        return ['IdApartado' => $id, 'Numero' => $num['Texto'], 'Monto' => $monto, 'FechaLimite' => $limite];
    }

    public static function cambiarPlazo(int $idEmpresa, int $idUsuario, int $id, string $limite): void
    {
        if (!self::fechaValida($limite)) {
            throw self::error('La fecha límite no es válida.');
        }
        if ($limite < date('Y-m-d')) {
            throw self::error('La fecha límite no puede ser anterior a hoy.');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT Serie, NoApartado, Estado, FechaApartado, FechaLimite FROM Apartado WHERE IdEmpresa = :e AND IdApartado = :a FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':a' => $id]);
            $a = $st->fetch();
            if (!$a) {
                throw self::error('Apartado no encontrado.', 404);
            }
            if ($a['Estado'] !== 'VIGENTE') {
                throw self::error('Solo se puede cambiar el plazo de un apartado vigente.');
            }
            if ($limite < $a['FechaApartado']) {
                throw self::error('La fecha límite no puede ser anterior a la fecha del apartado.');
            }
            $pdo->prepare('UPDATE Apartado SET FechaLimite = :l WHERE IdEmpresa = :e AND IdApartado = :a')->execute([':l' => $limite, ':e' => $idEmpresa, ':a' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'APARTADO_PLAZO', $id, $a['Serie'] . '-' . sprintf('%06d', $a['NoApartado']) . ' · ' . ($a['FechaLimite'] ?: 'sin fecha') . ' → ' . $limite);
    }

    private static function cerrar(int $idEmpresa, int $idUsuario, int $id, string $motivo, string $nuevo): array
    {
        $motivo = self::limpiar($motivo, 255);
        if (self::largo($motivo) < 5) {
            throw self::error('Escriba el motivo (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT IdApartado, IdInmueble, Serie, NoApartado, Estado, Monto FROM Apartado WHERE IdEmpresa = :e AND IdApartado = :a FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':a' => $id]);
            $a = $st->fetch();
            if (!$a) {
                throw self::error('Apartado no encontrado.', 404);
            }
            if ($a['Estado'] !== 'VIGENTE') {
                throw self::error('El apartado ya no está vigente (' . strtolower($a['Estado']) . ').');
            }
            $num = $a['Serie'] . '-' . sprintf('%06d', $a['NoApartado']);
            $now = date('Y-m-d H:i:s');
            if ($nuevo === 'ANULADO') {
                $pdo->prepare("UPDATE MovimientoContable SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = :n, IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdApartado = :a AND Estado = 'VIGENTE'")
                    ->execute([':m' => self::cortar('Anulación del apartado ' . $num . ': ' . $motivo, 255), ':n' => $now, ':u' => $idUsuario, ':e' => $idEmpresa, ':a' => $id]);
            }
            $pdo->prepare('UPDATE Apartado SET Estado = :s, MotivoCierre = :m, IdUsuarioCierre = :u, FechaCierre = :f WHERE IdEmpresa = :e AND IdApartado = :a')
                ->execute([':s' => $nuevo, ':m' => $motivo, ':u' => $idUsuario, ':f' => $now, ':e' => $idEmpresa, ':a' => $id]);
            $pdo->prepare("UPDATE Inmueble SET EstadoComercial = 'DISPONIBLE', SituacionAdmin = 'DISPONIBLE' WHERE IdEmpresa = :e AND IdInmueble = :i AND SituacionAdmin = 'APARTADO'")
                ->execute([':e' => $idEmpresa, ':i' => (int) $a['IdInmueble']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return [$pdo, $num, $motivo, (float) $a['Monto']];
    }

    public static function cancelar(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        [$pdo, $num, $motivo, $monto] = self::cerrar($idEmpresa, $idUsuario, $id, $motivo, 'CANCELADO');
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'APARTADO_CANCELAR', $id, $num . ' · retenido L ' . number_format($monto, 2, '.', '') . ' · ' . $motivo);
    }

    public static function anular(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        [$pdo, $num, $motivo, $monto] = self::cerrar($idEmpresa, $idUsuario, $id, $motivo, 'ANULADO');
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'APARTADO_ANULAR', $id, $num . ' · revertido L ' . number_format($monto, 2, '.', '') . ' · ' . $motivo);
    }

    public static function contratosAplicables(int $idEmpresa, int $idApartado): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT IdCliente, IdInmueble, Estado FROM Apartado WHERE IdEmpresa = :e AND IdApartado = :a');
        $st->execute([':e' => $idEmpresa, ':a' => $idApartado]);
        $a = $st->fetch();
        if (!$a) {
            throw self::error('Apartado no encontrado.', 404);
        }
        if ($a['Estado'] !== 'VIGENTE') {
            return [];
        }
        $st = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.Modalidad, c.PrecioTotal, c.FechaInicio
               FROM Contrato c WHERE c.IdEmpresa = :e AND c.IdCliente = :cl AND c.IdInmueble = :i AND c.Estado = 'ACTIVO' AND c.deleted_at IS NULL ORDER BY c.IdContrato DESC"
        );
        $st->execute([':e' => $idEmpresa, ':cl' => (int) $a['IdCliente'], ':i' => (int) $a['IdInmueble']]);
        return array_map(function ($r) {
            $r['IdContrato'] = (int) $r['IdContrato'];
            $r['PrecioTotal'] = (float) $r['PrecioTotal'];
            return $r;
        }, $st->fetchAll());
    }

    public static function aplicar(int $idEmpresa, int $idUsuario, int $idApartado, int $idContrato): array
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM Apartado WHERE IdEmpresa = :e AND IdApartado = :a FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':a' => $idApartado]);
            $a = $st->fetch();
            if (!$a) {
                throw self::error('Apartado no encontrado.', 404);
            }
            if ($a['Estado'] !== 'VIGENTE') {
                throw self::error('El apartado ya no está vigente (' . strtolower($a['Estado']) . ').');
            }
            $st = $pdo->prepare('SELECT IdContrato, NoContrato, IdCliente, IdInmueble, Estado FROM Contrato WHERE IdEmpresa = :e AND IdContrato = :c AND deleted_at IS NULL FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
            $c = $st->fetch();
            if (!$c) {
                throw self::error('Contrato no encontrado.', 404);
            }
            if ($c['Estado'] !== 'ACTIVO') {
                throw self::error('El contrato no está activo.');
            }
            if ((int) $c['IdCliente'] !== (int) $a['IdCliente']) {
                throw self::error('El contrato es de otro cliente; el apartado solo se aplica al mismo cliente.');
            }
            if ((int) $c['IdInmueble'] !== (int) $a['IdInmueble']) {
                throw self::error('El contrato es de otro inmueble; el apartado solo se aplica al inmueble apartado.');
            }
            $num = $a['Serie'] . '-' . sprintf('%06d', $a['NoApartado']);
            $fecha = date('Y-m-d');
            $ini = (string) $pdo->query("SELECT FechaInicio FROM Contrato WHERE IdContrato = " . (int) $idContrato)->fetchColumn();
            if ($ini !== '' && $fecha < $ini) {
                $fecha = $ini;
            }
            $copia = $a['ComprobanteRuta'] ? self::rutaVoucher((string) $a['ComprobanteRuta']) : null;
            if ($copia !== null && !is_file($copia)) {
                $copia = null;
            }
            $r = PagoModel::aplicar($pdo, $idEmpresa, $idUsuario, $idContrato, [
                'monto' => number_format((float) $a['Monto'], 2, '.', ''),
                'fecha' => $fecha,
                'metodo' => $a['MetodoPago'],
                'caja' => (int) $a['IdCajaBanco'],
                'referencia' => $a['Referencia'] ?: ('Apartado ' . $num),
                'observacion' => 'Apartado ' . $num . ' aplicado al contrato',
                'voucher' => $copia ?: '',
                'voucher_omitido' => true,
            ]);
            $now = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE MovimientoContable SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = :n, IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdApartado = :a AND Estado = 'VIGENTE'")
                ->execute([':m' => self::cortar('Reclasificado: apartado ' . $num . ' aplicado al recibo ' . $r['Numero'], 255), ':n' => $now, ':u' => $idUsuario, ':e' => $idEmpresa, ':a' => $idApartado]);
            $pdo->prepare("UPDATE Apartado SET Estado = 'CONTRATADO', IdContrato = :c, IdReciboAplicacion = :r, FechaAplicacion = :f WHERE IdEmpresa = :e AND IdApartado = :a")
                ->execute([':c' => $idContrato, ':r' => $r['IdRecibo'], ':f' => $now, ':e' => $idEmpresa, ':a' => $idApartado]);
            $pdo->commit();
            PagoModel::confirmarArchivos();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            PagoModel::descartarArchivos();
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'APARTADO_APLICAR', $idApartado, $num . ' → contrato ' . $c['NoContrato'] . ' · recibo ' . $r['Numero'] . ' · L ' . number_format((float) $a['Monto'], 2, '.', ''));
        return ['IdRecibo' => $r['IdRecibo'], 'Numero' => $r['Numero'], 'NoContrato' => $c['NoContrato'], 'IdContrato' => $idContrato];
    }

    public static function comprobante(int $idApartado, int $idEmpresa): array
    {
        $st = self::pdo()->prepare(
            "SELECT a.IdApartado, a.Serie, a.NoApartado, a.FechaApartado, a.FechaLimite, a.Monto, a.MetodoPago, a.Referencia, a.Observacion, a.Estado, a.MotivoCierre, a.FechaCierre, a.created_at AS FechaEmision,
                    (a.ComprobanteRuta IS NOT NULL) AS TieneVoucher, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono,
                    i.Codigo AS Inmueble, i.Bloque, i.TipoInmueble, i.PrecioVenta, et.Nombre AS Etapa, pr.Nombre AS Proyecto,
                    cb.Nombre AS Caja, u.Nombre AS Usuario, c.NoContrato, rc.Serie AS RSerie, rc.NoRecibo AS RNo,
                    em.Nombre AS Empresa, em.RazonSocial, em.RTN, em.Direccion AS EmpDireccion, em.Telefonos AS EmpTelefonos, em.Correo AS EmpCorreo, em.Logo AS EmpLogo
               FROM Apartado a
               JOIN Cliente cl ON cl.IdEmpresa = a.IdEmpresa AND cl.IdCliente = a.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = a.IdEmpresa AND i.IdInmueble = a.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
               JOIN Empresa em ON em.IdEmpresa = a.IdEmpresa
               LEFT JOIN CajaBanco cb ON cb.IdEmpresa = a.IdEmpresa AND cb.IdCajaBanco = a.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = a.IdEmpresa AND u.IdUsuario = a.IdUsuario
               LEFT JOIN Contrato c ON c.IdEmpresa = a.IdEmpresa AND c.IdContrato = a.IdContrato
               LEFT JOIN Recibo rc ON rc.IdEmpresa = a.IdEmpresa AND rc.IdRecibo = a.IdReciboAplicacion
              WHERE a.IdEmpresa = :e AND a.IdApartado = :id"
        );
        $st->execute([':e' => $idEmpresa, ':id' => $idApartado]);
        $r = $st->fetch();
        if (!$r) {
            throw self::error('Apartado no encontrado.', 404);
        }
        $r['IdApartado'] = (int) $r['IdApartado'];
        $r['Monto'] = (float) $r['Monto'];
        $r['PrecioVenta'] = (float) $r['PrecioVenta'];
        $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoApartado']);
        $r['ReciboAplicado'] = $r['RNo'] ? $r['RSerie'] . '-' . sprintf('%06d', $r['RNo']) : null;
        return $r;
    }
}
