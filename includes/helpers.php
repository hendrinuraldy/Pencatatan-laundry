<?php
// includes/helpers.php

if (!function_exists('rupiah')) {
    function rupiah(float $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }
}

if (!function_exists('clean')) {
    function clean(string $str): string
    {
        return htmlspecialchars(strip_tags(trim($str)));
    }
}

if (!function_exists('statusBadge')) {
    function statusBadge(string $status): string
    {
        $map = [
            'baru'    => ['label' => 'Baru',    'class' => 'status-baru'],
            'dicuci'  => ['label' => 'Dicuci',  'class' => 'status-dicuci'],
            'selesai' => ['label' => 'Selesai', 'class' => 'status-selesai'],
            'diambil' => ['label' => 'Diambil', 'class' => 'status-diambil'],
            'batal'   => ['label' => 'Batal',   'class' => 'status-batal'],
        ];
        $s = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'status-baru'];
        return '<span class="badge-status ' . $s['class'] . '">' . $s['label'] . '</span>';
    }
}

if (!function_exists('bayarBadge')) {
    function bayarBadge(string $status): string
    {
        if ($status === 'lunas') {
            return '<span class="badge-status status-lunas">Lunas</span>';
        }
        return '<span class="badge-status status-piutang">Piutang</span>';
    }
}

if (!function_exists('setFlash')) {
    function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('getFlash')) {
    function getFlash(): ?array
    {
        if (isset($_SESSION['flash'])) {
            $f = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $f;
        }
        return null;
    }
}

if (!function_exists('generateOrderNo')) {
    function generateOrderNo(): string
    {
        $prefix = 'ML' . rand(1000, 9999);
        $date   = date('ymd');
        $rand   = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
        return "$prefix/$date/$rand";
    }
}

if (!function_exists('hitungEstimasi')) {
    function hitungEstimasi(int $jamEst): string
    {
        return date('Y-m-d H:i:s', strtotime("+$jamEst hours"));
    }
}
