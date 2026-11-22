
<?php
session_start();

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/models/Order.php';

// Hanya kasir yang boleh membuat pesanan.
if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'kasir'
) {
    header("Location: login.php");
    exit;
}

$namaPengguna = htmlspecialchars($_SESSION['user']['nama']);

$pesan = '';
$jenisPesan = '';
$hasilPesanan = null;

// Ambil menu yang aktif dan memiliki resep.
$stmt = $pdo->query(
    "SELECT m.id, m.nama_menu, m.harga,
            CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM resep r
                    JOIN bahan b ON b.id = r.bahan_id
                    WHERE r.menu_id = m.id
                    AND b.stok < r.jumlah
                ) THEN 0
                ELSE 1
            END AS stok_cukup,
            EXISTS (
                SELECT 1 FROM resep r
                WHERE r.menu_id = m.id
            ) AS punya_resep
     FROM menu m
     WHERE m.status = 'aktif'
     ORDER BY m.nama_menu"
);

$daftarMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses pembuatan pesanan.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_pesanan'])) {
    $nomorMeja = (int) ($_POST['nomor_meja'] ?? 0);
    $metode = $_POST['metode_pembayaran'] ?? '';

    $menuDipilih = $_POST['menu'] ?? [];
    $items = [];

    foreach ($menuDipilih as $menuId => $jumlah) {
        $jumlah = (int) $jumlah;

        if ($jumlah > 0) {
            $items[] = [
                'menu_id' => (int) $menuId,
                'jumlah' => $jumlah
            ];
        }
    }

    $order = new Order($pdo);

    $hasilPesanan = $order->buatPesanan(
        (int) $_SESSION['user']['id'],
        $nomorMeja,
        $metode,
        $items
    );

    if ($hasilPesanan['berhasil']) {
        $jenisPesan = 'success';
        $pesan = $hasilPesanan['pesan'];
    } else {
        $jenisPesan = 'error';
        $pesan = $hasilPesanan['pesan'];
    }

    // Muat ulang daftar menu setelah stok berubah.
    $stmt = $pdo->query(
        "SELECT m.id, m.nama_menu, m.harga,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM resep r
                        JOIN bahan b ON b.id = r.bahan_id
                        WHERE r.menu_id = m.id
                        AND b.stok < r.jumlah
                    ) THEN 0
                    ELSE 1
                END AS stok_cukup,
                EXISTS (
                    SELECT 1 FROM resep r
                    WHERE r.menu_id = m.id
                ) AS punya_resep
         FROM menu m
         WHERE m.status = 'aktif'
         ORDER BY m.nama_menu"
    );

    $daftarMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan - Kedai Kopi Senja</title>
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
            <small>Kasir</small>
        </div>
    </div>

    <nav class="sidebar-menu">
        <p class="menu-label">MENU UTAMA</p>
        <a href="dashboard.php">Dashboard</a>
        <a href="order.php" class="active">Buat Pesanan</a>
        <a href="#">Kelola Pesanan</a>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php" class="logout-link">Keluar</a>
    </div>
</aside>

<main class="dashboard-content">

    <div class="topbar">
        <div>
            <h1>Buat Pesanan</h1>
            <p>Catat pesanan pelanggan Kedai Kopi Senja.</p>
        </div>
        <span class="role-label">Kasir</span>
    </div>

    <?php if ($pesan): ?>
        <p class="<?= $jenisPesan === 'success' ? 'message-success' : 'message-error'; ?>">
            <?= htmlspecialchars($pesan); ?>
        </p>
    <?php endif; ?>

    <?php if ($hasilPesanan && $hasilPesanan['berhasil']): ?>
        <section class="menu-form-card">
            <h2>Pesanan Berhasil Dibuat!</h2>
            <p>Nomor pesanan: #<?= (int) $hasilPesanan['pesanan_id']; ?></p>
            <p>Subtotal: Rp <?= number_format($hasilPesanan['subtotal'], 0, ',', '.'); ?></p>
            <p>Biaya layanan 5%: Rp <?= number_format($hasilPesanan['biaya_layanan'], 0, ',', '.'); ?></p>
            <p>Pajak 10%: Rp <?= number_format($hasilPesanan['pajak'], 0, ',', '.'); ?></p>
            <h3>Total: Rp <?= number_format($hasilPesanan['total'], 0, ',', '.'); ?></h3>
        </section>
    <?php endif; ?>

    <section class="menu-form-card">
        <h2>Informasi Pesanan</h2>
        <p>Pilih menu dan masukkan jumlah yang dipesan.</p>

        <form method="POST">

            <label>Nomor Meja</label>
            <select name="nomor_meja" required>
                <option value="">Pilih nomor meja</option>
                <?php for ($i = 1; $i <= 10; $i++): ?>
                    <option value="<?= $i; ?>">Meja <?= $i; ?></option>
                <?php endfor; ?>
            </select>

            <label>Metode Pembayaran</label>
            <select name="metode_pembayaran" required>
                <option value="">Pilih pembayaran</option>
                <option value="cash">Cash</option>
                <option value="qris">QRIS</option>
            </select>

            <h2 style="margin-top: 25px;">Daftar Menu</h2>

            <?php if (count($daftarMenu) > 0): ?>

                <?php foreach ($daftarMenu as $menu): ?>
                    <div class="order-menu-item">
                        <div>
                            <strong><?= htmlspecialchars($menu['nama_menu']); ?></strong>
                            <p>
                                Rp <?= number_format($menu['harga'], 0, ',', '.'); ?>
                            </p>

                            <?php if (!$menu['punya_resep']): ?>
                                <small>Belum memiliki resep</small>
                            <?php elseif (!$menu['stok_cukup']): ?>
                                <small>Stok tidak mencukupi</small>
                            <?php else: ?>
                                <small>Stok tersedia</small>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label>Jumlah</label>
                            <input
                                type="number"
                                name="menu[<?= (int) $menu['id']; ?>]"
                                min="0"
                                max="99"
                                value="0"
                                <?= (!$menu['punya_resep'] || !$menu['stok_cukup']) ? 'disabled' : ''; ?>
                            >
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <p>Belum ada menu aktif.</p>
            <?php endif; ?>

            <button type="submit" name="buat_pesanan">
                Buat Pesanan
            </button>

        </form>
    </section>

</main>

</body>
</html>
