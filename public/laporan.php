
<?php
session_start();

require_once __DIR__ . '/../app/config/database.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'manajer') {
    header("Location: login.php");
    exit;
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);

// FILTER TANGGAL
$tanggalAwal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAwal) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir) ||
    $tanggalAwal > $tanggalAkhir
) {
    $tanggalAwal = date('Y-m-01');
    $tanggalAkhir = date('Y-m-d');
}

// LAPORAN PENJUALAN DAN MARGIN
$stmtPenjualan = $pdo->prepare(
    "SELECT
        dp.nama_menu_snapshot AS nama_menu,
        SUM(dp.jumlah) AS total_terjual,
        SUM(dp.subtotal) AS total_penjualan,
        SUM(dp.hpp_snapshot * dp.jumlah) AS total_hpp,
        SUM((dp.harga_snapshot - dp.hpp_snapshot) * dp.jumlah) AS total_margin
     FROM detail_pesanan dp
     JOIN pesanan p ON p.id = dp.pesanan_id
     WHERE p.status = 'selesai'
       AND p.tanggal >= ?
       AND p.tanggal < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY dp.nama_menu_snapshot
     ORDER BY total_penjualan DESC"
);

$stmtPenjualan->execute([$tanggalAwal, $tanggalAkhir]);
$laporanPenjualan = $stmtPenjualan->fetchAll(PDO::FETCH_ASSOC);

// TOTAL KESELURUHAN
$totalTerjual = 0;
$totalPenjualan = 0;
$totalHpp = 0;
$totalMargin = 0;

foreach ($laporanPenjualan as $data) {
    $totalTerjual += (int) $data['total_terjual'];
    $totalPenjualan += (float) $data['total_penjualan'];
    $totalHpp += (float) $data['total_hpp'];
    $totalMargin += (float) $data['total_margin'];
}

// DAFTAR STOK MENIPIS
$stmtStok = $pdo->query(
    "SELECT nama_bahan, satuan, stok, stok_minimum
     FROM bahan
     WHERE stok <= stok_minimum
     ORDER BY stok ASC"
);

$stokMenipis = $stmtStok->fetchAll(PDO::FETCH_ASSOC);

