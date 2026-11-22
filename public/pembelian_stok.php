
<?php
session_start();
require_once __DIR__ . '/../app/config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manajer') {
    header("Location: login.php");
    exit;
}

$pesan = '';
$error = '';

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);

// SIMPAN PEMBELIAN STOK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pembelian'])) {
    $bahan_id = (int) ($_POST['bahan_id'] ?? 0);
    $jumlah = (float) ($_POST['jumlah'] ?? 0);

    if ($bahan_id <= 0 || $jumlah <= 0) {
        $error = 'Pilih bahan dan masukkan jumlah yang valid.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT id FROM bahan WHERE id = ? FOR UPDATE"
            );
            $stmt->execute([$bahan_id]);
            $bahan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$bahan) {
                throw new Exception("Bahan tidak ditemukan.");
            }

            $stmt = $pdo->prepare(
                "INSERT INTO pembelian_stok (bahan_id, jumlah) VALUES (?, ?)"
            );
            $stmt->execute([$bahan_id, $jumlah]);

            $stmt = $pdo->prepare(
                "UPDATE bahan SET stok = stok + ? WHERE id = ?"
            );
            $stmt->execute([$jumlah, $bahan_id]);

            $pdo->commit();

            header("Location: pembelian_stok.php?berhasil=1");
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Pembelian stok gagal disimpan.';
        }
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Pembelian stok berhasil dicatat!';
}

// AMBIL DATA BAHAN
$stmt = $pdo->query("SELECT * FROM bahan ORDER BY nama_bahan ASC");
$daftarBahan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AMBIL RIWAYAT PEMBELIAN
$stmt = $pdo->query("
    SELECT pembelian_stok.*, bahan.nama_bahan, bahan.satuan
    FROM pembelian_stok
    JOIN bahan ON pembelian_stok.bahan_id = bahan.id
    ORDER BY pembelian_stok.tanggal DESC
");
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembelian Stok - Kedai Kopi Senja</title>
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
            <h1>Pembelian Stok</h1>
            <p>Catat pembelian dan penambahan stok bahan baku Kedai Kopi Senja.</p>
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

        <h2>Tambah Pembelian Stok</h2>
        <p>Masukkan bahan baku dan jumlah stok yang dibeli.</p>

        <form method="POST">

            <label>Nama Bahan Baku</label>

            <select name="bahan_id" required>
                <option value="">Pilih Bahan Baku</option>

                <?php foreach ($daftarBahan as $bahan): ?>
                    <option value="<?= (int) $bahan['id']; ?>">
                        <?= htmlspecialchars($bahan['nama_bahan']); ?>
                        (<?= htmlspecialchars($bahan['satuan']); ?>)
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Jumlah Stok Masuk</label>

            <input
                type="number"
                name="jumlah"
                placeholder="Masukkan jumlah stok"
                min="0.01"
                step="0.01"
                required
            >

            <button type="submit" name="simpan_pembelian">
                Simpan Pembelian
            </button>

        </form>

    </section>

    <section class="menu-list-section">

        <h2>Riwayat Pembelian Stok</h2>

        <div class="table-wrapper">

            <table class="menu-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal Pembelian</th>
                        <th>Nama Bahan</th>
                        <th>Jumlah Stok Masuk</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($riwayat) > 0): ?>

                        <?php foreach ($riwayat as $index => $data): ?>

                            <tr>
                                <td><?= $index + 1; ?></td>

                                <td>
                                    <?= htmlspecialchars($data['tanggal']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['nama_bahan']); ?>
                                </td>

                                <td>
                                    <?= number_format((float) $data['jumlah'], 2, ',', '.'); ?>
                                    <?= htmlspecialchars($data['satuan']); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada riwayat pembelian stok.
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
