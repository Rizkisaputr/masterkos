# STEP TENANT 4 — Billing Schedule & Reminder Report

## 1. Billing audit

- `BillService` sebelumnya membuat periode dari bulan server saat ini, memakai `due_day`, dan tidak memakai `billing_anchor_date`, `billing_interval_months`, atau `next_due_date`.
- `bills:generate` sudah mengiterasi Company eksplisit, tetapi masih memanggil generator bulanan lama.
- `notifications:generate` sebelumnya mengirim reminder tagihan legacy ke admin tanpa milestone dan tanpa idempotency. Jalur reminder tagihan tersebut dihapus; command legacy sekarang hanya menangani notifikasi kontrak admin.
- Unique constraint Bill yang sudah ada (`rental_contract_id`, `billing_period_start`, `billing_period_end`) tetap dipakai.
- Company timezone, `TenantPortalContext`, database notifications, dan effective feature `tenant_portal` tetap digunakan tanpa mengubah arsitektur autentikasi atau CompanyContext.

## 2. Multi-cycle schedule

- Mapping tersedia untuk monthly=1, quarterly=3, semiannual=6, annual=12.
- `billing_interval_months` eksplisit menjadi sumber interval operasional dan juga mendukung N bulan.
- Generator otomatis mensyaratkan `billing_anchor_date`, `billing_interval_months >= 1`, dan `next_due_date` lengkap.
- Daily/weekly tidak dipaksakan ke engine berbasis bulan ini.

## 3. Anchor calculation

`BillingScheduleCalculator` memajukan bulan dari due date saat ini, tetapi selalu mengambil nomor hari dari anchor asli. Tanggal di-clamp ke akhir bulan bila perlu sehingga `31 Jan → 28/29 Feb → 31 Mar`, tanpa drift permanen. Leap year sudah diuji.

## 4. Next due date

- `next_due_date` adalah tanggal operasional eksplisit; tidak ada fallback dari historical move-in date atau `due_day`.
- Bill diterbitkan mulai H-7 agar milestone reminder pertama dapat berjalan.
- Setelah Bill berhasil dibuat, tanggal maju 1/3/6/12/N bulan dalam transaksi yang sama.
- Jika pembuatan Bill gagal, perubahan `next_due_date` ikut rollback.

## 5. Existing incomplete schedule

- Tidak ada tanggal existing yang ditebak atau diisi otomatis.
- Audit aktual setelah migration: Jumono memiliki 4 kontrak aktif unresolved dan Budi memiliki 1. Perbedaan dari laporan STEP 2 terjadi karena satu kontrak demo Jumono saat ini sudah memiliki jadwal lengkap.
- Halaman daftar kontrak menampilkan jumlah schedule incomplete dan menyediakan filter untuk meninjaunya.
- Command menampilkan warning berisi ID kontrak unresolved tanpa menggagalkan Company/kontrak lain.

## 6. Bill generator

- `bills:generate` mengiterasi setiap Company aktif secara eksplisit.
- Business date dihitung dari `Company.timezone`.
- Kandidat dibatasi ke kontrak active/expiring dan tenant aktif milik Company tersebut.
- Periode Bill adalah schedule boundary sampai satu hari sebelum boundary berikutnya; `bill.due_date` disalin dari `contract.next_due_date` dan menjadi snapshot historis.
- Bill terlambat yang baru berhasil diterbitkan diberi status overdue.

## 7. Idempotency

- Contract di-lock `FOR UPDATE`; pencarian Bill mencakup soft-deleted records.
- Bill dan advance schedule berada dalam satu database transaction.
- Unique period constraint yang sudah ada menjadi perlindungan terakhir untuk eksekusi bersamaan.
- Rerun pada periode sama tidak membuat Bill kedua.

## 8. Reminder milestones

Milestone V1: `pre_due_7`, `pre_due_3`, `pre_due_1`, `due_today`, dan `overdue_1`. Tidak ada reminder overdue harian.

Eligibility: status unpaid/partial/overdue, remaining amount positif, due date tersedia, Tenant terhubung ke User aktif, portal Tenant active, Company active, dan effective feature `tenant_portal` ON. Paid, cancelled, soft-deleted, atau ownership/access yang tidak valid dilewati.

## 9. Reminder event schema

Migration baru membuat `bill_reminder_events` dengan Company, Tenant, User, Bill, due date snapshot, milestone, channel, status, idempotency key, notification UUID, attempt metadata, sent timestamp, dan failure reason. Foreign key menggunakan restrict untuk mempertahankan audit history.

Identity unik:

`company_id + tenant_id + bill_id + due_date + milestone + channel`

Key:

`bill-reminder:{company}:{tenant}:{bill}:{due_date}:{milestone}:database`

Event dan database notification dibuat dalam transaksi yang sama. Constraint key dan composite unique mencegah duplicate pada rerun/concurrency.

## 10. Scheduler

- `bills:generate`: harian pukul 00:05.
- `tenant-reminders:generate`: global setiap jam dengan `withoutOverlapping` agar pergantian business date berbagai timezone tertangani. Idempotency memastikan setiap milestone hanya terkirim sekali.
- Kedua command tidak bergantung pada Company session/context implisit.

## 11. Notifications

