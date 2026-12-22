<?php
require_once __DIR__ . '/../config/conexion.php';

class PasskeyModel
{
    private const RETO_SEG = 120;
    private const MAX_POR_USUARIO = 5;

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function sesion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private static function deb64u(string $s): string
    {
        $r = base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
        if ($r === false) {
            throw new InvalidArgumentException('Datos de huella no válidos.');
        }
        return $r;
    }

    private static function host(): string
    {
        $h = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        return preg_replace('/:\d+$/', '', $h);
    }

    private static function esHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    private static function soportado(): void
    {
        $h = self::host();
        if (!self::esHttps() && $h !== 'localhost' && $h !== '127.0.0.1') {
            throw new InvalidArgumentException('La huella solo funciona con conexión segura (https).');
        }
        if (!function_exists('openssl_verify')) {
            throw new InvalidArgumentException('El servidor no tiene OpenSSL.');
        }
    }

    private static function nuevoReto(string $tipo): string
    {
        self::sesion();
        $c = self::b64u(random_bytes(32));
        $_SESSION['pk_reto'] = ['c' => $c, 't' => time(), 'k' => $tipo];
        return $c;
    }

    private static function tomarReto(string $tipo): string
    {
        self::sesion();
        $r = $_SESSION['pk_reto'] ?? null;
        unset($_SESSION['pk_reto']);
        if (!$r || $r['k'] !== $tipo || $r['t'] < time() - self::RETO_SEG) {
            throw new InvalidArgumentException('La solicitud expiró. Intente de nuevo.');
        }
        return $r['c'];
    }

    private static function validarCliente(string $clientRaw, string $tipo, string $reto): void
    {
        $c = json_decode($clientRaw, true);
        if (!is_array($c) || ($c['type'] ?? '') !== $tipo || !hash_equals($reto, (string) ($c['challenge'] ?? ''))) {
            throw new InvalidArgumentException('No se pudo verificar la huella.');
        }
        $o = parse_url((string) ($c['origin'] ?? ''));
        $host = strtolower((string) ($o['host'] ?? ''));
        $esquema = strtolower((string) ($o['scheme'] ?? ''));
        if ($host !== self::host() || ($esquema !== 'https' && $host !== 'localhost' && $host !== '127.0.0.1')) {
            throw new InvalidArgumentException('Origen no válido para la huella.');
        }
    }

    public static function opcionesLogin(): array
    {
        self::soportado();
        return [
            'challenge'        => self::nuevoReto('login'),
            'rpId'             => self::host(),
            'timeout'          => 60000,
            'userVerification' => 'required',
            'allowCredentials' => [],
        ];
    }

