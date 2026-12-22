<style>
    /* Mengunci ukuran sidebar agar konsisten */
    #sidebar {
        min-width: 260px;
        max-width: 260px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        overflow-x: hidden;
        background-color: #ffffff;
    }
    
    /* Ukuran saat sidebar ditutup (collapsed) */
    #sidebar.toggled {
        min-width: 80px;
        max-width: 80px;
    }

    /* Menyembunyikan teks saat ditutup */
    #sidebar.toggled .sidebar-text,
    #sidebar.toggled .sidebar-heading {
        display: none;
    }

    /* Merapikan ikon saat ditutup */
    #sidebar.toggled .nav-link {
        text-align: center;
        padding-left: 0;
        padding-right: 0;
        display: flex;
        justify-content: center;
    }
    
    #sidebar.toggled .bi-icon {
        margin-right: 0 !important;
        font-size: 1.4rem;
    }

    /* Nav Link Styling */
    .nav-link {
        border-radius: 10px;
        color: var(--text-muted);
        font-weight: 500;
        transition: all 0.2s;
        margin-bottom: 0.5rem;
    }
    
    .nav-link:hover {
        background-color: #f1f5f9;
        color: var(--primary-color);
        transform: translateX(4px);
    }
    
    .nav-link.active {
        background-color: rgba(79, 70, 229, 0.1) !important;
        color: var(--primary-color) !important;
        font-weight: 600;
    }
    
    .nav-link .bi-icon {
        transition: transform 0.2s;
    }
    
    .nav-link:hover .bi-icon {
        transform: scale(1.15);
    }
</style>

<div id="sidebar" class="d-flex flex-column p-3 shadow-sm h-100 border-end" style="z-index: 1020;">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-2">
        <h6 class="fw-bold text-muted mb-0 px-2 sidebar-heading" style="font-size: 0.75rem; letter-spacing: 1px;">MENU UTAMA</h6>
        
        <!-- Tombol untuk Buka/Tutup Sidebar -->
        <button id="toggleSidebar" class="btn btn-sm btn-light border shadow-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
            <i class="bi bi-chevron-left text-secondary" id="sidebarToggleIcon"></i>
        </button>
    </div>
    
    <ul class="nav nav-pills flex-column mb-auto mt-2 w-100">
        <li class="nav-item">
            <a href="index.php?page=dashboard" class="nav-link d-flex align-items-center <?= (!isset($_GET['page']) || $_GET['page'] == 'dashboard') ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill bi-icon fs-5 me-3"></i>
                <span class="sidebar-text">Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="index.php?page=prediksi" class="nav-link d-flex align-items-center <?= (isset($_GET['page']) && $_GET['page'] == 'prediksi') ? 'active' : '' ?>">
                <i class="bi bi-graph-up-arrow bi-icon fs-5 me-3"></i>
                <span class="sidebar-text">Prediksi AI (LSTM)</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="index.php?page=crud" class="nav-link d-flex align-items-center <?= (isset($_GET['page']) && $_GET['page'] == 'crud') ? 'active' : '' ?>">
                <i class="bi bi-database-fill bi-icon fs-5 me-3"></i>
                <span class="sidebar-text">Kelola Data</span>
            </a>
        </li>

        <!-- MENU KHUSUS ADMIN -->
        <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
        <li class="nav-item mt-3 pt-3 border-top">
            <a href="index.php?page=users" class="nav-link d-flex align-items-center <?= (isset($_GET['page']) && $_GET['page'] == 'users') ? 'active' : '' ?>">
                <i class="bi bi-people-fill bi-icon fs-5 me-3 text-warning"></i>
                <span class="sidebar-text">Manajemen User</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="index.php?page=logs" class="nav-link d-flex align-items-center <?= (isset($_GET['page']) && $_GET['page'] == 'logs') ? 'active' : '' ?>">
                <i class="bi bi-journal-text bi-icon fs-5 me-3 text-info"></i>
                <span class="sidebar-text">Log Aktivitas</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</div>

<!-- Script untuk mengaktifkan fungsi buka tutup -->
<script>
    document.getElementById('toggleSidebar').addEventListener('click', function() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('toggled');
        
        const icon = document.getElementById('sidebarToggleIcon');
        if (sidebar.classList.contains('toggled')) {
            icon.classList.remove('bi-chevron-left');
            icon.classList.add('bi-chevron-right');
        } else {
            icon.classList.remove('bi-chevron-right');
            icon.classList.add('bi-chevron-left');
        }
    });
</script>