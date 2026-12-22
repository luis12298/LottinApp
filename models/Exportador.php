<?php

/**
 * Exportador sin dependencias externas (no necesita Composer, PhpSpreadsheet ni Dompdf).
 *
 *  - xlsx(): genera un .xlsx real (ZIP + XML) con la extensión `zip` de PHP (ZipArchive).
 *  - pdf():  genera un PDF de tabla en carta horizontal (fuente Helvetica, acentos en Windows-1252), con encabezado
 *            repetido en cada página y "Página x de y".
 *
 * Ambos reciben lo mismo:
 *   $titulo     texto grande de arriba
 *   $subtitulos líneas de texto debajo del título (sucursal, fecha, filtros...)
 *   $cols       [['t' => 'Producto', 'w' => 30, 'tipo' => 'texto'|'cant'|'dinero'], ...]   (w = ancho relativo)
 *   $filas      array de filas; cada fila = array de valores en el mismo orden que $cols (números como números)
 *   $totales    NULL o una fila con los totales (null en las columnas sin total)
 */
class Exportador
{
    /* =====================================================================
     *  EXCEL (.xlsx)
     * ===================================================================== */

    public static function xlsx(string $titulo, array $subtitulos, array $cols, array $filas, ?array $totales = null): string
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Falta la extensión zip de PHP (extension=zip en php.ini) para generar el Excel.');
        }
        $rows = [];                       // cada fila: [ [valor, estilo, tipo], ... ]
        $rows[] = [[$titulo, 3, 'texto']];
        foreach ($subtitulos as $s) {
            $rows[] = [[$s, 0, 'texto']];
        }
        $rows[] = [];
        $filaEncabezado = count($rows) + 1;
        $rows[] = array_map(fn($c) => [$c['t'], 1, 'texto'], $cols);
        foreach ($filas as $f) {
            $r = [];
            foreach ($cols as $i => $c) {
                $r[] = [$f[$i] ?? null, $c['tipo'] === 'dinero' ? 2 : 0, $c['tipo']];
            }
            $rows[] = $r;
        }
        if ($totales !== null) {
            $r = [];
            foreach ($cols as $i => $c) {
                $r[] = [$totales[$i] ?? null, $c['tipo'] === 'dinero' ? 4 : 5, $c['tipo']];
            }
            $rows[] = $r;
        }

        $sheetData = '';
        foreach ($rows as $n => $cells) {
            $rn = $n + 1;
            $sheetData .= '<row r="' . $rn . '">';
            foreach ($cells as $i => [$v, $style, $tipo]) {
                if ($v === null || $v === '') {
                    if ($style > 0) {
                        $sheetData .= '<c r="' . self::colName($i) . $rn . '" s="' . $style . '"/>';
                    }
                    continue;
                }
                $ref = self::colName($i) . $rn;
                if (is_numeric($v) && $tipo !== 'texto') {
                    $sheetData .= '<c r="' . $ref . '" s="' . $style . '"><v>' . (0 + $v) . '</v></c>';
                } else {
                    $sheetData .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
                        . self::xml((string) $v) . '</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }
        $anchos = '';
        foreach ($cols as $i => $c) {
            $anchos .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . max(8, min(60, (float) $c['w'])) . '" customWidth="1"/>';
        }

        $ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook ' . $ns . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet ' . $ns . '>'
                . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="14"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFD9E2F3"/><bgColor indexed="64"/></patternFill></fill></fills>'
                . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
                . '<border><left style="thin"><color auto="1"/></left><right style="thin"><color auto="1"/></right>'
                . '<top style="thin"><color auto="1"/></top><bottom style="thin"><color auto="1"/></bottom><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="6">'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
                . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                . '<xf numFmtId="4" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
                . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                . '</cellXfs>'
                . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
                . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet ' . $ns . '>'
                . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $filaEncabezado . '" topLeftCell="A' . ($filaEncabezado + 1)
                . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
                . '<cols>' . $anchos . '</cols><sheetData>' . $sheetData . '</sheetData></worksheet>',
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'inv');
        try {
            $zip = new ZipArchive();
            if ($zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo temporal del Excel.');
            }
            foreach ($files as $nombre => $contenido) {
                $zip->addFromString($nombre, $contenido);
            }
            $zip->close();
            return (string) file_get_contents($tmp);
        } finally {
            @unlink($tmp);
        }
    }

    private static function colName(int $i): string
    {
        $s = '';
        for ($n = $i + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $s = chr(65 + ($n - 1) % 26) . $s;
        }
        return $s;
    }

    private static function xml(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s); // caracteres que XML no admite
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /* =====================================================================
     *  PDF
     * ===================================================================== */

    /** Anchos de Helvetica (por 1000) de ' ' (32) a '~' (126). */
    private const W = [
        278,
        278,
        355,
        556,
        556,
        889,
        667,
        191,
        333,
        333,
        389,
        584,
        278,
        333,
        278,
        278,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        556,
        278,
        278,
        584,
        584,
        584,
        556,
        1015,
        667,
        667,
        722,
        722,
        667,
        611,
        778,
        722,
        278,
        500,
        667,
        556,
        833,
        722,
        778,
        667,
        778,
        722,
        667,
        611,
        722,
        667,
        944,
        667,
        667,
        611,
        278,
        278,
        278,
        469,
        556,
        333,
        556,
        556,
        500,
        556,
        556,
        278,
        556,
        556,
        222,
        222,
        500,
        222,
        833,
        556,
        556,
        556,
        556,
        333,
        500,
        278,
        556,
        500,
        722,
        500,
        500,
        500,
        334,
        260,
        334,
        584,
    ];

    /** Texto UTF-8 → bytes Windows-1252 (lo que entiende la fuente estándar con WinAnsiEncoding). */
    private static function win(string $s): string
    {
        $s = preg_replace('/[\x00-\x1F]/', ' ', $s);
        $r = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        return $r === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $r;
    }

    private static function ancho(string $w, float $size, bool $negrita = false): float
    {
        $t = 0;
        for ($i = 0, $n = strlen($w); $i < $n; $i++) {
            $c = ord($w[$i]);
            if ($c >= 32 && $c <= 126) {
                $t += self::W[$c - 32];
            } else {
                $t += self::acentoBase($c);
            }
        }
        return $t * $size / 1000 * ($negrita ? 1.07 : 1);
    }

    /** Ancho aproximado de letras acentuadas (usan el de su letra base; el resto, un promedio). */
    private static function acentoBase(int $c): int
    {
        $base = [
            0xE1 => 556,
            0xE9 => 556,
            0xED => 278,
            0xF3 => 556,
            0xFA => 556,
            0xF1 => 556,
            0xFC => 556,
            0xC1 => 667,
            0xC9 => 667,
            0xCD => 278,
            0xD3 => 778,
            0xDA => 722,
            0xD1 => 722,
            0xDC => 722,
        ];
        return $base[$c] ?? 556;
    }

    /** Recorta con "..." para que el texto quepa en $max puntos. */
    private static function ajustar(string $w, float $size, float $max, bool $negrita = false): string
    {
        if (self::ancho($w, $size, $negrita) <= $max) {
            return $w;
        }
        while ($w !== '' && self::ancho($w . '...', $size, $negrita) > $max) {
            $w = substr($w, 0, -1);
        }
        return rtrim($w) . '...';
    }

    private static function esc(string $w): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $w);
    }

    private static function f(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
    }

    public static function pdf(string $titulo, array $subtitulos, array $cols, array $filas, ?array $totales = null): string
    {
        $PW = 792.0;           // carta horizontal
        $PH = 612.0;
        $M  = 30.0;            // margen
        $alto = 15.0;          // alto de fila
        $pad  = 3.0;
        $disp = $PW - 2 * $M;

        $suma = array_sum(array_column($cols, 'w')) ?: 1;
        $x = [];               // [x inicio, ancho]
        $cur = $M;
        foreach ($cols as $c) {
            $w = $disp * $c['w'] / $suma;
            $x[] = [$cur, $w];
            $cur += $w;
        }

        $fmt = function ($v, string $tipo): string {
            if ($v === null || $v === '') {
                return '';
            }
            if ($tipo === 'dinero') {
                return number_format((float) $v, 2, '.', ',');
            }
            if ($tipo === 'cant') {
                return rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.') ?: '0';
            }
            return (string) $v;
        };

        $paginas = [];
        $cs = '';
        $y  = 0.0;
        $nuevaPagina = function (bool $primera) use (&$cs, &$y, &$paginas, $PH, $M, $titulo, $subtitulos, $cols, $x, $alto, $pad, $disp) {
            if ($cs !== '') {
                $paginas[] = $cs;
            }
            $cs = '';
            $y = $PH - $M;
            if ($primera) {
                $cs .= 'BT /F2 14 Tf ' . self::f($M) . ' ' . self::f($y - 12) . ' Td (' . self::esc(self::win($titulo)) . ") Tj ET\n";
                $y -= 20;
                foreach ($subtitulos as $s) {
                    $cs .= 'BT /F1 9 Tf ' . self::f($M) . ' ' . self::f($y - 9) . ' Td (' . self::esc(self::ajustar(self::win($s), 9, $disp)) . ") Tj ET\n";
                    $y -= 12;
                }
                $y -= 6;
            }
            // encabezado de la tabla
            $cs .= "0.85 0.89 0.95 rg\n" . self::f($M) . ' ' . self::f($y - $alto) . ' ' . self::f($disp) . ' ' . self::f($alto) . " re f\n0 g\n";
            foreach ($cols as $i => $c) {
                $t = self::ajustar(self::win($c['t']), 8, $x[$i][1] - 2 * $pad, true);
                $tx = $c['tipo'] === 'texto' ? $x[$i][0] + $pad : $x[$i][0] + $x[$i][1] - $pad - self::ancho($t, 8, true);
                $cs .= 'BT /F2 8 Tf ' . self::f($tx) . ' ' . self::f($y - $alto + 4.5) . ' Td (' . self::esc($t) . ") Tj ET\n";
            }
            $cs .= "0.5 w 0.6 G\n" . self::f($M) . ' ' . self::f($y - $alto) . ' m ' . self::f($M + $disp) . ' ' . self::f($y - $alto) . " l S\n0 G\n";
            $y -= $alto;
        };

        $nuevaPagina(true);
        $pintarFila = function (array $fila, bool $negrita) use (&$cs, &$y, $cols, $x, $alto, $pad, $M, $disp, $fmt) {
            foreach ($cols as $i => $c) {
                $t = self::ajustar(self::win($fmt($fila[$i] ?? null, $c['tipo'])), 8, $x[$i][1] - 2 * $pad, $negrita);
                if ($t === '') {
                    continue;
                }
                $tx = $c['tipo'] === 'texto' ? $x[$i][0] + $pad : $x[$i][0] + $x[$i][1] - $pad - self::ancho($t, 8, $negrita);
                $cs .= 'BT /' . ($negrita ? 'F2' : 'F1') . ' 8 Tf ' . self::f($tx) . ' ' . self::f($y - $alto + 4.5) . ' Td (' . self::esc($t) . ") Tj ET\n";
            }
            $cs .= "0.5 w 0.85 G\n" . self::f($M) . ' ' . self::f($y - $alto) . ' m ' . self::f($M + $disp) . ' ' . self::f($y - $alto) . " l S\n0 G\n";
            $y -= $alto;
        };

        foreach ($filas as $fila) {
            if ($y - $alto < $M + 18) {
                $nuevaPagina(false);
            }
            $pintarFila($fila, false);
        }
        if ($totales !== null) {
            if ($y - $alto < $M + 18) {
                $nuevaPagina(false);
            }
            $pintarFila($totales, true);
        }
        if (!$filas) {
            $cs .= 'BT /F1 9 Tf ' . self::f($M + $pad) . ' ' . self::f($y - 12) . " Td (Sin registros con ese filtro.) Tj ET\n";
        }
        $paginas[] = $cs;

        // pie de página "Página x de y"
        $total = count($paginas);
        foreach ($paginas as $i => &$p) {
            $t = 'Página ' . ($i + 1) . ' de ' . $total;
            $tw = self::win($t);
            $p .= 'BT /F1 8 Tf ' . self::f($PW - $M - self::ancho($tw, 8)) . ' ' . self::f($M - 14) . ' Td (' . self::esc($tw) . ") Tj ET\n";
        }
        unset($p);

        // ---- armado del archivo ----
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (6 + 2 * $i) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($paginas as $i => $contenido) {
            $objs[5 + 2 * $i] = '<< /Length ' . strlen($contenido) . " >>\nstream\n" . $contenido . 'endstream';
            $objs[6 + 2 * $i] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::f($PW) . ' ' . self::f($PH)
                . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . (5 + 2 * $i) . ' 0 R >>';
        }
        ksort($objs);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $off = [];
        foreach ($objs as $n => $o) {
            $off[$n] = strlen($out);
            $out .= $n . " 0 obj\n" . $o . "\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        $out .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $out;
    }
}
