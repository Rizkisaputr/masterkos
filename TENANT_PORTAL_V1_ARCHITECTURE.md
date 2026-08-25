# Tenant Portal V1 & Billing Reminder Architecture

Status: **read-only design**  
Tanggal audit: 24 Agustus 2026  
Tahap: STEP TENANT 1  
Keputusan implementasi: **belum diotorisasi**

Dokumen ini adalah rancangan berdasarkan arsitektur MasterKos saat ini. Dokumen ini tidak mengubah kode, migration, database, atau autentikasi Breeze.

## Ringkasan audit arsitektur saat ini

- `tenants.user_id` sudah tersedia, nullable, unique, dan `nullOnDelete`. Model `Tenant` dan `User` sudah dapat dihubungkan tanpa `company_users`.
- `tenants.company_id` sudah wajib dan menjadi ownership root data penghuni.
- `company_users` saat ini adalah membership operator/customer untuk pengguna administrasi dan merupakan sumber `CompanyContext`. Ini tidak cocok dijadikan membership penghuni.
- Spatie Permission sudah memakai team key `company_id`. Role `tenant` legacy sudah ada, tetapi permission-nya adalah permission CRUD admin seperti `view tenants`, `view bills`, dan `create payments`. Role ini **tidak aman untuk portal** dan tidak boleh dipakai apa adanya.
- Policy sekarang hanya memeriksa company ownership. Itu cukup untuk admin company, tetapi belum menegakkan self ownership penghuni.
- `RentalCycle` sudah mendukung daily, weekly, monthly, quarterly, semiannual, dan annual. Namun command `bills:generate` dan service terkait masih berorientasi monthly.
- Kontrak memiliki `start_date`, `end_date`, `rental_cycle`, `due_day`; bill sudah memiliki `due_date`. Belum ada sumber eksplisit untuk `next_due_date` kontrak atau kualitas tanggal masuk historis.
- Command notifikasi sudah melakukan iterasi Company aktif secara eksplisit, tetapi mengirim reminder bill berulang ke seluruh admin untuk setiap eksekusi, bukan kepada tenant, dan belum idempotent.
- Database notifications sudah tersedia dan data notifikasi sudah memuat `company_id`, tetapi belum memiliki unique key reminder.
- Feature registry Basic/Premium dan company override sudah tersedia. Belum ada feature `tenant_portal`.
- `EnsureActiveUser` sudah menolak user nonaktif. `RequireCompanyContext` saat ini mengharuskan membership `company_users`, sehingga portal membutuhkan context resolver khusus tenant, bukan perubahan autentikasi.

## 1. Tenant portal goal

Tenant Portal adalah area mandiri, mobile-first, bagi penghuni yang telah memiliki akun. Portal menggunakan guard/session Breeze yang sama, tetapi memiliki route, layout, controller/service, permission, dan policy boundary sendiri.

Tujuan V1:

- penghuni melihat identitas, kamar, kontrak aktif, tagihan, pembayaran, deposit, pengumuman, dokumen, dan notifikasi miliknya;
- penghuni dapat membuat keluhan/perawatan untuk kamar/kontrak aktif miliknya;
- setiap akses ditegakkan server-side dengan self ownership dan company ownership;
- reminder in-app mengikuti `due_date` masing-masing bill, bukan satu tanggal global;
- owner mengaktifkan akses akun melalui template role Tenant, tanpa memilih permission per penghuni;
- Platform Admin tetap mengendalikan entitlement `tenant_portal` per Company.

Non-goal V1: mengubah guard/password Breeze, menjadikan tenant anggota `company_users`, memberikan CRUD admin, WhatsApp otomatis, pembayaran online, dan perubahan data profil mandiri.

## 2. User/Tenant relationship

### Model utama

```text
User (authenticated account)
  1 -> 0..1 Tenant (tenants.user_id, unique)
Tenant
  * -> 1 Company
  1 -> * RentalContract -> Room/Property
  1 -> * Bill -> * Payment
  1 -> * Deposit / TenantDocument / MaintenanceRequest
```

Keputusan:

1. `tenants.user_id` adalah link akun portal dan sumber self ownership.
2. `tenants.company_id` adalah company context tenant. Portal tidak mengambil company dari session picker atau `company_users`.
3. Seorang user V1 hanya boleh terhubung ke satu Tenant karena unique constraint yang sudah ada. Dukungan satu akun untuk beberapa tenant/company ditunda.
4. `company_users` tetap hanya untuk Platform/Company operator. Tidak perlu menambah membership tenant.
5. Email pada `users.email` adalah identitas login. `tenants.email` tetap data kontak dan tidak otomatis menjadi sumber otorisasi.

Invariant yang harus dijaga pada implementasi:

