# MasterKos Development Roadmap

Roadmap ini menyatukan temuan dari `MASTERKOS_ANALYSIS.md`, `MASTERKOS_DOCUMENTATION_REVIEW.md`, `OPEN_CODE_FEATURE_REVIEW.md`, dan `MASTERKOS_SECURITY_REVIEW.md`. Urutannya memakai prinsip: amankan baseline, bangun batas akses, stabilkan transaksi inti, lalu perluas keuangan, laporan, dan pengaturan.

Status dokumen ini adalah rencana implementasi. Dokumen ini tidak menyatakan bahwa perubahan source code, migration, seeding, atau deployment sudah dilakukan.

## Prinsip dan Quality Gate

- Jangan mengembangkan modul baru di atas dirty working tree yang belum dipisahkan dan direview.
- Spatie permission tetap menjadi kontrol kapabilitas; Policy menjadi kontrol record/action; query scope pada Service menjadi batas data list, dropdown, laporan, dan export.
- Jangan memakai role check tersebar di controller. Semua keputusan lokasi/tenant harus memakai satu resolver dan aturan yang sama.
- Setiap operasi multi-record dan perubahan lifecycle wajib memakai transaction, validasi server-side, serta locking/constraint bila ada risiko konkurensi.
- Fitur baru belum dianggap selesai hanya karena UI berfungsi. Minimum gate: authorization negatif, validasi, lifecycle, rollback, database target MySQL/MariaDB, dan frontend build.
- Migration lama tidak diubah. Perbaikan schema dibuat sebagai migration baru setelah desain disetujui.
- Setiap phase harus selesai dan lolos exit criteria sebelum phase berikutnya menjadi fokus utama.

## Ringkasan Prioritas

| Phase | Fokus | Dependency | Prioritas | Kompleksitas | Exit gate utama |
|---|---|---|---|---|---|
| 0 | Baseline preparation | Tidak ada | P0 — segera | Medium | Dirty work terselamatkan, dipisah, dan punya baseline/test snapshot |
| 1 | Security foundation | Phase 0 | P0 — blocking | High | Matriks akses lokasi/tenant dan private document lolos uji IDOR |
| 2 | Stabilize OpenCode features | Phase 1 | P0/P1 | High | Tiga fitur lolos lifecycle, authorization, rollback, dan concurrency tests |
| 3 | Financial module | Phase 1; kontrak/kamar stabil dari Phase 2 | P1 | High | Meter-to-bill-to-payment-to-arrears konsisten dan idempotent |
| 4 | Reporting | Phase 1 dan data stabil Phase 3 | P2 | Medium–High | Web/export memakai query dan scope yang sama pada MySQL/MariaDB |
| 5 | Additional settings | Phase 1; event bisnis Phase 2–3 stabil | P2/P3 | Medium | Rules/profile/log aman, terotorisasi, dan tidak merusak transaksi inti |

## Phase 0 - Baseline Preparation

### Kondisi Git sekarang

- Branch aktif: `main`.
- HEAD: `630d634 add masterkos audit analysis`; `origin/main` masih pada `fb24d7d Initial commit Laravel 13`.
- Working tree tidak bersih: terdapat 11 file tracked yang berubah pada model, service, seeder, komponen/pages Vue, dan `routes/web.php`.
- Implementasi Tenant Document, Contract Extension, dan Room Transfer juga berisi banyak file untracked: enum, controller, Form Request, service, factory, migration, page Vue, dan feature test.
- Tiga dokumen audit lanjutan masih untracked. Perubahan dokumentasi dan perubahan fitur saat ini bercampur dalam satu working tree.
- Review menyimpulkan ketiga fitur OpenCode berstatus **Need Fix**. Karena itu dirty tree bukan baseline yang siap merge/commit sebagai fitur selesai.

### Strategi commit yang aman

