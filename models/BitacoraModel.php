<?php
require_once __DIR__ . '/../config/conexion.php';

class BitacoraModel
{
    private const POR_PAGINA = 50;
    private const MAX_EXPORT = 20000;

    private const MODULOS = [
        'Usuario' => 'Usuarios y sesiones',
        'Cliente' => 'Clientes',
        'Contrato' => 'Contratos',
        'Recibo' => 'Cobros y recibos',
        'Inmueble' => 'Lotes y viviendas',
        'Proyecto' => 'Proyectos',
        'Etapa' => 'Etapas',
        'CuentaContable' => 'Plan de cuentas',
        'CajaBanco' => 'Cajas y bancos',
        'MovimientoContable' => 'Ingresos y gastos',
        'Recordatorio' => 'Recordatorios',
        'Apartado' => 'Apartados',
        'Vendedor' => 'Vendedores',
        'ComisionVenta' => 'Comisiones',
        'PagoComision' => 'Pagos de comisión',
        'Proveedor' => 'Proveedores',
        'CuentaPagar' => 'Cuentas por pagar',
        'PagoProveedor' => 'Pagos a proveedores',
        'Empresa' => 'Configuración',
        'ConfiguracionFinanciera' => 'Configuración financiera',
        'PlantillaMensaje' => 'Mensajes',
        'Simulacion' => 'Simulaciones',
    ];

