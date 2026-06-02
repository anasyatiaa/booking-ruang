<?php
require_once __DIR__ . '/../config/db.php';
requireLogin('dosen');
$user = getCurrentUser();

// Ambil bulan/tahun
$month = intval($_GET['month'] ?? date('n'));
$year  = intval($_GET['year']  ?? date('Y'));
if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

// Matkul yang diampu dosen ini
$matkulDosen = $pdo->prepare("SELECT id, kode_matkul, nama_matkul FROM matkul WHERE dosen_id = ?");
$matkulDosen->execute([$user['id']]);
$matkulDosen = $matkulDosen->fetchAll();
$matkulIds   = array_column($matkulDosen, 'id');

// Kalender: booking DITERIMA di bulan ini, matkul milik dosen ini
$bookingsBulan = [];
if (!empty($matkulIds)) {
    $in  = implode(',', array_fill(0, count($matkulIds), '?'));
    $q   = $pdo->prepare("
        SELECT b.tanggal, b.waktu_mulai, b.waktu_selesai, b.keperluan,
               u.nama as nama_user, u.nim_nid,
               r.nama_ruang, r.lokasi,
               m.nama_matkul, m.kode_matkul
        FROM bookings b
        JOIN users   u ON b.user_id   = u.id
        JOIN ruangan r ON b.ruang_id  = r.id
        JOIN matkul  m ON b.matkul_id = m.id
        WHERE MONTH(b.tanggal) = ? AND YEAR(b.tanggal) = ?
          AND b.status = 'diterima'
          AND b.matkul_id IN ($in)
        ORDER BY b.tanggal, b.waktu_mulai
    ");
    $q->execute(array_merge([$month, $year], $matkulIds));
    foreach ($q->fetchAll() as $b) {
        $bookingsBulan[$b['tanggal']][] = $b;
    }
}

// Notifikasi: booking terbaru yang matkul-nya milik dosen ini
$notifs = [];
if (!empty($matkulIds)) {
    $in  = implode(',', array_fill(0, count($matkulIds), '?'));
    $q   = $pdo->prepare("
        SELECT b.*, r.nama_ruang, u.nama as nama_user, u.nim_nid,
               m.nama_matkul, m.kode_matkul
        FROM bookings b
        JOIN ruangan r ON b.ruang_id  = r.id
        JOIN users   u ON b.user_id   = u.id
        JOIN matkul  m ON b.matkul_id = m.id
        WHERE b.matkul_id IN ($in)
        ORDER BY b.created_at DESC
        LIMIT 15
    ");
    $q->execute($matkulIds);
    $notifs = $q->fetchAll();
}

// Kalender
$firstDay    = mktime(0,0,0,$month,1,$year);
$daysInMonth = date('t', $firstDay);
$startDay    = (int)date('N', $firstDay);
$today       = date('Y-m-d');

$monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$prevM = $month-1; $prevY = $year; if ($prevM < 1)  { $prevM = 12; $prevY--; }
$nextM = $month+1; $nextY = $year; if ($nextM > 12) { $nextM = 1;  $nextY++; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen — BookingRuang</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .dashboard-grid { display:grid; grid-template-columns:1fr 340px; gap:1.5rem; }
        @media(max-width:900px){ .dashboard-grid{ grid-template-columns:1fr; } }
        .matkul-chips { display:flex; flex-wrap:wrap; gap:.4rem; margin-bottom:1.25rem; }
        .matkul-chip { padding:.25rem .75rem; background:rgba(124,58,237,0.15); border:1px solid rgba(124,58,237,0.3); border-radius:20px; font-size:.72rem; font-weight:600; color:#a78bfa; }
        .calendar-nav { display:flex; align-items:center; justify-content:space-between; margin-bottom:1.25rem; }
        .calendar-nav h3 { font-size:1.1rem; font-weight:700; background:var(--gradient-text); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
        .cal-nav-btn { width:36px; height:36px; border-radius:10px; background:rgba(255,255,255,.07); border:1px solid var(--glass-border); color:var(--text-primary); cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:1rem; transition:all .2s; text-decoration:none; }
        .cal-nav-btn:hover { background:rgba(124,58,237,.2); border-color:var(--accent-purple); }
        .calendar-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:4px; }
        .cal-day-header { text-align:center; font-size:.7rem; font-weight:700; color:var(--text-muted); padding:.4rem 0; text-transform:uppercase; letter-spacing:.5px; }
        .cal-day { min-height:60px; background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.05); border-radius:10px; padding:.4rem; cursor:pointer; transition:all .2s; position:relative; }
        .cal-day:hover { background:rgba(255,255,255,.07); border-color:rgba(255,255,255,.15); }
        .cal-day.empty { background:transparent; border-color:transparent; cursor:default; }
        .cal-day.today { border-color:var(--accent-cyan); background:rgba(0,212,255,.08); }
        .cal-day.has-booking { background:rgba(124,58,237,.15); border-color:rgba(124,58,237,.4); }
        .cal-day.has-booking:hover { background:rgba(124,58,237,.25); }
        .cal-day.selected { background:rgba(124,58,237,.3); border-color:var(--accent-purple); box-shadow:0 0 0 2px rgba(124,58,237,.3); }
        .cal-day-num { font-size:.8rem; font-weight:600; color:var(--text-secondary); }
        .cal-day.today .cal-day-num { color:var(--accent-cyan); font-weight:800; }
        .cal-day.has-booking .cal-day-num { color:#a78bfa; }
        .cal-booking-dot { display:flex; flex-wrap:wrap; gap:2px; margin-top:4px; }
        .dot { width:6px; height:6px; border-radius:50%; background:var(--accent-purple); }
        .detail-panel { background:rgba(255,255,255,.03); border:1px solid var(--glass-border); border-radius:14px; padding:1rem; margin-top:1rem; min-height:80px; }
        .detail-panel-title { font-size:.8rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.5px; margin-bottom:.75rem; }
        .booking-item { background:rgba(124,58,237,.1); border:1px solid rgba(124,58,237,.2); border-radius:10px; padding:.75rem; margin-bottom:.5rem; transition:all .2s; }
        .booking-item:hover { background:rgba(124,58,237,.2); }
        .booking-item:last-child { margin-bottom:0; }
        .booking-item-time { font-size:.75rem; font-weight:700; color:var(--accent-cyan); margin-bottom:.2rem; }
        .booking-item-room { font-size:.85rem; font-weight:600; color:var(--text-primary); }
        .booking-item-user { font-size:.75rem; color:var(--text-muted); margin-top:.15rem; }
        .booking-item-matkul { font-size:.72rem; color:#a78bfa; margin-top:.15rem; font-weight:600; }
        .notif-list { display:flex; flex-direction:column; gap:.5rem; max-height:500px; overflow-y:auto; }
        .notif-item { display:flex; align-items:flex-start; gap:.75rem; padding:.75rem; background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.06); border-radius:10px; transition:all .2s; }
        .notif-item:hover { background:rgba(255,255,255,.06); }
        .notif-icon { width:36px; height:36px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:1rem; flex-shrink:0; }
        .notif-icon.pending  { background:rgba(245,158,11,.15); }
        .notif-icon.diterima { background:rgba(16,185,129,.15); }
        .notif-icon.ditolak  { background:rgba(239,68,68,.15); }
        .notif-body .notif-title { font-size:.8rem; font-weight:600; color:var(--text-primary); }
        .notif-body .notif-sub   { font-size:.72rem; color:var(--text-muted); margin-top:2px; }
        .notif-time { font-size:.68rem; color:var(--text-muted); white-space:nowrap; margin-left:auto; padding-top:.15rem; }
        .no-matkul-warn { padding:1.5rem; text-align:center; color:var(--text-muted); font-size:.875rem; background:rgba(245,158,11,.08); border:1px solid rgba(245,158,11,.2); border-radius:12px; margin-bottom:1.25rem; }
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
                    <div class="user-role role-dosen"><i data-lucide="user-check" style="width:0.8rem;height:0.8rem;vertical-align:-0.1em;margin-right:0.2rem;"></i> Dosen · <?= htmlspecialchars($user['nim_nid']) ?></div>
                </div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Menu</div>
            <a href="#kalender"    class="nav-item active"><i data-lucide="calendar"></i> Kalender</a>
            <a href="#notifikasi"  class="nav-item"><i data-lucide="bell"></i> Notifikasi <span style="font-size:.7rem;color:var(--text-muted)">(Matkul Saya)</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="/logout.php"><i data-lucide="log-out"></i> Logout</a>
        </div>
    </aside>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-title">
                <h1>Dashboard Dosen</h1>
                <p>Pantau booking ruang untuk mata kuliah Anda</p>
            </div>
            <div class="topbar-right">
                <span style="font-size:.8rem;color:var(--text-muted)"><?= date('l, d F Y') ?></span>
            </div>
        </div>

        <div class="page-content">
            <!-- Mata kuliah yang diampu -->
            <?php if (!empty($matkulDosen)): ?>
            <div class="card animate-fadeInUp mb-2" style="padding:1rem 1.5rem;">
                <div style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:.6rem;">📚 Mata Kuliah yang Anda Ampu</div>
                <div class="matkul-chips">
                    <?php foreach($matkulDosen as $mk): ?>
                    <span class="matkul-chip">[<?= htmlspecialchars($mk['kode_matkul']) ?>] <?= htmlspecialchars($mk['nama_matkul']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="no-matkul-warn animate-fadeInUp">
                <i data-lucide="alert-triangle" style="vertical-align:-0.15em;margin-right:0.35rem;color:#f59e0b;"></i> Anda belum diampu pada mata kuliah apapun. Hubungi admin untuk pendaftaran.
            </div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <!-- Kalender -->
                <div>
                    <div class="card animate-fadeInUp animate-delay-1" id="kalender">
                        <div class="calendar-nav">
                            <a href="?month=<?= $prevM ?>&year=<?= $prevY ?>" class="cal-nav-btn"><i data-lucide="chevron-left" style="width:1.1rem;height:1.1rem;"></i></a>
                            <h3><i data-lucide="calendar" style="margin-right:0.35rem;vertical-align:-0.12em;width:1.1rem;height:1.1rem;"></i> <?= $monthNames[$month] ?> <?= $year ?></h3>
                            <a href="?month=<?= $nextM ?>&year=<?= $nextY ?>" class="cal-nav-btn"><i data-lucide="chevron-right" style="width:1.1rem;height:1.1rem;"></i></a>
                        </div>

                        <div class="calendar-grid">
                            <?php foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $d): ?>
                                <div class="cal-day-header"><?= $d ?></div>
                            <?php endforeach; ?>

                            <?php
                            for ($i = 1; $i < $startDay; $i++) echo '<div class="cal-day empty"></div>';
                            for ($day = 1; $day <= $daysInMonth; $day++) {
                                $dateStr  = sprintf('%04d-%02d-%02d', $year, $month, $day);
                                $isToday  = ($dateStr === $today);
                                $hasBook  = isset($bookingsBulan[$dateStr]);
                                $cnt      = $hasBook ? count($bookingsBulan[$dateStr]) : 0;
                                $cls      = 'cal-day' . ($isToday ? ' today' : '') . ($hasBook ? ' has-booking' : '');
                                echo "<div class=\"$cls\" data-date=\"$dateStr\" onclick=\"showBookings('$dateStr')\">";
                                echo "<div class=\"cal-day-num\">$day</div>";
                                if ($hasBook) {
                                    echo '<div class="cal-booking-dot">';
                                    for ($d = 0; $d < min($cnt,4); $d++) echo '<div class="dot"></div>';
                                    echo '</div>';
                                }
                                echo '</div>';
                            }
                            $lastDay = date('N', mktime(0,0,0,$month,$daysInMonth,$year));
                            for ($i = $lastDay; $i < 7; $i++) echo '<div class="cal-day empty"></div>';
                            ?>
                        </div>

                        <div class="detail-panel">
                            <div class="detail-panel-title"><i data-lucide="info" style="margin-right:0.35rem;vertical-align:-0.12em;width:0.9rem;height:0.9rem;"></i> Klik tanggal untuk melihat jadwal</div>
                            <div id="detailContent" style="color:var(--text-muted);font-size:.85rem;text-align:center;padding:.75rem;">
                                <?php if (empty($matkulIds)): ?>
                                Anda belum memiliki mata kuliah. Tidak ada booking untuk ditampilkan.
                                <?php else: ?>
                                Pilih tanggal yang ditandai untuk melihat booking matkul Anda.
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifikasi -->
                <div>
                    <div class="card animate-fadeInUp animate-delay-2" id="notifikasi">
                        <div class="card-header">
                            <h2 class="card-title"><i data-lucide="bell"></i> Notifikasi</h2>
                            <?php if (!empty($notifs)): ?>
                            <span class="notif-dot"></span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:.72rem;color:var(--text-muted);margin-bottom:.75rem;">
                            Hanya menampilkan booking dari mata kuliah yang Anda ampu.
                        </div>
                        <div class="notif-list">
                            <?php if (empty($notifs)): ?>
                            <div class="empty-state"><div class="empty-icon"><i data-lucide="bell-off"></i></div><p>Belum ada notifikasi untuk matkul Anda.</p></div>
                            <?php else: ?>
                            <?php foreach ($notifs as $n):
                                $iconName = ['pending'=>'clock','diterima'=>'check-circle','ditolak'=>'x-circle'][$n['status']];
                                $diff = time() - strtotime($n['created_at']);
                                $timeAgo = $diff < 60 ? 'Baru saja' : ($diff < 3600 ? floor($diff/60).' mnt lalu' : ($diff < 86400 ? floor($diff/3600).' jam lalu' : date('d M', strtotime($n['created_at']))));
                            ?>
                            <div class="notif-item">
                                <div class="notif-icon <?= $n['status'] ?>"><i data-lucide="<?= $iconName ?>"></i></div>
                                <div class="notif-body">
                                    <div class="notif-title"><?= htmlspecialchars($n['nama_ruang']) ?></div>
                                    <div class="notif-sub">
                                        <span style="color:#a78bfa;font-weight:600"><?= htmlspecialchars($n['kode_matkul']) ?> — <?= htmlspecialchars($n['nama_matkul']) ?></span><br>
                                        <i data-lucide="user" style="width:0.75rem;height:0.75rem;margin-right:0.2rem;vertical-align:-0.05em;"></i> <?= htmlspecialchars($n['nama_user']) ?> (<?= htmlspecialchars($n['nim_nid']) ?>)<br>
                                        <i data-lucide="calendar" style="width:0.75rem;height:0.75rem;margin-right:0.2rem;vertical-align:-0.05em;"></i> <?= date('d M Y', strtotime($n['tanggal'])) ?> · <?= substr($n['waktu_mulai'],0,5) ?>–<?= substr($n['waktu_selesai'],0,5) ?><br>
                                        <span class="badge badge-<?= $n['status'] ?>" style="margin-top:4px"><i data-lucide="<?= $iconName ?>"></i> <?= ucfirst($n['status']) ?></span>
                                    </div>
                                </div>
                                <div class="notif-time"><?= $timeAgo ?></div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/main.js"></script>
<script>
const bookingData = <?= json_encode($bookingsBulan, JSON_UNESCAPED_UNICODE) ?>;

function showBookings(date) {
    document.querySelectorAll('.cal-day').forEach(d => d.classList.remove('selected'));
    const el = document.querySelector(`.cal-day[data-date="${date}"]`);
    if (el) el.classList.add('selected');

    const panel  = document.getElementById('detailContent');
    const list   = bookingData[date];
    if (!list || list.length === 0) {
        panel.innerHTML = '<p style="text-align:center;color:var(--text-muted);font-size:.85rem;">Tidak ada booking diterima pada tanggal ini untuk matkul Anda.</p>';
        return;
    }
    const label = new Date(date).toLocaleDateString('id-ID',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
    let html = `<div style="font-size:.8rem;font-weight:700;color:var(--accent-cyan);margin-bottom:.75rem;"><i data-lucide="calendar" style="margin-right:0.25rem;width:0.85rem;height:0.85rem;"></i> ${label}</div>`;
    list.forEach(b => {
        html += `
        <div class="booking-item">
            <div class="booking-item-time"><i data-lucide="clock" style="margin-right:0.25rem;width:0.85rem;height:0.85rem;"></i> ${b.waktu_mulai.slice(0,5)} – ${b.waktu_selesai.slice(0,5)} WIB</div>
            <div class="booking-item-room"><i data-lucide="building" style="margin-right:0.25rem;width:0.85rem;height:0.85rem;"></i> ${b.nama_ruang} <span style="font-size:.72rem;color:var(--text-muted)">(${b.lokasi})</span></div>
            <div class="booking-item-matkul"><i data-lucide="book-open" style="margin-right:0.25rem;width:0.85rem;height:0.85rem;"></i> [${b.kode_matkul}] ${b.nama_matkul}</div>
            <div class="booking-item-user"><i data-lucide="user" style="margin-right:0.25rem;width:0.85rem;height:0.85rem;"></i> ${b.nama_user} (${b.nim_nid})</div>
        </div>`;
    });
    panel.innerHTML = html;
    lucide.createIcons();
}

const today = '<?= $today ?>';
if (document.querySelector(`.cal-day[data-date="${today}"]`)) showBookings(today);

// Initialize Lucide Icons on load
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
});
</script>
</body>
</html>
