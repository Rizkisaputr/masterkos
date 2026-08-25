# STEP TENANT 5 — Manual Tenant Onboarding & Portal Account UI

Tanggal audit: 25 Agustus 2026  
Branch: `feature/security-authorization`  
Scope: manual tenant onboarding dan portal account management saja.

## 1. Existing Tenant CRUD audit

Tenant CRUD sudah memakai `TenantController`, `StoreTenantRequest`/`UpdateTenantRequest`, dan `TenantService` dengan current-company scope. `tenants.user_id` tetap menjadi satu-satunya link otorisasi portal; email kontak tidak dipakai untuk menentukan ownership. Field `user_id` dihapus dari input CRUD admin agar link akun hanya dapat berubah melalui flow portal yang tervalidasi. Worktree sudah berisi banyak perubahan dari STEP sebelumnya dan seluruh perubahan tersebut dipertahankan.

## 2. Manual Tenant form

Halaman Tambah Penghuni kini meminta nama, email kontak, nomor HP, identitas opsional, status, Property, dan Room. Property/Room divalidasi terhadap Current Company. Setelah Tenant tersimpan, admin diarahkan ke form Current Agreement dengan tenant/property/room terisi otomatis, bukan kembali ke daftar.

## 3. Historical date handling

Pilihan `actual`, `estimated`, dan `unknown` tersedia dengan penjelasan Bahasa Indonesia. Actual/estimated mewajibkan tanggal. Unknown menormalisasi tanggal menjadi `null`, termasuk jika client mengirim nilai tanggal tersembunyi. Edit Tenant mengikuti aturan yang sama. Tidak ada tanggal palsu yang dibuat.

## 4. Current Contract onboarding

Flow memakai Rental Contract existing dan tidak membuat model/service kontrak duplikat. Form menampilkan penjelasan bahwa tanggal start/end adalah current agreement yang berlaku saat onboarding dan bukan historical move-in. Kamar existing yang dipilih tetap tersedia di langkah onboarding meskipun status operasionalnya bukan available/reserved.

## 5. Billing Schedule

Form contract existing dipakai untuk Rental Cycle, harga sewa, Billing Anchor, Billing Interval, dan Next Due Date. Monthly/quarterly/semiannual/annual otomatis memetakan interval 1/3/6/12 bulan; interval dapat tetap disesuaikan untuk pola N bulan. Setelah simpan onboarding, admin kembali ke Detail Penghuni.

## 6. Onboarding readiness

Detail Penghuni menampilkan checklist: Data Penghuni, Kamar, Kontrak Aktif, Billing Schedule, Email Portal, dan Portal Account. Label ringkas: Belum Lengkap, Siap Aktifkan Portal, atau Portal Aktif. Aktivasi server-side diblokir jika kontrak aktif atau jadwal pembayaran belum lengkap; disabled button UI bukan satu-satunya kontrol.

## 7. Portal Access UI

Section Akses Tenant Portal menangani status Belum Aktif, Aktif, dan Dinonaktifkan. Action yang tersedia sesuai state: Aktifkan Portal, Kirim Ulang Akses, Nonaktifkan Portal, dan Aktifkan Kembali. Layout berupa card, tombol minimum-height 44px, full-width di mobile, email memakai wrapping, dan error memiliki `role="alert"`.

## 8. User creation

Jika email belum ada, sistem membuat User aktif dengan nama Tenant, email terpilih, password acak internal yang tidak pernah dikembalikan atau ditampilkan, lalu mengirim flow reset password Breeze. User tidak dimasukkan ke `company_users`. Setelah seluruh validasi lolos, `tenants.user_id` dan portal status diperbarui.

## 9. Existing User linking

Email dicari case-insensitive termasuk pemeriksaan soft-deleted record. User aktif yang belum terhubung dapat dipakai tanpa duplikasi. Sistem menolak User soft-deleted, inactive, Platform Super Admin, User dengan membership admin Company aktif, dan User yang sudah linked ke Tenant lain. Link tidak pernah dipindahkan diam-diam.

## 10. Transaction behavior

Create/link User, lock Tenant, safe-role sync/assignment, update `tenants.user_id`, perubahan portal status, dan activity log berada dalam satu database transaction. Kegagalan sebelum commit merollback seluruh operasi tersebut. Permission cache dibersihkan setelah transaksi. Pengiriman notifikasi reset dilakukan setelah commit sehingga email tidak merujuk akun yang belum committed.

## 11. Password/access delivery

Menggunakan password broker dan halaman Reset Password Breeze existing. Admin tidak membuat, menerima, atau melihat password Tenant. User baru ditandai verified saat invitation dibuat; kepemilikan mailbox tetap dibuktikan melalui token reset sekali pakai. Pada local, mailer existing (misalnya log) dapat dipakai tanpa menurunkan keamanan production.

## 12. Resend access

Kirim Ulang Akses hanya bekerja untuk portal active dengan User linked dan email valid. Action memakai password broker yang sama dan tidak membuat User baru. Throttle reset Breeze tetap berlaku; percobaan terlalu cepat menghasilkan pesan gagal kirim dan dapat dicoba kembali setelah interval throttle.

## 13. Deactivate/reactivate

