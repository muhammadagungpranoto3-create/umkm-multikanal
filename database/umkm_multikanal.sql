-- =====================================================================
-- Database UMKM Multikanal  |  MySQL 5.7+ / MariaDB 10.3+  |  phpMyAdmin
-- Cara impor: phpMyAdmin > tab Impor > pilih file ini > Kirim
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS umkm_multikanal
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE umkm_multikanal;

DROP VIEW IF EXISTS v_stok_menipis, v_rekap_penjualan_kanal, v_laba_rugi_bulanan, v_mutasi_stok;
DROP TABLE IF EXISTS log_cadangan, jadwal_cadangan, biaya_operasional, mutasi_stok,
  penjualan_detail, penjualan, pelanggan, barang, kanal, pengguna, hak_akses, peran;

-- ---------------------------------------------------------------------
-- 5. Hak akses (5.1, 5.2) dan pencadangan (5.3, 5.4)
-- ---------------------------------------------------------------------
CREATE TABLE peran (
  id_peran   TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_peran VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE hak_akses (
  id_peran TINYINT UNSIGNED NOT NULL,
  modul    ENUM('stok','penjualan','pelanggan','laporan','akses') NOT NULL,
  PRIMARY KEY (id_peran, modul),
  FOREIGN KEY (id_peran) REFERENCES peran(id_peran) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengguna (
  id_pengguna   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(40)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,           -- simpan hasil password_hash() PHP
  id_peran      TINYINT UNSIGNED NOT NULL,
  aktif         TINYINT(1) NOT NULL DEFAULT 1,
  terakhir_masuk DATETIME NULL,
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_peran) REFERENCES peran(id_peran)
) ENGINE=InnoDB;

CREATE TABLE jadwal_cadangan (
  id_jadwal  TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  frekuensi  ENUM('Harian','Mingguan','Bulanan') NOT NULL DEFAULT 'Harian',
  jam        TIME NOT NULL DEFAULT '23:00:00',
  terakhir_dijalankan DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE log_cadangan (
  id_cadangan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  waktu       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  jenis       ENUM('Manual','Otomatis') NOT NULL,
  nama_file   VARCHAR(255) NOT NULL,
  ukuran_kb   INT UNSIGNED NULL,
  status      ENUM('Berhasil','Gagal') NOT NULL DEFAULT 'Berhasil',
  dipulihkan_pada DATETIME NULL,                  -- diisi saat restore (5.4)
  id_pengguna INT UNSIGNED NULL,
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 1. Stok barang
-- ---------------------------------------------------------------------
CREATE TABLE barang (
  kode_sku     VARCHAR(30)  PRIMARY KEY,
  nama_barang  VARCHAR(120) NOT NULL,
  kategori     VARCHAR(60)  NULL,
  harga_beli   DECIMAL(14,2) NOT NULL DEFAULT 0,
  harga_jual   DECIMAL(14,2) NOT NULL DEFAULT 0,
  stok         INT NOT NULL DEFAULT 0,
  ambang_batas INT NOT NULL DEFAULT 5,
  dibuat_pada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_barang_nama (nama_barang),
  INDEX idx_barang_kategori (kategori),
  CHECK (stok >= 0)
) ENGINE=InnoDB;

CREATE TABLE mutasi_stok (
  id_mutasi   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tanggal     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  kode_sku    VARCHAR(30) NOT NULL,
  jenis       ENUM('masuk','jual','retur','opname') NOT NULL,
  jumlah      INT NOT NULL,                       -- negatif = keluar
  referensi   VARCHAR(40) NULL,                   -- mis. TRX-0001
  catatan     VARCHAR(255) NULL,
  id_pengguna INT UNSIGNED NULL,
  INDEX idx_mutasi_tgl (tanggal),
  INDEX idx_mutasi_sku (kode_sku),
  FOREIGN KEY (kode_sku) REFERENCES barang(kode_sku) ON UPDATE CASCADE,
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Pelanggan dan kanal
-- ---------------------------------------------------------------------
CREATE TABLE kanal (
  id_kanal   TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_kanal VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
  id_pelanggan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama         VARCHAR(100) NOT NULL,
  no_hp        VARCHAR(25)  NOT NULL UNIQUE,
  email        VARCHAR(120) NULL,
  id_kanal     TINYINT UNSIGNED NULL,
  alamat       VARCHAR(255) NULL,
  status       ENUM('Aktif','Anonim') NOT NULL DEFAULT 'Aktif',
  dibuat_pada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_pada  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_pelanggan_nama (nama),
  FOREIGN KEY (id_kanal) REFERENCES kanal(id_kanal) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. Penjualan multikanal
-- ---------------------------------------------------------------------
CREATE TABLE penjualan (
  id_penjualan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   -- no. transaksi: TRX-<id 4 digit>
  tanggal      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_kanal     TINYINT UNSIGNED NOT NULL,
  id_pelanggan INT UNSIGNED NULL,                          -- NULL = pelanggan umum
  no_pesanan_eksternal VARCHAR(60) NULL,                   -- no. pesanan marketplace
  total        DECIMAL(14,2) NOT NULL DEFAULT 0,           -- diisi trigger dari detail
  hpp          DECIMAL(14,2) NOT NULL DEFAULT 0,
  status       ENUM('Selesai','Retur','Batal') NOT NULL DEFAULT 'Selesai',
  alasan       VARCHAR(255) NULL,
  id_pengguna  INT UNSIGNED NULL,
  INDEX idx_penjualan_tgl (tanggal),
  INDEX idx_penjualan_status (status),
  FOREIGN KEY (id_kanal) REFERENCES kanal(id_kanal),
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON DELETE SET NULL,
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE penjualan_detail (
  id_detail    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_penjualan INT UNSIGNED NOT NULL,
  kode_sku     VARCHAR(30)  NOT NULL,
  jumlah       INT NOT NULL,
  harga_jual   DECIMAL(14,2) NOT NULL,             -- harga saat transaksi
  harga_beli   DECIMAL(14,2) NOT NULL,             -- untuk hitung HPP
  UNIQUE KEY uq_detail (id_penjualan, kode_sku),
  FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE CASCADE,
  FOREIGN KEY (kode_sku) REFERENCES barang(kode_sku) ON UPDATE CASCADE,
  CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. Biaya operasional (untuk laba-rugi)
-- ---------------------------------------------------------------------
CREATE TABLE biaya_operasional (
  id_biaya   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tanggal    DATE NOT NULL,
  keterangan VARCHAR(150) NOT NULL,
  jumlah     DECIMAL(14,2) NOT NULL,
  INDEX idx_biaya_tgl (tanggal)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- Trigger dan prosedur (fitur 1.2, 1.4, 2.2, 2.3, 2.5, 3.4)
-- =====================================================================
DELIMITER $$

-- 2.2 Verifikasi ketersediaan stok sebelum detail disimpan
CREATE TRIGGER trg_detail_bi BEFORE INSERT ON penjualan_detail
FOR EACH ROW
BEGIN
  DECLARE v_stok INT;
  SELECT stok INTO v_stok FROM barang WHERE kode_sku = NEW.kode_sku FOR UPDATE;
  IF v_stok IS NULL OR v_stok < NEW.jumlah THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok tidak mencukupi';
  END IF;
END$$

-- 2.3 Kurangi stok, catat mutasi, dan hitung total / HPP transaksi
CREATE TRIGGER trg_detail_ai AFTER INSERT ON penjualan_detail
FOR EACH ROW
BEGIN
  UPDATE barang SET stok = stok - NEW.jumlah WHERE kode_sku = NEW.kode_sku;
  INSERT INTO mutasi_stok (kode_sku, jenis, jumlah, referensi)
    VALUES (NEW.kode_sku, 'jual', -NEW.jumlah, CONCAT('TRX-', LPAD(NEW.id_penjualan, 4, '0')));
  UPDATE penjualan
     SET total = total + NEW.jumlah * NEW.harga_jual,
         hpp   = hpp   + NEW.jumlah * NEW.harga_beli
   WHERE id_penjualan = NEW.id_penjualan;
END$$

-- 2.5 Retur atau batal: stok kembali otomatis saat status berubah dari Selesai
CREATE TRIGGER trg_penjualan_au AFTER UPDATE ON penjualan
FOR EACH ROW
BEGIN
  IF OLD.status = 'Selesai' AND NEW.status IN ('Retur','Batal') THEN
    UPDATE barang b
      JOIN penjualan_detail d ON d.kode_sku = b.kode_sku
       SET b.stok = b.stok + d.jumlah
     WHERE d.id_penjualan = NEW.id_penjualan;
    INSERT INTO mutasi_stok (kode_sku, jenis, jumlah, referensi, catatan)
      SELECT kode_sku, 'retur', jumlah, CONCAT('TRX-', LPAD(NEW.id_penjualan, 4, '0')), NEW.alasan
        FROM penjualan_detail WHERE id_penjualan = NEW.id_penjualan;
  END IF;
END$$

-- 1.2 Stok masuk
CREATE PROCEDURE sp_stok_masuk (IN p_sku VARCHAR(30), IN p_qty INT, IN p_catatan VARCHAR(255), IN p_user INT UNSIGNED)
BEGIN
  IF p_qty < 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah masuk harus lebih dari 0';
  END IF;
  UPDATE barang SET stok = stok + p_qty WHERE kode_sku = p_sku;
  INSERT INTO mutasi_stok (kode_sku, jenis, jumlah, catatan, id_pengguna)
    VALUES (p_sku, 'masuk', p_qty, p_catatan, p_user);
END$$

-- 1.4 Stock opname: set stok sesuai hitungan fisik, selisih dicatat
CREATE PROCEDURE sp_opname (IN p_sku VARCHAR(30), IN p_fisik INT, IN p_alasan VARCHAR(255), IN p_user INT UNSIGNED)
BEGIN
  DECLARE v_selisih INT;
  SELECT p_fisik - stok INTO v_selisih FROM barang WHERE kode_sku = p_sku FOR UPDATE;
  UPDATE barang SET stok = p_fisik WHERE kode_sku = p_sku;
  INSERT INTO mutasi_stok (kode_sku, jenis, jumlah, catatan, id_pengguna)
    VALUES (p_sku, 'opname', v_selisih, COALESCE(p_alasan, 'Stock opname'), p_user);
END$$

-- 3.4 Hapus penuh bila belum ada transaksi, anonimkan bila sudah ada
CREATE PROCEDURE sp_hapus_pelanggan (IN p_id INT UNSIGNED)
BEGIN
  IF EXISTS (SELECT 1 FROM penjualan WHERE id_pelanggan = p_id) THEN
    UPDATE pelanggan
       SET nama = 'Anonim', no_hp = CONCAT('-', id_pelanggan), email = NULL, alamat = NULL, status = 'Anonim'
     WHERE id_pelanggan = p_id;
  ELSE
    DELETE FROM pelanggan WHERE id_pelanggan = p_id;
  END IF;
END$$

DELIMITER ;

-- =====================================================================
-- View laporan (1.3, 4.1, 4.2, 4.3)
-- =====================================================================
CREATE VIEW v_stok_menipis AS
  SELECT kode_sku, nama_barang, kategori, stok, ambang_batas
    FROM barang WHERE stok <= ambang_batas;

CREATE VIEW v_rekap_penjualan_kanal AS
  SELECT DATE_FORMAT(p.tanggal, '%Y-%m') AS periode, k.nama_kanal,
         COUNT(*) AS jumlah_transaksi, SUM(p.total) AS omzet
    FROM penjualan p JOIN kanal k ON k.id_kanal = p.id_kanal
   WHERE p.status = 'Selesai'
   GROUP BY DATE_FORMAT(p.tanggal, '%Y-%m'), k.nama_kanal;

CREATE VIEW v_laba_rugi_bulanan AS
  SELECT p.periode, p.omzet, p.hpp, p.omzet - p.hpp AS laba_kotor,
         COALESCE(b.biaya, 0) AS biaya_operasional,
         p.omzet - p.hpp - COALESCE(b.biaya, 0) AS laba_bersih
    FROM (SELECT DATE_FORMAT(tanggal, '%Y-%m') AS periode, SUM(total) AS omzet, SUM(hpp) AS hpp
            FROM penjualan WHERE status = 'Selesai' GROUP BY DATE_FORMAT(tanggal, '%Y-%m')) p
    LEFT JOIN (SELECT DATE_FORMAT(tanggal, '%Y-%m') AS periode, SUM(jumlah) AS biaya
                 FROM biaya_operasional GROUP BY DATE_FORMAT(tanggal, '%Y-%m')) b
           ON b.periode = p.periode;

CREATE VIEW v_mutasi_stok AS
  SELECT DATE_FORMAT(m.tanggal, '%Y-%m') AS periode, m.kode_sku, b.nama_barang,
         SUM(CASE WHEN m.jenis = 'masuk'  THEN m.jumlah ELSE 0 END) AS masuk,
         -SUM(CASE WHEN m.jenis = 'jual'   THEN m.jumlah ELSE 0 END) AS terjual,
         SUM(CASE WHEN m.jenis = 'retur'  THEN m.jumlah ELSE 0 END) AS retur,
         SUM(CASE WHEN m.jenis = 'opname' THEN m.jumlah ELSE 0 END) AS koreksi,
         b.stok AS stok_sekarang
    FROM mutasi_stok m JOIN barang b ON b.kode_sku = m.kode_sku
   GROUP BY DATE_FORMAT(m.tanggal, '%Y-%m'), m.kode_sku, b.nama_barang, b.stok;

-- =====================================================================
-- Data awal
-- =====================================================================
INSERT INTO peran (nama_peran) VALUES ('Pemilik'), ('Admin gudang'), ('Kasir');
INSERT INTO hak_akses (id_peran, modul) VALUES
  (1,'stok'),(1,'penjualan'),(1,'pelanggan'),(1,'laporan'),(1,'akses'),
  (2,'stok'),(2,'laporan'),
  (3,'penjualan'),(3,'pelanggan');

INSERT INTO kanal (nama_kanal) VALUES
  ('Toko fisik'),('WhatsApp'),('Instagram'),('Shopee'),('Tokopedia'),('TikTok Shop'),('Website');

-- Kata sandi awal: admin123 (SHA-256). WAJIB diganti. Di aplikasi PHP, simpan dengan
-- password_hash() dan periksa dengan password_verify().
INSERT INTO pengguna (username, password_hash, id_peran)
  VALUES ('admin', SHA2('admin123', 256), 1);

INSERT INTO jadwal_cadangan (frekuensi, jam) VALUES ('Harian', '23:00:00');

-- Contoh data (boleh dihapus)
INSERT INTO barang (kode_sku, nama_barang, kategori, harga_beli, harga_jual, stok, ambang_batas) VALUES
  ('BRG-001', 'Kopi Bubuk 250 g', 'Minuman', 22000, 35000, 40, 10),
  ('BRG-002', 'Teh Melati 100 g',  'Minuman', 9000,  15000, 8,  10),
  ('BRG-003', 'Keripik Singkong',  'Makanan', 7000,  12000, 60, 15);
INSERT INTO mutasi_stok (kode_sku, jenis, jumlah, catatan)
  SELECT kode_sku, 'masuk', stok, 'Stok awal' FROM barang;

INSERT INTO pelanggan (nama, no_hp, email, id_kanal, alamat) VALUES
  ('Sari Wulandari', '081200000001', 'sari@example.com', 2, 'Pekanbaru');

-- =====================================================================
-- Contoh pemakaian
-- =====================================================================
-- Stok masuk      : CALL sp_stok_masuk('BRG-002', 20, 'Pemasok A', 1);
-- Stock opname    : CALL sp_opname('BRG-001', 38, 'Rusak 2 pcs', 1);
-- Transaksi baru  : INSERT INTO penjualan (id_kanal, id_pelanggan, id_pengguna) VALUES (2, 1, 1);
--                   INSERT INTO penjualan_detail (id_penjualan, kode_sku, jumlah, harga_jual, harga_beli)
--                     SELECT LAST_INSERT_ID(), kode_sku, 2, harga_jual, harga_beli FROM barang WHERE kode_sku = 'BRG-001';
-- Retur / batal   : UPDATE penjualan SET status = 'Retur', alasan = 'Barang rusak' WHERE id_penjualan = 1;
-- Hapus pelanggan : CALL sp_hapus_pelanggan(1);
-- Laporan         : SELECT * FROM v_laba_rugi_bulanan;  SELECT * FROM v_stok_menipis;
