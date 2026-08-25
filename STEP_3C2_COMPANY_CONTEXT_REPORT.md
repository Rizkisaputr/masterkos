# STEP 3C.2 Company Context Report

Tanggal verifikasi: 16 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Current Company architecture

Current Company menggunakan tiga sumber yang berurutan:

1. User yang sudah terautentikasi.
2. Company ID yang tersimpan pada server-side session dengan key `current_company_id`.
3. Membership aktif pada `company_users` dan Company berstatus `active`.

Company ID dari request tidak pernah digunakan sebagai authorization source. Request switching hanya menyampaikan kandidat Company, kemudian `CompanyContext` melakukan query ulang melalui relationship Company milik user.

Jika session belum memiliki Company, resolver memilih membership `is_default` aktif. Jika tidak ada default, resolver memilih Company aktif pertama berdasarkan nama. Jika session menunjuk membership yang sudah tidak valid, session tersebut dibuang dan resolver mencoba membership aktif lain.

Service `CompanyContext` didaftarkan sebagai scoped binding. State in-memory hanya hidup dalam request/container scope dan bukan singleton lintas request.

## 2. Company resolver

`App\Services\CompanyContext` menyediakan:

- `resolve(User $user)` untuk menentukan Current Company.
- `set(User $user, Company|int $company)` untuk switching tervalidasi.
- `current()` untuk membaca Company yang sudah di-resolve pada request aktif.
- `clear()` untuk menghapus session dan resolved state.
- `forgetResolved()` untuk membersihkan state request tanpa menghapus pilihan session.
- `accessibleCompanies(User $user)` untuk daftar Company aktif yang dapat dipilih.

Resolver tidak menerima atau mempercayai `company_id` dari payload untuk query bisnis. Company hanya dikembalikan bila terdapat membership user yang aktif.

## 3. Membership validation

Company dinyatakan dapat diakses bila seluruh kondisi berikut terpenuhi:

- Record `company_users.user_id` sesuai authenticated user.
- `company_users.status = active`.
- `companies.status = active`.
- Company belum terhapus oleh SoftDeletes.

Membership `suspended` dan `revoked` tidak dapat dipilih. Company milik user lain juga tidak dapat dipilih walaupun ID Company valid dan diketahui.

Platform Super Admin tidak otomatis memperoleh Company context dari role. Untuk bekerja di Company, Super Admin tetap memilih Company melalui membership aktif. Membership bukan sumber authorization untuk area platform.

## 4. Middleware

Middleware `RequireCompanyContext` terdaftar dengan alias `company.context`.

Urutan proses:

```text
Authentication
    -> resolve Company dari session/default membership
    -> validasi membership dan status Company
    -> setPermissionsTeamId(company_id)
    -> permission middleware / controller
    -> reset in-memory permission context ke platform context 0
```

Middleware saat ini hanya diterapkan pada resource route Property. Login, profile, dashboard, switching Company, dan route platform/legacy lain tidak dipaksa memiliki Company context.

Cleanup dilakukan dalam `finally`, sehingga permission context tidak bocor ke request berikutnya pada worker yang hidup lama.

## 5. Spatie Teams strategy

Spatie Laravel Permission 8.3.0 Teams telah diaktifkan dengan konfigurasi:

- `teams = true`
- team model: `App\Models\Company`
- team foreign key: `company_id`
- resolver: `CompanyPermissionTeamResolver`

Strategi role:

- `roles.company_id = null` berarti definisi role global/reusable, misalnya `owner`, `staff`, dan `superadmin`.
- `model_has_roles.company_id = <Company ID>` berarti assignment role pada Company tersebut.
- `model_has_permissions.company_id = <Company ID>` berarti direct permission assignment pada Company tersebut.
- `company_id = 0` pada model pivot adalah sentinel khusus Platform context.

Company ID database selalu positif, sehingga sentinel `0` tidak bertabrakan dengan tenant Company. Pivot Spatie tidak diberi foreign key ke `companies` karena sentinel platform harus tetap valid.

