<?php
require_once __DIR__ . '/../config/conexion.php';

class InmuebleModel
{
    private const ESTADOS   = ['DISPONIBLE', 'RESERVADO', 'VENDIDO', 'FINANCIADO', 'PAGADO', 'RETIRADO'];
    private const MANUALES  = ['DISPONIBLE', 'RESERVADO', 'RETIRADO'];
    private const SITUACION = ['DISPONIBLE', 'NO_DISPONIBLE', 'VENDIDO', 'APARTADO'];
    private const MAX_SERIE = 500;
    private const FACTOR_DEFECTO = 1.4309;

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

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'Inmueble', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[InmuebleModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function factorV2(int $idEmpresa): float
    {
        $st = self::pdo()->prepare(
            "SELECT Valor FROM ConfiguracionParametro WHERE IdEmpresa = :e AND Categoria = 'INMUEBLES' AND Clave = 'FACTOR_V2_POR_M2'"
        );
        $st->execute([':e' => $idEmpresa]);
        $v = $st->fetchColumn();
        return ($v !== false && is_numeric($v) && (float) $v > 0) ? (float) $v : self::FACTOR_DEFECTO;
    }

    public static function guardarFactor(int $idEmpresa, int $idUsuario, float $factor): void
    {
        if ($factor < 0.5 || $factor > 3) {
            throw self::error('El factor debe estar entre 0.5 y 3 varas cuadradas por metro cuadrado.');
        }
        $factor = round($factor, 6);
        $pdo = self::pdo();
        $pdo->prepare(
            "INSERT INTO ConfiguracionParametro (IdEmpresa, Categoria, Clave, Valor, Descripcion)
             VALUES (:e, 'INMUEBLES', 'FACTOR_V2_POR_M2', :v, 'Varas cuadradas que equivalen a 1 metro cuadrado')
             ON DUPLICATE KEY UPDATE Valor = VALUES(Valor)"
        )->execute([':e' => $idEmpresa, ':v' => (string) $factor]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'INMUEBLE_FACTOR_V2', 0, 'Factor v² por m² = ' . $factor);
    }

    private static function calcV2(?float $m2, float $factor): ?float
    {
        return $m2 === null ? null : round($m2 * $factor, 4);
    }

    public static function catalogo(int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT IdProyecto, Nombre, Estado FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre');
        $st->execute([':e' => $idEmpresa]);
        $proyectos = $st->fetchAll();
        $st = $pdo->prepare('SELECT IdEtapa, IdProyecto, Nombre, Estado FROM Etapa WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY IdProyecto, Nombre');
        $st->execute([':e' => $idEmpresa]);
        return ['proyectos' => $proyectos, 'etapas' => $st->fetchAll()];
    }

    private static function filtros(int $idEmpresa, array $f, bool $conEstado): array
    {
        $p = [':e' => $idEmpresa];
        $w = 'i.IdEmpresa = :e AND i.deleted_at IS NULL';
        if ((int) ($f['proyecto'] ?? 0) > 0) {
            $w .= ' AND e.IdProyecto = :pr';
            $p[':pr'] = (int) $f['proyecto'];
        }
        if ((int) ($f['etapa'] ?? 0) > 0) {
            $w .= ' AND i.IdEtapa = :et';
            $p[':et'] = (int) $f['etapa'];
        }
        if (in_array($f['tipo'] ?? '', ['LOTE', 'VIVIENDA'], true)) {
            $w .= ' AND i.TipoInmueble = :ti';
            $p[':ti'] = $f['tipo'];
        }
        if ($conEstado && in_array($f['estado'] ?? '', self::ESTADOS, true)) {
            $w .= ' AND i.EstadoComercial = :es';
            $p[':es'] = $f['estado'];
        }
        $b = trim((string) ($f['buscar'] ?? ''));
        if ($b !== '') {
            $like = '%' . addcslashes($b, '%_\\') . '%';
            $w .= ' AND (i.Codigo LIKE :b1 OR i.Bloque LIKE :b2 OR i.Observaciones LIKE :b3)';
            $p[':b1'] = $like;
            $p[':b2'] = $like;
            $p[':b3'] = $like;
        }
        return [$w, $p];
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        [$w, $p] = self::filtros($idEmpresa, $f, true);
        $st = self::pdo()->prepare(
            "SELECT i.IdInmueble, i.TipoInmueble, i.Codigo, i.Bloque, i.AreaM2, i.AreaV2, i.PrecioVenta,
                    (SELECT c.PrecioTotal FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.InmuebleVigente = i.IdInmueble) AS PrecioContrato,
                    (SELECT c.NoContrato FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.InmuebleVigente = i.IdInmueble) AS NoContrato,
                    i.EstadoComercial, i.SituacionAdmin, e.IdEtapa, e.Nombre AS Etapa, pr.IdProyecto, pr.Nombre AS Proyecto
               FROM Inmueble i
               JOIN Etapa e ON e.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdProyecto = e.IdProyecto
              WHERE $w
              ORDER BY pr.Nombre, e.Nombre, i.Bloque, CAST(i.Codigo AS UNSIGNED), i.Codigo
              LIMIT 300"
        );
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function resumen(int $idEmpresa, array $f): array
    {
        [$w, $p] = self::filtros($idEmpresa, $f, false);
        $st = self::pdo()->prepare(
            "SELECT i.EstadoComercial AS Estado, COUNT(*) AS Cantidad, COALESCE(SUM(i.PrecioVenta), 0) AS Monto
               FROM Inmueble i
               JOIN Etapa e ON e.IdEtapa = i.IdEtapa
              WHERE $w
              GROUP BY i.EstadoComercial"
        );
        $st->execute($p);
        $r = [];
        foreach (self::ESTADOS as $e) {
            $r[$e] = ['Cantidad' => 0, 'Monto' => '0.00'];
        }
        foreach ($st->fetchAll() as $row) {
            $r[$row['Estado']] = ['Cantidad' => (int) $row['Cantidad'], 'Monto' => $row['Monto']];
        }
        return $r;
    }

    public static function obtener(int $id, int $idEmpresa): ?array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            'SELECT i.*, (SELECT c.PrecioTotal FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.InmuebleVigente = i.IdInmueble) AS PrecioContrato,
                    (SELECT c.NoContrato FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.InmuebleVigente = i.IdInmueble) AS NoContrato, e.Nombre AS Etapa, e.IdProyecto, pr.Nombre AS Proyecto,
                    v.AreaConstruccionM2, v.Habitaciones, v.Banos, v.Niveles, v.Parqueos, v.ModeloCasa, v.Acabados
               FROM Inmueble i
               JOIN Etapa e ON e.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdProyecto = e.IdProyecto
               LEFT JOIN InmuebleVivienda v ON v.IdInmueble = i.IdInmueble
              WHERE i.IdInmueble = :id AND i.IdEmpresa = :e AND i.deleted_at IS NULL'
        );
        $st->execute([':id' => $id, ':e' => $idEmpresa]);
        $i = $st->fetch();
        if (!$i) {
            return null;
        }

        $car = [];
        if ($i['Caracteristicas'] !== null && $i['Caracteristicas'] !== '') {
            $j = json_decode($i['Caracteristicas'], true);
            if (is_array($j)) {
                foreach ($j as $k => $v) {
                    $car[] = ['k' => (string) $k, 'v' => (string) $v];
                }
            }
        }
        $i['caracteristicas'] = $car;
        unset($i['Caracteristicas']);

        $st = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.Estado, c.Modalidad, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente
               FROM Contrato c JOIN Cliente cl ON cl.IdCliente = c.IdCliente
              WHERE c.IdInmueble = :id AND c.deleted_at IS NULL AND c.Estado IN ('BORRADOR','ACTIVO','PAGADO')
              LIMIT 1"
        );
        $st->execute([':id' => $id]);
        $i['contrato'] = $st->fetch() ?: null;

