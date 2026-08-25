# STEP 4.3 — Sidebar & Menu Feature Integration Report

## 1. Inertia Feature Sharing

STEP 4.2 telah menyediakan shared prop `features` dari `EffectiveFeatureService`. Audit STEP 4.3 memastikan sumbernya tetap `CompanyContext`, bukan `company_id` dari browser. Prop hanya berisi effective feature keys; Plan, override, dependency, dan data platform tidak dikirim ke Vue.

Company suspended/inactive menghasilkan daftar kosong. Tidak ditambahkan resolver atau cache frontend kedua.

## 2. Feature Helper

Composable `useFeatures()` menyediakan:

- `features`: computed value dari `page.props.features`;
- `hasFeature(key)`: pemeriksaan key untuk kebutuhan UX.

Composable bersifat reaktif terhadap perubahan Inertia page props sehingga tidak menyimpan entitlement Company sebelumnya.

## 3. Sidebar Integration

`Sidebar.vue` mempertahankan struktur dan tampilan existing. Setiap company menu leaf yang memiliki registry feature dipetakan melalui properti `feature`. Fungsi `isVisible()` mensyaratkan feature dan permission secara bersamaan.

STEP 4.3 melengkapi permission mapping yang sebelumnya masih `null` pada sebagian besar menu. Sidebar sekarang menyelaraskan menu view dengan permission route seperti `view properties`, `view tenants`, `view bills`, `view inventories`, dan `view reports`.

## 4. Menu Mapping

Mapping menu existing:

| Menu/group | Feature keys |
|---|---|
| Dashboard | `dashboard` |
| Master Data | `properties`, `buildings`, `floors`, `room_types`, `facilities`, `rooms`, `expense_categories`, `payment_methods` |
| Penyewa | `prospective_tenants`, `reservations`, `tenants`, `tenant_documents` |
| Sewa | `rental_contracts`, `check_ins`, `check_outs`, `contract_extensions`, `room_transfers` |
| Keuangan | `billing`, `payments`, `deposits`, `expenses`, `meter_readings`, `arrears` |
| Operasional | `maintenance`, `inventory`, `announcements`, `boarding_rules` |
| Laporan | `occupancy_reports`, `financial_reports`, `tenant_reports`, `maintenance_reports`, `payment_reports`, `inventory_reports` |
| Pengaturan Company | `company_profile`, `company_users`, `company_roles`, `payment_accounts`, `contract_templates`, `late_fee_settings`, `notifications` |

`report_exports` tidak mempunyai menu leaf tersendiri; entitlement tersebut digunakan pada tombol/endpoint export di halaman laporan. Activity Log belum mempunyai registry feature dan tetap dikendalikan permission existing.

## 5. Nested Menu Behavior

Parent group dirender hanya jika `children.some(isVisible)` bernilai true:

- seluruh child feature/permission unavailable: parent disembunyikan;
- minimal satu child tersedia: parent ditampilkan dan hanya child yang lolos ditampilkan;
- contoh Billing ON dan Payment OFF menghasilkan group Keuangan dengan Tagihan tanpa Pembayaran.

Tidak ditambahkan state management baru. Existing `openMenus` lokal tetap dipakai sehingga perubahan tidak menambah loading/flicker mechanism yang kompleks.

## 6. Feature + Permission Behavior

Frontend menggunakan intersection:

| Feature | Permission | Menu |
|---|---|---|
| ON | granted | visible |
| OFF | granted | hidden |
| ON | denied | hidden |
| OFF | denied | hidden |

Permission definitions dan role assignment tidak diubah. Backend tetap mengulang enforcement melalui feature middleware dan Spatie permission.

## 7. Platform Menu

Sidebar existing belum mempunyai Company Management, Plan Management, Feature Management, atau Platform Settings. Karena itu tidak ada platform menu yang diubah atau secara keliru diberi company feature gate.

