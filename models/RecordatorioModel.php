<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/CorreoService.php';

class RecordatorioModel
{
    private const REPETICIONES = ['NINGUNA', 'DIARIA', 'SEMANAL', 'MENSUAL', 'ANUAL'];
    private const ANTICIPOS = [0, 15, 30, 60, 120, 1440, 2880, 10080];
    private const MAX_INTENTOS = 5;
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    private const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function error(string $msg, int $code = 0): InvalidArgumentException
    {
        return new InvalidArgumentException($msg, $code);
    }

    private static function largo(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int) preg_match_all('/./us', $s);
    }

    private static function cortar(string $s, int $ini, int $max): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($s, $ini, $max, 'UTF-8');
        }
        return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : substr($s, $ini, $max);
    }

    private static function ahora(): string
    {
        return date('Y-m-d H:i:s');
    }

    private static function sumar(DateTime $d, string $rep, int $diaOriginal): DateTime
    {
        $n = clone $d;
        if ($rep === 'DIARIA') {
            return $n->modify('+1 day');
        }
        if ($rep === 'SEMANAL') {
            return $n->modify('+7 days');
        }
        if ($rep === 'MENSUAL' || $rep === 'ANUAL') {
            $y = (int) $n->format('Y');
            $m = (int) $n->format('n');
            if ($rep === 'MENSUAL') {
                $m++;
                if ($m > 12) {
                    $m = 1;
                    $y++;
                }
            } else {
                $y++;
            }
            $dim = (int) (new DateTime(sprintf('%04d-%02d-01', $y, $m)))->format('t');
            $n->setDate($y, $m, min(max(1, $diaOriginal), $dim));
            return $n;
        }
        return $n;
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    private static function horaValida(string $h): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h);
    }

    private static function correos(string $txt): array
    {
        $lista = [];
        foreach (preg_split('/[\s,;]+/', trim($txt)) as $c) {
            $c = strtolower(trim($c));
            if ($c === '') {
                continue;
            }
            if (!filter_var($c, FILTER_VALIDATE_EMAIL) || strlen($c) > 120) {
                throw self::error('El correo "' . $c . '" no es válido.');
            }
            $lista[$c] = $c;
        }
        if (count($lista) > 10) {
            throw self::error('Máximo 10 correos por recordatorio.');
        }
        return array_values($lista);
    }

    private static function fila(array $r): array
    {
        $r['IdRecordatorio'] = (int) $r['IdRecordatorio'];
        $r['AnticipoMin'] = (int) $r['AnticipoMin'];
        $r['Intentos'] = (int) $r['Intentos'];
        $r['Fecha'] = substr($r['FechaHora'], 0, 10);
        $r['Hora'] = substr($r['FechaHora'], 11, 5);
        return $r;
    }

    private static function obtenerPropio(PDO $pdo, int $idEmpresa, int $idUsuario, bool $admin, int $id): array
    {
        $st = $pdo->prepare('SELECT * FROM Recordatorio WHERE IdEmpresa = :e AND IdRecordatorio = :id');
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $r = $st->fetch();
        if (!$r || (!$admin && (int) $r['IdUsuario'] !== $idUsuario)) {
            throw self::error('Recordatorio no encontrado.', 404);
        }
        return $r;
    }

    public static function mes(int $idEmpresa, int $idUsuario, bool $admin, string $mes): array
    {
        $pdo = self::pdo();
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            $mes = date('Y-m');
        }
        $ini = new DateTime($mes . '-01 00:00:00');
        $fin = (clone $ini)->modify('last day of this month')->setTime(23, 59, 59);
        $w = 'r.IdEmpresa = :e' . ($admin ? '' : ' AND r.IdUsuario = :u');
        $p = [':e' => $idEmpresa];
        if (!$admin) {
            $p[':u'] = $idUsuario;
        }
        $st = $pdo->prepare("SELECT r.*, u.Nombre AS Creador FROM Recordatorio r LEFT JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuario
                              WHERE $w AND (r.Estado <> 'ACTIVO' OR r.Repeticion = 'NINGUNA' OR r.FechaHora <= :fin) ORDER BY r.FechaHora");
        $st->execute($p + [':fin' => $fin->format('Y-m-d H:i:s')]);
        $items = [];
        foreach ($st->fetchAll() as $r) {
            $base = self::fila($r);
            $rec = $r['Estado'] === 'ACTIVO' && $r['Repeticion'] !== 'NINGUNA';
            if (!$rec) {
                if ($r['FechaHora'] >= $ini->format('Y-m-d H:i:s') && $r['FechaHora'] <= $fin->format('Y-m-d H:i:s')) {
                    $base['Proyectado'] = false;
                    $items[] = $base;
                }
                continue;
            }
            $d = new DateTime($r['FechaHora']);
            $primero = true;
            for ($i = 0; $i < 400 && $d <= $fin; $i++) {
                if ($d >= $ini) {
                    $x = $base;
                    $x['Fecha'] = $d->format('Y-m-d');
                    $x['Hora'] = $d->format('H:i');
                    $x['Proyectado'] = !$primero;
                    $items[] = $x;
                }
                $primero = false;
                $d = self::sumar($d, $r['Repeticion'], (int) $r['DiaOriginal']);
            }
        }
        usort($items, function ($a, $b) {
            return strcmp($a['Fecha'] . $a['Hora'], $b['Fecha'] . $b['Hora']);
        });

        $st = $pdo->prepare("SELECT r.IdRecordatorio, r.Titulo, r.FechaHora, r.Repeticion FROM Recordatorio r WHERE $w AND r.Estado = 'ACTIVO' AND r.FechaHora >= :ahora ORDER BY r.FechaHora LIMIT 8");
        $st->execute($p + [':ahora' => self::ahora()]);
        $proximos = array_map(function ($r) {
            $r['IdRecordatorio'] = (int) $r['IdRecordatorio'];
            $r['Fecha'] = substr($r['FechaHora'], 0, 10);
            $r['Hora'] = substr($r['FechaHora'], 11, 5);
            return $r;
        }, $st->fetchAll());

        return ['mes' => $mes, 'items' => $items, 'proximos' => $proximos];
    }

    public static function ver(int $idEmpresa, int $idUsuario, bool $admin, int $id): array
    {
        $pdo = self::pdo();
        $r = self::fila(self::obtenerPropio($pdo, $idEmpresa, $idUsuario, $admin, $id));
        $st = $pdo->prepare('SELECT FechaProgramada, FechaEnvio, Resultado, Detalle FROM RecordatorioEnvio WHERE IdRecordatorio = :id ORDER BY IdEnvio DESC LIMIT 8');
        $st->execute([':id' => $id]);
        $r['Envios'] = $st->fetchAll();
        return $r;
    }

    public static function guardar(int $idEmpresa, int $idUsuario, bool $admin, array $d): int
    {
        $pdo = self::pdo();
        $id = (int) ($d['IdRecordatorio'] ?? 0);
        $titulo = trim((string) ($d['Titulo'] ?? ''));
        $desc = trim((string) ($d['Descripcion'] ?? ''));
        $fecha = trim((string) ($d['Fecha'] ?? ''));
        $hora = trim((string) ($d['Hora'] ?? ''));
        $anticipo = (int) ($d['AnticipoMin'] ?? 0);
        $rep = (string) ($d['Repeticion'] ?? 'NINGUNA');
        if ($titulo === '' || self::largo($titulo) > 120) {
            throw self::error('Escriba un título de hasta 120 caracteres.');
        }
        if (self::largo($desc) > 1000) {
            throw self::error('La descripción admite hasta 1000 caracteres.');
        }
        if (!self::fechaValida($fecha) || !self::horaValida($hora)) {
            throw self::error('Indique una fecha y hora válidas.');
        }
        if (!in_array($anticipo, self::ANTICIPOS, true)) {
            throw self::error('Anticipación no válida.');
        }
        if (!in_array($rep, self::REPETICIONES, true)) {
            throw self::error('Repetición no válida.');
        }
        $fh = new DateTime($fecha . ' ' . $hora . ':00');
        if ($fh->format('Y-m-d H:i:s') <= self::ahora()) {
            throw self::error('La fecha y hora del recordatorio deben ser futuras.');
        }
        $correos = self::correos((string) ($d['Destinatarios'] ?? ''));
        if (!$correos) {
            $st = $pdo->prepare('SELECT Correo FROM Usuario WHERE IdEmpresa = :e AND IdUsuario = :u');
            $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
            $propio = (string) $st->fetchColumn();
            if ($propio === '' || !filter_var($propio, FILTER_VALIDATE_EMAIL)) {
                throw self::error('Indique al menos un correo destinatario.');
            }
            $correos = [strtolower($propio)];
        }
        $envio = (clone $fh)->modify('-' . $anticipo . ' minutes')->format('Y-m-d H:i:s');
        $p = [
            ':t' => $titulo,
            ':d' => $desc !== '' ? $desc : null,
            ':fh' => $fh->format('Y-m-d H:i:s'),
            ':do' => (int) $fh->format('j'),
            ':a' => $anticipo,
            ':rp' => $rep,
            ':dest' => implode(', ', $correos),
            ':pe' => $envio,
        ];
        if ($id > 0) {
            self::obtenerPropio($pdo, $idEmpresa, $idUsuario, $admin, $id);
            $pdo->prepare("UPDATE Recordatorio SET Titulo = :t, Descripcion = :d, FechaHora = :fh, DiaOriginal = :do, AnticipoMin = :a, Repeticion = :rp,
                           Destinatarios = :dest, Estado = 'ACTIVO', ProximoEnvio = :pe, Intentos = 0, UltimoError = NULL WHERE IdEmpresa = :e AND IdRecordatorio = :id")
                ->execute($p + [':e' => $idEmpresa, ':id' => $id]);
            return $id;
        }
        $pdo->prepare('INSERT INTO Recordatorio (IdEmpresa, IdUsuario, Titulo, Descripcion, FechaHora, DiaOriginal, AnticipoMin, Repeticion, Destinatarios, ProximoEnvio)
                       VALUES (:e, :u, :t, :d, :fh, :do, :a, :rp, :dest, :pe)')
            ->execute($p + [':e' => $idEmpresa, ':u' => $idUsuario]);
        return (int) $pdo->lastInsertId();
    }

    public static function cancelar(int $idEmpresa, int $idUsuario, bool $admin, int $id): void
    {
        $pdo = self::pdo();
        self::obtenerPropio($pdo, $idEmpresa, $idUsuario, $admin, $id);
        $pdo->prepare("UPDATE Recordatorio SET Estado = 'CANCELADO', ProximoEnvio = NULL WHERE IdEmpresa = :e AND IdRecordatorio = :id")->execute([':e' => $idEmpresa, ':id' => $id]);
    }

    public static function eliminar(int $idEmpresa, int $idUsuario, bool $admin, int $id): void
    {
        $pdo = self::pdo();
        self::obtenerPropio($pdo, $idEmpresa, $idUsuario, $admin, $id);
        $pdo->prepare('DELETE FROM Recordatorio WHERE IdEmpresa = :e AND IdRecordatorio = :id')->execute([':e' => $idEmpresa, ':id' => $id]);
    }

    public static function correoUsuario(int $idEmpresa, int $idUsuario): string
    {
        $st = self::pdo()->prepare('SELECT Correo FROM Usuario WHERE IdEmpresa = :e AND IdUsuario = :u');
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        return (string) $st->fetchColumn();
    }

    public static function probarCorreo(int $idEmpresa, int $idUsuario, string $destino = ''): string
    {
        $correo = strtolower(trim($destino));
        if ($correo === '') {
            $correo = self::correoUsuario($idEmpresa, $idUsuario);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw self::error($destino !== '' ? 'El correo indicado no es válido.' : 'Su usuario no tiene un correo registrado. Escriba un correo para la prueba.');
        }
        $svc = new CorreoService();
        $hora = date('d/m/Y H:i');
        try {
            $svc->enviar([$correo], 'Prueba de correo del sistema', '<p>Este es un correo de prueba enviado el ' . $hora . '. Los recordatorios llegarán a esta misma dirección.</p>', "Este es un correo de prueba enviado el $hora. Los recordatorios llegarán a esta misma dirección.");
        } catch (RuntimeException $e) {
            throw self::error($e->getMessage());
        }
        return $correo;
    }

    private static function fechaLarga(DateTime $d): string
    {
        return ucfirst(self::DIAS[(int) $d->format('w')]) . ' ' . $d->format('j') . ' de ' . self::MESES[(int) $d->format('n') - 1] . ' de ' . $d->format('Y') . ', ' . $d->format('h:i A');
    }

    private static function textoAnticipo(int $min): string
    {
        $m = [15 => '15 minutos', 30 => '30 minutos', 60 => '1 hora', 120 => '2 horas', 1440 => '1 día', 2880 => '2 días', 10080 => '1 semana'];
        return $m[$min] ?? '';
    }

    private static function armarCorreo(array $r, string $empresa, string $creador): array
    {
        $fh = new DateTime($r['FechaHora']);
        $cuando = self::fechaLarga($fh);
        $aviso = $r['AnticipoMin'] > 0 ? 'Aviso con ' . self::textoAnticipo((int) $r['AnticipoMin']) . ' de anticipación.' : '';
        $e = function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };
        $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;border:1px solid #e0e0e0;border-radius:8px;overflow:hidden">'
            . '<div style="background:#c2185b;color:#fff;padding:14px 18px;font-size:15px">' . $e($empresa) . ' · Recordatorio</div>'
            . '<div style="padding:18px"><h2 style="margin:0 0 8px;font-size:20px;color:#263238">' . $e($r['Titulo']) . '</h2>'
            . '<p style="margin:0 0 12px;color:#455a64"><b>' . $e($cuando) . '</b></p>'
            . ($r['Descripcion'] ? '<p style="white-space:pre-line;color:#37474f">' . $e($r['Descripcion']) . '</p>' : '')
            . ($aviso !== '' ? '<p style="color:#78909c;font-size:13px">' . $e($aviso) . '</p>' : '')
            . '<hr style="border:none;border-top:1px solid #eceff1;margin:16px 0"><p style="color:#90a4ae;font-size:12px;margin:0">Creado por ' . $e($creador) . '. Este mensaje fue generado automáticamente.</p></div></div>';
        $texto = $empresa . " - Recordatorio\n\n" . $r['Titulo'] . "\n" . $cuando . "\n" . ($r['Descripcion'] ? "\n" . $r['Descripcion'] . "\n" : '') . ($aviso !== '' ? "\n" . $aviso . "\n" : '') . "\nCreado por " . $creador . '. Mensaje automático.';
        return [$r['Titulo'] . ' - ' . $fh->format('d/m/Y h:i A'), $html, $texto];
    }

    private static function crearAvisos(PDO $pdo, array $r): void
    {
        $ids = [(int) $r['IdUsuario'] => true];
        foreach (self::correos((string) $r['Destinatarios']) as $c) {
            $st = $pdo->prepare('SELECT IdUsuario FROM Usuario WHERE IdEmpresa = :e AND LOWER(TRIM(Correo)) = :c AND Activo = 1 AND deleted_at IS NULL');
            $st->execute([':e' => $r['IdEmpresa'], ':c' => $c]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $u) {
                $ids[(int) $u] = true;
            }
        }
        $ins = $pdo->prepare('INSERT IGNORE INTO RecordatorioAviso (IdEmpresa, IdUsuario, IdRecordatorio, Titulo, FechaEvento, FechaAviso) VALUES (:e, :u, :r, :t, :fe, :fa)');
        foreach (array_keys($ids) as $u) {
            $ins->execute([':e' => $r['IdEmpresa'], ':u' => $u, ':r' => $r['IdRecordatorio'], ':t' => self::cortar($r['Titulo'], 0, 120), ':fe' => $r['FechaHora'], ':fa' => self::ahora()]);
        }
    }

    public static function avisos(int $idEmpresa, int $idUsuario): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM RecordatorioAviso WHERE IdEmpresa = :e AND IdUsuario = :u AND Visto = 0');
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        $total = (int) $st->fetchColumn();
        $st = $pdo->prepare('SELECT IdAviso, IdRecordatorio, Tipo, IdReclamo, Titulo, FechaEvento, FechaAviso, Visto FROM RecordatorioAviso WHERE IdEmpresa = :e AND IdUsuario = :u ORDER BY IdAviso DESC LIMIT 10');
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        $lista = array_map(function ($a) {
            $a['IdAviso'] = (int) $a['IdAviso'];
            $a['IdRecordatorio'] = (int) $a['IdRecordatorio'];
            $a['IdReclamo'] = (int) $a['IdReclamo'];
            $a['Visto'] = (int) $a['Visto'];
            return $a;
        }, $st->fetchAll());
        return ['pendientes' => $total, 'data' => $lista, 'ahora' => self::ahora()];
    }

    public static function marcarVisto(int $idEmpresa, int $idUsuario, int $idAviso): void
    {
        $sql = 'UPDATE RecordatorioAviso SET Visto = 1 WHERE IdEmpresa = :e AND IdUsuario = :u AND Visto = 0' . ($idAviso > 0 ? ' AND IdAviso = :a' : '');
        $p = [':e' => $idEmpresa, ':u' => $idUsuario];
        if ($idAviso > 0) {
            $p[':a'] = $idAviso;
        }
        self::pdo()->prepare($sql)->execute($p);
    }

    public static function procesarPendientes(): array
    {
        $pdo = self::pdo();
        $svc = new CorreoService();
        $ahora = self::ahora();
        $st = $pdo->prepare("SELECT r.*, e.Nombre AS EmpresaNombre, u.Nombre AS Creador FROM Recordatorio r
                               JOIN Empresa e ON e.IdEmpresa = r.IdEmpresa
                               JOIN licencia li ON li.IdEmpresa = r.IdEmpresa AND li.estado = 'pagada' AND (li.fecha_proximo_cobro IS NULL OR li.fecha_proximo_cobro >= :hoy)
                               LEFT JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuario
                              WHERE r.Estado = 'ACTIVO' AND r.ProximoEnvio IS NOT NULL AND r.ProximoEnvio <= :a ORDER BY r.ProximoEnvio LIMIT 100");
        $st->execute([':a' => $ahora, ':hoy' => substr($ahora, 0, 10)]);
        $enviados = 0;
        $errores = 0;
        foreach ($st->fetchAll() as $r) {
            $lease = date('Y-m-d H:i:s', time() + 600);
            $claim = $pdo->prepare("UPDATE Recordatorio SET ProximoEnvio = :l WHERE IdRecordatorio = :id AND Estado = 'ACTIVO' AND ProximoEnvio = :old");
            $claim->execute([':l' => $lease, ':id' => $r['IdRecordatorio'], ':old' => $r['ProximoEnvio']]);
            if ($claim->rowCount() !== 1) {
                continue;
            }
            $error = null;
            try {
                self::crearAvisos($pdo, $r);
            } catch (Throwable $e) {
            }
            try {
                [$asunto, $html, $texto] = self::armarCorreo(self::fila($r), (string) $r['EmpresaNombre'], (string) ($r['Creador'] ?? ''));
                $svc->enviar(self::correos((string) $r['Destinatarios']), $asunto, $html, $texto);
            } catch (Throwable $e) {
                $error = self::cortar($e->getMessage(), 0, 250);
            }
            $fin = date('Y-m-d H:i:s');
            $log = $pdo->prepare('INSERT INTO RecordatorioEnvio (IdRecordatorio, FechaProgramada, FechaEnvio, Resultado, Detalle) VALUES (:id, :fp, :fe, :res, :det)');
            if ($error !== null && (int) $r['Intentos'] + 1 < self::MAX_INTENTOS) {
                $log->execute([':id' => $r['IdRecordatorio'], ':fp' => $r['ProximoEnvio'], ':fe' => $fin, ':res' => 'ERROR', ':det' => $error]);
                $pdo->prepare('UPDATE Recordatorio SET Intentos = Intentos + 1, UltimoError = :er, ProximoEnvio = :pe WHERE IdRecordatorio = :id')
                    ->execute([':er' => $error, ':pe' => date('Y-m-d H:i:s', time() + 300), ':id' => $r['IdRecordatorio']]);
                $errores++;
                continue;
            }
            $log->execute([':id' => $r['IdRecordatorio'], ':fp' => $r['ProximoEnvio'], ':fe' => $fin, ':res' => $error === null ? 'ENVIADO' : 'ERROR', ':det' => $error === null ? self::cortar((string) $r['Destinatarios'], 0, 250) : $error]);
            $error === null ? $enviados++ : $errores++;

            if ($r['Repeticion'] === 'NINGUNA') {
                $pdo->prepare("UPDATE Recordatorio SET Estado = 'COMPLETADO', ProximoEnvio = NULL, UltimoEnvio = :f, Intentos = 0, UltimoError = :er WHERE IdRecordatorio = :id")
                    ->execute([':f' => $fin, ':er' => $error, ':id' => $r['IdRecordatorio']]);
                continue;
            }
            $d = new DateTime($r['FechaHora']);
            $guardia = 0;
            do {
                $d = self::sumar($d, $r['Repeticion'], (int) $r['DiaOriginal']);
                $prox = (clone $d)->modify('-' . (int) $r['AnticipoMin'] . ' minutes');
                $guardia++;
            } while ($prox->format('Y-m-d H:i:s') <= $fin && $guardia < 1000);
            $pdo->prepare('UPDATE Recordatorio SET FechaHora = :fh, ProximoEnvio = :pe, UltimoEnvio = :f, Intentos = 0, UltimoError = :er WHERE IdRecordatorio = :id')
                ->execute([':fh' => $d->format('Y-m-d H:i:s'), ':pe' => $prox->format('Y-m-d H:i:s'), ':f' => $fin, ':er' => $error, ':id' => $r['IdRecordatorio']]);
        }
        try {
            $pdo->prepare('DELETE FROM RecordatorioAviso WHERE Visto = 1 AND FechaAviso < :l')->execute([':l' => date('Y-m-d H:i:s', time() - 60 * 86400)]);
        } catch (Throwable $e) {
        }
        return ['enviados' => $enviados, 'errores' => $errores];
    }
}
