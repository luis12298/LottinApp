<?php
require_once __DIR__ . '/../config/conexion.php';

class ContratoDocumentoModel
{
    private const TIPOS     = ['CONTRATO_FIRMADO', 'ANEXO', 'OTRO'];
    private const MAX_BYTES = 15728640;
    private const MAX_DOCS  = 30;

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

    private static function carpeta(): string
    {
        return __DIR__ . '/../media/contratos';
    }

    private static function rutaSegura(?string $nombre): ?string
    {
        if ($nombre === null || !preg_match('/^contrato_\d+_\d+_[a-f0-9]{16}\.pdf$/', $nombre)) {
            return null;
        }
        return self::carpeta() . '/' . $nombre;
    }

    private static function prepararCarpeta(): string
    {
        $c = self::carpeta();
        if (!is_dir($c) && !@mkdir($c, 0755, true) && !is_dir($c)) {
            throw new RuntimeException('No se pudo crear la carpeta media/contratos.');
        }
        if (!is_writable($c)) {
            throw new RuntimeException('La carpeta media/contratos no tiene permiso de escritura.');
        }
        $ht = __DIR__ . '/../media/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
        return $c;
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'ContratoDocumento', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[ContratoDocumentoModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function listar(int $idEmpresa, int $idContrato): array
    {
        $st = self::pdo()->prepare(
            'SELECT d.IdDocumento, d.Tipo, d.Descripcion, d.NombreOriginal, d.Tamano, d.created_at, u.Nombre AS Usuario
               FROM ContratoDocumento d
               LEFT JOIN Usuario u ON u.IdEmpresa = d.IdEmpresa AND u.IdUsuario = d.IdUsuario
              WHERE d.IdEmpresa = :e AND d.IdContrato = :c AND d.deleted_at IS NULL
              ORDER BY d.IdDocumento DESC'
        );
        $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
        return array_map(function ($r) {
            $r['IdDocumento'] = (int) $r['IdDocumento'];
            $r['Tamano'] = (int) $r['Tamano'];
            return $r;
        }, $st->fetchAll());
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $idContrato, string $tmp, string $nombreOriginal, string $tipo, string $descripcion): int
    {
        $tipo = strtoupper($tipo) ?: 'CONTRATO_FIRMADO';
        if (!in_array($tipo, self::TIPOS, true)) {
            throw self::error('El tipo de documento no es válido.');
        }
        $tam = @filesize($tmp);
        if ($tam === false || $tam <= 0) {
            throw self::error('El archivo está vacío.');
        }
        if ($tam > self::MAX_BYTES) {
            throw self::error('El PDF no puede pesar más de 15 MB.');
        }
        $fh = @fopen($tmp, 'rb');
        $cab = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        $mime = function_exists('finfo_open') ? (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmp) : 'application/pdf';
        if ($cab !== '%PDF-' || $mime !== 'application/pdf') {
            throw self::error('El archivo debe ser un PDF válido.');
        }
        $nom = self::limpiar(preg_replace('/[\x00-\x1f\\\\\/]+/', '', basename(str_replace('\\', '/', $nombreOriginal))), 150);
        if ($nom === '') {
            $nom = 'contrato.pdf';
        }

        $pdo = self::pdo();
        $pdo->beginTransaction();
        $destino = null;
        try {
            $st = $pdo->prepare('SELECT NoContrato FROM Contrato WHERE IdEmpresa = :e AND IdContrato = :c AND deleted_at IS NULL FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
            $no = $st->fetchColumn();
            if ($no === false) {
                throw self::error('Contrato no encontrado.', 404);
            }
            $st = $pdo->prepare('SELECT COUNT(*) FROM ContratoDocumento WHERE IdEmpresa = :e AND IdContrato = :c AND deleted_at IS NULL');
            $st->execute([':e' => $idEmpresa, ':c' => $idContrato]);
            if ((int) $st->fetchColumn() >= self::MAX_DOCS) {
                throw self::error('El contrato ya tiene el máximo de ' . self::MAX_DOCS . ' documentos.');
            }
            $carpeta = self::prepararCarpeta();
            $archivo = sprintf('contrato_%d_%d_%s.pdf', $idEmpresa, $idContrato, bin2hex(random_bytes(8)));
            $destino = $carpeta . '/' . $archivo;
            if (!@move_uploaded_file($tmp, $destino) && !@copy($tmp, $destino)) {
                throw new RuntimeException('No se pudo guardar el archivo en media/contratos.');
            }
            @chmod($destino, 0644);
            $pdo->prepare(
                'INSERT INTO ContratoDocumento (IdEmpresa, IdContrato, Tipo, Descripcion, NombreOriginal, Archivo, Tamano, IdUsuario)
                 VALUES (:e, :c, :t, :d, :n, :a, :s, :u)'
            )->execute([':e' => $idEmpresa, ':c' => $idContrato, ':t' => $tipo, ':d' => self::limpiar($descripcion, 150) ?: null, ':n' => $nom, ':a' => $archivo, ':s' => $tam, ':u' => $idUsuario]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($destino !== null && is_file($destino)) {
                @unlink($destino);
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONTRATO_DOC_SUBIR', $id, $no . ' · ' . $tipo . ' · ' . $nom);
        return $id;
    }

    public static function archivo(int $idEmpresa, int $idDocumento): array
    {
        $st = self::pdo()->prepare('SELECT Archivo, NombreOriginal FROM ContratoDocumento WHERE IdEmpresa = :e AND IdDocumento = :d AND deleted_at IS NULL');
        $st->execute([':e' => $idEmpresa, ':d' => $idDocumento]);
        $r = $st->fetch();
        $ruta = $r ? self::rutaSegura($r['Archivo']) : null;
        if ($ruta === null || !is_file($ruta)) {
            throw self::error('El documento no existe o el archivo no está en el servidor.', 404);
        }
        return ['ruta' => $ruta, 'nombre' => $r['NombreOriginal'], 'tam' => filesize($ruta)];
    }

    public static function quitar(int $idEmpresa, int $idUsuario, int $idDocumento, string $motivo): void
    {
        $motivo = self::limpiar($motivo, 255);
        if (preg_match_all('/./us', $motivo) < 5) {
            throw self::error('Escriba el motivo (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT IdDocumento, NombreOriginal FROM ContratoDocumento WHERE IdEmpresa = :e AND IdDocumento = :d AND deleted_at IS NULL');
        $st->execute([':e' => $idEmpresa, ':d' => $idDocumento]);
        $d = $st->fetch();
        if (!$d) {
            throw self::error('Documento no encontrado.', 404);
        }
        $pdo->prepare('UPDATE ContratoDocumento SET deleted_at = NOW(), IdUsuarioQuita = :u, MotivoQuita = :m WHERE IdEmpresa = :e AND IdDocumento = :d')
            ->execute([':u' => $idUsuario, ':m' => $motivo, ':e' => $idEmpresa, ':d' => $idDocumento]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONTRATO_DOC_QUITAR', $idDocumento, $d['NombreOriginal'] . ': ' . $motivo);
    }
}
