<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/AdminAuth.php';
require_once __DIR__ . '/../models/Administrador.php';

class AdminAuthController extends Controller
{
    private const GENERIC_ERROR = 'Usuario o contraseña incorrectos.';
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 900;
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function login(): void
    {
        AdminAuth::start();
        if (AdminAuth::isAuthenticated()) {
            $this->redirect('/admin/categorias');
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AdminAuth::verifyCsrf()) {
                http_response_code(403);
                $error = 'La solicitud expiró o no es válida. Recarga el formulario e inténtalo de nuevo.';
            } else {
                $lockedUntil = (int) ($_SESSION['admin_login_locked_until'] ?? 0);
                if ($lockedUntil > time()) {
                    http_response_code(429);
                    $error = self::GENERIC_ERROR;
                } else {
                    $usuarioInput = $_POST['usuario'] ?? '';
                    $passwordInput = $_POST['password'] ?? '';
                    $usuario = is_string($usuarioInput) ? trim($usuarioInput) : '';
                    $password = is_string($passwordInput) ? $passwordInput : '';
                    $administrador = (new Administrador())->buscarPorUsuario($usuario);
                    $hash = $administrador['password'] ?? self::DUMMY_HASH;
                    $passwordValida = password_verify($password, $hash);

                    if ($administrador !== null && $passwordValida) {
                        AdminAuth::establish(
                            (int) $administrador['id'],
                            $administrador['nombre'],
                            $administrador['usuario']
                        );
                        $this->redirect('/admin/categorias');
                    }

                    $attempts = (int) ($_SESSION['admin_login_attempts'] ?? 0) + 1;
                    if ($attempts >= self::MAX_ATTEMPTS) {
                        $_SESSION['admin_login_attempts'] = 0;
                        $_SESSION['admin_login_locked_until'] = time() + self::LOCK_SECONDS;
                        http_response_code(429);
                    } else {
                        $_SESSION['admin_login_attempts'] = $attempts;
                    }
                    $error = self::GENERIC_ERROR;
                }
            }
        }

        $this->view('auth/login', ['error' => $error]);
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Método no permitido.');
        }

        AdminAuth::logout();
        $this->redirect('/admin/login');
    }
}
