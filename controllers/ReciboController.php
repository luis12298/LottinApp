<?php
session_start();
require_once __DIR__ . '/../models/ReciboModel.php';

/**
 * Controlador de Recibos (listado). Variable de sesión del login: IdUsuario.
 * Acción: listar (desde, hasta, texto, metodo, estado). Responde un ARREGLO de recibos.
 * Para reimprimir (recibo) y anular (anular) la vista usa PagoController.
 */
class ReciboController
{
    /** MODO DEPURACIÓN: true muestra el error real en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    private const METODOS = ['EFECTIVO', 'TRANSFERENCIA', 'DEPOSITO', 'TARJETA', 'CHEQUE'];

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
                'listar' => self::listar(),
                default  => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[ReciboController] ' . $e->getMessage());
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
        $desde  = self::fecha('desde', date('Y-m-01'));
        $hasta  = self::fecha('hasta', date('Y-m-d'));
        if ($desde > $hasta) {
            throw new InvalidArgumentException('La fecha "desde" no puede ser mayor que "hasta".');
        }
        $texto  = substr(trim((string) ($_GET['texto'] ?? $_POST['texto'] ?? '')), 0, 60);
        $metodo = strtoupper(trim((string) ($_GET['metodo'] ?? $_POST['metodo'] ?? '')));
        if ($metodo !== '' && !in_array($metodo, self::METODOS, true)) {
            $metodo = '';
        }
        $estado = strtoupper(trim((string) ($_GET['estado'] ?? $_POST['estado'] ?? '')));
        if (!in_array($estado, ['VALIDO', 'ANULADO'], true)) {
            $estado = '';
        }
        self::responder(ReciboModel::listar($desde, $hasta, $texto, $metodo, $estado));
    }

    private static function fecha(string $campo, string $porDefecto): string
    {
        $v = trim((string) ($_GET[$campo] ?? $_POST[$campo] ?? ''));
        if ($v === '') {
            return $porDefecto;
        }
        $d = DateTime::createFromFormat('Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            throw new InvalidArgumentException('Una de las fechas no es válida.');
        }
        return $v;
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
ReciboController::handle();