Deactivate hanya mengubah `portal_access_status` menjadi `deactivated` dan mencatat waktu/log. User, Tenant, Contract, history, role, dan `users.is_active` tidak dihapus/diubah. `TenantPortalContext` langsung menolak akses. Reactivate memvalidasi ulang entitlement, company, User link, kontrak aktif, room, dan billing schedule lalu memastikan safe Tenant role.

## 14. Feature entitlement

Aktivasi/reactivasi mengecek Effective Feature `tenant_portal` dan Company active. Paket/override OFF menghasilkan pesan “Tenant Portal tidak tersedia pada paket Company ini.” Owner/Operator tidak memiliki jalur bypass; override Platform yang efektif tetap dihormati.

## 15. Company isolation

Tenant CRUD Property/Room validation, Contract service, readiness query, dan portal actions semuanya dibatasi Current Company. Tenant asing menghasilkan 404. Tenant, User, Room, Property, Contract, dan Company diverifikasi konsisten sebelum activation.

## 16. Tenant role

Role team-scoped `tenant` disinkronkan hanya dengan `TenantPortalPermissions::ALL` (`tenant.*`). Test memastikan permission set canonical dan memastikan akun tidak mendapat membership `company_users`. Permission admin seperti `view tenants` atau `view bills` tidak masuk safe role.

## 17. Manual UI scenario

Scenario manual direpresentasikan oleh actual HTTP test: admin Current Company membuat “Tenant Test Manual” dengan historical precision Unknown, memilih Room, menyimpan current agreement monthly Rp1.000.000 dengan anchor/next due date, membuka Detail Tenant, mengaktifkan portal, dan membuat User. Notification reset dikirim; setelah password diset, login diarahkan ke `/saya`. Portal self-scope, announcement Company, penolakan admin dashboard, dan cross-tenant access juga dilindungi suite portal existing.

## 18. HTTP lifecycle

Teruji melalui request nyata: POST Tenant → redirect form Contract, POST Contract → redirect Detail Tenant, POST activation/resend/deactivate/reactivate → redirect dengan flash, POST login → `/saya`, dan logout/login lifecycle melalui suite Breeze/portal. Pengujian bukan hanya pemanggilan service.

## 19. Security

Kontrol yang teruji mencakup company ownership, feature gate, incomplete readiness, duplicate/existing User, linked User conflict, safe role, tidak adanya membership Tenant, deactivate gate, tenant admin denial, login redirect, dan self/company isolation. Activity log dibuat untuk activate/link, resend, deactivate, dan reactivate.

## 20. Tests

- `php artisan optimize:clear`: PASS.
- `php artisan migrate --force`: PASS, Nothing to migrate.
- Targeted onboarding + portal regression: PASS, 26 tests / 248 assertions.
- `tests/Feature/ManualTenantOnboardingTest.php`: PASS, 4 tests / 34 assertions.
- `php artisan test`: PASS, 239 tests / 1.843 assertions, 156,16 detik.
- `git diff --check`: PASS.

## 21. Production build

PASS memakai Node `v22.23.1`: Vite 7.3.6, 2.712 modules transformed, build sekitar 10,47 detik. PATH default Laragon masih menunjuk Node 20.16.0 sehingga build harus dijalankan dengan Node 22 pada PATH. Warning chunk >500 kB adalah warning existing dan tidak menggagalkan build; dependency tidak diturunkan.

## 22. Files changed

File utama STEP ini:

- `app/Http/Controllers/Admin/TenantController.php`
- `app/Http/Controllers/Admin/RentalContractController.php`
- `app/Http/Controllers/Admin/TenantPortalAccountController.php`
- `app/Http/Requests/Tenant/StoreTenantRequest.php`
- `app/Http/Requests/Tenant/UpdateTenantRequest.php`
- `app/Http/Requests/Tenant/ActivateTenantPortalRequest.php`
- `app/Http/Requests/RentalContract/StoreRentalContractRequest.php`
- `app/Services/TenantService.php`
- `app/Services/RentalContractService.php`
- `app/Services/TenantPortalAccountService.php`
- `resources/js/Pages/Tenants/Create.vue`
- `resources/js/Pages/Tenants/Edit.vue`
- `resources/js/Pages/Tenants/Show.vue`
- `resources/js/Pages/RentalContracts/Create.vue`
- `routes/web.php`
- `tests/Feature/ManualTenantOnboardingTest.php`
- `tests/Feature/TenantPortalFoundationTest.php`
- `tests/Feature/TenantManagementTest.php`

## 23. Migration changes

Tidak ada migration baru atau migration existing yang diubah pada STEP ini. `migrate:fresh` tidak dijalankan. Demo data tidak dihapus.

## 24. Known limitations

- Delivery email real bergantung pada konfigurasi mail production; local-safe flow mengikuti mailer existing dan tidak menampilkan token/password di UI.
- Resend mengikuti throttle password broker Breeze (default sekitar 60 detik).
- Bundle frontend masih memiliki warning ukuran chunk existing; tidak memblokir onboarding atau build production.
- Audit ini tidak melakukan hosting dan tidak mengirim email ke mailbox production.

## 25. Verdict

**READY FOR REAL TENANT DATA INPUT**

Tenant dapat dibuat manual, current agreement dan schedule dapat diisi manual, User dapat dibuat/link secara transactional dari UI, password tetap hanya diketahui Tenant, login mengarah ke `/saya`, self/company isolation terjaga, deactivate langsung memblokir portal, full regression lulus, dan production build lulus.
