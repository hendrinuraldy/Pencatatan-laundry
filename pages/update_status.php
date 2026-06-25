<?php
// pages/update_status.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: pesanan.php');
    exit;
}

$stmt = $db->prepare("
    SELECT o.*, p.nama AS nama_pelanggan, p.no_hp
    FROM orders o
    JOIN pelanggan p ON p.id = o.pelanggan_id
    WHERE o.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: pesanan.php');
    exit;
}

// Handle POST update status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus  = $_POST['status']        ?? '';
    $statusBayar = $_POST['status_bayar'] ?? '';

    $validStatus = ['baru', 'dicuci', 'selesai', 'diambil', 'batal'];
    $validBayar  = ['lunas', 'piutang'];

    if (in_array($newStatus, $validStatus)) {
        $db->prepare("UPDATE orders SET status=? WHERE id=?")
            ->execute([$newStatus, $id]);
    }
    if (in_array($statusBayar, $validBayar)) {
        $db->prepare("UPDATE orders SET status_bayar=? WHERE id=?")
            ->execute([$statusBayar, $id]);
    }

    setFlash('success', "Status pesanan <strong>{$order['no_order']}</strong> berhasil diperbarui!");
    header('Location: pesanan.php');
    exit;
}

// Urutan alur status
$statusFlow = [
    'baru'    => ['label' => 'Baru Masuk',   'icon' => 'bi-inbox',          'color' => 'primary'],
    'dicuci'  => ['label' => 'Sedang Dicuci', 'icon' => 'bi-droplet',        'color' => 'info'],
    'selesai' => ['label' => 'Selesai',       'icon' => 'bi-check-circle',   'color' => 'success'],
    'diambil' => ['label' => 'Sudah Diambil', 'icon' => 'bi-bag-check',      'color' => 'teal'],
    'batal'   => ['label' => 'Dibatalkan',    'icon' => 'bi-x-circle',       'color' => 'danger'],
];

$pageTitle = 'Update Status #' . $order['no_order'];
require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="pesanan.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <div>
        <h1 class="page-title"><i class="bi bi-pencil-square me-2 text-fnr-blue"></i>Update Status Pesanan</h1>
        <p class="text-muted mb-0"><?= htmlspecialchars($order['no_order']) ?></p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">

        <!-- Info Pesanan -->
        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Info Pesanan</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Pelanggan</small>
                        <strong><?= htmlspecialchars($order['nama_pelanggan']) ?></strong>
                        <?php if ($order['no_hp']): ?>
                            <div class="text-muted small"><?= htmlspecialchars($order['no_hp']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Total</small>
                        <strong class="text-primary fs-5"><?= rupiah($order['total']) ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Status Saat Ini</small>
                        <?= statusBadge($order['status']) ?>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Status Bayar</small>
                        <?= bayarBadge($order['status_bayar']) ?>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Estimasi Selesai</small>
                        <strong><?= $order['estimasi_selesai'] ? date('d M Y H:i', strtotime($order['estimasi_selesai'])) : '—' ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Tanggal Order</small>
                        <strong><?= date('d M Y H:i', strtotime($order['created_at'])) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Update -->
        <form method="POST">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-arrow-repeat me-2"></i>Ubah Status Cucian</div>
                <div class="card-body">
                    <div class="row g-2">
                        <?php foreach ($statusFlow as $val => $s): ?>
                            <div class="col-6 col-sm-4">
                                <input type="radio" name="status" id="st-<?= $val ?>"
                                    value="<?= $val ?>" class="btn-check"
                                    <?= $order['status'] === $val ? 'checked' : '' ?>
                                    <?= in_array($order['status'], ['diambil', 'batal']) && $val !== $order['status'] ? 'disabled' : '' ?>>
                                <label class="btn btn-outline-<?= $s['color'] ?> w-100 py-3 d-flex flex-column align-items-center gap-1"
                                    for="st-<?= $val ?>" style="font-size:.82rem;">
                                    <i class="bi <?= $s['icon'] ?> fs-4"></i>
                                    <?= $s['label'] ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (in_array($order['status'], ['diambil', 'batal'])): ?>
                        <div class="alert alert-warning mt-3 mb-0 small">
                            <i class="bi bi-lock me-1"></i>
                            Status sudah final (<strong><?= ucfirst($order['status']) ?></strong>), tidak bisa diubah lagi.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Status Bayar -->
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-cash me-2"></i>Ubah Status Pembayaran</div>
                <div class="card-body">
                    <div class="btn-group w-100" role="group">
                        <input type="radio" name="status_bayar" id="sb-lunas" value="lunas"
                            class="btn-check" <?= $order['status_bayar'] === 'lunas' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-success" for="sb-lunas">
                            <i class="bi bi-check-circle me-1"></i>Lunas
                        </label>
                        <input type="radio" name="status_bayar" id="sb-piutang" value="piutang"
                            class="btn-check" <?= $order['status_bayar'] === 'piutang' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-warning" for="sb-piutang">
                            <i class="bi bi-clock me-1"></i>Piutang
                        </label>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill btn-lg"
                    <?= in_array($order['status'], ['diambil', 'batal']) ? 'disabled' : '' ?>>
                    <i class="bi bi-check-circle-fill me-1"></i>Simpan Perubahan
                </button>
                <a href="pesanan.php" class="btn btn-outline-secondary btn-lg">
                    Batal
                </a>
            </div>
        </form>

    </div>

    <!-- Kanan: Alur Status -->
    <div class="col-lg-5">
        <div class="card sticky-top" style="top:80px;">
            <div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Alur Status</div>
            <div class="card-body">
                <?php
                $urutan = ['baru', 'dicuci', 'selesai', 'diambil'];
                $currentIdx = array_search($order['status'], $urutan);
                ?>
                <div class="d-flex flex-column gap-0">
                    <?php foreach ($urutan as $i => $st): ?>
                        <?php
                        $isDone   = $currentIdx !== false && $i < $currentIdx;
                        $isCurrent = $order['status'] === $st;
                        $isPending = $currentIdx !== false && $i > $currentIdx;
                        $info     = $statusFlow[$st];
                        ?>
                        <div class="d-flex align-items-start gap-3">
                            <!-- Lingkaran + garis -->
                            <div class="d-flex flex-column align-items-center">
                                <div style="width:36px;height:36px;border-radius:50%;
                                    background:<?= $isDone ? '#10b981' : ($isCurrent ? 'var(--blue-600)' : '#e2e8f0') ?>;
                                    color:<?= $isDone || $isCurrent ? '#fff' : '#94a3b8' ?>;
                                    display:flex;align-items:center;justify-content:center;
                                    font-size:1rem;flex-shrink:0;">
                                    <i class="bi <?= $isDone ? 'bi-check-lg' : $info['icon'] ?>"></i>
                                </div>
                                <?php if ($i < count($urutan) - 1): ?>
                                    <div style="width:2px;height:32px;background:<?= $isDone ? '#10b981' : '#e2e8f0' ?>;margin:2px 0;"></div>
                                <?php endif; ?>
                            </div>
                            <!-- Label -->
                            <div style="padding-top:6px;">
                                <div class="fw-600 <?= $isCurrent ? 'text-primary' : ($isPending ? 'text-muted' : '') ?>">
                                    <?= $info['label'] ?>
                                    <?php if ($isCurrent): ?>
                                        <span class="badge bg-primary ms-1" style="font-size:.65rem;">Sekarang</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($order['status'] === 'batal'): ?>
                        <div class="alert alert-danger mt-3 mb-0 small">
                            <i class="bi bi-x-circle me-1"></i> Pesanan ini dibatalkan.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>