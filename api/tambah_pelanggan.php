<?php
// api/tambah_pelanggan.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

header('Content-Type: application/json');
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$nama   = clean($input['nama']  ?? '');
$no_hp  = clean($input['no_hp'] ?? '');
$alamat = clean($input['alamat'] ?? '');

if (!$nama) {
    echo json_encode(['success' => false, 'message' => 'Nama wajib diisi.']);
    exit;
}

try {
    $db = getDB();

    // Cek duplikat HP
    if ($no_hp) {
        $cek = $db->prepare("SELECT id FROM pelanggan WHERE no_hp = ?");
        $cek->execute([$no_hp]);
        if ($cek->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Nomor HP sudah terdaftar.']);
            exit;
        }
    }

    $stmt = $db->prepare("INSERT INTO pelanggan (nama, no_hp, alamat, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$nama, $no_hp, $alamat]);
    $id = $db->lastInsertId();

    echo json_encode([
        'success' => true,
        'id'      => $id,
        'nama'    => $nama,
        'no_hp'   => $no_hp,
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()]);
}
