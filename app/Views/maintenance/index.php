<div x-data="{ tab: window.location.hash ? window.location.hash.substring(1) : 'jadwal' }">
    <div class="flex flex-wrap gap-2 mb-5 text-xs font-semibold">
        <button @click="tab='jadwal'" :class="tab==='jadwal' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Jadwal Rutin (<?= count($schedules) ?>)</button>
        <button @click="tab='riwayat'" :class="tab==='riwayat' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Riwayat & Biaya (<?= count($logs) ?>)</button>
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

    <!-- RIWAYAT -->
    <div x-show="tab==='riwayat'" style="display:none;">
        <?php if (Auth::hasRole(['admin', 'technician'])): ?>
            <form method="POST" action="<?= View::url('maintenance/log') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-4 gap-3 text-sm">
                <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                <div><label class="text-xs font-semibold text-slate-600">Aset</label><select name="asset_id" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($assets as $a): ?><option value="<?= View::e($a['asset_id']) ?>"><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?></option><?php endforeach; ?></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Tanggal MT</label><input type="date" name="tanggal_mt" value="<?= date('Y-m-d') ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Jenis</label><select name="jenis_mt" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>Preventif</option><option>Korektif</option></select></div>
                <div><label class="text-xs font-semibold text-slate-600">Vendor</label><select name="vendor_id" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option value="">-- Internal --</option><?php foreach ($vendors as $v): ?><option value="<?= View::e($v['vendor_id']) ?>"><?= View::e($v['nama_vendor']) ?></option><?php endforeach; ?></select><input type="hidden" name="nama_vendor" value="Internal"></div>
                <div><label class="text-xs font-semibold text-slate-600">Tindakan</label><input type="text" name="tindakan" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="keluhan_temuan" value=""><input type="hidden" name="catatan" value=""></div>
                <div><label class="text-xs font-semibold text-slate-600">Biaya Jasa</label><input type="number" name="biaya_jasa" value="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Biaya Sparepart</label><input type="number" name="biaya_sparepart" value="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
                <div><label class="text-xs font-semibold text-slate-600">Kondisi Setelah</label><select name="kondisi_setelah" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>BAIK</option><option>RUSAK RINGAN</option><option>RUSAK SEDANG</option><option>RUSAK BERAT</option></select></div>
                <input type="hidden" name="status_pekerjaan" value="SELESAI">
                <div class="sm:col-span-4 flex justify-end"><button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">+ Catat Riwayat Servis</button></div>
            </form>
        <?php endif; ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                    <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Aset</th><th class="px-4 py-3">Tindakan & Vendor</th><th class="px-4 py-3">Biaya Total</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($l['maintenance_id']) ?></td>
                            <td class="px-4 py-3 text-xs"><?= View::tgl($l['tanggal_mt']) ?></td>
                            <td class="px-4 py-3"><div class="font-medium"><?= View::e($l['nama_barang'] ?: $l['asset_id']) ?></div><div class="font-mono text-xs text-indigo-600"><?= View::e($l['asset_id']) ?></div></td>
                            <td class="px-4 py-3 text-xs"><div><?= View::e($l['tindakan']) ?></div><div class="text-slate-400"><?= View::e($l['nama_vendor']) ?></div></td>
                            <td class="px-4 py-3 font-semibold"><?= View::rupiah($l['biaya_total']) ?></td>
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
