# STEP TENANT 3 — Tenant Portal UI V1 Report

Tanggal: 24 Agustus 2026  
Branch: `feature/security-authorization`  
Status: selesai, belum commit/push

## 1. Tenant layout

`TenantPortalLayout.vue` menjadi layout khusus penghuni dan tidak memakai sidebar admin. Layout menggunakan header ringkas, content width responsif, cards, dark mode, serta safe-area bottom padding. Target utama adalah viewport 360–430 px dengan desktop navigation tambahan pada breakpoint `md`.

Shared Inertia middleware dibuat portal-aware. Untuk route `tenant-portal.*`, middleware memperoleh Company dari `TenantPortalContext`, memuat permission team Company tenant, dan tidak menjalankan Company selector sebagai sumber context.

## 2. Navigation

Bottom navigation mobile dibatasi lima item:

1. Beranda
2. Tagihan
3. Pembayaran
4. Keluhan
5. Lainnya

Halaman Lainnya memuat Profil, Kamar, Kontrak, Dokumen, Pengumuman, Notifikasi, dan Logout. Desktop memakai navigation horizontal yang tetap bersumber dari permission `tenant.*`. Tidak ada menu Deposit.

## 3. Dashboard

Dashboard personal menampilkan:

- sapaan nama Tenant;
- kamar dan Property;
- status serta akhir kontrak;
- tagihan aktif terdekat dengan `remaining_amount`;
- tanggal dan status due (`X hari lagi`, `Hari ini`, atau `Terlambat X hari`);
- fallback preview dari `contract.next_due_date` tanpa membuat Bill;
- state schedule belum diatur;
- pembayaran verified terakhir;
- tiga pengumuman terbaru;
- unread notification count pada header.

Kartu tagihan menjadi prioritas visual menggunakan gradient emerald dan CTA menuju detail tagihan.

## 4. Profile

Profil bersifat read-only. Payload server hanya memuat field aman yang diperlukan. Nomor identitas dimasking di server; raw identity number, alamat asal, emergency contact, dan data sensitif lain tidak dikirim ke page.

Historical move-in:

- actual menampilkan tanggal;
- estimated menampilkan tanggal dengan label “Perkiraan”;
- unknown menampilkan “Belum diketahui” tanpa tanggal palsu.

## 5. Room

Kamar Saya berasal dari current active/expiring contract milik current Tenant. Data meliputi Property, alamat, Building, Floor, Room, Room Type, ukuran, harga kontrak, dan fasilitas aman. Jika tidak ada kontrak aktif, halaman menampilkan empty state.

## 6. Contract

Kontrak Saya menyediakan list dan detail tenant-scoped:

- nomor kontrak;
- start/end date;
- rental cycle dan billing interval;
- next due date;
- rental price;
- status.

Contract path tidak dikirim ke frontend. Page hanya menerima boolean `has_contract_file`; download menggunakan route authorized dan private local disk. Field Deposit kontrak disembunyikan dari payload portal.

## 7. Bills

Tagihan Saya memiliki filter Semua, Belum Dibayar, Sebagian, Lunas, dan Terlambat. UI menggunakan card list pada mobile, bukan tabel admin.

Detail Bill menampilkan periode, item, total, paid, remaining, due date, status, dan pembayaran terkait. Seluruh query dimulai dari `$currentTenant->bills()`. Tidak ada payment gateway atau aksi membuat Bill.

## 8. Payments

Riwayat Pembayaran dan detail bersifat read-only. Data meliputi tanggal, nomor, nominal, metode, status, referensi, dan Bill terkait. `proof_image` tidak dikirim dalam payload portal.

## 9. Announcements

Query Announcement memeriksa:

- Company Tenant;
- `is_active`;
- published date dan expiry date berdasarkan timezone Company;
- audience all, Property, Building, Floor, Room, atau Tenant-specific;
- current active contract sebagai sumber room hierarchy.

Announcement Company lain atau target yang tidak cocok menghasilkan 404 pada detail dan tidak muncul pada list.

## 10. Maintenance

