
<?php
session_start();
require_once __DIR__ . '/../app/config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manajer') {
    header("Location: login.php");
    exit;
}

$pesan = '';
$error = '';

// TAMBAH BAHAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_bahan'])) {
    $nama = trim($_POST['nama_bahan'] ?? '');
    $satuan = $_POST['satuan'] ?? '';
    $stok = $_POST['stok'] ?? '';
    $minimum = $_POST['stok_minimum'] ?? '';
    $harga = $_POST['harga_per_satuan'] ?? '';

    if (
        $nama === '' ||
        !in_array($satuan, ['g', 'ml', 'pcs'], true) ||
        !is_numeric($stok) || $stok < 0 ||
        !is_numeric($minimum) || $minimum < 0 ||
        !is_numeric($harga) || $harga < 0
    ) {
        $error = 'Mohon isi semua data bahan dengan benar.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO bahan
                (nama_bahan, satuan, stok, stok_minimum, harga_per_satuan)
                VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$nama, $satuan, $stok, $minimum, $harga]);

            header("Location: bahan.php?pesan=tambah");
            exit;
        } catch (PDOException $e) {
            $error = 'Bahan gagal ditambahkan. Pastikan nama bahan belum terdaftar.';
        }
    }
}

// EDIT BAHAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_bahan'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama_bahan'] ?? '');
    $satuan = $_POST['satuan'] ?? '';
    $stok = $_POST['stok'] ?? '';
    $minimum = $_POST['stok_minimum'] ?? '';
    $harga = $_POST['harga_per_satuan'] ?? '';

    if (
        $id <= 0 ||
        $nama === '' ||
        !in_array($satuan, ['g', 'ml', 'pcs'], true) ||
        !is_numeric($stok) || $stok < 0 ||
        !is_numeric($minimum) || $minimum < 0 ||
        !is_numeric($harga) || $harga < 0
    ) {
        $error = 'Data bahan tidak valid.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "UPDATE bahan
                 SET nama_bahan = ?, satuan = ?, stok = ?,
                     stok_minimum = ?, harga_per_satuan = ?
                 WHERE id = ?"
            );
            $stmt->execute([$nama, $satuan, $stok, $minimum, $harga, $id]);

            header("Location: bahan.php?pesan=edit");
            exit;
        } catch (PDOException $e) {
            $error = 'Bahan gagal diperbarui. Periksa nama bahan.';
        }
    }
}

// PESAN BERHASIL
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'tambah') {
        $pesan = 'Bahan baku berhasil ditambahkan!';
    } elseif ($_GET['pesan'] === 'edit') {
        $pesan = 'Bahan baku berhasil diperbarui!';
    }
}

// AMBIL DATA BAHAN
$stmt = $pdo->query("SELECT * FROM bahan ORDER BY id DESC");
$daftarBahan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AMBIL BAHAN UNTUK DIEDIT
$bahanEdit = null;

if (isset($_GET['edit'])) {
    $idEdit = (int) $_GET['edit'];

    $stmt = $pdo->prepare("SELECT * FROM bahan WHERE id = ?");
    $stmt->execute([$idEdit]);
    $bahanEdit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bahanEdit) {
        $error = 'Bahan yang ingin diedit tidak ditemukan.';
    }
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Bahan Baku - Kedai Kopi Senja</title>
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
        <a href="bahan.php" class="active">Bahan Baku</a>
        <a href="resep.php">Resep Menu</a>
        <a href="pembelian_stok.php">Stok Bahan</a>
        <a href="hpp.php">HPP dan Margin</a>
        <a href="#">Laporan Penjualan</a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php" class="logout-link">Keluar</a>
    </div>
</aside>

