# MasterKos — Security & Data Ownership Audit

> Audit date: 16 August 2026 (Asia/Jakarta)  
> Scope: validasi read-only terhadap source code terbaru setelah Step 1 dan Step 2.  
> References: `MASTERKOS_SECURITY_REVIEW.md`, `MASTERKOS_ANALYSIS.md`, dan `MASTERKOS_DEVELOPMENT_ROADMAP.md`.  
> Constraint: tidak ada source code, database, migration, authentication, permission, atau dependency yang diubah. Dokumen ini satu-satunya artefak audit.

## Executive conclusion

Temuan utama audit sebelumnya **masih valid**: MasterKos memiliki kontrol kapabilitas berbasis Spatie Permission, tetapi belum memiliki batas data per owner, lokasi, atau tenant yang ditegakkan saat runtime. Perbaikan Step 1–2 meningkatkan konsistensi lifecycle (reservasi, kontrak, check-in, check-out), transaksi, UI, laporan, dan relasi `User::locations()`, namun tidak menambahkan Policy maupun actor-aware query scope ke Service.

Target “Owner A tidak dapat membaca/mengubah data Owner B” **belum dapat dijamin**. Bahkan konsep tenant SaaS/legal owner belum tersimpan secara canonical: `properties` tidak memiliki `owner_id` atau `organization_id`; `user_locations` hanya menghubungkan user dengan property. Resource global seperti users, roles, room types, facilities, payment methods, expense categories, settings, dan business profiles juga tidak memiliki batas owner/organization.

Penilaian saat ini:

| Severity | Ringkasan |
|---|---|
| **Critical** | Tidak ada canonical SaaS tenant boundary; query bisnis global; direct-ID IDOR; tenant self-isolation tidak diterapkan; tenant documents tersedia melalui public storage |
| **High** | Tidak ada Policy; foreign key validation tidak ownership-aware; dropdown/lookup/report/export global; inactive user dapat login; privilege management global; activity log global dan dapat dihapus |
| **Medium** | Public registration menghasilkan user tanpa role; verified middleware tidak konsisten; ownership resource master/settings ambigu; file lifecycle tidak transaction-safe; test authorization negatif tidak ada |
| **Low** | `last_login_at` tidak diperbarui; metadata/path file terekspos di UI; audit log belum memiliki filter/index dan redaction policy |

Architecture Controller → Service → Eloquent **masih layak dipertahankan**. Spatie Permission juga tetap layak sebagai capability layer. Yang tidak layak dipertahankan adalah query global, authorization hanya pada route, dan asumsi bahwa role `owner` berarti boleh melihat semua data. Untuk SaaS, schema membutuhkan tenant boundary canonical (direkomendasikan `organizations`/`accounts`) atau keputusan eksplisit bahwa semua owner wajib dibatasi oleh membership/property assignment.

## 1. Current ownership architecture

### User dan identity

- `User` menggunakan session authentication, `HasRoles`, `SoftDeletes`, `is_active`, dan relasi `locations()` ke `UserLocation`.
- Relasi `locations()` yang sebelumnya hilang sudah tersedia setelah checkpoint terdahulu.
- `User` belum memiliki relasi canonical `tenant()` walaupun `tenants.user_id` nullable dan unique.
- Login hanya melakukan `Auth::attempt(email, password)`; `is_active` tidak menjadi syarat login dan tidak ada middleware yang memutus session user yang kemudian dinonaktifkan.
- `last_login_at` tersedia tetapi tidak diperbarui.
- Public registration masih aktif, membuat user tanpa role, lalu langsung login.

### Owner dan organization

- Tidak ada tabel `organizations`, `accounts`, `owners`, atau tenant key setara.
- Tidak ada `organization_id`/`owner_id` pada `users`, `properties`, maupun tabel bisnis.
- Role `owner` adalah role global Spatie, bukan bukti ownership sebuah record.
- `superadmin` dan `owner` menerima seluruh permission dari seeder. Karena query global, dua user ber-role owner memiliki dataset yang sama.
- `user_locations(user_id, property_id)` dapat memodelkan assignment user ke property, tetapi belum cukup sebagai tenant SaaS boundary: membership owner, master data bersama, unique constraint, dan record tanpa property tidak dapat dipisahkan secara konsisten.

