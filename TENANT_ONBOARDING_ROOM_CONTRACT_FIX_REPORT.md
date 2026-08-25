# Tenant Onboarding Room Contract Fix Report

Tanggal audit: 25 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Root cause 500

HTTP 500 berasal dari pemanggilan `orWhereKey()` pada closure query `Room` di `RentalContractController::create()`. Project menggunakan Laravel Framework 13.20.0. Pemeriksaan runtime `method_exists()` membuktikan bahwa `orWhereKey` tidak tersedia pada `Illuminate\Database\Eloquent\Builder` maupun `Illuminate\Database\Query\Builder`. Karena itu Laravel meneruskan pemanggilan ke builder dasar dan akhirnya melempar `BadMethodCallException` sebelum SQL dapat dieksekusi.

Status kamar bukan penyebab exception tersebut. Status kamar adalah masalah bisnis kedua yang sebelumnya tidak divalidasi dengan aman.

## 2. Status Room 10

Data aktual database:

- Room ID: 10
- Kode/nama: `205` / `Kamar 205`
- Status: `occupied`
- Aktif: ya
- Property ID: 1 (`Kos Melatiii`, company_id 1)
- Building ID: 1 (`Gedung A`)
- Floor ID: 2 (`Lantai 2`)

Kesimpulan: Room 10 adalah **OCCUPIED**, bukan AVAILABLE atau RESERVED.

## 3. Apakah Room sudah digunakan

Room 10 memiliki kontrak aktif ID 17:

- Tenant ID: 16
- Tenant: Rizal Maulana
- Status kontrak: `active`
- Periode: 1 September 2026 sampai 31 Agustus 2027
- Reservation terkait Room 10: tidak ada

Tenant yang sedang di-onboarding adalah Tenant ID 18, Rizki Saputra. Jadi Room 10 ditempati Tenant lain dan harus ditolak.

## 4. Tenant/Property/Room relationship

- Tenant 18: company_id 1
- Property 1: company_id 1
- Room 10: property_id 1

Relasi Company dan Property konsisten, tetapi relasi occupancy tidak konsisten untuk onboarding Tenant 18 karena kontrak aktif Room 10 dimiliki Tenant 16.

## 5. Query problem

Query lama menggabungkan status dengan selected onboarding room, tetapi menggunakan method yang tidak ada dan tidak memberi validasi bisnis terhadap selected room. Query baru dibentuk sebagai:

`CURRENT COMPANY AND OPTIONAL PROPERTY AND STATUS = available`

Selected room divalidasi terpisah terhadap ownership, property match, dan availability. Tidak ada lagi pengecualian `OR room_id` pada daftar kamar. Enum status dikirim sebagai backed value `available` sehingga binding SQL eksplisit.

## 6. Security impact

Scope Company dan Property ditempatkan sebelum grouped predicate. Akibatnya selected `room_id` dari query string tidak dapat mengubah logika menjadi `(company dan status) OR room_id`. Tenant, Property, dan Room lintas Company menghasilkan 404. Room/property mismatch menghasilkan validation error dan tidak pernah dimasukkan ke daftar.

Validasi yang sama juga diterapkan saat POST contract supaya rule tidak dapat dilewati dengan request manual.

## 7. Fix

- Controller tetap tipis dan mendelegasikan penyusunan opsi kamar kepada `RentalContractService`.
- Menghapus kebutuhan predicate `OR` dan membatasi query form secara eksplisit ke status `available`.
- Menambahkan validasi Tenant, Property, Room, Company, property-room match, status, dan kontrak aktif.
- Menambahkan pemeriksaan availability pada proses create contract, bukan hanya pada tampilan form.
- Tidak ada raw SQL, perubahan migration, frontend, atau data demo.

## 8. Business rule Room onboarding

- AVAILABLE: boleh.
- RESERVED: tidak ditampilkan dan tidak dapat dipilih untuk kontrak baru.
- OCCUPIED, termasuk milik Tenant onboarding yang sama: tidak ditawarkan kembali pada form kontrak.
- OCCUPIED milik Tenant lain: ditolak.
- Maintenance/inactive/status lain: ditolak.
- Room Company lain: 404.
- Room yang tidak cocok dengan Property: ditolak.
- Form hanya menawarkan Room berstatus AVAILABLE. Setelah proses checkout/lifecycle existing mengembalikan status Room menjadi AVAILABLE, Room otomatis muncul kembali.
- Filter yang sama diterapkan sejak halaman `/tenants/create`, dan POST Tambah Penghuni memvalidasi ulang status untuk mencegah race/stale form.

## 9. User-friendly error handling

Pesan yang digunakan:

- `Kamar ini sudah ditempati penghuni lain.`
- `Kamar tidak tersedia untuk kontrak ini.`
- `Kamar tidak sesuai dengan properti yang dipilih.`

Laravel mengembalikan validation redirect dengan session errors, bukan exception 500.

## 10. Actual URL verification

Matrix HTTP menggunakan route aktual `rental-contracts.create` dengan query `onboarding=1`, `property_id`, `room_id`, dan `tenant_id` telah diuji.

- Kombinasi valid: HTTP 200, component `RentalContracts/Create`, Tenant/Property/Room terisi, selected room ada pada props.
- Kombinasi aktual `property_id=1&room_id=10&tenant_id=18`: invalid karena Room 10 ditempati Tenant 16; hasil setelah autentikasi adalah validation redirect dengan pesan `Kamar ini sudah ditempati penghuni lain.`, bukan HTTP 500.

## 11. Tests

Targeted matrix mencakup:

1. available room allowed;
2. reserved room tidak ditawarkan;
3. occupied room milik Tenant yang sama tetap tidak ditawarkan ulang;
4. occupied room Tenant lain denied;
5. Room Company B denied;
6. Tenant Company B denied;
7. Property Company B denied;
8. room/property mismatch denied;
9. valid selected room tetap terlihat;
10. normal create hanya menampilkan eligible rooms;
11. onboarding URL tidak menghasilkan 500;
12. manual Tenant onboarding regression;
13. POST tidak dapat bypass occupied-room rule.

Hasil targeted: **23 passed, 172 assertions**.

## 12. Full regression

- `php artisan optimize:clear`: PASS.
- Run full pertama dihentikan timeout runner 120 detik tanpa kegagalan sampai titik tersebut.
- `php artisan test --compact` dengan timeout memadai: **256 passed, 1995 assertions**, 122.20 detik.
- Frontend tidak berubah, sehingga `npm run build` tidak diperlukan oleh scope regresi ini.
- Tidak menjalankan `migrate:fresh`, tidak menghapus atau mengubah demo data.

## 13. Files changed

- `app/Http/Controllers/Admin/RentalContractController.php`
- `app/Services/RentalContractService.php`
- `tests/Feature/TenantOnboardingRentalContractRoomTest.php`
- `TENANT_ONBOARDING_ROOM_CONTRACT_FIX_REPORT.md`

Bug onboarding Rental Contract selesai diperbaiki. Room 10 secara benar ditolak untuk Tenant 18 dengan error bisnis yang jelas.
