<?php
require_once __DIR__ . '/../models/AuthModel.php';
require_once __DIR__ . '/../models/LogModel.php';

class AuthController {
    public function login() {
        if (isset($_SESSION['user'])) { header("Location: index.php?page=dashboard"); exit; }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF Token Invalid");
            }

            $model = new AuthModel();
            $user = $model->getUserByUsername(trim($_POST['username']));
            if ($user && password_verify($_POST['password'], $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_id'] = $user['id'] ?? null;

                // Catat log login berhasil
                LogModel::record(
                    $user['id'] ?? null,
                    $user['username'],
                    $user['role'],
                    'LOGIN',
                    'User berhasil masuk ke sistem'
                );

                header("Location: index.php?page=dashboard");
                exit;
            } else {
                // Catat log login gagal
                LogModel::record(
                    null,
                    trim($_POST['username']),
                    'unknown',
                    'LOGIN_GAGAL',
                    'Percobaan login gagal (username/password salah)'
                );
                $error = "Username atau Password salah!";
            }
        }
        include __DIR__ . '/../views/login.php';
    }

    public function logout() {
        if (session_status() == PHP_SESSION_NONE) session_start();

        // Catat log logout sebelum session dihancurkan
        if (isset($_SESSION['user'])) {
            LogModel::record(
                $_SESSION['user_id'] ?? null,
                $_SESSION['user'],
                $_SESSION['role'] ?? 'user',
                'LOGOUT',
                'User keluar dari sistem'
            );
        }

        session_destroy();
        header("Location: index.php?page=login");
        exit;
    }
}
?>