### Location/property chain

Direct property references tersedia pada property-dependent resources seperti buildings, rooms, prospects, reservations, contracts, bills, meter readings, expenses, inventory, maintenance, boarding rules, dan sebagian announcements. Resource lain mengetahui property secara tidak langsung melalui parent:

```text
Floor -> Building -> Property
TenantDocument -> Tenant -> RentalContract -> Property
ContractExtension -> RentalContract -> Property
RoomTransfer -> RentalContract / Rooms -> Property
CheckIn / CheckOut -> RentalContract / Room -> Property
Payment -> Bill -> Property
Deposit -> RentalContract / Room -> Property
BillItem -> Bill -> Property
MaintenanceAttachment -> MaintenanceRequest -> Property
```

Chain tersebut tersedia sebagai foreign key/relationship data, tetapi belum dipakai sebagai authorization boundary.

### Existing scope

`Room::scopeAccessibleBy($user)` memfilter `rooms.property_id` melalui `user_locations`. Scope ini:

- tidak dipanggil oleh `RoomService` atau controller;
- tidak mempunyai aturan central-owner/superadmin/system context;
- tidak mencakup resource lain;
- tidak cukup untuk list, detail, mutation, dropdown, report, dan export secara menyeluruh.

Tidak ditemukan global scope atau reusable `wherePropertyAccessibleBy($user)` lain. Kesimpulan: schema memiliki sebagian relasi lokasi, tetapi enforcement efektif masih nol.

## 2. Current authorization architecture

### Yang sudah ada

1. Laravel session auth dan Breeze authentication flow.
2. Middleware alias Spatie `role`, `permission`, dan `role_or_permission`.
3. Mayoritas CRUD route memakai permission `{action} {resource}`.
4. Custom actions extension, transfer, refund, report/export, settings, activity log, dan notifications mempunyai permission middleware.
5. Sidebar terbaru membaca `auth.user.all_permissions`; ini baik sebagai UX reflection, bukan security boundary.
6. `UpdateSettingRequest` memeriksa permission `edit settings`.
7. NotificationService membatasi notifikasi berdasarkan authenticated user.

### Yang belum ada

- Tidak ada direktori `app/Policies`, Policy discovery/registration, `$this->authorize()`, `Gate::authorize`, atau `authorizeResource`.
- Hampir seluruh Form Request `authorize()` mengembalikan `true`.
- Service tidak menerima actor dan melakukan query global.
- Individual record diambil dengan `Model::findOrFail($id)` atau query global setara.
- `exists:table,id` memvalidasi keberadaan ID, bukan apakah actor boleh menggunakannya atau apakah beberapa ID berasal dari aggregate/property yang sama.
- Expense category dan payment method menggunakan `Route::resource` di dalam grup `auth` tanpa permission middleware, sehingga masih berbeda dari resource lainnya.
- Dashboard hanya membutuhkan `auth + verified`, tidak permission atau data scope. Resource lain umumnya `auth + permission` tetapi tidak selalu `verified`.

Layer saat ini hanya menjawab “user memiliki kapabilitas umum apa”, belum menjawab “record mana yang dimiliki/dapat diakses user”.

## 3. Data ownership matrix

Legend:

- **Direct**: memiliki `property_id` langsung.
- **Indirect**: property dapat diturunkan melalui parent.
- **None/global**: tidak ada tenant/owner boundary yang cukup.
- Enforcement seluruh baris di bawah saat ini **tidak ada**, kecuali notifications yang user-scoped secara query.

