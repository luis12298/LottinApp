<?php
require_once __DIR__ . '/../config/conexion.php';

class ClienteModel
{
    public const LIMITE = 200;

    private const ESTADOS   = ['ACTIVO', 'INACTIVO', 'BLOQUEADO'];
    private const CIVIL     = ['SOLTERO', 'CASADO', 'UNION_LIBRE', 'DIVORCIADO', 'VIUDO'];
    private const TIPOS_REF = ['PERSONAL', 'FAMILIAR', 'LABORAL', 'AVAL'];
    private const MAX_REFS  = 5;
    private const PAISES    = [
        ['504', 'Honduras', 8, 8],
        ['1', 'Estados Unidos / Canadá', 10, 10],
        ['502', 'Guatemala', 8, 8],
        ['503', 'El Salvador', 8, 8],
        ['505', 'Nicaragua', 8, 8],
        ['506', 'Costa Rica', 8, 8],
        ['507', 'Panamá', 7, 8],
        ['52', 'México', 10, 10],
        ['57', 'Colombia', 10, 10],
        ['34', 'España', 9, 9],
    ];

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

    private static function nulo(string $v): ?string
    {
        return $v === '' ? null : $v;
    }

    public static function paises(): array
    {
        $r = [];
        foreach (self::PAISES as $p) {
            $r[] = ['Codigo' => $p[0], 'Nombre' => $p[1], 'Min' => $p[2], 'Max' => $p[3]];
        }
        return $r;
    }

    public static function estados(): array
    {
        return self::ESTADOS;
    }

    private static function pais(string $codigo): array
    {
        $codigo = preg_replace('/\D/', '', $codigo);
        foreach (self::PAISES as $p) {
            if ($p[0] === $codigo) {
                return $p;
            }
        }
        return self::PAISES[0];
    }

