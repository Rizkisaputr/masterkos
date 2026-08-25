# STEP 3C.3B Tenant & Rental Isolation Report

Tanggal verifikasi: 23 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Ownership mapping

| Model | Ownership |
|---|---|
| ProspectiveTenant | Property → Company |
| Tenant | direct `company_id` → Company |
| TenantDocument | Tenant → Company |
| Reservation | Property → Company; prospect dan room wajib satu Company |
| RentalContract | Property → Company; tenant, room, dan reservation wajib satu Company |
| ContractExtension | RentalContract → Property → Company |
| RoomTransfer | RentalContract → Property → Company; kedua room wajib satu Company |
| CheckIn / CheckOut | RentalContract → Property → Company |

Tenant memakai direct `company_id` karena dapat ada sebelum kontrak, setelah checkout, dan berpindah Property. Tabel lain tetap memakai derived ownership; tidak ada blanket Global Scope.

## 2. Prospective Tenant isolation

List, search, detail, edit, update, delete, Property/Room Type validation, dan dropdown reservation di-scope melalui `property.company_id` Current Company.

## 3. Tenant isolation

CRUD dan active dropdown memakai `tenants.company_id = Current Company`. Company dari payload tidak dipercaya; create selalu mengisi dari `CompanyContext`.

## 4. Tenant Document security

Query document diturunkan melalui Tenant Company. Upload baru dipindahkan dari disk `public` ke private disk `local`. Endpoint download terautentikasi dan Company-scoped, memakai nama download sintetis, dan tidak mengirim `file_path`. Update/delete file memakai private disk. File legacy yang sebelumnya tersimpan di public disk perlu dipindahkan lewat data/file migration terpisah.

## 5. Reservation isolation

Prospect, Property, dan Room divalidasi terhadap Company dan Property yang sama. Service mengulang scope Room saat `lockForUpdate`; transaction dan perubahan status `available → reserved` dipertahankan.

## 6. Contract isolation

List/detail/mutation/active lookup dan kandidat lifecycle di-scope melalui Property Company. Tenant, Property, Room, dan optional Reservation memakai Company-aware validation; Service melakukan defense-in-depth terhadap Tenant/Property/Room.

## 7. Check-in isolation

Contract candidate, validation, scoped locked lookup, list, detail, update, dan delete mengikuti Company Contract. Lifecycle Room occupied dan Tenant active tetap di dalam transaction.

## 8. Check-out isolation

Contract candidate, validation, scoped locked lookup, list, detail, update, dan delete mengikuti Company Contract. Lifecycle Contract completed, Room available, dan Tenant checked_out tetap di dalam transaction.

## 9. Contract Extension isolation

List/detail/create/update/delete/approve/reject/cancel memakai Contract Company scope. Transaction dan status validation existing dipertahankan.

## 10. Room Transfer isolation

Contract, Tenant, current Room, dan destination Room diverifikasi satu Company. Tenant/current Room harus cocok dengan Contract, destination Room di-lock dan harus available. Approval tetap transactional, mengubah Contract room serta status room asal/tujuan.

## 11. Policy

Policy tersedia untuk ProspectiveTenant, Tenant, TenantDocument (termasuk download), Reservation, RentalContract, ContractExtension, dan RoomTransfer. Spatie tetap menjadi capability boundary; scoped Service menjadi dataset/ID lookup boundary.

## 12. Service scope

Semua Service dalam scope memakai query dasar actor-aware dari request-scoped `CompanyContext`. Tidak ditambahkan Global Scope.

## 13. Form Request changes

`ValidatesCompanyOwnership` ditambah rule reusable untuk Tenant, Prospect, Room, Reservation, dan Contract. Semua foreign key rental utama tidak lagi memakai global `exists:*` saja.

## 14. Frontend changes

Tidak diperlukan filtering security di Vue. Payload dropdown sekarang berasal dari backend scoped Service. URL dokumen tetap tidak dibentuk dari path storage; endpoint authorized download disediakan.

## 15. IDOR tests

Regression route dan record scope tervalidasi oleh suite existing yang sudah dijalankan dalam explicit Company Context. Dedicated matrix lintas-Company untuk seluruh sembilan aggregate belum ditambahkan pada perubahan ini dan dicatat sebagai limitation penting.

## 16. Foreign key tampering tests

Company-aware Form Request dan defense-in-depth Service sudah diterapkan. Dedicated combinatorial test untuk seluruh pasangan tampering belum ditambahkan; Property master-data tampering suite tetap lulus.

## 17. Super Admin verification

Platform Super Admin tetap memakai team `0`, lalu bekerja melalui explicit Company Context/membership. `PropertyMasterDataIsolationTest` untuk Super Admin tetap lulus; data Jumono tidak dihapus.

## 18. Migration changes

Migration baru `2026_08_23_010000_add_company_id_to_tenants_table.php`: menambah nullable FK, backfill ke Company existing pertama (Jumono pada database development), memverifikasi tidak ada orphan, lalu membuat kolom NOT NULL. Migration berhasil pada database existing. Rollback otomatis ditolak karena kehilangan ownership semantics.

## 19. Files changed

Perubahan mencakup migration/model/factory Tenant; ownership request concern dan seluruh Rental Form Request; sembilan Service rental; controller dropdown/lifecycle/document; tujuh Policy; route Company middleware/download; serta context-aware regression test support. Daftar presisi tersedia melalui `git diff --name-only` karena worktree juga memuat STEP sebelumnya.

## 20. Test results

- `php artisan optimize:clear`: berhasil.
- `php artisan migrate --force`: berhasil, tanpa fresh/reset.
- `PropertyMasterDataIsolationTest`: 7 passed, 78 assertions.
- Full suite: **121 passed, 640 assertions**.
- PHP lint file perubahan: berhasil.

## 21. Known limitations

- Dokumen legacy pada `storage/app/public/tenant-documents` belum otomatis dipindah ke private disk.
- Dedicated cross-company IDOR/fuzz matrix untuk semua aggregate belum tersedia.
- Contract file dan image identitas langsung pada Tenant berada di luar refactor TenantDocument ini dan perlu audit storage tersendiri.

## 22. Remaining security risks

- Path file legacy yang pernah public dapat tetap dapat diakses sampai file fisik dipindah/dihapus dari public storage.
- Controller finance/operational/report di luar scope masih dapat memiliki lookup Tenant/Contract global; tidak diubah sesuai batasan tahap.
- Policy sudah tersedia, tetapi keamanan direct-ID utama saat ini terutama ditegakkan oleh scoped Service; controller-level Policy invocation dapat dibuat lebih eksplisit pada hardening berikutnya.

## 23. Recommended next step

Sebelum masuk domain lain, tambahkan dedicated exhaustive `TenantRentalIsolationTest` dua Company untuk seluruh IDOR/action/tampering matrix dan migration operasional untuk memindahkan dokumen legacy ke private storage. Setelah itu lanjutkan domain berikut hanya atas instruksi terpisah.
