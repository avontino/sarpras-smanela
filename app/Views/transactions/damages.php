<div x-data="{ showForm: <?= $preselect ? 'true' : 'false' ?> }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Laporkan kerusakan aset dan pantau tindak lanjut perbaikannya.</p>
        <?php if (Auth::hasRole(['admin', 'staff', 'technician'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">+ Lapor Kerusakan</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin', 'staff', 'technician'])): ?>
        <form x-show="showForm" style="<?= $preselect ? '' : 'display:none;' ?>" method="POST" enctype="multipart/form-data" action="<?= View::url('damages/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><label class="text-xs font-semibold text-slate-600">Pilih Aset</label>
                    <select name="asset_id" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <?php foreach ($assets as $a): ?>
                            <option value="<?= View::e($a['asset_id']) ?>" <?= $preselect === $a['asset_id'] ? 'selected' : '' ?>><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Jenis Kerusakan</label>
                    <select name="jenis_kerusakan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>Fisik</option><option>Elektrikal</option><option>Mekanikal</option><option>Software</option><option>Lainnya</option></select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Tingkat Kerusakan</label>
                    <select name="tingkat_kerusakan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>RUSAK RINGAN</option><option>RUSAK SEDANG</option><option>RUSAK BERAT</option></select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Masih Bisa Dipakai?</label>
                    <select name="masih_bisa_dipakai" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>YA</option><option>TIDAK</option></select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Foto Kerusakan (Opsional)</label><input type="file" name="foto" accept="image/*" class="w-full mt-1 text-xs"></div>
                <div><label class="text-xs font-semibold text-slate-600">Pelapor</label><input type="text" name="pelapor" value="<?= View::e(Auth::user()['name']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="tanggal_lapor" value="<?= date('Y-m-d') ?>"><input type="hidden" name="lokasi" value=""><input type="hidden" name="referensi_foto" value=""></div>
                <div class="sm:col-span-3"><label class="text-xs font-semibold text-slate-600">Deskripsi Kerusakan</label><textarea name="deskripsi" rows="2" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></textarea><input type="hidden" name="tindakan_diperlukan" value=""></div>
            </div>
            <div class="mt-4 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold">Kirim Laporan</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Aset & Lokasi</th><th class="px-4 py-3">Kerusakan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Tindak Lanjut</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['kerusakan_id']) ?><div class="text-slate-400 font-sans"><?= View::tgl($it['tanggal_lapor']) ?></div></td>
                        <td class="px-4 py-3"><div class="font-medium"><?= View::e($it['nama_barang'] ?: $it['asset_id']) ?></div><div class="text-xs text-slate-400"><?= View::e($it['lokasi']) ?> • Pelapor: <?= View::e($it['pelapor']) ?></div></td>
                        <td class="px-4 py-3 text-xs"><?= View::statusBadge($it['tingkat_kerusakan']) ?><div class="mt-1 text-slate-600"><?= View::e($it['deskripsi']) ?></div><?php if (!empty($it['referensi_foto']) && strpos($it['referensi_foto'], 'assets/') === 0): ?><a href="<?= View::e($it['referensi_foto']) ?>" target="_blank" class="text-indigo-600 underline">Lihat Foto</a><?php endif; ?></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['status_tindak_lanjut']) ?></td>
                        <td class="px-4 py-3 text-right">
                            <?php if (Auth::hasRole(['admin', 'technician']) && !in_array($it['status_tindak_lanjut'], ['SELESAI', 'TIDAK LAYAK'], true)): ?>
                                <form method="POST" action="<?= View::url('damages/update') ?>" class="inline-flex items-center gap-1">
                                    <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                    <input type="hidden" name="damage_id" value="<?= (int)$it['id'] ?>">
                                    <input type="hidden" name="pic_tindak_lanjut" value="<?= View::e(Auth::user()['name']) ?>">
                                    <input type="hidden" name="hasil_tindak_lanjut" value="Ditindaklanjuti via sistem">
                                    <select name="status_tindak_lanjut" class="px-2 py-1 rounded-lg border border-slate-200 text-xs">
                                        <option value="DIPROSES">DIPROSES</option>
                                        <option value="SELESAI">SELESAI</option>
                                        <option value="TIDAK LAYAK">TIDAK LAYAK</option>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-xs font-semibold">Update</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
