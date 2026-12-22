<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de Recibos (listado/consulta). Reimprimir y anular los hace PagoController (acciones recibo / anular),
 * porque ahí vive la lógica que devuelve el saldo a las cuotas.
 */
class ReciboModel
{
    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /**
     * $desde / $hasta: Y-m-d (inclusive). $texto: recibo, código o nombre. $metodo: '' = todos.
     * $estado: '' = todos, 'VALIDO', 'ANULADO'. Máximo 1000 filas.
     */
    public static function listar(string $desde, string $hasta, string $texto, string $metodo, string $estado): array
    {
        $where  = ['p.fecha_pago >= :d', 'p.fecha_pago < DATE_ADD(:h, INTERVAL 1 DAY)'];
        $params = [':d' => $desde, ':h' => $hasta];

        if ($texto !== '') {
            $where[] = '(p.numero_recibo LIKE :t1 OR a.codigo LIKE :t2 OR a.nombre LIKE :t3)';
            $params[':t1'] = $params[':t2'] = $params[':t3'] = '%' . $texto . '%';
        }
        if ($metodo !== '') {
            $where[] = 'p.metodo = :m';
            $params[':m'] = $metodo;
        }
        if ($estado === 'VALIDO') {
            $where[] = 'p.anulado = 0';
        } elseif ($estado === 'ANULADO') {
            $where[] = 'p.anulado = 1';
        }

        $q = self::pdo()->prepare(
            'SELECT p.id, p.numero_recibo, p.fecha_pago, p.monto_total, p.metodo, p.referencia, p.anulado, p.observacion,
                    a.codigo, a.nombre AS alumno, an.anio, g.nombre AS grado, u.nombre AS usuario
               FROM pagos p
               JOIN matriculas m ON m.id = p.matricula_id
               JOIN alumnos a ON a.id = m.alumno_id
               JOIN anios_escolares an ON an.id = m.anio_id
               JOIN grados g ON g.id = m.grado_id
               JOIN usuarios u ON u.id = p.usuario_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY p.fecha_pago DESC, p.id DESC
              LIMIT 1000'
        );
        $q->execute($params);
        return $q->fetchAll();
    }
}