    private static function telefono(string $valor, string $codigo, string $nombre, bool $obligatorio): array
    {
        $p = self::pais($codigo);
        $d = preg_replace('/\D/', '', $valor);
        if ($d === '') {
            if ($obligatorio) {
                throw self::error($nombre . ' es obligatorio.');
            }
            return [$p[0], null];
        }
        if (strlen($d) > $p[3] && strpos($d, $p[0]) === 0) {
            $d = substr($d, strlen($p[0]));
        }
        if (strlen($d) < $p[2] || strlen($d) > $p[3]) {
            $n = $p[2] === $p[3] ? (string) $p[2] : $p[2] . ' a ' . $p[3];
            throw self::error($nombre . ' debe tener ' . $n . ' dígitos para ' . $p[1] . '.');
        }
        if ($p[3] === 8) {
            $d = strlen($d) > 4 ? substr($d, 0, 4) . '-' . substr($d, 4) : $d;
        } elseif ($p[3] === 10) {
            $d = substr($d, 0, 3) . '-' . substr($d, 3, 3) . '-' . substr($d, 6);
        }
        return [$p[0], $d];
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'Cliente', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[ClienteModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function listar(int $idEmpresa, string $q, string $estado): array
    {
        $p = [':e' => $idEmpresa];
        $w = 'c.IdEmpresa = :e AND c.deleted_at IS NULL';
        if (in_array($estado, self::ESTADOS, true)) {
            $w .= ' AND c.Estado = :es';
            $p[':es'] = $estado;
        }
        $q = trim($q);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $dig  = preg_replace('/\D/', '', $q);
            $w .= " AND (c.Nombres LIKE :q1 OR c.Apellidos LIKE :q2 OR CONCAT(c.Nombres, ' ', c.Apellidos) LIKE :q3
                     OR c.Identificacion LIKE :q4 OR c.Correo LIKE :q5";
            $p[':q1'] = $like;
            $p[':q2'] = $like;
            $p[':q3'] = $like;
            $p[':q4'] = $like;
            $p[':q5'] = $like;
            if ($dig !== '') {
                $ld = '%' . $dig . '%';
                $w .= " OR REPLACE(c.Identificacion, '-', '') LIKE :q6 OR REPLACE(c.Telefono, '-', '') LIKE :q7 OR REPLACE(c.Telefono2, '-', '') LIKE :q8";
                $p[':q6'] = $ld;
                $p[':q7'] = $ld;
                $p[':q8'] = $ld;
            }
            $w .= ')';
        }
        $st = self::pdo()->prepare(
            "SELECT c.IdCliente, TRIM(CONCAT(c.Nombres, ' ', c.Apellidos)) AS Cliente, c.Identificacion,
                    c.CodigoPais, c.Telefono, c.CodigoPais2, c.Telefono2, c.Estado,
                    (SELECT COUNT(*) FROM Contrato k
                      WHERE k.IdEmpresa = c.IdEmpresa AND k.IdCliente = c.IdCliente AND k.deleted_at IS NULL AND k.Estado = 'ACTIVO') AS ContratosActivos,
                    (SELECT COALESCE(SUM(m.Cargo - m.Abono), 0)
                       FROM ContratoMovimiento m JOIN Contrato k ON k.IdContrato = m.IdContrato
                      WHERE k.IdEmpresa = c.IdEmpresa AND k.IdCliente = c.IdCliente AND k.deleted_at IS NULL AND k.Estado = 'ACTIVO') AS Saldo
               FROM Cliente c
              WHERE $w
              ORDER BY c.Nombres, c.Apellidos
              LIMIT " . (self::LIMITE + 1)
        );
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function resumen(int $idEmpresa): array
    {
        $r = ['Total' => 0, 'ACTIVO' => 0, 'INACTIVO' => 0, 'BLOQUEADO' => 0];
        $st = self::pdo()->prepare('SELECT Estado, COUNT(*) AS N FROM Cliente WHERE IdEmpresa = :e AND deleted_at IS NULL GROUP BY Estado');
        $st->execute([':e' => $idEmpresa]);
        foreach ($st->fetchAll() as $row) {
            $r[$row['Estado']] = (int) $row['N'];
            $r['Total'] += (int) $row['N'];
        }
        return $r;
    }

    public static function obtener(int $id, int $idEmpresa): ?array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            'SELECT IdCliente, Identificacion, Nombres, Apellidos, FechaNacimiento, Sexo, EstadoCivil, CodigoPais, Telefono,
                    CodigoPais2, Telefono2, Correo, Direccion, Referencia, Ocupacion, LugarTrabajo, IngresoMensual, Estado, Observacion
               FROM Cliente WHERE IdCliente = :id AND IdEmpresa = :e AND deleted_at IS NULL'
        );
        $st->execute([':id' => $id, ':e' => $idEmpresa]);
        $c = $st->fetch();
        if (!$c) {
            return null;
        }

        $st = $pdo->prepare(
            'SELECT Tipo, Nombre, CodigoPais, Telefono, Parentesco, Direccion
               FROM ClienteReferencia WHERE IdEmpresa = :e AND IdCliente = :id ORDER BY IdReferencia'
        );
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $c['referencias'] = $st->fetchAll();

        $st = $pdo->prepare(
            "SELECT k.IdContrato, k.NoContrato, k.Estado, k.Modalidad, k.PrecioTotal, k.FechaInicio,
                    i.TipoInmueble, i.Bloque, i.Codigo, e.Nombre AS Etapa, pr.Nombre AS Proyecto,
                    (SELECT COALESCE(SUM(m.Cargo - m.Abono), 0) FROM ContratoMovimiento m WHERE m.IdContrato = k.IdContrato) AS Saldo
               FROM Contrato k
               JOIN Inmueble i ON i.IdInmueble = k.IdInmueble
               JOIN Etapa e ON e.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdProyecto = e.IdProyecto
              WHERE k.IdEmpresa = :e AND k.IdCliente = :id AND k.deleted_at IS NULL
              ORDER BY k.FechaInicio DESC, k.IdContrato DESC"
        );
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $c['contratos'] = $st->fetchAll();
        return $c;
    }

