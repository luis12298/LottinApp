<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Editar perfil: cada usuario modifica SOLO sus propios datos (nombre, usuario y clave).
 * No puede cambiar su rol ni su estado. La clave va en texto plano (sistema local, igual que el login).
 */
class PerfilModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    public static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    public static function obtener(int $id): ?array
    {
        $q = self::pdo()->prepare('SELECT id, nombre, usuario, rol, ultimo_acceso FROM usuarios WHERE id = :i');
        $q->execute([':i' => $id]);
        return $q->fetch() ?: null;
    }

    /** true si el nombre de usuario está libre (ignorando al propio usuario). */
    public static function usuarioDisponible(string $usuario, int $idPropio): bool
    {
        $q = self::pdo()->prepare('SELECT COUNT(*) FROM usuarios WHERE usuario = :u AND id <> :i');
        $q->execute([':u' => $usuario, ':i' => $idPropio]);
        return (int) $q->fetchColumn() === 0;
    }

    /** $clave '' = no cambiar. Devuelve los datos ya guardados. */
    public static function actualizar(int $id, string $nombre, string $usuario, string $clave): array
    {
        $pdo = self::pdo();
        if (!self::usuarioDisponible($usuario, $id)) {
            throw new InvalidArgumentException('Ese nombre de usuario ya está en uso.');
        }
        $sql = 'UPDATE usuarios SET nombre = :n, usuario = :u' . ($clave !== '' ? ', clave = :c' : '') . ' WHERE id = :i AND activo = 1';
        $p = [':n' => $nombre, ':u' => $usuario, ':i' => $id];
        if ($clave !== '') {
            $p[':c'] = $clave;
        }
        $pdo->prepare($sql)->execute($p);

        try {
            $pdo->prepare("INSERT INTO eventos (modulo, evento, user_create) VALUES ('Perfil', :e, :u)")
                ->execute([':e' => 'Actualizó su perfil' . ($clave !== '' ? ' (cambió su clave)' : ''), ':u' => $id]);
        } catch (Throwable $e) {
            error_log('[PerfilModel] bitácora: ' . $e->getMessage());
        }
        return self::obtener($id) ?? [];
    }
}
