# STEP 6 — Production Readiness Report

Tanggal audit: 25 Agustus 2026  
Branch: `feature/security-authorization`  
Scope: audit dan perbaikan production blocker untuk staging/pilot; tidak ada deployment yang dilakukan.

## 1. Executive readiness summary

MasterKos siap dibawa ke staging setelah operator deployment mengisi secret dan domain production. Blocker seed demo, bootstrap Platform Admin, dokumentasi environment, proxy awareness, internal-login mail handling, rate limit reset, dan migration bootstrap Company kosong telah diperbaiki. Backend, cache production, migration, scheduler, private-file isolation, serta frontend build telah diverifikasi.

## 2. Environment

`.env.example` sekarang mendokumentasikan baseline production:

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`;
- MySQL/MariaDB connection lengkap tanpa secret nyata;
- database cache/session/queue;
- SMTP, daily log dan retention;
- secure session cookie dan SameSite;
- `TENANT_LOGIN_DOMAIN` dan opt-in `TRUSTED_PROXIES`.

Production wajib membuat `APP_KEY` satu kali dengan `php artisan key:generate`. Jangan mengganti key setelah aplikasi menyimpan encrypted data tanpa rencana rotasi. `.env` tidak boleh masuk Git.

## 3. Database/migration

Target MariaDB 11.4/MySQL kompatibel dengan tipe, foreign key, unique constraint, dan index yang digunakan. `php artisan migrate:status` menunjukkan seluruh migration existing telah berjalan. `php artisan migrate --force` non-interaktif berhasil.

Migration lama `2026_08_16_010200` membuat Company JUMONO walaupun database fresh. Migration additive `2026_08_25_020000_remove_empty_legacy_bootstrap_company` memperbaikinya tanpa mengubah migration lama: hanya bootstrap JUMONO yang benar-benar kosong tanpa property, tenant, atau membership yang dihapus. Company development berisi data tidak dihapus.

Tidak ada `migrate:fresh`. Simulation database fresh terjadi melalui test suite SQLite; database development hanya menerima migration additive tersebut.

## 4. Seeder strategy

Gunakan hanya:

```bash
php artisan db:seed --class=Database\\Seeders\\ProductionSeeder --force
```

`ProductionSeeder` bersifat idempotent dan hanya menjalankan Role/Permission, Feature/Plan registry, serta safe Tenant Portal role. Ia tidak membuat User, Company, property, tenant, room, bill, atau acceptance data.

`DatabaseSeeder`, `UserSeeder`, `DemoDataSeeder`, `TenantPortalDemoSeeder`, `SaasAcceptanceDemoSeeder`, `JumonoSeptemberBillingSeeder`, dan seeder demo lain tidak boleh dijalankan di production.

## 5. Platform admin bootstrap

Setelah production seed, jalankan secara interaktif:

```bash
php artisan platform-admin:create
```

Command meminta nama, email, password, dan konfirmasi. Password disembunyikan, divalidasi, di-hash oleh model, tidak dicetak, dan assignment platform role dilakukan dalam transaction. Tidak ada credential default atau hardcoded.

## 6. Frontend build

- `package-lock.json` tersedia (lockfile v3).
- Build memakai Node **22.23.1**.
- `npm run build`: PASS, 2713 modules transformed, output di `public/build`.
- Node/Vite dev server tidak diperlukan saat runtime production.

Warning non-blocking: chunk ApexCharts sekitar 518 kB dan app sekitar 943 kB sebelum gzip. Ini optimization backlog, bukan blocker staging.

## 7. Storage

- Default `local` mengarah ke `storage/app/private`.
- Tenant documents dan maintenance attachments disimpan pada disk private.
- Tenant download selalu resolve record melalui `TenantPortalContext`/self-scoped query sebelum stream download.
- Admin Tenant Document download resolve melalui company-scoped service/policy.
- Response memakai nama file terkontrol dan tidak mengekspos raw filesystem path.
- Room images memakai `public` karena merupakan aset tampilan non-sensitive.
- `public/storage` hanya boleh menunjuk `storage/app/public`; jangan memindahkan tenant documents ke sana.

Production permission: web/PHP-FPM user harus memiliki write pada `storage/` dan `bootstrap/cache/`, misalnya owner deploy, group web server, directory mode `775` dan file `664` sesuai umask. Jangan gunakan `chmod -R 777`.

## 8. Queue

Audit tidak menemukan Job/Notification aplikasi yang mengimplementasikan `ShouldQueue`; bill/reminder scheduler saat ini bekerja sinkron dan transactional. Karena `.env.example` memakai `QUEUE_CONNECTION=database` dan tabel jobs/failed_jobs tersedia, worker disarankan tetap dijalankan agar future/framework queued work tidak menumpuk:

```ini
[program:masterkos-worker]
command=php /opt/apps/masterkos/current/artisan queue:work database --sleep=3 --tries=3 --timeout=90 --max-time=3600
directory=/opt/apps/masterkos/current
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
```

Gunakan Supervisor atau systemd, bukan terminal interaktif. Setelah release: `php artisan queue:restart`.

## 9. Scheduler

`php artisan schedule:list` berhasil dan memuat:

- `bills:generate` setiap hari 00:05;
- `tenant-reminders:generate` setiap jam;
- keduanya memakai `withoutOverlapping()`.

Cron production:

```cron
* * * * * cd /opt/apps/masterkos/current && php artisan schedule:run >> /dev/null 2>&1
```

Sesuaikan path release aktual; jangan hardcode path Windows/local.

## 10. Billing/reminder

Generator mengiterasi Company active tanpa session, memakai Company timezone dengan fallback Asia/Jakarta, row lock/transaction, unique/idempotency safeguards, skip schedule incomplete, dan tidak membuat ulang bill period yang sama. Reminder memeriksa entitlement/company/tenant portal state dan memakai unique idempotency key. Targeted billing tests lulus.

## 11. Timezone

Application fallback sekarang configurable melalui `APP_TIMEZONE`, default Asia/Jakarta. Company memiliki timezone default Asia/Jakarta. Billing, reminder, announcement visibility, due dates, dan business date menggunakan timezone Company, bukan timezone server implicit. Server dapat tetap UTC bila PHP/OS dikelola konsisten.

## 12. Session

Database session cocok untuk pilot single VPS dan tetap kompatibel bila web instance ditambah. Production memakai `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=lax`; `SESSION_DOMAIN` sebaiknya `null` untuk satu hostname. Pastikan table sessions tersedia (sudah ada di migration).

## 13. Cache

Database cache table tersedia. Command berikut berhasil:

- `php artisan config:cache`
- `php artisan route:cache`
- `php artisan view:cache`

Tidak ada closure/config blocker pada route cache. Setelah verifikasi, local cache dibersihkan kembali. Production boleh memakai `php artisan optimize` atau tiga cache command eksplisit setelah `.env` final.

## 14. HTTPS/proxy

`APP_URL` wajib URL HTTPS production. `TRUSTED_PROXIES` menerima daftar IP/CIDR proxy yang benar-benar dipercaya. Forwarded headers baru dipercaya bila daftar ini diisi; wildcard tidak menjadi default. Nginx/Cloudflare harus meneruskan host dan proto asli. Dengan APP_URL dan proxy benar, redirect/reset/assets menghasilkan HTTPS, bukan localhost.

Nginx document root wajib `/opt/apps/masterkos/current/public`; blok akses dotfile termasuk `.env`, nonaktifkan directory listing, dan hanya teruskan PHP front controller yang diperlukan.

## 15. Reset Access

Admin Reset Akses menggunakan Laravel password broker. Token tersimpan hashed, expire 60 menit, throttle broker 60 detik, single-use, dan tidak dicatat di Activity Log. URL memakai named route; domain/scheme mengikuti request proxy yang dipercaya dan APP_URL production.

Endpoint activate/resend tenant sekarang memiliki throttle `6/minute`. Login public sudah memakai RateLimiter 5 attempt; forgot/reset password POST memakai `throttle:6,1`.

## 16. Mail

Owner/Admin ber-email nyata tetap memakai Breeze forgot-password melalui SMTP. Login internal `@TENANT_LOGIN_DOMAIN` tidak mempunyai mailbox: public forgot-password memberi generic success tetapi tidak membuat token dan tidak mengirim notification. Tenant recovery tetap melalui scoped Admin Reset Akses dan link dikirim manual, tanpa password plaintext.

SMTP credential hanya di `.env`. Lakukan test delivery staging ke alamat nyata sebelum pilot.

## 17. Logging

Production default: channel `daily`, level `warning`, retention 14 hari. Ini mencegah single log tumbuh tanpa rotasi. Audit reset-access memastikan token tidak masuk Activity Log. Password, DB credential, dan full sensitive request tidak dicatat oleh kode aplikasi.

Tambahkan monitoring disk/logrotate OS sesuai VPS. Jangan mengaktifkan `APP_DEBUG` atau `LOG_LEVEL=debug` jangka panjang di production.

## 18. Security configuration

- `APP_DEBUG=false` mencegah stack trace, SQL, dan path lokal ditampilkan.
- CSRF/session lifecycle Breeze dipertahankan.
- Public registration tetap 404.
- Company/Tenant self scope dan private downloads memiliki regression tests.
- Password tetap hashed; reset token tidak di-log.
- Proxy trust opt-in, cookie secure, sensitive disk private.
- `APP_KEY` harus tersedia tetapi tidak boleh dirotasi sembarang.
- CORS default tidak diperluas; tidak ada public cross-origin API requirement.

Security headers seperti HSTS/CSP/X-Frame-Options dapat dipasang di Nginx staging setelah memastikan domain/assets final. HSTS jangan diaktifkan sebelum HTTPS valid untuk seluruh hostname.

## 19. Health check

Laravel health route existing `GET /up` aktif dan berhasil boot. Response tidak memuat env, credential, stack trace, atau path filesystem. Untuk pilot, liveness ini cukup. DB readiness dapat dipantau terpisah dari deployment command/migration dan smoke login agar endpoint publik tidak membocorkan detail database.

## 20. Backup

Backup minimum sebelum setiap release/migration:

1. consistent MySQL/MariaDB dump;
2. `storage/app/private` dan upload public yang dibutuhkan;
3. `.env`, Nginx, Supervisor/systemd, dan cron dalam secret/config backup terbatas;
4. catat Git commit/release dan checksum backup.

Restore minimum: hentikan write/maintenance mode, restore DB dan storage dari timestamp yang sama, pasang `.env`/APP_KEY yang sama, deploy compatible code, jalankan cache, lalu smoke test. Uji restore di staging; backup yang belum pernah direstore belum dianggap terverifikasi.

## 21. Demo vs production data

Production tidak menjalankan `DatabaseSeeder`. Migration korektif mencegah database fresh menyisakan Company JUMONO kosong. Wisma Karunia/Jumono existing tidak otomatis dianggap client production. Pilihan nanti harus eksplisit: buat Company real fresh melalui Platform UI, atau rencanakan migrasi/rename data existing setelah backup dan review. Audit ini tidak memindahkan data client.

## 22. Deployment architecture

Proposal pilot non-Docker:

- `/opt/apps/masterkos/releases/<timestamp>` dan symlink `/opt/apps/masterkos/current`;
- Nginx ke `current/public`;
- PHP 8.3 FPM;
- MariaDB/MySQL lokal atau managed;
- shared `.env`, `storage/app/private`, dan bila diperlukan `storage/app/public`;
- Supervisor/systemd queue worker;
- system cron scheduler;
- Node hanya pada build host/deployment step.

## 23. Deployment commands

Urutan release baru (sesuaikan user/path):

```bash
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci
npm run build
php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\ProductionSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Pada instalasi pertama, jalankan `php artisan platform-admin:create`. Pastikan permission storage/cache sebelum switch symlink. `storage:link` hanya diperlukan untuk aset public dan tidak membuka disk private.

