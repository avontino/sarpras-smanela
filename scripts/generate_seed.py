import os
import re
import sqlite3
import datetime
import openpyxl

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ROOT_DIR = os.path.dirname(BASE_DIR)
DEMO_XLSX = os.path.join(ROOT_DIR, "01_PRODUK_UTAMA", "Workbook", "SMART_Inventaris_Maintenance_Sekolah_DEMO.xlsx")
MYSQL_SCHEMA = os.path.join(BASE_DIR, "database", "schema_mysql.sql")
MYSQL_SEED = os.path.join(BASE_DIR, "database", "seed_demo_mysql.sql")
SQLITE_DB = os.path.join(BASE_DIR, "database", "sarpras_local.sqlite")

DEMO_BCRYPT = "$2y$10$tY2bO4Nu0nIxfSUrRTfjR.OSKWTwU8CZAUBhp0jKNZ20GZYHG.vni"  # password: demo123


def sql_val(v):
    if v is None or v == "":
        return "NULL"
    if isinstance(v, (datetime.datetime, datetime.date)):
        return f"'{v.strftime('%Y-%m-%d')}'"
    if isinstance(v, bool):
        return "1" if v else "0"
    if isinstance(v, (int, float)):
        return str(v)
    s = str(v).replace("\\", "\\\\").replace("'", "''")
    return f"'{s}'"


def sql_str(v, default=""):
    if v is None:
        v = default
    if isinstance(v, (datetime.datetime, datetime.date)):
        return f"'{v.strftime('%Y-%m-%d')}'"
    s = str(v).replace("\\", "\\\\").replace("'", "''")
    return f"'{s}'"


def num_val(v, default=0):
    if v is None or v == "":
        return default
    try:
        return float(v)
    except Exception:
        return default


def int_val(v, default=0):
    if v is None or v == "":
        return default
    try:
        return int(float(v))
    except Exception:
        return default


def read_excel_table(ws, table_name):
    if table_name not in ws.tables:
        return []
    ref = ws.tables[table_name].ref
    from openpyxl.utils import range_boundaries
    min_col, min_row, max_col, max_row = range_boundaries(ref)
    headers = [ws.cell(min_row, c).value for c in range(min_col, max_col + 1)]
    rows = []
    for r in range(min_row + 1, max_row + 1):
        vals = [ws.cell(r, c).value for c in range(min_col, max_col + 1)]
        if vals[0] is None or str(vals[0]).strip() == "":
            continue
        row = {headers[i]: vals[i] for i in range(len(headers)) if headers[i]}
        rows.append(row)
    return rows


