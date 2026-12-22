<?php
require_once __DIR__ . '/../models/ReportesCajaModel.php';

$totalVentas = ReportesCajaModel::productosMasVendidosPorCaja(1);

echo '<pre>';
print_r($totalVentas);
echo '</pre>';
