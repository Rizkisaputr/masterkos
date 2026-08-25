# STEP TENANT 6 — Automatic Tenant Login ID / Internal Email

Tanggal: 25 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Previous login flow

STEP 5 meminta admin memasukkan Email Portal dan menyalin email tersebut ke `users.email` serta `tenants.email`. Reset akses bergantung pada email delivery. Flow ini tidak cocok untuk penghuni tanpa email pribadi dan mencampur email kontak dengan identifier login.

## 2. New internal login architecture

Aktivasi default kini tanpa input login. `TenantInternalLoginService` menormalisasi nama dan `Company.code`, mengalokasikan sequence melalui tabel counter, lalu `TenantPortalAccountService` membuat User, safe role, Tenant link, portal status, dan activity log dalam transaction. `tenants.email` tidak disentuh. Akun legacy tetap valid.

## 3. Login format

Format tunggal: `{username_base}.{company_code}{sequence}@{configured_domain}`. Contoh: `annisa.wk001@tenant.masterkos`. Sequence dipad menjadi minimal tiga digit dan tetap dapat tumbuh melewati 999.

## 4. Company code

Field `companies.code` existing digunakan. Nilai diubah ke ASCII lowercase dan hanya alfanumerik; contoh `W-K!` menjadi `wk`. Code kosong memblokir activation dengan validasi Bahasa Indonesia. Perubahan code hanya memengaruhi akun baru.

## 5. Username normalization

Generator mengambil token bermakna pertama, melakukan lowercase, transliterasi aksen, menghapus tanda baca/whitespace/non-alfanumerik, dan membatasi 32 karakter. `Élise, Putri` menjadi `elise`; hasil kosong memakai `tenant`.

## 6. Sequence allocation

Migration baru membuat `tenant_login_sequences` dengan unique `(company_id, username_base)`. Allocation memakai insert-first, unique-collision handling, row `lockForUpdate`, increment atomik, transaction retry, dan tidak menggunakan `COUNT(*) + 1`. Counter tidak bergantung pada room, contract, atau tanggal masuk.

## 7. Global uniqueness

`users.email` tetap unique global. Generator memeriksa User termasuk soft-deleted records; collision global mengonsumsi sequence berikutnya dan tidak menimpa/recycle akun lama. Provision juga menolak collision yang muncul sebelum insert.

## 8. Portal activation

POST activation menyelesaikan Current Company, ownership Tenant, entitlement, readiness, Company code, login allocation, User creation, safe role, `tenants.user_id`, active status, dan activity log. Admin menerima login serta first-access URL sekali melalui flash session. Email kontak Tenant tidak diubah.

## 9. Existing User linking

Service advanced `activate(Tenant, email)` dan `linkAndActivate` tetap tersedia untuk kebutuhan legacy/internal, dengan pemeriksaan inactive, soft-deleted, Platform Super Admin, Company admin membership, dan existing Tenant link. UI onboarding utama tidak menampilkan pilihan ini agar operator tidak bingung.

## 10. Password security

Password awal adalah random secure internal dan selalu melalui cast hashing Laravel. Password/plaintext tidak pernah dikembalikan, disimpan, disalin, atau diketahui admin. Tenant memilih password sendiri menggunakan reset form Breeze.

## 11. First access

Sesudah activation, password broker Laravel membuat token dan URL route reset existing. UI menampilkan Login dan One-time Set Password Link dengan tombol Salin Login/Salin Link Reset. Domain internal tidak diasumsikan memiliki inbox email.

## 12. Reset Access

Reset Akses memakai `Password::broker()->createToken()`. Repository Laravel menyimpan token hashed, token terikat email/User, token terbaru menggantikan token sebelumnya, single-use setelah reset berhasil, dan expired setelah 60 menit sesuai `config/auth.php`. URL plaintext hanya berada pada response flash sementara dan tidak ditulis ke activity log.

## 13. Preview Portal

Route admin read-only menampilkan ringkasan Tenant, kamar/current contract, next bill, dan pengumuman Company pada `Tenants/PortalPreview`. Banner “Mode Preview Tenant” selalu terlihat. Tidak ada impersonation, auth User tetap admin, tidak ada action Tenant, dan foreign-company Tenant menghasilkan 404.

## 14. Tenant login

