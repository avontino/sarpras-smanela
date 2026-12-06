<div x-data="{ showForm: false }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Catat perpindahan lokasi/ruangan atau penanggung jawab aset.</p>
        <?php if (Auth::hasRole(['admin'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">+ Catat Mutasi</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin'])): ?>
        <form x-show="showForm" style="display:none;" method="POST" action="<?= View::url('mutations/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><label class="text-xs font-semibold text-slate-600">Pilih Aset</label>
                    <select name="asset_id" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <?php foreach ($assets as $a): ?><option value="<?= View::e($a['asset_id']) ?>"><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?> (<?= View::e($a['lokasi_terkini']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Tanggal Mutasi</label><input type="date" name="tanggal_mutasi" value="<?= date('Y-m-d') ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Lokasi Baru</label><select name="lokasi_baru" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($rooms as $r): ?><option><?= View::e($r['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">PIC Baru</label><select name="pic_baru" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($pics as $p): ?><option><?= View::e($p['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Nomor BA (Opsional)</label><input type="text" name="nomor_ba" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Alasan Mutasi</label><input type="text" name="alasan_mutasi" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="catatan" value=""></div>
            </div>
            <div class="mt-4 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Simpan Mutasi</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Aset</th><th class="px-4 py-3">Perpindahan Lokasi</th><th class="px-4 py-3">PIC Baru</th><th class="px-4 py-3">Alasan</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['mutasi_id']) ?></td>
                        <td class="px-4 py-3 text-xs"><?= View::tgl($it['tanggal_mutasi']) ?></td>
                        <td class="px-4 py-3"><div class="font-medium"><?= View::e($it['nama_barang'] ?: $it['asset_id']) ?></div><div class="font-mono text-xs text-indigo-600"><?= View::e($it['asset_id']) ?></div></td>
                        <td class="px-4 py-3 text-xs"><?= View::e($it['lokasi_sebelum']) ?> &rarr; <b><?= View::e($it['lokasi_baru']) ?></b></td>
                        <td class="px-4 py-3 text-xs"><?= View::e($it['pic_baru']) ?></td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?= View::e($it['alasan_mutasi']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
