<div x-data="{ tab: window.location.hash ? window.location.hash.substring(1) : 'jadwal' }">
    <div class="flex flex-wrap gap-2 mb-5 text-xs font-semibold">
        <button @click="tab='jadwal'" :class="tab==='jadwal' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Jadwal Rutin (<?= count($schedules) ?>)</button>
        <button @click="tab='riwayat'" :class="tab==='riwayat' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Perbaikan &amp; Riwayat (<?= count($logs) ?>)</button>
        <button @click="tab='vendor'" :class="tab==='vendor' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Daftar Vendor (<?= count($vendors) ?>)</button>
    </div>

    <!-- JADWAL -->
    <div x-show="tab==='jadwal'">
        <?php if (Auth::hasRole(['admin'])): ?>
            <form method="POST" action="<?= View::url('maintenance/schedule') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-4 gap-3 text-sm">
                <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                <div><label class="text-xs font-semibold text-slate-600">Aset</label><select name="asset_id" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($assets as $a): ?><option value="<?= View::e($a['asset_id']) ?>"><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Jenis</label><select name="jenis_maintenance" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>Preventif</option><option>Kalibrasi</option><option>Inspeksi</option></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Interval (Bulan)</label><input type="number" name="interval_bulan" value="6" min="1" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">MT Terakhir</label><input type="date" name="tanggal_mt_terakhir" value="<?= date('Y-m-d') ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">PIC</label><select name="pic" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($pics as $p): ?><option><?= View::e($p['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Vendor Default</label><input type="text" name="vendor_default" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Estimasi Biaya</label><input type="number" name="estimasi_biaya" value="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="catatan" value=""></div>
                <div class="flex items-end"><button type="submit" class="w-full py-2 rounded-xl bg-indigo-600 text-white font-semibold">+ Tambah Jadwal</button></div>
            </form>
        <?php endif; ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                    <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Aset</th><th class="px-4 py-3">Interval</th><th class="px-4 py-3">MT Terakhir</th><th class="px-4 py-3">MT Berikutnya</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($schedules as $s): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($s['jadwal_id']) ?></td>
                            <td class="px-4 py-3"><div class="font-medium"><?= View::e($s['nama_barang'] ?: $s['asset_id']) ?></div><div class="text-xs text-slate-400"><?= View::e($s['jenis_maintenance']) ?></div></td>
                            <td class="px-4 py-3 text-xs"><?= (int)$s['interval_bulan'] ?> bulan</td>
                            <td class="px-4 py-3 text-xs"><?= View::tgl($s['tanggal_mt_terakhir']) ?></td>
                            <td class="px-4 py-3 text-xs font-semibold"><?= View::tgl($s['tanggal_mt_berikutnya']) ?></td>
                            <td class="px-4 py-3"><?= View::statusBadge($s['status_jadwal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PERBAIKAN & RIWAYAT -->
    <div x-show="tab==='riwayat'" style="display:none;">
        <?php if (Auth::hasRole(['admin', 'technician'])): ?>
            <form method="POST" enctype="multipart/form-data" action="<?= View::url('maintenance/log') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-3 text-sm">
                <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                <div><label class="text-xs font-semibold text-slate-600">Aset *</label>
                    <select name="asset_id" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <?php foreach ($assets as $a): ?><option value="<?= View::e($a['asset_id']) ?>"><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Jenis *</label>
                    <select name="jenis_mt" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <option>Perbaikan</option>
                        <option>Preventif</option>
                        <option>Korektif</option>
                        <option>Kalibrasi</option>
                        <option>Lainnya</option>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Waktu Mulai *</label><input type="date" name="tanggal_mt" value="<?= date('Y-m-d') ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Waktu Selesai</label><input type="date" name="tanggal_selesai" value="<?= date('Y-m-d') ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>

                <div><label class="text-xs font-semibold text-slate-600">PIC *</label>
                    <select name="pic" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <?php foreach ($pics as $p): ?><option value="<?= View::e($p['name']) ?>"><?= View::e($p['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Vendor</label>
                    <select name="vendor_id" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <option value="">-- Internal Sekolah --</option>
                        <?php foreach ($vendors as $v): ?><option value="<?= View::e($v['vendor_id']) ?>"><?= View::e($v['nama_vendor']) ?></option><?php endforeach; ?>
                    </select>
                    <input type="hidden" name="nama_vendor" value="Internal">
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Biaya (Rp)</label><input type="number" name="biaya_total" value="0" min="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Asal Biaya *</label>
                    <select name="asal_biaya" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
                        <option value="BOSP">BOSP</option>
                        <option value="BPOPP">BPOPP</option>
                        <option value="Komite">Komite</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="sm:col-span-2"><label class="text-xs font-semibold text-slate-600">Tindakan / Uraian Perbaikan *</label><input type="text" name="tindakan" required placeholder="Contoh: Ganti PSU / Servis AC / Penggantian komponen" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="keluhan_temuan" value=""><input type="hidden" name="catatan" value=""></div>
                <div><label class="text-xs font-semibold text-slate-600">Kondisi Setelah</label><select name="kondisi_setelah" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>BAIK</option><option>RUSAK RINGAN</option><option>RUSAK SEDANG</option><option>RUSAK BERAT</option></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Status</label><select name="status_pekerjaan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option value="SELESAI">SELESAI</option><option value="DIPROSES">DIPROSES</option></select></div>

                <div class="sm:col-span-3 lg:col-span-4 flex flex-wrap items-center justify-between gap-3 pt-1">
                    <div class="flex-1 min-w-[240px]">
                        <label class="text-xs font-semibold text-slate-600">Upload Laporan / Nota (PDF, JPG, PNG)</label>
                        <input type="file" name="laporan_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full mt-1 text-xs bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-200">
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold self-end">+ Simpan Perbaikan / Servis</button>
                </div>
            </form>
        <?php endif; ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                    <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Waktu Mulai / Selesai</th><th class="px-4 py-3">Aset &amp; Jenis</th><th class="px-4 py-3">PIC &amp; Vendor</th><th class="px-4 py-3">Biaya &amp; Sumber</th><th class="px-4 py-3">Laporan</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($l['maintenance_id']) ?></td>
                            <td class="px-4 py-3 text-xs">
                                <div>Mulai: <?= View::tgl($l['tanggal_mt']) ?></div>
                                <div class="text-slate-400">Selesai: <?= View::tgl($l['tanggal_selesai']) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium"><?= View::e($l['nama_barang'] ?: $l['asset_id']) ?></div>
                                <div class="text-xs text-slate-500"><?= View::e($l['jenis_mt']) ?> • <?= View::e($l['tindakan']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold text-slate-800"><?= View::e(!empty($l['pic']) ? $l['pic'] : '-') ?></div>
                                <div class="text-slate-400"><?= View::e($l['nama_vendor']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold text-slate-900"><?= View::rupiah($l['biaya_total']) ?></div>
                                <?php if (!empty($l['asal_biaya'])): ?>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold"><?= View::e($l['asal_biaya']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <?php if (!empty($l['referensi_nota']) && strpos($l['referensi_nota'], 'assets/') === 0): ?>
                                    <a href="<?= View::e($l['referensi_nota']) ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 text-indigo-700 font-semibold">Lihat File</a>
                                <?php else: ?>
                                    <span class="text-slate-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3"><?= View::statusBadge($l['status_pekerjaan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- VENDOR -->
    <div x-show="tab==='vendor'" style="display:none;">
        <?php if (Auth::hasRole(['admin'])): ?>
            <form method="POST" action="<?= View::url('maintenance/vendor') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-5 gap-3 text-sm">
                <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                <input type="text" name="nama_vendor" placeholder="Nama Vendor / Teknisi" required class="px-3 py-2 rounded-xl border border-slate-200">
                <input type="text" name="jenis_layanan" placeholder="Layanan (AC/IT/dll)" class="px-3 py-2 rounded-xl border border-slate-200">
                <input type="text" name="kontak" placeholder="No. HP / WA" class="px-3 py-2 rounded-xl border border-slate-200">
                <input type="text" name="pic_vendor" placeholder="Nama PIC" class="px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="alamat" value="">
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">+ Tambah Vendor</button>
            </form>
        <?php endif; ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                    <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Nama Vendor</th><th class="px-4 py-3">Layanan</th><th class="px-4 py-3">Kontak</th><th class="px-4 py-3">Transaksi</th><th class="px-4 py-3">Total Biaya</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($vendors as $v): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($v['vendor_id']) ?></td>
                            <td class="px-4 py-3 font-medium"><?= View::e($v['nama_vendor']) ?></td>
                            <td class="px-4 py-3 text-xs"><?= View::e($v['jenis_layanan']) ?></td>
                            <td class="px-4 py-3 text-xs"><?= View::e($v['kontak']) ?></td>
                            <td class="px-4 py-3 text-xs"><?= (int)$v['total_transaksi'] ?>x</td>
                            <td class="px-4 py-3 font-semibold"><?= View::rupiah($v['total_biaya']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
