<?php

class Auth
{
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
        }
    }

    public static function user()
    {
        return isset($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function check()
    {
        return self::user() !== null;
    }

    public static function login($userRow)
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $userRow['id'],
            'name' => $userRow['name'],
            'email' => $userRow['email'],
            'role' => $userRow['role'],
            'unit_name' => $userRow['unit_name'],
        ];
    }

    public static function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function hasRole($roles)
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        return in_array($user['role'], $roles, true);
    }

    public static function requireLogin()
    {
        if (!self::check()) {
            header('Location: ' . View::url('login'));
            exit;
        }
    }

    public static function requireRole($roles)
    {
        self::requireLogin();
        if (!self::hasRole($roles)) {
            View::flash('error', 'Anda tidak memiliki hak akses untuk halaman tersebut.');
            header('Location: ' . View::url('dashboard'));
            exit;
        }
    }

    public static function csrfToken()
    {
        return isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';
    }

    public static function verifyCsrf()
    {
        $token = isset($_POST['_csrf']) ? $_POST['_csrf'] : '';
        if (!hash_equals(self::csrfToken(), $token)) {
            http_response_code(403);
            die('Sesi form tidak valid (CSRF mismatch). Silakan muat ulang halaman.');
        }
    }
}