Form/login guard Breeze tidak diubah. Internal identifier tetap memakai field `email`, kemudian resolution berjalan `users.id → tenants.user_id → Company → /saya`. Tenant tidak memilih Company dan admin dashboard tetap ditolak.

## 15. Duplicate names

Test aktual menghasilkan `annisa.wk001`, `annisa.wk002`, `annisa.wk003`, lalu `annisa.kb001` pada Company lain. Counter database memastikan base/company yang sama tidak mendapatkan sequence sama saat request bersaing.

## 16. Tenant/company rename behavior

Perubahan nama Tenant atau code/name Company tidak mengubah `users.email`. Login bersifat immutable setelah User terhubung. Rename login eksplisit tidak dibuat pada scope ini.

## 17. Existing legacy accounts

Tidak ada data migration yang mengganti email akun portal lama. Tenant legacy dengan email real/demo tetap dapat login. Hanya activation baru melalui tombol default yang menghasilkan internal login. Migrasi legacy di masa depan harus berupa tool eksplisit terpisah.

## 18. Security

Teruji: global uniqueness, duplicate/base isolation, company scope, server-generated login (payload email diabaikan), hashed password, token tidak dilog, token single-use, expiration, preview cross-company denial, preview identity preservation, self-scope portal, dan admin route denial. Deactivate tidak menghapus User/login sehingga identifier tidak dipakai ulang.

## 19. Manual scenario

Scenario tanpa Tenant seeder: Company code WK, create Annisa + current contract + billing schedule, activate, memperoleh `annisa.wk001@tenant.masterkos`, salin login/link, set password lewat URL, login dan redirect `/saya`. Annisa berikutnya memperoleh `002` tanpa collision. Scenario dijalankan sebagai actual HTTP test dengan factory setup test, bukan onboarding seeder.

## 20. Tests

- `php artisan optimize:clear`: PASS.
- `php artisan migrate --force`: PASS; migration counter diterapkan tanpa fresh/reset.
- `InternalTenantLoginTest`: PASS, 5 tests / 58 assertions.
- Targeted onboarding/portal: PASS, 31 tests / 308 assertions.
- Full regression final: PASS, 244 tests / 1.903 assertions, 129,91 detik.
- `git diff --check`: PASS.

## 21. Production build

PASS menggunakan Node `v22.23.1`, Vite 7.3.6, 2.713 modules transformed, build 17,44 detik. Warning chunk >500 kB adalah warning existing dan bukan kegagalan. Dependency tidak diubah atau diturunkan.

## 22. Files changed

- `config/tenant_portal.php`
- `database/migrations/2026_08_25_010000_create_tenant_login_sequences_table.php`
- `app/Services/TenantInternalLoginService.php`
- `app/Services/TenantPortalAccountService.php`
- `app/Services/TenantPortalPreviewService.php`
- `app/Http/Controllers/Admin/TenantPortalAccountController.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `resources/js/Pages/Tenants/Show.vue`
- `resources/js/Pages/Tenants/PortalPreview.vue`
- `routes/web.php`
- `tests/Feature/InternalTenantLoginTest.php`
- `tests/Feature/ManualTenantOnboardingTest.php`
- `STEP_TENANT_6_INTERNAL_LOGIN_REPORT.md`

## 23. Migration changes

Satu migration baru ditambahkan untuk tabel counter sequence. Migration lama tidak diubah, `migrate:fresh` tidak dijalankan, dan demo/legacy data tidak dihapus. Konfigurasi domain menggunakan `TENANT_LOGIN_DOMAIN`, default `tenant.masterkos`.

## 24. Known limitations

- Reset link disampaikan manual oleh admin; otomasi WhatsApp/email tidak dibuat.
- Preview V1 hanya dashboard ringkas read-only, bukan seluruh halaman Tenant Portal.
- Clipboard API memerlukan secure context/localhost pada browser modern.
- PATH Laragon default masih Node 20; build harus memakai instalasi Node 22.23.1.
- Migration akun legacy ke internal login sengaja tidak tersedia pada step ini.

## 25. Verdict

**READY FOR INTERNAL TENANT LOGIN**

Login dibuat otomatis dan immutable, duplicate/cross-company sequence aman, password tetap hashed dan tidak diketahui admin, reset link broker bersifat single-use/expiring, Tenant dapat login ke `/saya`, preview tidak melakukan impersonation, self/company isolation tetap aman, targeted/full tests dan production build lulus.