- tenant yang di-resolve harus tidak terhapus dan `tenant.user_id === auth()->id()`;
- user aktif, Tenant eligible untuk portal, Company aktif, dan feature efektif `tenant_portal` aktif;
- semua record turunan harus cocok dengan `tenant.id` **dan** Company tenant;
- link/re-link account harus menolak user yang sudah terhubung ke Tenant lain.

## 3. Access model

Pipeline portal:

```text
auth + verified + active user
  -> resolve Tenant dari auth user (bukan request)
  -> validate tenant portal access state
  -> derive Company dari Tenant
  -> validate Company active + effective feature
  -> set Spatie team context ke company_id selama request
  -> permission portal
  -> policy: self ownership + company ownership
  -> company/tenant-scoped query
```

Portal perlu middleware/context terpisah secara konsep, misalnya `tenant.portal.context`. Resolver ini tidak boleh memanggil `CompanyContext::accessibleQuery()` karena method tersebut bergantung pada `company_users`. Resolver menyediakan `currentTenant` dan `currentCompany` hanya untuk request portal, lalu membersihkan Spatie team context pada akhir request.

Route portal sebaiknya berada di prefix dan namespace terpisah, misalnya `/saya/*` dengan nama `tenant-portal.*`. Jangan memakai controller atau route CRUD admin. Setelah login, landing resolver mengarahkan:

- user dengan Tenant aktif-linked dan feature aktif -> dashboard portal;
- operator dengan company membership -> dashboard admin existing;
- Platform Admin -> area platform existing;
- akun tanpa konteks valid -> halaman akses tidak tersedia / logout sesuai kebijakan existing.

Urutan authorization tidak boleh hanya bergantung pada route permission. Query list selalu dimulai dari tenant hasil resolver. Route detail menggunakan scoped binding atau lookup melalui relation tenant; ID asing menghasilkan 404 (disarankan untuk mengurangi enumeration), sedangkan kegagalan entitlement/permission menghasilkan 403.

Contoh pola konseptual:

```text
$tenant = tenantPortalContext.currentTenant();
$bill = $tenant->bills()->whereKey($routeId)->firstOrFail();
authorize('viewPortal', $bill);
```

Policy portal harus memeriksa kedua sisi:

```text
record.tenant_id == currentTenant.id
AND record company ownership == currentTenant.company_id
```

Untuk Payment, ownership harus cocok lewat `payment.tenant_id` dan `payment.bill.tenant_id`; mismatch dianggap integritas data dan akses ditolak. Prinsip serupa berlaku untuk contract, room, deposit, document, notification, dan maintenance.

## 4. Role & permission

### Hasil audit role

Role legacy `tenant` ada di seeder, tetapi berisi permission admin (`view tenants`, `view contracts`, `view bills`, `create payments`, dan lain-lain). Memberikan role tersebut ke akun portal berisiko membuka route admin bila feature dan company context terpenuhi. Role legacy harus diaudit datanya dan tidak digunakan sebagai role portal sebelum diremediasi pada tahap implementasi.

### Rekomendasi

Gunakan role company-team bernama `tenant` sebagai **template portal**, tanpa `company_users`. Assignment disimpan melalui mekanisme Spatie team `company_id` pada user linked. Nama permission portal diberi namespace eksplisit agar tidak bertabrakan dengan CRUD admin:

- `tenant.dashboard`
- `tenant.profile.view`
- `tenant.room.view`
- `tenant.contract.view`
- `tenant.bill.view`
- `tenant.payment.view`
- `tenant.deposit.view`
- `tenant.announcement.view`
- `tenant.maintenance.view`
- `tenant.maintenance.create`
- `tenant.document.view`
- `tenant.notification.view`

Namespace dot adalah boundary khusus portal dan sengaja berbeda dari permission CRUD admin `{action} {resource}`. Permission portal tidak pernah diberikan kepada route admin dan permission admin tidak pernah cukup untuk route portal tanpa policy self ownership.

Company Owner/Admin mengelola satu template role Tenant pada level Company. Saat akun dibuat/link, sistem meng-assign role template tersebut otomatis dalam team Company. Owner dapat mengubah template untuk semua tenant company sekaligus; tidak ada checklist per penghuni. V1 sebaiknya mengunci permission berbahaya dan hanya mengizinkan owner memilih subset permission portal yang disediakan. Platform permission dan admin CRUD tidak boleh tersedia dalam editor template Tenant.

Untuk menghindari perubahan mendadak pada semua penghuni tanpa jejak, perubahan template dicatat di activity log. Default template harus cukup untuk seluruh menu V1. Deaktivasi akses dilakukan pada link/access state, bukan dengan memberi role admin lain.

## 5. Tenant menu

