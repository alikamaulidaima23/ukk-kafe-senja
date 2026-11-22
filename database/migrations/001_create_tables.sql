
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) UNIQUE,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('manajer', 'kasir', 'pelanggan') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS kategori_menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_kategori VARCHAR(20) NULL UNIQUE,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_menu VARCHAR(20) NULL UNIQUE,
    kategori_id INT,
    nama_menu VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(12,2) NOT NULL,
    status ENUM('aktif', 'nonaktif', 'habis') DEFAULT 'aktif',
    FOREIGN KEY (kategori_id) REFERENCES kategori_menu(id)
);

CREATE TABLE IF NOT EXISTS bahan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_bahan VARCHAR(20) NULL UNIQUE,
    nama_bahan VARCHAR(100) NOT NULL UNIQUE,
    satuan ENUM('g', 'ml', 'pcs') NOT NULL,
    stok DECIMAL(12,2) DEFAULT 0,
    stok_minimum DECIMAL(12,2) DEFAULT 0,
    harga_per_satuan DECIMAL(12,2) DEFAULT 0
);

CREATE TABLE IF NOT EXISTS resep (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_id INT NOT NULL,
    bahan_id INT NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (menu_id) REFERENCES menu(id),
    FOREIGN KEY (bahan_id) REFERENCES bahan(id),
    UNIQUE (menu_id, bahan_id)
);

CREATE TABLE IF NOT EXISTS pembelian_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bahan_id INT NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bahan_id) REFERENCES bahan(id)
);

CREATE TABLE IF NOT EXISTS pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    nomor_meja INT,
    metode_pembayaran ENUM('cash', 'qris') NOT NULL,
    status ENUM('baru', 'diproses', 'selesai', 'dibatalkan') DEFAULT 'baru',
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    biaya_layanan DECIMAL(12,2) NOT NULL DEFAULT 0,
    pajak DECIMAL(12,2) NOT NULL DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS detail_pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    menu_id INT NOT NULL,
    nama_menu_snapshot VARCHAR(100) NOT NULL,
    harga_snapshot DECIMAL(12,2) NOT NULL,
    jumlah INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    hpp_snapshot DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (pesanan_id) REFERENCES pesanan(id),
    FOREIGN KEY (menu_id) REFERENCES menu(id)
);

CREATE TABLE IF NOT EXISTS detail_pesanan_bahan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    detail_pesanan_id INT NOT NULL,
    bahan_id INT NULL,
    nama_bahan_snapshot VARCHAR(100) NOT NULL,
    jumlah_digunakan DECIMAL(12,3) NOT NULL,
    satuan_snapshot VARCHAR(20) NOT NULL,

    INDEX idx_detail_pesanan (detail_pesanan_id),

    FOREIGN KEY (detail_pesanan_id)
        REFERENCES detail_pesanan(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;