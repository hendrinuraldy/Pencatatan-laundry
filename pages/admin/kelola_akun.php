<?php
// pages/admin/kelola_akun.php — ADMIN ONLY
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/helpers.php';
requireAdmin();

$db   = getDB();
$user = currentUser();

$error   = '';
$success = '';

// ── Aksi POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Tambah akun baru
    if ($action === 'tambah') {
        $data = [
            'nama'       => clean($_POST['nama'] ?? ''),
            'email'      => clean($_POST['email'] ?? ''),
            'no_hp'      => clean($_POST['no_hp'] ?? ''),
            'password'   => $_POST['password'] ?? '',
            'admin_code' => $_POST['role'] === 'admin' ? ADMIN_SECRET_CODE : '',
        ];
        $confirm = $_POST['password_confirm'] ?? '';

        if (!$data['nama'] || !$data['email'] || !$data['password']) {
            $error = 'Nama, email, dan password wajib diisi.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } elseif (strlen($data['password']) < 6) {
            $error = 'Password minimal 6 karakter.';
        } elseif ($data['password'] !== $confirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            $result = registerUser($data);
            if ($result['success']) {
                $success = 'Akun ' . ucfirst($result['role']) . ' berhasil ditambahkan.';
            } else {
                $error = $result['message'];
            }
        }
    }

    // Toggle aktif/nonaktif
    if ($action === 'toggle_aktif') {
        $targetId = (int)$_POST['target_id'];
        if ($targetId === $user['id']) {
            $error = 'Tidak bisa menonaktifkan akun sendiri.';
        } else {
            $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?")
                ->execute([$targetId]);
            $success = 'Status akun berhasil diubah.';
        }
    }

    // Reset password
    if ($action === 'reset_password') {
        $targetId  = (int)$_POST['target_id'];
        $newPw     = $_POST['new_password'] ?? '';
        $confPw    = $_POST['confirm_password'] ?? '';

        if (strlen($newPw) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($newPw !== $confPw) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            $hash = password_hash($newPw, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([$hash, $targetId]);
            $success = 'Password berhasil direset.';
        }
    }

    // Hapus akun
    if ($action === 'hapus') {
        $targetId = (int)$_POST['target_id'];
        if ($targetId === $user['id']) {
            $error = 'Tidak bisa menghapus akun sendiri.';
        } else {
            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);
            $success = 'Akun berhasil dihapus.';
        }
    }
}

// Ambil semua user
$search = clean($_GET['q'] ?? '');
if ($search) {
    $stmt = $db->prepare("SELECT * FROM users WHERE (nama LIKE ? OR email LIKE ? OR no_hp LIKE ?) ORDER BY role ASC, nama ASC");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $db->query("SELECT * FROM users ORDER BY role ASC, nama ASC");
}
$users = $stmt->fetchAll();

