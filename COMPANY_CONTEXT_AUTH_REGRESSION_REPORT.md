# Company Context / Authentication Regression Report

## 1. Root Cause

Root cause bukan database, Plan assignment, atau cache. Masalah berada pada lifecycle middleware Inertia:

1. `HandleInertiaRequests` adalah middleware `web` dan memanggil `share()` sebelum route middleware dijalankan.
2. `CompanyContext::resolve()` sebelumnya hanya dipanggil oleh route middleware `company.context`.
3. Shared props hanya membaca `CompanyContext::current()` tanpa melakukan resolve dari session/membership.
4. Pada request production baru, scoped service belum memiliki in-memory Current Company ketika `share()` berjalan.
5. Akibatnya payload Inertia berisi `auth.current_company = null` dan `features = []`, meskipun route business sesudahnya berhasil me-resolve Company.

Test STEP 4.2 tidak menangkap kondisi ini karena fixture `SetsCompanyContext` memanggil `CompanyContext::set()` langsung pada container sebelum request. Ini membuat in-memory context tersedia lebih awal daripada lifecycle browser nyata.

## 2. Kenapa Menu Awalnya Normal

Halaman awal dapat memakai props/state dari request yang sebelumnya masih memiliki context yang diinisialisasi, atau tampak normal sebelum response Inertia berikutnya mengganti page props. Backend route sendiri tetap dapat berjalan karena `company.context` me-resolve Company setelah shared props sudah dihitung.

## 3. Kenapa Kemudian Menu Hilang

Pada navigation Inertia berikutnya, shared `features` dihitung saat `CompanyContext::current()` masih `null`. `useFeatures()` menerima array kosong, sehingga seluruh item yang mempunyai feature key disembunyikan.

Resolver tidak mengubah Company dan tidak memakai cache. Empty feature set adalah konsekuensi input Current Company yang belum di-resolve pada tahap shared props.

## 4. Kenapa Current Company Tidak Tersedia

Current Company mempunyai dua bentuk state:

- persistent request-to-request: session key `current_company_id`;
- request-local: property `$currentCompany` pada scoped `CompanyContext` service.

Session sebenarnya dapat tetap benar, tetapi `current()` hanya membaca property request-local dan tidak otomatis membaca session. Hanya `resolve($user)` yang memvalidasi session terhadap active membership, memilih membership default/fallback, menulis session, dan mengisi property tersebut.

Karena `share()` berjalan sebelum `company.context`, property request-local belum terisi.

## 5. Kenapa Activity Log Masih Muncul

Activity Log adalah satu-satunya Sidebar child tanpa feature key. Helper `hasFeature()` sengaja menganggap item tanpa key sebagai tidak memerlukan entitlement, sehingga item tersebut tetap lolos berdasarkan permission ketika feature list kosong.

Activity Log saat ini juga memakai query global dan belum mempunyai ownership/feature registry Company. Item tersebut dihapus dari Company Sidebar agar tidak menjadi pengecualian menyesatkan. Endpoint existing tetap diperlakukan sebagai platform/legacy permission route sampai ownership-nya dirancang secara eksplisit.

## 6. Kenapa Logout Menyebabkan Login Tampak Hilang

Auth route tidak pernah dipasangi `company.context` atau `feature.access`. Namun lifecycle sebelumnya tidak membersihkan object `CompanyContext` secara eksplisit pada logout dan shared props tidak membangun state secara konsisten untuk setiap authenticated request. Dalam SPA navigation, kombinasi props kosong/stale tersebut membuat UI tampak tidak sesuai status session.

Logout sekarang memanggil `CompanyContext::clear()` sebelum Breeze logout dan session invalidation. Request guest berikutnya tidak melakukan Company resolve dan menerima `auth.user = null`, `auth.current_company = null`, serta `features = []`; `/login` tetap dapat dirender.

## 7. Middleware Lifecycle

Lifecycle setelah fix:

```text
Guest request
  -> EnsureActiveUser (no-op)
  -> Inertia share (tidak resolve Company)
  -> guest/auth route

Authenticated request
  -> EnsureActiveUser
  -> Inertia share: resolve session/default active membership
  -> auth.current_company + effective features
  -> auth
  -> company.context (memakai resolved context dan mengatur Spatie team)
  -> feature.access
  -> permission
  -> policy/service
```

Guest `/dashboard` tetap dihentikan oleh `auth` dan diarahkan ke `/login` sebelum `company.context`. Authenticated user tanpa active membership mendapat denial existing “Pilih perusahaan aktif untuk melanjutkan.”

## 8. Inertia Shared Props

`HandleInertiaRequests` sekarang:

- memanggil `resolve($user)` hanya bila user authenticated;
- memakai hasil resolve yang sama untuk notification Company, `auth.current_company`, dan effective features;
- tidak memanggil EffectiveFeatureService untuk guest;
- tidak membaca `company_id` dari frontend;
- membagikan empty feature list secara aman untuk guest atau user tanpa active Company.

