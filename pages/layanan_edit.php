<?php
// pages/layanan_edit.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    setFlash('error', 'ID layanan tidak valid.');
    header('Location: layanan.php');
    exit;
}

$layanan = $db->prepare("SELECT * FROM layanan WHERE id = ?");
$layanan->execute([$id]);
$l = $layanan->fetch();

if (!$l) {
    setFlash('error', 'Layanan tidak ditemukan.');
    header('Location: layanan.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_layanan') {
        $nama_layanan = clean($_POST['nama_layanan'] ?? '');
        $tipe         = clean($_POST['tipe'] ?? '');
        $is_active    = isset($_POST['is_active']) ? 1 : 0;
        $keterangan   = clean($_POST['keterangan'] ?? '');

        if (empty($nama_layanan)) {
            $errors[] = 'Nama layanan wajib diisi.';
        }
        if (!in_array($tipe, ['kiloan', 'satuan', 'meteran'])) {
            $errors[] = 'Tipe layanan tidak valid.';
        }

        if (empty($errors)) {
            $db->prepare("UPDATE layanan SET nama_layanan=?, tipe=?, is_active=?, keterangan=? WHERE id=?")
                ->execute([$nama_layanan, $tipe, $is_active, $keterangan, $id]);
            setFlash('success', 'Layanan berhasil diperbarui.');
            header('Location: layanan.php');
            exit;
        }

        // Re-populate with submitted values on error
        $l['nama_layanan'] = $nama_layanan;
        $l['tipe']         = $tipe;
        $l['is_active']    = $is_active;
        $l['keterangan']   = $keterangan;
    } elseif ($action === 'hapus_harga') {
        $harga_id = (int)$_POST['id'];
        $db->prepare("DELETE FROM harga_layanan WHERE id=? AND layanan_id=?")->execute([$harga_id, $id]);
        setFlash('success', 'Harga dihapus.');
        header("Location: layanan_edit.php?id=$id");
        exit;
    } elseif ($action === 'edit_harga') {
        $harga_id = (int)$_POST['id'];
        $harga    = (float)str_replace(['.', ','], ['', '.'], $_POST['harga']);
        $db->prepare("UPDATE harga_layanan SET harga=? WHERE id=? AND layanan_id=?")->execute([$harga, $harga_id, $id]);
        setFlash('success', 'Harga diperbarui.');
        header("Location: layanan_edit.php?id=$id");
        exit;
    } elseif ($action === 'tambah_harga') {
        $label = clean($_POST['label_durasi']);
        $jam   = (int)$_POST['jam_estimasi'];
        $harga = (float)str_replace(['.', ','], ['', '.'], $_POST['harga']);
        $db->prepare("INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES (?,?,?,?)")
            ->execute([$id, $label, $jam, $harga]);
        setFlash('success', 'Harga baru ditambahkan.');
        header("Location: layanan_edit.php?id=$id");
        exit;
    }
}

// Fetch harga list
$stmt = $db->prepare("SELECT * FROM harga_layanan WHERE layanan_id=? ORDER BY jam_estimasi ASC");
$stmt->execute([$id]);
$harga_list = $stmt->fetchAll();

