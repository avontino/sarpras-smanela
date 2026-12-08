-- Reset Data Demo agar Siap Entry Data Master Asli SMANELA
-- Script ini HANYA menghapus data contoh (aset & transaksi),
-- sedangkan Akun Login (users), Identitas Sekolah (school_configs), dan Referensi (ref_items) TETAP AMAN.

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `assets`;
TRUNCATE TABLE `inbounds`;
TRUNCATE TABLE `mutations`;
TRUNCATE TABLE `loans`;
TRUNCATE TABLE `room_loans`;
TRUNCATE TABLE `damages`;
TRUNCATE TABLE `maintenance_schedules`;
TRUNCATE TABLE `maintenance_logs`;
TRUNCATE TABLE `stock_opnames`;
TRUNCATE TABLE `disposals`;
TRUNCATE TABLE `procurement_plans`;
TRUNCATE TABLE `consumables`;
TRUNCATE TABLE `consumable_logs`;
TRUNCATE TABLE `vendors`;

SET FOREIGN_KEY_CHECKS = 1;
