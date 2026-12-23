<?php
require_once __DIR__ . '/../config/conexion.php';

class ContratoModel
{
    private const MODALIDADES = ['CONTADO', 'FINANCIADO_CON_INTERES', 'FINANCIADO_SIN_INTERES'];
    private const METODOS     = ['PLANO', 'FRANCES'];
    private const FRECUENCIAS = ['MENSUAL' => 1, 'TRIMESTRAL' => 3, 'SEMESTRAL' => 6, 'ANUAL' => 12];
    private const ESTADOS     = ['ACTIVO', 'PAGADO', 'CANCELADO', 'REFINANCIADO', 'RESCINDIDO', 'BORRADOR'];
    private const MAX_CUOTAS  = 360;
    private const LIMITE      = 300;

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

    private static function num($v): ?float
    {
        $t = str_replace(',', '', trim((string) $v));
        return ($t !== '' && is_numeric($t)) ? (float) $t : null;
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare(
                "INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip)
                 VALUES (:e, :u, :a, 'Contrato', :r, :d, :ip)"
            )->execute([
                ':e' => $idEmpresa,
                ':u' => $idUsuario,
                ':a' => $accion,
                ':r' => $idRegistro,
                ':d' => self::cortar($detalle, 500),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('[ContratoModel] bitácora: ' . $e->getMessage());
        }
    }

    public static function frecuencias(): array
    {
        return array_keys(self::FRECUENCIAS);
    }

    private static function sumarMeses(DateTime $base, int $meses): string
    {
        $dia = (int) $base->format('j');
        $d = new DateTime($base->format('Y-m-01'));
        $d->modify(($meses >= 0 ? '+' : '') . $meses . ' months');
        $ult = (int) $d->format('t');
        $d->setDate((int) $d->format('Y'), (int) $d->format('n'), min($dia, $ult));
        return $d->format('Y-m-d');
    }

    public static function configuracion(int $idEmpresa, int $idProyecto): array
    {
        $st = self::pdo()->prepare(
            'SELECT TasaInteresAnualDefecto, MetodoInteresDefecto, FrecuenciaDefecto, CuotasMaximas, PrimaMinimaPct, DiasVencimientoCuota
               FROM ConfiguracionFinanciera WHERE IdEmpresa = :e AND (IdProyecto = :p OR IdProyecto IS NULL)
              ORDER BY IdProyecto IS NULL LIMIT 1'
        );
        $st->execute([':e' => $idEmpresa, ':p' => $idProyecto]);
        $c = $st->fetch();
        $metodo = $c ? $c['MetodoInteresDefecto'] : 'SIN_INTERES';
        if ($metodo === 'SALDO_INSOLUTO') {
            $metodo = 'FRANCES';
        }
        if ($metodo === 'SIN_INTERES') {
            $metodo = 'PLANO';
        }
        $frec = $c ? $c['FrecuenciaDefecto'] : 'MENSUAL';
        return [
            'tasa'        => $c ? (float) $c['TasaInteresAnualDefecto'] : 0.0,
            'metodo'      => $metodo,
            'frecuencia'  => isset(self::FRECUENCIAS[$frec]) ? $frec : 'MENSUAL',
            'cuotasMax'   => $c && $c['CuotasMaximas'] ? (int) $c['CuotasMaximas'] : self::MAX_CUOTAS,
            'primaMinPct' => $c ? (float) $c['PrimaMinimaPct'] : 0.0,
        ];
    }

    public static function calcular(array $p): array
    {
        $precio = round($p['precio'], 2);
        $fi = DateTime::createFromFormat('Y-m-d', $p['fechaInicio']);
        $cuotas = [];

        if ($p['modalidad'] === 'CONTADO') {
            $cuotas[] = ['NoCuota' => 1, 'TipoCuota' => 'ORDINARIA', 'Fecha' => $p['fechaInicio'], 'Capital' => $precio, 'Interes' => 0.0, 'Total' => $precio];
            return [
                'cuotas' => $cuotas,
                'prima' => 0.0,
                'financiado' => 0.0,
                'valorCuota' => $precio,
                'numCuotas' => 1,
                'interesTotal' => 0.0,
                'totalPagar' => $precio,
                'fechaPrimera' => $p['fechaInicio'],
                'fechaFinal' => $p['fechaInicio'],
            ];
        }

        $prima = round($p['prima'], 2);
        $fin = round($precio - $prima, 2);
        $n = (int) $p['numCuotas'];
        $paso = self::FRECUENCIAS[$p['frecuencia']];
        $k = 12 / $paso;
        $tasa = $p['modalidad'] === 'FINANCIADO_CON_INTERES' ? $p['tasa'] / 100 : 0.0;
        $metodo = $tasa > 0 ? $p['metodo'] : 'SIN_INTERES';
        $primera = new DateTime(!empty($p['anclaInicio']) ? $p['fechaInicio'] : $p['fechaPrimera']);
        $desde = !empty($p['anclaInicio']) ? 1 : 0;

        if ($prima > 0) {
            $cuotas[] = ['NoCuota' => 0, 'TipoCuota' => 'PRIMA', 'Fecha' => $p['fechaInicio'], 'Capital' => $prima, 'Interes' => 0.0, 'Total' => $prima];
        }

        $saldo = $fin;
        $capFijo = round($fin / $n, 2);
        $r = $tasa / $k;
        $cuotaFr = 0.0;
        $intPlano = 0.0;
        if ($metodo === 'FRANCES') {
            $cuotaFr = round($fin * $r / (1 - pow(1 + $r, -$n)), 2);
        } elseif ($metodo === 'PLANO') {
            $intPlano = round($fin * $tasa * ($n * $paso / 12), 2);
        }
        $intAcum = 0.0;
        for ($i = 1; $i <= $n; $i++) {
            $ultima = $i === $n;
            if ($metodo === 'FRANCES') {
                $int = round($saldo * $r, 2);
                $cap = $ultima ? $saldo : round($cuotaFr - $int, 2);
            } elseif ($metodo === 'PLANO') {
                $int = $ultima ? round($intPlano - $intAcum, 2) : round($intPlano / $n, 2);
                $cap = $ultima ? $saldo : $capFijo;
            } else {
                $int = 0.0;
                $cap = $ultima ? $saldo : $capFijo;
            }
            $saldo = round($saldo - $cap, 2);
            $intAcum = round($intAcum + $int, 2);
            $cuotas[] = [
                'NoCuota' => $i,
                'TipoCuota' => 'ORDINARIA',
                'Fecha' => self::sumarMeses($primera, ($i - 1 + $desde) * $paso),
                'Capital' => $cap,
                'Interes' => $int,
                'Total' => round($cap + $int, 2),
            ];
        }
        $ord = array_values(array_filter($cuotas, function ($c) {
            return $c['TipoCuota'] === 'ORDINARIA';
        }));
        $interesTotal = 0.0;
        foreach ($ord as $c) {
            $interesTotal += $c['Interes'];
        }
        $interesTotal = round($interesTotal, 2);
        return [
            'cuotas' => $cuotas,
            'prima' => $prima,
            'financiado' => $fin,
            'valorCuota' => $ord[0]['Total'],
            'numCuotas' => $n,
            'interesTotal' => $interesTotal,
            'totalPagar' => round($precio + $interesTotal, 2),
            'fechaPrimera' => $ord[0]['Fecha'],
            'fechaFinal' => $ord[count($ord) - 1]['Fecha'],
            'metodo' => $metodo,
        ];
    }

    private static function validarParametros(PDO $pdo, int $idEmpresa, array $d, bool $bloquear): array
    {
        $mod = strtoupper((string) ($d['modalidad'] ?? ''));
        if (!in_array($mod, self::MODALIDADES, true)) {
            throw self::error('Elija la modalidad: contado o financiado.');
        }
        $fi = (string) ($d['fechaInicio'] ?? '');
        if (!self::fechaValida($fi)) {
            throw self::error('La fecha del contrato no es válida.');
        }
        $precio = self::num($d['precio'] ?? '');
        if ($precio === null || $precio <= 0 || $precio > 9999999999999.99) {
            throw self::error('El precio debe ser mayor que cero.');
        }

        $idInm = (int) ($d['inmueble'] ?? 0);
        $st = $pdo->prepare(
            "SELECT i.IdInmueble, i.Codigo, i.Bloque, i.TipoInmueble, i.EstadoComercial, i.SituacionAdmin, i.deleted_at, et.IdProyecto, et.Estado AS EtapaEstado
               FROM Inmueble i JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
              WHERE i.IdEmpresa = :e AND i.IdInmueble = :i" . ($bloquear ? ' FOR UPDATE' : '')
        );
        $st->execute([':e' => $idEmpresa, ':i' => $idInm]);
        $inm = $st->fetch();
        if (!$inm || $inm['deleted_at'] !== null) {
            throw self::error('Seleccione el lote o la vivienda.');
        }
        if (!in_array($inm['EstadoComercial'], ['DISPONIBLE', 'RESERVADO'], true) || !in_array($inm['SituacionAdmin'], ['DISPONIBLE', 'APARTADO'], true)) {
            throw self::error('El inmueble ' . $inm['Codigo'] . ' no está disponible para la venta.');
        }
        $st = $pdo->prepare("SELECT 1 FROM Contrato WHERE IdEmpresa = :e AND IdInmueble = :i AND Estado IN ('BORRADOR','ACTIVO','PAGADO') AND deleted_at IS NULL");
        $st->execute([':e' => $idEmpresa, ':i' => $idInm]);
        if ($st->fetch()) {
            throw self::error('El inmueble ya tiene un contrato vigente.');
        }
        try {
            $st = $pdo->prepare("SELECT IdCliente FROM Apartado WHERE IdEmpresa = :e AND IdInmueble = :i AND Estado = 'VIGENTE'");
            $st->execute([':e' => $idEmpresa, ':i' => $idInm]);
            $ap = $st->fetchColumn();
            if ($ap !== false && (int) $ap !== (int) ($d['cliente'] ?? 0)) {
                throw self::error('El inmueble ' . $inm['Codigo'] . ' está apartado por otro cliente.');
            }
        } catch (PDOException $e) {
        }

        $st = $pdo->prepare('SELECT Estado, deleted_at FROM Cliente WHERE IdEmpresa = :e AND IdCliente = :c' . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $idEmpresa, ':c' => (int) ($d['cliente'] ?? 0)]);
        $cli = $st->fetch();
        if (!$cli || $cli['deleted_at'] !== null) {
            throw self::error('Seleccione el cliente.');
        }
        if ($cli['Estado'] !== 'ACTIVO') {
            throw self::error('El cliente está ' . strtolower($cli['Estado']) . ' y no puede firmar contratos.');
        }

        $cfg = self::configuracion($idEmpresa, (int) $inm['IdProyecto']);
        $r = [
            'modalidad' => $mod,
            'fechaInicio' => $fi,
            'precio' => $precio,
            'inmueble' => $inm,
            'cfg' => $cfg,
            'prima' => 0.0,
            'numCuotas' => 0,
            'frecuencia' => 'MENSUAL',
            'tasa' => 0.0,
            'metodo' => 'PLANO',
            'fechaPrimera' => $fi,
            'anclaInicio' => false
        ];

        if ($mod === 'CONTADO') {
            return $r;
        }

        $conPrima = !empty($d['conPrima']);
        $prima = 0.0;
        if ($conPrima) {
            $prima = self::num($d['prima'] ?? '');
            if ($prima === null || $prima <= 0) {
                throw self::error('Indique el monto de la prima o desmarque la opción.');
            }
        }
        $prima = round($prima, 2);
        if ($prima >= $precio) {
            throw self::error('La prima debe ser menor que el precio; para pagar todo use contado.');
        }
        $minimo = round($precio * $cfg['primaMinPct'] / 100, 2);
        if ($prima + 0.005 < $minimo) {
            throw self::error('La prima mínima configurada es ' . rtrim(rtrim(number_format($cfg['primaMinPct'], 2, '.', ''), '0'), '.') . '% del precio (L ' . number_format($minimo, 2) . ').');
        }

        $frec = strtoupper(trim((string) ($d['frecuencia'] ?? ''))) ?: 'MENSUAL';
        if (!isset(self::FRECUENCIAS[$frec])) {
            throw self::error('La frecuencia de pago no es válida.');
        }
        $n = (int) ($d['numCuotas'] ?? 0);
        if ($n < 1 || $n > min(self::MAX_CUOTAS, $cfg['cuotasMax'])) {
            throw self::error('El número de cuotas debe estar entre 1 y ' . min(self::MAX_CUOTAS, $cfg['cuotasMax']) . '.');
        }

        $tasa = 0.0;
        $metodo = 'PLANO';
        if ($mod === 'FINANCIADO_CON_INTERES') {
            $tasa = self::num($d['tasa'] ?? '');
            if ($tasa === null || $tasa <= 0 || $tasa > 100) {
                throw self::error('La tasa de interés anual debe estar entre 0.01 y 100.');
            }
            $metodo = strtoupper((string) ($d['metodo'] ?? 'PLANO'));
            if (!in_array($metodo, self::METODOS, true)) {
                throw self::error('El método de cálculo del interés no es válido.');
            }
        }

        $fp = (string) ($d['fechaPrimera'] ?? '');
        $porDefecto = $fp === '';
        if ($porDefecto) {
            $fp = self::sumarMeses(new DateTime($fi), self::FRECUENCIAS[$frec]);
        }
        if (!self::fechaValida($fp)) {
            throw self::error('La fecha de la primera cuota no es válida.');
        }
        if ($fp < $fi) {
            throw self::error('La primera cuota no puede ser anterior a la fecha del contrato.');
        }

        return array_merge($r, ['prima' => $prima, 'numCuotas' => $n, 'frecuencia' => $frec, 'tasa' => $tasa, 'metodo' => $metodo, 'fechaPrimera' => $fp, 'anclaInicio' => $porDefecto]);
    }

