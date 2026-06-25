<?php
// pages/pesanan_baru.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db   = getDB();
$user = currentUser();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelangganId  = (int)$_POST['pelanggan_id'];
    $statusBayar  = $_POST['status_bayar'] ?? 'lunas';
    $metodeBayar  = $_POST['metode_bayar'] ?? 'tunai';
    $nominalBayar = (float)str_replace(['.', ','], ['', '.'], $_POST['nominal_bayar'] ?? 0);
    $catatan      = clean($_POST['catatan'] ?? '');
    $diskon       = (float)str_replace(['.', ','], ['', '.'], $_POST['diskon'] ?? 0);

    $itemLayananIds  = $_POST['item_layanan_id']   ?? [];
    $itemHargaIds    = $_POST['item_harga_id']     ?? [];
    $itemJumlah      = $_POST['item_jumlah']       ?? [];
    $itemHargas      = $_POST['item_harga_satuan'] ?? [];
    $itemTipes       = $_POST['item_tipe']         ?? [];

    if (!$pelangganId) {
        $error = 'Pilih pelanggan terlebih dahulu.';
    } elseif (empty($itemLayananIds)) {
        $error = 'Tambahkan minimal 1 layanan.';
    } else {
        $subtotal   = 0;
        $orderItems = [];

        foreach ($itemLayananIds as $i => $layId) {
            $hargaId  = (int)($itemHargaIds[$i]  ?? 0);
            $jumlah   = (float)($itemJumlah[$i]  ?? 0);
            $hargaSat = (float)($itemHargas[$i]  ?? 0);
            $tipe     = $itemTipes[$i]            ?? 'kiloan';

            if (!$layId || !$jumlah || !$hargaSat) continue;

            $stmtL = $db->prepare("SELECT l.nama_layanan, hl.label_durasi FROM layanan l JOIN harga_layanan hl ON hl.id=? AND hl.layanan_id=l.id WHERE l.id=?");
            $stmtL->execute([$hargaId, $layId]);
            $layInfo = $stmtL->fetch();

            $sub = $jumlah * $hargaSat;
            $subtotal += $sub;
            $orderItems[] = [
                'layanan_id'       => $layId,
                'harga_layanan_id' => $hargaId,
                'nama_layanan'     => $layInfo['nama_layanan'] ?? '',
                'label_durasi'     => $layInfo['label_durasi'] ?? '',
                'tipe'             => $tipe,
                'jumlah'           => $jumlah,
                'harga_satuan'     => $hargaSat,
                'subtotal'         => $sub,
            ];
        }

        if (empty($orderItems)) {
            $error = 'Data layanan tidak valid.';
        } else {
            $total     = max(0, $subtotal - $diskon);
            $kembalian = max(0, $nominalBayar - $total);

            $stmtEst = $db->prepare("SELECT jam_estimasi FROM harga_layanan WHERE id=?");
            $stmtEst->execute([$orderItems[0]['harga_layanan_id']]);
            $jamEst     = (int)($stmtEst->fetchColumn() ?: 24);
            $estSelesai = hitungEstimasi($jamEst);

            $noOrder = generateOrderNo();

            $db->prepare("INSERT INTO orders (no_order, pelanggan_id, user_id, estimasi_selesai, catatan, subtotal, diskon, total, status_bayar, metode_bayar, nominal_bayar, kembalian)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$noOrder, $pelangganId, $user['id'], $estSelesai, $catatan, $subtotal, $diskon, $total, $statusBayar, $metodeBayar, $nominalBayar, $kembalian]);

            $orderId = $db->lastInsertId();

            foreach ($orderItems as $oi) {
                $db->prepare("INSERT INTO order_items (order_id, layanan_id, harga_layanan_id, nama_layanan, label_durasi, tipe, jumlah, harga_satuan, subtotal)
                    VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$orderId, $oi['layanan_id'], $oi['harga_layanan_id'], $oi['nama_layanan'], $oi['label_durasi'], $oi['tipe'], $oi['jumlah'], $oi['harga_satuan'], $oi['subtotal']]);
            }

            setFlash('success', "Pesanan <strong>$noOrder</strong> berhasil dibuat!");
            header('Location: transaksi_detail.php?id=' . $orderId . '&new=1');
            exit;
        }
    }
}

