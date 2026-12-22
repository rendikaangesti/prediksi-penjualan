<?php
require_once __DIR__ . '/../config/Database.php';

class PrediksiModel {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
}
?>