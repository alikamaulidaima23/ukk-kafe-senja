
<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$nama = htmlspecialchars($user['nama']);
$role = $user['role'];

if ($role !== 'manajer' && $role !== 'kasir') {
    header("Location: login.php");
    exit;
}

$isManager = ($role === 'manajer');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Kedai Kopi Senja</title>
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
                <?= strtoupper(substr($nama, 0, 1)); ?>
            </div>
            <div>
                <strong><?= $nama; ?></strong>
                <small><?= ucfirst($role); ?></small>
            </div>
        </div>

        <nav class="sidebar-menu">
            <p class="menu-label">MENU UTAMA</p>

            <a href="dashboard.php" class="active">Dashboard</a>
            <?php if ($isManager): ?>
            <a href="menu.php">Kelola Menu</a>
            <a href="bahan.php">Bahan Baku</a>
            <a href="resep.php">Resep Menu</a>
            <a href="pembelian_stok.php">Stok Bahan</a>
            <a href="hpp.php">Perhitungan HPP</a>
            <a href="laporan.php">Laporan Penjualan</a>
            <?php else: ?>
            <a href="daftar_menu.php">Daftar Menu</a>
            <a href="order.php">Buat Pesanan</a>
            <a href="kelola_pesanan.php">Kelola Pesanan</a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="logout-link">Keluar</a>
        </div>
    </aside>

    <main class="dashboard-content">
        <div class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Selamat datang kembali, <?= $nama; ?>!</p>
            </div>
            <span class="role-label"><?= ucfirst($role); ?></span>
        </div>

        <section class="welcome-card">
            <div>
                <p class="welcome-small">SELAMAT DATANG DI</p>
                <h2>Kedai Kopi Senja</h2>
                <p>
                    Kelola kegiatan kedai dengan mudah melalui
                    halaman dashboard ini.
                </p>
            </div>
        </section>

        <section class="dashboard-info">
            <h2>Ringkasan</h2>
            <div class="info-card">
                <p>Login sebagai</p>
                <h3><?= ucfirst($role); ?></h3>
                <small><?= $nama; ?></small>
            </div>
        </section>
    </main>

</body>
</html>
