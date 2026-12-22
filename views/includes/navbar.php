<nav class="navbar navbar-expand-lg px-4 shadow-sm" style="background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(0,0,0,0.05); z-index: 1030;">
    <a class="navbar-brand text-primary-custom d-flex align-items-center gap-2" href="index.php?page=dashboard">
        <div class="bg-primary-custom text-white rounded p-1 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
            <i class="bi bi-graph-up-arrow"></i>
        </div>
        <span>Sistem LSTM</span>
    </a>
    <div class="ms-auto d-flex align-items-center gap-3">
        <div class="d-flex flex-column align-items-end text-end">
            <span class="text-dark fw-semibold lh-1" style="font-size: 0.9rem;"><?= htmlspecialchars($_SESSION['user'] ?? 'User') ?></span>
            <span class="text-muted lh-1 mt-1" style="font-size: 0.75rem; text-transform: capitalize;"><?= htmlspecialchars($_SESSION['role'] ?? 'Guest') ?></span>
        </div>
        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center border" style="width: 40px; height: 40px;">
            <i class="bi bi-person-fill text-secondary fs-5"></i>
        </div>
        <a href="index.php?page=logout" class="btn btn-outline-danger btn-sm rounded-pill px-3 ms-2 d-flex align-items-center gap-1">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</nav>