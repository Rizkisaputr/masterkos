# STEP 3C.3A Property & Master Data Isolation Report

Tanggal verifikasi: 16 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Property isolation

Seluruh route CRUD Property tetap berada di balik middleware `company.context`. `PropertyService` sekarang menggunakan query dasar:

```text
properties.company_id = Current Company ID
```

Dampak:

- Index dan search hanya mengembalikan Property Current Company.
- Show dan edit Property Company lain menghasilkan 404.
- Update hanya mencari record di Current Company.
- Delete hanya mencari record di Current Company.
- Create mengabaikan `company_id` dari frontend dan memakai CompanyContext.
- Dropdown Property pada route hierarchy memakai daftar Current Company.

`PropertyPolicy` menambahkan record-level check bahwa `property.company_id` sama dengan Current Company. Controller melakukan Policy authorization untuk viewAny, create, view, update, dan delete.

## 2. Building isolation

Building memperoleh ownership melalui `building.property.company_id`.

`BuildingService` sekarang:

- Scope index/search melalui relationship Property Current Company.
- Scope show/edit/update/delete melalui relationship tersebut.
- Memvalidasi `property_id` terhadap Current Company sebelum create/update.
- Menghasilkan dropdown Building hanya dari Current Company.
- Menolak lookup Building bila `propertyId` berasal dari Company lain.

Unique code Building diubah dari global menjadi `(property_id, code)`. Company berbeda, atau Property berbeda dalam Company yang sama, dapat menggunakan kode Building yang sama.

`BuildingPolicy` memeriksa Company melalui parent Property.

## 3. Floor isolation

Floor memperoleh ownership melalui `floor.building.property.company_id`.

`FloorService` sekarang:

- Scope list, search, show, edit, update, dan delete melalui Building → Property → Company.
- Memvalidasi Building Current Company sebelum create/update.
- Menghasilkan dropdown Floor/Building hanya dalam Current Company.
- Menolak lookup Floor untuk Building Company lain.

Validasi tidak lagi hanya memastikan `building_id` tersedia, tetapi juga memastikan parent Building berada pada Current Company.

`FloorPolicy` memeriksa ownership melalui Building dan Property.

## 4. Room isolation

Room di-scope melalui `room.property.company_id` dan seluruh hierarchy divalidasi kembali.

Create/update Room memastikan:

- Property berasal dari Current Company.
- Building berasal dari Property yang dipilih.
- Floor berasal dari Building yang dipilih.
- Room Type berasal dari Current Company.
- Record Room yang di-update berasal dari Current Company.
- Image ID yang dihapus harus merupakan image milik Room tersebut.

Index, search, show, edit, update, delete, serta helper list Room pada route hierarchy sudah Company-aware. Room Company lain menghasilkan 404.

Constraint Room existing sudah tepat secara bisnis:

- `(property_id, code)` untuk code Room.
- `(building_id, floor_id, room_number)` untuk nomor Room.

Karena Property dan Building sudah terikat ke Company, Company A dan Company B dapat sama-sama memiliki Room `101` tanpa perubahan constraint Room.

`RoomPolicy` memeriksa ownership melalui Property.

## 5. Master data classification

| Master data | Klasifikasi | Implementasi tahap ini | Alasan |
|---|---|---|---|
| Room Type | Company-specific | Ya | Harga, kapasitas, ukuran, deposit, dan siklus harga dapat berbeda antar-Company. |
| Facility | Company-specific | Ya | Nama, tipe, additional cost, dan konfigurasi fasilitas dapat berbeda antar-Company. |
| Payment Method | Company-specific | Ditunda | Rekening dan instruksi pembayaran adalah milik Company, tetapi penggunaannya berada pada modul Finance di luar scope. |
| Bill Category | Company-specific | Ditunda | Kategori tagihan dapat dikustomisasi Company; implementasi termasuk modul Finance. |
| Expense Category | Company-specific | Ditunda | Kategori pengeluaran dapat dikustomisasi Company; implementasi termasuk modul Finance. |
| Status enums | Platform/global | Tetap global | Merupakan vocabulary aplikasi, bukan data customer. |

Room Type dan Facility memperoleh direct `company_id` karena keduanya aggregate master yang dapat berdiri tanpa satu Property tertentu dan dipakai lintas Property dalam Company yang sama.

Pivot `room_type_facilities` tidak memerlukan `company_id`; ownership diturunkan dari kedua parent dan cross-company attachment dicegah oleh validation dan Service check.

## 6. Validation changes

Trait request `ValidatesCompanyOwnership` menyediakan reusable scoped existence rule untuk:

- Property Current Company.
- Building melalui Property Current Company.
- Floor melalui Building dan Property Current Company.
- Room Type Current Company.
- Facility Current Company.

