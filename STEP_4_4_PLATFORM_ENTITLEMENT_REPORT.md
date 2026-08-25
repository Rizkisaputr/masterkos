# STEP 4.4 — Platform Entitlement Administration Report

## 1. Platform Authorization

Platform entitlement administration dipisahkan dari Company business access. Seluruh route memakai `auth` dan permission `manage platform companies`, tanpa `company.context` dan tanpa `feature.access`. Permission hanya disinkronkan ke role platform `superadmin`; Company role owner/admin/staff tidak menerimanya. Platform superadmin tanpa membership Company diarahkan ke Platform Companies setelah login, bukan ke business Dashboard.

## 2. Company List

Halaman `Platform → Companies` menampilkan Company, code, status, owner profile, active plan, jumlah active member, dan jumlah Property. Query memakai eager loading serta `withCount`, pagination 15–25 per page, search name/code/slug/owner, dan filter status/plan.

## 3. Company Detail

Detail Company terdiri dari Company Information, Active Plan, Feature Matrix/Overrides, dan Membership. Relasi plan, plan features, overrides, dependency, membership user, dan property count dimuat tanpa N+1.

## 4. Plan Assignment

Platform admin dapat memilih Plan aktif termasuk Basic/Premium. `company_plan_assignments.company_id` tetap unique dan service memakai `updateOrCreate`, sehingga hanya satu assignment per Company. Perubahan menyimpan start/end date, actor, notes, dan status active dalam transaction. Company suspended/inactive tetap menghasilkan effective feature kosong.

## 5. Feature Matrix

Matrix menampilkan Feature, default Plan, Override, Effective, dan Dependency. Backend membangun matrix dan Vue tidak menghitung dependency/effective entitlement. `EffectiveFeatureService::getEnabledFeaturesFor()` dan `getFeaturesFor()` menjadi API source-of-truth untuk evaluasi Company tertentu tanpa mengubah Current Company session.

## 6. Override Management

Platform admin dapat membuat override ON/OFF dan menghapus override agar kembali mengikuti Plan. Unique key Company/Feature mencegah duplikasi. Semua mutation memakai transaction dan menyimpan actor/reason.

## 7. Dependency Handling

Override ON dievaluasi kembali oleh `EffectiveFeatureService` di dalam transaction. Jika feature tidak efektif akibat dependency, request ditolak dengan validation error Indonesia yang menyebut dependency belum efektif dan transaction di-roll back. Dependency tidak diaktifkan diam-diam.

## 8. Membership Management

Detail menampilkan user, email, membership type, status, default, dan joined date. Platform admin dapat menambah customer/operator, mengubah type, suspend, revoke, reactivate, dan menentukan default. Set-default menonaktifkan default membership lain untuk user yang sama. Revoke mengisi `revoked_at`; active/suspended tidak meninggalkan timestamp revoke.

## 9. Owner

`owner_name` tetap profil/snapshot Company. Owner security berasal dari customer membership dan Company-scoped role; membership tidak pernah memberikan platform superadmin secara otomatis. Company owner tidak memperoleh permission platform baru.

## 10. MasterKos Operator

Operator ditambahkan sebagai `CompanyUser` type `operator` menggunakan akun User sendiri. Tidak ada shared password, impersonation, atau login sebagai Owner. Assignment operator tidak membuat role platform superadmin.

## 11. Permission

Audit menemukan tidak ada permission existing yang tepat. Ditambahkan satu permission baru sesuai boundary: `manage platform companies`. Seeder memakai `syncPermissions` agar hanya platform superadmin memilikinya dan owner secara eksplisit mengecualikannya.

## 12. Routes

Route group `platform` / `platform.`:

- `GET /platform/companies` — `platform.companies.index`
- `GET /platform/companies/{company}` — `platform.companies.show`
- `PUT /platform/companies/{company}/plan`
- `PUT /platform/companies/{company}/feature-override`
- `DELETE /platform/companies/{company}/feature-overrides/{feature}`
- `POST /platform/companies/{company}/memberships`
- `PUT /platform/companies/{company}/memberships/{membership}`

