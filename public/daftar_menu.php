
<?php
session_start();

require_once __DIR__ . '/../app/config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'kasir') {
    header("Location: login.php");
    exit;
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);

$stmt = $pdo->query(
    "SELECT m.id, m.nama_menu, m.deskripsi, m.harga,
            m.status, k.nama_kategori
     FROM menu m
     LEFT JOIN kategori_menu k ON k.id = m.kategori_id
     WHERE m.status IN ('aktif', 'habis')
     ORDER BY k.nama_kategori, m.nama_menu"
);

$daftarMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatRupiahMenu($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Menu - Kedai Kopi Senja</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .daftar-menu-content {
            flex: 1;
            min-width: 0;
            padding: 35px;
            background: #FFFDF8;
            color: #465747;
        }

        .daftar-menu-header {
            margin-bottom: 25px;
        }

        .daftar-menu-header h1 {
            margin-bottom: 8px;
        }

        .daftar-menu-header p {
            color: #7C897A;
            margin: 0;
        }

        .daftar-menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 20px;
        }

        .daftar-menu-card {
            background: #FFFFFF;
            border: 1px solid #E7EDE3;
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(70, 87, 71, 0.04);
        }

        .daftar-menu-card h3 {
            margin: 10px 0;
            color: #465747;
        }

        .daftar-menu-kategori {
            font-size: 12px;
            color: #82917E;
        }

        .daftar-menu-deskripsi {
            color: #7C897A;
            font-size: 14px;
            min-height: 42px;
        }

        .daftar-menu-harga {
            font-size: 18px;
            font-weight: 700;
            margin-top: 18px;
        }

        .daftar-menu-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .menu-tersedia {
            background: #E3F0E2;
            color: #46734A;
        }

        .menu-habis {
            background: #F8E5E2;
            color: #A14F45;
        }

        .daftar-menu-kosong {
            background: #FFFFFF;
            border-radius: 15px;
            padding: 35px;
            text-align: center;
            color: #7C897A;
        }

        @media (max-width: 700px) {
            .daftar-menu-content {
                padding: 20px 14px;
            }
        }
    </style>
</head>

<body class="dashboard-page">

<aside class="sidebar">
    <div class="sidebar-brand">
        <h2>Kedai Kopi Senja</h2>
        <p>Kasir Panel</p>
    </div>

    <nav class="sidebar-menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="daftar_menu.php" class="active">Daftar Menu</a>
        <a href="order.php">Buat Pesanan</a>
        <a href="kelola_pesanan.php">Kelola Pesanan</a>
        <a href="logout.php">Keluar</a>
    </nav>
</aside>

<main class="dashboard-content daftar-menu-content">

    <header class="daftar-menu-header">
        <h1>Daftar Menu</h1>
        <p>Halo, <?= $namaPengguna ?>. Berikut menu Kedai Kopi Senja.</p>
    </header>

    <?php if (empty($daftarMenu)): ?>

        <div class="daftar-menu-kosong">
            <h3>Belum Ada Menu</h3>
            <p>Menu yang tersedia akan ditampilkan di sini.</p>
        </div>

    <?php else: ?>

        <div class="daftar-menu-grid">

            <?php foreach ($daftarMenu as $menu): ?>

                <article class="daftar-menu-card">

                    <span class="daftar-menu-kategori">
                        <?= htmlspecialchars($menu['nama_kategori'] ?? 'Tanpa Kategori') ?>
                    </span>

                    <h3><?= htmlspecialchars($menu['nama_menu']) ?></h3>

                    <p class="daftar-menu-deskripsi">
                        <?= htmlspecialchars($menu['deskripsi'] ?? '-') ?>
                    </p>

                    <span class="daftar-menu-status <?= $menu['status'] === 'aktif' ? 'menu-tersedia' : 'menu-habis' ?>">
                        <?= $menu['status'] === 'aktif' ? 'Tersedia' : 'Habis' ?>
                    </span>

                    <div class="daftar-menu-harga">
                        <?= formatRupiahMenu($menu['harga']) ?>
                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