function rupiahLaporan($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Kedai Kopi Senja</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .report-content {
            flex: 1;
            min-width: 0;
            padding: 35px;
            background: #FFFDF8;
            color: #465747;
        }

        .report-header {
            margin-bottom: 25px;
        }

        .report-header h1 {
            margin-bottom: 8px;
        }

        .report-header p {
            color: #7C897A;
            margin: 0;
        }

        .report-filter {
            background: #FFFFFF;
            border: 1px solid #E7EDE3;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .report-filter-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .report-filter label {
            font-size: 13px;
            font-weight: 600;
        }

        .report-filter input {
            padding: 10px;
            border: 1px solid #DCE5D8;
            border-radius: 8px;
            color: #465747;
        }

        .report-button {
            background: #A8BDA0;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }

        .report-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .report-summary-card {
            background: #FFFFFF;
            border: 1px solid #E7EDE3;
            border-radius: 14px;
            padding: 20px;
        }

        .report-summary-card p {
            margin: 0 0 10px;
            color: #7C897A;
            font-size: 13px;
        }

        .report-summary-card h3 {
            margin: 0;
            font-size: 20px;
            overflow-wrap: anywhere;
        }

        .report-section {
            background: #FFFFFF;
            border: 1px solid #E7EDE3;
            border-radius: 15px;
            padding: 22px;
            margin-bottom: 25px;
        }

        .report-section h2 {
            font-size: 19px;
            margin: 0 0 18px;
        }

        .report-table-wrapper {
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        .report-table th,
        .report-table td {
            padding: 13px;
            border-bottom: 1px solid #EDF0EA;
            text-align: left;
            font-size: 13px;
        }

        .report-table th {
            background: #F5F8F2;
            color: #687968;
        }

        .report-empty {
            text-align: center;
            color: #82917E;
            padding: 25px;
        }

        .stock-warning {
            display: inline-block;
            background: #FFF0D8;
            color: #986C26;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .margin-positive {
            color: #46734A;
            font-weight: 600;
        }

        @media (max-width: 700px) {
            .report-content {
                padding: 20px 14px;
            }
        }

        @media print {
            .sidebar,
            .report-filter,
            .no-print {
                display: none !important;
            }

            .report-content {
                padding: 0;
            }

            .report-section,
            .report-summary-card {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body class="dashboard-page">

<aside class="sidebar">
    <div class="sidebar-brand">
        <h2>Kedai Kopi Senja</h2>
        <p>Manajer Panel</p>
    </div>

    <nav class="sidebar-menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="menu.php">Kelola Menu</a>
        <a href="bahan.php">Bahan Baku</a>
        <a href="resep.php">Resep Menu</a>
        <a href="pembelian_stok.php">Stok Bahan</a>
        <a href="hpp.php">Perhitungan HPP</a>
        <a href="laporan.php" class="active">Laporan</a>
        <a href="logout.php">Keluar</a>
    </nav>
</aside>

<main class="dashboard-content report-content">

    <header class="report-header">
        <h1>Laporan Penjualan</h1>
        <p>Halo, <?= $namaPengguna ?>. Berikut laporan Kedai Kopi Senja.</p>
    </header>

    <form method="GET" class="report-filter">

        <div class="report-filter-group">
            <label for="tanggal_awal">Dari Tanggal</label>
            <input type="date" id="tanggal_awal" name="tanggal_awal"
                   value="<?= htmlspecialchars($tanggalAwal) ?>" required>
        </div>

        <div class="report-filter-group">
            <label for="tanggal_akhir">Sampai Tanggal</label>
            <input type="date" id="tanggal_akhir" name="tanggal_akhir"
                   value="<?= htmlspecialchars($tanggalAkhir) ?>" required>
        </div>

        <button type="submit" class="report-button">Tampilkan Laporan</button>

        <button type="button" class="report-button no-print"
                onclick="window.print()">
            Cetak Laporan
        </button>

    </form>

    <section class="report-summary">

        <div class="report-summary-card">
            <p>Total Menu Terjual</p>
            <h3><?= number_format($totalTerjual, 0, ',', '.') ?></h3>
        </div>

        <div class="report-summary-card">
            <p>Total Penjualan</p>
            <h3><?= rupiahLaporan($totalPenjualan) ?></h3>
        </div>

        <div class="report-summary-card">
            <p>Total HPP</p>
            <h3><?= rupiahLaporan($totalHpp) ?></h3>
        </div>

        <div class="report-summary-card">
            <p>Total Margin</p>
            <h3><?= rupiahLaporan($totalMargin) ?></h3>
        </div>

    </section>

    <section class="report-section">

        <h2>Penjualan dan Margin per Menu</h2>

        <div class="report-table-wrapper">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Menu</th>
                        <th>Terjual</th>
                        <th>Penjualan</th>
                        <th>HPP</th>
                        <th>Margin</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($laporanPenjualan)): ?>

                        <tr>
                            <td colspan="6" class="report-empty">
                                Belum ada penjualan selesai pada periode ini.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($laporanPenjualan as $index => $data): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($data['nama_menu']) ?></td>
                                <td><?= number_format((int) $data['total_terjual']) ?></td>
                                <td><?= rupiahLaporan($data['total_penjualan']) ?></td>
                                <td><?= rupiahLaporan($data['total_hpp']) ?></td>
                                <td class="margin-positive">
                                    <?= rupiahLaporan($data['total_margin']) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

    <section class="report-section">

        <h2>Daftar Bahan dengan Stok Menipis</h2>

        <div class="report-table-wrapper">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Bahan</th>
                        <th>Stok Saat Ini</th>
                        <th>Stok Minimum</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($stokMenipis)): ?>

                        <tr>
                            <td colspan="5" class="report-empty">
                                Semua stok bahan berada di atas batas minimum.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($stokMenipis as $index => $bahan): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($bahan['nama_bahan']) ?></td>
                                <td>
                                    <?= number_format((float) $bahan['stok'], 2, ',', '.') ?>
                                    <?= htmlspecialchars($bahan['satuan']) ?>
                                </td>
                                <td>
                                    <?= number_format((float) $bahan['stok_minimum'], 2, ',', '.') ?>
                                    <?= htmlspecialchars($bahan['satuan']) ?>
                                </td>
                                <td>
                                    <span class="stock-warning">Stok Menipis</span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

</main>

</body>
</html>
