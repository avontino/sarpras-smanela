<div x-data="{ tab: 'stok', modal: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex gap-2 text-xs font-semibold">
            <button @click="tab='stok'" :class="tab==='stok' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">
                Stok Gudang HBS (<?= count($items) ?>)
            </button>
            <button @click="tab='riwayat'" :class="tab==='riwayat' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">
                Riwayat Masuk &amp; Keluar (<?= count($logs) ?>)
            </button>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="<?= View::url('consumables/export') ?>" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shadow-sm">
                Export Excel (.xlsx)
            </a>
            <?php if (Auth::hasRole(['admin'])): ?>
                <button @click="modal = (modal === 'import' ? '' : 'import')" class="px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shadow-sm">
                    Import Excel (.xlsx)
                </button>
            <?php endif; ?>
            <?php if (Auth::hasRole(['admin', 'technician'])): ?>
                <button @click="modal = (modal === 'keluar' ? '' : 'keluar')" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold shadow-sm">
                    - Catat Barang Keluar
                </button>
                <button @click="modal = (modal === 'masuk' ? '' : 'masuk')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm">
                    + Catat Stok Masuk
                </button>
            <?php endif; ?>
            <?php if (Auth::hasRole(['admin'])): ?>
                <button @click="modal = (modal === 'baru' ? '' : 'baru')" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
                    + Jenis HBS Baru
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form Import CSV HBS -->
    <?php if (Auth::hasRole(['admin'])): ?>
        <form x-show="modal==='import'" style="display:none;" method="POST" enctype="multipart/form-data" action="<?= View::url('consumables/import') ?>" class="bg-sky-50 p-5 rounded-2xl border border-sky-200 mb-5">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-sky-900">Import Massal Barang Habis Pakai (Excel .xlsx / .csv)</h3>
                    <p class="text-xs text-sky-800">Download template Excel, isi di Microsoft Excel, lalu langsung upload file <b>.xlsx</b> (atau .csv).</p>
                </div>
                <a href="<?= View::url('consumables/template') ?>" class="px-3 py-1.5 rounded-lg bg-white border border-sky-300 text-sky-900 text-xs font-semibold hover:bg-sky-100">
                    Download Template (.xlsx)
                </a>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <input type="file" name="csv_file" accept=".xlsx,.csv" required class="text-xs bg-white px-3 py-2 rounded-xl border border-sky-200">
                <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">Upload &amp; Import</button>
            </div>
        </form>
    <?php endif; ?>

    <!-- Form Tambah Jenis HBS Baru -->
    <?php if (Auth::hasRole(['admin'])): ?>
        <form x-show="modal==='baru'" style="display:none;" method="POST" action="<?= View::url('consumables/item') ?>" class="bg-white p-5 rounded-2xl border border-indigo-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <div class="sm:col-span-3 font-bold text-slate-800 text-sm">Tambah Jenis Barang Habis Pakai (Kode Otomatis: HBS-<?= date('Y') ?>-###)</div>
            <div><label class="text-xs font-semibold text-slate-600">Nama Barang *</label><input type="text" name="nama_barang" required placeholder="Contoh: Spidol / HVS A4 / Sabun" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Kategori</label><select name="kategori" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>ATK / Habis Pakai</option><option>Kebersihan</option><option>Tinta &amp; Cetak</option><option>Kesehatan / UKS</option><option>Lainnya</option></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Satuan</label><select name="satuan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($units as $u): ?><option><?= View::e($u['name']) ?></option><?php endforeach; ?><option>Rim</option><option>Botol</option><option>Pack</option></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Stok Awal</label><input type="number" name="stok_awal" value="0" min="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Batas Stok Minimum</label><input type="number" name="stok_minimum" value="5" min="0" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div><label class="text-xs font-semibold text-slate-600">Sumber Dana Awal</label><select name="sumber_dana" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($funds as $f): ?><option><?= View::e($f['name']) ?></option><?php endforeach; ?></select></div>
            <div><label class="text-xs font-semibold text-slate-600">Lokasi Simpan</label><input type="text" name="lokasi_simpan" value="Gudang Sarpras" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div class="sm:col-span-2"><label class="text-xs font-semibold text-slate-600">Catatan</label><input type="text" name="catatan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
            <div class="sm:col-span-3 flex justify-end gap-2">
                <button type="button" @click="modal=''" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Simpan Jenis HBS</button>
            </div>
        </form>
    <?php endif; ?>

    <!-- Form Stok Masuk -->
    <form x-show="modal==='masuk'" style="display:none;" method="POST" action="<?= View::url('consumables/log') ?>" class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="tipe" value="MASUK">
        <div class="sm:col-span-3 font-bold text-emerald-800 text-sm">Catat Barang Habis Pakai Masuk (Restock Gudang)</div>
        <div><label class="text-xs font-semibold text-slate-600">Pilih Barang HBS *</label><select name="hbs_id" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($items as $it): ?><option value="<?= View::e($it['hbs_id']) ?>"><?= View::e($it['hbs_id']) ?> — <?= View::e($it['nama_barang']) ?> (Stok: <?= (int)$it['stok_saat_ini'] ?> <?= View::e($it['satuan']) ?>)</option><?php endforeach; ?></select></div>
        <div><label class="text-xs font-semibold text-slate-600">Tanggal Masuk *</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Jumlah Masuk *</label><input type="number" name="jumlah" value="1" min="1" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Sumber Dana</label><select name="sumber_dana" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($funds as $f): ?><option><?= View::e($f['name']) ?></option><?php endforeach; ?></select></div>
        <div><label class="text-xs font-semibold text-slate-600">Diterima Oleh</label><input type="text" name="penerima_pemakai" value="<?= View::e(Auth::user()['name']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><input type="hidden" name="kategori_pemakai" value="Karyawan"><input type="hidden" name="unit_pemakai" value="Sarpras"></div>
        <div><label class="text-xs font-semibold text-slate-600">Keterangan / No. Nota</label><input type="text" name="keperluan" placeholder="Pembelian rutin / Nota #..." class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div class="sm:col-span-3 flex justify-end gap-2">
            <button type="button" @click="modal=''" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold">Simpan Stok Masuk</button>
        </div>
    </form>

    <!-- Form Barang Keluar -->
    <form x-show="modal==='keluar'" style="display:none;" method="POST" action="<?= View::url('consumables/log') ?>" class="bg-white p-5 rounded-2xl border border-amber-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
        <input type="hidden" name="tipe" value="KELUAR">
        <div class="sm:col-span-3 font-bold text-amber-800 text-sm">Catat Pengambilan / Pemakaian Barang Habis Pakai</div>
        <div><label class="text-xs font-semibold text-slate-600">Pilih Barang HBS *</label><select name="hbs_id" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><?php foreach ($items as $it): ?><option value="<?= View::e($it['hbs_id']) ?>"><?= View::e($it['hbs_id']) ?> — <?= View::e($it['nama_barang']) ?> (Sisa: <?= (int)$it['stok_saat_ini'] ?> <?= View::e($it['satuan']) ?>)</option><?php endforeach; ?></select></div>
        <div><label class="text-xs font-semibold text-slate-600">Tanggal Keluar *</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Jumlah Diambil *</label><input type="number" name="jumlah" value="1" min="1" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Kategori Pemakai *</label><select name="kategori_pemakai" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"><option>Guru</option><option>Siswa</option><option>Karyawan / TU</option></select></div>
        <div><label class="text-xs font-semibold text-slate-600">Nama Pemakai / Pengambil *</label><input type="text" name="penerima_pemakai" required placeholder="Nama guru / siswa / karyawan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Kelas / Unit *</label>
            <input type="text" name="unit_pemakai" list="daftarKelasHbs" required placeholder="Pilih/ketik: X1..XII12 / Ruang Guru" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200">
            <datalist id="daftarKelasHbs"><?php foreach ($classes as $cl): ?><option value="<?= View::e($cl['name']) ?>"><?php endforeach; ?><option value="Ruang Guru"><option value="Ruang TU"><option value="OSIS"></datalist>
        </div>
        <div class="sm:col-span-3"><label class="text-xs font-semibold text-slate-600">Keperluan *</label><input type="text" name="keperluan" required placeholder="Misal: KBM Kelas / Cetak Soal Ujian / Kebersihan" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div class="sm:col-span-3 flex justify-end gap-2">
            <button type="button" @click="modal=''" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-white text-xs font-semibold">Simpan Barang Keluar</button>
        </div>
    </form>

    <!-- TAB STOK GUDANG -->
    <div x-show="tab==='stok'" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">Kode HBS</th><th class="px-4 py-3">Nama Barang</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Lokasi Simpan</th><th class="px-4 py-3">Stok Saat Ini</th><th class="px-4 py-3">Status Stok</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $it): ?>
                    <?php $low = ((int)$it['stok_saat_ini'] <= (int)$it['stok_minimum']); ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-bold text-indigo-700"><?= View::e($it['hbs_id']) ?></td>
                        <td class="px-4 py-3 font-medium text-slate-900"><?= View::e($it['nama_barang']) ?></td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?= View::e($it['kategori']) ?></td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?= View::e($it['lokasi_simpan']) ?></td>
                        <td class="px-4 py-3 font-bold text-slate-900"><?= (int)$it['stok_saat_ini'] ?> <span class="font-normal text-xs text-slate-500"><?= View::e($it['satuan']) ?></span></td>
                        <td class="px-4 py-3">
                            <?php if ((int)$it['stok_saat_ini'] === 0): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-100 text-rose-800 border border-rose-200">HABIS</span>
                            <?php elseif ($low): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 border border-amber-200">MENIPIS (Min <?= (int)$it['stok_minimum'] ?>)</span>
                            <?php else: ?>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 border border-emerald-200">AMAN</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- TAB RIWAYAT KELUAR MASUK -->
    <div x-show="tab==='riwayat'" style="display:none;" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                <tr><th class="px-4 py-3">ID Transaksi</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Tipe</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3">Jumlah</th><th class="px-4 py-3">Pemakai / Sumber</th><th class="px-4 py-3">Keperluan</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($logs as $l): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs font-semibold"><?= View::e($l['transaksi_id']) ?></td>
                        <td class="px-4 py-3 text-xs"><?= View::tgl($l['tanggal']) ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $l['tipe'] === 'MASUK' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                <?= View::e($l['tipe']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3"><div class="font-medium text-xs"><?= View::e($l['nama_barang'] ?: $l['hbs_id']) ?></div><div class="font-mono text-[11px] text-slate-400"><?= View::e($l['hbs_id']) ?></div></td>
                        <td class="px-4 py-3 font-semibold text-xs"><?= $l['tipe'] === 'MASUK' ? '+' : '-' ?><?= (int)$l['jumlah'] ?> <?= View::e($l['satuan']) ?></td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-semibold"><?= View::e($l['penerima_pemakai']) ?></div>
                            <div class="text-slate-400"><?= View::e($l['kategori_pemakai']) ?> • <?= View::e($l['unit_pemakai']) ?><?= $l['sumber_dana'] ? ' • Dana: ' . View::e($l['sumber_dana']) : '' ?></div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?= View::e($l['keperluan']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