| Data | Ownership/location saat ini | Jalur canonical yang mungkin | Gap utama | Risk |
|---|---|---|---|---|
| Properties/kos | Tidak ada owner/org; assignment lewat `user_locations` | Property membership | Dua owner tidak dapat dipisahkan secara canonical | Critical |
| Buildings | Direct `property_id` | building.property | Semua list/find/mutate global | Critical |
| Floors | Indirect via `building_id` | floor.building.property | Lookup dan direct ID global | Critical |
| Rooms | Direct `property_id`; juga building/floor/type | room.property | Scope ada tetapi tidak digunakan; hierarchy dapat dipalsukan | Critical |
| Room types | None/global | organization-level atau shared catalog | Harga/type owner A dan B tercampur | High |
| Facilities | None/global | organization-level atau shared catalog | Master data dan pivot lintas owner | High |
| Prospective tenants | Direct `property_id` | prospect.property | PII list/detail global | Critical |
| Reservations | Direct `property_id`; room/prospect | reservation.property | List/direct ID global; create hanya cek room-property, bukan actor/prospect | Critical |
| Tenants | `user_id`, tanpa `property_id` | own user atau contracts.property | Tenant tanpa kontrak tidak punya location ownership; PII global | Critical |
| Tenant documents | Indirect via tenant/contracts | document.tenant + own user/property | Query global dan file public | Critical |
| Rental contracts | Direct `property_id`, tenant, room | contract.property / tenant.user | Global list/direct ID; tenant self-only tidak ada | Critical |
| Contract extensions | Indirect via contract | extension.contract.property | Semua custom action menerima ID global | Critical |
| Room transfers | Indirect via contract/from/to room | transfer.contract.property | Approve/cancel/update global; room chain dapat lintas location | Critical |
| Check-ins | Indirect via contract/room | checkIn.contract.property | Lifecycle consistency membaik, tetapi contract lookup global | Critical |
| Check-outs | Indirect via contract/room | checkOut.contract.property | Lifecycle consistency membaik, tetapi contract lookup global | Critical |
| Bills | Direct `property_id`, tenant, contract, room | bill.property / tenant.user | IDs divalidasi independen dan query global | Critical |
| Bill items | Indirect via bill | item.bill.property | Bergantung pada authorization bill yang belum ada | High |
| Payments | Indirect via bill; direct tenant | payment.bill.property / tenant.user | Payment ID/actions global; bill–tenant consistency tidak actor-aware | Critical |
| Deposits | Indirect via contract/room; direct tenant | deposit.contract.property / tenant.user | CRUD/refund global | Critical |
| Expenses | Direct `property_id` | expense.property | List/filter/detail/approve global | Critical |
| Meter readings | Direct `property_id`, room, tenant | reading.property | Dropdown dan CRUD global; IDs dapat dicampur | Critical |
| Maintenance | Direct `property_id`, optional tenant/room | request.property / tenant.user | Tenant dapat mencapai resource global sesuai permission | Critical |
| Maintenance attachments | Indirect via request | attachment.request.property | Belum ada authorized file-delivery boundary | High |
| Inventory | Direct `property_id`, optional room | inventory.property | CRUD/report global | Critical |
| Announcements | Optional property/building/floor/room/tenant atau `all` | organization + target chain | `all` saat ini global seluruh instalasi; target IDs tidak scoped | Critical |
| Boarding rules | Direct `property_id` | rule.property | CRUD/dropdown global | High |
| Reports/exports | Aggregate lintas semua tabel | actor-scoped source queries | Count/sum/list dan export membocorkan seluruh data | Critical |
| Users | Tidak ada organization; location assignments | organization membership | Admin dapat melihat/mengelola user global dan role lebih tinggi | Critical |
| Roles/permissions | Spatie global, teams disabled | organization role model atau protected system roles | Privilege escalation dan cross-owner mutation | Critical |
| Payment methods/categories | None/global | organization-level atau explicit shared | Route permission tidak konsisten; data owner tercampur | High |
| Settings | `group` unique global | organization + group | Satu owner menimpa konfigurasi semua owner | Critical |
| Business profiles | Singleton-like, tanpa owner | organization profile | Table terpisah dari settings; ownership tidak jelas | High |
| Activity logs | `user_id`, tanpa property/org | organization + optional property | Semua log global; dapat dihapus walau audit idealnya append-only | High |
| Notifications | Polymorphic `notifiable` user | notification user | Query sudah user-scoped; payload URL tetap harus menuju resource authorized | Medium |

