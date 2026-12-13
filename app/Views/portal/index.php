<?php $flash = View::getFlash(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Layanan Sarpras — <?= View::e($school['school_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased" x-data="{ tab: '<?= View::e($tab) ?>', showScanner: false, scanTarget: 'loan' }">
<header class="bg-white border-b border-slate-200 sticky top-0 z-20">
    <div class="max-w-4xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <img src="assets/img/logo-smanela.png" alt="Logo SMANELA" class="w-10 h-10 object-contain shrink-0">
            <div class="min-w-0">
                <div class="font-bold text-slate-900 text-sm sm:text-base truncate">SMAR MESM — Portal Sarpras</div>
                <div class="text-[11px] text-slate-500 truncate">Smart Alenams Sarpras Management System • <?= View::e($school['school_name']) ?></div>
            </div>
        </div>
        <a href="<?= View::url('login') ?>" class="shrink-0 px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold">
            Login Admin
        </a>
    </div>
</header>

<main class="max-w-4xl mx-auto px-4 py-6">
    <?php if ($flash): ?>
        <div class="mb-5 px-4 py-3 rounded-xl border text-sm font-medium <?= $flash['type'] === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
            <?= View::e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <!-- Modal / Box Scanner QR Barcode -->
    <datalist id="daftarKelasSmanela">
        <?php foreach ($classes as $cl): ?><option value="<?= View::e($cl['name']) ?>"><?php endforeach; ?>
        <option value="OSIS"><option value="MPK"><option value="Guru / Mapel"><option value="TU / Sarpras">
    </datalist>
    <div x-show="showScanner" style="display:none;" class="mb-5 bg-white p-4 rounded-2xl border-2 border-indigo-200 shadow-md">
        <div class="flex items-center justify-between mb-2">
            <div class="text-sm font-bold text-slate-900">Scan QR / Barcode pada Barang</div>
            <button type="button" @click="stopPortalScanner()" class="px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-semibold text-slate-600">Tutup Kamera</button>
        </div>
        <div id="portalReader" class="rounded-xl overflow-hidden border border-slate-200"></div>
        <p class="text-[11px] text-slate-500 mt-2">Arahkan kamera ke stiker QR pada barang (Speaker, Proyektor, dll). Barang akan terpilih otomatis.</p>
    </div>

    <!-- Tab Navigasi -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-6 bg-white p-1.5 rounded-2xl border border-slate-200 shadow-sm text-xs sm:text-sm font-semibold">
        <button @click="tab='loan'" :class="tab==='loan' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="py-2.5 px-3 rounded-xl transition">
            Pinjam Barang
        </button>
        <button @click="tab='room'" :class="tab==='room' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="py-2.5 px-3 rounded-xl transition">
            Pinjam Ruang
        </button>
        <button @click="tab='damage'" :class="tab==='damage' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="py-2.5 px-3 rounded-xl transition">
            Lapor Kerusakan
        </button>
        <button @click="tab='status'" :class="tab==='status' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="py-2.5 px-3 rounded-xl transition">
            Pantau Status
        </button>
    </div>

    <!-- TAB 1: PINJAM BARANG -->
    <form x-show="tab==='loan'" method="POST" action="<?= View::url('portal/loan') ?>" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-sm">
        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Form Peminjaman Barang / Alat</h2>
                <p class="text-xs text-slate-500">Hanya menampilkan barang yang boleh dipinjam. Bisa langsung scan stiker QR di barang.</p>
            </div>
            <button type="button" @click="startPortalScanner('loanSelect')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold border border-indigo-200">
                Scan QR Barang
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Barang (Tersedia &amp; Boleh Dipinjam)</label>
                <select id="loanSelect" name="asset_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white">
                    <option value="">-- Pilih Barang --</option>
                    <?php foreach ($availAssets as $a): ?>
                        <option value="<?= View::e($a['asset_id']) ?>" <?= $preselect === $a['asset_id'] ? 'selected' : '' ?>>
                            <?= $a['bisa_dipinjam'] === 'HARIAN' ? '[Pinjam Harian] ' : '' ?><?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?> (<?= View::e($a['lokasi_terkini']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Peminjam *</label>
                <input type="text" name="nama_peminjam" required placeholder="Nama lengkap guru / siswa" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kelas / Unit / Ekskul *</label>
                <input type="text" name="unit_peminjam" list="daftarKelasSmanela" required placeholder="Pilih/ketik: X1..XII12 / OSIS" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP / WhatsApp *</label>
                <input type="tel" name="no_hp" required placeholder="08xxxxxxxxxx (Wajib diisi)" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tgl Pinjam</label>
                    <input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required class="w-full px-2.5 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Rencana Kembali</label>
                    <input type="date" name="tanggal_rencana_kembali" value="<?= date('Y-m-d') ?>" required class="w-full px-2.5 py-2 rounded-xl border border-slate-200">
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Keperluan / Tujuan Peminjaman *</label>
                <input type="text" name="tujuan" required placeholder="Misal: Rapat OSIS di Aula / KBM Kelas XI" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <input type="hidden" name="catatan" value="">
            </div>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shadow-sm">
                Kirim Pengajuan Pinjam Barang
            </button>
        </div>
    </form>

    <!-- TAB 2: PINJAM RUANG -->
    <form x-show="tab==='room'" style="display:none;" method="POST" action="<?= View::url('portal/room') ?>" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-sm">
        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
        <div>
            <h2 class="text-base font-bold text-slate-900">Form Peminjaman Ruangan Sekolah</h2>
            <p class="text-xs text-slate-500">Catat peminjaman Aula, Lab, Ruang Rapat, atau fasilitas ruangan lainnya.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Ruangan *</label>
                <select name="ruangan" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white">
                    <option value="">-- Pilih Ruangan --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= View::e($r['name']) ?>"><?= View::e($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Peminjam *</label>
                <input type="text" name="nama_peminjam" required placeholder="Nama penanggung jawab" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kelas / Ekskul / Unit *</label>
                <input type="text" name="unit_peminjam" list="daftarKelasSmanela" required placeholder="Pilih/ketik: X1..XII12 / OSIS" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP / WhatsApp *</label>
                <input type="tel" name="no_hp" required placeholder="08xxxxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Pakai *</label>
                <input type="date" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jam Mulai</label>
                <input type="time" name="jam_mulai" value="07:30" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jam Selesai</label>
                <input type="time" name="jam_selesai" value="15:00" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Keperluan / Nama Kegiatan *</label>
                <input type="text" name="tujuan" required placeholder="Misal: Latihan Paduan Suara / Rapat Koordinasi" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                <input type="hidden" name="catatan" value="">
            </div>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-sm">
                Kirim Pengajuan Pinjam Ruang
            </button>
        </div>
    </form>

    <!-- TAB 3: LAPOR KERUSAKAN -->
    <form x-show="tab==='damage'" style="display:none;" method="POST" enctype="multipart/form-data" action="<?= View::url('portal/damage') ?>" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-sm">
        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Form Pelaporan Kerusakan Sarpras</h2>
                <p class="text-xs text-slate-500">Laporkan barang atau fasilitas yang rusak agar segera ditindaklanjuti oleh Teknisi / Staf Sarpras.</p>
            </div>
            <button type="button" @click="startPortalScanner('damageSelect')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold border border-rose-200">
                Scan QR Barang
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Barang / Aset yang Rusak</label>
                <select id="damageSelect" name="asset_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white">
                    <option value="">-- Pilih Barang --</option>
                    <?php foreach ($allAssets as $a): ?>
                        <option value="<?= View::e($a['asset_id']) ?>" <?= $preselect === $a['asset_id'] ? 'selected' : '' ?>>
                            <?= View::e($a['asset_id']) ?> — <?= View::e($a['nama_barang']) ?> (<?= View::e($a['lokasi_terkini']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Pelapor</label>
                <input type="text" name="pelapor" required placeholder="Nama guru / siswa" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Lokasi Ruangan</label>
                <input type="text" name="lokasi" placeholder="Kosongkan jika sesuai master" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Tingkat Kerusakan</label>
                <select name="tingkat_kerusakan" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    <option value="RUSAK RINGAN">RUSAK RINGAN</option>
                    <option value="RUSAK SEDANG">RUSAK SEDANG</option>
                    <option value="RUSAK BERAT">RUSAK BERAT</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Masih Bisa Dipakai?</label>
                <select name="masih_bisa_dipakai" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    <option value="TIDAK">TIDAK</option>
                    <option value="YA">YA</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi Kerusakan</label>
                <textarea name="deskripsi" rows="2" required placeholder="Jelaskan kendala atau kerusakan yang terjadi" class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Foto Kerusakan (Opsional)</label>
                <input type="file" name="foto" accept="image/*" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs">
            </div>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold shadow-sm">
                Kirim Laporan Kerusakan
            </button>
        </div>
    </form>

    <!-- TAB 4: PANTAU STATUS -->
    <div x-show="tab==='status'" style="display:none;" class="space-y-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Peminjaman Barang Terkini</h3>
            <div class="space-y-2 text-xs">
                <?php foreach ($recentLoans as $l): ?>
                    <div class="p-3 rounded-xl bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                        <div>
                            <span class="font-mono font-bold text-indigo-600"><?= View::e($l['pinjam_id']) ?></span> •
                            <b><?= View::e($l['nama_barang']) ?></b>
                            <div class="text-slate-500 mt-0.5">Peminjam: <?= View::e($l['nama_peminjam']) ?> (<?= View::e($l['unit_peminjam']) ?>) • Kembali: <?= View::tgl($l['tanggal_rencana_kembali']) ?></div>
                        </div>
                        <div><?= View::statusBadge($l['status_pinjam']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Peminjaman Ruangan Terkini</h3>
            <div class="space-y-2 text-xs">
                <?php if (empty($recentRoomLoans)): ?>
                    <p class="text-slate-400">Belum ada peminjaman ruangan.</p>
                <?php else: ?>
                    <?php foreach ($recentRoomLoans as $rl): ?>
                        <div class="p-3 rounded-xl bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                            <div>
                                <span class="font-mono font-bold text-emerald-700"><?= View::e($rl['pinjam_ruang_id']) ?></span> •
                                <b><?= View::e($rl['ruangan']) ?></b> (<?= View::tgl($rl['tanggal_pinjam']) ?>, <?= View::e($rl['jam_mulai']) ?>-<?= View::e($rl['jam_selesai']) ?>)
                                <div class="text-slate-500 mt-0.5">Peminjam: <?= View::e($rl['nama_peminjam']) ?> (<?= View::e($rl['unit_peminjam']) ?>) • <?= View::e($rl['tujuan']) ?></div>
                            </div>
                            <div><?= View::statusBadge($rl['status_pinjam']) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Laporan Kerusakan Terkini</h3>
            <div class="space-y-2 text-xs">
                <?php foreach ($recentDamages as $d): ?>
                    <div class="p-3 rounded-xl bg-slate-50 flex flex-wrap justify-between items-center gap-2">
                        <div>
                            <span class="font-mono font-bold text-rose-600"><?= View::e($d['kerusakan_id']) ?></span> •
                            <b><?= View::e($d['nama_barang']) ?></b> (<?= View::e($d['lokasi']) ?>)
                            <div class="text-slate-500 mt-0.5">Pelapor: <?= View::e($d['pelapor']) ?> • <?= View::tgl($d['tanggal_lapor']) ?></div>
                        </div>
                        <div class="flex gap-1.5"><?= View::statusBadge($d['tingkat_kerusakan']) ?> <?= View::statusBadge($d['status_tindak_lanjut']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>

<script>
let portalScanner = null;
function startPortalScanner(targetSelectId) {
    const root = Alpine.$data(document.body);
    root.scanTarget = targetSelectId;
    root.showScanner = true;
    setTimeout(() => {
        if (portalScanner) return;
        portalScanner = new Html5QrcodeScanner("portalReader", { fps: 10, qrbox: { width: 220, height: 220 } }, false);
        portalScanner.render((decodedText) => {
            let code = decodedText.trim();
            try {
                if (code.startsWith('http')) {
                    const u = new URL(code);
                    if (u.searchParams.get('id')) code = u.searchParams.get('id');
                }
            } catch (e) {}
            const sel = document.getElementById(root.scanTarget);
            let found = false;
            for (let i = 0; i < sel.options.length; i++) {
                if (sel.options[i].value === code) {
                    sel.selectedIndex = i;
                    found = true;
                    break;
                }
            }
            stopPortalScanner();
            if (!found) {
                alert('Kode QR "' + code + '" terbaca, namun barang tidak tersedia/tidak boleh dipinjam.');
            }
        });
    }, 150);
}
function stopPortalScanner() {
    const root = Alpine.$data(document.body);
    root.showScanner = false;
    if (portalScanner) {
        portalScanner.clear().catch(() => {});
        portalScanner = null;
    }
}
</script>
</body>
</html>
