<?php
// pages/layanan.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db = getDB();

// Handle toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE layanan SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        setFlash('success', 'Status layanan diperbarui.');
    } elseif ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM layanan WHERE id=?")->execute([$id]);
        setFlash('success', 'Layanan dihapus.');
    } elseif ($action === 'hapus_harga') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM harga_layanan WHERE id=?")->execute([$id]);
        setFlash('success', 'Harga dihapus.');
    } elseif ($action === 'edit_harga') {
        $id    = (int)$_POST['id'];
        $harga = (float)str_replace(['.', ','], ['', '.'], $_POST['harga']);
        $db->prepare("UPDATE harga_layanan SET harga=? WHERE id=?")->execute([$harga, $id]);
        setFlash('success', 'Harga diperbarui.');
    } elseif ($action === 'tambah_harga') {
        $layanan_id   = (int)$_POST['layanan_id'];
        $label        = clean($_POST['label_durasi']);
        $jam          = (int)$_POST['jam_estimasi'];
        $harga        = (float)str_replace(['.', ','], ['', '.'], $_POST['harga']);
        $db->prepare("INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES (?,?,?,?)")
            ->execute([$layanan_id, $label, $jam, $harga]);
        setFlash('success', 'Harga baru ditambahkan.');
    }
    header('Location: layanan.php');
    exit;
}

// Fetch all services with prices
$layanan = $db->query("SELECT * FROM layanan ORDER BY nama_layanan ASC")->fetchAll();
foreach ($layanan as &$l) {
    $stmt = $db->prepare("SELECT * FROM harga_layanan WHERE layanan_id=? ORDER BY jam_estimasi ASC");
    $stmt->execute([$l['id']]);
    $l['harga_list'] = $stmt->fetchAll();
}
unset($l);

$pageTitle = 'Manajemen Layanan';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
        <h1 class="page-title"><i class="bi bi-grid me-2 text-fnr-blue"></i>Layanan &amp; Harga</h1>
        <p class="page-subtitle">Kelola layanan dan tarif laundry</p>
    </div>
    <a href="layanan_tambah.php" class="btn btn-primary">
        <i class="bi bi-plus-circle-fill"></i> Tambah Layanan
    </a>
</div>

<?php foreach ($layanan as $l): ?>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <div>
                    <h6 class="mb-0 fw-700"><?= htmlspecialchars($l['nama_layanan']) ?></h6>
                    <small class="text-muted">
                        <i class="bi bi-tag me-1"></i>
                        <?= $l['tipe'] === 'kiloan' ? 'Kiloan (per kg)' : ($l['tipe'] === 'satuan' ? 'Satuan (per pcs)' : 'Meteran (per m²)') ?>
                    </small>
                </div>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <span class="badge <?= $l['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $l['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                </span>
                <a href="layanan_edit.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                    <button class="btn btn-sm btn-outline-warning" title="<?= $l['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                        <i class="bi bi-<?= $l['is_active'] ? 'toggle-on' : 'toggle-off' ?>"></i>
                    </button>
                </form>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="hapus">
                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"
                        data-confirm="Hapus layanan <?= htmlspecialchars($l['nama_layanan']) ?> beserta semua harganya?">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-3">
                <?php foreach ($l['harga_list'] as $h): ?>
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

                <!-- Add price form -->
                <div class="col-sm-6 col-lg-3">
                    <div class="border border-dashed rounded-fnr p-3 h-100 d-flex flex-column justify-content-center"
                        style="border-color: var(--fnr-blue-light)!important; background:#f0f7ff;">
                        <p class="text-primary fw-600 small mb-2"><i class="bi bi-plus-circle me-1"></i>Tambah Durasi</p>
                        <form method="POST">
                            <input type="hidden" name="action" value="tambah_harga">
                            <input type="hidden" name="layanan_id" value="<?= $l['id'] ?>">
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
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if (empty($layanan)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-inbox fs-1 text-muted opacity-25 d-block mb-3"></i>
            <p class="text-muted">Belum ada layanan. <a href="layanan_tambah.php">Tambahkan layanan pertama</a>.</p>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>