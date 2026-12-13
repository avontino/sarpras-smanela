<?php

class PortalController
{
    public function index()
    {
        $db = Database::getInstance();
        AssetSync::refreshLoanStatuses();
        $school = $db->fetch("SELECT * FROM school_configs LIMIT 1");

        // Hanya tampilkan barang yang boleh dipinjam (HARIAN / KHUSUS) & status TERSEDIA
        $availAssets = $db->fetchAll("SELECT asset_id, kode_inventaris, nama_barang, lokasi_terkini, bisa_dipinjam FROM assets WHERE status_operasional = 'TERSEDIA' AND bisa_dipinjam <> 'TIDAK' ORDER BY CASE WHEN bisa_dipinjam = 'HARIAN' THEN 0 ELSE 1 END, nama_barang");
        $allAssets = $db->fetchAll("SELECT asset_id, kode_inventaris, nama_barang, lokasi_terkini FROM assets WHERE status_operasional <> 'DIHAPUS' ORDER BY nama_barang");
        $rooms = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'RUANGAN' AND status_aktif = 'AKTIF' ORDER BY name");
        $classes = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'KELAS' AND status_aktif = 'AKTIF' ORDER BY id");

        $recentLoans = $db->fetchAll("SELECT l.pinjam_id, l.tanggal_pinjam, l.nama_peminjam, l.unit_peminjam, l.no_hp, l.tanggal_rencana_kembali, l.status_pinjam, a.nama_barang FROM loans l LEFT JOIN assets a ON a.asset_id = l.asset_id ORDER BY l.id DESC LIMIT 12");
        $recentRoomLoans = $db->fetchAll("SELECT * FROM room_loans ORDER BY id DESC LIMIT 12");
        $recentDamages = $db->fetchAll("SELECT d.kerusakan_id, d.tanggal_lapor, d.pelapor, d.lokasi, d.tingkat_kerusakan, d.status_tindak_lanjut, a.nama_barang FROM damages d LEFT JOIN assets a ON a.asset_id = d.asset_id ORDER BY d.id DESC LIMIT 12");

        $preselect = isset($_GET['asset_id']) ? trim($_GET['asset_id']) : '';
        $tab = isset($_GET['tab']) ? trim($_GET['tab']) : 'loan';

        require __DIR__ . '/../Views/portal/index.php';
    }