Form Request yang diperbarui:

- Store/Update Property.
- Store/Update Building.
- Store/Update Floor.
- Store/Update Room.
- Store/Update Room Type.
- Store/Update Facility.

Room validation juga memastikan Building cocok dengan input Property dan Floor cocok dengan input Building. Foreign-key tampering menghasilkan validation error sebelum Service mutation.

Unique validation sekarang mengikuti business scope:

- Property code per Company.
- Building code per Property.
- Room Type code per Company.
- Facility code per Company.
- Room code per Property.
- Room number per Building dan Floor.

## 7. Service scope

Service yang dibuat actor-aware melalui request-scoped `CompanyContext`:

- `PropertyService`
- `BuildingService`
- `FloorService`
- `RoomService`
- `RoomTypeService`
- `FacilityService`

Tidak ada blanket Global Scope. Setiap query mutasi/detail dalam scope ini secara eksplisit menambahkan direct atau relationship Company constraint.

Service melakukan defense-in-depth setelah Form Request, khususnya untuk parent hierarchy Room dan Facility pivot Room Type.

Helper dropdown tertentu tetap memiliki fallback unscoped bila dipanggil controller legacy di luar Company context. Ini hanya untuk menjaga modul Rental/Reservation di luar scope tidak regress dan dicatat sebagai remaining risk; route hierarchy yang diamankan selalu memiliki context sehingga fallback tidak digunakan di sana.

## 8. Policy

Policy baru:

- `PropertyPolicy`
- `BuildingPolicy`
- `FloorPolicy`
- `RoomPolicy`

Pembagian authorization:

- Spatie Permission menentukan capability/action.
- Policy menentukan apakah record berada dalam Current Company.
- Service scope memastikan record asing tidak ditemukan walaupun controller atau Policy dipanggil tidak tepat.

Platform Super Admin masih mendapat capability bypass melalui Gate platform strategy, tetapi Service query tetap membatasi record ke Company yang dipilih.

Room Type dan Facility belum memiliki Policy tersendiri; record isolation saat ini ditegakkan oleh middleware, Spatie capability, scoped validation, dan scoped Service. Policy khusus dapat ditambahkan saat master-data administration diperluas.

## 9. Dropdown/lookup changes

Dropdown yang sudah Company-aware pada route scope:

- Property pada Building dan Room.
- Building pada Floor dan Room.
- Floor pada Room.
- Room Type pada Room.
- Facility pada Room Type.

Lookup API:

- `/api/buildings/by-property/{propertyId}` memerlukan `company.context` dan memvalidasi Property.
- `/api/floors/by-building/{buildingId}` memerlukan `company.context` dan memvalidasi Building.

Property atau Building Company lain menghasilkan 404 dan tidak mengembalikan daftar kosong yang dapat dipakai untuk probing ownership.

## 10. IDOR tests

Test menggunakan Company A dan Company B hanya pada SQLite in-memory.

Cakupan:

- Property B tidak muncul pada index/search Company A.
- Property B tidak dapat show, edit, update, atau delete.
- Building B tidak dapat show, update, atau delete.
- Floor B tidak dapat show, update, atau delete.
- Room B tidak dapat show, update, atau delete.
- Room Type dan Facility B tidak dapat dilihat atau dihapus.
- `property_id`, `building_id`, `floor_id`, dan `room_type_id` Company B ditolak.
- Facility Company B tidak dapat dipasang pada Room Type Company A.
- Lookup Building/Floor Company B ditolak.
- Dropdown Company A tidak memuat record Company B.

Semua direct-ID test menggunakan ID valid dari Company lain untuk memastikan kegagalan berasal dari ownership check, bukan record yang tidak ada.

## 11. Super Admin verification

Platform Super Admin tetap dapat:

- Login dengan role platform `superadmin`.
- Memilih Company Jumono melalui membership aktif.
- Membuka Property dan Room dalam Company yang dipilih.
- Menggunakan existing permissions.

Verifikasi database:

- `admin@kosmanager.test` masih mempunyai assignment `superadmin` pada platform context `0`.
- Company Jumono tetap aktif.
- Kos Melati tetap terhubung ke Jumono.
- 10 Room demo tetap tersedia.

Super Admin tidak memperoleh query lintas Company secara implisit pada route hierarchy; untuk berpindah Company tetap harus mengganti Current Company yang tervalidasi.

## 12. Migration changes

Migration baru:

- `2026_08_16_030000_scope_property_master_data_to_companies.php`

Perubahan:

