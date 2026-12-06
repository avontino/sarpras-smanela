<?php $flash = View::getFlash(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SMART SARPRAS Sekolah</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-slate-100 flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-100 p-8">
    <div class="flex items-center gap-3 mb-6">
        <img src="assets/img/logo-smanela.png" alt="Logo SMANELA" class="w-12 h-12 object-contain shrink-0">
        <div>
            <h1 class="text-xl font-bold text-slate-900">SMART SARPRAS</h1>
            <p class="text-xs text-slate-500"><?= View::e($school ? $school['school_name'] : 'Sistem Inventaris & Maintenance Sekolah') ?></p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="mb-4 px-4 py-3 rounded-xl border text-sm <?= $flash['type'] === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
            <?= View::e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= View::url('login') ?>" class="space-y-4">
        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
            <input type="email" id="email" name="email" required placeholder="admin@sarpras.sch.id"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
            <input type="password" id="password" name="password" required placeholder="••••••••"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
        </div>
        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
            Masuk ke Aplikasi
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-100">
        <div class="text-xs font-semibold text-slate-500 mb-2">Akun Demo Cepat (Password: <code>demo123</code>):</div>
        <div class="grid grid-cols-2 gap-2 text-xs">
            <button type="button" onclick="fillDemo('admin@sarpras.sch.id')" class="px-2.5 py-2 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 font-medium text-left">Admin Sarpras</button>
            <button type="button" onclick="fillDemo('kepsek@sarpras.sch.id')" class="px-2.5 py-2 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 font-medium text-left">Kepala Sekolah</button>
            <button type="button" onclick="fillDemo('guru@sarpras.sch.id')" class="px-2.5 py-2 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 font-medium text-left">Staf Sarpras</button>
            <button type="button" onclick="fillDemo('teknisi@sarpras.sch.id')" class="px-2.5 py-2 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 font-medium text-left">Teknisi</button>
        </div>
    </div>

    <div class="mt-4 pt-4 border-t border-slate-100 text-center">
        <a href="<?= View::url('portal') ?>" class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-semibold text-xs transition">
            <span>Portal Peminjaman &amp; Lapor Kerusakan (Tanpa Login)</span> &rarr;
        </a>
    </div>
</div>
<script>
function fillDemo(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'demo123';
}
</script>
</body>
</html>
