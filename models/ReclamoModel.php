<?php
require_once __DIR__ . '/../config/conexion.php';

class ReclamoModel
{
    private const ESTADOS = ['NUEVO', 'EN_PROCESO', 'RESUELTO'];

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function error(string $msg, int $code = 0): InvalidArgumentException
    {
        return new InvalidArgumentException($msg, $code);
    }

    public static function listar(int $idEmpresa, string $estado, string $q): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT Estado, COUNT(*) AS n FROM ReclamoPortal WHERE IdEmpresa = :e GROUP BY Estado');
        $st->execute([':e' => $idEmpresa]);
        $cont = ['NUEVO' => 0, 'EN_PROCESO' => 0, 'RESUELTO' => 0];
        foreach ($st->fetchAll() as $r) {
            $cont[$r['Estado']] = (int) $r['n'];
        }
        $w = 'r.IdEmpresa = :e';
        $p = [':e' => $idEmpresa];
        if (in_array($estado, self::ESTADOS, true)) {
            $w .= ' AND r.Estado = :s';
            $p[':s'] = $estado;
        }
        $q = trim($q);
        if ($q !== '') {
            $w .= " AND (CONCAT(c.Nombres, ' ', c.Apellidos) LIKE :q OR c.Identificacion LIKE :q OR r.Mensaje LIKE :q OR k.NoContrato LIKE :q)";
            $p[':q'] = '%' . $q . '%';
        }
        $st = $pdo->prepare(
            "SELECT r.IdReclamo, r.IdContrato, r.Tipo, r.Mensaje, r.Telefono, r.Estado, r.Nota, r.FechaAtiende, r.created_at,
                    TRIM(CONCAT(c.Nombres, ' ', c.Apellidos)) AS Cliente, c.Identificacion, c.Telefono AS TelefonoFicha,
                    k.NoContrato, pr.Nombre AS Proyecto, u.Nombre AS Atiende,
                    IF(i.IdInmueble IS NULL, NULL, CONCAT(IF(i.TipoInmueble = 'LOTE', 'Lote ', 'Vivienda '), IF(i.Bloque <> '', CONCAT(i.Bloque, '-'), ''), i.Codigo)) AS Inmueble
               FROM ReclamoPortal r
               JOIN Cliente c ON c.IdEmpresa = r.IdEmpresa AND c.IdCliente = r.IdCliente
               LEFT JOIN Contrato k ON k.IdEmpresa = r.IdEmpresa AND k.IdContrato = r.IdContrato
               LEFT JOIN Inmueble i ON i.IdEmpresa = k.IdEmpresa AND i.IdInmueble = k.IdInmueble
               LEFT JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               LEFT JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
               LEFT JOIN Usuario u ON u.IdEmpresa = r.IdEmpresa AND u.IdUsuario = r.IdUsuarioAtiende
              WHERE $w ORDER BY (r.Estado = 'RESUELTO'), r.IdReclamo DESC LIMIT 200"
        );
        $st->execute($p);
        $rows = array_map(function ($r) {
            $r['IdReclamo'] = (int) $r['IdReclamo'];
            $r['IdContrato'] = $r['IdContrato'] === null ? null : (int) $r['IdContrato'];
            return $r;
        }, $st->fetchAll());
        return ['data' => $rows, 'contadores' => $cont];
    }

    public static function atender(int $idEmpresa, int $idUsuario, int $id, string $estado, string $nota): void
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw self::error('Estado no válido.');
        }
        $nota = preg_match('/^.{0,500}/us', trim($nota), $m) ? $m[0] : '';
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT Estado FROM ReclamoPortal WHERE IdEmpresa = :e AND IdReclamo = :r FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':r' => $id]);
            $act = $st->fetchColumn();
            if ($act === false) {
                throw self::error('Reclamo no encontrado.', 404);
            }
            if ($estado === 'RESUELTO' && $nota === '') {
                throw self::error('Escriba una nota de cómo se resolvió.');
            }
            $pdo->prepare('UPDATE ReclamoPortal SET Estado = :s, Nota = :n, IdUsuarioAtiende = :u, FechaAtiende = :f WHERE IdEmpresa = :e AND IdReclamo = :r')
                ->execute([':s' => $estado, ':n' => $nota !== '' ? $nota : null, ':u' => $idUsuario, ':f' => date('Y-m-d H:i:s'), ':e' => $idEmpresa, ':r' => $id]);
            if ($estado !== 'NUEVO') {
                $pdo->prepare("UPDATE RecordatorioAviso SET Visto = 1 WHERE IdEmpresa = :e AND Tipo = 'RECLAMO' AND IdReclamo = :r")->execute([':e' => $idEmpresa, ':r' => $id]);
            }
            $pdo->prepare("INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, :u, 'RECLAMO_ATENDER', 'ReclamoPortal', :r, :d, :ip)")
                ->execute([':e' => $idEmpresa, ':u' => $idUsuario, ':r' => $id, ':d' => 'Reclamo #' . $id . ': ' . $act . ' → ' . $estado, ':ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
