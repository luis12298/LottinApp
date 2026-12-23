<?php
$currentRoute = $currentRoute ?? 'dashboard';

// ─── Menú completo ─────────────────────────────────────────────────────────
$menu = [
    ['route' => 'inicio', 'icon' => 'fas fa-home', 'label' => 'Inicio'],
    ['route' => 'dashboard', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
    ['route' => 'cobros_mes', 'icon' => 'fa-solid fa-calendar-check', 'label' => 'Cobros del Mes'],

    ['route' => 'morosos', 'icon' => 'fa-solid fa-triangle-exclamation', 'label' => 'Morosos'],
    ['route' => 'recordatorio', 'icon' => 'fa-solid fa-bell', 'label' => 'Recordatorios'],
    ['route' => 'proyectos', 'icon' => 'fa-solid fa-building', 'label' => 'Proyectos'],
    ['route' => 'inmuebles', 'icon' => 'fa-solid fa-house', 'label' => 'Inmuebles'],
    ['route' => 'apartados', 'icon' => 'fa-solid fa-calendar-plus', 'label' => 'Apartados'],
    ['route' => 'clientes', 'icon' => 'fa-solid fa-users', 'label' => 'Clientes'],
    ['route' => 'plan_cuentas', 'icon' => 'fa-solid fa-sitemap', 'label' => 'Plan de Cuentas'],
    ['route' => 'caja_banco', 'icon' => 'fa-solid fa-wallet', 'label' => 'Caja y Bancos'],
    ['route' => 'ingresos_gastos', 'icon' => 'fa-solid fa-money-bill-wave', 'label' => 'Ingresos y Gastos'],
    ['route' => 'cuenta_pagar', 'icon' => 'fa-solid fa-file-invoice-dollar', 'label' => 'Cuenta por Pagar'],
    ['route' => 'acreedores', 'icon' => 'fa-solid fa-file-invoice-dollar', 'label' => 'Acreedores'],
    ['route' => 'cierre', 'icon' => 'fa-solid fa-scissors', 'label' => 'Cierre caja'],
    ['route' => 'conciliacion', 'icon' => 'fa-solid fa-file-invoice-dollar', 'label' => 'Conciliacion bancaria'],
    ['route' => 'estados_financieros', 'icon' => 'fa-solid fa-file-lines', 'label' => 'Estados financieros'],

    ['route' => 'contratos', 'icon' => 'fa-solid fa-file-contract', 'label' => 'Contratos'],
    ['route' => 'cobros', 'icon' => 'fa-solid fa-coins', 'label' => 'Cobros'],
    ['route' => 'cobrar_varios', 'icon' => 'fa-solid fa-user-friends', 'label' => 'Cobrar Varios'],

    ['route' => 'cobrar', 'icon' => 'fa-solid fa-hand-holding-dollar', 'label' => 'Pagos'],
    ['route' => 'estado_cuenta', 'icon' => 'fa-solid fa-book', 'label' => 'Estado de Cuenta'],
    ['route' => 'historial_pagos', 'icon' => 'fa-solid fa-clock-rotate-left', 'label' => 'Historial de Pagos'],
    ['route' => 'comision', 'icon' => 'fa-solid fa-percent', 'label' => 'Comisiones'],
    ['route' => 'calculadora', 'icon' => 'fa-solid fa-calculator', 'label' => 'Calculadora Financiera'],
    ['route' => 'numero_texto', 'icon' => 'fa-solid fa-font', 'label' => 'Número a Texto'],
    ['route' => 'reporte_pagos', 'icon' => 'fa-solid fa-file-invoice', 'label' => 'Reporte de Pagos'],

    ['route' => 'reporte_general', 'icon' => 'fa-solid fa-chart-line', 'label' => 'Reporte General'],
    [
        'route'    => 'usuario',    // ruta ficticia, nunca se navega
        'icon'     => 'fas fa-user-shield',
        'label'    => 'Usuarios',
        'dropdown' => true,
        'children' => [
            ['route' => 'usuarios', 'label' => 'Lista de usuarios'],
            ['route' => 'bitacora', 'label' => 'Bitácora'],
        ],
    ],
    ['route' => 'configuracion', 'icon' => 'fa-solid fa-cog', 'label' => 'Configuración'],
    ['route' => 'cai', 'icon' => 'fas fa-file-invoice', 'label' => 'CAI Rango autorizado'],


];

// ─── Accesos por rol ────────────────────────────────────────────────────────
$accesos = [
    'ADMIN'  => ['inicio', 'dashboard', 'cobros_mes', 'morosos', 'recordatorio', 'reporte_general', 'proyectos', 'inmuebles', 'apartados', 'clientes', 'plan_cuentas', 'comision', 'caja_banco', 'ingresos_gastos', 'cuenta_pagar', 'acreedores', 'cierre', 'conciliacion', 'estados_financieros', 'contratos', 'cobros', 'cobrar_varios', 'cobrar', 'estado_cuenta', 'historial_pagos', 'reporte_pagos', 'calculadora', 'numero_texto', 'usuario', 'configuracion', 'cai'],

];

$rol        = $_SESSION['rol'] ?? 'Cajero';
$rolAccesos = $accesos[$rol] ?? [];

$menuFiltrado = array_filter($menu, fn($item) => in_array($item['route'], $rolAccesos));

// ─── Secciones del sidebar ──────────────────────────────────────────────────
$secciones = [
    'Operaciones'      => ['dashboard', 'cobros_mes', 'morosos', 'recordatorio', 'reporte_general'],
    'Comercial' => ['proyectos', 'inmuebles', 'apartados', 'clientes', 'contratos'],
    'Facturación' => ['cobros', 'cobrar_varios', 'estado_cuenta', 'historial_pagos'],

    'Finanzas' => ['plan_cuentas', 'caja_banco', 'ingresos_gastos', 'cuenta_pagar', 'acreedores', 'comision', 'cierre', 'conciliacion', 'estados_financieros', 'reporte_pagos'],
    'Herramientas' => ['calculadora', 'numero_texto'],
    'Administración' => ['usuario', 'configuracion', 'cai'],
];

$menuOrganizado = [];
foreach ($secciones as $nombre => $routes) {
    $items = array_filter($menuFiltrado, fn($i) => in_array($i['route'], $routes));
    if (!empty($items)) {
        $menuOrganizado[$nombre] = array_values($items);
    }
}

$sectionKeys    = array_keys($menuOrganizado);
$lastSectionKey = end($sectionKeys);

// ─── Helpers de estado activo ───────────────────────────────────────────────

/**
 * Devuelve 'active' si algún hijo coincide con la ruta actual.
 * Ignora la ruta ficticia del padre.
 */
function isDropdownActive(array $item, string $currentRoute): string
{
    if (empty($item['dropdown'])) return '';

    foreach ($item['children'] as $child) {
        if ($child['route'] === $currentRoute) return 'active';
    }

    return '';
}

/**
 * Devuelve 'open' si el submenu debe estar abierto al cargar la página.
 */
function isSubmenuOpen(array $item, string $currentRoute): string
{
    return isDropdownActive($item, $currentRoute) ? 'open' : '';
}

/**
 * Devuelve 'active' si el sublink coincide exactamente con la ruta actual.
 */
function isChildActive(string $childRoute, string $currentRoute): string
{
    return $childRoute === $currentRoute ? 'active' : '';
}
