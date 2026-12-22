<?php
// Zona horaria de Honduras (UTC-6, sin horario de verano) para PHP
date_default_timezone_set('America/Tegucigalpa');

class Conexion
{

    private static $host = "localhost";
    private static $db   = "lottinapp_v2";
    private static $user = "root";
    private static $pass = "";

    private static $conexion = null;

    public static function conectar()
    {
        if (self::$conexion == null) {
            try {
                self::$conexion = new PDO("mysql:host=" . self::$host . ";dbname=" . self::$db, self::$user, self::$pass);
                self::$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                // Zona horaria de Honduras para MySQL: NOW() y CURDATE() de los procedimientos
                self::$conexion->exec("SET time_zone = '-06:00'");
            } catch (PDOException $e) {
                die("Error de conexión: " . $e->getMessage());
            }
        }
        return self::$conexion;
    }
}
