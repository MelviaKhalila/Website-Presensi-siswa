<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_roles(['superadmin', 'admin', 'wali']);
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    verify_csrf();
    $id = (int)($_POST['id']??0);
    $status = $_POST['status']??'';
    $note = trim($_POST['review_note']??'');
    if(!in_array($status, ['approved', 'rejected'], true))flash('error', 'Status persetujuan tidak valid.');
    else{
        $q = $pdo->prepare("UPDATE leave_requests SET status=?,review_note=?,reviewed_by=?,reviewed_at=NOW() WHERE id=? AND status='pending'");
        $q->execute([$status, $note, current_user()['id'], $id]);
        flash($q->rowCount() ? 'success' : 'warning', $q->rowCount() ? 'Keputusan persetujuan berhasil disimpan.' : 'Pengajuan sudah diproses atau tidak ditemukan.');
    }
    redirect('approvals.php');
}
$rows = $pdo->query("SELECT l.*,u.name,u.student_no,c.class_name FROM leave_requests l JOIN users u ON u.id=l.user_id LEFT JOIN classes c ON c.id=u.class_id ORDER BY (l.status='pending') DESC,l.created_at DESC")->fetchAll();
layout_header('Persetujuan Pengajuan');
echo '<div class="section-heading"><div><h2>Approval Center</h2><p>Tinjau bukti dan putuskan pengajuan izin/sakit siswa.</p></div><span class="badge badge-pending">' . count(array_filter($rows, fn($r) => $r['status'] === 'pending')) . ' menunggu</span></div><div class="panel"><div class="panel-head"><h2>Semua Pengajuan</h2><input data-search="#approval-table" placeholder="Cari nama / kelas..." style="max-width:220px"></div><div class="table-wrap"><table id="approval-table"><thead><tr><th>Siswa</th><th>Jenis & periode</th><th>Alasan / bukti</th><th>Status</th><th>Keputusan</th></tr></thead><tbody>';
foreach($rows as $r){
    echo '<tr><td><b>' . e($r['name']) . '</b><br><span class="muted">' . e($r['class_name'] ? : 'Belum ada kelas') . ' · ' . e($r['student_no'] ? : '—') . '</span></td><td>' . e(ucfirst($r['type'])) . '<br>' . e($r['start_date']) . ' s.d. ' . e($r['end_date']) . '</td><td>' . e($r['reason']) . '<br>' . ($r['proof_path'] ? '<a target="_blank" rel="noopener" href="' . e($r['proof_path']) . '">Buka bukti ↗</a>' : '<span class="muted">Tidak ada lampiran</span>') . '</td><td><span class="badge badge-' . e($r['status']) . '">' . e(ucfirst($r['status'])) . '</span>' . ($r['review_note'] ? '<br><small>' . e($r['review_note']) . '</small>' : '') . '</td><td>';
    if($r['status'] === 'pending'){
        echo '<form method="post" class="approval-form"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="id" value="' . e($r['id']) . '"><input name="review_note" placeholder="Catatan (opsional)" maxlength="255" style="min-width:145px;margin-bottom:6px"><div class="approval-actions"><button class="btn btn-success btn-small" name="status" value="approved">Setujui</button><button class="btn btn-danger btn-small" name="status" value="rejected" data-confirm="Tolak pengajuan ini?">Tolak</button></div></form>';
    }
    else echo '<span class="muted">Sudah diproses</span>';
    echo '</td></tr>';
}
if(!$rows)echo '<tr><td colspan="5" class="empty">Belum ada pengajuan masuk.</td></tr>';
echo '</tbody></table></div></div>';
layout_footer();