    public static function simular(int $idEmpresa, array $d): array
    {
        $v = self::validarParametros(self::pdo(), $idEmpresa, $d, false);
        $c = self::calcular($v);
        $c['cuotas'] = array_map(function ($q) {
            return ['NoCuota' => $q['NoCuota'], 'TipoCuota' => $q['TipoCuota'], 'Fecha' => $q['Fecha'], 'Capital' => $q['Capital'], 'Interes' => $q['Interes'], 'Total' => $q['Total']];
        }, $c['cuotas']);
        return $c;
    }

    private static function numeroContrato(PDO $pdo, int $idEmpresa): string
    {
        $pdo->prepare("INSERT IGNORE INTO SecuenciaDocumento (IdEmpresa, Tipo, Serie, Actual) VALUES (:e, 'CONTRATO', 'A', 0)")->execute([':e' => $idEmpresa]);
        $st = $pdo->prepare("SELECT Actual FROM SecuenciaDocumento WHERE IdEmpresa = :e AND Tipo = 'CONTRATO' AND Serie = 'A' FOR UPDATE");
        $st->execute([':e' => $idEmpresa]);
        $n = (int) $st->fetchColumn() + 1;
        $st = $pdo->prepare("SELECT 1 FROM Contrato WHERE IdEmpresa = :e AND NoContrato = :n");
        do {
            $no = sprintf('C-%06d', $n);
            $st->execute([':e' => $idEmpresa, ':n' => $no]);
            $existe = (bool) $st->fetch();
            if ($existe) {
                $n++;
            }
        } while ($existe);
        $pdo->prepare("UPDATE SecuenciaDocumento SET Actual = :a WHERE IdEmpresa = :e AND Tipo = 'CONTRATO' AND Serie = 'A'")->execute([':a' => $n, ':e' => $idEmpresa]);
        return $no;
    }

