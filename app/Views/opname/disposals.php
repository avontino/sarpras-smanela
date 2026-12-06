<div x-data="{ showForm: false }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Usulan penghapusan internal aset (persetujuan pimpinan hingga eksekusi).</p>
        <?php if (Auth::hasRole(['admin'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">+ Ajukan Penghapusan</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin'])): ?>
        <form x-show="showForm" style="display:none;" method="POST" action="<?= View::url('disposals/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div><label class="text-xs font-semibold text-slate-600">Pilih Aset</label><select name="asset_id" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($assets as $a): ?><option value="<?= View::e($a['asset_id']) ?>"><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?> (<?= View::e($a['kondisi_terkini']) ?>)</option><?php endforeach; ?></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Rekomendasi</label><select name="rekomendasi" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>Musnahkan</option><option>Lelang Internal</option><option>Hibah</option><option>Kanibalisasi Komponen</option></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Estimasi Nilai Sisa (Rp)</label><input type="number" name="estimasi_nilai_sisa" value="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="tanggal_usulan" value="<?= date('Y-m-d') ?>"></div>
            <div class="sm:col-span-3"><label class="text-xs font-semibold text-slate-600">Alasan Usulan</label><input type="text" name="alasan_usulan" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="catatan" value=""></div>
            <div class="sm:col-span-3 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">Ajukan Usulan</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Aset</th><th class="px-4 py-3">Alasan & Rekomendasi</th><th class="px-4 py-3">Persetujuan</th><th class="px-4 py-3">Eksekusi</th><th class="px-4 py-3 text-right">Keputusan</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['usulan_hapus_id']) ?></td>
                        <td class="px-4 py-3"><div class="font-medium"><?= View::e($it['nama_barang'] ?: $it['asset_id']) ?></div><div class="font-mono text-xs text-indigo-600"><?= View::e($it['asset_id']) ?></div></td>
                        <td class="px-4 py-3 text-xs"><div><?= View::e($it['alasan_usulan']) ?></div><div class="text-slate-400">Rekomendasi: <?= View::e($it['rekomendasi']) ?></div></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['status_persetujuan']) ?></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['status_eksekusi']) ?></td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="<?= View::url('disposals/decide') ?>" class="inline-flex items-center gap-1">
                                <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="disposal_id" value="<?= (int)$it['id'] ?>">
                                <input type="hidden" name="nomor_dokumen_internal" value="BA-HAPUS/<?= date('Y') ?>">
                                <select name="status_persetujuan" class="px-2 py-1 rounded-lg border border-slate-200 text-xs">
                                    <option value="DISETUJUI" <?= $it['status_persetujuan'] === 'DISETUJUI' ? 'selected' : '' ?>>DISETUJUI</option>
                                    <option value="DITOLAK" <?= $it['status_persetujuan'] === 'DITOLAK' ? 'selected' : '' ?>>DITOLAK</option>
                                </select>
                                <?php if (Auth::hasRole(['admin'])): ?>
                                    <select name="status_eksekusi" class="px-2 py-1 rounded-lg border border-slate-200 text-xs">
                                        <option value="BELUM" <?= $it['status_eksekusi'] === 'BELUM' ? 'selected' : '' ?>>BELUM</option>
                                        <option value="SELESAI" <?= $it['status_eksekusi'] === 'SELESAI' ? 'selected' : '' ?>>SELESAI</option>
                                    </select>
                                <?php endif; ?>
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-xs font-semibold">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
