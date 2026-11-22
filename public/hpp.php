
<?php
session_start();
require_once __DIR__ . '/../app/config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manajer') {
    header("Location: login.php");
    exit;
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);

$sql = "
    SELECT
        m.id,
        m.nama_menu,
        m.harga,
        m.status,
        COALESCE(SUM(r.jumlah * b.harga_per_satuan), 0) AS hpp,
        m.harga - COALESCE(SUM(r.jumlah * b.harga_per_satuan), 0) AS margin,
        COUNT(r.id) AS jumlah_bahan
    FROM menu m
    LEFT JOIN resep r ON r.menu_id = m.id
    LEFT JOIN bahan b ON b.id = r.bahan_id
    GROUP BY m.id, m.nama_menu, m.harga, m.status
    ORDER BY m.nama_menu ASC
";

$stmt = $pdo->query($sql);
$daftarMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HPP dan Margin - Kopi Senja</title>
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
        <a href="resep.php">Resep Menu</a>
        <a href="pembelian_stok.php">Stok Bahan</a>
        <a href="hpp.php" class="active">HPP dan Margin</a>
        <a href="#">Laporan Penjualan</a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php" class="logout-link">Keluar</a>
    </div>
</aside>

<main class="dashboard-content">
    <div class="topbar">
        <div>
            <h1>HPP dan Margin</h1>
            <p>Informasi biaya bahan dan keuntungan setiap menu.</p>
        </div>
        <span class="role-label">Manajer</span>
    </div>

    <section class="menu-list-section">
        <h2>Perhitungan HPP Menu</h2>
        <p>HPP dihitung dari jumlah bahan dalam resep dikalikan harga per satuan bahan.</p>

        <div class="table-wrapper">
            <table class="menu-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Menu</th>
                        <th>Harga Jual</th>
                        <th>HPP</th>
                        <th>Margin</th>
                        <th>Status Resep</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($daftarMenu) > 0): ?>
                        <?php foreach ($daftarMenu as $index => $menu): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= htmlspecialchars($menu['nama_menu']); ?></td>
                                <td><?= rupiah($menu['harga']); ?></td>
                                <td><?= rupiah($menu['hpp']); ?></td>
                                <td><?= rupiah($menu['margin']); ?></td>
                                <td>
                                    <?php if ($menu['jumlah_bahan'] > 0): ?>
                                        Ada resep
                                    <?php else: ?>
                                        Belum ada resep
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada data menu.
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
