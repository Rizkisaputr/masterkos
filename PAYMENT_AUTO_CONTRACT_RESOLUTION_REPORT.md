# Payment Auto Contract Resolution Report

## Root UX problem

Form pembayaran sebelumnya menampilkan pilihan Tagihan dan Penghuni secara independen. Walaupun database Payment tidak menyimpan contract/property/room secara langsung, admin tetap harus memahami relasi tersebut dan berisiko memasangkan tagihan dengan penghuni yang salah. Backend lama hanya memeriksa Bill dan Tenant, tanpa memastikan Bill berasal dari satu-satunya kontrak aktif Tenant.

## Flow baru

1. Admin memilih Penghuni.
2. Endpoint terlindungi meminta `PaymentTenantContextService` melakukan resolve dalam Current Company.
3. Resolver mensyaratkan tepat satu RentalContract berstatus active dan tidak soft-deleted.
4. Property dan Room diambil langsung dari kontrak tersebut.
5. Bill ditampilkan hanya bila milik Tenant dan Contract yang sama, Property/Room yang sama, berstatus unpaid/partial/overdue, dan memiliki remaining amount positif.
6. Satu Bill outstanding dipilih otomatis; beberapa Bill tetap dipilih admin; tanpa Bill menampilkan empty state.
7. Submit melakukan resolve ulang di server sebelum Payment dibuat.

Error yang digunakan:

- `Penghuni ini tidak memiliki kontrak sewa aktif.`
- `Ditemukan lebih dari satu kontrak aktif untuk penghuni ini. Silakan periksa data kontrak.`
- `Tidak ada tagihan yang belum dibayar untuk penghuni ini.`

## Backend resolution

- Endpoint baru: `GET /payments/tenant-context/{tenant}`.
- Route dilindungi auth existing, `company.context`, feature `payments`, dan permission `create payments`.
- Controller tetap tipis dan meneruskan proses ke PaymentService.
- `PaymentTenantContextService` menjadi resolver tunggal untuk Tenant, active Contract, Property, Room, dan outstanding Bills.
- `PaymentService::create()` tidak menggunakan contract/property/room dari frontend. Tenant dan Bill divalidasi ulang terhadap hasil resolver server.
- Edit menggunakan relasi Payment → Bill → Contract yang tersimpan dan tervalidasi terhadap Current Company.

## UI changes

Create Payment kini berisi:

- Penghuni
- Kontrak aktif read-only
- Properti read-only
- Kamar read-only
- Dropdown outstanding Bill
- Metode pembayaran
- Tanggal pembayaran
- Nominal
- Nomor referensi
- Catatan

UI memiliki loading state, lookup error, empty Bill state, label sisa tagihan dan due date, serta menonaktifkan tombol submit hingga konteks dan Bill valid tersedia.

Edit Payment menampilkan Penghuni, Bill, Contract, Property, dan Room sebagai data read-only. Relasi Tenant/Bill tidak lagi dikirim oleh form edit dan field tampering akan dibuang oleh Update Form Request/Service.

## Validation

- Tenant wajib berada di Current Company.
- Harus tepat satu active Contract untuk Tenant tersebut.
- Contract wajib berada di Current Company serta memiliki Property dan Room valid.
- Bill wajib outstanding, remaining amount positif, dan cocok dengan Tenant/Contract/Property/Room hasil resolve.
- PaymentMethod wajib aktif dan milik Current Company.
- Amount wajib lebih dari nol dan tidak boleh melebihi remaining amount.
- Saat mengedit verified Payment, amount lama ditambahkan kembali ke kapasitas yang tersedia agar koreksi nominal tetap dapat dilakukan dengan aman.

## Security

- `tenant_id`, `bill_id`, contract, property, room, dan payment method tidak dipercaya hanya karena dikirim frontend.
- Cross-company Tenant tidak dapat di-resolve oleh endpoint.
- Bill Tenant lain dalam Company yang sama tidak ditampilkan dan ditolak saat submit.
- Bill Company lain tidak ditampilkan dan ditolak saat submit.
- Property dan Room berasal eksklusif dari active Contract, bukan request.
- Relasi existing Payment tidak dapat dipindahkan ke Tenant/Bill lain lewat update request.

## Tests

- Targeted payment + financial regression: 16 passed, 77 assertions.
- Full Laravel regression: 234 passed, 1799 assertions.
- Dua Vue SFC yang berubah berhasil dikompilasi dengan `@vue/compiler-sfc`.
- Test mencakup satu active Contract, tanpa Contract, multiple Contract conflict, Property/Room resolution, outstanding Bill filtering, Tenant/Company isolation, submit tampering, PaymentMethod Company scope, amount cap, edit relationship locking, dan flow pembayaran existing.
- `php artisan optimize:clear` berhasil.
- Production frontend build dicoba tetapi environment memakai Node 20.16.0 sementara Vite membutuhkan minimal 20.19; esbuild juga gagal `spawn EPERM`. Dependency tidak diubah.

## Files changed

- `app/Http/Controllers/Admin/PaymentController.php`
- `app/Http/Requests/Payment/StorePaymentRequest.php`
- `app/Http/Requests/Payment/UpdatePaymentRequest.php`
- `app/Services/PaymentService.php`
- `app/Services/PaymentTenantContextService.php`
- `resources/js/Pages/Payments/Create.vue`
- `resources/js/Pages/Payments/Edit.vue`
- `routes/web.php`
- `tests/Feature/FinancialManagementTest.php`
- `tests/Feature/PaymentAutoContractResolutionTest.php`
- `PAYMENT_AUTO_CONTRACT_RESOLUTION_REPORT.md`

Tidak ada migration, perubahan database, commit, atau push.

## Known limitations

- Resolver sengaja menolak lebih dari satu active Contract. Penyelesaian data dilakukan pada modul Contract, bukan dengan menambahkan selector Contract ke Payment.
- Contract berstatus expiring tidak dianggap active untuk flow ini, sesuai requirement status minimal yang eksplisit.
- Pending Payment belum mengurangi remaining amount sampai diverifikasi, mengikuti business flow existing. Karena itu dua Payment pending terpisah masih dapat memiliki total gabungan di atas remaining amount; verifikasi dan sinkronisasi Bill tetap menjadi titik final existing.
- Frontend production bundle memerlukan upgrade Node dan izin eksekusi esbuild pada environment.