Route non-company existing seperti Profile tetap tersedia bagi user terautentikasi sesuai authorization existing. Platform navigation baru harus dibuat terpisah pada tahap platform UI, berdasarkan platform permission dan tanpa `hasFeature()` Company.

## 8. Company Switching

Tidak ada local entitlement copy atau global cache di Vue. Setelah Company switch selesai, response Inertia berikutnya membawa `features` dari Current Company baru.

Integration test membuktikan:

- Company A Premium: Inventory tersedia;
- switch ke Company B Basic: Inventory hilang;
- switch kembali ke Company A: Inventory muncul kembali.

## 9. Suspended/Inactive Company

Effective feature resolver membagikan empty list untuk Company suspended/inactive. Sidebar akibatnya tidak menampilkan company feature menus. Backend STEP 4.2 tetap menolak business route secara independen.

## 10. Direct URL Security

Menu visibility bukan security boundary. Integration test mematikan feature Inventory, memastikan key tidak dibagikan ke Sidebar, lalu mengakses `/inventories` secara langsung dan memperoleh HTTP 403 dari backend middleware.

## 11. Tests

Test baru `SidebarMenuFeatureIntegrationTest` mencakup:

1. Basic Company shared navigation features;
2. Premium Company shared navigation features;
3. override ON;
4. override OFF;
5. feature visible/hidden input;
6. permission data dibagikan terpisah;
7. switching A → B → A;
8. suspended Company;
9. inactive Company;
10. parent tanpa visible child;
11. parent dengan satu visible child;
12. non-company route tetap tersedia;
13. direct URL feature-disabled menghasilkan 403.

Hasil:

- Targeted STEP 4.2 + STEP 4.3: 16 tests, 181 assertions — PASS.
- Full suite: 159 tests, 945 assertions — PASS.
- `php artisan optimize:clear` — PASS.

Project belum mempunyai Vue component-test infrastructure. Sesuai batasan, tidak ditambahkan framework frontend baru; perilaku input/sidebar didukung integration tests dan audit template.

## 12. Frontend Validation

`npm.cmd run build` belum dapat selesai pada environment ini:

- Node.js aktif: 20.16.0;
- Vite mensyaratkan minimal Node.js 20.19 atau 22.12;
- esbuild juga gagal memulai child process dengan `spawn EPERM`.

Dependency tidak diubah hanya untuk melewati keterbatasan environment. Build wajib diulang pada runtime Node yang kompatibel.

## 13. Files Changed

Perubahan khusus STEP 4.3:

- `resources/js/Components/Sidebar.vue`
- `tests/Feature/SidebarMenuFeatureIntegrationTest.php`
- `STEP_4_3_SIDEBAR_MENU_FEATURE_REPORT.md`

Shared prop dan composable dari STEP 4.2 diaudit dan digunakan kembali tanpa membuat resolver baru:

- `app/Http/Middleware/HandleInertiaRequests.php`
- `resources/js/Composables/useFeatures.js`

Tidak ada migration, model, route, middleware, permission definition, atau schema change pada STEP 4.3.

## 14. Known Limitations

- Activity Log belum memiliki feature key pada registry STEP 4.1 dan hanya memakai permission existing.
- Registry tidak mempunyai `bill_categories` karena resource/menu existing belum tersedia ketika STEP 4.1 diaudit.
- Platform administration menu belum ada dalam UI current sehingga hanya boundary-nya yang dapat diaudit, bukan component rendering-nya.
- Production frontend build belum terverifikasi sampai runtime Node diperbarui.
- Sidebar masih memakai hard-coded href existing; STEP 4.3 tidak melakukan navigation refactor.

## 15. Recommended Next Step

Review visual Sidebar menggunakan Company Basic dan Premium pada environment Node yang kompatibel, lalu jalankan ulang `npm.cmd run build`. Tahap berikutnya dapat mengerjakan Platform Plan/Feature administration secara terpisah tanpa mencampurkannya dengan Company navigation.
