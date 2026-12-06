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
