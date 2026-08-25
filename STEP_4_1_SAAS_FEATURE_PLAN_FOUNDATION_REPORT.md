# STEP 4.1 — SaaS Feature & Plan Foundation Report

## 1. Schema

Migration additive `2026_08_23_040000_create_saas_feature_plan_foundation_tables.php` membuat enam tabel baru:

- `features`
- `feature_dependencies`
- `plans`
- `plan_features`
- `company_plan_assignments`
- `company_feature_overrides`

Audit sebelum migration memastikan tidak ada table/model equivalent. Existing `settings` tidak digunakan karena tidak menyediakan relational constraints, dependency graph, atau entitlement audit yang aman.

Constraint utama:

- unique `features.key`
- unique `plans.key`
- unique `(feature_id, depends_on_feature_id)`
- unique `(plan_id, feature_id)`
- unique `company_plan_assignments.company_id`
- unique `(company_id, feature_id)` pada overrides
- seluruh relation menggunakan foreign key dan delete behavior eksplisit

## 2. Feature registry

Registry berisi 43 stable machine-readable keys berdasarkan menu/route yang tersedia: core dashboard; property/master data; tenant/rental; finance; operational; reports/export; dan Company settings.

Key penting meliputi `dashboard`, `properties`, `rooms`, `tenants`, `rental_contracts`, `billing`, `payments`, `deposits`, `expenses`, `meter_readings`, `arrears`, `maintenance`, `inventory`, `announcements`, report leaves, dan `report_exports`.

Tidak dibuat feature untuk subscription, billing SaaS, marketplace, landing page, report yang belum tersedia, atau pemisahan meter listrik/air yang belum memiliki backend terpisah. `bill_categories` tidak didaftarkan karena belum mempunyai menu/resource route existing yang setara.

Feature memakai status enum `active/inactive`; registry record dinonaktifkan, bukan dihapus, setelah digunakan.

## 3. Feature dependencies

Relationship self-referencing tersedia sebagai `dependencies` dan `dependentFeatures`. Contoh yang diimplementasikan:

- `rooms -> properties + buildings + floors + room_types`
- `rental_contracts -> tenants + rooms`
- `payments -> billing + payment_methods`
- `meter_readings -> rooms + tenants`
- `arrears -> billing`
- `room_transfers -> rental_contracts + rooms`
- report leaves mengikuti source module masing-masing

`FeatureDependencyService::addDependency()` menolak self/circular dependency sebelum insert. `EffectiveFeatureService` mengaudit seluruh graph dan melempar `LogicException` jika circular configuration masuk melalui jalur lain.

## 4. Basic plan

Basic adalah data Plan, bukan hard-coded branch pada resolver. Default features:

- Dashboard dan property hierarchy
- Room Types, Facilities, Rooms
- Prospective Tenant, Reservation, Tenant, Tenant Document
- Rental Contract, Check-in/out, Contract Extension, Room Transfer
- Announcement dan Boarding Rules
- Company Profile, Company Users/Roles, Contract Template, Notifications

Finance, Maintenance, Inventory, dan reports tidak menjadi default Basic.

## 5. Premium plan

Premium memuat seluruh Company feature dalam registry yang telah diaudit pada STEP 4. Premium tidak diisi dari semua rows secara implisit oleh resolver; seeder menyinkronkan hanya registry eksplisit saat ini. Penambahan feature baru memerlukan review registry/seeder sebelum masuk Premium.

## 6. Company plan assignment

`CompanyPlanAssignment` menghubungkan Company ke Plan dengan status, `starts_at`, optional `ends_at`, actor, notes, dan timestamps. Unique database constraint pada `company_id` memastikan hanya satu current assignment per Company, termasuk dalam kondisi concurrent write.

Ini bukan subscription record dan tidak menyimpan harga, invoice, renewal, trial, atau gateway.

## 7. Company overrides

`CompanyFeatureOverride` menyimpan boolean `enabled`, reason, dan optional actor. Satu Company hanya memiliki satu row per Feature.

Priority yang diterapkan:

- Plan ON + no override = ON
- Plan OFF + no override = OFF
- override ON = candidate ON
- override OFF = OFF
- candidate ON dengan dependency OFF = tidak effective

## 8. Effective feature service

`EffectiveFeatureService` hanya membaca Company dari `CompanyContext`; tidak menerima arbitrary Company ID dari request. API foundation:

- `hasFeature(string $key): bool`
- `getEnabledFeatures(): Collection<string>`
- `getFeatures(): Collection<Feature>`

Resolver me-refresh Company status untuk menghindari stale status, memvalidasi active assignment/Plan/date, menerapkan overrides, memvalidasi graph, lalu menghapus candidate feature dengan dependency yang tidak efektif.

## 9. Dependency resolution

