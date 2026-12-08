<div x-data="{ showForm: false }">
    <div class="flex justify-between items-center mb-5">
        <p class="text-sm text-slate-500">Pencatatan peminjaman ruangan sekolah (Aula, Lab, Ruang Rapat, dll) lengkap dengan No. HP peminjam.</p>
        <?php if (Auth::hasRole(['admin', 'staff'])): ?>
            <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">+ Pinjam Ruangan</button>
        <?php endif; ?>
    </div>

    <?php if (Auth::hasRole(['admin', 'staff'])): ?>
        <form x-show="showForm" style="display:none;" method="POST" action="<?= View::url('room-loans/store') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><label class="text-xs font-semibold text-slate-600">Pilih Ruangan</label>
                    <select name="ruangan" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <?php foreach ($rooms as $r): ?><option value="<?= View::e($r['name']) ?>"><?= View::e($r['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Tanggal Pakai</label><input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="text-xs font-semibold text-slate-600">Jam Mulai</label><input type="time" name="jam_mulai" value="07:30" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                    <div><label class="text-xs font-semibold text-slate-600">Jam Selesai</label><input type="time" name="jam_selesai" value="15:00" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Nama Peminjam</label><input type="text" name="nama_peminjam" value="<?= View::e(Auth::user()['name']) ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Kelas / Ekskul / Unit</label>
                    <input type="text" name="unit_peminjam" list="daftarKelasRoom" required placeholder="Pilih/ketik: X1..XII12 / OSIS" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                    <datalist id="daftarKelasRoom"><?php foreach ($classes as $cl): ?><option value="<?= View::e($cl['name']) ?>"><?php endforeach; ?><option value="OSIS"><option value="Guru / Mapel"><option value="TU / Sarpras"></datalist>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">No. HP / WhatsApp</label><input type="text" name="no_hp" required placeholder="08xxxxxxxxxx" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div class="sm:col-span-2"><label class="text-xs font-semibold text-slate-600">Keperluan / Kegiatan</label><input type="text" name="tujuan" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Persetujuan Oleh</label><input type="text" name="persetujuan_oleh" value="Staf Sarpras" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="catatan" value=""></div>
            </div>
            <div class="mt-4 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Simpan Peminjaman Ruang</button></div>
        </form>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Ruangan &amp; Waktu</th><th class="px-4 py-3">Peminjam &amp; No. HP</th><th class="px-4 py-3">Kegiatan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data peminjaman ruangan.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                        <?php
                            $waNum = preg_replace('/[^0-9]/', '', (string)$it['no_hp']);
                            if (strpos($waNum, '0') === 0) $waNum = '62' . substr($waNum, 1);
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($it['pinjam_ruang_id']) ?></td>
                            <td class="px-4 py-3 text-xs"><div class="font-semibold text-slate-900"><?= View::e($it['ruangan']) ?></div><div class="text-slate-500"><?= View::tgl($it['tanggal_pinjam']) ?> • <?= View::e($it['jam_mulai']) ?> - <?= View::e($it['jam_selesai']) ?></div></td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold"><?= View::e($it['nama_peminjam']) ?></div>
                                <div class="text-slate-500">Kelas/Unit: <?= View::e($it['unit_peminjam']) ?></div>
                                <?php if (!empty($it['no_hp'])): ?>
                                    <a href="https://wa.me/<?= View::e($waNum) ?>" target="_blank" class="text-emerald-700 font-semibold hover:underline">WA: <?= View::e($it['no_hp']) ?></a>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700"><?= View::e($it['tujuan']) ?></td>
                            <td class="px-4 py-3"><?= View::statusBadge($it['status_pinjam']) ?></td>
                            <td class="px-4 py-3 text-right">
                                <?php if ($it['status_pinjam'] !== 'SELESAI' && Auth::hasRole(['admin', 'staff'])): ?>
                                    <form method="POST" action="<?= View::url('room-loans/return') ?>" class="inline">
                                        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                        <input type="hidden" name="room_loan_id" value="<?= (int)$it['id'] ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Selesai</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400"><?= View::tgl($it['tanggal_selesai']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
