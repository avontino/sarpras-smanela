-- SMART Inventaris & Maintenance Sekolah (SIMS-001)
-- Skema Database MySQL / MariaDB untuk Cloud Shared Hosting
-- Import file ini terlebih dahulu di phpMyAdmin, lalu import seed_demo_mysql.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `school_configs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `school_name` VARCHAR(200) NOT NULL,
  `npsn` VARCHAR(30) DEFAULT '',
  `address` TEXT,
  `level` VARCHAR(30) DEFAULT 'SMA',
  `academic_year` VARCHAR(30) DEFAULT '2025/2026',
  `semester` VARCHAR(30) DEFAULT 'Ganjil',
  `principal_name` VARCHAR(150) DEFAULT '',
  `inventory_officer_name` VARCHAR(150) DEFAULT '',
  `start_date` DATE DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(30) NOT NULL DEFAULT 'staff',
  `unit_name` VARCHAR(100) DEFAULT '',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ref_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `group_type` VARCHAR(50) NOT NULL,
  `code` VARCHAR(50) DEFAULT '',
  `name` VARCHAR(150) NOT NULL,
  `status_aktif` VARCHAR(20) NOT NULL DEFAULT 'AKTIF',
  `notes` TEXT,
  INDEX `idx_ref_group` (`group_type`, `status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `vendors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `vendor_id` VARCHAR(40) NOT NULL UNIQUE,
  `nama_vendor` VARCHAR(150) NOT NULL,
  `jenis_layanan` VARCHAR(120) DEFAULT '',
  `kontak` VARCHAR(100) DEFAULT '',
  `alamat` TEXT,
  `pic_vendor` VARCHAR(120) DEFAULT '',
  `status_aktif` VARCHAR(20) NOT NULL DEFAULT 'AKTIF',
  `catatan` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `assets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `asset_id` VARCHAR(40) NOT NULL UNIQUE,
  `kode_inventaris` VARCHAR(60) DEFAULT '',
  `nama_barang` VARCHAR(200) NOT NULL,
  `kategori` VARCHAR(100) DEFAULT '',
  `merek` VARCHAR(100) DEFAULT '',
  `spesifikasi` TEXT,
  `nomor_seri` VARCHAR(100) DEFAULT '',
  `tanggal_perolehan` DATE DEFAULT NULL,
  `tahun_perolehan` INT DEFAULT NULL,
  `sumber_perolehan` VARCHAR(100) DEFAULT '',
  `sumber_dana` VARCHAR(100) DEFAULT '',
  `lokasi_awal` VARCHAR(150) DEFAULT '',
  `pic_awal` VARCHAR(150) DEFAULT '',
  `jumlah` INT NOT NULL DEFAULT 1,
  `satuan` VARCHAR(50) DEFAULT 'Unit',
  `nilai_perolehan` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `kondisi_awal` VARCHAR(50) DEFAULT 'BAIK',
  `usia_manfaat_tahun` INT DEFAULT 5,
  `referensi_dokumen` VARCHAR(255) DEFAULT '',
  `foto_path` VARCHAR(255) DEFAULT '',
  `lokasi_terkini` VARCHAR(150) DEFAULT '',
  `pic_terkini` VARCHAR(150) DEFAULT '',
  `kondisi_terkini` VARCHAR(50) DEFAULT 'BAIK',
  `status_operasional` VARCHAR(50) NOT NULL DEFAULT 'TERSEDIA',
  `bisa_dipinjam` VARCHAR(20) NOT NULL DEFAULT 'HARIAN',
  `tanggal_mt_berikutnya` DATE DEFAULT NULL,
  `status_mt` VARCHAR(40) DEFAULT '',
  `catatan` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_asset_status` (`status_operasional`),
  INDEX `idx_asset_lokasi` (`lokasi_terkini`),
  INDEX `idx_asset_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `inbounds` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `penerimaan_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_terima` DATE DEFAULT NULL,
  `nomor_dokumen` VARCHAR(100) DEFAULT '',
  `sumber_perolehan` VARCHAR(100) DEFAULT '',
  `sumber_dana` VARCHAR(100) DEFAULT '',
  `nama_barang` VARCHAR(200) NOT NULL,
  `kategori` VARCHAR(100) DEFAULT '',
  `merek_spesifikasi` TEXT,
  `jumlah` INT NOT NULL DEFAULT 1,
  `satuan` VARCHAR(50) DEFAULT 'Unit',
  `nilai_total` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `lokasi_awal` VARCHAR(150) DEFAULT '',
  `pic_penerima` VARCHAR(150) DEFAULT '',
  `status_verifikasi` VARCHAR(40) DEFAULT 'DRAFT',
  `asset_id_hasil` VARCHAR(40) DEFAULT '',
  `status_registrasi` VARCHAR(40) DEFAULT 'BELUM TERDAFTAR',
  `referensi_bukti` VARCHAR(255) DEFAULT '',
  `catatan` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mutations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `mutasi_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_mutasi` DATE NOT NULL,
  `asset_id` VARCHAR(40) NOT NULL,
  `lokasi_sebelum` VARCHAR(150) DEFAULT '',
  `lokasi_baru` VARCHAR(150) NOT NULL,
  `pic_sebelum` VARCHAR(150) DEFAULT '',
  `pic_baru` VARCHAR(150) DEFAULT '',
  `alasan_mutasi` TEXT,
  `nomor_ba` VARCHAR(100) DEFAULT '',
  `status_serah_terima` VARCHAR(50) DEFAULT 'SELESAI',
  `referensi_bukti` VARCHAR(255) DEFAULT '',
  `catatan` TEXT,
  INDEX `idx_mut_asset` (`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `loans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pinjam_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_pinjam` DATE NOT NULL,
  `asset_id` VARCHAR(40) NOT NULL,
  `nama_peminjam` VARCHAR(150) NOT NULL,
  `unit_peminjam` VARCHAR(120) DEFAULT '',
  `no_hp` VARCHAR(40) DEFAULT '',
  `tujuan` TEXT,
  `tanggal_rencana_kembali` DATE DEFAULT NULL,
  `tanggal_kembali_aktual` DATE DEFAULT NULL,
  `kondisi_saat_kembali` VARCHAR(50) DEFAULT '',
  `status_pinjam` VARCHAR(40) NOT NULL DEFAULT 'BELUM KEMBALI',
  `persetujuan_oleh` VARCHAR(150) DEFAULT '',
  `referensi_form` VARCHAR(255) DEFAULT '',
  `catatan` TEXT,
  INDEX `idx_loan_asset` (`asset_id`, `status_pinjam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `damages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kerusakan_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_lapor` DATE NOT NULL,
  `asset_id` VARCHAR(40) NOT NULL,
  `lokasi` VARCHAR(150) DEFAULT '',
  `pelapor` VARCHAR(150) NOT NULL,
  `jenis_kerusakan` VARCHAR(60) DEFAULT 'Fisik',
  `tingkat_kerusakan` VARCHAR(40) NOT NULL DEFAULT 'RUSAK RINGAN',
  `masih_bisa_dipakai` VARCHAR(10) DEFAULT 'YA',
  `deskripsi` TEXT,
  `referensi_foto` VARCHAR(255) DEFAULT '',
  `tindakan_diperlukan` TEXT,
  `pic_tindak_lanjut` VARCHAR(150) DEFAULT '',
  `target_selesai` DATE DEFAULT NULL,
  `status_tindak_lanjut` VARCHAR(40) NOT NULL DEFAULT 'OPEN',
  `tanggal_selesai` DATE DEFAULT NULL,
  `hasil_tindak_lanjut` TEXT,
  `catatan` TEXT,
  INDEX `idx_dmg_asset` (`asset_id`, `status_tindak_lanjut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `maintenance_schedules` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `jadwal_id` VARCHAR(40) NOT NULL UNIQUE,
  `asset_id` VARCHAR(40) NOT NULL,
  `jenis_maintenance` VARCHAR(100) DEFAULT 'Preventif',
  `interval_bulan` INT NOT NULL DEFAULT 6,
  `tanggal_mt_terakhir` DATE DEFAULT NULL,
  `tanggal_mt_berikutnya` DATE DEFAULT NULL,
  `pic` VARCHAR(150) DEFAULT '',
  `vendor_default` VARCHAR(150) DEFAULT '',
  `estimasi_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `status_jadwal` VARCHAR(40) DEFAULT 'TERJADWAL',
  `aktif` VARCHAR(10) NOT NULL DEFAULT 'YA',
  `catatan` TEXT,
  INDEX `idx_ms_asset` (`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `maintenance_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `maintenance_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_mt` DATE NOT NULL,
  `asset_id` VARCHAR(40) NOT NULL,
  `jenis_mt` VARCHAR(100) DEFAULT 'Preventif',
  `keluhan_temuan` TEXT,
  `tindakan` TEXT,
  `vendor_id` VARCHAR(40) DEFAULT '',
  `nama_vendor` VARCHAR(150) DEFAULT '',
  `pic` VARCHAR(150) DEFAULT '',
  `biaya_jasa` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `biaya_sparepart` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `biaya_total` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `asal_biaya` VARCHAR(60) DEFAULT '',
  `kondisi_setelah` VARCHAR(50) DEFAULT 'BAIK',
  `tanggal_selesai` DATE DEFAULT NULL,
  `status_pekerjaan` VARCHAR(40) NOT NULL DEFAULT 'SELESAI',
  `referensi_nota` VARCHAR(255) DEFAULT '',
  `catatan` TEXT,
  INDEX `idx_ml_asset` (`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `stock_opnames` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `opname_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_opname` DATE NOT NULL,
  `asset_id` VARCHAR(40) NOT NULL,
  `lokasi_sistem` VARCHAR(150) DEFAULT '',
  `lokasi_fisik` VARCHAR(150) DEFAULT '',
  `jumlah_sistem` INT NOT NULL DEFAULT 1,
  `jumlah_fisik` INT NOT NULL DEFAULT 1,
  `kondisi_fisik` VARCHAR(50) DEFAULT 'BAIK',
  `selisih_jumlah` INT NOT NULL DEFAULT 0,
  `status_temuan` VARCHAR(50) NOT NULL DEFAULT 'SESUAI',
  `tindak_lanjut` TEXT,
  `pic_tindak_lanjut` VARCHAR(150) DEFAULT '',
  `target_selesai` DATE DEFAULT NULL,
  `status_tindak_lanjut` VARCHAR(40) DEFAULT 'SELESAI',
  `pemeriksa` VARCHAR(150) DEFAULT '',
  `referensi_bukti` VARCHAR(255) DEFAULT '',
  `catatan` TEXT,
  INDEX `idx_op_asset` (`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `disposals` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usulan_hapus_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_usulan` DATE NOT NULL,
  `asset_id` VARCHAR(40) NOT NULL,
  `kondisi_terkini` VARCHAR(50) DEFAULT '',
  `alasan_usulan` TEXT,
  `estimasi_nilai_sisa` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `rekomendasi` VARCHAR(120) DEFAULT '',
  `status_persetujuan` VARCHAR(40) NOT NULL DEFAULT 'DIAJUKAN',
  `tanggal_keputusan` DATE DEFAULT NULL,
  `nomor_dokumen_internal` VARCHAR(100) DEFAULT '',
  `status_eksekusi` VARCHAR(40) DEFAULT 'BELUM',
  `tanggal_eksekusi` DATE DEFAULT NULL,
  `referensi_bukti` VARCHAR(255) DEFAULT '',
  `catatan` TEXT,
  INDEX `idx_disp_asset` (`asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `procurement_plans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kebutuhan_id` VARCHAR(40) NOT NULL UNIQUE,
  `tanggal_usulan` DATE NOT NULL,
  `unit_pengusul` VARCHAR(120) DEFAULT '',
  `nama_barang` VARCHAR(200) NOT NULL,
  `kategori` VARCHAR(100) DEFAULT '',
  `jenis_kebutuhan` VARCHAR(60) DEFAULT 'BARU',
  `asset_id_diganti` VARCHAR(40) DEFAULT '',
  `jumlah_saat_ini` INT NOT NULL DEFAULT 0,
  `jumlah_ideal` INT NOT NULL DEFAULT 1,
  `kekurangan` INT NOT NULL DEFAULT 1,
  `jumlah_diusulkan` INT NOT NULL DEFAULT 1,
  `estimasi_harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `estimasi_total` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `prioritas` VARCHAR(30) NOT NULL DEFAULT 'MENENGAH',
  `alasan` TEXT,
  `target_periode` VARCHAR(60) DEFAULT '',
  `sumber_dana_rencana` VARCHAR(100) DEFAULT '',
  `status_persetujuan` VARCHAR(40) NOT NULL DEFAULT 'DIAJUKAN',
  `catatan` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

SET FOREIGN_KEY_CHECKS = 1;
