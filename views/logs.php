<?php
// Warna badge per jenis aksi
function getBadgeClass($action) {
    $map = [
        'LOGIN'               => 'success',
        'LOGOUT'              => 'secondary',
        'LOGIN_GAGAL'         => 'danger',
        'TAMBAH_DATA'         => 'primary',
        'EDIT_DATA'           => 'warning',
        'HAPUS_DATA'          => 'danger',
        'TAMBAH_USER'         => 'primary',
        'EDIT_USER'           => 'warning',
        'HAPUS_USER'          => 'danger',
        'RUN_PREDIKSI_AI'     => 'info',
        'RUN_PREDIKSI_GAGAL'  => 'danger',
        'UNDUH_LAPORAN_EXCEL' => 'success',
    ];
    return $map[$action] ?? 'secondary';
}
function getActionIcon($action) {
    $map = [
        'LOGIN'               => 'bi-box-arrow-in-right',
        'LOGOUT'              => 'bi-box-arrow-right',
        'LOGIN_GAGAL'         => 'bi-shield-x',
        'TAMBAH_DATA'         => 'bi-plus-circle-fill',
        'EDIT_DATA'           => 'bi-pencil-fill',
        'HAPUS_DATA'          => 'bi-trash-fill',
        'TAMBAH_USER'         => 'bi-person-plus-fill',
        'EDIT_USER'           => 'bi-person-fill-gear',
        'HAPUS_USER'          => 'bi-person-dash-fill',
        'RUN_PREDIKSI_AI'     => 'bi-cpu-fill',
        'RUN_PREDIKSI_GAGAL'  => 'bi-exclamation-triangle-fill',
        'UNDUH_LAPORAN_EXCEL' => 'bi-file-earmark-excel-fill',
    ];
    return $map[$action] ?? 'bi-activity';
}
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<div class="container-fluid px-4 py-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-journal-text text-primary me-2"></i>Log Aktivitas</h3>
            <p class="text-muted mb-0">Riwayat seluruh kegiatan pengguna di dalam sistem (Audit Trail).</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="badge bg-primary rounded-pill px-3 py-2 fs-6">
                <i class="bi bi-list-ul me-1"></i><?= number_format(count($logs)) ?> Entri
            </span>
        </div>
    </div>

    <!-- Kartu Ringkasan -->
    <?php
    $countLogin    = count(array_filter($logs, fn($l) => $l['action'] === 'LOGIN'));
    $countFail     = count(array_filter($logs, fn($l) => $l['action'] === 'LOGIN_GAGAL'));
    $countHapus    = count(array_filter($logs, fn($l) => in_array($l['action'], ['HAPUS_DATA','HAPUS_USER'])));
    $countPrediksi = count(array_filter($logs, fn($l) => $l['action'] === 'RUN_PREDIKSI_AI'));
    ?>
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-success bg-opacity-10 border-start border-success border-4">
                <small class="text-success fw-bold"><i class="bi bi-box-arrow-in-right me-1"></i>Total Login Berhasil</small>
                <h4 class="fw-bold mt-1 mb-0"><?= $countLogin ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-danger bg-opacity-10 border-start border-danger border-4">
                <small class="text-danger fw-bold"><i class="bi bi-shield-x me-1"></i>Login Gagal</small>
                <h4 class="fw-bold mt-1 mb-0"><?= $countFail ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-warning bg-opacity-10 border-start border-warning border-4">
                <small class="text-warning-emphasis fw-bold"><i class="bi bi-trash-fill me-1"></i>Total Data Dihapus</small>
                <h4 class="fw-bold mt-1 mb-0"><?= $countHapus ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-info bg-opacity-10 border-start border-info border-4">
                <small class="text-info-emphasis fw-bold"><i class="bi bi-cpu-fill me-1"></i>Prediksi AI Dijalankan</small>
                <h4 class="fw-bold mt-1 mb-0"><?= $countPrediksi ?></h4>
            </div>
        </div>
    </div>

    <!-- Tabel Log -->
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-table text-secondary me-2"></i>Detail Riwayat Kegiatan</h6>
        <?php if (empty($logs)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-clipboard-x fs-1 d-block mb-3"></i>
                <p class="mb-0">Belum ada aktivitas yang tercatat. Riwayat akan muncul di sini setelah ada aktivitas di sistem.</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table id="logsTable" class="table table-hover align-middle" style="font-size: 0.88rem; width:100%;">
                <thead class="table-light">
                    <tr>
                        <th class="py-3 px-3">#</th>
                        <th class="py-3 px-3">Waktu</th>
                        <th class="py-3 px-3">User</th>
                        <th class="py-3 px-3">Role</th>
                        <th class="py-3 px-3">Aksi</th>
                        <th class="py-3 px-3">Keterangan</th>
                        <th class="py-3 px-3">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $i => $log): ?>
                    <tr>
                        <td class="px-3 text-muted"><?= $i + 1 ?></td>
                        <td class="px-3 text-nowrap">
                            <span class="fw-semibold"><?= date('d M Y', strtotime($log['created_at'])) ?></span><br>
                            <small class="text-muted"><?= date('H:i:s', strtotime($log['created_at'])) ?></small>
                        </td>
                        <td class="px-3 fw-semibold">
                            <i class="bi bi-person-circle text-secondary me-1"></i>
                            <?= htmlspecialchars($log['username']) ?>
                        </td>
                        <td class="px-3">
                            <span class="badge bg-<?= $log['role'] === 'admin' ? 'dark' : 'primary' ?> bg-opacity-75 rounded-pill">
                                <?= htmlspecialchars(ucfirst($log['role'])) ?>
                            </span>
                        </td>
                        <td class="px-3">
                            <span class="badge bg-<?= getBadgeClass($log['action']) ?> bg-opacity-90 rounded-pill px-3 py-2">
                                <i class="bi <?= getActionIcon($log['action']) ?> me-1"></i>
                                <?= htmlspecialchars($log['action']) ?>
                            </span>
                        </td>
                        <td class="px-3 text-wrap" style="max-width: 350px;">
                            <?= htmlspecialchars($log['description']) ?>
                        </td>
                        <td class="px-3 font-monospace text-muted" style="font-size:0.8rem;">
                            <?= htmlspecialchars($log['ip_address'] ?? '-') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- DataTables Scripts -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
    $(document).ready(function () {
        $('#logsTable').DataTable({
            order: [[0, 'asc']],
            pageLength: 25,
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ entri",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                paginate: { previous: "Sebelumnya", next: "Berikutnya" },
                zeroRecords: "Tidak ada data yang cocok",
                emptyTable: "Belum ada data log"
            },
            columnDefs: [
                { targets: [0], width: "40px" },
                { targets: [1], width: "120px" },
                { targets: [6], width: "110px" },
            ]
        });
    });
</script>
