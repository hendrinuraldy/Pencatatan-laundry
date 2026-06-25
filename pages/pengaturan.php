<?php
// pages/pengaturan.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db   = getDB();
$user = currentUser();

$error   = '';
$success = '';

// Ambil pengaturan dari tabel settings (buat jika belum ada)
// Struktur: key VARCHAR, value TEXT
// Jika tabel belum ada, buat otomatis
try {
    $db->exec("CREATE TABLE IF NOT EXISTS settings (
        `key` VARCHAR(100) PRIMARY KEY,
        `value` TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {
}

function getSetting(PDO $db, string $key, string $default = ''): string
{
    $stmt = $db->prepare("SELECT `value` FROM settings WHERE `key` = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
}

function setSetting(PDO $db, string $key, string $value): void
{
    $db->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)")
        ->execute([$key, $value]);
}

// Hanya admin yang bisa ubah pengaturan toko
$isAdmin = isAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_toko') {
        $fields = ['nama_toko', 'alamat_toko', 'telepon_toko', 'jam_buka', 'jam_tutup', 'catatan_struk'];
        foreach ($fields as $f) {
            setSetting($db, $f, clean($_POST[$f] ?? ''));
        }
        $success = 'Pengaturan toko berhasil disimpan.';
    }
}

// Baca nilai pengaturan
$namaToko    = getSetting($db, 'nama_toko',    'F&R Laundry');
$alamatToko  = getSetting($db, 'alamat_toko',  '');
$teleponToko = getSetting($db, 'telepon_toko', '');
$jamBuka     = getSetting($db, 'jam_buka',     '07:00');
$jamTutup    = getSetting($db, 'jam_tutup',    '21:00');
$catatanStruk = getSetting($db, 'catatan_struk', 'Terima kasih telah menggunakan layanan kami!');

$pageTitle = 'Pengaturan';
require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="bi bi-gear me-2 text-fnr-blue"></i>Pengaturan</h1>
        <p class="page-subtitle">Konfigurasi aplikasi dan informasi toko</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-animated"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success alert-animated"><i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row g-4">

    <!-- Pengaturan Toko (admin only) -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-shop me-2"></i>Informasi Toko</span>
                <?php if (!$isAdmin): ?>
                    <span class="badge bg-secondary"><i class="bi bi-lock-fill me-1"></i>Admin Only</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!$isAdmin): ?>
                    <div class="alert alert-info mb-3 py-2 small">
                        <i class="bi bi-info-circle me-1"></i>
                        Hanya admin yang dapat mengubah pengaturan toko.
                    </div>
                <?php endif; ?>
                <form method="POST" <?= !$isAdmin ? 'onsubmit="return false;"' : '' ?>>
                    <input type="hidden" name="action" value="update_toko">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Toko</label>
                            <input type="text" name="nama_toko" class="form-control"
                                value="<?= htmlspecialchars($namaToko) ?>"
                                <?= !$isAdmin ? 'disabled' : '' ?>>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nomor Telepon</label>
                            <input type="text" name="telepon_toko" class="form-control"
                                value="<?= htmlspecialchars($teleponToko) ?>"
                                placeholder="08xxxxxxxxxx"
                                <?= !$isAdmin ? 'disabled' : '' ?>>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Alamat Toko</label>
                            <textarea name="alamat_toko" class="form-control" rows="2"
                                placeholder="Alamat lengkap toko..."
                                <?= !$isAdmin ? 'disabled' : '' ?>><?= htmlspecialchars($alamatToko) ?></textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Jam Buka</label>
                            <input type="time" name="jam_buka" class="form-control"
                                value="<?= htmlspecialchars($jamBuka) ?>"
                                <?= !$isAdmin ? 'disabled' : '' ?>>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Jam Tutup</label>
                            <input type="time" name="jam_tutup" class="form-control"
                                value="<?= htmlspecialchars($jamTutup) ?>"
                                <?= !$isAdmin ? 'disabled' : '' ?>>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Catatan di Struk</label>
                            <textarea name="catatan_struk" class="form-control" rows="2"
                                placeholder="Pesan yang muncul di bagian bawah struk..."
                                <?= !$isAdmin ? 'disabled' : '' ?>><?= htmlspecialchars($catatanStruk) ?></textarea>
                        </div>
                    </div>
                    <?php if ($isAdmin): ?>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> Simpan Pengaturan
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Info Sistem -->
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Info Sistem</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted ps-3" style="width:50%">Versi App</td>
                            <td class="fw-600">1.0.0</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-3">PHP</td>
                            <td class="fw-600"><?= PHP_VERSION ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-3">Database</td>
                            <td class="fw-600"><?= DB_NAME ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-3">Server Time</td>
                            <td class="fw-600"><?= date('H:i:s') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-3">Login sebagai</td>
                            <td class="fw-600"><?= ucfirst($user['role']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Jam operasional preview -->
        <div class="card">
            <div class="card-header"><i class="bi bi-clock me-2"></i>Jam Operasional</div>
            <div class="card-body text-center py-4">
                <div style="font-size:2rem;font-weight:800;color:var(--fnr-blue,#1d4ed8);letter-spacing:2px;">
                    <?= htmlspecialchars($jamBuka) ?> – <?= htmlspecialchars($jamTutup) ?>
                </div>
                <div class="text-muted small mt-1">Senin – Minggu</div>
            </div>
        </div>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>