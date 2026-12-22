<?php
require_once __DIR__ . '/../config/conexion.php';

class PagoModel
{
    private const METODOS = ['EFECTIVO', 'TRANSFERENCIA', 'CHEQUE', 'DEPOSITO', 'TARJETA', 'OTRO'];
    private const LIMITE  = 50;

    private const MAX_VOUCHER = 10485760;
    private const REQUIEREN_VOUCHER = ['TRANSFERENCIA', 'DEPOSITO'];
    private static $archivosNuevos = [];

    private static function carpetaVoucher(): string
    {
        $c = __DIR__ . '/../media/recibos';
        if (!is_dir($c) && !@mkdir($c, 0755, true) && !is_dir($c)) {
            throw new RuntimeException('No se pudo crear la carpeta media/recibos.');
        }
        if (!is_writable($c)) {
            throw new RuntimeException('La carpeta media/recibos no tiene permiso de escritura.');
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
        $dir = self::carpetaVoucher();
        $nombre = 'recibo_' . $idEmpresa . '_' . preg_replace('/[^A-Za-z0-9]+/', '', $numero) . '_' . bin2hex(random_bytes(8)) . '.' . $t[0];
        $destino = $dir . '/' . $nombre;
        if (!@move_uploaded_file($tmp, $destino) && !@copy($tmp, $destino)) {
            throw new RuntimeException('No se pudo guardar el voucher en media/recibos.');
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

    public static function confirmarArchivos(): void
    {
        self::$archivosNuevos = [];
    }

    public static function descartarArchivos(): void
    {
        self::limpiarArchivosNuevos();
    }

    private static function rutaVoucher(?string $nombre): ?string
    {
        if ($nombre === null || !preg_match('/^recibo_\d+_[A-Za-z0-9]+_[a-f0-9]{16}\.(pdf|jpg|png)$/', $nombre)) {
            return null;
        }
        return __DIR__ . '/../media/recibos/' . $nombre;
    }

    public static function voucher(int $idEmpresa, int $idRecibo): array
    {
        $st = self::pdo()->prepare('SELECT ComprobanteRuta FROM Recibo WHERE IdEmpresa = :e AND IdRecibo = :r');
        $st->execute([':e' => $idEmpresa, ':r' => $idRecibo]);
        $nombre = $st->fetchColumn();
        $ruta = $nombre ? self::rutaVoucher((string) $nombre) : null;
        if ($ruta === null || !is_file($ruta)) {
            throw self::error('Este recibo no tiene voucher archivado.', 404);
        }
        $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        return ['ruta' => $ruta, 'nombre' => (string) $nombre, 'mime' => $ext === 'pdf' ? 'application/pdf' : ($ext === 'png' ? 'image/png' : 'image/jpeg'), 'tam' => (int) filesize($ruta)];
    }

    public static function subirVoucher(int $idEmpresa, int $idUsuario, int $idRecibo, string $tmp): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT Serie, NoRecibo, Estado, ComprobanteRuta FROM Recibo WHERE IdEmpresa = :e AND IdRecibo = :r FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':r' => $idRecibo]);
            $r = $st->fetch();
            if (!$r) {
                throw self::error('Recibo no encontrado.', 404);
            }
            if ($r['Estado'] !== 'EMITIDO') {
                throw self::error('El recibo está anulado.');
            }
            if ($r['ComprobanteRuta']) {
                throw self::error('El recibo ya tiene voucher archivado; no se reemplaza.');
            }
            $num = $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']);
            $nombre = self::guardarVoucher($tmp, $idEmpresa, $num);
            $pdo->prepare('UPDATE Recibo SET ComprobanteRuta = :c WHERE IdEmpresa = :e AND IdRecibo = :r')->execute([':c' => $nombre, ':e' => $idEmpresa, ':r' => $idRecibo]);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'RECIBO_VOUCHER', $idRecibo, $num . ' · ' . $nombre);
    }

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

    private static function dias(string $desde, string $hasta): int
    {
        return (int) (new DateTime($desde))->diff(new DateTime($hasta))->format('%r%a');
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'Recibo', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[PagoModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function metodos(): array
    {
        return self::METODOS;
    }

    private static function configMora(PDO $pdo, int $idEmpresa, int $idProyecto): array
    {
        $st = $pdo->prepare(
            'SELECT TipoCalculoMora, PorcentajeMora, DiasGracia FROM ConfiguracionFinanciera
              WHERE IdEmpresa = :e AND (IdProyecto = :p OR IdProyecto IS NULL) ORDER BY IdProyecto IS NULL LIMIT 1'
        );
        $st->execute([':e' => $idEmpresa, ':p' => $idProyecto]);
        $c = $st->fetch();
        return $c ? ['tipo' => $c['TipoCalculoMora'], 'valor' => (float) $c['PorcentajeMora'], 'gracia' => (int) $c['DiasGracia']]
            : ['tipo' => 'NINGUNA', 'valor' => 0.0, 'gracia' => 0];
    }

    private static function moraCalculada(array $q, array $cm, string $fecha): float
    {
        $ci = $q['CapitalProgramado'] + $q['InteresProgramado'] - $q['CapitalPagado'] - $q['InteresPagado'];
        if ($ci <= 0.005 || $cm['tipo'] === 'NINGUNA' || $cm['valor'] <= 0) {
            return 0.0;
        }
        $d = self::dias($q['FechaVencimiento'], $fecha);
        if ($d <= $cm['gracia'] || $d <= 0) {
            return 0.0;
        }
        $meses = (int) ceil($d / 30);
        switch ($cm['tipo']) {
            case 'PORCENTAJE_CUOTA_MENSUAL':
                return round(($q['CapitalProgramado'] + $q['InteresProgramado']) * $cm['valor'] / 100 * $meses, 2);
            case 'PORCENTAJE_SALDO_VENCIDO_MENSUAL':
                return round($ci * $cm['valor'] / 100 * $meses, 2);
            case 'PORCENTAJE_DIARIO':
                return round($ci * $cm['valor'] / 100 * $d, 2);
            case 'MONTO_FIJO':
                return round($cm['valor'], 2);
        }
        return 0.0;
    }

    private static function cuotasContrato(PDO $pdo, int $idEmpresa, int $idContrato, bool $bloquear): array
    {
        $st = $pdo->prepare(
            "SELECT IdCuota, NoCuota, TipoCuota, FechaVencimiento, CapitalProgramado, InteresProgramado, MoraGenerada,
                    CapitalPagado, InteresPagado, MoraPagada, Estado
               FROM Cuota WHERE IdEmpresa = :e AND IdContrato = :c AND Estado <> 'ANULADA' ORDER BY NoCuota" . ($bloquear ? ' FOR UPDATE' : '')
        );
        $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
        return array_map(function ($q) {
            $q['IdCuota'] = (int) $q['IdCuota'];
            $q['NoCuota'] = (int) $q['NoCuota'];
            foreach (['CapitalProgramado', 'InteresProgramado', 'MoraGenerada', 'CapitalPagado', 'InteresPagado', 'MoraPagada'] as $k) {
                $q[$k] = (float) $q[$k];
            }
            return $q;
        }, $st->fetchAll());
    }

    private static function plan(array $cuotas, array $cm, string $fecha, ?float $monto, int $modo = 0): array
    {
        $nFut = 0;
        $rest = $monto === null ? 0.0 : round($monto, 2);
        $limite = date('Y-m-t', strtotime($fecha));
        $usaFutura = false;
        $lineas = [];
        $deuda = 0.0;
        $vencido = 0.0;
        $moraTotal = 0.0;
        $proxima = null;
        $primera = true;
        $cerrado = false;
        $aplCuota = [];
        foreach ($cuotas as $q) {
            $moraTot = max($q['MoraGenerada'], self::moraCalculada($q, $cm, $fecha));
            $mora = max(0.0, round($moraTot - $q['MoraPagada'], 2));
            $int = max(0.0, round($q['InteresProgramado'] - $q['InteresPagado'], 2));
            $cap = max(0.0, round($q['CapitalProgramado'] - $q['CapitalPagado'], 2));
            $tot = round($mora + $int + $cap, 2);
            if ($tot <= 0.005) {
                continue;
            }
            $deuda += $tot;
            $moraTotal += $mora;
            $atrasada = $q['FechaVencimiento'] < $fecha;
            if ($atrasada) {
                $vencido += $tot;
            }
            if ($proxima === null) {
                $proxima = ['NoCuota' => $q['NoCuota'], 'TipoCuota' => $q['TipoCuota'], 'Fecha' => $q['FechaVencimiento'], 'Total' => $tot];
            }
            $aM = $aI = $aC = 0.0;
            $futura = $q['FechaVencimiento'] > $limite;
            if ($futura) {
                $nFut++;
            }
            $bloqueada = $futura && ($modo === 0 || ($modo === 1 && $nFut > 1));
            if (!$cerrado && !$bloqueada && $rest > 0.004 && $rest + 0.004 < $tot && !$primera && !$atrasada) {
                $cerrado = true;
            }
            $primera = false;
            if (!$cerrado && !$bloqueada && $rest > 0.004) {
                $aM = min($rest, $mora);
                $rest = round($rest - $aM, 2);
                $aI = min($rest, $int);
                $rest = round($rest - $aI, 2);
                $aC = min($rest, $cap);
                $rest = round($rest - $aC, 2);
            }
            $aplCuota[$q['IdCuota']] = round($aM + $aI + $aC, 2);
            if ($futura && $aplCuota[$q['IdCuota']] > 0.004) {
                $usaFutura = true;
            }
            $lineas[] = [
                'IdCuota' => $q['IdCuota'],
                'NoCuota' => $q['NoCuota'],
                'TipoCuota' => $q['TipoCuota'],
                'Fecha' => $q['FechaVencimiento'],
                'DiasAtraso' => $atrasada ? self::dias($q['FechaVencimiento'], $fecha) : 0,
                'MoraPend' => $mora,
                'InteresPend' => $int,
                'CapitalPend' => $cap,
                'Pendiente' => $tot,
                'AplMora' => round($aM, 2),
                'AplInteres' => round($aI, 2),
                'AplCapital' => round($aC, 2),
                'MoraInc' => round(max(0.0, $moraTot - $q['MoraGenerada']), 2),
                'Futura' => $futura,
            ];
        }
        $abonos = [];
        if ($rest > 0.004) {
            for ($i = count($cuotas) - 1; $i >= 0 && $rest > 0.004; $i--) {
                $q = $cuotas[$i];
                if ($q['TipoCuota'] === 'PRIMA' || ($aplCuota[$q['IdCuota']] ?? 0) > 0.004) {
                    continue;
                }
                $disp = round($q['CapitalProgramado'] - $q['CapitalPagado'], 2);
                if ($disp <= 0.004) {
                    continue;
                }
                $ab = round(min($rest, $disp), 2);
                $rest = round($rest - $ab, 2);
                $abonos[] = [
                    'IdCuota' => $q['IdCuota'],
                    'NoCuota' => $q['NoCuota'],
                    'Fecha' => $q['FechaVencimiento'],
                    'Monto' => $ab,
                    'CapitalAntes' => $q['CapitalProgramado'],
                    'CapitalDespues' => round($q['CapitalProgramado'] - $ab, 2)
                ];
            }
        }
        return ['lineas' => $lineas, 'abonos' => $abonos, 'deuda' => round($deuda, 2), 'vencido' => round($vencido, 2), 'mora' => round($moraTotal, 2), 'proxima' => $proxima, 'sobrante' => round($rest, 2), 'usaFutura' => $usaFutura, 'limite' => $limite];
    }

    public static function buscar(int $idEmpresa, string $q, bool $soloAtraso): array
    {
        $pdo = self::pdo();
        $w = "c.IdEmpresa = :e AND c.deleted_at IS NULL AND c.Estado = 'ACTIVO'";
        $p = [':e' => $idEmpresa];
        $q = trim($q);
        if ($q !== '' && $q[0] === '#') {
            $lote = trim(substr($q, 1));
            if ($lote === '') {
                return ['data' => [], 'truncado' => false];
            }
            $w .= ' AND (i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx OR CONCAT(i.Bloque, " ", i.Codigo) = :qx)';
            $p[':qx'] = $lote;
        } elseif ($q !== '') {
            $qi = str_replace(['-', ' '], '', $q);
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :qi
                     OR REPLACE(REPLACE(cl.Telefono, "-", ""), " ", "") LIKE :qi OR c.NoContrato LIKE :q
                     OR i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx OR CONCAT(i.Bloque, " ", i.Codigo) = :qx OR i.Codigo LIKE :qp)';
            $esc = addcslashes($q, '%_\\');
            $p[':q'] = '%' . $esc . '%';
            $p[':qi'] = '%' . addcslashes($qi, '%_\\') . '%';
            $p[':qx'] = $q;
            $p[':qp'] = $esc . '%';
        }
        $st = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.Modalidad, c.NumCuotas, c.FrecuenciaPago, c.PrecioTotal,
                    cl.IdCliente, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono,
                    i.Codigo AS Inmueble, i.Bloque, i.TipoInmueble, et.Nombre AS Etapa, pr.Nombre AS Proyecto
               FROM Contrato c
               JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
              WHERE $w ORDER BY cl.Nombres, cl.Apellidos, c.IdContrato LIMIT " . ($soloAtraso ? 500 : self::LIMITE + 1)
        );
        $st->execute($p);
        $rows = $st->fetchAll();
        $trunc = !$soloAtraso && count($rows) > self::LIMITE;
        if (!$soloAtraso) {
            $rows = array_slice($rows, 0, self::LIMITE);
        }
        $hoy = date('Y-m-d');
        $out = [];
        foreach ($rows as $r) {
            $idc = (int) $r['IdContrato'];
            $cuotas = self::cuotasContrato($pdo, $idEmpresa, $idc, false);
            $pl = self::plan($cuotas, ['tipo' => 'NINGUNA', 'valor' => 0.0, 'gracia' => 0], $hoy, null);
            $pagadas = 0;
            $maxDias = 0;
            $atrasadas = 0;
            foreach ($cuotas as $q) {
                if ($q['TipoCuota'] === 'ORDINARIA' && $q['Estado'] === 'PAGADA') {
                    $pagadas++;
                }
            }
            foreach ($pl['lineas'] as $l) {
                if ($l['DiasAtraso'] > 0) {
                    $atrasadas++;
                    $maxDias = max($maxDias, $l['DiasAtraso']);
                }
            }
            if ($soloAtraso && $atrasadas === 0) {
                continue;
            }
            $r['IdContrato'] = $idc;
            $r['IdCliente'] = (int) $r['IdCliente'];
            $r['NumCuotas'] = (int) $r['NumCuotas'];
            $r['PrecioTotal'] = (float) $r['PrecioTotal'];
            $r['CuotasPagadas'] = $pagadas;
            $r['Saldo'] = $pl['deuda'];
            $r['Vencido'] = $pl['vencido'];
            $r['CuotasAtrasadas'] = $atrasadas;
            $r['DiasAtraso'] = $maxDias;
            $r['Proxima'] = $pl['proxima'];
            $out[] = $r;
        }
        if (count($out) > self::LIMITE) {
            $out = array_slice($out, 0, self::LIMITE);
            $trunc = true;
        }
        return ['data' => $out, 'truncado' => $trunc];
    }

    public static function resumenRapido(int $idEmpresa, int $idContrato): array
    {
        $pdo = self::pdo();
        $cuotas = self::cuotasContrato($pdo, $idEmpresa, $idContrato, false);
        $st = $pdo->prepare('SELECT et.IdProyecto FROM Contrato c JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa WHERE c.IdEmpresa = :e AND c.IdContrato = :c');
        $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
        $cm = self::configMora($pdo, $idEmpresa, (int) $st->fetchColumn());
        $pl = self::plan($cuotas, $cm, date('Y-m-d'), null);
        $pagadas = 0;
        foreach ($cuotas as $q) {
            if ($q['TipoCuota'] === 'ORDINARIA' && $q['Estado'] === 'PAGADA') {
                $pagadas++;
            }
        }
        $atrasadas = 0;
        $maxDias = 0;
        foreach ($pl['lineas'] as $l) {
            if ($l['DiasAtraso'] > 0) {
                $atrasadas++;
                $maxDias = max($maxDias, $l['DiasAtraso']);
            }
        }
        return ['Saldo' => $pl['deuda'], 'Vencido' => $pl['vencido'], 'CuotasPagadas' => $pagadas, 'CuotasAtrasadas' => $atrasadas, 'DiasAtraso' => $maxDias, 'Proxima' => $pl['proxima']];
    }

    public static function ficha(int $idContrato, int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.Modalidad, c.Estado, c.PrecioTotal, c.Prima, c.MontoFinanciado, c.TasaInteresAnual, c.MetodoInteres,
                    c.NumCuotas, c.FrecuenciaPago, c.ValorCuota, c.FechaInicio, c.FechaFinal, c.IdCliente,
                    TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono, cl.Direccion, cl.Estado AS ClienteEstado,
                    i.Codigo AS Inmueble, i.Bloque, i.TipoInmueble, et.Nombre AS Etapa, et.IdProyecto, pr.Nombre AS Proyecto
               FROM Contrato c
               JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
              WHERE c.IdEmpresa = :e AND c.IdContrato = :id AND c.deleted_at IS NULL"
        );
        $st->execute([':e' => $idEmpresa, ':id' => $idContrato]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Contrato no encontrado.', 404);
        }
        foreach (['PrecioTotal', 'Prima', 'MontoFinanciado', 'TasaInteresAnual', 'ValorCuota'] as $k) {
            $c[$k] = (float) $c[$k];
        }
        $c['IdContrato'] = (int) $c['IdContrato'];
        $c['IdCliente'] = (int) $c['IdCliente'];
        $c['NumCuotas'] = (int) $c['NumCuotas'];

        $hoy = date('Y-m-d');
        $cm = self::configMora($pdo, $idEmpresa, (int) $c['IdProyecto']);
        $todas = self::cuotasTodas($pdo, $idEmpresa, $idContrato);
        $pl = self::plan(self::cuotasContrato($pdo, $idEmpresa, $idContrato, false), $cm, $hoy, null);

        $st = $pdo->prepare(
            "SELECT r.IdRecibo, r.Serie, r.NoRecibo, r.FechaPago, r.Monto, r.MetodoPago, r.Referencia, r.Estado, r.MotivoAnulacion, (r.ComprobanteRuta IS NOT NULL) AS TieneVoucher, cb.Nombre AS Caja
               FROM Recibo r LEFT JOIN CajaBanco cb ON cb.IdEmpresa = r.IdEmpresa AND cb.IdCajaBanco = r.IdCajaBanco
              WHERE r.IdEmpresa = :e AND r.IdContrato = :c ORDER BY r.IdRecibo DESC LIMIT 30"
        );
        $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
        $recibos = array_map(function ($r) {
            $r['IdRecibo'] = (int) $r['IdRecibo'];
            $r['TieneVoucher'] = (int) $r['TieneVoucher'] === 1;
            $r['Monto'] = (float) $r['Monto'];
            $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']);
            return $r;
        }, $st->fetchAll());

        return ['contrato' => $c, 'cuotas' => $todas, 'plan' => $pl, 'mora' => $cm, 'recibos' => $recibos, 'hoy' => $hoy];
    }

    private static function cuotasTodas(PDO $pdo, int $idEmpresa, int $idContrato): array
    {
        $st = $pdo->prepare(
            'SELECT NoCuota, TipoCuota, FechaVencimiento, CapitalProgramado, InteresProgramado, MoraGenerada, CapitalPagado, InteresPagado, MoraPagada, Estado
               FROM Cuota WHERE IdEmpresa = :e AND IdContrato = :c ORDER BY NoCuota'
        );
        $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
        return array_map(function ($q) {
            $q['NoCuota'] = (int) $q['NoCuota'];
            foreach (['CapitalProgramado', 'InteresProgramado', 'MoraGenerada', 'CapitalPagado', 'InteresPagado', 'MoraPagada'] as $k) {
                $q[$k] = (float) $q[$k];
            }
            return $q;
        }, $st->fetchAll());
    }

    public static function cajasActivas(int $idEmpresa): array
    {
        $st = self::pdo()->prepare('SELECT IdCajaBanco, Tipo, Nombre, Moneda FROM CajaBanco WHERE IdEmpresa = :e AND Activa = 1 ORDER BY Tipo, Nombre');
        $st->execute([':e' => $idEmpresa]);
        return array_map(function ($c) {
            $c['IdCajaBanco'] = (int) $c['IdCajaBanco'];
            return $c;
        }, $st->fetchAll());
    }

    public static function simular(int $idEmpresa, int $idContrato, string $montoTxt, string $fecha, int $modo = 0): array
    {
        $pdo = self::pdo();
        $ctr = self::contratoActivo($pdo, $idEmpresa, $idContrato, false);
        $fecha = self::validarFecha($fecha, $ctr);
        $monto = self::validarMonto($montoTxt);
        $cm = self::configMora($pdo, $idEmpresa, (int) $ctr['IdProyecto']);
        $pl = self::plan(self::cuotasContrato($pdo, $idEmpresa, $idContrato, false), $cm, $fecha, $monto, $modo);
        if ($monto > $pl['deuda'] + 0.005) {
            throw self::error('El monto (L ' . number_format($monto, 2) . ') supera la deuda total del contrato (L ' . number_format($pl['deuda'], 2) . ').');
        }
        if ($pl['sobrante'] > 0.005) {
            throw self::error($modo > 0
                ? 'El monto no se puede repartir sin dejar una cuota a medias. Pague las cuotas completas o liquide el total.'
                : 'El monto es mayor a lo que se puede aplicar a las cuotas de este mes y al capital. Para facturar cuotas siguientes o liquidar el contrato se necesita la autorización del jefe (cuota continua).');
        }
        $pl['lineas'] = array_values(array_filter($pl['lineas'], function ($l) {
            return $l['AplMora'] + $l['AplInteres'] + $l['AplCapital'] > 0.004;
        }));
        $pl['monto'] = $monto;
        return $pl;
    }

    private static function contratoActivo(PDO $pdo, int $idEmpresa, int $idContrato, bool $bloquear): array
    {
        $st = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.IdCliente, c.IdInmueble, c.Modalidad, c.Estado, c.FechaInicio, et.IdProyecto, et.IdEtapa
               FROM Contrato c
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
              WHERE c.IdEmpresa = :e AND c.IdContrato = :id AND c.deleted_at IS NULL" . ($bloquear ? ' FOR UPDATE' : '')
        );
        $st->execute([':e' => $idEmpresa, ':id' => $idContrato]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Contrato no encontrado.', 404);
        }
        if ($c['Estado'] !== 'ACTIVO') {
            throw self::error('Solo se cobra sobre contratos activos (este está ' . strtolower($c['Estado']) . ').');
        }
        return $c;
    }

    private static function validarFecha(string $f, array $ctr): string
    {
        $f = $f === '' ? date('Y-m-d') : $f;
        if (!self::fechaValida($f)) {
            throw self::error('La fecha del pago no es válida.');
        }
        if ($f > date('Y-m-d')) {
            throw self::error('La fecha del pago no puede ser futura.');
        }
        if ($f < $ctr['FechaInicio']) {
            throw self::error('La fecha del pago no puede ser anterior a la fecha del contrato.');
        }
        return $f;
    }

    private static function validarMonto(string $t): float
    {
        $t = str_replace(',', '', trim($t));
        if ($t === '' || !is_numeric($t) || (float) $t <= 0 || (float) $t > 9999999999999.99) {
            throw self::error('El monto debe ser mayor que cero.');
        }
        return round((float) $t, 2);
    }

    private static function numeroRecibo(PDO $pdo, int $idEmpresa): array
    {
        $pdo->prepare("INSERT IGNORE INTO SecuenciaDocumento (IdEmpresa, Tipo, Serie, Actual) VALUES (:e, 'RECIBO', 'A', 0)")->execute([':e' => $idEmpresa]);
        $st = $pdo->prepare("SELECT Actual FROM SecuenciaDocumento WHERE IdEmpresa = :e AND Tipo = 'RECIBO' AND Serie = 'A' FOR UPDATE");
        $st->execute([':e' => $idEmpresa]);
        $n = (int) $st->fetchColumn() + 1;
        $ex = $pdo->prepare("SELECT 1 FROM Recibo WHERE IdEmpresa = :e AND Serie = 'A' AND NoRecibo = :n");
        do {
            $ex->execute([':e' => $idEmpresa, ':n' => $n]);
            $existe = (bool) $ex->fetch();
            if ($existe) {
                $n++;
            }
        } while ($existe);
        $pdo->prepare("UPDATE SecuenciaDocumento SET Actual = :a WHERE IdEmpresa = :e AND Tipo = 'RECIBO' AND Serie = 'A'")->execute([':a' => $n, ':e' => $idEmpresa]);
        return ['Serie' => 'A', 'No' => $n, 'Texto' => 'A-' . sprintf('%06d', $n)];
    }

    private static function cuentasIngreso(PDO $pdo, int $idEmpresa): array
    {
        $st = $pdo->prepare("SELECT Codigo, IdCuenta FROM CuentaContable WHERE IdEmpresa = :e AND Codigo IN ('1.01','1.02','1.03','1.04','1.05') AND Activa = 1 AND AceptaMovimientos = 1");
        $st->execute([':e' => $idEmpresa]);
        $r = [];
        foreach ($st->fetchAll() as $f) {
            $r[$f['Codigo']] = (int) $f['IdCuenta'];
        }
        foreach (['1.01', '1.02', '1.03', '1.04', '1.05'] as $c) {
            if (!isset($r[$c])) {
                throw self::error('Falta o está inactiva la cuenta ' . $c . ' en el plan de cuentas; la usan los recibos.');
            }
        }
        return $r;
    }

    private static function estadoCuota(array $q): string
    {
        $ok = $q['CapitalPagado'] >= $q['CapitalProgramado'] - 0.005 && $q['InteresPagado'] >= $q['InteresProgramado'] - 0.005 && $q['MoraPagada'] >= $q['MoraGenerada'] - 0.005;
        if ($ok) {
            return 'PAGADA';
        }
        return ($q['CapitalPagado'] + $q['InteresPagado'] + $q['MoraPagada']) > 0.005 ? 'PARCIAL' : 'PENDIENTE';
    }

    public static function aplicar(PDO $pdo, int $idEmpresa, int $idUsuario, int $idContrato, array $d): array
    {
        $ctr = self::contratoActivo($pdo, $idEmpresa, $idContrato, true);
        $fecha = self::validarFecha((string) ($d['fecha'] ?? ''), $ctr);
        $monto = self::validarMonto((string) ($d['monto'] ?? ''));
        $metodo = strtoupper(trim((string) ($d['metodo'] ?? ''))) ?: 'EFECTIVO';
        if (!in_array($metodo, self::METODOS, true)) {
            throw self::error('El método de pago no es válido.');
        }
        $ref = self::limpiar($d['referencia'] ?? '', 60);
        if ($metodo !== 'EFECTIVO' && $ref === '') {
            throw self::error('Indique la referencia (No. de transferencia, cheque o boleta).');
        }
        $tmpVoucher = (string) ($d['voucher'] ?? '');
        if ($tmpVoucher === '' && empty($d['voucher_omitido']) && in_array($metodo, self::REQUIEREN_VOUCHER, true)) {
            throw self::error('Debe adjuntar el voucher del pago (PDF, JPG o PNG): por ley se archiva.');
        }
        if ($tmpVoucher !== '') {
            self::tipoVoucher($tmpVoucher);
        }
        $obs = self::limpiar($d['observacion'] ?? '', 255);
        $idCaja = (int) ($d['caja'] ?? 0);
        if ($idCaja <= 0) {
            throw self::error('Seleccione la caja o el banco donde entra el dinero.');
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
        $cuentas = self::cuentasIngreso($pdo, $idEmpresa);

        $cm = self::configMora($pdo, $idEmpresa, (int) $ctr['IdProyecto']);
        $cuotas = self::cuotasContrato($pdo, $idEmpresa, $idContrato, true);
        $modo = max(0, min(2, (int) ($d['continua'] ?? 0)));
        $autoriza = (int) ($d['autoriza'] ?? 0);
        $nombreAut = self::limpiar($d['autoriza_nombre'] ?? '', 80);
        $pl = self::plan($cuotas, $cm, $fecha, $monto, $modo);
        if ($pl['usaFutura'] && $autoriza <= 0) {
            throw self::error('Facturar cuotas siguientes (cuota continua) requiere la autorización del jefe.', 403);
        }
        if ($monto > $pl['deuda'] + 0.005) {
            throw self::error('El monto (L ' . number_format($monto, 2) . ') supera la deuda total del contrato (L ' . number_format($pl['deuda'], 2) . ').');
        }
        if ($pl['sobrante'] > 0.005) {
            throw self::error($modo > 0
                ? 'El monto no se puede repartir sin dejar una cuota a medias. Pague las cuotas completas o liquide el total.'
                : 'El monto es mayor a lo que se puede aplicar a las cuotas de este mes y al capital. Para facturar cuotas siguientes o liquidar el contrato se necesita la autorización del jefe (cuota continua).');
        }

        if ($pl['usaFutura']) {
            $obs = self::cortar(trim($obs . ($modo === 1 ? ' · Cuota siguiente autorizada por ' : ' · Cuota continua autorizada por ') . $nombreAut, ' ·'), 255);
        }
        $num = self::numeroRecibo($pdo, $idEmpresa);
        $nombreVoucher = $tmpVoucher !== '' ? self::guardarVoucher($tmpVoucher, $idEmpresa, $num['Texto']) : null;
        $pdo->prepare(
            'INSERT INTO Recibo (IdEmpresa, Serie, NoRecibo, IdContrato, IdCliente, FechaPago, Monto, MetodoPago, IdCajaBanco, Referencia, ComprobanteRuta, Observacion, IdUsuario)
             VALUES (:e, :s, :n, :c, :cl, :f, :m, :me, :cj, :re, :cr, :ob, :u)'
        )->execute([
            ':e' => $idEmpresa,
            ':s' => $num['Serie'],
            ':n' => $num['No'],
            ':c' => $idContrato,
            ':cl' => (int) $ctr['IdCliente'],
            ':f' => $fecha,
            ':m' => $monto,
            ':me' => $metodo,
            ':cj' => $idCaja,
            ':re' => $ref !== '' ? $ref : null,
            ':cr' => $nombreVoucher,
            ':ob' => $obs !== '' ? $obs : null,
            ':u' => $idUsuario,
        ]);
        $idRecibo = (int) $pdo->lastInsertId();

        $det = $pdo->prepare('INSERT INTO ReciboDetalle (IdEmpresa, IdRecibo, IdCuota, Concepto, Monto) VALUES (:e, :r, :q, :c, :m)');
        $upd = $pdo->prepare(
            'UPDATE Cuota SET MoraGenerada = :mg, CapitalPagado = :cp, InteresPagado = :ip, MoraPagada = :mp, Estado = :es WHERE IdEmpresa = :e AND IdCuota = :q'
        );
        $autMov = $pl['usaFutura'] ? $autoriza : null;
        $mov = $pdo->prepare(
            'INSERT INTO ContratoMovimiento (IdEmpresa, IdContrato, IdCliente, Fecha, TipoMov, Concepto, Cargo, Abono, IdRecibo, IdCuota, Referencia, IdUsuario, IdUsuarioAutoriza)
             VALUES (:e, :c, :cl, :f, :t, :co, :ca, :ab, :r, :q, :re, :u, :au)'
        );
        $porId = [];
        foreach ($cuotas as $q) {
            $porId[$q['IdCuota']] = $q;
        }
        $hora = date('H:i:s');
        $tot = ['PRIMA' => 0.0, 'CAPITAL' => 0.0, 'INTERES' => 0.0, 'MORA' => 0.0];
        foreach ($pl['lineas'] as $l) {
            $apl = round($l['AplMora'] + $l['AplInteres'] + $l['AplCapital'], 2);
            if ($apl <= 0.004) {
                continue;
            }
            $q = $porId[$l['IdCuota']];
            $esPrima = $l['TipoCuota'] === 'PRIMA';
            if ($l['MoraInc'] > 0.004) {
                $mov->execute([
                    ':e' => $idEmpresa,
                    ':c' => $idContrato,
                    ':cl' => (int) $ctr['IdCliente'],
                    ':f' => $fecha . ' ' . $hora,
                    ':t' => 'MORA',
                    ':co' => 'Mora de la cuota ' . $l['NoCuota'] . ' al ' . $fecha,
                    ':ca' => $l['MoraInc'],
                    ':ab' => 0,
                    ':r' => null,
                    ':q' => $l['IdCuota'],
                    ':re' => null,
                    ':u' => $idUsuario,
                    ':au' => $autMov
                ]);
            }
            if ($l['AplMora'] > 0.004) {
                $det->execute([':e' => $idEmpresa, ':r' => $idRecibo, ':q' => $l['IdCuota'], ':c' => 'MORA', ':m' => $l['AplMora']]);
                $tot['MORA'] += $l['AplMora'];
            }
            if ($l['AplInteres'] > 0.004) {
                $det->execute([':e' => $idEmpresa, ':r' => $idRecibo, ':q' => $l['IdCuota'], ':c' => 'INTERES', ':m' => $l['AplInteres']]);
                $tot['INTERES'] += $l['AplInteres'];
            }
            if ($l['AplCapital'] > 0.004) {
                $det->execute([':e' => $idEmpresa, ':r' => $idRecibo, ':q' => $l['IdCuota'], ':c' => $esPrima ? 'PRIMA' : 'CAPITAL', ':m' => $l['AplCapital']]);
                $tot[$esPrima ? 'PRIMA' : 'CAPITAL'] += $l['AplCapital'];
            }
            $q['MoraGenerada'] = round($q['MoraGenerada'] + $l['MoraInc'], 2);
            $q['MoraPagada'] = round($q['MoraPagada'] + $l['AplMora'], 2);
            $q['InteresPagado'] = round($q['InteresPagado'] + $l['AplInteres'], 2);
            $q['CapitalPagado'] = round($q['CapitalPagado'] + $l['AplCapital'], 2);
            $q['Estado'] = self::estadoCuota($q);
            $upd->execute([':mg' => $q['MoraGenerada'], ':cp' => $q['CapitalPagado'], ':ip' => $q['InteresPagado'], ':mp' => $q['MoraPagada'], ':es' => $q['Estado'], ':e' => $idEmpresa, ':q' => $l['IdCuota']]);
            $porId[$l['IdCuota']] = $q;
            $mov->execute([
                ':e' => $idEmpresa,
                ':c' => $idContrato,
                ':cl' => (int) $ctr['IdCliente'],
                ':f' => $fecha . ' ' . $hora,
                ':t' => $esPrima ? 'PRIMA' : 'PAGO_CUOTA',
                ':co' => 'Recibo ' . $num['Texto'] . ($esPrima ? ' · prima' : ' · cuota ' . $l['NoCuota']),
                ':ca' => 0,
                ':ab' => $apl,
                ':r' => $idRecibo,
                ':q' => $l['IdCuota'],
                ':re' => $ref !== '' ? $ref : null,
                ':u' => $idUsuario,
                ':au' => $autMov
            ]);
        }

        $updCap = $pdo->prepare('UPDATE Cuota SET CapitalProgramado = :cp, Estado = :es WHERE IdEmpresa = :e AND IdCuota = :q');
        foreach ($pl['abonos'] as $ab) {
            $q = $porId[$ab['IdCuota']];
            $q['CapitalProgramado'] = $ab['CapitalDespues'];
            $q['Estado'] = self::estadoCuota($q);
            $updCap->execute([':cp' => $q['CapitalProgramado'], ':es' => $q['Estado'], ':e' => $idEmpresa, ':q' => $ab['IdCuota']]);
            $porId[$ab['IdCuota']] = $q;
            $det->execute([':e' => $idEmpresa, ':r' => $idRecibo, ':q' => $ab['IdCuota'], ':c' => 'ABONO_EXTRA', ':m' => $ab['Monto']]);
            $tot['CAPITAL'] += $ab['Monto'];
            $mov->execute([
                ':e' => $idEmpresa,
                ':c' => $idContrato,
                ':cl' => (int) $ctr['IdCliente'],
                ':f' => $fecha . ' ' . $hora,
                ':t' => 'ABONO_EXTRA',
                ':co' => 'Recibo ' . $num['Texto'] . ' · abono a capital de la cuota ' . $ab['NoCuota'],
                ':ca' => 0,
                ':ab' => $ab['Monto'],
                ':r' => $idRecibo,
                ':q' => $ab['IdCuota'],
                ':re' => $ref !== '' ? $ref : null,
                ':u' => $idUsuario,
                ':au' => $autMov
            ]);
        }

        $contado = $ctr['Modalidad'] === 'CONTADO';
        $asientos = [
            [$tot['PRIMA'], $cuentas['1.02'], 'prima'],
            [$tot['CAPITAL'], $contado ? $cuentas['1.03'] : $cuentas['1.01'], $contado ? 'pago de contado' : 'capital'],
            [$tot['INTERES'], $cuentas['1.04'], 'intereses'],
            [$tot['MORA'], $cuentas['1.05'], 'mora'],
        ];
        $mc = $pdo->prepare(
            "INSERT INTO MovimientoContable (IdEmpresa, IdProyecto, IdEtapa, IdCuenta, TipoMovimiento, Fecha, Concepto, Monto, MetodoPago, IdCajaBanco, Referencia, IdRecibo, IdUsuario)
             VALUES (:e, :p, :et, :cu, 'INGRESO', :f, :co, :m, :me, :cj, :re, :r, :u)"
        );
        foreach ($asientos as $a) {
            if ($a[0] > 0.004) {
                $mc->execute([
                    ':e' => $idEmpresa,
                    ':p' => (int) $ctr['IdProyecto'],
                    ':et' => (int) $ctr['IdEtapa'],
                    ':cu' => $a[1],
                    ':f' => $fecha,
                    ':co' => 'Recibo ' . $num['Texto'] . ' · ' . $a[2] . ' · contrato ' . $ctr['NoContrato'],
                    ':m' => round($a[0], 2),
                    ':me' => $metodo,
                    ':cj' => $idCaja,
                    ':re' => $ref !== '' ? $ref : null,
                    ':r' => $idRecibo,
                    ':u' => $idUsuario
                ]);
            }
        }

        $pend = 0;
        foreach ($porId as $q) {
            if ($q['Estado'] !== 'PAGADA') {
                $pend++;
            }
        }
        $liquidado = $pend === 0;
        if ($liquidado) {
            $pdo->prepare("UPDATE Contrato SET Estado = 'PAGADO' WHERE IdEmpresa = :e AND IdContrato = :c")->execute([':e' => $idEmpresa, ':c' => $idContrato]);
            $pdo->prepare("UPDATE Inmueble SET EstadoComercial = 'PAGADO' WHERE IdEmpresa = :e AND IdInmueble = :i")->execute([':e' => $idEmpresa, ':i' => (int) $ctr['IdInmueble']]);
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'RECIBO_EMITIR', $idRecibo, $num['Texto'] . ' · L ' . number_format($monto, 2, '.', '') . ' · contrato ' . $ctr['NoContrato'] . ($pl['usaFutura'] ? ($modo === 1 ? ' · cuota siguiente' : ' · cuota continua') . ' autorizada por ' . $nombreAut : ''));
        return ['IdRecibo' => $idRecibo, 'Numero' => $num['Texto'], 'Monto' => $monto, 'Liquidado' => $liquidado];
    }

    public static function autorizar(int $idEmpresa, string $usuario, string $clave): array
    {
        $st = self::pdo()->prepare(
            'SELECT u.IdUsuario, u.Nombre, u.Contrasena, u.Activo, r.Codigo AS Rol FROM Usuario u JOIN Rol r ON r.IdRol = u.IdRol
              WHERE u.IdEmpresa = :e AND u.Usuario = :u AND u.deleted_at IS NULL LIMIT 1'
        );
        $st->execute([':e' => $idEmpresa, ':u' => $usuario]);
        $u = $st->fetch();
        $guardada = $u ? (string) $u['Contrasena'] : '';
        $ok = $u && (int) $u['Activo'] === 1 && (preg_match('/^\$(2y|2a|argon2i|argon2id)\$/', $guardada) ? password_verify($clave, $guardada) : hash_equals($guardada, $clave));
        if (!$ok || !in_array($u['Rol'], ['ADMIN', 'GERENTE'], true)) {
            throw self::error('Usuario o contraseña del jefe incorrectos, o el usuario no es administrador ni gerente.');
        }
        return ['IdUsuario' => (int) $u['IdUsuario'], 'Nombre' => $u['Nombre']];
    }

    public static function cobrar(int $idEmpresa, int $idUsuario, int $idContrato, array $d): array
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $r = self::aplicar($pdo, $idEmpresa, $idUsuario, $idContrato, $d);
            $pdo->commit();
            self::$archivosNuevos = [];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::limpiarArchivosNuevos();
            throw $e;
        }
        return $r;
    }

    public static function recibo(int $idRecibo, int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT r.IdRecibo, r.Serie, r.NoRecibo, r.FechaPago, r.FechaEmision, r.Monto, r.MetodoPago, r.Referencia, r.Observacion, r.Estado, r.MotivoAnulacion, r.FechaAnulacion, (r.ComprobanteRuta IS NOT NULL) AS TieneVoucher,
                    c.NoContrato, c.Modalidad, c.PrecioTotal, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion,
                    i.Codigo AS Inmueble, i.Bloque, i.TipoInmueble, et.Nombre AS Etapa, pr.Nombre AS Proyecto,
                    cb.Nombre AS Caja, u.Nombre AS Usuario, ua.Nombre AS UsuarioAnula,
                    em.Nombre AS Empresa, em.RazonSocial, em.RTN, em.Direccion AS EmpDireccion, em.Telefonos AS EmpTelefonos, em.Correo AS EmpCorreo, em.Logo AS EmpLogo
               FROM Recibo r
               JOIN Contrato c ON c.IdEmpresa = r.IdEmpresa AND c.IdContrato = r.IdContrato
               JOIN Cliente cl ON cl.IdEmpresa = r.IdEmpresa AND cl.IdCliente = r.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
               JOIN Empresa em ON em.IdEmpresa = r.IdEmpresa
               LEFT JOIN CajaBanco cb ON cb.IdEmpresa = r.IdEmpresa AND cb.IdCajaBanco = r.IdCajaBanco
               LEFT JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuario
               LEFT JOIN Usuario ua ON ua.IdEmpresa = r.IdEmpresa AND ua.IdUsuario = r.IdUsuarioAnula
              WHERE r.IdEmpresa = :e AND r.IdRecibo = :id"
        );
        $st->execute([':e' => $idEmpresa, ':id' => $idRecibo]);
        $r = $st->fetch();
        if (!$r) {
            throw self::error('Recibo no encontrado.', 404);
        }
        $r['IdRecibo'] = (int) $r['IdRecibo'];
        $r['Monto'] = (float) $r['Monto'];
        $r['PrecioTotal'] = (float) $r['PrecioTotal'];
        $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']);

        $st = $pdo->prepare(
            "SELECT q.NoCuota, q.TipoCuota, d.Concepto, d.Monto FROM ReciboDetalle d LEFT JOIN Cuota q ON q.IdEmpresa = d.IdEmpresa AND q.IdCuota = d.IdCuota
              WHERE d.IdEmpresa = :e AND d.IdRecibo = :id ORDER BY q.NoCuota, d.IdDetalle"
        );
        $st->execute([':e' => $idEmpresa, ':id' => $idRecibo]);
        $detalle = array_map(function ($x) {
            $x['Monto'] = (float) $x['Monto'];
            return $x;
        }, $st->fetchAll());

        $st = $pdo->prepare('SELECT COALESCE(SUM(m.Cargo - m.Abono), 0) FROM ContratoMovimiento m JOIN Recibo r ON r.IdContrato = m.IdContrato WHERE r.IdEmpresa = :e AND r.IdRecibo = :id');
        $st->execute([':e' => $idEmpresa, ':id' => $idRecibo]);
        $r['SaldoContrato'] = round((float) $st->fetchColumn(), 2);
        return ['recibo' => $r, 'detalle' => $detalle];
    }

    public static function recientes(int $idEmpresa, string $desde, string $hasta, string $estado, string $q): array
    {
        $hoy = date('Y-m-d');
        $desde = self::fechaValida($desde) ? $desde : $hoy;
        $hasta = self::fechaValida($hasta) ? $hasta : $hoy;
        $w = 'r.IdEmpresa = :e AND r.FechaPago BETWEEN :d AND :h';
        $p = [':e' => $idEmpresa, ':d' => $desde, ':h' => $hasta];
        if (in_array($estado, ['EMITIDO', 'ANULADO'], true)) {
            $w .= ' AND r.Estado = :s';
            $p[':s'] = $estado;
        }
        if ($q !== '') {
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR c.NoContrato LIKE :q OR CONCAT(r.Serie, "-", LPAD(r.NoRecibo, 6, "0")) LIKE :q)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $st = self::pdo()->prepare(
            "SELECT r.IdRecibo, r.Serie, r.NoRecibo, r.FechaPago, r.Monto, r.MetodoPago, r.Estado, r.MotivoAnulacion, r.IdContrato,
                    c.NoContrato, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cb.Nombre AS Caja
               FROM Recibo r
               JOIN Contrato c ON c.IdEmpresa = r.IdEmpresa AND c.IdContrato = r.IdContrato
               JOIN Cliente cl ON cl.IdEmpresa = r.IdEmpresa AND cl.IdCliente = r.IdCliente
               LEFT JOIN CajaBanco cb ON cb.IdEmpresa = r.IdEmpresa AND cb.IdCajaBanco = r.IdCajaBanco
              WHERE $w ORDER BY r.IdRecibo DESC LIMIT 200"
        );
        $st->execute($p);
        $total = 0.0;
        $data = array_map(function ($r) use (&$total) {
            $r['IdRecibo'] = (int) $r['IdRecibo'];
            $r['IdContrato'] = (int) $r['IdContrato'];
            $r['Monto'] = (float) $r['Monto'];
            $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']);
            if ($r['Estado'] === 'EMITIDO') {
                $total += $r['Monto'];
            }
            return $r;
        }, $st->fetchAll());
        return ['data' => $data, 'total' => round($total, 2), 'desde' => $desde, 'hasta' => $hasta];
    }

    public static function anular(int $idEmpresa, int $idUsuario, int $idRecibo, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (preg_match_all('/./us', $motivo) < 5) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT IdRecibo, Serie, NoRecibo, IdContrato, IdCliente, Estado FROM Recibo WHERE IdEmpresa = :e AND IdRecibo = :id FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':id' => $idRecibo]);
            $r = $st->fetch();
            if (!$r) {
                throw self::error('Recibo no encontrado.', 404);
            }
            if ($r['Estado'] !== 'EMITIDO') {
                throw self::error('El recibo ya está anulado.');
            }
            $idc = (int) $r['IdContrato'];
            $ctr = self::contratoEstado($pdo, $idEmpresa, $idc);
            if (!in_array($ctr['Estado'], ['ACTIVO', 'PAGADO'], true)) {
                throw self::error('El contrato está ' . strtolower($ctr['Estado']) . ' y sus recibos no se pueden anular.');
            }
            $num = $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']);

            $cuotas = self::cuotasContrato($pdo, $idEmpresa, $idc, true);
            $porId = [];
            foreach ($cuotas as $q) {
                $porId[$q['IdCuota']] = $q;
            }
            $st = $pdo->prepare('SELECT IdCuota, Concepto, Monto FROM ReciboDetalle WHERE IdEmpresa = :e AND IdRecibo = :id');
            $st->execute([':e' => $idEmpresa, ':id' => $idRecibo]);
            $total = 0.0;
            foreach ($st->fetchAll() as $d) {
                $total += (float) $d['Monto'];
                $iq = (int) $d['IdCuota'];
                if (!isset($porId[$iq])) {
                    continue;
                }
                $m = (float) $d['Monto'];
                if ($d['Concepto'] === 'ABONO_EXTRA') {
                    $porId[$iq]['CapitalProgramado'] = round($porId[$iq]['CapitalProgramado'] + $m, 2);
                } elseif ($d['Concepto'] === 'MORA') {
                    $porId[$iq]['MoraPagada'] = round($porId[$iq]['MoraPagada'] - $m, 2);
                } elseif ($d['Concepto'] === 'INTERES') {
                    $porId[$iq]['InteresPagado'] = round($porId[$iq]['InteresPagado'] - $m, 2);
                } else {
                    $porId[$iq]['CapitalPagado'] = round($porId[$iq]['CapitalPagado'] - $m, 2);
                }
            }
            $upd = $pdo->prepare('UPDATE Cuota SET CapitalProgramado = :cg, CapitalPagado = :cp, InteresPagado = :ip, MoraPagada = :mp, Estado = :es WHERE IdEmpresa = :e AND IdCuota = :q');
            foreach ($porId as $q) {
                $q['Estado'] = self::estadoCuota($q);
                $upd->execute([':cg' => $q['CapitalProgramado'], ':cp' => max(0, $q['CapitalPagado']), ':ip' => max(0, $q['InteresPagado']), ':mp' => max(0, $q['MoraPagada']), ':es' => $q['Estado'], ':e' => $idEmpresa, ':q' => $q['IdCuota']]);
            }
            $total = round($total, 2);
            $pdo->prepare(
                "INSERT INTO ContratoMovimiento (IdEmpresa, IdContrato, IdCliente, TipoMov, Concepto, Cargo, Abono, IdRecibo, IdUsuario)
                 VALUES (:e, :c, :cl, 'ANULACION_RECIBO', :co, :ca, 0, :r, :u)"
            )->execute([':e' => $idEmpresa, ':c' => $idc, ':cl' => (int) $r['IdCliente'], ':co' => self::cortar('Anulación del recibo ' . $num . ': ' . $motivo, 255), ':ca' => $total, ':r' => $idRecibo, ':u' => $idUsuario]);
            $pdo->prepare("UPDATE MovimientoContable SET Estado = 'ANULADO', MotivoAnulacion = :m, anulado_at = NOW(), IdUsuarioAnula = :u WHERE IdEmpresa = :e AND IdRecibo = :r AND Estado = 'VIGENTE'")
                ->execute([':m' => self::cortar('Anulación del recibo ' . $num . ': ' . $motivo, 255), ':u' => $idUsuario, ':e' => $idEmpresa, ':r' => $idRecibo]);
            $pdo->prepare("UPDATE Recibo SET Estado = 'ANULADO', MotivoAnulacion = :m, IdUsuarioAnula = :u, FechaAnulacion = NOW() WHERE IdEmpresa = :e AND IdRecibo = :r")
                ->execute([':m' => $motivo, ':u' => $idUsuario, ':e' => $idEmpresa, ':r' => $idRecibo]);
            if ($ctr['Estado'] === 'PAGADO') {
                $pdo->prepare("UPDATE Contrato SET Estado = 'ACTIVO' WHERE IdEmpresa = :e AND IdContrato = :c")->execute([':e' => $idEmpresa, ':c' => $idc]);
                $pdo->prepare("UPDATE Inmueble SET EstadoComercial = :s WHERE IdEmpresa = :e AND IdInmueble = :i")
                    ->execute([':s' => $ctr['Modalidad'] === 'CONTADO' ? 'VENDIDO' : 'FINANCIADO', ':e' => $idEmpresa, ':i' => (int) $ctr['IdInmueble']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'RECIBO_ANULAR', $idRecibo, $num . ': ' . $motivo);
    }

    private static function contratoEstado(PDO $pdo, int $idEmpresa, int $idContrato): array
    {
        $st = $pdo->prepare('SELECT Estado, Modalidad, IdInmueble FROM Contrato WHERE IdEmpresa = :e AND IdContrato = :c FOR UPDATE');
        $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
        return $st->fetch();
    }
}
