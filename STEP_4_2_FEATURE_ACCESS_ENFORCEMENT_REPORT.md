# STEP 4.2 — Feature Access Enforcement Report

## 1. Middleware

`EnsureFeatureAccess` didaftarkan sebagai alias `feature.access`. Middleware mewajibkan user terautentikasi, `CompanyContext` yang valid, Company berstatus aktif, dan feature efektif yang aktif. Pemeriksaan entitlement selalu melalui `EffectiveFeatureService`; middleware tidak membaca `company_id` dari request dan mengembalikan HTTP 403 ketika akses ditolak.

Route settings yang menggunakan satu parameter `{group}` memakai allow-list pemetaan group ke feature key. Parameter URL tidak pernah dipakai langsung sebagai entitlement key.

## 2. Authorization Flow

Urutan efektif pada business route adalah:

1. Authentication
2. Active membership dan `CompanyContext`
3. Company status
4. Effective feature access
5. Spatie permission
6. Policy/record ownership
7. Actor-aware service scope

Feature middleware menambah lapisan entitlement dan tidak menggantikan permission, policy, atau company isolation.

## 3. Route Mapping

Seluruh route company-scoped yang tersedia dipetakan ke registry STEP 4.1:

- Core: `dashboard`, `properties`, `buildings`, `floors`, `room_types`, `facilities`, `rooms`.
- Tenant/rental: `prospective_tenants`, `reservations`, `tenants`, `tenant_documents`, `rental_contracts`, `check_ins`, `check_outs`, `contract_extensions`, `room_transfers`.
- Finance: `meter_readings`, `billing`, `payments`, `deposits`, `expenses`, `arrears`, `expense_categories`, `payment_methods`.
- Operational: `maintenance`, `inventory`, `announcements`, `boarding_rules`, `notifications`.
- Reports: `occupancy_reports`, `tenant_reports`, `financial_reports`, `maintenance_reports`, `payment_reports`, `inventory_reports`, dan `report_exports`.
- Company administration/settings: `company_users`, `company_roles`, `company_profile`, `payment_accounts`, `contract_templates`, `late_fee_settings`.

Representative route audit membuktikan urutan `auth → company.context → feature.access → permission` pada Inventory dan Occupancy Report. Login, profile, company switching, dan platform concerns tidak diberi feature gate.

Export juga memeriksa leaf report feature di controller. Dengan demikian `report_exports` saja tidak dapat dipakai untuk mengekspor tipe report yang entitlement-nya tidak aktif.

## 4. Feature + Permission Behavior

Matrix yang diterapkan:

| Feature | Permission | Result |
|---|---|---|
| ON | granted | dilanjutkan ke Policy/Service |
| OFF | granted | 403 |
| ON | denied | 403 |
| OFF | denied | 403 |

Permission Spatie tidak dihapus atau dimodifikasi ketika feature dimatikan.

## 5. Frontend Integration

Ditambahkan composable `useFeatures()` dengan API `hasFeature(key)`. Sidebar memakai feature key dan permission secara bersamaan untuk visibilitas menu. Ini hanya dukungan UX; route middleware tetap merupakan security boundary. Tidak ada perhitungan Plan/Override/dependency di Vue.

## 6. Inertia Shared Props

`HandleInertiaRequests` membagikan hanya daftar key effective features melalui prop `features`. Detail plan, override reason, harga, dan data internal platform tidak diekspos.

## 7. Company Switching

Resolver selalu memakai Company dari `CompanyContext` pada request berjalan dan tidak menggunakan company ID dari client. Test perpindahan Company Premium ke Basic membuktikan Inventory berubah dari allowed menjadi 403 pada request berikutnya, sementara Room tetap tersedia sesuai plan tujuan.

## 8. Cache Strategy

Tidak ditambahkan cache pada STEP 4.2. Karena itu tidak ada risiko key global atau entitlement lama setelah company switching. Bila cache ditambahkan kemudian, key dan invalidasinya wajib company-aware.

## 9. Test Matrix

`FeatureAccessEnforcementTest` mencakup:

- representative real routes: Dashboard, Property, Tenant, Rental Contract, Billing, Payment, Maintenance, Inventory, Announcement, Occupancy Report, dan Export;
- feature enabled/disabled dengan permission granted/denied;
- Company A ON dan Company B OFF serta company switching;
- suspended/inactive Company;
- unauthorized Company context;
- dependency-pruned feature;
- platform route tanpa feature gate;
- Inertia effective feature keys;
- export feature dan leaf report feature.

Fixture regression lama yang mengakses business route sekarang memperoleh plan assignment eksplisit. Ini mempertahankan precondition aplikasi setelah entitlement menjadi authorization layer; production behavior tanpa active plan tetap deny-by-default.

## 10. Regression

- `php artisan optimize:clear`: PASS.
- Targeted enforcement + Company Context: 20 tests, 66 assertions, PASS.
- Full `php artisan test --compact`: 153 tests, 800 assertions, PASS.
- `git diff --check`: PASS.
- Frontend build: belum dapat divalidasi pada environment ini. Node.js 20.16.0 lebih rendah dari minimum Vite 20.19 dan proses esbuild juga ditolak dengan `spawn EPERM`.

## 11. Files Changed

File implementasi STEP 4.2:

- `app/Http/Middleware/EnsureFeatureAccess.php`
- `bootstrap/app.php`
- `routes/web.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `app/Http/Controllers/Admin/ReportController.php`
- `resources/js/Composables/useFeatures.js`
- `resources/js/Components/Sidebar.vue`
- `tests/Feature/FeatureAccessEnforcementTest.php`
- `tests/Concerns/SetsCompanyContext.php`
- `tests/Feature/CompanyContextTest.php`
- `tests/Feature/PropertyMasterDataIsolationTest.php`
- `tests/Feature/MasterDataTest.php`
- `STEP_4_2_FEATURE_ACCESS_ENFORCEMENT_REPORT.md`

Tidak ada migration, schema, model entitlement, seeder production, atau permission definition baru pada STEP 4.2.

## 12. Known Limitations

- Frontend production build perlu diulang pada Node.js minimal 20.19 (atau versi Node yang didukung tooling project).
- Activity Log belum memiliki feature key tersendiri dalam registry STEP 4.1 sehingga tetap mengandalkan Company Context dan permission existing.
- Platform Plan/Feature management route dan UI belum tersedia; karena itu test platform management hanya memverifikasi platform route tetap tidak terkena company feature gate.
- Belum ada cache entitlement; ini disengaja sampai strategi invalidasi Plan/Override ditentukan.

## 13. Recommended Next Step

Lakukan review route-to-feature matrix dan hasil UX sidebar, lalu lanjutkan tahap terpisah untuk Platform Plan/Company Feature Management UI. Sebelum release frontend, upgrade runtime Node dan jalankan ulang `npm.cmd run build`.
