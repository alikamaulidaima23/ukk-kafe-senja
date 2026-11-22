
<?php
session_start();
require_once __DIR__ . '/../app/config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manajer') {
    header("Location: login.php");
    exit;
}

$pesan = '';
$error = '';

// TAMBAH MENU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_menu'])) {
    $nama = trim($_POST['nama_menu'] ?? '');
    $harga = $_POST['harga'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '' || !is_numeric($harga) || $harga <= 0) {
        $error = 'Nama dan harga menu harus diisi dengan benar.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO menu (nama_menu, harga, deskripsi) VALUES (?, ?, ?)"
        );
        $stmt->execute([$nama, $harga, $deskripsi]);

        header("Location: menu.php?pesan=tambah");
        exit;
    }
}

// EDIT MENU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_menu'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama_menu'] ?? '');
    $harga = $_POST['harga'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($id <= 0 || $nama === '' || !is_numeric($harga) || $harga <= 0) {
        $error = 'Data menu tidak valid.';
    } else {
        $stmt = $pdo->prepare(
            "UPDATE menu SET nama_menu = ?, harga = ?, deskripsi = ? WHERE id = ?"
        );
        $stmt->execute([$nama, $harga, $deskripsi, $id]);

        header("Location: menu.php?pesan=edit");
        exit;
    }
}

// AKTIFKAN / NONAKTIFKAN MENU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT status FROM menu WHERE id = ?");
    $stmt->execute([$id]);
    $menuStatus = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($menuStatus) {
        if ($menuStatus['status'] === 'aktif') {
            $statusBaru = 'nonaktif';
        } else {
            $statusBaru = 'aktif';
        }

        $stmt = $pdo->prepare("UPDATE menu SET status = ? WHERE id = ?");
        $stmt->execute([$statusBaru, $id]);

        header("Location: menu.php?pesan=status");
        exit;
    }
}

// PESAN BERHASIL
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'tambah') {
        $pesan = 'Menu berhasil ditambahkan!';
    } elseif ($_GET['pesan'] === 'edit') {
        $pesan = 'Menu berhasil diperbarui!';
    } elseif ($_GET['pesan'] === 'status') {
        $pesan = 'Status menu berhasil diperbarui!';
    }
}

// AMBIL DAFTAR MENU
$stmt = $pdo->query("SELECT * FROM menu ORDER BY id DESC");
$daftarMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AMBIL MENU UNTUK DIEDIT
$menuEdit = null;

if (isset($_GET['edit'])) {
    $idEdit = (int) $_GET['edit'];

    $stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ?");
    $stmt->execute([$idEdit]);
    $menuEdit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$menuEdit) {
        $error = 'Menu yang ingin diedit tidak ditemukan.';
    }
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - Kedai Kopi Senja</title>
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
            <?= strtoupper(substr($_SESSION['user']['nama'], 0, 1)); ?>
        </div>
        <div>
            <strong><?= htmlspecialchars($_SESSION['user']['nama']); ?></strong>
            <small>Manajer</small>
        </div>
    </div>

    <nav class="sidebar-menu">
        <p class="menu-label">MENU UTAMA</p>
        <a href="dashboard.php">Dashboard</a>
        <a href="menu.php">Kelola Menu</a>
        <a href="bahan.php">Bahan Baku</a>
        <a href="pembelian_stok.php" class="active">Pembelian Stok</a>
        <a href="#">Resep Menu</a>
        <a href="#">Laporan Penjualan</a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php" class="logout-link">Keluar</a>
    </div>
</aside>


<main class="dashboard-content">

    <div class="topbar">
        <div>
            <h1>Kelola Menu</h1>
            <p>Atur daftar makanan dan minuman Kedai Kopi Senja.</p>
        </div>
        <span class="role-label">Manajer</span>
    </div>

    <?php if ($pesan): ?>
        <p class="message-success"><?= htmlspecialchars($pesan); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="message-error"><?= htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <section class="menu-form-card">
        <h2><?= $menuEdit ? 'Edit Menu' : 'Tambah Menu Baru'; ?></h2>
        <p>
            <?= $menuEdit
                ? 'Ubah informasi menu yang dipilih.'
                : 'Masukkan informasi makanan atau minuman.'; ?>
        </p>

        <form method="POST">
            <?php if ($menuEdit): ?>
                <input type="hidden" name="id" value="<?= (int) $menuEdit['id']; ?>">
            <?php endif; ?>

            <label>Nama Menu</label>
            <input type="text" name="nama_menu"
                placeholder="Contoh: Es Kopi Susu"
                value="<?= htmlspecialchars($menuEdit['nama_menu'] ?? ''); ?>"
                required>

            <label>Harga Menu (Rp)</label>
            <input type="number" name="harga"
                placeholder="Contoh: 18000"
                min="1"
                value="<?= htmlspecialchars($menuEdit['harga'] ?? ''); ?>"
                required>

            <label>Deskripsi Menu</label>
            <textarea name="deskripsi"
                placeholder="Deskripsi singkat menu..."><?= htmlspecialchars($menuEdit['deskripsi'] ?? ''); ?></textarea>

            <?php if ($menuEdit): ?>
                <button type="submit" name="edit_menu">Simpan Perubahan</button>
                <a href="menu.php" class="cancel-edit-link">Batal</a>
            <?php else: ?>
                <button type="submit" name="tambah_menu">Simpan Menu</button>
            <?php endif; ?>
        </form>
    </section>

    <section class="menu-list-section">
        <h2>Daftar Menu</h2>

        <div class="table-wrapper">
            <table class="menu-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Menu</th>
                        <th>Harga</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($daftarMenu) > 0): ?>
                        <?php foreach ($daftarMenu as $index => $menu): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= htmlspecialchars($menu['nama_menu']); ?></td>
                                <td>Rp <?= number_format($menu['harga'], 0, ',', '.'); ?></td>
                                <td><?= htmlspecialchars($menu['deskripsi'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($menu['status']); ?></td>
                                <td>
                                    <a class="edit-menu-link"
                                       href="menu.php?edit=<?= (int) $menu['id']; ?>">
                                        Edit
                                    </a>

                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="id"
                                            value="<?= (int) $menu['id']; ?>">

                                        <button type="submit" name="ubah_status"
                                            class="status-menu-button">
                                            <?= $menu['status'] === 'aktif'
                                                ? 'Nonaktifkan'
                                                : 'Aktifkan'; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada menu yang ditambahkan.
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
