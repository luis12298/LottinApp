<?php
require_once __DIR__ . '/../config/conexion.php';

class ProyectoModel
{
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

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, string $tabla, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                'INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, :t, :r, :d, :ip)'
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':t' => $tabla,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[ProyectoModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function listar(int $idEmpresa, string $estado, string $buscar): array
    {
        $p = [':e' => $idEmpresa];
        $w = 'p.IdEmpresa = :e AND p.deleted_at IS NULL';
        if ($estado !== '') {
            $w .= ' AND p.Estado = :est';
            $p[':est'] = $estado;
        }
        if ($buscar !== '') {
            $like = '%' . addcslashes($buscar, '%_\\') . '%';
            $w .= ' AND (p.Nombre LIKE :b1 OR p.Ubicacion LIKE :b2 OR p.Contacto LIKE :b3)';
            $p[':b1'] = $like;
            $p[':b2'] = $like;
            $p[':b3'] = $like;
        }
        $st = self::pdo()->prepare(
            "SELECT p.IdProyecto, p.Nombre, p.Ubicacion, p.Contacto, p.Telefono, p.Estado,
                    (SELECT COUNT(*) FROM Etapa e WHERE e.IdProyecto = p.IdProyecto AND e.deleted_at IS NULL) AS Etapas,
                    (SELECT COUNT(*) FROM Inmueble i JOIN Etapa e ON e.IdEtapa = i.IdEtapa
                      WHERE e.IdProyecto = p.IdProyecto AND i.deleted_at IS NULL) AS Inmuebles,
                    (SELECT COUNT(*) FROM Inmueble i JOIN Etapa e ON e.IdEtapa = i.IdEtapa
                      WHERE e.IdProyecto = p.IdProyecto AND i.deleted_at IS NULL AND i.EstadoComercial = 'DISPONIBLE') AS Disponibles
               FROM Proyecto p
              WHERE $w
              ORDER BY p.Nombre"
        );
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function resumen(int $idEmpresa): array
    {
        $st = self::pdo()->prepare(
            "SELECT
                (SELECT COUNT(*) FROM Proyecto WHERE IdEmpresa = :e1 AND deleted_at IS NULL AND Estado = 'ACTIVO') AS Activos,
                (SELECT COUNT(*) FROM Proyecto WHERE IdEmpresa = :e2 AND deleted_at IS NULL AND Estado = 'INACTIVO') AS Inactivos,
                (SELECT COUNT(*) FROM Etapa WHERE IdEmpresa = :e3 AND deleted_at IS NULL) AS Etapas,
                (SELECT COUNT(*) FROM Inmueble WHERE IdEmpresa = :e4 AND deleted_at IS NULL AND EstadoComercial = 'DISPONIBLE') AS Disponibles"
        );
        $st->execute([':e1' => $idEmpresa, ':e2' => $idEmpresa, ':e3' => $idEmpresa, ':e4' => $idEmpresa]);
        return $st->fetch();
    }

    public static function obtener(int $id, int $idEmpresa): ?array
    {
        $st = self::pdo()->prepare(
            'SELECT IdProyecto, Nombre, Ubicacion, Contacto, Telefono, Estado
               FROM Proyecto WHERE IdProyecto = :id AND IdEmpresa = :e AND deleted_at IS NULL'
        );
        $st->execute([':id' => $id, ':e' => $idEmpresa]);
        return $st->fetch() ?: null;
    }

    private static function validarProyecto(array $d): array
    {
        $n = trim((string) ($d['nombre'] ?? ''));
        if ($n === '') {
            throw self::error('El nombre del proyecto es obligatorio.');
        }
        return [
            'nombre'    => self::cortar($n, 100),
            'ubicacion' => self::cortar(trim((string) ($d['ubicacion'] ?? '')), 200),
            'contacto'  => self::cortar(trim((string) ($d['contacto'] ?? '')), 80),
            'telefono'  => self::cortar(trim((string) ($d['telefono'] ?? '')), 20),
        ];
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $id, array $datos): int
    {
        $d   = self::validarProyecto($datos);
        $pdo = self::pdo();

        $st = $pdo->prepare('SELECT IdProyecto FROM Proyecto WHERE IdEmpresa = :e AND Nombre = :n AND IdProyecto <> :id LIMIT 1');
        $st->execute([':e' => $idEmpresa, ':n' => $d['nombre'], ':id' => $id]);
        if ($st->fetchColumn()) {
            throw self::error('Ya existe un proyecto con ese nombre.');
        }

        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $st = $pdo->prepare('SELECT IdProyecto FROM Proyecto WHERE IdProyecto = :id AND IdEmpresa = :e AND deleted_at IS NULL FOR UPDATE');
                $st->execute([':id' => $id, ':e' => $idEmpresa]);
                if (!$st->fetchColumn()) {
                    throw self::error('Proyecto no encontrado.', 404);
                }
                $pdo->prepare(
                    'UPDATE Proyecto SET Nombre = :n, Ubicacion = :u, Contacto = :c, Telefono = :t
                      WHERE IdProyecto = :id AND IdEmpresa = :e'
                )->execute([
                    ':n' => $d['nombre'],
                    ':u' => $d['ubicacion'] !== '' ? $d['ubicacion'] : null,
                    ':c' => $d['contacto'] !== '' ? $d['contacto'] : null,
                    ':t' => $d['telefono'] !== '' ? $d['telefono'] : null,
                    ':id' => $id,
                    ':e' => $idEmpresa,
                ]);
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'PROYECTO_EDITAR', 'Proyecto', $id, 'Proyecto "' . $d['nombre'] . '"');
            } else {
                $pdo->prepare(
                    'INSERT INTO Proyecto (IdEmpresa, Nombre, Ubicacion, Contacto, Telefono)
                     VALUES (:e, :n, :u, :c, :t)'
                )->execute([
                    ':e' => $idEmpresa,
                    ':n' => $d['nombre'],
                    ':u' => $d['ubicacion'] !== '' ? $d['ubicacion'] : null,
                    ':c' => $d['contacto'] !== '' ? $d['contacto'] : null,
                    ':t' => $d['telefono'] !== '' ? $d['telefono'] : null,
                ]);
                $id = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO Etapa (IdEmpresa, IdProyecto, Nombre) VALUES (:e, :p, :n)')
                    ->execute([':e' => $idEmpresa, ':p' => $id, ':n' => 'Etapa 1']);
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'PROYECTO_CREAR', 'Proyecto', $id, 'Proyecto "' . $d['nombre'] . '"');
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function cambiarEstado(int $idEmpresa, int $idUsuario, int $id, string $estado): void
    {
        if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            throw self::error('Estado no válido.');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT Nombre, Estado FROM Proyecto WHERE IdProyecto = :id AND IdEmpresa = :e AND deleted_at IS NULL FOR UPDATE');
            $st->execute([':id' => $id, ':e' => $idEmpresa]);
            $p = $st->fetch();
            if (!$p) {
                throw self::error('Proyecto no encontrado.', 404);
            }
            if ($p['Estado'] === $estado) {
                throw self::error('El proyecto ya está ' . strtolower($estado) . '.');
            }
            if ($estado === 'INACTIVO') {
                $st = $pdo->prepare(
                    "SELECT COUNT(*) FROM Contrato c
                       JOIN Inmueble i ON i.IdInmueble = c.IdInmueble
                       JOIN Etapa e ON e.IdEtapa = i.IdEtapa
                      WHERE e.IdProyecto = :id AND c.deleted_at IS NULL AND c.Estado IN ('BORRADOR','ACTIVO')"
                );
                $st->execute([':id' => $id]);
                if ((int) $st->fetchColumn() > 0) {
                    throw self::error('No se puede inactivar: el proyecto tiene contratos activos.');
                }
                $st = $pdo->prepare("SELECT COUNT(*) FROM Proyecto WHERE IdEmpresa = :e AND IdProyecto <> :id AND Estado = 'ACTIVO' AND deleted_at IS NULL");
                $st->execute([':e' => $idEmpresa, ':id' => $id]);
                if ((int) $st->fetchColumn() === 0) {
                    throw self::error('No se puede inactivar el único proyecto activo de la empresa.');
                }
                $st = $pdo->prepare('SELECT COUNT(*) FROM Usuario WHERE IdProyecto = :id AND deleted_at IS NULL AND Activo = 1');
                $st->execute([':id' => $id]);
                if ((int) $st->fetchColumn() > 0) {
                    throw self::error('No se puede inactivar: hay usuarios asignados a este proyecto.');
                }
            }
            $pdo->prepare('UPDATE Proyecto SET Estado = :s WHERE IdProyecto = :id AND IdEmpresa = :e')
                ->execute([':s' => $estado, ':id' => $id, ':e' => $idEmpresa]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, $estado === 'ACTIVO' ? 'PROYECTO_ACTIVAR' : 'PROYECTO_INACTIVAR', 'Proyecto', $id, 'Proyecto "' . $p['Nombre'] . '"');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function etapas(int $idEmpresa, int $idProyecto): array
    {
        $st = self::pdo()->prepare(
            "SELECT e.IdEtapa, e.Nombre, e.Descripcion, e.Estado,
                    (SELECT COUNT(*) FROM Inmueble i WHERE i.IdEtapa = e.IdEtapa AND i.deleted_at IS NULL) AS Inmuebles,
                    (SELECT COUNT(*) FROM Inmueble i WHERE i.IdEtapa = e.IdEtapa AND i.deleted_at IS NULL AND i.EstadoComercial = 'DISPONIBLE') AS Disponibles
               FROM Etapa e
              WHERE e.IdProyecto = :p AND e.IdEmpresa = :e AND e.deleted_at IS NULL
              ORDER BY e.IdEtapa"
        );
        $st->execute([':p' => $idProyecto, ':e' => $idEmpresa]);
        return $st->fetchAll();
    }

    public static function guardarEtapa(int $idEmpresa, int $idUsuario, int $id, int $idProyecto, string $nombre, string $descripcion): int
    {
        $nombre = self::cortar(trim($nombre), 80);
        $descripcion = self::cortar(trim($descripcion), 255);
        if ($nombre === '') {
            throw self::error('El nombre de la etapa es obligatorio.');
        }
        $pdo = self::pdo();

        $st = $pdo->prepare('SELECT Nombre FROM Proyecto WHERE IdProyecto = :p AND IdEmpresa = :e AND deleted_at IS NULL');
        $st->execute([':p' => $idProyecto, ':e' => $idEmpresa]);
        $proy = $st->fetchColumn();
        if ($proy === false) {
            throw self::error('Proyecto no encontrado.', 404);
        }

        $st = $pdo->prepare('SELECT IdEtapa FROM Etapa WHERE IdProyecto = :p AND Nombre = :n AND IdEtapa <> :id LIMIT 1');
        $st->execute([':p' => $idProyecto, ':n' => $nombre, ':id' => $id]);
        if ($st->fetchColumn()) {
            throw self::error('Ya existe una etapa con ese nombre en este proyecto.');
        }

        if ($id > 0) {
            $st = $pdo->prepare('SELECT IdEtapa FROM Etapa WHERE IdEtapa = :id AND IdProyecto = :p AND IdEmpresa = :e AND deleted_at IS NULL');
            $st->execute([':id' => $id, ':p' => $idProyecto, ':e' => $idEmpresa]);
            if (!$st->fetchColumn()) {
                throw self::error('Etapa no encontrada.', 404);
            }
            $pdo->prepare('UPDATE Etapa SET Nombre = :n, Descripcion = :d WHERE IdEtapa = :id')
                ->execute([':n' => $nombre, ':d' => $descripcion !== '' ? $descripcion : null, ':id' => $id]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'ETAPA_EDITAR', 'Etapa', $id, 'Etapa "' . $nombre . '" de ' . $proy);
            return $id;
        }

        $pdo->prepare('INSERT INTO Etapa (IdEmpresa, IdProyecto, Nombre, Descripcion) VALUES (:e, :p, :n, :d)')
            ->execute([':e' => $idEmpresa, ':p' => $idProyecto, ':n' => $nombre, ':d' => $descripcion !== '' ? $descripcion : null]);
        $id = (int) $pdo->lastInsertId();
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'ETAPA_CREAR', 'Etapa', $id, 'Etapa "' . $nombre . '" de ' . $proy);
        return $id;
    }

    public static function cambiarEstadoEtapa(int $idEmpresa, int $idUsuario, int $id, string $estado): void
    {
        if (!in_array($estado, ['ACTIVA', 'INACTIVA'], true)) {
            throw self::error('Estado no válido.');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT Nombre, Estado FROM Etapa WHERE IdEtapa = :id AND IdEmpresa = :e AND deleted_at IS NULL FOR UPDATE');
            $st->execute([':id' => $id, ':e' => $idEmpresa]);
            $e = $st->fetch();
            if (!$e) {
                throw self::error('Etapa no encontrada.', 404);
            }
            if ($e['Estado'] === $estado) {
                throw self::error('La etapa ya está ' . strtolower($estado) . '.');
            }
            if ($estado === 'INACTIVA') {
                $st = $pdo->prepare(
                    "SELECT COUNT(*) FROM Contrato c JOIN Inmueble i ON i.IdInmueble = c.IdInmueble
                      WHERE i.IdEtapa = :id AND c.deleted_at IS NULL AND c.Estado IN ('BORRADOR','ACTIVO')"
                );
                $st->execute([':id' => $id]);
                if ((int) $st->fetchColumn() > 0) {
                    throw self::error('No se puede inactivar: la etapa tiene contratos activos.');
                }
            }
            $pdo->prepare('UPDATE Etapa SET Estado = :s WHERE IdEtapa = :id')->execute([':s' => $estado, ':id' => $id]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, $estado === 'ACTIVA' ? 'ETAPA_ACTIVAR' : 'ETAPA_INACTIVAR', 'Etapa', $id, 'Etapa "' . $e['Nombre'] . '"');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
