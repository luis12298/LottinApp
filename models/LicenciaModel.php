<?php
require_once __DIR__ . '/../config/conexion.php';

class LicenciaModel
{
    private static $cache = [];

    public static function estado(int $idEmpresa): array
    {
        if (isset(self::$cache[$idEmpresa])) {
            return self::$cache[$idEmpresa];
        }
        $r = ['activa' => true, 'motivo' => null, 'mensaje' => '', 'vence' => null, 'empresa' => ''];
        try {
            $st = Conexion::conectar()->prepare(
                'SELECT l.estado, l.fecha_proximo_cobro, l.mensaje, e.Nombre
                   FROM Empresa e LEFT JOIN licencia l ON l.IdEmpresa = e.IdEmpresa WHERE e.IdEmpresa = :e'
            );
            $st->execute([':e' => $idEmpresa]);
            $f = $st->fetch();
            if (!$f) {
                $r = ['activa' => false, 'motivo' => 'SIN_LICENCIA', 'mensaje' => '', 'vence' => null, 'empresa' => ''];
            } else {
                $r['empresa'] = (string) $f['Nombre'];
                $r['mensaje'] = trim((string) $f['mensaje']);
                $r['vence'] = $f['fecha_proximo_cobro'];
                $hoy = (new DateTime('now', new DateTimeZone('America/Tegucigalpa')))->format('Y-m-d');
                if ($f['estado'] === null) {
                    $r['activa'] = false;
                    $r['motivo'] = 'SIN_LICENCIA';
                } elseif ($f['estado'] !== 'pagada') {
                    $r['activa'] = false;
                    $r['motivo'] = 'INACTIVA';
                } elseif ($f['fecha_proximo_cobro'] !== null && $f['fecha_proximo_cobro'] < $hoy) {
                    $r['activa'] = false;
                    $r['motivo'] = 'VENCIDA';
                }
            }
        } catch (Throwable $e) {
            error_log('[LicenciaModel] ' . $e->getMessage());
            $r = ['activa' => true, 'motivo' => null, 'mensaje' => '', 'vence' => null, 'empresa' => ''];
        }
        return self::$cache[$idEmpresa] = $r;
    }

    public static function activa(int $idEmpresa): bool
    {
        return $idEmpresa <= 0 || self::estado($idEmpresa)['activa'];
    }

    public static function texto(array $e): string
    {
        if ($e['mensaje'] !== '') {
            return $e['mensaje'];
        }
        if ($e['motivo'] === 'VENCIDA') {
            return 'La licencia de uso del sistema venció el ' . date('d/m/Y', strtotime((string) $e['vence'])) . '.';
        }
        if ($e['motivo'] === 'SIN_LICENCIA') {
            return 'Esta empresa no tiene una licencia registrada.';
        }
        return 'La licencia de uso del sistema está inactiva.';
    }
}
