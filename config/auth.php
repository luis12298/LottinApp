<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$publicRoutes = ['login', 'logout'];

$requestUri   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// ✅ Fix: calcular baseUrl correctamente
$scriptDir    = dirname($_SERVER['SCRIPT_NAME']);
$baseUrl      = ($scriptDir === '/' || $scriptDir === '\\') ? '' : rtrim($scriptDir, '/');

$uri          = trim(substr($requestUri, strlen($baseUrl)), '/');
$firstSegment = explode('/', $uri)[0] ?: 'dashboard';

$isPublic = in_array($firstSegment, $publicRoutes);

if (!$isPublic && empty($_SESSION['IdUsuario'])) {
    header('Location: ' . $baseUrl . '/login');
    exit;
}

// ✅ Si la ruta ES login, incluir el archivo directamente
if ($firstSegment === 'login') {
    include BASE_PATH . '/src/views/auth/login.php'; // ← tu ruta real
    exit;
}
