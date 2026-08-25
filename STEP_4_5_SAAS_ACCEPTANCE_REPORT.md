# STEP 4.5 — SaaS Acceptance & Customer Simulation Report

## 1. Acceptance Environment

- Branch: `feature/security-authorization`.
- Runtime: Laravel 13, PHP 8.3+, MySQL/MariaDB, Inertia/Vue 3.
- Database development dimigrasikan dengan `php artisan migrate --force`; tidak ada migration tertunda.
- Tidak ada `migrate:fresh`, penghapusan Company Jumono, atau penghapusan data Kos Melati.
- `SaasAcceptanceDemoSeeder` dijalankan dua kali dan selesai tanpa error untuk membuktikan seed idempotent.

## 2. Platform Super Admin

`superadmin@kosmanager.test` tervalidasi melalui lifecycle HTTP sebagai Platform Super Admin. Akun dapat membuka daftar dan detail Platform Companies, serta tetap memiliki akses platform terlepas dari plan Company customer. Endpoint platform dilindungi permission `manage platform companies`, bukan feature entitlement Company.

## 3. Customer Jumono

`jumono@kosmanager.test` adalah akun owner/customer khusus Company Jumono. Membership aktif, default, dan terpisah dari akun platform. Current Company terselesaikan dari membership pada request setelah login; dashboard dan data bisnis terikat pada Jumono.

## 4. Customer Budi

Company Budi dan akun `budi@kosmanager.test` tersedia sebagai customer kedua. Dataset minimal meliputi Kos Budi, building, floor, room type, room, tenant, contract, bill/payment, maintenance, dan inventory. Data dibuat dengan natural keys, bukan hardcoded database ID.

## 5. Basic Plan Behavior

Final plan Jumono adalah Basic. Effective feature Basic yang diverifikasi:

`dashboard`, `properties`, `buildings`, `floors`, `room_types`, `facilities`, `rooms`, `prospective_tenants`, `reservations`, `tenants`, `tenant_documents`, `rental_contracts`, `check_ins`, `check_outs`, `contract_extensions`, `room_transfers`, `announcements`, `boarding_rules`, `company_profile`, `company_users`, `company_roles`, `contract_templates`, dan `notifications`.

Feature Premium seperti `inventory` tidak muncul dalam shared feature props Basic dan direct URL ditolak dengan 403.

## 6. Premium Plan Behavior

Plan Premium tervalidasi pada Company Budi dan melalui perubahan plan acceptance Jumono. Effective features berubah mengikuti resolver, route Premium dapat diakses ketika permission user juga tersedia, dan perpindahan plan tidak menghasilkan dua assignment aktif.

## 7. Feature Override ON

Override ON `inventory` pada Jumono Basic membuat feature efektif dan route inventory dapat diakses karena dependency `rooms` terpenuhi. Plan tetap Basic. Setelah override dihapus, inventory kembali nonaktif.

## 8. Feature Override OFF

Override OFF terhadap feature yang berasal dari Basic menghapus feature dari shared props/sidebar dan direct URL menghasilkan 403. Penghapusan override mengembalikan perilaku plan.

## 9. Feature + Permission Matrix

Matrix berikut diuji melalui route nyata:

| Feature | Permission | Hasil |
|---|---|---|
| ON | ON | ALLOW |
| OFF | ON | DENY |
| ON | OFF | DENY |
| OFF | OFF | DENY |

Entitlement tidak menggantikan permission dan permission tidak dapat melewati entitlement.

## 10. MasterKos Operator

`operator@kosmanager.test` memakai akun sendiri dan memiliki membership operator aktif ke Jumono. Operator mengikuti feature Jumono dan permission role company, bukan owner. Akun tidak mendapat role Platform Super Admin dan tidak memiliki membership Budi.

## 11. Operator Revoke

Saat membership operator direvoke, Company Jumono tidak lagi dapat dipilih dan stale session company tidak memberi akses bisnis. Akun user tetap ada. Final demo state mengaktifkan kembali membership operator Jumono.

## 12. Company Switching

`switcher@kosmanager.test` memiliki membership Jumono dan Budi. POST switch mengubah Current Company pada session; request dashboard berikutnya memperoleh company, features, dan angka dashboard yang sesuai. Switch balik mengembalikan state Jumono tanpa feature/data stale dari Budi.

## 13. Company Suspension

Ketika Company diset suspended, effective features kosong dan business route ditolak. Platform Super Admin tetap dapat mengelola Company melalui platform route. Company dikembalikan active setelah simulasi.

## 14. Data Isolation

