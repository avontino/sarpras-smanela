<?php

class MaintenanceController
{
    public function index()
    {
        Auth::requireRole(['admin', 'principal', 'technician']);
        $db = Database::getInstance();

        $schedules = $db->fetchAll("SELECT m.*, a.nama_barang, a.lokasi_terkini FROM maintenance_schedules m LEFT JOIN assets a ON a.asset_id = m.asset_id ORDER BY m.tanggal_mt_berikutnya ASC");
        $logs = $db->fetchAll("SELECT l.*, a.nama_barang FROM maintenance_logs l LEFT JOIN assets a ON a.asset_id = l.asset_id ORDER BY l.tanggal_mt DESC, l.id DESC");
        $vendors = $db->fetchAll("SELECT v.*, (SELECT COUNT(*) FROM maintenance_logs ml WHERE ml.vendor_id = v.vendor_id AND ml.status_pekerjaan = 'SELESAI') AS total_transaksi, (SELECT COALESCE(SUM(ml.biaya_total),0) FROM maintenance_logs ml WHERE ml.vendor_id = v.vendor_id AND ml.status_pekerjaan = 'SELESAI') AS total_biaya FROM vendors v ORDER BY v.vendor_id");
        $assets = $db->fetchAll("SELECT asset_id, nama_barang FROM assets WHERE status_operasional <> 'DIHAPUS' ORDER BY asset_id");
        $pics = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'PIC' AND status_aktif = 'AKTIF' ORDER BY name");

        View::render('maintenance/index', [
            'pageTitle' => 'Maintenance & Vendor',
            'schedules' => $schedules,
            'logs' => $logs,
            'vendors' => $vendors,
            'assets' => $assets,
            'pics' => $pics,
        ]);
    }

    public function storeSchedule()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);
        $code = AssetSync::nextCode('maintenance_schedules', 'jadwal_id', 'JW', 3);
        $terakhir = $_POST['tanggal_mt_terakhir'] ?: date('Y-m-d');
        $interval = max(1, (int)$_POST['interval_bulan']);
        $dt = new DateTime($terakhir);
        $dt->modify('+' . $interval . ' months');
        $nextDate = $dt->format('Y-m-d');

        $db->execute(
            "INSERT INTO maintenance_schedules (jadwal_id, asset_id, jenis_maintenance, interval_bulan, tanggal_mt_terakhir, tanggal_mt_berikutnya, pic, vendor_default, estimasi_biaya, status_jadwal, aktif, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $assetId,
                $_POST['jenis_maintenance'],
                $interval,
                $terakhir,
                $nextDate,
                $_POST['pic'],
                $_POST['vendor_default'],
                (float)$_POST['estimasi_biaya'],
                'TERJADWAL',
                'YA',
                trim($_POST['catatan']),
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Jadwal maintenance ' . $code . ' berhasil ditambahkan.');
        header('Location: ' . View::url('maintenance'));
        exit;
    }

    public function storeLog()
    {
        Auth::requireRole(['admin', 'technician']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);
        $code = AssetSync::nextCode('maintenance_logs', 'maintenance_id', 'MTN', 3);
        $biaya = isset($_POST['biaya_total']) ? (float)$_POST['biaya_total'] : ((float)(isset($_POST['biaya_jasa']) ? $_POST['biaya_jasa'] : 0) + (float)(isset($_POST['biaya_sparepart']) ? $_POST['biaya_sparepart'] : 0));
        $vendorId = trim(isset($_POST['vendor_id']) ? $_POST['vendor_id'] : '');
        $vendor = $vendorId ? $db->fetch("SELECT nama_vendor FROM vendors WHERE vendor_id = ?", [$vendorId]) : null;
        $namaVendor = $vendor ? $vendor['nama_vendor'] : (trim(isset($_POST['nama_vendor']) ? $_POST['nama_vendor'] : '') ?: 'Internal');
        $status = !empty($_POST['status_pekerjaan']) ? $_POST['status_pekerjaan'] : 'SELESAI';
        $tglMulai = !empty($_POST['tanggal_mt']) ? $_POST['tanggal_mt'] : date('Y-m-d');
        $tglSelesai = !empty($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : ($status === 'SELESAI' ? $tglMulai : null);
        $pic = trim(isset($_POST['pic']) ? $_POST['pic'] : '');
        $asalBiaya = trim(isset($_POST['asal_biaya']) ? $_POST['asal_biaya'] : 'BOSP');
        $laporanPath = AssetSync::handleUpload('laporan_file', 'mt_laporan');

        $db->execute(
            "INSERT INTO maintenance_logs (maintenance_id, tanggal_mt, asset_id, jenis_mt, keluhan_temuan, tindakan, vendor_id, nama_vendor, pic, biaya_jasa, biaya_sparepart, biaya_total, asal_biaya, kondisi_setelah, tanggal_selesai, status_pekerjaan, referensi_nota, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $tglMulai,
                $assetId,
                $_POST['jenis_mt'],
                trim(isset($_POST['keluhan_temuan']) ? $_POST['keluhan_temuan'] : ''),
                trim(isset($_POST['tindakan']) ? $_POST['tindakan'] : ''),
                $vendorId,
                $namaVendor,
                $pic,
                $biaya,
                0,
                $biaya,
                $asalBiaya,
                $_POST['kondisi_setelah'],
                $tglSelesai,
                $status,
                $laporanPath,
                trim(isset($_POST['catatan']) ? $_POST['catatan'] : ''),
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Perbaikan / maintenance ' . $code . ' berhasil dicatat.');
        header('Location: ' . View::url('maintenance') . '#riwayat');
        exit;
    }

    public function storeVendor()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $row = $db->fetch("SELECT vendor_id FROM vendors ORDER BY vendor_id DESC LIMIT 1");
        $num = 1;
        if ($row && preg_match('/(\d+)$/', $row['vendor_id'], $m)) {
            $num = (int)$m[1] + 1;
        }
        $code = 'VND-' . str_pad((string)$num, 3, '0', STR_PAD_LEFT);
        $db->execute(
            "INSERT INTO vendors (vendor_id, nama_vendor, jenis_layanan, kontak, alamat, pic_vendor, status_aktif) VALUES (?,?,?,?,?,?,?)",
            [$code, trim($_POST['nama_vendor']), trim($_POST['jenis_layanan']), trim($_POST['kontak']), trim($_POST['alamat']), trim($_POST['pic_vendor']), 'AKTIF']
        );
        View::flash('success', 'Vendor ' . $code . ' berhasil ditambahkan.');
        header('Location: ' . View::url('maintenance') . '#vendor');
        exit;
    }
}
