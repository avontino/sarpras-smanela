<div x-data="{ showForm: <?= $preselect ? 'true' : 'false' ?> }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Catat peminjaman barang sekolah (khusus barang yang diizinkan dipinjam) dan pengembaliannya.</p>
        <?php if (Auth::hasRole(['admin', 'staff'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">+ Pinjam Barang</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin', 'staff'])): ?>
        <form x-show="showForm" style="<?= $preselect ? '' : 'display:none;' ?>" method="POST" action="<?= View::url('loans/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><label class="text-xs font-semibold text-slate-600">Pilih Aset (Boleh Dipinjam &amp; Tersedia)</label>
                    <select name="asset_id" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <?php foreach ($assets as $a): ?>
                            <option value="<?= View::e($a['asset_id']) ?>" <?= $preselect === $a['asset_id'] ? 'selected' : '' ?>>
                                <?= $a['bisa_dipinjam'] === 'HARIAN' ? '[Harian] ' : '' ?><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Nama Peminjam</label><input type="text" name="nama_peminjam" value="<?= View::e(Auth::user()['name']) ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Kelas / Unit</label>
                    <input type="text" name="unit_peminjam" list="daftarKelasLoans" value="<?= View::e(Auth::user()['unit_name']) ?>" required placeholder="Pilih/ketik: X1..XII12 / OSIS" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                    <datalist id="daftarKelasLoans"><?php foreach ($classes as $cl): ?><option value="<?= View::e($cl['name']) ?>"><?php endforeach; ?><option value="OSIS"><option value="Guru / Mapel"><option value="TU / Sarpras"></datalist>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">No. HP / WhatsApp</label><input type="text" name="no_hp" required placeholder="08xxxxxxxxxx" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Tanggal Pinjam</label><input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Rencana Kembali</label><input type="date" name="tanggal_rencana_kembali" value="<?= date('Y-m-d') ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Persetujuan Oleh</label><input type="text" name="persetujuan_oleh" value="Staf Sarpras" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div class="sm:col-span-2"><label class="text-xs font-semibold text-slate-600">Tujuan Peminjaman</label><input type="text" name="tujuan" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="catatan" value=""></div>
            </div>
            <div class="mt-4 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Simpan Peminjaman</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3">Peminjam &amp; No. HP</th><th class="px-4 py-3">Tgl Pinjam / Kembali</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <?php
                        $hp = !empty($it['no_hp']) ? $it['no_hp'] : $it['catatan'];
                        $waNum = preg_replace('/[^0-9]/', '', (string)$hp);
                        if (strpos($waNum, '0') === 0) {
                            $waNum = '62' . substr($waNum, 1);
                        }
                    ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['pinjam_id']) ?></td>
                        <td class="px-4 py-3"><div class="font-medium"><?= View::e($it['nama_barang'] ?: $it['asset_id']) ?></div><div class="font-mono text-xs text-indigo-600"><?= View::e($it['asset_id']) ?></div></td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-semibold text-slate-900"><?= View::e($it['nama_peminjam']) ?></div>
                            <div class="text-slate-500">Kelas/Unit: <?= View::e($it['unit_peminjam']) ?></div>
                            <?php if ($hp !== ''): ?>
                                <div class="mt-0.5">
                                    <?php if (strlen($waNum) >= 10): ?>
                                        <a href="https://wa.me/<?= View::e($waNum) ?>" target="_blank" class="inline-flex items-center gap-1 text-emerald-700 font-semibold hover:underline">
                                            WA: <?= View::e($hp) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-slate-600">HP: <?= View::e($hp) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-xs">Pinjam: <?= View::tgl($it['tanggal_pinjam']) ?><br>Rencana: <?= View::tgl($it['tanggal_rencana_kembali']) ?></td>
                        <td class="px-4 py-3"><?= View::statusBadge($it['status_pinjam']) ?></td>
                        <td class="px-4 py-3 text-right">
                            <?php if (empty($it['tanggal_kembali_aktual']) && Auth::hasRole(['admin', 'staff'])): ?>
                                <form method="POST" action="<?= View::url('loans/return') ?>" class="inline-flex items-center gap-1">
                                    <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                    <input type="hidden" name="loan_id" value="<?= (int)$it['id'] ?>">
                                    <input type="hidden" name="tanggal_kembali_aktual" value="<?= date('Y-m-d') ?>">
                                    <select name="kondisi_saat_kembali" class="px-2 py-1 rounded-lg border border-slate-200 text-xs"><option>BAIK</option><option>RUSAK RINGAN</option></select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Kembalikan</button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-slate-400"><?= View::tgl($it['tanggal_kembali_aktual']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
