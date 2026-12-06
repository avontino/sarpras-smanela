<div x-data="{ showForm: false }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Catat barang baru yang datang sebelum didaftarkan ke Master Aset.</p>
        <?php if (Auth::hasRole(['admin'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">+ Catat Barang Masuk</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin'])): ?>
        <form x-show="showForm" style="display:none;" method="POST" action="<?= View::url('inbounds/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><label class="text-xs font-semibold text-slate-600">Tanggal Terima</label><input type="date" name="tanggal_terima" value="<?= date('Y-m-d') ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Nomor Dokumen / Nota</label><input type="text" name="nomor_dokumen" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Nama Barang</label><input type="text" name="nama_barang" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Kategori</label><select name="kategori" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($categories as $c): ?><option><?= View::e($c['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Sumber Perolehan</label><select name="sumber_perolehan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($sources as $s): ?><option><?= View::e($s['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Sumber Dana</label><select name="sumber_dana" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($funds as $f): ?><option><?= View::e($f['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Jumlah</label><input type="number" name="jumlah" value="1" min="1" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Satuan</label><select name="satuan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($units as $u): ?><option><?= View::e($u['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Nilai Total (Rp)</label><input type="number" name="nilai_total" value="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Lokasi Awal</label><select name="lokasi_awal" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($rooms as $r): ?><option><?= View::e($r['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">PIC Penerima</label><select name="pic_penerima" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($pics as $p): ?><option><?= View::e($p['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Status Verifikasi</label><select name="status_verifikasi" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>TERVERIFIKASI</option><option>DRAFT</option></select></div>
                <div class="sm:col-span-3"><label class="text-xs font-semibold text-slate-600">Merek / Spesifikasi & Catatan</label><input type="text" name="merek_spesifikasi" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="catatan" value=""></div>
            </div>
            <div class="mt-4 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Simpan Penerimaan</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3">Jumlah</th><th class="px-4 py-3">Nilai Total</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['penerimaan_id']) ?></td>
                        <td class="px-4 py-3 text-xs"><?= View::tgl($it['tanggal_terima']) ?></td>
                        <td class="px-4 py-3"><div class="font-medium"><?= View::e($it['nama_barang']) ?></div><div class="text-xs text-slate-400"><?= View::e($it['kategori']) ?> • <?= View::e($it['lokasi_awal']) ?></div></td>
                        <td class="px-4 py-3"><?= (int)$it['jumlah'] ?> <?= View::e($it['satuan']) ?></td>
                        <td class="px-4 py-3"><?= View::rupiah($it['nilai_total']) ?></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['status_registrasi']) ?> <?php if ($it['asset_id_hasil']) echo '<span class="font-mono text-xs text-indigo-600 ml-1">' . View::e($it['asset_id_hasil']) . '</span>'; ?></td>
                        <td class="px-4 py-3 text-right">
                            <?php if ($it['status_registrasi'] !== 'TERDAFTAR' && Auth::hasRole(['admin'])): ?>
                                <form method="POST" action="<?= View::url('inbounds/register') ?>" class="inline">
                                    <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                    <input type="hidden" name="inbound_id" value="<?= (int)$it['id'] ?>">
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Daftarkan ke Master</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
