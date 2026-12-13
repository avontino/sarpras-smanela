<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="<?= View::url('assets') ?>" class="text-sm text-slate-500 hover:text-slate-800">&larr; Kembali ke Master Aset</a>
    <div class="flex flex-wrap gap-2">
        <?php if ($asset['status_operasional'] === 'TERSEDIA' && Auth::hasRole(['admin', 'staff'])): ?>
            <a href="<?= View::url('loans') ?>&asset_id=<?= urlencode($asset['asset_id']) ?>" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold">Ajukan Pinjam</a>
        <?php endif; ?>
        <?php if (Auth::hasRole(['admin', 'staff', 'technician'])): ?>
            <a href="<?= View::url('damages') ?>&asset_id=<?= urlencode($asset['asset_id']) ?>" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Lapor Kerusakan</a>
        <?php endif; ?>
        <?php if (Auth::hasRole(['admin', 'technician'])): ?>
            <a href="<?= View::url('opnames') ?>&asset_id=<?= urlencode($asset['asset_id']) ?>" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Catat Opname</a>
        <?php endif; ?>
        <?php if (Auth::hasRole(['admin'])): ?>
            <a href="<?= View::url('assets/edit') ?>&id=<?= urlencode($asset['asset_id']) ?>" class="px-3.5 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-semibold">Edit Aset</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
            <div>
                <div class="font-mono text-xs font-bold text-indigo-600"><?= View::e($asset['asset_id']) ?> • <?= View::e($asset['kode_inventaris']) ?></div>
                <h2 class="text-xl font-bold text-slate-900 mt-0.5"><?= View::e($asset['nama_barang']) ?></h2>
                <div class="text-xs text-slate-500"><?= View::e($asset['kategori']) ?> • <?= View::e($asset['merek']) ?> <?= View::e($asset['spesifikasi']) ?></div>
            </div>
            <div class="flex gap-2">
                <?= View::statusBadge($asset['kondisi_terkini']) ?>
                <?= View::statusBadge($asset['status_operasional']) ?>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs pt-4 border-t border-slate-100">
            <div><span class="text-slate-400 block">Lokasi Terkini</span><span class="font-semibold text-slate-800"><?= View::e($asset['lokasi_terkini']) ?></span></div>
            <div><span class="text-slate-400 block">PIC Terkini</span><span class="font-semibold text-slate-800"><?= View::e($asset['pic_terkini']) ?></span></div>
            <div><span class="text-slate-400 block">Jumlah</span><span class="font-semibold text-slate-800"><?= (int)$asset['jumlah'] ?> <?= View::e($asset['satuan']) ?></span></div>
            <div><span class="text-slate-400 block">Tanggal Perolehan</span><span class="font-semibold text-slate-800"><?= View::tgl($asset['tanggal_perolehan']) ?></span></div>
            <div><span class="text-slate-400 block">Sumber / Dana</span><span class="font-semibold text-slate-800"><?= View::e($asset['sumber_perolehan']) ?> (<?= View::e($asset['sumber_dana']) ?>)</span></div>
            <div><span class="text-slate-400 block">Nilai Perolehan</span><span class="font-semibold text-slate-800"><?= View::rupiah($asset['nilai_perolehan']) ?></span></div>
            <div><span class="text-slate-400 block">Nomor Seri</span><span class="font-semibold text-slate-800"><?= View::e($asset['nomor_seri'] ?: '-') ?></span></div>
            <div><span class="text-slate-400 block">Maintenance Berikutnya</span><span class="font-semibold text-slate-800"><?= View::tgl($asset['tanggal_mt_berikutnya']) ?></span></div>
        </div>
        <?php if (!empty($asset['foto_path'])): ?>
            <div class="mt-4 pt-4 border-t border-slate-100">
                <span class="text-xs text-slate-400 block mb-2">Foto Barang</span>
                <a href="<?= View::e($asset['foto_path']) ?>" target="_blank" class="inline-block">
                    <img src="<?= View::e($asset['foto_path']) ?>" alt="Foto <?= View::e($asset['nama_barang']) ?>" class="max-h-56 rounded-xl border border-slate-200 object-cover shadow-sm">
                </a>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col items-center justify-center text-center">
        <div id="assetQr" class="p-3 bg-white border border-slate-200 rounded-xl mb-3"></div>
        <div class="font-mono text-xs font-bold text-slate-800"><?= View::e($asset['asset_id']) ?></div>
        <p class="text-[11px] text-slate-400 mt-1">Scan QR ini dari menu <b>Scan QR Aset</b> untuk melihat detail, meminjam, atau melapor kerusakan.</p>
    </div>