Payload memuat Company/Tenant, category, milestone, Bill, due date, `remaining_amount`, copy Bahasa Indonesia, portal URL `/saya/tagihan/{id}`, reminder event ID, dan idempotency key. Tidak ada admin route, WhatsApp, email, push, atau payment gateway.

## 12. Company timezone

Generator dan reminder memakai tanggal kalender pada `Company.timezone`, dengan fallback defensif `Asia/Jakarta`. Timezone server tidak dipakai sebagai business timezone.

## 13. Portal integration

- Dashboard tetap memakai Bill aktif dan preview `contract.next_due_date`; tidak membuat Bill dari frontend.
- Label H-n/hari ini/terlambat yang sudah tersedia tetap bekerja dari immutable Bill due date.
- Klik reminder pada halaman Notifikasi menandai milik user tersebut sebagai read lalu membuka detail Bill portal. Existing tenant-scoped lookup membuat URL Bill tenant lain tetap 404.

## 14. Admin schedule input

Form create/edit kontrak kini menyediakan rental cycle, interval bulan, billing anchor, dan next due date. Ketiga field schedule divalidasi all-or-none. Interval minimum 1 dan maksimum 120. Form menjelaskan bahwa data yang belum terverifikasi tidak boleh ditebak. Daftar kontrak memberi warning schedule incomplete.

Perubahan schedule, manual next due correction, Bill generation, dan Bill due-date correction dicatat dalam activity log. Scheduler no-op tidak membuat activity log.

## 15. Security

- Semua query generator/reminder dibatasi Company secara eksplisit.
- Reminder menggunakan relasi Tenant/User server-side; tidak menerima `tenant_id` atau `company_id` dari request.
- Database notification tetap difilter oleh current authenticated Tenant user dan Company pada portal service.
- Existing security tests memastikan Tenant A tidak dapat membuka Bill Tenant B atau menandai notification user B.
- Due-date correction membatalkan pending/failed event tanggal lama, mempertahankan sent history, dan memberi identity baru pada tanggal baru.

## 16. Tests

- Targeted billing/reminder: 10 passed, 35 assertions.
- Combined Tenant foundation/UI/billing run: 32 passed, 248 assertions.
- Full backend regression: 227 passed, 1745 assertions.
- Vue SFC verification: 4 changed SFC compiled successfully.
- Test mencakup mapping cycle, N-month interval, different due dates, month end, leap year, incomplete schedule, atomic failure rollback, duplicate generation, semua milestone, remaining amount, eligibility/access gates, feature override, idempotency, dan due-date correction.

## 17. Regression

`php artisan optimize:clear` berhasil. Migration production berhasil tanpa `migrate:fresh`. Full Laravel test suite lulus; Company Context, Platform, Owner/Operator, admin billing, SaaS feature access, authentication, dan Tenant Portal tidak regress.

Production frontend build dicoba tetapi environment tetap memblokir: Node 20.16.0 lebih rendah dari minimum Vite 20.19 dan esbuild gagal `spawn EPERM`. Dependency tidak diubah. Compiler Vue terpisah berhasil memvalidasi seluruh SFC yang berubah.

## 18. Files changed

- `app/Enums/ReminderEventStatus.php`
- `app/Enums/ReminderMilestone.php`
- `app/Models/Bill.php`
- `app/Models/BillReminderEvent.php`
- `app/Services/BillingScheduleCalculator.php`
- `app/Services/BillService.php`
- `app/Services/RentalContractService.php`
- `app/Services/TenantBillReminderService.php`
- `app/Console/Commands/GenerateBills.php`
- `app/Console/Commands/GenerateNotifications.php`
- `app/Console/Commands/GenerateTenantReminders.php`
- `app/Http/Controllers/Admin/RentalContractController.php`
- `app/Http/Requests/RentalContract/StoreRentalContractRequest.php`
- `app/Http/Requests/RentalContract/UpdateRentalContractRequest.php`
- `resources/js/Pages/RentalContracts/Create.vue`
- `resources/js/Pages/RentalContracts/Edit.vue`
- `resources/js/Pages/RentalContracts/Index.vue`
- `resources/js/Pages/TenantPortal/Notifications/Index.vue`
- `routes/console.php`
- `tests/Feature/TenantBillingReminderTest.php`
- `STEP_TENANT_4_BILLING_REMINDER_REPORT.md`

## 19. Migration files

- `database/migrations/2026_08_24_050000_create_bill_reminder_events_table.php`

## 20. Known limitations

- Engine V1 hanya mengotomasi schedule berbasis bulan; daily/weekly tetap di luar scope.
- Generator menerbitkan satu periode per kontrak per eksekusi. Kontrak yang tertinggal beberapa periode akan mengejar secara bertahap pada run berikutnya, tanpa duplicate period.
- Reminder database hanya dibuat jika Bill sudah diterbitkan; kontrak preview tanpa Bill tidak menghasilkan reminder.
- Belum ada retry transport eksternal karena channel V1 hanya database.
- Production frontend bundle memerlukan upgrade Node ke minimal 20.19 (atau 22.12+) dan environment yang mengizinkan esbuild spawn.

## 21. Next recommended step

Review dan lengkapi 5 schedule unresolved melalui admin Contract UI, lalu lakukan dry-run terkontrol terhadap `bills:generate` pada salinan data produksi sebelum scheduler diaktifkan oleh host/cron. Tahap berikutnya dapat berfokus pada monitoring/retry operational, bukan channel eksternal.
