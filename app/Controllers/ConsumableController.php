<?php

class ConsumableController
{
    public function index()
    {
        Auth::requireRole(['admin', 'principal', 'technician']);
        $db = Database::getInstance();

        $items = $db->fetchAll("SELECT * FROM consumables ORDER BY hbs_id ASC");
        $logs = $db->fetchAll("SELECT l.*, c.nama_barang, c.satuan FROM consumable_logs l LEFT JOIN consumables c ON c.hbs_id = l.hbs_id ORDER BY l.tanggal DESC, l.id DESC LIMIT 100");
        $funds = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'SUMBER_DANA' AND status_aktif = 'AKTIF' ORDER BY id");
        $units = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'SATUAN' AND status_aktif = 'AKTIF' ORDER BY id");
        $classes = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'KELAS' AND status_aktif = 'AKTIF' ORDER BY id");

        View::render('consumables/index', [
            'pageTitle' => 'Barang Habis Pakai (HBS)',
            'items' => $items,
            'logs' => $logs,
            'funds' => $funds,
            'units' => $units,
            'classes' => $classes,
        ]);
    }

    public function storeItem()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();

        $code = AssetSync::nextCode('consumables', 'hbs_id', 'HBS', 3);
        $stokAwal = max(0, (int)$_POST['stok_awal']);

        $db->execute(
            "INSERT INTO consumables (hbs_id, nama_barang, kategori, satuan, stok_saat_ini, stok_minimum, lokasi_simpan, catatan)
             VALUES (?,?,?,?,?,?,?,?)",
            [
                $code,
                trim($_POST['nama_barang']),
                trim($_POST['kategori'] ?: 'ATK / Habis Pakai'),
                trim($_POST['satuan'] ?: 'Pcs'),
                $stokAwal,
                max(0, (int)$_POST['stok_minimum']),
                trim($_POST['lokasi_simpan'] ?: 'Gudang Sarpras'),
                trim($_POST['catatan']),
            ]
        );

        if ($stokAwal > 0) {
            $logCode = AssetSync::nextCode('consumable_logs', 'transaksi_id', 'HBM', 3);
            $db->execute(
                "INSERT INTO consumable_logs (transaksi_id, hbs_id, tipe, tanggal, jumlah, sumber_dana, penerima_pemakai, kategori_pemakai, unit_pemakai, keperluan)
                 VALUES (?,?,?,?,?,?,?,?,?,?)",
                [$logCode, $code, 'MASUK', date('Y-m-d'), $stokAwal, $_POST['sumber_dana'] ?: 'BOS', Auth::user()['name'], 'Karyawan', 'Sarpras', 'Stok awal pendaftaran barang']
            );
        }

