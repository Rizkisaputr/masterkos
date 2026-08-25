# STEP TENANT 2 — Tenant Portal Foundation Report

Tanggal: 24 Agustus 2026  
Branch: `feature/security-authorization`  
Status: selesai, belum commit/push

## 1. Pre-implementation audit

Audit source terbaru mengonfirmasi:

- `tenants.user_id` nullable dan unique serta relasi `Tenant -> User` sudah ada.
- `tenants.company_id` wajib dan merupakan ownership root Tenant.
- `company_users` adalah membership operator/admin dan tidak digunakan oleh foundation portal.
- Company context existing bergantung pada membership, sehingga tidak digunakan untuk resolve tenant.
- Spatie Teams aktif dengan team key `company_id` dan platform team ID `0`.
- Role legacy `tenant` berisi permission admin dan memerlukan remediation.
- feature Plan/Override dan `EffectiveFeatureService::getEnabledFeaturesFor()` dapat dipakai tanpa implicit session Company.
- login existing sebelumnya langsung me-resolve Company; branching diperbarui dengan tetap mempertahankan prioritas platform dan membership Company.
- `EnsureActiveUser` tetap menjadi global web middleware.
- model Contract/Bill/Payment/Document/Maintenance/Announcement memiliki ownership path ke Tenant dan/atau Company yang dapat dipakai untuk self scope.

Working tree sudah memiliki banyak perubahan/untracked dari tahap sebelumnya sebelum STEP ini. Perubahan tersebut dipertahankan dan tidak di-reset. Branch awal `feature/security-authorization`.

## 2. Company timezone

- Ditambahkan `companies.timezone` melalui migration baru.
- Default database adalah `Asia/Jakarta`, termasuk untuk Company existing Jumono dan Budi.
- `Company` fillable dan factory mendukung timezone.
- create Company memvalidasi identifier terhadap `DateTimeZone::listIdentifiers()`.
- Business timezone tidak mengambil timezone server.

## 3. Historical move-in

- Enum `HistoricalMoveInDatePrecision`: `actual`, `estimated`, `unknown`.
- Field Tenant: nullable `historical_move_in_date` dan precision default `unknown`.
- Form Request create/update menegakkan:
  - unknown -> tanggal dilarang/harus null;
  - actual/estimated -> tanggal wajib.
- Tidak ada `start_date` kontrak yang diubah atau tanggal historis yang direkayasa.

## 4. Portal access state

- Enum `PortalAccessStatus`: `pending`, `active`, `deactivated`.
- Field Tenant: `portal_access_status`, `portal_activated_at`, `portal_deactivated_at`.
- Default data existing adalah `pending`; aktivasi harus eksplisit.
- `users.is_active` tetap diperiksa, tetapi bukan satu-satunya portal gate.

## 5. Billing schedule foundation

Migration baru menambahkan field nullable ke `rental_contracts`:

- `billing_anchor_date`;
- `billing_interval_months`;
- `next_due_date` (indexed).

Schema mendukung interval 1/3/6/12 bulan serta N months. Tidak ada backfill spekulatif. Command audit melaporkan contract yang masih membutuhkan input onboarding.

## 6. Feature tenant_portal

- Registry key: `tenant_portal`.
- Module: `tenant_access`.
- Dependencies: tenants, rental contracts, rooms, announcements, notifications.
- Premium ON karena Premium menyinkronkan seluruh registry.
- Basic OFF karena key tidak masuk daftar Basic.
- Company override existing tetap bekerja untuk Basic + ON maupun Premium + OFF.
- Tidak ada child feature pada V1.
- Data migration idempotent memastikan feature tersedia saat deployment `migrate`, tanpa mengandalkan eksekusi DatabaseSeeder terpisah.

## 7. Portal permissions

Locked permission set:

```text
tenant.dashboard
tenant.profile.view
tenant.room.view
tenant.contract.view
tenant.bill.view
tenant.payment.view
tenant.announcement.view
tenant.maintenance.view
tenant.maintenance.create
tenant.document.view
tenant.notification.view
```

Tidak dibuat `tenant.deposit.view`. Permission portal terpisah dari permission CRUD admin.

## 8. Legacy Tenant role remediation

- `TenantPortalPermissions` menjadi satu source of truth locked V1.
- Seeder idempotent mengubah global legacy role `tenant` agar hanya memiliki permission approved `tenant.*`.
- Untuk setiap Company dibuat/sinkronkan team role `tenant` yang hanya memiliki permission portal.
- Role owner/admin/operator lain tidak diubah oleh remediation.
- Assignment akun portal menggunakan team Company tenant, tanpa membuat `company_users`.

## 9. TenantPortalContext

Service scoped baru:

- resolve Tenant hanya dari `tenants.user_id = authenticated user id`;
- derive Company melalui relation Tenant;
- validasi `portal_access_status = active`;
- validasi Company active;
- validasi effective feature `tenant_portal` melalui Company eksplisit;
- expose `currentTenant()` dan `currentCompany()`;
- set Spatie team ke Company tenant;
- clear state dan reset team ke platform ID `0`.

Service tidak menerima `tenant_id`, tidak membaca Company selector, dan tidak memakai `company_users`.

## 10. Middleware

Alias `tenant.portal.context` ditambahkan. Middleware melakukan resolve sebelum permission middleware dan selalu cleanup pada blok `finally`.

Flow route: global active-user -> auth -> verified -> tenant portal context -> `tenant.dashboard` permission -> controller -> cleanup.

Middleware hanya dipasang pada group `/saya`, sehingga admin/platform routes tidak terpengaruh.

## 11. Route foundation

Ditambahkan satu route:

```text
GET /saya -> tenant-portal.dashboard
```

Controller dan Blade placeholder terpisah dari admin dashboard. Belum ada dashboard lengkap atau halaman portal lain.

## 12. Login redirect

Prioritas setelah autentikasi:

1. Platform Super Admin -> platform flow existing;
2. active Company membership -> admin dashboard existing dan CompanyContext existing;
3. linked eligible Tenant -> `/saya` tanpa Company selector;
4. user tanpa konteks valid -> fallback boundary existing.

Logout tetap membersihkan CompanyContext/session dan bekerja normal untuk Tenant. Regression expectation lama yang masih mengharapkan superadmin menuju dashboard Company diperbarui agar sesuai platform flow yang sudah menjadi behavior existing terbaru.

## 13. Self ownership

- Ditambahkan portal-specific policy method `viewPortal` pada Tenant, RentalContract, Bill, Payment, TenantDocument, MaintenanceRequest, dan Announcement.
- `TenantPortalRecordService` menyediakan lookup Contract/Bill/Payment/Document/Maintenance melalui relation current Tenant.
- Tidak ada portal lookup menggunakan unscoped `Model::findOrFail($id)`.
- Bill/Payment policy juga memeriksa consistency ownership turunan.
- Announcement policy memeriksa Company dan target all/property/building/floor/room/tenant terhadap kontrak aktif.
- Record Tenant B melalui context Tenant A menghasilkan not found/deny.

## 14. Account link foundation

`TenantPortalAccountService::linkAndActivate()` menyediakan foundation tanpa UI:

- Tenant harus berasal dari current Company admin;
- Company active dan feature efektif harus tersedia;
- User harus aktif dan belum linked ke Tenant lain;
- permission template harus lengkap;
- team role Tenant aman dibuat/sinkronkan dan di-assign;
- link, activation state, dan timestamp dilakukan dalam transaction dengan row lock;
- event `portal_account_linked` dicatat ke activity log;
- tidak membuat Company membership dan tidak menangani/menampilkan password.

## 15. Existing data handling

Migration memberi nilai jujur:

- historical precision existing: `unknown`;
- historical date: null;
- portal access: `pending`;
- billing schedule: seluruh field baru nullable.

Command read-only baru: `php artisan tenant-portal:audit-onboarding` dengan optional `--company=`.

Hasil database existing setelah migration:

| Company | Timezone | Historical unknown | Tenant dengan contract schedule unresolved |
|---|---|---:|---:|
| Jumono | Asia/Jakarta | 5 | 5 |
| Budi | Asia/Jakarta | 1 | 1 |

Tidak ada tanggal atau `next_due_date` yang ditebak.

## 16. Deposit exclusion

- Tidak ada permission `tenant.deposit.view`.
- Tidak ada route, menu, dashboard data, policy portal, atau feature child Deposit.
- Modul Deposit Admin existing tidak dihapus atau diubah oleh STEP ini.

## 17. Security tests

Targeted suite `TenantPortalFoundationTest` mencakup:

- linked/unlinked Tenant/User;
- access state pending/active/deactivated;
- inactive User dan suspended Company;
- Premium, Basic, serta override ON/OFF;
- tenant tanpa `company_users`;
- locked role tanpa admin/Deposit permission;
- tenant login/logout dan direct admin URL;
- owner/operator/platform redirect regression;
- direct Tenant B document isolation;
- historical metadata validation;
- timezone default/validation;
- transactional account linking dan activity log.

Hasil: **13 passed, 61 assertions**.

## 18. Regression

Perintah yang dijalankan:

```text
php artisan optimize:clear
php artisan migrate --force
php artisan tenant-portal:audit-onboarding
php artisan test tests/Feature/TenantPortalFoundationTest.php
php artisan test --compact
```

