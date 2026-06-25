<?php
// pages/profil.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db   = getDB();
$user = currentUser();

// Ambil data terbaru dari DB
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$userData = $stmt->fetch();

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Update info profil
    if ($action === 'update_profil') {
        $nama  = clean($_POST['nama'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $no_hp = clean($_POST['no_hp'] ?? '');

        if (!$nama || !$email) {
            $error = 'Nama dan email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } else {
            // Cek duplikat email (selain diri sendiri)
            $cek = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $cek->execute([$email, $user['id']]);
            if ($cek->fetch()) {
                $error = 'Email sudah digunakan akun lain.';
            } else {
                $db->prepare("UPDATE users SET nama = ?, email = ?, no_hp = ? WHERE id = ?")
                    ->execute([$nama, $email, $no_hp, $user['id']]);

                // Update session
                $_SESSION['user_nama']  = $nama;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_hp']    = $no_hp;

                $success = 'Profil berhasil diperbarui.';
                // Refresh data
                $stmt->execute([$user['id']]);
                $userData = $stmt->fetch();
            }
        }
    }

    // ── Ganti password
    if ($action === 'ganti_password') {
        $oldPw  = $_POST['password_lama']  ?? '';
        $newPw  = $_POST['password_baru']  ?? '';
        $confPw = $_POST['password_konfirm'] ?? '';

        if (!$oldPw || !$newPw || !$confPw) {
            $error = 'Semua field password wajib diisi.';
        } elseif (!password_verify($oldPw, $userData['password'])) {
            $error = 'Password lama tidak sesuai.';
        } elseif (strlen($newPw) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($newPw !== $confPw) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            $hash = password_hash($newPw, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([$hash, $user['id']]);
            $success = 'Password berhasil diubah.';
        }
    }
}

$pageTitle = 'Profil Saya';
require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title"><i class="bi bi-person-circle me-2 text-fnr-blue"></i>Profil Saya</h1>
        <p class="page-subtitle">Kelola informasi akun dan keamanan Anda</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-animated"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success alert-animated"><i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row g-4">

    <!-- Sidebar avatar -->
    <div class="col-lg-3">
        <div class="card text-center p-4">
            <div class="mx-auto mb-3" style="width:90px;height:90px;border-radius:50%;
                background:linear-gradient(135deg,var(--fnr-blue),#6366f1);
                display:flex;align-items:center;justify-content:center;
                font-size:2.2rem;font-weight:800;color:#fff;box-shadow:0 8px 24px rgba(59,130,246,.35);">
                <?= strtoupper(substr($userData['nama'], 0, 1)) ?>
            </div>
            <div class="fw-700 fs-6"><?= htmlspecialchars($userData['nama']) ?></div>
            <div class="text-muted small mb-3"><?= htmlspecialchars($userData['email']) ?></div>
            <span class="badge rounded-pill px-3 py-2
                <?= $userData['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>" style="font-size:.8rem;">
                <i class="bi bi-<?= $userData['role'] === 'admin' ? 'shield-fill' : 'person-fill' ?> me-1"></i>
                <?= ucfirst($userData['role']) ?>
            </span>
            <hr class="my-3">
            <div class="text-muted" style="font-size:.78rem;">
                <i class="bi bi-calendar3 me-1"></i>
                Bergabung <?= date('d M Y', strtotime($userData['created_at'])) ?>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="col-lg-9">

        <!-- Info profil -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-pencil-square me-2"></i>Informasi Profil</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profil">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control"
                                value="<?= htmlspecialchars($userData['nama']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control"
                                value="<?= htmlspecialchars($userData['email'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nomor HP</label>
                            <input type="text" name="no_hp" class="form-control"
                                value="<?= htmlspecialchars($userData['no_hp'] ?? '') ?>"
                                placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control bg-light" value="<?= ucfirst($userData['role']) ?>" disabled>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ganti password -->
        <div class="card">
            <div class="card-header"><i class="bi bi-lock me-2"></i>Ganti Password</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="ganti_password">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Password Lama <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_lama" id="pw0" class="form-control" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('pw0','ic0')">
                                    <i class="bi bi-eye" id="ic0"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_baru" id="pw1" class="form-control"
                                    placeholder="Min. 6 karakter" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('pw1','ic1')">
                                    <i class="bi bi-eye" id="ic1"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_konfirm" id="pw2" class="form-control" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('pw2','ic2')">
                                    <i class="bi bi-eye" id="ic2"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-shield-lock me-1"></i> Ubah Password
                        </button>
                    </div>
                </form>
            </div>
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
</script>

<?php require_once '../includes/footer.php'; ?>