    public function storeLoan()
    {
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim(isset($_POST['asset_id']) ? $_POST['asset_id'] : '');
        $nama = trim(isset($_POST['nama_peminjam']) ? $_POST['nama_peminjam'] : '');
        $unit = trim(isset($_POST['unit_peminjam']) ? $_POST['unit_peminjam'] : '');
        $noHp = trim(isset($_POST['no_hp']) ? $_POST['no_hp'] : '');

        if ($assetId === '' || $nama === '' || $noHp === '') {
            View::flash('error', 'Pilih barang, isi nama peminjam, dan isi No. HP / WhatsApp.');
            header('Location: ' . View::url('portal') . '&tab=loan');
            exit;
        }

        $active = $db->fetch("SELECT id FROM loans WHERE asset_id = ? AND (tanggal_kembali_aktual IS NULL OR tanggal_kembali_aktual = '') LIMIT 1", [$assetId]);
        if ($active) {
            View::flash('error', 'Barang tersebut sedang dipinjam dan belum dikembalikan.');
            header('Location: ' . View::url('portal') . '&tab=loan');
            exit;
        }

        $code = AssetSync::nextCode('loans', 'pinjam_id', 'PJ', 3);
        $db->execute(
            "INSERT INTO loans (pinjam_id, tanggal_pinjam, asset_id, nama_peminjam, unit_peminjam, no_hp, tujuan, tanggal_rencana_kembali, status_pinjam, persetujuan_oleh, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                !empty($_POST['tanggal_pinjam']) ? $_POST['tanggal_pinjam'] : date('Y-m-d'),
                $assetId,
                $nama,
                $unit ?: '-',
                $noHp,
                trim(isset($_POST['tujuan']) ? $_POST['tujuan'] : ''),
                !empty($_POST['tanggal_rencana_kembali']) ? $_POST['tanggal_rencana_kembali'] : date('Y-m-d'),
                'BELUM KEMBALI',
                'Portal Mandiri',
                trim(isset($_POST['catatan']) ? $_POST['catatan'] : ''),
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Pengajuan peminjaman barang berhasil dicatat dengan kode ' . $code . '.');
        header('Location: ' . View::url('portal') . '&tab=status');
        exit;
    }

    public function storeRoomLoan()
    {
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $ruangan = trim(isset($_POST['ruangan']) ? $_POST['ruangan'] : '');
        $nama = trim(isset($_POST['nama_peminjam']) ? $_POST['nama_peminjam'] : '');
        $unit = trim(isset($_POST['unit_peminjam']) ? $_POST['unit_peminjam'] : '');
        $noHp = trim(isset($_POST['no_hp']) ? $_POST['no_hp'] : '');

        if ($ruangan === '' || $nama === '' || $noHp === '') {
            View::flash('error', 'Pilih ruangan, isi nama peminjam, dan isi No. HP / WhatsApp.');
            header('Location: ' . View::url('portal') . '&tab=room');
            exit;
        }

        $code = AssetSync::nextCode('room_loans', 'pinjam_ruang_id', 'PR', 3);
        $db->execute(
            "INSERT INTO room_loans (pinjam_ruang_id, tanggal_pinjam, ruangan, nama_peminjam, unit_peminjam, no_hp, jam_mulai, jam_selesai, tujuan, status_pinjam, persetujuan_oleh, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                !empty($_POST['tanggal_pinjam']) ? $_POST['tanggal_pinjam'] : date('Y-m-d'),
                $ruangan,
                $nama,
                $unit ?: '-',
                $noHp,
                !empty($_POST['jam_mulai']) ? $_POST['jam_mulai'] : '07:30',
                !empty($_POST['jam_selesai']) ? $_POST['jam_selesai'] : '15:00',
                trim(isset($_POST['tujuan']) ? $_POST['tujuan'] : ''),
                'DIPINJAM',
                'Portal Mandiri',
                trim(isset($_POST['catatan']) ? $_POST['catatan'] : ''),
            ]
        );
        View::flash('success', 'Pengajuan peminjaman ruang berhasil dicatat dengan kode ' . $code . '.');
        header('Location: ' . View::url('portal') . '&tab=status');
        exit;
    }

    public function storeDamage()
    {
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim(isset($_POST['asset_id']) ? $_POST['asset_id'] : '');
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$assetId]);
        if (!$asset) {
            View::flash('error', 'Barang tidak ditemukan.');
            header('Location: ' . View::url('portal') . '&tab=damage');
            exit;
        }

        $foto = AssetSync::handleUpload('foto', 'rusak');
        $code = AssetSync::nextCode('damages', 'kerusakan_id', 'KR', 3);
        $db->execute(
            "INSERT INTO damages (kerusakan_id, tanggal_lapor, asset_id, lokasi, pelapor, jenis_kerusakan, tingkat_kerusakan, masih_bisa_dipakai, deskripsi, referensi_foto, tindakan_diperlukan, status_tindak_lanjut)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                !empty($_POST['tanggal_lapor']) ? $_POST['tanggal_lapor'] : date('Y-m-d'),
                $assetId,
                trim($_POST['lokasi']) ?: $asset['lokasi_terkini'],
                trim($_POST['pelapor']) ?: 'Pelapor Publik',
                trim(isset($_POST['jenis_kerusakan']) ? $_POST['jenis_kerusakan'] : 'Kerusakan Teknis'),
                isset($_POST['tingkat_kerusakan']) ? $_POST['tingkat_kerusakan'] : 'RUSAK RINGAN',
                isset($_POST['masih_bisa_dipakai']) ? $_POST['masih_bisa_dipakai'] : 'TIDAK',
                trim(isset($_POST['deskripsi']) ? $_POST['deskripsi'] : ''),
                $foto,
                'PERLU PENGECEKAN TEKNISI',
                'OPEN',
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Laporan kerusakan berhasil dikirim dengan kode ' . $code . '. Terima kasih!');
        header('Location: ' . View::url('portal') . '&tab=status');
        exit;
    }

    public function assetInfo()
    {
        $db = Database::getInstance();
        AssetSync::refreshLoanStatuses();
        $school = $db->fetch("SELECT * FROM school_configs LIMIT 1");
        $id = trim(isset($_GET['id']) ? $_GET['id'] : '');
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$id]);

        require __DIR__ . '/../Views/portal/asset_info.php';
    }
}
