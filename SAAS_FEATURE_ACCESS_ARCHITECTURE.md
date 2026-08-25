# MasterKos — SaaS Feature Access Architecture

> Status: STEP 4 design only. Dokumen ini tidak mengimplementasikan migration, model, middleware, route, permission, UI, billing, atau subscription.
>
> Baseline: Company isolation dan security hardening STEP 3C.1–3C.3F, Laravel 13, Spatie Permission Teams dengan `company_id`, serta explicit `CompanyContext`.

## Executive decision

MasterKos menggunakan entitlement berlapis dan tidak mencampur Feature dengan Role/Permission:

```text
Plan
  -> Default Features
  -> Company Feature Override (enable/disable)
  -> Dependency validation and closure
  -> Effective Features for Current Company
  -> Menu visibility
  -> Backend feature middleware
  -> Spatie permission
  -> Policy / record ownership
```

Keputusan inti:

1. Feature menjawab apakah Company membeli/memiliki modul.
2. Permission menjawab aksi apa yang boleh dilakukan user dalam Company tersebut.
3. Role adalah kumpulan permission, bukan paket produk.
4. Membership menentukan Company yang dapat dimasuki user.
5. Company override mempunyai prioritas lebih tinggi daripada default Plan, tetapi tidak boleh menghasilkan dependency yang invalid.
6. Semua business route tetap membutuhkan explicit Company Context. Platform superadmin tidak memperoleh implicit all-company feature access.
7. Feature registry menggunakan key stabil dan extensible; Plan Basic/Premium hanyalah data awal, bukan hard-coded branch.

## 1. Business model

MasterKos adalah satu platform multi-Company. Setiap Company memiliki satu Plan aktif secara administratif, feature default dari Plan, dan optional override khusus.

Contoh evaluasi:

| Company | Plan | Override | Effective result |
|---|---|---|---|
| Jumono | Basic | `inventory = enabled` | Basic + Inventory beserta dependency wajib |
| Company B | Premium | tidak ada | Semua feature Premium |
| Company C | Basic | `maintenance = enabled`, `inventory = enabled` | Basic + Maintenance + Inventory |
| Company D | Premium | `advanced_reports = disabled` | Premium tanpa advanced reports dan dependent descendants |

Feature override adalah kontrak entitlement khusus Company, bukan pemberian permission kepada user tertentu.

## 2. Company model

`companies` tetap tenant root. Existing status `active`, `suspended`, dan `inactive` adalah hard gate:

- `active`: entitlement dapat dievaluasi.
- `suspended`: seluruh Company feature dianggap tidak efektif; hanya platform lifecycle/support pages yang boleh tersedia.
- `inactive`: seluruh Company feature dianggap tidak efektif dan Company tidak dapat menjadi Current Company untuk business operation.

Plan inactive tidak langsung menghapus data atau permission. Resolver menolak entitlement dari Plan inactive sampai platform admin mengganti/mengaktifkan Plan.

Company isolation selalu berlaku sebelum feature evaluation. Mengetahui feature key atau mengaktifkan override tidak pernah memberikan akses ke record Company lain.

## 3. User membership

Identity tetap global:

```text
User * -> CompanyUser * -> Company
```

Tidak boleh menambahkan single `company_id` pada `users`. Active `company_users` membership adalah syarat memasuki Company. Existing `membership_type`:

- `customer`: owner/admin/staff dari pihak customer; capability tetap ditentukan role Company.
- `operator`: staf MasterKos yang secara eksplisit ditugaskan ke Company; bukan superadmin dan tidak otomatis mendapat permission.

Satu user dapat menjadi owner di Company A, staff di Company B, dan operator di Company C dengan assignment role Spatie yang berbeda per team/company.

## 4. Owner

Owner adalah active customer membership dengan Company role `owner`. Owner:

- hanya dapat memilih Company tempat ia memiliki active membership;
- hanya mendapat permission role pada team Company tersebut;
- tetap dibatasi effective features Company;
- tidak dapat mengubah Plan atau feature override kecuali kelak diberikan platform capability khusus, yang tidak direkomendasikan untuk fase awal;
- tidak dianggap platform administrator.

