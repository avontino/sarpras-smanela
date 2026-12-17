<?php

class ReportController
{
    public function index()
    {
        Auth::requireRole(['admin', 'principal']);
        $db = Database::getInstance();
        $school = $db->fetch("SELECT * FROM school_configs LIMIT 1");
        $type = isset($_GET['type']) ? $_GET['type'] : 'inventaris';

        $types = [
            'inventaris' => '1. Daftar Inventaris Lengkap',
            'per_ruangan' => '2. Rekap Aset per Ruangan',
            'per_kategori' => '3. Rekap Aset per Kategori',
            'barang_masuk' => '4. Laporan Barang Masuk',
            'mutasi' => '5. Laporan Mutasi Aset',
            'peminjaman' => '6. Laporan Peminjaman & Pengembalian',
            'kerusakan' => '7. Laporan Kondisi & Kerusakan',
            'maintenance' => '8. Laporan Jadwal & Riwayat Maintenance',
            'biaya_mt' => '9. Rekap Biaya Maintenance per Vendor',
            'opname' => '10. Laporan Hasil Stock Opname',
            'selisih_opname' => '11. Laporan Selisih Stock Opname',
            'penghapusan' => '12. Laporan Usulan Penghapusan Internal',
            'kebutuhan' => '13. Laporan Rencana Kebutuhan Sarpras',
            'ringkasan' => '14. Ringkasan Eksekutif Tahunan',
            'peminjaman_ruang' => '15. Laporan Peminjaman Ruangan',
            'hbs_stok' => '16. Laporan Stok Barang Habis Pakai (HBS)',
            'hbs_riwayat' => '17. Laporan Keluar-Masuk Barang Habis Pakai (HBS)',
        ];

        $columns = [];
        $rows = [];

        switch ($type) {
            case 'per_ruangan':
                $columns = ['Ruangan', 'Jumlah Item', 'Total Unit', 'Total Nilai'];
                $rows = $db->fetchAll("SELECT lokasi_terkini AS Ruangan, COUNT(*) AS Jumlah_Item, SUM(jumlah) AS Total_Unit, SUM(nilai_perolehan * jumlah) AS Total_Nilai FROM assets WHERE status_operasional <> 'DIHAPUS' GROUP BY lokasi_terkini ORDER BY lokasi_terkini");
                break;
            case 'per_kategori':
                $columns = ['Kategori', 'Jumlah Item', 'Total Unit', 'Total Nilai'];
                $rows = $db->fetchAll("SELECT kategori AS Kategori, COUNT(*) AS Jumlah_Item, SUM(jumlah) AS Total_Unit, SUM(nilai_perolehan * jumlah) AS Total_Nilai FROM assets WHERE status_operasional <> 'DIHAPUS' GROUP BY kategori ORDER BY kategori");
                break;
            case 'barang_masuk':
                $columns = ['ID', 'Tanggal', 'Nama Barang', 'Kategori', 'Jumlah', 'Nilai Total', 'Lokasi', 'Status'];
                $rows = $db->fetchAll("SELECT penerimaan_id, tanggal_terima, nama_barang, kategori, jumlah, nilai_total, lokasi_awal, status_registrasi FROM inbounds ORDER BY tanggal_terima DESC");
                break;
            case 'mutasi':
                $columns = ['ID', 'Tanggal', 'Asset ID', 'Lokasi Sebelum', 'Lokasi Baru', 'PIC Baru', 'Alasan'];
                $rows = $db->fetchAll("SELECT mutasi_id, tanggal_mutasi, asset_id, lokasi_sebelum, lokasi_baru, pic_baru, alasan_mutasi FROM mutations ORDER BY tanggal_mutasi DESC");
                break;
            case 'peminjaman':
                $columns = ['ID', 'Tgl Pinjam', 'Asset ID', 'Peminjam', 'Kelas / Unit', 'No. HP / WA', 'Rencana Kembali', 'Status'];
                $rows = $db->fetchAll("SELECT pinjam_id, tanggal_pinjam, asset_id, nama_peminjam, unit_peminjam, COALESCE(NULLIF(no_hp,''), catatan) AS kontak_hp, tanggal_rencana_kembali, status_pinjam FROM loans ORDER BY tanggal_pinjam DESC");
                break;
            case 'peminjaman_ruang':
                $columns = ['ID', 'Tanggal', 'Ruangan', 'Jam Mulai', 'Jam Selesai', 'Peminjam', 'Kelas / Unit', 'No. HP / WA', 'Kegiatan', 'Status'];
                $rows = $db->fetchAll("SELECT pinjam_ruang_id, tanggal_pinjam, ruangan, jam_mulai, jam_selesai, nama_peminjam, unit_peminjam, no_hp, tujuan, status_pinjam FROM room_loans ORDER BY tanggal_pinjam DESC");
                break;
            case 'hbs_stok':
                $columns = ['Kode HBS', 'Nama Barang', 'Kategori', 'Lokasi Simpan', 'Stok Saat Ini', 'Satuan', 'Stok Min'];
                $rows = $db->fetchAll("SELECT hbs_id, nama_barang, kategori, lokasi_simpan, stok_saat_ini, satuan, stok_minimum FROM consumables ORDER BY hbs_id ASC");
                break;
            case 'hbs_riwayat':
                $columns = ['ID Transaksi', 'Tanggal', 'Tipe', 'Kode HBS', 'Nama Barang', 'Jumlah', 'Pemakai / Sumber', 'Unit', 'Keperluan'];
                $rows = $db->fetchAll("SELECT l.transaksi_id, l.tanggal, l.tipe, l.hbs_id, c.nama_barang, l.jumlah, l.penerima_pemakai, l.unit_pemakai, l.keperluan FROM consumable_logs l LEFT JOIN consumables c ON c.hbs_id = l.hbs_id ORDER BY l.tanggal DESC, l.id DESC");
                break;
            case 'kerusakan':
                $columns = ['ID', 'Tgl Lapor', 'Asset ID', 'Lokasi', 'Pelapor', 'Tingkat', 'Status TL'];
                $rows = $db->fetchAll("SELECT kerusakan_id, tanggal_lapor, asset_id, lokasi, pelapor, tingkat_kerusakan, status_tindak_lanjut FROM damages ORDER BY tanggal_lapor DESC");
                break;
            case 'maintenance':
                $columns = ['ID', 'Mulai', 'Selesai', 'Asset ID', 'Jenis', 'PIC', 'Vendor', 'Biaya Total', 'Asal Biaya', 'Status'];
                $rows = $db->fetchAll("SELECT maintenance_id, tanggal_mt, tanggal_selesai, asset_id, jenis_mt, pic, nama_vendor, biaya_total, asal_biaya, status_pekerjaan FROM maintenance_logs ORDER BY tanggal_mt DESC");
                break;
            case 'biaya_mt':
                $columns = ['Vendor ID', 'Nama Vendor', 'Layanan', 'Jumlah Servis', 'Total Biaya'];
                $rows = $db->fetchAll("SELECT v.vendor_id, v.nama_vendor, v.jenis_layanan, COUNT(m.id) AS jml, COALESCE(SUM(m.biaya_total),0) AS biaya FROM vendors v LEFT JOIN maintenance_logs m ON m.vendor_id = v.vendor_id AND m.status_pekerjaan = 'SELESAI' GROUP BY v.vendor_id, v.nama_vendor, v.jenis_layanan");
                break;
            case 'opname':
                $columns = ['ID', 'Tanggal', 'Asset ID', 'Lokasi Sistem', 'Lokasi Fisik', 'Kondisi Fisik', 'Temuan'];
                $rows = $db->fetchAll("SELECT opname_id, tanggal_opname, asset_id, lokasi_sistem, lokasi_fisik, kondisi_fisik, status_temuan FROM stock_opnames ORDER BY tanggal_opname DESC");
                break;
            case 'selisih_opname':
                $columns = ['ID', 'Tanggal', 'Asset ID', 'Jml Sistem', 'Jml Fisik', 'Selisih', 'Temuan'];
                $rows = $db->fetchAll("SELECT opname_id, tanggal_opname, asset_id, jumlah_sistem, jumlah_fisik, selisih_jumlah, status_temuan FROM stock_opnames WHERE status_temuan <> 'SESUAI' ORDER BY tanggal_opname DESC");
                break;
            case 'penghapusan':
                $columns = ['ID', 'Tanggal', 'Asset ID', 'Kondisi', 'Alasan', 'Persetujuan', 'Eksekusi'];
                $rows = $db->fetchAll("SELECT usulan_hapus_id, tanggal_usulan, asset_id, kondisi_terkini, alasan_usulan, status_persetujuan, status_eksekusi FROM disposals ORDER BY tanggal_usulan DESC");
                break;
            case 'kebutuhan':
                $columns = ['ID', 'Unit', 'Nama Barang', 'Jumlah', 'Estimasi Total', 'Prioritas', 'Status'];
                $rows = $db->fetchAll("SELECT kebutuhan_id, unit_pengusul, nama_barang, jumlah_diusulkan, estimasi_total, prioritas, status_persetujuan FROM procurement_plans ORDER BY tanggal_usulan DESC");
                break;
            case 'ringkasan':
                $columns = ['Indikator', 'Nilai'];
                $rows = [
                    ['Total Aset Aktif', $db->fetch("SELECT COUNT(*) AS c FROM assets WHERE status_operasional <> 'DIHAPUS'")['c']],
                    ['Total Nilai Perolehan', View::rupiah($db->fetch("SELECT COALESCE(SUM(nilai_perolehan*jumlah),0) AS s FROM assets WHERE status_operasional <> 'DIHAPUS'")['s'])],
                    ['Kondisi Baik', $db->fetch("SELECT COUNT(*) AS c FROM assets WHERE kondisi_terkini='BAIK' AND status_operasional<>'DIHAPUS'")['c']],
                    ['Rusak Berat / Tidak Layak', $db->fetch("SELECT COUNT(*) AS c FROM assets WHERE kondisi_terkini='RUSAK BERAT' AND status_operasional<>'DIHAPUS'")['c']],
                    ['Total Biaya Maintenance Selesai', View::rupiah($db->fetch("SELECT COALESCE(SUM(biaya_total),0) AS s FROM maintenance_logs WHERE status_pekerjaan='SELESAI'")['s'])],
                    ['Total Estimasi Rencana Kebutuhan', View::rupiah($db->fetch("SELECT COALESCE(SUM(estimasi_total),0) AS s FROM procurement_plans WHERE status_persetujuan<>'DITOLAK'")['s'])],
                ];
                break;
            default:
                $type = 'inventaris';
                $columns = ['Asset ID', 'Kode', 'Nama Barang', 'Kategori', 'Lokasi Terkini', 'PIC', 'Kondisi', 'Status', 'Nilai'];
                $rows = $db->fetchAll("SELECT asset_id, kode_inventaris, nama_barang, kategori, lokasi_terkini, pic_terkini, kondisi_terkini, status_operasional, nilai_perolehan FROM assets ORDER BY asset_id");
                break;
        }

        if (isset($_GET['export']) && $_GET['export'] === 'doc') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            $logoPath = __DIR__ . '/../../assets/img/logo-smanela.png';
            $logoData = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : ($baseUrl . '/assets/img/logo-smanela.png');
            header('Content-Type: application/msword; charset=utf-8');
            header('Content-Disposition: attachment; filename="laporan_' . $type . '_' . date('Ymd') . '.doc"');
            echo '<html><head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;font-size:11pt;}table{width:100%;border-collapse:collapse;margin-top:12px;}th,td{border:1px solid #333;padding:6px 8px;font-size:9.5pt;}th{background:#f1f5f9;}</style></head><body>';
            echo '<table style="border:none;border-bottom:3px double #000;margin-bottom:14px;"><tr>';
            echo '<td style="border:none;width:80px;text-align:center;"><img src="' . $logoData . '" width="68" height="68"></td>';
            echo '<td style="border:none;text-align:center;"><div style="font-size:10pt;font-weight:bold;">PEMERINTAH PROVINSI JAWA TIMUR • DINAS PENDIDIKAN</div>';
            echo '<div style="font-size:14pt;font-weight:bold;">' . htmlspecialchars($school['school_name']) . '</div>';
            echo '<div style="font-size:9.5pt;">' . htmlspecialchars($school['address']) . ' • NPSN: ' . htmlspecialchars($school['npsn']) . '</div></td>';
            echo '<td style="border:none;width:80px;"></td></tr></table>';
            echo '<div style="text-align:center;font-weight:bold;font-size:12pt;margin-bottom:4px;">' . htmlspecialchars($types[$type]) . '</div>';
            echo '<div style="text-align:center;font-size:9.5pt;color:#475569;margin-bottom:10px;">Tahun Ajaran ' . htmlspecialchars($school['academic_year']) . ' (' . htmlspecialchars($school['semester']) . ') • Tanggal Cetak: ' . date('d/m/Y') . '</div>';
            echo '<table><thead><tr><th>No</th>';
            foreach ($columns as $col) echo '<th>' . htmlspecialchars($col) . '</th>';
            echo '</tr></thead><tbody>';
            foreach ($rows as $idx => $r) {
                echo '<tr><td>' . ($idx + 1) . '</td>';
                foreach ($r as $val) echo '<td>' . htmlspecialchars((string)$val) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
            echo '<table style="border:none;margin-top:32px;"><tr>';
            echo '<td style="border:none;width:50%;text-align:center;">Mengetahui,<br>Kepala Sekolah<br><br><br><br><u><b>' . htmlspecialchars($school['principal_name']) . '</b></u></td>';
            echo '<td style="border:none;width:50%;text-align:center;">Waka. Sarpras<br><br><br><br><br><u><b>' . htmlspecialchars($school['inventory_officer_name']) . '</b></u></td>';
            echo '</tr></table></body></html>';
            exit;
        }

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="laporan_' . $type . '_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, $columns);
            foreach ($rows as $r) {
                fputcsv($out, array_values($r));
            }
            fclose($out);
            exit;
        }

        View::render('reports/index', [
            'pageTitle' => 'Pusat Laporan',
            'school' => $school,
            'types' => $types,
            'currentType' => $type,
            'columns' => $columns,
            'rows' => $rows,
        ]);
    }
}
