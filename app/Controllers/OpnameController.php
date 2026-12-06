<?php

class OpnameController
{
    // --- 09_STOCK_OPNAME ---
    public function opnames()
    {
        Auth::requireRole(['admin', 'principal', 'technician']);
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT o.*, a.nama_barang FROM stock_opnames o LEFT JOIN assets a ON a.asset_id = o.asset_id ORDER BY o.tanggal_opname DESC, o.id DESC");
        $assets = $db->fetchAll("SELECT asset_id, nama_barang, lokasi_terkini, jumlah FROM assets WHERE status_operasional <> 'DIHAPUS' ORDER BY asset_id");
        $rooms = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'RUANGAN' AND status_aktif = 'AKTIF' ORDER BY name");
        $preselect = isset($_GET['asset_id']) ? trim($_GET['asset_id']) : '';

        View::render('opname/index', [
            'pageTitle' => 'Stock Opname Aset',
            'items' => $items,
            'assets' => $assets,
            'rooms' => $rooms,
            'preselect' => $preselect,
        ]);
    }

    public function storeOpname()
    {
        Auth::requireRole(['admin', 'technician']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$assetId]);
        if (!$asset) {
            View::flash('error', 'Asset ID tidak ditemukan.');
            header('Location: ' . View::url('opnames'));
            exit;
        }
        $lokasiFisik = trim($_POST['lokasi_fisik']);
        $jumlahFisik = (int)$_POST['jumlah_fisik'];
        $kondisiFisik = $_POST['kondisi_fisik'];
        $selisih = $jumlahFisik - (int)$asset['jumlah'];

        // 6-tier prioritas temuan
        $temuan = 'SESUAI';
        if ($kondisiFisik === 'TIDAK DITEMUKAN' || $jumlahFisik === 0) {
            $temuan = 'TIDAK DITEMUKAN';
        } elseif ($selisih !== 0) {
            $temuan = 'JUMLAH SELISIH';
        } elseif ($lokasiFisik !== '' && $lokasiFisik !== $asset['lokasi_terkini']) {
            $temuan = 'PINDAH LOKASI';
        } elseif ($kondisiFisik !== $asset['kondisi_terkini']) {
            $temuan = 'KONDISI BERUBAH';
        }

        $code = AssetSync::nextCode('stock_opnames', 'opname_id', 'OP', 3);
        $db->execute(
            "INSERT INTO stock_opnames (opname_id, tanggal_opname, asset_id, lokasi_sistem, lokasi_fisik, jumlah_sistem, jumlah_fisik, kondisi_fisik, selisih_jumlah, status_temuan, status_tindak_lanjut, pemeriksa, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $_POST['tanggal_opname'] ?: date('Y-m-d'),
                $assetId,
                $asset['lokasi_terkini'],
                $lokasiFisik,
                (int)$asset['jumlah'],
                $jumlahFisik,
                $kondisiFisik,
                $selisih,
                $temuan,
                $temuan === 'SESUAI' ? 'SELESAI' : 'OPEN',
                trim($_POST['pemeriksa']) ?: Auth::user()['name'],
                trim($_POST['catatan']),
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Opname ' . $code . ' dicatat. Status Temuan: ' . $temuan);
        header('Location: ' . View::url('opnames'));
        exit;
    }

    // --- 10_PENGHAPUSAN ---
    public function disposals()
    {
        Auth::requireRole(['admin', 'principal']);
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT d.*, a.nama_barang FROM disposals d LEFT JOIN assets a ON a.asset_id = d.asset_id ORDER BY d.tanggal_usulan DESC, d.id DESC");
        $assets = $db->fetchAll("SELECT asset_id, nama_barang, kondisi_terkini FROM assets WHERE status_operasional <> 'DIHAPUS' ORDER BY asset_id");

        View::render('opname/disposals', [
            'pageTitle' => 'Usulan Penghapusan Internal',
            'items' => $items,
            'assets' => $assets,
        ]);
    }

