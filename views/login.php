<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        body {
            /* Latar belakang gradient yang modern dan lembut */
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        .card-login {
            border-radius: 1.2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            backdrop-filter: blur(10px);
            background-color: rgba(255, 255, 255, 0.95);
        }
        .form-floating > label {
            color: #6c757d;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
    <div class="container px-3" style="max-width: 420px;">
        <div class="card card-login border-0 p-4 p-md-5">
            
            <!-- Header Login -->
            <div class="text-center mb-4">
                <div class="bg-primary bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm mb-3" style="width: 65px; height: 65px;">
                    <i class="bi bi-shield-lock-fill fs-2"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">Selamat Datang</h4>
                <p class="text-muted small">Silakan login untuk mengakses sistem</p>
            </div>

            <!-- Pesan Error -->
            <?php if(isset($error)): ?>
                <div class="alert alert-danger d-flex align-items-center py-2 px-3 shadow-sm border-0 rounded-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div class="small fw-medium"><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <!-- Form Login -->
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                
                <div class="form-floating mb-3">
                    <input type="text" name="username" class="form-control rounded-3" id="floatingUsername" placeholder="Username" required autocomplete="off">
                    <label for="floatingUsername"><i class="bi bi-person me-1"></i> Username</label>
                </div>
                
                <div class="form-floating mb-4">
                    <input type="password" name="password" class="form-control rounded-3" id="floatingPassword" placeholder="Password" required>
                    <label for="floatingPassword"><i class="bi bi-key me-1"></i> Password</label>
                </div>
                
                <button type="submit" class="btn btn-primary bg-gradient w-100 py-2 fs-5 fw-bold rounded-pill shadow-sm transition">
                    Masuk <i class="bi bi-box-arrow-in-right ms-1"></i>
                </button>
            </form>
            
        </div>
        
        <!-- Footer Login -->
        <div class="text-center mt-4 text-muted small">
            &copy; <?= date('Y') ?> Sistem Manajemen Transaksi
        </div>
    </div>
</body>
</html>