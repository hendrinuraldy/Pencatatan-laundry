<?php
// api/search_pelanggan.php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$q  = '%' . trim($_GET['q'] ?? '') . '%';
$db = getDB();

$stmt = $db->prepare("SELECT id, nama, no_hp FROM pelanggan WHERE nama LIKE ? OR no_hp LIKE ? ORDER BY nama ASC LIMIT 10");
$stmt->execute([$q, $q]);

echo json_encode($stmt->fetchAll());