    public static function crear(int $idEmpresa, int $idUsuario, array $d): array
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $v = self::validarParametros($pdo, $idEmpresa, $d, true);
            $c = self::calcular($v);
            $no = self::numeroContrato($pdo, $idEmpresa);
            $contado = $v['modalidad'] === 'CONTADO';
            $metodoBd = $contado || $v['modalidad'] === 'FINANCIADO_SIN_INTERES' ? 'SIN_INTERES' : $v['metodo'];
            $cond = self::cortar(trim((string) ($d['condiciones'] ?? '')), 2000);

            $pdo->prepare(
                "INSERT INTO Contrato (IdEmpresa, NoContrato, IdInmueble, IdCliente, Modalidad, PrecioTotal, Prima, MontoFinanciado, TasaInteresAnual,
                        MetodoInteres, NumCuotas, FrecuenciaPago, ValorCuota, FechaInicio, FechaPrimeraCuota, FechaFinal, Condiciones, Estado, IdUsuario)
                 VALUES (:e, :no, :i, :c, :m, :pt, :pr, :mf, :ta, :mi, :nc, :fr, :vc, :fi, :fp, :ff, :co, 'ACTIVO', :u)"
            )->execute([
                ':e' => $idEmpresa,
                ':no' => $no,
                ':i' => (int) $d['inmueble'],
                ':c' => (int) $d['cliente'],
                ':m' => $v['modalidad'],
                ':pt' => $v['precio'],
                ':pr' => $c['prima'],
                ':mf' => $c['financiado'],
                ':ta' => $contado ? 0 : $v['tasa'],
                ':mi' => $metodoBd,
                ':nc' => $c['numCuotas'],
                ':fr' => $contado ? 'MENSUAL' : $v['frecuencia'],
                ':vc' => $c['valorCuota'],
                ':fi' => $v['fechaInicio'],
                ':fp' => $c['fechaPrimera'],
                ':ff' => $c['fechaFinal'],
                ':co' => $cond !== '' ? $cond : null,
                ':u' => $idUsuario,
            ]);
            $id = (int) $pdo->lastInsertId();

            $ins = $pdo->prepare(
                'INSERT INTO Cuota (IdEmpresa, IdContrato, NoCuota, TipoCuota, FechaVencimiento, CapitalProgramado, InteresProgramado)
                 VALUES (:e, :c, :n, :t, :f, :ca, :in)'
            );
            foreach ($c['cuotas'] as $q) {
                $ins->execute([':e' => $idEmpresa, ':c' => $id, ':n' => $q['NoCuota'], ':t' => $q['TipoCuota'], ':f' => $q['Fecha'], ':ca' => $q['Capital'], ':in' => $q['Interes']]);
            }

            $mov = $pdo->prepare(
                "INSERT INTO ContratoMovimiento (IdEmpresa, IdContrato, IdCliente, Fecha, TipoMov, Concepto, Cargo, Abono, IdUsuario)
                 VALUES (:e, :c, :cl, :f, :t, :co, :ca, 0, :u)"
            );
            $mov->execute([':e' => $idEmpresa, ':c' => $id, ':cl' => (int) $d['cliente'], ':f' => $v['fechaInicio'] . ' 00:00:00', ':t' => 'CONTRATO', ':co' => 'Registro del contrato ' . $no, ':ca' => $v['precio'], ':u' => $idUsuario]);
            if ($c['interesTotal'] > 0) {
                $mov->execute([':e' => $idEmpresa, ':c' => $id, ':cl' => (int) $d['cliente'], ':f' => $v['fechaInicio'] . ' 00:00:00', ':t' => 'INTERES', ':co' => 'Intereses programados del contrato ' . $no, ':ca' => $c['interesTotal'], ':u' => $idUsuario]);
            }

            $pdo->prepare("UPDATE Inmueble SET EstadoComercial = :s, SituacionAdmin = 'VENDIDO' WHERE IdEmpresa = :e AND IdInmueble = :i")
                ->execute([':s' => $contado ? 'VENDIDO' : 'FINANCIADO', ':e' => $idEmpresa, ':i' => (int) $d['inmueble']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException && strpos($e->getMessage(), 'uq_inmueble_un_contrato') !== false) {
                throw self::error('El inmueble ya tiene un contrato vigente.');
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONTRATO_CREAR', $id, $no . ' · ' . $v['modalidad'] . ' · L ' . number_format($v['precio'], 2, '.', '') . ' · inmueble ' . $v['inmueble']['Codigo']);
        return ['id' => $id, 'numero' => $no];
    }

    public static function buscarInmuebles(int $idEmpresa, string $q, int $idProyecto): array
    {
        $w = "i.IdEmpresa = :e AND i.deleted_at IS NULL AND et.deleted_at IS NULL AND et.Estado = 'ACTIVA' AND pr.deleted_at IS NULL
              AND i.EstadoComercial IN ('DISPONIBLE','RESERVADO') AND i.SituacionAdmin IN ('DISPONIBLE','APARTADO')
              AND NOT EXISTS (SELECT 1 FROM Contrato c WHERE c.IdEmpresa = i.IdEmpresa AND c.IdInmueble = i.IdInmueble AND c.Estado IN ('BORRADOR','ACTIVO','PAGADO') AND c.deleted_at IS NULL)";
        $p = [':e' => $idEmpresa];
        if ($idProyecto > 0) {
            $w .= ' AND et.IdProyecto = :p';
            $p[':p'] = $idProyecto;
        }
        if ($q !== '') {
            $n = preg_replace('/[\s#\-_.\/]+/u', '', $q);
            $esc = addcslashes($n, '%_\\');
            $w .= " AND (i.Codigo = :qe OR i.Codigo LIKE :qs OR i.Bloque LIKE :qs
                    OR REPLACE(REPLACE(CONCAT(i.Bloque, i.Codigo), '-', ''), ' ', '') LIKE :qs
                    OR REPLACE(REPLACE(CONCAT(i.Codigo, i.Bloque), '-', ''), ' ', '') LIKE :qs
                    OR (:qlen >= 3 AND et.Nombre LIKE :qc))";
            $p[':qlen'] = (int) preg_match('/^.{3,}/us', $n) * (preg_match('/[^\d]/u', $n) ? 3 : 0);
            $p[':qe'] = $n;
            $p[':qs'] = $esc . '%';
            $p[':qc'] = '%' . addcslashes(trim(ltrim($q, '#')), '%_\\') . '%';
            $orden = 'CASE WHEN i.Codigo = :qo THEN 0 WHEN i.Codigo LIKE :qos THEN 1 ELSE 2 END, ';
            $p[':qo'] = $n;
            $p[':qos'] = $esc . '%';
        }
        $orden = isset($orden) ? $orden : '';
        $st = self::pdo()->prepare(
            "SELECT i.IdInmueble, i.Codigo, i.Bloque, i.TipoInmueble, i.PrecioVenta, i.AreaV2, i.AreaM2, pr.IdProyecto, pr.Nombre AS Proyecto, et.Nombre AS Etapa
               FROM Inmueble i
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
              WHERE $w ORDER BY {$orden}pr.Nombre, et.Nombre, i.Bloque, CAST(i.Codigo AS UNSIGNED), i.Codigo LIMIT 30"
        );
        $st->execute($p);
        return array_map(function ($r) {
            $r['IdInmueble'] = (int) $r['IdInmueble'];
            $r['IdProyecto'] = (int) $r['IdProyecto'];
            $r['PrecioVenta'] = (float) $r['PrecioVenta'];
            return $r;
        }, $st->fetchAll());
    }

    public static function buscarClientes(int $idEmpresa, string $q): array
    {
        $w = "IdEmpresa = :e AND deleted_at IS NULL AND Estado = 'ACTIVO'";
        $p = [':e' => $idEmpresa];
        if ($q !== '') {
            $w .= ' AND (CONCAT(Nombres, " ", Apellidos) LIKE :q OR REPLACE(Identificacion, "-", "") LIKE :qi)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
            $p[':qi'] = '%' . addcslashes(str_replace('-', '', $q), '%_\\') . '%';
        }
        $st = self::pdo()->prepare("SELECT IdCliente, Identificacion, TRIM(CONCAT(Nombres, ' ', Apellidos)) AS Nombre, Telefono FROM Cliente WHERE $w ORDER BY Nombres, Apellidos LIMIT 20");
        $st->execute($p);
        return array_map(function ($r) {
            $r['IdCliente'] = (int) $r['IdCliente'];
            return $r;
        }, $st->fetchAll());
    }

    public static function inicio(int $idEmpresa): array
    {
        $st = self::pdo()->prepare("SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        return ['proyectos' => array_map(function ($p) {
            $p['IdProyecto'] = (int) $p['IdProyecto'];
            return $p;
        }, $st->fetchAll()), 'frecuencias' => self::frecuencias()];
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $w = 'c.IdEmpresa = :e AND c.deleted_at IS NULL';
        $p = [':e' => $idEmpresa];
        if (in_array($f['estado'] ?? '', self::ESTADOS, true)) {
            $w .= ' AND c.Estado = :s';
            $p[':s'] = $f['estado'];
        }
        if (in_array($f['modalidad'] ?? '', self::MODALIDADES, true)) {
            $w .= ' AND c.Modalidad = :m';
            $p[':m'] = $f['modalidad'];
        }
        if (($f['proyecto'] ?? 0) > 0) {
            $w .= ' AND et.IdProyecto = :pr';
            $p[':pr'] = (int) $f['proyecto'];
        }
        if (($f['cliente'] ?? 0) > 0) {
            $w .= ' AND c.IdCliente = :cl';
            $p[':cl'] = (int) $f['cliente'];
        }
        if (($f['q'] ?? '') !== '') {
            $w .= ' AND (c.NoContrato LIKE :q OR CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR i.Codigo LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :q2)';
            $p[':q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
            $p[':q2'] = '%' . addcslashes(str_replace('-', '', $f['q']), '%_\\') . '%';
        }
        $st = self::pdo()->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.Modalidad, c.PrecioTotal, c.Prima, c.NumCuotas, c.FrecuenciaPago, c.ValorCuota, c.FechaInicio, c.Estado,
                    c.IdCliente, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion,
                    i.Codigo AS Inmueble, i.Bloque, i.TipoInmueble, et.Nombre AS Etapa, pr.Nombre AS Proyecto,
                    (SELECT COALESCE(SUM(Cargo - Abono), 0) FROM ContratoMovimiento m WHERE m.IdContrato = c.IdContrato) AS Saldo,
                    (SELECT COUNT(*) FROM Cuota q WHERE q.IdContrato = c.IdContrato AND q.TipoCuota = 'ORDINARIA' AND q.Estado = 'PAGADA') AS CuotasPagadas,
                    (SELECT MIN(q.FechaVencimiento) FROM Cuota q WHERE q.IdContrato = c.IdContrato AND q.Estado IN ('PENDIENTE','PARCIAL')) AS ProximoVence,
                    (SELECT COUNT(*) FROM ContratoDocumento d WHERE d.IdEmpresa = c.IdEmpresa AND d.IdContrato = c.IdContrato AND d.deleted_at IS NULL) AS Documentos
               FROM Contrato c
               JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
              WHERE $w ORDER BY c.IdContrato DESC LIMIT " . (self::LIMITE + 1)
        );
        $st->execute($p);
        $rows = $st->fetchAll();
        $trunc = count($rows) > self::LIMITE;
        $rows = array_slice($rows, 0, self::LIMITE);
        $res = ['Activos' => 0, 'Saldo' => 0.0];
        $data = array_map(function ($r) use (&$res) {
            foreach (['IdContrato', 'IdCliente', 'NumCuotas'] as $k) {
                $r[$k] = (int) $r[$k];
            }
            $r['CuotasPagadas'] = (int) $r['CuotasPagadas'];
            $r['Documentos'] = (int) $r['Documentos'];
            foreach (['PrecioTotal', 'Prima', 'ValorCuota', 'Saldo'] as $k) {
                $r[$k] = (float) $r[$k];
            }
            if ($r['Estado'] === 'ACTIVO') {
                $res['Activos']++;
                $res['Saldo'] = round($res['Saldo'] + $r['Saldo'], 2);
            }
            return $r;
        }, $rows);
        return ['data' => $data, 'resumen' => $res, 'truncado' => $trunc];
    }

    public static function detalle(int $id, int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT c.*, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono,
                    i.Codigo AS Inmueble, i.Bloque, i.TipoInmueble, et.Nombre AS Etapa, pr.Nombre AS Proyecto,
                    TRIM(CONCAT(u.Nombre)) AS Usuario
               FROM Contrato c
               JOIN Cliente cl ON cl.IdEmpresa = c.IdEmpresa AND cl.IdCliente = c.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
               JOIN Etapa et ON et.IdEmpresa = i.IdEmpresa AND et.IdEtapa = i.IdEtapa
               JOIN Proyecto pr ON pr.IdEmpresa = et.IdEmpresa AND pr.IdProyecto = et.IdProyecto
               LEFT JOIN Usuario u ON u.IdEmpresa = c.IdEmpresa AND u.IdUsuario = c.IdUsuario
              WHERE c.IdEmpresa = :e AND c.IdContrato = :id AND c.deleted_at IS NULL"
        );
        $st->execute([':e' => $idEmpresa, ':id' => $id]);
        $c = $st->fetch();
        if (!$c) {
            throw self::error('Contrato no encontrado.', 404);
        }
        foreach (['PrecioTotal', 'Prima', 'MontoFinanciado', 'TasaInteresAnual', 'ValorCuota'] as $k) {
            $c[$k] = (float) $c[$k];
        }
        foreach (['IdContrato', 'IdCliente', 'IdInmueble', 'NumCuotas'] as $k) {
            $c[$k] = (int) $c[$k];
        }
        unset($c['InmuebleVigente']);

        $st = $pdo->prepare(
            'SELECT NoCuota, TipoCuota, FechaVencimiento, CapitalProgramado, InteresProgramado, MoraGenerada, CapitalPagado, InteresPagado, MoraPagada, Estado
               FROM Cuota WHERE IdEmpresa = :e AND IdContrato = :c ORDER BY NoCuota'
        );
        $st->execute([':e' => $idEmpresa, ':c' => $id]);
        $cuotas = array_map(function ($q) {
            $q['NoCuota'] = (int) $q['NoCuota'];
            foreach (['CapitalProgramado', 'InteresProgramado', 'MoraGenerada', 'CapitalPagado', 'InteresPagado', 'MoraPagada'] as $k) {
                $q[$k] = (float) $q[$k];
            }
            return $q;
        }, $st->fetchAll());

        $st = $pdo->prepare('SELECT Fecha, TipoMov, Concepto, Cargo, Abono FROM ContratoMovimiento WHERE IdEmpresa = :e AND IdContrato = :c ORDER BY Fecha, IdMov');
        $st->execute([':e' => $idEmpresa, ':c' => $id]);
        $saldo = 0.0;
        $movs = [];
        foreach ($st->fetchAll() as $m) {
            $m['Cargo'] = (float) $m['Cargo'];
            $m['Abono'] = (float) $m['Abono'];
            $saldo = round($saldo + $m['Cargo'] - $m['Abono'], 2);
            $m['Saldo'] = $saldo;
            $movs[] = $m;
        }
        $st = $pdo->prepare("SELECT COUNT(*) FROM Recibo WHERE IdEmpresa = :e AND IdContrato = :c AND Estado = 'EMITIDO'");
        $st->execute([':e' => $idEmpresa, ':c' => $id]);
        $c['Recibos'] = (int) $st->fetchColumn();
        $c['Saldo'] = $saldo;
        return ['contrato' => $c, 'cuotas' => $cuotas, 'movimientos' => $movs];
    }

    public static function cancelar(int $idEmpresa, int $idUsuario, int $id, string $motivo): void
    {
        $motivo = self::cortar(trim((string) preg_replace('/\s+/u', ' ', $motivo)), 255);
        if (preg_match_all('/./us', $motivo) < 5) {
            throw self::error('Escriba el motivo de la cancelación (mínimo 5 caracteres).');
        }
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT IdContrato, NoContrato, IdCliente, IdInmueble, Estado FROM Contrato WHERE IdEmpresa = :e AND IdContrato = :id AND deleted_at IS NULL FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':id' => $id]);
            $c = $st->fetch();
            if (!$c) {
                throw self::error('Contrato no encontrado.', 404);
            }
            if ($c['Estado'] !== 'ACTIVO') {
                throw self::error('Solo se puede cancelar un contrato activo.');
            }
            $st = $pdo->prepare("SELECT COUNT(*) FROM Recibo WHERE IdEmpresa = :e AND IdContrato = :c AND Estado = 'EMITIDO'");
            $st->execute([':e' => $idEmpresa, ':c' => $id]);
            if ((int) $st->fetchColumn() > 0) {
                throw self::error('El contrato tiene recibos emitidos. Anúlelos primero o gestione una rescisión.');
            }
            $st = $pdo->prepare('SELECT COALESCE(SUM(Cargo - Abono), 0) FROM ContratoMovimiento WHERE IdContrato = :c');
            $st->execute([':c' => $id]);
            $saldo = round((float) $st->fetchColumn(), 2);
            if ($saldo > 0) {
                $pdo->prepare(
                    "INSERT INTO ContratoMovimiento (IdEmpresa, IdContrato, IdCliente, TipoMov, Concepto, Cargo, Abono, IdUsuario)
                     VALUES (:e, :c, :cl, 'CANCELACION', :co, 0, :a, :u)"
                )->execute([':e' => $idEmpresa, ':c' => $id, ':cl' => (int) $c['IdCliente'], ':co' => self::cortar('Cancelación del contrato ' . $c['NoContrato'] . ': ' . $motivo, 255), ':a' => $saldo, ':u' => $idUsuario]);
            }
            $pdo->prepare("UPDATE Cuota SET Estado = 'ANULADA' WHERE IdEmpresa = :e AND IdContrato = :c")->execute([':e' => $idEmpresa, ':c' => $id]);
            $pdo->prepare("UPDATE Contrato SET Estado = 'CANCELADO' WHERE IdEmpresa = :e AND IdContrato = :c")->execute([':e' => $idEmpresa, ':c' => $id]);
            $pdo->prepare("UPDATE Inmueble SET EstadoComercial = 'DISPONIBLE', SituacionAdmin = 'DISPONIBLE' WHERE IdEmpresa = :e AND IdInmueble = :i")
                ->execute([':e' => $idEmpresa, ':i' => (int) $c['IdInmueble']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONTRATO_CANCELAR', $id, $c['NoContrato'] . ': ' . $motivo);
    }
}
