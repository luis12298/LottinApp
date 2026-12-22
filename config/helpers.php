<?php

/**
 * Devuelve 'active' si la ruta actual coincide con la dada.
 */
function activeRoute(string $route, string $currentRoute): string
{
    return $route === $currentRoute ? 'active' : '';
}

/**
 * Escapa HTML de forma segura.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
