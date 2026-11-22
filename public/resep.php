
<?php
session_start();
require_once __DIR__ . '/../app/config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manajer') {
    header("Location: login.php");
    exit;
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);
$pesan = '';
$error = '';
$resepEdit = null;

// TAMBAH RESEP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_resep'])) {
    $menu_id = (int) ($_POST['menu_id'] ?? 0);
    $bahan_id = (int) ($_POST['bahan_id'] ?? 0);
    $jumlah = (float) ($_POST['jumlah'] ?? 0);

    if ($menu_id <= 0 || $bahan_id <= 0 || $jumlah <= 0) {
        $error = 'Semua data resep harus diisi dengan benar.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO resep (menu_id, bahan_id, jumlah)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$menu_id, $bahan_id, $jumlah]);

            header("Location: resep.php?pesan=tambah");
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Bahan tersebut sudah terdaftar pada resep menu ini.';
            } else {
                $error = 'Resep gagal disimpan. Periksa kembali data.';
            }
        }
    }
}

// EDIT RESEP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_resep'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $jumlah = (float) ($_POST['jumlah'] ?? 0);

    if ($id <= 0 || $jumlah <= 0) {
        $error = 'Jumlah resep tidak valid.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE resep SET jumlah = ? WHERE id = ?
        ");
        $stmt->execute([$jumlah, $id]);

        header("Location: resep.php?pesan=edit");
        exit;
    }
}

// HAPUS RESEP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_resep'])) {
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM resep WHERE id = ?");
        $stmt->execute([$id]);

        header("Location: resep.php?pesan=hapus");
        exit;
    }
}

// PESAN
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'tambah') {
        $pesan = 'Resep berhasil ditambahkan!';
    } elseif ($_GET['pesan'] === 'edit') {
        $pesan = 'Resep berhasil diperbarui!';
    } elseif ($_GET['pesan'] === 'hapus') {
        $pesan = 'Resep berhasil dihapus!';
    }
}

// AMBIL MENU
$stmt = $pdo->query("SELECT id, nama_menu FROM menu ORDER BY nama_menu ASC");
$daftarMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AMBIL BAHAN
$stmt = $pdo->query("
    SELECT id, nama_bahan, satuan
    FROM bahan
    ORDER BY nama_bahan ASC
");
$daftarBahan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AMBIL RESEP UNTUK DIEDIT
if (isset($_GET['edit'])) {
    $idEdit = (int) $_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT resep.*, menu.nama_menu, bahan.nama_bahan, bahan.satuan
        FROM resep
        JOIN menu ON resep.menu_id = menu.id
        JOIN bahan ON resep.bahan_id = bahan.id
        WHERE resep.id = ?
    ");
    $stmt->execute([$idEdit]);
    $resepEdit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$resepEdit) {
        $error = 'Data resep tidak ditemukan.';
    }
}

