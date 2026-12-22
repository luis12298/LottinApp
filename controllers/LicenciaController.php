<?php
session_start();
require_once __DIR__ . '/../models/LicenciaModel.php';

/**
 * Controlador de Licencia (lo usa login.php, antes de iniciar sesión, por eso no pide sesión).
 *  - estado   → ['success' => true, 'licencia' => ['permitido' => bool, 'estado' => 'Prueba|Activa|Vencida|...', 'mensaje' => '...']]
 *  - activar  (POST clave) → ['success' => true] o ['success' => false, 'error' => '...']
 */
class LicenciaController
{
    /** MODO DEPURACIÓN: true muestra el error real en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'estado'  => self::responder(['success' => true, 'licencia' => self::publico(LicenciaModel::estado())]),
                'activar' => self::activar(),
                default   => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[LicenciaController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function activar(): void
    {
        $clave = trim((string) ($_POST['clave'] ?? ''));
        if ($clave === '') {
            throw new InvalidArgumentException('Escriba la clave de licencia.');
        }
        self::responder(['success' => true, 'licencia' => self::publico(LicenciaModel::activar($clave))]);
    }

    /** Solo lo que necesita el login. */
    private static function publico(array $e): array
    {
        return ['permitido' => $e['permitido'], 'estado' => $e['estado'], 'mensaje' => $e['mensaje']];
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
LicenciaController::handle();
