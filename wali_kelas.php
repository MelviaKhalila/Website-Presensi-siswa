<?php

require_once __DIR__ . '/config/database.php';

try {

    $pdo->beginTransaction();

    // PASSWORD SEMENTARA
    $waliAccounts = [
        [
            'id' => 3,
            'name' => 'Siti Sundari',
            'username' => 'sitisundari',
            'password' => 'SitiPPLG1#2026'
        ],
        [
            'id' => null,
            'name' => 'Siska Rahmadani',
            'username' => 'siskarahmadani',
            'password' => 'SiskaPPLG2#2026'
        ],
        [
            'id' => null,
            'name' => 'Harneni',
            'username' => 'harneni',
            'password' => 'HarneniPPLG#2026'
        ]
    ];

    foreach ($waliAccounts as $wali) {

        $passwordHash = password_hash(
            $wali['password'],
            PASSWORD_DEFAULT
        );

        if ($wali['id'] !== null) {

            // PERBARUI AKUN WALI YANG SUDAH ADA
            $stmt = $pdo->prepare("
                UPDATE users
                SET name = ?,
                    username = ?,
                    role = 'wali',
                    password_hash = ?,
                    class_id = NULL,
                    is_active = 1
                WHERE id = ?
            ");

            $stmt->execute([
                $wali['name'],
                $wali['username'],
                $passwordHash,
                $wali['id']
            ]);

            if ($stmt->rowCount() === 0) {
                $check = $pdo->prepare(
                    "SELECT id FROM users WHERE id = ?"
                );
                $check->execute([$wali['id']]);

                if (!$check->fetch()) {
                    throw new Exception(
                        'Akun wali dengan ID 3 tidak ditemukan.'
                    );
                }
            }

        } else {

            // CEK APAKAH USERNAME SUDAH ADA
            $check = $pdo->prepare("
                SELECT id
                FROM users
                WHERE username = ?
            ");

            $check->execute([$wali['username']]);

            if ($check->fetch()) {
                throw new Exception(
                    'Username ' . $wali['username'] .
                    ' sudah digunakan. Periksa akun tersebut.'
                );
            }

            // BUAT AKUN BARU
            $stmt = $pdo->prepare("
                INSERT INTO users (
                    name,
                    username,
                    email,
                    role,
                    password_hash,
                    class_id,
                    is_active
                )
                VALUES (?, ?, NULL, 'wali', ?, NULL, 1)
            ");

            $stmt->execute([
                $wali['name'],
                $wali['username'],
                $passwordHash
            ]);
        }
    }

    $pdo->commit();

    echo "<h2>Berhasil!</h2>";
    echo "<p>Ketiga akun Wali Kelas berhasil dibuat.</p>";

    echo "<p>Silakan atur kelas melalui menu Data Kelas.</p>";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Terjadi kesalahan: " .
        htmlspecialchars($e->getMessage());

}