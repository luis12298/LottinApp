<?php

/**
 * routes.php
 * Resuelve una URI a un archivo de vista.
 *
 * @param  string $uri         URI limpia (sin base path ni query string)
 * @param  array  &$params     Parámetros dinámicos extraídos (ej: id)
 * @return string              Ruta absoluta al archivo de vista
 */
function resolveRoute(string $uri, array &$params): string
{
    $base = BASE_PATH . '/src/views';

    // Rutas estáticas
    $static = [
        ''              => $base . '/dashboard/dashboard.php',
        'dashboard'     => $base . '/dashboard/dashboard.php',
        'cobros_mes'   => $base . '/cobros_mes/cobros_mes.php',
        'morosos'      => $base . '/morosos/morosos.php',
        'recordatorio' => $base . '/recordatorio/recordatorio.php',
        'inicio' => $base . '/inicio/inicio.php',
        'proyectos' => $base . '/proyectos/proyectos.php',
        'inmuebles' => $base . '/inmuebles/inmuebles.php',
        'clientes' => $base . '/clientes/clientes.php',
        'plan_cuentas' => $base . '/plan_cuentas/plan_cuentas.php',
        'caja_banco' => $base . '/caja_banco/caja_banco.php',
        'ingresos_gastos' => $base . '/ingresos_gastos/ingresos_gastos.php',
        'estados_financieros' => $base . '/estados_financieros/estados_financieros.php',
        'cuenta_pagar' => $base . '/cuenta_pagar/cuenta_pagar.php',
        'contratos' => $base . '/contratos/contratos.php',
        'cobros' => $base . '/cobros/cobros.php',
        'cobrar' => $base . '/pagos/cobrar.php',
        'cobrar_varios' => $base . '/pagos/cobrar_varios.php',
        'estado_cuenta' => $base . '/pagos/estado_cuenta.php',
        'historial_pagos' => $base . '/historial/historial_pagos.php',
        'usuarios' => $base . '/usuarios/usuarios.php',
        'bitacora' => $base . '/bitacora/bitacora.php',
        'apartados' => $base . '/reservaciones/apartados.php',
        'comision' => $base . '/comisiones/comisiones.php',
        'configuracion' => $base . '/configuracion/configuracion.php',
        'calculadora' => $base . '/calculadora/calculadora.php',
        'numero_texto' => $base . '/numero_texto/numero_texto.php',
        'reporte_pagos' => $base . '/reportes/reporte_pagos.php',
        'reporte_general' => $base . '/reportes/reporte_general.php',
        'cai' => $base . '/cai/cai.php',
        'reclamos' => $base . '/reclamos/reclamos.php',
        'acreedores' => $base . '/acreedores/acreedores.php',
        'cierre' => $base . '/cierre/cierre.php',
        'conciliacion' => $base . '/conciliacion/conciliacion.php',
    ];

    if (isset($static[$uri])) {
        return $static[$uri];
    }
    if (preg_match('#^([a-z_]+)/(editar|ver|eliminar)/(\d+)$#', $uri, $m)) {
        $params['modulo'] = $m[1];
        $params['accion'] = $m[2];
        $params['id']     = (int) $m[3];

        $file = "$base/{$m[1]}/{$m[2]}.php";
        return file_exists($file) ? $file : "$base/404.php";
    }

    /* ── 3. Rutas con slug string  (ej: productos/categoria/bebidas) ─────── */
    if (preg_match('#^([a-z_]+)/([a-z_]+)/([a-z0-9_-]+)$#', $uri, $m)) {
        $params['modulo'] = $m[1];
        $params['accion'] = $m[2];
        $params['slug']   = $m[3];

        $file = "$base/{$m[1]}/{$m[2]}.php";
        return file_exists($file) ? $file : "$base/404.php";
    }

    /* ── 4. 404 ─────────────────────────────────────────────────────────── */
    return "$base/404.php";
}