- Tambah non-null `room_types.company_id` dengan FK restrict ke Company.
- Tambah non-null `facilities.company_id` dengan FK restrict ke Company.
- Backfill Room Type dan Facility existing ke Company Jumono.
- Ubah `properties.company_id` menjadi NOT NULL.
- Ubah Property unique menjadi `(company_id, code)` dan `(company_id, slug)`.
- Ubah Building unique menjadi `(property_id, code)`.
- Ubah Room Type unique menjadi `(company_id, code)` dan `(company_id, slug)`.
- Ubah Facility unique menjadi `(company_id, code)`.

Preflight local database:

- Duplicate Property company/code: 0.
- Duplicate Property company/slug: 0.
- Duplicate Building property/code: 0.
- Orphan Property: 0.

Migration `down()` sengaja menolak rollback otomatis. Mengembalikan unique key ke global dapat gagal atau menghapus kemampuan dua Company menggunakan business key yang sama. Rollback memerlukan audit duplicate dan data migration eksplisit.

## 13. Files changed

File baru STEP 3C.3A:

- `app/Http/Requests/Concerns/ValidatesCompanyOwnership.php`
- `app/Policies/PropertyPolicy.php`
- `app/Policies/BuildingPolicy.php`
- `app/Policies/FloorPolicy.php`
- `app/Policies/RoomPolicy.php`
- `database/migrations/2026_08_16_030000_scope_property_master_data_to_companies.php`
- `tests/Feature/PropertyMasterDataIsolationTest.php`
- `STEP_3C3A_PROPERTY_MASTERDATA_ISOLATION_REPORT.md`

File scope yang diubah:

- Controller Property, Building, Floor, dan Room.
- Form Request Property, Building, Floor, Room, Room Type, dan Facility.
- Model Company, RoomType, dan Facility.
- Service Property, Building, Floor, Room, RoomType, dan Facility.
- Factory RoomType dan Facility.
- `DemoDataSeeder` untuk Company-owned Room Type/Facility.
- `routes/web.php` untuk middleware hierarchy dan lookup.
- `MasterDataTest.php` untuk membuat hierarchy yang valid secara ownership.

Working tree masih memuat perubahan STEP sebelumnya yang belum di-commit. Tidak ada perubahan tersebut yang dihapus.

## 14. Test results

Targeted isolation + CRUD:

- 19 passed, 109 assertions.

Targeted isolation + Master Data + legacy Tenant regression:

- 30 passed, 181 assertions.

Full regression final:

- 121 passed, 640 assertions.
- Tidak ada failing test.

Command:

```bash
php artisan migrate
php artisan optimize:clear
php artisan test
```

## 15. Known limitations

- Tenant, Prospect, Reservation, Contract, Check-in/out, Finance, Operational, dan Report belum tenant-isolated.
- Beberapa controller di luar scope masih meminta Property/Room/Room Type dropdown tanpa CompanyContext; Service mempertahankan fallback legacy agar business flow tersebut tidak rusak.
- Room Type dan Facility belum memiliki Policy khusus, walaupun Service dan validation sudah Company-scoped.
- Payment Method, Bill Category, dan Expense Category belum mempunyai `company_id`.
- Soft-delete unique behavior masih berarti business key tidak otomatis dapat digunakan ulang selama deleted row tetap ada.
- Room factory general-purpose masih dapat membuat hierarchy yang tidak konsisten bila caller memberi parent factory terpisah; test security selalu membuat hierarchy eksplisit.
- Property-level Staff assignment belum diterapkan.
- Tidak ada Global Scope.

## 16. Remaining security risks

Risiko di luar scope yang masih penting:

- Dropdown Property/Room pada modul Rental, Reservation, Finance, dan Operational dapat bersifat unscoped sampai route tersebut mendapat CompanyContext.
- Direct-ID pada Tenant/Contract/Finance/Operational belum diperbaiki.
- Report/export/dashboard masih dapat mengagregasi lintas Company.
- User management `locations.*` masih memakai global `exists:properties,id`.
- Jobs, commands, notifications, dan document access belum memiliki explicit Company context.
- Pivot/data transaksi lama belum memiliki direct Company invariant dan masih bergantung pada parent relationship.
- Company-aware unique key untuk Payment Method/Bill Category/Expense Category belum diterapkan.

## 17. Recommended next step

Lanjutkan isolation berdasarkan domain transaction secara bertahap:

1. Tenant dan Prospective Tenant, termasuk semua dropdown Property/Room Type.
2. Reservation dan Contract lifecycle.
3. Check-in, Check-out, extension, transfer, dan document authorization.
4. Finance master dan transactions.
5. Operational modules.
6. Dashboard, report, export, jobs, dan notifications.

Pada setiap fase, terapkan urutan yang sama: middleware context → scoped validation → Service query → Policy → dropdown/lookup → cross-company IDOR tests.

STEP 3C.3A berhenti pada Property, Building, Floor, Room, Room Type, dan Facility.
