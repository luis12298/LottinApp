<?php
require_once __DIR__ . '/../config/conexion.php';

class PlanoModel
{
    private const MAX_BYTES  = 10485760;
    private const MIN_LADO   = 300;
    private const MAX_LADO   = 8000;
    private const MAX_PUNTOS = 60;
    private const MAX_ZONAS  = 3000;
    private const MIN_AREA   = 0.00002;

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

    private static function carpeta(): string
    {
        return __DIR__ . '/../images/planos';
    }

    private static function archivoSeguro(?string $nombre): ?string
    {
        if ($nombre === null || !preg_match('/^plano_\d+_\d+_[a-f0-9]{12}\.(png|jpg|webp)$/', $nombre)) {
            return null;
        }
        return self::carpeta() . '/' . $nombre;
    }

    private static function borrarArchivo(?string $nombre): void
    {
        $ruta = self::archivoSeguro($nombre);
        if ($ruta !== null && is_file($ruta)) {
            @unlink($ruta);
        }
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'Etapa', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[PlanoModel] bitácora: ' . $e->getMessage());
        }
    }

    private static function etapa(PDO $pdo, int $idEmpresa, int $idEtapa, bool $bloquear): array
    {
        $st = $pdo->prepare(
            'SELECT e.IdEtapa, e.IdProyecto, e.Nombre, e.Estado, e.PlanoArchivo, e.PlanoAncho, e.PlanoAlto, e.PlanoActualizado, pr.Nombre AS Proyecto
               FROM Etapa e JOIN Proyecto pr ON pr.IdProyecto = e.IdProyecto
              WHERE e.IdEtapa = :id AND e.IdEmpresa = :e AND e.deleted_at IS NULL' . ($bloquear ? ' FOR UPDATE' : '')
        );
        $st->execute([':id' => $idEtapa, ':e' => $idEmpresa]);
        $r = $st->fetch();
        if (!$r) {
            throw self::error('Etapa no encontrada.', 404);
        }
        return $r;
    }

    private static function configuracion(PDO $pdo, int $idEmpresa, int $idProyecto): array
    {
        $st = $pdo->prepare(
            'SELECT TasaInteresAnualDefecto, MetodoInteresDefecto, CuotasMaximas, PrimaMinimaPct
               FROM ConfiguracionFinanciera
              WHERE IdEmpresa = :e AND (IdProyecto = :p OR IdProyecto IS NULL)
              ORDER BY (IdProyecto IS NULL) ASC LIMIT 1'
        );
        $st->execute([':e' => $idEmpresa, ':p' => $idProyecto]);
        $c = $st->fetch();
        return [
            'tasa'      => $c ? (float) $c['TasaInteresAnualDefecto'] : 0.0,
            'metodo'    => $c ? $c['MetodoInteresDefecto'] : 'SIN_INTERES',
            'cuotasMax' => $c && $c['CuotasMaximas'] !== null ? (int) $c['CuotasMaximas'] : null,
            'primaMin'  => $c ? (float) $c['PrimaMinimaPct'] : 0.0,
        ];
    }

    public static function datos(int $idEmpresa, int $idEtapa): array
    {
        $pdo = self::pdo();
        $e = self::etapa($pdo, $idEmpresa, $idEtapa, false);
        $tiene = self::archivoSeguro($e['PlanoArchivo']) !== null;

        $st = $pdo->prepare(
            "SELECT i.IdInmueble, i.TipoInmueble, i.Bloque, i.Codigo, i.AreaM2, i.AreaV2, i.PrecioVenta,
                    (SELECT c.PrecioTotal FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.InmuebleVigente = i.IdInmueble) AS PrecioContrato,
                    (SELECT c.NoContrato FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.InmuebleVigente = i.IdInmueble) AS NoContrato,
                    i.EstadoComercial, i.SituacionAdmin, i.PlanoZona,
                    CASE
                      WHEN i.EstadoComercial IN ('VENDIDO','FINANCIADO','PAGADO') OR i.SituacionAdmin = 'VENDIDO' THEN 'VENDIDO'
                      WHEN i.EstadoComercial = 'RETIRADO' OR i.SituacionAdmin = 'NO_DISPONIBLE' THEN 'NO_DISPONIBLE'
                      WHEN i.EstadoComercial = 'RESERVADO' OR i.SituacionAdmin = 'APARTADO' THEN 'APARTADO'
                      ELSE 'DISPONIBLE'
                    END AS EstadoPlano
               FROM Inmueble i
              WHERE i.IdEtapa = :et AND i.IdEmpresa = :e AND i.deleted_at IS NULL
              ORDER BY i.Bloque, CAST(i.Codigo AS UNSIGNED), i.Codigo
              LIMIT " . self::MAX_ZONAS
        );
        $st->execute([':et' => $idEtapa, ':e' => $idEmpresa]);
        $inm = [];
        foreach ($st->fetchAll() as $r) {
            $z = $r['PlanoZona'] !== null ? json_decode($r['PlanoZona'], true) : null;
            $r['zona'] = is_array($z) ? $z : null;
            unset($r['PlanoZona']);
            $inm[] = $r;
        }

        return [
            'etapa' => [
                'IdEtapa'  => (int) $e['IdEtapa'],
                'Nombre'   => $e['Nombre'],
                'Estado'   => $e['Estado'],
                'Proyecto' => $e['Proyecto'],
                'tienePlano' => $tiene,
                'ancho'    => $tiene ? (int) $e['PlanoAncho'] : null,
                'alto'     => $tiene ? (int) $e['PlanoAlto'] : null,
                'version'  => $tiene && $e['PlanoActualizado'] ? strtotime($e['PlanoActualizado']) : 0,
            ],
            'inmuebles' => $inm,
            'config'    => self::configuracion($pdo, $idEmpresa, (int) $e['IdProyecto']),
        ];
    }

    public static function imagen(int $idEmpresa, int $idEtapa): array
    {
        $e = self::etapa(self::pdo(), $idEmpresa, $idEtapa, false);
        $ruta = self::archivoSeguro($e['PlanoArchivo']);
        if ($ruta === null || !is_file($ruta)) {
            throw self::error('Esta etapa no tiene plano.', 404);
        }
        $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][$ext];
        return ['ruta' => $ruta, 'mime' => $mime, 'tam' => filesize($ruta)];
    }

    public static function guardarPlano(int $idEmpresa, int $idUsuario, int $idEtapa, string $tmp): array
    {
        if ($tmp === '' || !is_file($tmp)) {
            throw self::error('No se recibió el archivo.');
        }
        $tam = filesize($tmp);
        if ($tam === false || $tam <= 0) {
            throw self::error('El archivo está vacío.');
        }
        if ($tam > self::MAX_BYTES) {
            throw self::error('El plano no puede pesar más de 10 MB.');
        }
        $info = @getimagesize($tmp);
        if (!$info) {
            throw self::error('El archivo no es una imagen válida. Use PNG, JPG o WEBP.');
        }
        $tipos = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'];
        if (defined('IMAGETYPE_WEBP')) {
            $tipos[IMAGETYPE_WEBP] = 'webp';
        }
        if (!isset($tipos[$info[2]])) {
            throw self::error('Formato no permitido. Use PNG, JPG o WEBP.');
        }
        [$ancho, $alto] = [(int) $info[0], (int) $info[1]];
        if ($ancho < self::MIN_LADO || $alto < self::MIN_LADO) {
            throw self::error('La imagen es muy pequeña (mínimo ' . self::MIN_LADO . ' px por lado).');
        }
        if ($ancho > self::MAX_LADO || $alto > self::MAX_LADO) {
            throw self::error('La imagen es muy grande (máximo ' . self::MAX_LADO . ' px por lado).');
        }

        $carpeta = self::carpeta();
        if (!is_dir($carpeta) && !@mkdir($carpeta, 0755, true) && !is_dir($carpeta)) {
            throw new RuntimeException('No se pudo crear la carpeta images/planos.');
        }
        if (!is_writable($carpeta)) {
            throw new RuntimeException('La carpeta images/planos no tiene permiso de escritura.');
        }
        $nombre = sprintf('plano_%d_%d_%s.%s', $idEmpresa, $idEtapa, bin2hex(random_bytes(6)), $tipos[$info[2]]);
        $destino = $carpeta . '/' . $nombre;

        $pdo = self::pdo();
        $pdo->beginTransaction();
        $copiado = false;
        try {
            $e = self::etapa($pdo, $idEmpresa, $idEtapa, true);
            if ($e['Estado'] !== 'ACTIVA') {
                throw self::error('La etapa está inactiva.');
            }
            if (!@copy($tmp, $destino)) {
                throw new RuntimeException('No se pudo guardar el archivo del plano.');
            }
            $copiado = true;
            @chmod($destino, 0644);

            $st = $pdo->prepare('SELECT COUNT(*) FROM Inmueble WHERE IdEtapa = :et AND IdEmpresa = :e AND deleted_at IS NULL AND PlanoZona IS NOT NULL');
            $st->execute([':et' => $idEtapa, ':e' => $idEmpresa]);
            $conZona = (int) $st->fetchColumn();

            $pdo->prepare(
                'UPDATE Etapa SET PlanoArchivo = :a, PlanoAncho = :w, PlanoAlto = :h, PlanoActualizado = NOW() WHERE IdEtapa = :id AND IdEmpresa = :e'
            )->execute([':a' => $nombre, ':w' => $ancho, ':h' => $alto, ':id' => $idEtapa, ':e' => $idEmpresa]);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($copiado) {
                @unlink($destino);
            }
            throw $ex;
        }

        $aviso = null;
        if ($e['PlanoArchivo'] !== null) {
            self::borrarArchivo($e['PlanoArchivo']);
            if ($conZona > 0 && $e['PlanoAncho'] && $e['PlanoAlto']) {
                $antes = $e['PlanoAncho'] / $e['PlanoAlto'];
                $ahora = $ancho / $alto;
                if (abs($antes - $ahora) / $antes > 0.02) {
                    $aviso = 'La proporción del nuevo plano es distinta a la anterior; revise la ubicación de los lotes.';
                }
            }
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PLANO_SUBIR', $idEtapa, $e['Proyecto'] . ' › ' . $e['Nombre'] . ' ' . $ancho . 'x' . $alto);
        return ['aviso' => $aviso];
    }

    public static function quitarPlano(int $idEmpresa, int $idUsuario, int $idEtapa): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $e = self::etapa($pdo, $idEmpresa, $idEtapa, true);
            if ($e['PlanoArchivo'] === null) {
                throw self::error('La etapa no tiene plano.');
            }
            $pdo->prepare('UPDATE Etapa SET PlanoArchivo = NULL, PlanoAncho = NULL, PlanoAlto = NULL, PlanoActualizado = NULL WHERE IdEtapa = :id AND IdEmpresa = :e')
                ->execute([':id' => $idEtapa, ':e' => $idEmpresa]);
            $pdo->prepare('UPDATE Inmueble SET PlanoZona = NULL WHERE IdEtapa = :id AND IdEmpresa = :e')
                ->execute([':id' => $idEtapa, ':e' => $idEmpresa]);
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
        self::borrarArchivo($e['PlanoArchivo']);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PLANO_QUITAR', $idEtapa, $e['Proyecto'] . ' › ' . $e['Nombre']);
    }

    private static function puntos($z): ?string
    {
        if ($z === null) {
            return null;
        }
        if (!is_array($z) || count($z) < 3 || count($z) > self::MAX_PUNTOS) {
            throw self::error('Cada zona necesita entre 3 y ' . self::MAX_PUNTOS . ' puntos.');
        }
        $pts = [];
        foreach ($z as $p) {
            if (!is_array($p) || count($p) !== 2 || !is_numeric($p[0]) || !is_numeric($p[1])) {
                throw self::error('Zona con puntos no válidos.');
            }
            $x = (float) $p[0];
            $y = (float) $p[1];
            if ($x < 0 || $x > 1 || $y < 0 || $y > 1) {
                throw self::error('Hay puntos fuera del plano.');
            }
            $pts[] = [round($x, 5), round($y, 5)];
        }
        $a = 0.0;
        $n = count($pts);
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $a += $pts[$i][0] * $pts[$j][1] - $pts[$j][0] * $pts[$i][1];
        }
        if (abs($a) / 2 < self::MIN_AREA) {
            throw self::error('Hay una zona demasiado pequeña.');
        }
        return json_encode($pts);
    }

    public static function guardarZonas(int $idEmpresa, int $idUsuario, int $idEtapa, array $zonas): int
    {
        if (!$zonas) {
            return 0;
        }
        if (count($zonas) > self::MAX_ZONAS) {
            throw self::error('Demasiadas zonas en una sola operación.');
        }
        $limpias = [];
        foreach ($zonas as $id => $z) {
            $id = (int) $id;
            if ($id <= 0) {
                throw self::error('Inmueble no válido.');
            }
            $limpias[$id] = self::puntos($z);
        }

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $e = self::etapa($pdo, $idEmpresa, $idEtapa, true);
            if ($e['Estado'] !== 'ACTIVA') {
                throw self::error('La etapa está inactiva.');
            }
            if (self::archivoSeguro($e['PlanoArchivo']) === null) {
                throw self::error('Primero suba el plano de la etapa.');
            }
            $ids = array_keys($limpias);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare("SELECT COUNT(*) FROM Inmueble WHERE IdEmpresa = ? AND IdEtapa = ? AND deleted_at IS NULL AND IdInmueble IN ($ph)");
            $st->execute(array_merge([$idEmpresa, $idEtapa], $ids));
            if ((int) $st->fetchColumn() !== count($ids)) {
                throw self::error('Algún inmueble no pertenece a esta etapa.');
            }
            $up = $pdo->prepare('UPDATE Inmueble SET PlanoZona = :z WHERE IdInmueble = :id AND IdEmpresa = :e AND IdEtapa = :et');
            foreach ($limpias as $id => $json) {
                $up->execute([':z' => $json, ':id' => $id, ':e' => $idEmpresa, ':et' => $idEtapa]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'PLANO_ZONAS', $idEtapa, count($limpias) . ' zonas guardadas en ' . $e['Proyecto'] . ' › ' . $e['Nombre']);
        return count($limpias);
    }
}
