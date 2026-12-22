<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/CorreoService.php';

class ConfiguracionModel
{
    private const MORAS = [
        'NINGUNA' => 'Sin mora',
        'PORCENTAJE_CUOTA_MENSUAL' => '% sobre la cuota, por cada mes de atraso',
        'PORCENTAJE_SALDO_VENCIDO_MENSUAL' => '% sobre el saldo vencido, por cada mes de atraso',
        'PORCENTAJE_DIARIO' => '% sobre el saldo vencido, por cada día de atraso',
        'MONTO_FIJO' => 'Monto fijo por cuota atrasada',
    ];
    private const METODOS = ['SIN_INTERES' => 'Sin interés', 'PLANO' => 'Interés plano', 'FRANCES' => 'Saldo insoluto (cuota nivelada)'];
    private const FRECUENCIAS = ['SEMANAL' => 'Semanal', 'QUINCENAL' => 'Quincenal', 'MENSUAL' => 'Mensual', 'TRIMESTRAL' => 'Trimestral', 'SEMESTRAL' => 'Semestral', 'ANUAL' => 'Anual'];
    private const SEGURIDADES = ['ssl' => 'SSL (puerto 465)', 'tls' => 'TLS / STARTTLS (puerto 587)', '' => 'Sin cifrado'];
    private const MAX_LOGO = 2097152;

    private const PLANTILLAS = [
        'MOROSO_RECORDATORIO' => [
            'nombre' => 'Recordatorio de pago a clientes morosos',
            'uso' => 'Se usa en Morosos al enviar el mensaje al cliente.',
            'texto' => "{saludo}, {primer_nombre}. Le saludamos de {empresa}.\n\nLe recordamos que su contrato {contrato} ({inmueble}, {proyecto}) tiene {cuotas} con {dias} de atraso, por un total de {vencido}.\n\nPuede ponerse al día en nuestras oficinas o por transferencia, enviándonos su comprobante por este medio. Si ya realizó su pago, por favor ignore este mensaje.\n\n{contacto}\nGracias por su confianza.",
            'vars' => [
                '{saludo}' => 'Buenos días / tardes / noches',
                '{cliente}' => 'Nombre completo',
                '{primer_nombre}' => 'Primer nombre',
                '{empresa}' => 'Nombre de la empresa',
                '{telefono_empresa}' => 'Teléfonos de la empresa',
                '{contacto}' => 'Frase con el teléfono de contacto',
                '{contrato}' => 'N.º de contrato',
                '{inmueble}' => 'Lote o vivienda',
                '{proyecto}' => 'Proyecto',
                '{etapa}' => 'Etapa',
                '{cuotas}' => 'Cantidad de cuotas vencidas',
                '{dias}' => 'Días de atraso',
                '{vencido}' => 'Monto vencido',
                '{saldo}' => 'Saldo del contrato',
                '{ultimo_pago}' => 'Fecha del último pago',
                '{fecha}' => 'Fecha de hoy',
            ],
            'ejemplo' => [
                '{saludo}' => 'Buenas tardes',
                '{cliente}' => 'Juan Carlos Pérez',
                '{primer_nombre}' => 'Juan',
                '{empresa}' => '@empresa',
                '{telefono_empresa}' => '@telefonos',
                '{contacto}' => 'Para cualquier consulta, llámenos al @telefonos.',
                '{contrato}' => 'C-000012',
                '{inmueble}' => 'Lote N° B-14',
                '{proyecto}' => 'Residencial Los Pinos',
                '{etapa}' => 'Etapa 1',
                '{cuotas}' => '2 cuotas vencidas',
                '{dias}' => '45 días',
                '{vencido}' => 'L 8,500.00',
                '{saldo}' => 'L 120,000.00',
                '{ultimo_pago}' => '02/11/2026',
                '{fecha}' => '@hoy',
            ],
        ],
        'RECIBO_COMPARTIR' => [
            'nombre' => 'Mensaje al compartir un recibo',
            'uso' => 'Texto que acompaña al recibo cuando se comparte o se copia el mensaje.',
            'texto' => 'Buenas, adjunto enviamos su recibo {numero} por {monto} del contrato {contrato}. Gracias.',
            'vars' => ['{empresa}' => 'Nombre de la empresa', '{numero}' => 'N.º del recibo', '{monto}' => 'Monto del recibo', '{contrato}' => 'N.º de contrato'],
            'ejemplo' => ['{empresa}' => '@empresa', '{numero}' => 'A-000045', '{monto}' => 'L 3,200.00', '{contrato}' => 'C-000012'],
        ],
        'APARTADO_COMPARTIR' => [
            'nombre' => 'Mensaje al compartir un comprobante de apartado',
            'uso' => 'Texto que acompaña al comprobante de apartado.',
            'texto' => 'Buenas, adjunto enviamos su comprobante de apartado {numero} por {monto} de {inmueble}.{plazo} Gracias.',
            'vars' => ['{empresa}' => 'Nombre de la empresa', '{numero}' => 'N.º del apartado', '{monto}' => 'Monto apartado', '{inmueble}' => 'Lote o vivienda', '{plazo}' => 'Frase con la fecha límite (vacía si no hay)'],
            'ejemplo' => ['{empresa}' => '@empresa', '{numero}' => 'AP-000003', '{monto}' => 'L 5,000.00', '{inmueble}' => 'Lote N° B-14', '{plazo}' => ' Plazo para formalizar el contrato: 15/01/2027.'],
        ],
        'COMISION_COMPARTIR' => [
            'nombre' => 'Mensaje al compartir un pago de comisión',
            'uso' => 'Texto que acompaña al comprobante de pago de comisión.',
            'texto' => 'Buenas, adjunto enviamos su comprobante de pago de comisión {numero} por {monto}. Gracias.',
            'vars' => ['{empresa}' => 'Nombre de la empresa', '{numero}' => 'N.º del pago', '{monto}' => 'Monto pagado'],
            'ejemplo' => ['{empresa}' => '@empresa', '{numero}' => 'CP-000002', '{monto}' => 'L 2,500.00'],
        ],
        'PROVEEDOR_COMPARTIR' => [
            'nombre' => 'Mensaje al compartir un pago a proveedor',
            'uso' => 'Texto que acompaña al comprobante de pago a proveedor.',
            'texto' => 'Buenas, adjunto enviamos su comprobante de pago a proveedor {numero} por {monto}. Gracias.',
            'vars' => ['{empresa}' => 'Nombre de la empresa', '{numero}' => 'N.º del pago', '{monto}' => 'Monto pagado', '{proveedor}' => 'Nombre del proveedor'],
            'ejemplo' => ['{empresa}' => '@empresa', '{numero}' => 'PP-000004', '{monto}' => 'L 800.00', '{proveedor}' => 'Ferretería El Constructor'],
        ],
    ];

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function error(string $msg, int $code = 0): InvalidArgumentException
    {
        return new InvalidArgumentException($msg, $code);
    }

