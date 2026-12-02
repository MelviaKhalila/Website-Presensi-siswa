<?php

require_once 'config/database.php';
require_once 'includes/functions.php';

require_login();

$u = current_user();
$err = '';


// ==========================================
// AMBIL DATA KELAS
// ==========================================

$classes = [];
$allowedClassIds = [];

if ($u['role'] === 'wali') {

    $stmt = $pdo->prepare("
        SELECT id, class_name
        FROM classes
        WHERE wali_id = ?
        ORDER BY class_name
    ");

    $stmt->execute([$u['id']]);
    $classes = $stmt->fetchAll();

    $allowedClassIds = array_map(
        'intval',
        array_column($classes, 'id')
    );

} elseif (in_array($u['role'], ['admin', 'superadmin'], true)) {

    $classes = $pdo->query("
        SELECT id, class_name
        FROM classes
        ORDER BY class_name
    ")->fetchAll();

} elseif ($u['role'] === 'siswa') {

    $stmt = $pdo->prepare("
        SELECT c.id, c.class_name
        FROM users u
        JOIN classes c ON c.id = u.class_id
        WHERE u.id = ?
    ");

    $stmt->execute([$u['id']]);
    $classes = $stmt->fetchAll();
}


// ==========================================
// AMBIL DATA SISWA
// ==========================================

$students = [];

if (in_array($u['role'], ['admin', 'superadmin'], true)) {

    $students = $pdo->query("
        SELECT id, name, student_no, class_id
        FROM users
        WHERE role = 'siswa'
        AND is_active = 1
        ORDER BY name ASC
    ")->fetchAll();

} elseif ($u['role'] === 'wali') {

    if (!empty($allowedClassIds)) {

        $placeholders = implode(
            ',',
            array_fill(0, count($allowedClassIds), '?')
        );

        $stmt = $pdo->prepare("
            SELECT id, name, student_no, class_id
            FROM users
            WHERE role = 'siswa'
            AND is_active = 1
            AND class_id IN ($placeholders)
            ORDER BY name ASC
        ");

        $stmt->execute($allowedClassIds);
        $students = $stmt->fetchAll();
    }

} elseif ($u['role'] === 'siswa') {

    $stmt = $pdo->prepare("
        SELECT id, name, student_no, class_id
        FROM users
        WHERE id = ?
        AND role = 'siswa'
    ");

    $stmt->execute([$u['id']]);
    $students = $stmt->fetchAll();
}


// ==========================================
// PROSES PENGAJUAN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $selectedClass = (int) ($_POST['class_id'] ?? 0);
    $studentId = (int) ($_POST['student_id'] ?? 0);

    $type = $_POST['type'] ?? '';
    $start = $_POST['start_date'] ?? '';
    $end = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    // Siswa hanya bisa mengajukan untuk dirinya sendiri

    if ($u['role'] === 'siswa') {
        $studentId = (int) $u['id'];
    }

    // Periksa kelas

    $validClass = false;

    foreach ($classes as $class) {

        if ((int) $class['id'] === $selectedClass) {
            $validClass = true;
            break;
        }
    }

    if (!$validClass) {

        $err = 'Silakan pilih kelas yang tersedia.';

    } elseif ($studentId <= 0) {

        $err = 'Silakan pilih nama siswa.';

    } elseif (!in_array($type, ['izin', 'sakit'], true)) {

        $err = 'Jenis pengajuan tidak valid.';

    } elseif (!$start || !$end || $end < $start) {

        $err = 'Rentang tanggal tidak valid.';

    } elseif ($reason === '') {

        $err = 'Alasan wajib diisi.';

    } else {

        // Periksa apakah siswa benar-benar berasal
        // dari kelas yang dipilih.

        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE id = ?
            AND class_id = ?
            AND role = 'siswa'
            AND is_active = 1
        ");

        $stmt->execute([
            $studentId,
            $selectedClass
        ]);

        $validStudent = $stmt->fetchColumn();

        if (!$validStudent) {

            $err = 'Nama siswa tidak sesuai dengan kelas.';

        }
    }


    // ======================================
    // UPLOAD BUKTI
    // ======================================

    if (!$err) {

        $path = null;

        if (
            isset($_FILES['proof']) &&
            $_FILES['proof']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $f = $_FILES['proof'];

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'application/pdf' => 'pdf'
            ];

            if ($f['error'] !== UPLOAD_ERR_OK) {

                $err = 'Gagal mengunggah bukti.';

            } elseif ($f['size'] > 3 * 1024 * 1024) {

                $err = 'Ukuran bukti maksimal 3 MB.';

            } else {

                $mime = (new finfo(FILEINFO_MIME_TYPE))
                    ->file($f['tmp_name']);

                if (!isset($allowed[$mime])) {

                    $err = 'Bukti harus JPG, PNG, atau PDF.';

                } else {

                    $dir = __DIR__ . '/uploads';

                    if (!is_dir($dir)) {
                        mkdir($dir, 0750, true);
                    }

                    $name = bin2hex(random_bytes(16))
                        . '.' . $allowed[$mime];

                    if (
                        move_uploaded_file(
                            $f['tmp_name'],
                            $dir . '/' . $name
                        )
                    ) {

                        $path = 'uploads/' . $name;

                    } else {

                        $err = 'Gagal menyimpan bukti.';
                    }
                }
            }
        }


        // ==================================
        // SIMPAN PENGAJUAN
        // ==================================

        if (!$err) {

            $q = $pdo->prepare("
                INSERT INTO leave_requests (
                    user_id,
                    type,
                    start_date,
                    end_date,
                    reason,
                    proof_path,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");

            $q->execute([
                $studentId,
                $type,
                $start,
                $end,
                $reason,
                $path
            ]);

            flash(
                'success',
                'Pengajuan berhasil dikirim dan menunggu persetujuan.'
            );

            redirect('leave.php');
        }
    }

    if ($err) {
        flash('error', $err);
    }
}


// ==========================================
// FILTER KELAS RIWAYAT
// ==========================================

$filterClass = (int) ($_GET['class_id'] ?? 0);


// ==========================================
// RIWAYAT PENGAJUAN
// ==========================================

$sql = "
    SELECT
        l.*,
        u.name,
        u.student_no,
        c.class_name

    FROM leave_requests l

    JOIN users u
        ON u.id = l.user_id

    LEFT JOIN classes c
        ON c.id = u.class_id
";

$params = [];
$where = [];


// Siswa hanya melihat pengajuannya sendiri

if ($u['role'] === 'siswa') {

    $where[] = 'l.user_id = ?';
    $params[] = $u['id'];

}


// Wali hanya melihat kelas tanggung jawabnya

elseif ($u['role'] === 'wali') {

    if (empty($allowedClassIds)) {

        $where[] = '1 = 0';

    } else {

        $placeholders = implode(
            ',',
            array_fill(0, count($allowedClassIds), '?')
        );

        $where[] = "u.class_id IN ($placeholders)";

        $params = array_merge(
            $params,
            $allowedClassIds
        );
    }
}


// Admin dan superadmin bisa memfilter kelas

if (
    in_array($u['role'], ['admin', 'superadmin'], true) &&
    $filterClass > 0
) {

    $where[] = 'u.class_id = ?';
    $params[] = $filterClass;
}


if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}


$sql .= "
    ORDER BY l.created_at DESC
    LIMIT 100
";

$q = $pdo->prepare($sql);
$q->execute($params);

$rows = $q->fetchAll();


// ==========================================
// TAMPILAN HALAMAN
// ==========================================

layout_header('Pengajuan Izin / Sakit');

?>


<div class="section-heading">

    <div>

        <h2>Pengajuan Izin / Sakit</h2>

        <p>
            Pengajuan akan masuk ke daftar persetujuan wali kelas/piket.
        </p>

    </div>

</div>


<!-- ======================================
     FORM PENGAJUAN
====================================== -->

<div class="panel" style="margin-bottom:22px">

    <form
        method="post"
        enctype="multipart/form-data"
        data-validate
    >

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="form-grid">


            <!-- PILIH KELAS -->

            <div class="field">

                <label for="class_id">
                    Pilih Kelas *
                </label>

                <select
                    name="class_id"
                    id="class_id"
                    required
                >

                    <option value="">
                        Pilih Kelas
                    </option>

                    <?php foreach ($classes as $class): ?>

                        <option
                            value="<?= (int) $class['id'] ?>"
                            <?= (
                                $u['role'] === 'siswa' &&
                                (int) $class['id'] === (int) $u['class_id']
                            ) ? 'selected' : '' ?>
                        >

                            <?= e($class['class_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- PILIH NAMA SISWA -->

            <div class="field">

                <label for="student_id">
                    Pilih Nama Siswa *
                </label>

                <select
                    name="student_id"
                    id="student_id"
                    required
                >

                    <option value="">
                        Pilih Nama Siswa
                    </option>

                    <?php foreach ($students as $student): ?>

                        <option
                            value="<?= (int) $student['id'] ?>"
                            data-class="<?= (int) $student['class_id'] ?>"
                            <?= $u['role'] === 'siswa' ? 'selected' : '' ?>
                        >

                            <?= e(
                                $student['name'] .
                                (
                                    $student['student_no']
                                    ? ' · ' . $student['student_no']
                                    : ''
                                )
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- JENIS PENGAJUAN -->

            <div class="field">

                <label>Jenis Pengajuan *</label>

                <select name="type" required>

                    <option value="izin">Izin</option>

                    <option value="sakit">Sakit</option>

                </select>

            </div>


            <!-- TANGGAL MULAI -->

            <div class="field">

                <label>Tanggal Mulai *</label>

                <input
                    type="date"
                    name="start_date"
                    required
                >

            </div>


            <!-- TANGGAL SELESAI -->

            <div class="field">

                <label>Tanggal Selesai *</label>

                <input
                    type="date"
                    name="end_date"
                    required
                >

            </div>


            <!-- BUKTI -->

            <div class="field">

                <label>Foto Surat / Bukti (opsional)</label>

                <input
                    type="file"
                    name="proof"
                    accept=".jpg,.jpeg,.png,.pdf"
                >

                <small class="muted">
                    Format JPG, PNG, PDF · Maks. 3 MB
                </small>

            </div>


            <!-- ALASAN -->

            <div class="field full">

                <label>Alasan Pengajuan *</label>

                <textarea
                    name="reason"
                    required
                    maxlength="1500"
                    placeholder="Jelaskan alasan izin atau sakit..."
                ></textarea>

            </div>


        </div>


        <div class="form-actions">

            <button class="btn btn-primary">

                Kirim Pengajuan →

            </button>

        </div>

    </form>

</div>


<!-- ======================================
     RIWAYAT PENGAJUAN
====================================== -->

<div class="panel">

    <div class="panel-head">

        <h2>Riwayat Pengajuan</h2>

        <input
            data-search="#leave-table"
            placeholder="Cari pengajuan..."
            style="max-width:220px"
        >

    </div>


    <?php if (in_array($u['role'], ['admin', 'superadmin'], true)): ?>

        <form method="GET" style="padding: 15px 20px">

            <div class="field">

                <label>Filter Berdasarkan Kelas</label>

                <select
                    name="class_id"
                    onchange="this.form.submit()"
                >

                    <option value="0">
                        Semua Kelas
                    </option>

                    <?php foreach ($classes as $class): ?>

                        <option
                            value="<?= (int) $class['id'] ?>"
                            <?= $filterClass === (int) $class['id'] ? 'selected' : '' ?>
                        >

                            <?= e($class['class_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </form>

    <?php endif; ?>


    <div class="table-wrap">

        <table id="leave-table">

            <thead>

                <tr>

                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Jenis</th>
                    <th>Periode</th>
                    <th>Alasan</th>
                    <th>Bukti</th>
                    <th>Status</th>
                    <th>Catatan Pemeriksa</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($rows as $r): ?>

                    <tr>

                        <td>
                            <b><?= e($r['name']) ?></b>
                        </td>

                        <td>
                            <?= e($r['class_name'] ?: '—') ?>
                        </td>

                        <td>
                            <?= e(ucfirst($r['type'])) ?>
                        </td>

                        <td>
                            <?= e($r['start_date']) ?>
                            <br>
                            — <?= e($r['end_date']) ?>
                        </td>

                        <td>
                            <?= e($r['reason']) ?>
                        </td>

                        <td>

                            <?php if ($r['proof_path']): ?>

                                <a
                                    target="_blank"
                                    rel="noopener"
                                    href="<?= e($r['proof_path']) ?>"
                                >
                                    Lihat bukti ↗
                                </a>

                            <?php else: ?>

                                —

                            <?php endif; ?>

                        </td>

                        <td>

                            <span class="badge badge-<?= e($r['status']) ?>">

                                <?= e(ucfirst($r['status'])) ?>

                            </span>

                        </td>

                        <td>
                            <?= e($r['review_note'] ?: '—') ?>
                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (empty($rows)): ?>

                    <tr>

                        <td colspan="8" class="empty">
                            Belum ada pengajuan.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- ======================================
     JAVASCRIPT PILIH KELAS DAN SISWA
====================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const classSelect = document.getElementById('class_id');

    const studentSelect = document.getElementById('student_id');

    const allStudents = Array.from(
        studentSelect.querySelectorAll('option[data-class]')
    );

    const studentRole = <?= json_encode($u['role'] === 'siswa') ?>;


    function updateStudents() {

        const selectedClass = classSelect.value;

        studentSelect.innerHTML = '';

        const defaultOption = document.createElement('option');

        defaultOption.value = '';
        defaultOption.textContent = 'Pilih Nama Siswa';

        studentSelect.appendChild(defaultOption);

        allStudents.forEach(function (student) {

            if (student.dataset.class === selectedClass) {

                studentSelect.appendChild(student.cloneNode(true));
            }
        });

        if (studentRole) {

            studentSelect.value = <?= (int) $u['id'] ?>;

            studentSelect.disabled = true;

        } else {

            studentSelect.disabled = false;

        }

    }
    classSelect.addEventListener('change', updateStudents);

    updateStudents();

});

</script>


<?php layout_footer(); ?>