$pageTitle = 'Edit Layanan';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
        <h1 class="page-title"><i class="bi bi-pencil-square me-2 text-fnr-blue"></i>Edit Layanan</h1>
        <p class="page-subtitle">Perbarui informasi layanan dan tarif</p>
    </div>
    <a href="layanan.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Edit Layanan Info -->
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0 fw-700"><i class="bi bi-info-circle me-2 text-fnr-blue"></i>Informasi Layanan</h6>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="update_layanan">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Nama Layanan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_layanan" class="form-control"
                        value="<?= htmlspecialchars($l['nama_layanan']) ?>"
                        placeholder="Cth: Cuci Kering, Cuci Setrika" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600">Tipe <span class="text-danger">*</span></label>
                    <select name="tipe" class="form-select" required>
                        <option value="kiloan" <?= $l['tipe'] === 'kiloan'  ? 'selected' : '' ?>>Kiloan (per kg)</option>
                        <option value="satuan" <?= $l['tipe'] === 'satuan'  ? 'selected' : '' ?>>Satuan (per pcs)</option>
                        <option value="meteran" <?= $l['tipe'] === 'meteran' ? 'selected' : '' ?>>Meteran (per m²)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600">Status</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                            <?= $l['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">
                            <?= $l['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                        </label>
                    </div>
                </div>
                <?php if (isset($l['keterangan'])): ?>
                    <div class="col-12">
                        <label class="form-label fw-600">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2"
                            placeholder="Deskripsi singkat layanan (opsional)"><?= htmlspecialchars($l['keterangan'] ?? '') ?></textarea>
                    </div>
                <?php endif; ?>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                </button>
                <a href="layanan.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<!-- Harga / Durasi -->
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0 fw-700"><i class="bi bi-currency-dollar me-2 text-fnr-blue"></i>Daftar Harga &amp; Durasi</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($harga_list as $h): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="border rounded-fnr p-3 position-relative bg-light" style="border-color:var(--fnr-border)!important;">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge bg-primary"><?= htmlspecialchars($h['label_durasi']) ?></span>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="hapus_harga">
                                <input type="hidden" name="id" value="<?= $h['id'] ?>">
                                <button class="btn btn-sm btn-link text-danger p-0" data-confirm="Hapus harga ini?">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </form>
                        </div>
                        <form method="POST" class="d-flex gap-2 align-items-center">
                            <input type="hidden" name="action" value="edit_harga">
                            <input type="hidden" name="id" value="<?= $h['id'] ?>">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text text-xs">Rp</span>
                                <input type="number" name="harga" class="form-control form-control-sm"
                                    value="<?= $h['harga'] ?>" min="0" step="500">
                                <button class="btn btn-sm btn-success" title="Simpan harga">
                                    <i class="bi bi-check2"></i>
                                </button>
                            </div>
                        </form>
                        <div class="text-muted mt-1" style="font-size:.75rem;">
                            <i class="bi bi-clock me-1"></i><?= $h['jam_estimasi'] ?> jam estimasi
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Tambah harga baru -->
            <div class="col-sm-6 col-lg-3">
                <div class="border border-dashed rounded-fnr p-3 h-100 d-flex flex-column justify-content-center"
                    style="border-color: var(--fnr-blue-light)!important; background:#f0f7ff;">
                    <p class="text-primary fw-600 small mb-2"><i class="bi bi-plus-circle me-1"></i>Tambah Durasi</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="tambah_harga">
                        <input type="text" name="label_durasi" class="form-control form-control-sm mb-2"
                            placeholder="Cth: Express 6 Jam" required>
                        <input type="number" name="jam_estimasi" class="form-control form-control-sm mb-2"
                            placeholder="Estimasi (jam)" min="1" required>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Rp</span>
                            <input type="number" name="harga" class="form-control" placeholder="Harga" min="0" required>
                            <button class="btn btn-primary btn-sm">Tambah</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (empty($harga_list)): ?>
                <div class="col-12">
                    <div class="text-center py-3 text-muted">
                        <i class="bi bi-tags fs-3 opacity-25 d-block mb-2"></i>
                        <small>Belum ada harga. Tambahkan durasi pertama di atas.</small>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Zona Berbahaya -->
<div class="card border-danger">
    <div class="card-header bg-danger bg-opacity-10 border-danger">
        <h6 class="mb-0 fw-700 text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Zona Berbahaya</h6>
    </div>
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <p class="mb-0 fw-600">Hapus Layanan Ini</p>
            <small class="text-muted">Menghapus layanan beserta semua data harga secara permanen.</small>
        </div>
        <form method="POST" action="layanan.php">
            <input type="hidden" name="action" value="hapus">
            <input type="hidden" name="id" value="<?= $l['id'] ?>">
            <button class="btn btn-danger"
                data-confirm="Hapus layanan <?= htmlspecialchars($l['nama_layanan']) ?> beserta semua harganya?">
                <i class="bi bi-trash me-1"></i> Hapus Layanan
            </button>
        </form>
    </div>
</div>

<script>
    // Update status label on toggle
    document.getElementById('is_active')?.addEventListener('change', function() {
        this.nextElementSibling.textContent = this.checked ? 'Aktif' : 'Nonaktif';
    });
</script>

<?php require_once '../includes/footer.php'; ?>