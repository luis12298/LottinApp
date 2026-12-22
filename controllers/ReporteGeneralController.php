<?php
require_once __DIR__ . '/../models/ReporteGeneralModel.php';

class ReporteGeneralController
{
    private const DEBUG = true;

    private const VER       = ['ADMIN', 'GERENTE', 'CONSULTA'];

    private static function sesion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private static function idUsuario(): int
    {
        return (int) ($_SESSION['IdUsuario'] ?? 0);
    }
    private static function idEmpresa(): int
    {
        return (int) ($_SESSION['IdEmpresa'] ?? 0);
    }
    private static function rol(): string
    {
        return (string) ($_SESSION['rol'] ?? '');
    }

    private static function exigir(array $roles): void
    {
        if (!self::idUsuario() || !self::idEmpresa()) {
            self::responder(['success' => false, 'error' => 'Sesión no válida.'], 401);
        }
        if (!in_array(self::rol(), $roles, true)) {
            self::responder(['success' => false, 'error' => 'No tiene permiso para esta acción.'], 403);
        }
    }

    private static function responder(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    public static function procesarPeticion()
    {
        header('Content-Type: application/json; charset=utf-8');
        ini_set('display_errors', '0');
        date_default_timezone_set('America/Tegucigalpa');
        self::sesion();

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            switch ($action) {

                case 'inicio':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'empresa' => $_SESSION['empresa'] ?? '', 'hoy' => date('Y-m-d'), 'mes' => date('Y-m'), 'finMes' => date('Y-m-t')]);

                case 'filtros':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => ReporteGeneralModel::filtros(self::idEmpresa())]);

                case 'resumen':
                    self::exigir(self::VER);
                    self::responder(['success' => true, 'data' => ReporteGeneralModel::resumen(self::idEmpresa(), $_GET)]);

                case 'esperado':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ReporteGeneralModel::esperado(self::idEmpresa(), $_GET));

                case 'atrasados':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ReporteGeneralModel::atrasados(self::idEmpresa(), $_GET));

                case 'puntuales':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ReporteGeneralModel::puntuales(self::idEmpresa(), $_GET));

                case 'lotes':
                    self::exigir(self::VER);
                    self::responder(['success' => true] + ReporteGeneralModel::lotes(self::idEmpresa(), $_GET));

                default:
                    self::responder(['success' => false, 'error' => 'Acción no válida.'], 400);
            }
        } catch (InvalidArgumentException $e) {
            $c = (int) $e->getCode();
            self::responder(['success' => false, 'error' => $e->getMessage()], in_array($c, [403, 404], true) ? $c : 422);
        } catch (Throwable $e) {
            self::responder(['success' => false, 'error' => self::DEBUG ? $e->getMessage() : 'Error interno del servidor.'], 500);
        }
    }
}

ReporteGeneralController::procesarPeticion();
