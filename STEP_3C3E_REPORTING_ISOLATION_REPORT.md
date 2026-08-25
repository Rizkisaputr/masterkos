# STEP 3C.3E — Reporting & Dashboard Isolation Report

## 1. Dashboard audit

`DashboardService` kini mewajibkan `CompanyContext` dan memakai query dasar company-aware untuk Property, Room, Tenant, Rental Contract, Bill, Payment, Expense, dan Maintenance. Seluruh count, sum, distribusi status, kontrak mendekati jatuh tempo, pembayaran terbaru, dan properti teratas mengikuti Current Company. Jumlah user dihitung dari membership aktif pada `company_users`, bukan seluruh user platform.

Route dashboard sekarang memakai middleware `company.context`; context kosong tidak pernah jatuh kembali ke aggregate global.

## 2. Occupancy audit

Occupancy dipindahkan dari query controller ke `ReportService::getOccupancyReport()`. Property berasal dari `properties.company_id`; Room diturunkan melalui `Room -> Property -> Company`. Total, occupied, available, maintenance, dan occupancy rate menggunakan dataset perusahaan yang sama.

## 3. Tenant report audit

List, pagination, relationship counts, dan ringkasan status Tenant dibatasi dengan direct `tenants.company_id = Current Company`. Tenant perusahaan lain tidak masuk ke list maupun summary.

## 4. Contract report audit

Tidak terdapat halaman contract report mandiri pada codebase saat audit. Data kontrak yang sudah tampil pada dashboard (`active_contracts` dan upcoming contracts) dibatasi melalui `RentalContract -> Property -> Company`. Tidak dibuat laporan baru.

## 5. Financial report audit

Monthly income memakai `Payment -> Bill -> Property -> Company`; monthly expense memakai `Expense -> Property -> Company`. Profit/loss dan financial export memanggil dataset bulanan ter-scope yang sama. Payment report (list, status count, dan verified amount) juga dibatasi melalui Bill/Property.

Tidak terdapat halaman Bill/Deposit/Arrear report mandiri dalam report routes saat audit; tidak dibuat fitur baru.

## 6. Operational report audit

Maintenance report memakai `MaintenanceRequest -> Property -> Company`, termasuk total cost dan status aggregates. Inventory report memakai `Inventory -> Property -> Company`, termasuk quantity, damaged quantity, dan valuation. Tidak ada announcement statistics pada dashboard/report existing.

## 7. Search/filter audit

Halaman report existing tidak menyediakan dropdown entity filter. Parameter `property_id` yang disisipkan tetap diterapkan di atas base query Current Company; Property Company B menghasilkan dataset kosong. Query company-aware tetap menjadi security boundary backend.

## 8. Export audit

Dataset Excel occupancy, financial, dan tenant dibentuk oleh `ReportService` yang sama dengan halaman report. PDF occupancy dan financial juga memakai service tersebut. Dengan demikian endpoint export tidak lagi memiliki query Property, Room, atau Tenant global yang terpisah.

## 9. Raw SQL audit

Pemakaian `DB::raw('count(*) as total')` pada distribusi Room dan Maintenance tetap dipertahankan, tetapi diterapkan setelah base query Current Company. Inventory valuation `selectRaw(COALESCE(SUM(...)))` juga diterapkan setelah scope Property/Company. Tidak ditemukan `DB::select` atau `DB::statement` pada service dashboard/report existing.

## 10. Policy/query scope

Report adalah aggregate non-record dan tetap menggunakan Spatie permission pada route plus actor-aware query melalui `CompanyContext`. Tidak ditambahkan generic report policy atau blanket global scope. Record-related data pada report mewarisi ownership mapping modul sebelumnya.

## 11. Cross-company data leak tests

`ReportingIsolationTest` membuat Company A dan Company B dengan property, room, tenant, maintenance, inventory, dan expense berbeda. Test memastikan dashboard aggregates, occupancy, tenant summary, maintenance list, inventory list/summary, financial totals, serta export rows tidak menyertakan Company B.

## 12. Filter tampering tests

Request occupancy sebagai Company A dengan `property_id` milik Company B menghasilkan dataset kosong dan tidak memuat Property A maupun Property B. Filter selalu ditambahkan di atas company constraint.

## 13. Super Admin verification

Test memakai platform superadmin dengan membership dan explicit Company Context. Akses berhasil untuk Company A dan hasil tetap tidak menggabungkan Company B. Superadmin tidak memperoleh implicit all-company aggregate.

## 14. Files changed

- `app/Services/DashboardService.php`
- `app/Services/ReportService.php`
- `app/Http/Controllers/Admin/ReportController.php`
- `routes/web.php`
- `tests/Feature/ReportingIsolationTest.php`
- `STEP_3C3E_REPORTING_ISOLATION_REPORT.md`

## 15. Migration changes

Tidak ada perubahan schema atau migration pada tahap ini.

## 16. Test results

- `php artisan optimize:clear`: berhasil.
- Targeted `php artisan test tests/Feature/ReportingIsolationTest.php`: **3 passed, 19 assertions**.
- Full `php artisan test`: **130 passed, 721 assertions**.
- PHP lint untuk DashboardService, ReportService, dan ReportController: berhasil.
- `git diff --check`: berhasil, tidak ada whitespace error.

## 17. Known limitations

- Codebase belum memiliki report terpisah untuk contract, expense, deposit, arrear, dan announcement; cakupan hanya mengamankan tampilan/aggregate/export yang benar-benar tersedia.
- Report existing belum memiliki filter Property/Room/Tenant/Contract yang fungsional. Parameter tak dikenal tidak memengaruhi dataset.
- Test Excel memverifikasi source rows melalui service yang digunakan export; parsing ulang binary XLSX tidak dilakukan.

## 18. Remaining security risks

- Setiap report/export baru wajib memakai helper query company-aware; query model langsung di controller dapat memperkenalkan kembali data leak.
- Bila filter entity ditambahkan kemudian, foreign key filter harus divalidasi terhadap Current Company, bukan hanya `exists`.
- Notification count bersifat user-specific pada layer shared Inertia dan bukan aggregate company report; bila notifikasi kelak dapat dimiliki beberapa Company, schema/ownership notifikasi perlu diaudit terpisah.

## 19. Recommended next step

Lakukan review manual menggunakan `admin@kosmanager.test` pada explicit Company Jumono, khususnya angka dashboard dan file Excel/PDF, lalu lanjutkan hanya setelah STEP 3C.3E disetujui.