## 4. IDOR risk

### Direct record ID

Pola dominan di Service adalah:

```php
Model::findOrFail($id);
Model::with(...)->findOrFail($id);
```

Karena Policy dan accessible query tidak ada, user yang memiliki permission umum dapat mengganti `/1` menjadi `/2` untuk mencoba record lokasi/tenant lain pada show, edit, update, delete, dan custom actions. Laravel mengembalikan record berdasarkan primary key saja.

Permukaan Critical/High mencakup:

- properties, buildings, floors, rooms;
- prospects, reservations, tenants, tenant documents;
- contracts, extensions, transfers, check-ins, check-outs;
- bills, payments, deposits, expenses, meter readings;
- maintenance, inventory, announcements, boarding rules;
- users, roles, activity logs;
- approve/reject/cancel/refund/verify-like actions yang memanggil `findOrFail` global.

### Forged foreign keys

Create/update Request mayoritas memakai global `exists`. Actor dapat mengirim ID valid dari owner/location lain meski dropdown UI kelak difilter. Kombinasi yang berisiko antara lain:

- property + building + floor + room;
- tenant + reservation + contract + room + property;
- bill + tenant + payment method;
- contract + previous room + new room;
- property + room + tenant untuk readings/maintenance;
- announcement target property/building/floor/room/tenant;
- user role dan property assignments.

Step 2 menambahkan sebagian consistency check (misalnya reservation room-property dan check-in/out menurunkan tenant/room dari contract), tetapi actor tetap dapat memilih contract atau room dari location lain. Domain consistency bukan pengganti authorization.

### Expected response

Implementasi berikutnya perlu memilih konsisten antara 403 dan 404 untuk inaccessible records. Untuk mengurangi enumeration, scoped lookup yang menghasilkan 404 cocok pada query boundary; Policy tetap diperlukan untuk action semantics dan dapat menghasilkan 403. Keputusan harus diuji konsisten, bukan bergantung pada kebetulan query.

## 5. Missing ownership relations

### Blocking for Owner A vs Owner B

1. Tidak ada `Organization/Account` entity.
2. `properties` tidak memiliki `organization_id`/`owner_id`.
3. `users` tidak memiliki membership organisasi.
4. Unique fields seperti property code/slug, tenant number/identity, contract/bill/payment number, setting group, dan sebagian master data bersifat global; untuk SaaS kemungkinan harus scoped per organization.
5. Resource global belum diklasifikasikan sebagai platform-shared atau organization-owned.

### Missing/ambiguous relations

- `User::tenant()` belum ada.
- Tenant tidak memiliki direct property/home-location; property hanya dapat diturunkan dari contract/reservation, sehingga calon/incoming/checked-out tenant perlu aturan eksplisit.
- CheckIn/CheckOut, Payment, Deposit, TenantDocument, Extension, Transfer, dan child item/attachment tidak punya property direct; indirect relation harus distandardisasi.
- ActivityLog tidak menyimpan organization/property boundary.
- Settings memakai `group` unique global; BusinessProfile juga global.
- Announcements `target_type=all` tidak mempunyai organization boundary.
- Users/roles/permissions belum mempunyai organization semantics; Spatie teams tidak digunakan.

## 6. Missing Policy / authorization

Policy minimum yang diperlukan:

| Policy group | Resource/action penting |
|---|---|
| Identity/admin | User, Role, Setting, ActivityLog; protected roles, assignment ceiling, last-owner rule |
| Property hierarchy | Property, Building, Floor, Room, RoomImage |
| Tenant lifecycle | ProspectiveTenant, Reservation, Tenant, TenantDocument, RentalContract, ContractExtension, RoomTransfer, CheckIn, CheckOut |
| Finance | Bill, Payment, Deposit, Expense, MeterReading; verify/reject/refund/approve/export |
| Operations | MaintenanceRequest/Attachment, Inventory, Announcement, BoardingRule |
| Files | download/preview/delete/replace untuk setiap file sensitif |
| Reports | viewAny/export berdasarkan actor/org/location, bukan permission saja |

