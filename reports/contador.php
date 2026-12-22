<?php
require_once __DIR__ . '/../models/ExportContadorModel.php';

date_default_timezone_set('America/Tegucigalpa');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('X-Content-Type-Options: nosniff');

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
function fallo(string $msg, int $codigo): void
{
    http_response_code($codigo);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Exportar para el contador</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#555">' . h($msg) . '</body></html>';
    exit;
}

if (empty($_SESSION['IdUsuario']) || empty($_SESSION['IdEmpresa'])) {
    fallo('Sesión no válida. Inicie sesión de nuevo.', 401);
}
if (!in_array((string) ($_SESSION['rol'] ?? ''), ['ADMIN', 'GERENTE', 'CONSULTA'], true)) {
    fallo('Solo el administrador, el gerente o consulta pueden exportar para el contador.', 403);
}
$idEmpresa = (int) $_SESSION['IdEmpresa'];
try {
    [$desde, $hasta, $anulados] = ExportContadorModel::periodo($_GET);
    $d = ExportContadorModel::generar($idEmpresa, $desde, $hasta, $anulados);
    $emp = ExportContadorModel::empresa($idEmpresa);
} catch (InvalidArgumentException $e) {
    fallo($e->getMessage(), 422);
} catch (Throwable $e) {
    error_log('[contador] ' . $e->getMessage());
    fallo('No se pudo generar el archivo.', 500);
}

$metodos = ['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia', 'CHEQUE' => 'Cheque', 'DEPOSITO' => 'Depósito', 'TARJETA' => 'Tarjeta', 'OTRO' => 'Otro'];
$nombreBase = 'contador_' . $desde . '_a_' . $hasta;
$formato = (string) ($_GET['formato'] ?? 'xlsx');
if ($formato === 'xlsx' && !class_exists('ZipArchive')) {
    $formato = 'csv';
}

function nc($n): string
{
    return number_format((float) $n, 2, '.', '');
}

if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombreBase . '_movimientos.csv"');
    echo "\xEF\xBB\xBF";
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Fecha', 'No. mov.', 'Tipo', 'Estado', 'Cuenta codigo', 'Cuenta', 'Concepto', 'Proveedor o pagador', 'Referencia', 'Metodo', 'Caja o banco', 'Banco', 'No. cuenta', 'Moneda', 'Proyecto', 'Etapa', 'Origen', 'No. recibo', 'Recibo fiscal', 'Monto', 'Monto vigente', 'Motivo anulacion']);
    foreach ($d['movimientos'] as $m) {
        fputcsv($o, [
            $m['Fecha'],
            $m['IdMovimiento'],
            $m['TipoMovimiento'],
            $m['Estado'],
            $m['CuentaCodigo'],
            $m['CuentaNombre'],
            $m['Concepto'],
            $m['Proveedor'],
            $m['Referencia'],
            $metodos[$m['MetodoPago']] ?? $m['MetodoPago'],
            $m['Caja'],
            $m['Banco'],
            $m['NumeroCuenta'],
            $m['Moneda'],
            $m['Proyecto'],
            $m['Etapa'],
            $m['Origen'],
            $m['NumRecibo'],
            $m['NumeroFiscal'],
            nc($m['Monto']),
            nc($m['MontoVigente']),
            $m['MotivoAnulacion'],
        ]);
    }
    fclose($o);
    exit;
}

const S_HEAD = 1;
const S_MONEY = 2;
const S_DATE = 3;
const S_BOLD = 4;
const S_BMONEY = 5;
const S_TITLE = 6;
const S_SECTION = 7;

function T($v, int $s = 0): array
{
    return ['t', (string) ($v ?? ''), $s, null];
}
function N($v, int $s = S_MONEY): array
{
    return ['n', (float) $v, $s, null];
}
function D($f, int $s = S_DATE): array
{
    if (!$f || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $f, $m)) {
        return ['t', '', 0, null];
    }
    return ['n', (float) (gmmktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]) / 86400 + 25569), $s, null];
}
function F(string $formula, $cache, int $s = S_MONEY): array
{
    return ['n', (float) $cache, $s, $formula];
}

