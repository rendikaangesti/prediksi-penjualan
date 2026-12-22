<div class="container-fluid px-4 py-4" id="dashboard-laporan-pdf">
    
    <!-- HEADER & FILTER TANGGAL & TOMBOL EKSPOR -->
    <div class="row align-items-center mb-4 pb-2 border-bottom g-3">
        <div class="col-xl-4 col-lg-4">
            <h2 class="fw-bold text-dark mb-1">Dashboard Analisis Penjualan</h2>
            <p class="text-muted mb-0">Ringkasan performa, grafik tren komparatif, dan rincian transaksi.</p>
        </div>
        <div class="col-xl-8 col-lg-8">
            <form method="GET" action="index.php" class="row g-2 justify-content-lg-end align-items-center">
                <input type="hidden" name="page" value="dashboard">
                <div class="col-auto">
                    <input type="date" name="start_date" class="form-control form-control-sm rounded-3" value="<?= htmlspecialchars($_GET['start_date'] ?? '') ?>" title="Tanggal Mulai">
                </div>
                <div class="col-auto text-muted">s/d</div>
                <div class="col-auto">
                    <input type="date" name="end_date" class="form-control form-control-sm rounded-3" value="<?= htmlspecialchars($_GET['end_date'] ?? '') ?>" title="Tanggal Akhir">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm px-3 rounded-3 shadow-sm">
                        <i class="bi bi-filter me-1"></i> Filter
                    </button>
                    <?php if (!empty($_GET['start_date'])): ?>
                        <a href="index.php?page=dashboard" class="btn btn-outline-secondary btn-sm px-2 rounded-3 ms-1" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
                    <?php endif; ?>
                </div>
                <!-- Tombol Ekspor ke Excel -->
                <?php if(isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                <div class="col-auto">
                    <button type="button" onclick="exportDashboardToExcel()" class="btn btn-success btn-sm px-3 rounded-3 shadow-sm">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Unduh Excel
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- KARTU STATISTIK UTAMA -->
    <div class="row g-4 mb-4">
        <div class="col-xl-4 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden position-relative">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted text-uppercase fs-7 fw-semibold">Total Pendapatan</span>
                        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-3 fs-5"><i class="bi bi-wallet2"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-2">Rp <?= number_format($stats['total_omzet'] ?? 0, 0, ',', '.') ?></h3>
                    <div class="d-flex align-items-center fs-7">
                        <span class="badge <?= $growthPercentage >= 0 ? 'bg-success' : 'bg-danger' ?> bg-opacity-15 text-<?= $growthPercentage >= 0 ? 'success' : 'danger' ?> px-2 py-1 rounded-pill fw-bold me-2">
                            <i class="bi bi-arrow-<?= $growthPercentage >= 0 ? 'up-short' : 'down-short' ?>"></i> <?= number_format(abs($growthPercentage), 1, ',', '.') ?>%
                        </span>
                        <span class="text-muted">vs bulan lalu</span>
                    </div>
                </div>
                <div class="bg-primary position-absolute bottom-0 start-0 w-100" style="height: 4px;"></div>
            </div>
        </div>
        
        <div class="col-xl-4 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden position-relative">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted text-uppercase fs-7 fw-semibold">Total Qty Terjual</span>
                        <div class="bg-success bg-opacity-10 text-success p-2 rounded-3 fs-5"><i class="bi bi-box-seam"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-2"><?= number_format($stats['total_qty'] ?? 0, 0, ',', '.') ?> <span class="fs-6 text-muted">Pcs</span></h3>
                    <span class="text-muted fs-7"><i class="bi bi-check-circle text-success me-1"></i> Akumulasi barang keluar</span>
                </div>
                <div class="bg-success position-absolute bottom-0 start-0 w-100" style="height: 4px;"></div>
            </div>
        </div>

        <div class="col-xl-4 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden position-relative">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted text-uppercase fs-7 fw-semibold">Total Pelanggan</span>
                        <div class="bg-info bg-opacity-10 text-info p-2 rounded-3 fs-5"><i class="bi bi-people"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-2"><?= number_format($stats['total_customer'] ?? 0, 0, ',', '.') ?> <span class="fs-6 text-muted">Customer</span></h3>
                    <span class="text-muted fs-7"><i class="bi bi-building text-info me-1"></i> Klien aktif bertransaksi</span>
                </div>
                <div class="bg-info position-absolute bottom-0 start-0 w-100" style="height: 4px;"></div>
            </div>
        </div>
    </div>

    <!-- KARTU HIGHLIGHT TOP PERFORMER -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="alert alert-primary border-0 shadow-sm rounded-4 d-flex align-items-center p-3 mb-0" style="background: var(--card-bg); backdrop-filter: blur(10px);">
                <div class="bg-primary text-white p-3 rounded-4 fs-4 me-3"><i class="bi bi-trophy"></i></div>
                <div>
                    <span class="text-muted fs-7 text-uppercase fw-bold d-block">Produk Terfavorit (Top Item)</span>
                    <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($topProduct['item'] ?? 'Belum ada data') ?> <span class="text-primary fs-6 fw-semibold">(<?= number_format($topProduct['qty'] ?? 0, 0, ',', '.') ?> Pcs)</span></h5>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex align-items-center p-3 mb-0" style="background: var(--card-bg); backdrop-filter: blur(10px);">
                <div class="bg-success text-white p-3 rounded-4 fs-4 me-3"><i class="bi bi-award"></i></div>
                <div>
                    <span class="text-muted fs-7 text-uppercase fw-bold d-block">Customer Terbesar (Top Client)</span>
                    <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($topCustomer['customer_name'] ?? 'Belum ada data') ?></h5>
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION GRAFIK VISUALISASI LANJUTAN -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="bi bi-graph-up-arrow text-primary me-2"></i> Komparasi Tren Pendapatan Antar Tahun (Year-over-Year)
                    </h5>
                    <div style="height: 320px;">
                        <canvas id="multiLineChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="bi bi-bar-chart-fill text-success me-2"></i> Top Kategori Produk
                    </h5>
                    <div style="height: 280px;">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="bi bi-pie-chart-fill text-info me-2"></i> Top 5 Customer Omzet
                    </h5>
                    <div style="height: 280px;" class="d-flex justify-content-center">
                        <canvas id="donutChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="bi bi-bullseye text-warning me-2"></i> Komposisi Material Produk (Polar Area)
                    </h5>
                    <div style="height: 280px;" class="d-flex justify-content-center">
                        <canvas id="polarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="bi bi-map-fill text-danger me-2"></i> Sebaran Wilayah / Kota
                    </h5>
                    <div style="height: 280px;">
                        <canvas id="regionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL UTAMA -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5">
        <div class="card-header border-0 py-3 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi bi-table text-primary me-2"></i> Rincian Seluruh Data Transaksi
            </h5>
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-semibold">
                Total: <?= count($dataPenjualan) ?> Baris Data
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive w-100" style="max-height: 500px; overflow-x: auto;">
                <table class="table table-hover align-middle mb-0 text-nowrap" id="tableTransaksiDashboard" style="font-size: 0.85rem;">
                    <thead class="table-light text-uppercase fs-7 text-secondary sticky-top">
                        <tr>
                            <th class="py-3 px-3 text-center">No</th>
                            <th class="py-3 px-3">Tgl Order</th>
                            <th class="py-3 px-3 text-center">Tahun</th>
                            <th class="py-3 px-3 text-center">Bulan</th>
                            <th class="py-3 px-3 text-center">Customer ID</th>
                            <th class="py-3 px-3">Customer Name</th>
                            <th class="py-3 px-3">PIC Name</th>
                            <th class="py-3 px-3">Alamat</th>
                            <th class="py-3 px-3">PO Number</th>
                            <th class="py-3 px-3">Item Group</th>
                            <th class="py-3 px-3">Item</th>
                            <th class="py-3 px-3">Material</th>
                            <th class="py-3 px-3 text-center">Customize</th>
                            <th class="py-3 px-3 text-center">Ukuran</th>
                            <th class="py-3 px-3 text-center">Qty Order</th>
                            <th class="py-3 px-3 text-end">Price</th>
                            <th class="py-3 px-3 text-end pe-4">Total Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dataPenjualan)): ?>
                            <?php $no = 1; foreach ($dataPenjualan as $row): ?>
                                <tr>
                                    <td class="text-center text-muted fw-semibold py-3 px-3"><?= $no++ ?></td>
                                    <td class="py-3 px-3 font-monospace"><?= $row['tgl_order'] ? date('d-m-Y', strtotime($row['tgl_order'])) : '-' ?></td>
                                    <td class="text-center py-3 px-3"><?= htmlspecialchars($row['tahun'] ?? '-') ?></td>
                                    <td class="text-center py-3 px-3"><?= htmlspecialchars($row['bulan'] ?? '-') ?></td>
                                    <td class="text-center py-3 px-3"><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['customer_id'] ?? '-') ?></span></td>
                                    <td class="fw-bold text-dark py-3 px-3"><?= htmlspecialchars($row['customer_name'] ?? '-') ?></td>
                                    <td class="py-3 px-3 text-secondary"><?= htmlspecialchars($row['pic_name'] ?? '-') ?></td>
                                    <td class="py-3 px-3 text-secondary">
                                        <span class="d-inline-block text-truncate" style="max-width: 180px;" title="<?= htmlspecialchars($row['alamat'] ?? '') ?>">
                                            <?= htmlspecialchars($row['alamat'] ?? '-') ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 font-monospace"><?= htmlspecialchars($row['po_number'] ?? '-') ?></td>
                                    <td class="py-3 px-3"><span class="badge bg-secondary bg-opacity-10 text-secondary"><?= htmlspecialchars($row['item_group'] ?? '-') ?></span></td>
                                    <td class="py-3 px-3"><?= htmlspecialchars($row['item'] ?? '-') ?></td>
                                    <td class="py-3 px-3 text-secondary"><?= htmlspecialchars($row['material'] ?? '-') ?></td>
                                    <td class="text-center py-3 px-3"><?= htmlspecialchars($row['customize'] ?? '-') ?></td>
                                    <td class="text-center py-3 px-3"><?= htmlspecialchars($row['ukuran'] ?? '-') ?></td>
                                    <td class="text-center fw-bold text-primary py-3 px-3"><?= number_format($row['qty_order'] ?? 0, 0, ',', '.') ?></td>
                                    <td class="text-end py-3 px-3 font-monospace">Rp <?= number_format($row['price'] ?? 0, 0, ',', '.') ?></td>
                                    <td class="text-end fw-bold text-success py-3 px-3 pe-4 font-monospace">Rp <?= number_format($row['total_price'] ?? 0, 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="17" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-black-50"></i>
                                    Belum ada data transaksi yang tersimpan di database.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Render Script & Fungsi Ekspor Excel -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Fungsi Ekspor ke Excel (.xls) untuk Dashboard (Termasuk Data Ringkasan Grafik)
    function exportDashboardToExcel() {
        let excelContent = "<html><head><meta charset='utf-8'></head><body>";
        
        // 1. Ringkasan Kartu Statistik Utama
        excelContent += "<h2>RINGKASAN STATISTIK DASHBOARD PENJUALAN</h2>";
        excelContent += "<table border='1'>";
        excelContent += "<tr><th>Keterangan Statistik</th><th>Nilai</th></tr>";
        excelContent += "<tr><td>Total Pendapatan (Omzet)</td><td>Rp " + "<?= number_format($stats['total_omzet'] ?? 0, 0, ',', '.') ?>" + "</td></tr>";
        excelContent += "<tr><td>Total Qty Terjual</td><td>" + "<?= number_format($stats['total_qty'] ?? 0, 0, ',', '.') ?>" + " Pcs</td></tr>";
        excelContent += "<tr><td>Total Pelanggan Aktif</td><td>" + "<?= number_format($stats['total_customer'] ?? 0, 0, ',', '.') ?>" + " Customer</td></tr>";
        excelContent += "<tr><td>Produk Terfavorit (Top Item)</td><td>" + "<?= htmlspecialchars($topProduct['item'] ?? '-') ?>" + " (<?= number_format($topProduct['qty'] ?? 0, 0, ',', '.') ?> Pcs)</td></tr>";
        excelContent += "<tr><td>Customer Terbesar (Top Client)</td><td>" + "<?= htmlspecialchars($topCustomer['customer_name'] ?? '-') ?>" + "</td></tr>";
        excelContent += "</table><br><br>";

        // 2. Rekap Data Grafik: Top Kategori Produk
        excelContent += "<h2>REKAP: TOP KATEGORI PRODUK</h2>";
        excelContent += "<table border='1'><tr><th>Kategori Produk</th><th>Qty Terjual</th></tr>";
        <?php if (!empty($labelsBar) && !empty($valuesBar)): ?>
            <?php foreach ($labelsBar as $idx => $lbl): ?>
                excelContent += "<tr><td><?= htmlspecialchars($lbl) ?></td><td><?= $valuesBar[$idx] ?></td></tr>";
            <?php endforeach; ?>
        <?php endif; ?>
        excelContent += "</table><br><br>";

        // 3. Rekap Data Grafik: Top 5 Customer Omzet
        excelContent += "<h2>REKAP: TOP 5 CUSTOMER OMZET</h2>";
        excelContent += "<table border='1'><tr><th>Nama Customer</th><th>Total Omzet / Porsi</th></tr>";
        <?php if (!empty($labelsDonut) && !empty($valuesDonut)): ?>
            <?php foreach ($labelsDonut as $idx => $lbl): ?>
                excelContent += "<tr><td><?= htmlspecialchars($lbl) ?></td><td><?= $valuesDonut[$idx] ?></td></tr>";
            <?php endforeach; ?>
        <?php endif; ?>
        excelContent += "</table><br><br>";

        // 4. Rekap Data Grafik: Komposisi Material Produk
        excelContent += "<h2>REKAP: KOMPOSISI MATERIAL PRODUK</h2>";
        excelContent += "<table border='1'><tr><th>Material</th><th>Jumlah</th></tr>";
        <?php if (!empty($labelsPolar) && !empty($valuesPolar)): ?>
            <?php foreach ($labelsPolar as $idx => $lbl): ?>
                excelContent += "<tr><td><?= htmlspecialchars($lbl) ?></td><td><?= $valuesPolar[$idx] ?></td></tr>";
            <?php endforeach; ?>
        <?php endif; ?>
        excelContent += "</table><br><br>";

        // 5. Rekap Data Grafik: Sebaran Wilayah / Kota
        excelContent += "<h2>REKAP: SEBARAN WILAYAH / KOTA</h2>";
        excelContent += "<table border='1'><tr><th>Wilayah / Kota</th><th>Total Omzet (Rp)</th></tr>";
        <?php if (!empty($labelsRegion) && !empty($valuesRegion)): ?>
            <?php foreach ($labelsRegion as $idx => $lbl): ?>
                excelContent += "<tr><td><?= htmlspecialchars($lbl) ?></td><td><?= $valuesRegion[$idx] ?></td></tr>";
            <?php endforeach; ?>
        <?php endif; ?>
        excelContent += "</table><br><br>";

        // 6. Tabel Rincian Seluruh Transaksi
        excelContent += "<h2>RINCIAN SELURUH DATA TRANSAKSI</h2>";
        excelContent += document.getElementById('tableTransaksiDashboard').outerHTML;
        
        excelContent += "</body></html>";

        const blob = new Blob([excelContent], { type: 'application/vnd.ms-excel' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'Laporan_Dashboard_Penjualan.xls';
        a.click();

        // Catat log unduhan ke server via AJAX
        fetch('index.php?page=log_action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=UNDUH_LAPORAN_EXCEL&description=Mengunduh laporan Excel dashboard penjualan (Laporan_Dashboard_Penjualan.xls)'
        });
    }

    // 1. Multi-Line Chart (Year-over-Year)
    const ctxMultiLine = document.getElementById('multiLineChart').getContext('2d');
    new Chart(ctxMultiLine, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: <?= json_encode($multiLineDatasets) ?>
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // 2. Bar Chart (Top Item Group)
    const ctxBar = document.getElementById('barChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labelsBar) ?>,
            datasets: [{
                label: 'Qty Terjual',
                data: <?= json_encode($valuesBar) ?>,
                backgroundColor: '#198754',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // 3. Doughnut Chart (Top Customer)
    const ctxDonut = document.getElementById('donutChart').getContext('2d');
    new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($labelsDonut) ?>,
            datasets: [{
                data: <?= json_encode($valuesDonut) ?>,
                backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#6c757d']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } }
        }
    });

    // 4. Polar Area Chart (Komposisi Material)
    const ctxPolar = document.getElementById('polarChart').getContext('2d');
    new Chart(ctxPolar, {
        type: 'polarArea',
        data: {
            labels: <?= json_encode($labelsPolar) ?>,
            datasets: [{
                data: <?= json_encode($valuesPolar) ?>,
                backgroundColor: [
                    'rgba(255, 193, 7, 0.7)',
                    'rgba(13, 110, 253, 0.7)',
                    'rgba(25, 135, 84, 0.7)',
                    'rgba(220, 53, 69, 0.7)',
                    'rgba(111, 66, 193, 0.7)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    grid: {
                        color: 'rgba(0, 0, 0, 0.2)',
                        lineWidth: 1.5
                    },
                    ticks: {
                        backdropColor: 'transparent',
                        color: '#333',
                        font: { weight: 'bold' }
                    },
                    angleLines: {
                        color: 'rgba(0, 0, 0, 0.3)'
                    }
                }
            },
            plugins: { 
                legend: { position: 'bottom', labels: { boxWidth: 10, color: '#333' } } 
            }
        }
    });

    // 5. Region Bar Chart (Sebaran Wilayah)
    const ctxRegion = document.getElementById('regionChart').getContext('2d');
    new Chart(ctxRegion, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labelsRegion) ?>,
            datasets: [{
                label: 'Total Omzet (Rp)',
                data: <?= json_encode($valuesRegion) ?>,
                backgroundColor: '#dc3545',
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true } }
        }
    });
</script>