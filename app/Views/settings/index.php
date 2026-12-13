<div x-data="{ tab: window.location.hash ? window.location.hash.substring(1) : 'sekolah' }">
    <div class="flex flex-wrap gap-2 mb-5 text-xs font-semibold">
        <button @click="tab='sekolah'" :class="tab==='sekolah' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Identitas Sekolah</button>
        <button @click="tab='referensi'" :class="tab==='referensi' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Master Referensi (<?= count($refs) ?>)</button>
        <button @click="tab='users'" :class="tab==='users' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-4 py-2 rounded-xl">Pengguna & Role (<?= count($users) ?>)</button>
    </div>

    <!-- SEKOLAH -->
    <div x-show="tab==='sekolah'" class="space-y-6 max-w-3xl">
    <form method="POST" action="<?= View::url('settings/school') ?>" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
        <div><label class="text-xs font-semibold text-slate-600">Nama Sekolah</label><input type="text" name="school_name" value="<?= View::e($school['school_name']) ?>" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">NPSN</label><input type="text" name="npsn" value="<?= View::e($school['npsn']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div class="sm:col-span-2"><label class="text-xs font-semibold text-slate-600">Alamat</label><input type="text" name="address" value="<?= View::e($school['address']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Jenjang</label><input type="text" name="level" value="<?= View::e($school['level']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Tahun Ajaran</label><input type="text" name="academic_year" value="<?= View::e($school['academic_year']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Semester</label><input type="text" name="semester" value="<?= View::e($school['semester']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div><label class="text-xs font-semibold text-slate-600">Nama Kepala Sekolah</label><input type="text" name="principal_name" value="<?= View::e($school['principal_name']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div class="sm:col-span-2"><label class="text-xs font-semibold text-slate-600">Nama Waka. Sarpras</label><input type="text" name="inventory_officer_name" value="<?= View::e($school['inventory_officer_name']) ?>" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200"></div>
        <div class="sm:col-span-2 flex justify-end"><button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold">Simpan Identitas</button></div>
    </form>

    <div class="bg-rose-50 p-5 rounded-2xl border border-rose-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-bold text-rose-900">Kosongkan Data Demo / Contoh</h3>
            <p class="text-xs text-rose-700 mt-0.5">Menghapus seluruh data aset contoh &amp; riwayat transaksi dummy agar siap diisi data master asli SMANELA. Akun login, identitas sekolah, dan daftar ruangan/kelas (X1-XII12) tetap aman.</p>
        </div>
        <form method="POST" action="<?= View::url('settings/reset-demo') ?>" onsubmit="return confirm('Yakin ingin menghapus seluruh data aset & transaksi saat ini? Tindakan ini tidak bisa dibatalkan.');" class="shrink-0">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm">
                Hapus Data Demo
            </button>
        </form>
    </div>
    </div>

    <!-- REFERENSI -->
    <div x-show="tab==='referensi'" style="display:none;">
        <form method="POST" action="<?= View::url('settings/ref') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-4 gap-3 text-sm">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <select name="group_type" class="px-3 py-2 rounded-xl border border-slate-200"><option>KODE_INVENTARIS</option><option>RUANGAN</option><option>PIC</option><option>KATEGORI</option><option>SUMBER_DANA</option><option>SUMBER_PEROLEHAN</option><option>SATUAN</option></select>
            <input type="text" name="code" placeholder="Kode (mis. RG099)" class="px-3 py-2 rounded-xl border border-slate-200">
            <input type="text" name="name" placeholder="Nama Pilihan" required class="px-3 py-2 rounded-xl border border-slate-200">
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">+ Tambah Referensi</button>
        </form>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase border-b border-slate-200">
                    <tr><th class="px-4 py-3">Grup</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($refs as $r): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-semibold"><?= View::e($r['group_type']) ?></td>
                            <td class="px-4 py-2.5 font-mono"><?= View::e($r['code']) ?></td>
                            <td class="px-4 py-2.5"><?= View::e($r['name']) ?></td>
                            <td class="px-4 py-2.5"><?= View::statusBadge($r['status_aktif']) ?></td>
                            <td class="px-4 py-2.5 text-right">
                                <form method="POST" action="<?= View::url('settings/ref-toggle') ?>" class="inline">
                                    <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                    <input type="hidden" name="ref_id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="text-indigo-600 hover:underline font-medium">Ubah Status</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- USERS -->
    <div x-show="tab==='users'" style="display:none;" x-data="{ editUser: null }">
        <form method="POST" action="<?= View::url('settings/user') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm mb-5 grid grid-cols-1 sm:grid-cols-6 gap-3 text-sm">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <input type="text" name="name" placeholder="Nama Lengkap" required class="px-3 py-2 rounded-xl border border-slate-200">
            <input type="email" name="email" placeholder="Email" required class="px-3 py-2 rounded-xl border border-slate-200">
            <input type="password" name="password" placeholder="Password" required class="px-3 py-2 rounded-xl border border-slate-200">
            <select name="role" class="px-3 py-2 rounded-xl border border-slate-200"><option value="staff">Staf Sarpras</option><option value="technician">Teknisi</option><option value="principal">Kepala Sekolah</option><option value="admin">Admin Sarpras</option></select>
            <input type="text" name="unit_name" placeholder="Unit (mis. Sarpras)" value="Sekolah" class="px-3 py-2 rounded-xl border border-slate-200">
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">+ Tambah User</button>
        </form>

        <!-- Form Edit User (muncul saat klik Edit) -->
        <form x-show="editUser !== null" style="display:none;" method="POST" action="<?= View::url('settings/user-update') ?>" class="bg-indigo-50 p-5 rounded-2xl border border-indigo-200 shadow-sm mb-5">
            <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
            <input type="hidden" name="user_id" :value="editUser ? editUser.id : ''">
            <div class="flex items-center justify-between mb-3">
                <div class="text-sm font-bold text-indigo-900">Edit Pengguna</div>
                <button type="button" @click="editUser = null" class="text-xs text-slate-500 hover:text-slate-800">Tutup</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><label class="text-xs font-semibold text-slate-600">Nama Lengkap</label><input type="text" name="name" x-model="editUser.name" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200 bg-white"></div>
                <div><label class="text-xs font-semibold text-slate-600">Email</label><input type="email" name="email" x-model="editUser.email" required class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200 bg-white"></div>
                <div><label class="text-xs font-semibold text-slate-600">Password Baru (Opsional)</label><input type="password" name="password" placeholder="Kosongkan jika tidak ubah" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200 bg-white"></div>
                <div><label class="text-xs font-semibold text-slate-600">Role</label>
                    <select name="role" x-model="editUser.role" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        <option value="admin">Admin Sarpras</option>
                        <option value="principal">Kepala Sekolah</option>
                        <option value="staff">Staf Sarpras</option>
                        <option value="technician">Teknisi</option>
                    </select>
                </div>
                <div><label class="text-xs font-semibold text-slate-600">Unit</label><input type="text" name="unit_name" x-model="editUser.unit_name" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200 bg-white"></div>
                <div><label class="text-xs font-semibold text-slate-600">Status</label>
                    <select name="is_active" x-model="editUser.is_active" class="w-full mt-1 px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" @click="editUser = null" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Simpan Perubahan</button>
            </div>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                    <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Unit</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="px-4 py-3 font-medium">
                                <?= View::e($u['name']) ?>
                                <?php if ((int)$u['is_active'] === 0): ?><span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600">Nonaktif</span><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-xs"><?= View::e($u['email']) ?></td>
                            <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold uppercase"><?= View::e($u['role']) ?></span></td>
                            <td class="px-4 py-3 text-xs text-slate-500"><?= View::e($u['unit_name']) ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" @click='editUser = <?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>' class="text-xs font-semibold text-indigo-600 hover:underline">Edit</button>
                                <?php if ((int)$u['id'] !== (int)Auth::user()['id']): ?>
                                    <form method="POST" action="<?= View::url('settings/user-delete') ?>" onsubmit="return confirm('Hapus pengguna ini?')" class="inline">
                                        <input type="hidden" name="_csrf" value="<?= Auth::csrfToken() ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