Ownership bisnis tidak ditentukan oleh `companies.owner_name`; field tersebut hanya profil/snapshot.

## 5. MasterKos Operator

MasterKos Operator memakai akun sendiri dan active membership `membership_type=operator` pada setiap Company assignment. Tidak ada password sharing, login-as-owner, atau impersonation.

Operator mengikuti:

1. Company status;
2. feature entitlement Company;
3. Company-scoped Spatie role/permissions;
4. Policy dan record ownership.

Operator dapat mempunyai permission lebih luas daripada staff customer, tetapi tidak dapat memakai modul yang tidak dimiliki Company. Revocation membership langsung menghilangkan akses tanpa mengubah akun owner.

## 6. Platform Super Admin

Platform superadmin berada pada platform team ID `0`, terpisah dari Company role assignment. Tanggung jawab platform:

- CRUD Company dan lifecycle status;
- CRUD Plan dan Plan Features;
- mengatur Plan aktif Company;
- mengatur Company Feature Override;
- mengatur membership/operator assignment;
- melihat audit entitlement.

Untuk business data, superadmin wajib memilih explicit Company Context. Urutan feature/permission/policy tetap dijalankan. Platform capability mengizinkan pengelolaan entitlement, bukan implicit query lintas Company.

## 7. Feature Registry

Registry menggunakan feature per business capability/menu yang cukup granular untuk customization. Parent group hanya organisasi UI; entitlement ditempel pada leaf feature. `dashboard` adalah leaf mandiri. Registry tidak menggantikan routes atau permissions.

### Company features

| Key | Nama | Group | Dependency langsung | Permission gate utama |
|---|---|---|---|---|
| `dashboard` | Dashboard | core | `properties`, `rooms` | authenticated + Company context |
| `properties` | Properti/Lokasi Kos | master | — | `view properties` |
| `buildings` | Bangunan | master | `properties` | `view buildings` |
| `floors` | Lantai | master | `buildings` | `view floors` |
| `room_types` | Tipe Kamar | master | `properties` | `view room types` |
| `facilities` | Fasilitas | master | `properties` | `view facilities` |
| `rooms` | Kamar | master | `properties`, `buildings`, `floors`, `room_types` | `view rooms` |
| `prospective_tenants` | Calon Penghuni | tenant | `properties` | `view prospective tenants` |
| `reservations` | Reservasi | rental | `prospective_tenants`, `rooms` | `view reservations` |
| `tenants` | Data Penghuni | tenant | `properties`, `rooms` | `view tenants` |
| `tenant_documents` | Dokumen Penghuni | tenant | `tenants` | `view tenant documents` |
| `rental_contracts` | Kontrak | rental | `tenants`, `rooms` | `view contracts` |
| `check_ins` | Check-in | rental | `rental_contracts` | `view check-ins` |
| `check_outs` | Check-out | rental | `check_ins`, `rental_contracts` | `view check-outs` |
| `contract_extensions` | Perpanjangan Sewa | rental | `rental_contracts` | `view contract extensions` |
| `room_transfers` | Pindah Kamar | rental | `rental_contracts`, `rooms` | `view room transfers` |
| `bill_categories` | Kategori Tagihan | finance-master | `billing` | `view bill categories` |
| `payment_methods` | Metode Pembayaran | finance-master | `payments` | `view payment methods` |
| `expense_categories` | Kategori Pengeluaran | finance-master | `expenses` | `view expense categories` |
| `billing` | Tagihan | finance | `rental_contracts`, `bill_categories` | `view bills` |
| `payments` | Pembayaran | finance | `billing`, `payment_methods` | `view payments` |
| `deposits` | Deposit | finance | `rental_contracts`, `payment_methods` | `view deposits` |
| `expenses` | Pengeluaran | finance | `properties`, `expense_categories`, `payment_methods` | `view expenses` |
| `meter_readings` | Meter Listrik & Air | finance | `rooms`, `tenants` | `view meter readings` |
| `arrears` | Tunggakan | finance | `billing` | `view bills` (existing route) |
| `maintenance` | Perawatan | operational | `properties`, `rooms` | `view maintenance` |
| `inventory` | Inventaris | operational | `properties`, `rooms` | `view inventories` |
| `announcements` | Pengumuman | operational | `properties` | `view announcements` |
| `boarding_rules` | Peraturan Kos | operational | `properties` | `view boarding rules` |
| `occupancy_reports` | Tingkat Hunian | reports | `rooms` | `view reports` |
| `tenant_reports` | Laporan Penghuni | reports | `tenants` | `view reports` |
| `financial_reports` | Laporan Keuangan/Laba Rugi | reports | `billing`, `payments`, `expenses` | `view reports` |
| `payment_reports` | Laporan Pembayaran | reports | `payments` | `view reports` |
| `maintenance_reports` | Laporan Perawatan | reports | `maintenance` | `view reports` |
| `inventory_reports` | Laporan Inventaris | reports | `inventory` | `view reports` |
| `report_exports` | Export Excel/PDF | reports | minimal satu report aktif | `export reports` |
| `company_profile` | Profil Bisnis | settings | — | `edit settings` |
| `company_users` | Pengguna Company | settings | — | `view users` |
| `company_roles` | Role & Permission Company | settings | `company_users` | `view roles` |
| `payment_accounts` | Rekening Pembayaran | settings | `payments` | `edit settings` |
| `contract_templates` | Template Kontrak | settings | `rental_contracts` | `edit settings` |
| `late_fee_settings` | Pengaturan Denda | settings | `billing`, `arrears` | `edit settings` |
| `notifications` | Notifikasi | settings | — | `view notifications` |