function colLetra(int $i): string
{
    $s = '';
    for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
        $s = chr(65 + ($i - 1) % 26) . $s;
    }
    return $s;
}

function xml($v): string
{
    return htmlspecialchars((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v), ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function hojaXml(array $filas, array $anchos, bool $encabezado, bool $seleccionada): string
{
    $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"' . ($seleccionada ? ' tabSelected="1"' : '') . '>';
    if ($encabezado) {
        $x .= '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>';
    }
    $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/><cols>';
    foreach ($anchos as $i => $w) {
        $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
    }
    $x .= '</cols><sheetData>';
    $maxCol = 0;
    foreach ($filas as $r => $fila) {
        $x .= '<row r="' . ($r + 1) . '">';
        foreach ($fila as $c => $cel) {
            if ($cel === null) {
                continue;
            }
            $maxCol = max($maxCol, $c + 1);
            $ref = colLetra($c) . ($r + 1);
            $s = $cel[2] ? ' s="' . $cel[2] . '"' : '';
            if ($cel[0] === 'n') {
                $x .= '<c r="' . $ref . '"' . $s . '>' . ($cel[3] !== null ? '<f>' . xml($cel[3]) . '</f>' : '') . '<v>' . repr($cel[1]) . '</v></c>';
            } elseif ($cel[1] !== '') {
                $x .= '<c r="' . $ref . '" t="inlineStr"' . $s . '><is><t xml:space="preserve">' . xml($cel[1]) . '</t></is></c>';
            } elseif ($s !== '') {
                $x .= '<c r="' . $ref . '"' . $s . '/>';
            }
        }
        $x .= '</row>';
    }
    $x .= '</sheetData>';
    if ($encabezado && count($filas) > 1 && $maxCol > 0) {
        $x .= '<autoFilter ref="A1:' . colLetra($maxCol - 1) . count($filas) . '"/>';
    }
    return $x . '</worksheet>';
}

function repr(float $v): string
{
    return rtrim(rtrim(sprintf('%.6F', $v), '0'), '.') ?: '0';
}

function cabecera(array $titulos): array
{
    return array_map(function ($t) {
        return T($t, S_HEAD);
    }, $titulos);
}

function fechaTxt(string $f): string
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $f, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : $f;
}

$MESES = ['01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'];

$mov = $d['movimientos'];
$ing = 0.0;
$gas = 0.0;
foreach ($mov as $m) {
    if ($m['Estado'] === 'VIGENTE') {
        if ($m['TipoMovimiento'] === 'INGRESO') {
            $ing += $m['Monto'];
        } else {
            $gas += $m['Monto'];
        }
    }
}
$c = $d['cobros'];

$rm = [];
$rm[] = [T('Exportación para el contador', S_TITLE)];
$rm[] = [T(($emp['RazonSocial'] ?? '') !== '' ? $emp['RazonSocial'] : ($emp['Nombre'] ?? ''), S_BOLD)];
$rm[] = [T('RTN'), T($emp['RTN'] ?? '')];
$rm[] = [T('Período'), T(fechaTxt($desde) . ' al ' . fechaTxt($hasta))];
$rm[] = [T('Generado'), T(date('d/m/Y H:i') . ' por ' . ($_SESSION['nombre'] ?? $_SESSION['usuario'] ?? ''))];
$rm[] = [];
$rm[] = [T('Totales del período (solo movimientos vigentes)', S_SECTION), T('', S_SECTION)];
$rm[] = [T('Ingresos'), F('SUMIFS(Movimientos!$T:$T,Movimientos!$C:$C,"INGRESO")', $ing)];
$rm[] = [T('Gastos'), F('SUMIFS(Movimientos!$T:$T,Movimientos!$C:$C,"GASTO")', $gas)];
$rm[] = [T('Neto', S_BOLD), F('B8-B9', $ing - $gas, S_BMONEY)];
$rm[] = [];
$rm[] = [T('Cobros a clientes (recibos emitidos)', S_SECTION), T('', S_SECTION)];
$rm[] = [T('Recibos emitidos (cantidad)'), N($c['N'], 0)];
$rm[] = [T('Prima'), N($c['Prima'])];
$rm[] = [T('Capital'), N($c['Capital'])];
$rm[] = [T('Intereses'), N($c['Interes'])];
$rm[] = [T('Mora'), N($c['Mora'])];
$rm[] = [T('Abonos extra'), N($c['Extra'])];
$rm[] = [T('Total cobrado', S_BOLD), N($c['Total'], S_BMONEY)];
$rm[] = [T('Recibos anulados en el período (cantidad / monto)'), N($c['AnuladosN'], 0), N($c['AnuladosMonto'])];
$rm[] = [];
$rm[] = [T('Cuadre recibos contra movimientos', S_SECTION), T('', S_SECTION)];
$rm[] = [T('Total cobrado según recibos'), N($c['Total'])];
$rm[] = [T('Ingresos por recibos registrados en Movimientos'), N($d['ingresosPorRecibo'])];
$rm[] = [T('Diferencia (debe ser 0.00)', S_BOLD), F('B23-B24', round($c['Total'] - $d['ingresosPorRecibo'], 2), S_BMONEY)];
$rm[] = [];
$rm[] = cabecera(['Mes', 'Ingresos', 'Gastos', 'Neto']);
foreach ($d['porMes'] as $mes => $v) {
    $rm[] = [T($MESES[substr($mes, 5, 2)] . ' ' . substr($mes, 0, 4)), N($v['Ing']), N($v['Gas']), N($v['Ing'] - $v['Gas'])];
}
$rm[] = [];
$rm[] = cabecera(['Cuenta contable', 'Tipo', 'Movimientos', 'Total', 'Código']);
foreach ($d['porCuenta'] as $v) {
    $rm[] = [T($v['Nombre']), T($v['Tipo'] === 'INGRESO' ? 'Ingreso' : 'Gasto'), N($v['N'], 0), N($v['Total']), T($v['Codigo'])];
}
$rm[] = [];
$rm[] = [T('Notas', S_BOLD)];
$rm[] = [T('Los totales no incluyen movimientos ni recibos anulados; los anulados aparecen en sus hojas para control del correlativo.')];
$rm[] = [T('Los cobros de clientes ya están incluidos en Ingresos (origen "Recibo de cliente"); la hoja Recibos los desglosa en prima, capital, interés y mora.')];
$rm[] = [T('Las sumas no convierten monedas: use la columna Moneda si hay cajas o bancos en dólares.')];

$cj = [cabecera(['Tipo', 'Caja o banco', 'Banco', 'No. cuenta', 'Moneda', 'Saldo al ' . fechaTxt($desde) . ' (inicio)', 'Ingresos', 'Gastos', 'Saldo al ' . fechaTxt($hasta) . ' (final)'])];
foreach ($d['cajas'] as $i => $x) {
    $r = $i + 2;
    $cj[] = [
        T($x['Tipo'] === 'BANCO' ? 'Banco' : 'Caja'),
        T($x['Nombre'] . ((int) $x['Activa'] === 1 ? '' : ' (inactiva)')),
        T($x['Banco']),
        T($x['NumeroCuenta']),
        T($x['Moneda']),
        N($x['SaldoAnterior']),
        N($x['Ing']),
        N($x['Gas']),
        F("F$r+G$r-H$r", $x['SaldoFinal'], S_BMONEY)
    ];
}

$mv = [cabecera(['Fecha', 'No. mov.', 'Tipo', 'Estado', 'Cuenta (código)', 'Cuenta', 'Concepto', 'Proveedor o pagador', 'Referencia', 'Método', 'Caja o banco', 'Banco', 'No. cuenta', 'Moneda', 'Proyecto', 'Etapa', 'Origen', 'No. recibo', 'Monto', 'Monto vigente', 'Recibo fiscal', 'Motivo de anulación'])];
foreach ($mov as $m) {
    $mv[] = [
        D($m['Fecha']),
        N($m['IdMovimiento'], 0),
        T($m['TipoMovimiento']),
        T($m['Estado']),
        T($m['CuentaCodigo']),
        T($m['CuentaNombre']),
        T($m['Concepto']),
        T($m['Proveedor']),
        T($m['Referencia']),
        T($metodos[$m['MetodoPago']] ?? $m['MetodoPago']),
        T($m['Caja']),
        T($m['Banco']),
        T($m['NumeroCuenta']),
        T($m['Moneda']),
        T($m['Proyecto']),
        T($m['Etapa']),
        T($m['Origen']),
        T($m['NumRecibo']),
        N($m['Monto']),
        N($m['MontoVigente']),
        T($m['NumeroFiscal']),
        T($m['MotivoAnulacion'])
    ];
}

$rc = [cabecera(['Fecha de pago', 'Recibo', 'Recibo fiscal', 'Estado', 'Cliente', 'Identidad', 'Contrato', 'Inmueble', 'Proyecto', 'Método', 'Referencia', 'Caja o banco', 'Cobrador', 'Prima', 'Capital', 'Interés', 'Mora', 'Abono extra', 'Total', 'Voucher archivado', 'Motivo de anulación'])];
foreach ($d['recibos'] as $r) {
    $rc[] = [
        D($r['FechaPago']),
        T($r['Numero']),
        T($r['NumeroFiscal']),
        T($r['Estado'] === 'EMITIDO' ? 'Emitido' : 'Anulado'),
        T($r['Cliente']),
        T($r['Identificacion']),
        T($r['NoContrato']),
        T($r['Inmueble']),
        T($r['Proyecto']),
        T($metodos[$r['MetodoPago']] ?? $r['MetodoPago']),
        T($r['Referencia']),
        T($r['Caja']),
        T($r['Cobrador']),
        N($r['Prima']),
        N($r['Capital']),
        N($r['Interes']),
        N($r['Mora']),
        N($r['Extra']),
        N($r['Monto']),
        T((int) $r['Voucher'] === 1 ? 'Sí' : 'No'),
        T($r['MotivoAnulacion'])
    ];
}

$hojas = [
    ['Resumen', hojaXml($rm, [52, 22, 16, 18, 14], false, true)],
    ['Cajas y bancos', hojaXml($cj, [9, 28, 20, 20, 9, 22, 16, 16, 22], true, false)],
    ['Movimientos', hojaXml($mv, [12, 9, 10, 10, 12, 30, 40, 26, 18, 14, 22, 18, 18, 9, 22, 18, 18, 14, 15, 15, 16, 30], true, false)],
    ['Recibos', hojaXml($rc, [13, 13, 16, 10, 30, 18, 13, 16, 22, 14, 18, 22, 18, 13, 13, 13, 13, 13, 14, 11, 30], true, false)],
];

$estilos = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts>'
    . '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font></fonts>'
    . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF37474F"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE0E7EA"/><bgColor indexed="64"/></patternFill></fill></fills>'
    . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
    . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
    . '<cellXfs count="8">'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
    . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
    . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
    . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
    . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
    . '<xf numFmtId="4" fontId="2" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
    . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
    . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
    . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

$ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
$wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
$wbr = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
foreach ($hojas as $i => $hj) {
    $n = $i + 1;
    $ct .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    $wb .= '<sheet name="' . xml($hj[0]) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
    $wbr .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
}
$ct .= '</Types>';
$wb .= '</sheets></workbook>';
$wbr .= '<Relationship Id="rId' . (count($hojas) + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';

$tmp = tempnam(sys_get_temp_dir(), 'xl');
$zip = new ZipArchive();
if ($tmp === false || $zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
    fallo('No se pudo crear el archivo Excel en el servidor.', 500);
}
$zip->addFromString('[Content_Types].xml', $ct);
$zip->addFromString('_rels/.rels', $rels);
$zip->addFromString('xl/workbook.xml', $wb);
$zip->addFromString('xl/_rels/workbook.xml.rels', $wbr);
$zip->addFromString('xl/styles.xml', $estilos);
foreach ($hojas as $i => $hj) {
    $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $hj[1]);
}
$zip->close();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreBase . '.xlsx"');
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: private, max-age=0');
readfile($tmp);
@unlink($tmp);
