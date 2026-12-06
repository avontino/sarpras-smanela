<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <form method="GET" action="index.php" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="route" value="assets">
        <input type="text" name="q" value="<?= View::e($filters['q']) ?>" placeholder="Cari ID, kode, nama barang..."
               class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm w-56 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <select name="kategori" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= View::e($c['name']) ?>" <?= $filters['kategori'] === $c['name'] ? 'selected' : '' ?>><?= View::e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="lokasi" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm">
            <option value="">Semua Ruangan</option>
            <?php foreach ($rooms as $r): ?>
                <option value="<?= View::e($r['name']) ?>" <?= $filters['lokasi'] === $r['name'] ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm">
            <option value="">Semua Status</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?= View::e($s['name']) ?>" <?= $filters['status'] === $s['name'] ? 'selected' : '' ?>><?= View::e($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900">Filter</button>
    </form>

    <?php if (Auth::hasRole(['admin'])): ?>
        <a href="<?= View::url('assets/create') ?>" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-sm">
            + Tambah Aset
        </a>
    <?php endif; ?>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Asset ID</th>
                    <th class="px-4 py-3">Nama Barang</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Lokasi Terkini</th>
                    <th class="px-4 py-3">PIC</th>
                    <th class="px-4 py-3">Kondisi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($assets)): ?>
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">Tidak ada data aset ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($assets as $a): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-indigo-700">
                                <a href="<?= View::url('assets/show') ?>&id=<?= urlencode($a['asset_id']) ?>" class="hover:underline"><?= View::e($a['asset_id']) ?></a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($a['foto_path'])): ?>
                                        <img src="<?= View::e($a['foto_path']) ?>" alt="Foto" class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0">
                                    <?php else: ?>
                                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center text-[10px] shrink-0">No Foto</div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="font-medium text-slate-900"><?= View::e($a['nama_barang']) ?></div>
                                        <div class="text-xs text-slate-400"><?= View::e($a['kode_inventaris']) ?> • <?= View::e($a['merek']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600"><?= View::e($a['kategori']) ?></td>
                            <td class="px-4 py-3 text-slate-700"><?= View::e($a['lokasi_terkini']) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= View::e($a['pic_terkini']) ?></td>
                            <td class="px-4 py-3"><?= View::statusBadge($a['kondisi_terkini']) ?></td>
                            <td class="px-4 py-3"><?= View::statusBadge($a['status_operasional']) ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="<?= View::url('assets/show') ?>&id=<?= urlencode($a['asset_id']) ?>" class="text-indigo-600 hover:underline font-medium text-xs">Detail</a>
                                <?php if (Auth::hasRole(['admin'])): ?>
                                    <a href="<?= View::url('assets/edit') ?>&id=<?= urlencode($a['asset_id']) ?>" class="ml-3 text-slate-500 hover:text-slate-800 text-xs">Edit</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