</div>

<!-- Riwayat Aset -->
<div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm" x-data="{ tab: 'loans' }">
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 mb-4 text-xs font-semibold">
        <button @click="tab='loans'" :class="tab==='loans' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-lg">Peminjaman (<?= count($loans) ?>)</button>
        <button @click="tab='damages'" :class="tab==='damages' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-lg">Kerusakan (<?= count($damages) ?>)</button>
        <button @click="tab='maint'" :class="tab==='maint' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-lg">Maintenance (<?= count($maintLogs) ?>)</button>
        <button @click="tab='mutations'" :class="tab==='mutations' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-lg">Mutasi (<?= count($mutations) ?>)</button>
        <button @click="tab='opnames'" :class="tab==='opnames' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-lg">Opname (<?= count($opnames) ?>)</button>
    </div>

    <div x-show="tab==='loans'" class="text-xs space-y-2">
        <?php foreach ($loans as $l): ?>
            <div class="p-3 rounded-xl bg-slate-50 flex justify-between items-center">
                <div><b><?= View::e($l['pinjam_id']) ?></b> • <?= View::e($l['nama_peminjam']) ?> (<?= View::e($l['unit_peminjam']) ?>) — <?= View::tgl($l['tanggal_pinjam']) ?></div>
                <div><?= View::statusBadge($l['status_pinjam']) ?></div>
            </div>
        <?php endforeach; if (empty($loans)) echo '<p class="text-slate-400">Belum ada riwayat peminjaman.</p>'; ?>
    </div>

    <div x-show="tab==='damages'" style="display:none;" class="text-xs space-y-2">
        <?php foreach ($damages as $d): ?>
            <div class="p-3 rounded-xl bg-slate-50 flex justify-between items-center">
                <div><b><?= View::e($d['kerusakan_id']) ?></b> • <?= View::tgl($d['tanggal_lapor']) ?> — <?= View::e($d['deskripsi']) ?></div>
                <div><?= View::statusBadge($d['status_tindak_lanjut']) ?></div>
            </div>
        <?php endforeach; if (empty($damages)) echo '<p class="text-slate-400">Belum ada laporan kerusakan.</p>'; ?>
    </div>

    <div x-show="tab==='maint'" style="display:none;" class="text-xs space-y-2">
        <?php foreach ($maintLogs as $m): ?>
            <div class="p-3 rounded-xl bg-slate-50 flex justify-between items-center">
                <div><b><?= View::e($m['maintenance_id']) ?></b> • <?= View::tgl($m['tanggal_mt']) ?> — <?= View::e($m['tindakan']) ?> (<?= View::rupiah($m['biaya_total']) ?>)</div>
                <div><?= View::statusBadge($m['status_pekerjaan']) ?></div>
            </div>
        <?php endforeach; if (empty($maintLogs)) echo '<p class="text-slate-400">Belum ada riwayat maintenance.</p>'; ?>
    </div>

    <div x-show="tab==='mutations'" style="display:none;" class="text-xs space-y-2">
        <?php foreach ($mutations as $mu): ?>
            <div class="p-3 rounded-xl bg-slate-50">
                <b><?= View::e($mu['mutasi_id']) ?></b> • <?= View::tgl($mu['tanggal_mutasi']) ?>: <?= View::e($mu['lokasi_sebelum']) ?> &rarr; <b><?= View::e($mu['lokasi_baru']) ?></b> (<?= View::e($mu['alasan_mutasi']) ?>)
            </div>
        <?php endforeach; if (empty($mutations)) echo '<p class="text-slate-400">Belum ada riwayat mutasi.</p>'; ?>
    </div>

    <div x-show="tab==='opnames'" style="display:none;" class="text-xs space-y-2">
        <?php foreach ($opnames as $o): ?>
            <div class="p-3 rounded-xl bg-slate-50 flex justify-between items-center">
                <div><b><?= View::e($o['opname_id']) ?></b> • <?= View::tgl($o['tanggal_opname']) ?> — Fisik: <?= (int)$o['jumlah_fisik'] ?> di <?= View::e($o['lokasi_fisik']) ?></div>
                <div><?= View::statusBadge($o['status_temuan']) ?></div>
            </div>
        <?php endforeach; if (empty($opnames)) echo '<p class="text-slate-400">Belum ada riwayat stock opname.</p>'; ?>
    </div>
</div>

<script>
new QRCode(document.getElementById("assetQr"), {
    text: <?= json_encode(View::fullUrl('asset-info') . '&id=' . urlencode($asset['asset_id'])) ?>,
    width: 140,
    height: 140
});
</script>
