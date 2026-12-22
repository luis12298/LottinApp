<?php
session_start();
require_once __DIR__ . '/../models/CobroModel.php';

/**
 * Controlador de Cobros del mes (reporte de solo consulta).
 * Variable de sesión del login: IdUsuario.
 *
 * Acciones: catalogos / listar (mes = Y-m, grado = id o 0)
 */
class CobroController
{
    /** MODO DEPURACIÓN: true muestra el error real en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ((int) ($_SESSION['IdUsuario'] ?? 0) <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'catalogos' => self::responder(['success' => true] + CobroModel::catalogos()),
                'listar'    => self::listar(),
                default     => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[CobroController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function listar(): void
    {
        $mes = trim((string) ($_GET['mes'] ?? $_POST['mes'] ?? ''));
        if ($mes === '') {
            $mes = date('Y-m');
        }
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            throw new InvalidArgumentException('El mes no es válido.');
        }
        $data = CobroModel::listar($mes, (int) ($_GET['grado'] ?? $_POST['grado'] ?? 0));
        self::responder(['success' => true] + $data);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
CobroController::handle();