### Platform-only capabilities

Feature berikut tidak menjadi entitlement Company dan tidak masuk Plan customer:

| Key konseptual | Status | Alasan |
|---|---|---|
| `platform_companies` | platform-only | lifecycle seluruh Company |
| `platform_plans` | platform-only | konfigurasi produk |
| `platform_features` | platform-only | registry/dependency |
| `platform_entitlements` | platform-only | plan assignment dan override |
| `platform_memberships` | platform-only | operator/customer assignment lintas Company |
| `platform_audit` | platform-only | audit platform |

`activity_logs` existing belum memiliki formal Company ownership. Sampai ownership-nya diselesaikan, jangan menjadikannya customer Plan feature; perlakukan sebagai protected legacy/platform capability atau lakukan fase isolation tersendiri lebih dahulu.

### Existing menu gaps

- Sidebar menggabungkan Meter Listrik dan Air dalam satu route/model `meter-readings`; registry awal memakai satu key `meter_readings`. Pemisahan `electricity_meter`/`water_meter` baru dilakukan jika backend routes benar-benar dipisah.
- Tidak ada existing contract report atau expense report page terpisah; jangan mendaftarkan menu yang belum ada. Dependency architecture sudah memungkinkan key baru nanti.
- Kategori Tagihan ada pada permission/schema tetapi belum tampil di sidebar/resource route yang setara; registry boleh menyimpan key disabled/non-navigable sampai endpoint existing diaudit.

## 8. Feature dependency

Dependency adalah directed acyclic graph (DAG). Aktivasi feature hanya valid jika semua dependency transitif efektif.

Aturan:

1. Enable child dengan dependency OFF harus ditolak dengan daftar dependency, atau platform UI menawarkan enable dependency secara eksplisit dalam satu transaction.
2. Disable parent yang masih dibutuhkan child efektif harus ditolak, atau platform UI menawarkan cascade-disable descendants secara eksplisit.
3. Resolver tidak boleh diam-diam mengaktifkan dependency yang secara eksplisit di-disable Company; konflik menghasilkan configuration error/fail closed.
4. Circular dependency ditolak saat registry mutation.
5. Plan validation menggunakan aturan yang sama sebelum Plan dapat berstatus active.
6. `report_exports` memerlukan setidaknya satu report leaf efektif; ini dependency rule bertipe `any`, sedangkan dependency lain default `all`.

Dependency bukan ownership relation. Misalnya `payments -> billing` tidak mengubah `Payment -> Bill -> Property -> Company` security chain.

## 9. Plan

