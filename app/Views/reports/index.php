<div class="mb-5 flex flex-wrap items-center justify-between gap-3 no-print">
    <form method="GET" action="index.php" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="route" value="reports">
        <select name="type" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm font-medium">
            <?php foreach ($types as $k => $label): ?>
                <option value="<?= View::e($k) ?>" <?= $currentType === $k ? 'selected' : '' ?>><?= View::e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <div class="flex flex-wrap gap-2">
        <a href="<?= View::url('reports') ?>&type=<?= urlencode($currentType) ?>&export=doc" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold">Unduh Laporan (.doc)</a>
        <a href="<?= View::url('reports') ?>&type=<?= urlencode($currentType) ?>&export=csv" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Export CSV / Excel</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">Cetak / Simpan PDF</button>
    </div>
</div>

<div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
    <!-- Kop Laporan Formal -->
    <div class="border-b-4 border-double border-slate-800 pb-4 mb-5 flex items-center gap-4">
        <img src="assets/img/logo-smanela.png" alt="Logo SMANELA" class="w-16 h-16 object-contain shrink-0">
        <div class="flex-1 text-center">
            <div class="text-xs font-bold uppercase tracking-widest text-slate-500">PEMERINTAH PROVINSI JAWA TIMUR • DINAS PENDIDIKAN</div>
            <div class="text-lg font-extrabold uppercase text-slate-900"><?= View::e($school['school_name']) ?></div>
            <div class="text-xs text-slate-600"><?= View::e($school['address']) ?> • NPSN: <?= View::e($school['npsn']) ?></div>
            <div class="mt-1 inline-block px-3 py-0.5 rounded bg-slate-100 text-xs font-bold text-slate-800 uppercase"><?= View::e($types[$currentType]) ?> (TA <?= View::e($school['academic_year']) ?> - <?= View::e($school['semester']) ?>)</div>
        </div>
        <div class="text-[11px] text-slate-500 text-right shrink-0">
            <div>Tanggal Cetak:</div>
            <div class="font-semibold text-slate-700"><?= date('d/m/Y') ?></div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-300 text-slate-700 uppercase">
                    <th class="px-3 py-2 border border-slate-200">No</th>
                    <?php foreach ($columns as $col): ?>
                        <th class="px-3 py-2 border border-slate-200"><?= View::e($col) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="<?= count($columns) + 1 ?>" class="px-3 py-6 text-center text-slate-400 border border-slate-200">Tidak ada data.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $idx => $r): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 border border-slate-200"><?= $idx + 1 ?></td>
                            <?php foreach ($r as $val): ?>
                                <td class="px-3 py-2 border border-slate-200"><?= View::e($val) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Blok Tanda Tangan -->
    <div class="mt-8 grid grid-cols-2 gap-8 text-xs text-center pt-4">
        <div>
            <div>Mengetahui,<br>Kepala Sekolah</div>
            <div class="h-16"></div>
            <div class="font-bold underline"><?= View::e($school['principal_name']) ?></div>
        </div>
        <div>
            <div>Waka. Sarpras</div>
            <div class="h-16"></div>
            <div class="font-bold underline"><?= View::e($school['inventory_officer_name']) ?></div>
        </div>
    </div>
</div>
