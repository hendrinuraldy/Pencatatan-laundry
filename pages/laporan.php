<?php
// pages/laporan.php — ADMIN ONLY
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireAdmin(); // karyawan otomatis diarahkan ke pesanan.php

$db   = getDB();
$user = currentUser();

// Filter parameter
$mode  = $_GET['mode']  ?? 'harian';
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// ── Data harian
if ($mode === 'harian') {
    $rows = $db->prepare("
        SELECT DATE(created_at) as tgl,
               COUNT(*) as jml_order,
               COALESCE(SUM(total),0) as pendapatan,
               COALESCE(SUM(CASE WHEN status_bayar='lunas' THEN total ELSE 0 END),0) as lunas,
               COALESCE(SUM(CASE WHEN status_bayar='piutang' THEN total ELSE 0 END),0) as piutang
        FROM orders
        WHERE YEAR(created_at)=? AND MONTH(created_at)=? AND status!='batal'
        GROUP BY DATE(created_at) ORDER BY tgl ASC
    ");
    $rows->execute([$tahun, $bulan]);
    $data = $rows->fetchAll();
    $chartLabels = array_map(fn($r) => date('d/m', strtotime($r['tgl'])), $data);
    $chartValues = array_column($data, 'pendapatan');

    // ── Data bulanan
} elseif ($mode === 'bulanan') {
    $rows = $db->prepare("
        SELECT MONTH(created_at) as bln,
               MONTHNAME(created_at) as nama_bln,
               COUNT(*) as jml_order,
               COALESCE(SUM(total),0) as pendapatan,
               COALESCE(SUM(CASE WHEN status_bayar='lunas' THEN total ELSE 0 END),0) as lunas,
               COALESCE(SUM(CASE WHEN status_bayar='piutang' THEN total ELSE 0 END),0) as piutang
        FROM orders WHERE YEAR(created_at)=? AND status!='batal'
        GROUP BY MONTH(created_at) ORDER BY bln ASC
    ");
    $rows->execute([$tahun]);
    $data = $rows->fetchAll();
    $chartLabels = array_map(fn($r) => substr($r['nama_bln'], 0, 3), $data);
    $chartValues = array_column($data, 'pendapatan');

    // ── Data tahunan
} else {
    $rows = $db->query("
        SELECT YEAR(created_at) as thn,
               COUNT(*) as jml_order,
               COALESCE(SUM(total),0) as pendapatan,
               COALESCE(SUM(CASE WHEN status_bayar='lunas' THEN total ELSE 0 END),0) as lunas,
               COALESCE(SUM(CASE WHEN status_bayar='piutang' THEN total ELSE 0 END),0) as piutang
        FROM orders WHERE status!='batal'
        GROUP BY YEAR(created_at) ORDER BY thn ASC
    ");
    $data = $rows->fetchAll();
    $chartLabels = array_column($data, 'thn');
    $chartValues = array_column($data, 'pendapatan');
}

// Totals
$totalPend  = array_sum(array_column($data, 'pendapatan'));
$totalOrder = array_sum(array_column($data, 'jml_order'));
$totalLunas = array_sum(array_column($data, 'lunas'));
$totalPiu   = array_sum(array_column($data, 'piutang'));

// Layanan terlaris
$terlaris = $db->query("
    SELECT oi.nama_layanan, COUNT(*) as jml, SUM(oi.subtotal) as total
    FROM order_items oi JOIN orders o ON o.id=oi.order_id
    WHERE o.status!='batal' GROUP BY oi.nama_layanan ORDER BY jml DESC LIMIT 5
")->fetchAll();

// Metode bayar breakdown
$metodePie = $db->prepare("
    SELECT metode_bayar, COUNT(*) as jml, SUM(total) as total
    FROM orders WHERE YEAR(created_at)=? AND status!='batal' AND status_bayar='lunas'
    GROUP BY metode_bayar
");
$metodePie->execute([$tahun]);
$metodeData = $metodePie->fetchAll();

$bulanList = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];
$tahunList = range(date('Y'), max(date('Y') - 4, 2020));

$pageTitle = 'Laporan';
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3 fade-up">
    <div>
        <h1 class="pg-title"><i class="bi bi-bar-chart-line me-2 text-blue"></i>Laporan Transaksi</h1>
        <p class="pg-sub">Analisis pendapatan &amp; statistik operasional</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-secondary no-print">
        <i class="bi bi-printer"></i> Cetak Laporan
    </button>
</div>

<!-- Filter -->
<div class="card mb-4 fade-up no-print">
    <div class="card-body py-3">
        <form method="GET" class="d-flex flex-wrap gap-3 align-items-end">
            <div>
                <label class="form-label">Mode Laporan</label>
                <div class="btn-group" role="group">
                    <?php foreach (['harian' => 'Harian', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $v => $l): ?>
                        <input type="radio" name="mode" id="m-<?= $v ?>" value="<?= $v ?>" class="btn-check"
                            <?= $mode === $v ? 'checked' : '' ?> onchange="this.form.submit()">
                        <label class="btn btn-outline-primary" for="m-<?= $v ?>"><?= $l ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($mode !== 'tahunan'): ?>
                <div>
                    <label class="form-label">Bulan</label>
                    <select name="bulan" class="form-select" onchange="this.form.submit()" style="min-width:130px">
                        <?php foreach ($bulanList as $v => $l): ?>
                            <option value="<?= $v ?>" <?= $bulan == $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div>
                <label class="form-label">Tahun</label>
                <select name="tahun" class="form-select" onchange="this.form.submit()" style="min-width:100px">
                    <?php foreach ($tahunList as $y): ?>
                        <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<!-- Summary cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3 fade-up">
        <div class="stat-card stat-blue">
            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-body">
                <div class="stat-val sm"><?= rupiah($totalPend) ?></div>
                <div class="stat-lbl">Total Pendapatan</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3 fade-up">
        <div class="stat-card stat-teal">
            <div class="stat-icon"><i class="bi bi-bag-check-fill"></i></div>
            <div class="stat-body">
                <div class="stat-val"><?= number_format($totalOrder) ?></div>
                <div class="stat-lbl">Total Order</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3 fade-up">
        <div class="stat-card stat-orange" style="background:linear-gradient(135deg,#1B5E20,#388E3C)">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-body">
                <div class="stat-val sm"><?= rupiah($totalLunas) ?></div>
                <div class="stat-lbl">Sudah Lunas</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3 fade-up">
        <div class="stat-card stat-purple" style="background:linear-gradient(135deg,#BF360C,#F57C00)">
            <div class="stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-body">
                <div class="stat-val sm"><?= rupiah($totalPiu) ?></div>
                <div class="stat-lbl">Piutang</div>
            </div>
        </div>
    </div>
</div>

<!-- Chart + Terlaris -->
<div class="row g-4 mb-4">
    <div class="col-lg-8 fade-up">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-bar-chart-fill text-blue"></i>
                Grafik Pendapatan —
                <?= $mode === 'harian' ? ($bulanList[$bulan] ?? '') . ' ' . $tahun : ($mode === 'bulanan' ? 'Tahun ' . $tahun : 'Per Tahun') ?>
            </div>
            <div class="card-body p-4">
                <?php if (empty($data)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart" style="font-size:3rem;opacity:.2;display:block;"></i>
                        <p class="mt-3">Tidak ada data untuk periode ini</p>
                    </div>
                <?php else: ?>
                    <canvas id="chartLaporan" height="120"
                        data-labels='<?= json_encode($chartLabels) ?>'
                        data-values='<?= json_encode(array_map("floatval", $chartValues)) ?>'></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4 fade-up">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-trophy-fill text-blue"></i> Layanan Terlaris</div>
            <div class="card-body p-3">
                <?php if (empty($terlaris)): ?>
                    <div class="text-center text-muted py-4">Belum ada data</div>
                    <?php else:
                    $maxJml = $terlaris[0]['jml'] ?? 1;
                    foreach ($terlaris as $i => $t):
                        $pct    = round($t['jml'] / $maxJml * 100);
                        $colors = ['#1565C0', '#1E88E5', '#42A5F5', '#90CAF9', '#BBDEFB'];
                    ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span style="font-size:.85rem;font-weight:600;"><?= htmlspecialchars($t['nama_layanan']) ?></span>
                                <span style="font-size:.8rem;color:var(--muted);"><?= $t['jml'] ?> order</span>
                            </div>
                            <div style="background:#E3F2FD;border-radius:6px;height:8px;overflow:hidden;">
                                <div style="background:<?= $colors[$i] ?>;height:100%;width:<?= $pct ?>%;border-radius:6px;transition:width .6s ease;"></div>
                            </div>
                            <div style="font-size:.77rem;color:var(--muted);margin-top:3px;"><?= rupiah($t['total']) ?></div>
                        </div>
                <?php endforeach;
                endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Data table -->
<div class="card fade-up">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table text-blue"></i> Detail Transaksi</span>
        <span class="badge" style="background:var(--blue);font-size:.78rem;"><?= count($data) ?> baris</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="tbl-fnr table mb-0">
                <thead>
                    <tr>
                        <th><?= $mode === 'harian' ? 'Tanggal' : ($mode === 'bulanan' ? 'Bulan' : 'Tahun') ?></th>
                        <th>Jumlah Order</th>
                        <th>Pendapatan</th>
                        <th>Lunas</th>
                        <th>Piutang</th>
                        <th>Avg/Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">Tidak ada data untuk periode ini</td>
                        </tr>
                        <?php else: foreach ($data as $r):
                            $label = $mode === 'harian'
                                ? date('d M Y', strtotime($r['tgl']))
                                : ($mode === 'bulanan' ? ($r['nama_bln'] . ' ' . $tahun) : $r['thn']);
                            $avg = $r['jml_order'] > 0 ? $r['pendapatan'] / $r['jml_order'] : 0;
                        ?>
                            <tr>
                                <td class="fw-600"><?= $label ?></td>
                                <td><span class="badge" style="background:var(--blue);"><?= number_format($r['jml_order']) ?></span></td>
                                <td class="fw-700" style="color:var(--blue);"><?= rupiah($r['pendapatan']) ?></td>
                                <td style="color:#2E7D32;font-weight:600;"><?= rupiah($r['lunas']) ?></td>
                                <td style="color:#F57C00;font-weight:600;"><?= rupiah($r['piutang']) ?></td>
                                <td style="color:var(--muted);font-size:.85rem;"><?= rupiah($avg) ?></td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
                <?php if (!empty($data)): ?>
                    <tfoot style="background:#F0F4F8;border-top:2px solid var(--border);">
                        <tr>
                            <td class="fw-700">TOTAL</td>
                            <td><span class="badge" style="background:#0D47A1;"><?= number_format($totalOrder) ?></span></td>
                            <td class="fw-800" style="color:#0D47A1;font-size:.95rem;"><?= rupiah($totalPend) ?></td>
                            <td class="fw-700" style="color:#1B5E20;"><?= rupiah($totalLunas) ?></td>
                            <td class="fw-700" style="color:#BF360C;"><?= rupiah($totalPiu) ?></td>
                            <td>—</td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>