## 13. Validation

Empat Form Request memvalidasi active Plan, active Feature, active/non-deleted User, membership enum, membership status enum, boolean default/override, date ordering, notes, dan reason. Authorization juga diverifikasi ulang pada Form Request. Cross-Company membership route diverifikasi di service dan menghasilkan 404.

## 14. Transactions

Plan assignment, override create/update/remove, membership add/update, default reassignment, suspend, dan revoke berjalan dalam database transaction. Dependency failure membatalkan override sehingga tidak ada partial state.

## 15. UI

UI menggunakan Vue 3 `<script setup>`, Inertia, Tailwind dark mode, Lucide, serta komponen existing `AuthenticatedLayout`, `Card`, `DataTable`, `FormSelect`, dan `Badge`. Sidebar mempunyai group Platform yang bergantung pada platform permission, bukan Company feature. Flash notification dan validation errors memakai pattern Inertia existing.

## 16. Tests

`PlatformEntitlementAdministrationTest` mencakup:

1. Platform admin list/search/filter Company.
2. Detail Company, plan, feature, dan membership.
3. Customer/direct URL platform ditolak.
4. Assign Basic/Premium dan single assignment.
5. Effective features berubah setelah Plan.
6. Override ON/OFF/remove.
7. Dependency validation dan transaction rollback.
8. Suspended/inactive Company tanpa effective feature.
9. Add customer/operator tanpa platform role.
10. Change type, suspend, reactivate/default, revoke.
11. Cross-Company membership ID ditolak.
12. Customer tidak dapat mengelola membership/platform role.
13. Platform login tanpa Company menuju Platform Companies.
14. Platform entitlement tidak membypass business Company Context.

## 17. Regression

- Targeted STEP 4.1–4.4 + auth/context: 41 tests, 442 assertions, PASS sebelum final lifecycle test ditambahkan.
- Targeted platform + auth lifecycle: 17 tests, 241 assertions, PASS.
- Final targeted Platform + feature enforcement boundary: 21 tests, 119 assertions, PASS.
- Final full suite: 176 tests, 1190 assertions, PASS.
- Frontend production build: PASS (2689 modules).
- Runtime HTTP: platform login final `/platform/companies`; Index dan Detail HTTP 200; Jumono memuat 42 feature rows dan membership.
- Permission seeder dijalankan idempotent; tidak ada `migrate:fresh` atau penghapusan demo data.

## 18. Files Changed

- Platform controllers: `app/Http/Controllers/Platform/*`
- Platform Form Requests: `app/Http/Requests/Platform/*`
- `app/Services/PlatformCompanyService.php`
- `app/Services/EffectiveFeatureService.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `app/Providers/AppServiceProvider.php`
- `database/seeders/RolePermissionSeeder.php`
- `routes/web.php`
- `resources/js/Components/Sidebar.vue`
- `resources/js/Pages/Platform/Companies/Index.vue`
- `resources/js/Pages/Platform/Companies/Show.vue`
- `tests/Feature/PlatformEntitlementAdministrationTest.php`
- `STEP_4_4_PLATFORM_ENTITLEMENT_REPORT.md`

## 19. Known Limitations

- STEP 4.4 tidak menyediakan CRUD Plan/Feature registry; scope hanya assignment dan Company override.
- Owner role assignment tetap dikelola oleh Company role administration existing; halaman ini mengelola membership type, bukan role Company.
- Available-user select dibatasi 200 active users; search endpoint khusus dapat ditambahkan bila jumlah akun platform membesar.
- Tidak ada subscription billing, trial, renewal, payment gateway, atau impersonation.
- Build memberi warning runtime Node 20.16 di bawah rekomendasi Vite dan chunk size existing, tetapi build selesai tanpa perubahan dependency.

## 20. Next Step

STOP untuk review STEP 4.4. Jangan melanjutkan subscription billing atau tahap SaaS berikutnya sebelum persetujuan.
