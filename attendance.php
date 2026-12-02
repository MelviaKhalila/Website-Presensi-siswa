<?php

require_once 'config/database.php';
require_once 'includes/functions.php';

require_login();

$u = current_user();

if (!in_array($u['role'], ['superadmin', 'admin', 'wali', 'siswa'], true)) {
    die('Anda tidak memiliki akses.');
}

$today = date('Y-m-d');
$msg = '';


// ==========================================
// AMBIL DATA KELAS
// ==========================================

if ($u['role'] === 'wali') {

    $stmt = $pdo->prepare("
        SELECT id, class_name
        FROM classes
        WHERE wali_id = ?
        ORDER BY class_name
    ");

    $stmt->execute([$u['id']]);

    $classes = $stmt->fetchAll();

    if (empty($classes)) {
        die('Akun wali kelas ini belum memiliki kelas yang ditugaskan.');
    }

} elseif (in_array($u['role'], ['admin', 'superadmin'], true)) {

    $classes = $pdo->query("
        SELECT id, class_name
        FROM classes
        ORDER BY class_name
    ")->fetchAll();

} else {

    $classes = [];
}


// ==========================================
// PROSES SIMPAN PRESENSI
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $date = $_POST['attendance_date'] ?? $today;
    $status = $_POST['status'] ?? 'hadir';
    $note = trim($_POST['note'] ?? '');

    $studentId = $u['role'] === 'siswa'
        ? (int) $u['id']
        : (int) ($_POST['user_id'] ?? 0);

    $classId = (int) ($_POST['class_id'] ?? 0);


    if ($date > $today) {

        $msg = 'Tanggal presensi tidak boleh di masa depan.';

    } elseif (!in_array($status, ['hadir', 'izin', 'sakit', 'alpha'], true)) {

        $msg = 'Status kehadiran tidak valid.';

    } elseif ($u['role'] === 'siswa' && $date !== $today) {

        $msg = 'Siswa hanya dapat mengisi presensi untuk hari ini.';

    } else {

        // Periksa siswa dan kelas yang dipilih
        $stmt = $pdo->prepare("
            SELECT id, class_id
            FROM users
            WHERE id = ?
            AND role = 'siswa'
            AND is_active = 1
        ");

        $stmt->execute([$studentId]);

        $student = $stmt->fetch();


        if (!$student) {

            $msg = 'Data siswa tidak ditemukan.';

        } elseif ($u['role'] !== 'siswa' && (int) $student['class_id'] !== $classId) {

            $msg = 'Siswa tidak sesuai dengan kelas yang dipilih.';

        } elseif (
            $u['role'] === 'wali' &&
            !in_array((int) $student['class_id'], array_column($classes, 'id') ? array_map('intval', array_column($classes, 'id')) : [], true)
        ) {

            $msg = 'Anda tidak memiliki akses ke kelas siswa tersebut.';

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO attendance
                (user_id, attendance_date, status, note, created_by)
                VALUES (?, ?, ?, ?, ?)

                ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    note = VALUES(note),
                    created_by = VALUES(created_by)
            ");

            $stmt->execute([
                $studentId,
                $date,
                $status,
                $note,
                $u['id']
            ]);

            flash('success', 'Data presensi berhasil disimpan.');

            redirect('attendance.php');
        }
    }

    flash('error', $msg);
}


// ==========================================
// AMBIL DATA SISWA
// ==========================================

$users = [];

if (in_array($u['role'], ['superadmin', 'admin', 'wali'], true)) {

    $users = $pdo->query("
        SELECT id, name, student_no, class_id
        FROM users
        WHERE role = 'siswa'
        AND is_active = 1
        ORDER BY name
    ")->fetchAll();
}


// ==========================================
// RIWAYAT PRESENSI
// ==========================================

$sql = "
    SELECT
        a.*,
        u.name,
        u.student_no,
        c.class_name

    FROM attendance a

    JOIN users u
        ON u.id = a.user_id

    LEFT JOIN classes c
        ON c.id = u.class_id
";

$params = [];


if ($u['role'] === 'siswa') {

    $sql .= " WHERE a.user_id = ?";

    $params[] = $u['id'];

} elseif ($u['role'] === 'wali') {

    $classIds = array_map(
        'intval',
        array_column($classes, 'id')
    );

    $placeholders = implode(',', array_fill(0, count($classIds), '?'));

    $sql .= " WHERE u.class_id IN ($placeholders)";

    $params = $classIds;
}


$sql .= "
    ORDER BY a.attendance_date DESC, a.created_at DESC
    LIMIT 200
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$rows = $stmt->fetchAll();


layout_header('Presensi Siswa');

?>


<div class="section-heading">

    <div>
        <h2>Catat Kehadiran</h2>
        <p>Input dan pantau kehadiran dengan rapi.</p>
    </div>

</div>


<!-- FORM PRESENSI -->

<div class="panel" style="margin-bottom:22px">

    <form method="POST" data-validate>

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="form-grid">


            <?php if ($u['role'] !== 'siswa'): ?>

                <!-- PILIH KELAS -->

                <div class="field">

                    <label>Pilih Kelas *</label>

                    <select
                        name="class_id"
                        id="class_id"
                        required
                    >

                        <option value="">Pilih kelas</option>

                        <?php foreach ($classes as $class): ?>

                            <option value="<?= (int) $class['id'] ?>">

                                <?= e($class['class_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- PILIH SISWA -->

                <div class="field">

                    <label>Pilih Siswa *</label>

                    <select
                        name="user_id"
                        id="user_id"
                        required
                        disabled
                    >

                        <option value="">Pilih kelas terlebih dahulu</option>

                        <?php foreach ($users as $student): ?>

                            <option
                                value="<?= (int) $student['id'] ?>"
                                data-class="<?= (int) $student['class_id'] ?>"
                            >

                                <?= e(
                                    $student['name'] .
                                    ' · ' .
                                    ($student['student_no'] ?: 'Tanpa NIS')
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            <?php endif; ?>


            <!-- TANGGAL -->

            <div class="field">

                <label>Tanggal *</label>

                <input
                    type="date"
                    name="attendance_date"
                    max="<?= e($today) ?>"
                    value="<?= e($today) ?>"
                    required
                >

            </div>


            <!-- STATUS -->

            <div class="field">

                <label>Status Kehadiran *</label>

                <select name="status" required>

                    <option value="hadir">Hadir</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpha">Alpha</option>

                </select>

            </div>


            <!-- CATATAN -->

            <div class="field">

                <label>Catatan (opsional)</label>

                <input
                    name="note"
                    maxlength="255"
                    placeholder="Contoh: hadir tepat waktu"
                >

            </div>

        </div>


        <div class="form-actions">

            <button class="btn btn-primary">
                Simpan Presensi ✓
            </button>

        </div>

    </form>

</div>


<!-- RIWAYAT PRESENSI -->

<div class="panel">

    <div class="panel-head">

        <div>

            <h2>Riwayat Presensi</h2>

            <div class="muted" style="font-size:11px;margin-top:5px">
                Maksimal 200 catatan terbaru
            </div>

        </div>

        <input
            data-search="#attendance-table"
            placeholder="Cari nama / status..."
            style="max-width:220px"
        >

    </div>


    <div class="table-wrap">

        <table id="attendance-table">

            <thead>

                <tr>
                    <th>Nama</th>
                    <th>NIS</th>
                    <th>Kelas</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Catatan</th>
                </tr>

            </thead>


            <tbody>

                <?php foreach ($rows as $r): ?>

                    <tr>

                        <td>
                            <b><?= e($r['name']) ?></b>
                        </td>

                        <td>
                            <?= e($r['student_no'] ?: '—') ?>
                        </td>

                        <td>
                            <?= e($r['class_name'] ?: '—') ?>
                        </td>

                        <td>
                            <?= e($r['attendance_date']) ?>
                        </td>

                        <td>

                            <span class="badge badge-<?= e($r['status']) ?>">

                                <?= e(ucfirst($r['status'])) ?>

                            </span>

                        </td>

                        <td>
                            <?= e($r['note'] ?: '—') ?>
                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (empty($rows)): ?>

                    <tr>
                        <td colspan="6" class="empty">
                            Belum ada catatan presensi.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- FILTER SISWA BERDASARKAN KELAS -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const classSelect = document.getElementById('class_id');
    const studentSelect = document.getElementById('user_id');

    if (!classSelect || !studentSelect) {
        return;
    }

    const allStudents = Array.from(
        studentSelect.querySelectorAll('option[data-class]')
    );

    classSelect.addEventListener('change', function () {

        const selectedClass = this.value;

        studentSelect.innerHTML = '';

        const defaultOption = document.createElement('option');

        defaultOption.value = '';

        defaultOption.textContent = selectedClass
            ? 'Pilih siswa'
            : 'Pilih kelas terlebih dahulu';

        studentSelect.appendChild(defaultOption);

        allStudents.forEach(function (student) {

            if (student.dataset.class === selectedClass) {

                studentSelect.appendChild(student.cloneNode(true));

            }

        });

        studentSelect.disabled = !selectedClass;

    });

});

</script>


<?php layout_footer(); ?>