
<?php

require_once __DIR__ . '/../../app/config/database.php';

$akun = [
    [
        'nama' => 'Administrator',
        'username' => 'manajer',
        'password' => getenv('KAFE_MANAGER_PASSWORD') ?: '',
        'role' => 'manajer'
    ],
    [
        'nama' => 'Kasir Utama',
        'username' => 'kasir',
        'password' => getenv('KAFE_CASHIER_PASSWORD') ?: '',
        'role' => 'kasir'
    ]
];

foreach ($akun as $data) {
    if (strlen($data['password']) < 8) {
        die(
            "Seeder dihentikan: atur environment variable password "
            . "dengan minimal 8 karakter."
        );
    }

    $cek = $pdo->prepare(
        "SELECT id FROM users WHERE username = ?"
    );
    $cek->execute([$data['username']]);

    if (!$cek->fetch()) {
        $stmt = $pdo->prepare(
            "INSERT INTO users (nama, username, password, role)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $data['nama'],
            $data['username'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['role']
        ]);
    }
}

echo "Pemeriksaan akun selesai.";
