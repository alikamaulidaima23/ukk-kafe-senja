```php
<?php
session_start();

require_once __DIR__ . '/../app/config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT id, nama, username, password, role
         FROM users
         WHERE username = :username OR no_hp = :no_hp
         LIMIT 1"
    );

    $stmt->execute([
        'username' => $username,
        'no_hp' => $username
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $user['id'],
            'nama' => $user['nama'],
            'role' => $user['role']
        ];

        header('Location: dashboard.php');
exit;

    } else {
        $error = 'Username atau password salah!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kafe Senja</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <main>
        <h2>Login Kafe Senja</h2>
        <p>Silakan masuk ke akun Anda.</p>

        <?php if ($error): ?>
            <p style="color:red;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <p>
                <input
                    type="text"
                    name="username"
                    placeholder="Username atau Nomor HP"
                    required
                >
            </p>

            <p>
                <input
                    type="password"
                    name="password"
                    placeholder="Password"
                    required
                >
            </p>

            <button type="submit">Masuk</button>
        </form>

        <p>
            <a href="index.php">Kembali ke Beranda</a>
        </p>
    </main>

</body>
</html>
```