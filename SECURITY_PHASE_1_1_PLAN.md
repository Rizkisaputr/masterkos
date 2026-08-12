# Security Phase 1.1 Plan — User Active Validation

Dokumen ini membatasi rencana pada validasi status aktif user. Implementasi location ownership, tenant ownership, Policy resource, permission, registration policy, dan fitur lain tidak termasuk dalam tahap ini.

## Current Flow

### Laravel Breeze authentication flow

1. Route `GET /login` dan `POST /login` berada dalam group middleware `guest` di `routes/auth.php`.
2. `GET /login` memanggil `AuthenticatedSessionController::create()` untuk merender halaman Inertia `Auth/Login`.
3. `POST /login` memanggil `AuthenticatedSessionController::store(LoginRequest $request)`.
4. Controller memanggil `$request->authenticate()`.
5. `LoginRequest::authenticate()`:
   - memeriksa rate limit berdasarkan kombinasi normalized email dan IP;
   - menjalankan `Auth::attempt()` hanya dengan `email` dan `password` serta pilihan `remember`;
   - menambah hit rate limiter jika authentication gagal;
   - mengembalikan pesan `auth.failed` untuk kegagalan;
   - membersihkan rate limiter jika berhasil.
6. Setelah berhasil, controller meregenerasi session ID dan mengarahkan user ke intended URL atau dashboard.
7. Route aplikasi memakai middleware `auth`; dashboard juga memakai `verified`. Middleware tersebut memastikan ada authenticated user dan, untuk dashboard, email terverifikasi. Keduanya tidak memeriksa `is_active`.
8. Logout dilakukan melalui `AuthenticatedSessionController::destroy()`: guard `web` logout, session di-invalidasi, CSRF token diregenerasi, lalu redirect ke `/`.

### User model dan database status

- `app/Models/User.php` menggunakan Laravel `Authenticatable`, `HasRoles`, `SoftDeletes`, dan cast `is_active` menjadi boolean.
- `is_active` termasuk fillable bersama `last_login_at`.
- Migration `2026_07_14_154731_add_fields_to_users_table.php` menambahkan:
  - `is_active` sebagai boolean dengan default `true`;
  - `last_login_at` sebagai timestamp nullable;
  - soft delete pada user.
- Seeder user secara eksplisit membuat user aktif. `UserFactory` tidak menetapkan `is_active`, sehingga pada test yang memakai database migration nilainya mengikuti default database `true`.
- Tidak ada enum status user. Sumber kebenaran status login saat ini adalah boolean `users.is_active`.
- `last_login_at` tersedia tetapi tidak diperbarui oleh flow login saat ini. Hal tersebut bukan bagian dari perubahan Phase 1.1 ini.

## Problem

### Login user tidak aktif masih diterima

`Auth::attempt($this->only('email', 'password'), ...)` tidak menyertakan `is_active`. User dengan password benar tetap dapat memperoleh authenticated session walaupun `users.is_active = false`.

### Session yang sudah aktif tetap hidup

Pengecekan hanya pada login belum cukup. Jika administrator menonaktifkan user yang sudah login, session database dan remember cookie yang ada masih dapat mengautentikasi request berikutnya. Middleware `auth` hanya memeriksa identitas session, bukan status aktif user.

### Risiko inkonsistensi route

Menambahkan pengecekan manual ke controller atau satu route group mudah terlewat pada route baru, route auth lain, atau group terpisah. Active-user status adalah invariant authentication/session, bukan business rule controller.

### Risiko informasi akun

Jika inactive user mendapat pesan login khusus sementara email/password salah mendapat pesan berbeda, respons tersebut dapat membantu account-status enumeration. Respons login sebaiknya tetap generik.

## Proposed Change

### 1. Tolak inactive user pada credential authentication

Ubah credential yang diberikan oleh `LoginRequest::authenticate()` menjadi email, password, dan syarat `is_active = true`.

Alasan lokasi ini paling tepat:

