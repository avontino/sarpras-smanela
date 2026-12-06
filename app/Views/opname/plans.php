<div x-data="{ showForm: false }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Daftar usulan kebutuhan pengadaan/perbaikan sarana sekolah.</p>
        <?php if (Auth::hasRole(['admin'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">+ Tambah Rencana</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin'])): ?>
        <form x-show="showForm" style="display:none;" method="POST" action="<?= View::url('plans/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div><label class="text-xs font-semibold text-slate-600">Unit Pengusul</label><input type="text" name="unit_pengusul" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Nama Barang</label><input type="text" name="nama_barang" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Kategori</label><select name="kategori" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($categories as $c): ?><option><?= View::e($c['name']) ?></option><?php endforeach; ?></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Jenis Kebutuhan</label><select name="jenis_kebutuhan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>BARU</option><option>TAMBAHAN</option><option>PENGGANTI</option><option>PERBAIKAN</option></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Jumlah Saat Ini / Ideal</label><div class="flex gap-2 mt-1"><input type="number" name="jumlah_saat_ini" value="0" class="w-1/2 px-3 py-2 rounded-xl border border-slate-200"><input type="number" name="jumlah_ideal" value="1" min="1" class="w-1/2 px-3 py-2 rounded-xl border border-slate-200"></div></div>
            <div><label class="text-xs font-semibold text-slate-600">Jumlah Diusulkan</label><input type="number" name="jumlah_diusulkan" value="1" min="1" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Est. Harga Satuan (Rp)</label><input type="number" name="estimasi_harga_satuan" value="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Prioritas</label><select name="prioritas" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>RENDAH</option><option selected>MENENGAH</option><option>TINGGI</option><option>MENDESAK</option></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Sumber Dana Rencana</label><select name="sumber_dana_rencana" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($funds as $f): ?><option><?= View::e($f['name']) ?></option><?php endforeach; ?></select></div>
            <div class="sm:col-span-2"><label class="text-xs font-semibold text-slate-600">Alasan</label><input type="text" name="alasan" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Target Periode</label><input type="text" name="target_periode" placeholder="Semester Ganjil 2026" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div class="sm:col-span-3 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">Simpan Rencana</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Barang & Unit</th><th class="px-4 py-3">Jumlah</th><th class="px-4 py-3">Estimasi Total</th><th class="px-4 py-3">Prioritas</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['kebutuhan_id']) ?></td>
                        <td class="px-4 py-3"><div class="font-medium"><?= View::e($it['nama_barang']) ?></div><div class="text-xs text-slate-400"><?= View::e($it['unit_pengusul']) ?> • <?= View::e($it['sumber_dana_rencana']) ?></div></td>
                        <td class="px-4 py-3 text-xs"><?= (int)$it['jumlah_diusulkan'] ?> unit</td>
                        <td class="px-4 py-3 font-semibold"><?= View::rupiah($it['estimasi_total']) ?></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['prioritas']) ?></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['status_persetujuan']) ?></td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="<?= View::url('plans/decide') ?>" class="inline-flex items-center gap-1">
                                <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="plan_id" value="<?= (int)$it['id'] ?>">
                                <select name="status_persetujuan" class="px-2 py-1 rounded-lg border border-slate-200 text-xs">
                                    <option value="DISETUJUI" <?= $it['status_persetujuan'] === 'DISETUJUI' ? 'selected' : '' ?>>DISETUJUI</option>
                                    <option value="DITOLAK" <?= $it['status_persetujuan'] === 'DITOLAK' ? 'selected' : '' ?>>DITOLAK</option>
                                </select>
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-xs font-semibold">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
