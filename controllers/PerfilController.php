<?php
session_start();
require_once __DIR__ . '/../models/PerfilModel.php';

/**
 * Controlador de Editar perfil. Siempre trabaja sobre el usuario de la sesión (IdUsuario):
 * nadie puede editar el perfil de otro desde aquí.
 * Acciones: obtener / validarUsuario / actualizar
 */
class PerfilController
{
    /** MODO DEPURACIÓN: true muestra el error real en el mensaje. Ponlo en false en producción. */
    private const DEBUG = true;

    public static function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = (int) ($_SESSION['IdUsuario'] ?? 0);
        if ($id <= 0) {
            http_response_code(401);
            self::responder(['success' => false, 'error' => 'Sesión no iniciada.']);
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            match ($action) {
                'obtener'         => self::obtener($id),
                'validarUsuario'  => self::validarUsuario($id),
                'actualizar'      => self::actualizar($id),
                default           => self::responder(['success' => false, 'error' => 'Acción no válida.']),
            };
        } catch (InvalidArgumentException $e) {
            self::responder(['success' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('[PerfilController] ' . $e->getMessage());
            http_response_code(500);
            self::responder([
                'success' => false,
                'error'   => self::DEBUG
                    ? 'Error interno: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                    : 'Error interno del servidor.',
            ]);
        }
    }

    private static function obtener(int $id): void
    {
        $u = PerfilModel::obtener($id);
        if (!$u) {
            throw new InvalidArgumentException('Usuario no encontrado.');
        }
        self::responder(['success' => true, 'data' => $u]);
    }

    private static function validarUsuario(int $id): void
    {
        $usuario = trim((string) ($_GET['usuario'] ?? $_POST['usuario'] ?? ''));
        self::responder(['success' => true, 'valid' => PerfilModel::usuarioDisponible($usuario, $id)]);
    }

    private static function actualizar(int $id): void
    {
        $nombre  = trim((string) ($_POST['nombre'] ?? ''));
        $usuario = trim((string) ($_POST['usuario'] ?? ''));
        $clave   = (string) ($_POST['clave'] ?? '');
        $clave2  = (string) ($_POST['clave2'] ?? '');

        if ($nombre === '' || PerfilModel::largo($nombre) > 100) {
            throw new InvalidArgumentException('Escriba su nombre (máximo 100 caracteres).');
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) {
            throw new InvalidArgumentException('El usuario debe tener de 3 a 50 caracteres: letras, números, punto, guion o guion bajo, sin espacios.');
        }
        if ($clave !== '') {
            if (PerfilModel::largo($clave) < 4 || PerfilModel::largo($clave) > 50) {
                throw new InvalidArgumentException('La clave debe tener de 4 a 50 caracteres.');
            }
            if ($clave !== $clave2) {
                throw new InvalidArgumentException('Las claves no coinciden.');
            }
        }

        $u = PerfilModel::actualizar($id, $nombre, $usuario, $clave);

        // La sesión queda con los datos nuevos (el menú y los recibos muestran estos nombres)
        $_SESSION['nombre']  = $u['nombre'];
        $_SESSION['usuario'] = $u['usuario'];

        self::responder(['success' => true, 'data' => $u]);
    }

    private static function responder(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
PerfilController::handle();