| Menu | V1 | Sifat |
|---|---:|---|
| Dashboard Saya | Ya | Ringkasan read-only |
| Profil Saya | Ya | Read-only; perubahan melalui admin di V1 |
| Kamar Saya | Ya | Kamar dari kontrak aktif/current |
| Kontrak Saya | Ya | Detail dan unduh kontrak milik sendiri |
| Tagihan Saya | Ya | List/detail read-only |
| Riwayat Pembayaran | Ya | List/detail read-only |
| Deposit Saya | Ya | Ringkasan/status read-only |
| Pengumuman | Ya | Hanya audience yang cocok dan Company yang sama |
| Ajukan Keluhan / Perawatan | Ya | Create + lihat status milik sendiri; tanpa edit workflow admin |
| Dokumen Saya | Ya | List/download milik sendiri |
| Notifikasi | Ya | List, tandai baca, tandai semua baca milik user sendiri |

Menu ditampilkan berdasarkan feature + permission, tetapi backend selalu mengulang seluruh enforcement. Jika child feature maintenance/documents dinonaktifkan, item terkait hilang dan route tetap menolak akses.

## 6. Dashboard

Dashboard tenant adalah halaman tugas personal, bukan salinan dashboard admin. Data minimum:

- sapaan dan nama tenant;
- nomor kamar, properti/bangunan secara ringkas;
- status kontrak dan tanggal berakhir;
- tagihan berikutnya/terdekat yang masih memiliki saldo;
- nominal tersisa, jatuh tempo, dan label jumlah hari (`7 hari lagi`, `Hari ini`, `Terlambat 2 hari`);
- pembayaran terakhir yang verified (tanggal, nominal, status);
- satu sampai tiga pengumuman terbaru yang audience-nya cocok;
- unread notification count.

Definisi “tagihan berikutnya”:

1. bill unpaid/partial/overdue dengan `due_date` paling awal;
2. bila belum ada bill, gunakan `contract.next_due_date` sebagai preview jadwal, dengan nominal kontrak dan label “Tagihan belum diterbitkan”;
3. bill cancelled/draft tidak ditampilkan sebagai kewajiban aktif.

Dashboard service harus memulai query dari current Tenant, melakukan eager loading, membatasi result, dan tidak menerima `tenant_id` dari client.

## 7. Billing cycle

MasterKos sudah memiliki enum cycle lebih luas daripada kebutuhan minimum. Untuk portal dan reminder, bedakan konsep berikut:

- `rental_cycle`: label frekuensi kontrak (existing);
- `billing_interval_months`: interval per penerbitan bill untuk cycle berbasis bulan;
- `billing_anchor_date`: anchor kalender untuk menghitung periode berikutnya;
- `next_due_date`: due date operasional berikutnya pada kontrak, terutama sebelum bill diterbitkan;
- `bill.due_date`: due date immutable untuk bill yang sudah diterbitkan.

V1 wajib menerima:

- monthly -> interval 1 bulan;
- yearly pada UI -> nilai enum existing `annual`, interval 12 bulan.

Lebih aman mendukung `N months` sejak fondasi karena existing enum sudah memiliki quarterly (3) dan semiannual (6), dan data nyata dapat bervariasi. Rekomendasi bukan menambah string enum `custom`, tetapi menggunakan interval tervalidasi `billing_interval_months >= 1` untuk cycle berbasis bulan. Preset UI: 1, 3, 6, 12; nilai lain tampil sebagai “Setiap N bulan”. Ini menghindari penambahan enum untuk setiap variasi.

Cycle daily/weekly existing tidak perlu masuk UI portal V1, tetapi desain kalkulator tidak boleh merusaknya. Implementasi billing generator multi-cycle dilakukan terpisah dan harus diuji sebelum mengaktifkannya.

Aturan kalender:

- perhitungan menggunakan timezone Company; fallback terdefinisi ke `Asia/Jakarta`, bukan timezone process yang implisit;
- anchor tanggal 29/30/31 memakai aturan clamp ke hari terakhir bulan dan kembali ke hari anchor ketika bulan berikutnya mendukungnya;
- perubahan cycle/anchor hanya memengaruhi periode yang belum diterbitkan; bill historis tidak dihitung ulang;
- `due_day` existing tidak menjadi satu-satunya sumber karena tidak cukup untuk yearly/custom dan edge akhir bulan.

## 8. Due date model

Tiga konsep wajib terpisah:

1. **Historical move-in date**: fakta kapan penghuni pertama kali masuk; boleh actual, estimated, atau unknown.
2. **Billing cycle/anchor**: aturan pembentukan periode.
3. **Next due date**: tanggal operasional eksplisit untuk kewajiban berikutnya.

Model konseptual yang disarankan:

| Field | Lokasi | Arti |
|---|---|---|
| `historical_move_in_date` nullable | Tenant atau onboarding profile | Fakta historis jika diketahui/perkiraan |
| `historical_move_in_date_precision` | Tenant | `actual`, `estimated`, `unknown` |
| `billing_anchor_date` | RentalContract | Anchor kalender billing |
| `billing_interval_months` nullable | RentalContract | N bulan untuk monthly/yearly/custom |
| `next_due_date` | RentalContract | Due operasional berikutnya |
| `due_date` existing | Bill | Due date bill yang diterbitkan |

Invariant:

- precision `unknown` mengharuskan historical date null;
- `actual`/`estimated` mengharuskan date terisi;
- contract current yang akan menghasilkan tagihan harus memiliki cycle, nominal, anchor, dan `next_due_date` yang valid;
- reminder bill selalu memakai `bill.due_date`; reminder tidak pernah menghitung ulang due date dari move-in date;
- saat bill berhasil diterbitkan, advance `contract.next_due_date` secara atomik sesuai interval;
- koreksi next due date oleh admin membutuhkan alasan dan activity log.

Contoh valid secara bersamaan:

- Tenant A: monthly, `next_due_date = 2026-09-05`;
- Tenant B: monthly, `next_due_date = 2026-09-17`;
- Tenant C: annual, `next_due_date = 2027-01-12`.

## 9. Existing tenant migration

Ini adalah flow onboarding data, bukan migration database pada tahap ini.

Untuk contoh 38 kamar, gunakan wizard/import staging per Company dengan validasi dan preview. Prioritas go-live per penghuni:

1. room dan ownership Company;
2. Tenant dan status current;
3. current agreement/contract;
4. billing cycle/interval;
5. `next_due_date` eksplisit;
6. nominal sewa;
7. historical move-in date + precision bila tersedia;
8. akun portal setelah data minimum lolos validasi.

Mapping tanggal lama:

- bukti kuat -> `actual` + tanggal;
- ingatan/perkiraan -> `estimated` + tanggal perkiraan yang dinyatakan sebagai perkiraan;
- tidak diketahui -> `unknown` + null.

Jangan menyalin `next_due_date` menjadi tanggal masuk dan jangan membuat `start_date` palsu tanpa penanda. Karena schema contract existing mewajibkan `start_date/end_date`, tahap implementasi harus memilih model “current agreement onboarding” yang jujur: menambah metadata provenance/precision atau menyiapkan record onboarding sebelum kontrak final. Keputusan final memerlukan review data nyata sebelum migration dibuat.

Checklist batch sebelum aktivasi portal:

- tidak ada room lintas Company;
- satu current contract yang dipilih secara deterministik;
- nominal decimal valid;
- `next_due_date` tidak kosong;
- email login unik dan bukan email tenant lain;
- preview bill pertama disetujui operator;
- akun baru belum diaktifkan sampai link dan permission selesai atomik.

## 10. Reminder architecture

Default milestone V1:

- H-7: `pre_due_7`;
- H-3: `pre_due_3`;
- H-1: `pre_due_1`;
- H: `due_today`;
- Overdue: `overdue_1` pada hari pertama setelah jatuh tempo.

Reminder dibuat untuk bill yang masih `unpaid`, `partial`, atau `overdue`, memiliki remaining amount > 0, tenant linked ke user aktif, Company aktif, dan feature portal/billing efektif. Bill paid/cancelled/deleted tidak menghasilkan reminder.

Flow konseptual:

```text
Company-aware scheduler
  -> ReminderCandidateFinder(company, businessDate)
  -> bill due milestone matcher
  -> ReminderEvent idempotent
  -> in-app database notification kepada tenant.user
  -> future channel deliveries (email/WhatsApp/push)
```

Milestone dihitung menggunakan tanggal bisnis Company, bukan `diffInDays(now())` yang sensitif jam. `days_until_due = due_date - business_date`; nilai 7/3/1/0/-1 dipetakan ke milestone di atas.

Reminder hanya memberi tahu tagihan yang sudah ada. `contract.next_due_date` digunakan generator/preview dan health check; scheduler reminder tidak membuat nominal kewajiban hanya dari contract.

## 11. Scheduler

Scheduled process yang disarankan berjalan harian (misalnya setelah bill generation), dan dapat dijalankan ulang dengan aman:

```text
Scheduler
  -> query Company secara eksplisit (chunkById)
  -> untuk tiap Company:
       refresh status dan effective tenant_portal entitlement
       tentukan business date/timezone
       query bill milik Company via explicit company predicate
       buat reminder event/notifikasi dalam transaksi pendek
  -> catat metric per Company
```

Larangan arsitektural:

- tidak memakai session `current_company_id`;
- tidak mengandalkan `CompanyContext::current()` implicit dalam command/job;
- tidak menjalankan satu query bill global tanpa predicate Company;
- tidak membawa Eloquent model besar ke queued job tanpa `company_id` dan record ID eksplisit.