        View::flash('success', 'Barang habis pakai ' . $code . ' berhasil ditambahkan.');
        header('Location: ' . View::url('consumables'));
        exit;
    }

    public function storeLog()
    {
        Auth::requireRole(['admin', 'technician']);
        Auth::verifyCsrf();
        $db = Database::getInstance();

        $hbsId = trim($_POST['hbs_id']);
        $tipe = strtoupper(trim($_POST['tipe'])) === 'MASUK' ? 'MASUK' : 'KELUAR';
        $jumlah = max(1, (int)$_POST['jumlah']);
        $item = $db->fetch("SELECT * FROM consumables WHERE hbs_id = ?", [$hbsId]);

        if (!$item) {
            View::flash('error', 'Barang Habis Pakai tidak ditemukan.');
            header('Location: ' . View::url('consumables'));
            exit;
        }

        if ($tipe === 'KELUAR' && $jumlah > (int)$item['stok_saat_ini']) {
            View::flash('error', 'Stok tidak mencukupi. Sisa stok ' . $item['nama_barang'] . ' saat ini: ' . (int)$item['stok_saat_ini'] . ' ' . $item['satuan']);
            header('Location: ' . View::url('consumables'));
            exit;
        }

        $prefix = ($tipe === 'MASUK') ? 'HBM' : 'HBK';
        $code = AssetSync::nextCode('consumable_logs', 'transaksi_id', $prefix, 3);

        $db->execute(
            "INSERT INTO consumable_logs (transaksi_id, hbs_id, tipe, tanggal, jumlah, sumber_dana, penerima_pemakai, kategori_pemakai, unit_pemakai, keperluan, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $hbsId,
                $tipe,
                $_POST['tanggal'] ?: date('Y-m-d'),
                $jumlah,
                trim(isset($_POST['sumber_dana']) ? $_POST['sumber_dana'] : ''),
                trim($_POST['penerima_pemakai'] ?: Auth::user()['name']),
                trim(isset($_POST['kategori_pemakai']) ? $_POST['kategori_pemakai'] : 'Guru'),
                trim(isset($_POST['unit_pemakai']) ? $_POST['unit_pemakai'] : ''),
                trim($_POST['keperluan']),
                trim(isset($_POST['catatan']) ? $_POST['catatan'] : ''),
            ]
        );

        $newStok = ($tipe === 'MASUK')
            ? ((int)$item['stok_saat_ini'] + $jumlah)
            : ((int)$item['stok_saat_ini'] - $jumlah);
        $db->execute("UPDATE consumables SET stok_saat_ini = ? WHERE hbs_id = ?", [$newStok, $hbsId]);

        View::flash('success', 'Transaksi ' . $code . ' (' . $tipe . ' ' . $jumlah . ' ' . $item['satuan'] . ') dicatat. Sisa stok: ' . $newStok);
        header('Location: ' . View::url('consumables'));
        exit;
    }

    public function exportCsv()
    {
        Auth::requireRole(['admin', 'principal', 'technician']);
        $db = Database::getInstance();
        $rows = $db->fetchAll("SELECT hbs_id, nama_barang, kategori, satuan, stok_saat_ini, stok_minimum, lokasi_simpan, catatan FROM consumables ORDER BY hbs_id ASC");
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="stok_hbs_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Kode_HBS', 'Nama_Barang', 'Kategori', 'Satuan', 'Stok_Saat_Ini', 'Stok_Minimum', 'Lokasi_Simpan', 'Catatan']);
        foreach ($rows as $r) {
            fputcsv($out, array_values($r));
        }
        fclose($out);
        exit;
    }

    public function downloadTemplate()
    {
        Auth::requireRole(['admin']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_import_hbs_smanela.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Kode_HBS', 'Nama_Barang', 'Kategori', 'Satuan', 'Stok_Awal', 'Stok_Minimum', 'Lokasi_Simpan', 'Catatan']);
        fputcsv($out, ['', 'Spidol Boardmarker Hitam', 'ATK / Habis Pakai', 'Pcs', '24', '10', 'Gudang Sarpras', 'Pengadaan BOS']);
        fputcsv($out, ['', 'Kertas HVS A4 70gr', 'ATK / Habis Pakai', 'Rim', '15', '5', 'Ruang TU', 'Untuk cetak administrasi']);
        fputcsv($out, ['', 'Sabun Cuci Tangan', 'Kebersihan', 'Botol', '12', '4', 'Gudang Sarpras', 'Stok kebersihan kelas']);
        fclose($out);
        exit;
    }

    public function importCsv()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        if (empty($_FILES['csv_file']['tmp_name']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            View::flash('error', 'Pilih file CSV yang valid.');
            header('Location: ' . View::url('consumables'));
            exit;
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($_FILES['csv_file']['tmp_name']));
        $lines = preg_split("/\r\n|\n|\r/", $content);
        if (count($lines) < 2) {
            View::flash('error', 'File CSV kosong.');
            header('Location: ' . View::url('consumables'));
            exit;
        }
        $delim = (substr_count($lines[0], ';') > substr_count($lines[0], ',')) ? ';' : ',';
        $db = Database::getInstance();
        $imported = 0;
        for ($i = 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                continue;
            }
            $cols = str_getcsv($lines[$i], $delim);
            $nama = trim(isset($cols[1]) ? $cols[1] : '');
            if ($nama === '') {
                continue;
            }
            $hbsId = trim(isset($cols[0]) ? $cols[0] : '');
            if ($hbsId === '') {
                $hbsId = AssetSync::nextCode('consumables', 'hbs_id', 'HBS', 3);
            } else {
                if ($db->fetch("SELECT id FROM consumables WHERE hbs_id = ?", [$hbsId])) {
                    continue;
                }
            }
            $stok = max(0, (int)(isset($cols[4]) ? $cols[4] : 0));
            $db->execute(
                "INSERT INTO consumables (hbs_id, nama_barang, kategori, satuan, stok_saat_ini, stok_minimum, lokasi_simpan, catatan) VALUES (?,?,?,?,?,?,?,?)",
                [
                    $hbsId,
                    $nama,
                    trim(isset($cols[2]) ? $cols[2] : '') ?: 'ATK / Habis Pakai',
                    trim(isset($cols[3]) ? $cols[3] : '') ?: 'Pcs',
                    $stok,
                    max(0, (int)(isset($cols[5]) ? $cols[5] : 5)),
                    trim(isset($cols[6]) ? $cols[6] : '') ?: 'Gudang Sarpras',
                    trim(isset($cols[7]) ? $cols[7] : ''),
                ]
            );
            $imported++;
        }
        View::flash('success', "Import selesai: {$imported} jenis barang habis pakai berhasil ditambahkan.");
        header('Location: ' . View::url('consumables'));
        exit;
    }
}