Plan adalah template entitlement reusable, bukan subscription/billing record. Minimal seed data kelak: Basic dan Premium. Tidak ada enum atau conditional `if ($plan === 'basic')` pada application code.

Plan fields yang direkomendasikan:

- stable `code` (`basic`, `premium`);
- display `name` dan description;
- `status` active/inactive;
- `sort_order` untuk UI;
- timestamps dan soft delete.

Plan inactive tidak dapat dipilih untuk assignment baru. Existing Company pada inactive Plan harus fail closed dan masuk operational remediation queue, bukan otomatis pindah Plan.

## 10. Plan Features

`plan_features` adalah default allow-list Plan. Absennya row berarti feature default OFF. Hanya effective leaf features yang perlu disimpan; group UI tidak perlu row.

Plan activation wajib memvalidasi dependency closure. Jika Premium memuat `payments`, maka `billing`, `rental_contracts`, dan dependencies transitif wajib termasuk dalam Plan atau tersedia melalui rule yang tervalidasi. Plan tidak menyimpan permission.

## 11. Company Feature Override

Override bersifat tri-state secara konseptual:

- tidak ada row: inherit Plan;
- `enabled`: force ON;
- `disabled`: force OFF.

Row menyimpan actor/reason agar entitlement khusus dapat diaudit. Override bukan per-user dan bukan replacement role.

Priority:

| Plan | Override | Candidate result |
|---:|---|---:|
| ON | none | ON |
| OFF | none | OFF |
| ON | enabled | ON |
| OFF | enabled | ON |
| ON | disabled | OFF |
| OFF | disabled | OFF |

Candidate result kemudian melewati dependency validation. Jika parent disabled tetapi child enabled, konfigurasi invalid dan akses child fail closed sampai diperbaiki.

## 12. Effective Feature calculation

Recommended `EffectiveFeatureService` algorithm:

```text
require authenticated actor
require Current Company
require active membership (or explicit platform support assignment)
require Company.status == active
require assigned Plan.status == active

defaults = plan_features
candidate = defaults
apply company overrides (disabled removes, enabled adds)
validate dependency graph and configuration consistency
return immutable set of effective feature keys
```

Fail-closed cases: missing Plan assignment, inactive Plan, invalid dependency, unknown feature key, suspended/inactive Company, or stale context.

Caching may dilakukan per `company_id` dengan version/cache key yang berubah saat Plan, Plan Feature, dependency, Company status, atau override berubah. Cache tidak boleh hanya berdasarkan user karena user dapat switch Company.

## 13. Feature vs Permission

Feature gate dan permission gate selalu AND:

```text
effectiveFeature('inventory')
AND user.can('view inventories') in Current Company team
AND InventoryPolicy::view(record)
```

Contoh matrix Finance:

| Feature | Permissions yang dapat menjadi efektif |
|---|---|
| `billing` | create/edit/delete/view/generate bills |
| `payments` | create/edit/delete/view/verify payments |
| `deposits` | create/edit/delete/view/refund deposits |
| `expenses` | create/edit/delete/view/approve expenses |
| `meter_readings` | create/edit/delete/view meter readings |
| `arrears` | existing `view bills`; permission khusus arrears direkomendasikan saat action bertambah |

Ketika feature OFF, permission definition dan role assignment tetap tersimpan tetapi tidak efektif untuk route/action feature tersebut. Mengaktifkan kembali feature tidak perlu membangun ulang role.

## 14. Menu visibility

Backend membagikan `effective_features` Current Company melalui Inertia shared props. Sidebar item memiliki `feature` dan `permission`; visible jika keduanya terpenuhi. Parent group visible jika minimal satu child visible.

Menu hiding adalah UX, bukan security. Direct URL, Inertia visit, POST, export, download, dan API lookup tetap diperiksa backend. Switching Company harus mengganti effective feature set dan merender ulang menu; frontend tidak boleh mempertahankan entitlement Company lama.

Platform navigation memakai platform permission/context terpisah dan tidak dicampur ke Company sidebar.

## 15. Backend enforcement

Rancang middleware alias, misalnya `feature.access`, dengan parameter stable key:

```php
Route::middleware([
    'auth',
    'company.context',
    'feature.access:inventory',
    'permission:view inventories',
]);
```