Jika memakai queued job, payload minimum adalah `company_id`, `bill_id`, `milestone`, `channel`, dan business due date. Job melakukan re-query, re-validasi Company/feature/ownership/status sebelum delivery. Company suspended di tengah proses menyebabkan skip/cancel yang tercatat.

Command notifikasi existing dapat menjadi referensi iterasi Company, tetapi perilakunya harus dipisahkan dari reminder admin existing. Jangan memperluas `GenerateNotifications` tanpa mengatasi duplikasi legacy.

## 12. Idempotency

Unique identity reminder:

```text
company_id + tenant_id + bill_id + due_date + milestone + channel
```

Canonical idempotency key:

```text
bill-reminder:{company_id}:{tenant_id}:{bill_id}:{YYYY-MM-DD}:{milestone}:{channel}
```

Rekomendasi kuat adalah tabel event/delivery khusus pada implementasi, dengan unique index pada komponen di atas, bukan pencarian JSON notifications. Scheduler melakukan insert/upsert event. Untuk channel `database`, event dan row database notification dibuat dalam satu database transaction dan event menyimpan `notification_id`; collision unique berarti “sudah dibuat” dan bukan error.

Status event minimal: `pending`, `sent`, `skipped`, `failed`, plus `attempt_count`, `last_attempt_at`, `sent_at`, dan failure reason. Retry hanya untuk `pending/failed` sesuai policy. Jangan menggunakan flag tunggal pada Bill karena satu bill memiliki lima milestone dan kelak beberapa channel.

Jika `due_date` resmi berubah, due date menjadi bagian key sehingga jadwal baru dapat menghasilkan reminder baru. Event lama dipertahankan sebagai audit; event pending lama dibatalkan. Perubahan harus dilog. Overdue V1 hanya satu milestone `overdue_1`, sehingga scheduler harian tidak mengirim overdue yang sama berulang.

## 13. Notification

V1 menggunakan Laravel database notification existing. Payload tenant minimum:

- `company_id`, `tenant_id`, `category`, `milestone`;
- `bill_id`, `bill_number`, `due_date`;
- `remaining_amount` (bukan selalu total amount);
- judul dan pesan Bahasa Indonesia;
- URL route portal, bukan `bills.show` admin;
- `idempotency_key`/`reminder_event_id`.

Notification list selalu berasal dari `$user->notifications()` lalu difilter `data.company_id` dan, untuk notifikasi tenant, `data.tenant_id`. Mark-as-read mencari ID melalui relation user tersebut; client tidak dapat menandai notifikasi user lain.

Integration point masa depan menggunakan channel adapter/outbox:

```text
ReminderEvent -> ChannelDelivery
  database (V1)
  email (deferred)
  whatsapp (deferred; explicit consent/template/provider)
  push (deferred; device token/consent)
```

Domain event dan message data dipisahkan dari provider. Nomor WhatsApp/email tidak dikirim ke provider pada V1. Preferensi channel, consent, quiet hours, rate limit, delivery receipt, dan secret provider ditunda.

## 14. Account onboarding

### Existing tenant

Owner/Admin memilih Tenant dari Company aktif, lalu:

1. sistem memvalidasi Tenant, current contract, room, next due date, dan feature;
2. admin memilih user existing yang belum linked atau membuat user melalui flow existing;
3. sistem link `tenants.user_id`, assign role template Tenant pada team Company, dan menetapkan access state secara atomik;
4. sistem mengirim mekanisme set/reset password Breeze existing (bukan password buatan/manual yang ditampilkan admin);
5. semua create/link/resend/deactivate dicatat pada activity log.

“Resend access” menggunakan password reset/email verification mechanism existing. Admin tidak dapat membaca password. Email harus unik di users. Re-link account memerlukan konfirmasi, alasan, dan invalidasi akses akun lama.

Deaktivasi portal sebaiknya memutus/menonaktifkan **tenant portal access** tanpa otomatis menonaktifkan User global jika user tersebut juga mempunyai akses operator yang sah. Jika user murni tenant, admin dapat menonaktifkan `users.is_active` sesuai kebijakan. Model access state eksplisit direkomendasikan pada database proposal.

### New tenant

Flow:

```text
Prospective Tenant -> Reservation -> Contract approved
  -> Check-in confirmed
  -> create/update Tenant
  -> owner/admin invitation or auto-invite policy
  -> create/link User + role template
  -> set password/verify via Breeze
  -> Tenant Portal active
```

Default yang aman: akun dibuat/di-link setelah kontrak approved dan check-in confirmed, dalam orchestration service yang idempotent. Undangan boleh dipersiapkan sebelum check-in tetapi akses data portal baru aktif ketika status eligibility terpenuhi. Reservation yang batal tidak boleh meninggalkan akun berakses portal.

