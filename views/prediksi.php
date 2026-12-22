<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Notifikasi Status -->
<?php if(isset($_GET['status'])): ?>
    <?php if($_GET['status'] == 'sukses'): ?>
        <div class="alert alert-success shadow-sm border-0 mb-4">Prediksi berhasil diperbarui!</div>
    <?php elseif($_GET['status'] == 'gagal'): ?>
        <div class="alert alert-danger shadow-sm border-0 mb-4">
            <strong>Gagal melakukan prediksi!</strong><br>
            Detail Error: <?= htmlspecialchars($_SESSION['error_msg'] ?? 'Tidak ada log error.') ?>
        </div>
        <?php unset($_SESSION['error_msg']); ?>
    <?php endif; ?>
<?php endif; ?>

<?php
// =============================================================
// Semua data diambil dari JSON hasil Python (Full Python Mode)
// =============================================================

// Variabel utama sudah disiapkan oleh PrediksiController:
// $evaluasi, $totalEstimasi, $forecastData

// --- Ambil breakdown dari JSON ---
$jsonFile = __DIR__ . '/../python/hasil_prediksi.json';
$jsonData = [];
if (file_exists($jsonFile) && filesize($jsonFile) > 0) {
    $decoded = json_decode(file_get_contents($jsonFile), true);
    if (is_array($decoded)) {
        $jsonData = $decoded;
    }
}

// Data historis bulanan (dari Python)
$historyMonthlyLabels = [];
$historyMonthlyValues = [];
foreach ($jsonData['history_monthly'] ?? [] as $h) {
    $historyMonthlyLabels[] = $h['label'];
    $historyMonthlyValues[] = (float)$h['total'];
}

// Data breakdown dari Python
$groupForecastTotals    = $jsonData['group_breakdown']    ?? [];
$itemForecastTotals     = $jsonData['item_breakdown']     ?? [];
$itemMonthlyForecast    = $jsonData['item_monthly_forecast']    ?? [];
$customerForecastTotals = $jsonData['customer_breakdown'] ?? [];
$customerMonthlyForecast= $jsonData['customer_monthly_forecast'] ?? [];
$custItemForecastTotals = $jsonData['custitem_breakdown'] ?? [];
$custItemMonthlyForecast= $jsonData['custitem_monthly_forecast'] ?? [];

// Fallback jika belum ada data
if (empty($groupForecastTotals)) {
    $groupForecastTotals = ["Umum" => 0];
}

// --- Hitung insight dari forecastData ---
$maxPrediksi     = 0;
$minPrediksi     = PHP_INT_MAX;
$tglMax          = '';
$tglMin          = '';
$totalEstimasiQty = 0;
$rataRataBulanan  = 0;

if (!empty($forecastData)) {
    foreach ($forecastData as $row) {
        $val = $row['prediksi'];
        $tgl = $row['tgl_minggu'];
        $totalEstimasiQty += $row['estimasi_qty'] ?? 0;
        if ($val > $maxPrediksi) { $maxPrediksi = $val; $tglMax = $tgl; }
        if ($val < $minPrediksi) { $minPrediksi = $val; $tglMin = $tgl; }
    }
    $rataRataBulanan = $totalEstimasi / count($forecastData);
}

// --- Data validasi (test) dari DB — tetap dari DB karena disimpan oleh Python sendiri ---
require_once __DIR__ . '/../config/Database.php';
$testLabels   = [];
$testAktual   = [];
$testPrediksi = [];
try {
    $dbObj = new Database();
    $conn  = $dbObj->getConnection();
    $stmtTest = $conn->query("SELECT tgl_data, aktual, prediksi FROM hasil_training WHERE is_test = 1 ORDER BY tgl_data ASC");
    $rowsTest = $stmtTest->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rowsTest as $tr) {
        $testLabels[]   = date('F Y', strtotime($tr['tgl_data']));
        $testAktual[]   = (float)$tr['aktual'];
        $testPrediksi[] = (float)$tr['prediksi'];
    }
} catch (Exception $e) {
    // Tabel belum ada, abaikan
}

