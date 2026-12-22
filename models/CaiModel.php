<?php
require_once __DIR__ . '/../config/conexion.php';

class CaiModel
{
    private const DIAS_POR_VENCER = 30;
    private const MAX_DOCUMENTOS  = 99999999;
    private const TIPOS = ['01' => 'Factura'];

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

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'CaiAutorizacion', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[CaiModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function formato(string $est, string $punto, string $tipo, $n): string
    {
        return $est . '-' . $punto . '-' . $tipo . '-' . sprintf('%08d', (int) $n);
    }

    private static function tipoNombre(string $t): string
    {
        return self::TIPOS[$t] ?? ('Documento tipo ' . $t);
    }

    private static function parseNumero(string $t): ?array
    {
        if (!preg_match('/^\s*(\d{3})-?(\d{3})-?(\d{2})-?(\d{8})\s*$/', $t, $m)) {
            return null;
        }
        return ['est' => $m[1], 'punto' => $m[2], 'tipo' => $m[3], 'n' => (int) $m[4]];
    }

    private static function normalizarCai(string $t): string
    {
        $h = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $t));
        if (strlen($h) !== 32) {
            throw self::error('El CAI debe tener 32 caracteres (letras A-F y números), por ejemplo A1B2C3-D4E5F6-A1B2C3-D4E5F6-A1B2C3-D4.');
        }
        return substr($h, 0, 6) . '-' . substr($h, 6, 6) . '-' . substr($h, 12, 6) . '-' . substr($h, 18, 6) . '-' . substr($h, 24, 6) . '-' . substr($h, 30, 2);
    }

    private static function sincronizar(PDO $pdo, int $idEmpresa): void
    {
        $pdo->prepare("UPDATE CaiAutorizacion SET Estado = 'AGOTADO' WHERE IdEmpresa = :e AND Estado = 'VIGENTE' AND CorrelativoActual >= RangoFinal")->execute([':e' => $idEmpresa]);
        $pdo->prepare("UPDATE CaiAutorizacion SET Estado = 'VENCIDO' WHERE IdEmpresa = :e AND Estado = 'VIGENTE' AND FechaVencimiento < :h")->execute([':e' => $idEmpresa, ':h' => date('Y-m-d')]);
    }

    private static function enriquecer(array $c, array $usos, string $hoy): array
    {
        $ini = (int) $c['RangoInicial'];
        $fin = (int) $c['RangoFinal'];
        $act = (int) $c['CorrelativoActual'];
        $total = $fin - $ini + 1;
        $emitidos = $act - ($ini - 1);
        $restantes = $fin - $act;
        $dias = (int) floor((strtotime($c['FechaVencimiento']) - strtotime($hoy)) / 86400);
        $docs = (int) ($usos[(int) $c['IdCai']] ?? 0);
        $vigente = $c['Estado'] === 'VIGENTE';
        $editable = $c['Estado'] !== 'ANULADO' && $emitidos === 0 && $docs === 0;
        return [
            'IdCai' => (int) $c['IdCai'],
            'CodigoCAI' => $c['CodigoCAI'],
            'TipoDocumento' => $c['TipoDocumento'],
            'TipoNombre' => self::tipoNombre($c['TipoDocumento']),
            'Establecimiento' => $c['Establecimiento'],
            'PuntoEmision' => $c['PuntoEmision'],
            'Inicial' => self::formato($c['Establecimiento'], $c['PuntoEmision'], $c['TipoDocumento'], $ini),
            'Final' => self::formato($c['Establecimiento'], $c['PuntoEmision'], $c['TipoDocumento'], $fin),
            'Siguiente' => $restantes > 0 ? self::formato($c['Establecimiento'], $c['PuntoEmision'], $c['TipoDocumento'], $act + 1) : null,
            'Total' => $total,
            'Emitidos' => $emitidos,
            'Restantes' => $restantes,
            'Pct' => $total > 0 ? round($emitidos * 100 / $total, 1) : 0,
            'FechaAutorizacion' => $c['FechaAutorizacion'],
            'FechaVencimiento' => $c['FechaVencimiento'],
            'Dias' => $dias,
            'Estado' => $c['Estado'],
            'PorVencer' => $vigente && $dias <= self::DIAS_POR_VENCER,
            'Pocos' => $vigente && $restantes > 0 && $restantes <= max(10, (int) ceil($total * 0.1)),
            'Editable' => $editable,
        ];
    }

    private static function usos(PDO $pdo, int $idEmpresa): array
    {
        $st = $pdo->prepare('SELECT IdCai, COUNT(*) AS n FROM Recibo WHERE IdEmpresa = :e AND IdCai IS NOT NULL GROUP BY IdCai');
        $st->execute([':e' => $idEmpresa]);
        $r = [];
        foreach ($st->fetchAll() as $f) {
            $r[(int) $f['IdCai']] = (int) $f['n'];
        }
        return $r;
    }

    public static function listar(int $idEmpresa, string $estado): array
    {
        $pdo = self::pdo();
        self::sincronizar($pdo, $idEmpresa);
        $hoy = date('Y-m-d');
        $st = $pdo->prepare('SELECT * FROM CaiAutorizacion WHERE IdEmpresa = :e ORDER BY FechaVencimiento DESC, IdCai DESC');
        $st->execute([':e' => $idEmpresa]);
        $usos = self::usos($pdo, $idEmpresa);
        $todos = array_map(function ($c) use ($usos, $hoy) {
            return self::enriquecer($c, $usos, $hoy);
        }, $st->fetchAll());

        $alertas = [];
        $siguientes = [];
        $vigentes = 0;
        $disponibles = 0;
        $proximo = null;
        foreach ($todos as $c) {
            if ($c['Estado'] !== 'VIGENTE') {
                continue;
            }
            $vigentes++;
            $disponibles += $c['Restantes'];
            if ($proximo === null || $c['FechaVencimiento'] < $proximo) {
                $proximo = $c['FechaVencimiento'];
            }
            $siguientes[] = ['IdCai' => $c['IdCai'], 'TipoNombre' => $c['TipoNombre'], 'Siguiente' => $c['Siguiente'], 'Restantes' => $c['Restantes'], 'FechaVencimiento' => $c['FechaVencimiento'], 'Final' => $c['Final']];
            if ($c['PorVencer']) {
                $alertas[] = ['nivel' => $c['Dias'] <= 7 ? 'rojo' : 'naranja', 'texto' => 'El CAI ' . $c['CodigoCAI'] . ' vence ' . ($c['Dias'] <= 0 ? 'hoy' : 'en ' . $c['Dias'] . ' día(s)') . ' (' . $c['FechaVencimiento'] . '). Solicite el nuevo antes de esa fecha.'];
            }
            if ($c['Pocos']) {
                $alertas[] = ['nivel' => 'naranja', 'texto' => 'Quedan solo ' . $c['Restantes'] . ' documentos en el rango ' . $c['Inicial'] . ' al ' . $c['Final'] . '. Solicite un nuevo rango.'];
            }
        }
        if (!$todos) {
            $alertas[] = ['nivel' => 'azul', 'texto' => 'Aún no hay CAI registrados. Registre el que le autorizó el SAR para poder emitir documentos fiscales.'];
        } elseif ($vigentes === 0) {
            $alertas[] = ['nivel' => 'rojo', 'texto' => 'No hay ningún CAI vigente: no se pueden emitir documentos fiscales hasta registrar uno nuevo.'];
        }

        $data = array_values(array_filter($todos, function ($c) use ($estado) {
            return $estado === '' || $c['Estado'] === $estado;
        }));
        return [
            'data' => $data,
            'resumen' => ['Vigentes' => $vigentes, 'Disponibles' => $disponibles, 'ProximoVencimiento' => $proximo, 'Total' => count($todos)],
            'alertas' => $alertas,
            'siguientes' => $siguientes,
        ];
    }

    public static function obtener(int $idEmpresa, int $id): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT * FROM CaiAutorizacion WHERE IdEmpresa = :e AND IdCai = :i');
        $st->execute([':e' => $idEmpresa, ':i' => $id]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('El CAI no existe.', 404);
        }
        return self::enriquecer($c, self::usos($pdo, $idEmpresa), date('Y-m-d'));
    }

    public static function guardar(int $idEmpresa, int $idUsuario, int $id, array $d): int
    {
        $pdo = self::pdo();
        $codigo = self::normalizarCai((string) ($d['codigo'] ?? ''));
        $ri = self::parseNumero((string) ($d['inicial'] ?? ''));
        $rf = self::parseNumero((string) ($d['final'] ?? ''));
        if (!$ri || !$rf) {
            throw self::error('Escriba el rango inicial y final completos, con el formato 000-001-01-00000001.');
        }
        if ($ri['est'] !== $rf['est'] || $ri['punto'] !== $rf['punto'] || $ri['tipo'] !== $rf['tipo']) {
            throw self::error('El rango inicial y el final deben tener el mismo establecimiento, punto de emisión y tipo de documento.');
        }
        if ($ri['n'] < 1 || $rf['n'] < $ri['n']) {
            throw self::error('El rango final debe ser mayor o igual al inicial.');
        }
        if ($rf['n'] - $ri['n'] + 1 > self::MAX_DOCUMENTOS) {
            throw self::error('El rango es demasiado grande.');
        }
        $fa = (string) ($d['fechaAutorizacion'] ?? '');
        $fv = (string) ($d['fechaVencimiento'] ?? '');
        if (!self::fechaValida($fa) || !self::fechaValida($fv)) {
            throw self::error('Indique la fecha de autorización y la fecha límite de emisión.');
        }
        if ($fa > date('Y-m-d')) {
            throw self::error('La fecha de autorización no puede ser futura.');
        }
        if ($fv <= $fa) {
            throw self::error('La fecha límite de emisión debe ser posterior a la de autorización.');
        }
        if ($fv < date('Y-m-d')) {
            throw self::error('La fecha límite de emisión ya pasó: ese CAI está vencido.');
        }

        $ultimo = $ri['n'] - 1;
        $ult = trim((string) ($d['ultimo'] ?? ''));
        if ($id === 0 && $ult !== '') {
            $pu = self::parseNumero($ult);
            if ($pu) {
                if ($pu['est'] !== $ri['est'] || $pu['punto'] !== $ri['punto'] || $pu['tipo'] !== $ri['tipo']) {
                    throw self::error('El último número emitido no corresponde a este establecimiento, punto o tipo.');
                }
                $u = $pu['n'];
            } elseif (ctype_digit($ult)) {
                $u = (int) $ult;
            } else {
                throw self::error('El último número emitido no es válido.');
            }
            if ($u < $ri['n'] - 1 || $u > $rf['n']) {
                throw self::error('El último número emitido debe estar dentro del rango autorizado.');
            }
            $ultimo = $u;
        }

        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $st = $pdo->prepare('SELECT * FROM CaiAutorizacion WHERE IdEmpresa = :e AND IdCai = :i FOR UPDATE');
                $st->execute([':e' => $idEmpresa, ':i' => $id]);
                $act = $st->fetch();
                if (!$act) {
                    throw self::error('El CAI no existe.', 404);
                }
                $c = self::enriquecer($act, self::usos($pdo, $idEmpresa), date('Y-m-d'));
                if (!$c['Editable']) {
                    throw self::error('Este CAI ya emitió documentos o está anulado: no se puede editar. Anúlelo y registre otro si hay un error.');
                }
            }
            $st = $pdo->prepare(
                "SELECT CodigoCAI, RangoInicial, RangoFinal FROM CaiAutorizacion
                  WHERE IdEmpresa = :e AND IdCai <> :i AND Estado <> 'ANULADO' AND Establecimiento = :es AND PuntoEmision = :p AND TipoDocumento = :t
                    AND RangoInicial <= :fin AND RangoFinal >= :ini LIMIT 1"
            );
            $st->execute([':e' => $idEmpresa, ':i' => $id, ':es' => $ri['est'], ':p' => $ri['punto'], ':t' => $ri['tipo'], ':fin' => $rf['n'], ':ini' => $ri['n']]);
            if ($o = $st->fetch()) {
                throw self::error('El rango se traslapa con el del CAI ' . $o['CodigoCAI'] . ' (' . $o['RangoInicial'] . ' al ' . $o['RangoFinal'] . ').');
            }
            $estado = $ultimo >= $rf['n'] ? 'AGOTADO' : 'VIGENTE';
            $p = [
                ':cod' => $codigo,
                ':tipo' => $ri['tipo'],
                ':est' => $ri['est'],
                ':pun' => $ri['punto'],
                ':ri' => $ri['n'],
                ':rf' => $rf['n'],
                ':ca' => $ultimo,
                ':fa' => $fa,
                ':fv' => $fv,
                ':es' => $estado,
            ];
            try {
                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE CaiAutorizacion SET CodigoCAI = :cod, TipoDocumento = :tipo, Establecimiento = :est, PuntoEmision = :pun, RangoInicial = :ri, RangoFinal = :rf,
                                CorrelativoActual = :ca, FechaAutorizacion = :fa, FechaVencimiento = :fv, Estado = :es WHERE IdEmpresa = :e AND IdCai = :i'
                    )->execute($p + [':e' => $idEmpresa, ':i' => $id]);
                    $accion = 'CAI_EDITAR';
                } else {
                    $pdo->prepare(
                        'INSERT INTO CaiAutorizacion (IdEmpresa, CodigoCAI, TipoDocumento, Establecimiento, PuntoEmision, RangoInicial, RangoFinal, CorrelativoActual, FechaAutorizacion, FechaVencimiento, Estado)
                         VALUES (:e, :cod, :tipo, :est, :pun, :ri, :rf, :ca, :fa, :fv, :es)'
                    )->execute($p + [':e' => $idEmpresa]);
                    $id = (int) $pdo->lastInsertId();
                    $accion = 'CAI_CREAR';
                }
            } catch (PDOException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    throw self::error('Ya existe un CAI registrado con ese código.');
                }
                throw $e;
            }
            self::bitacora($pdo, $idEmpresa, $idUsuario, $accion, $id, $codigo . ' · ' . self::formato($ri['est'], $ri['punto'], $ri['tipo'], $ri['n']) . ' al ' . self::formato($ri['est'], $ri['punto'], $ri['tipo'], $rf['n']) . ' · vence ' . $fv);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $id;
    }

    public static function anular(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::cortar(trim((string) preg_replace('/\s+/u', ' ', $motivo)), 255);
        if (preg_match('/^.{5,}/us', $motivo) !== 1) {
            throw self::error('Escriba el motivo de la anulación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT CodigoCAI, Estado FROM CaiAutorizacion WHERE IdEmpresa = :e AND IdCai = :i FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':i' => $id]);
            $c = $st->fetch();
            if (!$c) {
                throw self::error('El CAI no existe.', 404);
            }
            if ($c['Estado'] === 'ANULADO') {
                throw self::error('El CAI ya está anulado.');
            }
            $pdo->prepare("UPDATE CaiAutorizacion SET Estado = 'ANULADO' WHERE IdEmpresa = :e AND IdCai = :i")->execute([':e' => $idEmpresa, ':i' => $id]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CAI_ANULAR', $id, $c['CodigoCAI'] . ' · ' . $motivo);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function eliminar(int $idEmpresa, int $idUsuario, int $id): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM CaiAutorizacion WHERE IdEmpresa = :e AND IdCai = :i FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':i' => $id]);
            $act = $st->fetch();
            if (!$act) {
                throw self::error('El CAI no existe.', 404);
            }
            $c = self::enriquecer($act, self::usos($pdo, $idEmpresa), date('Y-m-d'));
            if (!$c['Editable']) {
                throw self::error('Este CAI ya emitió documentos o está anulado: no se elimina, se conserva como respaldo.');
            }
            $pdo->prepare('DELETE FROM CaiAutorizacion WHERE IdEmpresa = :e AND IdCai = :i')->execute([':e' => $idEmpresa, ':i' => $id]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CAI_ELIMINAR', $id, $act['CodigoCAI'] . ' · registro sin documentos emitidos');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function siguiente(PDO $pdo, int $idEmpresa, string $tipoDoc, string $fecha, ?string $establecimiento = null, ?string $punto = null): array
    {
        if (!$pdo->inTransaction()) {
            throw new RuntimeException('El número fiscal debe reservarse dentro de la transacción del documento.');
        }
        $w = "IdEmpresa = :e AND TipoDocumento = :t AND Estado = 'VIGENTE' AND FechaAutorizacion <= :f AND FechaVencimiento >= :f2 AND CorrelativoActual < RangoFinal";
        $p = [':e' => $idEmpresa, ':t' => $tipoDoc, ':f' => $fecha, ':f2' => $fecha];
        if ($establecimiento !== null) {
            $w .= ' AND Establecimiento = :es';
            $p[':es'] = $establecimiento;
        }
        if ($punto !== null) {
            $w .= ' AND PuntoEmision = :pu';
            $p[':pu'] = $punto;
        }
        $st = $pdo->prepare("SELECT * FROM CaiAutorizacion WHERE $w ORDER BY FechaVencimiento, IdCai LIMIT 1 FOR UPDATE");
        $st->execute($p);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('No hay un CAI vigente con números disponibles para este tipo de documento. Registre uno en CAI y rangos autorizados.');
        }
        $n = (int) $c['CorrelativoActual'] + 1;
        $estado = $n >= (int) $c['RangoFinal'] ? 'AGOTADO' : 'VIGENTE';
        $pdo->prepare('UPDATE CaiAutorizacion SET CorrelativoActual = :n, Estado = :s WHERE IdEmpresa = :e AND IdCai = :i')->execute([':n' => $n, ':s' => $estado, ':e' => $idEmpresa, ':i' => $c['IdCai']]);
        return [
            'IdCai' => (int) $c['IdCai'],
            'CodigoCAI' => $c['CodigoCAI'],
            'Numero' => self::formato($c['Establecimiento'], $c['PuntoEmision'], $c['TipoDocumento'], $n),
            'RangoInicial' => self::formato($c['Establecimiento'], $c['PuntoEmision'], $c['TipoDocumento'], $c['RangoInicial']),
            'RangoFinal' => self::formato($c['Establecimiento'], $c['PuntoEmision'], $c['TipoDocumento'], $c['RangoFinal']),
            'FechaVencimiento' => $c['FechaVencimiento'],
        ];
    }
}
