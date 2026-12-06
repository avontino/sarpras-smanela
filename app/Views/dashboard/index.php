<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
    <div>
        <div class="text-xs font-semibold uppercase tracking-wider text-indigo-600"><?= View::e($school['school_name']) ?></div>
        <p class="text-sm text-slate-500">TA <?= View::e($school['academic_year']) ?> • Semester <?= View::e($school['semester']) ?></p>
    </div>
    <div class="text-xs text-slate-500">Kepala Sekolah: <span class="font-semibold text-slate-700"><?= View::e($school['principal_name']) ?></span></div>
</div>

<!-- 16 KPI Grid -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 mb-6">
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Total Aset Aktif</div>
        <div class="text-2xl font-bold text-slate-900 mt-1"><?= $kpi['total_aset'] ?></div>
        <div class="text-[11px] text-slate-400 mt-1">Nilai: <?= View::rupiah($kpi['total_nilai']) ?></div>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Kondisi Baik</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1"><?= $kpi['kond_baik'] ?></div>
        <div class="text-[11px] text-slate-400 mt-1">Ringan: <?= $kpi['rusak_ringan'] ?> • Sedang: <?= $kpi['rusak_sedang'] ?></div>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Rusak Berat</div>
        <div class="text-2xl font-bold text-rose-600 mt-1"><?= $kpi['rusak_berat'] ?></div>
        <div class="text-[11px] text-slate-400 mt-1">Usulan Hapus: <?= $kpi['usulan_hapus'] ?></div>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Sedang Dipinjam</div>
        <div class="text-2xl font-bold text-amber-600 mt-1"><?= $kpi['sedang_dipinjam'] ?></div>
        <div class="text-[11px] text-rose-600 mt-1">Terlambat: <?= $kpi['pinjam_terlambat'] ?></div>
    </div>

    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Kerusakan Open</div>
        <div class="text-2xl font-bold text-orange-600 mt-1"><?= $kpi['kerusakan_open'] ?></div>
        <div class="text-[11px] text-slate-400 mt-1">Perlu tindak lanjut</div>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Jadwal MT</div>
        <div class="text-2xl font-bold text-rose-600 mt-1"><?= $kpi['mt_terlambat'] ?> <span class="text-xs font-normal text-slate-500">Terlambat</span></div>
        <div class="text-[11px] text-amber-600 mt-1">H-30 Mendatang: <?= $kpi['mt_h30'] ?></div>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Progres Opname</div>
        <div class="text-2xl font-bold text-indigo-600 mt-1"><?= $kpi['progres_opname'] ?>%</div>
        <div class="text-[11px] text-slate-400 mt-1">Temuan Open: <?= $kpi['temuan_opname'] ?></div>
    </div>
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-500">Biaya MT Selesai</div>
        <div class="text-lg font-bold text-slate-900 mt-1"><?= View::rupiah($kpi['biaya_mt']) ?></div>
        <div class="text-[11px] text-slate-400 mt-1">Est. Kebutuhan: <?= View::rupiah($kpi['est_kebutuhan']) ?></div>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-800 mb-4">Komposisi Aset per Kategori</h2>
        <canvas id="chartCategory" height="190"></canvas>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-800 mb-4">Distribusi Kondisi Aset</h2>
        <canvas id="chartCondition" height="190"></canvas>
    </div>
</div>

<!-- Action Lists -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-slate-800">Peminjaman Terlambat</h3>
            <a href="<?= View::url('loans') ?>" class="text-xs text-indigo-600 font-medium">Lihat semua</a>
        </div>
        <?php if (empty($lateLoans)): ?>
            <p class="text-xs text-slate-400">Tidak ada peminjaman terlambat.</p>
        <?php else: ?>
            <ul class="space-y-2.5 text-xs">
                <?php foreach ($lateLoans as $l): ?>
                    <li class="p-2.5 rounded-xl bg-rose-50 border border-rose-100">
                        <div class="font-semibold text-slate-800"><?= View::e($l['nama_barang'] ?: $l['asset_id']) ?></div>
                        <div class="text-slate-600"><?= View::e($l['nama_peminjam']) ?> • Rencana: <?= View::tgl($l['tanggal_rencana_kembali']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-slate-800">Kerusakan Perlu Penanganan</h3>
            <a href="<?= View::url('damages') ?>" class="text-xs text-indigo-600 font-medium">Lihat semua</a>
        </div>
        <?php if (empty($openDamages)): ?>
            <p class="text-xs text-slate-400">Tidak ada laporan kerusakan terbuka.</p>
        <?php else: ?>
            <ul class="space-y-2.5 text-xs">
                <?php foreach ($openDamages as $d): ?>
                    <li class="p-2.5 rounded-xl bg-orange-50 border border-orange-100">
                        <div class="flex justify-between font-semibold text-slate-800">
                            <span><?= View::e($d['nama_barang'] ?: $d['asset_id']) ?></span>
                            <span><?= View::e($d['tingkat_kerusakan']) ?></span>
                        </div>
                        <div class="text-slate-600 truncate"><?= View::e($d['deskripsi']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-slate-800">Jadwal Maintenance Dekat</h3>
            <a href="<?= View::url('maintenance') ?>" class="text-xs text-indigo-600 font-medium">Lihat semua</a>
        </div>
        <?php if (empty($dueMaint)): ?>
            <p class="text-xs text-slate-400">Semua jadwal maintenance aman.</p>
        <?php else: ?>
            <ul class="space-y-2.5 text-xs">
                <?php foreach ($dueMaint as $m): ?>
                    <li class="p-2.5 rounded-xl bg-amber-50 border border-amber-100">
                        <div class="flex justify-between font-semibold text-slate-800">
                            <span><?= View::e($m['nama_barang'] ?: $m['asset_id']) ?></span>
                            <span><?= View::e($m['status_jadwal']) ?></span>
                        </div>
                        <div class="text-slate-600">Target: <?= View::tgl($m['tanggal_mt_berikutnya']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<script>
const catLabels = <?= json_encode(array_column($byCategory, 'kategori')) ?>;
const catTotals = <?= json_encode(array_map('intval', array_column($byCategory, 'total'))) ?>;
new Chart(document.getElementById('chartCategory'), {
    type: 'bar',
    data: { labels: catLabels, datasets: [{ label: 'Jumlah Aset', data: catTotals, backgroundColor: '#4f46e5', borderRadius: 6 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

const condLabels = <?= json_encode(array_column($byCondition, 'kondisi_terkini')) ?>;
const condTotals = <?= json_encode(array_map('intval', array_column($byCondition, 'total'))) ?>;
new Chart(document.getElementById('chartCondition'), {
    type: 'doughnut',
    data: {
        labels: condLabels,
        datasets: [{ data: condTotals, backgroundColor: ['#10b981','#f59e0b','#f97316','#e11d48','#64748b'] }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});
</script>
