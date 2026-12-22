<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/LicenciaModel.php';

class AuthModel
{
    private const PENDIENTE_SEG = 300;

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function iniciarSesion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private static function claveValida(string $guardada, string $clave): bool
    {
        if (preg_match('/^\$(2y|2a|argon2i|argon2id)\$/', $guardada)) {
            return password_verify($clave, $guardada);
        }
        return hash_equals($guardada, $clave);
    }

    private static function actualizarHash(PDO $pdo, int $idUsuario, string $guardada, string $clave): void
    {
        $esHash = (bool) preg_match('/^\$(2y|2a|argon2i|argon2id)\$/', $guardada);
        if ($esHash && !password_needs_rehash($guardada, PASSWORD_DEFAULT)) {
            return;
        }
        try {
            $pdo->prepare('UPDATE Usuario SET Contrasena = :c WHERE IdUsuario = :id')
                ->execute([':c' => password_hash($clave, PASSWORD_DEFAULT), ':id' => $idUsuario]);
        } catch (Throwable $e) {
            error_log('[AuthModel] hash: ' . $e->getMessage());
        }
    }

    public static function login(string $usuario, string $clave): array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            'SELECT u.IdUsuario, u.IdEmpresa, u.IdProyecto, u.Nombre, u.Usuario, u.Contrasena, u.Activo, u.deleted_at,
                    r.Codigo AS Rol, r.NombreRol AS RolNombre, e.Nombre AS Empresa, e.Estado AS EmpresaEstado
               FROM Usuario u
               JOIN Rol r ON r.IdRol = u.IdRol
               JOIN Empresa e ON e.IdEmpresa = u.IdEmpresa
              WHERE u.Usuario = :u LIMIT 1'
        );
        $stmt->execute([':u' => $usuario]);
        $user = $stmt->fetch();

        if (
            !$user
            || !self::claveValida((string) $user['Contrasena'], $clave)
            || (int) $user['Activo'] !== 1
            || $user['deleted_at'] !== null
            || (int) $user['EmpresaEstado'] !== 1
        ) {
            usleep(400000);
            self::evento(
                $pdo,
                $user ? (int) $user['IdEmpresa'] : null,
                $user ? (int) $user['IdUsuario'] : null,
                'LOGIN_FALLIDO',
                'Intento de acceso fallido para el usuario "' . self::recortar($usuario, 50) . '"'
            );
            return ['ok' => false, 'msg' => 'Usuario o contraseña incorrectos.'];
        }

        $lic = LicenciaModel::estado((int) $user['IdEmpresa']);
        if (!$lic['activa']) {
            self::evento($pdo, (int) $user['IdEmpresa'], (int) $user['IdUsuario'], 'LOGIN_FALLIDO', 'Acceso bloqueado: licencia ' . $lic['motivo']);
            return ['ok' => false, 'msg' => rtrim(LicenciaModel::texto($lic), '. ') . '. Contacte a su proveedor del sistema.'];
        }

        self::actualizarHash($pdo, (int) $user['IdUsuario'], (string) $user['Contrasena'], $clave);
        unset($user['Contrasena']);

        return self::continuar($pdo, $user);
    }

    public static function loginPasskey(int $idUsuario): array
    {
        $pdo  = self::pdo();
        $stmt = $pdo->prepare(
            'SELECT u.IdUsuario, u.IdEmpresa, u.IdProyecto, u.Nombre, u.Usuario, u.Activo, u.deleted_at,
                    r.Codigo AS Rol, r.NombreRol AS RolNombre, e.Nombre AS Empresa, e.Estado AS EmpresaEstado
               FROM Usuario u
               JOIN Rol r ON r.IdRol = u.IdRol
               JOIN Empresa e ON e.IdEmpresa = u.IdEmpresa
              WHERE u.IdUsuario = :id LIMIT 1'
        );
        $stmt->execute([':id' => $idUsuario]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['Activo'] !== 1 || $user['deleted_at'] !== null || (int) $user['EmpresaEstado'] !== 1) {
            self::evento($pdo, $user ? (int) $user['IdEmpresa'] : null, $user ? (int) $user['IdUsuario'] : null, 'LOGIN_FALLIDO', 'Acceso con huella rechazado: usuario inactivo');
            return ['ok' => false, 'msg' => 'Usuario inactivo. Contacte al administrador.'];
        }

        $lic = LicenciaModel::estado((int) $user['IdEmpresa']);
        if (!$lic['activa']) {
            self::evento($pdo, (int) $user['IdEmpresa'], (int) $user['IdUsuario'], 'LOGIN_FALLIDO', 'Acceso bloqueado: licencia ' . $lic['motivo']);
            return ['ok' => false, 'msg' => rtrim(LicenciaModel::texto($lic), '. ') . '. Contacte a su proveedor del sistema.'];
        }

        return self::continuar($pdo, $user);
    }

    private static function continuar(PDO $pdo, array $user): array
    {
        if ($user['IdProyecto'] !== null) {
            $proy = self::proyecto((int) $user['IdEmpresa'], (int) $user['IdProyecto']);
            if (!$proy) {
                return ['ok' => false, 'msg' => 'Su proyecto está inactivo. Contacte al administrador.'];
            }
            return self::abrirSesion($pdo, $user, $proy);
        }

        return self::abrirSesion($pdo, $user, ['IdProyecto' => 0, 'Nombre' => 'Todos los proyectos', 'Empresa' => $user['Empresa']]);
    }

    public static function elegirProyecto(int $idProyecto): array
    {
        self::iniciarSesion();
        $p = $_SESSION['login_pendiente'] ?? null;
        if (!$p || $p['hasta'] < time()) {
            unset($_SESSION['login_pendiente']);
            return ['ok' => false, 'msg' => 'La sesión de inicio expiró. Ingrese de nuevo.'];
        }

        $proy = self::proyecto((int) $p['user']['IdEmpresa'], $idProyecto);
        if (!$proy) {
            return ['ok' => false, 'msg' => 'Proyecto no válido.'];
        }

        return self::abrirSesion(self::pdo(), $p['user'], $proy);
    }

    public static function logout(): void
    {
        self::iniciarSesion();
        $id = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($id > 0) {
            self::evento(self::pdo(), (int) ($_SESSION['IdEmpresa'] ?? 0) ?: null, $id, 'LOGOUT', 'Cierre de sesión');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    private static function proyecto(int $idEmpresa, int $idProyecto): ?array
    {
        $st = self::pdo()->prepare(
            "SELECT p.IdProyecto, p.IdEmpresa, p.Nombre, e.Nombre AS Empresa
               FROM Proyecto p
               JOIN Empresa e ON e.IdEmpresa = p.IdEmpresa
              WHERE p.IdProyecto = :p AND p.IdEmpresa = :e AND p.Estado = 'ACTIVO' AND p.deleted_at IS NULL"
        );
        $st->execute([':p' => $idProyecto, ':e' => $idEmpresa]);
        return $st->fetch() ?: null;
    }

    private static function proyectosDeEmpresa(PDO $pdo, int $idEmpresa): array
    {
        $st = $pdo->prepare(
            "SELECT IdProyecto, IdEmpresa, Nombre FROM Proyecto
              WHERE IdEmpresa = :e AND Estado = 'ACTIVO' AND deleted_at IS NULL ORDER BY Nombre"
        );
        $st->execute([':e' => $idEmpresa]);
        return $st->fetchAll();
    }

    private static function avisoLicencia(PDO $pdo, int $idEmpresa): ?string
    {
        $st = $pdo->prepare('SELECT estado, mensaje FROM licencia WHERE IdEmpresa = :e');
        $st->execute([':e' => $idEmpresa]);
        $l = $st->fetch();
        if ($l && $l['estado'] === 'pendiente') {
            return $l['mensaje'] ?: 'La licencia de la empresa está pendiente de pago.';
        }
        return null;
    }

    private static function abrirSesion(PDO $pdo, array $user, array $proy): array
    {
        $pdo->prepare('UPDATE Usuario SET UltimoAcceso = NOW() WHERE IdUsuario = :id')
            ->execute([':id' => $user['IdUsuario']]);

        $aviso = self::avisoLicencia($pdo, (int) $user['IdEmpresa']);

        self::iniciarSesion();
        session_regenerate_id(true);
        $_SESSION = [
            'IdUsuario'      => (int) $user['IdUsuario'],
            'usuario'        => $user['Usuario'],
            'nombre'         => $user['Nombre'] ?: $user['Usuario'],
            'rol'            => $user['Rol'],
            'rolNombre'      => $user['RolNombre'],
            'IdEmpresa'      => (int) $user['IdEmpresa'],
            'empresa'        => $user['Empresa'],
            'IdProyecto'     => (int) $proy['IdProyecto'],
            'proyecto'       => $proy['Nombre'],
            'proyectoGlobal' => $user['IdProyecto'] === null,
            'licenciaAviso'  => $aviso,
        ];

        self::evento($pdo, (int) $user['IdEmpresa'], (int) $user['IdUsuario'], 'LOGIN', 'Inicio de sesión en proyecto ' . $proy['Nombre']);

        $r = ['ok' => true];
        if ($aviso !== null) {
            $r['aviso'] = $aviso;
        }
        return $r;
    }

    private static function evento(PDO $pdo, ?int $idEmpresa, ?int $idUsuario, string $accion, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'Usuario', :r, :d, :ip)"
            )->execute([
                ':e'  => $idEmpresa,
                ':u'  => $idUsuario,
                ':a'  => $accion,
                ':r'  => $idUsuario,
                ':d'  => self::recortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[AuthModel] no se pudo registrar el evento: ' . $e->getMessage());
        }
    }

    private static function recortar(string $s, int $max): string
    {
        return preg_match_all('/./us', $s) <= $max
            ? $s
            : implode('', array_slice(preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY), 0, $max));
    }
}
