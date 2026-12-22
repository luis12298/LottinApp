<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Matrículas: una matrícula por alumno y año escolar.
 *
 *  - Al matricular se generan TODAS las cuotas del año (1 de matrícula + N mensualidades)
 *    con la tarifa vigente del año y grado. Ese es el "reinicio del contador" del alumno.
 *  - monto_mensualidad se copia a la matrícula: un cambio posterior de tarifa no altera lo ya cobrado.
 *  - Estados: PENDIENTE (matrícula sin pagar) → ACTIVA (matrícula pagada) / RETIRADA (baja lógica).
 *  - Retirar anula las cuotas sin ningún pago; las que tienen abonos (PARCIAL) se conservan.
 *  - El grado solo se puede cambiar mientras la matrícula no tenga pagos registrados.
 */
class MatriculaModel
{
    private const MESES = [
        1 => 'Enero',
        'Febrero',
        'Marzo',
        'Abril',
        'Mayo',
        'Junio',
        'Julio',
        'Agosto',
        'Septiembre',
        'Octubre',
        'Noviembre',
        'Diciembre'
    ];

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Cantidad de caracteres de un texto UTF-8 ("Lápiz" = 5). */
    public static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    /* ----------------------------- consultas ----------------------------- */

    /** Años escolares y grados para llenar los selects. */
    public static function catalogos(): array
    {
        $pdo = self::pdo();
        return [
            'anios'  => $pdo->query('SELECT id, anio, activo FROM anios_escolares ORDER BY anio DESC')->fetchAll(),
            'grados' => $pdo->query('SELECT id, nombre, orden FROM grados ORDER BY orden')->fetchAll(),
        ];
    }

    /** Listado con saldo pendiente y saldo vencido de cada matrícula. */
    public static function listar(int $anioId, string $estado): array
    {
        $where  = [];
        $params = [];
        if ($anioId > 0) {
            $where[]  = 'm.anio_id = :anio';
            $params[':anio'] = $anioId;
        }
        if ($estado !== '') {
            $where[]  = 'm.estado = :est';
            $params[':est'] = $estado;
        }

        $q = self::pdo()->prepare(
            "SELECT m.id, a.codigo, a.nombre AS alumno, an.anio, g.nombre AS grado, m.seccion,
                    m.monto_mensualidad, m.estado, m.fecha_matricula,
                    COALESCE((SELECT SUM(c.saldo) FROM cuotas c
                               WHERE c.matricula_id = m.id AND c.estado IN ('PENDIENTE','PARCIAL')), 0) AS saldo,
                    COALESCE((SELECT SUM(c.saldo) FROM cuotas c
                               WHERE c.matricula_id = m.id AND c.estado IN ('PENDIENTE','PARCIAL')
                                 AND c.fecha_vencimiento < CURDATE()), 0) AS vencido
               FROM matriculas m
               JOIN alumnos a ON a.id = m.alumno_id
               JOIN anios_escolares an ON an.id = m.anio_id
               JOIN grados g ON g.id = m.grado_id
              " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
              ORDER BY an.anio DESC, g.orden, a.nombre
              LIMIT 2000"
        );
        $q->execute($params);
        return $q->fetchAll();
    }