## 9. Session / Current Company Behavior

- Login: setelah session regeneration, default Company di-resolve melalui active membership.
- Default: `is_default` mendapat prioritas; fallback adalah active accessible Company terurut nama. Tidak ada hard-coded ID/Jumono.
- Refresh/navigation: `current_company_id` dibaca dan divalidasi ulang pada setiap request.
- Switch: `CompanyContext::set()` hanya menerima Company dengan active membership dan menulis session.
- Logout: Company context dan authentication session dibersihkan.
- Login berikutnya: default active membership dipilih kembali sesuai architecture existing.
- Cache effective features: tidak ada.

## 10. Fix

Perubahan yang diterapkan:

1. Resolve authenticated Current Company sebelum Inertia shared props dihitung.
2. Gunakan satu resolved Company untuk current company, notifications, dan feature payload.
3. Resolve default membership segera setelah login/session regeneration.
4. Clear CompanyContext secara eksplisit saat logout sebelum session invalidation.
5. Hapus Activity Log dari Company Sidebar karena belum mempunyai Company feature/ownership yang valid.

Tidak ada hardcode Company, bypass middleware, penghapusan feature protection, migration, perubahan password demo, atau perubahan database.

## 11. Regression Tests

`CompanyContextAuthRegressionTest` menggunakan flow HTTP login sebenarnya dan tidak menyuntikkan Current Company ke service. Coverage:

- guest `/login` = 200 dan safe empty Company/features;
- guest `/dashboard` redirect login;
- login `admin@kosmanager.test` berhasil;
- default active membership menjadi Current Company;
- effective features tersedia;
- dashboard, refresh, Rooms navigation, dan refresh berikutnya mempertahankan Company/features;
- switch Company tersimpan melewati refresh/navigation;
- logout membersihkan auth dan Company session;
- `/login` tersedia setelah logout;
- authenticated user tanpa active membership ditolak pada Company route;
- feature enabled allowed dan disabled 403;
- Activity Log tetap memerlukan authentication/platform permission boundary.

Targeted result: 26 tests, 205 assertions — PASS (regression, feature enforcement, dan Company Context).

## 12. Full Test Result

- `php artisan optimize:clear`: PASS.
- PHP syntax validation: PASS.
- Full `php artisan test --compact`: 165 tests, 1084 assertions — PASS.
- `git diff --check`: PASS.

Tidak dijalankan `migrate:fresh`, data demo tidak dihapus, dan password `admin@kosmanager.test` tidak diubah.

## 13. Files Changed

Fix regression:

- `app/Http/Middleware/HandleInertiaRequests.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `resources/js/Components/Sidebar.vue`
- `tests/Feature/CompanyContextAuthRegressionTest.php`
- `COMPANY_CONTEXT_AUTH_REGRESSION_REPORT.md`

## 14. Remaining Risks

- Belum ada dedicated Company selection page. Authenticated user tanpa active membership tetap mendapat HTTP 403 existing; user dengan satu atau beberapa active memberships mengikuti default/fallback dan existing switch endpoint.
- UI Company switcher tidak ditemukan pada frontend current, walaupun secure switch endpoint tersedia.
- Activity Log masih memakai global legacy schema/query tanpa `company_id`. Karena itu item tidak ditampilkan sebagai Company menu; ownership isolation atau klasifikasi platform final perlu tahap tersendiri sebelum dipublikasikan kembali.
- Test lama yang menyuntikkan CompanyContext langsung dapat kembali menutupi lifecycle browser. Regression test baru harus dipertahankan sebagai guard berbasis login/session nyata.

## 15. Koreksi Berdasarkan Audit Browser Runtime (23 Agustus 2026)

Klaim pada bagian 1 bahwa root cause "bukan database" terlalu luas. Audit ulang menemukan bukti runtime tambahan yang tidak tercakup laporan awal. Request browser authenticated tercatat gagal ketika `HandleInertiaRequests` membangun shared prop `auth.user.roles`:

```text
SQLSTATE[42S22]: Unknown column 'model_has_roles.company_id'
HandleInertiaRequests.php -> User::getRoleNames()
```

Konfigurasi Spatie sudah mengaktifkan teams dengan foreign key `company_id`, tetapi database aplikasi yang benar-benar berjalan pada request gagal belum mempunyai kolom team tersebut. Credential login dapat berhasil, lalu response Dashboard gagal 500 ketika shared props dibangun. Dari browser, gejalanya terlihat sebagai login yang tidak bekerja.

Automated test melewatkannya karena `RefreshDatabase` selalu membangun skema terbaru di database test. Fixture juga membuat membership/plan yang lengkap. Kelulusan PHPUnit dengan demikian tidak membuktikan migration sudah diterapkan pada database runtime yang dipakai browser.

Migration `2026_08_16_020000_add_company_teams_to_permission_tables` sekarang berstatus `Ran`; kolom `company_id` tersedia pada `roles`, `model_has_roles`, dan `model_has_permissions`. Tidak dilakukan `migrate:fresh`, reset database, perubahan password, hardcode Company, atau bypass middleware.

## 16. Actual Request Lifecycle dan Browser Acceptance

Verifikasi final memakai MySQL runtime, session driver `database`, server `http://127.0.0.1:8000`, dan Chrome 151 melalui DevTools Protocol:

1. `GET /login` merender halaman Login. Asset Vite `@vite/client`, `app.js`, dan `Login.vue` masing-masing HTTP 200.
2. Submit form browser mengautentikasi `admin@kosmanager.test`, meregenerasi session, dan menuju `/dashboard`.
3. Request Dashboard me-resolve membership active/default menjadi Company Jumono ID 1.
4. Inertia page state memuat `auth.current_company = Jumono` dan 24 effective feature keys.
5. Hard refresh Dashboard mempertahankan Company dan feature list.
6. Navigasi ke `/tenants` berhasil dan menampilkan data; hard refresh tetap konsisten.
7. Tombol UI `Keluar` melakukan logout dan browser kembali ke `/`; halaman `/login` dapat dibuka normal.
8. Login kedua kembali ke Dashboard dengan Company Jumono dan feature list yang sama.

Tidak ada `Runtime.exceptionThrown` atau browser console/log error pada acceptance run final.

## 17. HTTP, Session, Inertia, dan Data Verification

- Route `GET /login`, `POST /login`, dan `POST /logout` tersedia.
- `/login` tidak memakai `company.context`, `feature.access`, permission, atau policy middleware.
- Guest Login mempunyai `auth.user = null`, `auth.current_company = null`, dan `features = []`.
- Cookie `kosmanager-session` bersifat HttpOnly, Secure false untuk HTTP lokal, SameSite Lax; XSRF cookie tersedia. Seluruh acceptance run konsisten memakai host `127.0.0.1`.
- Akun admin active dan password seed cocok tanpa diubah.
- Membership Jumono active dan `is_default = true`; plan Basic active; 42 feature definitions tersedia.
- Authenticated Dashboard/Tenants membawa Company Jumono dan 24 effective keys, termasuk `dashboard`, `rooms`, dan `tenants`.
- Tidak ada exception login/dashboard baru pada Laravel log setelah run final. Error schema lama di atas menjelaskan kegagalan manual saat database runtime belum sinkron.

## 18. Regression Guard Tambahan

Flow regression tetap menggunakan POST login dan request HTTP berikutnya tanpa `CompanyContext::set()`. Test lifecycle tersebut sekarang juga memeriksa schema contract tiga tabel permission-team sebelum login. Guard ini membuat dependency skema eksplisit, tetapi `php artisan migrate:status` tetap wajib pada verifikasi deployment karena database test yang fresh tidak dapat mendeteksi migration yang belum dijalankan pada database runtime.

## 19. Final Test Results

- `php artisan optimize:clear`: PASS.
- `CompanyContextAuthRegressionTest`: 6 tests, 142 assertions, PASS.
- Full `php artisan test --compact`: 165 tests, 1087 assertions, PASS.
- Chrome actual-browser acceptance: PASS untuk login, Dashboard, dua refresh, Tenants navigation, logout, dan login kembali.
- Tidak ada commit atau push; branch tetap `feature/security-authorization`.

## 20. Follow-up 403 Session Recovery

Saat user masih melihat `403 Pilih perusahaan aktif untuk melanjutkan`, audit tabel session menemukan dua identity berbeda dari browser lokal:

- session `admin@kosmanager.test`: mempunyai `current_company_id = 1` dan membership Jumono active/default;
- session `superadmin@kosmanager.test`: tidak mempunyai `current_company_id` dan tidak mempunyai membership Company.

Session kedua menyebabkan 403. Karena `/login` memakai middleware guest, user authenticated tanpa Company sebelumnya juga diarahkan kembali ke Dashboard dan terjebak pada 403 sehingga tidak dapat mengganti akun secara normal.

`RequireCompanyContext` sekarang menangani kondisi tersebut dengan aman: Company Context dibersihkan, user di-logout melalui guard web, session di-invalidasi, CSRF token diregenerasi, lalu diarahkan ke Login dengan pesan Indonesia. Tidak ada membership yang dibuat otomatis dan tidak ada Company yang di-hardcode.

Runtime HTTP verification:

- login `superadmin@kosmanager.test` tanpa membership: final HTTP 200 `/login`, guest state, Company null, features kosong, dan recovery message tampil;
- login `admin@kosmanager.test`: final HTTP 200 `/dashboard`, authenticated email benar, Company Jumono, dan effective features tersedia;
- frontend production build: PASS;
- targeted regression: 6 tests, 162 assertions, PASS.
- combined Company Context/feature boundary tests: 16 tests, 198 assertions, PASS.
- final full suite after recovery-boundary fix: 165 tests, 1107 assertions, PASS.