Seeder role diperbarui untuk secara eksplisit membuat role definition dengan `company_id = null`. Tidak dibuat sistem role kedua.

## 6. Super Admin strategy

`admin@kosmanager.test` tetap memiliki role `superadmin` pada platform context `company_id = 0`.

`Gate::before` memanggil `User::isPlatformSuperAdmin()`. Pemeriksaan ini membaca assignment platform secara eksplisit dari tabel Spatie dan tidak terpengaruh Current Company. Dampaknya:

- Super Admin tetap dapat login.
- Existing platform permissions tetap tersedia.
- Super Admin dapat melewati permission capability check.
- Untuk route yang membutuhkan Company, Super Admin masih wajib memiliki dan memilih membership aktif.

Verifikasi local database memastikan assignment `admin@kosmanager.test / superadmin / company_id 0` tersedia setelah migration.

## 7. Company switching

Endpoint foundation:

```text
PUT /current-company
Route name: companies.current.update
Payload: company_id
```

Flow switching:

1. Form Request memvalidasi format dan keberadaan Company.
2. `CompanyContext::set()` melakukan validasi membership dan status.
3. Company ID disimpan pada session server-side.
4. Request Company berikutnya me-resolve session dan menetapkan Spatie team context.

Company yang dapat diakses dan Current Company dibagikan melalui Inertia pada `auth.companies` dan `auth.current_company`. UI switcher belum dibuat karena tahap ini memprioritaskan service, middleware, endpoint, dan test foundation.

## 8. Property create/update behavior

Seluruh route Property sekarang membutuhkan `company.context` sebelum permission middleware.

Create Property:

- `PropertyService` wajib menerima resolved Current Company.
- `company_id` dari payload dibuang.
- `company_id` diisi dari Current Company pada server.
- User tanpa membership aktif menerima HTTP 403 sebelum controller berjalan.

Update Property:

- Lookup update dibatasi dengan `where('company_id', currentCompanyId)`.
- Property Company lain menghasilkan HTTP 404.
- `company_id` dari payload dibuang.
- Property yang sah tidak dapat dipindahkan ke Company lain lewat update biasa.

Index, show, edit, dan delete belum seluruhnya diberi record-level Company scope di Service. Route sudah membutuhkan context, tetapi full tenant isolation memang bukan cakupan STEP 3C.2.

`properties.company_id` masih nullable. Membuatnya NOT NULL ditunda sampai semua jalur Property, termasuk import/console/seed yang relevan, dijamin mengisi Company context.

## 9. Tests

Targeted security test mencakup:

1. User tanpa membership tidak dapat memilih Company.
2. Membership aktif dapat memilih Company.
3. Membership revoked tidak dapat memilih Company.
4. Company milik user lain tidak dapat dipilih.
5. Current Company tersimpan dan di-resolve dari session.
6. Switching memperbarui resolved Company.
7. Spatie role assignment terisolasi per Company context.
8. Platform Super Admin tetap login dan memiliki permission.
9. Authentication existing tetap berjalan.
10. Property create memakai Current Company.
11. Arbitrary `company_id` pada create diabaikan.
12. Property Company lain tidak dapat di-update.
13. Arbitrary `company_id` pada update tidak dapat memindahkan Property.

Hasil targeted final:

- `CompanyContextTest`: 10 passed, 30 assertions.
- Combined context/foundation/auth/master-data run: 32 passed, 80 assertions.

## 10. Regression results

Command yang dijalankan:

```bash
php artisan migrate
php artisan optimize:clear
php artisan test
```

Hasil:

- Migration Spatie Teams: berhasil.
- Full test suite: 114 passed, 559 assertions.
- Tidak ada failing test.
- `git diff --check`: bersih.

Verifikasi local database:

- Company Jumono: ID 1, status active.
- Kos Melati: `company_id = 1`.
- Membership `admin@kosmanager.test`: Company 1, active, customer.
- Platform assignment Super Admin: `company_id = 0`.
- Roles: 6.
- Permissions: 132.
- Existing assignment non-platform setelah upgrade: 0; assignment Company baru dibuat secara eksplisit pada tahap/context yang memerlukannya.
- Orphan Property: 0.