Tenant dapat membuat, melihat list, dan melihat status keluhan sendiri. Form hanya menerima:

- kategori;
- judul;
- deskripsi;
- attachment JPG/PNG/PDF opsional maksimal 5 MB.

Server menentukan Tenant, Property, Room, creator, priority medium, status reported, dan reported timestamp. Ownership/status/cost/assignee dari request tidak masuk validated data. Attachment disimpan pada private local disk dan raw path tidak dikirim ke portal.

## 11. Documents

Dokumen Saya menampilkan type label, document number, tanggal upload, dan availability file. Raw `file_path` disembunyikan. Download melakukan scoped lookup melalui current Tenant lalu mengunduh dari private local disk.

## 12. Notifications

Notifikasi difilter melalui authenticated user notification relation, `data.company_id`, dan `data.tenant_id`. Tersedia list, unread/read state, mark one, serta mark all. ID notifikasi user lain menghasilkan 404 dan tidak dapat ditandai baca.

## 13. Feature/Permission

Seluruh 22 route portal berada di bawah middleware:

```text
auth -> verified -> tenant.portal.context -> tenant.* permission
```

Parent entitlement `tenant_portal` tetap ditegakkan oleh `TenantPortalContext`. Setiap menu dan endpoint menggunakan permission namespaced yang sesuai. Tidak ada permission CRUD admin dan tidak ada `tenant.deposit.view`.

## 14. Security

Control yang diimplementasikan dan diuji:

- tidak menerima Tenant/Company ID sebagai authorization source;
- Contract/Bill/Payment/Document/Maintenance lookup melalui current Tenant relation;
- direct Bill dan Payment Tenant B menghasilkan 404;
- authorized private download menolak Document Tenant B;
- Announcement lintas Company tidak terlihat;
- maintenance ownership sepenuhnya server-derived;
- payload sensitif/path file disanitasi sebelum Inertia serialization;
- notification ownership berdasarkan user + Company + Tenant;
- tenant tanpa `company_users` tetap dapat portal, tetapi direct admin URL ditolak;
- Company suspended, feature OFF, dan portal deactivated ditolak.

## 15. Empty states

Semua domain utama menangani data kosong:

- belum ada tagihan;
- jadwal pembayaran belum diatur;
- belum ada pembayaran;
- belum ada pengumuman;
- belum ada dokumen;
- belum ada keluhan;
- belum ada kontrak/kamar aktif;
- belum ada notifikasi;
- belum ada bill item atau pembayaran terkait.

Tidak ada blank page atau exception untuk incomplete onboarding data.

## 16. Demo Tenant

Seeder idempotent `TenantPortalDemoSeeder` membuat atau menghubungkan satu akun demo ke `TNT-DEMO-001` Company Jumono. Seeder:

- tidak mengubah Platform Admin;
- tidak membuat `company_users`;
- mengaktifkan portal access;
- memberikan locked Company-team role Tenant;
- melengkapi schedule kontrak demo yang memang memiliki data due day yang diketahui;
- tidak mengisi historical move-in date palsu.

Seeder Role dan demo sudah dijalankan pada database existing. Password tidak dicantumkan dalam laporan.

## 17. HTTP/UI verification

Actual Laravel HTTP/Inertia lifecycle diuji:

```text
login Tenant -> redirect /saya -> render Dashboard -> refresh ->
navigate seluruh 10 menu -> logout -> login page tersedia
```

Route list mengonfirmasi 22 endpoint `tenant-portal.*`. Seluruh 21 Vue SFC Portal/Layout/Component berhasil diparse dengan `@vue/compiler-sfc` tanpa error.

Browser visual automation tidak tersedia pada environment ini; verifikasi UI dilakukan melalui HTTP/Inertia component assertions dan SFC compilation.

## 18. Tests

Targeted suites:

- `TenantPortalFoundationTest`
- `TenantPortalUiTest`

Hasil final targeted: **22 passed, 214 assertions**. Suite UI mencakup lifecycle, personal dashboard, cross-tenant Bill/Payment/Document, notification ownership, cross-company Announcement, malicious maintenance payload, entitlement/access states, dan admin boundary.