// DAFTAR SELURUH RESEP
$stmt = $pdo->query("
    SELECT resep.*, menu.nama_menu, bahan.nama_bahan, bahan.satuan
    FROM resep
    JOIN menu ON resep.menu_id = menu.id
    JOIN bahan ON resep.bahan_id = bahan.id
    ORDER BY menu.nama_menu ASC, bahan.nama_bahan ASC
");
$daftarResep = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resep Menu - Kedai Kopi Senja</title>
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
            <strong><?= $namaPengguna; ?></strong>
            <small>Manajer</small>
        </div>
    </div>

    <nav class="sidebar-menu">
        <p class="menu-label">MENU UTAMA</p>
        <a href="dashboard.php">Dashboard</a>
        <a href="menu.php">Kelola Menu</a>
        <a href="bahan.php">Bahan Baku</a>
        <a href="resep.php" class="active">Resep Menu</a>
        <a href="pembelian_stok.php">Pembelian Stok</a>
        <a href="#">Laporan Penjualan</a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php" class="logout-link">Keluar</a>
    </div>

</aside>

<main class="dashboard-content">

    <div class="topbar">
        <div>
            <h1>Resep Menu</h1>
            <p>Atur bahan baku yang digunakan untuk setiap menu.</p>
        </div>
        <span class="role-label">Manajer</span>
    </div>

    <?php if ($pesan): ?>
        <p class="message-success">
            <?= htmlspecialchars($pesan); ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="message-error">
            <?= htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <section class="menu-form-card">

        <h2><?= $resepEdit ? 'Edit Resep' : 'Tambah Resep Menu'; ?></h2>
        <p>
            <?= $resepEdit
                ? 'Ubah jumlah bahan yang digunakan.'
                : 'Pilih menu dan bahan baku yang digunakan.'; ?>
        </p>

        <form method="POST">

            <?php if ($resepEdit): ?>

                <input type="hidden" name="id"
                    value="<?= (int) $resepEdit['id']; ?>">

                <label>Menu</label>
                <input type="text"
                    value="<?= htmlspecialchars($resepEdit['nama_menu']); ?>"
                    disabled>

                <label>Bahan Baku</label>
                <input type="text"
                    value="<?= htmlspecialchars($resepEdit['nama_bahan']); ?>"
                    disabled>

                <label>Jumlah Bahan (<?= htmlspecialchars($resepEdit['satuan']); ?>)</label>
                <input type="number" name="jumlah"
                    min="0.01" step="0.01"
                    value="<?= htmlspecialchars($resepEdit['jumlah']); ?>"
                    required>

                <button type="submit" name="edit_resep">
                    Simpan Perubahan
                </button>

                <a href="resep.php" class="cancel-edit-link">Batal</a>

            <?php else: ?>

                <label>Nama Menu</label>
                <select name="menu_id" required>
                    <option value="">Pilih Menu</option>
                    <?php foreach ($daftarMenu as $menu): ?>
                        <option value="<?= (int) $menu['id']; ?>">
                            <?= htmlspecialchars($menu['nama_menu']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Bahan Baku</label>
                <select name="bahan_id" required>
                    <option value="">Pilih Bahan Baku</option>
                    <?php foreach ($daftarBahan as $bahan): ?>
                        <option value="<?= (int) $bahan['id']; ?>">
                            <?= htmlspecialchars($bahan['nama_bahan']); ?>
                            (<?= htmlspecialchars($bahan['satuan']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Jumlah Bahan</label>
                <input type="number" name="jumlah"
                    min="0.01" step="0.01"
                    placeholder="Masukkan jumlah bahan"
                    required>

                <button type="submit" name="tambah_resep">
                    Simpan Resep
                </button>

            <?php endif; ?>

        </form>

    </section>

    <section class="menu-list-section">

        <h2>Daftar Resep Menu</h2>

        <div class="table-wrapper">

            <table class="menu-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Menu</th>
                        <th>Bahan Baku</th>
                        <th>Jumlah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($daftarResep) > 0): ?>

                        <?php foreach ($daftarResep as $index => $resep): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= htmlspecialchars($resep['nama_menu']); ?></td>
                                <td><?= htmlspecialchars($resep['nama_bahan']); ?></td>
                                <td>
                                    <?= number_format((float) $resep['jumlah'], 2, ',', '.'); ?>
                                    <?= htmlspecialchars($resep['satuan']); ?>
                                </td>
                                <td>
                                    <a class="edit-menu-link"
                                       href="resep.php?edit=<?= (int) $resep['id']; ?>">
                                        Edit
                                    </a>

                                    <form method="POST" style="display:inline;"
                                        onsubmit="return confirm('Yakin ingin menghapus resep ini?');">
                                        <input type="hidden" name="id"
                                            value="<?= (int) $resep['id']; ?>">

                                        <button type="submit" name="hapus_resep"
                                            class="status-menu-button">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-data">
                                Belum ada resep yang ditambahkan.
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
