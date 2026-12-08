<?php

class TransactionController
{
    // --- 03_BARANG_MASUK ---
    public function inbounds()
    {
        Auth::requireRole(['admin', 'principal']);
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT * FROM inbounds ORDER BY tanggal_terima DESC, id DESC");
        $categories = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'KATEGORI' AND status_aktif = 'AKTIF' ORDER BY name");
        $rooms = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'RUANGAN' AND status_aktif = 'AKTIF' ORDER BY name");
        $pics = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'PIC' AND status_aktif = 'AKTIF' ORDER BY name");
        $sources = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'SUMBER_PEROLEHAN' AND status_aktif = 'AKTIF' ORDER BY id");
        $funds = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'SUMBER_DANA' AND status_aktif = 'AKTIF' ORDER BY id");
        $units = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'SATUAN' AND status_aktif = 'AKTIF' ORDER BY id");

        View::render('transactions/inbounds', [
            'pageTitle' => 'Barang Masuk',
            'items' => $items,
            'nextId' => AssetSync::nextCode('inbounds', 'penerimaan_id', 'BM', 3),
            'categories' => $categories,
            'rooms' => $rooms,
            'pics' => $pics,
            'sources' => $sources,
            'funds' => $funds,
            'units' => $units,
        ]);
    }

    public function storeInbound()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $code = AssetSync::nextCode('inbounds', 'penerimaan_id', 'BM', 3);
        $db->execute(
            "INSERT INTO inbounds (penerimaan_id, tanggal_terima, nomor_dokumen, sumber_perolehan, sumber_dana, nama_barang, kategori, merek_spesifikasi, jumlah, satuan, nilai_total, lokasi_awal, pic_penerima, status_verifikasi, status_registrasi, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $_POST['tanggal_terima'] ?: date('Y-m-d'),
                trim($_POST['nomor_dokumen']),
                $_POST['sumber_perolehan'],
                $_POST['sumber_dana'],
                trim($_POST['nama_barang']),
                $_POST['kategori'],
                trim($_POST['merek_spesifikasi']),
                max(1, (int)$_POST['jumlah']),
                $_POST['satuan'],
                (float)$_POST['nilai_total'],
                $_POST['lokasi_awal'],
                $_POST['pic_penerima'],
                $_POST['status_verifikasi'] ?: 'TERVERIFIKASI',
                'BELUM TERDAFTAR',
                trim($_POST['catatan']),
            ]
        );
        View::flash('success', 'Penerimaan ' . $code . ' berhasil dicatat.');
        header('Location: ' . View::url('inbounds'));
        exit;
    }

    public function registerInboundToAsset()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['inbound_id'];
        $inb = $db->fetch("SELECT * FROM inbounds WHERE id = ?", [$id]);
        if (!$inb || $inb['status_registrasi'] === 'TERDAFTAR') {
            View::flash('error', 'Data barang masuk tidak valid atau sudah terdaftar.');
            header('Location: ' . View::url('inbounds'));
            exit;
        }
        $assetId = AssetSync::nextCode('assets', 'asset_id', 'AST', 4);
        $tgl = $inb['tanggal_terima'] ?: date('Y-m-d');
        $tahun = (int)date('Y', strtotime($tgl));
        $nilaiSatuan = $inb['jumlah'] > 0 ? ($inb['nilai_total'] / $inb['jumlah']) : $inb['nilai_total'];

        $db->execute(
            "INSERT INTO assets (asset_id, kode_inventaris, nama_barang, kategori, spesifikasi, tanggal_perolehan, tahun_perolehan, sumber_perolehan, sumber_dana, lokasi_awal, pic_awal, jumlah, satuan, nilai_perolehan, kondisi_awal, lokasi_terkini, pic_terkini, kondisi_terkini, status_operasional, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $assetId,
                $inb['penerimaan_id'],
                $inb['nama_barang'],
                $inb['kategori'],
                $inb['merek_spesifikasi'],
                $tgl,
                $tahun,
                $inb['sumber_perolehan'],
                $inb['sumber_dana'],
                $inb['lokasi_awal'],
                $inb['pic_penerima'],
                $inb['jumlah'],
                $inb['satuan'],
                $nilaiSatuan,
                'BAIK',
                $inb['lokasi_awal'],
                $inb['pic_penerima'],
                'BAIK',
                'TERSEDIA',
                'Didaftarkan otomatis dari ' . $inb['penerimaan_id'],
            ]
        );
        $db->execute("UPDATE inbounds SET status_verifikasi = 'TERVERIFIKASI', asset_id_hasil = ?, status_registrasi = 'TERDAFTAR' WHERE id = ?", [$assetId, $id]);
        View::flash('success', 'Berhasil didaftarkan ke Master Aset sebagai ' . $assetId);
        header('Location: ' . View::url('inbounds'));
        exit;
    }

    // --- 04_MUTASI ---
    public function mutations()
    {
        Auth::requireRole(['admin', 'principal']);
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT m.*, a.nama_barang FROM mutations m LEFT JOIN assets a ON a.asset_id = m.asset_id ORDER BY m.tanggal_mutasi DESC, m.id DESC");
        $assets = $db->fetchAll("SELECT asset_id, nama_barang, lokasi_terkini, pic_terkini FROM assets WHERE status_operasional <> 'DIHAPUS' ORDER BY asset_id");
        $rooms = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'RUANGAN' AND status_aktif = 'AKTIF' ORDER BY name");
        $pics = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'PIC' AND status_aktif = 'AKTIF' ORDER BY name");

        View::render('transactions/mutations', [
            'pageTitle' => 'Mutasi Aset',
            'items' => $items,
            'assets' => $assets,
            'rooms' => $rooms,
            'pics' => $pics,
        ]);
    }

    public function storeMutation()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$assetId]);
        if (!$asset) {
            View::flash('error', 'Asset ID tidak ditemukan.');
            header('Location: ' . View::url('mutations'));
            exit;
        }
        $code = AssetSync::nextCode('mutations', 'mutasi_id', 'MT', 3);
        $db->execute(
            "INSERT INTO mutations (mutasi_id, tanggal_mutasi, asset_id, lokasi_sebelum, lokasi_baru, pic_sebelum, pic_baru, alasan_mutasi, nomor_ba, status_serah_terima, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $_POST['tanggal_mutasi'] ?: date('Y-m-d'),
                $assetId,
                $asset['lokasi_terkini'],
                $_POST['lokasi_baru'],
                $asset['pic_terkini'],
                $_POST['pic_baru'] ?: $asset['pic_terkini'],
                trim($_POST['alasan_mutasi']),
                trim($_POST['nomor_ba']),
                'SELESAI',
                trim($_POST['catatan']),
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Mutasi ' . $code . ' berhasil dicatat. Lokasi aset diperbarui.');
        header('Location: ' . View::url('mutations'));
        exit;
    }

    // --- 05_PEMINJAMAN ---
    public function loans()
    {
        Auth::requireLogin();
        AssetSync::refreshLoanStatuses();
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT l.*, a.nama_barang FROM loans l LEFT JOIN assets a ON a.asset_id = l.asset_id ORDER BY l.tanggal_pinjam DESC, l.id DESC");
        $assets = $db->fetchAll("SELECT asset_id, nama_barang, lokasi_terkini, status_operasional, bisa_dipinjam FROM assets WHERE status_operasional = 'TERSEDIA' AND bisa_dipinjam <> 'TIDAK' ORDER BY CASE WHEN bisa_dipinjam = 'HARIAN' THEN 0 ELSE 1 END, nama_barang");
        $classes = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'KELAS' AND status_aktif = 'AKTIF' ORDER BY id");
        $preselect = isset($_GET['asset_id']) ? trim($_GET['asset_id']) : '';

        View::render('transactions/loans', [
            'pageTitle' => 'Peminjaman & Pengembalian',
            'items' => $items,
            'assets' => $assets,
            'classes' => $classes,
            'preselect' => $preselect,
        ]);
    }

    public function storeLoan()
    {
        Auth::requireRole(['admin', 'staff']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);

        $active = $db->fetch("SELECT id FROM loans WHERE asset_id = ? AND (tanggal_kembali_aktual IS NULL OR tanggal_kembali_aktual = '') LIMIT 1", [$assetId]);
        if ($active) {
            View::flash('error', 'Aset ' . $assetId . ' sedang dipinjam dan belum dikembalikan.');
            header('Location: ' . View::url('loans'));
            exit;
        }

        $code = AssetSync::nextCode('loans', 'pinjam_id', 'PJ', 3);
        $noHp = trim(isset($_POST['no_hp']) ? $_POST['no_hp'] : '');
        $db->execute(
            "INSERT INTO loans (pinjam_id, tanggal_pinjam, asset_id, nama_peminjam, unit_peminjam, no_hp, tujuan, tanggal_rencana_kembali, status_pinjam, persetujuan_oleh, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $_POST['tanggal_pinjam'] ?: date('Y-m-d'),
                $assetId,
                trim($_POST['nama_peminjam']),
                trim($_POST['unit_peminjam']),
                $noHp,
                trim($_POST['tujuan']),
                $_POST['tanggal_rencana_kembali'] ?: date('Y-m-d', strtotime('+3 days')),
                'BELUM KEMBALI',
                trim($_POST['persetujuan_oleh']),
                trim($_POST['catatan']),
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Peminjaman ' . $code . ' berhasil dicatat.');
        header('Location: ' . View::url('loans'));
        exit;
    }

    public function returnLoan()
    {
        Auth::requireRole(['admin', 'staff']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['loan_id'];
        $loan = $db->fetch("SELECT * FROM loans WHERE id = ?", [$id]);
        if ($loan) {
            $tglKembali = $_POST['tanggal_kembali_aktual'] ?: date('Y-m-d');
            $kondisi = $_POST['kondisi_saat_kembali'] ?: 'BAIK';
            $db->execute(
                "UPDATE loans SET tanggal_kembali_aktual = ?, kondisi_saat_kembali = ?, status_pinjam = 'SELESAI' WHERE id = ?",
                [$tglKembali, $kondisi, $id]
            );
            AssetSync::syncAsset($loan['asset_id']);
            View::flash('success', 'Pengembalian ' . $loan['pinjam_id'] . ' berhasil dicatat.');
        }
        header('Location: ' . View::url('loans'));
        exit;
    }

    // --- 06_KERUSAKAN ---
    public function damages()
    {
        Auth::requireLogin();
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT d.*, a.nama_barang FROM damages d LEFT JOIN assets a ON a.asset_id = d.asset_id ORDER BY d.tanggal_lapor DESC, d.id DESC");
        $assets = $db->fetchAll("SELECT asset_id, nama_barang, lokasi_terkini FROM assets WHERE status_operasional <> 'DIHAPUS' ORDER BY asset_id");
        $pics = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'PIC' AND status_aktif = 'AKTIF' ORDER BY name");
        $preselect = isset($_GET['asset_id']) ? trim($_GET['asset_id']) : '';

        View::render('transactions/damages', [
            'pageTitle' => 'Pelaporan Kerusakan',
            'items' => $items,
            'assets' => $assets,
            'pics' => $pics,
            'preselect' => $preselect,
        ]);
    }

    public function storeDamage()
    {
        Auth::requireRole(['admin', 'staff', 'technician']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$assetId]);
        if (!$asset) {
            View::flash('error', 'Asset ID tidak ditemukan.');
            header('Location: ' . View::url('damages'));
            exit;
        }
        $foto = AssetSync::handleUpload('foto', 'rusak');
        $code = AssetSync::nextCode('damages', 'kerusakan_id', 'KR', 3);
        $db->execute(
            "INSERT INTO damages (kerusakan_id, tanggal_lapor, asset_id, lokasi, pelapor, jenis_kerusakan, tingkat_kerusakan, masih_bisa_dipakai, deskripsi, referensi_foto, tindakan_diperlukan, status_tindak_lanjut)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $_POST['tanggal_lapor'] ?: date('Y-m-d'),
                $assetId,
                trim($_POST['lokasi']) ?: $asset['lokasi_terkini'],
                trim($_POST['pelapor']) ?: Auth::user()['name'],
                $_POST['jenis_kerusakan'],
                $_POST['tingkat_kerusakan'],
                $_POST['masih_bisa_dipakai'],
                trim($_POST['deskripsi']),
                $foto ?: trim($_POST['referensi_foto']),
                trim($_POST['tindakan_diperlukan']),
                'OPEN',
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Laporan kerusakan ' . $code . ' berhasil dikirim.');
        header('Location: ' . View::url('damages'));
        exit;
    }

    public function updateDamage()
    {
        Auth::requireRole(['admin', 'technician']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['damage_id'];
        $dmg = $db->fetch("SELECT * FROM damages WHERE id = ?", [$id]);
        if ($dmg) {
            $status = $_POST['status_tindak_lanjut'];
            $tglSelesai = ($status === 'SELESAI' || $status === 'TIDAK LAYAK') ? ($_POST['tanggal_selesai'] ?: date('Y-m-d')) : null;
            $db->execute(
                "UPDATE damages SET pic_tindak_lanjut = ?, status_tindak_lanjut = ?, tanggal_selesai = ?, hasil_tindak_lanjut = ? WHERE id = ?",
                [trim($_POST['pic_tindak_lanjut']), $status, $tglSelesai, trim($_POST['hasil_tindak_lanjut']), $id]
            );
            AssetSync::syncAsset($dmg['asset_id']);
            View::flash('success', 'Status kerusakan ' . $dmg['kerusakan_id'] . ' diperbarui menjadi ' . $status);
        }
        header('Location: ' . View::url('damages'));
        exit;
    }

    // --- PEMINJAMAN RUANGAN ---
    public function roomLoans()
    {
        Auth::requireLogin();
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT * FROM room_loans ORDER BY tanggal_pinjam DESC, id DESC");
        $rooms = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'RUANGAN' AND status_aktif = 'AKTIF' ORDER BY name");
        $classes = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'KELAS' AND status_aktif = 'AKTIF' ORDER BY id");

        View::render('transactions/room_loans', [
            'pageTitle' => 'Peminjaman Ruangan',
            'items' => $items,
            'rooms' => $rooms,
            'classes' => $classes,
        ]);
    }

    public function storeRoomLoan()
    {
        Auth::requireRole(['admin', 'staff']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $code = AssetSync::nextCode('room_loans', 'pinjam_ruang_id', 'PR', 3);
        $db->execute(
            "INSERT INTO room_loans (pinjam_ruang_id, tanggal_pinjam, ruangan, nama_peminjam, unit_peminjam, no_hp, jam_mulai, jam_selesai, tujuan, status_pinjam, persetujuan_oleh, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $_POST['tanggal_pinjam'] ?: date('Y-m-d'),
                trim($_POST['ruangan']),
                trim($_POST['nama_peminjam']),
                trim($_POST['unit_peminjam']),
                trim(isset($_POST['no_hp']) ? $_POST['no_hp'] : ''),
                trim($_POST['jam_mulai'] ?: '07:00'),
                trim($_POST['jam_selesai'] ?: '15:00'),
                trim($_POST['tujuan']),
                'DIPINJAM',
                trim($_POST['persetujuan_oleh'] ?: 'Staf Sarpras'),
                trim(isset($_POST['catatan']) ? $_POST['catatan'] : ''),
            ]
        );
        View::flash('success', 'Peminjaman ruang ' . $code . ' berhasil dicatat.');
        header('Location: ' . View::url('room-loans'));
        exit;
    }

    public function returnRoomLoan()
    {
        Auth::requireRole(['admin', 'staff']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['room_loan_id'];
        $db->execute(
            "UPDATE room_loans SET status_pinjam = 'SELESAI', tanggal_selesai = ? WHERE id = ?",
            [date('Y-m-d'), $id]
        );
        View::flash('success', 'Peminjaman ruangan ditandai selesai.');
        header('Location: ' . View::url('room-loans'));
        exit;
    }
}
