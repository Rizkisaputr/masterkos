# Tenant Portal Credential Simplification Report

Tanggal: 25 Agustus 2026  
Verdict: **READY FOR SIMPLE TENANT CREDENTIAL FLOW**

## 1. Previous access flow

Flow sebelumnya membuat login internal lalu password-reset URL, QR, Salin Link Reset, Reset Akses, dan Preview Portal. Tenant harus membuka link dan membuat password sebelum dapat login.

## 2. New login/password flow

Aktivasi sekarang memvalidasi Current Company, ownership Tenant, entitlement, kontrak dan billing; mengalokasikan login internal immutable; membuat password awal; membuat User; menetapkan role Tenant aman; menghubungkan `tenants.user_id`; mengaktifkan portal; dan mencatat activity dalam transaksi. Tenant langsung dapat login ke `/saya` memakai kredensial tersebut.

## 3. Initial password generation

Format adalah `{COMPANY_CODE}-{RANDOM}`, contoh `WK-58A9K2PQ`. Kode dinormalisasi uppercase alphanumeric. Random part memakai delapan karakter dari alphabet tanpa karakter ambigu dan dialokasikan dengan `random_int()`, yaitu CSPRNG PHP. Nomor kamar, waktu, sequence, nama, telepon, dan data pribadi tidak digunakan.

Password diberikan kepada cast `hashed` Laravel pada model User. Database hanya menerima hash; plaintext tidak disimpan permanen.

## 4. One-time credential display

Flash Inertia hanya memuat `login` dan `initial_password`. Card sukses menampilkan keduanya serta warning “Password hanya ditampilkan sekali”. Setelah request berikutnya/refresh, flash hilang dan password tidak dapat dimuat ulang. Fingerprint print sementara juga dibuang ketika halaman Detail Tenant dibuka tanpa credential flash.

## 5. Copy/Print Access

`Salin Akses` menyalin satu blok berisi brand/nama kos, nama Tenant, login, dan password awal/baru, dengan toast Bahasa Indonesia. Tidak ada tombol Salin Login terpisah.

Print card dibuat on demand melalui POST + CSRF. Endpoint memvalidasi Tenant Current Company, linked User, login, dan fingerprint credential pada session. Fingerprint ditarik sekali saat print sehingga request print kedua ditolak. Card tidak disimpan sebagai file dan memuat nama kos, Tenant, kamar, login, password, instruksi login, dan peringatan penyimpanan aman.

## 6. Reset Password

Action active berubah menjadi `Reset Password` dengan konfirmasi bahwa password lama langsung tidak berlaku. Backend membuat password acak baru, memperbarui hash User, merotasi `remember_token`, menghapus password-reset token User, dan—bila session driver database—menghapus sesi aktif User. Password lama gagal dan password baru berhasil login. Hasil baru hanya tampil sekali dan dapat disalin/dicetak.

## 7. Tenant change password

Profil Saya sekarang menyertakan form Ubah Password Laravel existing: Password Saat Ini, Password Baru, dan Konfirmasi. Route serta controller Breeze existing dipertahankan, termasuk rule `current_password`, password defaults, confirmation, dan hashing.

## 8. Removed UI/actions

Dihapus dari Tenant Portal Access:

- Salin Login terpisah;
- Salin Link Reset;
- panel reset URL;
- QR reset password;
- Reset Akses berbasis link;
- Preview Portal.

Forgot Password Breeze global tetap tersedia untuk Owner/Admin yang memiliki email nyata.

## 9. Deactivate/reactivate

Active normal hanya menampilkan Login, Reset Password, dan Nonaktifkan Portal. Deactivated hanya menampilkan Login dan Aktifkan Kembali. Reactivate mempertahankan login dan hash password existing serta tidak pernah mengekspos password lama.

## 10. Security

