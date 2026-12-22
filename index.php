<?php
session_set_cookie_params(['httponly' => true]);
if (session_status() == PHP_SESSION_NONE) session_start();

require_once 'controllers/AuthController.php';
require_once 'controllers/PrediksiController.php';
require_once 'controllers/DashboardController.php';
require_once 'controllers/CrudController.php';
require_once 'controllers/UserController.php';
require_once 'controllers/LogController.php';

$authController = new AuthController();
$prediksiController = new PrediksiController();
$dashboardController = new DashboardController();
$crudController = new CrudController();
$userController = new UserController();
$logController = new LogController();

$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';

switch ($page) {
    case 'login': 
        $authController->login(); 
        break;
    case 'logout': 
        $authController->logout(); 
        break;
    case 'dashboard': 
        $dashboardController->index(); 
        break;
    case 'prediksi': 
        $prediksiController->prediksiPage(); 
        break;
    case 'crud': 
        if ($action == 'delete') {
            $crudController->delete();
        } elseif ($action == 'edit') {
            $crudController->edit();
        } else {
            $crudController->index(); // Menangani index (tambah) dan post update
        }
        break;
    case 'users': 
        if ($action == 'delete') {
            $userController->delete();
        } elseif ($action == 'edit') {
            $userController->edit();
        } else {
            $userController->index();
        }
        break;
    case 'run_python': 
        $prediksiController->triggerPython(); 
        break;
    case 'logs':
        $logController->index();
        break;
    case 'log_action':
        // Endpoint AJAX: catat aksi dari JavaScript (misal: unduh laporan)
        if (session_status() == PHP_SESSION_NONE) session_start();
        if (isset($_SESSION['user'])) {
            require_once 'models/LogModel.php';
            $aksi = htmlspecialchars($_POST['action'] ?? 'UNKNOWN');
            $desc = htmlspecialchars($_POST['description'] ?? '');
            LogModel::record(
                $_SESSION['user_id'] ?? null,
                $_SESSION['user'],
                $_SESSION['role'] ?? 'user',
                $aksi,
                $desc
            );
        }
        echo json_encode(['status' => 'ok']);
        exit;
    default: 
        $dashboardController->index(); 
        break;
}
?>