Untuk migration singkat additive ini, pilot dapat memakai maintenance mode bila ingin menghindari request di tengah release:

```bash
php artisan down --retry=60
# migrate, seed production, cache, switch/restart
php artisan up
```

## 24. Rollback

- Code: arahkan symlink ke previous tested release dan restart PHP-FPM/queue.
- Database: jangan otomatis `migrate:rollback` di production. Migration data/ownership lama memiliki rollback yang sengaja dibatasi; restore backup atau forward-fix setelah analisis.
- File: restore storage dan DB dari snapshot timestamp yang sama.
- APP_KEY: selalu gunakan key yang sama dengan data backup.
- Bila migration baru sudah menerima write yang bergantung schema baru, code-only rollback mungkin tidak cukup.

## 25. Smoke-test checklist

Setelah staging deploy:

- Guest: `/up`, `/` → `/login`, `/login`, invalid login, register 404.
- Platform: bootstrap/login Super Admin, Platform Companies.
- Owner: login, dashboard, tenant list/create, contract, bill, payment, private document download.
- Operator: login, current Company/menu/permission benar, tidak ada Platform menu.
- Tenant: internal login, `/saya`, profile/room/contract/bill/notification, self-only download, logout/login kembali.
- Isolation: Company A tidak membuka record Company B; Tenant A tidak membuka/download Tenant B.
- Reset: admin generate Reset Akses dan URL HTTPS production; token single-use.
- Scheduler: `schedule:list`; jalankan bill/reminder hanya setelah backup/data staging siap dan periksa idempotency.
- Runtime: queue worker running, cron firing, logs rotating, no 500/stack trace.