## 15. Feature access

Feature utama: `tenant_portal`.

Rekomendasi V1:

- `tenant_portal`: parent/gate seluruh portal;
- `tenant_maintenance`: child opsional hanya jika paket perlu membedakan create keluhan;
- `tenant_documents`: child opsional hanya jika penyimpanan/dokumen menjadi diferensiasi paket;
- tidak perlu child `tenant_billing` pada V1 karena tagihan adalah nilai inti portal. Jika bisnis memang menjual portal tanpa billing, baru tambahkan child tersebut.

Dependency konseptual:

```text
tenant_portal -> tenants, rental_contracts, rooms, announcements, notifications
tenant_maintenance -> tenant_portal, maintenance
tenant_documents -> tenant_portal, tenant_documents
```

Platform Admin menentukan availability melalui Plan + Company feature override existing. Company Owner tidak dapat mengaktifkan feature yang tidak di-entitle Platform. Owner hanya mengatur role template/subset permission portal di dalam feature efektif.

Jika Company suspended, EffectiveFeatureService sudah semestinya menghasilkan tidak ada feature; tenant portal harus menolak akses walaupun session lama masih ada. Pesan UI generik dan tidak membocorkan status komersial sensitif.

Keputusan paket Basic/Premium (apakah `tenant_portal` termasuk Basic atau Premium) adalah keputusan produk dan perlu review Platform Admin sebelum implementation seeder. Secara arsitektural keduanya didukung.

## 16. Security

### Threat/control matrix

| Risiko | Control wajib |
|---|---|
| Direct ID access Tenant B | Scoped lookup melalui current Tenant + policy self/company ownership |
| Manipulasi `tenant_id` request | Abaikan/larang field; server mengisi dari tenant context |
| Contract tenant lain | `tenant.rentalContracts()` + policy; cek Company via Tenant/property |
| Bill tenant lain | `tenant.bills()` + policy; cek contract/tenant/property consistency |
| Payment tenant lain | `tenant.payments()` + bill ownership consistency |
| Document tenant lain/path traversal | relation-scoped lookup, policy download, private disk/temporary response; tidak expose raw path |
| Notification user lain | query hanya melalui authenticated user notifications + company/tenant payload filter |
| Maintenance untuk room lain | server derive tenant, company, property, room dari current active contract; request hanya berisi isi keluhan |
| Announcement Company/audience lain | company predicate + published/active window + target matcher |
| Admin CRUD escalation | route namespace terpisah; portal permission tidak memenuhi permission admin |
| Tenant role legacy | jangan assign; remediasi permission sebelum portal live |
| Company suspended | validate pada setiap request dan setiap scheduled job |
| Inactive account | `EnsureActiveUser` + portal access/tenant eligibility check |
| Enumeration | 404 untuk record di luar scoped relation; rate limiting untuk endpoint sensitif |

Target matcher Announcement harus memasukkan hanya:

- `all` untuk Company tenant;
- `property/building/floor/room` yang cocok dengan current room/contract;
- `tenant` dengan `tenant_id` current Tenant.

Dokumen dan bukti pembayaran tidak boleh diletakkan pada public disk tanpa authorization. Response download memakai nama aman, content type allowlist, dan audit. Data sensitif (identity number, emergency contact) tidak otomatis ditampilkan penuh di dashboard.

Maintenance create: Form Request memvalidasi content/category/attachment, tetapi authorization source selalu context server. `tenant_id`, `company_id`, `property_id`, `room_id`, `created_by`, status, cost, assignee, dan resolution tidak boleh mass-assign dari payload tenant.

Seluruh event create/link/deactivate, maintenance create, document download penting, dan perubahan due date dicatat melalui observer/service sesuai activity log MasterKos.

## 17. Database impact proposal

Tidak ada perubahan database dilakukan pada tahap desain ini. Bila disetujui, buat migration baru; jangan mengubah migration existing.

Proposal minimum:

1. Tenant onboarding metadata:
   - `historical_move_in_date` nullable date;
   - `historical_move_in_date_precision` backed enum: `actual`, `estimated`, `unknown`;
   - portal access state, misalnya `portal_access_status` (`pending`, `active`, `deactivated`) dan timestamps invitation/activation/deactivation.
2. Rental contract billing schedule:
   - `billing_anchor_date` date;
   - `billing_interval_months` unsigned small integer nullable;
   - `next_due_date` date nullable selama draft, wajib secara domain sebelum activation/generation;
   - optional `billing_timezone` hanya jika Company timezone tidak cukup;
   - index untuk Company traversal melalui ownership path dan `next_due_date`.
