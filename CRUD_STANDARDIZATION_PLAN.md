# CRUD Standardization Plan — Tahap 1

## Tujuan

Menyeragamkan perilaku CRUD existing tanpa mengubah arsitektur Route → Controller → Service → Model → Inertia Vue. Tahap ini mencakup notifikasi sukses create/update, validasi duplikat berdasarkan constraint dan business rule yang sudah terlihat pada migration, serta format ribuan pada input jumlah/nominal dengan nilai request tetap numeric.

## Pattern yang Digunakan

### Success notification

- Controller tetap melakukan redirect ke halaman index setelah create/update.
- Pesan dikirim melalui flash session key `success` menggunakan `->with('success', '...')`.
- UI menggunakan pattern existing `HandleInertiaRequests` → `AuthenticatedLayout` → `Toast.vue`.
- Teks create menggunakan pola `... berhasil ditambahkan/dibuat/dicatat.` dan update menggunakan `... berhasil diperbarui.`

### Duplicate validation

- Validasi tetap ditempatkan di Form Request.
- Create memakai `Rule::unique()` atau rule `unique` sesuai tabel/kolom.
- Update mengabaikan record yang sedang diedit dengan `->ignore($this->route('id'))`.
- Composite unique mengikuti migration:
  - lantai: `building_id + floor_number`;
  - kamar: `property_id + code` dan `building_id + floor_id + room_number`;
  - tagihan: `rental_contract_id + billing_period_start + billing_period_end`.
- Identifier bisnis yang sudah unique di database tetap divalidasi: kode master, nomor identitas penghuni, nomor transaksi yang dapat diinput, dan email/telepon bila memang merupakan identifier unik menurut schema/business rule.
- Nama hanya dibuat unique pada master data yang tidak memiliki scope lain yang lebih tepat; data transaksi/operasional seperti pengumuman, pengeluaran, dan perawatan tidak dipaksa unique berdasarkan judul/deskripsi.
- Pesan validasi duplicate menggunakan bahasa Indonesia melalui `messages()` pada Form Request terkait.

### Numeric formatting

- Menambahkan komponen reusable `CurrencyInput.vue` untuk field uang/jumlah nominal.
- Tampilan input menggunakan separator ribuan Indonesia (`.`), misalnya `1000000` menjadi `1.000.000`.
- Nilai `v-model` yang diteruskan ke form Inertia tetap berupa digit/nilai numeric tanpa separator.
- Field pengukuran/desimal non-uang (koordinat, ukuran, meter) dan integer biasa (kapasitas, jumlah lantai, kuantitas stok) tidak diperlakukan sebagai nominal uang.
- Komponen diterapkan pada form create/edit untuk harga, biaya, jumlah pembayaran/deposit/pengeluaran, subtotal/denda, dan nilai pembelian.

## Menu yang Terkena

### Master Data

- Lokasi Kos (`properties`)
- Bangunan (`buildings`)
- Lantai (`floors`)
- Tipe Kamar (`room-types`)
- Fasilitas (`facilities`)
- Kamar (`rooms`)
- Kategori Pengeluaran (`expense-categories`)
- Metode Pembayaran (`payment-methods`)

### Data dan Transaksi

- Calon Penghuni (`prospective-tenants`)
- Data Penghuni (`tenants`)
- Data Tagihan (`bills`)
- Data Pembayaran (`payments`)
- Deposit (`deposits`)
- Pengeluaran (`expenses`)
- Perawatan (`maintenance-requests`)
- Inventaris (`inventories`)
- Pengumuman (`announcements`)

## File yang Akan Berubah

### Backend — notification audit/standardization

- `app/Http/Controllers/Admin/PropertyController.php`
- `app/Http/Controllers/Admin/BuildingController.php`
- `app/Http/Controllers/Admin/FloorController.php`
- `app/Http/Controllers/Admin/RoomTypeController.php`
- `app/Http/Controllers/Admin/FacilityController.php`
- `app/Http/Controllers/Admin/RoomController.php`
- `app/Http/Controllers/Admin/ExpenseCategoryController.php`
- `app/Http/Controllers/Admin/PaymentMethodController.php`
- `app/Http/Controllers/Admin/ProspectiveTenantController.php`
- `app/Http/Controllers/Admin/TenantController.php`
- `app/Http/Controllers/Admin/BillController.php`
- `app/Http/Controllers/Admin/PaymentController.php`
- `app/Http/Controllers/Admin/DepositController.php`
- `app/Http/Controllers/Admin/ExpenseController.php`
- `app/Http/Controllers/Admin/MaintenanceRequestController.php`
- `app/Http/Controllers/Admin/InventoryController.php`
- `app/Http/Controllers/Admin/AnnouncementController.php`