    private const ACCIONES = [
        'LOGIN' => 'Inició sesión',
        'LOGOUT' => 'Cerró sesión',
        'USUARIO_CREAR' => 'Creó un usuario',
        'USUARIO_EDITAR' => 'Editó un usuario',
        'USUARIO_CLAVE' => 'Restableció una contraseña',
        'USUARIO_ACTIVAR' => 'Activó un usuario',
        'USUARIO_DESACTIVAR' => 'Desactivó un usuario',
        'USUARIO_ELIMINAR' => 'Eliminó un usuario',
        'USUARIO_RESTAURAR' => 'Restauró un usuario',
        'CLIENTE_CREAR' => 'Creó un cliente',
        'CLIENTE_EDITAR' => 'Editó un cliente',
        'CLIENTE_ESTADO' => 'Cambió el estado de un cliente',
        'CONTRATO_CREAR' => 'Creó un contrato',
        'CONTRATO_CANCELAR' => 'Canceló un contrato',
        'CONTRATO_DOC_SUBIR' => 'Subió un documento de contrato',
        'CONTRATO_DOC_QUITAR' => 'Quitó un documento de contrato',
        'RECIBO_EMITIR' => 'Emitió un recibo',
        'RECIBO_ANULAR' => 'Anuló un recibo',
        'RECIBO_VOUCHER' => 'Adjuntó un voucher',
        'INMUEBLE_CREAR' => 'Creó un lote/vivienda',
        'INMUEBLE_EDITAR' => 'Editó un lote/vivienda',
        'INMUEBLE_ESTADO' => 'Cambió el estado de un lote/vivienda',
        'INMUEBLE_SERIE' => 'Creó lotes en serie',
        'PLANO_SUBIR' => 'Subió un plano',
        'PLANO_QUITAR' => 'Quitó un plano',
        'PLANO_ZONAS' => 'Editó zonas del plano',
        'PROYECTO_CREAR' => 'Creó un proyecto',
        'PROYECTO_EDITAR' => 'Editó un proyecto',
        'PROYECTO_ACTIVAR' => 'Activó un proyecto',
        'PROYECTO_INACTIVAR' => 'Inactivó un proyecto',
        'ETAPA_CREAR' => 'Creó una etapa',
        'ETAPA_EDITAR' => 'Editó una etapa',
        'ETAPA_ACTIVAR' => 'Activó una etapa',
        'ETAPA_INACTIVAR' => 'Inactivó una etapa',
        'CUENTA_CREAR' => 'Creó una cuenta contable',
        'CUENTA_EDITAR' => 'Editó una cuenta contable',
        'CUENTA_ACTIVAR' => 'Activó una cuenta contable',
        'CUENTA_INACTIVAR' => 'Inactivó una cuenta contable',
        'CUENTA_ELIMINAR' => 'Eliminó una cuenta contable',
        'CUENTA_RECLASIFICAR' => 'Reclasificó una cuenta contable',
        'CAJA_CREAR' => 'Creó una caja/banco',
        'CAJA_EDITAR' => 'Editó una caja/banco',
        'CAJA_ACTIVAR' => 'Activó una caja/banco',
        'CAJA_INACTIVAR' => 'Inactivó una caja/banco',
        'CAJA_ELIMINAR' => 'Eliminó una caja/banco',
        'MOVIMIENTO_CREAR' => 'Registró un ingreso/gasto',
        'MOVIMIENTO_EDITAR' => 'Editó un ingreso/gasto',
        'MOVIMIENTO_ANULAR' => 'Anuló un ingreso/gasto',
        'VENDEDOR_CREAR' => 'Creó un vendedor',
        'VENDEDOR_EDITAR' => 'Editó un vendedor',
        'VENDEDOR_ACTIVAR' => 'Activó un vendedor',
        'VENDEDOR_DESACTIVAR' => 'Desactivó un vendedor',
        'COMISION_CREAR' => 'Registró una comisión',
        'COMISION_ANULAR' => 'Anuló una comisión',
        'COMISION_PAGAR' => 'Pagó una comisión',
        'COMISION_PAGO_ANULAR' => 'Anuló un pago de comisión',
        'COMISION_VOUCHER' => 'Adjuntó un voucher de comisión',
        'PROVEEDOR_CREAR' => 'Creó un proveedor',
        'PROVEEDOR_EDITAR' => 'Editó un proveedor',
        'PROVEEDOR_ACTIVAR' => 'Activó un proveedor',
        'PROVEEDOR_DESACTIVAR' => 'Desactivó un proveedor',
        'CXP_CREAR' => 'Creó una cuenta por pagar',
        'CXP_EDITAR' => 'Editó una cuenta por pagar',
        'CXP_CERRAR' => 'Cerró una cuenta por pagar',
        'CXP_REABRIR' => 'Reabrió una cuenta por pagar',
        'CXP_ANULAR' => 'Anuló una cuenta por pagar',
        'CXP_PAGAR' => 'Pagó a un proveedor',
        'CXP_PAGO_ANULAR' => 'Anuló un pago a proveedor',
        'CXP_VOUCHER' => 'Adjuntó un voucher a proveedor',
        'CONFIG_EMPRESA' => 'Editó los datos de la empresa',
        'CONFIG_LOGO' => 'Cambió el logo',
        'CONFIG_LOGO_QUITAR' => 'Quitó el logo',
        'CONFIG_FINANZAS' => 'Editó la configuración financiera',
        'CONFIG_FINANZAS_QUITAR' => 'Quitó la configuración de un proyecto',
        'CONFIG_MENSAJE' => 'Editó un mensaje',
        'CONFIG_MENSAJE_RESTAURAR' => 'Restauró un mensaje original',
        'CONFIG_CORREO' => 'Editó la configuración de correo',
        'CONFIG_CORREO_PRUEBA' => 'Probó el envío de correo',
        'SIMULACION_CREAR' => 'Guardó una simulación',
        'SIMULACION_EDITAR' => 'Editó una simulación',
        'SIMULACION_ELIMINAR' => 'Eliminó una simulación',
        'APARTADO_CREAR' => 'Registró un apartado',
        'APARTADO_CANCELAR' => 'Canceló un apartado',
        'APARTADO_ANULAR' => 'Anuló un apartado',
        'APARTADO_APLICAR' => 'Aplicó un apartado a un contrato',
        'APARTADO_VOUCHER' => 'Adjuntó un voucher de apartado',
        'APARTADO_PLAZO' => 'Cambió el plazo de un apartado',
    ];

    private static function pdo(): PDO
    {
        return Conexion::conectar();
    }

    private static function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    private static function etiqueta(string $accion): string
    {
        if (isset(self::ACCIONES[$accion])) {
            return self::ACCIONES[$accion];
        }
        return ucfirst(strtolower(str_replace('_', ' ', $accion)));
    }

    private static function modulo(?string $tabla): string
    {
        return $tabla === null || $tabla === '' ? '—' : (self::MODULOS[$tabla] ?? $tabla);
    }

