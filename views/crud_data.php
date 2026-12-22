<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Kelola Data Transaksi</h2>
            <p class="text-muted mb-0">Tambah, ubah, atau hapus data transaksi penjualan.</p>
        </div>
        <?php if (isset($dataEdit)): ?>
            <a href="index.php?page=crud" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Batal Edit</a>
        <?php endif; ?>
    </div>
    
    <!-- FORM TAMBAH / EDIT -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 py-3 px-4">
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi <?= isset($dataEdit) ? 'bi-pencil-square text-warning' : 'bi-plus-circle text-primary' ?> me-2"></i> 
                <?= isset($dataEdit) ? 'Edit Data Transaksi (ID: ' . $dataEdit['id'] . ')' : 'Tambah Data Transaksi Baru' ?>
            </h5>
        </div>
        <div class="card-body p-4">
            <form action="index.php?page=crud&action=index" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <?php if (isset($dataEdit)): ?>
                    <input type="hidden" name="id" value="<?= $dataEdit['id'] ?>">
                    <input type="hidden" name="update" value="1">
                <?php else: ?>
                    <input type="hidden" name="tambah" value="1">
                <?php endif; ?>

                <div class="row g-3">
                    <?php 
                    $fields = [
                        'tgl_order'=>['type'=>'date','label'=>'Tanggal'], 'customer_id'=>['type'=>'text','label'=>'ID Cust'],
                        'customer_name'=>['type'=>'text','label'=>'Nama Cust'], 'pic_name'=>['type'=>'text','label'=>'PIC'],
                        'alamat'=>['type'=>'text','label'=>'Alamat'], 'po_number'=>['type'=>'text','label'=>'PO Number'],
                        'item_group'=>['type'=>'select','label'=>'Group'], 
                        'item'=>['type'=>'select','label'=>'Item'],       
                        'material'=>['type'=>'select','label'=>'Material'], // Diubah jadi select juga
                        'customize'=>['type'=>'text','label'=>'Custom'], 'ukuran'=>['type'=>'text','label'=>'Ukuran'], 
                        'qty_order'=>['type'=>'number','label'=>'Qty'], 'price'=>['type'=>'number','label'=>'Harga Satuan'], 
                        'total_price'=>['type'=>'number','label'=>'Total Harga']
                    ];
                    
                    foreach($fields as $name => $f): ?>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold"><?= $f['label'] ?></label>
                            
                            <?php if ($name == 'item_group'): ?>
                                <select name="item_group" id="item_group" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih Group --</option>
                                </select>
                            <?php elseif ($name == 'item'): ?>
                                <select name="item" id="item" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih Item --</option>
                                </select>
                            <?php elseif ($name == 'material'): ?>
                                <select name="material" id="material" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih Material --</option>
                                </select>
                            <?php else: ?>
                                <input type="<?= $f['type'] ?>" name="<?= $name ?>" class="form-control form-control-sm" 
                                       value="<?= htmlspecialchars($dataEdit[$name] ?? '') ?>" 
                                       <?= in_array($name, ['pic_name', 'alamat', 'po_number', 'customize', 'ukuran']) ? '' : 'required' ?>
                                       <?= $name == 'total_price' ? 'readonly style="background-color: #f8f9fa;"' : '' ?>> <!-- Auto-calculate readonly -->
                            <?php endif; ?>
                            
                        </div>
                    <?php endforeach; ?>

                    <div class="col-12 mt-3">
                        <button type="submit" class="btn btn-<?= isset($dataEdit) ? 'warning text-dark fw-bold' : 'primary' ?> btn-sm px-4 shadow-sm">
                            <i class="bi <?= isset($dataEdit) ? 'bi-check-circle' : 'bi-save' ?> me-1"></i> 
                            <?= isset($dataEdit) ? 'Update Perubahan Data' : 'Simpan Data' ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL SELURUH KOLOM -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 py-3 px-4">
            <h5 class="fw-bold text-dark mb-0"><i class="bi bi-table text-primary me-2"></i> Rincian Seluruh Data Transaksi</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive w-100" style="max-height: 500px; overflow-x: auto;">
                <table class="table table-hover align-middle mb-0 text-nowrap" style="font-size: 0.85rem;">
                    <thead class="table-light text-uppercase text-secondary sticky-top">
                        <tr>
                            <th class="py-3 px-3 text-center">No</th>
                            <th class="py-3 px-3 text-center">Aksi</th>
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
                                    <td class="text-center py-3 px-3">
                                        <div class="d-inline-flex gap-1">
                                            <a href="index.php?page=crud&action=edit&id=<?= $row['id'] ?>" class="btn btn-warning btn-sm px-2 py-1 rounded-2 text-dark shadow-sm" title="Edit Data">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="index.php?page=crud&action=delete&id=<?= $row['id'] ?>" class="btn btn-danger btn-sm px-2 py-1 rounded-2 text-white shadow-sm" onclick="return confirm('Yakin ingin menghapus data ini?')" title="Hapus Data">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 font-monospace"><?= !empty($row['tgl_order']) ? date('d-m-Y', strtotime($row['tgl_order'])) : '-' ?></td>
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
                                <td colspan="18" class="text-center py-5 text-muted">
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

