<?php
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/LogModel.php';

class UserController {
    private function checkAuth() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        
        if (!isset($_SESSION['user'])) { 
            header("Location: index.php?page=login"); 
            exit; 
        }
        
        // KUNCI AKSES BILA BUKAN ADMIN
        if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') { 
            echo "<script>
                alert('Akses Ditolak! Anda masuk sebagai Staff dan tidak memiliki izin untuk halaman Manajemen User.');
                window.location.href = 'index.php?page=dashboard';
            </script>";
            exit; 
        }
    }

    private function currentUser() {
        return [
            'id'       => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['user'] ?? 'unknown',
            'role'     => $_SESSION['role'] ?? 'admin',
        ];
    }

    public function index() {
        $this->checkAuth();
        $model = new UserModel();
        $u = $this->currentUser();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF Token Invalid");
            }
            $_POST['username'] = htmlspecialchars(trim($_POST['username']));
            $_POST['role'] = htmlspecialchars(trim($_POST['role']));
            $model->insertUser($_POST);
            LogModel::record($u['id'], $u['username'], $u['role'], 'TAMBAH_USER',
                "Menambah user baru: Username={$_POST['username']}, Role={$_POST['role']}"
            );
            header("Location: index.php?page=users");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF Token Invalid");
            }
            $_POST['username'] = htmlspecialchars(trim($_POST['username']));
            $_POST['role'] = htmlspecialchars(trim($_POST['role']));
            $model->updateUser($_POST);
            LogModel::record($u['id'], $u['username'], $u['role'], 'EDIT_USER',
                "Mengedit user ID={$_POST['id']}: Username={$_POST['username']}, Role={$_POST['role']}"
            );
            header("Location: index.php?page=users");
            exit;
        }

        $dataUsers = $model->getAllUsers();

        include __DIR__ . '/../views/includes/header.php';
        include __DIR__ . '/../views/includes/navbar.php';
        echo '<div class="d-flex" id="wrapper">';
        include __DIR__ . '/../views/includes/sidebar.php';
        echo '<div id="page-content-wrapper" class="w-100">';
        include __DIR__ . '/../views/users.php';
        echo '</div></div>';
        include __DIR__ . '/../views/includes/footer.php';
        include __DIR__ . '/../views/includes/footer_scripts.php';
    }

    public function edit() {
        $this->checkAuth();
        $model = new UserModel();
        
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        $dataEdit = $model->getUserById($_GET['id']);
        $dataUsers = $model->getAllUsers();

        include __DIR__ . '/../views/includes/header.php';
        include __DIR__ . '/../views/includes/navbar.php';
        echo '<div class="d-flex" id="wrapper">';
        include __DIR__ . '/../views/includes/sidebar.php';
        echo '<div id="page-content-wrapper" class="w-100">';
        include __DIR__ . '/../views/users.php';
        echo '</div></div>';
        include __DIR__ . '/../views/includes/footer.php';
        include __DIR__ . '/../views/includes/footer_scripts.php';
    }

    public function delete() {
        $this->checkAuth();
        $u = $this->currentUser();
        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $model = new UserModel();
            // Ambil info user yang akan dihapus untuk detail log
            $targetUser = $model->getUserById($id);
            $targetName = $targetUser['username'] ?? "ID=$id";
            $model->deleteUser($id);
            LogModel::record($u['id'], $u['username'], $u['role'], 'HAPUS_USER',
                "Menghapus user: $targetName"
            );
        }
        header("Location: index.php?page=users");
        exit;
    }
}
?>