Hasil akhir full suite: **208 passed, 1548 assertions** dalam 118.52 detik.

Eksekusi full suite pertama mencapai timeout tool 120 detik dan menampilkan tiga assertion lama yang perlu diselaraskan (dua platform redirect lama serta hardcoded feature count). Assertion diperbaiki; rerun dengan timeout memadai lulus seluruhnya.

Production build sempat dicoba ketika placeholder masih berupa Vue. Environment menolak karena Node 20.16 lebih rendah dari minimum Vite 20.19 dan `esbuild spawn EPERM`. Placeholder kemudian dipindahkan menjadi Blade server-rendered dan file Vue dihapus; hasil akhir tidak menambah/mengubah bundle JavaScript, sehingga build frontend tidak diperlukan untuk final implementation ini.

## 19. Files changed

Foundation utama:

- `app/Enums/HistoricalMoveInDatePrecision.php`
- `app/Enums/PortalAccessStatus.php`
- `app/Models/Company.php`
- `app/Models/Tenant.php`
- `app/Models/User.php`
- `app/Models/RentalContract.php`
- `app/Services/TenantPortalContext.php`
- `app/Services/TenantPortalAccountService.php`
- `app/Services/TenantPortalRecordService.php`
- `app/Support/TenantPortalPermissions.php`
- `app/Http/Middleware/RequireTenantPortalContext.php`
- `app/Http/Controllers/TenantPortal/DashboardController.php`
- `app/Console/Commands/AuditTenantPortalOnboarding.php`
- `resources/views/tenant-portal/foundation.blade.php`
- `bootstrap/app.php`
- `routes/web.php`

Validation/seed/factory:

- `app/Http/Requests/Platform/StoreCompanyRequest.php`
- `app/Http/Requests/Tenant/StoreTenantRequest.php`
- `app/Http/Requests/Tenant/UpdateTenantRequest.php`
- `database/seeders/RolePermissionSeeder.php`
- `database/seeders/SaasFeaturePlanSeeder.php`
- `database/seeders/TenantPortalRoleSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `database/factories/CompanyFactory.php`
- `database/factories/TenantFactory.php`

Authorization/login:

- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Providers/AppServiceProvider.php`
- `app/Policies/TenantPolicy.php`
- `app/Policies/RentalContractPolicy.php`
- `app/Policies/BillPolicy.php`
- `app/Policies/PaymentPolicy.php`
- `app/Policies/TenantDocumentPolicy.php`
- `app/Policies/MaintenanceRequestPolicy.php`
- `app/Policies/AnnouncementPolicy.php`

Tests/report:

- `tests/Feature/TenantPortalFoundationTest.php`
- `tests/Feature/CompanyContextTest.php`
- `tests/Feature/CompanyFoundationTest.php`
- `tests/Feature/SaasAcceptanceTest.php`
- `STEP_TENANT_2_PORTAL_FOUNDATION_REPORT.md`

## 20. Migration files

- `2026_08_24_010000_add_timezone_to_companies_table.php`
- `2026_08_24_020000_add_portal_foundation_to_tenants_table.php`
- `2026_08_24_030000_add_billing_schedule_to_rental_contracts_table.php`
- `2026_08_24_040000_seed_tenant_portal_access_foundation.php`

Keempat migration berstatus `Ran` pada database existing. Tidak ada existing migration yang diubah.

## 21. Known limitations

- `/saya` masih placeholder foundation, bukan dashboard Portal lengkap.
- Belum ada UI admin untuk link/deactivate/resend account; service linking sudah tersedia.
- Belum ada billing calculator, bill generation multi-cycle, reminder event, scheduler, atau notification tenant.
- Existing contract schedule unresolved membutuhkan input onboarding manual.
- Historical rule ditegakkan melalui Form Request/domain workflow; bulk/import masa depan wajib memakai validator/service yang sama.
- V1 masih mempertahankan constraint satu User ke maksimal satu Tenant.
- Tidak ada edit profile, payment gateway, WhatsApp, atau Deposit portal.
- Environment Node lokal perlu upgrade sebelum tahap yang benar-benar mengubah frontend SPA memerlukan production build.

## 22. Next recommended step

Review foundation dan data audit terlebih dahulu. Setelah disetujui, langkah berikut yang disarankan adalah Tenant Portal read-model/UI V1 secara bertahap, dimulai dari layout mobile-first dan dashboard personal, kemudian contract/bill/payment/document/announcement serta maintenance create. Billing calculator dan reminder idempotent sebaiknya menjadi step terpisah setelah schedule unresolved dilengkapi.

---

Implementasi berhenti pada foundation STEP TENANT 2. Tidak ada commit atau push.