Policy harus memakai resolver akses yang sama dengan Service scope. Jangan mengulang hardcoded role checks di setiap Policy/controller. Spatie tetap menjadi capability prerequisite; Policy menambahkan record boundary.

Form Request `authorize()` sebaiknya memanggil Policy untuk mutation record dan validation rules harus memakai actor-scoped exists/domain lookup. Route model binding dapat dipakai, tetapi binding sendiri tidak aman jika query binding tidak scoped atau Policy tidak dipanggil.

## 7. List, dropdown, search, lookup, report, and export risks

### List/search/filter

Seluruh Service bisnis memulai dari query global. Filter `property_id` yang berasal dari request hanya menyaring saat user memilihnya; itu bukan ownership constraint dan dapat dihapus/diganti oleh caller. Pagination tidak memperbaiki disclosure.

### Dropdown

Global dropdown ditemukan pada:

- `PropertyService::getActiveList()`;
- building/floor/room lookup methods;
- tenant, active contract, room type, facility, payment method, expense category lists;
- reservation prospect/available-room query;
- contract tenant/property/room query;
- check-in/check-out contract lists;
- extension/transfer contract, tenant, dan room lists;
- meter reading properties/rooms/tenants;
- boarding rules, arrears, maintenance, bills, deposits, payments, announcements;
- UserController role dan property assignments.

Dynamic endpoints `/api/buildings/by-property/{propertyId}` dan `/api/floors/by-building/{buildingId}` hanya berada dalam grup `auth`; tidak mempunyai permission atau ownership check.

### Dashboard/reports

`DashboardService` menghitung seluruh properties, rooms, tenants, contracts, financials, maintenance, users, recent payments, dan top properties secara global.

`ReportService` serta `ReportController` melakukan global count/sum/list untuk tenant, maintenance, payments, inventory, income, expense, occupancy, dan export. Mengamankan halaman list saja tidak cukup karena aggregate dapat mengungkap ukuran bisnis owner lain, sementara Excel/PDF mengekspor row global.

### Required pattern

Setiap list, search, count, chart, dropdown, lookup, report, dan export harus memakai satu actor-scoped base query. Filter user diterapkan **setelah** mandatory ownership scope. Web report dan export harus menggunakan query/service yang sama agar dataset identik.

## 8. Document security

### Confirmed critical exposure

Tenant documents disimpan dengan:

```php
$request->file('file')->store('tenant-documents', 'public');
```

UI membuka `/storage/{file_path}` secara langsung. Public storage symlink melewati auth, permission, Policy, location, dan tenant ownership. Dokumen seperti identitas, kartu keluarga, slip gaji, atau rekening dapat diakses siapa pun yang memperoleh/menebak URL.

### Validation and lifecycle

- Store/update hanya memakai `file|max:10240`; tidak ada allowlist MIME/extension.
- Raw `file_path` dikirim ke Inertia dan ditampilkan.
- Replace menghapus file lama sebelum keseluruhan update terbukti berhasil.
- Delete menghapus file fisik lalu soft-delete DB record; restore tidak dapat mengembalikan file.
- Controller dan Service sama-sama mengandung file deletion concern.
- DB `tenant_documents.file_path` non-nullable, sedangkan Service memiliki cabang yang dapat memberi nilai null.
- Tidak ada named authorized download/preview route, cache-control policy, download audit, atau path ownership validation.

### Other file classes

Perlu klasifikasi eksplisit:

- **Public/catalog candidate:** property cover dan room marketing image.
- **Private by default:** tenant identity/profile/vehicle evidence, tenant documents, contract PDF, payment proof, expense receipt, maintenance attachment, meter image, inventory evidence bila memuat data internal.

