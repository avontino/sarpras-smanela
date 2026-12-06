<div x-data="{ showForm: <?= $preselect ? 'true' : 'false' ?> }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Catat hasil pengecekan fisik aset saat stock opname.</p>
        <?php if (Auth::hasRole(['admin', 'technician'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">+ Catat Opname</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin', 'technician'])): ?>
        <form x-show="showForm" style="<?= $preselect ? '' : 'display:none;' ?>" method="POST" action="<?= View::url('opnames/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div><label class="text-xs font-semibold text-slate-600">Pilih Aset</label>
                <select name="asset_id" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                    <?php foreach ($assets as $a): ?><option value="<?= View::e($a['asset_id']) ?>" <?= $preselect === $a['asset_id'] ? 'selected' : '' ?>><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?> (<?= View::e($a['lokasi_terkini']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div><label class="text-xs font-semibold text-slate-600">Lokasi Fisik Ditemukan</label>
                <select name="lokasi_fisik" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($rooms as $r): ?><option><?= View::e($r['name']) ?></option><?php endforeach; ?></select>
            </div>
            <div><label class="text-xs font-semibold text-slate-600">Jumlah Fisik</label><input type="number" name="jumlah_fisik" value="1" min="0" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Kondisi Fisik</label>
                <select name="kondisi_fisik" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>BAIK</option><option>RUSAK RINGAN</option><option>RUSAK SEDANG</option><option>RUSAK BERAT</option><option>TIDAK DITEMUKAN</option></select>
            </div>
            <div><label class="text-xs font-semibold text-slate-600">Pemeriksa</label><input type="text" name="pemeriksa" value="<?= View::e(Auth::user()['name']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="tanggal_opname" value="<?= date('Y-m-d') ?>"></div>
            <div><label class="text-xs font-semibold text-slate-600">Catatan</label><input type="text" name="catatan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div class="sm:col-span-3 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">Simpan Hasil Opname</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Aset</th><th class="px-4 py-3">Sistem vs Fisik</th><th class="px-4 py-3">Temuan</th><th class="px-4 py-3">Pemeriksa</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['opname_id']) ?></td>
                        <td class="px-4 py-3 text-xs"><?= View::tgl($it['tanggal_opname']) ?></td>
                        <td class="px-4 py-3"><div class="font-medium"><?= View::e($it['nama_barang'] ?: $it['asset_id']) ?></div><div class="font-mono text-xs text-indigo-600"><?= View::e($it['asset_id']) ?></div></td>
                        <td class="px-4 py-3 text-xs">Lokasi: <?= View::e($it['lokasi_sistem']) ?> &rarr; <b><?= View::e($it['lokasi_fisik']) ?></b><br>Jumlah: <?= (int)$it['jumlah_sistem'] ?> &rarr; <b><?= (int)$it['jumlah_fisik'] ?></b></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['status_temuan']) ?></td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?= View::e($it['pemeriksa']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
