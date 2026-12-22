<?php
require_once __DIR__ . '/../models/AuthModel.php';

class AuthController
{
    public static function procesarPeticion()
    {
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        try {
            switch ($action) {
                case 'auth':
                    $usuario    = trim($_POST['usuario'] ?? '');
                    $contrasena = $_POST['contrasena'] ?? '';

                    if ($usuario === '' || $contrasena === '') {
                        echo json_encode(['ok' => false, 'msg' => 'Campos requeridos.']);
                        exit;
                    }

                    echo json_encode(AuthModel::login($usuario, (string) $contrasena), JSON_UNESCAPED_UNICODE);
                    exit;

                case 'proyecto':
                    $idProyecto = (int) ($_POST['idProyecto'] ?? 0);

                    if ($idProyecto <= 0) {
                        echo json_encode(['ok' => false, 'msg' => 'Seleccione un proyecto.']);
                        exit;
                    }

                    echo json_encode(AuthModel::elegirProyecto($idProyecto), JSON_UNESCAPED_UNICODE);
                    exit;

                case 'logout':
                    AuthModel::logout();
                    echo json_encode(['ok' => true]);
                    exit;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no válida.']);
                    break;
            }
        } catch (Throwable $e) {
            error_log('[AuthController] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Error del servidor, intente de nuevo.']);
        }
    }
}
AuthController::procesarPeticion();