Beberapa kolom file saat ini baru berupa schema/fillable atau string input; itu tidak membuatnya aman. Semua private files harus berada pada private disk dan hanya dikirim melalui controller yang mengotorisasi actor terhadap parent record.

Room image deletion juga masih mengambil submitted image IDs tanpa membatasi `room_id`, sehingga editor room A dapat berpotensi menghapus image room B.

## 9. Recommended architecture

### Decision required before implementation

Untuk tujuan SaaS, pilih dan dokumentasikan tenant root:

**Recommended: `Organization`/`Account` as tenant root.**

```text
Organization
  -> memberships (user_id, organization_id, role/context)
  -> properties
  -> organization-owned master data/settings/users
  -> all business records through property or direct organization_id
```

`user_locations` tetap berguna sebagai pembatas subset property di dalam organization untuk branch manager/staff. Ia tidak menggantikan organization membership.

Jika MVP belum siap menambah Organization, alternatif sementara adalah semua non-platform user termasuk `owner` wajib dibatasi oleh `user_locations`. Namun alternatif ini rapuh untuk tenant tanpa contract, settings, roles/users, master data, announcements-all, uniqueness, dan future billing SaaS. Jangan menyebutnya SaaS-safe tanpa tenant key canonical.

### Layered enforcement

```text
Request
  -> auth + active-user (+ verified policy)
  -> Spatie permission              capability
  -> actor/organization context     tenant boundary
  -> Form Request                   shape + authorized foreign keys
  -> Policy                         record/action authorization
  -> Service scoped query           list/find/dropdown/report/export boundary
  -> transaction/domain rules       lifecycle consistency
  -> private file response          protected content
```

### Access resolver

Buat satu actor-aware resolver/contract, misalnya `DataAccessContext` atau `PropertyAccessService`, yang menentukan:

- current organization;
- accessible property IDs;
- own tenant ID;
- platform/system context;
- central access semantics yang eksplisit;
- method untuk memeriksa direct maupun indirect property ownership.

Service menerima actor/context secara eksplisit. Hindari resolver yang hanya membaca `auth()` di dalam model karena command, queue, seeder, dan test membutuhkan system context yang deliberate.

### Scope strategy

Pertahankan rekomendasi audit sebelumnya: mulai dengan explicit local scopes/repository-like query methods di Service, bukan blanket Global Scope.

- Direct models: constrain `organization_id` dan/atau `property_id`.
- Indirect models: `whereHas` melalui parent canonical.
- Tenant actor: constrain `tenants.user_id = actor.id` dan seluruh child melalui tenant.
- Direct lookup: mulai dari accessible query lalu `findOrFail`.
- Policy: gunakan resolver yang sama untuk record/action.
- System jobs: explicit `SystemAccessContext`, bukan implicit global bypass.

Global Scope baru layak dipertimbangkan kemudian jika organization context, CLI/queue bypass, central support access, testing, dan fail-closed behavior sudah dirancang. Global Scope untuk semua model sekarang berisiko menutup data owner, merusak command, atau tetap bocor lewat model yang terlupakan.

### Tenant and owner rules

Proposed baseline:

| Actor | Boundary |
|---|---|
| Platform superadmin | Cross-organization hanya melalui explicit support/platform context dan diaudit |
| Organization owner | Semua data dalam organization sendiri, tidak organization lain |
| Admin | Putuskan explicit: seluruh organization atau assigned locations |
| Branch manager/staff | Organization sendiri + property pada `user_locations` |
| Tenant | `tenant.user_id = actor.id` dan child records sendiri; room/property exposure sesuai kebutuhan portal |
| Command/queue | Explicit organization/system context per job/run |

Role `owner` tidak boleh menjadi global bypass. Role/capability harus dievaluasi setelah tenant boundary.

## 10. Recommended implementation order

### Phase A — decisions and test harness (blocking)

1. Freeze access matrix: platform superadmin, owner, admin, manager, staff, tenant, system.
2. Putuskan tenant root `organizations/accounts` dan semantics master data shared vs owned.
3. Buat fixture dua organization, dua property, dua tenant, dan actor setiap role.
4. Tambahkan characterization/negative tests yang membuktikan kebocoran saat ini sebelum mengubah behavior.