    private static function validar(array $d): array
    {
        $ident = strtoupper(preg_replace('/\s+/u', '', (string) ($d['identidad'] ?? '')));
        if ($ident === '') {
            throw self::error('La identidad es obligatoria.');
        }
        if (!preg_match('/^[A-Z0-9\-]{5,20}$/', $ident)) {
            throw self::error('La identidad solo puede llevar letras, números y guiones (5 a 20 caracteres).');
        }
        $nombre = self::limpiar($d['nombre'] ?? '', 100);
        if ($nombre === '') {
            throw self::error('El nombre es obligatorio.');
        }

        $nac = trim((string) ($d['fechaNacimiento'] ?? ''));
        if ($nac !== '') {
            $dt = DateTime::createFromFormat('!Y-m-d', $nac);
            if (!$dt || $dt->format('Y-m-d') !== $nac || $dt > new DateTime('today') || (int) $dt->format('Y') < 1900) {
                throw self::error('La fecha de nacimiento no es válida.');
            }
        }
        $sexo = strtoupper(trim((string) ($d['sexo'] ?? '')));
        if ($sexo !== '' && !in_array($sexo, ['M', 'F'], true)) {
            throw self::error('El sexo no es válido.');
        }
        $civil = strtoupper(str_replace(' ', '_', trim((string) ($d['estadoCivil'] ?? ''))));
        if ($civil !== '' && !in_array($civil, self::CIVIL, true)) {
            throw self::error('El estado civil no es válido.');
        }

        [$cp1, $tel1] = self::telefono((string) ($d['telefono'] ?? ''), (string) ($d['codigoPais'] ?? '504'), 'El teléfono principal', true);
        [$cp2, $tel2] = self::telefono((string) ($d['telefono2'] ?? ''), (string) ($d['codigoPais2'] ?? '504'), 'El teléfono 2', false);

        $correo = strtolower(trim((string) ($d['email'] ?? '')));
        if ($correo !== '' && (strlen($correo) > 150 || !filter_var($correo, FILTER_VALIDATE_EMAIL))) {
            throw self::error('El correo no es válido.');
        }

        $ingreso = trim(str_replace(',', '', (string) ($d['ingresoMensual'] ?? '')));
        if ($ingreso !== '') {
            if (!is_numeric($ingreso) || (float) $ingreso < 0 || (float) $ingreso > 999999999999.99) {
                throw self::error('El ingreso mensual no es válido.');
            }
            $ingreso = number_format((float) $ingreso, 2, '.', '');
        }

        $refs = [];
        foreach ((array) ($d['referencias'] ?? []) as $r) {
            if (!is_array($r)) {
                continue;
            }
            $nom = self::limpiar($r['nombre'] ?? '', 120);
            $telRaw = (string) ($r['telefono'] ?? '');
            if ($nom === '' && preg_replace('/\D/', '', $telRaw) === '') {
                continue;
            }
            if ($nom === '') {
                throw self::error('Cada referencia necesita un nombre.');
            }
            $tipo = strtoupper(trim((string) ($r['tipo'] ?? 'PERSONAL')));
            if (!in_array($tipo, self::TIPOS_REF, true)) {
                throw self::error('El tipo de referencia no es válido.');
            }
            [$cpr, $telr] = self::telefono($telRaw, (string) ($r['codigoPais'] ?? '504'), 'El teléfono de la referencia ' . $nom, false);
            $refs[] = [
                'tipo' => $tipo,
                'nombre' => $nom,
                'codigoPais' => $cpr,
                'telefono' => $telr,
                'parentesco' => self::nulo(self::limpiar($r['parentesco'] ?? '', 40)),
                'direccion'  => self::nulo(self::limpiar($r['direccion'] ?? '', 250)),
            ];
        }
        if (count($refs) > self::MAX_REFS) {
            throw self::error('Máximo ' . self::MAX_REFS . ' referencias.');
        }

        $estado = strtoupper(trim((string) ($d['estado'] ?? '')));
        if ($estado !== '' && !in_array($estado, self::ESTADOS, true)) {
            throw self::error('El estado no es válido.');
        }

        return [
            'identidad'   => $ident,
            'nombre'      => $nombre,
            'apellido'    => self::limpiar($d['apellido'] ?? '', 100),
            'nacimiento'  => self::nulo($nac),
            'sexo'        => self::nulo($sexo),
            'civil'       => self::nulo($civil),
            'cp1'         => $cp1,
            'tel1'        => $tel1,
            'cp2'         => $cp2,
            'tel2'        => $tel2,
            'correo'      => self::nulo($correo),
            'direccion'   => self::nulo(self::limpiar($d['direccion'] ?? '', 255)),
            'referencia'  => self::nulo(self::limpiar($d['referencia'] ?? '', 250)),
            'ocupacion'   => self::nulo(self::limpiar($d['ocupacion'] ?? '', 100)),
            'trabajo'     => self::nulo(self::limpiar($d['lugarTrabajo'] ?? '', 150)),
            'ingreso'     => self::nulo((string) $ingreso),
            'observacion' => self::nulo(self::limpiar($d['observacion'] ?? '', 250)),
            'estado'      => $estado,
            'refs'        => $refs,
        ];
    }