    /**
     * Busca alumnos activos por código o nombre. Indica si ya están matriculados en $anioId
     * y sugiere el grado siguiente al de su última matrícula.
     */
    public static function buscarAlumnos(string $term, int $anioId, int $limite = 15): array
    {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
        $ultOrden = "(SELECT g.orden FROM matriculas m2
                        JOIN anios_escolares an2 ON an2.id = m2.anio_id
                        JOIN grados g ON g.id = m2.grado_id
                       WHERE m2.alumno_id = a.id ORDER BY an2.anio DESC LIMIT 1)";
        $stmt = self::pdo()->prepare(
            "SELECT a.id, a.codigo, a.nombre,
                    (SELECT g.nombre FROM matriculas m2
                       JOIN anios_escolares an2 ON an2.id = m2.anio_id
                       JOIN grados g ON g.id = m2.grado_id
                      WHERE m2.alumno_id = a.id ORDER BY an2.anio DESC LIMIT 1) AS ultimo_grado,
                    (SELECT g2.id FROM grados g2 WHERE g2.orden = $ultOrden + 1 ORDER BY g2.id LIMIT 1) AS siguiente_grado_id,
                    EXISTS(SELECT 1 FROM matriculas m3 WHERE m3.alumno_id = a.id AND m3.anio_id = :anio) AS matriculado
               FROM alumnos a
              WHERE a.activo = 1 AND (a.codigo LIKE :a OR a.nombre LIKE :b)
              ORDER BY a.nombre
              LIMIT " . (int) $limite
        );
        $stmt->execute([':anio' => $anioId, ':a' => $like, ':b' => $like]);
        return $stmt->fetchAll();
    }

    /** Tarifa vigente de un año y grado (null si no está configurada). */
    public static function tarifa(int $anioId, int $gradoId): ?array
    {
        $q = self::pdo()->prepare(
            'SELECT monto_matricula, monto_mensualidad, num_cuotas, mes_inicio, dia_vencimiento
               FROM tarifas WHERE anio_id = :a AND grado_id = :g'
        );
        $q->execute([':a' => $anioId, ':g' => $gradoId]);
        return $q->fetch() ?: null;
    }

    /** Matrícula con sus cuotas. */
    public static function obtener(int $id): ?array
    {
        $pdo = self::pdo();
        $q = $pdo->prepare(
            'SELECT m.id, m.alumno_id, a.codigo, a.nombre AS alumno, m.anio_id, an.anio, m.grado_id,
                    g.nombre AS grado, m.seccion, m.monto_mensualidad, m.estado, m.fecha_matricula
               FROM matriculas m
               JOIN alumnos a ON a.id = m.alumno_id
               JOIN anios_escolares an ON an.id = m.anio_id
               JOIN grados g ON g.id = m.grado_id
              WHERE m.id = :i'
        );
        $q->execute([':i' => $id]);
        $m = $q->fetch();
        if (!$m) {
            return null;
        }

        $q = $pdo->prepare(
            'SELECT id, tipo, numero, descripcion, fecha_vencimiento, monto, descuento, recargo, saldo, estado
               FROM cuotas WHERE matricula_id = :i ORDER BY numero'
        );
        $q->execute([':i' => $id]);
        $m['cuotas'] = $q->fetchAll();
        $m['tienePagos'] = self::tienePagos($pdo, $id);

        // Responsable de pago (para la boleta): el marcado como responsable, o el primero que exista
        $q = $pdo->prepare(
            'SELECT t.nombre, t.telefono
               FROM alumno_tutor at JOIN padres_tutores t ON t.id = at.tutor_id
              WHERE at.alumno_id = :a
              ORDER BY at.responsable_pago DESC, t.nombre LIMIT 1'
        );
        $q->execute([':a' => $m['alumno_id']]);
        $t = $q->fetch();
        $m['responsable'] = $t ? $t['nombre'] : '';
        $m['responsable_tel'] = $t ? ($t['telefono'] ?? '') : '';
        return $m;
    }

    /* ---------------------------- operaciones ---------------------------- */

    /** $d: alumno_id, anio_id, grado_id, seccion (?string). Devuelve el id de la matrícula. */
    public static function guardar(array $d, int $idUsuario): int
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            // Se bloquea al alumno: dos secretarias no pueden matricularlo a la vez en el mismo año
            $q = $pdo->prepare('SELECT codigo, nombre, activo FROM alumnos WHERE id = :i FOR UPDATE');
            $q->execute([':i' => $d['alumno_id']]);
            $alumno = $q->fetch();
            if (!$alumno) {
                throw new InvalidArgumentException('Alumno no encontrado.');
            }
            if ((int) $alumno['activo'] !== 1) {
                throw new InvalidArgumentException('El alumno está inactivo.');
            }

            $anio  = self::anio($pdo, $d['anio_id']);
            $grado = self::grado($pdo, $d['grado_id']);
            $tarifa = self::tarifa($d['anio_id'], $d['grado_id']);
            if (!$tarifa) {
                throw new InvalidArgumentException("No hay tarifa configurada para {$grado['nombre']} en el año {$anio['anio']}.");
            }

            $q = $pdo->prepare('SELECT 1 FROM matriculas WHERE alumno_id = :a AND anio_id = :y');
            $q->execute([':a' => $d['alumno_id'], ':y' => $d['anio_id']]);
            if ($q->fetchColumn()) {
                throw new InvalidArgumentException("El alumno ya está matriculado en el año {$anio['anio']}.");
            }

            $pdo->prepare(
                'INSERT INTO matriculas (alumno_id, anio_id, grado_id, seccion, fecha_matricula, monto_mensualidad, estado)
                 VALUES (:a, :y, :g, :s, CURDATE(), :m, :e)'
            )->execute([
                ':a' => $d['alumno_id'],
                ':y' => $d['anio_id'],
                ':g' => $d['grado_id'],
                ':s' => $d['seccion'],
                ':m' => $tarifa['monto_mensualidad'],
                ':e' => (float) $tarifa['monto_matricula'] > 0 ? 'PENDIENTE' : 'ACTIVA',
            ]);
            $id = (int) $pdo->lastInsertId();

            self::generarCuotas($pdo, $id, $tarifa, (int) $anio['anio']);
            self::evento($pdo, "Matrícula {$anio['anio']} de «{$alumno['nombre']}» ({$grado['nombre']})", $idUsuario);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Cambia la sección y, si no hay pagos, el grado (regenera las cuotas con la tarifa del nuevo grado). */
    public static function actualizar(int $id, array $d, int $idUsuario): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $m = self::bloquear($pdo, $id);
            if ($m['estado'] === 'RETIRADA') {
                throw new InvalidArgumentException('La matrícula está retirada. Reactívela para editarla.');
            }

            if ((int) $m['grado_id'] !== $d['grado_id']) {
                if (self::tienePagos($pdo, $id)) {
                    throw new InvalidArgumentException('No se puede cambiar el grado: la matrícula ya tiene pagos registrados.');
                }
                $grado  = self::grado($pdo, $d['grado_id']);
                $tarifa = self::tarifa((int) $m['anio_id'], $d['grado_id']);
                if (!$tarifa) {
                    throw new InvalidArgumentException("No hay tarifa configurada para {$grado['nombre']} en el año {$m['anio']}.");
                }
                $pdo->prepare('DELETE FROM cuotas WHERE matricula_id = :i')->execute([':i' => $id]);
                $pdo->prepare(
                    'UPDATE matriculas SET grado_id = :g, seccion = :s, monto_mensualidad = :m, estado = :e WHERE id = :i'
                )->execute([
                    ':g' => $d['grado_id'],
                    ':s' => $d['seccion'],
                    ':m' => $tarifa['monto_mensualidad'],
                    ':e' => (float) $tarifa['monto_matricula'] > 0 ? 'PENDIENTE' : 'ACTIVA',
                    ':i' => $id,
                ]);
                self::generarCuotas($pdo, $id, $tarifa, (int) $m['anio']);
                self::evento($pdo, "Matrícula {$m['anio']} de «{$m['alumno']}»: cambio de grado a {$grado['nombre']}", $idUsuario);
            } else {
                $pdo->prepare('UPDATE matriculas SET seccion = :s WHERE id = :i')
                    ->execute([':s' => $d['seccion'], ':i' => $id]);
                self::evento($pdo, "Matrícula {$m['anio']} de «{$m['alumno']}» actualizada", $idUsuario);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Retiro del alumno: anula las cuotas sin pagos. Las que tienen abonos se conservan. */
    public static function retirar(int $id, int $idUsuario): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $m = self::bloquear($pdo, $id);
            if ($m['estado'] === 'RETIRADA') {
                throw new InvalidArgumentException('La matrícula ya está retirada.');
            }
            $pdo->prepare("UPDATE cuotas SET estado = 'ANULADA', saldo = 0 WHERE matricula_id = :i AND estado = 'PENDIENTE'")
                ->execute([':i' => $id]);
            $pdo->prepare("UPDATE matriculas SET estado = 'RETIRADA' WHERE id = :i")->execute([':i' => $id]);
            self::evento($pdo, "Matrícula {$m['anio']} de «{$m['alumno']}» retirada", $idUsuario);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reactivar(int $id, int $idUsuario): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $m = self::bloquear($pdo, $id);
            if ($m['estado'] !== 'RETIRADA') {
                throw new InvalidArgumentException('La matrícula no está retirada.');
            }
            $pdo->prepare(
                "UPDATE cuotas SET estado = 'PENDIENTE', saldo = monto - descuento + recargo
                  WHERE matricula_id = :i AND estado = 'ANULADA'"
            )->execute([':i' => $id]);

            $q = $pdo->prepare("SELECT 1 FROM cuotas WHERE matricula_id = :i AND tipo = 'MATRICULA' AND estado = 'PAGADA'");
            $q->execute([':i' => $id]);
            $estado = $q->fetchColumn() ? 'ACTIVA' : 'PENDIENTE';

            $pdo->prepare('UPDATE matriculas SET estado = :e WHERE id = :i')->execute([':e' => $estado, ':i' => $id]);
            self::evento($pdo, "Matrícula {$m['anio']} de «{$m['alumno']}» reactivada", $idUsuario);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /* ------------------------------ internos ------------------------------ */

    /** Genera la cuota de matrícula (vence hoy) y las mensualidades según la tarifa. */
    private static function generarCuotas(PDO $pdo, int $matId, array $t, int $anio): void
    {
        $ins = $pdo->prepare(
            'INSERT INTO cuotas (matricula_id, tipo, numero, descripcion, fecha_vencimiento, monto, saldo, estado)
             VALUES (:m, :t, :n, :d, :f, :mo, :sa, :e)'
        );

        $montoMat = (float) $t['monto_matricula'];
        $ins->execute([
            ':m' => $matId,
            ':t' => 'MATRICULA',
            ':n' => 0,
            ':d' => "Matrícula $anio",
            ':f' => date('Y-m-d'),
            ':mo' => $montoMat,
            ':sa' => $montoMat,
            ':e' => $montoMat > 0 ? 'PENDIENTE' : 'PAGADA',
        ]);

        $monto = (float) $t['monto_mensualidad'];
        $base  = new DateTimeImmutable(sprintf('%04d-01-01', $anio));
        for ($i = 1; $i <= (int) $t['num_cuotas']; $i++) {
            $mes   = $base->modify('+' . ((int) $t['mes_inicio'] + $i - 2) . ' month');
            $dia   = min((int) $t['dia_vencimiento'], (int) $mes->format('t'));   // 31 en meses cortos → último día
            $fecha = $mes->setDate((int) $mes->format('Y'), (int) $mes->format('n'), $dia);
            $ins->execute([
                ':m' => $matId,
                ':t' => 'MENSUALIDAD',
                ':n' => $i,
                ':d' => 'Mensualidad ' . $i . ' - ' . self::MESES[(int) $mes->format('n')] . ' ' . $mes->format('Y'),
                ':f' => $fecha->format('Y-m-d'),
                ':mo' => $monto,
                ':sa' => $monto,
                ':e' => $monto > 0 ? 'PENDIENTE' : 'PAGADA',
            ]);
        }
    }

    /** Lee y bloquea la matrícula para modificarla. */
    private static function bloquear(PDO $pdo, int $id): array
    {
        $q = $pdo->prepare(
            'SELECT m.id, m.grado_id, m.anio_id, m.estado, an.anio, a.nombre AS alumno
               FROM matriculas m
               JOIN anios_escolares an ON an.id = m.anio_id
               JOIN alumnos a ON a.id = m.alumno_id
              WHERE m.id = :i FOR UPDATE'
        );
        $q->execute([':i' => $id]);
        $m = $q->fetch();
        if (!$m) {
            throw new InvalidArgumentException('Matrícula no encontrada.');
        }
        return $m;
    }

    /** ¿La matrícula tiene algún pago aplicado a sus cuotas (incluso anulado)? */
    private static function tienePagos(PDO $pdo, int $matId): bool
    {
        $q = $pdo->prepare(
            'SELECT 1 FROM pago_detalle pd JOIN cuotas c ON c.id = pd.cuota_id WHERE c.matricula_id = :i LIMIT 1'
        );
        $q->execute([':i' => $matId]);
        return (bool) $q->fetchColumn();
    }

    private static function anio(PDO $pdo, int $id): array
    {
        $q = $pdo->prepare('SELECT id, anio FROM anios_escolares WHERE id = :i');
        $q->execute([':i' => $id]);
        $r = $q->fetch();
        if (!$r) {
            throw new InvalidArgumentException('Año escolar no válido.');
        }
        return $r;
    }

    private static function grado(PDO $pdo, int $id): array
    {
        $q = $pdo->prepare('SELECT id, nombre FROM grados WHERE id = :i');
        $q->execute([':i' => $id]);
        $r = $q->fetch();
        if (!$r) {
            throw new InvalidArgumentException('Grado no válido.');
        }
        return $r;
    }

    private static function evento(PDO $pdo, string $texto, int $idUsuario): void
    {
        $pdo->prepare("INSERT INTO eventos (modulo, evento, user_create) VALUES ('Matrículas', :e, :u)")
            ->execute([':e' => $texto, ':u' => $idUsuario]);
    }
}
