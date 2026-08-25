# Tenant Portal QR Access Report

Tanggal: 25 Agustus 2026  
Scope: QR Set/Reset Password, print card on-demand, dan perbaikan conditional UI Akses Tenant Portal.

## QR implementation

- Menambahkan `endroid/qr-code ^6.0` sebagai generator QR lokal/server-side.
- QR dirender sebagai SVG data URI sehingga tidak membutuhkan external QR API dan reset URL tidak pernah dikirim ke pihak ketiga.
- Payload QR sama persis dengan Set/Reset Password URL aktif dari Laravel password broker.
- QR hanya dibuat setelah activation/reset access menghasilkan token baru.
- Ukuran sumber QR 320 px dengan margin dan error correction medium; UI membatasi tampilan responsif hingga 288 px tanpa overflow.

## Token security

- QR hanya berisi reset URL existing; tidak berisi plaintext password, password hash, APP_KEY, atau credential lain.
- Token tetap random, disimpan hashed oleh password broker, single-use, dan expire 60 menit sesuai policy existing.
- QR lama otomatis tidak berlaku ketika token dipakai, expired, atau Reset Akses menerbitkan token baru.
- Token tidak ditambahkan ke Activity Log.
- Print endpoint memeriksa host aplikasi, email User yang linked, current Company scope, dan `Password::tokenExists()` sebelum merender kartu.
- Reset URL dikirim ke print endpoint melalui POST/CSRF, bukan query string print dan bukan public storage.

## Portal Access UI

Setelah aktivasi atau Reset Akses, panel menampilkan:

- `Akses sekali pakai siap`;
- Login internal;
- QR Code;
- instruksi scan;
- label single-use/expiry;
- Salin Login;
- Salin Link Reset;
- Cetak Akses.

Login Portal pada section status dirapikan menjadi satu tampilan utama. Duplikasi hanya ada pada panel credential sementara sebagaimana diperlukan saat access token baru dibuat. Reset URL tidak lagi dicetak sebagai teks panjang pada panel.

## Print Access

Print page Blade dibuat on-demand dan memuat:

- KosManager;
- nama Property, dengan fallback Company;
- nama Tenant;
- kamar;
- login internal;
- QR reset aktif;
- instruksi scan dan peringatan masa berlaku.

Password dan token plaintext tidak ditampilkan. Tidak ada PDF atau kartu yang disimpan permanen. Tombol browser print tersedia dan toolbar disembunyikan pada media print.

## Mobile

- QR memakai lebar responsif `width: 100%` dengan batas maksimum yang tetap mudah dipindai.
- Tombol copy/print memiliki minimum touch height 44 px.
- Action membungkus ke beberapa baris pada layar sempit.
- Print card menggunakan lebar maksimal 520 px, margin mobile, dan tidak memiliki horizontal overflow.

## UI conditional fix

Bug berasal dari `v-else` yang terikat ke conditional `accessResult`, bukan ke status portal. Akibatnya Tenant active tanpa flash token dapat melihat `Aktifkan Kembali`.

Conditional sekarang eksplisit:

- pending: Aktifkan Portal;
- active: Salin Login, Reset Akses, Preview Portal, Nonaktifkan Portal;
- deactivated: Aktifkan Kembali.

`Aktifkan Kembali` hanya muncul satu kali di source dan hanya pada cabang `portal_access_status === 'deactivated'`.

## Tests

Targeted suite:

- active Tenant memperoleh QR;
- QR service content sama dengan reset URL;
- QR tidak mengandung plaintext password;
- reset menghasilkan URL dan QR baru;
- token used/expired tidak dapat membuka print card;
- existing password-reset single-use/expiry tetap lulus;
- Company A tidak dapat print Tenant Company B;
- print hanya untuk current Company dan linked User;
- output print tidak menampilkan password/token plaintext;
- active/deactivated conditional UI terverifikasi;
- onboarding dan Tenant Portal UI regression.

Hasil targeted: **22 passed, 273 assertions**.  
Hasil full suite: **267 passed, 2043 assertions**.

`composer validate`: PASS.  
`composer audit --locked`: tidak ada security advisory setelah dependency existing yang terdampak diperbarui ke patched versions:

- `dompdf/dompdf 3.1.6`;
- `guzzlehttp/guzzle 7.15.5`;
- `league/commonmark 2.10.0`.

## Build

- Node: **22.23.1**.
- Vite production build: **PASS**.
- 2713 modules transformed; build selesai 32.11 detik.
- Warning chunk size existing tetap non-blocking.

## Files changed

- `composer.json`
- `composer.lock`
- `app/Services/TenantAccessQrService.php`
- `app/Http/Controllers/Admin/TenantPortalAccountController.php`
- `routes/web.php`
- `resources/js/Pages/Tenants/Show.vue`
- `resources/views/app.blade.php`
- `resources/views/tenants/portal-access-print.blade.php`
- `tests/Feature/InternalTenantLoginTest.php`
- `TENANT_PORTAL_QR_ACCESS_REPORT.md`

Tidak ada migration, penyimpanan token baru, commit, atau push.
