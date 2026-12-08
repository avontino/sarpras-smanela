<?php

class SettingsController
{
    public function index()
    {
        Auth::requireRole(['admin']);
        $db = Database::getInstance();
        $school = $db->fetch("SELECT * FROM school_configs LIMIT 1");
        $refs = $db->fetchAll("SELECT * FROM ref_items ORDER BY group_type, id");
        $users = $db->fetchAll("SELECT id, name, email, role, unit_name, is_active FROM users ORDER BY id");

        View::render('settings/index', [
            'pageTitle' => 'Pengaturan Sekolah & Referensi',
            'school' => $school,
            'refs' => $refs,
            'users' => $users,
        ]);
    }

    public function updateSchool()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $db->execute(
            "UPDATE school_configs SET school_name=?, npsn=?, address=?, level=?, academic_year=?, semester=?, principal_name=?, inventory_officer_name=? WHERE id=1",
            [
                trim($_POST['school_name']),
                trim($_POST['npsn']),
                trim($_POST['address']),
                trim($_POST['level']),
                trim($_POST['academic_year']),
                trim($_POST['semester']),
                trim($_POST['principal_name']),
                trim($_POST['inventory_officer_name']),
            ]
        );
        View::flash('success', 'Identitas sekolah berhasil diperbarui.');
        header('Location: ' . View::url('settings'));
        exit;
    }

    public function storeRef()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $db->execute(
            "INSERT INTO ref_items (group_type, code, name, status_aktif) VALUES (?,?,?,?)",
            [$_POST['group_type'], trim($_POST['code']), trim($_POST['name']), 'AKTIF']
        );
        View::flash('success', 'Item referensi ditambahkan.');
        header('Location: ' . View::url('settings') . '#referensi');
        exit;
    }

    public function toggleRef()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['ref_id'];
        $row = $db->fetch("SELECT status_aktif FROM ref_items WHERE id = ?", [$id]);
        if ($row) {
            $next = $row['status_aktif'] === 'AKTIF' ? 'NONAKTIF' : 'AKTIF';
            $db->execute("UPDATE ref_items SET status_aktif = ? WHERE id = ?", [$next, $id]);
        }
        header('Location: ' . View::url('settings') . '#referensi');
        exit;
    }

    public function storeUser()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $hash = password_hash($_POST['password'] ?: 'demo123', PASSWORD_BCRYPT);
        $db->execute(
            "INSERT INTO users (name, email, password_hash, role, unit_name, is_active) VALUES (?,?,?,?,?,1)",
            [trim($_POST['name']), trim($_POST['email']), $hash, $_POST['role'], trim($_POST['unit_name'])]
        );
        View::flash('success', 'Pengguna baru berhasil ditambahkan.');
        header('Location: ' . View::url('settings') . '#users');
        exit;
    }

    public function updateUser()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();
        $id = (int)$_POST['user_id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $unit = trim($_POST['unit_name']);
        $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
        $pass = trim(isset($_POST['password']) ? $_POST['password'] : '');

        if ($pass !== '') {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $db->execute(
                "UPDATE users SET name=?, email=?, password_hash=?, role=?, unit_name=?, is_active=? WHERE id=?",
                [$name, $email, $hash, $role, $unit, $isActive, $id]
            );
        } else {
            $db->execute(
                "UPDATE users SET name=?, email=?, role=?, unit_name=?, is_active=? WHERE id=?",
                [$name, $email, $role, $unit, $isActive, $id]
            );
        }

        View::flash('success', 'Data pengguna berhasil diperbarui.');
        header('Location: ' . View::url('settings') . '#users');
        exit;
    }

    public function deleteUser()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $id = (int)$_POST['user_id'];
        if ($id === (int)Auth::user()['id']) {
            View::flash('error', 'Tidak bisa menghapus akun yang sedang digunakan login.');
            header('Location: ' . View::url('settings') . '#users');
            exit;
        }
        $db = Database::getInstance();
        $db->execute("DELETE FROM users WHERE id = ?", [$id]);
        View::flash('success', 'Pengguna berhasil dihapus.');
        header('Location: ' . View::url('settings') . '#users');
        exit;
    }

    public function resetDemoData()
    {
        Auth::requireRole(['admin']);
        Auth::verifyCsrf();
        $db = Database::getInstance();

        $tables = [
            'assets', 'inbounds', 'mutations', 'loans', 'room_loans',
            'damages', 'maintenance_schedules', 'maintenance_logs',
            'stock_opnames', 'disposals', 'procurement_plans',
            'consumables', 'consumable_logs', 'vendors',
        ];
        foreach ($tables as $t) {
            $db->execute("DELETE FROM {$t}");
        }

        View::flash('success', 'Seluruh data contoh/demo berhasil dikosongkan. Sistem siap untuk entry data master SMANELA!');
        header('Location: ' . View::url('settings'));
        exit;
    }
}
