<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $asset ? View::e($asset['nama_barang']) . ' (' . View::e($asset['asset_id']) . ')' : 'Aset Tidak Ditemukan' ?> — SMART SARPRAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
<header class="bg-white border-b border-slate-200 sticky top-0 z-20">
    <div class="max-w-2xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <img src="assets/img/logo-smanela.png" alt="Logo SMANELA" class="w-10 h-10 object-contain shrink-0">
            <div class="min-w-0">
                <div class="font-bold text-slate-900 text-sm truncate">Identitas Aset Sekolah</div>
                <div class="text-[11px] text-slate-500 truncate"><?= View::e($school ? $school['school_name'] : 'SMANELA') ?></div>
            </div>
        </div>
        <a href="<?= View::url('portal') ?>" class="shrink-0 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
            Portal Sarpras
        </a>
    </div>
</header>

<main class="max-w-2xl mx-auto px-4 py-6">
    <?php if (!$asset): ?>
        <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-sm text-center">
            <div class="text-lg font-bold text-slate-900 mb-1">Aset Tidak Ditemukan</div>
            <p class="text-xs text-slate-500 mb-4">Kode aset tidak terdaftar atau sudah dihapus dari sistem.</p>
            <a href="<?= View::url('portal') ?>" class="inline-block px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Kembali ke Portal</a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <?php if (!empty($asset['foto_path'])): ?>
                <div class="bg-slate-100 border-b border-slate-200 flex justify-center p-4">
                    <img src="<?= View::e($asset['foto_path']) ?>" alt="<?= View::e($asset['nama_barang']) ?>" class="max-h-64 rounded-xl object-contain">
                </div>
            <?php endif; ?>

            <div class="p-6">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
                    <div>
                        <div class="font-mono text-xs font-bold text-indigo-600"><?= View::e($asset['asset_id']) ?> • <?= View::e($asset['kode_inventaris']) ?></div>
                        <h1 class="text-xl font-bold text-slate-900 mt-0.5"><?= View::e($asset['nama_barang']) ?></h1>
                        <p class="text-xs text-slate-500 mt-0.5"><?= View::e($asset['kategori']) ?> • <?= View::e($asset['merek']) ?> <?= View::e($asset['spesifikasi']) ?></p>
                    </div>
                    <div class="flex gap-1.5">
                        <?= View::statusBadge($asset['kondisi_terkini']) ?>
                        <?= View::statusBadge($asset['status_operasional']) ?>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 text-xs pt-4 border-t border-slate-100">
                    <div><span class="text-slate-400 block">Lokasi Terkini</span><span class="font-semibold text-slate-800"><?= View::e($asset['lokasi_terkini']) ?></span></div>
                    <div><span class="text-slate-400 block">Penanggung Jawab (PIC)</span><span class="font-semibold text-slate-800"><?= View::e($asset['pic_terkini']) ?></span></div>
                    <div><span class="text-slate-400 block">Jumlah</span><span class="font-semibold text-slate-800"><?= (int)$asset['jumlah'] ?> <?= View::e($asset['satuan']) ?></span></div>
                    <div><span class="text-slate-400 block">Tanggal Perolehan</span><span class="font-semibold text-slate-800"><?= View::tgl($asset['tanggal_perolehan']) ?></span></div>
                    <div><span class="text-slate-400 block">Sumber / Dana</span><span class="font-semibold text-slate-800"><?= View::e($asset['sumber_perolehan']) ?> (<?= View::e($asset['sumber_dana']) ?>)</span></div>
                    <div><span class="text-slate-400 block">Nilai Perolehan</span><span class="font-semibold text-slate-800"><?= View::rupiah($asset['nilai_perolehan']) ?></span></div>
                    <?php if (!empty($asset['nomor_seri'])): ?>
                        <div class="col-span-2"><span class="text-slate-400 block">Nomor Seri</span><span class="font-semibold text-slate-800"><?= View::e($asset['nomor_seri']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($asset['catatan'])): ?>
                        <div class="col-span-2"><span class="text-slate-400 block">Catatan</span><span class="text-slate-700"><?= View::e($asset['catatan']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap gap-2.5">
                    <?php if ($asset['status_operasional'] === 'TERSEDIA' && (!isset($asset['bisa_dipinjam']) || $asset['bisa_dipinjam'] !== 'TIDAK')): ?>
                        <a href="<?= View::url('portal') ?>&tab=loan&asset_id=<?= urlencode($asset['asset_id']) ?>" class="flex-1 text-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
                            Pinjam Barang Ini
                        </a>
                    <?php endif; ?>
                    <a href="<?= View::url('portal') ?>&tab=damage&asset_id=<?= urlencode($asset['asset_id']) ?>" class="flex-1 text-center px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm">
                        Lapor Kerusakan
                    </a>
                    <a href="<?= View::url('assets/show') ?>&id=<?= urlencode($asset['asset_id']) ?>" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                        Detail Admin
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
