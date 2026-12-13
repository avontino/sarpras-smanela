<?php $isEdit = $asset !== null; ?>
<div class="mb-4">
    <a href="<?= View::url('assets') ?>" class="text-sm text-slate-500 hover:text-slate-800">&larr; Kembali ke Master Aset</a>
</div>

<form method="POST" enctype="multipart/form-data" action="<?= $isEdit ? View::url('assets/edit') : View::url('assets/create') ?>" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm max-w-4xl">
    <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Asset ID (Otomatis)</label>
            <input type="text" name="asset_id" value="<?= View::e($nextId) ?>" <?= $isEdit ? 'readonly' : 'required' ?>
                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Inventaris</label>
            <select name="kode_inventaris" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                <?php
                    $currKode = $isEdit ? $asset['kode_inventaris'] : '';
                    $kodeNames = array_column($refs['KODE_INVENTARIS'], 'name');
                    if ($isEdit && $currKode !== '' && !in_array($currKode, $kodeNames, true)) {
                        echo '<option value="' . View::e($currKode) . '" selected>' . View::e($currKode) . '</option>';
                    }
                ?>
                <?php foreach ($refs['KODE_INVENTARIS'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= $currKode === $r['name'] ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Barang</label>
            <input type="text" name="nama_barang" value="<?= View::e($isEdit ? $asset['nama_barang'] : '') ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori</label>
            <select name="kategori" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <?php foreach ($refs['KATEGORI'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= ($isEdit && $asset['kategori'] === $r['name']) ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Merek</label>
            <input type="text" name="merek" value="<?= View::e($isEdit ? $asset['merek'] : '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nomor Seri</label>
            <input type="text" name="nomor_seri" value="<?= View::e($isEdit ? $asset['nomor_seri'] : '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div class="sm:col-span-2 lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-600 mb-1">Spesifikasi</label>
            <input type="text" name="spesifikasi" value="<?= View::e($isEdit ? $asset['spesifikasi'] : '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Perolehan</label>
            <input type="date" name="tanggal_perolehan" value="<?= View::e($isEdit ? $asset['tanggal_perolehan'] : date('Y-m-d')) ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Sumber Perolehan</label>
            <select name="sumber_perolehan" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <?php foreach ($refs['SUMBER_PEROLEHAN'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= ($isEdit && $asset['sumber_perolehan'] === $r['name']) ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Sumber Dana</label>
            <select name="sumber_dana" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <?php foreach ($refs['SUMBER_DANA'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= ($isEdit && $asset['sumber_dana'] === $r['name']) ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Lokasi Awal</label>
            <select name="lokasi_awal" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <?php foreach ($refs['RUANGAN'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= ($isEdit && $asset['lokasi_awal'] === $r['name']) ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">PIC Awal</label>
            <select name="pic_awal" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <?php foreach ($refs['PIC'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= ($isEdit && $asset['pic_awal'] === $r['name']) ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kondisi Awal</label>
            <select name="kondisi_awal" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <?php foreach ($refs['KONDISI'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= ($isEdit && $asset['kondisi_awal'] === $r['name']) ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Jumlah</label>
            <input type="number" name="jumlah" min="1" value="<?= $isEdit ? (int)$asset['jumlah'] : 1 ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Satuan</label>
            <select name="satuan" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <?php foreach ($refs['SATUAN'] as $r): ?>
                    <option value="<?= View::e($r['name']) ?>" <?= ($isEdit && $asset['satuan'] === $r['name']) ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nilai Perolehan (Rp)</label>
            <input type="number" name="nilai_perolehan" min="0" value="<?= $isEdit ? (float)$asset['nilai_perolehan'] : 0 ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Usia Manfaat (Tahun)</label>
            <input type="number" name="usia_manfaat_tahun" min="1" value="<?= $isEdit ? (int)$asset['usia_manfaat_tahun'] : 5 ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Referensi Dokumen</label>
            <input type="text" name="referensi_dokumen" value="<?= View::e($isEdit ? $asset['referensi_dokumen'] : '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Status Peminjaman</label>
            <?php $bd = $isEdit && isset($asset['bisa_dipinjam']) ? $asset['bisa_dipinjam'] : 'HARIAN'; ?>
            <select name="bisa_dipinjam" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <option value="HARIAN" <?= $bd === 'HARIAN' ? 'selected' : '' ?>>Bisa Dipinjam Harian (Speaker/LCD/dll)</option>
                <option value="KHUSUS" <?= $bd === 'KHUSUS' ? 'selected' : '' ?>>Pinjaman Khusus / Berkala</option>
                <option value="TIDAK" <?= $bd === 'TIDAK' ? 'selected' : '' ?>>Tidak Dipinjamkan (Meja/Lemari/Tetap)</option>
            </select>
        </div>
        <div class="sm:col-span-2 lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-600 mb-1">Foto Barang (JPG/PNG/WEBP)</label>
            <input type="file" name="foto" accept="image/*" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs">
            <?php if ($isEdit && !empty($asset['foto_path'])): ?>
                <div class="mt-2 flex items-center gap-3">
                    <img src="<?= View::e($asset['foto_path']) ?>" alt="Foto Aset" class="w-16 h-16 object-cover rounded-xl border border-slate-200">
                    <span class="text-xs text-slate-500">Foto saat ini (upload file baru untuk mengganti)</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="sm:col-span-2 lg:col-span-3">
            <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan</label>
            <textarea name="catatan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200"><?= View::e($isEdit ? $asset['catatan'] : '') ?></textarea>
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm">
            <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Aset Baru' ?>
        </button>
    </div>
</form>
