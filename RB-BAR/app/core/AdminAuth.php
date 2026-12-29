<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class AdminAuth
{
    private const SESSION_NAME = 'RB_BAR_ADMIN';
    private const IDLE_TIMEOUT = 1800;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', self::isHttps() ? '1' : '0');
        session_name(self::SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_cache_limiter('nocache');
        session_start();
    }

    public static function isAuthenticated(): bool
    {
        self::start();
        $adminId = filter_var($_SESSION['admin_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$adminId || $adminId < 1) {
            return false;
        }

        $lastActivity = (int) ($_SESSION['admin_last_activity'] ?? 0);
        if ($lastActivity < 1 || time() - $lastActivity > self::IDLE_TIMEOUT) {
            self::logout();
            return false;
        }

        $stmt = Database::connect()->prepare(
            'SELECT 1 FROM administradores WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $adminId]);
        if ($stmt->fetchColumn() === false) {
            self::logout();
            return false;
        }

        $_SESSION['admin_last_activity'] = time();
        return true;
    }

    public static function admin(): ?array
    {
        if (!self::isAuthenticated()) {
            return null;
        }

        return [
            'id' => (int) $_SESSION['admin_id'],
            'nombre' => (string) ($_SESSION['admin_name'] ?? ''),
            'usuario' => (string) ($_SESSION['admin_username'] ?? ''),
        ];
    }

    public static function establish(int $id, string $name, string $username): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION = [
            'admin_id' => $id,
            'admin_name' => $name,
            'admin_username' => $username,
            'admin_last_activity' => time(),
            'csrf_token' => bin2hex(random_bytes(32)),
        ];
    }

    public static function csrfToken(): string
    {
        self::start();
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        self::start();
        $expected = $_SESSION['csrf_token'] ?? null;
        $provided = $token ?? ($_POST['csrf_token'] ?? '');

        return is_string($expected)
            && is_string($provided)
            && $provided !== ''
            && hash_equals($expected, $provided);
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }

    private static function isHttps(): bool
    {
        return isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    }
}
