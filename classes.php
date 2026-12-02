<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_roles(['superadmin', 'admin']);


// ==========================================
// PROSES FORM
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    // TAMBAH KELAS
    if ($action === 'add') {

        $name = trim($_POST['class_name'] ?? '');
        $year = trim($_POST['academic_year'] ?? '');
        $wali = !empty($_POST['wali_id'])
            ? (int) $_POST['wali_id']
            : null;

        $stmt = $pdo->prepare("
            INSERT INTO classes
            (class_name, academic_year, wali_id)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([$name, $year, $wali]);

        flash('success', 'Kelas berhasil ditambahkan.');
    }

    // EDIT KELAS
    elseif ($action === 'edit') {

        $id = (int) $_POST['id'];
        $name = trim($_POST['class_name'] ?? '');
        $year = trim($_POST['academic_year'] ?? '');
        $wali = !empty($_POST['wali_id'])
            ? (int) $_POST['wali_id']
            : null;

        $stmt = $pdo->prepare("
            UPDATE classes
            SET class_name = ?,
                academic_year = ?,
                wali_id = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $name,
            $year,
            $wali,
            $id
        ]);

        flash('success', 'Data kelas berhasil diperbarui.');
    }

    // HAPUS KELAS
    elseif ($action === 'delete') {

        $id = (int) $_POST['id'];

        // Pastikan kelas belum memiliki siswa
        $check = $pdo->prepare("
            SELECT COUNT(*)
            FROM users
            WHERE class_id = ?
            AND role = 'siswa'
        ");

        $check->execute([$id]);

        if ((int) $check->fetchColumn() > 0) {

            flash(
                'error',
                'Kelas tidak dapat dihapus karena masih memiliki siswa.'
            );

        } else {

            $stmt = $pdo->prepare("
                DELETE FROM classes
                WHERE id = ?
            ");

            $stmt->execute([$id]);

            flash('success', 'Kelas berhasil dihapus.');
        }
    }

    redirect('classes.php');
}


// ==========================================
// DETAIL SISWA PER KELAS
// ==========================================

$viewClass = null;
$students = [];

if (isset($_GET['view'])) {

    $classId = (int) $_GET['view'];

    // Ambil informasi kelas
    $stmt = $pdo->prepare("
        SELECT
            c.*,
            u.name AS wali_name
        FROM classes c
        LEFT JOIN users u
            ON c.wali_id = u.id
        WHERE c.id = ?
        LIMIT 1
    ");

    $stmt->execute([$classId]);

    $viewClass = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($viewClass) {

        // Ambil siswa berdasarkan kelas
        $stmt = $pdo->prepare("
            SELECT
                id,
                name,
                student_no,
                username,
                email
            FROM users
            WHERE class_id = ?
            AND role = 'siswa'
            ORDER BY name ASC
        ");

        $stmt->execute([$classId]);

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


// ==========================================
// DATA WALI KELAS
// ==========================================

$waliList = $pdo->query("
    SELECT id, name
    FROM users
    WHERE role = 'wali'
    AND is_active = 1
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// DATA KELAS
// ==========================================

$rows = $pdo->query("
    SELECT
        c.*,
        u.name AS wali_name,
        COUNT(s.id) AS total_students

    FROM classes c

    LEFT JOIN users u
        ON c.wali_id = u.id

    LEFT JOIN users s
        ON s.class_id = c.id
        AND s.role = 'siswa'

    GROUP BY
        c.id,
        c.class_name,
        c.academic_year,
        c.wali_id,
        u.name

    ORDER BY c.class_name
")->fetchAll(PDO::FETCH_ASSOC);


layout_header('Data Kelas');

?>

<div class="section-heading">

    <div>
        <h2>Data Kelas</h2>
        <p>Kelola kelas, wali kelas, dan data siswa.</p>
    </div>

    <?php if (!$viewClass): ?>

        <button
            class="btn btn-primary"
            onclick="openModal('addModal')"
        >
            + Tambah Kelas
        </button>

    <?php endif; ?>

</div>


<?php if ($viewClass): ?>

<!-- ======================================
     HALAMAN DAFTAR SISWA
====================================== -->

<div class="panel">

    <div class="panel-head student-heading">

        <div>
            <h2>
                Daftar Siswa <?= e($viewClass['class_name']) ?>
            </h2>

            <p>
                Tahun Ajaran:
                <?= e($viewClass['academic_year']) ?>
            </p>
        </div>

        <a href="classes.php" class="btn btn-light">
            ← Kembali
        </a>

    </div>

    <div class="student-info">

        <div class="info-card">
            <span>Nama Kelas</span>
            <strong>
                <?= e($viewClass['class_name']) ?>
            </strong>
        </div>

        <div class="info-card">
            <span>Wali Kelas</span>
            <strong>
                <?= e($viewClass['wali_name'] ?? 'Belum ditentukan') ?>
            </strong>
        </div>

        <div class="info-card">
            <span>Jumlah Siswa</span>
            <strong>
                <?= count($students) ?> Siswa
            </strong>
        </div>

    </div>

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Siswa</th>
                    <th>NIS / NISN</th>
                    <th>Username</th>
                    <th>Email</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($students)): ?>

                    <?php foreach ($students as $index => $student): ?>

                        <tr>

                            <td>
                                <?= $index + 1 ?>
                            </td>

                            <td>
                                <b><?= e($student['name']) ?></b>
                            </td>

                            <td>
                                <?= e($student['student_no'] ?? '-') ?>
                            </td>

                            <td>
                                <?= e($student['username']) ?>
                            </td>

                            <td>
                                <?= e($student['email'] ?? '-') ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-data">
                            Belum ada siswa yang terdaftar di kelas ini.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php elseif (isset($_GET['view'])): ?>

    <div class="panel">
        <p>Kelas tidak ditemukan.</p>

        <a href="classes.php" class="btn btn-light">
            ← Kembali ke Data Kelas
        </a>
    </div>


<?php else: ?>


<!-- ======================================
     TABEL DATA KELAS
====================================== -->

<div class="panel">

    <div class="panel-head">
        <h2>Daftar Kelas</h2>
    </div>

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Tahun Ajaran</th>
                    <th>Wali Kelas</th>
                    <th>Jumlah Siswa</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($rows as $row): ?>

                    <tr>

                        <td>
                            <b><?= e($row['class_name']) ?></b>
                        </td>

                        <td>
                            <?= e($row['academic_year']) ?>
                        </td>

                        <td>
                            <?= e($row['wali_name'] ?? 'Belum ditentukan') ?>
                        </td>

                        <td>
                            <?= (int) $row['total_students'] ?>
                            siswa
                        </td>

                        <td class="action-buttons">

                            <!-- LIHAT SISWA -->

                            <a
                                href="classes.php?view=<?= (int) $row['id'] ?>"
                                class="btn btn-small btn-primary"
                            >
                                Lihat Siswa
                            </a>

                            <!-- EDIT -->

                            <button
                                type="button"
                                class="btn btn-small btn-light"
                                onclick='editClass(
                                    <?= e(json_encode([
                                        "id" => $row["id"],
                                        "name" => $row["class_name"],
                                        "year" => $row["academic_year"],
                                        "wali" => $row["wali_id"]
                                    ])) ?>
                                )'
                            >
                                Edit
                            </button>

                            <!-- HAPUS -->

                            <form method="POST" style="display:inline">

                                <input
                                    type="hidden"
                                    name="csrf"
                                    value="<?= e(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $row['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn btn-small btn-danger"
                                    onclick="return confirm('Hapus kelas ini?')"
                                >
                                    Hapus
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($rows)): ?>

                    <tr>
                        <td colspan="5">
                            Belum ada data kelas.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- ======================================
     MODAL TAMBAH KELAS
====================================== -->

<div id="addModal" class="custom-modal">

    <div class="modal-content">

        <h2>Tambah Kelas</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="add"
            >

            <div class="field">
                <label>Nama Kelas</label>

                <input
                    type="text"
                    name="class_name"
                    placeholder="Contoh: XI PPLG 1"
                    required
                >
            </div>

            <div class="field">
                <label>Tahun Ajaran</label>

                <input
                    type="text"
                    name="academic_year"
                    placeholder="2026/2027"
                    required
                >
            </div>

            <div class="field">
                <label>Wali Kelas</label>

                <select name="wali_id">

                    <option value="">
                        Belum ditentukan
                    </option>

                    <?php foreach ($waliList as $wali): ?>

                        <option value="<?= (int) $wali['id'] ?>">
                            <?= e($wali['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                Simpan
            </button>

            <button
                type="button"
                class="btn btn-light"
                onclick="closeModal('addModal')"
            >
                Batal
            </button>

        </form>

    </div>

</div>


<!-- ======================================
     MODAL EDIT KELAS
====================================== -->

<div id="editModal" class="custom-modal">

    <div class="modal-content">

        <h2>Edit Kelas</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="edit"
            >

            <input
                type="hidden"
                name="id"
                id="edit_id"
            >

            <div class="field">
                <label>Nama Kelas</label>

                <input
                    type="text"
                    name="class_name"
                    id="edit_name"
                    required
                >
            </div>

            <div class="field">
                <label>Tahun Ajaran</label>

                <input
                    type="text"
                    name="academic_year"
                    id="edit_year"
                    required
                >
            </div>

            <div class="field">
                <label>Wali Kelas</label>

                <select name="wali_id" id="edit_wali">

                    <option value="">
                        Belum ditentukan
                    </option>

                    <?php foreach ($waliList as $wali): ?>

                        <option value="<?= (int) $wali['id'] ?>">
                            <?= e($wali['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                Simpan Perubahan
            </button>

            <button
                type="button"
                class="btn btn-light"
                onclick="closeModal('editModal')"
            >
                Batal
            </button>

        </form>

    </div>

</div>

<?php endif; ?>


<!-- ======================================
     STYLE TAMBAHAN
====================================== -->

<style>

.custom-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.5);
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 20px;
}

.modal-content {
    background: white;
    padding: 25px;
    border-radius: 15px;
    width: 100%;
    max-width: 500px;
}

.modal-content h2 {
    margin-bottom: 20px;
}

.modal-content .field {
    margin-bottom: 15px;
}

.action-buttons {
    white-space: nowrap;
}

.action-buttons form {
    margin: 0;
}

.student-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.student-heading p {
    margin-top: 5px;
    color: #888;
    font-size: 13px;
}

.student-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    padding: 20px;
}

.info-card {
    padding: 17px;
    background: #f2f6fc;
    border-radius: 10px;
}

.info-card span {
    display: block;
    color: #7b8797;
    font-size: 12px;
    margin-bottom: 8px;
}

.info-card strong {
    color: #234b83;
    font-size: 15px;
}

.empty-data {
    text-align: center;
    padding: 25px !important;
    color: #888;
}

@media (max-width: 700px) {

    .student-info {
        grid-template-columns: 1fr;
    }

    .action-buttons {
        white-space: normal;
    }

    .action-buttons .btn {
        margin: 3px;
    }

}

</style>


<!-- ======================================
     JAVASCRIPT
====================================== -->

<script>

function openModal(id) {
    document.getElementById(id).style.display = 'flex';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

function editClass(data) {

    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_name').value = data.name;
    document.getElementById('edit_year').value = data.year;
    document.getElementById('edit_wali').value = data.wali ?? '';

    openModal('editModal');
}

</script>

<?php layout_footer(); ?>