    private static function largo(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int) preg_match_all('/./us', $s);
    }

    private static function cortar(string $s, int $max): string
    {
        return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : substr($s, 0, $max);
    }

    private static function bitacora(PDO $pdo, int $idEmpresa, int $idUsuario, string $accion, string $tabla, int $idRegistro, string $detalle): void
    {
        try {
            $pdo->prepare('INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, :u, :a, :t, :r, :d, :ip)')
                ->execute([':e' => $idEmpresa, ':u' => $idUsuario, ':a' => $accion, ':t' => $tabla, ':r' => $idRegistro, ':d' => self::cortar($detalle, 500), ':ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
        } catch (Throwable $e) {
            error_log('[ConfiguracionModel] bitácora: ' . $e->getMessage());
        }
    }

    private static function dirLogo(): string
    {
        return __DIR__ . '/../images/empresa';
    }

    private static function rutaCorreo(): string
    {
        return __DIR__ . '/../config/correo.php';
    }

    private static function empresa(PDO $pdo, int $idEmpresa, bool $bloquear = false): array
    {
        $st = $pdo->prepare('SELECT IdEmpresa, Nombre, RazonSocial, RTN, Direccion, Telefonos, Correo, Logo FROM Empresa WHERE IdEmpresa = :e' . ($bloquear ? ' FOR UPDATE' : ''));
        $st->execute([':e' => $idEmpresa]);
        $e = $st->fetch();
        if (!$e) {
            throw self::error('Empresa no encontrada.', 404);
        }
        return $e;
    }

    private static function textoPlantilla(PDO $pdo, int $idEmpresa, string $codigo): array
    {
        $st = $pdo->prepare('SELECT Texto, updated_at FROM PlantillaMensaje WHERE IdEmpresa = :e AND Codigo = :c AND Activa = 1');
        $st->execute([':e' => $idEmpresa, ':c' => $codigo]);
        $f = $st->fetch();
        return $f && trim((string) $f['Texto']) !== '' ? $f : [];
    }

    public static function mensaje(int $idEmpresa, string $codigo, array $vars, string $respaldo): string
    {
        if (!isset(self::PLANTILLAS[$codigo])) {
            return $respaldo;
        }
        try {
            $pdo = self::pdo();
            $f = self::textoPlantilla($pdo, $idEmpresa, $codigo);
            if (!$f) {
                return $respaldo;
            }
            if (!isset($vars['{empresa}'])) {
                $vars['{empresa}'] = (string) self::empresa($pdo, $idEmpresa)['Nombre'];
            }
            $t = trim(strtr(str_replace(["\r\n", "\r"], "\n", (string) $f['Texto']), $vars));
            return $t !== '' ? $t : $respaldo;
        } catch (Throwable $e) {
            return $respaldo;
        }
    }

    private static function finanzasFila(array $f): array
    {
        return [
            'IdProyecto' => $f['IdProyecto'] === null ? 0 : (int) $f['IdProyecto'],
            'tipoMora' => $f['TipoCalculoMora'],
            'valorMora' => (float) $f['PorcentajeMora'],
            'diasGracia' => (int) $f['DiasGracia'],
            'tasa' => (float) $f['TasaInteresAnualDefecto'],
            'metodo' => $f['MetodoInteresDefecto'] === 'SALDO_INSOLUTO' ? 'FRANCES' : $f['MetodoInteresDefecto'],
            'frecuencia' => $f['FrecuenciaDefecto'],
            'cuotasMax' => $f['CuotasMaximas'] === null ? null : (int) $f['CuotasMaximas'],
            'primaMinPct' => (float) $f['PrimaMinimaPct'],
            'diasVenc' => (int) $f['DiasVencimientoCuota'],
            'abonoExtra' => (int) $f['PermiteAbonoExtra'] === 1,
            'desde' => $f['vigente_desde'],
        ];
    }

    private static function finanzasPorDefecto(): array
    {
        return [
            'IdProyecto' => 0,
            'tipoMora' => 'NINGUNA',
            'valorMora' => 0.0,
            'diasGracia' => 0,
            'tasa' => 0.0,
            'metodo' => 'SIN_INTERES',
            'frecuencia' => 'MENSUAL',
            'cuotasMax' => null,
            'primaMinPct' => 0.0,
            'diasVenc' => 0,
            'abonoExtra' => true,
            'desde' => null,
        ];
    }

    private static function estadoCorreo(): array
    {
        $ruta = self::rutaCorreo();
        $c = is_file($ruta) ? (include $ruta) : [];
        $c = is_array($c) ? $c : [];
        if (!isset($c['puerto']) && isset($c['port'])) {
            $c['puerto'] = $c['port'];
        }
        if (!isset($c['remitente_correo']) && isset($c['remitente'])) {
            $c['remitente_correo'] = $c['remitente'];
        }
        if (!isset($c['remitente_nombre']) && isset($c['nombre'])) {
            $c['remitente_nombre'] = $c['nombre'];
        }
        $seg = strtolower((string) ($c['seguridad'] ?? ''));
        return [
            'configurado' => !empty($c['host']) && !empty($c['remitente_correo']),
            'host' => (string) ($c['host'] ?? ''),
            'puerto' => (int) ($c['puerto'] ?? ($seg === 'ssl' ? 465 : 587)),
            'seguridad' => isset(self::SEGURIDADES[$seg]) ? $seg : '',
            'usuario' => (string) ($c['usuario'] ?? ''),
            'tieneClave' => !empty($c['clave']),
            'remitenteCorreo' => (string) ($c['remitente_correo'] ?? ''),
            'remitenteNombre' => (string) ($c['remitente_nombre'] ?? ''),
            'escribible' => is_file($ruta) ? is_writable($ruta) : is_writable(dirname($ruta)),
        ];
    }

    public static function obtener(int $idEmpresa, int $idUsuario = 0): array
    {
        $pdo = self::pdo();
        $emp = self::empresa($pdo, $idEmpresa);
        $st = $pdo->prepare('SELECT Correo FROM Usuario WHERE IdEmpresa = :e AND IdUsuario = :u');
        $st->execute([':e' => $idEmpresa, ':u' => $idUsuario]);
        $miCorreo = (string) $st->fetchColumn();

        $st = $pdo->prepare(
            'SELECT f.*, p.Nombre AS Proyecto FROM ConfiguracionFinanciera f LEFT JOIN Proyecto p ON p.IdEmpresa = f.IdEmpresa AND p.IdProyecto = f.IdProyecto
              WHERE f.IdEmpresa = :e ORDER BY f.IdProyecto IS NOT NULL, p.Nombre'
        );
        $st->execute([':e' => $idEmpresa]);
        $general = self::finanzasPorDefecto();
        $porProyecto = [];
        foreach ($st->fetchAll() as $f) {
            $fila = self::finanzasFila($f);
            if ($fila['IdProyecto'] === 0) {
                $general = $fila;
            } else {
                $fila['Proyecto'] = $f['Proyecto'];
                $porProyecto[] = $fila;
            }
        }
        $st = $pdo->prepare("SELECT IdProyecto, Nombre FROM Proyecto WHERE IdEmpresa = :e AND deleted_at IS NULL ORDER BY Nombre");
        $st->execute([':e' => $idEmpresa]);
        $proyectos = array_map(function ($p) {
            return ['IdProyecto' => (int) $p['IdProyecto'], 'Nombre' => $p['Nombre']];
        }, $st->fetchAll());

        $plantillas = [];
        foreach (self::PLANTILLAS as $codigo => $p) {
            $f = self::textoPlantilla($pdo, $idEmpresa, $codigo);
            $plantillas[] = [
                'codigo' => $codigo,
                'nombre' => $p['nombre'],
                'uso' => $p['uso'],
                'defecto' => $p['texto'],
                'texto' => $f ? (string) $f['Texto'] : $p['texto'],
                'personalizada' => $f && trim(str_replace("\r", '', (string) $f['Texto'])) !== trim(str_replace("\r", '', $p['texto'])),
                'actualizada' => $f ? $f['updated_at'] : null,
                'vars' => array_map(function ($k, $v) {
                    return ['var' => $k, 'desc' => $v];
                }, array_keys($p['vars']), array_values($p['vars'])),
            ];
        }

        $st = $pdo->prepare('SELECT PortalVendedores, PortalVendedoresPrecio, PortalVendedoresVaraMin FROM Empresa WHERE IdEmpresa = :e');
        $st->execute([':e' => $idEmpresa]);
        $pv = $st->fetch() ?: ['PortalVendedores' => 0, 'PortalVendedoresPrecio' => 1, 'PortalVendedoresVaraMin' => 0];

        return [
            'portal' => ['vendedores' => (bool) $pv['PortalVendedores'], 'precio' => (bool) $pv['PortalVendedoresPrecio'], 'varaMin' => (float) $pv['PortalVendedoresVaraMin']],
            'empresa' => [
                'Nombre' => $emp['Nombre'],
                'RazonSocial' => (string) $emp['RazonSocial'],
                'RTN' => (string) $emp['RTN'],
                'Direccion' => $emp['Direccion'],
                'Telefonos' => (string) $emp['Telefonos'],
                'Correo' => $emp['Correo'],
                'Logo' => (string) $emp['Logo'],
            ],
            'finanzas' => ['general' => $general, 'proyectos' => $porProyecto, 'catProyectos' => $proyectos],
            'plantillas' => $plantillas,
            'correo' => self::estadoCorreo(),
            'miCorreo' => $miCorreo,
            'catalogos' => [
                'moras' => self::MORAS,
                'metodos' => self::METODOS,
                'frecuencias' => self::FRECUENCIAS,
                'seguridades' => self::SEGURIDADES,
            ],
        ];
    }

    private static function rtn(string $s): ?string
    {
        $s = trim($s);
        if ($s === '') {
            return null;
        }
        $d = preg_replace('/[\s-]+/', '', $s);
        if (!preg_match('/^\d{14}$/', $d)) {
            throw self::error('El RTN debe tener 14 dígitos (ej.: 0801-1990-123456).');
        }
        return substr($d, 0, 4) . '-' . substr($d, 4, 4) . '-' . substr($d, 8, 6);
    }

    public static function guardarEmpresa(int $idEmpresa, int $idUsuario, array $d): array
    {
        $nombre = self::cortar(trim((string) ($d['nombre'] ?? '')), 100);
        $razon = self::cortar(trim((string) ($d['razon'] ?? '')), 150);
        $dir = self::cortar(trim((string) ($d['direccion'] ?? '')), 150);
        $tel = self::cortar(trim((string) ($d['telefonos'] ?? '')), 80);
        $correo = strtolower(self::cortar(trim((string) ($d['correo'] ?? '')), 150));
        if (self::largo($nombre) < 2) {
            throw self::error('Escriba el nombre de la empresa.');
        }
        if (self::largo($dir) < 3) {
            throw self::error('Escriba la dirección de la empresa.');
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw self::error('Escriba un correo válido para la empresa.');
        }
        if ($tel !== '' && !preg_match('/^[0-9+\-()\s,\/.]+$/', $tel)) {
            throw self::error('Los teléfonos solo pueden llevar números, espacios y los signos + - ( ) , /');
        }
        $rtn = self::rtn((string) ($d['rtn'] ?? ''));

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $antes = self::empresa($pdo, $idEmpresa, true);
            try {
                $pdo->prepare('UPDATE Empresa SET Nombre = :n, RazonSocial = :rs, RTN = :r, Direccion = :d, Telefonos = :t, Correo = :c WHERE IdEmpresa = :e')
                    ->execute([':n' => $nombre, ':rs' => $razon !== '' ? $razon : null, ':r' => $rtn, ':d' => $dir, ':t' => $tel !== '' ? $tel : null, ':c' => $correo, ':e' => $idEmpresa]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    throw self::error('Ya existe otra empresa registrada con ese RTN.');
                }
                throw $e;
            }
            $cambios = [];
            foreach (['Nombre' => $nombre, 'RazonSocial' => $razon, 'RTN' => (string) $rtn, 'Direccion' => $dir, 'Telefonos' => $tel, 'Correo' => $correo] as $k => $v) {
                if ((string) $antes[$k] !== (string) $v) {
                    $cambios[] = $k;
                }
            }
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_EMPRESA', 'Empresa', $idEmpresa, $cambios ? 'Cambió: ' . implode(', ', $cambios) : 'Sin cambios');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return ['nombre' => $nombre, 'rtn' => (string) $rtn];
    }

    public static function guardarPortal(int $idEmpresa, int $idUsuario, bool $vendedores, bool $precio, float $varaMin = 0.0): void
    {
        if ($varaMin < 0 || $varaMin > 9999999) {
            throw self::error('El precio mínimo por vara² no es válido.');
        }
        $pdo = self::pdo();
        self::empresa($pdo, $idEmpresa);
        $pdo->prepare('UPDATE Empresa SET PortalVendedores = :v, PortalVendedoresPrecio = :p, PortalVendedoresVaraMin = :m WHERE IdEmpresa = :e')
            ->execute([':v' => $vendedores ? 1 : 0, ':p' => $precio ? 1 : 0, ':m' => round($varaMin, 2), ':e' => $idEmpresa]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_PORTAL', 'Empresa', $idEmpresa, 'Portal de vendedores: ' . ($vendedores ? 'activado' : 'desactivado') . ' · precios ' . ($precio ? 'visibles' : 'ocultos') . ' · mínimo por vara² ' . number_format($varaMin, 2, '.', ''));
    }

    private static function nombreLogoSeguro(string $n): ?string
    {
        return preg_match('/^logo_\d+_[a-f0-9]{12}\.(png|jpg)$/', $n) ? $n : null;
    }

    private static function borrarLogoViejo(string $ruta): void
    {
        if (!preg_match('#^images/empresa/([^/]+)$#', $ruta, $m)) {
            return;
        }
        $n = self::nombreLogoSeguro($m[1]);
        if ($n !== null && is_file(self::dirLogo() . '/' . $n)) {
            @unlink(self::dirLogo() . '/' . $n);
        }
    }

    public static function subirLogo(int $idEmpresa, int $idUsuario, string $tmp): string
    {
        $tam = (int) @filesize($tmp);
        if ($tam <= 0 || $tam > self::MAX_LOGO) {
            throw self::error('El logo no puede pesar más de 2 MB.');
        }
        $info = @getimagesize($tmp);
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw self::error('El logo debe ser una imagen PNG o JPG.');
        }
        if ($info[0] < 40 || $info[1] < 40 || $info[0] > 4000 || $info[1] > 4000) {
            throw self::error('El logo debe medir entre 40 y 4000 píxeles por lado.');
        }
        $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        $dir = self::dirLogo();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta images/empresa.');
        }
        if (!is_writable($dir)) {
            throw new RuntimeException('La carpeta images/empresa no tiene permiso de escritura.');
        }
        $nombre = 'logo_' . $idEmpresa . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!@move_uploaded_file($tmp, $dir . '/' . $nombre) && !@copy($tmp, $dir . '/' . $nombre)) {
            throw new RuntimeException('No se pudo guardar el logo.');
        }
        @chmod($dir . '/' . $nombre, 0644);
        $ruta = 'images/empresa/' . $nombre;

        $pdo = self::pdo();
        try {
            $pdo->beginTransaction();
            $antes = (string) self::empresa($pdo, $idEmpresa, true)['Logo'];
            $pdo->prepare('UPDATE Empresa SET Logo = :l WHERE IdEmpresa = :e')->execute([':l' => $ruta, ':e' => $idEmpresa]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_LOGO', 'Empresa', $idEmpresa, 'Cambió el logo');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            @unlink($dir . '/' . $nombre);
            throw $e;
        }
        self::borrarLogoViejo($antes);
        return $ruta;
    }

    public static function quitarLogo(int $idEmpresa, int $idUsuario): void
    {
        $pdo = self::pdo();
        try {
            $pdo->beginTransaction();
            $antes = (string) self::empresa($pdo, $idEmpresa, true)['Logo'];
            if ($antes === '') {
                throw self::error('La empresa no tiene logo.');
            }
            $pdo->prepare('UPDATE Empresa SET Logo = NULL WHERE IdEmpresa = :e')->execute([':e' => $idEmpresa]);
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_LOGO_QUITAR', 'Empresa', $idEmpresa, 'Quitó el logo');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::borrarLogoViejo($antes);
    }

    private static function numero($v, string $campo, float $min, float $max, int $dec = 4): float
    {
        $s = str_replace(',', '', trim((string) $v));
        if ($s === '') {
            $s = '0';
        }
        if (!is_numeric($s)) {
            throw self::error($campo . ' no es un número válido.');
        }
        $n = round((float) $s, $dec);
        if ($n < $min || $n > $max) {
            throw self::error($campo . ' debe estar entre ' . $min . ' y ' . $max . '.');
        }
        return $n;
    }

    public static function guardarFinanzas(int $idEmpresa, int $idUsuario, int $idProyecto, array $d): void
    {
        $tipo = (string) ($d['tipoMora'] ?? '');
        if (!isset(self::MORAS[$tipo])) {
            throw self::error('Seleccione cómo se calcula la mora.');
        }
        $metodo = (string) ($d['metodo'] ?? '');
        if (!isset(self::METODOS[$metodo])) {
            throw self::error('Seleccione el método de interés por defecto.');
        }
        $frec = (string) ($d['frecuencia'] ?? '');
        if (!isset(self::FRECUENCIAS[$frec])) {
            throw self::error('Seleccione la frecuencia de cuotas por defecto.');
        }
        if ($tipo === 'NINGUNA') {
            $valor = 0.0;
        } elseif ($tipo === 'MONTO_FIJO') {
            $valor = self::numero($d['valorMora'] ?? 0, 'El monto fijo de mora', 0, 999.99, 2);
        } else {
            $valor = self::numero($d['valorMora'] ?? 0, 'El porcentaje de mora', 0, 100);
        }
        if ($tipo !== 'NINGUNA' && $valor <= 0) {
            throw self::error('Escriba el valor de la mora o elija "Sin mora".');
        }
        $gracia = (int) self::numero($d['diasGracia'] ?? 0, 'Los días de gracia', 0, 365, 0);
        $tasa = $metodo === 'SIN_INTERES' ? 0.0 : self::numero($d['tasa'] ?? 0, 'La tasa de interés anual', 0, 100);
        $prima = self::numero($d['primaMinPct'] ?? 0, 'La prima mínima', 0, 100);
        $venc = (int) self::numero($d['diasVenc'] ?? 0, 'Los días de vencimiento', 0, 365, 0);
        $cm = trim((string) ($d['cuotasMax'] ?? ''));
        $cuotasMax = $cm === '' ? null : (int) self::numero($cm, 'El máximo de cuotas', 1, 360, 0);
        $abono = !empty($d['abonoExtra']) ? 1 : 0;

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            if ($idProyecto > 0) {
                $st = $pdo->prepare('SELECT IdProyecto FROM Proyecto WHERE IdEmpresa = :e AND IdProyecto = :p AND deleted_at IS NULL');
                $st->execute([':e' => $idEmpresa, ':p' => $idProyecto]);
                if (!$st->fetch()) {
                    throw self::error('Proyecto no encontrado.', 404);
                }
            }
            $st = $pdo->prepare('SELECT IdConfigFin FROM ConfiguracionFinanciera WHERE IdEmpresa = :e AND ProyectoKey = :k FOR UPDATE');
            $st->execute([':e' => $idEmpresa, ':k' => $idProyecto]);
            $id = $st->fetchColumn();
            $p = [
                ':tm' => $tipo,
                ':pm' => $valor,
                ':dg' => $gracia,
                ':ta' => $tasa,
                ':me' => $metodo,
                ':fr' => $frec,
                ':cm' => $cuotasMax,
                ':pr' => $prima,
                ':dv' => $venc,
                ':ab' => $abono,
                ':vd' => date('Y-m-d'),
            ];
            if ($id) {
                $pdo->prepare(
                    'UPDATE ConfiguracionFinanciera SET TipoCalculoMora = :tm, PorcentajeMora = :pm, DiasGracia = :dg, TasaInteresAnualDefecto = :ta, MetodoInteresDefecto = :me,
                            FrecuenciaDefecto = :fr, CuotasMaximas = :cm, PrimaMinimaPct = :pr, DiasVencimientoCuota = :dv, PermiteAbonoExtra = :ab, vigente_desde = :vd
                      WHERE IdConfigFin = :id'
                )->execute($p + [':id' => (int) $id]);
            } else {
                $pdo->prepare(
                    'INSERT INTO ConfiguracionFinanciera (IdEmpresa, IdProyecto, TipoCalculoMora, PorcentajeMora, DiasGracia, TasaInteresAnualDefecto, MetodoInteresDefecto,
                            FrecuenciaDefecto, CuotasMaximas, PrimaMinimaPct, DiasVencimientoCuota, PermiteAbonoExtra, vigente_desde)
                     VALUES (:e, :ip, :tm, :pm, :dg, :ta, :me, :fr, :cm, :pr, :dv, :ab, :vd)'
                )->execute($p + [':e' => $idEmpresa, ':ip' => $idProyecto > 0 ? $idProyecto : null]);
                $id = (int) $pdo->lastInsertId();
            }
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_FINANZAS', 'ConfiguracionFinanciera', (int) $id, ($idProyecto > 0 ? 'Proyecto #' . $idProyecto : 'General') . ': mora ' . $tipo . ' ' . $valor . ', gracia ' . $gracia . ' días, ' . $metodo . ' ' . $tasa . '%, ' . $frec);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function quitarFinanzasProyecto(int $idEmpresa, int $idUsuario, int $idProyecto): void
    {
        if ($idProyecto <= 0) {
            throw self::error('La configuración general no se puede quitar.');
        }
        $pdo = self::pdo();
        $st = $pdo->prepare('DELETE FROM ConfiguracionFinanciera WHERE IdEmpresa = :e AND IdProyecto = :p');
        $st->execute([':e' => $idEmpresa, ':p' => $idProyecto]);
        if ($st->rowCount() === 0) {
            throw self::error('Ese proyecto no tiene configuración propia.', 404);
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_FINANZAS_QUITAR', 'ConfiguracionFinanciera', $idProyecto, 'Proyecto #' . $idProyecto . ' vuelve a usar la configuración general');
    }

    private static function plantillaCatalogo(string $codigo): array
    {
        if (!isset(self::PLANTILLAS[$codigo])) {
            throw self::error('Plantilla no encontrada.', 404);
        }
        return self::PLANTILLAS[$codigo];
    }

    private static function validarTexto(array $p, string $texto): string
    {
        $texto = trim(str_replace(["\r\n", "\r"], "\n", $texto));
        if (self::largo($texto) < 10) {
            throw self::error('El mensaje es demasiado corto.');
        }
        if (self::largo($texto) > 2000) {
            throw self::error('El mensaje no puede pasar de 2000 caracteres.');
        }
        preg_match_all('/\{[^{}\s]*\}/u', $texto, $m);
        $malas = array_values(array_unique(array_filter($m[0], function ($v) use ($p) {
            return !isset($p['vars'][$v]);
        })));
        if ($malas) {
            throw self::error('Variables que no existen en este mensaje: ' . implode(', ', $malas) . '. Use solo las que aparecen en la lista.');
        }
        return $texto;
    }

    public static function guardarPlantilla(int $idEmpresa, int $idUsuario, string $codigo, string $texto): void
    {
        $p = self::plantillaCatalogo($codigo);
        $texto = self::validarTexto($p, $texto);
        $pdo = self::pdo();
        $pdo->prepare(
            'INSERT INTO PlantillaMensaje (IdEmpresa, Codigo, Nombre, Texto, Activa) VALUES (:e, :c, :n, :t, 1)
             ON DUPLICATE KEY UPDATE Texto = VALUES(Texto), Nombre = VALUES(Nombre), Activa = 1'
        )->execute([':e' => $idEmpresa, ':c' => $codigo, ':n' => $p['nombre'], ':t' => $texto]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_MENSAJE', 'PlantillaMensaje', 0, 'Editó el mensaje ' . $codigo);
    }

    public static function restaurarPlantilla(int $idEmpresa, int $idUsuario, string $codigo): void
    {
        self::plantillaCatalogo($codigo);
        $pdo = self::pdo();
        $pdo->prepare('DELETE FROM PlantillaMensaje WHERE IdEmpresa = :e AND Codigo = :c')->execute([':e' => $idEmpresa, ':c' => $codigo]);
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_MENSAJE_RESTAURAR', 'PlantillaMensaje', 0, 'Restauró el mensaje original ' . $codigo);
    }

    public static function vistaPrevia(int $idEmpresa, string $codigo, string $texto): string
    {
        $p = self::plantillaCatalogo($codigo);
        $texto = self::validarTexto($p, $texto);
        $e = self::empresa(self::pdo(), $idEmpresa);
        $tel = trim((string) $e['Telefonos']) !== '' ? (string) $e['Telefonos'] : '2222-3333';
        $v = [];
        foreach ($p['ejemplo'] as $k => $x) {
            $v[$k] = str_replace(['@empresa', '@telefonos', '@hoy'], [(string) $e['Nombre'], $tel, date('d/m/Y')], $x);
        }
        return strtr($texto, $v);
    }

    public static function guardarCorreo(int $idUsuario, int $idEmpresa, array $d): void
    {
        $host = trim((string) ($d['host'] ?? ''));
        $seg = strtolower(trim((string) ($d['seguridad'] ?? '')));
        $usuario = trim((string) ($d['usuario'] ?? ''));
        $clave = (string) ($d['clave'] ?? '');
        $rem = strtolower(trim((string) ($d['remitenteCorreo'] ?? '')));
        $nombre = self::cortar(trim((string) ($d['remitenteNombre'] ?? '')), 80);
        $puerto = (int) ($d['puerto'] ?? 0);
        if ($host !== '') {
            if (!preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $host) || strlen($host) > 150) {
                throw self::error('El servidor SMTP no es válido (ej.: smtp.hostinger.com).');
            }
            if (!isset(self::SEGURIDADES[$seg])) {
                throw self::error('Seleccione el tipo de seguridad.');
            }
            if ($puerto < 1 || $puerto > 65535) {
                throw self::error('El puerto no es válido.');
            }
            if (!filter_var($rem, FILTER_VALIDATE_EMAIL)) {
                throw self::error('Escriba un correo remitente válido.');
            }
            if (strlen($usuario) > 150 || preg_match('/[\r\n]/', $usuario . $clave . $nombre)) {
                throw self::error('Usuario o clave no válidos.');
            }
        }

        $ruta = self::rutaCorreo();
        $actual = is_file($ruta) ? (include $ruta) : [];
        $actual = is_array($actual) ? $actual : [];
        if ($host !== '') {
            if ($clave === '') {
                $clave = (string) ($actual['clave'] ?? '');
            }
            if ($usuario !== '' && $clave === '') {
                throw self::error('Escriba la contraseña del correo.');
            }
            $cfg = [
                'host' => $host,
                'puerto' => $puerto,
                'seguridad' => $seg,
                'usuario' => $usuario,
                'clave' => $usuario === '' ? '' : $clave,
                'remitente_correo' => $rem,
                'remitente_nombre' => $nombre,
                'timeout' => (int) ($actual['timeout'] ?? 20),
            ];
            foreach (['verificar_ssl', 'cafile'] as $k) {
                if (array_key_exists($k, $actual)) {
                    $cfg[$k] = $actual[$k];
                }
            }
        } else {
            $cfg = ['remitente_nombre' => $nombre];
        }

        $dir = dirname($ruta);
        if (!is_writable($dir) || (is_file($ruta) && !is_writable($ruta))) {
            throw new RuntimeException('La carpeta config/ no tiene permiso de escritura. Dé permiso o edite config/correo.php a mano.');
        }
        $tmp = $dir . '/.correo_' . bin2hex(random_bytes(5)) . '.tmp';
        if (@file_put_contents($tmp, "<?php\nreturn " . var_export($cfg, true) . ";\n", LOCK_EX) === false) {
            throw new RuntimeException('No se pudo guardar la configuración de correo.');
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $ruta)) {
            @unlink($tmp);
            throw new RuntimeException('No se pudo guardar la configuración de correo.');
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($ruta, true);
        }
        self::bitacora(self::pdo(), $idEmpresa, $idUsuario, 'CONFIG_CORREO', 'Empresa', $idEmpresa, $host === '' ? 'Quitó el SMTP (usa el correo nativo del servidor)' : 'SMTP ' . $host . ':' . $puerto . ' ' . $seg . ', remitente ' . $rem);
    }

    public static function probarCorreo(int $idEmpresa, int $idUsuario, string $destino): string
    {
        $destino = strtolower(trim($destino));
        if (!filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            throw self::error('Escriba un correo de destino válido.');
        }
        $pdo = self::pdo();
        $emp = self::empresa($pdo, $idEmpresa);
        $nombre = htmlspecialchars((string) $emp['Nombre'], ENT_QUOTES, 'UTF-8');
        $hora = date('d/m/Y H:i');
        try {
            (new CorreoService())->enviar(
                [$destino],
                'Prueba de correo - ' . $emp['Nombre'],
                '<p>Este es un correo de prueba enviado desde el sistema de <b>' . $nombre . '</b> el ' . $hora . '.</p><p>Si lo recibió, el envío de recordatorios por correo funciona.</p>',
                'Este es un correo de prueba enviado desde el sistema de ' . $emp['Nombre'] . ' el ' . $hora . '. Si lo recibió, el envío de recordatorios por correo funciona.'
            );
        } catch (Throwable $e) {
            self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_CORREO_PRUEBA', 'Empresa', $idEmpresa, 'Falló la prueba a ' . $destino);
            throw self::error('No se pudo enviar: ' . self::cortar($e->getMessage(), 200));
        }
        self::bitacora($pdo, $idEmpresa, $idUsuario, 'CONFIG_CORREO_PRUEBA', 'Empresa', $idEmpresa, 'Prueba enviada a ' . $destino);
        return 'Correo de prueba enviado a ' . $destino . '. Revise su bandeja (y el spam).';
    }
}
