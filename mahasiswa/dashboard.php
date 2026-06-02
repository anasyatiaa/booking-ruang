<?php
require_once __DIR__ . '/../config/db.php';
requireLogin('mahasiswa');
$user = getCurrentUser();

// Fetch ruangan
$ruangan = $pdo->query("SELECT * FROM ruangan ORDER BY nama_ruang")->fetchAll();

// Fetch matkul beserta nama dosen pengampu
$matkulList = $pdo->query("
    SELECT m.*, u.nama as nama_dosen, u.nim_nid as nid_dosen
    FROM matkul m
    JOIN users u ON m.dosen_id = u.id
    ORDER BY m.nama_matkul
")->fetchAll();

// Handle booking submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'booking') {
    $ruang_id      = intval($_POST['ruang_id'] ?? 0);
    $matkul_id     = intval($_POST['matkul_id'] ?? 0);
    $tanggal       = trim($_POST['tanggal'] ?? '');
    $waktu_mulai   = trim($_POST['waktu_mulai'] ?? '');
    $waktu_selesai = trim($_POST['waktu_selesai'] ?? '');
    $keperluan     = trim($_POST['keperluan'] ?? '');

    if (!$ruang_id || !$matkul_id || !$tanggal || !$waktu_mulai || !$waktu_selesai || !$keperluan) {
        $error = 'Semua field wajib diisi.';
    } elseif ($waktu_selesai <= $waktu_mulai) {
        $error = 'Waktu selesai harus lebih dari waktu mulai.';
    } elseif ($tanggal < date('Y-m-d')) {
        $error = 'Tanggal tidak boleh di masa lampau.';
    } else {
        // Cek bentrok jadwal
        $cek = $pdo->prepare("
            SELECT id FROM bookings
            WHERE ruang_id=? AND tanggal=? AND status != 'ditolak'
            AND ((waktu_mulai < ? AND waktu_selesai > ?) OR (waktu_mulai < ? AND waktu_selesai > ?) OR (waktu_mulai >= ? AND waktu_selesai <= ?))
        ");
        $cek->execute([$ruang_id, $tanggal, $waktu_selesai, $waktu_mulai, $waktu_selesai, $waktu_mulai, $waktu_mulai, $waktu_selesai]);
        if ($cek->fetch()) {
            $error = 'Ruangan sudah dibooking pada waktu tersebut. Pilih waktu atau ruangan lain.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO bookings (user_id, ruang_id, matkul_id, tanggal, waktu_mulai, waktu_selesai, keperluan)
                VALUES (?,?,?,?,?,?,?)
            ");
            $stmt->execute([$user['id'], $ruang_id, $matkul_id, $tanggal, $waktu_mulai, $waktu_selesai, $keperluan]);
            $success = 'Booking berhasil diajukan! Tunggu konfirmasi dari admin.';
        }
    }
}

// Fetch bookings milik user (JOIN matkul + dosen)
$filter = $_GET['filter'] ?? 'all';
$filterSQL = $filter !== 'all' ? "AND b.status = " . $pdo->quote($filter) : '';
$bookings = $pdo->prepare("
    SELECT b.*, r.nama_ruang, r.lokasi,
           m.nama_matkul, m.kode_matkul,
           u.nama as nama_dosen
    FROM bookings b
    JOIN ruangan r ON b.ruang_id = r.id
    JOIN matkul m  ON b.matkul_id = m.id
    JOIN users u   ON m.dosen_id = u.id
    WHERE b.user_id = ? $filterSQL
    ORDER BY b.created_at DESC
");
$bookings->execute([$user['id']]);
$bookings = $bookings->fetchAll();

// Stats
$stats = $pdo->prepare("SELECT status, COUNT(*) as total FROM bookings WHERE user_id=? GROUP BY status");
$stats->execute([$user['id']]);
$statsData = ['pending'=>0,'diterima'=>0,'ditolak'=>0];
foreach ($stats->fetchAll() as $s) $statsData[$s['status']] = $s['total'];
$totalBooking = array_sum($statsData);

// Build matkul JSON untuk JS (tampil nama dosen saat pilih matkul)
$matkulJson = json_encode(array_column($matkulList, null, 'id'), JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa — BookingRuang</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .dosen-info-box {
            display: none;
            margin-top: 0.5rem;
            padding: 0.65rem 1rem;
            background: rgba(124,58,237,0.12);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 10px;
            font-size: 0.82rem;
            color: #a78bfa;
            align-items: center;
            gap: 0.5rem;
        }
        .dosen-info-box.show { display: flex; }
        .dosen-info-box strong { color: var(--text-primary); }
    </style>
</head>
<body>
<div class="app-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <div class="logo-wrap">
                <div class="logo-icon"><i data-lucide="building-2"></i></div>
                <div class="logo-text"><h2>BookingRuang</h2><span>Sistem Peminjaman</span></div>
            </div>
        </div>
        <div class="sidebar-user">
            <div class="user-info-wrap">
                <div class="user-avatar"><?= strtoupper(substr($user['nama'],0,1)) ?></div>
                <div>
                    <div class="user-name"><?= htmlspecialchars($user['nama']) ?></div>
                    <div class="user-role role-mahasiswa"><i data-lucide="graduation-cap" style="width:0.8rem;height:0.8rem;vertical-align:-0.1em;margin-right:0.2rem;"></i> Mahasiswa · <?= htmlspecialchars($user['nim_nid']) ?></div>
                </div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Menu</div>
            <a href="#form-booking" class="nav-item active"><i data-lucide="file-text"></i> Form Booking</a>
            <a href="#riwayat" class="nav-item"><i data-lucide="history"></i> Riwayat Booking</a>
        </nav>
        <div class="sidebar-footer">
            <a href="/logout.php"><i data-lucide="log-out"></i> Logout</a>
        </div>
    </aside>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-title">
                <h1>Dashboard Mahasiswa</h1>
                <p>Selamat datang, <?= htmlspecialchars($user['nama']) ?>!</p>
            </div>
            <div class="topbar-right">
                <span style="font-size:0.8rem;color:var(--text-muted)"><?= date('l, d F Y') ?></span>
            </div>
        </div>

        <div class="page-content">
            <!-- Stats -->
            <div class="stats-grid animate-fadeInUp">
                <div class="stat-card purple">
                    <div class="stat-icon"><i data-lucide="bar-chart-2"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $totalBooking ?></div><div class="stat-label">Total Booking</div></div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-icon"><i data-lucide="clock"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $statsData['pending'] ?></div><div class="stat-label">Menunggu</div></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon"><i data-lucide="check-circle"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $statsData['diterima'] ?></div><div class="stat-label">Diterima</div></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon"><i data-lucide="x-circle"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $statsData['ditolak'] ?></div><div class="stat-label">Ditolak</div></div>
                </div>
            </div>

            <!-- Form Booking -->
            <div class="card animate-fadeInUp animate-delay-1 mb-2" id="form-booking">
                <div class="card-header">
                    <h2 class="card-title"><i data-lucide="file-text"></i> Form Booking Ruang</h2>
                </div>

                <?php if ($success): ?>
                <div class="alert alert-success"><i data-lucide="check-circle"></i> <?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-error"><i data-lucide="alert-triangle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="/mahasiswa/dashboard.php#form-booking" id="bookingForm">
                    <input type="hidden" name="action" value="booking">

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nama Pemohon</label>
                            <input type="text" class="form-input" value="<?= htmlspecialchars($user['nama']) ?>" readonly style="opacity:.7;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">NIM</label>
                            <input type="text" class="form-input" value="<?= htmlspecialchars($user['nim_nid']) ?>" readonly style="opacity:.7;">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="matkul_id">Mata Kuliah</label>
                            <select name="matkul_id" id="matkul_id" class="form-select" required onchange="showDosenInfo(this.value)">
                                <option value="">-- Pilih Mata Kuliah --</option>
                                <?php foreach ($matkulList as $m): ?>
                                <option value="<?= $m['id'] ?>" <?= (($_POST['matkul_id'] ?? '') == $m['id']) ? 'selected' : '' ?>>
                                    [<?= htmlspecialchars($m['kode_matkul']) ?>] <?= htmlspecialchars($m['nama_matkul']) ?> (<?= $m['sks'] ?> SKS)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <!-- Info dosen pengampu -->
                            <div class="dosen-info-box" id="dosenInfoBox">
                                <i data-lucide="graduation-cap" style="width:0.9rem;height:0.9rem;"></i>
                                <span>Dosen Pengampu: <strong id="dosenNama">—</strong>
                                <span style="color:var(--text-muted);margin-left:0.3rem" id="dosenNid"></span></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="ruang_id">Pilih Ruangan</label>
                            <select name="ruang_id" id="ruang_id" class="form-select" required>
                                <option value="">-- Pilih Ruangan --</option>
                                <?php foreach ($ruangan as $r): ?>
                                <option value="<?= $r['id'] ?>" <?= (($_POST['ruang_id'] ?? '') == $r['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($r['nama_ruang']) ?> (<?= $r['kapasitas'] ?> org) — <?= htmlspecialchars($r['lokasi']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="tanggal">Tanggal</label>
                            <input type="date" name="tanggal" id="tanggal" class="form-input" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['tanggal'] ?? '') ?>" required>
                        </div>
                        <div class="form-group" style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;align-items:end;">
                            <div>
                                <label class="form-label" for="waktu_mulai">Mulai</label>
                                <input type="time" name="waktu_mulai" id="waktu_mulai" class="form-input" value="<?= htmlspecialchars($_POST['waktu_mulai'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label class="form-label" for="waktu_selesai">Selesai</label>
                                <input type="time" name="waktu_selesai" id="waktu_selesai" class="form-input" value="<?= htmlspecialchars($_POST['waktu_selesai'] ?? '') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="keperluan">Keperluan Ruangan</label>
                        <textarea name="keperluan" id="keperluan" class="form-textarea" placeholder="Jelaskan keperluan penggunaan ruangan secara detail..." required><?= htmlspecialchars($_POST['keperluan'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary-solid" style="padding:.8rem 2rem;font-size:.9rem;" id="submitBtn">
                        <i data-lucide="send"></i> Ajukan Booking
                    </button>
                </form>
            </div>

            <!-- Riwayat Booking -->
            <div class="card animate-fadeInUp animate-delay-2" id="riwayat">
                <div class="card-header" style="flex-wrap:wrap;gap:.75rem;">
                    <h2 class="card-title"><i data-lucide="history"></i> Riwayat Booking</h2>
                    <div class="filter-tabs">
                        <a href="?filter=all#riwayat"      class="filter-tab <?= $filter==='all'?'active':'' ?>">Semua (<?= $totalBooking ?>)</a>
                        <a href="?filter=pending#riwayat"  class="filter-tab <?= $filter==='pending'?'active':'' ?>"><i data-lucide="clock" style="width:0.8rem;height:0.8rem;margin-right:0.25rem;vertical-align:-0.12em;"></i> Pending (<?= $statsData['pending'] ?>)</a>
                        <a href="?filter=diterima#riwayat" class="filter-tab <?= $filter==='diterima'?'active':'' ?>"><i data-lucide="check-circle" style="width:0.8rem;height:0.8rem;margin-right:0.25rem;vertical-align:-0.12em;"></i> Diterima (<?= $statsData['diterima'] ?>)</a>
                        <a href="?filter=ditolak#riwayat"  class="filter-tab <?= $filter==='ditolak'?'active':'' ?>"><i data-lucide="x-circle" style="width:0.8rem;height:0.8rem;margin-right:0.25rem;vertical-align:-0.12em;"></i> Ditolak (<?= $statsData['ditolak'] ?>)</a>
                    </div>
                </div>

                <?php if (empty($bookings)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i data-lucide="inbox"></i></div>
                    <p>Belum ada booking. Silakan ajukan booking baru di atas.</p>
                </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Ruangan</th>
                                <th>Tanggal</th>
                                <th>Waktu</th>
                                <th>Mata Kuliah</th>
                                <th>Dosen Pengampu</th>
                                <th>Status</th>
                                <th>Catatan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $i => $b): ?>
                            <tr>
                                <td style="color:var(--text-muted)"><?= $i+1 ?></td>
                                <td>
                                    <div style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($b['nama_ruang']) ?></div>
                                    <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($b['lokasi']) ?></div>
                                </td>
                                <td><?= date('d M Y', strtotime($b['tanggal'])) ?></td>
                                <td style="white-space:nowrap"><?= substr($b['waktu_mulai'],0,5) ?> – <?= substr($b['waktu_selesai'],0,5) ?></td>
                                <td>
                                    <div style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($b['nama_matkul']) ?></div>
                                    <div style="font-size:.72rem;color:var(--text-muted)"><?= htmlspecialchars($b['kode_matkul']) ?></div>
                                </td>
                                <td style="color:#a78bfa;font-weight:500"><?= htmlspecialchars($b['nama_dosen']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $b['status'] ?>">
                                        <i data-lucide="<?= $b['status']==='pending'?'clock':($b['status']==='diterima'?'check-circle':'x-circle') ?>"></i>
                                        <?= ucfirst($b['status']) ?>
                                    </span>
                                </td>
                                <td style="font-size:.8rem;color:var(--text-muted)"><?= $b['catatan_admin'] ? htmlspecialchars($b['catatan_admin']) : '—' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/main.js"></script>
<script>
const matkulData = <?= $matkulJson ?>;

function showDosenInfo(matkulId) {
    const box  = document.getElementById('dosenInfoBox');
    const nama = document.getElementById('dosenNama');
    const nid  = document.getElementById('dosenNid');
    if (!matkulId || !matkulData[matkulId]) {
        box.classList.remove('show'); return;
    }
    const m = matkulData[matkulId];
    nama.textContent = m.nama_dosen;
    nid.textContent  = '(' + m.nid_dosen + ')';
    box.classList.add('show');
}

// Restore dosen info on page reload (if POST error)
const selectedMatkul = document.getElementById('matkul_id').value;
if (selectedMatkul) showDosenInfo(selectedMatkul);

document.getElementById('bookingForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.textContent = 'Memproses...';
    btn.disabled = true;
});

// Initialize Lucide Icons on load
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
});
</script>
</body>
</html>
