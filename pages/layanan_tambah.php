<?php
// pages/layanan_tambah.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';
requireLogin();

$db    = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = clean($_POST['nama_layanan'] ?? '');
    $tipe  = $_POST['tipe'] ?? 'kiloan';
    $tipe  = in_array($tipe, ['kiloan', 'satuan', 'meteran']) ? $tipe : 'kiloan';

    if (!$nama) {
        $error = 'Nama layanan wajib diisi.';
    } else {
        $db->prepare("INSERT INTO layanan (nama_layanan, tipe) VALUES (?,?)")
            ->execute([$nama, $tipe]);
        $layananId = $db->lastInsertId();

        // Insert harga if provided
        $labels = $_POST['label_durasi'] ?? [];
        $jams   = $_POST['jam_estimasi'] ?? [];
        $hargas = $_POST['harga']         ?? [];

        foreach ($labels as $i => $label) {
            $label = clean($label);
            $jam   = (int)($jams[$i] ?? 0);
            $harga = (float)str_replace(['.', ','], ['', '.'], $hargas[$i] ?? 0);
            if ($label && $jam && $harga) {
                $db->prepare("INSERT INTO harga_layanan (layanan_id, label_durasi, jam_estimasi, harga) VALUES (?,?,?,?)")
                    ->execute([$layananId, $label, $jam, $harga]);
            }
        }

        setFlash('success', "Layanan \"$nama\" berhasil ditambahkan.");
        header('Location: layanan.php');
        exit;
    }
}

$pageTitle = 'Tambah Layanan';
require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="layanan.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h1 class="page-title"><i class="bi bi-plus-circle me-2 text-fnr-blue"></i>Tambah Layanan</h1>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Informasi Layanan</div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST" id="form-tambah">
                    <div class="mb-3">
                        <label class="form-label">Nama Layanan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_layanan" class="form-control"
                            placeholder="cth: Cuci + Setrika"
                            value="<?= htmlspecialchars($_POST['nama_layanan'] ?? '') ?>" required autofocus>
                        <div class="form-text">Contoh: Cuci + Setrika, Setrika Saja, Bed Cover, Sepatu</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Tipe Layanan <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <?php $tipes = [
                                'kiloan'  => ['icon' => 'scale',       'label' => 'Kiloan (per kg)',    'desc' => 'Harga per kg, cocok untuk cucian umum'],
                                'satuan'  => ['icon' => 'box-seam',    'label' => 'Satuan (per pcs)',   'desc' => 'Harga per satuan, cocok untuk sepatu, karpet'],
                                'meteran' => ['icon' => 'rulers',      'label' => 'Meteran (per m²)',   'desc' => 'Harga per m², cocok untuk gorden, permadani'],
                            ];
                            foreach ($tipes as $val => $tp): ?>
                                <div class="col-12">
                                    <label class="d-flex align-items-start gap-3 p-3 border rounded-fnr cursor-pointer tipe-option"
                                        style="cursor:pointer;" data-tipe="<?= $val ?>">
                                        <input type="radio" name="tipe" value="<?= $val ?>"
                                            class="mt-1" <?= (($_POST['tipe'] ?? 'kiloan') === $val) ? 'checked' : '' ?>>
                                        <div>
                                            <div class="fw-600"><i class="bi bi-<?= $tp['icon'] ?> me-2"></i><?= $tp['label'] ?></div>
                                            <small class="text-muted"><?= $tp['desc'] ?></small>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Harga / Durasi section -->
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-700 mb-0">Daftar Harga &amp; Durasi</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-harga">
                            <i class="bi bi-plus"></i> Tambah
                        </button>
                    </div>
                    <div id="harga-container">
                        <!-- Default rows -->
                        <div class="order-item-row harga-row">
                            <button type="button" class="btn btn-sm btn-link text-danger p-0 float-end btn-rm-harga"><i class="bi bi-x-circle"></i></button>
                            <div class="row g-2">
                                <div class="col-sm-5">
                                    <input type="text" name="label_durasi[]" class="form-control form-control-sm"
                                        placeholder="Cth: Express 6 Jam" value="Express 6 Jam">
                                </div>
                                <div class="col-sm-3">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="jam_estimasi[]" class="form-control" placeholder="Jam" value="6" min="1">
                                        <span class="input-group-text">jam</span>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="harga[]" class="form-control" placeholder="Harga" min="0" step="500">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="text-muted small mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Setelah simpan, daftar harga bisa diubah di halaman Layanan.
                    </p>

                    <div class="d-flex gap-2 mt-4">
                        <a href="layanan.php" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Simpan Layanan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0" style="background: linear-gradient(135deg,#EEF4FF,#E0F7FA);">
            <div class="card-body p-4">
                <h6 class="fw-700 mb-3"><i class="bi bi-lightbulb me-2 text-warning"></i>Panduan Pengisian</h6>
                <ul class="list-unstyled mb-0" style="font-size:.88rem; line-height:1.8;">
                    <li><i class="bi bi-check-circle-fill text-success me-2"></i>Setiap layanan bisa memiliki <strong>beberapa pilihan durasi</strong> pengerjaan</li>
                    <li><i class="bi bi-check-circle-fill text-success me-2"></i>Harga bisa berbeda-beda untuk setiap durasi (misal Express lebih mahal)</li>
                    <li><i class="bi bi-check-circle-fill text-success me-2"></i>Kolom <strong>Jam Estimasi</strong> digunakan untuk menghitung waktu selesai otomatis</li>
                    <li><i class="bi bi-check-circle-fill text-success me-2"></i>Harga dan durasi bisa diubah kapan saja dari halaman Layanan</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    const hargaRowTmpl = `
<div class="order-item-row harga-row mt-2">
    <button type="button" class="btn btn-sm btn-link text-danger p-0 float-end btn-rm-harga"><i class="bi bi-x-circle"></i></button>
    <div class="row g-2">
        <div class="col-sm-5">
            <input type="text" name="label_durasi[]" class="form-control form-control-sm" placeholder="Cth: 2 Hari Selesai">
        </div>
        <div class="col-sm-3">
            <div class="input-group input-group-sm">
                <input type="number" name="jam_estimasi[]" class="form-control" placeholder="Jam" min="1">
                <span class="input-group-text">jam</span>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text">Rp</span>
                <input type="number" name="harga[]" class="form-control" placeholder="Harga" min="0" step="500">
            </div>
        </div>
    </div>
</div>`;

    document.getElementById('btn-add-harga').addEventListener('click', () => {
        const container = document.getElementById('harga-container');
        container.insertAdjacentHTML('beforeend', hargaRowTmpl);
        container.lastElementChild.querySelectorAll('.btn-rm-harga').forEach(btn => {
            btn.addEventListener('click', () => btn.closest('.harga-row').remove());
        });
    });

    document.querySelectorAll('.btn-rm-harga').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('.harga-row').remove());
    });

    // Highlight selected tipe
    document.querySelectorAll('input[name="tipe"]').forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.tipe-option').forEach(el => {
                el.style.borderColor = '';
                el.style.background = '';
            });
            if (this.checked) {
                const lbl = this.closest('.tipe-option');
                lbl.style.borderColor = 'var(--fnr-blue)';
                lbl.style.background = '#EEF4FF';
            }
        });
        if (radio.checked) radio.dispatchEvent(new Event('change'));
    });
</script>

<?php require_once '../includes/footer.php'; ?>