<main class="dashboard-content">

    <div class="topbar">
        <div>
            <h1>Kelola Bahan Baku</h1>
            <p>Atur daftar bahan yang digunakan Kedai Kopi Senja.</p>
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
        <h2><?= $bahanEdit ? 'Edit Bahan Baku' : 'Tambah Bahan Baru'; ?></h2>

        <p>
            <?= $bahanEdit
                ? 'Ubah informasi bahan baku yang dipilih.'
                : 'Masukkan informasi bahan baku.'; ?>
        </p>

        <form method="POST">

            <?php if ($bahanEdit): ?>
                <input type="hidden" name="id"
                    value="<?= (int) $bahanEdit['id']; ?>">
            <?php endif; ?>

            <label>Nama Bahan</label>
            <input type="text" name="nama_bahan"
                placeholder="Contoh: Susu UHT"
                value="<?= htmlspecialchars($bahanEdit['nama_bahan'] ?? ''); ?>"
                required>

            <label>Satuan</label>
            <select name="satuan" required>
                <option value="">Pilih Satuan</option>
                <option value="g" <?= ($bahanEdit['satuan'] ?? '') === 'g' ? 'selected' : ''; ?>>Gram (g)</option>
                <option value="ml" <?= ($bahanEdit['satuan'] ?? '') === 'ml' ? 'selected' : ''; ?>>Mililiter (ml)</option>
                <option value="pcs" <?= ($bahanEdit['satuan'] ?? '') === 'pcs' ? 'selected' : ''; ?>>Pieces (pcs)</option>
            </select>

            <label>Stok</label>
            <input type="number" name="stok"
                placeholder="Contoh: 1000"
                min="0" step="0.01"
                value="<?= htmlspecialchars($bahanEdit['stok'] ?? ''); ?>"
                required>

            <label>Stok Minimum</label>
            <input type="number" name="stok_minimum"
                placeholder="Contoh: 300"
                min="0" step="0.01"
                value="<?= htmlspecialchars($bahanEdit['stok_minimum'] ?? ''); ?>"
                required>

            <label>Harga per Satuan (Rp)</label>
            <input type="number" name="harga_per_satuan"
                placeholder="Contoh: 15"
                min="0" step="0.01"
                value="<?= htmlspecialchars($bahanEdit['harga_per_satuan'] ?? ''); ?>"
                required>

            <?php if ($bahanEdit): ?>
                <button type="submit" name="edit_bahan">
                    Simpan Perubahan
                </button>
                <a href="bahan.php" class="cancel-edit-link">Batal</a>
            <?php else: ?>
                <button type="submit" name="tambah_bahan">
                    Simpan Bahan
                </button>
            <?php endif; ?>

        </form>
    </section>

    <section class="menu-list-section">
        <h2>Daftar Bahan Baku</h2>

        <div class="table-wrapper">
            <table class="menu-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Bahan</th>
                        <th>Satuan</th>
                        <th>Stok</th>
                        <th>Stok Minimum</th>
                        <th>Status Stok</th>
                        <th>Harga/Satuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($daftarBahan) > 0): ?>
                        <?php foreach ($daftarBahan as $index => $bahan): ?>
                            <?php
                                $stokMenipis = (float) $bahan['stok']
                                    <= (float) $bahan['stok_minimum'];
                            ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= htmlspecialchars($bahan['nama_bahan']); ?></td>
                                <td><?= htmlspecialchars($bahan['satuan']); ?></td>
                                <td><?= number_format($bahan['stok'], 2, ',', '.'); ?></td>
                                <td><?= number_format($bahan['stok_minimum'], 2, ',', '.'); ?></td>
                                <td>
                                    <?php if ($stokMenipis): ?>
                                        <span class="stock-status low">Stok Menipis</span>
                                    <?php else: ?>
                                        <span class="stock-status safe">Stok Aman</span>
                                    <?php endif; ?>
                                </td>
                                <td>Rp <?= number_format($bahan['harga_per_satuan'], 2, ',', '.'); ?></td>
                                <td>
                                    <a class="edit-menu-link"
                                       href="bahan.php?edit=<?= (int) $bahan['id']; ?>">
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty-data">
                                Belum ada bahan baku yang ditambahkan.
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
