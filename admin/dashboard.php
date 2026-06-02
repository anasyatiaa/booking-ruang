<?php
require_once __DIR__ . '/../config/db.php';
requireLogin('admin');
$user = getCurrentUser();

$msg = $msgType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = intval($_POST['booking_id'] ?? 0);
    $action  = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    if ($id && in_array($action, ['diterima','ditolak'])) {
        $pdo->prepare("UPDATE bookings SET status=?, catatan_admin=? WHERE id=?")->execute([$action, $catatan, $id]);
        $msg     = 'Booking berhasil di' . ($action === 'diterima' ? 'terima' : 'tolak') . '.';
        $msgType = $action === 'diterima' ? 'success' : 'error';
    }
}

$filter    = $_GET['filter'] ?? 'all';
$filterSQL = ($filter !== 'all') ? "WHERE b.status = " . $pdo->quote($filter) : '';

// Fetch all bookings dengan JOIN ke matkul + dosen pengampu
$bookings = $pdo->query("
    SELECT b.*,
           r.nama_ruang, r.lokasi, r.kapasitas,
           u.nama      as nama_user,  u.nim_nid,  u.role as user_role,
           m.nama_matkul, m.kode_matkul, m.sks,
           d.nama      as nama_dosen, d.nim_nid  as nid_dosen
    FROM bookings b
    JOIN ruangan r ON b.ruang_id  = r.id
    JOIN users   u ON b.user_id   = u.id
    JOIN matkul  m ON b.matkul_id = m.id
    JOIN users   d ON m.dosen_id  = d.id
    $filterSQL
    ORDER BY FIELD(b.status,'pending','diterima','ditolak'), b.tanggal ASC, b.created_at DESC
")->fetchAll();

// Stats
$stats     = $pdo->query("SELECT status, COUNT(*) as total FROM bookings GROUP BY status")->fetchAll();
$statsData = ['pending'=>0,'diterima'=>0,'ditolak'=>0];
foreach ($stats as $s) $statsData[$s['status']] = $s['total'];
$total     = array_sum($statsData);
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — BookingRuang</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .action-btns { display:flex; gap:.35rem; flex-wrap:wrap; }
        .table-nama  { font-weight:600; color:var(--text-primary); }
        .table-sub   { font-size:.72rem; color:var(--text-muted); }
        .dosen-tag   { display:inline-flex; align-items:center; gap:.3rem; font-size:.72rem; color:#a78bfa; font-weight:600; }
    </style>
</head>
<body>
<div class="app-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <div class="logo-wrap">
                <div class="logo-icon"><i data-lucide="building-2"></i></div>
                <div class="logo-text"><h2>BookingRuang</h2><span>Panel Admin</span></div>
            </div>
        </div>
        <div class="sidebar-user">
            <div class="user-info-wrap">
                <div class="user-avatar" style="background:linear-gradient(135deg,#f59e0b,#fbbf24);"><i data-lucide="crown" style="width:1.2rem;height:1.2rem;color:white;"></i></div>
                <div>
                    <div class="user-name"><?= htmlspecialchars($user['nama']) ?></div>
                    <div class="user-role role-admin"><i data-lucide="shield-check" style="width:0.8rem;height:0.8rem;vertical-align:-0.1em;margin-right:0.2rem;"></i> Panel Admin</div>
                </div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Kelola</div>
            <a href="/admin/dashboard.php"                  class="nav-item <?= $filter==='all'?'active':'' ?>"><i data-lucide="bar-chart-2"></i> Dashboard</a>
            <a href="/admin/dashboard.php?filter=pending"   class="nav-item <?= $filter==='pending'?'active':'' ?>"><i data-lucide="clock"></i> Pending <?= $statsData['pending']>0 ? '<span class="badge badge-pending" style="margin-left:auto;padding:0.15rem 0.4rem;font-size:0.65rem;">'.$statsData['pending'].'</span>' : '' ?></a>
            <a href="/admin/dashboard.php?filter=diterima"  class="nav-item <?= $filter==='diterima'?'active':'' ?>"><i data-lucide="check-circle"></i> Diterima</a>
            <a href="/admin/dashboard.php?filter=ditolak"   class="nav-item <?= $filter==='ditolak'?'active':'' ?>"><i data-lucide="x-circle"></i> Ditolak</a>
        </nav>
        <div class="sidebar-footer">
            <a href="/logout.php"><i data-lucide="log-out"></i> Logout</a>
        </div>
    </aside>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-title">
                <h1>Panel Admin</h1>
                <p>Kelola semua permintaan booking ruang</p>
            </div>
            <div class="topbar-right">
                <span style="font-size:.8rem;color:var(--text-muted)"><?= date('l, d F Y') ?></span>
            </div>
        </div>

        <div class="page-content">
            <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType==='success'?'success':'error' ?> animate-fadeInUp">
                <i data-lucide="<?= $msgType==='success'?'check-circle':'x-circle' ?>"></i> <?= htmlspecialchars($msg) ?>
            </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid animate-fadeInUp">
                <div class="stat-card purple">
                    <div class="stat-icon"><i data-lucide="bar-chart-2"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $total ?></div><div class="stat-label">Total Booking</div></div>
                </div>
                <div class="stat-card yellow">
                    <div class="stat-icon"><i data-lucide="clock"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $statsData['pending'] ?></div><div class="stat-label">Menunggu Review</div></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon"><i data-lucide="check-circle"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $statsData['diterima'] ?></div><div class="stat-label">Diterima</div></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon"><i data-lucide="x-circle"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $statsData['ditolak'] ?></div><div class="stat-label">Ditolak</div></div>
                </div>
                <div class="stat-card cyan">
                    <div class="stat-icon"><i data-lucide="users"></i></div>
                    <div class="stat-info"><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Total Pengguna</div></div>
                </div>
            </div>

            <!-- Tabel -->
            <div class="card animate-fadeInUp animate-delay-1">
                <div class="card-header" style="flex-wrap:wrap;gap:.75rem;">
                    <h2 class="card-title"><i data-lucide="list-todo"></i> Daftar Booking</h2>
                    <div class="filter-tabs">
                        <a href="/admin/dashboard.php"                 class="filter-tab <?= $filter==='all'?'active':'' ?>">Semua (<?= $total ?>)</a>
                        <a href="/admin/dashboard.php?filter=pending"  class="filter-tab <?= $filter==='pending'?'active':'' ?>"><i data-lucide="clock" style="width:0.8rem;height:0.8rem;margin-right:0.25rem;vertical-align:-0.12em;"></i> Pending (<?= $statsData['pending'] ?>)</a>
                        <a href="/admin/dashboard.php?filter=diterima" class="filter-tab <?= $filter==='diterima'?'active':'' ?>"><i data-lucide="check-circle" style="width:0.8rem;height:0.8rem;margin-right:0.25rem;vertical-align:-0.12em;"></i> Diterima (<?= $statsData['diterima'] ?>)</a>
                        <a href="/admin/dashboard.php?filter=ditolak"  class="filter-tab <?= $filter==='ditolak'?'active':'' ?>"><i data-lucide="x-circle" style="width:0.8rem;height:0.8rem;margin-right:0.25rem;vertical-align:-0.12em;"></i> Ditolak (<?= $statsData['ditolak'] ?>)</a>
                    </div>
                </div>

                <?php if (empty($bookings)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i data-lucide="inbox"></i></div>
                    <p>Tidak ada booking <?= $filter!=='all' ? "dengan status <strong>$filter</strong>" : '' ?>.</p>
                </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Pemohon</th>
                                <th>Ruangan</th>
                                <th>Tanggal & Waktu</th>
                                <th>Mata Kuliah</th>
                                <th>Dosen Pengampu</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $i => $b): ?>
                            <tr id="row-<?= $b['id'] ?>">
                                <td style="color:var(--text-muted)"><?= $i+1 ?></td>
                                <td>
                                    <div class="table-nama"><?= htmlspecialchars($b['nama_user']) ?></div>
                                    <div class="table-sub"><?= htmlspecialchars($b['nim_nid']) ?> · <?= ucfirst($b['user_role']) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($b['nama_ruang']) ?></div>
                                    <div class="table-sub"><?= htmlspecialchars($b['lokasi']) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight:600"><?= date('d M Y', strtotime($b['tanggal'])) ?></div>
                                    <div class="table-sub"><?= substr($b['waktu_mulai'],0,5) ?> – <?= substr($b['waktu_selesai'],0,5) ?></div>
                                </td>
                                <td>
                                    <div style="font-weight:600;color:var(--text-primary)"><?= htmlspecialchars($b['nama_matkul']) ?></div>
                                    <div class="table-sub"><?= htmlspecialchars($b['kode_matkul']) ?> · <?= $b['sks'] ?> SKS</div>
                                </td>
                                <td>
                                    <div class="dosen-tag"><i data-lucide="graduation-cap"></i> <?= htmlspecialchars($b['nama_dosen']) ?></div>
                                    <div class="table-sub"><?= htmlspecialchars($b['nid_dosen']) ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $b['status'] ?>">
                                        <i data-lucide="<?= $b['status']==='pending'?'clock':($b['status']==='diterima'?'check-circle':'x-circle') ?>"></i>
                                        <?= ucfirst($b['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn btn-sm btn-info"    onclick="showDetail(<?= $b['id'] ?>)"><i data-lucide="search"></i> Detail</button>
                                        <?php if ($b['status'] === 'pending'): ?>
                                        <button class="btn btn-sm btn-success" onclick="openApprove(<?= $b['id'] ?>, 'diterima')" title="Terima"><i data-lucide="check"></i></button>
                                        <button class="btn btn-sm btn-danger"  onclick="openApprove(<?= $b['id'] ?>, 'ditolak')" title="Tolak"><i data-lucide="x"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </td>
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

<!-- Modal Detail -->
<div class="modal-overlay" id="detailModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title"><i data-lucide="search" style="margin-right:0.35rem;"></i> Detail Booking</h3>
            <button class="modal-close" onclick="closeModal('detailModal')"><i data-lucide="x"></i></button>
        </div>
        <div id="detailContent">Loading...</div>
    </div>
</div>

<!-- Modal Approve/Reject -->
<div class="modal-overlay" id="approveModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="approveTitle">Konfirmasi</h3>
            <button class="modal-close" onclick="closeModal('approveModal')"><i data-lucide="x"></i></button>
        </div>
        <form method="POST" action="/admin/dashboard.php?filter=<?= $filter ?>">
            <input type="hidden" name="booking_id" id="approveId">
            <input type="hidden" name="aksi"       id="approveAksi">
            <div class="form-group">
                <label class="form-label">Catatan Admin (opsional)</label>
                <textarea name="catatan" id="approveCatatan" class="form-textarea" placeholder="Tambahkan catatan untuk pemohon..." rows="3"></textarea>
            </div>
            <div style="display:flex;gap:.75rem;justify-content:flex-end;">
                <button type="button" class="btn btn-sm" onclick="closeModal('approveModal')" style="background:rgba(255,255,255,.07);color:var(--text-secondary);border:1px solid var(--glass-border)">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary-solid" id="approveSubmitBtn">Konfirmasi</button>
            </div>
        </form>
    </div>
</div>

<script src="/assets/js/main.js"></script>
<script>
const bookings = <?= json_encode($bookings, JSON_UNESCAPED_UNICODE) ?>;
 
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
 
function showDetail(id) {
    const b = bookings.find(x => parseInt(x.id) === id);
    if (!b) return;
    const sbadge = {pending:'badge-pending',diterima:'badge-diterima',ditolak:'badge-ditolak'}[b.status];
    const siconName = {pending:'clock',diterima:'check-circle',ditolak:'x-circle'}[b.status];
    document.getElementById('detailContent').innerHTML = `
        <div style="background:rgba(124,58,237,0.08);border:1px solid rgba(124,58,237,0.2);border-radius:12px;padding:.9rem 1rem;margin-bottom:1rem;">
            <div style="font-size:.72rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:.35rem;"><i data-lucide="book-open" style="margin-right:0.25rem;width:0.85rem;height:0.85rem;"></i> Mata Kuliah & Dosen Pengampu</div>
            <div style="font-size:.95rem;font-weight:700;color:var(--text-primary)">[${b.kode_matkul}] ${b.nama_matkul} <span style="font-size:.75rem;color:var(--text-muted);font-weight:500">(${b.sks} SKS)</span></div>
            <div style="font-size:.82rem;color:#a78bfa;margin-top:.2rem;"><i data-lucide="graduation-cap" style="margin-right:0.25rem;width:0.85rem;height:0.85rem;"></i> ${b.nama_dosen} <span style="color:var(--text-muted)">(${b.nid_dosen})</span></div>
        </div>
        <div class="detail-row"><span class="detail-label">Pemohon</span>     <span class="detail-value" style="font-weight:600">${b.nama_user}</span></div>
        <div class="detail-row"><span class="detail-label">NIM/NID</span>     <span class="detail-value">${b.nim_nid}</span></div>
        <div class="detail-row"><span class="detail-label">Role</span>        <span class="detail-value">${b.user_role.charAt(0).toUpperCase()+b.user_role.slice(1)}</span></div>
        <div class="detail-row"><span class="detail-label">Ruangan</span>     <span class="detail-value" style="font-weight:600">${b.nama_ruang}</span></div>
        <div class="detail-row"><span class="detail-label">Lokasi</span>      <span class="detail-value">${b.lokasi}</span></div>
        <div class="detail-row"><span class="detail-label">Kapasitas</span>   <span class="detail-value">${b.kapasitas} orang</span></div>
        <div class="detail-row"><span class="detail-label">Tanggal</span>     <span class="detail-value">${new Date(b.tanggal).toLocaleDateString('id-ID',{weekday:'long',year:'numeric',month:'long',day:'numeric'})}</span></div>
        <div class="detail-row"><span class="detail-label">Waktu</span>       <span class="detail-value">${b.waktu_mulai.slice(0,5)} – ${b.waktu_selesai.slice(0,5)} WIB</span></div>
        <div class="detail-row"><span class="detail-label">Keperluan</span>   <span class="detail-value">${b.keperluan}</span></div>
        <div class="detail-row"><span class="detail-label">Status</span>      <span class="detail-value"><span class="badge ${sbadge}"><i data-lucide="${siconName}"></i> ${b.status.charAt(0).toUpperCase()+b.status.slice(1)}</span></span></div>
        <div class="detail-row"><span class="detail-label">Catatan Admin</span><span class="detail-value">${b.catatan_admin || '—'}</span></div>
        <div class="detail-row"><span class="detail-label">Diajukan</span>    <span class="detail-value">${new Date(b.created_at).toLocaleString('id-ID')}</span></div>
        ${b.status==='pending' ? `
        <div style="display:flex;gap:.75rem;margin-top:1.25rem;">
            <button class="btn btn-success" onclick="closeModal('detailModal');openApprove(${b.id},'diterima')"><i data-lucide="check"></i> Terima Booking</button>
            <button class="btn btn-danger"  onclick="closeModal('detailModal');openApprove(${b.id},'ditolak')"><i data-lucide="x"></i> Tolak Booking</button>
        </div>` : ''}
    `;
    document.getElementById('detailModal').classList.add('open');
    lucide.createIcons();
}
 
function openApprove(id, aksi) {
    document.getElementById('approveId').value   = id;
    document.getElementById('approveAksi').value = aksi;
    document.getElementById('approveCatatan').value = '';
    const isAccept = (aksi === 'diterima');
    document.getElementById('approveTitle').innerHTML = isAccept ? '<i data-lucide="check-circle" style="color:#34d399;margin-right:0.35rem;vertical-align:-0.12em;"></i> Terima Booking' : '<i data-lucide="x-circle" style="color:#f87171;margin-right:0.35rem;vertical-align:-0.12em;"></i> Tolak Booking';
    const btn = document.getElementById('approveSubmitBtn');
    btn.innerHTML   = isAccept ? '<i data-lucide="check"></i> Terima' : '<i data-lucide="x"></i> Tolak';
    btn.className   = 'btn btn-sm ' + (isAccept ? 'btn-success' : 'btn-danger');
    document.getElementById('approveModal').classList.add('open');
    lucide.createIcons();
}
 
document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
});

// Initialize Lucide Icons on load
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
});
</script>
</body>
</html>