Controller yang sudah mengikuti pattern hanya diverifikasi dan tidak diubah tanpa kebutuhan.

### Backend — duplicate validation

- Pasangan `Store*Request.php` dan `Update*Request.php` pada direktori:
  - `app/Http/Requests/Property/`
  - `app/Http/Requests/Building/`
  - `app/Http/Requests/Floor/`
  - `app/Http/Requests/RoomType/`
  - `app/Http/Requests/Facility/`
  - `app/Http/Requests/Room/`
  - `app/Http/Requests/ExpenseCategory/`
  - `app/Http/Requests/PaymentMethod/`
  - `app/Http/Requests/ProspectiveTenant/`
  - `app/Http/Requests/Tenant/`
  - `app/Http/Requests/Bill/`
  - `app/Http/Requests/Payment/`
  - `app/Http/Requests/Deposit/`
  - `app/Http/Requests/Expense/`
  - `app/Http/Requests/MaintenanceRequest/`
  - `app/Http/Requests/Inventory/`
  - `app/Http/Requests/Announcement/`

Hanya request yang memiliki business key relevan akan diubah.

### Frontend — reusable numeric input

- Baru: `resources/js/Components/CurrencyInput.vue`
- Form create/edit:
  - `resources/js/Pages/RoomTypes/{Create,Edit}.vue`
  - `resources/js/Pages/Facilities/{Create,Edit}.vue`
  - `resources/js/Pages/Rooms/{Create,Edit}.vue`
  - `resources/js/Pages/Bills/{Create,Edit}.vue`
  - `resources/js/Pages/Payments/{Create,Edit}.vue`
  - `resources/js/Pages/Deposits/{Create,Edit}.vue`
  - `resources/js/Pages/Expenses/{Create,Edit}.vue`
  - `resources/js/Pages/MaintenanceRequests/{Create,Edit}.vue`
  - `resources/js/Pages/Inventories/{Create,Edit}.vue`

Halaman tanpa input nominal tidak diubah. Tampilan index/show yang sudah memakai format Rupiah existing tetap dipertahankan.

### Tests

- Feature test CRUD existing pada `tests/Feature/` akan diperluas atau ditambah untuk menguji flash success dan duplicate validation pada rule kritis.

## Risiko dan Mitigasi

1. **Separator ribuan ikut terkirim ke backend.** Komponen menyimpan display value terpisah dan hanya emit nilai tanpa separator.
2. **Update dianggap duplicate terhadap dirinya sendiri.** Semua rule update memakai `ignore(id)` dengan scope composite yang sama seperti create.
3. **Soft-deleted record menghalangi penggunaan ulang kode.** Karena unique index database masih mencakup soft-deleted row, validasi mengikuti constraint database dan tetap menganggapnya duplicate.
4. **Rule nama terlalu ketat.** Nama tidak dijadikan unique untuk transaksi atau entitas manusia; prioritas pada kode/nomor/composite key yang didukung schema.
5. **Nominal desimal kehilangan presisi.** Input uang menerima dua digit desimal secara terkontrol, sementara separator tampilan tidak menjadi bagian dari payload.
6. **Perubahan form merusak binding Inertia.** Build frontend dan feature test dijalankan setelah implementasi.
7. **Scope melebar ke modul di luar permintaan.** Reservasi, kontrak, check-in/out, transfer kamar, dokumen penghuni, user, role, dan laporan tidak termasuk tahap ini.

## Verifikasi

- Jalankan test CRUD/feature yang relevan dengan `php artisan test`.
- Jalankan `npm.cmd run build`.
- Verifikasi create/update menghasilkan flash `success`.
- Verifikasi duplicate create/update mengembalikan validation error, bukan database exception.
- Verifikasi input menampilkan `1.000.000` tetapi request/model menerima nilai numeric.