Resolution deterministic dan fail closed. Dependency pruning dilakukan berulang sampai stabil sehingga dependency transitif juga dihormati. Override `inventory=ON` gagal efektif bila `rooms=OFF`. Circular graph menghasilkan exception eksplisit dan tidak mengalami recursion tanpa protection.

## 10. Seeder

`SaasFeaturePlanSeeder` bersifat idempotent:

- feature memakai `updateOrCreate(key)`
- dependency memakai `sync`
- Plan memakai `updateOrCreate(key)`
- Plan Features memakai `sync`
- Jumono assignment memakai `updateOrCreate(company_id)`

Seeder dijalankan dua kali pada database development tanpa duplicate/constraint error. `DatabaseSeeder` memanggilnya setelah DemoDataSeeder agar Company Jumono sudah tersedia.

## 11. Demo Company

Company code `JUMONO` mendapat current Basic plan assignment berstatus active, start timestamp, tanpa end date dan tanpa feature override tambahan. Existing Kos Melati dan seluruh demo business data tidak dihapus atau diubah.

Feature middleware belum ada pada STEP 4.1, sehingga assignment Basic belum menyembunyikan/menolak existing finance routes sebelum tahap enforcement direview.

## 12. Security

Foundation tidak menggantikan CompanyContext, Spatie Permission, Policy, atau actor-aware Service scope. Resolver Current Company tidak menyediakan public `forCompany($id)` API, sehingga Company-scoped consumer tidak dapat meminta entitlement Company B melalui request ID.

Company suspended/inactive menghasilkan empty effective feature set. Plan/assignment inactive, future start, expired end, inactive feature, missing assignment, dan broken dependency juga fail closed.

Plan/Feature mutation tetap platform concern. Tidak dibuat customer UI/controller/route pada tahap ini.

## 13. Tests

Targeted `SaasFeaturePlanFoundationTest` mencakup:

- create Feature dan unique key
- valid dependency dan circular rejection
- resolver fail loudly pada corrupt circular graph
- Basic/Premium expected features
- current assignment dan duplicate prevention
- Plan ON/OFF tanpa override
- override ON/OFF
- dependency blocking
- suspended/inactive Company
- Current Company isolation terhadap entitlement Company B

Hasil targeted: **9 passed, 26 assertions**.

Full regression: **143 passed, 764 assertions**, termasuk Authentication, CompanyContext, Property, Rental, Finance, Operational, Reporting, dan Final Security tests.

## 14. Migration

`php artisan migrate --force` berhasil dan migration tercatat batch 9. Migration additive dan tidak mengubah migration existing.

Rollback menjatuhkan enam table dalam urutan child-to-parent. Rollback akan menghapus seluruh configuration Plan/Feature dan hanya boleh digunakan sebelum production entitlement data dipakai atau setelah backup/explicit approval.

## 15. Files changed

- `database/migrations/2026_08_23_040000_create_saas_feature_plan_foundation_tables.php`
- `app/Enums/FeatureStatus.php`
- `app/Enums/PlanStatus.php`
- `app/Enums/PlanAssignmentStatus.php`
- `app/Models/Feature.php`
- `app/Models/Plan.php`
- `app/Models/CompanyPlanAssignment.php`
- `app/Models/CompanyFeatureOverride.php`
- `app/Models/Company.php`
- `app/Services/FeatureDependencyService.php`
- `app/Services/EffectiveFeatureService.php`
- `database/seeders/SaasFeaturePlanSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `tests/Feature/SaasFeaturePlanFoundationTest.php`
- `STEP_4_1_SAAS_FEATURE_PLAN_FOUNDATION_REPORT.md`

## 16. Known limitations

- Belum ada feature middleware, route enforcement, sidebar integration, atau platform management UI sesuai batasan STEP 4.1.
- Assignment table menyimpan satu current assignment; plan history mengandalkan activity log sampai subscription/history architecture dibuat.
- Time-bounded Company override belum diterapkan; schema STEP 4.1 hanya boolean override tanpa effective dates.
- `report_exports` sementara bergantung pada occupancy report karena generic dependency rule `any` belum diimplementasikan.
- Feature/Plan write operations belum mempunyai platform controller/policy karena UI/API management belum termasuk scope.
- Plan inactive dan assignment date behavior diimplementasikan resolver tetapi belum mempunyai dedicated UI workflow.
- Feature registry tidak menggunakan SoftDeletes; deactivate-only adalah lifecycle yang dipilih untuk menjaga stable key references.

## 17. Next step

Review registry, Basic/Premium composition, dan dependency graph. Tahap berikutnya yang direkomendasikan adalah backend feature enforcement: platform-authorized entitlement mutation service/policy, `feature.access` middleware, dan route-to-feature mapping—tanpa mengubah Company isolation atau permission architecture.
