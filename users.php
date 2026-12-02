<?php

require_once 'config/database.php';
require_once 'includes/functions.php';

require_roles(['superadmin', 'admin']);

$user = current_user();


// ==========================================
// PROSES FORM
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';


    // ======================================
    // TAMBAH AKUN
    // ======================================

    if ($action === 'create') {

        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $role = $_POST['role'] ?? 'siswa';
        $password = $_POST['password'] ?? '';
        $email = trim($_POST['email'] ?? '');

        // Kelas hanya dihubungkan langsung untuk siswa.
        $classId = (
            $role === 'siswa' &&
            ($_POST['class_id'] ?? '') !== ''
        )
            ? (int) $_POST['class_id']
            : null;


        // VALIDASI DATA

        if (
            $name === '' ||
            !preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $username) ||
            strlen($password) < 8 ||
            !in_array(
                $role,
                ['superadmin', 'admin', 'wali', 'siswa'],
                true
            )
        ) {

            flash(
                'error',
                'Periksa nama, username, role, dan password minimal 8 karakter.'
            );

        } elseif (
            $role === 'superadmin' &&
            $user['role'] !== 'superadmin'
        ) {

            flash(
                'error',
                'Hanya superadmin yang dapat membuat akun superadmin.'
            );

        } else {

            try {

                // PERIKSA KELAS SISWA

                if ($classId !== null) {

                    $checkClass = $pdo->prepare("
                        SELECT id
                        FROM classes
                        WHERE id = ?
                    ");

                    $checkClass->execute([$classId]);

                    if (!$checkClass->fetch()) {
                        throw new Exception('Kelas tidak ditemukan.');
                    }
                }


                // SIMPAN AKUN

                $query = $pdo->prepare("
                    INSERT INTO users (
                        name,
                        username,
                        email,
                        role,
                        password_hash,
                        class_id,
                        is_active
                    )
                    VALUES (?, ?, ?, ?, ?, ?, 1)
                ");

                $query->execute([

                    $name,
                    $username,
                    $email !== '' ? $email : null,
                    $role,
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    ),
                    $classId

                ]);

                flash('success', 'Akun berhasil dibuat.');

            } catch (PDOException $exception) {

                flash(
                    'error',
                    'Username atau email mungkin sudah digunakan.'
                );

            } catch (Exception $exception) {

                flash('error', $exception->getMessage());
            }
        }
    }


    // ======================================
    // AKTIF / NONAKTIF AKUN
    // ======================================

    elseif ($action === 'toggle') {

        $id = (int) ($_POST['id'] ?? 0);

        $query = $pdo->prepare("
            SELECT role
            FROM users
            WHERE id = ?
        ");

        $query->execute([$id]);

        $target = $query->fetch();


        if (!$target || $id === (int) $user['id']) {

            flash(
                'error',
                'Akun sendiri tidak dapat dinonaktifkan.'
            );

        } elseif (
            $target['role'] === 'superadmin' &&
            $user['role'] !== 'superadmin'
        ) {

            flash(
                'error',
                'Hanya superadmin dapat mengubah akun superadmin.'
            );

        } else {

            $pdo->prepare("
                UPDATE users
                SET is_active = 1 - is_active
                WHERE id = ?
            ")->execute([$id]);

            flash('success', 'Status akun diperbarui.');
        }
    }


    redirect('users.php');
}


// ==========================================
// AMBIL DATA KELAS
// ==========================================

$classes = $pdo->query("
    SELECT id, class_name
    FROM classes
    ORDER BY class_name ASC
")->fetchAll();


// ==========================================
// AMBIL DATA PENGGUNA
// ==========================================

$users = $pdo->query("

    SELECT

        users.*,

        classes.class_name,

        (
            SELECT GROUP_CONCAT(
                assigned_classes.class_name
                ORDER BY assigned_classes.class_name
                SEPARATOR ', '
            )

            FROM classes AS assigned_classes

            WHERE assigned_classes.wali_id = users.id

        ) AS wali_classes

    FROM users

    LEFT JOIN classes
        ON classes.id = users.class_id

    ORDER BY users.created_at DESC

")->fetchAll();


layout_header('Manajemen User');

?>


<!-- ======================================
     JUDUL HALAMAN
====================================== -->

<div class="section-heading">

    <div>

        <h2>Kelola Akun & Hak Akses</h2>

        <p>
            Kelola akun Superadmin, Admin, Wali Kelas, dan Siswa.
        </p>

    </div>

</div>


<!-- ======================================
     FORM TAMBAH AKUN
====================================== -->

<section class="panel" style="margin-bottom: 22px">

    <div class="panel-head">

        <h2>Tambah Akun Baru</h2>

        <span class="badge">
            CREATE USER
        </span>

    </div>


    <form method="post" data-validate>

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <input
            type="hidden"
            name="action"
            value="create"
        >


        <div class="form-grid">


            <!-- NAMA -->

            <div class="field">

                <label for="name">
                    Nama lengkap *
                </label>

                <input
                    id="name"
                    name="name"
                    required
                >

            </div>


            <!-- USERNAME -->

            <div class="field">

                <label for="username">
                    Username *
                </label>

                <input
                    id="username"
                    name="username"
                    required
                    minlength="4"
                    maxlength="30"
                >

            </div>


            <!-- EMAIL -->

            <div class="field">

                <label for="email">
                    Email (opsional)
                </label>

                <input
                    id="email"
                    type="email"
                    name="email"
                >

            </div>


            <!-- PASSWORD -->

            <div class="field">

                <label for="password">
                    Password awal *
                </label>

                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    minlength="8"
                >

            </div>


            <!-- ROLE -->

            <div class="field">

                <label for="role">
                    Role Pengguna *
                </label>

                <select
                    id="role"
                    name="role"
                    required
                >

                    <option value="">
                        Pilih Role
                    </option>

                    <?php if ($user['role'] === 'superadmin'): ?>

                        <option value="superadmin">
                            Superadmin
                        </option>

                    <?php endif; ?>

                    <option value="admin">
                        Admin / Kurikulum
                    </option>

                    <option value="wali">
                        Wali Kelas
                    </option>

                    <option value="siswa">
                        Siswa
                    </option>

                </select>

            </div>


            <!-- KELAS SISWA -->

            <div
                class="field"
                id="classField"
            >

                <label for="class_id">
                    Kelas Siswa
                </label>

                <select
                    id="class_id"
                    name="class_id"
                >

                    <option value="">
                        Belum ditentukan
                    </option>

                    <?php foreach ($classes as $class): ?>

                        <option value="<?= e($class['id']) ?>">

                            <?= e($class['class_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <small class="muted">
                    Pilihan ini digunakan untuk akun siswa.
                </small>

            </div>


        </div>


        <div class="form-actions">

            <button
                class="btn btn-primary"
                type="submit"
            >
                ＋ Buat Akun
            </button>

        </div>

    </form>

</section>


<!-- ======================================
     DAFTAR AKUN
====================================== -->

<section class="panel">

    <div class="panel-head">

        <h2>Daftar Akun</h2>

        <input
            data-search="#users-table"
            placeholder="Cari user..."
            style="max-width: 220px"
        >

    </div>


    <div class="table-wrap">

        <table id="users-table">

            <thead>

                <tr>

                    <th>Nama</th>

                    <th>Username</th>

                    <th>Role</th>

                    <th>Kelas / Tugas</th>

                    <th>Status</th>

                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

                <?php foreach ($users as $row): ?>

                    <tr>


                        <!-- NAMA -->

                        <td>

                            <b>
                                <?= e($row['name']) ?>
                            </b>

                            <br>

                            <small class="muted">

                                <?= e($row['email'] ?: '—') ?>

                            </small>

                        </td>


                        <!-- USERNAME -->

                        <td>
                            <?= e($row['username']) ?>
                        </td>


                        <!-- ROLE -->

                        <td>

                            <span class="badge">

                                <?= e(strtoupper($row['role'])) ?>

                            </span>

                        </td>


                        <!-- KELAS -->

                        <td>

                            <?php if ($row['role'] === 'wali'): ?>

                                <?= e($row['wali_classes'] ?: 'Belum ditugaskan') ?>

                            <?php elseif ($row['role'] === 'siswa'): ?>

                                <?= e($row['class_name'] ?: 'Belum ditentukan') ?>

                            <?php else: ?>

                                —

                            <?php endif; ?>

                        </td>


                        <!-- STATUS -->

                        <td>

                            <span class="badge <?=

                                $row['is_active']
                                    ? 'badge-approved'
                                    : 'badge-rejected'

                            ?>">

                                <?= $row['is_active']
                                    ? 'Aktif'
                                    : 'Nonaktif'
                                ?>

                            </span>

                        </td>


                        <!-- AKSI -->

                        <td>

                            <?php if (

                                (int) $row['id'] !== (int) $user['id'] &&

                                (
                                    $row['role'] !== 'superadmin' ||
                                    $user['role'] === 'superadmin'
                                )

                            ): ?>

                                <form
                                    method="post"
                                    class="inline-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= e(csrf_token()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="toggle"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= e($row['id']) ?>"
                                    >

                                    <button
                                        class="btn btn-light btn-small"
                                        type="submit"
                                        data-confirm="Ubah status akun ini?"
                                    >

                                        <?= $row['is_active']
                                            ? 'Nonaktifkan'
                                            : 'Aktifkan'
                                        ?>

                                    </button>

                                </form>

                            <?php else: ?>

                                —

                            <?php endif; ?>

                        </td>


                    </tr>

                <?php endforeach; ?>


                <?php if (empty($users)): ?>

                    <tr>

                        <td colspan="6">
                            Belum ada akun pengguna.
                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>


<!-- ======================================
     JAVASCRIPT
     KELAS HANYA UNTUK SISWA
====================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const roleSelect = document.getElementById('role');

    const classField = document.getElementById('classField');

    const classSelect = document.getElementById('class_id');


    function updateClassField() {

        if (roleSelect.value === 'siswa') {

            classField.style.display = '';

            classSelect.disabled = false;

        } else {

            classField.style.display = 'none';

            classSelect.value = '';

            classSelect.disabled = true;

        }

    }


    roleSelect.addEventListener(
        'change',
        updateClassField
    );

    updateClassField();

});

</script>


<?php

layout_footer();

?>