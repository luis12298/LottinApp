<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
date_default_timezone_set('America/Tegucigalpa');
require_once __DIR__ . '/../models/RecordatorioModel.php';

$candado = fopen(sys_get_temp_dir() . '/recordatorios_cron.lock', 'c');
if (!$candado || !flock($candado, LOCK_EX | LOCK_NB)) {
    exit(0);
}
try {
    $r = RecordatorioModel::procesarPendientes();
    echo date('Y-m-d H:i:s') . ' enviados=' . $r['enviados'] . ' errores=' . $r['errores'] . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, date('Y-m-d H:i:s') . ' ' . $e->getMessage() . "\n");
    exit(1);
}
