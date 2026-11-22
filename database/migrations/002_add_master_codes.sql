-- Migrasi 002: Menambahkan kode master jika belum tersedia

SET @db = DATABASE();

-- Kolom kode kategori
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE kategori_menu ADD COLUMN kode_kategori VARCHAR(20) NULL UNIQUE',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db
      AND TABLE_NAME = 'kategori_menu'
      AND COLUMN_NAME = 'kode_kategori'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Kolom kode bahan
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE bahan ADD COLUMN kode_bahan VARCHAR(20) NULL UNIQUE',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db
      AND TABLE_NAME = 'bahan'
      AND COLUMN_NAME = 'kode_bahan'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Kolom kode menu
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE menu ADD COLUMN kode_menu VARCHAR(20) NULL UNIQUE',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db
      AND TABLE_NAME = 'menu'
      AND COLUMN_NAME = 'kode_menu'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;