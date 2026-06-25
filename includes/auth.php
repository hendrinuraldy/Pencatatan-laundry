<?php
// includes/auth.php

require_once __DIR__ . '/config.php';

/**
 * Panggil di halaman login/register sebelum isLoggedIn()
 * untuk memuat session dari cookie remember_token.
 */
function checkRememberMe(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['user_id'])) {
        return;
    }

    if (!isset($_COOKIE['remember_token'])) {
        return;
    }

    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE remember_token = ? AND token_expires_at > NOW() AND is_active = 1");
    $stmt->execute([$_COOKIE['remember_token']]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_nama'] = $user['nama'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_hp']   = $user['no_hp'];
        $_SESSION['user_email'] = $user['email'] ?? '';
    }
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php?msg=login_required');
        exit;
    }
}

/**
 * Hanya admin yang boleh akses halaman ini.
 * Karyawan diarahkan ke pesanan.php.
 */
function requireAdmin(): void
{
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: ' . APP_URL . '/pages/pesanan.php?msg=no_access');
        exit;
    }
}

function currentUser(): array
{
    return [
        'id'    => $_SESSION['user_id']    ?? 0,
        'nama'  => $_SESSION['user_nama']  ?? '',
        'role'  => $_SESSION['user_role']  ?? '',
        'hp'    => $_SESSION['user_hp']    ?? '',
        'email' => $_SESSION['user_email'] ?? '',
    ];
}

function isAdmin(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

/**
 * Redirect setelah login berdasarkan role:
 * - admin    → dashboard
 * - karyawan → pesanan
 */
function redirectByRole(string $role): void
{
    if ($role === 'admin') {
        header('Location: ' . APP_URL . '/pages/dashboard.php');
    } else {
        header('Location: ' . APP_URL . '/pages/pesanan.php');
    }
    exit;
}

/**
 * Login menggunakan email (bukan no_hp).
 */
function login(string $email, string $password, bool $remember = false): array
{
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Email atau password salah.'];
    }

    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_nama']  = $user['nama'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['user_hp']    = $user['no_hp'];
    $_SESSION['user_email'] = $user['email'] ?? '';

    if ($remember) {
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
        $db->prepare("UPDATE users SET remember_token = ?, token_expires_at = ? WHERE id = ?")
            ->execute([$token, $expires, $user['id']]);
        setcookie('remember_token', $token, time() + SESSION_LIFETIME, '/', '', false, true);
    }

    return ['success' => true, 'role' => $user['role']];
}

function logout(): void
{
    $db = getDB();
    if (isset($_SESSION['user_id'])) {
        $db->prepare("UPDATE users SET remember_token = NULL, token_expires_at = NULL WHERE id = ?")
            ->execute([$_SESSION['user_id']]);
    }
    session_destroy();
    setcookie('remember_token', '', time() - 3600, '/');
    header('Location: ' . APP_URL . '/index.php?msg=logged_out');
    exit;
}

/**
 * Daftar user baru.
 * - admin_code benar → role admin
 * - admin_code salah → ditolak
 * - admin_code kosong → role karyawan
 */
function registerUser(array $data): array
{
    $db = getDB();

    // Cek duplikat no_hp
    if (!empty($data['no_hp'])) {
        $stmt = $db->prepare("SELECT id FROM users WHERE no_hp = ?");
        $stmt->execute([$data['no_hp']]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Nomor HP sudah terdaftar.'];
        }
    }

    // Cek duplikat email
    if (!empty($data['email'])) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email sudah terdaftar.'];
        }
    }

    // Tentukan role dari admin_code
    $role = 'karyawan';
    if (!empty($data['admin_code'])) {
        if ($data['admin_code'] === ADMIN_SECRET_CODE) {
            $role = 'admin';
        } else {
            return ['success' => false, 'message' => 'Kode admin tidak valid.'];
        }
    }

    $hash = password_hash($data['password'], PASSWORD_BCRYPT);
    $db->prepare("INSERT INTO users (nama, email, no_hp, password, role) VALUES (?,?,?,?,?)")
        ->execute([$data['nama'], $data['email'] ?? null, $data['no_hp'] ?? null, $hash, $role]);

    return ['success' => true, 'role' => $role, 'message' => 'Akun berhasil dibuat.'];
}