    public function storeDisposal()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $assetId = trim($_POST['asset_id']);
        $asset = $db->fetch("SELECT * FROM assets WHERE asset_id = ?", [$assetId]);
        if (!$asset) {
            View::flash('error', 'Asset ID tidak ditemukan.');
            header('Location: ' . View::url('disposals'));
            exit;
        }
        $code = AssetSync::nextCode('disposals', 'usulan_hapus_id', 'HP', 3);
        $db->execute(
            "INSERT INTO disposals (usulan_hapus_id, tanggal_usulan, asset_id, kondisi_terkini, alasan_usulan, estimasi_nilai_sisa, rekomendasi, status_persetujuan, status_eksekusi, catatan)
             VALUES (?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $_POST['tanggal_usulan'] ?: date('Y-m-d'),
                $assetId,
                $asset['kondisi_terkini'],
                trim($_POST['alasan_usulan']),
                (float)$_POST['estimasi_nilai_sisa'],
                trim($_POST['rekomendasi']),
                'DIAJUKAN',
                'BELUM',
                trim($_POST['catatan']),
            ]
        );
        AssetSync::syncAsset($assetId);
        View::flash('success', 'Usulan penghapusan ' . $code . ' diajukan.');
        header('Location: ' . View::url('disposals'));
        exit;
    }

    public function decideDisposal()
    {
        Auth::requireRole(['admin', 'principal']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['disposal_id'];
        $disp = $db->fetch("SELECT * FROM disposals WHERE id = ?", [$id]);
        if ($disp) {
            $statusPersetujuan = $_POST['status_persetujuan'];
            $statusEksekusi = isset($_POST['status_eksekusi']) ? $_POST['status_eksekusi'] : $disp['status_eksekusi'];
            $tglKeputusan = in_array($statusPersetujuan, ['DISETUJUI', 'DITOLAK'], true) ? date('Y-m-d') : $disp['tanggal_keputusan'];
            $tglEksekusi = ($statusEksekusi === 'SELESAI') ? date('Y-m-d') : null;
            $db->execute(
                "UPDATE disposals SET status_persetujuan = ?, tanggal_keputusan = ?, nomor_dokumen_internal = ?, status_eksekusi = ?, tanggal_eksekusi = ? WHERE id = ?",
                [$statusPersetujuan, $tglKeputusan, trim($_POST['nomor_dokumen_internal']), $statusEksekusi, $tglEksekusi, $id]
            );
            AssetSync::syncAsset($disp['asset_id']);
            View::flash('success', 'Keputusan penghapusan ' . $disp['usulan_hapus_id'] . ' diperbarui.');
        }
        header('Location: ' . View::url('disposals'));
        exit;
    }

    // --- 11_RENCANA_KEBUTUHAN ---
    public function plans()
    {
        Auth::requireRole(['admin', 'principal']);
        $db = Database::getInstance();
        $items = $db->fetchAll("SELECT * FROM procurement_plans ORDER BY tanggal_usulan DESC, id DESC");
        $categories = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'KATEGORI' AND status_aktif = 'AKTIF' ORDER BY name");
        $funds = $db->fetchAll("SELECT name FROM ref_items WHERE group_type = 'SUMBER_DANA' AND status_aktif = 'AKTIF' ORDER BY id");

        View::render('opname/plans', [
            'pageTitle' => 'Rencana Kebutuhan Sarpras',
            'items' => $items,
            'categories' => $categories,
            'funds' => $funds,
        ]);
    }

    public function storePlan()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $code = AssetSync::nextCode('procurement_plans', 'kebutuhan_id', 'KB', 3);
        $saatIni = (int)$_POST['jumlah_saat_ini'];
        $ideal = max(1, (int)$_POST['jumlah_ideal']);
        $kurang = max(0, $ideal - $saatIni);
        $diusulkan = max(1, (int)$_POST['jumlah_diusulkan']);
        $harga = (float)$_POST['estimasi_harga_satuan'];

        $db->execute(
            "INSERT INTO procurement_plans (kebutuhan_id, tanggal_usulan, unit_pengusul, nama_barang, kategori, jenis_kebutuhan, jumlah_saat_ini, jumlah_ideal, kekurangan, jumlah_diusulkan, estimasi_harga_satuan, estimasi_total, prioritas, alasan, target_periode, sumber_dana_rencana, status_persetujuan)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                date('Y-m-d'),
                trim($_POST['unit_pengusul']),
                trim($_POST['nama_barang']),
                $_POST['kategori'],
                $_POST['jenis_kebutuhan'],
                $saatIni,
                $ideal,
                $kurang,
                $diusulkan,
                $harga,
                $diusulkan * $harga,
                $_POST['prioritas'],
                trim($_POST['alasan']),
                trim($_POST['target_periode']),
                $_POST['sumber_dana_rencana'],
                'DIAJUKAN',
            ]
        );
        View::flash('success', 'Usulan kebutuhan ' . $code . ' berhasil ditambahkan.');
        header('Location: ' . View::url('plans'));
        exit;
    }

    public function decidePlan()
    {
        Auth::requireRole(['admin', 'principal']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['plan_id'];
        $db->execute("UPDATE procurement_plans SET status_persetujuan = ? WHERE id = ?", [$_POST['status_persetujuan'], $id]);
        View::flash('success', 'Status usulan kebutuhan diperbarui.');
        header('Location: ' . View::url('plans'));
        exit;
    }
}
