<?php
require_once __DIR__ . '/../config/conexion.php';

class UsuarioModel
{
    private const ROLES_SISTEMA = ['ADMIN', 'GERENTE', 'CAJERO', 'CONSULTA'];
    private const MIN_CLAVE = 8;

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

    private static function cortar(string $s, int $max): string
    {
        return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : substr($s, 0, $max);
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare("INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, :u, :a, 'Usuario', :r, :d, :ip)")
                ->execute([':e' => $idEmpresa, ':u' => $idUsuario, ':a' => $accion, ':r' => $idRegistro, ':d' => self::cortar($detalle, 500), ':ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
        } catch (Throwable $e) {
            error_log('[UsuarioModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function catalogos(int $idEmpresa): array
    {
        $pdo = self::pdo();
        $roles = array_map(function ($r) {
            $r['IdRol'] = (int) $r['IdRol'];
            $r['Reconocido'] = in_array($r['Codigo'], self::ROLES_SISTEMA, true);
            return $r;
        }, $pdo->query('SELECT IdRol, Codigo, NombreRol, Descripcion FROM Rol ORDER BY NombreRol')->fetchAll());
        $st = $pdo->prepare('SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $idEmpresa]);
        return ['roles' => $roles, 'proyectos' => $st->fetchAll(), 'minClave' => self::MIN_CLAVE];
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $w = 'u.IdEmpresa = :e';
        $p = [':e' => $idEmpresa];
        $estado = (string) ($f['estado'] ?? 'ACTIVO');
        if ($estado === 'ELIMINADO') {
            $w .= ' AND u.deleted_at IS NOT NULL';
        } else {
            $w .= ' AND u.deleted_at IS NULL';
            if ($estado === 'ACTIVO') {
                $w .= ' AND u.Activo = 1';
            } elseif ($estado === 'INACTIVO') {
                $w .= ' AND u.Activo = 0';
            }
        }
        if ((int) ($f['rol'] ?? 0) > 0) {
            $w .= ' AND u.IdRol = :r';
            $p[':r'] = (int) $f['rol'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $w .= ' AND (u.Nombre LIKE :q OR u.Usuario LIKE :q OR u.Correo LIKE :q)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        $st = self::pdo()->prepare(
            "SELECT u.IdUsuario, u.Usuario, u.Nombre, u.Correo, u.IdRol, r.Codigo AS RolCodigo, r.NombreRol AS Rol, u.IdProyecto, pr.Nombre AS Proyecto,
                    u.Activo, u.UltimoAcceso, u.created_at, u.deleted_at
               FROM Usuario u
               JOIN Rol r ON r.IdRol = u.IdRol
               LEFT JOIN Proyecto pr ON pr.IdEmpresa = u.IdEmpresa AND pr.IdProyecto = u.IdProyecto
              WHERE $w ORDER BY u.Activo DESC, u.Nombre LIMIT 300"
        );
        $st->execute($p);
        return array_map(function ($u) {
            $u['IdUsuario'] = (int) $u['IdUsuario'];
            $u['IdRol'] = (int) $u['IdRol'];
            $u['IdProyecto'] = $u['IdProyecto'] === null ? null : (int) $u['IdProyecto'];
            $u['Activo'] = (int) $u['Activo'];
            $u['RolReconocido'] = in_array($u['RolCodigo'], self::ROLES_SISTEMA, true);
            return $u;
        }, $st->fetchAll());
    }

    private static function obtener(PDO $pdo, int $idEmpresa, int $id, bool $conEliminados = false): array
    {
        $st = $pdo->prepare('SELECT u.*, r.Codigo AS RolCodigo FROM Usuario u JOIN Rol r ON r.IdRol = u.IdRol WHERE u.IdEmpresa = :e AND u.IdUsuario = :id' . ($conEliminados ? '' : ' AND u.deleted_at IS NULL'));
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $u = $st->fetch();
        if (!$u) {
            throw self::error('Usuario no encontrado.', 404);
        }
        return $u;
    }

    private static function otroAdminActivo(PDO $pdo, int $idEmpresa, int $excluir): bool
    {
        $st = $pdo->prepare("SELECT COUNT(*) FROM Usuario u JOIN Rol r ON r.IdRol = u.IdRol WHERE u.IdEmpresa = :e AND u.IdUsuario <> :x AND u.Activo = 1 AND u.deleted_at IS NULL AND r.Codigo = 'ADMIN'");
        $st->execute([':e' => $idEmpresa, ':x' => $excluir]);
        return (int) $st->fetchColumn() > 0;
    }

    private static function validarClave(string $clave, string $confirma): void
    {
        if (self::largo($clave) < self::MIN_CLAVE) {
            throw self::error('La contraseña debe tener al menos ' . self::MIN_CLAVE . ' caracteres.');
        }
        if (self::largo($clave) > 72) {
            throw self::error('La contraseña admite hasta 72 caracteres.');
        }
        if ($clave !== $confirma) {
            throw self::error('La confirmación de la contraseña no coincide.');
        }
    }

    public static function guardar(int $idEmpresa, int $idAdmin, array $d): int
    {
        $pdo = self::pdo();
        $id = (int) ($d['IdUsuario'] ?? 0);
        $nombre = trim((string) ($d['Nombre'] ?? ''));
        $login = trim((string) ($d['Usuario'] ?? ''));
        $correo = strtolower(trim((string) ($d['Correo'] ?? '')));
        $idRol = (int) ($d['IdRol'] ?? 0);
        $idProyecto = (int) ($d['IdProyecto'] ?? 0);
        $activo = !empty($d['Activo']) && (string) $d['Activo'] !== '0' ? 1 : 0;
        $clave = (string) ($d['Clave'] ?? '');
        $confirma = (string) ($d['Confirma'] ?? '');

        if ($nombre === '' || self::largo($nombre) > 100) {
            throw self::error('Escriba el nombre completo (hasta 100 caracteres).');
        }
        $loginActual = null;
        if ($id > 0) {
            $loginActual = self::obtener($pdo, $idEmpresa, $id)['Usuario'];
        }
        if (($loginActual === null || $login !== $loginActual) && !preg_match('/^[A-Za-z0-9._@-]{3,50}$/', $login)) {
            throw self::error('El usuario debe tener de 3 a 50 caracteres: letras, números, punto, guion, guion bajo o @, sin espacios.');
        }
        if ($correo !== '' && (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150)) {
            throw self::error('El correo no es válido.');
        }
        $st = $pdo->prepare('SELECT Codigo FROM Rol WHERE IdRol = :r');
        $st->execute([':r' => $idRol]);
        $rolCodigo = $st->fetchColumn();
        if ($rolCodigo === false) {
            throw self::error('Seleccione un rol.');
        }
        if ($idProyecto > 0) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM Proyecto WHERE IdEmpresa = :e AND IdProyecto = :p AND deleted_at IS NULL');
            $st->execute([':e' => $idEmpresa, ':p' => $idProyecto]);
            if ((int) $st->fetchColumn() === 0) {
                throw self::error('El proyecto seleccionado no es válido.');
            }
        }

        $st = $pdo->prepare('SELECT IdUsuario, IdEmpresa, deleted_at FROM Usuario WHERE Usuario = :u AND IdUsuario <> :id');
        $st->execute([':u' => $login, ':id' => $id]);
        if ($dup = $st->fetch()) {
            throw self::error($dup['deleted_at'] !== null && (int) $dup['IdEmpresa'] === $idEmpresa
                ? 'Ese usuario existe pero está eliminado. Restáurelo desde el filtro "Eliminados".'
                : 'Ese nombre de usuario ya está en uso.');
        }

        if ($id > 0) {
            $actual = self::obtener($pdo, $idEmpresa, $id);
            $esYo = $id === $idAdmin;
            if ($esYo && ($rolCodigo !== $actual['RolCodigo'] || $activo !== (int) $actual['Activo'])) {
                throw self::error('No puede cambiar su propio rol ni desactivarse a sí mismo.');
            }
            if ($actual['RolCodigo'] === 'ADMIN' && ($rolCodigo !== 'ADMIN' || $activo === 0) && !self::otroAdminActivo($pdo, $idEmpresa, $id)) {
                throw self::error('Debe quedar al menos un administrador activo en la empresa.');
            }
            $sets = 'Nombre = :n, Usuario = :u, Correo = :c, IdRol = :r, IdProyecto = :p, Activo = :a';
            $p = [':n' => $nombre, ':u' => $login, ':c' => $correo !== '' ? $correo : null, ':r' => $idRol, ':p' => $idProyecto > 0 ? $idProyecto : null, ':a' => $activo, ':e' => $idEmpresa, ':id' => $id];
            if ($clave !== '') {
                self::validarClave($clave, $confirma);
                $sets .= ', Contrasena = :k';
                $p[':k'] = password_hash($clave, PASSWORD_DEFAULT);
            }
            $pdo->prepare("UPDATE Usuario SET $sets WHERE IdEmpresa = :e AND IdUsuario = :id")->execute($p);
            self::bitacora($pdo, $idEmpresa, $idAdmin, 'USUARIO_EDITAR', $id, 'Usuario ' . $login . ($clave !== '' ? ' (cambio de contraseña)' : ''));
            return $id;
        }

        self::validarClave($clave, $confirma);
        $pdo->prepare('INSERT INTO Usuario (IdEmpresa, IdRol, IdProyecto, Usuario, Contrasena, Nombre, Correo, Activo) VALUES (:e, :r, :p, :u, :k, :n, :c, :a)')
            ->execute([':e' => $idEmpresa, ':r' => $idRol, ':p' => $idProyecto > 0 ? $idProyecto : null, ':u' => $login, ':k' => password_hash($clave, PASSWORD_DEFAULT), ':n' => $nombre, ':c' => $correo !== '' ? $correo : null, ':a' => $activo]);
        $nuevo = (int) $pdo->lastInsertId();
        self::bitacora($pdo, $idEmpresa, $idAdmin, 'USUARIO_CREAR', $nuevo, 'Usuario ' . $login . ' (' . $rolCodigo . ')');
        return $nuevo;
    }

    public static function cambiarClave(int $idEmpresa, int $idAdmin, int $id, string $clave, string $confirma): void
    {
        $pdo = self::pdo();
        $u = self::obtener($pdo, $idEmpresa, $id);
        self::validarClave($clave, $confirma);
        $pdo->prepare('UPDATE Usuario SET Contrasena = :k WHERE IdEmpresa = :e AND IdUsuario = :id')->execute([':k' => password_hash($clave, PASSWORD_DEFAULT), ':e' => $idEmpresa, ':id' => $id]);
        self::bitacora($pdo, $idEmpresa, $idAdmin, 'USUARIO_CLAVE', $id, 'Restablecimiento de contraseña de ' . $u['Usuario']);
    }

    public static function activar(int $idEmpresa, int $idAdmin, int $id, bool $activo): void
    {
        $pdo = self::pdo();
        $u = self::obtener($pdo, $idEmpresa, $id);
        if ($id === $idAdmin) {
            throw self::error('No puede desactivarse a sí mismo.');
        }
        if (!$activo && $u['RolCodigo'] === 'ADMIN' && !self::otroAdminActivo($pdo, $idEmpresa, $id)) {
            throw self::error('Debe quedar al menos un administrador activo en la empresa.');
        }
        $pdo->prepare('UPDATE Usuario SET Activo = :a WHERE IdEmpresa = :e AND IdUsuario = :id')->execute([':a' => $activo ? 1 : 0, ':e' => $idEmpresa, ':id' => $id]);
        self::bitacora($pdo, $idEmpresa, $idAdmin, $activo ? 'USUARIO_ACTIVAR' : 'USUARIO_DESACTIVAR', $id, $u['Usuario']);
    }

    public static function eliminar(int $idEmpresa, int $idAdmin, int $id): void
    {
        $pdo = self::pdo();
        $u = self::obtener($pdo, $idEmpresa, $id);
        if ($id === $idAdmin) {
            throw self::error('No puede eliminarse a sí mismo.');
        }
        if ($u['RolCodigo'] === 'ADMIN' && (int) $u['Activo'] === 1 && !self::otroAdminActivo($pdo, $idEmpresa, $id)) {
            throw self::error('Debe quedar al menos un administrador activo en la empresa.');
        }
        $pdo->prepare('UPDATE Usuario SET deleted_at = :d, Activo = 0 WHERE IdEmpresa = :e AND IdUsuario = :id')->execute([':d' => date('Y-m-d H:i:s'), ':e' => $idEmpresa, ':id' => $id]);
        self::bitacora($pdo, $idEmpresa, $idAdmin, 'USUARIO_ELIMINAR', $id, $u['Usuario']);
    }

    public static function restaurar(int $idEmpresa, int $idAdmin, int $id): void
    {
        $pdo = self::pdo();
        $u = self::obtener($pdo, $idEmpresa, $id, true);
        if ($u['deleted_at'] === null) {
            throw self::error('El usuario no está eliminado.');
        }
        $pdo->prepare('UPDATE Usuario SET deleted_at = NULL, Activo = 0 WHERE IdEmpresa = :e AND IdUsuario = :id')->execute([':e' => $idEmpresa, ':id' => $id]);
        self::bitacora($pdo, $idEmpresa, $idAdmin, 'USUARIO_RESTAURAR', $id, $u['Usuario'] . ' (queda inactivo)');
    }
}
