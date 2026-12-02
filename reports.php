<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_roles(['superadmin', 'admin']);
$start = $_GET['start']??date('Y-m-01');
$end = $_GET['end']??date('Y-m-d');
if($end < $start){
    $end = $start;
}
$q = $pdo->prepare("SELECT a.attendance_date,c.class_name,COUNT(*) total,SUM(a.status='hadir') hadir,SUM(a.status='izin') izin,SUM(a.status='sakit') sakit,SUM(a.status='alpha') alpha,ROUND(100*SUM(a.status='hadir')/COUNT(*),1) percentage FROM attendance a JOIN users u ON u.id=a.user_id LEFT JOIN classes c ON c.id=u.class_id WHERE a.attendance_date BETWEEN ? AND ? GROUP BY a.attendance_date,c.class_name ORDER BY a.attendance_date DESC,c.class_name");
$q->execute([$start, $end]);
$rows = $q->fetchAll();
layout_header('Laporan Presensi');
echo '<div class="section-heading"><div><h2>Rekapitulasi Kehadiran</h2><p>Filter rentang tanggal dan cetak laporan untuk dokumentasi.</p></div><button class="btn btn-primary" onclick="window.print()">⎙ Cetak Laporan</button></div><div class="panel" style="margin-bottom:20px"><form method="get" class="toolbar"><div class="field"><label>Dari tanggal</label><input type="date" name="start" value="' . e($start) . '" required></div><div class="field"><label>Sampai tanggal</label><input type="date" name="end" value="' . e($end) . '" required></div><button class="btn btn-primary" style="align-self:end">Terapkan Filter</button></form></div><div class="panel"><div class="panel-head"><div><h2>Detail Rekap</h2><div class="muted" style="font-size:11px;margin-top:5px">' . e($start) . ' sampai ' . e($end) . '</div></div><span class="badge">' . count($rows) . ' baris</span></div><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Kelas</th><th>Total</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpha</th><th>% Hadir</th></tr></thead><tbody>';
foreach($rows as $r)echo '<tr><td>' . e($r['attendance_date']) . '</td><td>' . e($r['class_name'] ? : 'Belum diatur') . '</td><td>' . e($r['total']) . '</td><td>' . e($r['hadir']) . '</td><td>' . e($r['izin']) . '</td><td>' . e($r['sakit']) . '</td><td>' . e($r['alpha']) . '</td><td><b>' . e($r['percentage']) . '%</b></td></tr>';
if(!$rows)echo '<tr><td colspan="8" class="empty">Tidak ada data pada rentang tanggal ini.</td></tr>';
echo '</tbody></table></div><div class="notice" style="margin-top:17px">Catatan: persentase dihitung dari catatan presensi yang sudah tersimpan, bukan dari total seluruh siswa terdaftar.</div></div>';
layout_footer();
