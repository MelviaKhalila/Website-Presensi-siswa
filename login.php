<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT * FROM users WHERE username = :username LIMIT 1'
            );

            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Username atau password tidak sesuai.';
            } elseif ((int) $user['is_active'] !== 1) {
                $error = 'Akun tidak aktif. Hubungi administrator.';
            } else {
                session_regenerate_id(true);
                unset($user['password_hash']);
                $_SESSION['user'] = $user;
                redirect('index.php');
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan database. Periksa konfigurasi database.';
        }
    }
}

$flash = take_flash();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | PresensiKu</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body.auth-body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            background: #edf2fa;
            font-family: Arial, sans-serif;
        }

        /* CONTAINER LOGIN */

        .login-container {
            width: 100%;
            max-width: 1000px;
            min-height: 550px;
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(20, 50, 100, .12);
        }

        /* BAGIAN IDENTITAS SEKOLAH */

        .school-section {
            min-height: 550px;
            background: linear-gradient(145deg, #2864c5, #123b83);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 35px;
        }

        .school-info {
            width: 100%;
            color: #fff;
        }

        .school-label {
            display: inline-block;
            background: rgba(255, 255, 255, .18);
            padding: 9px 16px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        .school-info h1 {
            font-size: 34px;
            margin: 0 0 13px;
            line-height: 1.3;
        }

        .school-info p {
            font-size: 13px;
            line-height: 1.7;
            margin: 0;
            color: #e2ebff;
        }

        /* FORM LOGIN */

        .login-section {
            padding: 50px 42px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-brand {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 23px;
            font-weight: 800;
            color: #272f46;
            margin-bottom: 38px;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #2864c5;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .login-section h2 {
            font-size: 27px;
            color: #26344d;
            margin: 0 0 10px;
        }

        .login-description {
            font-size: 13px;
            color: #7b8493;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        /* INPUT */

        .field {
            margin-bottom: 19px;
        }

        .field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #34425a;
            margin-bottom: 9px;
        }

        .field input {
            width: 100%;
            height: 47px;
            padding: 0 14px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
            background: #f8faff;
        }

        .field input:focus {
            border-color: #2864c5;
            box-shadow: 0 0 0 3px rgba(40, 100, 197, .10);
            background: #fff;
        }

        /* TOMBOL LOGIN */

        .login-button {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 8px;
            background: #2864c5;
            color: #fff;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 5px;
            transition: .2s;
        }

        .login-button:hover {
            background: #194b9e;
        }

        /* PESAN */

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 12px;
        }

        .alert.error {
            background: #fff0f0;
            color: #bd3030;
            border: 1px solid #ffd5d5;
        }

        /* REGISTER */

        .auth-foot {
            margin-top: 25px;
            text-align: center;
            font-size: 12px;
            color: #777;
        }

        .auth-foot a {
            color: #2864c5;
            text-decoration: none;
            font-weight: bold;
        }

        .auth-foot a:hover {
            text-decoration: underline;
        }

        /* FOOTER */

        .login-footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            line-height: 1.6;
            color: #a0a7b2;
        }

        /* TAMPILAN HP */

        @media (max-width: 750px) {

            body.auth-body {
                padding: 15px;
            }

            .login-container {
                max-width: 430px;
                grid-template-columns: 1fr;
            }

            .school-section {
                min-height: 190px;
                padding: 25px 20px;
            }

            .school-info h1 {
                font-size: 25px;
            }

            .school-info p {
                font-size: 11px;
            }

            .school-label {
                margin-bottom: 12px;
            }

            .login-section {
                padding: 30px 25px;
            }

            .auth-brand {
                margin-bottom: 28px;
            }

            .login-section h2 {
                font-size: 23px;
            }

            .login-footer {
                margin-top: 25px;
            }
        }
    </style>
</head>

<body class="auth-body">

    <main class="login-container">

        <!-- IDENTITAS SEKOLAH -->

        <section class="school-section">

            <div class="school-info">

                <span class="school-label">
                    SMK PUSAT KEUNGGULAN
                </span>

                <h1>SMK NEGERI 1 DEPOK</h1>

                <p>
                    Sistem Informasi Presensi Sekolah.
                    Mewujudkan pengelolaan kehadiran siswa
                    yang lebih tertib, mudah, dan efisien.
                </p>

            </div>

        </section>

        <!-- FORM LOGIN -->

        <section class="login-section">

            <div class="auth-brand">

                <span class="brand-mark">P</span>

                <span>
                    Presensi<span style="color:#2864c5;">Ku</span>
                </span>

            </div>

            <h2>Selamat Datang!</h2>

            <p class="login-description">
                Silakan masuk menggunakan akunmu
                untuk melanjutkan aktivitas presensi sekolah.
            </p>

            <?php if ($error !== ''): ?>

                <div class="alert error">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <?php if ($flash): ?>

                <div class="alert <?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="login.php" data-validate>

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >

                <div class="field">

                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        autocomplete="username"
                        placeholder="Masukkan username"
                        value="<?= e($_POST['username'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="field">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        required
                    >

                </div>

                <button type="submit" class="login-button">
                    Masuk ke Dashboard →
                </button>

            </form>

            <div class="auth-foot">
                Belum punya akun?
                <a href="register.php">Daftar sebagai siswa</a>
            </div>

            <div class="login-footer">
                © <?= date('Y') ?> PresensiKu
                <br>
                SMK Negeri 1 Depok
            </div>

        </section>

    </main>

</body>
</html>