def main():
    wb = openpyxl.load_workbook(DEMO_XLSX, data_only=True)
    inserts = []

    # 1. School Config (00_MULAI)
    ws0 = wb["00_MULAI"]
    school_name = ws0["B5"].value or "SMP Harapan Nusantara - DATA DEMO"
    npsn = str(ws0["B6"].value or "20301234")
    address = ws0["B7"].value or "Jl. Pendidikan No. 1"
    level = ws0["B8"].value or "SMP"
    ta = ws0["B9"].value or "2025/2026"
    sem = ws0["B10"].value or "Ganjil"
    kepsek = ws0["B11"].value or "Drs. Ahmad Fauzi, M.Pd."
    petugas = ws0["B12"].value or "Siti Nurhaliza, S.Pd."
    tgl_mulai = ws0["B13"].value or datetime.date(2025, 7, 15)

    inserts.append(
        f"INSERT INTO school_configs (school_name, npsn, address, level, academic_year, semester, principal_name, inventory_officer_name, start_date) VALUES "
        f"({sql_str(school_name)}, {sql_str(npsn)}, {sql_str(address)}, {sql_str(level)}, {sql_str(ta)}, {sql_str(sem)}, {sql_str(kepsek)}, {sql_str(petugas)}, {sql_val(tgl_mulai)});"
    )

    # 2. Demo Users (4 roles)
    users = [
        ("Siti Nurhaliza, S.Pd. (Admin Sarpras)", "admin@sarpras.sch.id", "admin", "Sarpras / TU"),
        ("Drs. Ahmad Fauzi, M.Pd. (Kepala Sekolah)", "kepsek@sarpras.sch.id", "principal", "Pimpinan"),
        ("Budi Santoso, S.Pd. (Guru)", "guru@sarpras.sch.id", "staff", "Guru Mapel"),
        ("Andi Wijaya (Teknisi)", "teknisi@sarpras.sch.id", "technician", "Tim Teknis"),
    ]
    for name, email, role, unit in users:
        inserts.append(
            f"INSERT INTO users (name, email, password_hash, role, unit_name, is_active) VALUES "
            f"({sql_str(name)}, {sql_str(email)}, {sql_str(DEMO_BCRYPT)}, {sql_str(role)}, {sql_str(unit)}, 1);"
        )

    # 3. References (01_REFERENSI)
    ws1 = wb["01_REFERENSI"]
    ref_map = {
        "REF_KATEGORI": "KATEGORI",
        "REF_RUANGAN": "RUANGAN",
        "REF_PIC": "PIC",
        "REF_KONDISI": "KONDISI",
        "REF_STATUS_OP": "STATUS_OP",
        "REF_SUMBER_PEROLEHAN": "SUMBER_PEROLEHAN",
        "REF_SUMBER_DANA": "SUMBER_DANA",
        "REF_SATUAN": "SATUAN",
        "REF_PRIORITAS": "PRIORITAS",
        "REF_STATUS_TL": "STATUS_TL",
        "REF_STATUS_PERSETUJUAN": "STATUS_PERSETUJUAN",
        "REF_STATUS_OPNAME": "STATUS_OPNAME",
    }
    for tbl, grp in ref_map.items():
        for row in read_excel_table(ws1, tbl):
            kode = row.get("Kode", "")
            nama = row.get("Nama", "")
            status = row.get("Status_Aktif", "AKTIF") or "AKTIF"
            catatan = row.get("Catatan", "")
            if nama:
                inserts.append(
                    f"INSERT INTO ref_items (group_type, code, name, status_aktif, notes) VALUES "
                    f"({sql_str(grp)}, {sql_str(kode)}, {sql_str(nama)}, {sql_str(status)}, {sql_str(catatan)});"
                )

    # 4. Vendors (12_VENDOR_BIAYA)
    for row in read_excel_table(wb["12_VENDOR_BIAYA"], "T_VENDOR"):
        inserts.append(
            f"INSERT INTO vendors (vendor_id, nama_vendor, jenis_layanan, kontak, alamat, pic_vendor, status_aktif, catatan) VALUES "
            f"({sql_str(row.get('Vendor_ID'))}, {sql_str(row.get('Nama_Vendor'))}, {sql_str(row.get('Jenis_Layanan'))}, {sql_str(row.get('Kontak'))}, {sql_str(row.get('Alamat'))}, {sql_str(row.get('PIC_Vendor'))}, {sql_str(row.get('Status_Aktif', 'AKTIF'))}, {sql_str(row.get('Catatan'))});"
        )

    # 5. Assets (02_MASTER_ASET)
    for row in read_excel_table(wb["02_MASTER_ASET"], "T_MASTER_ASET"):
        lokasi_awal = row.get("Lokasi_Awal") or ""
        pic_awal = row.get("PIC_Awal") or ""
        kondisi_awal = row.get("Kondisi_Awal") or "BAIK"
        lokasi_terkini = row.get("Lokasi_Terkini") or lokasi_awal
        pic_terkini = row.get("PIC_Terkini") or pic_awal
        kondisi_terkini = row.get("Kondisi_Terkini") or kondisi_awal
        status_op = row.get("Status_Operasional") or "TERSEDIA"
        tgl_per = row.get("Tanggal_Perolehan")
        thn_per = int_val(row.get("Tahun_Perolehan"), tgl_per.year if isinstance(tgl_per, (datetime.date, datetime.datetime)) else 2025)
        inserts.append(
            f"INSERT INTO assets (asset_id, kode_inventaris, nama_barang, kategori, merek, spesifikasi, nomor_seri, tanggal_perolehan, tahun_perolehan, sumber_perolehan, sumber_dana, lokasi_awal, pic_awal, jumlah, satuan, nilai_perolehan, kondisi_awal, usia_manfaat_tahun, referensi_dokumen, lokasi_terkini, pic_terkini, kondisi_terkini, status_operasional, tanggal_mt_berikutnya, status_mt, catatan) VALUES "
            f"({sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Kode_Inventaris'))}, {sql_str(row.get('Nama_Barang'))}, {sql_str(row.get('Kategori'))}, {sql_str(row.get('Merek'))}, {sql_str(row.get('Spesifikasi'))}, {sql_str(row.get('Nomor_Seri'))}, {sql_val(tgl_per)}, {thn_per}, {sql_str(row.get('Sumber_Perolehan'))}, {sql_str(row.get('Sumber_Dana'))}, {sql_str(lokasi_awal)}, {sql_str(pic_awal)}, {int_val(row.get('Jumlah'), 1)}, {sql_str(row.get('Satuan', 'Unit'))}, {num_val(row.get('Nilai_Perolehan'), 0)}, {sql_str(kondisi_awal)}, {int_val(row.get('Usia_Manfaat_Tahun'), 5)}, {sql_str(row.get('Referensi_Dokumen'))}, {sql_str(lokasi_terkini)}, {sql_str(pic_terkini)}, {sql_str(kondisi_terkini)}, {sql_str(status_op)}, {sql_val(row.get('Tanggal_MT_Berikutnya'))}, {sql_str(row.get('Status_MT'))}, {sql_str(row.get('Catatan'))});"
        )

    # 6. Barang Masuk (03_BARANG_MASUK)
    for row in read_excel_table(wb["03_BARANG_MASUK"], "T_BARANG_MASUK"):
        inserts.append(
            f"INSERT INTO inbounds (penerimaan_id, tanggal_terima, nomor_dokumen, sumber_perolehan, sumber_dana, nama_barang, kategori, merek_spesifikasi, jumlah, satuan, nilai_total, lokasi_awal, pic_penerima, status_verifikasi, asset_id_hasil, status_registrasi, referensi_bukti, catatan) VALUES "
            f"({sql_str(row.get('Penerimaan_ID'))}, {sql_val(row.get('Tanggal_Terima'))}, {sql_str(row.get('Nomor_Dokumen'))}, {sql_str(row.get('Sumber_Perolehan'))}, {sql_str(row.get('Sumber_Dana'))}, {sql_str(row.get('Nama_Barang'))}, {sql_str(row.get('Kategori'))}, {sql_str(row.get('Merek_Spesifikasi'))}, {int_val(row.get('Jumlah'), 1)}, {sql_str(row.get('Satuan', 'Unit'))}, {num_val(row.get('Nilai_Total'), 0)}, {sql_str(row.get('Lokasi_Awal'))}, {sql_str(row.get('PIC_Penerima'))}, {sql_str(row.get('Status_Verifikasi', 'DRAFT'))}, {sql_str(row.get('Asset_ID_Hasil'))}, {sql_str(row.get('Status_Registrasi', 'BELUM TERDAFTAR'))}, {sql_str(row.get('Referensi_Bukti'))}, {sql_str(row.get('Catatan'))});"
        )

    # 7. Mutasi (04_MUTASI)
    for row in read_excel_table(wb["04_MUTASI"], "T_MUTASI"):
        inserts.append(
            f"INSERT INTO mutations (mutasi_id, tanggal_mutasi, asset_id, lokasi_sebelum, lokasi_baru, pic_sebelum, pic_baru, alasan_mutasi, nomor_ba, status_serah_terima, referensi_bukti, catatan) VALUES "
            f"({sql_str(row.get('Mutasi_ID'))}, {sql_val(row.get('Tanggal_Mutasi') or datetime.date.today())}, {sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Lokasi_Sebelum'))}, {sql_str(row.get('Lokasi_Baru'))}, {sql_str(row.get('PIC_Sebelum'))}, {sql_str(row.get('PIC_Baru'))}, {sql_str(row.get('Alasan_Mutasi'))}, {sql_str(row.get('Nomor_BA'))}, {sql_str(row.get('Status_Serah_Terima', 'SELESAI'))}, {sql_str(row.get('Referensi_Bukti'))}, {sql_str(row.get('Catatan'))});"
        )

    # 8. Peminjaman (05_PEMINJAMAN)
    for row in read_excel_table(wb["05_PEMINJAMAN"], "T_PEMINJAMAN"):
        inserts.append(
            f"INSERT INTO loans (pinjam_id, tanggal_pinjam, asset_id, nama_peminjam, unit_peminjam, tujuan, tanggal_rencana_kembali, tanggal_kembali_aktual, kondisi_saat_kembali, status_pinjam, persetujuan_oleh, referensi_form, catatan) VALUES "
            f"({sql_str(row.get('Pinjam_ID'))}, {sql_val(row.get('Tanggal_Pinjam') or datetime.date.today())}, {sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Nama_Peminjam'))}, {sql_str(row.get('Unit_Peminjam'))}, {sql_str(row.get('Tujuan'))}, {sql_val(row.get('Tanggal_Rencana_Kembali'))}, {sql_val(row.get('Tanggal_Kembali_Aktual'))}, {sql_str(row.get('Kondisi_Saat_Kembali'))}, {sql_str(row.get('Status_Pinjam', 'BELUM KEMBALI'))}, {sql_str(row.get('Persetujuan_Oleh'))}, {sql_str(row.get('Referensi_Form'))}, {sql_str(row.get('Catatan'))});"
        )

    # 9. Kerusakan (06_KERUSAKAN)
    for row in read_excel_table(wb["06_KERUSAKAN"], "T_KERUSAKAN"):
        inserts.append(
            f"INSERT INTO damages (kerusakan_id, tanggal_lapor, asset_id, lokasi, pelapor, jenis_kerusakan, tingkat_kerusakan, masih_bisa_dipakai, deskripsi, referensi_foto, tindakan_diperlukan, pic_tindak_lanjut, target_selesai, status_tindak_lanjut, tanggal_selesai, hasil_tindak_lanjut, catatan) VALUES "
            f"({sql_str(row.get('Kerusakan_ID'))}, {sql_val(row.get('Tanggal_Lapor') or datetime.date.today())}, {sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Lokasi'))}, {sql_str(row.get('Pelapor'))}, {sql_str(row.get('Jenis_Kerusakan', 'Fisik'))}, {sql_str(row.get('Tingkat_Kerusakan', 'RUSAK RINGAN'))}, {sql_str(row.get('Masih_Bisa_Dipakai', 'YA'))}, {sql_str(row.get('Deskripsi'))}, {sql_str(row.get('Referensi_Foto'))}, {sql_str(row.get('Tindakan_Diperlukan'))}, {sql_str(row.get('PIC_Tindak_Lanjut'))}, {sql_val(row.get('Target_Selesai'))}, {sql_str(row.get('Status_Tindak_Lanjut', 'OPEN'))}, {sql_val(row.get('Tanggal_Selesai'))}, {sql_str(row.get('Hasil_Tindak_Lanjut'))}, {sql_str(row.get('Catatan'))});"
        )

    # 10. Jadwal MT (07_JADWAL_MT)
    for row in read_excel_table(wb["07_JADWAL_MT"], "T_JADWAL_MT"):
        inserts.append(
            f"INSERT INTO maintenance_schedules (jadwal_id, asset_id, jenis_maintenance, interval_bulan, tanggal_mt_terakhir, tanggal_mt_berikutnya, pic, vendor_default, estimasi_biaya, status_jadwal, aktif, catatan) VALUES "
            f"({sql_str(row.get('Jadwal_ID'))}, {sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Jenis_Maintenance', 'Preventif'))}, {int_val(row.get('Interval_Bulan'), 6)}, {sql_val(row.get('Tanggal_MT_Terakhir'))}, {sql_val(row.get('Tanggal_MT_Berikutnya'))}, {sql_str(row.get('PIC'))}, {sql_str(row.get('Vendor_Default'))}, {num_val(row.get('Estimasi_Biaya'), 0)}, {sql_str(row.get('Status_Jadwal', 'TERJADWAL'))}, {sql_str(row.get('Aktif', 'YA'))}, {sql_str(row.get('Catatan'))});"
        )

    # 11. Riwayat MT (08_RIWAYAT_MT)
    for row in read_excel_table(wb["08_RIWAYAT_MT"], "T_RIWAYAT_MT"):
        jasa = num_val(row.get("Biaya_Jasa"), 0)
        part = num_val(row.get("Biaya_Sparepart"), 0)
        total = num_val(row.get("Biaya_Total"), jasa + part)
        inserts.append(
            f"INSERT INTO maintenance_logs (maintenance_id, tanggal_mt, asset_id, jenis_mt, keluhan_temuan, tindakan, vendor_id, nama_vendor, biaya_jasa, biaya_sparepart, biaya_total, kondisi_setelah, tanggal_selesai, status_pekerjaan, referensi_nota, catatan) VALUES "
            f"({sql_str(row.get('Maintenance_ID'))}, {sql_val(row.get('Tanggal_MT') or datetime.date.today())}, {sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Jenis_MT', 'Preventif'))}, {sql_str(row.get('Keluhan_Temuan'))}, {sql_str(row.get('Tindakan'))}, {sql_str(row.get('Vendor_ID'))}, {sql_str(row.get('Nama_Vendor'))}, {jasa}, {part}, {total}, {sql_str(row.get('Kondisi_Setelah', 'BAIK'))}, {sql_val(row.get('Tanggal_Selesai'))}, {sql_str(row.get('Status_Pekerjaan', 'SELESAI'))}, {sql_str(row.get('Referensi_Nota'))}, {sql_str(row.get('Catatan'))});"
        )

    # 12. Stock Opname (09_STOCK_OPNAME)
    for row in read_excel_table(wb["09_STOCK_OPNAME"], "T_STOCK_OPNAME"):
        js = int_val(row.get("Jumlah_Sistem"), 1)
        jf = int_val(row.get("Jumlah_Fisik"), 1)
        inserts.append(
            f"INSERT INTO stock_opnames (opname_id, tanggal_opname, asset_id, lokasi_sistem, lokasi_fisik, jumlah_sistem, jumlah_fisik, kondisi_fisik, selisih_jumlah, status_temuan, tindak_lanjut, pic_tindak_lanjut, target_selesai, status_tindak_lanjut, pemeriksa, referensi_bukti, catatan) VALUES "
            f"({sql_str(row.get('Opname_ID'))}, {sql_val(row.get('Tanggal_Opname') or datetime.date.today())}, {sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Lokasi_Sistem'))}, {sql_str(row.get('Lokasi_Fisik'))}, {js}, {jf}, {sql_str(row.get('Kondisi_Fisik', 'BAIK'))}, {jf - js}, {sql_str(row.get('Status_Temuan', 'SESUAI'))}, {sql_str(row.get('Tindak_Lanjut'))}, {sql_str(row.get('PIC_Tindak_Lanjut'))}, {sql_val(row.get('Target_Selesai'))}, {sql_str(row.get('Status_Tindak_Lanjut', 'SELESAI'))}, {sql_str(row.get('Pemeriksa'))}, {sql_str(row.get('Referensi_Bukti'))}, {sql_str(row.get('Catatan'))});"
        )

    # 13. Penghapusan (10_PENGHAPUSAN)
    for row in read_excel_table(wb["10_PENGHAPUSAN"], "T_PENGHAPUSAN"):
        inserts.append(
            f"INSERT INTO disposals (usulan_hapus_id, tanggal_usulan, asset_id, kondisi_terkini, alasan_usulan, estimasi_nilai_sisa, rekomendasi, status_persetujuan, tanggal_keputusan, nomor_dokumen_internal, status_eksekusi, tanggal_eksekusi, referensi_bukti, catatan) VALUES "
            f"({sql_str(row.get('Usulan_Hapus_ID'))}, {sql_val(row.get('Tanggal_Usulan') or datetime.date.today())}, {sql_str(row.get('Asset_ID'))}, {sql_str(row.get('Kondisi_Terkini'))}, {sql_str(row.get('Alasan_Usulan'))}, {num_val(row.get('Estimasi_Nilai_Sisa'), 0)}, {sql_str(row.get('Rekomendasi'))}, {sql_str(row.get('Status_Persetujuan', 'DIAJUKAN'))}, {sql_val(row.get('Tanggal_Keputusan'))}, {sql_str(row.get('Nomor_Dokumen_Internal'))}, {sql_str(row.get('Status_Eksekusi', 'BELUM'))}, {sql_val(row.get('Tanggal_Eksekusi'))}, {sql_str(row.get('Referensi_Bukti'))}, {sql_str(row.get('Catatan'))});"
        )

    # 14. Rencana Kebutuhan (11_RENCANA_KEBUTUHAN)
    for row in read_excel_table(wb["11_RENCANA_KEBUTUHAN"], "T_RENCANA_KEBUTUHAN"):
        js = int_val(row.get("Jumlah_Saat_Ini"), 0)
        ji = int_val(row.get("Jumlah_Ideal"), 1)
        jd = int_val(row.get("Jumlah_Diusulkan"), max(0, ji - js))
        hrg = num_val(row.get("Estimasi_Harga_Satuan"), 0)
        inserts.append(
            f"INSERT INTO procurement_plans (kebutuhan_id, tanggal_usulan, unit_pengusul, nama_barang, kategori, jenis_kebutuhan, asset_id_diganti, jumlah_saat_ini, jumlah_ideal, kekurangan, jumlah_diusulkan, estimasi_harga_satuan, estimasi_total, prioritas, alasan, target_periode, sumber_dana_rencana, status_persetujuan, catatan) VALUES "
            f"({sql_str(row.get('Kebutuhan_ID'))}, {sql_val(row.get('Tanggal_Usulan') or datetime.date.today())}, {sql_str(row.get('Unit_Pengusul'))}, {sql_str(row.get('Nama_Barang'))}, {sql_str(row.get('Kategori'))}, {sql_str(row.get('Jenis_Kebutuhan', 'BARU'))}, {sql_str(row.get('Asset_ID_Diganti'))}, {js}, {ji}, {max(0, ji - js)}, {jd}, {hrg}, {jd * hrg}, {sql_str(row.get('Prioritas', 'MENENGAH'))}, {sql_str(row.get('Alasan'))}, {sql_str(row.get('Target_Periode'))}, {sql_str(row.get('Sumber_Dana_Rencana'))}, {sql_str(row.get('Status_Persetujuan', 'DIAJUKAN'))}, {sql_str(row.get('Catatan'))});"
        )

    with open(MYSQL_SEED, "w", encoding="utf-8") as f:
        f.write("-- Seed Data DEMO (Diekstrak dari SMART_Inventaris_Maintenance_Sekolah_DEMO.xlsx)\n")
        f.write("SET NAMES utf8mb4;\n\n")
        f.write("\n".join(inserts))
        f.write("\n")

    # Build SQLite DB for local testing
    if os.path.exists(SQLITE_DB):
        os.remove(SQLITE_DB)
    with open(MYSQL_SCHEMA, "r", encoding="utf-8") as f:
        schema_sql = f.read()

    # Convert MySQL schema to SQLite-compatible DDL
    sqlite_ddl = schema_sql
    sqlite_ddl = re.sub(r"SET NAMES.*?;", "", sqlite_ddl)
    sqlite_ddl = re.sub(r"SET FOREIGN_KEY_CHECKS.*?;", "", sqlite_ddl)
    sqlite_ddl = re.sub(r"`(\w+)`\s+INT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY", r'"\1" INTEGER PRIMARY KEY AUTOINCREMENT', sqlite_ddl, flags=re.I)
    sqlite_ddl = re.sub(r"ON UPDATE CURRENT_TIMESTAMP", "", sqlite_ddl, flags=re.I)
    sqlite_ddl = re.sub(r"\)\s*ENGINE=InnoDB.*?;", ");", sqlite_ddl, flags=re.I)
    sqlite_ddl = re.sub(r",\s*INDEX\s+`[^`]+`\s*\([^)]+\)", "", sqlite_ddl, flags=re.I)
    sqlite_ddl = sqlite_ddl.replace("`", '"')

    conn = sqlite3.connect(SQLITE_DB)
    conn.executescript(sqlite_ddl)
    for stmt in inserts:
        # Unescape MySQL backslash escapes for SQLite
        s_stmt = stmt.replace("\\\\", "\\")
        conn.execute(s_stmt)
    conn.commit()
    conn.close()
    print(f"Generated {len(inserts)} INSERT statements -> {MYSQL_SEED} & {SQLITE_DB}")


if __name__ == "__main__":
    main()
