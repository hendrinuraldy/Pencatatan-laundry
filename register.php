<?php
// register.php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/helpers.php';

checkRememberMe();

if (isLoggedIn()) {
    redirectByRole(currentUser()['role']);
}

$error       = '';
$showAdminField = false; // toggle via JS, tapi server juga proses

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nama'       => clean($_POST['nama'] ?? ''),
        'email'      => clean($_POST['email'] ?? ''),
        'no_hp'      => clean($_POST['no_hp'] ?? ''),
        'password'   => $_POST['password'] ?? '',
        'admin_code' => trim($_POST['admin_code'] ?? ''), // tidak di-clean supaya case-sensitive
    ];
    $confirm = $_POST['password_confirm'] ?? '';

    if (!$data['nama'] || !$data['email'] || !$data['password']) {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($data['password']) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($data['password'] !== $confirm) {
        $error = 'Konfirmasi password tidak sesuai.';
    } else {
        $result = registerUser($data);
        if ($result['success']) {
            $roleLabel = $result['role'] === 'admin' ? 'Admin' : 'Karyawan';
            setFlash('success', "Akun {$roleLabel} berhasil dibuat! Silakan login.");
            header('Location: ' . APP_URL . '/index.php');
            exit;
        } else {
            $error = $result['message'];
            // Tampilkan kembali field admin jika error dari kode admin
            if (str_contains($error, 'admin')) {
                $showAdminField = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - F&R Laundry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="login-page">
    <div class="login-wrapper">

        <!-- Left panel -->
        <div class="login-panel-left d-none d-lg-flex">
            <div class="panel-content">
                <div class="panel-logo"><i class="bi bi-water"></i></div>
                <h1 class="panel-title">F&amp;R<br>Laundry</h1>
                <p class="panel-tagline">Bergabunglah dan kelola bisnis laundry Anda dengan lebih mudah.</p>
                <div class="panel-features">
                    <div class="pf-item"><i class="bi bi-check-circle-fill"></i> Daftar gratis, langsung pakai</div>
                    <div class="pf-item"><i class="bi bi-check-circle-fill"></i> Akses semua fitur kasir</div>
                    <div class="pf-item"><i class="bi bi-check-circle-fill"></i> Data aman &amp; terenkripsi</div>
                </div>
                <div class="deco-circle c1"></div>
                <div class="deco-circle c2"></div>
                <div class="deco-circle c3"></div>
            </div>
        </div>

        <!-- Right panel -->
        <div class="login-panel-right">
            <div class="login-card">

                <div class="mobile-logo d-flex d-lg-none">
                    <div class="mobile-logo-icon"><i class="bi bi-water"></i></div>
                    <div>
                        <div class="mobile-logo-title">F&amp;R Laundry</div>
                        <div class="mobile-logo-sub">Sistem Kasir</div>
                    </div>
                </div>

                <div class="login-card-header">
                    <h2>Buat Akun Baru</h2>
                    <p>Isi data di bawah untuk mendaftar</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-animated d-flex align-items-center gap-2 py-2 mb-3">
                        <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <!-- Nama -->
                    <div class="form-group-fnr mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <div class="input-wrap">
                            <span class="input-icon"></span>
                            <input type="text" name="nama" class="form-control fnr-input"
                                value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                                placeholder="Nama lengkap Anda" required autofocus>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="form-group-fnr mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <div class="input-wrap">
                            <span class="input-icon"></span>
                            <input type="email" name="email" class="form-control fnr-input"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                placeholder="email@contoh.com" required>
                        </div>
                    </div>

                    <!-- Nomor HP -->
                    <div class="form-group-fnr mb-3">
                        <label class="form-label">Nomor HP <span class="text-muted small">(opsional)</span></label>
                        <div class="input-wrap">
                            <span class="input-icon"></span>
                            <input type="text" name="no_hp" class="form-control fnr-input"
                                value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                                placeholder="08xxxxxxxxxx">
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="form-group-fnr mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-wrap">
                            <span class="input-icon"></span>
                            <input type="password" name="password" id="pw1" class="form-control fnr-input"
                                placeholder="Min. 6 karakter" required>
                            <button class="input-action-btn" type="button" onclick="togglePw('pw1','ic1')">
                                <i class="bi bi-eye" id="ic1"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Konfirmasi Password -->
                    <div class="form-group-fnr mb-3">
                        <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <div class="input-wrap">
                            <span class="input-icon"></span>
                            <input type="password" name="password_confirm" id="pw2" class="form-control fnr-input"
                                placeholder="Ulangi password" required>
                            <button class="input-action-btn" type="button" onclick="togglePw('pw2','ic2')">
                                <i class="bi bi-eye" id="ic2"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Toggle Admin Code -->
                    <div class="admin-code-toggle mb-3">
                        <button type="button" class="btn-toggle-admin" id="btnToggleAdmin" onclick="toggleAdminCode()">
                            <i class="bi bi-shield-lock"></i>
                            <span>Punya kode admin?</span>
                            <i class="bi bi-chevron-down ms-auto" id="iconChevron"></i>
                        </button>

                        <!-- Field kode admin — tersembunyi by default -->
                        <div id="adminCodeWrap" class="admin-code-field <?= $showAdminField ? 'show' : '' ?>">
                            <div class="admin-code-inner">
                                <div class="admin-code-info">
                                    <i class="bi bi-info-circle-fill"></i>
                                    Masukkan kode khusus yang diberikan oleh pemilik untuk mendaftar sebagai Admin.
                                </div>
                                <div class="input-wrap mt-2">
                                    <span class="input-icon"></span>
                                    <input type="password" name="admin_code" id="adminCode"
                                        class="form-control fnr-input"
                                        value="<?= htmlspecialchars($_POST['admin_code'] ?? '') ?>"
                                        placeholder="Kode rahasia admin">
                                    <button class="input-action-btn" type="button" onclick="togglePw('adminCode','icAdmin')">
                                        <i class="bi bi-eye" id="icAdmin"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-fnr-primary w-100 mt-1">
                        <i class="bi bi-person-check"></i>
                        <span>Daftar Sekarang</span>
                    </button>
                </form>

                <div class="divider-or my-4"><span>sudah punya akun?</span></div>

                <a href="index.php" class="btn-fnr-outline w-100">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali ke Login</span>
                </a>
            </div>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePw(id, iconId) {
            const pw = document.getElementById(id);
            const ic = document.getElementById(iconId);
            pw.type = pw.type === 'password' ? 'text' : 'password';
            ic.className = pw.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        }

        let adminOpen = <?= $showAdminField ? 'true' : 'false' ?>;

        function toggleAdminCode() {
            adminOpen = !adminOpen;
            const wrap = document.getElementById('adminCodeWrap');
            const icon = document.getElementById('iconChevron');
            const btn = document.getElementById('btnToggleAdmin');
            if (adminOpen) {
                wrap.classList.add('show');
                icon.className = 'bi bi-chevron-up ms-auto';
                btn.classList.add('active');
            } else {
                wrap.classList.remove('show');
                icon.className = 'bi bi-chevron-down ms-auto';
                btn.classList.remove('active');
                document.getElementById('adminCode').value = '';
            }
        }

        // Jika halaman reload dengan showAdminField, set state
        if (adminOpen) {
            document.getElementById('iconChevron').className = 'bi bi-chevron-up ms-auto';
            document.getElementById('btnToggleAdmin').classList.add('active');
        }
    </script>
</body>

</html>