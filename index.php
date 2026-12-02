<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
if (!current_user()) redirect('login.php');
$u = current_user();
$today = date('Y-m-d');
$total = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='siswa' AND is_active=1")->fetchColumn();
$att = $pdo->prepare("SELECT status,COUNT(*) total FROM attendance WHERE attendance_date=? GROUP BY status");
$att->execute([$today]);
$counts = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
foreach($att as $r)$counts[$r['status']] = $r['total'];
$pending = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn();
$recent = $pdo->query("SELECT a.attendance_date,a.status,u.name,u.student_no,c.class_name FROM attendance a JOIN users u ON u.id=a.user_id LEFT JOIN classes c ON c.id=u.class_id ORDER BY a.created_at DESC LIMIT 7")->fetchAll();
layout_header('Dashboard');
echo '<div class="welcome"><div><h2>Halo, ' . e($u['name']) . ' 👋</h2><p>Selamat datang di ruang kerja presensi sekolah. Semua aktivitas jadi lebih tertata.</p></div><div class="welcome-date">' . date('d M Y') . '<small>' . date('l') . '</small></div></div>';
echo '<div class="grid stats">';
$stats = [['Total Siswa', $total, '♙', 'Akun siswa aktif'], ['Hadir Hari Ini', $counts['hadir'], '✓', 'Presensi tanggal ini'], ['Menunggu Persetujuan', $pending, '◷', 'Pengajuan izin/sakit'], ['Izin & Sakit', $counts['izin'] + $counts['sakit'], '▤', 'Catatan hari ini']];
foreach($stats as $s)echo '<div class="stat"><div class="stat-top">' . e($s[0]) . '<span class="stat-icon">' . e($s[2]) . '</span></div><div class="stat-value">' . e($s[1]) . '</div><div class="stat-note">' . e($s[3]) . '</div></div>';
echo '</div><div class="grid two-col"><div class="panel"><div class="panel-head"><div><h2>Aktivitas Presensi Terbaru</h2><div class="muted" style="font-size:11px;margin-top:5px">Pembaruan data yang terakhir masuk</div></div><a class="btn btn-light btn-small" href="attendance.php">Lihat semua ↗</a></div>';
if(!$recent)echo '<div class="empty">Belum ada data presensi. Mulai dengan mengisi presensi hari ini.</div>';
else{
    echo '<div class="table-wrap"><table><thead><tr><th>Nama siswa</th><th>Kelas</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>';
    foreach($recent as $r)echo '<tr><td><b>' . e($r['name']) . '</b><br><span class="muted">' . e($r['student_no'] ? : '—') . '</span></td><td>' . e($r['class_name'] ? : '—') . '</td><td>' . e($r['attendance_date']) . '</td><td><span class="badge badge-' . e($r['status']) . '">' . e(ucfirst($r['status'])) . '</span></td></tr>';
    echo '</tbody></table></div>';
}
echo '</div><div class="panel"><div class="panel-head"><h2>Akses Cepat</h2><span class="badge">WORKSPACE</span></div><div class="quick-links"><a class="btn btn-primary" href="attendance.php">＋ Isi Presensi</a><a class="btn btn-light" href="leave.php">▤ Ajukan Izin</a>' . (in_array($u['role'], ['superadmin', 'admin', 'wali'], true) ? '<a class="btn btn-light" href="approvals.php">◷ Tinjau Pengajuan</a>' : '') . '</div><div style="margin-top:25px"><h2 style="font-size:13px">Kehadiran hari ini</h2>';
$pct = $total ? min(100, round(($counts['hadir']/$total)*100)) : 0;
echo '<div class="progress"><span style="width:' . $pct . '%"></span></div><div class="muted" style="font-size:11px">' . $pct . '% siswa terdata hadir hari ini</div></div><div class="notice" style="margin-top:23px">💡 <b>Tips:</b> Pastikan presensi dan pengajuan izin diisi dengan data yang benar agar rekap kelas tetap akurat.</div></div></div>';
layout_footer();
