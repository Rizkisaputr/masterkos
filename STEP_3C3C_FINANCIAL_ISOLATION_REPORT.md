# STEP 3C.3C Financial Isolation Report

Tanggal verifikasi: 23 Agustus 2026  
Branch: `feature/security-authorization`

## 1. Ownership mapping

| Domain | Ownership |
|---|---|
| Bill | Property → Company; Contract/Tenant/Room harus konsisten |
| Payment | Bill → Property → Company; Tenant harus sama dengan Bill |
| Deposit | RentalContract → Property → Company; Tenant/Room harus sama dengan Contract |
| Expense | Property → Company |
| MeterReading (electricity/water) | Room/Property → Company; Tenant harus Current Company |
| Arrear | derived view dari Bill, bukan tabel/model terpisah |
| BillCategory | direct Company |
| ExpenseCategory | direct Company |
| PaymentMethod | direct Company |

Tidak ada blanket Global Scope dan tidak ada `company_id` redundan pada transaksi financial.

## 2. Bills isolation

Index, search, detail, create, update, delete, dropdown, tenant bill lookup, dan monthly generation memakai Property Company scope. Service memvalidasi Contract, Tenant, Property, dan Room sebagai satu aggregate. Duplicate contract/period rule existing dipertahankan.

## 3. Payments isolation

List/detail/create/update/delete/verify/reject mengikuti Bill Company. Bill–Tenant dan PaymentMethod Company diverifikasi kembali di Service. Sinkronisasi `paid_amount`, `remaining_amount`, dan status hanya mencari Bill Current Company. Notification verifikasi dibatasi ke membership aktif Current Company.

## 4. Deposit isolation

List/detail/create/update/delete/refund dan dropdown mengikuti Contract Company. Contract–Tenant–Room–PaymentMethod harus konsisten. Refund memakai scoped locked lookup dan transaction existing.

## 5. Expense isolation

List/search/detail/create/update/delete/approve dan dropdown mengikuti Property Company. ExpenseCategory dan PaymentMethod harus milik Company yang sama.

## 6. Meter isolation

Modul existing memakai satu `meter_readings` dengan enum `electricity`/`water`. List/detail/create/update/delete dan options di-scope melalui Property. Room harus berasal dari Property input dan Tenant harus Current Company. Unique `(room_id, reading_type, period)` serta kalkulasi usage/cost dipertahankan.

## 7. Arrears isolation

Arrear existing adalah query Bill overdue/unpaid/partial, bukan fitur transaksi terpisah. List, filter Property, dan summary count/total/distinct tenant sekarang memakai Bill Current Company.

## 8. Financial master data classification

- Payment Method: Company-specific karena menyimpan rekening/instruksi pembayaran.
- Bill Category: Company-specific karena vocabulary tagihan dapat berbeda.
- Expense Category: Company-specific karena chart/kategori pengeluaran milik customer.

Ketiganya mendapat direct `company_id`; code unik per Company. Payment Method dan Expense Category CRUD/dropdown sudah scoped. Bill Category belum memiliki CRUD/controller existing; ownership schema/model disiapkan untuk BillItem.

## 9. Service scope

Actor-aware scoped query diterapkan pada BillService, PaymentService, DepositService, ExpenseService, MeterReadingService, ArrearService, PaymentMethodService, dan ExpenseCategoryService. Dropdown controller dipindahkan ke scoped Service. Monthly bill command memproses setiap active Company secara eksplisit.

## 10. Policies

Policy baru: BillPolicy, PaymentPolicy, DepositPolicy, ExpensePolicy, dan MeterReadingPolicy. Arrear tidak memiliki model tersendiri sehingga tidak dibuat Policy palsu. Spatie tetap capability boundary; Service menjadi dataset/direct-ID boundary.

## 11. Validation

`ValidatesCompanyOwnership` ditambah rule Bill, PaymentMethod, ExpenseCategory, dan BillCategory. Form Request Bill, Payment, Deposit, Expense, dan Meter sekarang memakai scoped exists. Unique master code menjadi Company-scoped. Service menolak relasi valid secara individual tetapi tidak konsisten sebagai aggregate.

## 12. IDOR tests

`FinancialIsolationTest` memakai Company A/B dan menguji Bill, Payment, Deposit, Expense, Meter show/delete; Deposit refund; PaymentMethod/ExpenseCategory detail; serta list/Arrear non-leakage. Foreign record menghasilkan 404 sesuai scoped lookup.

## 13. Foreign key tampering tests

Test mencakup Bill dengan Contract B, Payment dengan Bill B, Deposit dengan Contract B, Expense dengan Category B, dan Meter dengan Room B. Semua ditolak dengan validation error.

## 14. Financial integrity tests

Formula Bill `total = subtotal - discount + late_fee` dan `remaining = total - paid` dipertahankan. Verified Payment tetap menghitung ulang paid/remaining/status. Deposit lifecycle/refund dan Meter usage/cost tetap transactional. Full regression rental lifecycle tetap lulus.

## 15. Super Admin verification

Test financial berjalan sebagai Platform Super Admin team `0` dengan explicit membership/session Company A. Company B tetap tidak dapat diakses secara implisit. Existing Company Context dan Property Super Admin tests tetap lulus.

## 16. Migration changes

Migration baru `2026_08_23_020000_scope_financial_master_data_to_companies.php`:

- menambah direct `company_id` pada BillCategory, ExpenseCategory, PaymentMethod;
- backfill data existing ke Company JUMONO;
- membuat FK non-null;
- mengganti global code unique menjadi `(company_id, code)`;
- menolak destructive automatic rollback.

Migration berhasil pada database existing tanpa fresh/reset.

## 17. Files changed

Perubahan mencakup migration/model/factory financial master; financial Form Request; delapan Financial Service; controller dropdown; route middleware; five Policy; monthly generation command; dashboard financial aggregate; regression tests; dan `FinancialIsolationTest`. Worktree tetap memuat STEP 3C sebelumnya.

## 18. Test results

- `php artisan optimize:clear`: berhasil.
- Migration financial: berhasil.
- Targeted CRUD/Meter/Arrear: 11 passed, 56 assertions.
- Targeted Company isolation: 3 passed, 33 assertions.
- Full suite: **124 passed, 673 assertions**.

## 19. Known limitations

- Bill Category tidak memiliki CRUD/service/controller existing; tidak dibuat modul baru.
- Arrear tidak memiliki detail/update/reconciliation tersendiri; hanya list dan aggregate Bill existing.
- Payment proof, Expense receipt, dan Meter image masih berupa path/string existing dan memerlukan private-file audit pada hardening file terpisah.

## 20. Remaining risks

- ReportService/full reporting berada di luar scope dan masih perlu isolation pada tahap Report.
- Aggregate non-financial Dashboard (maintenance/users) tidak diubah; financial Dashboard aggregate sudah Company-aware ketika context tersedia.
- Console generation mengiterasi semua active Company; per-Company job audit/log context dapat diperkuat bila command dipindah ke queue.

## 21. Recommended next step

Lakukan review STEP 3C.3C terlebih dahulu. Tahap berikutnya sebaiknya mengisolasi Operational Management atau Report/Export secara terpisah, termasuk private file authorization financial, hanya setelah instruksi eksplisit.
