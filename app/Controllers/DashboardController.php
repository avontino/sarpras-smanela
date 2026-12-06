<?php

class DashboardController
{
    public function index()
    {
        Auth::requireLogin();
        AssetSync::refreshLoanStatuses();
        $db = Database::getInstance();

        $school = $db->fetch("SELECT * FROM school_configs LIMIT 1");

        // 16 KPI Tiles
        $totalAset = (int)$db->fetch("SELECT COUNT(*) AS c FROM assets WHERE status_operasional <> 'DIHAPUS'")['c'];
        $totalNilai = (float)$db->fetch("SELECT COALESCE(SUM(nilai_perolehan * jumlah), 0) AS s FROM assets WHERE status_operasional <> 'DIHAPUS'")['s'];
        $kondBaik = (int)$db->fetch("SELECT COUNT(*) AS c FROM assets WHERE status_operasional <> 'DIHAPUS' AND kondisi_terkini = 'BAIK'")['c'];
        $rusakRingan = (int)$db->fetch("SELECT COUNT(*) AS c FROM assets WHERE status_operasional <> 'DIHAPUS' AND kondisi_terkini = 'RUSAK RINGAN'")['c'];
        $rusakSedang = (int)$db->fetch("SELECT COUNT(*) AS c FROM assets WHERE status_operasional <> 'DIHAPUS' AND kondisi_terkini = 'RUSAK SEDANG'")['c'];
        $rusakBerat = (int)$db->fetch("SELECT COUNT(*) AS c FROM assets WHERE status_operasional <> 'DIHAPUS' AND kondisi_terkini = 'RUSAK BERAT'")['c'];

        $sedangDipinjam = (int)$db->fetch("SELECT COUNT(*) AS c FROM loans WHERE tanggal_kembali_aktual IS NULL OR tanggal_kembali_aktual = ''")['c'];
        $pinjamTerlambat = (int)$db->fetch("SELECT COUNT(*) AS c FROM loans WHERE status_pinjam = 'TERLAMBAT'")['c'];
        $kerusakanOpen = (int)$db->fetch("SELECT COUNT(*) AS c FROM damages WHERE status_tindak_lanjut IN ('OPEN','DIPROSES')")['c'];
        $mtTerlambat = (int)$db->fetch("SELECT COUNT(*) AS c FROM maintenance_schedules WHERE aktif = 'YA' AND status_jadwal = 'TERLAMBAT'")['c'];
        $mtH30 = (int)$db->fetch("SELECT COUNT(*) AS c FROM maintenance_schedules WHERE aktif = 'YA' AND status_jadwal = 'H-30'")['c'];

        $opnameAssets = (int)$db->fetch("SELECT COUNT(DISTINCT asset_id) AS c FROM stock_opnames")['c'];
        $progresOpname = $totalAset > 0 ? round(($opnameAssets / $totalAset) * 100, 1) : 0;
        $temuanOpname = (int)$db->fetch("SELECT COUNT(*) AS c FROM stock_opnames WHERE status_temuan <> 'SESUAI' AND status_tindak_lanjut <> 'SELESAI'")['c'];
        $usulanHapus = (int)$db->fetch("SELECT COUNT(*) AS c FROM disposals WHERE status_eksekusi <> 'SELESAI' AND status_persetujuan <> 'DITOLAK'")['c'];
        $estKebutuhan = (float)$db->fetch("SELECT COALESCE(SUM(estimasi_total), 0) AS s FROM procurement_plans WHERE status_persetujuan <> 'DITOLAK'")['s'];
        $biayaMt = (float)$db->fetch("SELECT COALESCE(SUM(biaya_total), 0) AS s FROM maintenance_logs WHERE status_pekerjaan = 'SELESAI'")['s'];

        // Grafik Komposisi Kategori
        $byCategory = $db->fetchAll("SELECT kategori, COUNT(*) AS total, COALESCE(SUM(nilai_perolehan * jumlah), 0) AS nilai FROM assets WHERE status_operasional <> 'DIHAPUS' GROUP BY kategori ORDER BY total DESC");

        // Grafik Kondisi
        $byCondition = $db->fetchAll("SELECT kondisi_terkini, COUNT(*) AS total FROM assets WHERE status_operasional <> 'DIHAPUS' GROUP BY kondisi_terkini");

        // Action Lists
        $lateLoans = $db->fetchAll("SELECT l.*, a.nama_barang FROM loans l LEFT JOIN assets a ON a.asset_id = l.asset_id WHERE l.status_pinjam = 'TERLAMBAT' ORDER BY l.tanggal_rencana_kembali ASC LIMIT 5");
        $openDamages = $db->fetchAll("SELECT d.*, a.nama_barang FROM damages d LEFT JOIN assets a ON a.asset_id = d.asset_id WHERE d.status_tindak_lanjut IN ('OPEN','DIPROSES') ORDER BY d.tanggal_lapor DESC LIMIT 5");
        $dueMaint = $db->fetchAll("SELECT m.*, a.nama_barang FROM maintenance_schedules m LEFT JOIN assets a ON a.asset_id = m.asset_id WHERE m.aktif = 'YA' AND m.status_jadwal IN ('TERLAMBAT','H-30') ORDER BY m.tanggal_mt_berikutnya ASC LIMIT 5");

        View::render('dashboard/index', [
            'pageTitle' => 'Dashboard Pimpinan',
            'school' => $school,
            'kpi' => [
                'total_aset' => $totalAset,
                'total_nilai' => $totalNilai,
                'kond_baik' => $kondBaik,
                'rusak_ringan' => $rusakRingan,
                'rusak_sedang' => $rusakSedang,
                'rusak_berat' => $rusakBerat,
                'sedang_dipinjam' => $sedangDipinjam,
                'pinjam_terlambat' => $pinjamTerlambat,
                'kerusakan_open' => $kerusakanOpen,
                'mt_terlambat' => $mtTerlambat,
                'mt_h30' => $mtH30,
                'progres_opname' => $progresOpname,
                'temuan_opname' => $temuanOpname,
                'usulan_hapus' => $usulanHapus,
                'est_kebutuhan' => $estKebutuhan,
                'biaya_mt' => $biayaMt,
            ],
            'byCategory' => $byCategory,
            'byCondition' => $byCondition,
            'lateLoans' => $lateLoans,
            'openDamages' => $openDamages,
            'dueMaint' => $dueMaint,
        ]);
    }
}