    public static function opcionesRegistro(int $idEmpresa, int $idUsuario): array
    {
        self::soportado();
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT Usuario, Nombre FROM Usuario WHERE IdEmpresa = :e AND IdUsuario = :u');
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        $u = $st->fetch();
        if (!$u) {
            throw new InvalidArgumentException('Usuario no encontrado.');
        }
        $st = $pdo->prepare('SELECT CredId FROM UsuarioPasskey WHERE IdEmpresa = :e AND IdUsuario = :u');
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        $excluir = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $cid) {
            $excluir[] = ['type' => 'public-key', 'id' => $cid];
        }
        if (count($excluir) >= self::MAX_POR_USUARIO) {
            throw new InvalidArgumentException('Ya tiene ' . self::MAX_POR_USUARIO . ' dispositivos registrados. Quite uno para agregar otro.');
        }
        return [
            'challenge'              => self::nuevoReto('reg'),
            'rp'                     => ['name' => 'LottinApp', 'id' => self::host()],
            'user'                   => [
                'id'          => self::b64u($idEmpresa . ':' . $idUsuario),
                'name'        => (string) $u['Usuario'],
                'displayName' => (string) ($u['Nombre'] ?: $u['Usuario']),
            ],
            'pubKeyCredParams'       => [['type' => 'public-key', 'alg' => -7], ['type' => 'public-key', 'alg' => -257]],
            'authenticatorSelection' => ['residentKey' => 'required', 'requireResidentKey' => true, 'userVerification' => 'required'],
            'attestation'            => 'none',
            'excludeCredentials'     => $excluir,
            'timeout'                => 60000,
        ];
    }

    public static function registrar(int $idEmpresa, int $idUsuario, array $in): array
    {
        self::soportado();
        $reto = self::tomarReto('reg');
        $credId = (string) ($in['id'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{16,512}$/', $credId)) {
            throw new InvalidArgumentException('Datos de huella no válidos.');
        }
        self::validarCliente(self::deb64u((string) ($in['clientDataJSON'] ?? '')), 'webauthn.create', $reto);

        $alg = (int) ($in['alg'] ?? 0);
        if ($alg !== -7 && $alg !== -257) {
            throw new InvalidArgumentException('Este dispositivo usa un tipo de llave no compatible.');
        }
        $der = self::deb64u((string) ($in['publicKey'] ?? ''));
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $k = openssl_pkey_get_public($pem);
        $det = $k ? openssl_pkey_get_details($k) : null;
        if (!$det || ($alg === -7 && $det['type'] !== OPENSSL_KEYTYPE_EC) || ($alg === -257 && $det['type'] !== OPENSSL_KEYTYPE_RSA)) {
            throw new InvalidArgumentException('Llave pública no válida.');
        }

        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT COUNT(*) FROM UsuarioPasskey WHERE IdEmpresa = :e AND IdUsuario = :u');
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        if ((int) $st->fetchColumn() >= self::MAX_POR_USUARIO) {
            throw new InvalidArgumentException('Ya tiene ' . self::MAX_POR_USUARIO . ' dispositivos registrados.');
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM UsuarioPasskey WHERE CredId = :c');
        $st->execute([':c' => $credId]);
        if ((int) $st->fetchColumn() > 0) {
            throw new InvalidArgumentException('Este dispositivo ya está registrado.');
        }

        $nombre = trim((string) ($in['nombre'] ?? ''));
        $nombre = $nombre === '' ? 'Dispositivo' : (preg_match('/^.{0,60}/us', $nombre, $m) ? $m[0] : 'Dispositivo');
        $pdo->prepare(
            'INSERT INTO UsuarioPasskey (IdEmpresa, IdUsuario, CredId, ClavePublica, Algoritmo, Nombre)
             VALUES (:e, :u, :c, :k, :a, :n)'
        )->execute([':e' => $idEmpresa, ':u' => $idUsuario, ':c' => $credId, ':k' => $pem, ':a' => $alg, ':n' => $nombre]);
        $id = (int) $pdo->lastInsertId();
        self::evento($pdo, $idEmpresa, $idUsuario, 'PASSKEY_ALTA', $id, 'Huella registrada: ' . $nombre);
        return ['ok' => true, 'id' => $id];
    }

    public static function verificarLogin(array $in): int
    {
        self::soportado();
        $reto = self::tomarReto('login');
        $credId = (string) ($in['id'] ?? '');
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT * FROM UsuarioPasskey WHERE CredId = :c LIMIT 1');
        $st->execute([':c' => $credId]);
        $pk = $st->fetch();
        if (!$pk) {
            throw new InvalidArgumentException('Este dispositivo no está registrado. Ingrese con su contraseña y active la huella desde su menú.');
        }
        $uid = (int) $pk['IdUsuario'];
        $emp = (int) $pk['IdEmpresa'];
        try {
            $clientRaw = self::deb64u((string) ($in['clientDataJSON'] ?? ''));
            $auth = self::deb64u((string) ($in['authenticatorData'] ?? ''));
            $sig = self::deb64u((string) ($in['signature'] ?? ''));
            self::validarCliente($clientRaw, 'webauthn.get', $reto);
            if (strlen($auth) < 37 || !hash_equals(hash('sha256', self::host(), true), substr($auth, 0, 32))) {
                throw new InvalidArgumentException('No se pudo verificar la huella.');
            }
            $flags = ord($auth[32]);
            if (($flags & 0x01) === 0 || ($flags & 0x04) === 0) {
                throw new InvalidArgumentException('Se requiere verificar su huella o rostro.');
            }
            $ok = openssl_verify($auth . hash('sha256', $clientRaw, true), $sig, $pk['ClavePublica'], OPENSSL_ALGO_SHA256);
            if ($ok !== 1) {
                throw new InvalidArgumentException('No se pudo verificar la huella.');
            }
            $cnt = (int) unpack('N', substr($auth, 33, 4))[1];
            $prev = (int) $pk['Contador'];
            if (($cnt !== 0 || $prev !== 0) && $cnt <= $prev) {
                throw new InvalidArgumentException('Esta huella fue rechazada por seguridad. Quítela y regístrela de nuevo.');
            }
        } catch (InvalidArgumentException $e) {
            self::evento($pdo, $emp, $uid, 'LOGIN_FALLIDO', (int) $pk['IdPasskey'], 'Huella rechazada: ' . $e->getMessage());
            usleep(300000);
            throw $e;
        }
        $pdo->prepare('UPDATE UsuarioPasskey SET Contador = :c, UltimoUso = NOW() WHERE IdPasskey = :id')
            ->execute([':c' => $cnt, ':id' => $pk['IdPasskey']]);
        return $uid;
    }

    public static function listar(int $idEmpresa, int $idUsuario): array
    {
        $st = self::pdo()->prepare(
            'SELECT IdPasskey, Nombre, Creado, UltimoUso FROM UsuarioPasskey
              WHERE IdEmpresa = :e AND IdUsuario = :u ORDER BY Creado'
        );
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        return $st->fetchAll();
    }

    public static function todas(int $idEmpresa): array
    {
        $st = self::pdo()->prepare(
            'SELECT p.IdPasskey, p.Nombre, p.Creado, p.UltimoUso, u.Usuario, u.Nombre AS NombreUsuario
               FROM UsuarioPasskey p JOIN Usuario u ON u.IdEmpresa = p.IdEmpresa AND u.IdUsuario = p.IdUsuario
              WHERE p.IdEmpresa = :e ORDER BY u.Usuario, p.Creado'
        );
        $st->execute([':e' => $idEmpresa]);
        return $st->fetchAll();
    }

    public static function quitar(int $idEmpresa, int $idUsuario, bool $esAdmin, int $idPasskey): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT IdUsuario, Nombre FROM UsuarioPasskey WHERE IdPasskey = :id AND IdEmpresa = :e');
        $st->execute([':id' => $idPasskey, ':e' => $idEmpresa]);
        $pk = $st->fetch();
        if (!$pk) {
            throw new InvalidArgumentException('Registro no encontrado.');
        }
        if ((int) $pk['IdUsuario'] !== $idUsuario && !$esAdmin) {
            throw new InvalidArgumentException('No tiene permiso para quitar esta huella.');
        }
        $pdo->prepare('DELETE FROM UsuarioPasskey WHERE IdPasskey = :id AND IdEmpresa = :e')
            ->execute([':id' => $idPasskey, ':e' => $idEmpresa]);
        self::evento($pdo, $idEmpresa, $idUsuario, 'PASSKEY_BAJA', $idPasskey, 'Huella quitada: ' . $pk['Nombre'] . ' (usuario ' . (int) $pk['IdUsuario'] . ')');
        return ['ok' => true];
    }

    private static function evento(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'UsuarioPasskey', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => preg_match('/^.{0,500}/us', $detalle, $m) ? $m[0] : '',
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[PasskeyModel] ' . $e->getMessage());
        }
    }
}