3. Reminder event/delivery table:
   - Company, Tenant, User, Bill foreign keys;
   - due date, milestone, channel, idempotency key;
   - status/retry/audit fields dan `notification_id` nullable;
   - unique composite `(company_id, tenant_id, bill_id, due_date, milestone, channel)`;
   - indexes candidate/status schedule;
   - retention policy dan soft delete sesuai aturan data transactional/audit (event terkirim sebaiknya immutable, bukan hard delete).
4. Permission/feature data:
   - feature registry `tenant_portal` dan child yang dipilih;
   - permission portal namespaced;
   - company-team role template Tenant yang aman;
   - data remediation role legacy.

Audit lanjutan sebelum migration:

- cek seluruh `tenants.user_id` existing, duplikasi email, soft-deleted user/tenant;
- cek kontrak aktif ganda per tenant dan mismatch company melalui property;
- cek bill/payment tenant mismatch;
- cek nilai `rental_cycle`, `due_day`, tanggal 29/30/31, dan generator existing;
- tentukan source Company timezone;
- tentukan apakah field historical date tepat di Tenant atau tabel onboarding history.

`company_id` denormalized pada bill/reminder dapat dipertimbangkan untuk query dan foreign-key consistency, tetapi hanya setelah audit; saat ini Bill memperoleh Company melalui Property/Tenant. Jika ditambah, wajib ada invariant yang mencegah mismatch.

## 18. UI/UX mobile-first

Prinsip layout:

- viewport utama 360–430 px, tetap responsif desktop;
- bottom navigation untuk 4–5 aksi utama: Beranda, Tagihan, Pembayaran, Keluhan, Lainnya;
- kartu “Tagihan Berikutnya” menjadi prioritas visual dengan nominal tersisa dan due state;
- status memakai teks + warna + icon Lucide, tidak bergantung warna saja dan tanpa emoji;
- touch target minimal nyaman, sticky primary action hanya ketika relevan;
- list menggunakan cards ringkas di mobile, bukan tabel admin yang dipaksa mengecil;
- Bahasa Indonesia, format Rupiah, tanggal lokal, dan dark mode `dark:`;
- loading skeleton, empty state, offline/error state, dan 403/feature unavailable yang jelas;
- dokumen/payment detail menyembunyikan data sensitif yang tidak diperlukan;
- accessibility: semantic headings, focus state, label form, contrast, dan screen-reader text.

Dashboard urutan mobile:

1. sapaan + kamar;
2. kartu tagihan berikutnya;
3. status kontrak;
4. pembayaran terakhir;
5. pengumuman terbaru;
6. shortcut dokumen/deposit/notifikasi.

## 19. Test matrix

Semua authorization test harus membuat setidaknya Company A/B, Tenant A/B, user tenant masing-masing, operator, dan Platform Admin. Test tidak cukup memeriksa menu; endpoint langsung wajib dites.

| # | Skenario | Ekspektasi utama |
|---:|---|---|
| 1 | Tenant login | Breeze login berhasil; diarahkan portal bila linked/eligible/feature aktif |
| 2 | Tenant dashboard | Hanya ringkasan tenant authenticated; eager-loaded dan mobile props lengkap |
| 3 | Tenant A akses Tenant B | Detail/list/direct ID ditolak/404; tidak ada data bocor |
| 4 | Contract self access | Contract A dapat dilihat; Contract B/lintas Company tidak |
| 5 | Bill self access | Bill A dapat dilihat; Bill B dan bill mismatch ditolak |
| 6 | Payment self access | Payment A dapat dilihat; Payment B/mismatch bill ditolak |
| 7 | Document self access | Metadata/download A berhasil; path/ID B ditolak |
| 8 | Maintenance create | tenant/room/company/server fields derived; payload tenant_id B diabaikan/ditolak |
| 9 | Announcement Company scope | Hanya Company + target + publish window yang cocok |
| 10 | Monthly due date | Interval 1 bulan benar termasuk akhir bulan |
| 11 | Yearly due date | UI yearly -> annual/12 bulan; leap-day policy benar |
| 12 | Different due dates | A tanggal 5, B 17, C annual 12 Jan tidak saling memengaruhi |
| 13 | H-7/H-3/H-1 reminder | Tepat pada business date dan remaining balance |
| 14 | Duplicate prevention | Command/job rerun/concurrent menghasilkan satu event + satu in-app notification |
| 15 | Inactive tenant user | Login/request ditolak dan session diinvalidate sesuai middleware |
| 16 | Company suspended | Portal dan scheduler menolak/skip meski session/link/role masih ada |
| 17 | Owner/admin unaffected | Route/dashboard/admin permission dan company switch existing tetap bekerja |
| 18 | Platform Admin unaffected | Platform route/team context 0 tetap bekerja; tidak diarahkan ke tenant portal |

