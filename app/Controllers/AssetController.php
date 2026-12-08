<?php

class AssetController
{
    public function index()
    {
        Auth::requireLogin();
        $db = Database::getInstance();

        $q = trim(isset($_GET['q']) ? $_GET['q'] : '');
        $kategori = trim(isset($_GET['kategori']) ? $_GET['kategori'] : '');
        $lokasi = trim(isset($_GET['lokasi']) ? $_GET['lokasi'] : '');
        $status = trim(isset($_GET['status']) ? $_GET['status'] : '');

        $where = ["1=1"];
        $params = [];
        if ($q !== '') {
            $where[] = "(asset_id LIKE ? OR kode_inventaris LIKE ? OR nama_barang LIKE ? OR merek LIKE ?)";
            $like = '%' . $q . '%';
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if ($kategori !== '') {
            $where[] = "kategori = ?";
            $params[] = $kategori;
        }
        if ($lokasi !== '') {
            $where[] = "lokasi_terkini = ?";
            $params[] = $lokasi;
        }
        if ($status !== '') {
            $where[] = "status_operasional = ?";
            $params[] = $status;
        }

        $sql = "SELECT * FROM assets WHERE " . implode(' AND ', $where) . " ORDER BY asset_id DESC";
        $assets = $db->fetchAll($sql, $params);

        $categories = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'KATEGORI' AND status_aktif = 'AKTIF' ORDER BY name");
        $rooms = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'RUANGAN' AND status_aktif = 'AKTIF' ORDER BY name");
        $statuses = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'STATUS_OP' AND status_aktif = 'AKTIF' ORDER BY id");

        View::render('assets/index', [
            'pageTitle' => 'Master Aset Sekolah',
            'assets' => $assets,
            'categories' => $categories,
            'rooms' => $rooms,
            'statuses' => $statuses,
            'filters' => ['q' => $q, 'kategori' => $kategori, 'lokasi' => $lokasi, 'status' => $status],
        ]);
    }

    public function show()
    {
        Auth::requireLogin();
        $id = trim(isset($_GET['id']) ? $_GET['id'] : '');
        $db = Database::getInstance();
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$id]);
        if (!$asset) {
            View::flash('error', 'Aset tidak ditemukan: ' . $id);
            header('Location: ' . View::url('assets'));
            exit;
        }

        $mutations = $db->fetchAll("SELECT * FROM mutations WHERE asset_id = ? ORDER BY tanggal_mutasi DESC, id DESC", [$id]);
        $loans = $db->fetchAll("SELECT * FROM loans WHERE asset_id = ? ORDER BY tanggal_pinjam DESC, id DESC", [$id]);
        $damages = $db->fetchAll("SELECT * FROM damages WHERE asset_id = ? ORDER BY tanggal_lapor DESC, id DESC", [$id]);
        $maintLogs = $db->fetchAll("SELECT * FROM maintenance_logs WHERE asset_id = ? ORDER BY tanggal_mt DESC, id DESC", [$id]);
        $opnames = $db->fetchAll("SELECT * FROM stock_opnames WHERE asset_id = ? ORDER BY tanggal_opname DESC, id DESC", [$id]);