    public static function filtros(int $idEmpresa): array
    {
        $pdo = self::pdo();
        $st = $pdo->prepare('SELECT u.IdUsuario, u.Usuario, u.Nombre, u.Activo, u.deleted_at, r.NombreRol FROM Usuario u JOIN Rol r ON r.IdRol = u.IdRol WHERE u.IdEmpresa = :e ORDER BY u.deleted_at IS NOT NULL, u.Nombre');
        $st->execute([':e' => $idEmpresa]);
        $usuarios = array_map(function ($u) {
            $u['IdUsuario'] = (int) $u['IdUsuario'];
            $u['Eliminado'] = $u['deleted_at'] !== null;
            unset($u['deleted_at']);
            return $u;
        }, $st->fetchAll());
        $st = $pdo->prepare('SELECT DISTINCT Accion FROM Bitacora WHERE IdEmpresa = :e ORDER BY Accion');
        $st->execute([':e' => $idEmpresa]);
        $acciones = array_map(function ($a) {
            return ['Codigo' => $a, 'Etiqueta' => self::etiqueta($a)];
        }, $st->fetchAll(PDO::FETCH_COLUMN));
        $st = $pdo->prepare('SELECT DISTINCT Tabla FROM Bitacora WHERE IdEmpresa = :e AND Tabla IS NOT NULL ORDER BY Tabla');
        $st->execute([':e' => $idEmpresa]);
        $modulos = array_map(function ($t) {
            return ['Codigo' => $t, 'Etiqueta' => self::modulo($t)];
        }, $st->fetchAll(PDO::FETCH_COLUMN));
        return ['usuarios' => $usuarios, 'acciones' => $acciones, 'modulos' => $modulos];
    }

    private static function where(int $idEmpresa, array $f, array &$p): string
    {
        $hasta = isset($f['hasta']) && self::fechaValida((string) $f['hasta']) ? (string) $f['hasta'] : date('Y-m-d');
        $desde = isset($f['desde']) && self::fechaValida((string) $f['desde']) ? (string) $f['desde'] : date('Y-m-d', strtotime('-6 days'));
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha inicial no puede ser mayor que la final.');
        }
        $w = 'b.IdEmpresa = :e AND b.Fecha >= :d AND b.Fecha < :h';
        $p = [':e' => $idEmpresa, ':d' => $desde . ' 00:00:00', ':h' => date('Y-m-d', strtotime($hasta . ' +1 day')) . ' 00:00:00'];
        if ((int) ($f['usuario'] ?? 0) > 0) {
            $w .= ' AND b.IdUsuario = :u';
            $p[':u'] = (int) $f['usuario'];
        }
        if (($f['accion'] ?? '') !== '') {
            $w .= ' AND b.Accion = :a';
            $p[':a'] = (string) $f['accion'];
        }
        if (($f['modulo'] ?? '') !== '') {
            $w .= ' AND b.Tabla = :t';
            $p[':t'] = (string) $f['modulo'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $w .= ' AND (b.Detalle LIKE :q OR b.Ip LIKE :q OR b.IdRegistro = :qn)';
            $p[':q'] = '%' . addcslashes($q, '%_\\') . '%';
            $p[':qn'] = ctype_digit($q) ? (int) $q : -1;
        }
        return $w;
    }

    private const DESDE = 'FROM Bitacora b LEFT JOIN Usuario u ON u.IdEmpresa = b.IdEmpresa AND u.IdUsuario = b.IdUsuario';

    private static function fila(array $r): array
    {
        return [
            'IdBitacora' => (int) $r['IdBitacora'],
            'Fecha' => $r['Fecha'],
            'IdUsuario' => $r['IdUsuario'] === null ? null : (int) $r['IdUsuario'],
            'Usuario' => $r['Usuario'] ?? '—',
            'Nombre' => $r['Nombre'] ?? 'Desconocido',
            'Accion' => $r['Accion'],
            'AccionTxt' => self::etiqueta((string) $r['Accion']),
            'Modulo' => self::modulo($r['Tabla']),
            'IdRegistro' => $r['IdRegistro'] === null ? null : (int) $r['IdRegistro'],
            'Detalle' => $r['Detalle'],
            'Ip' => $r['Ip'],
        ];
    }

    public static function listar(int $idEmpresa, array $f): array
    {
        $pdo = self::pdo();
        $p = [];
        $w = self::where($idEmpresa, $f, $p);

        $st = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(b.Accion = 'LOGIN'), 0) logins, COUNT(DISTINCT b.IdUsuario) usuarios, MIN(b.Fecha) primero, MAX(b.Fecha) ultimo " . self::DESDE . " WHERE $w");
        $st->execute($p);
        $t = $st->fetch();

