<?php
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Core/Auth.php';
require_once __DIR__ . '/app/Core/View.php';
require_once __DIR__ . '/app/Core/AssetSync.php';
require_once __DIR__ . '/app/Core/SimpleXlsx.php';

require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Controllers/DashboardController.php';
require_once __DIR__ . '/app/Controllers/AssetController.php';
require_once __DIR__ . '/app/Controllers/TransactionController.php';
require_once __DIR__ . '/app/Controllers/MaintenanceController.php';
require_once __DIR__ . '/app/Controllers/OpnameController.php';
require_once __DIR__ . '/app/Controllers/ReportController.php';
require_once __DIR__ . '/app/Controllers/SettingsController.php';
require_once __DIR__ . '/app/Controllers/ScanController.php';
require_once __DIR__ . '/app/Controllers/PortalController.php';
require_once __DIR__ . '/app/Controllers/ConsumableController.php';

Auth::start();
AssetSync::ensureExtendedSchema();

$route = isset($_GET['route']) ? trim($_GET['route'], '/') : '';
if ($route === '') {
    $route = Auth::check() ? 'dashboard' : 'login';
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($route) {
    // Auth
    case 'login':
        $c = new AuthController();
        $method === 'POST' ? $c->login() : $c->showLogin();
        break;
    case 'logout':
        (new AuthController())->logout();
        break;

    // Portal Publik (Peminjaman & Pelaporan Kerusakan Tanpa Login)
    case 'portal':
        (new PortalController())->index();
        break;
    case 'asset-info':
        (new PortalController())->assetInfo();
        break;
    case 'portal/loan':
        if ($method === 'POST') (new PortalController())->storeLoan();
        break;
    case 'portal/room':
        if ($method === 'POST') (new PortalController())->storeRoomLoan();
        break;
    case 'portal/damage':
        if ($method === 'POST') (new PortalController())->storeDamage();
        break;

    // Dashboard & Scan
    case 'dashboard':
        (new DashboardController())->index();
        break;
    case 'scan':
        (new ScanController())->index();
        break;

    // Assets
    case 'assets':
        (new AssetController())->index();
        break;
    case 'assets/show':
        (new AssetController())->show();
        break;
    case 'assets/create':
        $c = new AssetController();
        $method === 'POST' ? $c->store() : $c->create();
        break;
    case 'assets/edit':
        $c = new AssetController();
        $method === 'POST' ? $c->update() : $c->edit();
        break;
    case 'assets/labels':
        (new AssetController())->labels();
        break;
    case 'assets/export':
        (new AssetController())->exportCsv();
        break;
    case 'assets/template':
        (new AssetController())->downloadTemplate();
        break;
    case 'assets/import':
        if ($method === 'POST') (new AssetController())->importCsv();
        break;

    // Transactions
    case 'inbounds':
        (new TransactionController())->inbounds();
        break;
    case 'inbounds/store':
        (new TransactionController())->storeInbound();
        break;
    case 'inbounds/register':
        (new TransactionController())->registerInboundToAsset();
        break;
    case 'mutations':
        (new TransactionController())->mutations();
        break;
    case 'mutations/store':
        (new TransactionController())->storeMutation();
        break;
    case 'loans':
        (new TransactionController())->loans();
        break;
    case 'loans/store':
        (new TransactionController())->storeLoan();
        break;
    case 'loans/return':
        (new TransactionController())->returnLoan();
        break;
    case 'room-loans':
        (new TransactionController())->roomLoans();
        break;
    case 'room-loans/store':
        (new TransactionController())->storeRoomLoan();
        break;
    case 'room-loans/return':
        (new TransactionController())->returnRoomLoan();
        break;
    case 'consumables':
        (new ConsumableController())->index();
        break;
    case 'consumables/item':
        (new ConsumableController())->storeItem();
        break;
    case 'consumables/log':
        (new ConsumableController())->storeLog();
        break;
    case 'consumables/export':
        (new ConsumableController())->exportCsv();
        break;
    case 'consumables/template':
        (new ConsumableController())->downloadTemplate();
        break;
    case 'consumables/import':
        if ($method === 'POST') (new ConsumableController())->importCsv();
        break;
    case 'damages':
        (new TransactionController())->damages();
        break;
    case 'damages/store':
        (new TransactionController())->storeDamage();
        break;
    case 'damages/update':
        (new TransactionController())->updateDamage();
        break;

    // Maintenance & Vendor
    case 'maintenance':
        (new MaintenanceController())->index();
        break;
    case 'maintenance/schedule':
        (new MaintenanceController())->storeSchedule();
        break;
    case 'maintenance/log':
        (new MaintenanceController())->storeLog();
        break;
    case 'maintenance/vendor':
        (new MaintenanceController())->storeVendor();
        break;

    // Opname, Disposals & Plans
    case 'opnames':
        (new OpnameController())->opnames();
        break;
    case 'opnames/store':
        (new OpnameController())->storeOpname();
        break;
    case 'disposals':
        (new OpnameController())->disposals();
        break;
    case 'disposals/store':
        (new OpnameController())->storeDisposal();
        break;
    case 'disposals/decide':
        (new OpnameController())->decideDisposal();
        break;
    case 'plans':
        (new OpnameController())->plans();
        break;
    case 'plans/store':
        (new OpnameController())->storePlan();
        break;
    case 'plans/decide':
        (new OpnameController())->decidePlan();
        break;

    // Reports & Settings
    case 'reports':
        (new ReportController())->index();
        break;
    case 'settings':
        (new SettingsController())->index();
        break;
    case 'settings/school':
        (new SettingsController())->updateSchool();
        break;
    case 'settings/ref':
        (new SettingsController())->storeRef();
        break;
    case 'settings/ref-toggle':
        (new SettingsController())->toggleRef();
        break;
    case 'settings/user':
        (new SettingsController())->storeUser();
        break;
    case 'settings/user-update':
        if ($method === 'POST') (new SettingsController())->updateUser();
        break;
    case 'settings/user-delete':
        if ($method === 'POST') (new SettingsController())->deleteUser();
        break;
    case 'settings/reset-demo':
        if ($method === 'POST') (new SettingsController())->resetDemoData();
        break;

    default:
        http_response_code(404);
        echo '404 — Halaman tidak ditemukan.';
        break;
}