        View::render('assets/show', [
            'pageTitle' => 'Detail Aset — ' . $asset['asset_id'],
            'asset' => $asset,
            'mutations' => $mutations,
            'loans' => $loans,
            'damages' => $damages,
            'maintLogs' => $maintLogs,
            'opnames' => $opnames,
        ]);
    }

    public function create()
    {
        Auth::requireRole(['admin']);
        $db = Database::getInstance();
        $nextId = AssetSync::nextCode('assets', 'asset_id', 'AST', 4);
        View::render('assets/form', [
            'pageTitle' => 'Tambah Aset Baru',
            'asset' => null,
            'nextId' => $nextId,
            'refs' => $this->getRefs($db),
        ]);
    }

    public function store()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();

        $assetId = trim($_POST['asset_id']);
        if ($assetId === '') {
            $assetId = AssetSync::nextCode('assets', 'asset_id', 'AST', 4);
        }
        $exists = $db->fetch("SELECT id FROM assets WHERE asset_id = ?", [$assetId]);
        if ($exists) {
            View::flash('error', 'Asset ID sudah digunakan: ' . $assetId);
            header('Location: ' . View::url('assets/create'));
            exit;
        }

        $tgl = $_POST['tanggal_perolehan'] ?: date('Y-m-d');
        $tahun = (int)date('Y', strtotime($tgl));
        $lokasi = $_POST['lokasi_awal'];
        $pic = $_POST['pic_awal'];
        $kondisi = $_POST['kondisi_awal'];

        $foto = AssetSync::handleUpload('foto', 'aset');

        $db->execute(
            "INSERT INTO assets (asset_id, kode_inventaris, nama_barang, kategori, merek, spesifikasi, nomor_seri, tanggal_perolehan, tahun_perolehan, sumber_perolehan, sumber_dana, lokasi_awal, pic_awal, jumlah, satuan, nilai_perolehan, kondisi_awal, usia_manfaat_tahun, referensi_dokumen, foto_path, lokasi_terkini, pic_terkini, kondisi_terkini, status_operasional, bisa_dipinjam, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $assetId,
                trim($_POST['kode_inventaris']),
                trim($_POST['nama_barang']),
                $_POST['kategori'],
                trim($_POST['merek']),
                trim($_POST['spesifikasi']),
                trim($_POST['nomor_seri']),
                $tgl,
                $tahun,
                $_POST['sumber_perolehan'],
                $_POST['sumber_dana'],
                $lokasi,
                $pic,
                max(1, (int)$_POST['jumlah']),
                $_POST['satuan'],
                (float)$_POST['nilai_perolehan'],
                $kondisi,
                max(1, (int)$_POST['usia_manfaat_tahun']),
                trim($_POST['referensi_dokumen']),
                $foto,
                $lokasi,
                $pic,
                $kondisi,
                strtoupper($kondisi) === 'RUSAK BERAT' ? 'TIDAK LAYAK' : 'TERSEDIA',
                isset($_POST['bisa_dipinjam']) ? $_POST['bisa_dipinjam'] : 'HARIAN',
                trim($_POST['catatan']),
            ]
        );

        View::flash('success', 'Aset ' . $assetId . ' berhasil ditambahkan.');
        header('Location: ' . View::url('assets/show') . '&id=' . urlencode($assetId));
        exit;
    }

    public function edit()
    {
        Auth::requireRole(['admin']);
        $id = trim(isset($_GET['id']) ? $_GET['id'] : '');
        $db = Database::getInstance();
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$id]);
        if (!$asset) {
            View::flash('error', 'Aset tidak ditemukan.');
            header('Location: ' . View::url('assets'));
            exit;
        }
        View::render('assets/form', [
            'pageTitle' => 'Edit Aset — ' . $asset['asset_id'],
            'asset' => $asset,
            'nextId' => $asset['asset_id'],
            'refs' => $this->getRefs($db),
        ]);
    }

    public function update()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);
        $tgl = $_POST['tanggal_perolehan'] ?: date('Y-m-d');
        $tahun = (int)date('Y', strtotime($tgl));

        $existing = $db->fetch("SELECT foto_path FROM assets WHERE asset_id = ?", [$assetId]);
        $foto = AssetSync::handleUpload('foto', 'aset');
        if ($foto === '' && $existing) {
            $foto = isset($existing['foto_path']) ? $existing['foto_path'] : '';
        }

        $db->execute(
            "UPDATE assets SET kode_inventaris=?, nama_barang=?, kategori=?, merek=?, spesifikasi=?, nomor_seri=?, tanggal_perolehan=?, tahun_perolehan=?, sumber_perolehan=?, sumber_dana=?, lokasi_awal=?, pic_awal=?, jumlah=?, satuan=?, nilai_perolehan=?, kondisi_awal=?, usia_manfaat_tahun=?, referensi_dokumen=?, foto_path=?, bisa_dipinjam=?, catatan=? WHERE asset_id=?",
            [
                trim($_POST['kode_inventaris']),
                trim($_POST['nama_barang']),
                $_POST['kategori'],
                trim($_POST['merek']),
                trim($_POST['spesifikasi']),
                trim($_POST['nomor_seri']),
                $tgl,
                $tahun,
                $_POST['sumber_perolehan'],
                $_POST['sumber_dana'],
                $_POST['lokasi_awal'],
                $_POST['pic_awal'],
                max(1, (int)$_POST['jumlah']),
                $_POST['satuan'],
                (float)$_POST['nilai_perolehan'],
                $_POST['kondisi_awal'],
                max(1, (int)$_POST['usia_manfaat_tahun']),
                trim($_POST['referensi_dokumen']),
                $foto,
                isset($_POST['bisa_dipinjam']) ? $_POST['bisa_dipinjam'] : 'HARIAN',
                trim($_POST['catatan']),
                $assetId,
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Data aset ' . $assetId . ' diperbarui.');
        header('Location: ' . View::url('assets/show') . '&id=' . urlencode($assetId));
        exit;
    }

    public function labels()
    {
        Auth::requireRole(['admin']);
        $db = Database::getInstance();
        $school = $db->fetch("SELECT * FROM school_configs LIMIT 1");
        $lokasi = trim(isset($_GET['lokasi']) ? $_GET['lokasi'] : '');
        $sql = "SELECT * FROM assets WHERE status_operasional <> 'DIHAPUS'";
        $params = [];
        if ($lokasi !== '') {
            $sql .= " AND lokasi_terkini = ?";
            $params[] = $lokasi;
        }
        $sql .= " ORDER BY asset_id ASC";
        $assets = $db->fetchAll($sql, $params);
        $rooms = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'RUANGAN' AND status_aktif = 'AKTIF' ORDER BY name");

        View::render('assets/labels', [
            'pageTitle' => 'Cetak Label QR Aset',
            'school' => $school,
            'assets' => $assets,
            'rooms' => $rooms,
            'selectedRoom' => $lokasi,
        ]);
    }

    public function exportCsv()
    {
        Auth::requireRole(['admin', 'principal']);
        $db = Database::getInstance();
        $rows = $db->fetchAll("SELECT asset_id, kode_inventaris, nama_barang, kategori, merek, spesifikasi, nomor_seri, tanggal_perolehan, sumber_perolehan, sumber_dana, lokasi_terkini, pic_terkini, jumlah, satuan, nilai_perolehan, kondisi_terkini, status_operasional, bisa_dipinjam, catatan FROM assets ORDER BY asset_id ASC");

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="master_aset_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Asset_ID', 'Kode_Inventaris', 'Nama_Barang', 'Kategori', 'Merek', 'Spesifikasi', 'Nomor_Seri', 'Tanggal_Perolehan', 'Sumber_Perolehan', 'Sumber_Dana', 'Lokasi', 'PIC', 'Jumlah', 'Satuan', 'Nilai_Perolehan', 'Kondisi', 'Status_Operasional', 'Bisa_Dipinjam', 'Catatan']);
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
        header('Content-Disposition: attachment; filename="template_import_aset_smanela.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Asset_ID', 'Kode_Inventaris', 'Nama_Barang', 'Kategori', 'Merek', 'Spesifikasi', 'Nomor_Seri', 'Tanggal_Perolehan', 'Sumber_Perolehan', 'Sumber_Dana', 'Lokasi', 'PIC', 'Jumlah', 'Satuan', 'Nilai_Perolehan', 'Kondisi', 'Bisa_Dipinjam', 'Catatan']);
        fputcsv($out, ['', 'INV-001', 'Proyektor Epson EB-X500', 'Elektronik', 'Epson', '3600 Lumens HDMI', 'SN123456', date('Y-m-d'), 'Pembelian', 'BOS', 'Ruang TU', 'Staf Sarpras', '1', 'Unit', '6500000', 'BAIK', 'HARIAN', 'Contoh barang pinjaman harian']);
        fputcsv($out, ['', 'INV-002', 'Speaker Portable Wireless', 'Elektronik', 'Baretone', '15 Inch Bluetooth + 2 Mic', 'SN789012', date('Y-m-d'), 'Pembelian', 'Komite', 'Ruang TU', 'Staf Sarpras', '1', 'Unit', '3200000', 'BAIK', 'HARIAN', 'Contoh barang pinjaman harian']);
        fputcsv($out, ['', 'INV-003', 'Meja & Kursi Siswa', 'Mebelair', 'Olympic', 'Kayu Jati / Besi', '-', date('Y-m-d'), 'Pembelian', 'BOS', 'Ruang Kelas X1', 'Wali Kelas X1', '36', 'Set', '450000', 'BAIK', 'TIDAK', 'Contoh aset tetap ruangan (tidak dipinjamkan)']);
        fclose($out);
        exit;
    }

    public function importCsv()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        if (empty($_FILES['csv_file']['tmp_name']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            View::flash('error', 'Pilih file CSV yang valid untuk diimpor.');
            header('Location: ' . View::url('assets'));
            exit;
        }

        $content = file_get_contents($_FILES['csv_file']['tmp_name']);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split("/\r\n|\n|\r/", $content);
        if (count($lines) < 2) {
            View::flash('error', 'File CSV kosong atau hanya berisi header.');
            header('Location: ' . View::url('assets'));
            exit;
        }

        $delim = (substr_count($lines[0], ';') > substr_count($lines[0], ',')) ? ';' : ',';
        $db = Database::getInstance();
        $imported = 0;
        $skipped = 0;

        for ($i = 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                continue;
            }
            $cols = str_getcsv($lines[$i], $delim);
            $nama = trim(isset($cols[2]) ? $cols[2] : '');
            if ($nama === '') {
                $skipped++;
                continue;
            }

            $assetId = trim(isset($cols[0]) ? $cols[0] : '');
            if ($assetId === '') {
                $assetId = AssetSync::nextCode('assets', 'asset_id', 'AST', 4);
            } else {
                $exists = $db->fetch("SELECT id FROM assets WHERE asset_id = ?", [$assetId]);
                if ($exists) {
                    $skipped++;
                    continue;
                }
            }

            $tgl = trim(isset($cols[7]) ? $cols[7] : '') ?: date('Y-m-d');
            $ts = strtotime($tgl);
            $tglFmt = $ts ? date('Y-m-d', $ts) : date('Y-m-d');
            $tahun = (int)date('Y', strtotime($tglFmt));
            $lokasi = trim(isset($cols[10]) ? $cols[10] : '') ?: 'Gudang';
            $pic = trim(isset($cols[11]) ? $cols[11] : '') ?: 'Staf Sarpras';
            $kondisi = strtoupper(trim(isset($cols[15]) ? $cols[15] : '')) ?: 'BAIK';
            $bisaPinjam = strtoupper(trim(isset($cols[16]) ? $cols[16] : '')) ?: 'HARIAN';
            if (!in_array($bisaPinjam, ['HARIAN', 'KHUSUS', 'TIDAK'], true)) {
                $bisaPinjam = 'HARIAN';
            }

            $db->execute(
                "INSERT INTO assets (asset_id, kode_inventaris, nama_barang, kategori, merek, spesifikasi, nomor_seri, tanggal_perolehan, tahun_perolehan, sumber_perolehan, sumber_dana, lokasi_awal, pic_awal, jumlah, satuan, nilai_perolehan, kondisi_awal, lokasi_terkini, pic_terkini, kondisi_terkini, status_operasional, bisa_dipinjam, catatan)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $assetId,
                    trim(isset($cols[1]) ? $cols[1] : ''),
                    $nama,
                    trim(isset($cols[3]) ? $cols[3] : '') ?: 'Lainnya',
                    trim(isset($cols[4]) ? $cols[4] : ''),
                    trim(isset($cols[5]) ? $cols[5] : ''),
                    trim(isset($cols[6]) ? $cols[6] : ''),
                    $tglFmt,
                    $tahun,
                    trim(isset($cols[8]) ? $cols[8] : '') ?: 'Pembelian',
                    trim(isset($cols[9]) ? $cols[9] : '') ?: 'BOS',
                    $lokasi,
                    $pic,
                    max(1, (int)(isset($cols[12]) ? $cols[12] : 1)),
                    trim(isset($cols[13]) ? $cols[13] : '') ?: 'Unit',
                    (float)preg_replace('/[^0-9.]/', '', isset($cols[14]) ? $cols[14] : '0'),
                    $kondisi,
                    $lokasi,
                    $pic,
                    $kondisi,
                    $kondisi === 'RUSAK BERAT' ? 'TIDAK LAYAK' : 'TERSEDIA',
                    $bisaPinjam,
                    trim(isset($cols[17]) ? $cols[17] : ''),
                ]
            );
            $imported++;
        }

        View::flash('success', "Import selesai: {$imported} aset berhasil ditambahkan" . ($skipped > 0 ? ", {$skipped} baris dilewati (kosong/duplikat)." : '.'));
        header('Location: ' . View::url('assets'));
        exit;
    }

    private function getRefs($db)
    {
        $groups = ['KATEGORI', 'RUANGAN', 'PIC', 'KONDISI', 'SUMBER_PEROLEHAN', 'SUMBER_DANA', 'SATUAN'];
        $refs = [];
        foreach ($groups as $g) {
            $refs[$g] = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = ? AND status_aktif = 'AKTIF' ORDER BY id", [$g]);
        }
        return $refs;
    }
}