$customers  = $db->query("SELECT id, nama, no_hp FROM pelanggan ORDER BY nama ASC")->fetchAll();
$layananAll = $db->query("SELECT * FROM layanan WHERE is_active=1 ORDER BY nama_layanan")->fetchAll();
foreach ($layananAll as &$l) {
    $stmt = $db->prepare("SELECT * FROM harga_layanan WHERE layanan_id=? AND is_active=1 ORDER BY jam_estimasi");
    $stmt->execute([$l['id']]);
    $l['harga_list'] = $stmt->fetchAll();
}
unset($l);

$pageTitle = 'Buat Pesanan';
require_once '../includes/header.php';
?>

<style>
    .layanan-group {
        transition: background .15s;
    }

    .layanan-group:hover {
        background: #fafbff;
    }

    .harga-option-row {
        cursor: pointer;
        border-radius: 8px;
        padding: 8px 10px;
        transition: background .12s;
    }

    .harga-option-row:hover {
        background: #f0f7ff;
    }

    .custom-chk {
        width: 20px;
        height: 20px;
        border-radius: 5px;
        border: 2px solid #cbd5e1;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all .15s;
    }

    .custom-chk.checked {
        border-color: #3b82f6;
        background: #3b82f6;
    }

    .tab-tipe {
        font-size: .8rem;
        padding: 4px 12px;
    }
