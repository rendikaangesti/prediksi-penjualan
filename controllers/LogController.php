<?php
require_once __DIR__ . '/../models/LogModel.php';

class LogController {
    public function index() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        
        // Cek apakah admin
        if (!isset($_SESSION['user']) || strtolower($_SESSION['role']) !== 'admin') {
            header("Location: index.php?page=dashboard");
            exit;
        }

        $logs = LogModel::getAllLogs();
        
        include __DIR__ . '/../views/includes/header.php';
        include __DIR__ . '/../views/includes/navbar.php';
        echo '<div class="d-flex" id="wrapper">';
        include __DIR__ . '/../views/includes/sidebar.php';
        echo '<div id="page-content-wrapper" class="w-100">';
        include __DIR__ . '/../views/logs.php';
        echo '</div></div>';
        include __DIR__ . '/../views/includes/footer.php';
        include __DIR__ . '/../views/includes/footer_scripts.php';
    }
}
?>