1. Catat status lengkap, diff, daftar untracked, versi dependency, serta hasil test/build baseline tanpa mengubah source.
2. Buat titik pemulihan untuk seluruh dirty work di branch khusus review/WIP. Jangan membuang perubahan, melakukan hard reset, atau menimpa pekerjaan OpenCode.
3. Pisahkan commit dokumentasi audit/roadmap dari commit source. Commit dokumentasi tidak boleh menyiratkan bahwa fitur sudah diterima.
4. Buat baseline bersih dari HEAD yang sudah diketahui, lalu kerjakan security pada branch terpisah. Dirty OpenCode dipertahankan sebagai sumber perubahan yang akan diintegrasikan secara selektif.
5. Setelah perbaikan, pecah commit berdasarkan concern yang dapat direview: schema/enum/model, authorization/backend, frontend, lalu tests. File bersama seperti `routes/web.php`, `Sidebar.vue`, `RolePermissionSeeder.php`, `RentalContractService.php`, dan `RoomService.php` harus dipisahkan per hunk dengan hati-hati.
6. Jangan commit migration atau seeder tanpa pasangan model/service/test yang konsisten. Jangan menjalankan migration terhadap database produksi saat review.
7. Merge ke baseline hanya sesudah quality gate Phase 1 dan Phase 2 terpenuhi. Hindari satu commit besar “semua fitur OpenCode”.

### Dependency

- Akses repository lokal dan database test yang terisolasi.
- Kesepakatan branch/commit policy dan database target MySQL/MariaDB.
- Empat audit menjadi acceptance reference.

### Prioritas dan kompleksitas

- **Prioritas:** P0 — segera, sebelum perubahan source berikutnya.
- **Kompleksitas:** Medium, karena perubahan saling bertumpuk pada file bersama.

### Risiko

- Kehilangan untracked work jika dilakukan cleanup/reset yang keliru.
- Commit campuran menyulitkan review, rollback, dan penentuan asal regresi.
- Test “hijau” pada SQLite dapat menutupi kegagalan query MySQL/MariaDB.
- Migration pada database yang sudah berisi data dapat memberi hasil berbeda dari fresh database.

### Cara verifikasi

- Repository dapat dikembalikan ke checkpoint dirty work dan ke baseline bersih.
- Tidak ada file source yang hilang; diff setiap commit hanya memuat concern yang dinyatakan.
- Catat hasil `php artisan test`, frontend build, route list, serta migration pada fresh MySQL/MariaDB sebagai snapshot, bukan sebagai bukti fitur OpenCode siap.

### Urutan implementasi

1. Inventory dan backup/checkpoint dirty tree.
2. Commit dokumentasi secara terpisah.
3. Siapkan baseline/branch security yang bersih.
4. Ambil snapshot test, build, route, dan schema pada environment test.
5. Integrasikan kembali fitur OpenCode per modul hanya setelah fondasi security tersedia.

### Exit criteria

- Semua dirty changes terlacak pada checkpoint yang dapat dipulihkan.
- Baseline dan WIP tidak bercampur.
- Hasil test/build awal terdokumentasi.
- Tidak ada fitur OpenCode yang diberi status Ready secara prematur.

## Phase 1 - Security Foundation

### Dependency

- Phase 0 selesai.
- Matriks aktor disepakati: owner/superadmin, admin/branch manager/staff berdasarkan `user_locations`, dan tenant berdasarkan identitas tenant yang terhubung ke user.
- Semantik akses untuk resource tanpa `property_id` langsung disepakati melalui relasi induknya.

### Prioritas dan kompleksitas

- **Prioritas:** P0 — blocker untuk semua fitur dan deployment multi-lokasi.
- **Kompleksitas:** High, karena aturan harus konsisten pada halaman, direct ID, dropdown, report, export, custom action, dan file.

### Risiko utama

- IDOR antar lokasi dan antar tenant adalah risiko terbesar saat ini.
- Perubahan scope dapat memutus dropdown, job, command, seeder, atau owner view bila context sistem tidak dirancang eksplisit.
- Policy dan route middleware dapat menghasilkan aturan berbeda bila masing-masing mengulang logika sendiri.
- Memindahkan dokumen tanpa strategi kompatibilitas dapat membuat file lama tidak dapat diakses atau tetap terekspos.

### 1. User active validation

**Tujuan:** Menolak login user tidak aktif, menentukan kebijakan session yang sudah berjalan saat akun dinonaktifkan, mencatat login bila diperlukan, dan memastikan public registration/verified-email sesuai keputusan bisnis.

