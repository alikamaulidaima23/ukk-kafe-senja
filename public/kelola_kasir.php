
<?php
session_start();

require_once __DIR__ . '/../app/config/database.php';

// Hanya manajer yang boleh mengakses halaman ini.
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'manajer'
) {
    header("Location: login.php");
    exit;
}

// TOKEN CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$pesan = '';
$error = '';
$kasirEdit = null;

// ESCAPE OUTPUT
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// TAMBAH KASIR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_kasir'])) {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $noHp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } elseif (
        $nama === '' ||
        $username === '' ||
        $password === '' ||
        strlen($nama) > 100 ||
        strlen($username) > 50 ||
        strlen($noHp) > 20 ||
        strlen($password) < 8
    ) {
        $error = 'Isi data dengan benar. Password minimal 8 karakter.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (nama, no_hp, username, password, role)
                VALUES (?, ?, ?, ?, 'kasir')
            ");

            $stmt->execute([
                $nama,
                $noHp === '' ? null : $noHp,
                $username,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            header("Location: kelola_kasir.php?pesan=tambah");
            exit;

        } catch (PDOException $e) {
            $error = 'Kasir gagal ditambahkan. Username atau nomor HP mungkin sudah digunakan.';
        }
    }
}

// EDIT KASIR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_kasir'])) {
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $noHp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } elseif (
        $id <= 0 ||
        $nama === '' ||
        $username === '' ||
        strlen($nama) > 100 ||
        strlen($username) > 50 ||
        strlen($noHp) > 20 ||
        ($password !== '' && strlen($password) < 8)
    ) {
        $error = 'Data tidak valid. Password baru minimal 8 karakter.';
    } else {
        try {
            // Pastikan akun yang diedit benar-benar kasir.
            $stmt = $pdo->prepare("
                SELECT id FROM users
                WHERE id = ? AND role = 'kasir'
            ");
            $stmt->execute([$id]);

            if (!$stmt->fetch()) {
                throw new Exception('Akun kasir tidak ditemukan.');
            }

            if ($password !== '') {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET nama = ?, no_hp = ?, username = ?, password = ?
                    WHERE id = ? AND role = 'kasir'
                ");

                $stmt->execute([
                    $nama,
                    $noHp === '' ? null : $noHp,
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET nama = ?, no_hp = ?, username = ?
                    WHERE id = ? AND role = 'kasir'
                ");

                $stmt->execute([
                    $nama,
                    $noHp === '' ? null : $noHp,
                    $username,
                    $id
                ]);
            }

            header("Location: kelola_kasir.php?pesan=edit");
            exit;

        } catch (PDOException $e) {
            $error = 'Data kasir gagal diperbarui. Username atau nomor HP mungkin sudah digunakan.';
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// PESAN BERHASIL
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'tambah') {
        $pesan = 'Akun kasir berhasil ditambahkan!';
    } elseif ($_GET['pesan'] === 'edit') {
        $pesan = 'Data kasir berhasil diperbarui!';
    }
}

// AMBIL DATA KASIR
$stmt = $pdo->query("
    SELECT id, nama, no_hp, username, created_at
    FROM users
    WHERE role = 'kasir'
    ORDER BY id DESC
");

$daftarKasir = $stmt->fetchAll();

// AMBIL DATA KASIR UNTUK DIEDIT
if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT id, nama, no_hp, username
        FROM users
        WHERE id = ? AND role = 'kasir'
    ");

    $stmt->execute([$idEdit]);
    $kasirEdit = $stmt->fetch();

    if (!$kasirEdit) {
        $error = 'Akun kasir tidak ditemukan.';
    }
}

$namaPengguna = e($_SESSION['user']['nama']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kasir - Kopi Senja</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="dashboard-page">

<aside class="sidebar">
    <div class="sidebar-brand">
        <h2>Kopi Senja</h2>
        <p>Tempat Cerita, Rasa, dan Senja Bertemu.</p>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar">
            <?= strtoupper(substr($namaPengguna, 0, 1)); ?>
        </div>
        <div>
            <strong><?= $namaPengguna; ?></strong>
            <small>Manajer</small>
        </div>
    </div>

    <nav class="sidebar-menu">
        <p class="menu-label">MENU UTAMA</p>
        <a href="dashboard.php">Dashboard</a>
        <a href="menu.php">Kelola Menu</a>
        <a href="bahan.php">Bahan Baku</a>
        <a href="resep.php">Resep Menu</a>
        <a href="pembelian_stok.php">Stok Bahan</a>
        <a href="hpp.php">HPP dan Margin</a>
        <a href="kelola_kasir.php" class="active">Kelola Kasir</a>
        <a href="laporan.php">Laporan Penjualan</a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php" class="logout-link">Keluar</a>
    </div>
</aside>

<main class="dashboard-content">

    <div class="topbar">
        <div>
            <h1>Kelola Kasir</h1>
            <p>Atur akun pengguna kasir Kopi Senja.</p>
        </div>
        <span class="role-label">Manajer</span>
    </div>

    <?php if ($pesan): ?>
        <p class="message-success"><?= e($pesan); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="message-error"><?= e($error); ?></p>
    <?php endif; ?>

    <section class="menu-form-card">
        <h2><?= $kasirEdit ? 'Edit Akun Kasir' : 'Tambah Kasir Baru'; ?></h2>

        <p>
            <?= $kasirEdit
                ? 'Ubah informasi akun kasir yang dipilih.'
                : 'Masukkan informasi untuk membuat akun kasir baru.'; ?>
        </p>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                value="<?= e($csrfToken); ?>">

            <?php if ($kasirEdit): ?>
                <input type="hidden" name="id"
                    value="<?= (int)$kasirEdit['id']; ?>">
            <?php endif; ?>

            <label>Nama Kasir</label>
            <input type="text" name="nama"
                maxlength="100"
                value="<?= e($kasirEdit['nama'] ?? ''); ?>"
                placeholder="Masukkan nama kasir"
                required>

            <label>Username</label>
            <input type="text" name="username"
                maxlength="50"
                value="<?= e($kasirEdit['username'] ?? ''); ?>"
                placeholder="Masukkan username"
                required>

            <label>Nomor HP</label>
            <input type="text" name="no_hp"
                maxlength="20"
                value="<?= e($kasirEdit['no_hp'] ?? ''); ?>"
                placeholder="Masukkan nomor HP (opsional)">

            <label>
                Password
                <?= $kasirEdit ? '(Kosongkan jika tidak ingin mengganti)' : ''; ?>
            </label>

            <input type="password" name="password"
                minlength="8"
                autocomplete="new-password"
                placeholder="<?= $kasirEdit ? 'Password baru (opsional)' : 'Minimal 8 karakter'; ?>"
                <?= $kasirEdit ? '' : 'required'; ?>>

            <?php if ($kasirEdit): ?>
                <button type="submit" name="edit_kasir">
                    Simpan Perubahan
                </button>
                <a href="kelola_kasir.php" class="cancel-edit-link">
                    Batal
                </a>
            <?php else: ?>
                <button type="submit" name="tambah_kasir">
                    Simpan Kasir
                </button>
            <?php endif; ?>
        </form>
    </section>

    <section class="menu-list-section">
        <h2>Daftar Akun Kasir</h2>

        <div class="table-wrapper">
            <table class="menu-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Nomor HP</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($daftarKasir) > 0): ?>
                        <?php foreach ($daftarKasir as $index => $kasir): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= e($kasir['nama']); ?></td>
                                <td><?= e($kasir['username'] ?? '-'); ?></td>
                                <td><?= e($kasir['no_hp'] ?? '-'); ?></td>
                                <td><?= e($kasir['created_at']); ?></td>
                                <td>
                                    <a class="edit-menu-link"
                                       href="kelola_kasir.php?edit=<?= (int)$kasir['id']; ?>">
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada akun kasir.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>
