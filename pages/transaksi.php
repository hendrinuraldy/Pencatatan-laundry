<?php
// pages/transaksi.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db   = getDB();
$user = currentUser();

$search     = trim($_GET['q']          ?? '');
$statusBayar = $_GET['status_bayar']   ?? '';
$metode      = $_GET['metode']         ?? '';
$dateFrom    = $_GET['date_from']      ?? '';
$dateTo      = $_GET['date_to']        ?? '';
$perPage     = 15;
$page        = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($search) {
    $s = "%$search%";
    $where[]  = '(o.no_order LIKE ? OR p.nama LIKE ?)';
    $params   = array_merge($params, [$s, $s]);
}
if ($statusBayar) {
    $where[]  = 'o.status_bayar = ?';
    $params[] = $statusBayar;
}
if ($metode) {
    $where[]  = 'o.metode_bayar = ?';
    $params[] = $metode;
}
if ($dateFrom) {
    $where[]  = 'DATE(o.created_at) >= ?';
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where[]  = 'DATE(o.created_at) <= ?';
    $params[] = $dateTo;
}

$whereStr = implode(' AND ', $where);

// Total rows
$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o JOIN pelanggan p ON p.id=o.pelanggan_id WHERE $whereStr");
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

// Sum pendapatan (filtered)
$sumStmt = $db->prepare("SELECT COALESCE(SUM(o.total),0) FROM orders o JOIN pelanggan p ON p.id=o.pelanggan_id WHERE $whereStr AND o.status != 'batal'");
$sumStmt->execute($params);
$totalPendapatan = (float)$sumStmt->fetchColumn();

$stmt = $db->prepare("
    SELECT o.*, p.nama AS pelanggan_nama, p.no_hp, u.nama AS kasir
    FROM orders o
    JOIN pelanggan p ON p.id = o.pelanggan_id
    JOIN users u ON u.id = o.user_id
    WHERE $whereStr
    ORDER BY o.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'Transaksi';
require_once '../includes/header.php';
?>
<style>
    .btn-buat-pesanan {
        background: #2563eb;
        border: none;
        padding: 18px 40px;
        font-size: 28px;
        border-radius: 18px;
        font-weight: 600;
        color: white;
    }
</style>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
        <h1 class="page-title"><i class="bi bi-receipt me-2 text-fnr-blue"></i>Transaksi</h1>
        <p class="page-subtitle">Riwayat dan laporan transaksi keuangan</p>
    </div>
    <a href="pesanan_baru.php" class="btn btn-primary btn-lg px-5 py-3">
        <i class="bi bi-plus-circle-fill me-2"></i> Buat Pesanan
    </a>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <div class="search-bar-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" class="form-control" placeholder="Cari no order atau pelanggan..."
                        value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <select name="status_bayar" class="form-select">
                    <option value="">Semua Bayar</option>
                    <option value="lunas" <?= $statusBayar === 'lunas'   ? 'selected' : '' ?>>Lunas</option>
                    <option value="piutang" <?= $statusBayar === 'piutang' ? 'selected' : '' ?>>Piutang</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="metode" class="form-select">
                    <option value="">Semua Metode</option>
                    <?php foreach (['tunai', 'qris', 'transfer', 'debit'] as $m): ?>
                        <option value="<?= $m ?>" <?= $metode === $m ? 'selected' : '' ?>><?= ucfirst($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_from" class="form-control" value="<?= $dateFrom ?>" placeholder="Dari">
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_to" class="form-control" value="<?= $dateTo ?>" placeholder="Sampai">
            </div>
            <div class="col-12 col-md-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <?php if ($search || $statusBayar || $metode || $dateFrom || $dateTo): ?>
                    <a href="transaksi.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i>Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Riwayat Transaksi</span>
        <span class="badge bg-primary rounded-pill"><?= number_format($totalRows) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fnr mb-0">
                <thead>
                    <tr>
                        <th>No Order</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Nominal</th>
                        <th>Kembalian</th>
                        <th>Status</th>
                        <th>Kasir</th>
                        <th>Tanggal</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    <i class="bi bi-receipt"></i>
                                    <p>Belum ada transaksi<?= $search ? ' yang cocok' : '' ?></p>
                                </div>
                            </td>
                        </tr>
                        <?php else: foreach ($orders as $o): ?>
                            <tr>
                                <td><code class="text-primary"><?= htmlspecialchars($o['no_order']) ?></code></td>
                                <td>
                                    <div class="fw-600"><?= htmlspecialchars($o['pelanggan_nama']) ?></div>
                                    <?php if ($o['no_hp']): ?>
                                        <small class="text-muted"><?= htmlspecialchars($o['no_hp']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-status"
                                        style="background:var(--blue-50);color:var(--blue-600);border:1px solid var(--blue-200);">
                                        <?= ucfirst($o['metode_bayar']) ?>
                                    </span>
                                </td>
                                <td class="fw-700 text-primary"><?= rupiah($o['total']) ?></td>
                                <td><?= $o['nominal_bayar'] > 0 ? rupiah($o['nominal_bayar']) : '—' ?></td>
                                <td class="text-success fw-600"><?= $o['kembalian'] > 0 ? rupiah($o['kembalian']) : '—' ?></td>
                                <td><?= bayarBadge($o['status_bayar']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($o['kasir']) ?></td>
                                <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                                <td class="text-center">
                                    <a href="transaksi_detail.php?id=<?= $o['id'] ?>"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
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
                            <a class="page-link" href="?q=<?= urlencode($search) ?>&status_bayar=<?= $statusBayar ?>&page=<?= $page - 1 ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?q=<?= urlencode($search) ?>&status_bayar=<?= $statusBayar ?>&page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?q=<?= urlencode($search) ?>&status_bayar=<?= $statusBayar ?>&page=<?= $page + 1 ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>