<link rel="stylesheet" href="assets/css/style.css">
<?php
// pages/dashboard.php — ADMIN ONLY
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireAdmin(); // karyawan otomatis diarahkan ke pesanan.php

$db   = getDB();
$user = currentUser();
$today = date('Y-m-d');

// Stats hari ini
$stmtToday = $db->prepare("SELECT COUNT(*) as jml, COALESCE(SUM(total),0) as pendapatan
    FROM orders WHERE DATE(created_at) = ? AND status != 'batal'");
$stmtToday->execute([$today]);
$statToday = $stmtToday->fetch();

// Stats bulan ini
$stmtMonth = $db->prepare("SELECT COUNT(*) as jml, COALESCE(SUM(total),0) as pendapatan
    FROM orders WHERE YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW()) AND status != 'batal'");
$stmtMonth->execute();
$statMonth = $stmtMonth->fetch();

// Order aktif (status dicuci/selesai)
$stmtAktif = $db->query("SELECT COUNT(*) FROM orders WHERE status IN ('dicuci','selesai')");
$orderAktif = $stmtAktif->fetchColumn();

// Total pelanggan
$totalPelanggan = $db->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();

// Order per status (bulan ini)
$statusRows = $db->query("SELECT status, COUNT(*) as jml FROM orders WHERE MONTH(created_at)=MONTH(NOW()) GROUP BY status")->fetchAll();
$statusMap  = array_column($statusRows, 'jml', 'status');

// Piutang
$piutang = $db->query("SELECT COUNT(*), COALESCE(SUM(total),0) as total FROM orders WHERE status_bayar='piutang' AND status NOT IN ('batal','diambil')")->fetch();

// Transaksi terbaru
$recent = $db->query("
    SELECT o.*, p.nama as pelanggan_nama, u.nama as kasir
    FROM orders o
    JOIN pelanggan p ON p.id = o.pelanggan_id
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();

// Pendapatan 7 hari
$days7 = $db->query("
    SELECT DATE(created_at) as tgl, COALESCE(SUM(total),0) as total
    FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status != 'batal'
    GROUP BY DATE(created_at) ORDER BY tgl ASC
")->fetchAll();
$chartLabels = array_map(fn($r) => date('d/m', strtotime($r['tgl'])), $days7);
$chartValues = array_column($days7, 'total');

// Data untuk AI context
$pendapatan7hari = array_sum($chartValues);
$rataHarian      = count($days7) > 0 ? $pendapatan7hari / count($days7) : 0;
$orderBaru       = $statusMap['baru']    ?? 0;
$orderDicuci     = $statusMap['dicuci']  ?? 0;
$orderSelesai    = $statusMap['selesai'] ?? 0;
$orderDiambil    = $statusMap['diambil'] ?? 0;
$orderBatal      = $statusMap['batal']   ?? 0;

// Data status chart
$statusLabels2 = array_keys($statusMap);
$statusValues2 = array_values($statusMap);

$pageTitle = 'Dashboard';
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
<!-- Page header -->
<div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
        <h1 class="page-title"><i class="bi bi-speedometer2 me-2 text-fnr-blue"></i>Dashboard</h1>
        <p class="page-subtitle">Selamat datang, <strong><?= htmlspecialchars($user['nama']) ?></strong> &mdash; <?= date('l, d F Y') ?></p>
    </div>
    <a href="pesanan_baru.php" class="btn btn-primary btn-lg px-5 py-3">
        <i class="bi bi-plus-circle-fill me-2"></i> Buat Pesanan
    </a>
</div>

<!-- Stat cards — 3 kartu: Order Hari Ini, Pendapatan Hari Ini, Total Pendapatan -->
<div class="row g-3 mb-4">
    <!-- Order Hari Ini -->
    <div class="col-12 col-md-4">
        <div class="stat-card stat-blue row-enter">
            <div class="stat-icon"><i class="bi bi-receipt"></i></div>
            <div>
                <div class="stat-value"><?= number_format($statToday['jml']) ?></div>
                <div class="stat-label">Order Hari Ini</div>
            </div>
        </div>
    </div>

    <!-- Pendapatan Hari Ini -->
    <div class="col-12 col-md-4">
        <div class="stat-card stat-teal row-enter">
            <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
            <div>
                <div class="stat-value" style="font-size:1.15rem;"><?= rupiah($statToday['pendapatan']) ?></div>
                <div class="stat-label">Pendapatan Hari Ini</div>
            </div>
        </div>
    </div>

    <!-- Total Pendapatan (bulan ini) -->
    <div class="col-12 col-md-4">
        <div class="stat-card stat-orange row-enter">
            <div class="stat-icon"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="stat-value" style="font-size:1.15rem;"><?= rupiah($statMonth['pendapatan']) ?></div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
        </div>
    </div>
</div>

<!-- STATUS ORDER CARDS -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <h6 class="fw-700 text-muted text-uppercase small mb-3">
            <i class="bi bi-kanban me-1"></i>Status Order Bulan Ini
        </h6>
    </div>
    <?php
    $statusInfo = [
        'baru'    => ['label' => 'Baru Masuk',     'icon' => 'bi-inbox-fill',        'bg' => '#eff6ff', 'color' => '#1d4ed8'],
        'dicuci'  => ['label' => 'Sedang Dicuci',  'icon' => 'bi-droplet-fill',      'bg' => '#ecfeff', 'color' => '#0e7490'],
        'selesai' => ['label' => 'Selesai',         'icon' => 'bi-check-circle-fill', 'bg' => '#f0fdf4', 'color' => '#15803d'],
        'diambil' => ['label' => 'Sudah Diambil',  'icon' => 'bi-bag-check-fill',    'bg' => '#fdf4ff', 'color' => '#7e22ce'],
        'batal'   => ['label' => 'Dibatalkan',      'icon' => 'bi-x-circle-fill',     'bg' => '#fff1f2', 'color' => '#be123c'],
    ];
    foreach ($statusInfo as $st => $info):
        $jml = $statusMap[$st] ?? 0;
    ?>
        <div class="col-6 col-sm-4 col-lg-2-4">
            <a href="pesanan.php?status=<?= $st ?>" class="text-decoration-none">
                <div class="card h-100 border-0 shadow-sm" style="background:<?= $info['bg'] ?>;transition:transform .15s;"
                    onmouseover="this.style.transform='translateY(-2px)'"
                    onmouseout="this.style.transform=''">
                    <div class="card-body py-3 px-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <i class="bi <?= $info['icon'] ?>" style="font-size:1.4rem;color:<?= $info['color'] ?>;"></i>
                            <span class="fw-800" style="font-size:1.6rem;color:<?= $info['color'] ?>;"><?= $jml ?></span>
                        </div>
                        <div class="small fw-600" style="color:<?= $info['color'] ?>;"><?= $info['label'] ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>

    <!-- Piutang card -->
    <div class="col-6 col-sm-4 col-lg-2-4">
        <a href="pesanan.php" class="text-decoration-none">
            <div class="card h-100 border-0 shadow-sm" style="background:#fffbeb;transition:transform .15s;"
                onmouseover="this.style.transform='translateY(-2px)'"
                onmouseout="this.style.transform=''">
                <div class="card-body py-3 px-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <i class="bi bi-exclamation-circle-fill" style="font-size:1.4rem;color:#b45309;"></i>
                        <span class="fw-800" style="font-size:1.4rem;color:#b45309;"><?= rupiah($piutang['total']) ?></span>
                    </div>
                    <div class="small fw-600" style="color:#b45309;">Total Piutang</div>
                </div>
            </div>
        </a>
    </div>
</div>

<style>
    @media (min-width: 992px) {
        .col-lg-2-4 {
            flex: 0 0 auto;
            width: 16.6667%;
        }
    }
</style>

<!-- Charts -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart me-2"></i>Pendapatan 7 Hari Terakhir</span>
                <a href="laporan.php" class="btn btn-sm btn-outline-primary">Laporan Lengkap</a>
            </div>
            <div class="card-body p-3">
                <canvas id="chartPendapatan" height="120"
                    data-labels='<?= json_encode($chartLabels) ?>'
                    data-values='<?= json_encode(array_map('floatval', $chartValues)) ?>'></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-2"></i>Status Order Bulan Ini</div>
            <div class="card-body p-3 d-flex align-items-center justify-content-center">
                <?php if (empty($statusRows)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-1 opacity-25"></i>
                        <p class="mt-2 mb-0">Belum ada data</p>
                    </div>
                <?php else: ?>
                    <canvas id="chartStatus" height="180"
                        data-labels='<?= json_encode(array_map('ucfirst', $statusLabels2)) ?>'
                        data-values='<?= json_encode(array_map('intval', $statusValues2)) ?>'></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- AI INSIGHT SECTION -->
<div class="card mb-4 border-0 shadow-sm" style="background:linear-gradient(135deg,#f0f9ff 0%,#faf5ff 100%);">
    <div class="card-header border-0" style="background:transparent;">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,#6366f1,#8b5cf6);
                    display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-stars text-white" style="font-size:.9rem;"></i>
                </div>
                <div>
                    <div class="fw-700">Analisis AI</div>
                    <div class="text-muted" style="font-size:.75rem;">Insight otomatis berdasarkan data transaksi</div>
                </div>
            </div>
            <button id="btn-refresh-ai" class="btn btn-sm btn-outline-primary" onclick="loadAIInsight()">
                <i class="bi bi-arrow-clockwise me-1"></i>Refresh
            </button>
        </div>
    </div>
    <div class="card-body pt-0">
        <div id="ai-insight-box">
            <div id="ai-loading" class="d-flex align-items-center gap-3 py-3" style="display:none !important;">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                <span class="text-muted small">AI sedang menganalisis data bisnis kamu...</span>
            </div>

            <div id="ai-empty" class="text-center py-4 text-muted">
                <i class="bi bi-stars fs-2 opacity-25 d-block mb-2"></i>
                <span class="small">Klik <strong>Refresh</strong> untuk memulai analisis AI</span>
            </div>

            <div id="ai-content" style="display:none;">
                <div id="ai-text" class="text-dark" style="line-height:1.7;white-space:pre-wrap;font-size:.9rem;"></div>
            </div>

            <div id="ai-error" style="display:none;" class="alert alert-warning mb-0 small">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <span id="ai-error-msg"></span>
            </div>
        </div>
    </div>
</div>

<!-- Recent transactions -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>Transaksi Terbaru</span>
        <a href="transaksi.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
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
                        <th>Tanggal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada transaksi</td>
                        </tr>
                        <?php else: foreach ($recent as $r): ?>
                            <tr>
                                <td><code class="text-primary"><?= htmlspecialchars($r['no_order']) ?></code></td>
                                <td><?= htmlspecialchars($r['pelanggan_nama']) ?></td>
                                <td class="fw-600"><?= rupiah($r['total']) ?></td>
                                <td><?= statusBadge($r['status']) ?></td>
                                <td><?= bayarBadge($r['status_bayar']) ?></td>
                                <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                                <td>
                                    <a href="transaksi_detail.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const AI_DATA = {
        tanggal: '<?= date('d F Y') ?>',
        hari: '<?= date('l') ?>',
        orderHariIni: <?= (int)$statToday['jml'] ?>,
        pendapatanHariIni: <?= (float)$statToday['pendapatan'] ?>,
        orderBulanIni: <?= (int)$statMonth['jml'] ?>,
        pendapatanBulan: <?= (float)$statMonth['pendapatan'] ?>,
        orderAktif: <?= (int)$orderAktif ?>,
        totalPelanggan: <?= (int)$totalPelanggan ?>,
        statusBulanIni: {
            baru: <?= (int)$orderBaru ?>,
            dicuci: <?= (int)$orderDicuci ?>,
            selesai: <?= (int)$orderSelesai ?>,
            diambil: <?= (int)$orderDiambil ?>,
            batal: <?= (int)$orderBatal ?>
        },
        pendapatan7Hari: <?= (float)$pendapatan7hari ?>,
        rataHarian: <?= round($rataHarian) ?>,
        totalPiutang: <?= (float)($piutang['total'] ?? 0) ?>,
        chartHarian: <?= json_encode(array_map(fn($r) => [
                            'tanggal' => date('d/m', strtotime($r['tgl'])),
                            'total'   => (float)$r['total']
                        ], $days7)) ?>
    };

    function formatRp(num) {
        return 'Rp ' + parseInt(num).toLocaleString('id-ID');
    }

    function renderMarkdown(text) {
        return text
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.+?)\*/g, '$1')
            .replace(/#+\s?/g, '')
            .trim();
    }

    function renderLines(raw) {
        const lines = raw.split('\n');
        return lines.map(line => {
            const trimmed = line.trim();
            if (!trimmed) return '<div style="height:8px;"></div>';
            if (/^\d+\./.test(trimmed)) {
                return `<div style="margin:10px 0 4px;font-weight:700;font-size:.92rem;">${renderMarkdown(trimmed)}</div>`;
            }
            if (/^[-–•]/.test(trimmed)) {
                return `<div style="padding-left:16px;margin:3px 0;color:#374151;">
                <span style="color:#6366f1;margin-right:6px;">›</span>${renderMarkdown(trimmed.replace(/^[-–•]\s*/, ''))}
            </div>`;
            }
            return `<div style="margin:2px 0;color:#374151;">${renderMarkdown(trimmed)}</div>`;
        }).join('');
    }

    async function loadAIInsight() {
        const loadingEl = document.getElementById('ai-loading');
        const contentEl = document.getElementById('ai-content');
        const textEl = document.getElementById('ai-text');
        const errorEl = document.getElementById('ai-error');
        const errorMsg = document.getElementById('ai-error-msg');
        const btnRefresh = document.getElementById('btn-refresh-ai');

        loadingEl.style.display = 'flex';
        contentEl.style.display = 'none';
        errorEl.style.display = 'none';
        textEl.innerHTML = '';
        btnRefresh.disabled = true;
        document.getElementById('ai-empty')?.remove();

        const prompt = `Kamu adalah asisten bisnis laundry yang cerdas. Analisis data berikut dan berikan insight actionable dalam Bahasa Indonesia yang singkat, jelas, dan ramah.

DATA HARI INI (${AI_DATA.tanggal}, ${AI_DATA.hari}):
- Order masuk: ${AI_DATA.orderHariIni} pesanan
- Pendapatan: ${formatRp(AI_DATA.pendapatanHariIni)}
- Order aktif (sedang proses): ${AI_DATA.orderAktif}

DATA BULAN INI:
- Total order: ${AI_DATA.orderBulanIni} pesanan
- Total pendapatan: ${formatRp(AI_DATA.pendapatanBulan)}
- Status order: Baru=${AI_DATA.statusBulanIni.baru}, Dicuci=${AI_DATA.statusBulanIni.dicuci}, Selesai=${AI_DATA.statusBulanIni.selesai}, Diambil=${AI_DATA.statusBulanIni.diambil}, Batal=${AI_DATA.statusBulanIni.batal}
- Total piutang belum terbayar: ${formatRp(AI_DATA.totalPiutang)}

TREN 7 HARI TERAKHIR:
- Total pendapatan: ${formatRp(AI_DATA.pendapatan7Hari)}
- Rata-rata harian: ${formatRp(AI_DATA.rataHarian)}
- Detail: ${AI_DATA.chartHarian.map(d => d.tanggal + ': ' + formatRp(d.total)).join(', ')}

TOTAL PELANGGAN: ${AI_DATA.totalPelanggan}

Format jawaban (gunakan emoji, JANGAN gunakan tanda ** atau * sama sekali):
1. 📊 Ringkasan kondisi bisnis hari ini (3-4 kalimat, detail)
2. 📈 Tren dan observasi menarik (4-5 poin dengan tanda - di awal)
3. 📉 Analisis performa dibanding rata-rata (2-3 kalimat)
4. ⚠️ Hal yang perlu diperhatikan (semua yang relevan)
5. 💡 Saran actionable (4-5 saran konkret dengan tanda - di awal)
6. 🎯 Target realistis untuk besok berdasarkan tren`;

        try {
            const response = await fetch('https://openrouter.ai/api/v1/chat/completions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer <?= defined("OPENROUTER_API_KEY") ? OPENROUTER_API_KEY : "" ?>',
                    'HTTP-Referer': '<?= APP_URL ?>',
                    'X-Title': 'F&R Laundry'
                },
                body: JSON.stringify({
                    model: 'mistralai/mistral-large-2512',
                    messages: [{
                        role: 'user',
                        content: prompt
                    }],
                    stream: true,
                    max_tokens: 2000
                })
            });

            if (!response.ok) {
                const err = await response.json();
                throw new Error(err.error?.message || 'Gagal menghubungi AI');
            }

            loadingEl.style.display = 'none';
            contentEl.style.display = 'block';

            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let buffer = '',
                fullText = '';

            while (true) {
                const {
                    done,
                    value
                } = await reader.read();
                if (done) break;
                buffer += decoder.decode(value, {
                    stream: true
                });
                const lines = buffer.split('\n');
                buffer = lines.pop();
                for (const line of lines) {
                    if (!line.startsWith('data: ')) continue;
                    const data = line.slice(6).trim();
                    if (data === '[DONE]') break;
                    try {
                        const json = JSON.parse(data);
                        const content = json.choices?.[0]?.delta?.content;
                        if (content) {
                            fullText += content;
                            textEl.innerHTML = renderLines(fullText);
                        }
                    } catch (_) {}
                }
            }
            textEl.innerHTML = renderLines(fullText);

        } catch (err) {
            loadingEl.style.display = 'none';
            errorEl.style.display = 'block';
            errorMsg.textContent = err.message || 'Terjadi kesalahan saat memuat analisis AI.';
        } finally {
            loadingEl.style.display = 'none';
            btnRefresh.disabled = false;
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>