Middleware hanya memeriksa entitlement Current Company dan tidak menggantikan permission/policy. Gunakan HTTP 403 untuk authenticated actor yang Company-nya tidak memiliki feature. Unknown key dan invalid configuration juga fail closed serta dicatat.

Custom actions memakai feature yang sama dengan aggregate root: `payments.verify` membutuhkan `payments`; `deposits.refund` membutuhkan `deposits`; document download membutuhkan `tenant_documents`; report export membutuhkan report leaf terkait plus `report_exports`.

Service tetap company-scoped walaupun route sudah feature-gated. Console/job yang memproses seluruh Company mengiterasi Company aktif dan memanggil resolver dengan explicit Company, bukan HTTP session.

## 16. Authorization flow

Urutan wajib:

```text
Authentication / active user
  -> active Company membership
  -> server-validated Current Company
  -> Company active status
  -> active Plan + Effective Feature
  -> Company-team Spatie permission
  -> Policy / record ownership
  -> actor-aware Service scope
```

Platform entitlement administration memakai flow berbeda:

```text
Authentication / active user
  -> platform role/permission (team 0)
  -> platform policy
  -> audited Plan/Feature/Company mutation
```

Memiliki platform permission tidak melewati explicit Company Context untuk business routes.

## 17. Database proposal

Audit menemukan tidak ada equivalent Plan/Feature tables. Existing `settings` adalah global key/value group dan tidak cocok untuk relational entitlement, dependency, uniqueness, atau audit. Jangan menyimpan feature list sebagai JSON settings.

### `features`

| Column | Design |
|---|---|
| `id` | bigint PK |
| `key` | varchar, immutable unique business key |
| `name` | display name |
| `group` | indexed module/group key |
| `scope` | enum/string: `company`, `platform` |
| `description` | nullable text |
| `is_active` | boolean default true |
| `sort_order` | unsigned integer |
| timestamps | audit |

Feature registry sebaiknya soft-delete atau, lebih aman, deactivate-only setelah direferensikan. Key tidak boleh dipakai ulang dengan makna berbeda.

### `feature_dependencies`

| Column | Design |
|---|---|
| `id` | bigint PK |
| `feature_id` | FK features, restrict delete |
| `depends_on_feature_id` | FK features, restrict delete |
| `rule` | `all` default; `any` untuk group khusus |
| timestamps | audit |

Constraints: unique `(feature_id, depends_on_feature_id)`, check feature berbeda dari dependency, cycle divalidasi service.

### `plans`

| Column | Design |
|---|---|
| `id` | bigint PK |
| `code` | immutable unique varchar |
| `name` | display name |
| `description` | nullable text |
| `status` | `active` / `inactive`, indexed |
| `sort_order` | unsigned integer |
| timestamps + soft deletes | lifecycle |

Harga/currency/billing interval tidak ditambahkan pada tahap feature architecture.

### `plan_features`

| Column | Design |
|---|---|
| `id` | bigint PK |
| `plan_id` | FK plans, cascade/restrict sesuai deletion policy |
| `feature_id` | FK features, restrict delete |
| timestamps | audit |

Unique `(plan_id, feature_id)`. Tidak perlu boolean enabled; row berarti default ON.

### `company_plan_assignments`

| Column | Design |
|---|---|
| `id` | bigint PK |
| `company_id` | FK companies, unique untuk current assignment |
| `plan_id` | FK plans, restrict delete |
| `assigned_by` | nullable FK users, null on delete |
| `assigned_at` | timestamp |
| `notes` | nullable text |
| timestamps | audit |

Table ini menyimpan current administrative assignment, bukan subscription atau invoice. Riwayat perubahan ditulis ke activity/audit log. Alternatif `companies.plan_id` ditolak karena assignment metadata/audit akan hilang dan Company aggregate menjadi terlalu terikat pada produk Plan.

### `company_feature_overrides`

