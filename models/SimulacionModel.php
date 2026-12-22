<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/ContratoModel.php';

class SimulacionModel
{
    private const PASOS = ['MENSUAL' => 1, 'TRIMESTRAL' => 3, 'SEMESTRAL' => 6, 'ANUAL' => 12];
    private const METODOS = ['FRANCES' => 'Cuota nivelada (saldo insoluto)', 'PLANO' => 'Interés plano'];
    private const MAX_CUOTAS = 360;
    private const SUPERVISORES = ['ADMIN', 'GERENTE'];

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

    private static function largo(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int) preg_match_all('/./us', $s);
    }

    private static function num($v): ?float
    {
        $s = str_replace(',', '', trim((string) $v));
        return $s !== '' && is_numeric($s) ? (float) $s : null;
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare('INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, :u, :a, :t, :r, :d, :ip)')
                ->execute([':e' => $idEmpresa, ':u' => $idUsuario, ':a' => $accion, ':t' => 'Simulacion', ':r' => $idRegistro, ':d' => self::cortar($detalle, 500), ':ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
        } catch (Throwable $e) {
            error_log('[SimulacionModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function inicio(int $idEmpresa): array
    {
        $st = self::pdo()->prepare("SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL AND Estado = 'ACTIVO' ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        $cfg = ContratoModel::configuracion($idEmpresa, 0);
        return [
            'proyectos' => array_map(function ($p) {
                return ['IdProyecto' => (int) $p['IdProyecto'], 'Nombre' => $p['Nombre']];
            }, $st->fetchAll()),
            'frecuencias' => array_keys(self::PASOS),
            'metodos' => self::METODOS,
            'defecto' => ['tasa' => $cfg['tasa'], 'metodo' => $cfg['metodo'], 'frecuencia' => $cfg['frecuencia'], 'primaMinPct' => $cfg['primaMinPct']],
        ];
    }

    private static function validarParametros(int $idEmpresa, array $d): array
    {
        $precio = self::num($d['precio'] ?? '');
        if ($precio === null || $precio <= 0 || $precio > 9999999999999.99) {
            throw self::error('Escriba el precio del inmueble.');
        }
        $precio = round($precio, 2);
        $prima = self::num($d['prima'] ?? '') ?? 0.0;
        if ($prima < 0) {
            throw self::error('La prima no puede ser negativa.');
        }
        $prima = round($prima, 2);
        if ($prima >= $precio) {
            throw self::error('La prima debe ser menor que el precio.');
        }

        $frec = (string) ($d['frecuencia'] ?? 'MENSUAL');
        if (!isset(self::PASOS[$frec])) {
            throw self::error('Seleccione la frecuencia de las cuotas.');
        }
        $paso = self::PASOS[$frec];

        $plazo = self::num($d['plazoNum'] ?? '');
        if ($plazo === null || $plazo <= 0) {
            throw self::error('Escriba el plazo.');
        }
        $unidad = (string) ($d['plazoTipo'] ?? 'meses');
        if (!in_array($unidad, ['meses', 'anios'], true)) {
            throw self::error('Seleccione si el plazo es en meses o años.');
        }
        $meses = $unidad === 'anios' ? $plazo * 12 : $plazo;
        $n = (int) round($meses / $paso);
        $idProyecto = (int) ($d['proyecto'] ?? 0);
        $cfg = ContratoModel::configuracion($idEmpresa, $idProyecto);
        $max = min(self::MAX_CUOTAS, (int) $cfg['cuotasMax']);
        if ($n < 1 || $n > $max) {
            throw self::error('El plazo da ' . $n . ' cuotas; debe estar entre 1 y ' . $max . '.');
        }

        $tasa = self::num($d['tasa'] ?? '') ?? 0.0;
        if ($tasa < 0 || $tasa > 1200) {
            throw self::error('La tasa de interés no es válida.');
        }
        if (($d['tasaTipo'] ?? 'anual') === 'mensual') {
            $tasa = $tasa * 12;
        }
        $tasa = round($tasa, 4);
        if ($tasa > 100) {
            throw self::error('La tasa de interés anual no puede pasar de 100%.');
        }
        $metodo = (string) (($d['metodo'] ?? '') !== '' ? $d['metodo'] : 'FRANCES');
        if (!isset(self::METODOS[$metodo])) {
            throw self::error('Seleccione el método de interés.');
        }

        $fi = (string) ($d['fechaInicio'] ?? '');
        if (!self::fechaValida($fi)) {
            throw self::error('La fecha de inicio no es válida.');
        }

        return [
            'precio' => $precio,
            'prima' => $prima,
            'numCuotas' => $n,
            'frecuencia' => $frec,
            'tasa' => $tasa,
            'metodo' => $metodo,
            'fechaInicio' => $fi,
            'idProyecto' => $idProyecto,
            'cfg' => $cfg,
            'modalidad' => $tasa > 0 ? 'FINANCIADO_CON_INTERES' : 'FINANCIADO_SIN_INTERES',
        ];
    }

    private static function plan(array $v): array
    {
        $c = ContratoModel::calcular([
            'modalidad' => $v['modalidad'],
            'fechaInicio' => $v['fechaInicio'],
            'precio' => $v['precio'],
            'prima' => $v['prima'],
            'numCuotas' => $v['numCuotas'],
            'frecuencia' => $v['frecuencia'],
            'tasa' => $v['tasa'],
            'metodo' => $v['metodo'],
            'fechaPrimera' => $v['fechaInicio'],
            'anclaInicio' => true,
        ]);
        $saldo = $c['financiado'];
        $filas = [];
        foreach ($c['cuotas'] as $q) {
            if ($q['TipoCuota'] === 'ORDINARIA') {
                $saldo = round($saldo - $q['Capital'], 2);
            }
            $filas[] = [
                'No' => (int) $q['NoCuota'],
                'Tipo' => $q['TipoCuota'],
                'Fecha' => $q['Fecha'],
                'Cuota' => (float) $q['Total'],
                'Capital' => (float) $q['Capital'],
                'Interes' => (float) $q['Interes'],
                'Saldo' => max(0.0, $saldo),
            ];
        }
        $minimo = round($v['precio'] * $v['cfg']['primaMinPct'] / 100, 2);
        $avisos = [];
        if ($v['cfg']['primaMinPct'] > 0 && $v['prima'] + 0.005 < $minimo) {
            $avisos[] = 'La prima es menor a la mínima configurada (' . rtrim(rtrim(number_format($v['cfg']['primaMinPct'], 2, '.', ''), '0'), '.') . '% = L ' . number_format($minimo, 2) . '). No se podría crear un contrato así.';
        }
        return [
            'resumen' => [
                'precio' => $v['precio'],
                'prima' => $c['prima'],
                'financiado' => $c['financiado'],
                'numCuotas' => $c['numCuotas'],
                'frecuencia' => $v['frecuencia'],
                'valorCuota' => $c['valorCuota'],
                'interesTotal' => $c['interesTotal'],
                'totalPagar' => $c['totalPagar'],
                'fechaPrimera' => $c['fechaPrimera'],
                'fechaFinal' => $c['fechaFinal'],
                'metodo' => $c['metodo'],
                'tasa' => $v['tasa'],
                'fechaInicio' => $v['fechaInicio'],
            ],
            'cuotas' => $filas,
            'avisos' => $avisos,
        ];
    }

    public static function calcular(int $idEmpresa, array $d): array
    {
        return self::plan(self::validarParametros($idEmpresa, $d));
    }

    private static function fila(PDO $pdo, int $idEmpresa, int $id, bool $bloquear = false): array
    {
        $st = $pdo->prepare('SELECT * FROM Simulacion WHERE IdEmpresa = :e AND IdSimulacion = :id AND deleted_at IS NULL' . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $f = $st->fetch();
        if (!$f) {
            throw self::error('Simulación no encontrada.', 404);
        }
        return $f;
    }

    private static function puede(array $f, int $idUsuario, string $rol): bool
    {
        return (int) $f['IdUsuario'] === $idUsuario || in_array($rol, self::SUPERVISORES, true);
    }

    public static function guardar(int $idEmpresa, int $idUsuario, string $rol, int $id, array $d): int
    {
        $nombre = self::cortar(trim((string) ($d['nombre'] ?? '')), 100);
        if (self::largo($nombre) < 2) {
            throw self::error('Escriba un nombre para la simulación (ej.: Lote B-14, 10 años).');
        }
        $cliente = self::cortar(trim((string) ($d['cliente'] ?? '')), 120);
        $ref = self::cortar(trim((string) ($d['referencia'] ?? '')), 100);
        $nota = self::cortar(trim((string) ($d['nota'] ?? '')), 255);
        $v = self::validarParametros($idEmpresa, $d);
        $plan = self::plan($v);
        $r = $plan['resumen'];

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $idProy = null;
            if ($v['idProyecto'] > 0) {
                $st = $pdo->prepare('SELECT IdProyecto FROM Proyecto WHERE IdEmpresa = :e AND IdProyecto = :p AND deleted_at IS NULL');
                $st->execute([':e' => $idEmpresa, ':p' => $v['idProyecto']]);
                if (!$st->fetch()) {
                    throw self::error('Proyecto no encontrado.', 404);
                }
                $idProy = $v['idProyecto'];
            }
            $p = [
                ':n' => $nombre,
                ':c' => $cliente !== '' ? $cliente : null,
                ':rf' => $ref !== '' ? $ref : null,
                ':pr' => $idProy,
                ':nt' => $nota !== '' ? $nota : null,
                ':mo' => $v['modalidad'],
                ':pc' => $v['precio'],
                ':pm' => $v['prima'],
                ':nc' => $v['numCuotas'],
                ':fr' => $v['frecuencia'],
                ':ta' => $v['tasa'],
                ':me' => $v['metodo'],
                ':fi' => $v['fechaInicio'],
                ':vc' => $r['valorCuota'],
                ':it' => $r['interesTotal'],
                ':tp' => $r['totalPagar'],
            ];
            if ($id > 0) {
                $f = self::fila($pdo, $idEmpresa, $id, true);
                if (!self::puede($f, $idUsuario, $rol)) {
                    throw self::error('Solo quien creó la simulación, un gerente o un administrador puede modificarla.', 403);
                }
                $pdo->prepare(
                    'UPDATE Simulacion SET Nombre = :n, Cliente = :c, Referencia = :rf, IdProyecto = :pr, Nota = :nt, Modalidad = :mo, Precio = :pc, Prima = :pm, NumCuotas = :nc,
                            Frecuencia = :fr, Tasa = :ta, Metodo = :me, FechaInicio = :fi, ValorCuota = :vc, InteresTotal = :it, TotalPagar = :tp, updated_at = :ua
                      WHERE IdEmpresa = :e AND IdSimulacion = :id'
                )->execute($p + [':ua' => date('Y-m-d H:i:s'), ':e' => $idEmpresa, ':id' => $id]);
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'SIMULACION_EDITAR', $id, $nombre . ': cuota ' . $r['valorCuota']);
            } else {
                $pdo->prepare(
                    'INSERT INTO Simulacion (IdEmpresa, IdUsuario, Nombre, Cliente, Referencia, IdProyecto, Nota, Modalidad, Precio, Prima, NumCuotas, Frecuencia, Tasa, Metodo, FechaInicio, ValorCuota, InteresTotal, TotalPagar)
                     VALUES (:e, :u, :n, :c, :rf, :pr, :nt, :mo, :pc, :pm, :nc, :fr, :ta, :me, :fi, :vc, :it, :tp)'
                )->execute($p + [':e' => $idEmpresa, ':u' => $idUsuario]);
                $id = (int) $pdo->lastInsertId();
                self::bitacora($pdo, $idEmpresa, $idUsuario, 'SIMULACION_CREAR', $id, $nombre . ': cuota ' . $r['valorCuota']);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $id;
    }

    public static function eliminar(int $idEmpresa, int $idUsuario, string $rol, int $id): void
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $f = self::fila($pdo, $idEmpresa, $id, true);
            if (!self::puede($f, $idUsuario, $rol)) {
                throw self::error('Solo quien creó la simulación, un gerente o un administrador puede eliminarla.', 403);
            }
            $pdo->prepare('UPDATE Simulacion SET deleted_at = :d WHERE IdEmpresa = :e AND IdSimulacion = :id')->execute([':d' => date('Y-m-d H:i:s'), ':e' => $idEmpresa, ':id' => $id]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'SIMULACION_ELIMINAR', $id, $f['Nombre']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function listar(int $idEmpresa, int $idUsuario, string $rol, array $f): array
    {
        $w = 's.IdEmpresa = :e AND s.deleted_at IS NULL';
        $p = [':e' => $idEmpresa];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $w .= ' AND (s.Nombre LIKE :q OR s.Cliente LIKE :q OR s.Referencia LIKE :q)';
            $p[':q'] = '%' . addcslashes(self::cortar($q, 60), '%_\\') . '%';
        }
        if ((int) ($f['proyecto'] ?? 0) > 0) {
            $w .= ' AND s.IdProyecto = :p';
            $p[':p'] = (int) $f['proyecto'];
        }
        if (($f['mias'] ?? '') === '1') {
            $w .= ' AND s.IdUsuario = :u';
            $p[':u'] = $idUsuario;
        }
        $st = self::pdo()->prepare(
            "SELECT s.*, p.Nombre AS Proyecto, u.Nombre AS Creador
               FROM Simulacion s
               LEFT JOIN Proyecto p ON p.IdEmpresa = s.IdEmpresa AND p.IdProyecto = s.IdProyecto
               LEFT JOIN Usuario u ON u.IdEmpresa = s.IdEmpresa AND u.IdUsuario = s.IdUsuario
              WHERE $w ORDER BY COALESCE(s.updated_at, s.created_at) DESC, s.IdSimulacion DESC LIMIT 200"
        );
        $st->execute($p);
        return array_map(function ($r) use ($idUsuario, $rol) {
            return [
                'IdSimulacion' => (int) $r['IdSimulacion'],
                'Nombre' => $r['Nombre'],
                'Cliente' => (string) $r['Cliente'],
                'Referencia' => (string) $r['Referencia'],
                'Proyecto' => (string) $r['Proyecto'],
                'Creador' => (string) $r['Creador'],
                'Precio' => (float) $r['Precio'],
                'Prima' => (float) $r['Prima'],
                'NumCuotas' => (int) $r['NumCuotas'],
                'Frecuencia' => $r['Frecuencia'],
                'Tasa' => (float) $r['Tasa'],
                'ValorCuota' => (float) $r['ValorCuota'],
                'TotalPagar' => (float) $r['TotalPagar'],
                'Fecha' => substr((string) ($r['updated_at'] ?: $r['created_at']), 0, 10),
                'puedeEditar' => self::puede($r, $idUsuario, $rol),
            ];
        }, $st->fetchAll());
    }

    private static function formulario(array $f): array
    {
        $meses = (int) $f['NumCuotas'] * self::PASOS[$f['Frecuencia']];
        return [
            'IdSimulacion' => (int) $f['IdSimulacion'],
            'nombre' => $f['Nombre'],
            'cliente' => (string) $f['Cliente'],
            'referencia' => (string) $f['Referencia'],
            'proyecto' => $f['IdProyecto'] === null ? 0 : (int) $f['IdProyecto'],
            'nota' => (string) $f['Nota'],
            'precio' => (float) $f['Precio'],
            'prima' => (float) $f['Prima'],
            'tasa' => (float) $f['Tasa'],
            'tasaTipo' => 'anual',
            'metodo' => $f['Metodo'],
            'frecuencia' => $f['Frecuencia'],
            'fechaInicio' => $f['FechaInicio'],
            'plazoNum' => $meses % 12 === 0 ? $meses / 12 : $meses,
            'plazoTipo' => $meses % 12 === 0 ? 'anios' : 'meses',
        ];
    }

    public static function ver(int $idEmpresa, int $idUsuario, string $rol, int $id): array
    {
        $f = self::fila(self::pdo(), $idEmpresa, $id);
        $form = self::formulario($f);
        return [
            'form' => $form,
            'plan' => self::plan(self::validarParametros($idEmpresa, $form)),
            'puedeEditar' => self::puede($f, $idUsuario, $rol),
            'creador' => (int) $f['IdUsuario'],
        ];
    }

    public static function documento(int $id, int $idEmpresa): array
    {
        $pdo = self::pdo();
        $f = self::fila($pdo, $idEmpresa, $id);
        $st = $pdo->prepare('SELECT Nombre, RazonSocial, RTN, Direccion, Telefonos, Correo, Logo FROM Empresa WHERE IdEmpresa = :e');
        $st->execute([':e' => $idEmpresa]);
        $emp = $st->fetch() ?: [];
        $st = $pdo->prepare('SELECT Nombre FROM Usuario WHERE IdEmpresa = :e AND IdUsuario = :u');
        $st->execute([':e' => $idEmpresa, ':u' => $f['IdUsuario']]);
        $proy = '';
        if ($f['IdProyecto'] !== null) {
            $st2 = $pdo->prepare('SELECT Nombre FROM Proyecto WHERE IdEmpresa = :e AND IdProyecto = :p');
            $st2->execute([':e' => $idEmpresa, ':p' => $f['IdProyecto']]);
            $proy = (string) $st2->fetchColumn();
        }
        return [
            'sim' => $f,
            'plan' => self::plan(self::validarParametros($idEmpresa, self::formulario($f))),
            'empresa' => $emp,
            'creador' => (string) $st->fetchColumn(),
            'proyecto' => $proy,
        ];
    }
}
