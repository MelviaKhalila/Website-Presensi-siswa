<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
$success = '';

// Mengambil daftar kelas dari database
$stmt = $pdo->query(
    "SELECT id, class_name
     FROM classes
     ORDER BY class_name ASC"
);

$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $student_no = trim($_POST['student_no'] ?? '');
    $class_id = (int) ($_POST['class_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        $name === '' ||
        $student_no === '' ||
        $class_id <= 0 ||
        $username === '' ||
        $email === '' ||
        $password === ''
    ) {
        $error = 'Semua kolom wajib diisi.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';

    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';

    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok.';

    } else {
        try {
            // Memastikan kelas tersedia
            $check_class = $pdo->prepare(
                "SELECT id FROM classes WHERE id = :id LIMIT 1"
            );

            $check_class->execute(['id' => $class_id]);

            if (!$check_class->fetch()) {
                $error = 'Kelas yang dipilih tidak tersedia.';

            } else {
                // Memeriksa data yang sudah digunakan
                $check = $pdo->prepare(
                    "SELECT id FROM users
                     WHERE username = :username
                     OR email = :email
                     OR student_no = :student_no
                     LIMIT 1"
                );

                $check->execute([
                    'username' => $username,
                    'email' => $email,
                    'student_no' => $student_no
                ]);

                if ($check->fetch()) {
                    $error = 'Username, email, atau NIS sudah digunakan.';

                } else {
                    // Mengenkripsi password
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Menyimpan akun siswa beserta kelasnya
                    $insert = $pdo->prepare(
                        "INSERT INTO users
                        (
                            name,
                            username,
                            email,
                            student_no,
                            class_id,
                            password_hash,
                            role,
                            is_active
                        )
                        VALUES
                        (
                            :name,
                            :username,
                            :email,
                            :student_no,
                            :class_id,
                            :password_hash,
                            'siswa',
                            1
                        )"
                    );

                    $insert->execute([
                        'name' => $name,
                        'username' => $username,
                        'email' => $email,
                        'student_no' => $student_no,
                        'class_id' => $class_id,
                        'password_hash' => $password_hash
                    ]);

                    $success = 'Pendaftaran berhasil! Silakan login.';
                }
            }

        } catch (PDOException $e) {
            $error = 'Pendaftaran gagal. Periksa struktur database.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | PresensiKu</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 25px 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #edf3fb;
            font-family: Arial, sans-serif;
        }

        .register-container {
            width: 100%;
            max-width: 480px;
            padding: 35px;
            background: #fff;
            border: 1px solid #e5ebf3;
            border-radius: 14px;
            box-shadow: 0 8px 30px rgba(24, 55, 100, 0.10);
        }

        .brand {
            text-align: center;
            color: #234b83;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 25px;
        }

        .brand span {
            color: #3976bd;
        }

        h2 {
            text-align: center;
            color: #233b5b;
            margin-bottom: 8px;
        }

        .description {
            text-align: center;
            color: #7b8797;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .field {
            margin-bottom: 17px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #34445a;
            margin-bottom: 8px;
        }

        input,
        select {
            width: 100%;
            height: 45px;
            padding: 0 13px;
            border: 1px solid #dce4ee;
            border-radius: 7px;
            outline: none;
            font-size: 13px;
            background: #fff;
            color: #34445a;
        }

        input:focus,
        select:focus {
            border-color: #3976bd;
            box-shadow: 0 0 0 3px rgba(57, 118, 189, 0.10);
        }

        button {
            width: 100%;
            height: 47px;
            border: none;
            border-radius: 7px;
            background: #234b83;
            color: white;
            font-weight: bold;
            cursor: pointer;
            margin-top: 8px;
        }

        button:hover {
            background: #193a69;
        }

        .alert {
            padding: 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 17px;
        }

        .error {
            background: #fff0f0;
            color: #bd3030;
        }

        .success {
            background: #eaf8ee;
            color: #24743b;
        }

        .footer {
            text-align: center;
            margin-top: 22px;
            font-size: 12px;
            color: #7b8797;
        }

        .footer a {
            color: #3976bd;
            font-weight: bold;
            text-decoration: none;
        }

        @media (max-width: 480px) {
            .register-container {
                padding: 25px 20px;
            }
        }
    </style>
</head>

<body>

    <main class="register-container">

        <div class="brand">
            Presensi<span>Ku</span>
        </div>

        <h2>Buat Akun Siswa</h2>

        <p class="description">
            Daftarkan akun untuk menggunakan sistem presensi sekolah.
        </p>

        <!-- PESAN ERROR -->

        <?php if ($error !== ''): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- PESAN BERHASIL -->

        <?php if ($success !== ''): ?>
            <div class="alert success">
                <?= e($success) ?>
                <br>
                <a href="login.php">Masuk sekarang</a>
            </div>
        <?php endif; ?>

        <!-- FORM REGISTER -->

        <form method="POST" action="register.php">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="field">
                <label for="name">Nama Lengkap</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Masukkan nama lengkap"
                    value="<?= e($_POST['name'] ?? '') ?>"
                    required
                >
            </div>

            <div class="field">
                <label for="student_no">NIS / NISN</label>

                <input
                    type="text"
                    id="student_no"
                    name="student_no"
                    placeholder="Masukkan nomor induk"
                    value="<?= e($_POST['student_no'] ?? '') ?>"
                    required
                >
            </div>

            <!-- PILIH KELAS -->

            <div class="field">
                <label for="class_id">Kelas</label>

                <select
                    id="class_id"
                    name="class_id"
                    required
                >
                    <option value="">-- Pilih Kelas --</option>

                    <?php foreach ($classes as $class): ?>

                        <option
                            value="<?= (int) $class['id'] ?>"
                            <?= (
                                (int) ($_POST['class_id'] ?? 0)
                                === (int) $class['id']
                            ) ? 'selected' : '' ?>
                        >
                            <?= e($class['class_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="field">
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Buat username"
                    value="<?= e($_POST['username'] ?? '') ?>"
                    required
                >
            </div>

            <div class="field">
                <label for="email">Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required
                >
            </div>

            <div class="field">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    required
                >
            </div>

            <div class="field">
                <label for="confirm_password">
                    Konfirmasi Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Ulangi password"
                    required
                >
            </div>

            <button type="submit">
                Daftar Sekarang
            </button>

        </form>

        <div class="footer">
            Sudah punya akun?
            <a href="login.php">Login di sini</a>
        </div>

    </main>

</body>
</html>