Tambahan test yang wajib:

- feature `tenant_portal` off, plan expired, override disabled;
- tenant linked tanpa `company_users` tetap dapat portal tetapi tidak dapat admin;
- legacy tenant role tidak memberi admin CRUD;
- tenant status/access deactivated;
- unknown/estimated historical move-in validation;
- due date 29/30/31 dan leap year;
- paid/cancelled/deleted bill tidak direminder;
- payment partial memakai `remaining_amount`;
- due date berubah membatalkan pending event lama dan membuat identity baru;
- dua scheduler paralel tetap idempotent;
- notification mark-as-read ID user lain ditolak;
- malicious upload/path traversal pada maintenance/document;
- query count/N+1 dan pagination list 15–25;
- activity log untuk lifecycle akun, due correction, dan maintenance create.

## 20. Implementation phases

Tahapan berikut hanya proposal setelah dokumen disetujui:

1. **Data audit & decision lock** — audit relasi User/Tenant, legacy role, contract/bill consistency, timezone, dan data 38 kamar; sepakati paket feature serta historical date storage.
2. **Foundation data** — enum baru, migration baru untuk schedule/access/reminder event, indexes/constraints, feature dan permission seed remediation.
3. **Tenant context & authorization** — resolver/middleware portal, role template assignment, portal policies, scoped binding, route boundary, regression admin/platform.
4. **Billing schedule** — kalkulator monthly/annual/N months, next due date management, generator company-aware, end-of-month rules, transactions dan activity log.
5. **Account onboarding** — create/link/invite/resend/deactivate service dan admin UI, tanpa perubahan auth Breeze.
6. **Portal read models/UI** — layout mobile-first, dashboard, profile/room/contract/bill/payment/deposit/announcement/document.
7. **Maintenance & notification** — create request yang server-derived, notification ownership, reminder events, scheduler, retry/idempotency.
8. **Existing tenant rollout** — staging/import/preview, batch per Company, dry-run bill pertama, aktivasi akun bertahap.
9. **Security & acceptance** — full matrix, concurrency tests, direct ID tests, N+1/performance, suspended Company, owner/platform regression.

Setiap phase memiliki feature flag/entitlement gate. Portal tidak go-live sebelum legacy role diperbaiki dan cross-tenant tests lulus.

## 21. V1 scope

V1 mencakup:

- akun tenant linked 1:1 melalui `tenants.user_id` dan auth Breeze existing;
- context portal tanpa `company_users`;
- template role Tenant per Company dan permission portal namespaced;
- seluruh 11 menu yang diminta, dengan Profil/Kamar/Kontrak/Tagihan/Pembayaran/Deposit/Pengumuman/Dokumen bersifat read-only;
- create dan status view keluhan/perawatan;
- monthly, annual/yearly, serta fondasi N months;
- historical move-in actual/estimated/unknown dan next due date eksplisit;
- in-app reminder H-7, H-3, H-1, H, Overdue sekali per bill/due date;
- scheduler Company-aware dan idempotent reminder event;
- feature `tenant_portal`, dengan child maintenance/documents bila keputusan paket memerlukannya;
- onboarding tenant existing dan tenant baru;
- security, activity logging, dark mode, mobile-first, dan test matrix penuh.

## 22. Deferred features

- WhatsApp, email, dan push delivery nyata (hanya integration point/outbox disiapkan);
- online payment/payment gateway dan upload pembayaran oleh tenant;
- edit profil mandiri dan workflow approval perubahan data;
- perpanjangan kontrak/pindah kamar/check-out mandiri;
- komunikasi chat/ticket dua arah yang kompleks;
- reminder overdue berulang/escalation/late-fee automation;
- preference channel, consent center, quiet hours, device token;
- multi-language dan native mobile app;
- satu User mengelola beberapa Tenant/Company;
- daily/weekly cycle pada UI portal, walaupun existing enum dipertahankan;
- document upload mandiri dan e-signature;
- dashboard analytics tenant yang lebih luas.

---

## Keputusan yang perlu direview sebelum implementasi

1. Apakah `tenant_portal` masuk Basic, Premium, atau hanya company override?
2. Apakah child feature `tenant_maintenance` dan `tenant_documents` diperlukan sejak V1?
3. Apakah Company sudah memiliki timezone source yang disepakati, atau perlu field baru?
4. Apakah historical move-in metadata ditempatkan pada Tenant atau riwayat onboarding terpisah?
5. Apakah owner boleh mengubah subset permission template Tenant, atau template V1 dikunci platform?
6. Kebijakan contract start/end untuk penghuni existing yang tanggal historisnya unknown, tanpa membuat tanggal palsu.

Dokumen berhenti pada desain. Tidak ada implementasi yang dilakukan.
