<?php
require_once __DIR__ . '/config/db.php';

if (isLoggedIn()) {
    $role = $_SESSION['role'];
    $redirects = ['mahasiswa'=>'/mahasiswa/dashboard.php','dosen'=>'/dosen/dashboard.php','admin'=>'/admin/dashboard.php'];
    header('Location: ' . ($redirects[$role] ?? '/login.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim_nid  = trim($_POST['nim_nid'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($nim_nid) || empty($password)) {
        $error = 'NIM/NID dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE nim_nid = ?");
        $stmt->execute([$nim_nid]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['nim_nid'] = $user['nim_nid'];
            $_SESSION['role']    = $user['role'];

            $redirects = ['mahasiswa'=>'/mahasiswa/dashboard.php','dosen'=>'/dosen/dashboard.php','admin'=>'/admin/dashboard.php'];
            header('Location: ' . ($redirects[$user['role']] ?? '/login.php'));
            exit;
        } else {
            $error = 'NIM/NID atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — BookingRuang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg-gradient); }
        .auth-container { width: 100%; max-width: 440px; padding: 2rem; animation: fadeInUp 0.6s ease; }
        .auth-card { background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 24px; padding: 2.5rem; box-shadow: var(--shadow-xl); }
        .auth-logo { text-align: center; margin-bottom: 2rem; }
        .auth-logo .logo-icon { width: 64px; height: 64px; background: var(--gradient-primary); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-size: 2rem; box-shadow: 0 8px 32px rgba(124,58,237,0.4); }
        .auth-logo h1 { font-size: 1.8rem; font-weight: 800; background: var(--gradient-text); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .auth-logo p { color: var(--text-muted); font-size: 0.9rem; margin-top: 0.25rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.5rem; letter-spacing: 0.5px; text-transform: uppercase; }
        .form-input { width: 100%; padding: 0.85rem 1rem; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: var(--text-primary); font-family: 'Inter', sans-serif; font-size: 0.95rem; transition: all 0.3s ease; outline: none; box-sizing: border-box; }
        .form-input:focus { border-color: var(--accent-cyan); box-shadow: 0 0 0 3px rgba(0,212,255,0.15); background: rgba(255,255,255,0.08); }
        .form-input::placeholder { color: var(--text-muted); }
        .btn-primary { width: 100%; padding: 0.9rem; background: var(--gradient-primary); border: none; border-radius: 12px; color: white; font-family: 'Inter', sans-serif; font-size: 1rem; font-weight: 700; cursor: pointer; transition: all 0.3s ease; letter-spacing: 0.5px; position: relative; overflow: hidden; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(124,58,237,0.5); }
        .btn-primary:active { transform: translateY(0); }
        .error-msg { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); border-radius: 10px; padding: 0.75rem 1rem; color: #fca5a5; font-size: 0.875rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem; }
        .auth-footer { text-align: center; margin-top: 1.5rem; color: var(--text-muted); font-size: 0.875rem; }
        .auth-footer a { color: var(--accent-cyan); text-decoration: none; font-weight: 600; transition: color 0.2s; }
        .auth-footer a:hover { color: var(--accent-purple); }
        .divider { height: 1px; background: rgba(255,255,255,0.08); margin: 1.5rem 0; }
        .role-badges { display: flex; gap: 0.5rem; justify-content: center; flex-wrap: wrap; margin-top: 0.75rem; }
        .badge { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-mahasiswa { background: rgba(0,212,255,0.15); color: #00d4ff; border: 1px solid rgba(0,212,255,0.3); }
        .badge-dosen { background: rgba(124,58,237,0.15); color: #a78bfa; border: 1px solid rgba(124,58,237,0.3); }
        .badge-admin { background: rgba(245,158,11,0.15); color: #fbbf24; border: 1px solid rgba(245,158,11,0.3); }
        .floating-shapes { position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; overflow: hidden; z-index: 0; }
        .shape { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.15; animation: float 8s ease-in-out infinite; }
        .shape-1 { width: 400px; height: 400px; background: var(--accent-purple); top: -100px; right: -100px; animation-delay: 0s; }
        .shape-2 { width: 300px; height: 300px; background: var(--accent-cyan); bottom: -80px; left: -80px; animation-delay: 3s; }
        .shape-3 { width: 200px; height: 200px; background: #ec4899; top: 50%; left: 50%; animation-delay: 6s; }
        @keyframes float { 0%,100%{transform:translateY(0) scale(1)} 50%{transform:translateY(-30px) scale(1.05)} }
        .auth-container { position: relative; z-index: 1; }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <div class="logo-icon"><i data-lucide="building-2"></i></div>
                <h1>BookingRuang</h1>
                <p>Sistem Peminjaman Ruang</p>
                <div class="role-badges">
                    <span class="badge badge-mahasiswa">Mahasiswa</span>
                    <span class="badge badge-dosen">Dosen</span>
                    <span class="badge badge-admin">Admin</span>
                </div>
            </div>

            <?php if ($error): ?>
            <div class="error-msg">
                <i data-lucide="alert-triangle"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="/login.php" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="nim_nid">NIM / NID</label>
                    <input type="text" id="nim_nid" name="nim_nid" class="form-input" placeholder="Masukkan NIM atau NID Anda" value="<?= htmlspecialchars($_POST['nim_nid'] ?? '') ?>" required autocomplete="username">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Masukkan password Anda" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn-primary" id="loginBtn">
                    <span>Masuk →</span>
                </button>
            </form>

            <div class="divider"></div>
            <div class="auth-footer">
                Belum punya akun? <a href="/register.php">Daftar Sekarang</a>
            </div>
        </div>
    </div>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            btn.innerHTML = '<span style="display:inline-flex;align-items:center;gap:0.5rem"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="animation:spin 0.8s linear infinite"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Memproses...</span>';
            btn.disabled = true;
        });
    </script>
</body>
</html>
