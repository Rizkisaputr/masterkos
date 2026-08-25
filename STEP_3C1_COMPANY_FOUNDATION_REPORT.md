# STEP 3C.1 Company Foundation Report

Tanggal verifikasi: 16 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Spatie technical spike result

Spatie Permission mendukung fitur Teams, tetapi Teams **belum diaktifkan pada STEP 3C.1**.

Hasil audit:

- Package menyediakan `DefaultTeamResolver`, helper `setPermissionsTeamId()`, team-aware role lookup, dan command `permission:setup-teams`.
- Konfigurasi existing masih menggunakan `'teams' => false`, model team `null`, dan foreign key default `team_id`.
- Migration permission existing dibuat ketika Teams nonaktif, sehingga `roles`, `model_has_roles`, dan `model_has_permissions` belum memiliki team key.
- Migration upgrade resmi mengubah unique/primary key ketiga tabel tersebut.
- Seeder, test, middleware, notification query, dan beberapa service existing masih mengandalkan role global tanpa menetapkan current team context.

Kesimpulan: package kompatibel secara teknis, tetapi aktivasi langsung pada tahap ini berisiko memutus role global dan permission existing. Sesuai batasan tahap, implementasi dilanjutkan hanya untuk Company, membership, dan ownership Property. Role-context menjadi dependency tahap berikutnya dan tidak dibuatkan role system duplikat.

## 2. Package/version yang digunakan

- Laravel: `13.20.0`
- PHP: `8.3.13`
- Spatie Laravel Permission: `8.3.0`
- Database development: MariaDB `11.4.0`, connection `mysql`, database `masterkos`, host `127.0.0.1`, port `3306`
- Spatie Teams: tersedia tetapi masih nonaktif

Tidak ada dependency atau versi package yang diubah.

## 3. Company schema

Tabel `companies`:

| Kolom | Ketentuan |
|---|---|
| `id` | Primary key |
| `code` | String 50, unique |
| `name` | String |
| `slug` | String, unique |
| `status` | String 20, default `active`, indexed |
| `owner_name` | Nullable |
| `email` | Nullable |
| `phone` | Nullable, maksimum 30 karakter |
| `address` | Nullable text |
| timestamps | Tersedia |
| soft deletes | Tersedia |

Status dimodelkan dengan backed enum `CompanyStatus`: `active`, `suspended`, dan `inactive`.

## 4. CompanyUser schema

Tabel `company_users`:

| Kolom | Ketentuan |
|---|---|
| `id` | Primary key |
| `company_id` | FK ke `companies`, cascade on delete |
| `user_id` | FK ke `users`, cascade on delete |
| `membership_type` | `customer` atau `operator` |
| `status` | `active`, `suspended`, atau `revoked`; default `active` |
| `is_default` | Boolean, default false |
| `assigned_by` | Nullable FK ke `users`, null on delete |
| `joined_at` | Nullable timestamp |
| `revoked_at` | Nullable timestamp |
| timestamps | Tersedia |

Constraint dan index:

- Unique `(company_id, user_id)` mencegah duplicate membership.
- Index `(user_id, status)` mendukung lookup membership aktif user.
- Index `status` mendukung administrasi membership.

## 5. Relationship

- `User::companies()` → belongsToMany melalui `company_users`.
- `User::companyMemberships()` → hasMany `CompanyUser`.
- `Company::users()` → belongsToMany melalui `company_users`.
- `Company::memberships()` → hasMany `CompanyUser`.
- `Company::properties()` → hasMany `Property`.
- `CompanyUser::company()` → belongsTo `Company`.
- `CompanyUser::user()` → belongsTo `User`.
- `CompanyUser::assigner()` → belongsTo `User` melalui `assigned_by`.
- `Property::company()` → belongsTo `Company`.

`CompanyUser` menggunakan custom Eloquent Pivot dengan incremental primary key. User tetap global dan tidak memperoleh `company_id` tunggal.

## 6. Demo Company

Company demo berhasil tersedia:

- Code: `JUMONO`
- Name: `Jumono`
- Slug: `jumono`
- Status: `active`
- Owner name: `Jumono`

Migration menggunakan lookup code yang idempotent sebelum membuat Company. `DemoDataSeeder` juga menggunakan `updateOrCreate`, sehingga dataset fresh dan dataset development existing menghasilkan Company yang sama.

## 7. Demo membership

Membership demo:

- User: `admin@kosmanager.test`
- Company: `Jumono`
- Membership type: `customer`
- Status: `active`
- Default membership: ya

Pilihan `customer` merepresentasikan akses customer-side pada Company demo. Akun tersebut tetap memiliki role platform `superadmin`; membership bukan satu-satunya sumber akses Platform Super Admin. Password tidak dibaca atau diubah.

## 8. Property migration

Kolom `properties.company_id` ditambahkan dengan foreign key ke `companies.id` dan `restrictOnDelete`.

Proses aman yang diterapkan:

1. Kolom ditambahkan nullable.
2. Company `JUMONO` dibuat bila belum tersedia.
3. Seluruh Property existing yang belum memiliki Company dibackfill ke Company Jumono. Ini sesuai kondisi database existing yang masih single-customer.
4. Composite index `(company_id, is_active)` ditambahkan.
5. Kolom dipertahankan nullable untuk sementara.

Percobaan awal menjadikan kolom NOT NULL memunculkan regression pada CRUD create Property karena company context belum masuk ke request/service. Perubahan tersebut dibatalkan sebelum finalisasi. Membiarkan nullable menjaga kompatibilitas tahap foundation, sedangkan verifikasi memastikan tidak ada Property existing yang orphan. NOT NULL harus diterapkan setelah company context menjamin setiap create Property menerima Company yang sah.

## 9. Data integrity verification

Hasil pemeriksaan development database:

- Migration Company, membership, dan Property ownership berstatus `Ran`.
- Tabel `companies`: 1 record.
- Tabel `company_users`: 1 record.
- Tabel `properties`: 1 record.
- `Kos Melati` dibackfill ke Company Jumono oleh migration.
- Property tanpa `company_id`: 0 pada saat verifikasi.
- Foreign key `properties.company_id → companies.id` aktif.
- Unique membership `(company_id, user_id)` aktif.
- User development tetap tersedia dan aktif.
- Role `superadmin` tetap terpasang pada `admin@kosmanager.test`.
- Role existing: 6.
- Permission existing: 132.

Data bisnis sesudah migration tetap tersedia:

- Tenant: 5
- Rental contract: 5
- Bill: 5
- Payment: 4
- Room: 10
- Check-in: 5
- Check-out: 1

Tidak ada `migrate:fresh` dan tidak ada record bisnis yang sengaja dihapus.

## 10. Test result

Targeted foundation test:

- 6 passed, 14 assertions.
- Company dapat dibuat.
- User dapat memiliki membership Company.
- Satu user dapat memiliki membership di dua Company.
- Duplicate membership ditolak oleh database constraint.
- Property dapat dimiliki Company dan relationship dua arah benar.
- Authentication dan permission existing tetap bekerja.

Targeted regression test setelah penyesuaian nullable:

- 22 passed, 53 assertions.
- Mencakup Company foundation, authentication, dan Master Data.

Full regression suite:

- 104 passed, 532 assertions.
- Tidak ada failing test.

Command verifikasi:

```bash
php artisan migrate
php artisan optimize:clear
php artisan test
```

## 11. Files changed

File foundation yang dibuat atau diubah:

- `app/Enums/CompanyStatus.php`
- `app/Enums/CompanyMembershipType.php`
- `app/Enums/CompanyMembershipStatus.php`
- `app/Models/Company.php`
- `app/Models/CompanyUser.php`
- `app/Models/User.php`
- `app/Models/Property.php`
- `database/factories/CompanyFactory.php`
- `database/factories/PropertyFactory.php`
- `database/seeders/DemoDataSeeder.php`
- `tests/Feature/CompanyFoundationTest.php`
- `STEP_3C1_COMPANY_FOUNDATION_REPORT.md`

`DatabaseSeeder.php`, `UserSeeder.php`, dokumen audit, dan perubahan demo lain sudah berada di working tree sebelum STEP 3C.1 dan tidak dihapus.

## 12. Migration files

- `2026_08_16_010000_create_companies_table.php`
- `2026_08_16_010100_create_company_users_table.php`
- `2026_08_16_010200_add_company_id_to_properties_table.php`

Semua merupakan migration baru. Existing migration tidak diubah.

## 13. Known limitations

- Spatie Teams belum aktif; role masih mengikuti behavior global existing.
- Belum ada current-company resolver atau middleware company context.
- Belum ada Company CRUD/UI.
- Belum ada Policy atau Service scope berdasarkan Company.
- Belum ada property-level restriction untuk Staff.
- `properties.company_id` masih nullable agar create Property existing tidak regress.
- Unique `properties.code` dan `properties.slug` masih global; perubahan menjadi company-scoped ditunda.
- Membership `is_default` belum memiliki constraint lintas-row untuk memastikan hanya satu default Company per user.
- Belum ada validasi bahwa Company membership selalu konsisten dengan future role team assignment.
- Platform Super Admin bypass belum diformalisasi melalui Policy/Gate pada tahap ini.

## 14. Next recommended step

Lanjutkan dengan tahap company context dan role-context secara terpisah:

1. Rancang current-company resolver yang selalu memvalidasi membership aktif.
2. Buat migration Teams yang disesuaikan untuk mempertahankan platform role global dan company role scoped.
3. Tambahkan middleware yang menetapkan dan membersihkan `setPermissionsTeamId()` per request.
4. Migrasikan role Company secara eksplisit tanpa mengubah role Platform Super Admin.
5. Masukkan Company ke create Property melalui request/service; setelah semua jalur aman, validasi orphan lalu buat `properties.company_id` NOT NULL.
6. Baru setelah itu implementasikan Policy dan actor-aware Service scope secara bertahap.

STEP 3C.1 tidak mengimplementasikan tenant isolation, subscription, plan, feature access, landing page, marketplace, ataupun SaaS billing.