- Plaintext password tidak masuk database, model persistence, Activity Log, atau application log.
- Activity Log reset hanya menyimpan User ID dan nama action.
- Generator memakai CSPRNG.
- Semua mutation memakai auth, CSRF, Current Company, permission, dan throttle existing.
- Reset Company lain menghasilkan 404.
- Login internal tetap globally unique dan immutable.
- Print memakai credential fingerprint session sekali pakai; server tidak menyimpan plaintext credential print.
- Laravel Forgot Password dan `password_reset_tokens` tidak dihapus.

## 11. Dead-code cleanup

Route/controller action Preview, `TenantPortalPreviewService`, dan page `Tenants/PortalPreview.vue` dihapus karena hanya dipakai fitur tersebut. `TenantAccessQrService` dan dependency `endroid/qr-code` beserta transitive QR dependencies dihapus. Global password reset Breeze tetap utuh.

## 12. Manual onboarding scenario

Scenario HTTP teruji: Tenant siap onboarding diaktifkan; login internal dan password awal dibuat; password awal langsung berhasil login; redirect menuju `/saya`; route admin tetap ditolak. Setelah admin reset, password lama gagal dan credential baru berhasil. Tenant juga berhasil mengganti password sendiri dari Profil Saya.

## 13. Tests

Targeted credential/onboarding tests: **13 passed, 121 assertions**.  
Targeted credential + auth + Forgot Password: **21 passed, 136 assertions**.

Coverage mencakup generation/format, login, hash-only persistence, no plaintext activity log, one-time flash, one-time print, reset lama/baru, Company isolation, status UI, removal Preview/reset-link/QR, Tenant password change, `/saya`, admin denial, dan Forgot Password Breeze.

## 14. Full regression

`php artisan optimize:clear`: PASS.  
`php artisan test --compact`: **267 passed, 2042 assertions**.  
`composer validate`: PASS.

Composer audit saat dependency QR dihapus melaporkan tidak ada advisory. Percobaan audit ulang berikutnya tidak dapat menghubungi Packagist akibat network sandbox lokal; lock file tidak berubah setelah hasil audit sukses tersebut.

## 15. Production build

Node **22.23.1**, Vite **7.3.6**: PASS.  
2712 modules transformed; build selesai 12.21 detik. Warning chunk >500 kB existing bersifat non-blocking.

## 16. Files changed

- `app/Services/TenantPortalAccountService.php`
- `app/Http/Controllers/Admin/TenantPortalAccountController.php`
- `app/Http/Controllers/Admin/TenantController.php`
- `routes/web.php`
- `resources/js/Pages/Tenants/Show.vue`
- `resources/js/Pages/TenantPortal/Profile.vue`
- `resources/js/Pages/Profile/Partials/UpdatePasswordForm.vue`
- `resources/views/tenants/portal-access-print.blade.php`
- `resources/views/app.blade.php`
- `tests/Feature/InternalTenantLoginTest.php`
- `tests/Feature/ManualTenantOnboardingTest.php`
- `composer.json`
- `composer.lock`
- `TENANT_PORTAL_CREDENTIAL_SIMPLIFICATION_REPORT.md`

Removed dead files:

- `app/Services/TenantAccessQrService.php`
- `app/Services/TenantPortalPreviewService.php`
- `resources/js/Pages/Tenants/PortalPreview.vue`

## 17. Migration changes

Tidak ada migration baru atau perubahan migration existing. Tabel `password_reset_tokens` tetap dipertahankan untuk Breeze Forgot Password.

## 18. Known limitations

- Selective session revocation saat admin reset tersedia otomatis untuk database session driver. Untuk driver non-database, `remember_token` tetap dirotasi tetapi Laravel tidak menyediakan pemetaan semua file session per User secara aman.
- Credential yang sudah disalin/dicetak adalah rahasia yang menjadi tanggung jawab penerima; admin dapat langsung meresetnya bila kartu bocor.
- Warning ukuran bundle frontend existing belum menjadi blocker flow ini.

## 19. Verdict

**READY FOR SIMPLE TENANT CREDENTIAL FLOW**

Tidak ada commit atau push yang dilakukan.