        $st = $pdo->prepare("SELECT b.Tabla, COUNT(*) n " . self::DESDE . " WHERE $w AND b.Tabla IS NOT NULL GROUP BY b.Tabla ORDER BY n DESC");
        $st->execute($p);
        $porModulo = array_map(function ($m) {
            return ['Codigo' => $m['Tabla'], 'Etiqueta' => self::modulo($m['Tabla']), 'N' => (int) $m['n']];
        }, $st->fetchAll());

        $porUsuario = [];
        if ((int) ($f['usuario'] ?? 0) === 0) {
            $st = $pdo->prepare("SELECT b.IdUsuario, u.Nombre, COUNT(*) n " . self::DESDE . " WHERE $w AND b.IdUsuario IS NOT NULL GROUP BY b.IdUsuario, u.Nombre ORDER BY n DESC LIMIT 8");
            $st->execute($p);
            $porUsuario = array_map(function ($m) {
                return ['IdUsuario' => (int) $m['IdUsuario'], 'Nombre' => $m['Nombre'] ?? 'Desconocido', 'N' => (int) $m['n']];
            }, $st->fetchAll());
        }

        $total = (int) $t['n'];
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min($paginas, max(1, (int) ($f['pagina'] ?? 1)));
        $st = $pdo->prepare("SELECT b.IdBitacora, b.Fecha, b.IdUsuario, u.Usuario, u.Nombre, b.Accion, b.Tabla, b.IdRegistro, b.Detalle, b.Ip " . self::DESDE .
            " WHERE $w ORDER BY b.IdBitacora DESC LIMIT " . self::POR_PAGINA . ' OFFSET ' . (($pagina - 1) * self::POR_PAGINA));
        $st->execute($p);

        $perfil = null;
        if ((int) ($f['usuario'] ?? 0) > 0) {
            $s2 = $pdo->prepare('SELECT u.Usuario, u.Nombre, u.Correo, u.Activo, u.UltimoAcceso, u.deleted_at, r.NombreRol FROM Usuario u JOIN Rol r ON r.IdRol = u.IdRol WHERE u.IdEmpresa = :e AND u.IdUsuario = :u');
            $s2->execute([':e' => $idEmpresa, ':u' => (int) $f['usuario']]);
            $perfil = $s2->fetch() ?: null;
            if ($perfil) {
                $perfil['Activo'] = (int) $perfil['Activo'];
                $perfil['Eliminado'] = $perfil['deleted_at'] !== null;
                unset($perfil['deleted_at']);
                $s3 = $pdo->prepare("SELECT Ip, Fecha FROM Bitacora WHERE IdEmpresa = :e AND IdUsuario = :u AND Accion = 'LOGIN' ORDER BY IdBitacora DESC LIMIT 1");
                $s3->execute([':e' => $idEmpresa, ':u' => (int) $f['usuario']]);
                $perfil['UltimoLogin'] = $s3->fetch() ?: null;
            }
        }

        return [
            'data' => array_map([self::class, 'fila'], $st->fetchAll()),
            'resumen' => ['Eventos' => $total, 'Logins' => (int) $t['logins'], 'Usuarios' => (int) $t['usuarios'], 'Primero' => $t['primero'], 'Ultimo' => $t['ultimo'], 'PorModulo' => $porModulo, 'PorUsuario' => $porUsuario],
            'perfil' => $perfil,
            'desde' => substr($p[':d'], 0, 10),
            'hasta' => date('Y-m-d', strtotime(substr($p[':h'], 0, 10) . ' -1 day')),
            'pagina' => $pagina,
            'paginas' => $paginas,
            'registros' => $total,
        ];
    }

    public static function exportar(int $idEmpresa, array $f): array
    {
        $p = [];
        $w = self::where($idEmpresa, $f, $p);
        $st = self::pdo()->prepare("SELECT b.IdBitacora, b.Fecha, b.IdUsuario, u.Usuario, u.Nombre, b.Accion, b.Tabla, b.IdRegistro, b.Detalle, b.Ip " . self::DESDE .
            " WHERE $w ORDER BY b.IdBitacora DESC LIMIT " . self::MAX_EXPORT);
        $st->execute($p);
        return array_map([self::class, 'fila'], $st->fetchAll());
    }
}