        $st = $pdo->prepare('SELECT COUNT(*) FROM Contrato WHERE IdInmueble = :id AND deleted_at IS NULL');
        $st->execute([':id' => $id]);
        $i['TieneContratos'] = (int) $st->fetchColumn() > 0;
        return $i;
    }

    private static function validar(array $d): array
    {
        $codigo = self::cortar(trim((string) ($d['codigo'] ?? '')), 30);
        if ($codigo === '') {
            throw self::error('El número de lote o identificación es obligatorio.');
        }
        $tipo = (string) ($d['tipo'] ?? 'LOTE');
        if (!in_array($tipo, ['LOTE', 'VIVIENDA'], true)) {
            throw self::error('Tipo de inmueble no válido.');
        }
        $sit = (string) ($d['situacion'] ?? 'DISPONIBLE');
        if (!in_array($sit, self::SITUACION, true)) {
            throw self::error('Situación administrativa no válida.');
        }
        foreach (['areaM2' => 'El área en m²', 'precio' => 'El precio'] as $k => $n) {
            if (($d[$k] ?? null) !== null && $d[$k] < 0) {
                throw self::error($n . ' no puede ser negativo.');
            }
        }
        if (($d['precio'] ?? null) === null) {
            throw self::error('El precio de venta es obligatorio.');
        }
        $vivienda = null;
        if ($tipo === 'VIVIENDA') {
            $v = (array) ($d['vivienda'] ?? []);
            $vivienda = [
                'construccion' => $v['construccion'] ?? null,
                'habitaciones' => $v['habitaciones'] ?? null,
                'banos'        => $v['banos'] ?? null,
                'niveles'      => $v['niveles'] ?? null,
                'parqueos'     => $v['parqueos'] ?? null,
                'modelo'       => self::cortar(trim((string) ($v['modelo'] ?? '')), 50),
                'acabados'     => self::cortar(trim((string) ($v['acabados'] ?? '')), 255),
            ];
            foreach (['construccion', 'habitaciones', 'banos', 'niveles', 'parqueos'] as $k) {
                if ($vivienda[$k] !== null && $vivienda[$k] < 0) {
                    throw self::error('Los datos de la vivienda no pueden ser negativos.');
                }
            }
        }
        return [
            'codigo'        => $codigo,
            'bloque'        => self::cortar(trim((string) ($d['bloque'] ?? '')), 50),
            'tipo'          => $tipo,
            'situacion'     => $sit,
            'areaM2'        => $d['areaM2'] ?? null,
            'precio'        => $d['precio'],
            'observaciones' => self::cortar(trim((string) ($d['observaciones'] ?? '')), 500),
            'caracteristicas' => (array) ($d['caracteristicas'] ?? []),
            'vivienda'      => $vivienda,
        ];
    }

    private static function jsonCaracteristicas(array $pares): ?string
    {
        $o = [];
        foreach (array_slice($pares, 0, 20) as $p) {
            $k = self::cortar(trim((string) ($p['k'] ?? '')), 60);
            $v = self::cortar(trim((string) ($p['v'] ?? '')), 200);
            if ($k !== '') {
                $o[$k] = $v;
            }
        }
        return $o ? json_encode($o, JSON_UNESCAPED_UNICODE) : null;
    }

    private static function etapaValida(PDO $pdo, int $idEmpresa, int $idEtapa): array
    {
        $st = $pdo->prepare(
            "SELECT e.IdEtapa, e.Nombre, e.Estado, p.Estado AS EstadoProyecto
               FROM Etapa e JOIN Proyecto p ON p.IdProyecto = e.IdProyecto
              WHERE e.IdEtapa = :id AND e.IdEmpresa = :e AND e.deleted_at IS NULL AND p.deleted_at IS NULL"
        );
        $st->execute([':id' => $idEtapa, ':e' => $idEmpresa]);
        $e = $st->fetch();
        if (!$e) {
            throw self::error('Etapa no encontrada.', 404);
        }
        if ($e['Estado'] !== 'ACTIVA' || $e['EstadoProyecto'] !== 'ACTIVO') {
            throw self::error('La etapa o su proyecto están inactivos.');
        }
        return $e;
    }

    private static function duplicado(PDOException $e): InvalidArgumentException
    {
        if ($e->getCode() === '23000' && strpos($e->getMessage(), 'uq_inmueble_codigo') !== false) {
            return self::error('Ya existe un inmueble con ese código en el mismo bloque y etapa.');
        }
        return self::error('No se pudo guardar: dato duplicado o inválido.');
    }

    private static function guardarVivienda(PDO $pdo, int $id, array $v): void
    {
        $pdo->prepare(
            'INSERT INTO InmuebleVivienda (IdInmueble, AreaConstruccionM2, Habitaciones, Banos, Niveles, Parqueos, ModeloCasa, Acabados)
             VALUES (:id, :c, :h, :b, :n, :p, :m, :a)
             ON DUPLICATE KEY UPDATE AreaConstruccionM2 = VALUES(AreaConstruccionM2), Habitaciones = VALUES(Habitaciones),
                 Banos = VALUES(Banos), Niveles = VALUES(Niveles), Parqueos = VALUES(Parqueos),
                 ModeloCasa = VALUES(ModeloCasa), Acabados = VALUES(Acabados)'
        )->execute([
            ':id' => $id,
            ':c' => $v['construccion'],
            ':h' => $v['habitaciones'],
            ':b' => $v['banos'],
            ':n' => $v['niveles'],
            ':p' => $v['parqueos'],
            ':m' => $v['modelo'] !== '' ? $v['modelo'] : null,
            ':a' => $v['acabados'] !== '' ? $v['acabados'] : null,
        ]);
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $id, int $idEtapa, array $datos): int
    {
        $d   = self::validar($datos);
        $pdo = self::pdo();
        $factor = self::factorV2($idEmpresa);
        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $st = $pdo->prepare('SELECT * FROM Inmueble WHERE IdInmueble = :id AND IdEmpresa = :e AND deleted_at IS NULL FOR UPDATE');
                $st->execute([':id' => $id, ':e' => $idEmpresa]);
                $act = $st->fetch();
                if (!$act) {
                    throw self::error('Inmueble no encontrado.', 404);
                }
                $st = $pdo->prepare("SELECT COUNT(*) FROM Contrato WHERE IdInmueble = :id AND deleted_at IS NULL");
                $st->execute([':id' => $id]);
                $conContratos = (int) $st->fetchColumn() > 0;
                $st = $pdo->prepare("SELECT COUNT(*) FROM Contrato WHERE IdInmueble = :id AND deleted_at IS NULL AND Estado IN ('BORRADOR','ACTIVO','PAGADO')");
                $st->execute([':id' => $id]);
                $vigente = (int) $st->fetchColumn() > 0;

                if ($conContratos && ((int) $act['IdEtapa'] !== $idEtapa || $act['TipoInmueble'] !== $d['tipo'])) {
                    throw self::error('No se puede cambiar la etapa ni el tipo: el inmueble tiene contratos.');
                }
                if ($vigente && abs((float) $act['PrecioVenta'] - (float) $d['precio']) > 0.004) {
                    throw self::error('No se puede cambiar el precio: el inmueble tiene un contrato vigente.');
                }
                if ((int) $act['IdEtapa'] !== $idEtapa) {
                    self::etapaValida($pdo, $idEmpresa, $idEtapa);
                }
                $m2Anterior = $act['AreaM2'] === null ? null : (float) $act['AreaM2'];
                $m2Nuevo    = $d['areaM2'];
                $cambioM2   = ($m2Anterior === null) !== ($m2Nuevo === null)
                    || ($m2Nuevo !== null && abs($m2Anterior - $m2Nuevo) > 0.004);
                $d['areaV2'] = ($cambioM2 || $act['AreaV2'] === null)
                    ? self::calcV2($m2Nuevo, $factor)
                    : (float) $act['AreaV2'];

                $pdo->prepare(
                    'UPDATE Inmueble SET IdEtapa = :et, TipoInmueble = :ti, Codigo = :co, Bloque = :bl, AreaM2 = :m2, AreaV2 = :v2,
                            PrecioVenta = :pr, SituacionAdmin = :si, Observaciones = :ob, Caracteristicas = :ca
                      WHERE IdInmueble = :id AND IdEmpresa = :e'
                )->execute([
                    ':et' => $idEtapa,
                    ':ti' => $d['tipo'],
                    ':co' => $d['codigo'],
                    ':bl' => $d['bloque'],
                    ':m2' => $d['areaM2'],
                    ':v2' => $d['areaV2'],
                    ':pr' => $d['precio'],
                    ':si' => $d['situacion'],
                    ':ob' => $d['observaciones'] !== '' ? $d['observaciones'] : null,
                    ':ca' => self::jsonCaracteristicas($d['caracteristicas']),
                    ':id' => $id,
                    ':e' => $idEmpresa,
                ]);
                if ($d['tipo'] === 'VIVIENDA') {
                    self::guardarVivienda($pdo, $id, $d['vivienda']);
                } else {
                    $pdo->prepare('DELETE FROM InmuebleVivienda WHERE IdInmueble = :id')->execute([':id' => $id]);
                }
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'INMUEBLE_EDITAR', $id, $d['tipo'] . ' ' . $d['bloque'] . '-' . $d['codigo']);
            } else {
                self::etapaValida($pdo, $idEmpresa, $idEtapa);
                $d['areaV2'] = self::calcV2($d['areaM2'], $factor);
                $pdo->prepare(
                    'INSERT INTO Inmueble (IdEmpresa, IdEtapa, TipoInmueble, Codigo, Bloque, AreaM2, AreaV2, PrecioVenta, SituacionAdmin, Observaciones, Caracteristicas)
                     VALUES (:e, :et, :ti, :co, :bl, :m2, :v2, :pr, :si, :ob, :ca)'
                )->execute([
                    ':e' => $idEmpresa,
                    ':et' => $idEtapa,
                    ':ti' => $d['tipo'],
                    ':co' => $d['codigo'],
                    ':bl' => $d['bloque'],
                    ':m2' => $d['areaM2'],
                    ':v2' => $d['areaV2'],
                    ':pr' => $d['precio'],
                    ':si' => $d['situacion'],
                    ':ob' => $d['observaciones'] !== '' ? $d['observaciones'] : null,
                    ':ca' => self::jsonCaracteristicas($d['caracteristicas']),
                ]);
                $id = (int) $pdo->lastInsertId();
                if ($d['tipo'] === 'VIVIENDA') {
                    self::guardarVivienda($pdo, $id, $d['vivienda']);
                }
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'INMUEBLE_CREAR', $id, $d['tipo'] . ' ' . $d['bloque'] . '-' . $d['codigo']);
            }
            $pdo->commit();
            return $id;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw self::duplicado($e);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function serie(int $idEmpresa, int $idUsuario, int $idEtapa, array $d): int
    {
        $desde = (int) ($d['desde'] ?? 0);
        $hasta = (int) ($d['hasta'] ?? 0);
        $dig   = max(0, min(6, (int) ($d['digitos'] ?? 0)));
        $tipo  = (string) ($d['tipo'] ?? 'LOTE');
        $bloque = self::cortar(trim((string) ($d['bloque'] ?? '')), 50);
        if (!in_array($tipo, ['LOTE', 'VIVIENDA'], true)) {
            throw self::error('Tipo de inmueble no válido.');
        }
        if ($desde < 1 || $hasta < $desde) {
            throw self::error('Indique un rango válido (desde 1 y hasta mayor o igual).');
        }
        if ($hasta - $desde + 1 > self::MAX_SERIE) {
            throw self::error('Máximo ' . self::MAX_SERIE . ' inmuebles por serie.');
        }
        if (($d['precio'] ?? null) === null || $d['precio'] < 0) {
            throw self::error('Indique el precio de venta.');
        }
        if (($d['areaM2'] ?? null) !== null && $d['areaM2'] < 0) {
            throw self::error('El área no puede ser negativa.');
        }

        $pdo = self::pdo();
        $d['areaV2'] = self::calcV2($d['areaM2'] ?? null, self::factorV2($idEmpresa));
        $pdo->beginTransaction();
        try {
            self::etapaValida($pdo, $idEmpresa, $idEtapa);

            $codigos = [];
            for ($n = $desde; $n <= $hasta; $n++) {
                $codigos[] = $dig > 0 ? str_pad((string) $n, $dig, '0', STR_PAD_LEFT) : (string) $n;
            }
            $st = $pdo->prepare('SELECT Codigo FROM Inmueble WHERE IdEtapa = :et AND Bloque = :bl AND Codigo = :co LIMIT 1');
            $rep = [];
            foreach ($codigos as $c) {
                $st->execute([':et' => $idEtapa, ':bl' => $bloque, ':co' => $c]);
                if ($st->fetchColumn() !== false) {
                    $rep[] = $c;
                    if (count($rep) >= 5) {
                        break;
                    }
                }
            }
            if ($rep) {
                throw self::error('Ya existen en ese bloque y etapa: ' . implode(', ', $rep) . (count($rep) >= 5 ? '…' : '') . '. No se creó ninguno.');
            }

            $ins = $pdo->prepare(
                'INSERT INTO Inmueble (IdEmpresa, IdEtapa, TipoInmueble, Codigo, Bloque, AreaM2, AreaV2, PrecioVenta)
                 VALUES (:e, :et, :ti, :co, :bl, :m2, :v2, :pr)'
            );
            foreach ($codigos as $c) {
                $ins->execute([
                    ':e' => $idEmpresa,
                    ':et' => $idEtapa,
                    ':ti' => $tipo,
                    ':co' => $c,
                    ':bl' => $bloque,
                    ':m2' => $d['areaM2'] ?? null,
                    ':v2' => $d['areaV2'] ?? null,
                    ':pr' => $d['precio'],
                ]);
            }
            $n = count($codigos);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'INMUEBLE_SERIE', $idEtapa, "$n $tipo en etapa $idEtapa, bloque '$bloque', del $desde al $hasta");
            $pdo->commit();
            return $n;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw self::duplicado($e);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function cambiarEstado(int $idEmpresa, int $idUsuario, int $id, string $estado): void
    {
        if (!in_array($estado, self::MANUALES, true)) {
            throw self::error('Ese estado lo asigna el sistema según el contrato; no se cambia a mano.');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT EstadoComercial, Codigo, Bloque FROM Inmueble WHERE IdInmueble = :id AND IdEmpresa = :e AND deleted_at IS NULL FOR UPDATE');
            $st->execute([':id' => $id, ':e' => $idEmpresa]);
            $i = $st->fetch();
            if (!$i) {
                throw self::error('Inmueble no encontrado.', 404);
            }
            if (!in_array($i['EstadoComercial'], self::MANUALES, true)) {
                throw self::error('El inmueble está ' . strtolower($i['EstadoComercial']) . ' por un contrato; no se puede cambiar a mano.');
            }
            if ($i['EstadoComercial'] === $estado) {
                throw self::error('El inmueble ya está ' . strtolower($estado) . '.');
            }
            $st = $pdo->prepare("SELECT COUNT(*) FROM Contrato WHERE IdInmueble = :id AND deleted_at IS NULL AND Estado IN ('BORRADOR','ACTIVO','PAGADO')");
            $st->execute([':id' => $id]);
            if ((int) $st->fetchColumn() > 0) {
                throw self::error('El inmueble tiene un contrato vigente.');
            }
            $pdo->prepare('UPDATE Inmueble SET EstadoComercial = :s WHERE IdInmueble = :id')->execute([':s' => $estado, ':id' => $id]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'INMUEBLE_ESTADO', $id, $i['EstadoComercial'] . ' → ' . $estado . ' (' . $i['Bloque'] . '-' . $i['Codigo'] . ')');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
