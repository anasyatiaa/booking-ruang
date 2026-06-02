<?php
require_once __DIR__ . '/config/db.php';

if (isLoggedIn()) {
    $role = $_SESSION['role'];
    $redirects = ['mahasiswa'=>'/mahasiswa/dashboard.php','dosen'=>'/dosen/dashboard.php','admin'=>'/admin/dashboard.php'];
    header('Location: ' . ($redirects[$role] ?? '/login.php'));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $nim_nid  = trim($_POST['nim_nid'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm_password'] ?? '');
    $role     = trim($_POST['role'] ?? '');

    if (empty($nama) || empty($nim_nid) || empty($password) || empty($role)) {
        $error = 'Semua field wajib diisi.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif (!in_array($role, ['mahasiswa','dosen'])) {
        $error = 'Role tidak valid.';
    } else {
        // Cek duplikat nim_nid
        $stmt = $pdo->prepare("SELECT id FROM users WHERE nim_nid = ?");
        $stmt->execute([$nim_nid]);
        if ($stmt->fetch()) {
            $error = 'NIM/NID sudah terdaftar. Gunakan NIM/NID lain.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nama, nim_nid, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nama, $nim_nid, $hashed, $role]);
            $success = 'Registrasi berhasil! Silakan login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — BookingRuang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg-gradient); padding: 2rem 0; }
        .auth-container { width: 100%; max-width: 460px; padding: 2rem; animation: fadeInUp 0.6s ease; }
        .auth-card { background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 24px; padding: 2.5rem; box-shadow: var(--shadow-xl); }
        .auth-logo { text-align: center; margin-bottom: 2rem; }
        .auth-logo .logo-icon { width: 64px; height: 64px; background: var(--gradient-primary); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-size: 2rem; box-shadow: 0 8px 32px rgba(124,58,237,0.4); }
        .auth-logo h1 { font-size: 1.8rem; font-weight: 800; background: var(--gradient-text); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .auth-logo p { color: var(--text-muted); font-size: 0.9rem; margin-top: 0.25rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.5rem; letter-spacing: 0.5px; text-transform: uppercase; }
        .form-input, .form-select { width: 100%; padding: 0.85rem 1rem; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: var(--text-primary); font-family: 'Inter', sans-serif; font-size: 0.95rem; transition: all 0.3s ease; outline: none; box-sizing: border-box; }
        .form-select { cursor: pointer; }
        .form-select option { background: #1a1a2e; color: white; }
        .form-input:focus, .form-select:focus { border-color: var(--accent-cyan); box-shadow: 0 0 0 3px rgba(0,212,255,0.15); background: rgba(255,255,255,0.08); }
        .form-input::placeholder { color: var(--text-muted); }
        .btn-primary { width: 100%; padding: 0.9rem; background: var(--gradient-primary); border: none; border-radius: 12px; color: white; font-family: 'Inter', sans-serif; font-size: 1rem; font-weight: 700; cursor: pointer; transition: all 0.3s ease; letter-spacing: 0.5px; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(124,58,237,0.5); }
        .error-msg { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); border-radius: 10px; padding: 0.75rem 1rem; color: #fca5a5; font-size: 0.875rem; margin-bottom: 1.25rem; }
        .success-msg { background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); border-radius: 10px; padding: 0.75rem 1rem; color: #6ee7b7; font-size: 0.875rem; margin-bottom: 1.25rem; }
        .auth-footer { text-align: center; margin-top: 1.5rem; color: var(--text-muted); font-size: 0.875rem; }
        .auth-footer a { color: var(--accent-cyan); text-decoration: none; font-weight: 600; transition: color 0.2s; }
        .auth-footer a:hover { color: var(--accent-purple); }
        .divider { height: 1px; background: rgba(255,255,255,0.08); margin: 1.5rem 0; }
        .role-selector { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1.25rem; }
        .role-option { position: relative; }
        .role-option input[type="radio"] { position: absolute; opacity: 0; width: 0; height: 0; }
        .role-label { display: flex; flex-direction: column; align-items: center; gap: 0.5rem; padding: 1rem; background: rgba(255,255,255,0.05); border: 2px solid rgba(255,255,255,0.1); border-radius: 12px; cursor: pointer; transition: all 0.3s ease; text-align: center; }
        .role-label:hover { border-color: rgba(255,255,255,0.3); background: rgba(255,255,255,0.08); }
        .role-option input:checked + .role-label { border-color: var(--accent-cyan); background: rgba(0,212,255,0.1); box-shadow: 0 0 0 2px rgba(0,212,255,0.2); }
        .role-label .role-icon { font-size: 1.75rem; }
        .role-label .role-name { font-size: 0.875rem; font-weight: 600; color: var(--text-primary); }
        .role-label .role-hint { font-size: 0.75rem; color: var(--text-muted); }
        .floating-shapes { position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; overflow: hidden; z-index: 0; }
        .shape { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.15; animation: float 8s ease-in-out infinite; }
        .shape-1 { width: 400px; height: 400px; background: var(--accent-purple); top: -100px; right: -100px; }
        .shape-2 { width: 300px; height: 300px; background: var(--accent-cyan); bottom: -80px; left: -80px; animation-delay: 3s; }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-30px)} }
        .auth-container { position: relative; z-index: 1; }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
    </div>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <div class="logo-icon"><i data-lucide="building-2" style="width:32px;height:32px;"></i></div>
                <h1>Buat Akun</h1>
                <p>Daftar sebagai Mahasiswa atau Dosen</p>
            </div>

            <?php if ($error): ?>
            <div class="error-msg"><i data-lucide="alert-triangle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="success-msg"><i data-lucide="check-circle"></i> <?= htmlspecialchars($success) ?> <a href="/login.php" style="color:#6ee7b7;font-weight:700;">Login sekarang →</a></div>
            <?php endif; ?>

            <form method="POST" action="/register.php" id="registerForm">
                <div class="form-group">
                    <label class="form-label">Daftar Sebagai</label>
                    <div class="role-selector">
                        <div class="role-option">
                            <input type="radio" name="role" id="role_mahasiswa" value="mahasiswa" <?= (($_POST['role'] ?? '') === 'mahasiswa' || empty($_POST['role'])) ? 'checked' : '' ?>>
                            <label for="role_mahasiswa" class="role-label">
                                <span class="role-icon"><i data-lucide="graduation-cap" style="width:1.75rem;height:1.75rem;"></i></span>
                                <span class="role-name">Mahasiswa</span>
                                <span class="role-hint">Gunakan NIM</span>
                            </label>
                        </div>
                        <div class="role-option">
                            <input type="radio" name="role" id="role_dosen" value="dosen" <?= (($_POST['role'] ?? '') === 'dosen') ? 'checked' : '' ?>>
                            <label for="role_dosen" class="role-label">
                                <span class="role-icon"><i data-lucide="user-check" style="width:1.75rem;height:1.75rem;"></i></span>
                                <span class="role-name">Dosen</span>
                                <span class="role-hint">Gunakan NID</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-input" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="nim_nid" id="nim_nid_label">NIM (Nomor Induk Mahasiswa)</label>
                    <input type="text" id="nim_nid" name="nim_nid" class="form-input" placeholder="Contoh: 2021001234" value="<?= htmlspecialchars($_POST['nim_nid'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Minimal 6 karakter" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Ulangi password" required>
                </div>

                <button type="submit" class="btn-primary" id="registerBtn">
                    Daftar Akun →
                </button>
            </form>

            <div class="divider"></div>
            <div class="auth-footer">
                Sudah punya akun? <a href="/login.php">Login Sekarang</a>
            </div>
        </div>
    </div>
    <script>
        // Update label NIM/NID based on role selection
        const label = document.getElementById('nim_nid_label');
        const input = document.getElementById('nim_nid');
        const radios = document.querySelectorAll('input[name="role"]');

        function updateLabel() {
            const role = document.querySelector('input[name="role"]:checked').value;
            if (role === 'mahasiswa') {
                label.textContent = 'NIM (Nomor Induk Mahasiswa)';
                input.placeholder = 'Contoh: 2021001234';
            } else {
                label.textContent = 'NID (Nomor Induk Dosen)';
                input.placeholder = 'Contoh: D001234';
            }
        }

        radios.forEach(r => r.addEventListener('change', updateLabel));
        updateLabel();

        // Initialize Lucide Icons
        lucide.createIcons();

        document.getElementById('registerForm').addEventListener('submit', function() {
            const btn = document.getElementById('registerBtn');
            btn.textContent = 'Memproses...';
            btn.disabled = true;
        });
    </script>
</body>
</html>