| Column | Design |
|---|---|
| `id` | bigint PK |
| `company_id` | FK companies, cascade/restrict sesuai Company retention |
| `feature_id` | FK features, restrict delete |
| `state` | enum/string `enabled` / `disabled` |
| `reason` | nullable text |
| `set_by` | nullable FK users, null on delete |
| `effective_from` | nullable timestamp |
| `effective_until` | nullable timestamp, future-ready |
| timestamps + soft deletes | lifecycle/audit |

Unique active logical key `(company_id, feature_id)`. Jika soft deletes dipakai, MySQL uniqueness perlu desain khusus (misalnya row di-update/restore, bukan membuat duplikat history). Fase implementasi harus memilih satu strategy dan menulis concurrency test.

Tidak diperlukan `company_id` pada `plan_features`; Plan adalah platform template. Tidak diperlukan `user_features`; user access tetap Role/Permission.

## 18. Role architecture

Existing Spatie Teams tetap digunakan:

- permission definitions global;
- platform `superadmin` pada team ID `0`;
- Company role assignment dievaluasi dengan team `company_id`;
- active `CompanyUser` tetap authoritative membership;
- `membership_type` customer/operator adalah provenance, bukan permission bundle.

Role templates existing (`owner`, `admin`, `branch_manager`, `staff`, `tenant`) perlu audit implementasi lanjutan karena seed saat ini membuat definitions dengan `company_id = null`. Jangan membuat role engine kedua. Fase implementation harus menetapkan secara eksplisit apakah global role templates di-clone menjadi Company roles saat onboarding atau digunakan sebagai protected templates untuk assignment per team, lalu menguji tidak ada mutation lintas Company.

Feature management membutuhkan permission platform baru pada fase implementation, misalnya `view/manage platform plans`, `view/manage platform features`, `manage company entitlements`, dan `manage company memberships`. Permission ini hanya diberikan ke platform roles; jangan masukkan otomatis ke Company owner.

## 19. Subscription future extension

Future `subscriptions` dapat mereferensikan `company_id`, `plan_id`, start/end/status, provider, dan billing metadata. Subscription service kelak menjadi sumber yang memperbarui/current-resolves `company_plan_assignments`.

Boundary future:

- Plan mendefinisikan product defaults.
- Subscription mendefinisikan commercial lifecycle.
- Company Plan Assignment mendefinisikan current operational plan snapshot.
- Company override mendefinisikan exception entitlement.

Tahap ini tidak membuat gateway, invoice SaaS, trial, renewal, proration, webhook, atau payment state.

## 20. Security considerations

- Feature key dari route bukan trusted authorization result; resolver harus membaca Current Company server-side.
- `company_id` dari request tidak boleh menentukan entitlement.
- Company suspended/inactive selalu fail closed meski cache menyatakan feature ON.
- Cache harus di-invalidasi atomik setelah Plan/override/dependency/status mutation.
- Override mutation hanya platform-authorized dan harus mencatat actor, before/after, reason, IP, dan user agent.
- Feature OFF tidak boleh membuat endpoint download/export/API tetap terbuka.
- Policy dan actor-aware service scope tidak boleh dihapus setelah feature middleware ditambahkan.
- Dependency mutation harus transactional dan cycle-safe.
- Concurrent override update memerlukan unique constraint/locking agar tidak ada entitlement ambigu.
- Unknown/deleted/inactive feature pada Plan atau override adalah configuration error dan menghasilkan denial, bukan allow.
- Effective feature list yang dikirim ke frontend boleh berisi key entitlement, tetapi tidak menggantikan backend enforcement.
- Operator dan superadmin tetap tidak dapat mengakses Company tanpa membership/explicit support assignment dan Current Company sesuai security baseline.

## 21. Test matrix