Android/iOS physical-device smoke test tetap staging task non-blocking karena device fisik tidak tersedia pada audit CLI ini.

## 26. Test results

- `php artisan optimize:clear`: PASS.
- `php artisan migrate:status`: seluruh migration Ran.
- `php artisan migrate --force`: PASS; migration korektif diterapkan tanpa menghapus Company berisi data.
- `php artisan schedule:list`: PASS.
- Production-readiness tests: 4 passed, 16 assertions.
- Targeted security/billing/portal/private document: 34 passed, 200 assertions.
- Full suite: **262 passed, 2011 assertions**, 132.84 detik.
- Config/route/view cache: PASS.
- Node: **22.23.1**.
- `npm run build`: **PASS**, 2713 modules, 24.18 detik.

## 27. Production blockers

Tidak ada blocker kritis yang tersisa di repository untuk staging. Deployment tetap harus berhenti bila APP_KEY, HTTPS APP_URL, DB credential, SMTP, writable storage/cache, cron, atau backup belum disiapkan pada server—itu adalah prerequisite environment, bukan nilai yang boleh di-commit.

## 28. Warnings

- Frontend memiliki chunk besar; non-blocking untuk pilot, pantau load time jaringan seluler.
- Worker belum dibutuhkan oleh task aplikasi saat ini tetapi tetap disiapkan untuk `QUEUE_CONNECTION=database`.
- SMTP delivery dan trusted proxy harus diuji pada domain staging nyata.
- Backup restore drill dan real-device smoke test belum dapat dilakukan secara lokal.
- Existing dirty worktree berisi seluruh tahap sebelumnya; jangan deploy langsung dari working tree yang belum direview/tagged.

## 29. Files changed

- `.env.example`
- `config/app.php`
- `bootstrap/app.php`
- `routes/auth.php`
- `routes/web.php`
- `app/Http/Controllers/Auth/PasswordResetLinkController.php`
- `app/Console/Commands/CreatePlatformAdmin.php`
- `database/seeders/ProductionSeeder.php`
- `database/migrations/2026_08_25_020000_remove_empty_legacy_bootstrap_company.php`
- `tests/Feature/ProductionReadinessTest.php`
- `STEP_6_PRODUCTION_READINESS_REPORT.md`

## 30. Verdict

**READY FOR STAGING DEPLOYMENT**

Verdict ini untuk staging/pilot deployment preparation, bukan izin deploy otomatis atau input data client real.
