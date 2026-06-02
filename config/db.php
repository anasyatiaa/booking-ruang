<?php
// =============================================
// Konfigurasi Database
// =============================================
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'bookingruang');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die(json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $e->getMessage()]));
}

// Session helper
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin($role = null) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
    if ($role && $_SESSION['role'] !== $role) {
        // Redirect ke dashboard yang sesuai
        $redirects = [
            'mahasiswa' => '/mahasiswa/dashboard.php',
            'dosen'     => '/dosen/dashboard.php',
            'admin'     => '/admin/dashboard.php',
        ];
        header('Location: ' . ($redirects[$_SESSION['role']] ?? '/login.php'));
        exit;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    return [
        'id'     => $_SESSION['user_id'] ?? null,
        'nama'   => $_SESSION['nama'] ?? null,
        'nim_nid'=> $_SESSION['nim_nid'] ?? null,
        'role'   => $_SESSION['role'] ?? null,
    ];
}
