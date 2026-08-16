# Step 2 Rental Flow Fix Report

## Masalah Ditemukan

### Reservasi

- Form tidak menyediakan pilihan calon penghuni dan kamar walaupun keduanya wajib pada database.
- Form Request menandai `prospective_tenant_id`, `room_id`, `planned_check_in_date`, dan `rental_price` sebagai nullable.
- Nilai kosong lolos validation lalu gagal sebagai database exception `prospective_tenant_id cannot be null`.
- Reservasi tidak mengubah status kamar sehingga kamar yang sama masih dapat dipilih sebagai tersedia.

### Kontrak/Sewa

- Controller mengirim tenants/properties sebagai associative object hasil `pluck(id => name)`.
- Vue mendeklarasikan props sebagai Array lalu memanggil `.map()`, menyebabkan runtime error dan blank page.
- Kamar dan harga dimasukkan sebagai ID/nilai manual tanpa daftar kamar yang relevan dengan properti.

### Check-in

- Masalah associative object vs Array yang sama menyebabkan blank page.
- Form meminta ID kontrak, tenant, kamar, dan handler secara manual.
- Request tidak menjamin tenant/kamar merupakan milik kontrak.
- Service tidak transactional dan hanya mengubah status kamar; status penghuni tidak diaktifkan.

### Check-out

- Masalah props yang sama menyebabkan blank page.
- Form meminta ID relasi secara manual tanpa konsistensi terhadap kontrak.
- Service hanya membuat kamar available; kontrak tidak diselesaikan dan penghuni tidak menjadi checked-out.
- Multi-table lifecycle tidak dilindungi transaction.

## Perubahan Dilakukan

### Reservasi

- Controller mengirim calon penghuni dan kamar tersedia.
- Form menampilkan select calon penghuni/kamar yang difilter berdasarkan properti.
- Field wajib diselaraskan dengan schema dan kamar divalidasi terhadap properti/status available.
- Service memakai database transaction dan row lock, kemudian mengubah kamar menjadi reserved.

### Kontrak/Sewa

- Vue mengubah associative props menjadi options dengan `Object.entries()` sehingga halaman dapat dirender.
- Controller mengirim kamar available/reserved.
- Form menggunakan select kamar dan mengisi harga awal dari `current_price` kamar.
- Kamar divalidasi berada pada properti yang dipilih.

### Check-in

- Controller hanya mengirim kontrak active yang belum memiliki check-in.
- Form memilih kontrak dengan label nomor kontrak, penghuni, dan kamar.
- Tenant dan kamar diturunkan oleh service dari kontrak; handler berasal dari authenticated user.
- Service memakai transaction dan `lockForUpdate()`.
- Setelah check-in: kontrak tetap active, kamar occupied, dan penghuni active.

### Check-out

- Controller hanya mengirim kontrak active/expiring yang telah check-in dan belum check-out.
- Form memilih kontrak tanpa input ID relasi manual.
- Tenant, kamar, dan handler ditetapkan server-side.
- Service memakai transaction dan `lockForUpdate()`.
- Setelah check-out: kontrak completed, kamar available, dan penghuni checked_out.
- Record kontrak dan check-in tidak dihapus sehingga history tetap tersedia.

### Notification

Empat controller memakai flash notification global existing:

- Create: `Data berhasil ditambahkan.`
- Update: `Data berhasil diperbarui.`
- Delete: `Data berhasil dihapus.`

## File yang Diubah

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
- `resources/js/Pages/Reservations/Create.vue`
- `resources/js/Pages/RentalContracts/Create.vue`
- `resources/js/Pages/CheckIns/Create.vue`
- `resources/js/Pages/CheckOuts/Create.vue`
- `tests/Feature/TenantManagementTest.php`
- `STEP_2_RENTAL_FLOW_PLAN.md`
- `STEP_2_RENTAL_FLOW_FIX_REPORT.md`

Tidak ada perubahan migration, database schema, permission, dependency, meter listrik/air, tunggakan, laporan, pengaturan, perpanjangan sewa, atau pindah kamar.

## Testing Result

### Targeted rental flow

- Empat create page mengembalikan response normal; tidak ada blank page pada server/Inertia render.
- Reservasi invalid menghasilkan validation errors untuk relasi/tanggal/harga wajib, bukan database exception.
- Reservasi valid tersimpan, redirect berhasil, flash success tersedia, kamar menjadi reserved.
- Kontrak valid tersimpan, redirect berhasil, dan flash success tersedia.
- Check-in valid tersimpan, kontrak tetap active, kamar occupied, penghuni active, dan flash success tersedia.
- Check-out valid tersimpan, kontrak completed, kamar available, penghuni checked_out, history check-in tetap ada, dan flash success tersedia.
- `TenantManagementTest`: 9 test, 43 assertions lulus.

### Regression testing

- Tenant Management, Master Data, dan Financial Management: 30 test, 98 assertions lulus.
- Seluruh PHP file yang berubah lulus syntax check.
- Empat Vue create components berhasil diparse oleh Vue SFC compiler.

### Browser limitation

Toast sudah diverifikasi melalui session assertion dan menggunakan global Toast yang diperbaiki pada checkpoint sebelumnya. Pengujian visual toast serta browser console tetap memerlukan browser interaktif.

Frontend build belum berhasil karena environment memakai Node.js `20.16.0`, sementara Vite membutuhkan minimal `20.19` atau `22.12`; esbuild juga berhenti dengan `spawn EPERM`. Dependency tidak diubah.

## Command yang Dijalankan

```bash
php -l <setiap file PHP yang berubah>
php artisan test tests/Feature/TenantManagementTest.php
php artisan test tests/Feature/TenantManagementTest.php tests/Feature/MasterDataTest.php tests/Feature/FinancialManagementTest.php
php artisan optimize:clear
npm.cmd run build
```

Vue SFC juga diperiksa secara statis menggunakan package compiler yang sudah terpasang.
