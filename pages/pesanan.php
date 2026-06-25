<?php
// pages/pesanan.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db   = getDB();
$user = currentUser();

// Filter
$search  = trim($_GET['q']      ?? '');
$status  = $_GET['status']      ?? '';
$perPage = 15;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = '(o.no_order LIKE ? OR p.nama LIKE ? OR p.no_hp LIKE ?)';
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s]);
}
if ($status) {
    $where[]  = 'o.status = ?';
    $params[] = $status;
}

$whereStr = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM orders o JOIN pelanggan p ON p.id=o.pelanggan_id WHERE $whereStr");
$total->execute($params);
$totalRows  = (int)$total->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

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

$statusList = ['dicuci', 'selesai', 'diambil', 'batal'];

$pageTitle = 'Pesanan';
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
        <h1 class="page-title"><i class="bi bi-basket me-2 text-fnr-blue"></i>Daftar Pesanan</h1>
        <p class="page-subtitle">Kelola semua pesanan masuk laundry</p>
    </div>
    <a href="pesanan_baru.php" class="btn btn-primary btn-lg px-5 py-3">
        <i class="bi bi-plus-circle-fill me-2"></i> Buat Pesanan
    </a>
</div>

<!-- Filter Bar -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" id="filterForm" class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <div class="search-bar-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" class="form-control"
                        placeholder="Cari no order, nama, atau HP..."
                        value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <input type="hidden" name="status" id="statusInput" value="<?= htmlspecialchars($status) ?>">
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
            </div>
            <?php if ($search || $status): ?>
                <div class="col-auto">
                    <a href="pesanan.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i>Reset
                    </a>
                </div>
            <?php endif; ?>
        </form>

        <!-- Status Tabs -->
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="button"
                class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-outline-secondary' ?>"
                onclick="filterStatus('')">
                <i class="bi bi-grid me-1"></i>Semua
            </button>
            <?php foreach ($statusList as $s): ?>
                <button type="button"
                    class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-outline-secondary' ?>"
                    onclick="filterStatus('<?= $s ?>')">
                    <?= ucfirst($s) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-list-ul me-2"></i>Daftar Pesanan</span>
        <span class="badge bg-primary rounded-pill"><?= number_format($totalRows) ?> pesanan</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fnr mb-0">
                <thead>
                    <tr>
                        <th>No Order</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Bayar</th>
                        <th>Estimasi</th>
                        <th>Tanggal</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-basket"></i>
                                    <p>Belum ada pesanan<?= $search || $status ? ' yang cocok' : '' ?></p>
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
                                <td class="fw-600"><?= rupiah($o['total']) ?></td>
                                <td><?= statusBadge($o['status']) ?></td>
                                <td><?= bayarBadge($o['status_bayar']) ?></td>
                                <td class="text-muted small">
                                    <?= $o['estimasi_selesai'] ? date('d/m H:i', strtotime($o['estimasi_selesai'])) : '—' ?>
                                </td>
                                <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                                <td class="text-center">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <a href="transaksi_detail.php?id=<?= $o['id'] ?>"
                                            class="btn btn-sm btn-outline-primary" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($o['status'] !== 'batal' && $o['status'] !== 'diambil'): ?>
                                            <a href="update_status.php?id=<?= $o['id'] ?>"
                                                class="btn btn-sm btn-outline-secondary" title="Update Status">
                                                <i class="bi bi-pencil"></i>
                                            </a>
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
                    Menampilkan <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> dari <?= number_format($totalRows) ?>
                </small>
                <nav>
                    <ul class="pagination mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?q=<?= urlencode($search) ?>&status=<?= $status ?>&page=<?= $page - 1 ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?q=<?= urlencode($search) ?>&status=<?= $status ?>&page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?q=<?= urlencode($search) ?>&status=<?= $status ?>&page=<?= $page + 1 ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function filterStatus(val) {
        document.getElementById('statusInput').value = val;
        document.getElementById('filterForm').submit();
    }
</script>

<?php require_once '../includes/footer.php'; ?>