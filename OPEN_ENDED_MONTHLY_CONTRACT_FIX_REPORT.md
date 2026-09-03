# Open-Ended Monthly Contract Fix Report

## Hasil audit awal

Flow open-ended monthly sebelumnya **belum didukung**. `rental_contracts.end_date` dibuat sebagai kolom `NOT NULL`, dan Form Request create/update mewajibkan `end_date`. Model sudah aman menerima nilai tanggal nullable, tetapi UI tidak membedakan masa sewa, checkout tidak mengisi tanggal akhir, billing tidak memiliki cutoff fixed-term, extension tidak menolak kontrak tanpa akhir, dan beberapa tampilan menghasilkan `-` untuk tanggal akhir kosong.

Audit tidak mengubah onboarding historical move-in.

## Apakah end_date sebelumnya wajib?

Ya. Sebelumnya wajib pada schema dan validasi create/update. Sekarang nullable pada schema, nullable hanya untuk kontrak bulanan berjalan, dan tetap wajib untuk fixed-term.

## Perubahan schema

- Migration baru: `2026_09_03_000000_make_rental_contract_end_date_nullable.php`.
- Mengubah hanya `rental_contracts.end_date` menjadi nullable.
- Migration existing tidak diubah; tidak ada `migrate:fresh` dan tidak ada penghapusan data.
- `term_type` tidak ditambahkan ke database. Pembeda persisten yang aman adalah `end_date IS NULL`; `lease_term_type` hanya menjadi field form/validasi agar UX eksplisit.

## Business rule

- Open-ended: `start_date` wajib, `end_date` null, cycle monthly, interval 1, billing anchor dan `next_due_date` wajib, status active.
- Fixed-term: `end_date` wajib dan harus setelah `start_date`.
- Monthly tetap berarti frekuensi billing, bukan kontrak satu bulan.
- Existing fixed monthly, quarterly, semiannual, dan annual tetap didukung.

## UI dan display

- Form Create/Edit memiliki pilihan **Jenis Masa Sewa**: bulanan berjalan atau fixed-term.
- Open-ended menyembunyikan input end date dan menetapkan monthly, interval 1, active, serta default anchor dari start date.
- Admin, detail tenant, dashboard tenant, dan daftar/detail Tenant Portal menampilkan **Tidak ditentukan** ketika `end_date` null.

## Billing

- Kontrak active/expiring dengan `end_date` null tetap eligible dan berjalan berdasarkan `next_due_date`.
- Generator terus memajukan `next_due_date` sesuai interval satu bulan tanpa extension.
- Fixed-term tidak menghasilkan tagihan bila `next_due_date` sudah melewati `end_date`; jadwal tidak ikut dimajukan saat dilewati.

## Checkout dan extension

- Checkout open-ended mengisi `end_date` dari tanggal checkout dan mengubah status menjadi completed.
- Lifecycle room dan tenant existing tetap berjalan.
- Extension open-ended ditolak dengan penjelasan bahwa kontrak bulanan berjalan tidak memerlukan perpanjangan.
- Flow extension fixed-term existing tetap lulus regression test dan tidak membuat duplicate contract.

## Dashboard dan report

- Dashboard menghitung active contracts berdasarkan status sehingga `end_date IS NULL` tidak dikecualikan.
- Occupancy dashboard/report menggunakan status room sehingga open-ended tenant tetap dihitung occupied.
- Upcoming-expiry query secara natural hanya memuat kontrak bertanggal akhir; open-ended tidak salah ditampilkan sebagai akan berakhir.

## Tests dan verifikasi

- Targeted open-ended suite mencakup 16 skenario yang diminta (quarterly, semiannual, annual dijalankan sebagai data set terpisah): **14 tests, 35 assertions, pass**.
- Targeted rental contract + billing + extension regression: **56 tests, 230 assertions, pass**.
- Full backend suite: **283 tests, 2107 assertions, pass**.
- `php artisan optimize:clear`: pass.
- `php artisan migrate --force`: pass; migration berstatus Ran.
- `npm.cmd run build`: pass, 2712 modules transformed. Ada warning environment Node 20.16.0 lebih rendah dari rekomendasi Vite 20.19+ dan warning ukuran chunk existing, tetapi build selesai sukses.

## Files changed

- `database/migrations/2026_09_03_000000_make_rental_contract_end_date_nullable.php`
- `app/Http/Requests/RentalContract/StoreRentalContractRequest.php`
- `app/Http/Requests/RentalContract/UpdateRentalContractRequest.php`
- `app/Services/RentalContractService.php`
- `app/Services/BillService.php`
- `app/Services/CheckOutService.php`
- `app/Services/ContractExtensionService.php`
- `resources/js/Pages/RentalContracts/Create.vue`
- `resources/js/Pages/RentalContracts/Edit.vue`
- `resources/js/Pages/RentalContracts/Index.vue`
- `resources/js/Pages/RentalContracts/Show.vue`
- `resources/js/Pages/Dashboard.vue`
- `resources/js/Pages/Tenants/Show.vue`
- `resources/js/Pages/TenantPortal/Dashboard.vue`
- `resources/js/Pages/TenantPortal/Contracts/Index.vue`
- `resources/js/Pages/TenantPortal/Contracts/Show.vue`
- `tests/Feature/OpenEndedMonthlyContractTest.php`
- `OPEN_ENDED_MONTHLY_CONTRACT_FIX_REPORT.md`

## Migration

`2026_09_03_000000_make_rental_contract_end_date_nullable` — **Ran**.

## Verdict

**READY FOR OPEN-ENDED MONTHLY RENTAL**
