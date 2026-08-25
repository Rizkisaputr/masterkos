# STEP 3C.3F — Final Security Hardening & Security Regression Report

## 1. Security audit summary

Final read-only audit mencakup routes, middleware, controllers, services, Form Requests, policies, models, migrations, Vue, exports, downloads, notifications, dan console commands. Pattern berisiko dievaluasi berdasarkan exploitability, bukan keberadaan teks semata. Temuan yang terbukti membuka isolation gap telah diperbaiki tanpa global scope dan tanpa rewrite architecture.

Status akhir: tidak ada Critical atau High vulnerability yang diketahui masih terbuka pada scope Company ownership.

## 2. Critical findings

Tidak ada Critical finding tersisa. Tenant Document backend sebelumnya sudah private/authorized, tetapi Vue masih membentuk `/storage/{file_path}`; tautan tersebut telah dihapus dan diganti route download terotorisasi.

## 3. High findings

- Inactive user masih dapat diautentikasi: diperbaiki dengan credential `is_active=true` dan middleware yang mengakhiri session setelah deactivation.
- User/Role management global dapat membuka escalation/cross-company management: route sekarang membutuhkan Company Context; User query mengikuti membership aktif; property assignment company-aware; `superadmin` tidak dapat dipilih melalui Company user management; custom Role CRUD mengikuti Current Company.
- Scheduled notification memilih admin global: diperbaiki dengan iterasi explicit active Company dan recipient membership aktif perusahaan tersebut.
- Boarding Rule masih global: seluruh CRUD, list, dropdown, dan property validation kini mengikuti `BoardingRule -> Property -> Company`.

## 4. Medium findings

- Notification UI sebelumnya user-specific tetapi tidak Current-Company-specific untuk user multi-company. Payload baru membawa `company_id`; list/count/read actions difilter Current Company.
- Legacy Vue Tenant Document membocorkan internal file path. UI sekarang hanya menampilkan aksi authorized download.
- Payment proof dan expense receipt memiliki kolom path, tetapi belum mempunyai upload/download flow aktif. Nilai pada database development kosong.

## 5. Low findings

- Room image tetap menggunakan public storage. Diklasifikasikan public marketing/master-data image, bukan dokumen identitas sensitif.
- Activity log dan Settings belum memiliki direct `company_id`; keduanya merupakan fitur platform/legacy dengan ownership belum diformalkan. Risiko dicatat untuk audit architecture khusus, bukan dipaksakan pada hardening ini.

## 6. IDOR matrix

| Domain | Show | Update | Delete/action | Hasil |
|---|---:|---:|---:|---|
| Property/Building/Floor/Room/master data | diuji | diuji | diuji | ditolak/not found |
| Prospect/Tenant/Document/Reservation/Contract | diuji | diuji | diuji | ditolak/not found |
| Check-in/out/Extension/Transfer | diuji | diuji | approve/reject/cancel diuji | ditolak/not found |
| Bill/Payment/Deposit/Expense/Meter/Arrear | diuji | diuji | delete/refund/verify diuji sesuai flow | ditolak/not found |
| Maintenance/Inventory/Announcement | diuji | diuji | diuji | ditolak/not found |
| Boarding Rule | diuji final | ownership scoped | diuji final | ditolak/not found |
| Reports/export | aggregate diuji | filter tampering diuji | export rows diuji | Company B tidak bocor |

Matrix tersebar pada isolation tests STEP 3C.3A–3E dan `FinalSecurityHardeningTest` agar fixture domain tetap terpelihara.

## 7. Foreign key tampering matrix

Property hierarchy, Tenant/Room, Reservation/Tenant/Room, Contract/Tenant/Room, lifecycle Contract, extension/transfer, Bill/Contract/Tenant, Payment/Bill, Deposit/Contract, Expense/category, Meter/Room, Maintenance/Room/staff, Inventory/Property/Room, Announcement target, dan Boarding Rule/Property diuji lintas Company. Form Request menggunakan company-aware `Rule::exists` dan Service melakukan defense-in-depth ownership validation. Kombinasi lintas Company ditolak dengan validation error, 404, atau authorization failure sesuai endpoint.

## 8. Company switching security

`CompanyContext` hanya memilih Company aktif dengan active membership. Unauthorized, revoked, inactive, dan membership milik user lain ditolak. Switching memperbarui session context serta Spatie team ID. Context resolver membersihkan session company yang tidak lagi accessible, mencegah stale unauthorized context.

## 9. Super Admin boundary

Platform `superadmin` berada pada platform team dan tetap dapat login serta mempunyai platform permission. Semua business-data route tetap membutuhkan explicit Company Context. Superadmin tidak memperoleh implicit all-company query. Assignment `superadmin` tidak tersedia dari Company-level User management.

## 10. Inactive user security

Login hanya berhasil dengan `is_active=true`. Middleware `EnsureActiveUser` berjalan pada web stack dan logout, invalidate session, serta regenerate CSRF token ketika akun dinonaktifkan setelah login. Active login, inactive login, dan session-after-deactivation diuji.

## 11. Role escalation

Company User Form Request menolak role `superadmin`. Role selector juga tidak menampilkan `superadmin`. User target dan property assignment dibatasi Current Company. Custom Role CRUD menggunakan `roles.company_id = Current Company`; global/platform role tidak dapat diubah melalui ID pada service tersebut.

## 12. File security

