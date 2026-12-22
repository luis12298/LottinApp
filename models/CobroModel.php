<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Cobros del mes (reporte de solo consulta).
 *
 *  - ESPERADO  = cuotas (matrícula y mensualidades, no anuladas) que VENCEN dentro del mes.
 *  - PENDIENTE = saldo que todavía falta por cobrar de esas mismas cuotas.
 *  - COBRADO DE LAS CUOTAS DEL MES = esperado - pendiente (puede haberse pagado en otro mes).
 *  - RECIBIDO EN CAJA = suma de los pagos NO anulados con fecha dentro del mes (lo que realmente entró),
 *    sin importar a qué cuota se aplicó.
 */
class CobroModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    public static function catalogos(): array
    {
        return ['grados' => self::pdo()->query('SELECT id, nombre FROM grados ORDER BY orden')->fetchAll()];
    }

    /** $mes: 'Y-m'. $gradoId: 0 = todos. */
    public static function listar(string $mes, int $gradoId): array
    {
        $pdo   = self::pdo();
        $desde = $mes . '-01';
        $hasta = date('Y-m-d', strtotime($desde . ' +1 month'));
        $fg    = $gradoId > 0 ? ' AND m.grado_id = :grado' : '';
        $pg    = $gradoId > 0 ? [':grado' => $gradoId] : [];

        // Cuotas que vencen en el mes
        $q = $pdo->prepare(
            "SELECT c.id, c.tipo, c.descripcion, c.fecha_vencimiento, c.estado,
                    (c.monto - c.descuento + c.recargo) AS monto, c.saldo,
                    m.id AS matricula_id, a.codigo, a.nombre AS alumno, g.nombre AS grado, m.seccion,
                    (SELECT t.nombre FROM alumno_tutor rel JOIN padres_tutores t ON t.id = rel.tutor_id
                      WHERE rel.alumno_id = a.id ORDER BY rel.responsable_pago DESC, t.nombre LIMIT 1) AS responsable
               FROM cuotas c
               JOIN matriculas m ON m.id = c.matricula_id
               JOIN alumnos a ON a.id = m.alumno_id
               JOIN grados g ON g.id = m.grado_id
              WHERE c.estado <> 'ANULADA' AND c.fecha_vencimiento >= :d AND c.fecha_vencimiento < :h $fg
              ORDER BY g.orden, a.nombre, c.numero"
        );
        $q->execute([':d' => $desde, ':h' => $hasta] + $pg);
        $cuotas = $q->fetchAll();

        // Pagos recibidos en el mes (caja)
        $q = $pdo->prepare(
            "SELECT p.id, p.numero_recibo, p.fecha_pago, p.monto_total, p.metodo, p.referencia,
                    a.codigo, a.nombre AS alumno, g.nombre AS grado, u.nombre AS usuario
               FROM pagos p
               JOIN matriculas m ON m.id = p.matricula_id
               JOIN alumnos a ON a.id = m.alumno_id
               JOIN grados g ON g.id = m.grado_id
               JOIN usuarios u ON u.id = p.usuario_id
              WHERE p.anulado = 0 AND p.fecha_pago >= :d AND p.fecha_pago < :h $fg
              ORDER BY p.fecha_pago, p.id"
        );
        $q->execute([':d' => $desde, ':h' => $hasta] + $pg);
        $pagos = $q->fetchAll();

        return ['cuotas' => $cuotas, 'pagos' => $pagos];
    }
}
