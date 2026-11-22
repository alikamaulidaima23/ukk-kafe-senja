
<?php

class Order
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Membuat pesanan baru.
     */
    public function buatPesanan(
        int $userId,
        int $nomorMeja,
        string $metodePembayaran,
        array $items
    ): array {
        if ($userId <= 0 || $nomorMeja < 1 || $nomorMeja > 10) {
            return [
                'berhasil' => false,
                'pesan' => 'Data pelanggan atau nomor meja tidak valid.'
            ];
        }

        if (!in_array($metodePembayaran, ['cash', 'qris'], true)) {
            return [
                'berhasil' => false,
                'pesan' => 'Metode pembayaran tidak valid.'
            ];
        }

        if (empty($items)) {
            return [
                'berhasil' => false,
                'pesan' => 'Pesanan belum memiliki menu.'
            ];
        }

        try {
            $this->pdo->beginTransaction();

            // Kunci dan ambil seluruh stok bahan.
            $stmt = $this->pdo->query(
                "SELECT id, nama_bahan, satuan, stok, harga_per_satuan
                 FROM bahan
                 ORDER BY id
                 FOR UPDATE"
            );

            $daftarBahan = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stokTersedia = [];

            foreach ($daftarBahan as $bahan) {
                $stokTersedia[$bahan['id']] = [
                    'nama' => $bahan['nama_bahan'],
                    'satuan' => $bahan['satuan'],
                    'stok' => (float) $bahan['stok'],
                    'harga' => (float) $bahan['harga_per_satuan']
                ];
            }

            $stmtMenu = $this->pdo->prepare(
                "SELECT id, nama_menu, harga, status
                 FROM menu
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmtResep = $this->pdo->prepare(
                "SELECT bahan_id, jumlah
                 FROM resep
                 WHERE menu_id = ?"
            );

            $daftarItem = [];
            $kebutuhanBahan = [];
            $subtotal = 0;

            foreach ($items as $item) {
                $menuId = (int) ($item['menu_id'] ?? 0);
                $jumlah = (int) ($item['jumlah'] ?? 0);

                if ($menuId <= 0 || $jumlah <= 0) {
                    throw new Exception(
                        'Data menu atau jumlah tidak valid.'
                    );
                }

                $stmtMenu->execute([$menuId]);
                $menu = $stmtMenu->fetch(PDO::FETCH_ASSOC);

                if (!$menu || $menu['status'] !== 'aktif') {
                    throw new Exception('Menu tidak tersedia.');
                }

                $stmtResep->execute([$menuId]);
                $resep = $stmtResep->fetchAll(PDO::FETCH_ASSOC);

                if (empty($resep)) {
                    throw new Exception(
                        'Menu ' . $menu['nama_menu'] .
                        ' belum memiliki resep.'
                    );
                }

                $hpp = 0;
                $bahanSnapshotItem = [];

                foreach ($resep as $bahan) {
                    $bahanId = (int) $bahan['bahan_id'];
                    $jumlahResep = (float) $bahan['jumlah'];

                    if (!isset($stokTersedia[$bahanId])) {
                        throw new Exception(
                            'Data bahan tidak ditemukan.'
                        );
                    }

                    $kebutuhan = $jumlahResep * $jumlah;

                    $kebutuhanBahan[$bahanId] =
                        ($kebutuhanBahan[$bahanId] ?? 0) + $kebutuhan;

                    $hpp +=
                        $jumlahResep *
                        $stokTersedia[$bahanId]['harga'];

                    // Simpan snapshot pemakaian bahan.
                    $bahanSnapshotItem[] = [
                        'bahan_id' => $bahanId,
                        'nama' => $stokTersedia[$bahanId]['nama'],
                        'jumlah' => $kebutuhan,
                        'satuan' => $stokTersedia[$bahanId]['satuan']
                    ];
                }

                $harga = (float) $menu['harga'];
                $subtotalItem = $harga * $jumlah;
                $subtotal += $subtotalItem;

                $daftarItem[] = [
                    'menu_id' => $menuId,
                    'nama_menu' => $menu['nama_menu'],
                    'harga' => $harga,
                    'hpp' => $hpp,
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotalItem,
                    'bahan_snapshot' => $bahanSnapshotItem
                ];
            }

            // Periksa kecukupan stok.
            $bahanKurang = [];

            foreach ($kebutuhanBahan as $bahanId => $kebutuhan) {
                $stok = $stokTersedia[$bahanId]['stok'];

                if ($stok < $kebutuhan) {
                    $bahanKurang[] =
                        $stokTersedia[$bahanId]['nama'] .
                        ' (butuh ' . $kebutuhan .
                        ', tersedia ' . $stok . ')';
                }
            }

            if (!empty($bahanKurang)) {
                throw new Exception(
                    'Stok tidak mencukupi: ' .
                    implode(', ', $bahanKurang)
                );
            }

            // Hitung biaya layanan dan pajak.
            $biayaLayanan = $subtotal * 0.05;
            $pajak = ($subtotal + $biayaLayanan) * 0.10;
            $total = $subtotal + $biayaLayanan + $pajak;

            // Simpan pesanan.
            $stmtPesanan = $this->pdo->prepare(
                "INSERT INTO pesanan
                (user_id, nomor_meja, metode_pembayaran,
                 status, subtotal, biaya_layanan, pajak, total)
                VALUES (?, ?, ?, 'baru', ?, ?, ?, ?)"
            );

            $stmtPesanan->execute([
                $userId,
                $nomorMeja,
                $metodePembayaran,
                $subtotal,
                $biayaLayanan,
                $pajak,
                $total
            ]);

            $pesananId = (int) $this->pdo->lastInsertId();

            // Simpan detail pesanan dan snapshot menu.
            $stmtDetail = $this->pdo->prepare(
                "INSERT INTO detail_pesanan
                (pesanan_id, menu_id, nama_menu_snapshot,
                 harga_snapshot, hpp_snapshot, jumlah, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            // Simpan snapshot bahan setiap detail pesanan.
            $stmtSnapshot = $this->pdo->prepare(
                "INSERT INTO detail_pesanan_bahan
                (detail_pesanan_id, bahan_id, nama_bahan_snapshot,
                 jumlah_digunakan, satuan_snapshot)
                VALUES (?, ?, ?, ?, ?)"
            );

            foreach ($daftarItem as $item) {
                $stmtDetail->execute([
                    $pesananId,
                    $item['menu_id'],
                    $item['nama_menu'],
                    $item['harga'],
                    $item['hpp'],
                    $item['jumlah'],
                    $item['subtotal']
                ]);

                $detailPesananId = (int) $this->pdo->lastInsertId();

                foreach ($item['bahan_snapshot'] as $bahan) {
                    $stmtSnapshot->execute([
                        $detailPesananId,
                        $bahan['bahan_id'],
                        $bahan['nama'],
                        $bahan['jumlah'],
                        $bahan['satuan']
                    ]);
                }
            }

            // Kurangi stok bahan.
            $stmtKurangi = $this->pdo->prepare(
                "UPDATE bahan
                 SET stok = stok - ?
                 WHERE id = ?"
            );

            foreach ($kebutuhanBahan as $bahanId => $kebutuhan) {
                $stmtKurangi->execute([
                    $kebutuhan,
                    $bahanId
                ]);
            }

            $this->perbaruiStatusMenu();

            $this->pdo->commit();

            return [
                'berhasil' => true,
                'pesan' => 'Pesanan berhasil dibuat.',
                'pesanan_id' => $pesananId,
                'subtotal' => $subtotal,
                'biaya_layanan' => $biayaLayanan,
                'pajak' => $pajak,
                'total' => $total
            ];

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log('Gagal membuat pesanan: ' . $e->getMessage());

            return [
                'berhasil' => false,
                'pesan' => $e->getMessage()
            ];
        }
    }

    /**
     * Mengubah status pesanan.
     * Jika dibatalkan, stok dikembalikan berdasarkan snapshot.
     */
    public function ubahStatus(
        int $pesananId,
        string $statusBaru
    ): array {
        if (!in_array(
            $statusBaru,
            ['diproses', 'selesai', 'dibatalkan'],
            true
        )) {
            return [
                'berhasil' => false,
                'pesan' => 'Status pesanan tidak valid.'
            ];
        }

        try {
            $this->pdo->beginTransaction();

            // Kunci pesanan.
            $stmt = $this->pdo->prepare(
                "SELECT id, status
                 FROM pesanan
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->execute([$pesananId]);
            $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pesanan) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            $statusLama = $pesanan['status'];

            // Aturan perpindahan status.
            $transisiValid = [
                'baru' => ['diproses', 'dibatalkan'],
                'diproses' => ['selesai'],
                'selesai' => [],
                'dibatalkan' => []
            ];

            if (!in_array(
                $statusBaru,
                $transisiValid[$statusLama] ?? [],
                true
            )) {
                throw new Exception(
                    'Perubahan status pesanan tidak diizinkan.'
                );
            }

            // Jika dibatalkan, kembalikan stok dari snapshot.
            if ($statusBaru === 'dibatalkan') {
                $this->pdo->query(
                    "SELECT id
                     FROM bahan
                     ORDER BY id
                     FOR UPDATE"
                );

                $stmtKebutuhan = $this->pdo->prepare(
                    "SELECT bahan_id,
                            SUM(jumlah_digunakan) AS total_kembali
                     FROM detail_pesanan_bahan
                     WHERE detail_pesanan_id IN (
                         SELECT id
                         FROM detail_pesanan
                         WHERE pesanan_id = ?
                     )
                     AND bahan_id IS NOT NULL
                     GROUP BY bahan_id"
                );

                $stmtKebutuhan->execute([$pesananId]);
                $daftarBahan = $stmtKebutuhan->fetchAll(
                    PDO::FETCH_ASSOC
                );

                if (empty($daftarBahan)) {
                    throw new Exception(
                        'Snapshot bahan pesanan tidak ditemukan. ' .
                        'Pembatalan otomatis tidak dapat dilakukan ' .
                        'agar stok tidak menjadi keliru.'
                    );
                }

                $stmtTambah = $this->pdo->prepare(
                    "UPDATE bahan
                     SET stok = stok + ?
                     WHERE id = ?"
                );

                foreach ($daftarBahan as $bahan) {
                    $stmtTambah->execute([
                        $bahan['total_kembali'],
                        $bahan['bahan_id']
                    ]);
                }
            }

            // Simpan status baru.
            $stmtUpdate = $this->pdo->prepare(
                "UPDATE pesanan
                 SET status = ?
                 WHERE id = ?"
            );

            $stmtUpdate->execute([
                $statusBaru,
                $pesananId
            ]);

            // Perbarui status menu jika stok dikembalikan.
            if ($statusBaru === 'dibatalkan') {
                $this->perbaruiStatusMenu();
            }

            $this->pdo->commit();

            return [
                'berhasil' => true,
                'pesan' => 'Status pesanan berhasil diperbarui.'
            ];

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log('Gagal mengubah status pesanan: ' . $e->getMessage());

            return [
                'berhasil' => false,
                'pesan' => $e->getMessage()
            ];
        }
    }

    /**
     * Memperbarui status menu berdasarkan ketersediaan stok.
     */
    private function perbaruiStatusMenu(): void
    {
        $stmtMenu = $this->pdo->query(
            "SELECT m.id,
                    CASE
                        WHEN NOT EXISTS (
                            SELECT 1
                            FROM resep r
                            WHERE r.menu_id = m.id
                        ) THEN 0
                        WHEN EXISTS (
                            SELECT 1
                            FROM resep r
                            JOIN bahan b ON b.id = r.bahan_id
                            WHERE r.menu_id = m.id
                            AND b.stok < r.jumlah
                        ) THEN 0
                        ELSE 1
                    END AS tersedia
             FROM menu m
             WHERE m.status != 'nonaktif'"
        );

        $daftarMenu = $stmtMenu->fetchAll(PDO::FETCH_ASSOC);

        $stmtUpdate = $this->pdo->prepare(
            "UPDATE menu
             SET status = ?
             WHERE id = ?"
        );

        foreach ($daftarMenu as $menu) {
            $status = $menu['tersedia'] ? 'aktif' : 'habis';

            $stmtUpdate->execute([
                $status,
                $menu['id']
            ]);
        }
    }
}
