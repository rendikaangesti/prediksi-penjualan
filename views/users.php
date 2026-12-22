<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Manajemen User</h2>
            <p class="text-muted mb-0">Kelola hak akses pengguna sistem.</p>
        </div>
        <?php if (isset($dataEdit)): ?>
            <a href="index.php?page=users" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Batal Edit</a>
        <?php endif; ?>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form action="index.php?page=users&action=index" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <?php if (isset($dataEdit)): ?>
                    <input type="hidden" name="id" value="<?= $dataEdit['id'] ?>">
                    <input type="hidden" name="update" value="1">
                <?php else: ?>
                    <input type="hidden" name="tambah" value="1">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" name="username" class="form-control form-control-sm" value="<?= htmlspecialchars($dataEdit['username'] ?? '') ?>" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Password <?= isset($dataEdit) ? '<span class="text-muted fw-normal">(Kosongkan jika tidak diganti)</span>' : '' ?></label>
                        <input type="password" name="password" class="form-control form-control-sm" <?= isset($dataEdit) ? '' : 'required' ?>>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Role</label>
                        <select name="role" class="form-select form-select-sm" required>
                            <option value="staff" <?= (isset($dataEdit) && $dataEdit['role'] == 'staff') ? 'selected' : '' ?>>Staff</option>
                            <option value="admin" <?= (isset($dataEdit) && $dataEdit['role'] == 'admin') ? 'selected' : '' ?>>Administrator</option>
                        </select>
                    </div>

                    <div class="col-12 mt-3">
                        <button type="submit" class="btn btn-<?= isset($dataEdit) ? 'warning text-dark fw-bold' : 'primary' ?> btn-sm px-4 shadow-sm">
                            <i class="bi bi-save me-1"></i> <?= isset($dataEdit) ? 'Update User' : 'Simpan User' ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 px-4 text-center" style="width: 5%;">No</th>
                            <th class="py-3 px-3">Username</th>
                            <th class="py-3 px-3 text-center">Role</th>
                            <th class="py-3 px-3 text-center">Tgl Terdaftar</th>
                            <th class="py-3 px-4 text-center" style="width: 15%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($dataUsers as $u): ?>
                            <tr>
                                <td class="py-3 px-4 text-center text-muted fw-semibold"><?= $no++ ?></td>
                                <td class="py-3 px-3 fw-bold text-dark"><?= htmlspecialchars($u['username']) ?></td>
                                <td class="py-3 px-3 text-center">
                                    <span class="badge bg-<?= $u['role'] == 'admin' ? 'danger' : 'primary' ?> bg-opacity-10 text-<?= $u['role'] == 'admin' ? 'danger' : 'primary' ?> border border-<?= $u['role'] == 'admin' ? 'danger' : 'primary' ?> rounded-pill px-3">
                                        <?= strtoupper($u['role']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-monospace text-secondary text-center text-sm">
                                    <?= isset($u['created_at']) ? date('d-m-Y H:i', strtotime($u['created_at'])) : '-' ?>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="index.php?page=users&action=edit&id=<?= $u['id'] ?>" class="btn btn-warning btn-sm px-2 py-1 rounded-2 text-dark shadow-sm" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <a href="index.php?page=users&action=delete&id=<?= $u['id'] ?>" class="btn btn-danger btn-sm px-2 py-1 rounded-2 text-white shadow-sm" onclick="return confirm('Yakin ingin menghapus akun ini?')" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>