<div class="mb-5 flex flex-wrap items-center justify-between gap-3 no-print">
    <form method="GET" action="index.php" class="flex items-center gap-2">
        <input type="hidden" name="route" value="assets/labels">
        <select name="lokasi" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm">
            <option value="">Semua Ruangan</option>
            <?php foreach ($rooms as $r): ?>
                <option value="<?= View::e($r['name']) ?>" <?= $selectedRoom === $r['name'] ? 'selected' : '' ?>><?= View::e($r['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium">Tampilkan</button>
    </form>
    <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm">
        Cetak Label (A4)
    </button>
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
    <?php foreach ($assets as $idx => $a): ?>
        <div class="bg-white border-2 border-slate-800 rounded-lg p-2.5 flex items-center gap-2.5 break-inside-avoid">
            <div id="qr_<?= $idx ?>" class="shrink-0"></div>
            <div class="min-w-0 flex-1 text-[10px] leading-tight">
                <div class="font-bold text-slate-900 uppercase truncate"><?= View::e($school['school_name']) ?></div>
                <div class="font-mono font-bold text-indigo-700 text-xs mt-0.5"><?= View::e($a['asset_id']) ?></div>
                <div class="font-semibold text-slate-800 truncate mt-0.5"><?= View::e($a['nama_barang']) ?></div>
                <div class="text-slate-500 truncate"><?= View::e($a['lokasi_terkini']) ?> • <?= View::e($a['tahun_perolehan']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
const labelAssets = <?= json_encode(array_column($assets, 'asset_id')) ?>;
const baseInfoUrl = <?= json_encode(View::fullUrl('asset-info')) ?>;
labelAssets.forEach((id, idx) => {
    new QRCode(document.getElementById('qr_' + idx), { text: baseInfoUrl + '&id=' + encodeURIComponent(id), width: 64, height: 64 });
});
</script>
