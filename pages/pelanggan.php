<?php
// pages/pelanggan.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db   = getDB();
$user = currentUser();

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $id      = (int)($_POST['id'] ?? 0);
    $nama    = clean($_POST['nama'] ?? '');
    $no_hp   = clean($_POST['no_hp'] ?? '');
    $alamat  = clean($_POST['alamat'] ?? '');

    if ($action === 'tambah') {
        if (!$nama) {
            $error = 'Nama wajib diisi.';
        } else {
            // Cek duplikat nama
            $cekNama = $db->prepare("SELECT id FROM pelanggan WHERE LOWER(nama) = LOWER(?)");
            $cekNama->execute([$nama]);
            if ($cekNama->fetch()) {
                $error = "Nama <strong>$nama</strong> sudah terdaftar. Gunakan nama yang berbeda.";
            }

            if (!$error && $no_hp) {
                $cek = $db->prepare("SELECT id FROM pelanggan WHERE no_hp=?");
                $cek->execute([$no_hp]);
                if ($cek->fetch()) {
                    $error = 'Nomor HP sudah terdaftar.';
                }
            }

            if (!$error) {
                $db->prepare("INSERT INTO pelanggan (nama,no_hp,alamat,created_at) VALUES (?,?,?,NOW())")
                    ->execute([$nama, $no_hp, $alamat]);
                setFlash('success', "Pelanggan <strong>$nama</strong> berhasil ditambahkan!");
                header('Location: pelanggan.php');
                exit;
            }
        }
    } elseif ($action === 'edit') {
        if (!$nama) {
            $error = 'Nama wajib diisi.';
        } else {
            // Cek duplikat nama (kecuali diri sendiri)
            $cekNama = $db->prepare("SELECT id FROM pelanggan WHERE LOWER(nama) = LOWER(?) AND id != ?");
            $cekNama->execute([$nama, $id]);
            if ($cekNama->fetch()) {
                $error = "Nama <strong>$nama</strong> sudah digunakan pelanggan lain.";
            }

            if (!$error) {
                $db->prepare("UPDATE pelanggan SET nama=?,no_hp=?,alamat=? WHERE id=?")
                    ->execute([$nama, $no_hp, $alamat, $id]);
                setFlash('success', "Data pelanggan berhasil diperbarui!");
                header('Location: pelanggan.php');
                exit;
            }
        }
    } elseif ($action === 'hapus') {
        $cekOrder = $db->prepare("SELECT COUNT(*) FROM orders WHERE pelanggan_id=?");
        $cekOrder->execute([$id]);
        if ((int)$cekOrder->fetchColumn() > 0) {
            setFlash('error', 'Pelanggan tidak bisa dihapus karena memiliki riwayat pesanan.');
        } else {
            $db->prepare("DELETE FROM pelanggan WHERE id=?")->execute([$id]);
            setFlash('success', 'Pelanggan berhasil dihapus.');
        }
        header('Location: pelanggan.php');
        exit;
    }
}

// Query
$search  = trim($_GET['q'] ?? '');
$perPage = 15;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];
if ($search) {
    $s = "%$search%";
    $where[]  = '(nama LIKE ? OR no_hp LIKE ?)';
    $params   = [$s, $s];
}
$whereStr = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM pelanggan WHERE $whereStr");
$total->execute($params);
$totalRows  = (int)$total->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

