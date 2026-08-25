# STEP 3C.3D Operational Isolation Report

Tanggal verifikasi: 23 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Maintenance ownership

MaintenanceRequest tetap derived melalui `property_id → Company`; optional Room harus berasal dari Property yang sama dan optional Tenant harus Current Company. List, search, stats, detail, create, update, delete, options, dan status notification sudah Company-scoped. Attachment mengikuti MaintenanceRequest dan tidak memerlukan redundant `company_id`.

## 2. Inventory ownership

Inventory tetap derived melalui required Property. Optional Room wajib berada pada Property input. Seluruh CRUD/search/dropdown memakai Property Company scope. Inventory code diubah dari global menjadi unik per Property `(property_id, code)`.

## 3. Announcement ownership

Announcement mendapat direct `company_id` karena target `all` sah tanpa Property. List, search, target filter, active filter, publish-date filtering, active announcement lookup, detail, create, update, dan delete memakai Current Company. Optional Property/Building/Floor/Room/Tenant semuanya divalidasi terhadap Current Company.

## 4. Dropdown/lookup audit

Property dan Room options berasal dari scoped Service. Tenant hanya Current Company. Petugas/User global hanya muncul dan diterima jika mempunyai `company_users` membership aktif pada Current Company. Announcement Property dropdown scoped. Tidak ditemukan custom lookup endpoint operational terpisah.

## 5. Policy

Policy baru: `MaintenanceRequestPolicy`, `InventoryPolicy`, dan `AnnouncementPolicy`. Spatie tetap menentukan capability; Policy merepresentasikan record ownership; scoped Service menjadi dataset/direct-ID boundary.

## 6. Service scope

`MaintenanceRequestService`, `InventoryService`, dan `AnnouncementService` memakai request-scoped `CompanyContext`, tanpa Global Scope. Direct-ID lookup, list, stats, active lookup, mutation, dan dropdown semuanya scoped. Aggregate Maintenance pada Dashboard juga dibatasi saat Company Context tersedia.

## 7. Foreign key validation

Form Request memakai reusable Company-aware rules untuk Property, Room, Tenant, Building, Floor, dan active Company User. Service melakukan defense-in-depth untuk Property–Room, Tenant Company, assignee membership, dan semua Announcement target relations.

## 8. IDOR tests

`OperationalIsolationTest` membuat Company A/B lengkap. Company A ditolak saat show/update/delete Maintenance, Inventory, dan Announcement B. Create dengan Room/Property B, assignee B, atau target Announcement B juga ditolak. List dan dropdown diuji tidak membocorkan Company B.

## 9. Super Admin verification

Dedicated test berjalan sebagai Platform Super Admin team `0` dengan explicit Company A membership/session. Super Admin dapat memakai data A tetapi tetap mendapat 404 untuk direct-ID Company B. Existing Company Context tests tetap termasuk dalam full suite.

## 10. Migration changes

Migration baru `2026_08_23_030000_scope_operational_data_to_companies.php`:

- menambah non-null `announcements.company_id` dengan FK restrict;
- backfill Announcement existing ke Company JUMONO;
- mengubah Inventory code unique menjadi `(property_id, code)`;
- menolak automatic destructive rollback.

Migration berhasil pada database existing tanpa `migrate:fresh`.

## 11. Files changed

Perubahan tahap ini mencakup migration/model/factory Announcement; request Maintenance/Inventory/Announcement; tiga operational Service dan Controller; route Company middleware; tiga Policy; Dashboard Maintenance aggregate; Operational regression setup; `OperationalIsolationTest`; dan report ini. Worktree tetap memuat STEP sebelumnya.

## 12. Test results

- PHP lint file perubahan: berhasil.
- `php artisan migrate --force`: berhasil.
- `php artisan optimize:clear`: berhasil.
- Targeted Operational regression: 10 passed, 89 assertions.
- Targeted Operational isolation: 3 passed, 29 assertions.
- Full suite: **127 passed, 702 assertions**.

## 13. Known limitations

- Tidak ada kategori Maintenance sebagai master table; field category tetap vocabulary string existing.
- Announcement tidak memiliki custom publish endpoint; publish state/date mengikuti create/update existing.
- Maintenance attachment tidak memiliki controller upload/download tersendiri pada code existing.
- Inventory image dan Maintenance attachment path perlu private-file authorization audit bila file workflow ditambahkan/diekspos.

## 14. Remaining risks

- ReportService Maintenance/Inventory berada di luar scope dan belum diubah sesuai batasan Reports.
- Non-operational Dashboard aggregate tidak disentuh.
- Property-level Staff restriction di dalam satu Company tetap merupakan dependency arsitektur terpisah; tahap ini menegakkan Company membership, bukan subset Property assignment.

## 15. Recommended next step

STOP untuk review STEP 3C.3D. Tahap berikutnya sebaiknya menangani Report/Export isolation atau file authorization sebagai scope terpisah hanya setelah instruksi eksplisit.