- `LoginRequest` sudah menjadi satu-satunya boundary untuk validasi credential, throttle, dan `Auth::attempt()` dalam flow Breeze existing.
- Inactive user tidak pernah menjadi authenticated user, sehingga controller tetap tipis dan session tidak perlu dibuat lalu dibatalkan.
- `Auth::attempt()` tetap menangani password hashing secara native; tidak diperlukan query user dan `Hash::check()` manual.
- Kegagalan inactive account dapat memakai pesan generik yang sama dengan invalid credentials dan tetap dihitung oleh rate limiter.

Tidak disarankan menaruh pengecekan hanya di `AuthenticatedSessionController`, `User` accessor, global Eloquent scope, atau hardcoded role logic. Controller bukan pemilik credential rule; accessor tidak mencegah authentication; global scope dapat berdampak pada administrasi user, CLI, seeder, dan relasi; role tidak menentukan aktif/tidaknya akun.

### 2. Putus session inactive user pada request berikutnya

Tambahkan middleware khusus, misalnya `EnsureUserIsActive`, pada web middleware stack. Middleware hanya bertindak jika request mempunyai authenticated user dan `is_active` bernilai false:

1. logout dari guard `web`;
2. invalidasi session;
3. regenerasi CSRF token;
4. redirect ke halaman login dengan pesan Bahasa Indonesia yang tidak memaparkan detail sensitif.

Middleware ditempatkan setelah middleware session/auth state tersedia dalam web stack. Guest request diteruskan tanpa perubahan. Penempatan terpusat dipilih agar session lama, remember-cookie authentication, serta route web authenticated yang ditambahkan kemudian tidak bergantung pada developer mengingat alias middleware baru di setiap group.

Catatan desain:

- Login rejection tetap memakai pesan credential generik untuk mengurangi enumeration.
- Pesan setelah session yang sudah berjalan diputus boleh menjelaskan bahwa akses akun tidak aktif, karena user sebelumnya telah memiliki authenticated session. Pesan tidak boleh memuat data user.
- Implementasi harus mencegah redirect loop pada `/login` dan tetap mengizinkan guest route sesudah session di-invalidasi.
- Check dilakukan pada setiap web request authenticated agar penonaktifan berlaku paling lambat pada request berikutnya. Penghapusan row session secara proaktif saat admin mengubah user berada di luar scope tahap ini.

### 3. Pertahankan schema dan model existing

Tidak diperlukan migration baru dan tidak perlu mengubah cast atau fillable `User`, karena field serta tipe yang dibutuhkan sudah benar. Tidak perlu membuat enum user status hanya untuk boolean aktif/nonaktif.

### 4. Batasan eksplisit tahap ini

Hal berikut tidak dikerjakan dalam Phase 1.1:

- update `last_login_at`;
- menutup public registration;
- mengubah email verification policy;
- role/permission, location ownership, tenant ownership, dan Policy resource;
- memaksa logout seluruh device secara proaktif saat admin menekan tombol nonaktif;
- perubahan UI manajemen user selain yang diperlukan untuk hasil authentication.

Item tersebut harus diputuskan dan dikerjakan pada phase terpisah agar perubahan ini kecil, dapat diuji, dan mudah direview.

## File yang Akan Berubah

| File | Rencana perubahan | Alasan |
|---|---|---|
| `app/Http/Requests/Auth/LoginRequest.php` | Tambahkan `is_active = true` pada credential `Auth::attempt()` tanpa mengubah password handling dan throttle flow Breeze | Menolak inactive user sebelum session terbentuk |
| `app/Http/Middleware/EnsureUserIsActive.php` | File baru untuk logout, invalidate session, regenerate token, dan redirect jika authenticated user tidak aktif | Menangani user yang dinonaktifkan setelah login serta remember session |
| `bootstrap/app.php` | Daftarkan middleware active-user pada web middleware stack di posisi yang tepat | Enforcement terpusat untuk seluruh web request |
| `tests/Feature/Auth/AuthenticationTest.php` | Tambahkan feature tests login aktif/tidak aktif, pesan generik, session aktif yang kemudian dinonaktifkan, dan remember flow | Membuktikan behavior dan mencegah regresi |