$pageTitle = 'Kelola Akun';
require_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
        <h1 class="page-title"><i class="bi bi-people-fill me-2 text-fnr-blue"></i>Kelola Akun</h1>
        <p class="page-subtitle">Manajemen pengguna sistem F&amp;R Laundry</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahAkun">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Akun
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-animated"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success alert-animated"><i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- Search -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="d-flex gap-2">
            <div class="input-group" style="max-width:360px;">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Cari nama, email, HP..."
                    value="<?= htmlspecialchars($search) ?>">
            </div>
            <button type="submit" class="btn btn-outline-primary">Cari</button>
            <?php if ($search): ?>
                <a href="kelola_akun.php" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tabel akun -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Daftar Pengguna</span>
        <span class="badge bg-primary"><?= count($users) ?> akun</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fnr mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>No. HP</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Bergabung</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada data</td>
                        </tr>
                        <?php else: foreach ($users as $i => $u): ?>
                            <tr class="<?= !$u['is_active'] ? 'opacity-50' : '' ?>">
                                <td class="text-muted small"><?= $i + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width:34px;height:34px;border-radius:50%;flex-shrink:0;
                                        background:<?= $u['role'] === 'admin' ? 'linear-gradient(135deg,#1d4ed8,#6366f1)' : 'linear-gradient(135deg,#0e7490,#06b6d4)' ?>;
                                        display:flex;align-items:center;justify-content:center;
                                        color:#fff;font-weight:700;font-size:.85rem;">
                                            <?= strtoupper(substr($u['nama'], 0, 1)) ?>
                                        </div>
                                        <span class="fw-600"><?= htmlspecialchars($u['nama']) ?>
                                            <?php if ($u['id'] === $user['id']): ?>
                                                <span class="badge bg-secondary ms-1" style="font-size:.7rem;">Anda</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($u['no_hp'] ?? '-') ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= $u['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                        <i class="bi bi-<?= $u['role'] === 'admin' ? 'shield-fill' : 'person-fill' ?> me-1"></i>
                                        <?= ucfirst($u['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['is_active']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <!-- Reset Password -->
                                        <button class="btn btn-sm btn-outline-warning"
                                            title="Reset Password"
                                            onclick="openResetModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>')">
                                            <i class="bi bi-key"></i>
                                        </button>
                                        <!-- Toggle Aktif -->
                                        <?php if ($u['id'] !== $user['id']): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_aktif">
                                                <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-secondary' : 'btn-outline-success' ?>"
                                                    title="<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                                    onclick="return confirm('<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> akun <?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>?')">
                                                    <i class="bi bi-<?= $u['is_active'] ? 'person-slash' : 'person-check' ?>"></i>
                                                </button>
                                            </form>
                                            <!-- Hapus -->
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="hapus">
                                                <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus Akun"
                                                    onclick="return confirm('Hapus akun <?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>? Tindakan ini tidak bisa dibatalkan.')">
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
    </div>
</div>

<!-- Modal Tambah Akun -->
<div class="modal fade" id="modalTambahAkun" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-700"><i class="bi bi-person-plus me-2"></i>Tambah Akun Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="email@contoh.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. HP <span class="text-muted small">(opsional)</span></label>
                        <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select">
                            <option value="karyawan">Karyawan</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password" id="mpw1" class="form-control"
                                placeholder="Min. 6 karakter" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePw('mpw1','mic1')">
                                <i class="bi bi-eye" id="mic1"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password_confirm" id="mpw2" class="form-control" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePw('mpw2','mic2')">
                                <i class="bi bi-eye" id="mic2"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="modalResetPw" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-700"><i class="bi bi-key me-2"></i>Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="target_id" id="reset-target-id">
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Reset password untuk: <strong id="reset-target-nama"></strong>
                    </p>
                    <div class="mb-3">
                        <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="new_password" id="rpw1" class="form-control"
                                placeholder="Min. 6 karakter" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePw('rpw1','ric1')">
                                <i class="bi bi-eye" id="ric1"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="confirm_password" id="rpw2" class="form-control" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePw('rpw2','ric2')">
                                <i class="bi bi-eye" id="ric2"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-shield-lock me-1"></i> Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function togglePw(id, icId) {
        const el = document.getElementById(id);
        const ic = document.getElementById(icId);
        el.type = el.type === 'password' ? 'text' : 'password';
        ic.className = el.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    }

    function openResetModal(id, nama) {
        document.getElementById('reset-target-id').value = id;
        document.getElementById('reset-target-nama').textContent = nama;
        new bootstrap.Modal(document.getElementById('modalResetPw')).show();
    }

    // Buka modal tambah lagi jika ada error setelah submit
    <?php if ($error && ($_POST['action'] ?? '') === 'tambah'): ?>
        document.addEventListener('DOMContentLoaded', () => {
            new bootstrap.Modal(document.getElementById('modalTambahAkun')).show();
        });
    <?php endif; ?>
</script>

<?php require_once '../../includes/footer.php'; ?>