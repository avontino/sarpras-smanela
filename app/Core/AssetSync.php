<?php

class AssetSync
{
    /**
     * Generate kode transaksi berikutnya, contoh: AST-2026-0043 atau PJ-2026-001
     */
    public static function nextCode($table, $column, $prefix, $digits = 3)
    {
        $db = Database::getInstance();
        $year = date('Y');
        $like = $prefix . '-' . $year . '-%';
        $row = $db->fetch(
            "SELECT {$column} AS code FROM {$table} WHERE {$column} LIKE ? ORDER BY {$column} DESC LIMIT 1",
            [$like]
        );
        $nextNum = 1;
        if ($row && !empty($row['code'])) {
            $parts = explode('-', $row['code']);
            $last = end($parts);
            if (is_numeric($last)) {
                $nextNum = (int)$last + 1;
            }
        }
        return $prefix . '-' . $year . '-' . str_pad((string)$nextNum, $digits, '0', STR_PAD_LEFT);
    }

    /**
     * Sinkronisasi lokasi_terkini, pic_terkini, kondisi_terkini, status_operasional, dan jadwal MT pada tabel assets
     */
    public static function syncAsset($assetId)
    {
        $db = Database::getInstance();
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$assetId]);
        if (!$asset) {
            return;
        }

        // 1. Lokasi & PIC Terkini dari mutasi terakhir
        $lastMut = $db->fetch(
            "SELECT lokasi_baru, pic_baru FROM mutations WHERE asset_id = ? ORDER BY tanggal_mutasi DESC, id DESC LIMIT 1",
            [$assetId]
        );
        $lokasiTerkini = $lastMut && !empty($lastMut['lokasi_baru']) ? $lastMut['lokasi_baru'] : $asset['lokasi_awal'];
        $picTerkini = $lastMut && !empty($lastMut['pic_baru']) ? $lastMut['pic_baru'] : $asset['pic_awal'];

        // 2. Kondisi Terkini: bandingkan tanggal opname terbaru vs riwayat MT selesai terbaru
        $lastOp = $db->fetch(
            "SELECT tanggal_opname AS tgl, kondisi_fisik AS kond FROM stock_opnames WHERE asset_id = ? AND kondisi_fisik <> '' AND kondisi_fisik <> 'TIDAK DITEMUKAN' ORDER BY tanggal_opname DESC, id DESC LIMIT 1",
            [$assetId]
        );
        $lastMt = $db->fetch(
            "SELECT tanggal_mt AS tgl, kondisi_setelah AS kond FROM maintenance_logs WHERE asset_id = ? AND status_pekerjaan = 'SELESAI' AND kondisi_setelah <> '' ORDER BY tanggal_mt DESC, id DESC LIMIT 1",
            [$assetId]
        );
        $kondisiTerkini = $asset['kondisi_awal'];
        if ($lastOp && $lastMt) {
            $kondisiTerkini = ($lastOp['tgl'] >= $lastMt['tgl']) ? $lastOp['kond'] : $lastMt['kond'];
        } elseif ($lastOp) {
            $kondisiTerkini = $lastOp['kond'];
        } elseif ($lastMt) {
            $kondisiTerkini = $lastMt['kond'];
        }

        // 3. Status Operasional (6-Tier Priority Rules sesuai dependency_map.json)
        $statusOp = 'TERSEDIA';

        $disposalDone = $db->fetch(
            "SELECT id FROM disposals WHERE asset_id = ? AND status_persetujuan = 'DISETUJUI' AND status_eksekusi = 'SELESAI' LIMIT 1",
            [$assetId]
        );
        if ($disposalDone) {
            $statusOp = 'DIHAPUS';
        } else {
            $disposalPending = $db->fetch(
                "SELECT id FROM disposals WHERE asset_id = ? AND status_persetujuan IN ('DRAFT','DIAJUKAN','DISETUJUI') AND status_eksekusi <> 'SELESAI' LIMIT 1",
                [$assetId]
            );
            if ($disposalPending) {
                $statusOp = 'DIUSULKAN HAPUS';
            } else {
                $activeLoan = $db->fetch(
                    "SELECT id FROM loans WHERE asset_id = ? AND (tanggal_kembali_aktual IS NULL OR tanggal_kembali_aktual = '') LIMIT 1",
                    [$assetId]
                );
                if ($activeLoan) {
                    $statusOp = 'DIPINJAM';
                } else {
                    $inRepairDmg = $db->fetch(
                        "SELECT id FROM damages WHERE asset_id = ? AND status_tindak_lanjut = 'DIPROSES' LIMIT 1",
                        [$assetId]
                    );
                    $inRepairMt = $db->fetch(
                        "SELECT id FROM maintenance_logs WHERE asset_id = ? AND status_pekerjaan = 'DIPROSES' LIMIT 1",
                        [$assetId]
                    );
                    if ($inRepairDmg || $inRepairMt) {
                        $statusOp = 'DALAM PERBAIKAN';
                    } elseif (strtoupper($kondisiTerkini) === 'RUSAK BERAT') {
                        $statusOp = 'TIDAK LAYAK';
                    }
                }
            }
        }

        // 4. Jadwal Maintenance berikutnya
        $sched = $db->fetch(
            "SELECT * FROM maintenance_schedules WHERE asset_id = ? AND aktif = 'YA' ORDER BY id DESC LIMIT 1",
            [$assetId]
        );
        $nextMtDate = $asset['tanggal_mt_berikutnya'];
        $statusMt = $asset['status_mt'];
        if ($sched) {
            $basis = $sched['tanggal_mt_terakhir'];
            if ($lastMt && (!$basis || $lastMt['tgl'] > $basis)) {
                $basis = $lastMt['tgl'];
            }
            if ($basis && (int)$sched['interval_bulan'] > 0) {
                $dt = new DateTime($basis);
                $dt->modify('+' . (int)$sched['interval_bulan'] . ' months');
                $nextMtDate = $dt->format('Y-m-d');
                $today = new DateTime(date('Y-m-d'));
                $diffDays = (int)$today->diff($dt)->format('%r%a');
                if ($diffDays < 0) {
                    $statusMt = 'TERLAMBAT';
                } elseif ($diffDays <= 30) {
                    $statusMt = 'H-30';
                } else {
                    $statusMt = 'TERJADWAL';
                }
                $db->execute(
                    "UPDATE maintenance_schedules SET tanggal_mt_terakhir = ?, tanggal_mt_berikutnya = ?, status_jadwal = ? WHERE id = ?",
                    [$basis, $nextMtDate, $statusMt, $sched['id']]
                );
            }
        }

        $db->execute(
            "UPDATE assets SET lokasi_terkini = ?, pic_terkini = ?, kondisi_terkini = ?, status_operasional = ?, tanggal_mt_berikutnya = ?, status_mt = ? WHERE asset_id = ?",
            [$lokasiTerkini, $picTerkini, $kondisiTerkini, $statusOp, $nextMtDate ?: null, $statusMt ?: '', $assetId]
        );
    }

    /**
     * Perbarui status_pinjam TERLAMBAT untuk pinjaman aktif yang melewati tanggal rencana kembali
     */
    public static function refreshLoanStatuses()
    {
        $db = Database::getInstance();
        $today = date('Y-m-d');
        $db->execute(
            "UPDATE loans SET status_pinjam = 'TERLAMBAT' WHERE (tanggal_kembali_aktual IS NULL OR tanggal_kembali_aktual = '') AND tanggal_rencana_kembali IS NOT NULL AND tanggal_rencana_kembali <> '' AND tanggal_rencana_kembali < ?",
            [$today]
        );
    }

    /**
     * Helper upload foto/bukti
     */
    public static function handleUpload($fileKey, $prefix = 'bukti')
    {
        if (empty($_FILES[$fileKey]['name']) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            return '';
        }
        $config = require __DIR__ . '/../../config/config.php';
        $dir = $config['upload_dir'];
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        if (!in_array($ext, $allowed, true)) {
            return '';
        }
        $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $dir . $filename)) {
            return 'assets/uploads/' . $filename;
        }
        return '';
    }

    /**
     * Pastikan kolom & tabel tambahan (revisi Peminjaman Ruang, HBS, No HP, Bisa Dipinjam) tersedia
     */
    public static function ensureExtendedSchema()
    {
        if (!empty($_SESSION['schema_v2_ok'])) {
            return;
        }
        $db = Database::getInstance();
        $isMysql = ($db->driver() === 'mysql');
        $pkDef = $isMysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $tsDef = $isMysql ? 'DATETIME DEFAULT CURRENT_TIMESTAMP' : 'DATETIME DEFAULT CURRENT_TIMESTAMP';

        $tryAlter = [
            "ALTER TABLE assets ADD COLUMN bisa_dipinjam VARCHAR(20) NOT NULL DEFAULT 'HARIAN'",
            "ALTER TABLE loans ADD COLUMN no_hp VARCHAR(40) DEFAULT ''",
            "ALTER TABLE maintenance_logs ADD COLUMN pic VARCHAR(150) DEFAULT ''",
            "ALTER TABLE maintenance_logs ADD COLUMN asal_biaya VARCHAR(60) DEFAULT ''",
        ];
        foreach ($tryAlter as $sql) {
            try {
                $db->execute($sql);
            } catch (Exception $e) {
                // Kolom sudah ada
            }
        }

        $db->execute("CREATE TABLE IF NOT EXISTS room_loans (
            id {$pkDef},
            pinjam_ruang_id VARCHAR(40) NOT NULL UNIQUE,
            tanggal_pinjam DATE NOT NULL,
            ruangan VARCHAR(150) NOT NULL,
            nama_peminjam VARCHAR(150) NOT NULL,
            unit_peminjam VARCHAR(120) DEFAULT '',
            no_hp VARCHAR(40) DEFAULT '',
            jam_mulai VARCHAR(10) DEFAULT '07:00',
            jam_selesai VARCHAR(10) DEFAULT '15:00',
            tujuan TEXT,
            status_pinjam VARCHAR(40) NOT NULL DEFAULT 'DIPINJAM',
            tanggal_selesai DATE DEFAULT NULL,
            persetujuan_oleh VARCHAR(150) DEFAULT '',
            catatan TEXT,
            created_at {$tsDef}
        )");

        $db->execute("CREATE TABLE IF NOT EXISTS consumables (
            id {$pkDef},
            hbs_id VARCHAR(40) NOT NULL UNIQUE,
            nama_barang VARCHAR(200) NOT NULL,
            kategori VARCHAR(100) DEFAULT 'ATK / Habis Pakai',
            satuan VARCHAR(50) DEFAULT 'Pcs',
            stok_saat_ini INT NOT NULL DEFAULT 0,
            stok_minimum INT NOT NULL DEFAULT 5,
            lokasi_simpan VARCHAR(150) DEFAULT 'Gudang Sarpras',
            catatan TEXT,
            created_at {$tsDef}
        )");

        $db->execute("CREATE TABLE IF NOT EXISTS consumable_logs (
            id {$pkDef},
            transaksi_id VARCHAR(40) NOT NULL UNIQUE,
            hbs_id VARCHAR(40) NOT NULL,
            tipe VARCHAR(20) NOT NULL,
            tanggal DATE NOT NULL,
            jumlah INT NOT NULL DEFAULT 1,
            sumber_dana VARCHAR(100) DEFAULT '',
            penerima_pemakai VARCHAR(150) DEFAULT '',
            kategori_pemakai VARCHAR(50) DEFAULT '',
            unit_pemakai VARCHAR(120) DEFAULT '',
            keperluan TEXT,
            catatan TEXT,
            created_at {$tsDef}
        )");

        // Pastikan kelas SMANELA (X1-12, XI1-12, XII1-12) tersedia & hapus kelas SMP demo
        self::ensureSmanelaClasses($db);
        self::ensureKodeInventaris($db);
        self::ensureSmanelaRooms($db);

        $_SESSION['schema_v2_ok'] = true;
    }

    public static function ensureSmanelaRooms($db = null)
    {
        if ($db === null) {
            $db = Database::getInstance();
        }
        $hasNew = $db->fetch("SELECT id FROM ref_items WHERE group_type = 'RUANGAN' AND name = 'Kebun SIKAP Lantai IV' LIMIT 1");
        if ($hasNew) {
            return;
        }
        $toDelete = ['Lab IPS', 'Lab Komputer', 'Laboratorium Komputer', 'Ruang Ibadah', 'Lapangan Olahraga'];
        foreach ($toDelete as $rm) {
            $db->execute("DELETE FROM ref_items WHERE group_type = 'RUANGAN' AND name = ?", [$rm]);
        }
        $toAdd = [
            'Pos Keamanan', 'Ruang Lobby', 'Ruang Piket', 'Ruang OB/CS',
            'Gudang Sarpras A', 'Gudang Sarpras B', 'Gudang Sarpras C',
            'Gudang Perpustakaan', 'Gudang TU', 'Gudang Olahraga',
            'Toilet Siswa', 'Toilet Siswi', 'Toilet Guru/Karyawan/Tamu',
            'Parkir Guru/Karyawan/Tamu', 'Ruang Server', 'Ruang Branding',
            'Ruang Seni', 'Ruang Budaya', 'Ruang Puspita', 'Ruang MPK',
            'Ruang Musik', 'Ruang Karawitan', 'Masjid Utama', 'Masjid Lama',
            'Ruang Kristen/Serbaguna', 'Ruang Katolik/Hindu', 'Ruang Auditorium',
            'Koperasi Siswa', 'Koperasi Guru', 'Dapur Karyawan', 'Dapur Guru',
            'Lab. Komputer 1/Bahasa', 'Lab. Komputer 2-3', 'Lab. Komputer 4-5', 'Lab. Komputer 6',
            'Lab. Biologi', 'Lab. Fisika', 'Lab. Kimia', 'Kebun SIKAP Lantai IV',
            'Ruang Korlakbid', 'Ruang Waka. Kurikulum', 'Lapangan Voli', 'Lapangan Basket',
        ];
        $idx = 1;
        foreach ($toAdd as $rm) {
            $exists = $db->fetch("SELECT id FROM ref_items WHERE group_type = 'RUANGAN' AND name = ? LIMIT 1", [$rm]);
            if (!$exists) {
                $code = 'RGS' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
                $db->execute("INSERT INTO ref_items (group_type, code, name, status_aktif, notes) VALUES ('RUANGAN', ?, ?, 'AKTIF', 'Ruang SMANELA')", [$code, $rm]);
            }
            $idx++;
        }
    }

    public static function ensureKodeInventaris($db = null)
    {
        if ($db === null) {
            $db = Database::getInstance();
        }
        $has = $db->fetch("SELECT id FROM ref_items WHERE group_type = 'KODE_INVENTARIS' LIMIT 1");
        if ($has) {
            return;
        }
        $items = [
            ['KI01', 'SAR-Alat'],
            ['KI02', 'SAR-Bahan'],
            ['KI03', 'SAR-Perlengkapan'],
            ['KI04', 'PRAS-Lahan'],
            ['KI05', 'PRAS-Bangunan'],
        ];
        foreach ($items as $it) {
            $db->execute("INSERT INTO ref_items (group_type, code, name, status_aktif, notes) VALUES ('KODE_INVENTARIS', ?, ?, 'AKTIF', 'Kode Inventaris SMANELA')", [$it[0], $it[1]]);
        }
    }

    public static function ensureSmanelaClasses($db = null)
    {
        if ($db === null) {
            $db = Database::getInstance();
        }
        $hasX1 = $db->fetch("SELECT id FROM ref_items WHERE group_type = 'KELAS' AND name = 'X1' LIMIT 1");
        if ($hasX1) {
            return;
        }
        // Hapus sisa kelas SMP dari data demo
        $db->execute("DELETE FROM ref_items WHERE group_type = 'RUANGAN' AND name IN ('Ruang Kelas 7A','Ruang Kelas 7B','Ruang Kelas 8A','Ruang Kelas 8B','Ruang Kelas 9A','Ruang Kelas 9B')");

        $tingkat = ['X', 'XI', 'XII'];
        $idx = 1;
        foreach ($tingkat as $t) {
            for ($n = 1; $n <= 12; $n++) {
                $kelas = $t . $n;
                $kodeKelas = 'KLS' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
                $kodeRuang = 'RGK' . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
                $db->execute("INSERT INTO ref_items (group_type, code, name, status_aktif, notes) VALUES ('KELAS', ?, ?, 'AKTIF', 'Kelas SMANELA')", [$kodeKelas, $kelas]);
                $existsRoom = $db->fetch("SELECT id FROM ref_items WHERE group_type = 'RUANGAN' AND name = ?", ['Ruang Kelas ' . $kelas]);
                if (!$existsRoom) {
                    $db->execute("INSERT INTO ref_items (group_type, code, name, status_aktif, notes) VALUES ('RUANGAN', ?, ?, 'AKTIF', 'Ruang Kelas SMANELA')", [$kodeRuang, 'Ruang Kelas ' . $kelas]);
                }
                $idx++;
            }
        }
    }
}
