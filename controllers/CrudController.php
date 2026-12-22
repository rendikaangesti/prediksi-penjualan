<?php
require_once __DIR__ . '/../models/PenjualanModel.php';
require_once __DIR__ . '/../models/LogModel.php';

class CrudController {
    private function checkAuth() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user'])) { 
            header("Location: index.php?page=login"); 
            exit; 
        }
    }

    private function currentUser() {
        return [
            'id'       => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['user'] ?? 'unknown',
            'role'     => $_SESSION['role'] ?? 'user',
        ];
    }

    public function index() {
        $this->checkAuth();
        $model = new PenjualanModel();
        $u = $this->currentUser();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        // Logika Simpan Data Baru
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF Token Invalid");
            }
            $data = [
                'tgl_order'     => $_POST['tgl_order'],
                'tahun'         => date('Y', strtotime($_POST['tgl_order'])),
                'bulan'         => date('n', strtotime($_POST['tgl_order'])),
                'customer_id'   => $_POST['customer_id'],
                'customer_name' => $_POST['customer_name'],
                'pic_name'      => $_POST['pic_name'],
                'alamat'        => $_POST['alamat'],
                'po_number'     => $_POST['po_number'],
                'item_group'    => $_POST['item_group'],
                'item'          => $_POST['item'],
                'material'      => $_POST['material'],
                'customize'     => $_POST['customize'],
                'ukuran'        => $_POST['ukuran'],
                'qty_order'     => $_POST['qty_order'],
                'price'         => $_POST['price'],
                'total_price'   => $_POST['total_price']
            ];
            $model->insertDataPenjualan($data);
            LogModel::record($u['id'], $u['username'], $u['role'], 'TAMBAH_DATA',
                "Menambah data penjualan: Customer={$_POST['customer_name']}, Item={$_POST['item']}, PO={$_POST['po_number']}"
            );
            header("Location: index.php?page=crud");
            exit;
        }

        // Logika Update Data
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF Token Invalid");
            }
            $data = [
                'id'            => $_POST['id'],
                'tgl_order'     => $_POST['tgl_order'],
                'tahun'         => date('Y', strtotime($_POST['tgl_order'])),
                'bulan'         => date('n', strtotime($_POST['tgl_order'])),
                'customer_id'   => $_POST['customer_id'],
                'customer_name' => $_POST['customer_name'],
                'pic_name'      => $_POST['pic_name'],
                'alamat'        => $_POST['alamat'],
                'po_number'     => $_POST['po_number'],
                'item_group'    => $_POST['item_group'],
                'item'          => $_POST['item'],
                'material'      => $_POST['material'],
                'customize'     => $_POST['customize'],
                'ukuran'        => $_POST['ukuran'],
                'qty_order'     => $_POST['qty_order'],
                'price'         => $_POST['price'],
                'total_price'   => $_POST['total_price']
            ];
            $model->updateDataPenjualan($data);
            LogModel::record($u['id'], $u['username'], $u['role'], 'EDIT_DATA',
                "Mengedit data penjualan ID={$_POST['id']}: Customer={$_POST['customer_name']}, Item={$_POST['item']}"
            );
            header("Location: index.php?page=crud");
            exit;
        }

        $dataPenjualan = $model->getAllDataPenjualan();

        include __DIR__ . '/../views/includes/header.php';
        include __DIR__ . '/../views/includes/navbar.php';
        echo '<div class="d-flex" id="wrapper">';
        include __DIR__ . '/../views/includes/sidebar.php';
        echo '<div id="page-content-wrapper" class="w-100">';
        include __DIR__ . '/../views/crud_data.php';
        echo '</div></div>';
        include __DIR__ . '/../views/includes/footer.php';
        include __DIR__ . '/../views/includes/footer_scripts.php';
    }

    public function delete() {
        $this->checkAuth();
        $u = $this->currentUser();
        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $model = new PenjualanModel();
            $model->deleteDataPenjualan($id);
            LogModel::record($u['id'], $u['username'], $u['role'], 'HAPUS_DATA',
                "Menghapus data penjualan ID={$id}"
            );
        }
        header("Location: index.php?page=crud");
        exit;
    }

    public function edit() {
        $this->checkAuth();
        $id = $_GET['id'] ?? null;
        $model = new PenjualanModel();
        
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        $dataEdit = $model->getDataById($id); 
        $dataPenjualan = $model->getAllDataPenjualan();
        
        include __DIR__ . '/../views/includes/header.php';
        include __DIR__ . '/../views/includes/navbar.php';
        echo '<div class="d-flex" id="wrapper">';
        include __DIR__ . '/../views/includes/sidebar.php';
        echo '<div id="page-content-wrapper" class="w-100">';
        include __DIR__ . '/../views/crud_data.php'; 
        echo '</div></div>';
        include __DIR__ . '/../views/includes/footer.php';
        include __DIR__ . '/../views/includes/footer_scripts.php';
    }
}