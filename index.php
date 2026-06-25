<?php
// index.php - Login Page
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/helpers.php';

checkRememberMe();

if (isLoggedIn()) {
    redirectByRole(currentUser()['role']);
}

$error = '';
$msg   = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (!$email || !$password) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $result = login($email, $password, $remember);
        if ($result['success']) {
            setFlash('success', 'Selamat datang kembali!');
            redirectByRole($result['role']);
        } else {
            $error = $result['message'];
        }
    }
}

$msgMap = [
    'login_required' => 'Silakan login terlebih dahulu.',
    'logged_out'     => 'Anda telah berhasil keluar.',
    'no_access'      => 'Anda tidak memiliki akses ke halaman tersebut.',
];
$infoMsg = $msgMap[$msg] ?? '';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - F&R Laundry</title>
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
                <p class="panel-tagline">Sistem Manajemen Kasir &amp; Penjualan yang modern dan efisien.</p>
                <div class="panel-features">
                    <div class="pf-item"><i class="bi bi-check-circle-fill"></i> Kelola pesanan dengan mudah</div>
                    <div class="pf-item"><i class="bi bi-check-circle-fill"></i> Laporan keuangan real-time</div>
                    <div class="pf-item"><i class="bi bi-check-circle-fill"></i> Multi-karyawan &amp; multi-role</div>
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
                    <h2>Selamat Datang</h2>
                    <p>Masuk ke akun Anda untuk melanjutkan</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-animated d-flex align-items-center gap-2 py-2 mb-3">
                        <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-animated d-flex align-items-center gap-2 py-2 mb-3">
                        <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> flex-shrink-0"></i>
                        <?= htmlspecialchars($flash['message']) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" autocomplete="on">
                    <div class="form-group-fnr mb-3">
                        <label class="form-label">Email</label>
                        <div class="input-wrap">
                            <span class="input-icon"></span>
                            <input type="email" name="email" class="form-control fnr-input"
                                placeholder="email@contoh.com"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                required autofocus>
                        </div>
                    </div>

                    <div class="form-group-fnr mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-wrap">
                            <span class="input-icon"></span>
                            <input type="password" name="password" id="pw" class="form-control fnr-input"
                                placeholder="Masukkan password" required>
                            <button class="input-action-btn" type="button" onclick="togglePw('pw','pw-icon')">
                                <i class="bi bi-eye" id="pw-icon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-4 d-flex align-items-center">
                        <label class="fnr-checkbox">
                            <input type="checkbox" name="remember">
                            <span class="fnr-checkmark"></span>
                            <span>Ingat saya 30 hari</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-fnr-primary w-100">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Masuk</span>
                    </button>
                </form>

                <div class="divider-or my-4"><span>atau</span></div>

                <a href="register.php" class="btn-fnr-outline w-100">
                    <i class="bi bi-person-plus"></i>
                    <span>Daftar Akun Baru</span>
                </a>

                <p class="demo-hint mt-4">
                    Demo admin: <strong>admin@fnr.com</strong> | Demo karyawan: <strong>kasir@fnr.com</strong>
                </p>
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
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(a => {
                try {
                    bootstrap.Alert.getOrCreateInstance(a)?.close();
                } catch (e) {}
            });
        }, 5000);
    </script>
</body>

</html>