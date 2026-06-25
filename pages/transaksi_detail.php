<?php
// pages/transaksi_detail.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db    = getDB();
$id    = (int)($_GET['id'] ?? 0);
$isNew = isset($_GET['new']);

if (!$id) {
    header('Location: pesanan.php');
    exit;
}

$stmt = $db->prepare("
    SELECT o.*, p.nama AS nama_pelanggan, p.no_hp, u.nama AS nama_kasir
    FROM orders o
    JOIN pelanggan p ON p.id = o.pelanggan_id
    JOIN users u     ON u.id = o.user_id
    WHERE o.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) {
    header('Location: pesanan.php');
    exit;
}

$items = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items->execute([$id]);
$orderItems = $items->fetchAll();

$pageTitle = 'Detail Pesanan #' . $order['no_order'];
require_once '../includes/header.php';
?>

<!-- ===================== STRUK CETAK ===================== -->
<div id="struk-cetak">
    <div class="struk-wrap">
        <div class="s-center s-bold s-big" style="text-align: center !important;">F&amp;R LAUNDRY</div>
        <div class="s-center" style="text-align: center !important;">Bersih - Rapi - Tepat Waktu</div>
        <div class="s-center" style="text-align: center !important;">====================================</div>

        <table class="struk-table" border="0" cellpadding="0" cellspacing="0">
            <tr>
                <td align="left" valign="top">No. Order</td>
                <td align="right" valign="top"><?= htmlspecialchars($order['no_order']) ?></td>
            </tr>
            <tr>
                <td align="left" valign="top">Tanggal</td>
                <td align="right" valign="top"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
            </tr>
            <tr>
                <td align="left" valign="top">Kasir</td>
                <td align="right" valign="top"><?= htmlspecialchars($order['nama_kasir']) ?></td>
            </tr>
            <tr>
                <td align="left" valign="top">Pelanggan</td>
                <td align="right" valign="top"><?= htmlspecialchars($order['nama_pelanggan']) ?></td>
            </tr>
            <?php if ($order['no_hp']): ?>
                <tr>
                    <td align="left" valign="top">No. HP</td>
                    <td align="right" valign="top"><?= htmlspecialchars($order['no_hp']) ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td align="left" valign="top">Est.Selesai</td>
                <td align="right" valign="top"><?= $order['estimasi_selesai'] ? date('d/m/Y H:i', strtotime($order['estimasi_selesai'])) : '-' ?></td>
            </tr>
        </table>

        <div class="s-center" style="text-align: center !important;">------------------------------------</div>

        <table class="struk-table" border="0" cellpadding="0" cellspacing="0">
            <tr class="s-bold">
                <td align="left">Layanan</td>
                <td align="right">Total</td>
            </tr>
        </table>

        <div class="s-center" style="text-align: center !important;">------------------------------------</div>

        <?php foreach ($orderItems as $item): ?>
            <div class="s-bold" style="text-align: left; max-width: 46mm; word-wrap: break-word;"><?= htmlspecialchars($item['nama_layanan']) ?><?= $item['label_durasi'] ? ' (' . htmlspecialchars($item['label_durasi']) . ')' : '' ?></div>

            <table class="struk-table" border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 3px;">
                <tr>
                    <td align="left" valign="top">
                        <?= number_format($item['jumlah'], 0) ?> <?= $item['tipe'] === 'kiloan' ? 'kg' : 'pcs' ?> x Rp<?= number_format($item['harga_satuan'], 0, ',', '.') ?>
                    </td>
                    <td align="right" valign="bottom" class="s-bold">
                        Rp<?= number_format($item['subtotal'], 0, ',', '.') ?>
                    </td>
                </tr>
            </table>
        <?php endforeach; ?>

        <div class="s-center" style="text-align: center !important;">------------------------------------</div>

        <table class="struk-table" border="0" cellpadding="0" cellspacing="0">
            <tr>
                <td align="left">Subtotal</td>
                <td align="right">Rp<?= number_format($order['subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php if ($order['diskon'] > 0): ?>
                <tr>
                    <td align="left">Diskon</td>
                    <td align="right">-Rp<?= number_format($order['diskon'], 0, ',', '.') ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <div class="s-center" style="text-align: center !important;">------------------------------------</div>

        <table class="struk-table" border="0" cellpadding="0" cellspacing="0">
            <tr class="s-bold">
                <td align="left" style="font-size: 10.5pt !important;">TOTAL</td>
                <td align="right" style="font-size: 10.5pt !important;">Rp<?= number_format($order['total'], 0, ',', '.') ?></td>
            </tr>
        </table>

        <div class="s-center" style="text-align: center !important;">------------------------------------</div>

        <table class="struk-table" border="0" cellpadding="0" cellspacing="0">
            <?php if ($order['nominal_bayar'] > 0): ?>
                <tr>
                    <td align="left">Tunai</td>
                    <td align="right">Rp<?= number_format($order['nominal_bayar'], 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td align="left">Kembali</td>
                    <td align="right">Rp<?= number_format($order['kembalian'], 0, ',', '.') ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td align="left">Status</td>
                <td align="right"><?= strtoupper($order['status_bayar']) ?></td>
            </tr>
            <tr>
                <td align="left">Metode</td>
                <td align="right"><?= strtoupper($order['metode_bayar']) ?></td>
            </tr>
        </table>

        <?php if ($order['catatan']): ?>
            <div class="s-center" style="text-align: center !important;">------------------------------------</div>
            <div style="text-align: left; max-width: 46mm; word-wrap: break-word;">Catatan: <?= htmlspecialchars($order['catatan']) ?></div>
        <?php endif; ?>

        <div class="s-center">================================</div>
        <div class="s-center">Terima kasih telah mempercayakan</div>
        <div class="s-center">cucian Anda kepada kami!</div>
        <div class="s-center s-bold">*** F&amp;R Laundry ***</div>
        <br><br><br>
    </div>
</div>

<!-- ===================== MODAL CETAK ===================== -->
<div class="modal fade" id="modalCetak" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-700"><i class="bi bi-printer me-2"></i>Cetak Struk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Pilih metode cetak sesuai perangkat Anda.</p>
                <div class="row g-2">
                    <div class="col-6">
                        <input type="radio" name="metode-cetak" id="mc-usb" value="usb" class="btn-check" checked>
                        <label class="btn btn-outline-primary w-100 py-3" for="mc-usb">
                            <i class="bi bi-usb-symbol d-block fs-4 mb-1"></i>
                            <div class="fw-600">USB / Type-C</div>
                            <small class="text-muted">Langsung ke printer</small>
                        </label>
                    </div>
                    <div class="col-6">
                        <input type="radio" name="metode-cetak" id="mc-browser" value="browser" class="btn-check">
                        <label class="btn btn-outline-primary w-100 py-3" for="mc-browser">
                            <i class="bi bi-window d-block fs-4 mb-1"></i>
                            <div class="fw-600">Browser Print</div>
                            <small class="text-muted">Via dialog print 58mm</small>
                        </label>
                    </div>
                </div>
                <div id="info-usb" class="alert alert-info mt-3 mb-0 small">
                    <i class="bi bi-info-circle me-1"></i>
                    Pastikan printer sudah dicolok via USB/Type-C, lalu klik Cetak.
                </div>
                <div id="info-browser" class="alert alert-secondary mt-3 mb-0 small d-none">
                    <i class="bi bi-info-circle me-1"></i>
                    Akan membuka dialog print. Pilih printer thermal 58mm Anda.
                </div>
                <div id="usb-notif" class="mt-2 d-none small"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-cetak-sekarang">
                    <i class="bi bi-printer me-1"></i>Cetak Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ===================== HALAMAN NORMAL ===================== -->
<div id="halaman-normal">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="pesanan.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
        <div>
            <h1 class="page-title"><i class="bi bi-receipt me-2 text-fnr-blue"></i>Detail Pesanan</h1>
            <p class="text-muted mb-0"><?= htmlspecialchars($order['no_order']) ?></p>
        </div>
        <div class="ms-auto d-flex gap-2">
            <button onclick="bukaModalCetak()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i>Cetak
            </button>
            <?php if ($order['no_hp']): ?>
                <button onclick="kirimWA()" class="btn btn-success btn-sm">
                    <i class="bi bi-whatsapp me-1"></i>Kirim WA
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isNew): ?>
        <div class="alert alert-success alert-animated mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>
            Pesanan <strong><?= htmlspecialchars($order['no_order']) ?></strong> berhasil dibuat!
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-info-circle me-2"></i>Informasi Pesanan</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <small class="text-muted d-block">No. Order</small>
                            <strong><?= htmlspecialchars($order['no_order']) ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Tanggal</small>
                            <strong><?= date('d M Y H:i', strtotime($order['created_at'])) ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Pelanggan</small>
                            <strong><?= htmlspecialchars($order['nama_pelanggan']) ?></strong>
                            <?php if ($order['no_hp']): ?>
                                <div class="text-muted small"><?= htmlspecialchars($order['no_hp']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Estimasi Selesai</small>
                            <strong><?= $order['estimasi_selesai'] ? date('d M Y H:i', strtotime($order['estimasi_selesai'])) : '-' ?></strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Status Bayar</small>
                            <?php if ($order['status_bayar'] === 'lunas'): ?>
                                <span class="badge bg-success">Lunas</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Piutang</span>
                            <?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Metode Bayar</small>
                            <strong class="text-capitalize"><?= htmlspecialchars($order['metode_bayar']) ?></strong>
                        </div>
                        <?php if ($order['catatan']): ?>
                            <div class="col-12">
                                <small class="text-muted d-block">Catatan</small>
                                <span><?= htmlspecialchars($order['catatan']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-list-check me-2"></i>Detail Layanan</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Layanan</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-600"><?= htmlspecialchars($item['nama_layanan']) ?></div>
                                            <?php if ($item['label_durasi']): ?>
                                                <small class="text-muted"><?= htmlspecialchars($item['label_durasi']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?= number_format($item['jumlah'], 2) ?>
                                            <small class="text-muted"><?= $item['tipe'] === 'kiloan' ? 'kg' : 'pcs' ?></small>
                                        </td>
                                        <td class="text-end"><?= rupiah($item['harga_satuan']) ?></td>
                                        <td class="text-end fw-600"><?= rupiah($item['subtotal']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sticky-top" style="top:80px;">
                <div class="card-header"><i class="bi bi-calculator me-2"></i>Ringkasan Pembayaran</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span><?= rupiah($order['subtotal']) ?></span>
                    </div>
                    <?php if ($order['diskon'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-danger">
                            <span>Diskon</span>
                            <span>- <?= rupiah($order['diskon']) ?></span>
                        </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="fw-700 fs-6">Total</span>
                        <span class="fw-800 fs-5 text-primary"><?= rupiah($order['total']) ?></span>
                    </div>
                    <?php if ($order['nominal_bayar'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Nominal Diterima</span>
                            <span><?= rupiah($order['nominal_bayar']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Kembalian</span>
                            <span class="text-success fw-600"><?= rupiah($order['kembalian']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-grid gap-2 mt-3">
                        <a href="pesanan_baru.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>Pesanan Baru
                        </a>
                        <a href="pesanan.php" class="btn btn-outline-secondary">
                            <i class="bi bi-list me-1"></i>Daftar Pesanan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ===================== CSS ===================== -->
<style>
    /* --- PREVIEW MONITOR --- */
    #struk-cetak {
        position: absolute;
        left: -9999px;
        top: 0;
        width: 1px;
        height: 1px;
        overflow: hidden;
        visibility: hidden;
    }

    /* --- FORMATTING MONOSPACE STANDARD 58MM --- */
    .struk-wrap,
    .struk-wrap table,
    .struk-wrap td,
    .struk-wrap div {
        font-family: 'Courier New', Courier, monospace !important;
        font-size: 9.5pt !important;
        line-height: 1.2 !important;
        color: #000000 !important;
        background-color: #ffffff !important;
    }

    /* Lebar dinaikkan sedikit ke 46mm agar menghabiskan space kanan kertas */
    .struk-wrap {
        width: 46mm !important;
        max-width: 46mm !important;
        padding: 0 !important;
        margin: 0 !important;
        display: block !important;
    }

    .struk-table {
        width: 100% !important;
        max-width: 100% !important;
        border-collapse: collapse !important;
        table-layout: auto !important;
        margin: 0 !important;
    }

    .struk-table td {
        padding: 1px 0 !important;
    }

    .s-center {
        text-align: center !important;
        white-space: nowrap !important;
    }

    .s-bold {
        font-weight: bold !important;
    }

    .s-big {
        font-size: 11pt !important;
    }

    /* --- ENGINE BROWSER PRINT --- */
    @media print {
        @page {
            size: 58mm auto;
            margin: 0mm !important;
        }

        #halaman-normal,
        nav,
        footer,
        .modal,
        .modal-backdrop,
        .btn,
        header,
        .navbar,
        .alert {
            display: none !important;
        }

        #struk-cetak {
            position: static !important;
            left: auto !important;
            top: auto !important;
            width: 46mm !important;
            max-width: 46mm !important;
            overflow: visible !important;
            visibility: visible !important;
            display: block !important;
        }

        body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        .struk-wrap {
            width: 46mm !important;
            max-width: 46mm !important;
            display: block !important;
            margin: 0 !important;
        }

        .s-center {
            text-align: center !important;
        }
    }
</style>

<!-- ===================== JAVASCRIPT ===================== -->
<script>
    // ================================================================
    // WHATSAPP
    // ================================================================
    function kirimWA() {
        const total = <?= (int)$order['total'] ?>;
        const nominal = <?= (int)$order['nominal_bayar'] ?>;
        const kurang = nominal - total;
        const rp = n => n.toLocaleString('id-ID');
        let det = '';
        <?php foreach ($orderItems as $item): ?>
            det += `<?= addslashes($item['nama_layanan']) ?><?= $item['label_durasi'] ? ' (' . addslashes($item['label_durasi']) . ')' : '' ?>\n`;
            det += `${rp(<?= (float)$item['jumlah'] ?>)} x Rp${rp(<?= (int)$item['harga_satuan'] ?>)} = Rp${rp(<?= (int)$item['subtotal'] ?>)}\n`;
        <?php endforeach; ?>
        const pesan =
            `Kepada Yth. <?= strtoupper(addslashes($order['nama_pelanggan'])) ?>,
Berikut transaksi Anda di *F & R LAUNDRY*:

No. Trans   : <?= addslashes($order['no_order']) ?>

Tanggal     : <?= date('d-m-Y H:i:s', strtotime($order['created_at'])) ?>

Nama        : <?= addslashes($order['nama_pelanggan']) ?>

No. HP      : <?= addslashes($order['no_hp']) ?>

Estimasi    : <?= $order['estimasi_selesai'] ? date('d M Y', strtotime($order['estimasi_selesai'])) : '-' ?>

Status      : <?= $order['status_bayar'] === 'lunas' ? 'Lunas' : 'Piutang' ?>


Detail:
${det}
Total       : Rp${rp(total)}
Nominal     : Rp${rp(nominal)}
${kurang < 0 ? 'Kurang      : -Rp' + rp(Math.abs(kurang)) : 'Kembali     : Rp' + rp(kurang)}
Kasir       : <?= addslashes($order['nama_kasir']) ?>


_Ini adalah bukti transaksi Anda._`;
        let hp = '<?= addslashes($order['no_hp']) ?>'.replace(/\D/g, '');
        if (hp.startsWith('0')) hp = '62' + hp.slice(1);
        window.open(`https://wa.me/${hp}?text=${encodeURIComponent(pesan)}`, '_blank');
    }

    // ================================================================
    // MODAL
    // ================================================================
    function bukaModalCetak() {
        notif('', '');
        new bootstrap.Modal(document.getElementById('modalCetak')).show();
    }
    document.querySelectorAll('input[name="metode-cetak"]').forEach(el => {
        el.addEventListener('change', function() {
            document.getElementById('info-usb').classList.toggle('d-none', this.value !== 'usb');
            document.getElementById('info-browser').classList.toggle('d-none', this.value !== 'browser');
            notif('', '');
        });
    });
    document.getElementById('btn-cetak-sekarang').addEventListener('click', function() {
        const m = document.querySelector('input[name="metode-cetak"]:checked').value;
        if (m === 'usb') {
            cetakUSB();
        } else {
            bootstrap.Modal.getInstance(document.getElementById('modalCetak')).hide();
            setTimeout(() => window.print(), 400);
        }
    });

    function notif(html, tipe) {
        const el = document.getElementById('usb-notif');
        if (!html) {
            el.classList.add('d-none');
            return;
        }
        el.classList.remove('d-none');
        el.className = `mt-2 small text-${tipe}`;
        el.innerHTML = html;
    }

    // ================================================================
    // ESC/POS  —  FIX: WIDTH=42, row() tidak pernah wrap ke baris baru
    // ================================================================
    function buatEscPos() {
        const ESC = 0x1B,
            GS = 0x1D,
            LF = 0x0A;

        // Untuk printer 58mm standar (Font A), rata-rata karakter per baris adalah 32.
        // Ini adalah batas paling aman agar layout kanan-kiri tidak pecah atau turun ke bawah.
        const WIDTH = 32;

        // Fungsi encode & pembersih karakter aneh
        function e(s) {
            s = String(s ?? '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[^\x20-\x7E]/g, '');
            const out = [];
            for (let i = 0; i < s.length; i++) out.push(s.charCodeAt(i));
            return out;
        }

        const LN = s => [...e(s), LF];

        // ================================================================
        // KUNCI LAYOUT: Fungsi row otomatis menghitung jarak agar rata kanan-kiri
        // ================================================================
        function row(label, nilai) {
            label = String(label ?? '');
            nilai = String(nilai ?? '');

            // Hitung sisa spasi yang dibutuhkan di tengah
            // spasi = Total Kolom - Panjang Teks Kiri - Panjang Teks Kanan
            const totalSisaSpasi = WIDTH - label.length - nilai.length;

            if (totalSisaSpasi > 0) {
                // Jika muat dalam satu baris, sisipkan spasi di tengahnya
                const line = label + ' '.repeat(totalSisaSpasi) + nilai;
                return [ESC, 0x61, 0x00, ...e(line), LF];
            } else {
                // Jika teks terlalu panjang dan tidak muat satu baris, 
                // potong label kiri agar nilai kanan tetap sejajar di kanan
                const maxLabelWidth = WIDTH - nilai.length - 1;
                const labelDipotong = label.substring(0, Math.max(0, maxLabelWidth - 1)) + '~';
                const sisaSpasiPotong = WIDTH - labelDipotong.length - nilai.length;
                const line = labelDipotong + ' '.repeat(Math.max(1, sisaSpasiPotong)) + nilai;
                return [ESC, 0x61, 0x00, ...e(line), LF];
            }
        }

        const SEP = '-'.repeat(WIDTH);
        const SEP2 = '='.repeat(WIDTH);

        const b = [];

        // ── INIT PRINTER ──
        b.push(ESC, 0x40); // Reset
        b.push(ESC, 0x74, 0x00); // Set Code Page Standard ASCII
        b.push(ESC, 0x4D, 0x00); // Paksa Font A (Normal & Stabil untuk layout)

        // ── HEADER ──
        b.push(ESC, 0x61, 0x01); // Alignment Center
        b.push(ESC, 0x21, 0x30); // Double Width + Double Height + Bold
        b.push(...e('F&R LAUNDRY'), LF);

        b.push(ESC, 0x21, 0x00); // Reset Font ke Normal
        b.push(ESC, 0x61, 0x01); // Center
        b.push(...LN('Bersih - Rapi - Tepat Waktu'));
        b.push(...LN(SEP2));

        // ── INFO ORDER (Kiri - Kanan) ──
        b.push(ESC, 0x61, 0x00); // Reset default left alignment untuk baris data
        b.push(...row('No. Order', '<?= addslashes($order['no_order']) ?>'));
        b.push(...row('Tanggal', '<?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>'));
        b.push(...row('Kasir', '<?= addslashes($order['nama_kasir']) ?>'));
        b.push(...row('Pelanggan', '<?= addslashes($order['nama_pelanggan']) ?>'));
        <?php if ($order['no_hp']): ?>
            b.push(...row('No. HP', '<?= addslashes($order['no_hp']) ?>'));
        <?php endif; ?>
        b.push(...row('Est. Selesai', '<?= $order['estimasi_selesai'] ? date('d/m/Y H:i', strtotime($order['estimasi_selesai'])) : '-' ?>'));

        b.push(...LN(SEP));

        // Header Tabel Layanan
        b.push(ESC, 0x21, 0x08); // Set font Bold
        b.push(...row('Layanan', 'Total'));
        b.push(ESC, 0x21, 0x00); // Balikkan ke Normal
        b.push(...LN(SEP));

        // ── DETAIL ITEMS ──
        <?php foreach ($orderItems as $item): ?>
            // Baris 1: Nama Layanan dibuat murni kiri (Bold)
            b.push(ESC, 0x21, 0x08);
            b.push(ESC, 0x61, 0x00);
            b.push(...LN('<?= addslashes($item['nama_layanan']) ?><?= $item['label_durasi'] ? ' (' . addslashes($item['label_durasi']) . ')' : '' ?>'));

            // Baris 2: Qty x Harga di kiri ─── Subtotal di kanan (Normal)
            b.push(ESC, 0x21, 0x00);
            b.push(...row(
                '<?= number_format($item['jumlah'], 2) ?> <?= $item['tipe'] === 'kiloan' ? 'kg' : 'pcs' ?> x Rp<?= number_format($item['harga_satuan'], 0, ',', '.') ?>',
                'Rp<?= number_format($item['subtotal'], 0, ',', '.') ?>'
            ));
        <?php endforeach; ?>

        b.push(...LN(SEP));

        // ── TOTALS ──
        b.push(...row('Subtotal', 'Rp<?= number_format($order['subtotal'], 0, ',', '.') ?>'));
        <?php if ($order['diskon'] > 0): ?>
            b.push(...row('Diskon', '-Rp<?= number_format($order['diskon'], 0, ',', '.') ?>'));
        <?php endif; ?>
        b.push(...LN(SEP));

        // TOTAL (Bold + Kanan Kiri)
        b.push(ESC, 0x21, 0x08);
        b.push(...row('TOTAL', 'Rp<?= number_format($order['total'], 0, ',', '.') ?>'));
        b.push(ESC, 0x21, 0x00);

        b.push(...LN(SEP));

        // Detail Pembayaran
        <?php if ($order['nominal_bayar'] > 0): ?>
            b.push(...row('Tunai', 'Rp<?= number_format($order['nominal_bayar'], 0, ',', '.') ?>'));
            b.push(...row('Kembali', 'Rp<?= number_format($order['kembalian'], 0, ',', '.') ?>'));
        <?php endif; ?>
        b.push(...row('Status', '<?= strtoupper($order['status_bayar']) ?>'));
        b.push(...row('Metode', '<?= strtoupper($order['metode_bayar']) ?>'));

        <?php if ($order['catatan']): ?>
            b.push(...LN(SEP));
            b.push(ESC, 0x61, 0x00);
            b.push(...LN('Catatan: <?= addslashes($order['catatan']) ?>'));
        <?php endif; ?>

        // ── FOOTER (Center) ──
        b.push(...LN(SEP2));
        b.push(ESC, 0x61, 0x01); // Rata Tengah untuk ucapan terima kasih
        b.push(...LN('Terima kasih telah mempercayakan'));
        b.push(...LN('cucian Anda kepada kami!'));
        b.push(ESC, 0x21, 0x08); // Bold
        b.push(...LN('*** F&R Laundry ***'));
        b.push(ESC, 0x21, 0x00);

        // Spasi gulung kertas + potong
        b.push(LF, LF, LF, LF);
        b.push(GS, 0x56, 0x41, 0x10);

        return new Uint8Array(b);
    }

    // ================================================================
    // USB PRINT
    // ================================================================
    let _dev = null;

    async function cetakUSB() {
        if (!navigator.usb) {
            notif('<i class="bi bi-exclamation-triangle me-1"></i>Gunakan Chrome/Edge. Browser ini tidak support Web USB.', 'danger');
            return;
        }
        notif('<i class="bi bi-hourglass-split me-1"></i>Menghubungkan ke printer...', 'secondary');
        try {
            if (!_dev) {
                const granted = await navigator.usb.getDevices();
                if (granted.length > 0) _dev = granted[0];
            }
            if (!_dev) {
                notif('<i class="bi bi-usb-symbol me-1"></i>Pilih printer dari popup yang muncul...', 'info');
                _dev = await navigator.usb.requestDevice({
                    filters: []
                });
            }

            const dev = _dev;
            try {
                await dev.open();
            } catch (e) {}
            if (dev.configuration === null) await dev.selectConfiguration(1);

            let ifaceNum = null,
                epOut = null;
            outer:
                for (const iface of dev.configuration.interfaces) {
                    for (const alt of iface.alternates) {
                        for (const ep of alt.endpoints) {
                            if (ep.direction === 'out') {
                                ifaceNum = iface.interfaceNumber;
                                epOut = ep.endpointNumber;
                                break outer;
                            }
                        }
                    }
                }

            if (epOut === null) {
                notif('<i class="bi bi-x-circle me-1"></i>Endpoint tidak ditemukan. Cabut & colok ulang.', 'danger');
                try {
                    await dev.close();
                } catch (e) {}
                _dev = null;
                return;
            }

            try {
                await dev.claimInterface(ifaceNum);
            } catch (e) {
                console.warn('claimInterface:', e.message);
            }

            await dev.transferOut(epOut, buatEscPos());

            try {
                await dev.releaseInterface(ifaceNum);
            } catch (e) {}
            try {
                await dev.close();
            } catch (e) {}

            bootstrap.Modal.getInstance(document.getElementById('modalCetak')).hide();
            const t = document.createElement('div');
            t.className = 'alert alert-success position-fixed bottom-0 end-0 m-3 shadow';
            t.style.zIndex = 9999;
            t.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Struk berhasil dicetak!';
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 3000);

        } catch (err) {
            if (err.name === 'NotFoundError' || (err.message && err.message.includes('No device selected'))) {
                notif('', '');
                return;
            }
            _dev = null;
            console.error(err);
            notif(
                `<i class="bi bi-exclamation-triangle me-1"></i>Gagal: ${err.message}. ` +
                `<a href="#" onclick="document.querySelector('#mc-browser').click();return false;">Coba Browser Print</a>`,
                'danger'
            );
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>