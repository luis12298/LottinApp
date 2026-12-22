<?php
// TEST DE CONEXIÓN
require_once 'conexion.php'; // ajusta la ruta si es diferente

try {
    $con = Conexion::conectar();
    echo "✅ Conexión exitosa a MySQL!";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