</style>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="pesanan.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1 class="page-title"><i class="bi bi-basket-plus me-2 text-fnr-blue"></i>Buat Pesanan Baru</h1>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-animated">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<form method="POST" id="form-order">
    <!-- Hidden inputs diisi JS -->
    <div id="hidden-order-inputs"></div>

    <div class="row g-4">

        <!-- ===== KIRI ===== -->
        <div class="col-lg-8">

            <!-- Pelanggan -->
            <div class="card mb-4" style="position:relative; z-index:100;">
                <div class="card-header"><i class="bi bi-person me-2"></i>Pilih Pelanggan</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Cari Pelanggan <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <i class="bi bi-search position-absolute" style="left:12px;top:50%;transform:translateY(-50%);color:#64748B;z-index:2;"></i>
                                <input type="text" id="cust-search" class="form-control" style="padding-left:38px;"
                                    placeholder="Ketik nama atau nomor HP..." autocomplete="off">
                                <div id="cust-dropdown"
                                    style="display:none; position:absolute; top:calc(100% + 4px); left:0; right:0;
                                           background:#fff; border:1px solid #dee2e6; border-radius:8px;
                                           box-shadow:0 8px 24px rgba(0,0,0,0.15); z-index:9999;
                                           max-height:260px; overflow-y:auto;"></div>
                            </div>
                            <input type="hidden" name="pelanggan_id" id="pelanggan_id">
                            <div id="display-cust-hp" class="text-muted small mt-1"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pilih Layanan — UI baru -->
            <div class="card mb-4" style="position:relative; z-index:1;">
                <div class="card-header"><i class="bi bi-list-check me-2"></i>Pilih Layanan</div>
                <div class="card-body p-0">

                    <!-- Search + filter -->
                    <div class="px-3 pt-3 pb-2 border-bottom">
                        <div class="position-relative">
                            <i class="bi bi-search position-absolute" style="left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
                            <input type="text" id="layanan-search" class="form-control form-control-sm"
                                style="padding-left:36px;" placeholder="Cari nama layanan...">
                        </div>
                    </div>
                    <div class="px-3 pt-2 pb-2 border-bottom d-flex gap-2 flex-wrap" id="tipe-filter-tabs">
                        <button type="button" class="btn btn-sm btn-primary tab-tipe active" data-tipe="semua">Semua</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary tab-tipe" data-tipe="kiloan">Kiloan</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary tab-tipe" data-tipe="satuan">Satuan</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary tab-tipe" data-tipe="meteran">Meteran</button>
                    </div>

                    <!-- Daftar layanan -->
                    <div id="layanan-picker-list" style="max-height:460px;overflow-y:auto;">
                        <!-- diisi JS -->
                    </div>
                    <div id="layanan-empty-msg" class="text-muted text-center py-4 mb-0" style="display:none;">
                        <i class="bi bi-search me-1"></i> Layanan tidak ditemukan
                    </div>

                    <!-- Ringkasan mini bawah list -->
                    <div class="px-3 py-2 border-top d-flex justify-content-between align-items-center bg-light">
                        <span class="small text-muted">
                            <span id="item-count-badge" class="fw-600 text-primary">0</span> item dipilih
                        </span>
                        <span class="fw-700 text-primary" id="picker-total-display">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== KANAN ===== -->
        <div class="col-lg-4">
            <div class="card mb-4 sticky-top" style="top:80px;">
                <div class="card-header"><i class="bi bi-calculator me-2"></i>Ringkasan Pembayaran</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label form-label-sm">Catatan (Opsional)</label>
                        <textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Catatan khusus..."></textarea>
                    </div>
                    <hr>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Subtotal</span>
                        <span id="display-subtotal" class="fw-600">Rp 0</span>
                    </div>
                    <div class="mb-2">
                        <label class="form-label form-label-sm">Diskon (Rp)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Rp</span>
                            <input type="number" id="diskon_val" name="diskon" class="form-control" value="0" min="0">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="fw-700">Total</span>
                        <span id="display-net" class="fw-800 text-primary fs-5">Rp 0</span>
                    </div>

                    <hr>

                    <!-- Status Bayar -->
                    <div class="mb-3">
                        <label class="form-label form-label-sm">Status Pembayaran</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" name="status_bayar" id="sb-lunas" value="lunas" class="btn-check" checked>
                            <label class="btn btn-outline-success" for="sb-lunas"><i class="bi bi-check-circle me-1"></i>Lunas</label>
                            <input type="radio" name="status_bayar" id="sb-piutang" value="piutang" class="btn-check">
                            <label class="btn btn-outline-warning" for="sb-piutang"><i class="bi bi-clock me-1"></i>Piutang</label>
                        </div>
                    </div>

                    <!-- Metode Bayar -->
                    <div class="mb-3">
                        <label class="form-label form-label-sm">Metode Pembayaran</label>
                        <div class="row g-2">
                            <?php
                            $metodes = [
                                'tunai'    => ['icon' => 'cash',        'label' => 'Tunai'],
                                'qris'     => ['icon' => 'qr-code',     'label' => 'QRIS'],
                                'transfer' => ['icon' => 'bank',        'label' => 'Transfer'],
                                'debit'    => ['icon' => 'credit-card', 'label' => 'Debit'],
                            ];
                            $i = 0;
                            foreach ($metodes as $val => $m): ?>
                                <div class="col-6">
                                    <input type="radio" name="metode_bayar" id="mb-<?= $val ?>" value="<?= $val ?>" class="btn-check"
                                        <?= $i === 0 ? 'checked' : '' ?>>
                                    <label class="btn btn-outline-primary w-100 py-2" for="mb-<?= $val ?>" style="font-size:.8rem;">
                                        <i class="bi bi-<?= $m['icon'] ?> d-block fs-5 mb-1"></i><?= $m['label'] ?>
                                    </label>
                                </div>
                            <?php $i++;
                            endforeach; ?>
                        </div>
                    </div>

                    <!-- Nominal Bayar -->
                    <div class="mb-2" id="wrap-nominal">
                        <label class="form-label form-label-sm">Nominal Diterima <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" id="nominal_bayar" name="nominal_bayar" class="form-control"
                                placeholder="Masukkan nominal" min="0" required>
                        </div>
                        <div id="display-kembalian" class="mt-1 small fw-600 text-success"></div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg mt-3" id="btn-submit">
                        <i class="bi bi-check-circle-fill me-1"></i> Simpan Pesanan
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal Pelanggan Baru -->
<div class="modal fade" id="modalPelangganBaru" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-fnr">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-700"><i class="bi bi-person-plus me-2"></i>Tambah Pelanggan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="modal-cust-error" class="alert alert-danger d-none"></div>
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" id="new-cust-nama" class="form-control" placeholder="Nama pelanggan">
                </div>
                <div class="mb-3">
                    <label class="form-label">No. Handphone</label>
                    <input type="text" id="new-cust-hp" class="form-control" placeholder="08xxxxxxxxxx">
                </div>
                <div class="mb-2">
                    <label class="form-label">Alamat</label>
                    <input type="text" id="new-cust-alamat" class="form-control" placeholder="Alamat (opsional)">
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-save-cust">
                    <i class="bi bi-check-circle me-1"></i> Simpan &amp; Pilih
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Data layanan dari PHP ke JS -->
<script>
    const LAYANAN_DATA = <?= json_encode(array_map(function ($l) {
                                return [
                                    'id'         => $l['id'],
                                    'nama'       => $l['nama_layanan'],
                                    'tipe'       => $l['tipe'],
                                    'harga_list' => array_map(function ($h) {
                                        return [
                                            'id'           => $h['id'],
                                            'label_durasi' => $h['label_durasi'],
                                            'harga'        => $h['harga'],
                                            'jam_estimasi' => $h['jam_estimasi'],
                                        ];
                                    }, $l['harga_list']),
                                ];
                            }, $layananAll)) ?>;

    const APP_URL = '<?= APP_URL ?>';

    // =============================================
    // STATE — item yang dipilih
    // key: "layananId_hargaId"
    // =============================================
    const selectedItems = {};

    // =============================================
    // FORMAT RUPIAH
    // =============================================
    function formatRupiah(num) {
        return 'Rp ' + parseInt(num || 0).toLocaleString('id-ID');
    }

    // =============================================
    // RENDER PICKER LIST
    // =============================================
    function renderPickerList(filterTipe = 'semua', searchQ = '') {
        const container = document.getElementById('layanan-picker-list');
        const emptyMsg = document.getElementById('layanan-empty-msg');

        let html = '';
        let anyVisible = false;

        LAYANAN_DATA.forEach(layanan => {
            if (filterTipe !== 'semua' && layanan.tipe !== filterTipe) return;
            if (searchQ && !layanan.nama.toLowerCase().includes(searchQ.toLowerCase())) return;

            anyVisible = true;

            const satuanLabel = layanan.tipe === 'kiloan' ? 'kg' :
                layanan.tipe === 'meteran' ? 'm' : 'pcs';

            const anyChecked = layanan.harga_list.some(h => selectedItems[`${layanan.id}_${h.id}`]);

            html += `
        <div class="layanan-group border-bottom">
            <!-- Header nama layanan -->
            <div class="px-3 pt-3 pb-1 d-flex align-items-center gap-2">
                <div style="width:9px;height:9px;border-radius:50%;flex-shrink:0;
                            background:${anyChecked ? '#3b82f6' : '#cbd5e1'};transition:background .2s;"></div>
                <span style="font-weight:700;font-size:.9rem;color:#1e293b;">${layanan.nama}</span>
                <span class="ms-auto badge rounded-pill"
                      style="font-size:.68rem;background:#f1f5f9;color:#64748b;font-weight:500;">
                    ${layanan.tipe}
                </span>
            </div>

            <!-- Sub-opsi harga -->
            <div class="px-3 pb-2 ps-4">
                ${layanan.harga_list.map(h => {
                    const key     = `${layanan.id}_${h.id}`;
                    const checked = !!selectedItems[key];
                    const jumlah  = selectedItems[key]?.jumlah ?? '';

                    return `
                    <div class="harga-option" data-key="${key}"
                         data-layanan-id="${layanan.id}" data-harga-id="${h.id}"
                         data-harga="${h.harga}" data-tipe="${layanan.tipe}"
                         data-nama="${layanan.nama}" data-label="${h.label_durasi}"
                         data-satuan="${satuanLabel}">

                        <!-- Baris centang -->
                        <div class="harga-option-row d-flex align-items-center gap-2"
                             onclick="toggleHargaOption('${key}', this)">
                            <div class="custom-chk ${checked ? 'checked' : ''}">
                                ${checked ? '<i class="bi bi-check text-white" style="font-size:.72rem;"></i>' : ''}
                            </div>
                            <span style="font-size:.85rem;color:#374151;flex:1;">${h.label_durasi}</span>
                            <span style="font-size:.85rem;font-weight:700;color:#2563eb;">
                                ${formatRupiah(h.harga)}
                                <span style="font-size:.72rem;font-weight:400;color:#94a3b8;">/${satuanLabel}</span>
                            </span>
                        </div>

                        <!-- Input jumlah -->
                        <div class="jumlah-wrap ms-4 mt-1 mb-1 ${checked ? '' : 'd-none'}">
                            <input type="number"
                                class="form-control form-control-sm jumlah-input"
                                style="max-width:140px;"
                                placeholder="Jumlah (${satuanLabel})"
                                min="0.01" step="0.01"
                                value="${jumlah}"
                                oninput="updateJumlah('${key}', this.value)">
                            <div class="text-muted mt-1" style="font-size:.75rem;">
                                Masukan jumlah ${satuanLabel === 'kg' ? 'Kiloan' : satuanLabel === 'm' ? 'Meteran' : 'Satuan'}
                                (contoh: 0.5, 1, 1.5, dst)
                            </div>
                        </div>
                    </div>
                    `;
                }).join('')}
            </div>
        </div>`;
        });

        container.innerHTML = html;
        emptyMsg.style.display = anyVisible ? 'none' : 'block';

        updatePickerSummary();
    }

    // =============================================
    // TOGGLE PILIH OPSI HARGA
    // =============================================
    function toggleHargaOption(key, rowEl) {
        const wrap = rowEl.closest('.harga-option');
        if (!wrap) return;

        if (selectedItems[key]) {
            delete selectedItems[key];
        } else {
            selectedItems[key] = {
                layananId: wrap.dataset.layananId,
                hargaId: wrap.dataset.hargaId,
                nama: wrap.dataset.nama,
                labelDurasi: wrap.dataset.label,
                tipe: wrap.dataset.tipe,
                harga: parseFloat(wrap.dataset.harga),
                jumlah: '',
            };
        }

        const aktiveTipe = document.querySelector('.tab-tipe.active')?.dataset.tipe || 'semua';
        const aktiveSearch = document.getElementById('layanan-search').value.trim();
        renderPickerList(aktiveTipe, aktiveSearch);
        updateHiddenInputs();
        hitungTotal();
    }

    // =============================================
    // UPDATE JUMLAH
    // =============================================
    function updateJumlah(key, val) {
        if (selectedItems[key]) {
            selectedItems[key].jumlah = val;
            updateHiddenInputs();
            updatePickerSummary();
            hitungTotal();
        }
    }

    // =============================================
    // UPDATE HIDDEN INPUTS (untuk form POST)
    // =============================================
    function updateHiddenInputs() {
        const container = document.getElementById('hidden-order-inputs');
        let html = '';
        Object.values(selectedItems).forEach(item => {
            html += `<input type="hidden" name="item_layanan_id[]"   value="${item.layananId}">`;
            html += `<input type="hidden" name="item_harga_id[]"     value="${item.hargaId}">`;
            html += `<input type="hidden" name="item_jumlah[]"       value="${item.jumlah || 0}">`;
            html += `<input type="hidden" name="item_harga_satuan[]" value="${item.harga}">`;
            html += `<input type="hidden" name="item_tipe[]"         value="${item.tipe}">`;
        });
        container.innerHTML = html;
    }

    // =============================================
    // UPDATE RINGKASAN PICKER (bawah list)
    // =============================================
    function updatePickerSummary() {
        let count = 0;
        let subtotal = 0;
        Object.values(selectedItems).forEach(item => {
            const j = parseFloat(item.jumlah) || 0;
            if (j > 0) {
                subtotal += j * item.harga;
                count++;
            }
        });
        document.getElementById('item-count-badge').textContent = count;
        document.getElementById('picker-total-display').textContent = formatRupiah(subtotal);
    }

    // =============================================
    // HITUNG TOTAL (ringkasan pembayaran kanan)
    // =============================================
    function hitungTotal() {
        let subtotal = 0;
        Object.values(selectedItems).forEach(item => {
            subtotal += (parseFloat(item.jumlah) || 0) * item.harga;
        });

        const diskon = parseFloat(document.getElementById('diskon_val').value) || 0;
        const total = Math.max(0, subtotal - diskon);
        const nominal = parseFloat(document.getElementById('nominal_bayar').value) || 0;
        const kembalian = Math.max(0, nominal - total);

        document.getElementById('display-subtotal').textContent = formatRupiah(subtotal);
        document.getElementById('display-net').textContent = formatRupiah(total);

        document.getElementById('display-kembalian').textContent =
            nominal > 0 ? 'Kembalian: ' + formatRupiah(kembalian) : '';
    }

    // =============================================
    // FILTER TAB TIPE
    // =============================================
    document.getElementById('tipe-filter-tabs').addEventListener('click', function(e) {
        const btn = e.target.closest('.tab-tipe');
        if (!btn) return;
        this.querySelectorAll('.tab-tipe').forEach(b => {
            b.classList.remove('active', 'btn-primary');
            b.classList.add('btn-outline-secondary');
        });
        btn.classList.add('active', 'btn-primary');
        btn.classList.remove('btn-outline-secondary');
        renderPickerList(btn.dataset.tipe, document.getElementById('layanan-search').value.trim());
    });

    // =============================================
    // SEARCH LAYANAN
    // =============================================
    let searchLayananTimeout;
    document.getElementById('layanan-search').addEventListener('input', function() {
        clearTimeout(searchLayananTimeout);
        const q = this.value.trim();
        const aktiveTipe = document.querySelector('.tab-tipe.active')?.dataset.tipe || 'semua';
        searchLayananTimeout = setTimeout(() => renderPickerList(aktiveTipe, q), 180);
    });

    // =============================================
    // DISKON & NOMINAL BAYAR
    // =============================================
    document.getElementById('diskon_val').addEventListener('input', hitungTotal);
    document.getElementById('nominal_bayar').addEventListener('input', hitungTotal);

    // Sembunyikan nominal saat piutang
    document.querySelectorAll('input[name="status_bayar"]').forEach(el => {
        el.addEventListener('change', function() {
            document.getElementById('wrap-nominal').style.display =
                this.value === 'lunas' ? '' : 'none';
        });
    });

    // =============================================
    // SEARCH PELANGGAN (autocomplete)
    // =============================================
    const PELANGGAN_DATA = <?= json_encode($customers) ?>;

    const custSearch = document.getElementById('cust-search');
    const custDropdown = document.getElementById('cust-dropdown');
    const custIdInput = document.getElementById('pelanggan_id');
    const custHpDisplay = document.getElementById('display-cust-hp');

    let searchTimeout;
    custSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const q = this.value.trim().toLowerCase();
        custIdInput.value = '';
        custHpDisplay.textContent = '';
        if (q.length < 1) {
            custDropdown.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(() => {
            const hasil = PELANGGAN_DATA.filter(c =>
                c.nama.toLowerCase().includes(q) || (c.no_hp && c.no_hp.includes(q))
            ).slice(0, 8);

            if (!hasil.length) {
                custDropdown.innerHTML = `<div style="padding:14px 16px;color:#94a3b8;font-size:.875rem;">
                <i class="bi bi-person-x-fill me-1"></i> Pelanggan tidak ditemukan</div>`;
                custDropdown.style.display = 'block';
                return;
            }

            custDropdown.innerHTML = hasil.map((c, idx) => `
            <div class="cust-item" data-id="${c.id}" data-nama="${c.nama}" data-hp="${c.no_hp || ''}"
                style="padding:10px 16px;cursor:pointer;display:flex;align-items:center;gap:12px;
                       ${idx < hasil.length-1 ? 'border-bottom:1px solid #f1f5f9;' : ''}
                       transition:background .15s;">
                <div style="width:38px;height:38px;border-radius:50%;background:#eff6ff;flex-shrink:0;
                            display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-person-fill" style="color:#3b82f6;font-size:1.1rem;"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:.9rem;color:#1e293b;
                                white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${c.nama}</div>
                    <div style="font-size:.78rem;color:#64748b;margin-top:2px;">
                        <i class="bi bi-telephone-fill" style="font-size:.7rem;margin-right:3px;"></i>
                        ${c.no_hp || 'Tanpa nomor'}
                    </div>
                </div>
                <i class="bi bi-chevron-right" style="color:#cbd5e1;font-size:.8rem;"></i>
            </div>`).join('');
            custDropdown.style.display = 'block';

            custDropdown.querySelectorAll('.cust-item').forEach(item => {
                item.addEventListener('mouseenter', () => item.style.background = '#f8fafc');
                item.addEventListener('mouseleave', () => item.style.background = '');
                item.addEventListener('mousedown', e => {
                    e.preventDefault();
                    custSearch.value = item.dataset.nama;
                    custIdInput.value = item.dataset.id;
                    custHpDisplay.innerHTML = item.dataset.hp ?
                        `<i class="bi bi-telephone-fill me-1"></i>${item.dataset.hp}` : '';
                    custDropdown.style.display = 'none';
                });
            });
        }, 200);
    });

    custSearch.addEventListener('blur', () => setTimeout(() => custDropdown.style.display = 'none', 150));
    document.addEventListener('click', e => {
        if (!custSearch.contains(e.target) && !custDropdown.contains(e.target))
            custDropdown.style.display = 'none';
    });

    // =============================================
    // SIMPAN PELANGGAN BARU (modal)
    // =============================================
    document.getElementById('btn-save-cust').addEventListener('click', function() {
        const nama = document.getElementById('new-cust-nama').value.trim();
        const hp = document.getElementById('new-cust-hp').value.trim();
        const alamat = document.getElementById('new-cust-alamat').value.trim();
        const errBox = document.getElementById('modal-cust-error');

        errBox.classList.add('d-none');
        if (!nama) {
            errBox.textContent = 'Nama wajib diisi.';
            errBox.classList.remove('d-none');
            return;
        }

        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

        fetch(`${APP_URL}/api/tambah_pelanggan.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    nama,
                    no_hp: hp,
                    alamat
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    custSearch.value = data.nama;
                    custIdInput.value = data.id;
                    custHpDisplay.textContent = data.no_hp ? '📱 ' + data.no_hp : '';
                    document.getElementById('new-cust-nama').value = '';
                    document.getElementById('new-cust-hp').value = '';
                    document.getElementById('new-cust-alamat').value = '';
                    bootstrap.Modal.getInstance(document.getElementById('modalPelangganBaru')).hide();
                    if (typeof showToast === 'function') showToast('Pelanggan berhasil ditambahkan!', 'success');
                } else {
                    errBox.textContent = data.message || 'Gagal menyimpan pelanggan.';
                    errBox.classList.remove('d-none');
                }
            })
            .catch(() => {
                errBox.textContent = 'Terjadi kesalahan. Coba lagi.';
                errBox.classList.remove('d-none');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Simpan &amp; Pilih';
            });
    });

    // =============================================
    // VALIDASI SEBELUM SUBMIT
    // =============================================
    document.getElementById('form-order').addEventListener('submit', function(e) {
        if (!custIdInput.value) {
            e.preventDefault();
            alert('Pilih pelanggan terlebih dahulu.');
            custSearch.focus();
            return;
        }
        const hasItem = Object.values(selectedItems).some(item => parseFloat(item.jumlah) > 0);
        if (!hasItem) {
            e.preventDefault();
            alert('Tambahkan minimal 1 layanan dengan jumlah yang valid.');
            return;
        }
        const statusBayar = document.querySelector('input[name="status_bayar"]:checked').value;
        const nominal = parseFloat(document.getElementById('nominal_bayar').value) || 0;
        if (statusBayar === 'lunas' && nominal <= 0) {
            e.preventDefault();
            alert('Nominal diterima wajib diisi.');
            document.getElementById('nominal_bayar').focus();
            return;
        }
    });

    // =============================================
    // INIT
    // =============================================
    renderPickerList();
</script>

<?php require_once '../includes/footer.php'; ?>