### Phase B — identity and tenant context

5. Tambahkan organization/membership schema dan backfill plan, atau dokumentasikan temporary property-only boundary.
6. Tambahkan canonical `User::tenant()`, organization membership, dan property assignment relations.
7. Enforce `is_active` saat login dan session berjalan; putuskan public registration dan verified policy.
8. Lindungi system roles, role assignment ceiling, dan last-owner behavior.

### Phase C — reusable authorization foundation

9. Implement actor-aware access resolver/context.
10. Implement explicit accessible query scopes untuk direct dan indirect resources.
11. Implement Policies untuk Property/Room, Tenant/Document, RentalContract/lifecycle, finance, operations, User/Role/Settings.
12. Ubah Form Requests agar authorization dan foreign IDs menggunakan boundary yang sama.

### Phase D — propagate all query surfaces

13. Terapkan scoped query pada list, search, show, edit, update, delete, restore, dan custom actions.
14. Scope seluruh dropdown, dependent lookup, notifications payload destination, dashboard, report, dan export.
15. Pisahkan tenant portal routes/query dari admin CRUD jika semantics berbeda.

### Phase E — private documents

16. Definisikan file classification.
17. Pindahkan sensitive files ke private disk dengan migration/data-move command terpisah dan reversible.
18. Tambahkan authorized download/preview controller + Policy + safe headers/cache policy.
19. Buat file replacement/delete lifecycle yang transaction/rollback-aware.

### Phase F — verification

20. Jalankan full matrix IDOR untuk setiap HTTP verb, custom action, nested ID, dropdown, report, export, dan file.
21. Test actor tanpa assignment, tenant tanpa link, deleted membership, multi-location, system commands, dan concurrency.
22. Jalankan suite pada MySQL/MariaDB target serta frontend build sebelum security checkpoint di-commit.

## 11. Files likely to change

Daftar ini adalah prediksi untuk tahap implementasi berikutnya, bukan perubahan pada audit ini.

### New architecture files

- `app/Models/Organization.php` dan membership model (nama final mengikuti keputusan domain)
- `app/Services/DataAccessContext.php` atau `PropertyAccessService.php`
- reusable model concerns/scopes
- `app/Policies/*`
- middleware active-user/current-organization bila dipilih
- authorization matrix tests dan file-security tests

### Existing core files

- `app/Models/User.php`, `Tenant.php`, `Property.php`, `UserLocation.php`
- semua model dengan direct/indirect property/tenant relation
- `bootstrap/app.php`, auth request/controller, `routes/auth.php`, `routes/web.php`
- `database/seeders/RolePermissionSeeder.php`
- User/Role Requests, Services, Controllers, dan pages

### Business services/controllers

- Seluruh `app/Services/*Service.php` yang melakukan list/find/dropdown/mutation
- seluruh Admin controller yang membuat Eloquent query langsung
- `DashboardService`, `ReportService`, `ReportController`, export classes/views
- dependent JSON lookup routes

### Validation

- Seluruh Store/Update Form Request yang memiliki foreign key property/building/floor/room/tenant/contract/bill/user

### Documents

- `TenantDocumentController`, `TenantDocumentService`, document Requests/Policy/pages
- `RoomService` untuk parent-scoped image deletion
- flow contract file, payment proof, expense receipt, maintenance/meter/inventory attachments saat diaktifkan
- `config/filesystems.php` hanya jika disk policy membutuhkan perubahan

### Frontend

- Sidebar/action visibility berdasarkan permission/context
- dropdown consumers agar memakai scoped endpoints
- document links agar memakai named authorized route, bukan `/storage/...`

## 12. Migration/database risks

### Tenant root migration

- Menambahkan `organization_id` memerlukan backfill semua row existing ke organization awal tanpa orphan.
- Kolom sebaiknya nullable sementara saat backfill, lalu dibuat non-null setelah verifikasi.
- Foreign keys dan indexes perlu dirancang agar query scoped tidak lambat.
- Pivot/membership harus mempunyai unique constraint yang tepat.

