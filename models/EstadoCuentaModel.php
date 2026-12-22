<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/PagoModel.php';

class EstadoCuentaModel
{
    private const LIMITE = 40;

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function error(string $msg, int $code = 0): InvalidArgumentException
    {
        return new InvalidArgumentException($msg, $code);
    }

    private static function l($n): string
    {
        return 'L ' . number_format((float) $n, 2, '.', ',');
    }

    private static function f($s): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string) $s;
    }

    private static function inmuebleTxt(array $c): string
    {
        return ($c['TipoInmueble'] === 'VIVIENDA' ? 'Vivienda ' : 'Lote ') . ($c['Bloque'] !== null && $c['Bloque'] !== '' ? $c['Bloque'] . '-' : '') . $c['Inmueble'];
    }

    public static function buscar(int $idEmpresa, string $q): array
    {
        $pdo = self::pdo();
        $q = trim($q);
        $w = "cl.IdEmpresa = :e AND cl.deleted_at IS NULL AND c.deleted_at IS NULL AND c.Estado IN ('ACTIVO','PAGADO')";
        $p = [':e' => $idEmpresa];
        if ($q !== '' && $q[0] === '#') {
            $lote = trim(substr($q, 1));
            if ($lote === '') {
                return ['data' => [], 'truncado' => false];
            }
            $w .= ' AND (i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx OR CONCAT(i.Bloque, " ", i.Codigo) = :qx)';
            $p[':qx'] = $lote;
        } elseif ($q !== '') {
            $esc = addcslashes($q, '%_\\');
            $qi = addcslashes(str_replace(['-', ' '], '', $q), '%_\\');
            $w .= ' AND (CONCAT(cl.Nombres, " ", cl.Apellidos) LIKE :q OR REPLACE(cl.Identificacion, "-", "") LIKE :qi
                     OR REPLACE(REPLACE(cl.Telefono, "-", ""), " ", "") LIKE :qi OR c.NoContrato LIKE :q
                     OR i.Codigo = :qx OR CONCAT(i.Bloque, "-", i.Codigo) = :qx OR CONCAT(i.Bloque, " ", i.Codigo) = :qx)';
            $p[':q'] = '%' . $esc . '%';
            $p[':qi'] = '%' . $qi . '%';
            $p[':qx'] = $q;
        }
        $st = $pdo->prepare(
            "SELECT DISTINCT cl.IdCliente, TRIM(CONCAT(cl.Nombres, ' ', cl.Apellidos)) AS Cliente, cl.Identificacion, cl.Telefono
               FROM Cliente cl
               JOIN Contrato c ON c.IdEmpresa = cl.IdEmpresa AND c.IdCliente = cl.IdCliente
               JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
              WHERE $w ORDER BY Cliente LIMIT " . (self::LIMITE + 1)
        );
        $st->execute($p);
        $rows = $st->fetchAll();
        $trunc = count($rows) > self::LIMITE;
        $rows = array_slice($rows, 0, self::LIMITE);
        $sc = $pdo->prepare(
            "SELECT c.IdContrato, c.NoContrato, c.Estado, i.Codigo AS Inmueble, i.Bloque, i.TipoInmueble
               FROM Contrato c JOIN Inmueble i ON i.IdEmpresa = c.IdEmpresa AND i.IdInmueble = c.IdInmueble
              WHERE c.IdEmpresa = :e AND c.IdCliente = :c AND c.deleted_at IS NULL AND c.Estado IN ('ACTIVO','PAGADO') ORDER BY c.IdContrato"
        );
        foreach ($rows as &$r) {
            $r['IdCliente'] = (int) $r['IdCliente'];
            $sc->execute([':e' => $idEmpresa, ':c' => $r['IdCliente']]);
            $saldo = 0.0;
            $venc = 0.0;
            $dias = 0;
            $lotes = [];
            $activos = 0;
            foreach ($sc->fetchAll() as $c) {
                $lotes[] = self::inmuebleTxt($c);
                if ($c['Estado'] === 'ACTIVO') {
                    $activos++;
                    $rs = PagoModel::resumenRapido($idEmpresa, (int) $c['IdContrato']);
                    $saldo += $rs['Saldo'];
                    $venc += $rs['Vencido'];
                    $dias = max($dias, $rs['DiasAtraso']);
                }
            }
            $r['Contratos'] = count($lotes);
            $r['Activos'] = $activos;
            $r['Inmuebles'] = implode(', ', $lotes);
            $r['Saldo'] = round($saldo, 2);
            $r['Vencido'] = round($venc, 2);
            $r['DiasAtraso'] = $dias;
        }
        unset($r);
        return ['data' => $rows, 'truncado' => $trunc];
    }

    public static function detalle(int $idEmpresa, int $idCliente, int $idContrato = 0): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare(
            "SELECT IdCliente, TRIM(CONCAT(Nombres, ' ', Apellidos)) AS Cliente, Nombres, Identificacion, Telefono, Correo, Direccion
               FROM Cliente WHERE IdEmpresa = :e AND IdCliente = :c AND deleted_at IS NULL"
        );
        $st->execute([':e' => $idEmpresa, ':c' => $idCliente]);
        $cli = $st->fetch();
        if (!$cli) {
            throw self::error('Cliente no encontrado.', 404);
        }
        $st = $pdo->prepare('SELECT Nombre, RazonSocial, RTN, Direccion, Telefonos, Correo, Logo FROM Empresa WHERE IdEmpresa = :e');
        $st->execute([':e' => $idEmpresa]);
        $emp = $st->fetch() ?: [];

        $sql = "SELECT IdContrato FROM Contrato WHERE IdEmpresa = :e AND IdCliente = :c AND deleted_at IS NULL AND Estado IN ('ACTIVO','PAGADO')";
        $p = [':e' => $idEmpresa, ':c' => $idCliente];
        if ($idContrato > 0) {
            $sql .= ' AND IdContrato = :ct';
            $p[':ct'] = $idContrato;
        }
        $st = $pdo->prepare($sql . ' ORDER BY IdContrato');
        $st->execute($p);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids) {
            throw self::error('El cliente no tiene contratos activos o pagados.', 404);
        }

        $sr = $pdo->prepare(
            "SELECT r.IdRecibo, r.Serie, r.NoRecibo, r.FechaPago, r.Monto, r.MetodoPago, r.Referencia
               FROM Recibo r WHERE r.IdEmpresa = :e AND r.IdContrato = :c AND r.Estado = 'EMITIDO' ORDER BY r.FechaPago, r.IdRecibo"
        );
        $contratos = [];
        $tot = ['Precio' => 0.0, 'Pagado' => 0.0, 'Saldo' => 0.0, 'Vencido' => 0.0, 'Mora' => 0.0];
        foreach ($ids as $id) {
            $fi = PagoModel::ficha((int) $id, $idEmpresa);
            $c = $fi['contrato'];
            $sr->execute([':e' => $idEmpresa, ':c' => (int) $id]);
            $rec = array_map(function ($r) {
                $r['Monto'] = (float) $r['Monto'];
                $r['Numero'] = $r['Serie'] . '-' . sprintf('%06d', $r['NoRecibo']);
                return $r;
            }, $sr->fetchAll());
            $pagado = 0.0;
            foreach ($rec as $r) {
                $pagado += $r['Monto'];
            }
            $pend = 0.0;
            $ord = 0;
            $ordPag = 0;
            foreach ($fi['cuotas'] as $q) {
                if ($q['Estado'] === 'ANULADA') {
                    continue;
                }
                $pend += max(0.0, $q['CapitalProgramado'] - $q['CapitalPagado']);
                if ($q['TipoCuota'] === 'ORDINARIA') {
                    $ord++;
                    if ($q['Estado'] === 'PAGADA') {
                        $ordPag++;
                    }
                }
            }
            $pct = $c['PrecioTotal'] > 0 ? max(0.0, min(100.0, (1 - $pend / $c['PrecioTotal']) * 100)) : 0.0;
            $pl = $fi['plan'];
            $saldo = $c['Estado'] === 'ACTIVO' ? $pl['deuda'] : 0.0;
            $venc = $c['Estado'] === 'ACTIVO' ? $pl['vencido'] : 0.0;
            $tot['Precio'] += $c['PrecioTotal'];
            $tot['Pagado'] += $pagado;
            $tot['Saldo'] += $saldo;
            $tot['Vencido'] += $venc;
            $tot['Mora'] += $c['Estado'] === 'ACTIVO' ? $pl['mora'] : 0.0;
            $contratos[] = [
                'IdContrato' => $c['IdContrato'],
                'NoContrato' => $c['NoContrato'],
                'Estado' => $c['Estado'],
                'Modalidad' => $c['Modalidad'],
                'Inmueble' => self::inmuebleTxt($c),
                'Proyecto' => $c['Proyecto'],
                'Etapa' => $c['Etapa'],
                'FechaInicio' => $c['FechaInicio'],
                'PrecioTotal' => $c['PrecioTotal'],
                'Prima' => $c['Prima'],
                'NumCuotas' => $c['NumCuotas'],
                'ValorCuota' => $c['ValorCuota'],
                'Pagado' => round($pagado, 2),
                'Saldo' => round($saldo, 2),
                'Vencido' => round($venc, 2),
                'Mora' => round($c['Estado'] === 'ACTIVO' ? $pl['mora'] : 0, 2),
                'Porcentaje' => round($pct, 2),
                'CuotasPagadas' => $ordPag,
                'CuotasTotal' => $ord,
                'Proxima' => $c['Estado'] === 'ACTIVO' ? $pl['proxima'] : null,
                'Cuotas' => $fi['cuotas'],
                'Recibos' => $rec,
            ];
        }
        foreach ($tot as $k => $v) {
            $tot[$k] = round($v, 2);
        }
        $hoy = date('Y-m-d');
        return ['cliente' => $cli, 'empresa' => $emp, 'contratos' => $contratos, 'totales' => $tot, 'hoy' => $hoy, 'mensaje' => self::mensaje($cli, $emp, $contratos, $tot, $hoy)];
    }

    private static function mensaje(array $cli, array $emp, array $contratos, array $tot, string $hoy): string
    {
        $t = 'Estimado(a) ' . $cli['Cliente'] . ', le compartimos su estado de cuenta al ' . self::f($hoy) . ":\n";
        foreach ($contratos as $c) {
            $t .= "\n" . $c['Inmueble'] . ' · Contrato ' . $c['NoContrato'] . "\n";
            $t .= '- Precio: ' . self::l($c['PrecioTotal']) . ' · Pagado: ' . self::l($c['Pagado']) . "\n";
            if ($c['Estado'] === 'PAGADO') {
                $t .= "- Contrato totalmente pagado.\n";
                continue;
            }
            $t .= '- Saldo pendiente: ' . self::l($c['Saldo']) . ' · Cuotas pagadas: ' . $c['CuotasPagadas'] . ' de ' . $c['CuotasTotal'] . "\n";
            if ($c['Vencido'] > 0) {
                $t .= '- Vencido a la fecha: ' . self::l($c['Vencido']) . "\n";
            }
            if ($c['Proxima']) {
                $t .= '- Próxima ' . ($c['Proxima']['TipoCuota'] === 'PRIMA' ? 'prima' : 'cuota ' . $c['Proxima']['NoCuota']) . ': ' . self::f($c['Proxima']['Fecha']) . ' por ' . self::l($c['Proxima']['Total']) . "\n";
            }
        }
        if (count($contratos) > 1) {
            $t .= "\nTotal pagado: " . self::l($tot['Pagado']) . ' · Saldo total: ' . self::l($tot['Saldo']) . "\n";
        }
        return $t . "\nGracias. " . ($emp['Nombre'] ?? '');
    }
}