| Scenario | Expected |
|---|---|
| Basic Company | hanya Basic defaults efektif |
| Premium Company | Premium defaults efektif |
| Basic + custom Inventory | Inventory ON jika dependencies terpenuhi |
| Plan ON + override OFF | feature dan routes 403; menu hidden |
| Plan OFF + override ON | feature ON setelah dependency validation |
| Suspended Company | seluruh Company features ineffective |
| Inactive Company | tidak dapat menjadi operational context |
| Inactive Plan | assignment fail closed |
| Owner | membership + feature + owner permission required |
| Staff | feature ON tetapi action tanpa permission tetap 403 |
| MasterKos Operator | hanya assigned Company; mengikuti feature dan role |
| Platform Super Admin | entitlement admin allowed; business route tetap explicit context |
| Direct URL feature OFF | 403 backend |
| POST/custom action feature OFF | 403 dan tidak ada mutation |
| Export/download feature OFF | 403 dan tidak ada data/file |
| Child ON, dependency OFF | configuration rejected/fail closed |
| Disable parent with active child | rejected atau explicit cascade transaction |
| Dependency cycle | registry mutation rejected |
| Company switching A -> B | menu/cache/effective set berubah tanpa stale entitlement |
| Same user, different roles per Company | permission mengikuti Spatie team aktif |
| Permission ON, feature OFF | denied |
| Feature ON, permission OFF | denied |
| Feature + permission ON, foreign record B | Policy/service rejects IDOR |
| Override concurrency | hanya satu effective state |
| Plan/override cache invalidation | perubahan efektif pada request berikutnya |
| Scheduled command | explicit Company evaluation, tanpa session context |

## 22. Implementation phases

### Phase 4A — Registry and schema foundation

- finalisasi keys dan dependency DAG;
- buat enums/status dan migration baru untuk five proposed tables;
- seed registry serta Basic/Premium draft;
- implement dependency validator dan schema tests;
- tidak mengubah business routes dahulu.

### Phase 4B — Entitlement domain service

- implement `EffectiveFeatureService` dengan explicit Company input/context adapter;
- implement plan assignment dan override transactions;
- cache/versioning dan invalidation;
- platform authorization/policies dan audit logging;
- comprehensive unit tests untuk priority/dependencies/status.

### Phase 4C — Backend enforcement

- implement `feature.access` middleware;
- buat route-to-feature inventory yang reviewed;
- pasang middleware per route/custom action/export/download/API;
- pertahankan permission, Policy, dan Service scope;
- IDOR/security regression penuh.

### Phase 4D — Menu and Company experience

- share effective feature keys lewat Inertia;
- tambahkan feature keys ke sidebar registry;
- filter leaf dan parent menu dengan feature + permission;
- test Company switching tanpa stale menu;
- tidak redesign dashboard.

### Phase 4E — Platform entitlement administration

- platform-only UI untuk Plan, Plan Features, dependency view, Company assignment, override, dan membership/operator assignment;
- confirmation untuk dependency cascade;
- audit trail dan reason wajib untuk override;
- jangan membuat SaaS billing.

### Phase 4F — Acceptance and rollout

- backfill seluruh existing Company ke explicit Plan yang mempertahankan current access;
- shadow evaluation/logging sebelum enforcement;
- compare current route usage dengan effective features;
- enable enforcement bertahap dan jalankan full security suite;
- dokumentasikan rollback yang hanya mematikan enforcement, bukan menghapus entitlement data.

## 23. Known limitations

- Existing Settings dan Activity Log belum Company-isolated secara formal; keduanya tidak boleh langsung dijadikan paid Company features tanpa ownership phase tersendiri.
- Sidebar saat ini banyak item tanpa permission metadata; implementation harus memetakan feature dan permission secara eksplisit.
- Existing permission naming memakai format `view bills`, bukan contoh dot notation `bill.view`; architecture mempertahankan naming existing untuk menghindari permission rewrite.
- Role templates global versus Company-specific custom roles memerlukan spike Spatie Teams sebelum platform role management UI dibuat.
- Meter listrik/air masih satu implementation; feature granularity mengikuti code yang tersedia.
- Beberapa menu yang diminta bisnis belum memiliki report page/route existing; desain tidak membuat report baru.
- Tidak ada subscription commercial lifecycle. Missing Plan assignment harus ditangani melalui controlled backfill sebelum middleware enforcement diaktifkan.
- Dependency `report_exports` bertipe “minimal satu report” membutuhkan dukungan rule `any`; implementasi awal dapat memilih explicit allowed dependency group jika generic expression dianggap terlalu kompleks.
- Time-bounded override disiapkan di schema tetapi scheduler expiry/invalidation baru diperlukan bila field tersebut digunakan.