### Unique constraints

Unique global mungkin perlu berubah menjadi composite organization-scoped, misalnya:

- property code/slug;
- tenant number dan mungkin identity number sesuai kebijakan legal;
- contract/reservation/bill/payment/deposit/expense number;
- settings `(organization_id, group)`;
- master codes/names yang memang organization-owned.

Mengubah unique constraints berisiko menemukan duplicate existing dan membutuhkan preflight report.

### Indirect vs direct organization key

Menambahkan `organization_id` ke setiap child memudahkan query dan integrity tetapi menduplikasi data serta berisiko drift. Hanya menurunkan melalui parent mengurangi duplikasi tetapi menghasilkan query kompleks. Rekomendasi:

- direct `organization_id` pada aggregate roots dan organization-owned masters;
- property direct pada resource yang memang location-bound;
- child immutable mengikuti parent melalui FK;
- jika menyimpan redundant organization/property key, enforce consistency di domain dan test/database constraint yang memungkinkan.

### Tenant ownership ambiguity

Tenant existing tanpa user atau tanpa contract harus diklasifikasikan. Backfill tidak boleh menebak organization dari `created_by` jika creator dapat cross-location. Gunakan evidence property dari active/history contract/reservation dan keluarkan exception report untuk data ambigu.

### Files

- Memindahkan public ke private disk membutuhkan inventory path existing, checksum, copy-verify-switch-cleanup, dan rollback strategy.
- Jangan menghapus file public sebelum DB menunjuk private file yang telah diverifikasi.
- Backup/restore dan deployment symlink perlu diperbarui.

### Roles and permissions

Spatie tables saat ini global karena teams tidak dipakai. Mengaktifkan teams atau membuat organization roles adalah perubahan besar: perlu keputusan apakah permission definitions platform-global sementara assignments organization-scoped.
- Seeder harus memakai reconciliation yang predictable dan tidak memberikan cross-organization power secara tidak sengaja.

### Activity logs

Menambah organization/property key pada log perlu mempertimbangkan historical logs yang tidak dapat dipetakan. Log security sebaiknya append-only; delete permission/route saat ini bertentangan dengan kebutuhan forensic dan perlu keputusan retention, bukan sekadar migration.

## Validated changes since previous audits

Temuan audit lama yang sudah berubah:

- `User::locations()` kini ada; UserService tidak lagi gagal hanya karena relasi hilang.
- Notifications routes kini memakai `view notifications` dan queries sendiri user-scoped.
- Sidebar membaca shared permissions dengan benar untuk menu Pengaturan.
- Step 2 memperbaiki transaction dan consistency pada reservation/check-in/check-out tertentu.
- Laporan tambahan sudah ada dan query tanggal financial portable, tetapi seluruh dataset masih global.
- Settings dan Activity Log UI/routes sudah ada, tetapi settings singleton global dan logs tidak organization-scoped.

Temuan audit lama yang tetap valid:

- tidak ada Policy;
- location dan tenant query scope tidak diterapkan;
- direct-ID dan forged foreign-key IDOR tetap terbuka;
- dashboard/dropdown/report/export global;
- inactive login dan public registration policy belum diperbaiki;
- tenant documents tetap public;
- authorization regression tests lintas owner/location/tenant belum ada.

## Go/no-go assessment

**No-go untuk multi-owner SaaS atau production dengan owner yang saling tidak percaya.** Fitur admin dapat berfungsi secara operasional pada satu bisnis tepercaya, tetapi database dan runtime authorization belum menjamin segregasi Owner A/Owner B.

**Go untuk melanjutkan Step 3 implementation setelah keputusan tenant root disetujui.** Pertahankan Controller → Service → Eloquent, Spatie capability permissions, Form Requests, dan explicit Service query scopes + Policies. Jangan menerapkan blanket Global Scope sebelum organization/system context ditetapkan.