Cross-company direct-record tests mencakup Property, Room, Tenant, Contract, Bill, Payment, Maintenance, dan Inventory. Owner Budi ditolak ketika meminta ID milik Jumono. Query list/data masing-masing Company juga tetap dibatasi Current Company.

## 15. Dashboard/Report Isolation

Dashboard Jumono dan Budi menghitung property milik company aktif saja. Report dan export Excel/PDF mengikuti Current Company. Empty-state Company tidak menimbulkan exception pada acceptance lifecycle.

## 16. Login/Logout Regression

Lifecycle HTTP yang diuji: guest membuka login, submit credential, redirect dashboard, refresh dashboard, navigasi, company switch, logout, kembali ke login, login ulang, dan dashboard ulang. Current Company serta features tersedia pada request berikutnya; guest tidak dipaksa memilih company.

Satu defect request-lifecycle ditemukan: `HandleInertiaRequests` membaca roles/permissions ketika permission team masih platform (`0`), sehingga relasi kosong tercache sebelum middleware company berjalan. Dampaknya owner/operator mendapat 403 walaupun feature aktif. Perbaikan mengatur permission team sesuai Current Company sebelum membentuk shared props, membersihkan relasi cache, lalu mengembalikan resolver ke platform team. Ini menjelaskan mengapa skenario Super Admin sebelumnya tidak menangkap masalah: platform Gate bypass menyamarkan cache company-role yang kosong.

## 17. Platform vs Company Navigation

Platform Super Admin tanpa business context diarahkan ke Platform Companies dan melihat menu platform. Customer melihat menu bisnis berdasarkan effective features. Customer tidak memperoleh Platform Companies/Plan/Feature administration; direct URL platform menghasilkan 403.

## 18. Manual/UI Verification

Browser-like acceptance dilakukan melalui request HTTP/Inertia lengkap, termasuk cookie session, CSRF-capable auth flow, redirect, refresh, shared props, navigation endpoints, switching, dan logout/login ulang. Production Vue assets juga berhasil dirender oleh Vite build. Inspeksi visual interaktif manusia tidak diotomasi; karena itu hasil UI di sini membuktikan lifecycle dan payload aktual, bukan pixel-level review.

## 19. Automated Tests

- `tests/Feature/SaasAcceptanceTest.php`: 14 passed, 245 assertions.
- Targeted SaaS regression (STEP 4.1–4.5 + auth regression): 56 passed, 697 assertions.
- Full suite: 190 passed, 1,435 assertions.

Acceptance test memakai login POST dan request HTTP lanjutan. Test tidak mengandalkan `CompanyContext::set()` untuk mensimulasikan lifecycle normal.

## 20. Frontend Build

`npm.cmd run build` berhasil: 2,689 modules transformed dan production bundle dibuat. Warning non-blocking: Node 20.16 berada di bawah rekomendasi Vite 20.19+, npm 12 merekomendasikan Node lebih baru, dan terdapat chunk di atas 500 kB. Dependency tidak diubah.

## 21. Final Demo State

- Platform admin: `superadmin@kosmanager.test`.
- Jumono: active, Basic, tanpa acceptance override, owner demo tersedia, Kos Melati/data existing dipertahankan.
- Budi: active, Premium, owner demo tersedia, Kos Budi dan dataset minimal tersedia.
- Operator: `operator@kosmanager.test`, membership operator aktif ke Jumono.
- Switcher: `switcher@kosmanager.test`, membership aktif ke Jumono dan Budi; Jumono menjadi default.
- Password tidak dicantumkan dalam report.

## 22. Known Limitations

- Acceptance UI bersifat HTTP/Inertia browser-like dan belum merupakan pixel-level/manual human review lintas browser.
- Build sukses dengan warning kompatibilitas versi Node/Vite dan ukuran bundle; tidak menghambat fungsi acceptance saat ini.
- Seeder ditujukan untuk development/demo, bukan provisioning customer production.

## 23. SaaS Readiness Verdict

**READY FOR NEXT SAAS PHASE**

Basic, Premium, override ON/OFF, feature-permission composition, data isolation, operator/revoke, company switching, suspension, platform/customer navigation, login/logout, targeted regression, full suite, dan production build semuanya lulus.

## 24. Recommended Next Phase

Lanjutkan hanya setelah review stakeholder terhadap report dan UI demo. Fase berikutnya sebaiknya menetapkan provisioning/onboarding Company serta observability/audit operasional sebelum subscription billing dimulai.

## Files Changed in STEP 4.5

- `app/Http/Middleware/HandleInertiaRequests.php`
- `database/seeders/SaasAcceptanceDemoSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `tests/Feature/SaasAcceptanceTest.php`
- `STEP_4_5_SAAS_ACCEPTANCE_REPORT.md`

Tidak ada commit atau push.
