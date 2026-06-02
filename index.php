<?php
require_once __DIR__ . '/config/db.php';

if (isLoggedIn()) {
    $role = $_SESSION['role'];
    $redirects = [
        'mahasiswa' => '/mahasiswa/dashboard.php',
        'dosen'     => '/dosen/dashboard.php',
        'admin'     => '/admin/dashboard.php',
    ];
    header('Location: ' . ($redirects[$role] ?? '/login.php'));
    exit;
}

header('Location: /login.php');
exit;
