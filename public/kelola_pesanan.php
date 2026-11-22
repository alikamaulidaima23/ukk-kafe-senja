
<?php
session_start();

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/models/Order.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'kasir') {
    header("Location: login.php");
    exit;
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);
$pesan = '';
$error = '';

$orderModel = new Order($pdo);

// PROSES PERUBAHAN STATUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $pesananId = (int) ($_POST['pesanan_id'] ?? 0);
    $statusBaru = $_POST['status'] ?? '';

    $hasil = $orderModel->ubahStatus($pesananId, $statusBaru);

    if ($hasil['berhasil']) {
        $pesan = $hasil['pesan'];
    } else {
        $error = $hasil['pesan'];
    }
}

// AMBIL DATA PESANAN
$stmt = $pdo->query(
    "SELECT p.*, u.nama AS nama_kasir
     FROM pesanan p
     LEFT JOIN users u ON u.id = p.user_id
     ORDER BY p.tanggal DESC, p.id DESC"
);

$daftarPesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AMBIL DETAIL SETIAP PESANAN
$stmtDetail = $pdo->prepare(
    "SELECT nama_menu_snapshot, harga_snapshot, jumlah, subtotal
     FROM detail_pesanan
     WHERE pesanan_id = ?"
);

function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function labelStatus(string $status): string
{
    $labels = [
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];

    return $labels[$status] ?? $status;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Kedai Kopi Senja</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .order-page {
            display: flex;
            min-height: 100vh;
            background: #FFFDF8;
            color: #465747;
        }

        .order-content {
            flex: 1;
            padding: 35px;
            min-width: 0;
        }

        .order-topbar {
            margin-bottom: 25px;
        }

        .order-topbar h1 {
            margin: 0 0 8px;
        }

        .order-topbar p {
            margin: 0;
            color: #7C897A;
        }

        .order-alert {
            padding: 13px 17px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .order-success {
            background: #E5F0E2;
            color: #3E6943;
        }

        .order-error {
            background: #F9E6E3;
            color: #9A4840;
        }

        .order-card {
            background: #FFFFFF;
            border: 1px solid #E7EDE3;
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(70, 87, 71, 0.04);
        }

        .order-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 15px;
        }

        .order-card-header h3 {
            margin: 0;
        }

        .order-meta {
            color: #7C897A;
            font-size: 13px;
            margin-top: 6px;
        }

        .order-status {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-baru {
            background: #FFF0D8;
            color: #986C26;
        }

        .status-diproses {
            background: #E4ECF8;
            color: #47658D;
        }

        .status-selesai {
            background: #E3F0E2;
            color: #46734A;
        }

        .status-dibatalkan {
            background: #F8E5E2;
            color: #A14F45;
        }

        .order-table-wrapper {
            overflow-x: auto;
        }

        .order-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        .order-table th,
        .order-table td {
            padding: 11px;
            border-bottom: 1px solid #EDF0EA;
            text-align: left;
            font-size: 14px;
        }

        .order-table th {
            color: #70806F;
            background: #F7F9F5;
        }

        .order-total {
            text-align: right;
            line-height: 1.9;
            margin-top: 12px;
        }

        .order-total strong {
            font-size: 18px;
            color: #465747;
        }

        .order-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .order-button {
            border: none;
            border-radius: 9px;
            padding: 10px 16px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
        }

        .button-process {
            background: #DCE7D7;
            color: #465747;
        }

        .button-complete {
            background: #A8BDA0;
            color: #FFFFFF;
        }

        .button-cancel {
            background: #F5E1DE;
            color: #984E45;
        }

        .empty-orders {
            text-align: center;
            padding: 50px 20px;
            color: #879184;
            background: #FFFFFF;
            border-radius: 16px;
        }

        @media (max-width: 700px) {
            .order-content {
                padding: 20px 14px;
            }
        }
    </style>
</head>

<body class="dashboard-page order-page">

<aside class="sidebar">
    <div class="sidebar-brand">
        <h2>Kedai Kopi Senja</h2>
        <p>Kasir Panel</p>
    </div>

    <nav class="sidebar-menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="order.php">Buat Pesanan</a>
        <a href="kelola_pesanan.php" class="active">Kelola Pesanan</a>
        <a href="logout.php">Keluar</a>
    </nav>
</aside>

<main class="dashboard-content order-content">

    <header class="order-topbar">
        <h1>Kelola Pesanan</h1>
        <p>Halo, <?= $namaPengguna ?>. Pantau dan kelola pesanan pelanggan.</p>
    </header>

    <?php if ($pesan): ?>
        <div class="order-alert order-success">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="order-alert order-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($daftarPesanan)): ?>

        <div class="empty-orders">
            <h3>Belum Ada Pesanan</h3>
            <p>Pesanan yang dibuat akan muncul di halaman ini.</p>
        </div>

    <?php else: ?>

        <?php foreach ($daftarPesanan as $pesanan): ?>

            <?php
            $stmtDetail->execute([$pesanan['id']]);
            $detailPesanan = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

            $status = $pesanan['status'];
            ?>

            <section class="order-card">

                <div class="order-card-header">
                    <div>
                        <h3>Pesanan #<?= (int) $pesanan['id'] ?></h3>

                        <div class="order-meta">
                            <?= htmlspecialchars($pesanan['tanggal']) ?>
                            · Meja <?= (int) $pesanan['nomor_meja'] ?>
                            · <?= htmlspecialchars($pesanan['nama_kasir'] ?? '-') ?>
                        </div>
                    </div>

                    <span class="order-status status-<?= htmlspecialchars($status) ?>">
                        <?= htmlspecialchars(labelStatus($status)) ?>
                    </span>
                </div>

                <p>
                    <strong>Pembayaran:</strong>
                    <?= strtoupper(htmlspecialchars($pesanan['metode_pembayaran'])) ?>
                </p>

                <div class="order-table-wrapper">
                    <table class="order-table">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($detailPesanan as $detail): ?>
                                <tr>
                                    <td><?= htmlspecialchars($detail['nama_menu_snapshot']) ?></td>
                                    <td><?= rupiah($detail['harga_snapshot']) ?></td>
                                    <td><?= (int) $detail['jumlah'] ?></td>
                                    <td><?= rupiah($detail['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="order-total">
                    <div>Subtotal: <?= rupiah($pesanan['subtotal']) ?></div>
                    <div>Biaya layanan 5%: <?= rupiah($pesanan['biaya_layanan']) ?></div>
                    <div>Pajak 10%: <?= rupiah($pesanan['pajak']) ?></div>
                    <strong>Total: <?= rupiah($pesanan['total']) ?></strong>
                </div>

                <?php if ($status === 'baru'): ?>

                    <div class="order-actions">

                        <form method="POST">
                            <input type="hidden" name="pesanan_id"
                                   value="<?= (int) $pesanan['id'] ?>">
                            <input type="hidden" name="status" value="diproses">
                            <button type="submit" name="ubah_status"
                                    class="order-button button-process">
                                Proses Pesanan
                            </button>
                        </form>

                        <form method="POST"
                              onsubmit="return confirm('Yakin ingin membatalkan pesanan ini? Stok akan dikembalikan.');">
                            <input type="hidden" name="pesanan_id"
                                   value="<?= (int) $pesanan['id'] ?>">
                            <input type="hidden" name="status" value="dibatalkan">
                            <button type="submit" name="ubah_status"
                                    class="order-button button-cancel">
                                Batalkan Pesanan
                            </button>
                        </form>

                    </div>

                <?php elseif ($status === 'diproses'): ?>

                    <div class="order-actions">
                        <form method="POST">
                            <input type="hidden" name="pesanan_id"
                                   value="<?= (int) $pesanan['id'] ?>">
                            <input type="hidden" name="status" value="selesai">
                            <button type="submit" name="ubah_status"
                                    class="order-button button-complete">
                                Selesaikan Pesanan
                            </button>
                        </form>
                    </div>

                <?php endif; ?>

            </section>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

</body>
</html>
