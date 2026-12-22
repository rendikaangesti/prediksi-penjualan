<?php
require_once __DIR__ . '/../config/Database.php';

class PenjualanModel {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAllDataPenjualan() {
        $stmt = $this->conn->prepare("SELECT * FROM data_penjualan ORDER BY tgl_order DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fungsi untuk mengambil data berdasarkan ID (untuk Edit)
    public function getDataById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM data_penjualan WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function insertDataPenjualan($data) {
        $sql = "INSERT INTO data_penjualan (tgl_order, tahun, bulan, customer_id, customer_name, pic_name, alamat, po_number, item_group, item, material, customize, ukuran, qty_order, price, total_price) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            $data['tgl_order'], $data['tahun'], $data['bulan'], $data['customer_id'], $data['customer_name'], 
            $data['pic_name'], $data['alamat'], $data['po_number'], $data['item_group'], $data['item'], 
            $data['material'], $data['customize'], $data['ukuran'], $data['qty_order'], $data['price'], $data['total_price']
        ]);
    }

    // Fungsi untuk menyimpan perubahan data (Update)
    public function updateDataPenjualan($data) {
        $sql = "UPDATE data_penjualan SET 
                tgl_order = ?, tahun = ?, bulan = ?, customer_id = ?, customer_name = ?, 
                pic_name = ?, alamat = ?, po_number = ?, item_group = ?, item = ?, 
                material = ?, customize = ?, ukuran = ?, qty_order = ?, price = ?, total_price = ? 
                WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            $data['tgl_order'], $data['tahun'], $data['bulan'], $data['customer_id'], $data['customer_name'], 
            $data['pic_name'], $data['alamat'], $data['po_number'], $data['item_group'], $data['item'], 
            $data['material'], $data['customize'], $data['ukuran'], $data['qty_order'], $data['price'], $data['total_price'],
            $data['id']
        ]);
    }

    public function deleteDataPenjualan($id) {
        $stmt = $this->conn->prepare("DELETE FROM data_penjualan WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>