Full regression final:

- **217 passed**
- **1711 assertions**
- durasi 134.96 detik

Tidak ada `migrate:fresh`, data demo tidak dihapus, dan tidak ada regression Platform/SaaS/Company Context/Admin/Auth.

## 19. Frontend build

Command `npm.cmd run build` sudah dijalankan tetapi tidak dapat memulai Vite karena environment:

- Node.js lokal `20.16.0`, sedangkan Vite 7 memerlukan minimal `20.19` atau `22.12`;
- npm 12 juga memperingatkan dukungan Node minimal yang lebih tinggi;
- `esbuild` gagal `spawn EPERM`.

Sesuai batasan, Node dan dependency tidak diubah. Sebagai verifikasi alternatif, 21 Vue SFC diparse langsung menggunakan compiler existing dengan hasil `errors=0`. Production build perlu diulang setelah runtime Node environment diperbarui oleh pengelola.

## 20. Files changed

Backend portal:

- `app/Services/TenantPortalViewService.php`
- `app/Http/Controllers/TenantPortal/PortalController.php`
- `app/Http/Controllers/TenantPortal/MaintenanceController.php`
- `app/Http/Controllers/TenantPortal/DownloadController.php`
- `app/Http/Controllers/TenantPortal/NotificationController.php`
- `app/Http/Requests/TenantPortal/StoreMaintenanceRequest.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `routes/web.php`

Demo/test:

- `database/seeders/TenantPortalDemoSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `tests/Feature/TenantPortalFoundationTest.php`
- `tests/Feature/TenantPortalUiTest.php`

Frontend foundation:

- `resources/js/Layouts/TenantPortalLayout.vue`
- `resources/js/Utils/portal.js`
- `resources/js/Components/TenantPortal/PortalCard.vue`
- `resources/js/Components/TenantPortal/DataRow.vue`
- `resources/js/Components/TenantPortal/PortalPagination.vue`

Pages:

- `TenantPortal/Dashboard.vue`
- `TenantPortal/More.vue`
- `TenantPortal/Profile.vue`
- `TenantPortal/Room.vue`
- `TenantPortal/Contracts/Index.vue`
- `TenantPortal/Contracts/Show.vue`
- `TenantPortal/Bills/Index.vue`
- `TenantPortal/Bills/Show.vue`
- `TenantPortal/Payments/Index.vue`
- `TenantPortal/Payments/Show.vue`
- `TenantPortal/Announcements/Index.vue`
- `TenantPortal/Announcements/Show.vue`
- `TenantPortal/Maintenance/Index.vue`
- `TenantPortal/Maintenance/Create.vue`
- `TenantPortal/Maintenance/Show.vue`
- `TenantPortal/Documents/Index.vue`
- `TenantPortal/Notifications/Index.vue`

STEP 2 Blade placeholder dan controller placeholder dihapus setelah digantikan UI Inertia V1.

## 21. Known limitations

- Production frontend build memerlukan runtime Node yang kompatibel; dependency tidak diubah pada STEP ini.
- Tidak ada payment gateway atau upload pembayaran Tenant.
- Profile tetap read-only.
- Attachment maintenance dapat diunggah dan dicatat privat, tetapi preview/download Tenant belum menjadi scope V1.
- Notification V1 hanya menampilkan database notification yang menyertakan Company dan Tenant ID.
- Billing schedule incomplete tetap memerlukan input pengelola.
- Contract/document download hanya tersedia bila file benar-benar ada pada private local disk.
- Tidak ada Deposit, WhatsApp, email, push, public reservation, atau subscription billing.

## 22. Next recommended step

Setelah review UI pada browser dengan Node runtime yang kompatibel, langkah berikut yang disarankan adalah Billing Reminder Architecture implementation: due-date calculator teruji, Company-aware scheduler, idempotent reminder event, dan database notification tenant. Jangan menggabungkannya dengan payment gateway atau channel eksternal.

---

Implementasi berhenti pada Tenant Portal UI V1. Tidak ada commit atau push.