Tidak ada data demo, role, permission, tenant, kontrak, atau finance yang dihapus.

## 11. Files changed

File STEP 3C.2 yang dibuat:

- `app/Support/CompanyPermissionTeamResolver.php`
- `app/Services/CompanyContext.php`
- `app/Http/Middleware/RequireCompanyContext.php`
- `app/Http/Controllers/CompanyContextController.php`
- `app/Http/Requests/Company/SwitchCompanyRequest.php`
- `database/migrations/2026_08_16_020000_add_company_teams_to_permission_tables.php`
- `tests/Feature/CompanyContextTest.php`
- `STEP_3C2_COMPANY_CONTEXT_REPORT.md`

File yang diubah:

- `config/permission.php`
- `bootstrap/app.php`
- `app/Providers/AppServiceProvider.php`
- `app/Models/User.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `app/Services/PropertyService.php`
- `database/seeders/RolePermissionSeeder.php`
- `routes/web.php`
- `tests/Feature/MasterDataTest.php`

Working tree juga masih memuat file STEP 3C.1 dan DemoDataSeeder yang belum di-commit dari tahap sebelumnya. File tersebut tidak dihapus.

## 12. Migration impact

Migration baru:

- `2026_08_16_020000_add_company_teams_to_permission_tables.php`

Perubahan schema:

- Tambah nullable `company_id` pada `roles`.
- Unique role menjadi `(company_id, name, guard_name)`.
- Tambah non-null `company_id`, default `0`, pada `model_has_roles`.
- Primary key role pivot menjadi `(company_id, role_id, model_id, model_type)`.
- Tambah non-null `company_id`, default `0`, pada `model_has_permissions`.
- Primary key permission pivot menjadi `(company_id, permission_id, model_id, model_type)`.
- Existing model assignments otomatis menjadi Platform context `0`.

Migration sengaja tidak menyediakan destructive `down()`. Menghapus team columns dapat menggabungkan assignment berbeda antar-Company dan menyebabkan kehilangan makna authorization. Rollback harus dirancang sebagai data migration eksplisit jika benar-benar diperlukan.

## 13. Known limitations

- Hanya resource Property yang memakai middleware Company context.
- Full list/detail/delete scoping Property belum selesai; create dan update adalah jalur yang diamankan pada tahap ini.
- Service dan Controller modul lain belum tenant-aware.
- Company-context role belum memiliki UI assignment management.
- Demo user lain masih memiliki legacy assignment pada Platform context `0`; mapping ke Company role harus dilakukan eksplisit pada tahap berikutnya.
- Property-level Staff restriction belum diterapkan.
- `properties.company_id` masih nullable.
- Unique code/slug Property masih global.
- Company switcher visual belum dibuat; endpoint dan Inertia props sudah tersedia.
- Queue job, scheduled command, notification recipient query, report, export, dan document authorization belum diberi explicit Company context.
- Tidak ada blanket Global Scope.
- Tidak ada subscription, plan, feature access, atau SaaS billing.

## 14. Next step

Rekomendasi berikutnya adalah tenant isolation bertahap, bukan perubahan serentak:

1. Selesaikan seluruh Property read/delete scope dan Policy terlebih dahulu.
2. Terapkan middleware Company context ke satu kelompok modul per fase.
3. Tambahkan actor-aware Service scope untuk list, dropdown, lookup, report, dan export.
4. Migrasikan owner/admin/staff/operator assignment dari platform sentinel ke Company ID yang benar.
5. Tambahkan Company role management dengan Spatie Teams.
6. Setelah seluruh jalur create Property aman, validasi orphan dan buat `properties.company_id` NOT NULL.
7. Lanjutkan property-level assignment untuk Staff pada fase terpisah.

STEP 3C.2 berhenti pada Current Company context, role context, switching foundation, serta Property create/update foundation.