    private static function verificarDuplicado(PDO $pdo, int $idEmpresa, int $id, string $ident): void
    {
        $st = $pdo->prepare(
            "SELECT Nombres, Apellidos FROM Cliente
              WHERE IdEmpresa = :e AND deleted_at IS NULL AND IdCliente <> :id
                AND REPLACE(Identificacion, '-', '') = :i LIMIT 1"
        );
        $st->execute([':e' => $idEmpresa, ':id' => $id, ':i' => str_replace('-', '', $ident)]);
        $dup = $st->fetch();
        if ($dup) {
            throw self::error('Ya existe el cliente ' . trim($dup['Nombres'] . ' ' . $dup['Apellidos']) . ' con esa identidad.');
        }
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $id, array $datos, bool $puedeEstado): int
    {
        $d   = self::validar($datos);
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            self::verificarDuplicado($pdo, $idEmpresa, $id, $d['identidad']);
            $campos = [
                ':i' => $d['identidad'],
                ':n' => $d['nombre'],
                ':a' => $d['apellido'],
                ':na' => $d['nacimiento'],
                ':sx' => $d['sexo'],
                ':ec' => $d['civil'],
                ':cp1' => $d['cp1'],
                ':t1' => $d['tel1'],
                ':cp2' => $d['cp2'],
                ':t2' => $d['tel2'],
                ':co' => $d['correo'],
                ':di' => $d['direccion'],
                ':rf' => $d['referencia'],
                ':oc' => $d['ocupacion'],
                ':lt' => $d['trabajo'],
                ':ig' => $d['ingreso'],
                ':ob' => $d['observacion'],
            ];
            $accion = 'CLIENTE_CREAR';
            $detalle = $d['identidad'] . ' ' . trim($d['nombre'] . ' ' . $d['apellido']);
            $cambioEstado = null;

            if ($id > 0) {
                $st = $pdo->prepare('SELECT Estado FROM Cliente WHERE IdCliente = :id AND IdEmpresa = :e AND deleted_at IS NULL FOR UPDATE');
                $st->execute([':id' => $id, ':e' => $idEmpresa]);
                $actual = $st->fetchColumn();
                if ($actual === false) {
                    throw self::error('Cliente no encontrado.', 404);
                }
                $estadoNuevo = ($puedeEstado && $d['estado'] !== '') ? $d['estado'] : $actual;
                $pdo->prepare(
                    'UPDATE Cliente SET Identificacion = :i, Nombres = :n, Apellidos = :a, FechaNacimiento = :na, Sexo = :sx,
                            EstadoCivil = :ec, CodigoPais = :cp1, Telefono = :t1, CodigoPais2 = :cp2, Telefono2 = :t2, Correo = :co,
                            Direccion = :di, Referencia = :rf, Ocupacion = :oc, LugarTrabajo = :lt, IngresoMensual = :ig,
                            Observacion = :ob, Estado = :es
                      WHERE IdCliente = :id AND IdEmpresa = :e'
                )->execute($campos + [':es' => $estadoNuevo, ':id' => $id, ':e' => $idEmpresa]);
                $accion = 'CLIENTE_EDITAR';
                if ($estadoNuevo !== $actual) {
                    $cambioEstado = $actual . ' → ' . $estadoNuevo;
                }
            } else {
                $pdo->prepare(
                    'INSERT INTO Cliente (IdEmpresa, Identificacion, Nombres, Apellidos, FechaNacimiento, Sexo, EstadoCivil, CodigoPais,
                            Telefono, CodigoPais2, Telefono2, Correo, Direccion, Referencia, Ocupacion, LugarTrabajo, IngresoMensual,
                            Observacion, IdUsuario)
                     VALUES (:e, :i, :n, :a, :na, :sx, :ec, :cp1, :t1, :cp2, :t2, :co, :di, :rf, :oc, :lt, :ig, :ob, :u)'
                )->execute($campos + [':e' => $idEmpresa, ':u' => $idUsuario]);
                $id = (int) $pdo->lastInsertId();
            }

            $pdo->prepare('DELETE FROM ClienteReferencia WHERE IdEmpresa = :e AND IdCliente = :id')->execute([':e' => $idEmpresa, ':id' => $id]);
            $ins = $pdo->prepare(
                'INSERT INTO ClienteReferencia (IdEmpresa, IdCliente, Tipo, Nombre, CodigoPais, Telefono, Parentesco, Direccion)
                 VALUES (:e, :c, :t, :n, :cp, :tl, :p, :d)'
            );
            foreach ($d['refs'] as $r) {
                $ins->execute([
                    ':e' => $idEmpresa,
                    ':c' => $id,
                    ':t' => $r['tipo'],
                    ':n' => $r['nombre'],
                    ':cp' => $r['codigoPais'],
                    ':tl' => $r['telefono'],
                    ':p' => $r['parentesco'],
                    ':d' => $r['direccion'],
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, $accion, $id, $detalle);
        if ($cambioEstado !== null) {
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CLIENTE_ESTADO', $id, $cambioEstado);
        }
        return $id;
    }
}
