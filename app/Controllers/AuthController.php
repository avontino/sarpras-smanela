<?php

class AuthController
{
    public function showLogin()
    {
        if (Auth::check()) {
            header('Location: ' . View::url('dashboard'));
            exit;
        }
        $db = Database::getInstance();
        $school = $db->fetch("SELECT * FROM school_configs LIMIT 1");
        View::render('auth/login', ['school' => $school], null);
    }

    public function login()
    {
        Auth::verifyCsrf();
        $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        $db = Database::getInstance();
        $user = $db->fetch("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1", [$email]);

        if ($user && password_verify($password, $user['password_hash'])) {
            Auth::login($user);
            View::flash('success', 'Selamat datang, ' . $user['name']);
            if ($user['role'] === 'staff') {
                header('Location: ' . View::url('scan'));
            } else {
                header('Location: ' . View::url('dashboard'));
            }
            exit;
        }

        View::flash('error', 'Email atau kata sandi salah.');
        header('Location: ' . View::url('login'));
        exit;
    }

    public function logout()
    {
        Auth::logout();
        header('Location: ' . View::url('login'));
        exit;
    }
}
