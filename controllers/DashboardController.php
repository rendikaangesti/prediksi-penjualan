<?php
require_once __DIR__ . '/../config/Database.php';

class DashboardController {
    
    private function checkAuth() {
        if (session_status() == PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user'])) {
            header("Location: index.php?page=login");
            exit;
        }
    }

    public function index() {
        $this->checkAuth();

        $database = new Database();
        $db = $database->getConnection();

        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';

        $whereClause = "";
        $params = [];
        if (!empty($startDate) && !empty($endDate)) {
            $whereClause = "WHERE tgl_order BETWEEN ? AND ?";
            $params = [$startDate, $endDate];
        }

        // 1. Statistik Utama
        $stmtStats = $db->prepare("SELECT SUM(total_price) as total_omzet, SUM(qty_order) as total_qty, COUNT(DISTINCT customer_id) as total_customer FROM data_penjualan $whereClause");
        $stmtStats->execute($params);
        $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

        // 2. Data Tabel Utama
        $stmtData = $db->prepare("SELECT * FROM data_penjualan $whereClause ORDER BY tgl_order DESC");
        $stmtData->execute($params);
        $dataPenjualan = $stmtData->fetchAll(PDO::FETCH_ASSOC);

        // 3. Growth Pendapatan Bulan Ini vs Bulan Lalu
        $currentMonthOmzet = $db->query("SELECT SUM(total_price) as total FROM data_penjualan WHERE DATE_FORMAT(tgl_order, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        $lastMonthOmzet = $db->query("SELECT SUM(total_price) as total FROM data_penjualan WHERE DATE_FORMAT(tgl_order, '%Y-%m') = DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m')")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        $growthPercentage = 0;
        if ($lastMonthOmzet > 0) {
            $growthPercentage = (($currentMonthOmzet - $lastMonthOmzet) / $lastMonthOmzet) * 100;
        } else {
            $growthPercentage = $currentMonthOmzet > 0 ? 100 : 0;
        }

        // 4. Highlight Top Produk & Top Customer
        $topProduct = $db->query("SELECT item, SUM(qty_order) as qty FROM data_penjualan GROUP BY item ORDER BY qty DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $topCustomer = $db->query("SELECT customer_name, SUM(total_price) as omzet FROM data_penjualan GROUP BY customer_name ORDER BY omzet DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        // 5. Data untuk Grafik Perbandingan Tahunan (Multi-Line Chart)
        $stmtMultiLine = $db->query("SELECT DATE_FORMAT(tgl_order, '%m') as bln, DATE_FORMAT(tgl_order, '%Y') as thn, SUM(total_price) as total FROM data_penjualan GROUP BY thn, bln ORDER BY bln ASC");
        $multiLineRaw = $stmtMultiLine->fetchAll(PDO::FETCH_ASSOC);

        $yearsData = [];
        foreach ($multiLineRaw as $row) {
            $yearsData[$row['thn']][$row['bln']] = $row['total'];
        }
        $availableYears = array_keys($yearsData);
        sort($availableYears);

        $multiLineDatasets = [];
        $colorsList = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1'];
        $i = 0;
        foreach ($availableYears as $yr) {
            $monthlyValues = [];
            for ($m = 1; $m <= 12; $m++) {
                $mStr = str_pad($m, 2, '0', STR_PAD_LEFT);
                $monthlyValues[] = $yearsData[$yr][$mStr] ?? 0;
            }
            $multiLineDatasets[] = [
                'label' => 'Tahun ' . $yr,
                'data' => $monthlyValues,
                'borderColor' => $colorsList[$i % count($colorsList)],
                'backgroundColor' => 'transparent',
                'tension' => 0.3,
                'borderWidth' => 2.5
            ];
            $i++;
        }

        // 6. Data Grafik Kategori Produk (Bar Chart)
        $stmtBar = $db->prepare("SELECT item_group, SUM(qty_order) as total_qty FROM data_penjualan $whereClause GROUP BY item_group ORDER BY total_qty DESC LIMIT 5");
        $stmtBar->execute($params);
        $barData = $stmtBar->fetchAll(PDO::FETCH_ASSOC);

        // 7. Data Grafik Top Customer (Doughnut Chart)
        $stmtDonut = $db->prepare("SELECT customer_name, SUM(total_price) as total_omzet FROM data_penjualan $whereClause GROUP BY customer_name ORDER BY total_omzet DESC LIMIT 5");
        $stmtDonut->execute($params);
        $donutData = $stmtDonut->fetchAll(PDO::FETCH_ASSOC);

        // 8. Data Grafik Komposisi Produk Berdasarkan Material (Polar Area Chart)
        $stmtPolar = $db->prepare("SELECT material, SUM(total_price) as total_omzet FROM data_penjualan $whereClause GROUP BY material ORDER BY total_omzet DESC LIMIT 5");
        $stmtPolar->execute($params);
        $polarData = $stmtPolar->fetchAll(PDO::FETCH_ASSOC);

        // 9. Data Grafik Sebaran Wilayah / Alamat (Horizontal Bar Chart)
        $stmtRegion = $db->prepare("SELECT 
            CASE 
                WHEN alamat LIKE '%Jakarta%' THEN 'Jakarta'
                WHEN alamat LIKE '%Bandung%' THEN 'Bandung'
                WHEN alamat LIKE '%Bekasi%' THEN 'Bekasi'
                WHEN alamat LIKE '%Tangerang%' THEN 'Tangerang'
                WHEN alamat LIKE '%Bogor%' THEN 'Bogor'
                ELSE 'Wilayah Lainnya'
            END as wilayah, SUM(total_price) as total FROM data_penjualan $whereClause GROUP BY wilayah ORDER BY total DESC LIMIT 5");
        $stmtRegion->execute($params);
        $regionData = $stmtRegion->fetchAll(PDO::FETCH_ASSOC);

        // Mapping array untuk Chart.js
        $labelsBar = []; $valuesBar = [];
        foreach ($barData as $row) {
            $labelsBar[] = $row['item_group'] ?? 'Lainnya';
            $valuesBar[] = $row['total_qty'];
        }

        $labelsDonut = []; $valuesDonut = [];
        foreach ($donutData as $row) {
            $labelsDonut[] = $row['customer_name'];
            $valuesDonut[] = $row['total_omzet'];
        }

        $labelsPolar = []; $valuesPolar = [];
        foreach ($polarData as $row) {
            $labelsPolar[] = (!empty($row['material']) && $row['material'] !== '-') ? $row['material'] : 'Standard/Lainnya';
            $valuesPolar[] = $row['total_omzet'];
        }

        $labelsRegion = []; $valuesRegion = [];
        foreach ($regionData as $row) {
            $labelsRegion[] = $row['wilayah'];
            $valuesRegion[] = $row['total'];
        }

        // Render Layout
        include __DIR__ . '/../views/includes/header.php';
        include __DIR__ . '/../views/includes/navbar.php'; 
        
        echo '<div class="d-flex overflow-hidden" id="wrapper" style="width: 100vw;">';
        include __DIR__ . '/../views/includes/sidebar.php'; 
        
        echo '<div id="page-content-wrapper" class="flex-grow-1 overflow-auto" style="min-width: 0; max-height: calc(100vh - 56px);">';
        include __DIR__ . '/../views/dashboard.php';      
        echo '</div>';
        
        echo '</div>'; 

        include __DIR__ . '/../views/includes/footer.php'; 
        include __DIR__ . '/../views/includes/footer_scripts.php';
    }
}