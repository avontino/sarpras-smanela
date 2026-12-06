# Panduan Deploy Aplikasi Web SMART SARPRAS ke Cloud Shared Hosting

Aplikasi ini dibangun menggunakan **Clean PHP (kompatibel PHP 7.4 – 8.3) + MySQL/MariaDB + Tailwind CSS**, sehingga dapat langsung di-upload ke hampir semua layanan **Cloud Shared Hosting** (cPanel / DirectAdmin) tanpa perlu instalasi Node.js atau Python di server.

## 1. Persiapan Database di cPanel / DirectAdmin
1. Masuk ke **cPanel → MySQL® Databases** (atau *Database Wizard*).
2. Buat database baru (misalnya `smanela_sarpras`) dan buat user database beserta passwordnya, lalu berikan **All Privileges** ke user tersebut.
3. Buka **phpMyAdmin**, pilih database yang baru dibuat:
   - Klik tab **Import** → pilih file `database/schema_mysql.sql` → klik **Go**.
   - *(Opsional untuk demo)* Klik tab **Import** lagi → pilih file `database/seed_demo_mysql.sql` → klik **Go** (berisi 42 aset demo + 4 akun login).

## 2. Upload File Aplikasi
1. Kompres seluruh isi folder `web_sarpras/` menjadi file `.zip` (kecuali `database/sarpras_local.sqlite` dan `scripts/` jika tidak diperlukan).
2. Buka **cPanel → File Manager**, masuk ke folder domain/subdomain tujuan (misalnya `public_html/sarpras/` atau `public_html/`).
3. Upload file `.zip` lalu klik **Extract**.

## 3. Atur Koneksi Database
Buka file `config/config.php` melalui File Manager (Edit), lalu ubah bagian berikut:
```php
'db_driver' => 'mysql',

'mysql_host' => 'localhost',
'mysql_port' => '3306',
'mysql_db'   => 'nama_database_cpanel_anda',
'mysql_user' => 'username_database_anda',
'mysql_pass' => 'password_database_anda',
```
Pastikan folder `assets/uploads/` memiliki izin tulis (`755`).

## 4. Akun Login Default (Jika Memakai Seed Demo)
Password untuk semua akun demo adalah **`demo123`** (segera ubah setelah login):
- **Admin Sarpras:** `admin@sarpras.sch.id`
- **Kepala Sekolah:** `kepsek@sarpras.sch.id`
- **Guru / Staf:** `guru@sarpras.sch.id`
- **Teknisi:** `teknisi@sarpras.sch.id`