File berikut telah dianalisis tetapi tidak direncanakan berubah:

- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`: flow sudah tipis dan benar; controller cukup tetap memanggil `LoginRequest::authenticate()` dan meregenerasi session.
- `app/Models/User.php`: `is_active` sudah fillable dan di-cast boolean.
- `database/migrations/2026_07_14_154731_add_fields_to_users_table.php`: schema sudah menyediakan field yang dibutuhkan dan migration existing tidak boleh diubah.
- `routes/auth.php` dan `routes/web.php`: middleware terpusat pada web stack menghindari perubahan berulang pada route group.
- `resources/js/Pages/Auth/Login.vue`: error Breeze existing dapat menampilkan validation error; perubahan UI hanya diperlukan bila verifikasi implementasi menemukan flash message session-termination belum dapat tampil dengan pattern existing.

Jika saat implementasi ditemukan bahwa posisi append middleware tidak menjamin session sudah dimulai, alternatif terbatas adalah mendaftarkan alias pada `bootstrap/app.php` dan memasangnya pada seluruh authenticated route group di `routes/auth.php` dan `routes/web.php`. Alternatif ini hanya dipakai setelah dibuktikan melalui test; default yang direkomendasikan tetap enforcement terpusat.

## Testing Scenario

### Authentication entry

1. User aktif dengan email/password benar berhasil login, session diregenerasi, dan diarahkan ke dashboard.
2. User tidak aktif dengan email/password benar gagal login dan tetap guest.
3. User tidak aktif dengan password salah tetap gagal dan menerima bentuk error yang sama seperti invalid credentials.
4. Email yang tidak terdaftar tetap menghasilkan error generik yang sama.
5. Repeated inactive login tetap masuk perhitungan throttle dan akhirnya menghasilkan response throttle sesuai behavior Breeze.
6. Nilai database `is_active = 1/0` dibaca benar melalui boolean cast.

### Existing session and remember authentication

7. User aktif yang sudah login dapat mengakses protected route.
8. Setelah user yang sama diubah menjadi tidak aktif di database, request protected berikutnya melakukan logout, invalidasi session, regenerasi token, dan redirect ke login.
9. Session/cookie lama tidak dapat dipakai lagi untuk mengakses protected route setelah logout paksa.
10. User tidak aktif dengan remember cookie tidak memperoleh kembali akses aplikasi.
11. Guest tetap dapat membuka `/`, `/login`, forgot-password, dan route guest lain tanpa redirect loop.
12. Logout normal user aktif tetap bekerja seperti sebelumnya.

### Regression and scope control

13. Middleware tidak mengubah behavior user aktif pada dashboard, profile, dan route berizin.
14. Email verification middleware tetap berfungsi setelah active validation.
15. Password disimpan dan diverifikasi melalui cast `hashed`/Laravel Auth; tidak ada password comparison manual atau logging credential.
16. Test existing `AuthenticationTest` tetap lulus.
17. Tidak ada migration/schema change dan tidak ada perubahan role, permission, location, tenant, atau resource authorization.

## Acceptance Criteria

- Inactive user tidak dapat membuat authenticated session, termasuk melalui remember login.
- User yang dinonaktifkan saat session masih berjalan kehilangan akses paling lambat pada web request berikutnya.
- Login failure tidak membedakan inactive account dari invalid credential.
- Active user dan flow Breeze existing tidak mengalami regresi.
- Enforcement berada pada authentication/session boundary, bukan tersebar di business controller.
- Scope perubahan hanya mencakup file yang tercantum atau alternatif route wiring yang telah dijelaskan dan dibuktikan perlu melalui test.

## Approval Gate

Belum ada source code yang diubah berdasarkan rencana ini. Implementasi hanya dimulai setelah rencana, pilihan middleware terpusat, dan batasan scope di atas disetujui.
