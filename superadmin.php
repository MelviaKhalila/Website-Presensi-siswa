<?php
require_once __DIR__ . '/config/database.php';

// Batasi penggunaan hanya dari komputer lokal.
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// Periksa apakah superadmin sudah tersedia.
$stmt = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'superadmin'"
);

if ((int) $stmt->fetchColumn() > 0) {
    exit('Akun superadmin sudah tersedia. Hapus file ini.');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $name === '' ||
        $username === '' ||
        $email === '' ||
        strlen($password) < 8
    ) {
        $message = 'Lengkapi semua data. Password minimal 8 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Format email tidak valid.';
    } else {
        try {
            $check = $pdo->prepare(
                'SELECT id FROM users
                 WHERE username = :username OR email = :email
                 LIMIT 1'
            );

            $check->execute([
                'username' => $username,
                'email' => $email
            ]);

            if ($check->fetch()) {
                $message = 'Username atau email sudah digunakan.';
            } else {
                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insert = $pdo->prepare(
                    "INSERT INTO users
                    (name, username, email, student_no,
                     password_hash, role, is_active)
                    VALUES
                    (:name, :username, :email, NULL,
                     :password_hash, 'superadmin', 1)"
                );

                $insert->execute([
                    'name' => $name,
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => $hash
                ]);

                $message = 'Superadmin berhasil dibuat. Hapus file buat_superadmin.php sekarang.';
            }

        } catch (PDOException $e) {
            $message = 'Gagal membuat akun. Periksa struktur tabel users.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Superadmin | PresensiKu</title>
</head>

<body>

    <h2>Buat Akun Superadmin PresensiKu</h2>

    <?php if ($message !== ''): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">

        <p>
            <label>Nama Lengkap</label><br>
            <input type="text" name="name" required>
        </p>

        <p>
            <label>Username</label><br>
            <input type="text" name="username" required>
        </p>

        <p>
            <label>Email</label><br>
            <input type="email" name="email" required>
        </p>

        <p>
            <label>Password</label><br>
            <input type="password" name="password" minlength="8" required>
        </p>

        <button type="submit">Buat Superadmin</button>

    </form>

</body>
</html>