$stmt = $db->prepare("
    SELECT p.*, COUNT(o.id) AS jml_order, COALESCE(SUM(o.total),0) AS total_belanja
    FROM pelanggan p
    LEFT JOIN orders o ON o.pelanggan_id = p.id AND o.status != 'batal'
    WHERE $whereStr
    GROUP BY p.id
    ORDER BY p.nama ASC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$pelangganList = $stmt->fetchAll();

$totalPelanggan = $db->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();

$formData = ($error && isset($_POST['action'])) ? $_POST : [];

$pageTitle = 'Pelanggan';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
        <h1 class="page-title"><i class="bi bi-people me-2 text-fnr-blue"></i>Pelanggan</h1>
        <p class="page-subtitle">Manajemen data pelanggan laundry</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pelanggan
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-animated mb-3 d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0"></i>
        <div><?= $error ?></div>
    </div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-blue row-enter">
            <div class="stat-icon"><i class="bi bi-people"></i></div>
            <div>
                <div class="stat-value"><?= number_format($totalPelanggan) ?></div>
                <div class="stat-label">Total Pelanggan</div>
            </div>
        </div>
    </div>
    <?php
    $bulanIni = $db->query("SELECT COUNT(*) FROM pelanggan WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
    $aktif    = $db->query("SELECT COUNT(DISTINCT pelanggan_id) FROM orders WHERE created_at >= DATE_SUB(NOW(),INTERVAL 30 DAY)")->fetchColumn();
    ?>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-teal row-enter">
            <div class="stat-icon"><i class="bi bi-person-plus"></i></div>
            <div>
                <div class="stat-value"><?= number_format($bulanIni) ?></div>
                <div class="stat-label">Baru Bulan Ini</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-purple row-enter">
            <div class="stat-icon"><i class="bi bi-star"></i></div>
            <div>
                <div class="stat-value"><?= number_format($aktif) ?></div>
                <div class="stat-label">Aktif 30 Hari</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <div class="search-bar-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" class="form-control"
                        placeholder="Cari nama atau nomor HP..."
                        value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
            </div>
            <?php if ($search): ?>
                <div class="col-auto">
                    <a href="pelanggan.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i>Reset
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Daftar Pelanggan</span>
        <span class="badge bg-primary rounded-pill"><?= number_format($totalRows) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fnr mb-0">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>No. HP</th>
                        <th>Alamat</th>
                        <th class="text-center">Pesanan</th>
                        <th>Total Belanja</th>
                        <th>Terdaftar</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pelangganList)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="bi bi-people"></i>
                                    <p>Belum ada pelanggan<?= $search ? ' yang cocok' : '' ?></p>
                                </div>
                            </td>
                        </tr>
                        <?php else: foreach ($pelangganList as $p): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width:34px;height:34px;border-radius:50%;background:var(--blue-100);
                                    color:var(--blue-700);display:flex;align-items:center;justify-content:center;
                                    font-weight:700;font-size:.85rem;flex-shrink:0;">
                                            <?= strtoupper(substr($p['nama'], 0, 1)) ?>
                                        </div>
                                        <div class="fw-600"><?= htmlspecialchars($p['nama']) ?></div>
                                    </div>
                                </td>
                                <td><?= $p['no_hp'] ? htmlspecialchars($p['no_hp']) : '<span class="text-muted">—</span>' ?></td>
                                <td class="text-muted small"><?= $p['alamat'] ? htmlspecialchars(substr($p['alamat'], 0, 40)) . (strlen($p['alamat']) > 40 ? '…' : '') : '—' ?></td>
                                <td class="text-center">
                                    <span class="badge rounded-pill" style="background:var(--blue-50);color:var(--blue-700);border:1px solid var(--blue-200);">
                                        <?= number_format($p['jml_order']) ?>
                                    </span>
                                </td>
                                <td class="fw-600 text-primary"><?= rupiah($p['total_belanja']) ?></td>
                                <td class="text-muted small"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                                <td class="text-center">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button class="btn btn-sm btn-outline-primary btn-edit-pelanggan"
                                            data-id="<?= $p['id'] ?>"
                                            data-nama="<?= htmlspecialchars($p['nama']) ?>"
                                            data-hp="<?= htmlspecialchars($p['no_hp']) ?>"
                                            data-alamat="<?= htmlspecialchars($p['alamat'] ?? '') ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalEdit"
                                            title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <?php if ($p['jml_order'] == 0): ?>
                                            <form method="POST" class="d-inline"
                                                onsubmit="return confirm('Hapus pelanggan <?= htmlspecialchars($p['nama']) ?>?')">
                                                <input type="hidden" name="action" value="hapus">
                                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-between align-items-center px-3 py-3 border-top" style="border-color:var(--border)!important;">
                <small class="text-muted">
                    <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> dari <?= number_format($totalRows) ?>
                </small>
                <nav>
                    <ul class="pagination mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $page - 1 ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?q=<?= urlencode($search) ?>&page=<?= $page + 1 ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-header">
                    <h5 class="modal-title fw-700">
                        <i class="bi bi-person-plus me-2 text-fnr-blue"></i>Tambah Pelanggan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($error && ($formData['action'] ?? '') === 'tambah'): ?>
                        <div class="alert alert-danger py-2 d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                            <div><?= $error ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control <?= ($error && ($formData['action'] ?? '') === 'tambah') ? 'is-invalid' : '' ?>"
                            placeholder="Nama pelanggan" required
                            value="<?= htmlspecialchars($formData['nama'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Handphone</label>
                        <input type="text" name="no_hp" class="form-control"
                            placeholder="08xxxxxxxxxx"
                            value="<?= htmlspecialchars($formData['no_hp'] ?? '') ?>">
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat (opsional)"><?= htmlspecialchars($formData['alamat'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit-id">
                <div class="modal-header">
                    <h5 class="modal-title fw-700">
                        <i class="bi bi-pencil me-2 text-fnr-blue"></i>Edit Pelanggan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($error && ($formData['action'] ?? '') === 'edit'): ?>
                        <div class="alert alert-danger py-2 d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                            <div><?= $error ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="edit-nama"
                            class="form-control <?= ($error && ($formData['action'] ?? '') === 'edit') ? 'is-invalid' : '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Handphone</label>
                        <input type="text" name="no_hp" id="edit-hp" class="form-control">
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" id="edit-alamat" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Perbarui
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.btn-edit-pelanggan').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit-id').value = this.dataset.id;
            document.getElementById('edit-nama').value = this.dataset.nama;
            document.getElementById('edit-hp').value = this.dataset.hp;
            document.getElementById('edit-alamat').value = this.dataset.alamat;
        });
    });

    <?php if ($error && isset($formData['action'])): ?>
        <?php if ($formData['action'] === 'tambah'): ?>
            var modalTambah = new bootstrap.Modal(document.getElementById('modalTambah'));
            modalTambah.show();
        <?php elseif ($formData['action'] === 'edit'): ?>
            var modalEdit = new bootstrap.Modal(document.getElementById('modalEdit'));
            document.getElementById('edit-id').value = '<?= htmlspecialchars($formData['id'] ?? '') ?>';
            document.getElementById('edit-nama').value = '<?= htmlspecialchars($formData['nama'] ?? '') ?>';
            document.getElementById('edit-hp').value = '<?= htmlspecialchars($formData['no_hp'] ?? '') ?>';
            document.getElementById('edit-alamat').value = '<?= addslashes($formData['alamat'] ?? '') ?>';
            modalEdit.show();
        <?php endif; ?>
    <?php endif; ?>
</script>

<?php require_once '../includes/footer.php'; ?>