<!-- SCRIPT UNTUK DYNAMIC DROPDOWN & PERHITUNGAN OTOMATIS -->
<script>
    // 1. DATA MASTER GROUP -> ITEM
    const dataKategori = {
        "Tas Jinjing": ["Goodie Bag", "Tas Punggung", "Tas Jinjing D300", "Tas Jinjing Spundbond"],
        "Kaos": ["Kaos Lengan Pendek", "Kaos Lengan Panjang"],
        "Pouch": ["Pouch micro"],
        "Tas Punggung": ["Tas Punggung"],
        "Pulpen": ["Pulpen"]
    };

    // 2. DATA MASTER ITEM -> MATERIAL
    const dataMaterial = {
        "Goodie Bag": ["Mika Putih", "Mika Tebal", "Spunbond"],
        "Kaos Lengan Pendek": ["Katun Combed"],
        "Kaos Lengan Panjang": ["Katun Combed"],
        "Pouch micro": ["Micro biru kombinasi Spon Coklat", "Micro biru kom", "Spunbond"],
        "Tas Punggung": ["kanvas", "D300"],
        "Pulpen": ["Faster"],
        "Tas Jinjing D300": ["D300"],
        "Tas Jinjing Spundbond": ["Spundbond"]
    };

    const groupSelect = document.getElementById('item_group');
    const itemSelect = document.getElementById('item');
    const materialSelect = document.getElementById('material');

    // === LOGIKA DYNAMIC DROPDOWN ===
    
    // Fungsi mengisi dropdown Group
    function populateGroups(selectedGroup = '') {
        groupSelect.innerHTML = '<option value="">-- Pilih Group --</option>';
        for (const group in dataKategori) {
            const option = document.createElement('option');
            option.value = group;
            option.textContent = group;
            if (group === selectedGroup) option.selected = true;
            groupSelect.appendChild(option);
        }
    }

    // Fungsi mengisi dropdown Item
    function populateItems(groupName, selectedItem = '') {
        itemSelect.innerHTML = '<option value="">-- Pilih Item --</option>';
        materialSelect.innerHTML = '<option value="">-- Pilih Material --</option>'; // Reset material
        if (dataKategori[groupName]) {
            dataKategori[groupName].forEach(item => {
                const option = document.createElement('option');
                option.value = item;
                option.textContent = item;
                if (item === selectedItem) option.selected = true;
                itemSelect.appendChild(option);
            });
        }
    }

    // Fungsi mengisi dropdown Material
    function populateMaterials(itemName, selectedMaterial = '') {
        materialSelect.innerHTML = '<option value="">-- Pilih Material --</option>';
        if (dataMaterial[itemName]) {
            dataMaterial[itemName].forEach(mat => {
                const option = document.createElement('option');
                option.value = mat;
                option.textContent = mat;
                if (mat === selectedMaterial) option.selected = true;
                materialSelect.appendChild(option);
            });
        }
    }

    // Event Listener Perubahan Group
    groupSelect.addEventListener('change', function() {
        populateItems(this.value);
    });

    // Event Listener Perubahan Item
    itemSelect.addEventListener('change', function() {
        populateMaterials(this.value);
    });

    // Inisialisasi awal saat mode Edit
    const currentGroup = "<?= $dataEdit['item_group'] ?? '' ?>";
    const currentItem = "<?= $dataEdit['item'] ?? '' ?>";
    const currentMaterial = "<?= $dataEdit['material'] ?? '' ?>";

    populateGroups(currentGroup);
    if (currentGroup) {
        populateItems(currentGroup, currentItem);
        if (currentItem) {
            populateMaterials(currentItem, currentMaterial);
        }
    }


    // === LOGIKA PERHITUNGAN OTOMATIS (AUTO CALCULATE) ===
    
    const qtyInput = document.querySelector('input[name="qty_order"]');
    const priceInput = document.querySelector('input[name="price"]');
    const totalInput = document.querySelector('input[name="total_price"]');

    function calculateTotal() {
        const qty = parseFloat(qtyInput.value) || 0;
        const price = parseFloat(priceInput.value) || 0;
        totalInput.value = qty * price;
    }

    // Jalankan hitung otomatis setiap kali Qty atau Harga diketik/berubah
    qtyInput.addEventListener('input', calculateTotal);
    priceInput.addEventListener('input', calculateTotal);

</script>