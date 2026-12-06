-- Migrasi Tambahan Revisi Voice Note (Aman dijalankan di MySQL Hostinger)
-- Menambahkan:
-- 1. Kolom bisa_dipinjam pada tabel assets
-- 2. Kolom no_hp pada tabel loans
-- 3. Tabel room_loans (Peminjaman Ruangan)
-- 4. Tabel consumables & consumable_logs (Barang Habis Pakai kode HBS)

ALTER TABLE `assets` ADD COLUMN `bisa_dipinjam` VARCHAR(20) NOT NULL DEFAULT 'HARIAN' AFTER `status_operasional`;
ALTER TABLE `loans` ADD COLUMN `no_hp` VARCHAR(40) DEFAULT '' AFTER `unit_peminjam`;

CREATE TABLE IF NOT EXISTS `room_loans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pinjam_ruang_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_pinjam` DATE NOT NULL,
  `ruangan` VARCHAR(150) NOT NULL,
  `nama_peminjam` VARCHAR(150) NOT NULL,
  `unit_peminjam` VARCHAR(120) DEFAULT '',
  `no_hp` VARCHAR(40) DEFAULT '',
  `jam_mulai` VARCHAR(10) DEFAULT '07:00',
  `jam_selesai` VARCHAR(10) DEFAULT '15:00',
  `tujuan` TEXT,
  `status_pinjam` VARCHAR(40) NOT NULL DEFAULT 'DIPINJAM',
  `tanggal_selesai` DATE DEFAULT NULL,
  `persetujuan_oleh` VARCHAR(150) DEFAULT '',
  `catatan` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_room_loan_status` (`status_pinjam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `consumables` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `hbs_id` VARCHAR(40) NOT NULL UNIQUE,
  `nama_barang` VARCHAR(200) NOT NULL,
  `kategori` VARCHAR(100) DEFAULT 'ATK / Habis Pakai',
  `satuan` VARCHAR(50) DEFAULT 'Pcs',
  `stok_saat_ini` INT NOT NULL DEFAULT 0,
  `stok_minimum` INT NOT NULL DEFAULT 5,
  `lokasi_simpan` VARCHAR(150) DEFAULT 'Gudang Sarpras',
  `catatan` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `consumable_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `transaksi_id` VARCHAR(40) NOT NULL UNIQUE,
  `hbs_id` VARCHAR(40) NOT NULL,
  `tipe` VARCHAR(20) NOT NULL,
  `tanggal` DATE NOT NULL,
  `jumlah` INT NOT NULL DEFAULT 1,
  `sumber_dana` VARCHAR(100) DEFAULT '',
  `penerima_pemakai` VARCHAR(150) DEFAULT '',
  `kategori_pemakai` VARCHAR(50) DEFAULT '',
  `unit_pemakai` VARCHAR(120) DEFAULT '',
  `keperluan` TEXT,
  `catatan` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_hbs_log` (`hbs_id`, `tipe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
