# Step 2 Rental Flow Plan

## Scope

Perbaikan hanya mencakup Reservasi, Kontrak/Sewa, Check-in, dan Check-out dengan arsitektur existing Route → Form Request → Controller → Service → Model → Inertia Vue.

Tidak mencakup meter listrik/air, tunggakan, laporan, pengaturan, perpanjangan sewa, atau pindah kamar.

## 1. Reservasi

### Masalah dan root cause

- Migration mewajibkan `prospective_tenant_id`, `room_id`, `planned_check_in_date`, dan `rental_price`.
- `StoreReservationRequest` menandai field tersebut nullable sehingga nilai kosong lolos validasi dan gagal sebagai database exception.
- Form create tidak menyediakan pilihan calon penghuni dan kamar meskipun form state memiliki kedua field tersebut.
- Controller hanya mengirim properti; data calon penghuni dan kamar tidak tersedia untuk form.
- Log Laravel mengonfirmasi `prospective_tenant_id` dan `room_id` bernilai null saat INSERT.

### Perbaikan

- Kirim daftar calon penghuni dan kamar tersedia ke form.
- Tampilkan select calon penghuni dan kamar.
- Selaraskan required validation dengan schema.
- Validasi kamar sesuai properti terpilih dan statusnya masih tersedia.
- Buat reservasi dan ubah kamar menjadi `reserved` dalam transaction.

## 2. Kontrak/Sewa

### Masalah dan root cause

- `TenantService::getActiveList()` dan `PropertyService::getActiveList()` menghasilkan associative array `id => name`.
- Vue mendeklarasikan props sebagai `Array` dan memanggil `.map()`, sehingga create page mengalami runtime error dan tampil putih.
- Kamar masih dimasukkan sebagai ID manual; controller tidak mengirim daftar kamar.
- Belum ada validasi bahwa kamar berasal dari properti yang dipilih.

### Perbaikan

- Normalisasi options di Vue dari associative object.
- Kirim daftar kamar yang dapat dikontrak dan tampilkan sebagai select.
- Pastikan penghuni, kamar, tanggal, harga, dan status dapat dipilih/diisi.
- Tambahkan cross-field validation kamar terhadap properti.
- Pertahankan pembuatan kontrak melalui service existing.

## 3. Check-in

### Masalah dan root cause

- Props penghuni berbentuk associative object tetapi Vue memakai tipe Array dan `.map()`, menyebabkan blank page.
- Form meminta ID kontrak, ID kamar, dan ID handler secara manual.
- Request hanya memeriksa keberadaan masing-masing ID, bukan kecocokan tenant/kamar dengan kontrak.
- Service tidak memakai database transaction dan hanya mengubah kamar menjadi occupied; status kontrak serta penghuni tidak diperbarui.

### Perbaikan

- Controller mengirim kontrak aktif yang belum check-in beserta tenant dan kamar.
- Form memilih satu kontrak dan menurunkan tenant/kamar dari kontrak tersebut.
- Handler ditetapkan dari authenticated user di controller.
- Form Request memastikan kontrak aktif dan belum memiliki check-in.
- Service memakai transaction dan row lock; membuat history check-in, mempertahankan kontrak aktif, mengubah kamar menjadi occupied, dan penghuni menjadi active.

## 4. Check-out

### Masalah dan root cause

- Props penghuni berbentuk associative object tetapi Vue memakai tipe Array dan `.map()`, menyebabkan blank page.
- Form meminta ID kontrak, kamar, dan handler secara manual tanpa menjamin keterkaitan data.
- Service tidak transactional dan hanya mengubah kamar menjadi available.
- Kontrak tidak diselesaikan dan status penghuni tidak diubah, sehingga lifecycle tidak konsisten.

### Perbaikan

- Controller mengirim kontrak yang telah check-in dan belum check-out beserta tenant dan kamar.
- Form memilih kontrak; tenant/kamar diturunkan dari kontrak.
- Handler ditetapkan dari authenticated user.
- Form Request memastikan kontrak eligible dan belum checkout.
- Service memakai transaction dan row lock; menyimpan history check-out, menyelesaikan kontrak, membuat kamar available, dan mengubah penghuni menjadi checked_out.
- Tidak menghapus record kontrak/check-in sehingga history tetap tersedia.

## Notification Standard

Controller menggunakan flash notification global existing dengan pesan standar:

- Create: `Data berhasil ditambahkan.`
- Update: `Data berhasil diperbarui.`
- Delete: `Data berhasil dihapus.`

## File yang Akan Berubah

### Backend

- `app/Http/Controllers/Admin/ReservationController.php`
- `app/Http/Controllers/Admin/RentalContractController.php`
- `app/Http/Controllers/Admin/CheckInController.php`
- `app/Http/Controllers/Admin/CheckOutController.php`
- `app/Http/Requests/Reservation/StoreReservationRequest.php`
- `app/Http/Requests/RentalContract/StoreRentalContractRequest.php`
- `app/Http/Requests/CheckIn/StoreCheckInRequest.php`
- `app/Http/Requests/CheckOut/StoreCheckOutRequest.php`
- `app/Services/ReservationService.php`
- `app/Services/CheckInService.php`
- `app/Services/CheckOutService.php`

### Frontend

- `resources/js/Pages/Reservations/Create.vue`
- `resources/js/Pages/RentalContracts/Create.vue`
- `resources/js/Pages/CheckIns/Create.vue`
- `resources/js/Pages/CheckOuts/Create.vue`

### Tests dan laporan

- Test targeted rental flow pada `tests/Feature/`.
- `STEP_2_RENTAL_FLOW_FIX_REPORT.md`.

## Risiko

1. Concurrent check-in/out dapat memproses kontrak yang sama dua kali. Mitigasi: transaction, `lockForUpdate()`, dan pemeriksaan ulang eligibility di service.
2. ID tenant/kamar dapat dimanipulasi dari request. Mitigasi: service mengambil tenant/kamar dari kontrak, bukan mempercayai pasangan ID dari browser.
3. Status enum tidak konsisten. Mitigasi: gunakan backed enum existing (`ContractStatus`, `TenantStatus`, `RoomStatus`).
4. History hilang akibat lifecycle update. Mitigasi: update status saja; record kontrak, check-in, dan check-out tetap disimpan.
5. Delete history dapat mengembalikan state secara ambigu. Tahap ini hanya menstandarkan pesan delete existing dan tidak merancang lifecycle reversal baru.

## Cara Testing

- GET ke empat create route mengembalikan response Inertia normal dan props yang dapat dirender.
- Submit kosong mengembalikan validation error, bukan database exception.
- Reservasi valid tersimpan dan kamar berubah menjadi reserved.
- Kontrak valid tersimpan dengan tenant, kamar, tanggal, harga, dan status yang dipilih.
- Check-in valid tersimpan; kontrak tetap aktif, kamar occupied, penghuni active.
- Check-out valid tersimpan; kontrak completed, kamar available, penghuni checked_out; history kontrak dan check-in tetap ada.
- Setiap create redirect dengan session flash `Data berhasil ditambahkan.`
- Jalankan targeted feature tests, Vue SFC parse, `php artisan optimize:clear`, dan frontend build bila environment mendukung.
