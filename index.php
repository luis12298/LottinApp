<?php
define('BASE_PATH', __DIR__);

require_once __DIR__ . '/config/auth.php';
require_once BASE_PATH . '/config/routes.php';
require_once BASE_PATH . '/config/helpers.php';

// PHP Desktop siempre sirve desde raíz
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($requestUri, '/');

// Quitar index.php de la URI si viene
if ($uri === 'index.php') {
    header('Location: /');
    exit;
}

if ($uri === '') {
    $uri = 'dashboard';
}

$routeParams = [];
$viewFile = resolveRoute($uri, $routeParams);

$isAjax = isset($_GET['ajax']) && $_GET['ajax'] === '1';

if ($isAjax) {
    header('Content-Type: text/html; charset=utf-8');
    if (file_exists($viewFile)) {
        include $viewFile;
    } else {
        http_response_code(404);
        echo "<div class='not-found'><h2>404</h2><p><code>{$viewFile}</code></p></div>";
    }
    exit;
}

$currentRoute = $uri;
include BASE_PATH . '/src/views/layout.php';