// --- Siapkan array label/value untuk grafik forecast ---
$forecastLabels = [];
$forecastValues = [];
$forecastQty    = [];
foreach ($forecastData as $row) {
    $forecastLabels[] = date('F Y', strtotime($row['tgl_minggu']));
    $forecastValues[] = $row['prediksi'];
    $forecastQty[]    = $row['estimasi_qty'] ?? 0;
}
?>


<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1">Peramalan Model LSTM (Bulanan)</h3>
            <p class="text-muted mb-0">Analisis data historis, tren pendapatan bulanan, rekap produk, dan estimasi unit.</p>
        </div>
        <div class="d-flex gap-2">
            <!-- Tombol Ekspor ke Excel (Hanya untuk Admin) -->
            <?php if(isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
            <button onclick="exportToExcel()" class="btn btn-outline-success shadow-sm px-3">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Unduh Laporan Excel
            </button>
            <?php endif; ?>
            <!-- Tombol Pemicu Trigger Proses -->
            <button type="button" class="btn btn-primary shadow-sm px-4" id="btnRunPython">
                <i class="bi bi-play-circle-fill me-1"></i> Hitung Ulang Prediksi
            </button>
        </div>
    </div>

    <!-- CARD UTAMA -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card p-3 shadow-sm border-0 rounded-4">
                <small class="text-muted fw-semibold">Total Estimasi Pendapatan</small>
                <h5 class="text-primary fw-bold mt-1 mb-0">Rp <?= number_format($totalEstimasi, 0, ',', '.') ?></h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 shadow-sm border-0 rounded-4 bg-primary bg-opacity-10 border-start border-primary border-4">
                <small class="text-primary fw-bold">Total Estimasi Unit (Qty)</small>
                <h5 class="text-dark fw-bold mt-1 mb-0"><?= number_format($totalEstimasiQty, 0, ',', '.') ?> Pcs</h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 shadow-sm border-0 rounded-4">
                <small class="text-muted fw-semibold">Akurasi Error (MAPE)</small>
                <h5 class="text-success fw-bold mt-1 mb-0"><?= number_format($evaluasi['mape'], 2) ?>%</h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 shadow-sm border-0 rounded-4">
                <small class="text-muted fw-semibold">Meleset Rata-rata (MAE)</small>
                <h5 class="text-danger fw-bold mt-1 mb-0">Rp <?= number_format($evaluasi['mae'], 0, ',', '.') ?></h5>
            </div>
        </div>
    </div>

    <!-- KARTU INSIGHT -->
    <div class="row g-3 mb-4">
        <div class="col-md-12"><h6 class="fw-bold text-dark mb-2"><i class="bi bi-lightbulb-fill text-warning me-1"></i> Insight Proyeksi Bisnis</h6></div>
        <div class="col-md-4">
            <div class="card p-3 shadow-sm border-0 rounded-4 bg-success bg-opacity-15 border-start border-success border-4">
                <small class="text-success fw-bold"><i class="bi bi-graph-up-arrow me-1"></i> Puncak Pendapatan</small>
                <h5 class="text-dark fw-bold mt-1 mb-0">Rp <?= number_format($maxPrediksi, 0, ',', '.') ?></h5>
                <small class="text-muted" style="font-size: 0.8rem;">Bulan tertinggi: <?= !empty($tglMax) ? date('F Y', strtotime($tglMax)) : '-' ?></small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 shadow-sm border-0 rounded-4 bg-danger bg-opacity-15 border-start border-danger border-4">
                <small class="text-danger fw-bold"><i class="bi bi-graph-down-arrow me-1"></i> Titik Terendah</small>
                <h5 class="text-dark fw-bold mt-1 mb-0">Rp <?= number_format($minPrediksi, 0, ',', '.') ?></h5>
                <small class="text-muted" style="font-size: 0.8rem;">Bulan terendah: <?= !empty($tglMin) ? date('F Y', strtotime($tglMin)) : '-' ?></small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 shadow-sm border-0 rounded-4 bg-info bg-opacity-15 border-start border-info border-4">
                <small class="text-info-emphasis fw-bold"><i class="bi bi-calculator me-1"></i> Rata-rata Bulanan</small>
                <h5 class="text-dark fw-bold mt-1 mb-0">Rp <?= number_format($rataRataBulanan ?? 0, 0, ',', '.') ?></h5>
                <small class="text-muted" style="font-size: 0.8rem;">Perhitungan dari 12 bulan ke depan</small>
            </div>
        </div>
    </div>

    <!-- GRID GRAFIK UTAMA (ATAS - BAWAH, LEBAR PENUH & RESPONSIF) -->
    <div class="row g-4 mb-4">
        <!-- 1. Grafik Historis Bulanan -->
        <div class="col-12">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-success me-2"></i> Grafik Pendapatan Historis Bulanan (Aktual)</h6>
                <div style="width: 100%; height: 350px;">
                    <canvas id="historySalesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- 2. Grafik Validasi Data Test (Aktual vs Prediksi Model) -->
        <?php if(!empty($testLabels)): ?>
        <div class="col-12">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-shield-check text-warning me-2"></i> Grafik Validasi Model (Data Test: Aktual vs Prediksi Model)</h6>
                <div style="width: 100%; height: 350px;">
                    <canvas id="testValidationChart"></canvas>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 3. Grafik Proyeksi Prediksi AI Bulanan -->
        <div class="col-12">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-graph-up-arrow text-primary me-2"></i> Proyeksi Prediksi LSTM Bulanan (Pendapatan - 12 Bulan ke Depan)</h6>
                <div style="width: 100%; height: 350px;">
                    <canvas id="forecastSalesChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- 3B. Grafik Proyeksi Kebutuhan Unit per Item per Bulan -->
        <div class="col-12">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-graph-up text-danger me-2"></i> Proyeksi Prediksi Kebutuhan per Item Setiap Bulan (Top 15 - 12 Bulan ke Depan)</h6>
                <div style="width: 100%; height: 350px;">
                    <canvas id="forecastItemChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- 3C. Grafik Proyeksi Kebutuhan Unit per Customer per Bulan -->
        <div class="col-12">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-people-fill text-success me-2"></i> Proyeksi Prediksi Kebutuhan per Customer Setiap Bulan (Top 15 - 12 Bulan ke Depan)</h6>
                <div style="width: 100%; height: 350px;">
                    <canvas id="forecastCustomerChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- GRID 2 KOLOM: GRAFIK KATEGORI PRODUK & TABEL KATEGORI -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill text-warning me-2"></i> Proyeksi Volume Unit per Kategori Produk</h6>
                <div style="width: 100%; height: 280px;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-boxes text-info me-2"></i> Rincian Kebutuhan Unit (1 Tahun Kedepan)</h6>
                <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0" id="tableKategori" style="font-size: 0.9rem;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="py-3 px-3">Item Group (Kategori)</th>
                                <th class="py-3 px-3 text-center">Estimasi Unit</th>
                                <th class="py-3 px-3 text-end pe-4">Porsi (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($groupForecastTotals)): ?>
                                <?php foreach($groupForecastTotals as $gName => $gQty): 
                                    $porsi = ($totalEstimasiQty > 0) ? ($gQty / $totalEstimasiQty) * 100 : 0;
                                ?>
                                    <tr>
                                        <td class="py-3 px-3 fw-semibold"><?= htmlspecialchars($gName) ?></td>
                                        <td class="py-3 px-3 text-center fw-bold text-primary"><?= number_format($gQty, 0, ',', '.') ?> Pcs</td>
                                        <td class="py-3 px-3 text-end pe-4 text-secondary"><?= number_format($porsi, 1) ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center py-3 text-muted">Belum ada data kategori.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- TABEL UTAMA PREDIKSI BULANAN -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-calendar-month text-success me-2"></i> Tabel Rincian Prediksi Bulanan (12 Bulan ke Depan)</h6>
                <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0" id="tableBulanan" style="font-size: 0.9rem;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="py-3 px-3">Bulan / Periode</th>
                                <th class="py-3 px-3 text-center">Estimasi Unit (Qty)</th>
                                <th class="py-3 px-3 text-end pe-4">Estimasi Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($forecastData as $row): ?>
                                <tr>
                                    <td class="py-3 px-3 fw-semibold"><?= date('F Y', strtotime($row['tgl_minggu'])) ?></td>
                                    <td class="py-3 px-3 text-center fw-bold text-primary"><?= number_format($row['estimasi_qty'], 0, ',', '.') ?> Pcs</td>
                                    <td class="py-3 px-3 text-end pe-4 text-success fw-bold font-monospace">Rp <?= number_format($row['prediksi'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL RINCIAN PRODUK PER CUSTOMER -->
    <div class="row g-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 p-4 rounded-4 h-100">
                <h6 class="fw-bold mb-3"><i class="bi bi-list-check text-primary me-2"></i> Tabel Detail Estimasi Produk per Customer per Bulan</h6>
                <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0 text-nowrap" id="tableDetailCustomer" style="font-size: 0.85rem;">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="py-3 px-3">Customer</th>
                                <th class="py-3 px-3">Produk / Item</th>
                                <th class="py-3 px-3 text-center border-end">Total 1 Thn</th>
                                <?php foreach($forecastData as $row): ?>
                                    <th class="py-3 px-2 text-center text-muted" style="min-width:80px;"><?= date('M Y', strtotime($row['tgl_minggu'])) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($custItemForecastTotals)): ?>
                                <?php foreach($custItemForecastTotals as $key => $qty): 
                                    list($cName, $iName) = explode('|||', $key);
                                    $monthlyArr = $custItemMonthlyForecast[$key] ?? [];
                                ?>
                                    <tr>
                                        <td class="py-2 px-3 fw-semibold"><?= htmlspecialchars($cName) ?></td>
                                        <td class="py-2 px-3"><?= htmlspecialchars($iName) ?></td>
                                        <td class="py-2 px-3 text-center fw-bold text-primary border-end"><?= number_format($qty, 0, ',', '.') ?></td>
                                        <?php foreach($monthlyArr as $mQty): ?>
                                            <td class="py-2 px-2 text-center"><?= number_format($mQty, 0, ',', '.') ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="<?= 3 + count($forecastData) ?>" class="text-center py-3 text-muted">Belum ada detail produk per customer.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- DATA TERSEMBUNYI UNTUK EXPORT EXCEL (Data di balik Grafik) -->
<div style="display: none;">
    <!-- 1. Data Historis -->
    <table id="tableDataHistoris" border="1">
        <tr><th>Bulan</th><th>Pendapatan Aktual (Historis)</th></tr>
        <?php foreach($historyMonthlyLabels as $idx => $lbl): ?>
            <tr>
                <td><?= htmlspecialchars($lbl) ?></td>
                <td><?= $historyMonthlyValues[$idx] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <!-- 2. Data Validasi Test -->
    <?php if(!empty($testLabels)): ?>
    <table id="tableValidasiTest" border="1">
        <tr><th>Bulan</th><th>Aktual (Data Test)</th><th>Prediksi Model (Data Test)</th></tr>
        <?php foreach($testLabels as $idx => $lbl): ?>
            <tr>
                <td><?= htmlspecialchars($lbl) ?></td>
                <td><?= $testAktual[$idx] ?></td>
                <td><?= $testPrediksi[$idx] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <!-- 3. Data Prediksi per Item per Bulan -->
    <table id="tablePrediksiItemBulan" border="1">
        <tr>
            <th>Item / Produk</th>
            <?php foreach($forecastData as $row): ?>
                <th><?= date('M Y', strtotime($row['tgl_minggu'])) ?></th>
            <?php endforeach; ?>
        </tr>
        <?php foreach($itemMonthlyForecast as $iName => $monthlyArr): ?>
            <tr>
                <td><?= htmlspecialchars($iName) ?></td>
                <?php foreach($monthlyArr as $mQty): ?>
                    <td><?= $mQty ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<!-- MODAL PROGRESS / LOADING INTERAKTIF -->
<div class="modal fade" id="loadingModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 p-4 text-center">
            <div class="modal-body">
                <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <h5 class="fw-bold mb-2">Memproses Peramalan LSTM (Bulanan)...</h5>
                <p class="text-muted small mb-4" id="progressStatusText">Menghubungkan ke sistem database...</p>
                
                <div class="progress rounded-pill mb-3" style="height: 8px;">
                    <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 15%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Fungsi Ekspor ke Excel (.xls) Bulanan
    function exportToExcel() {
        let excelContent = "<html><head><meta charset='utf-8'></head><body>";
        
        excelContent += "<h2>RINGKASAN UTAMA & INSIGHT PROYEKSI BULANAN</h2>";
        excelContent += "<table border='1'>";
        excelContent += "<tr><th>Keterangan</th><th>Nilai / Nominal</th></tr>";
        excelContent += "<tr><td>Total Estimasi Pendapatan</td><td>Rp <?= number_format($totalEstimasi, 0, ',', '.') ?></td></tr>";
        excelContent += "<tr><td>Total Estimasi Unit (Qty)</td><td><?= number_format($totalEstimasiQty, 0, ',', '.') ?> Pcs</td></tr>";
        excelContent += "<tr><td>Akurasi Error (MAPE)</td><td><?= number_format($evaluasi['mape'], 2) ?>%</td></tr>";
        excelContent += "<tr><td>Meleset Rata-rata (MAE)</td><td>Rp <?= number_format($evaluasi['mae'], 0, ',', '.') ?></td></tr>";
        excelContent += "<tr><td>Puncak Pendapatan</td><td>Rp <?= number_format($maxPrediksi, 0, ',', '.') ?> (<?= !empty($tglMax) ? date('F Y', strtotime($tglMax)) : '-' ?>)</td></tr>";
        excelContent += "<tr><td>Titik Terendah Pendapatan</td><td>Rp <?= number_format($minPrediksi, 0, ',', '.') ?> (<?= !empty($tglMin) ? date('F Y', strtotime($tglMin)) : '-' ?>)</td></tr>";
        excelContent += "<tr><td>Rata-rata Pendapatan Bulanan</td><td>Rp <?= number_format($rataRataBulanan ?? 0, 0, ',', '.') ?></td></tr>";
        excelContent += "</table><br><br>";

        excelContent += "<h2>RINCIAN KEBUTUHAN UNIT PER KATEGORI PRODUK</h2>";
        excelContent += document.getElementById('tableKategori').outerHTML;
        excelContent += "<br><br>";

        excelContent += "<h2>TABEL RINCIAN PREDIKSI BULANAN (12 BULAN)</h2>";
        excelContent += document.getElementById('tableBulanan').outerHTML;
        excelContent += "<br><br>";

        excelContent += "<h2>TABEL DETAIL ESTIMASI PRODUK PER CUSTOMER PER BULAN</h2>";
        excelContent += document.getElementById('tableDetailCustomer').outerHTML;
        excelContent += "<br><br>";

        excelContent += "<h2>DATA PENDAPATAN HISTORIS (AKTUAL)</h2>";
        excelContent += document.getElementById('tableDataHistoris').outerHTML;
        excelContent += "<br><br>";

        let testTable = document.getElementById('tableValidasiTest');
        if(testTable) {
            excelContent += "<h2>DATA VALIDASI MODEL (TEST)</h2>";
            excelContent += testTable.outerHTML;
            excelContent += "<br><br>";
        }

        excelContent += "<h2>DATA PREDIKSI UNIT PER ITEM PER BULAN (CHART DATA)</h2>";
        excelContent += document.getElementById('tablePrediksiItemBulan').outerHTML;
        
        excelContent += "</body></html>";

        const blob = new Blob([excelContent], { type: 'application/vnd.ms-excel' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'Laporan_Prediksi_Bulanan.xls';
        a.click();

        // Catat log unduhan ke server via AJAX
        fetch('index.php?page=log_action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=UNDUH_LAPORAN_EXCEL&description=Mengunduh laporan Excel prediksi bulanan (Laporan_Prediksi_Bulanan.xls)'
        });
    }

    // Script interaktif untuk animasi modal prediksi
    document.getElementById('btnRunPython').addEventListener('click', function() {
        const myModal = new bootstrap.Modal(document.getElementById('loadingModal'));
        myModal.show();

        const statusText = document.getElementById('progressStatusText');
        const progressBar = document.getElementById('progressBar');

        setTimeout(() => {
            statusText.textContent = "Mengambil data historis bulanan dari database...";
            progressBar.style.width = "30%";
        }, 800);

        setTimeout(() => {
            statusText.textContent = "Melakukan normalisasi tren waktu bulanan...";
            progressBar.style.width = "60%";
        }, 2000);

        setTimeout(() => {
            statusText.textContent = "Menjalankan training model LSTM Python...";
            progressBar.style.width = "85%";
        }, 3500);

        setTimeout(() => {
            statusText.textContent = "Menyimpan hasil dan memuat ulang halaman...";
            progressBar.style.width = "100%";
            window.location.href = "index.php?page=run_python";
        }, 5000);
    });

    // Konfigurasi Global Chart.js agar responsif penuh
    const responsiveOptions = {
        responsive: true,
        maintainAspectRatio: false
    };

    // 1. Grafik Historis Bulanan
    const historyLabels = <?= json_encode($historyMonthlyLabels) ?>;
    const historyValues = <?= json_encode($historyMonthlyValues) ?>;

    const ctxHistory = document.getElementById('historySalesChart').getContext('2d');
    new Chart(ctxHistory, {
        type: 'line',
        data: {
            labels: historyLabels,
            datasets: [{
                label: 'Pendapatan Aktual Bulanan',
                data: historyValues,
                borderColor: '#198754',
                backgroundColor: 'rgba(25, 135, 84, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.2,
                pointRadius: 3
            }]
        },
        options: {
            ...responsiveOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(v) {
                            if (v >= 1e6) { return 'Rp ' + (v / 1e6).toFixed(1) + ' Jt'; }
                            else if (v >= 1e3) { return 'Rp ' + (v / 1e3).toFixed(0) + ' Rb'; }
                            else { return 'Rp ' + v; }
                        }
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } }
            }
        }
    });

    // 2. Grafik Validasi Data Test (Jika ada)
    <?php if(!empty($testLabels)): ?>
    const testLabels = <?= json_encode($testLabels) ?>;
    const testAktual = <?= json_encode($testAktual) ?>;
    const testPrediksi = <?= json_encode($testPrediksi) ?>;

    const ctxTest = document.getElementById('testValidationChart').getContext('2d');
    new Chart(ctxTest, {
        type: 'line',
        data: {
            labels: testLabels,
            datasets: [
                {
                    label: 'Aktual (Data Test)',
                    data: testAktual,
                    borderColor: '#6c757d',
                    backgroundColor: 'rgba(108, 117, 125, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.2
                },
                {
                    label: 'Prediksi Model (Data Test)',
                    data: testPrediksi,
                    borderColor: '#ffc107',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    borderWidth: 2,
                    borderDash: [4, 4],
                    fill: true,
                    tension: 0.2
                }
            ]
        },
        options: {
            ...responsiveOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(v) {
                            if (v >= 1e6) { return 'Rp ' + (v / 1e6).toFixed(1) + ' Jt'; }
                            else if (v >= 1e3) { return 'Rp ' + (v / 1e3).toFixed(0) + ' Rb'; }
                            else { return 'Rp ' + v; }
                        }
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: { grid: { display: false } }
            }
        }
    });
    <?php endif; ?>

    // 3. Grafik Proyeksi Prediksi AI Bulanan
    const rawForecastLabels = <?= json_encode($forecastLabels) ?>;
    const rawForecastValues = <?= json_encode($forecastValues) ?>;

    let combinedLabels = [...rawForecastLabels];
    let combinedForecastValues = [...rawForecastValues];
    let combinedAktual = [];
    let combinedTestPrediksi = [];

    <?php if(!empty($testLabels)): ?>
    combinedLabels = [...testLabels, ...rawForecastLabels];
    combinedForecastValues = [...Array(testLabels.length).fill(null), ...rawForecastValues];
    combinedAktual = [...testAktual, ...Array(rawForecastLabels.length).fill(null)];
    combinedTestPrediksi = [...testPrediksi, ...Array(rawForecastLabels.length).fill(null)];
    <?php elseif(!empty($historyMonthlyLabels)): ?>
    // Jika tidak ada data test, gunakan data historis aktual agar garis menyambung
    combinedLabels = [...historyLabels, ...rawForecastLabels];
    combinedForecastValues = [...Array(historyLabels.length).fill(null), ...rawForecastValues];
    combinedAktual = [...historyValues, ...Array(rawForecastLabels.length).fill(null)];
    <?php endif; ?>

    const allValues = [...rawForecastValues, 
        <?php if(!empty($testLabels)): ?> ...testAktual, ...testPrediksi 
        <?php elseif(!empty($historyMonthlyLabels)): ?> ...historyValues 
        <?php endif; ?>
    ];
    const fDataMin = Math.min(...allValues.filter(v => v !== null));
    const fDataMax = Math.max(...allValues.filter(v => v !== null));
    const fYMin = Math.floor(fDataMin * 0.95);
    const fYMax = Math.ceil(fDataMax * 1.05);

    const ctxForecast = document.getElementById('forecastSalesChart').getContext('2d');
    new Chart(ctxForecast, {
        type: 'line',
        data: {
            labels: combinedLabels,
            datasets: [
                <?php if(!empty($testLabels)): ?>
                {
                    label: 'Aktual (Data Test)',
                    data: combinedAktual,
                    borderColor: '#6c757d',
                    backgroundColor: 'rgba(108, 117, 125, 0.1)',
                    borderWidth: 2,
                    fill: false,
                    tension: 0.2,
                    pointRadius: 3
                },
                {
                    label: 'Prediksi Model (Data Test)',
                    data: combinedTestPrediksi,
                    borderColor: '#ffc107',
                    backgroundColor: 'rgba(255, 193, 7, 0.1)',
                    borderWidth: 2,
                    borderDash: [4, 4],
                    fill: false,
                    tension: 0.2,
                    pointRadius: 3
                },
                <?php elseif(!empty($historyMonthlyLabels)): ?>
                {
                    label: 'Pendapatan Historis (Aktual)',
                    data: combinedAktual,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.2,
                    pointRadius: 3
                },
                <?php endif; ?>
                {
                label: 'Proyeksi Prediksi Bulanan (LSTM)',
                data: combinedForecastValues,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderWidth: 2,
                borderDash: [4, 4],
                fill: true,
                tension: 0.3,
                pointRadius: 4
            }]
        },
        options: {
            ...responsiveOptions,
            scales: {
                y: {
                    min: fYMin,
                    max: fYMax,
                    ticks: {
                        callback: function(v) {
                            if (v >= 1e6) { return 'Rp ' + (v / 1e6).toFixed(2) + ' Jt'; }
                            else if (v >= 1e3) { return 'Rp ' + (v / 1e3).toFixed(0) + ' Rb'; }
                            else { return 'Rp ' + v; }
                        }
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // 4. Grafik Bar Chart Kategori Produk
    const ctxCategory = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCategory, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_keys($groupForecastTotals)) ?>,
            datasets: [{
                label: 'Estimasi Unit (Pcs)',
                data: <?= json_encode(array_values($groupForecastTotals)) ?>,
                backgroundColor: [
                    'rgba(13, 110, 253, 0.7)',
                    'rgba(25, 135, 84, 0.7)',
                    'rgba(255, 193, 7, 0.7)',
                    'rgba(220, 53, 69, 0.7)',
                    'rgba(13, 202, 240, 0.7)'
                ],
                borderColor: [
                    'rgb(13, 110, 253)',
                    'rgb(25, 135, 84)',
                    'rgb(255, 193, 7)',
                    'rgb(220, 53, 69)',
                    'rgb(13, 202, 240)'
                ],
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            ...responsiveOptions,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    // 5. Grafik Proyeksi Prediksi Kebutuhan Item per Bulan (Stacked Bar Chart)
    const itemMonthlyForecast = <?= json_encode($itemMonthlyForecast) ?>;
    
    // Warna untuk masing-masing item
    const colorPalette = [
        '#0d6efd', '#198754', '#ffc107', '#dc3545', '#0dcaf0',
        '#6610f2', '#fd7e14', '#20c997', '#d63384', '#6f42c1',
        '#adb5bd', '#17a2b8', '#ff7851', '#333333', '#e83e8c'
    ];
    
    let itemDatasets = [];
    let colorIndex = 0;
    for (const [itemName, dataArray] of Object.entries(itemMonthlyForecast)) {
        let col = colorPalette[colorIndex % colorPalette.length];
        itemDatasets.push({
            label: itemName,
            data: dataArray,
            borderColor: col,
            backgroundColor: col,
            borderWidth: 2,
            fill: false,
            tension: 0.3,
            pointRadius: 3
        });
        colorIndex++;
    }
    
    const ctxItem = document.getElementById('forecastItemChart').getContext('2d');
    new Chart(ctxItem, {
        type: 'line',
        data: {
            labels: rawForecastLabels, // Menggunakan label bulan yang sama dengan proyeksi (Sumbu X)
            datasets: itemDatasets
        },
        options: {
            ...responsiveOptions,
            plugins: { 
                legend: { 
                    display: true, 
                    position: 'bottom',
                    labels: { boxWidth: 12, font: { size: 10 } }
                } 
            },
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: {
                        callback: function(v) { return v + ' Pcs'; }
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' } 
                },
                x: { 
                    grid: { display: false }
                }
            }
        }
    });

    // 6. Grafik Proyeksi Prediksi Kebutuhan Customer per Bulan (Line Chart)
    const customerMonthlyForecast = <?= json_encode($customerMonthlyForecast) ?>;
    
    let customerDatasets = [];
    let customerColorIndex = 0;
    for (const [custName, dataArray] of Object.entries(customerMonthlyForecast)) {
        let col = colorPalette[(customerColorIndex + 5) % colorPalette.length]; // geser warna sedikit
        customerDatasets.push({
            label: custName,
            data: dataArray,
            borderColor: col,
            backgroundColor: col,
            borderWidth: 2,
            fill: false,
            tension: 0.3,
            pointRadius: 3
        });
        customerColorIndex++;
    }
    
    const ctxCustomer = document.getElementById('forecastCustomerChart').getContext('2d');
    new Chart(ctxCustomer, {
        type: 'line',
        data: {
            labels: rawForecastLabels,
            datasets: customerDatasets
        },
        options: {
            ...responsiveOptions,
            plugins: { 
                legend: { 
                    display: true, 
                    position: 'bottom',
                    labels: { boxWidth: 12, font: { size: 10 } }
                } 
            },
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: {
                        callback: function(v) { return v + ' Pcs'; }
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' } 
                },
                x: { 
                    grid: { display: false }
                }
            }
        }
    });
</script>