Tenant Documents disimpan di disk `local`, diunduh melalui controller/service company-scoped dan `TenantDocumentPolicy`, serta tidak lagi menggunakan public URL di Vue. File path tidak dipakai sebagai parameter download. Room images tetap public berdasarkan klasifikasi non-sensitive. Tidak ditemukan implementasi upload/download aktif untuk proof/receipt/maintenance attachment pada scope code saat ini.

## 13. Legacy file migration

Audit database menemukan 0 `tenant_documents.file_path`, 0 `payments.proof_image`, dan 0 `expenses.receipt_file` yang terisi. Satu file orphan lama ditemukan pada public `tenant-documents`; setelah verifikasi tidak memiliki referensi DB, file tersebut dihapus. File tidak dapat dipulihkan dari aplikasi/repository; pemulihan hanya mungkin dari backup eksternal.

Jika modul proof/receipt diimplementasikan kemudian, gunakan private disk dan authorized record download sejak awal. Jangan mengaktifkan kembali path publik lama.

## 14. Notification isolation

Notification payload Bill, Contract, Payment, dan Maintenance kini menyimpan `company_id`. Latest/list/unread/read/read-all dan shared Inertia notifications dibatasi Current Company. Generator terjadwal mengiterasi Company aktif secara eksplisit dan memilih user dengan active membership pada Company tersebut.

## 15. Search/dropdown isolation

Audit mengonfirmasi query dropdown Property, Building, Floor, Room, Tenant, Contract, Bill, financial category, staff, Maintenance, dan Inventory memakai Current Company/ownership chain. Boarding Rule property dropdown dan User location dropdown yang tertinggal telah diperbaiki. Frontend tidak dijadikan security boundary.

## 16. Export isolation

Excel/PDF menggunakan ReportService company-aware yang sama dengan halaman report. Occupancy foreign `property_id` menghasilkan dataset kosong. Tenant dan financial export tidak menjalankan model query global.

## 17. Route audit

Business CRUD, lifecycle actions, document download, report/export, dynamic lookup, Boarding Rules, User/Role, dan notification endpoints yang memerlukan Company kini memakai `company.context`. Profile dan Company switch tetap di luar middleware context karena diperlukan untuk autentikasi/pemilihan context.

## 18. Policy audit

Policy Company-scoped memeriksa ownership record melalui direct `company_id` atau relationship Property/Tenant/Contract/Bill. Spatie tetap menentukan capability pada route; Policy menentukan record ownership; Service memastikan query scope. Tidak dibuat generic policy atau global scope.

## 19. Service audit

Service domain menggunakan company-aware base query untuk list/find/update/delete/options/aggregate. `findOrFail` yang tersisa pada domain utama berada di atas scoped query. UserService, RoleService, BoardingRuleService, NotificationService, dan scheduled notification yang tertinggal telah di-hardening.

## 20. Job/command audit

Tidak ditemukan Queue Job business aktif. `bills:generate` sudah mengiterasi active Company dan memanggil generator dengan explicit company ID. `notifications:generate` kini menggunakan pola yang sama. Command tidak bergantung pada HTTP Company Context.

## 21. Data integrity

Audit database development menghasilkan:

- Property tanpa Company: 0
- Tenant tanpa Company: 0
- Announcement tanpa Company: 0
- Contract–Tenant cross-company: 0
- Bill–Tenant cross-company: 0
- Sensitive path references aktif: 0

Schema direct ownership penting memakai non-null foreign key. Relationship integrity lain dijaga foreign key database dan tampering validation/service tests.

## 22. Tests

Test baru `FinalSecurityHardeningTest` mencakup inactive authentication/session, platform role escalation, Boarding Rule IDOR/FK tampering, dan notification context isolation: **4 passed, 17 assertions**.

Targeted hardening group (Boarding Rule, Settings, Final Security): **9 passed, 92 assertions**. Seluruh isolation tests dari tahap sebelumnya tetap aktif.

## 23. Regression

- `php artisan optimize:clear`: berhasil.
- `php artisan migrate --force`: berhasil, **Nothing to migrate**; tidak ada `migrate:fresh`.
- Full `php artisan test`: **134 passed, 738 assertions**.
- PHP lint pada file backend utama: berhasil.
- `git diff --check`: dijalankan pada final verification.
- Demo data tidak dihapus; hanya satu orphan public file tanpa referensi DB yang dihapus.

## 24. Remaining known limitations

- Activity Log belum memiliki formal Company ownership column/chain, sehingga platform admins dengan permission dapat melihat log legacy global.
- Settings tersimpan sebagai konfigurasi legacy global; belum diklasifikasikan sebagai Company-specific karena perubahan itu memerlukan keputusan architecture dan migration tersendiri.
- Payment proof, expense receipt, maintenance attachment, dan inventory attachment belum mempunyai end-to-end upload/download feature; hardening wajib dilakukan saat fitur tersebut diaktifkan.
- Notification legacy yang dibuat sebelum payload `company_id` tidak muncul pada company-scoped notification UI. Tidak ada migration otomatis karena record lama tidak dapat selalu dipetakan aman tanpa memuat referenced domain record.
- User adalah identity global. User management menampilkan active memberships Current Company; kebijakan undangan user existing lintas Company belum memiliki workflow khusus.

## 25. Recommended next phase

Lakukan review manual security acceptance pada Company Jumono menggunakan `admin@kosmanager.test`, termasuk switch Company, Tenant Document download, notification list, User role assignment, dan exports. Setelah disetujui, freeze Security/Data Ownership baseline dan jangan lanjut ke SaaS sebelum keputusan architecture terpisah untuk Company-scoped Settings dan Activity Logs.