**File yang kemungkinan berubah:** `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, middleware auth/active-user baru atau yang relevan, `routes/auth.php`, `routes/web.php`, `app/Models/User.php`, `app/Http/Middleware/HandleInertiaRequests.php`, dan feature tests auth/session.

**Risiko:** Lockout owner, kebijakan boolean/status yang tidak konsisten, session lama tetap aktif, dan registrasi publik membuat akun roleless dapat mencapai route auth-only yang belum diberi permission.

**Cara testing:** Uji user aktif/tidak aktif, kredensial salah, throttle, akun yang dinonaktifkan setelah login, remember-me, logout, route auth-only, registrasi publik enabled/disabled, serta akun tanpa role/permission.

### 2. Location ownership

**Tujuan:** Membatasi branch manager/staff pada properti di `user_locations` dan semua resource turunan, sementara owner/superadmin tetap mempunyai akses yang didefinisikan secara terpusat.

**File yang kemungkinan berubah:** `app/Models/User.php`, model `UserLocation`, model yang memiliki `property_id` langsung maupun tidak langsung (`Property`, `Building`, `Floor`, `Room`, `Tenant`, `RentalContract`, `Bill`, `Payment`, dan lainnya), reusable access resolver/scope/trait, seluruh Service yang melakukan list/find/dropdown, report/export query, serta tests authorization.

**Risiko:** Scope hanya diterapkan ke list tetapi bocor pada `findOrFail`, dropdown, export, atau custom action; relasi property tidak langsung salah; owner terblokir; job/CLI kehilangan data karena scope global bergantung pada session.

**Cara testing:** Matriks dua lokasi dengan user assigned/unassigned; uji index, show, edit, delete, lookup, dependent select, report, export, dan direct forged ID. Uji owner, manager multi-lokasi, staff tanpa lokasi, soft-deleted assignment, serta command/system context.

### 3. Tenant ownership

**Tujuan:** Tenant hanya dapat melihat dan melakukan aksi yang diizinkan terhadap profil, kontrak, tagihan, pembayaran, deposit, keluhan, dan dokumennya sendiri.

**File yang kemungkinan berubah:** `app/Models/User.php`, `app/Models/Tenant.php`, model resource tenant, access resolver/scopes, Service tenant/contracts/bills/payments/deposits/documents, route tenant portal, Form Request, Inertia shared props, dan tenant-access tests.

**Risiko:** Relasi user–tenant tidak unik/nullable; tenant dapat mengganti ID di URL atau payload; data tenant tercampur dengan akses staf; endpoint download/export lupa difilter.

**Cara testing:** Dua tenant berbeda dan satu staff; uji own vs other record pada setiap HTTP verb dan custom action, nested ID yang tidak cocok, list kosong/terfilter, forged foreign key, dokumen dan export, serta user tenant tanpa link tenant.

### 4. Policy implementation

**Tujuan:** Menegakkan authorization per record/action melalui `viewAny`, `view`, `create`, `update`, `delete`, `restore`, serta aksi domain seperti `approve`, `reject`, `cancel`, `verify`, `extend`, `transfer`, dan `download`.

**File yang kemungkinan berubah:** `app/Policies/*`, registrasi/discovery policy pada bootstrap/provider yang sesuai Laravel 13, model terkait, controller, Form Request `authorize()`, route bindings, Service custom action, dan policy/feature tests.

**Risiko:** Double rule yang bertentangan antara Spatie middleware dan Policy; mass action melewati Policy; nested record tidak diverifikasi; hardcoded role check muncul kembali.

**Cara testing:** Table-driven test per role, permission, lokasi, ownership, dan action; hilangkan permission tetapi pertahankan ownership dan sebaliknya; uji 403 untuk direct ID, mass/custom action, restore/download, dan route model binding.

### 5. Service query scope

**Tujuan:** Menempatkan filtering lokasi/tenant pada query boundary yang dipanggil Service, sehingga index, dropdown, search, reports, exports, dan lookup memakai dataset authorized yang sama. Awali dengan local scope/resolver eksplisit, bukan blanket global scope.

**File yang kemungkinan berubah:** reusable access service/contract, query scopes pada model, semua `app/Services/*`, controllers/report/export yang masih membuat query sendiri, dan tests query isolation.

**Risiko:** Service tertentu tetap memakai query global; count/aggregate bocor walau row list aman; pagination/filter/sort menghapus scope; N+1 meningkat; system command tidak mempunyai actor.

**Cara testing:** Bandingkan hasil list/count/chart/export/dropdown untuk aktor berbeda; uji search, filter, sort, pagination, eager loading, soft delete, actor null/system, dan query budget untuk mendeteksi regresi N+1.

### 6. Private storage

**Tujuan:** Menyimpan dokumen identitas tenant di disk private dengan nama/path acak, allowlist MIME/extension, batas ukuran, dan lifecycle replace/delete yang konsisten dengan transaksi database.

**File yang kemungkinan berubah:** `app/Services/TenantDocumentService.php`, Form Request dokumen, model/observer bila dipakai, `config/filesystems.php` hanya bila kebijakan disk membutuhkan, migration/data-move command terpisah untuk file lama bila ada, Vue upload form, dan file-security tests.

**Risiko:** File database dan storage tidak sinkron saat rollback; file lama tertinggal di public disk; MIME spoofing; path traversal; file dihapus sebelum transaction berhasil; backup/restore mengabaikan private files.

**Cara testing:** Upload tipe valid/invalid/spoofed/oversize, path acak, replace/delete dengan forced exception, soft delete/restore policy, tidak adanya file di `/storage`, migrasi file lama pada salinan data, dan storage failure.

### 7. Authorized download

**Tujuan:** Menyalurkan preview/download dokumen melalui named controller route yang dilindungi auth, permission, Policy, tenant/location ownership, response header aman, dan audit bila diperlukan.

**File yang kemungkinan berubah:** `routes/web.php`, controller/action download Tenant Document, `TenantDocumentPolicy`, Service file, Vue document links, possibly activity-log service/observer, dan download tests.

**Risiko:** Raw path bocor, predictable URL, content disposition/MIME tidak aman, signed URL dianggap pengganti authorization, atau cache membocorkan respons pengguna lain.

**Cara testing:** Owner/assigned staff/owning tenant vs unassigned/other tenant/guest, guessed URL, tampered ID/path, expired signature bila digunakan, deleted/missing file, response headers, cache control, dan bukti file tidak dapat diambil statis.

### Urutan implementasi

1. Tetapkan access matrix dan satu actor-aware access resolver.
2. Hardening login/session dan tutup route auth-only yang kehilangan permission.
3. Tambahkan relasi User–locations dan User–tenant serta local query scopes.
4. Terapkan Policy pada resource inti: User/Role, Property/Room, Tenant, RentalContract, lalu finance.
5. Propagasikan scoped query ke seluruh Service, dropdown, report, dan export.
6. Pindahkan Tenant Document ke private storage dan sediakan authorized download.
7. Perbaiki sidebar agar hanya sebagai UX reflection dari permission—bukan security boundary.
8. Jalankan matriks authorization/IDOR penuh sebelum menerima fitur Phase 2.

### Exit criteria

- Tidak ada akses lintas lokasi/tenant melalui list, direct ID, custom action, dropdown, report, export, atau file.
- User tidak aktif dan user tanpa kapabilitas tidak dapat mencapai route operasional.
- Route permission, Policy, dan Service scope memakai aturan akses yang konsisten.
- Dokumen sensitif tidak tersedia melalui public URL.

## Phase 2 - Stabilize Existing OpenCode Features

### Dependency

- Phase 1 selesai, khususnya Policy, query scope, private storage, dan authorized download.
- State machine Contract dan Room disepakati, termasuk dampak finance.
- Migration OpenCode ditinjau pada fresh database dan upgrade database yang berisi data.

### Prioritas dan kompleksitas

- **Prioritas:** P0 untuk keamanan Tenant Document; P1 untuk extension dan transfer sebelum modul finance diperluas.
- **Kompleksitas:** High.

### Risiko utama

- Kontrak menjadi invalid atau bertumpuk.
- Dua request bersamaan menyetujui extension/transfer yang bersaing.
- Status kamar tidak mencerminkan kontrak aktual.
- Perubahan harga/tanggal tidak direkonsiliasi dengan billing.
- UI menawarkan transisi yang tidak diterima backend.

### Tenant Document

**Tujuan:** Menyelesaikan CRUD yang benar-benar dapat diakses dari tenant detail, dengan file private dan authorization record-level.

**Urutan implementasi:**

1. Selesaikan model/relationship/enum label dan payload Inertia yang konsisten.
2. Ketatkan Form Request: allowlist tipe file, ukuran, document type, nomor/expiry date, dan tenant yang authorized.
3. Gunakan Policy dan Service-scoped tenant lookup pada create/read/update/delete/download.
4. Implementasikan replace/delete file yang failure-safe; tentukan perilaku soft delete dan restore.
5. Lengkapi UI index/create/edit/delete/download, empty-state add button, query preselection, `router` import, validation errors, confirmation, dan flash message sesuai pattern existing.
6. Tambahkan audit event untuk create/update/delete/download sesuai kebijakan data sensitif.

**Testing:** CRUD happy path; permission dan cross-location/tenant IDOR; invalid MIME/oversize; duplicate metadata sesuai aturan; download private; replacement rollback; missing file; soft delete/restore; frontend build.

### Contract Extension

**Tujuan:** Menjamin extension hanya memperpanjang kontrak yang valid dengan term yang berasal dari server, transisi status legal, dan dampak harga/billing yang eksplisit.

**Urutan implementasi:**

1. Definisikan state machine: Draft → Pending → Approved/Rejected/Cancelled, termasuk siapa yang boleh melakukan setiap transisi.
2. Jangan mempercayai `previous_end_date` atau harga lama dari client; baca kontrak terkunci di server. Validasi `new_end_date` lebih besar dari akhir efektif dan hitung durasi secara deterministik.
3. Tentukan aturan harga: tetap/berubah, effective date, prorata, deposit, invoice/bill masa depan, dan histori kontrak. Approval tidak boleh diam-diam merusak tagihan.
4. Cegah duplicate pending/approved overlap dengan validasi, DB constraint yang memungkinkan, transaction, dan `lockForUpdate` pada approval.
5. Revalidasi semua invariant saat approve, bukan hanya saat create. Larang edit/delete extension approved kecuali reversal workflow formal.
6. Selaraskan status kontrak: `extended` tidak boleh menghilangkan kontrak yang secara operasional masih aktif. Pisahkan lifecycle operasional dari histori extension bila perlu.
7. Selaraskan option payload, enum label, confirmation, validation error, dan UI action visibility.

**Testing:** kontrak milik lokasi lain; tanggal sama/mundur; harga/durasi invalid; duplicate pending; dua approval bersamaan; repeat extension; rejected/cancelled; forged previous terms; rollback; status active listing; dampak bill; MySQL transaction tests.

### Room Transfer

**Tujuan:** Memindahkan kontrak aktif ke kamar yang sah tanpa menghasilkan double occupancy atau status kamar yang tidak konsisten.

**Urutan implementasi:**

1. Definisikan state machine dan satu jalur side-effect: Draft → Pending → Approved/Completed atau Rejected/Cancelled. Update umum tidak boleh mengatur status final dan melewati Service transition.
2. Validasi tenant–contract–old room berasal dari relasi yang sama; jangan menerima old room sebagai fakta dari client.
3. Validasi destination room: authorized location, properti/kebijakan lintas lokasi, status available, kapasitas, gender/room type bila berlaku, tanggal efektif, dan tidak sama dengan old room.
4. Saat approval, lock contract, old room, new room, dan competing transfer rows dalam satu transaction; re-check availability setelah lock.
5. Update `rental_contract.room_id`, old room status, new room status, transfer record, dan activity log secara atomik.
6. Tentukan dampak harga, deposit, prorata, meter final/initial, bill, serta histori kamar sebelum implementasi approval.
7. Selaraskan UI submit/approve/cancel, dropdown berbasis authorized available rooms, label enum, confirmation, dan edit page yang tidak memakai raw numeric ID.

**Testing:** mismatched tenant/contract/old room; occupied/maintenance/inactive destination; cross-location; same room; two concurrent transfers ke kamar sama; rollback di setiap side-effect; old/new room status; cancel/reject matrix; meter/bill/deposit effects; frontend build.

### Service layer dan transaction gate

- Controller hanya melakukan HTTP orchestration, authorization, dan response; lifecycle berada di Service.
- Service menerima actor atau authorized aggregate yang jelas dan tetap menerapkan scoped lookup.
- Semua transition method bersifat eksplisit (`submit`, `approve`, `reject`, `cancel`), idempotent bila aman, dan menolak replay ilegal.
- Transaction tidak cukup tanpa revalidation, row locking, dan constraint untuk invariant yang dapat diperebutkan.
- Side-effect file dan activity log mempunyai strategi after-commit/compensation yang jelas.

### Exit criteria

- Ketiga fitur berstatus Ready melalui review ulang terpisah.
- Tidak ada blocker pada daftar `Required Fix Before Commit` di review OpenCode.
- Test mencakup unauthorized, invalid lifecycle, rollback, duplicate, dan concurrency—not only superadmin happy path.
- Commit feature terpisah dan dapat di-revert tanpa merusak security foundation.

## Phase 3 - Financial Module

### Dependency

- Phase 1 telah melindungi semua finance query/action berdasarkan lokasi dan tenant.
- Contract Extension dan Room Transfer sudah mempunyai dampak harga, kamar, meter, deposit, dan tanggal efektif yang disepakati.
- Siklus kontrak, bill status, payment status, decimal money, timezone, dan period format sudah distandardisasi.

### Prioritas dan kompleksitas

- **Prioritas:** P1 — fungsi inti bisnis setelah keamanan dan kontrak stabil.
- **Kompleksitas:** High.

### Risiko utama

- Double billing, meter usage negatif, pembayaran melebihi tagihan, dan saldo tunggakan salah.
- Generator berulang membuat bill/item duplikat.
- Update extension/transfer mengubah dasar tagihan tanpa audit/reconciliation.
- Approval pembayaran dan update bill terpisah menghasilkan partial state.

### Urutan implementasi

#### 1. Bill Category

- Lengkapi CRUD untuk tabel/model yang sudah ada, termasuk code unik, recurring/active, soft delete sesuai standar, permission, Policy, location semantics, search, dan pagination.
- Definisikan kategori sistem yang tidak boleh dihapus bila sudah dipakai dan mapping kategori sewa/listrik/air/denda.
- **Kompleksitas:** Low–Medium. **Risiko:** kategori terhapus tetapi dipakai bill item; code seed tidak idempotent.
- **Testing:** CRUD/permission, unique code, in-use delete, soft delete/restore, seeder rerun.

#### 2. Meter listrik

- Bangun CRUD dari schema `meter_readings` dengan `ReadingType::Electricity`, authorized room selection, periode unik, previous reading dari record sah sebelumnya, current ≥ previous, rate dan cost decimal, bukti foto private bila sensitif.
- Pisahkan recording, correction, dan billing status agar koreksi tidak diam-diam mengubah bill terverifikasi.
- **Kompleksitas:** Medium–High. **Risiko:** period duplicate, rollover/replacement meter, out-of-order reading, concurrent input.
- **Testing:** first/subsequent/out-of-order reading, negative usage, duplicate period, cross-location, concurrent create, correction after billed.

#### 3. Meter air

- Gunakan workflow meter yang sama dengan `ReadingType::Water`, bukan copy-paste controller/service terpisah; izinkan aturan tarif khusus hanya melalui strategy/configuration yang eksplisit.
- **Kompleksitas:** Medium setelah listrik. **Risiko:** asumsi tarif listrik diterapkan keliru ke air dan unique key/type tidak dihormati.
- **Testing:** matriks yang sama dengan listrik ditambah coexistence dua reading type pada kamar/periode yang sama.

#### 4. Billing

- Stabilkan Bill CRUD/generator yang sudah ada; persist `bill_items`, hubungkan sewa dan meter, tetapkan due date, proration, late fee, serta snapshot rate/description.
- Generator harus memakai transaction, unique business key/idempotency, locking yang relevan, scoped/system execution context, dan dry-run/report hasil.
- Tentukan perilaku terhadap extension, transfer, check-out, correction meter, dan pembatalan bill.
- **Kompleksitas:** High. **Risiko:** duplicate bill, partial items, billing kamar/tenant salah, retroactive price mutation.
- **Testing:** rerun generator, concurrent generator, partial period, extension/transfer, zero usage, rollback, cancelled contract, MySQL fresh/upgrade database.

#### 5. Payment

- Lengkapi verify/reject/cancel/refund routes, controller, UI, Policy, dan confirmation; semua perubahan payment dan bill balance/status harus atomik.
- Validasi payment method, amount, reference uniqueness, proof private, overpayment/partial payment policy, verifier separation, dan audit log.
- **Kompleksitas:** High. **Risiko:** double verification, overpayment, bill paid tanpa payment sah, bukti publik.
- **Testing:** pending→verified/rejected/cancelled, replay, concurrent verification, partial/multiple payments, overpayment, cross-tenant/location, rollback, file access.

#### 6. Tunggakan

- Bangun query/service/page tunggakan dari remaining amount dan due date, bukan status yang mudah stale; sediakan aging buckets, filter lokasi/periode/tenant, dan action yang terotorisasi.
- Tambahkan scheduled overdue marking/late fee hanya setelah formula, timezone, idempotency, grace period, dan pembatalan disepakati.
- **Kompleksitas:** Medium–High. **Risiko:** aging/status tidak sinkron, late fee berulang, data tenant bocor melalui aggregate/export.
- **Testing:** boundary due date/timezone, partial payment, paid-after-overdue, rerun scheduler, late-fee idempotency, location/tenant scope, pagination/export parity.

### Exit criteria

- Alur meter → bill item → bill → payment → remaining/overdue dapat direkonsiliasi dari data sumber.
- Semua uang memakai `decimal(15,2)` dan tidak ada perhitungan float.
- Generator/scheduler aman dijalankan ulang dan terhadap konkurensi.
- Semua action finansial terotorisasi, tercatat, dan mempunyai negative/rollback tests.

## Phase 4 - Reporting

### Dependency

- Phase 1 query scopes stabil.
- Data kontrak/kamar Phase 2 dan data finansial Phase 3 sudah dapat dipercaya.
- Definisi KPI, period boundary, timezone, serta source-of-truth setiap laporan disepakati.

### Prioritas dan kompleksitas

- **Prioritas:** P2 — setelah transaksi sumber stabil.
- **Kompleksitas:** Medium–High.

### Risiko utama

- Aggregate membocorkan lokasi walaupun detail page aman.
- Angka web, Excel, dan PDF berbeda karena query terpisah.
- `strftime` yang ada gagal pada target MySQL/MariaDB.
- Export besar menghabiskan memory atau melewati permission/filter.

### Laporan tambahan dan urutan implementasi

1. Perbaiki query laporan keuangan agar portable/benar untuk MySQL/MariaDB dan gunakan date range yang eksplisit.
2. Terapkan shared report query/service yang selalu menerima actor dan filter lokasi; occupancy report yang sudah ada menjadi reference pertama setelah diperbaiki.
3. Selesaikan halaman yang route/controller-nya sudah ada tetapi Vue page belum ada: tenant dan maintenance.
4. Tambahkan laporan berdasarkan nilai bisnis: tunggakan/aging, pembayaran, pendapatan–pengeluaran/profit-loss, kamar/availability, tenant movement/contract expiry, meter consumption, inventory/maintenance bila diperlukan.
5. Standardisasi filter: lokasi, building/floor/room, periode, status, tenant; setiap child option harus sudah scoped.
6. Gunakan query/filter DTO yang sama untuk halaman, Excel, dan PDF. Export tidak boleh membuat query global kedua.
7. Terapkan `view reports` dan `export reports` secara terpisah di route, Policy/service, serta tombol UI.
8. Queue/chunk export besar hanya bila volume aktual membutuhkannya; file hasil export harus private dan berumur terbatas.

### Testing

- Fixture dua lokasi dan dua tenant; bandingkan aggregate authorized vs database ground truth.
- Filter combination, empty period, boundary date/timezone, pagination, dan soft-deleted records.
- Snapshot/parity nilai web–Excel–PDF; unauthorized export; guessed export URL; large dataset memory/time.
- Jalankan query terhadap MySQL/MariaDB, khususnya grouping tanggal dan decimal aggregation.

### Exit criteria

- Tidak ada laporan atau export global bagi user terbatas.
- Semua angka web/export berasal dari query service yang sama dan dapat direkonsiliasi.
- Laporan target berjalan di MySQL/MariaDB tanpa SQL SQLite-specific.
- Permission view/export dan menu visibility konsisten.

## Phase 5 - Additional Settings

### Dependency

- Phase 1 authorization foundation selesai.
- Event/action yang ingin dicatat dari Phase 2 dan Phase 3 sudah stabil.
- Scope dan ownership Boarding Rule/Business Profile telah ditentukan.

### Prioritas dan kompleksitas

- **Prioritas:** P2 untuk Activity Log UI; P3 untuk Peraturan Kos dan Business Profile kecuali menjadi kebutuhan operasional langsung.
- **Kompleksitas:** Medium.

### Risiko utama

- Settings menjadi jalur privilege escalation.
- Peraturan kos terlihat oleh tenant/lokasi yang salah.
- Activity log menyimpan password, token, nomor identitas, atau data finansial sensitif secara mentah.
- Business profile diperlakukan singleton tanpa constraint atau ownership yang jelas.

### Urutan implementasi

#### 1. Activity Log UI dan coverage

- Audit coverage observer/service lebih dulu; tentukan event semantic seperti approve, reject, verify, transfer, extend, download, restore, dan bukan hanya generic update.
- Redact secret dan PII dari `old_values`/`new_values`; batasi payload, tetapkan retention, dan jangan sediakan edit/delete umum.
- Bangun read-only indexed UI dengan filter actor/module/action/date/location, permission ketat, pagination, dan detail aman.
- **Kompleksitas:** Medium–High. **Testing:** event completeness, rollback tidak meninggalkan log palsu, redaction, cross-location visibility, append-only behavior, performance/index.

#### 2. Peraturan kos

- Lengkapi CRUD `BoardingRule` mengikuti Service/Form Request/Policy/Vue pattern, dengan target property/all, effective date, active state, ordering/versioning, dan tenant visibility.
- Putuskan soft-delete/schema consistency melalui migration baru bila dibutuhkan; jangan ubah migration lama.
- **Kompleksitas:** Medium. **Testing:** location ownership, all-vs-property precedence, effective dates, tenant read-only access, inactive/deleted rule.

#### 3. Business profile

- Definisikan apakah satu profil global atau per legal entity/property sebelum CRUD. Batasi update ke owner/permission khusus.
- Validasi tax/invoice/payment fields; lindungi logo/signature/payment data sesuai sensitivity; gunakan nilai profile sebagai snapshot pada invoice bila histori harus tetap stabil.
- **Kompleksitas:** Medium. **Testing:** singleton/uniqueness, unauthorized update, validation, file handling, invoice snapshot after profile change.

#### 4. Konsolidasi settings navigation dan permission

- Tambahkan menu hanya jika shared permissions benar dan tetap lindungi route/Policy. Menu bukan pengganti authorization.
- Lindungi Role & Permission dari privilege escalation: system role, role hierarchy, assignment ceiling, dan last-owner protection.
- **Kompleksitas:** Medium. **Testing:** permission matrix, direct URL, hidden-menu bypass, role escalation, last privileged account.

### Exit criteria

- Settings route tidak hanya bergantung pada `auth`.
- Activity log read-only, ter-scope, dan bebas secret/PII sensitif yang tidak diperlukan.
- Peraturan kos dan business profile mempunyai ownership, lifecycle, dan permission yang eksplisit.
- Sidebar mencerminkan authorization yang sebenarnya tanpa menjadi enforcement layer.

## Urutan Eksekusi Keseluruhan

1. Selamatkan dan pisahkan dirty OpenCode work; bentuk baseline bersih.
2. Tutup paparan langsung: route permission yang hilang, inactive user, dan dokumen public.
3. Bangun access resolver, relasi user, scopes, Policies, lalu propagasikan ke semua query/action.
4. Stabilkan Tenant Document sepenuhnya.
5. Finalisasi lifecycle Contract Extension dan dampak billing.
6. Finalisasi Room Transfer, locking, room status, meter/deposit/billing effects.
7. Bangun Bill Category dan meter listrik/air.
8. Stabilkan billing generator, payment workflow, dan tunggakan.
9. Bangun report dari query transaksi yang telah stabil, kemudian export.
10. Tambahkan Activity Log UI, Peraturan Kos, dan Business Profile.
11. Lakukan final security, concurrency, responsive, performance, backup/restore, dan deployment rehearsal sebelum production release.

## Definition of Done Global

Sebuah item hanya dapat masuk baseline apabila:

- Requirement, state transition, ownership, dan permission-nya tertulis.
- Controller tetap tipis; Service memegang business flow; Form Request memvalidasi input; Policy mengotorisasi record/action.
- List/find/dropdown/report/export menggunakan scope aktor yang sama.
- Multi-table operation memakai transaction serta locking/constraint yang sesuai.
- Test mencakup happy path, validation, 403/IDOR, lifecycle ilegal, rollback, duplicate/concurrency, dan MySQL/MariaDB bila relevan.
- UI mengikuti Vue 3 `<script setup>`, komponen existing, error/flash/pagination/search pattern, Bahasa Indonesia, Lucide, dan dark mode.
- Route, permission seeder, sidebar, activity log, dokumentasi, serta test diperbarui sebagai satu perubahan koheren.
- Tidak ada secret/PII/private file yang dapat diakses melalui public storage atau URL tanpa authorization.
- Commit kecil, terfokus, dapat direview, dan dapat di-revert; migration lama tidak dimodifikasi.

## Rekomendasi Keputusan

Jangan menjadikan dirty OpenCode tree sebagai baseline sekarang. Jalur paling aman adalah mempertahankannya sebagai checkpoint WIP, membangun security foundation dari baseline bersih, kemudian membawa kembali Tenant Document, Contract Extension, dan Room Transfer satu per satu sambil memenuhi gate Phase 2. Modul finansial harus menunggu keputusan lifecycle extension/transfer karena tanggal, harga, kamar, meter, deposit, dan billing saling bergantung. Reporting dan settings dikerjakan setelah data sumber dan batas akses dapat dipercaya.
