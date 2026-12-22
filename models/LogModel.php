<?php
require_once __DIR__ . '/../config/Database.php';

class LogModel {
    public static function record($userId, $username, $role, $action, $description) {
        try {
            $dbObj = new Database();
            $conn = $dbObj->getConnection();
            
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

            $query = "INSERT INTO activity_logs (user_id, username, role, action, description, ip_address) 
                      VALUES (:user_id, :username, :role, :action, :description, :ip_address)";
                      
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':ip_address', $ipAddress);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            // Silently fail to not disrupt core operations if log fails
            error_log("Gagal merekam log: " . $e->getMessage());
            return false;
        }
    }

    public static function getAllLogs() {
        try {
            $dbObj = new Database();
            $conn = $dbObj->getConnection();
            
            $query = "SELECT * FROM activity_logs ORDER BY created_at DESC";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Gagal mengambil data log: " . $e->getMessage());
            return [];
        }
    }
}
?>
