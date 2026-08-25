# Demo Data Seed Report

## 1. Database

- **Environment:** `local`
- **Application:** KosManager / MasterKos
- **Connection:** MySQL
- **Host:** `127.0.0.1`
- **Port:** `3306`
- **Database name:** `masterkos`
- **Safety validation:** environment lokal, debug aktif, APP URL localhost, dan database host loopback. Tidak ada koneksi production yang digunakan.

## 2. Reset

Seluruh tabel pada database development lokal `masterkos` di-drop dan dibuat ulang dari migration existing. Semua data bisnis hasil testing manual sebelumnya telah dihapus.

Command final yang digunakan:

```bash
php artisan migrate:fresh --seed --force
```

Command tersebut menjalankan seluruh migration existing tanpa mengubah file migration, lalu memanggil `DatabaseSeeder`.

## 3. Seeder

### Seeder yang dibuat

- `database/seeders/DemoDataSeeder.php`

Seeder menggunakan business key deterministik dan `updateOrCreate`/`firstOrCreate`, sehingga dapat dijalankan ulang dengan:

```bash
php artisan db:seed --class=DemoDataSeeder
```

Idempotency diverifikasi dengan menjalankan `DemoDataSeeder` kembali setelah seed final. Jumlah record dan business key tetap konsisten, tanpa duplicate rooms atau bills.

### Seeder existing yang dijalankan

- `RolePermissionSeeder`
- `UserSeeder`
- `DemoDataSeeder` melalui `DatabaseSeeder`

`DatabaseSeeder` diarahkan dari seeder demo lama ke `DemoDataSeeder`. Definition role, permission, dan struktur authentication tidak dihapus atau diubah.

## 4. Demo Data

### Pemilik dan lokasi

- Pemilik demo: **Jumono**
- Property: **Kos Melati**
- Kota: **Jakarta Selatan**
- Gedung: **Gedung A**
- Lantai: **Lantai 1** dan **Lantai 2**

### Jumlah data

| Data | Jumlah |
|---|---:|
| Users | 8 |
| Properties | 1 |
| Buildings | 1 |
| Floors | 2 |
| Room Types | 2 |
| Facilities | 5 |
| Payment Methods | 3 |
| Bill Categories | 4 |
| Expense Categories | 5 |
| Rooms | 10 |
| Prospective Tenants | 3 |
| Tenants | 5 |
| Reservations | 3 |
| Contracts | 5 |
| Check-ins | 5 |
| Check-outs | 1 |
| Bills | 5 |
| Payments | 4 |
| Deposits | 5 |
| Expenses | 5 |
| Maintenance Requests | 3 |
| Inventory | 6 |
| Announcements | 3 |

### Master data

- Tipe kamar: Standard dan Premium.
- Fasilitas: WiFi, AC, Kamar Mandi Dalam, Parkir, dan CCTV.
- Metode pembayaran: Transfer BCA, Tunai, dan QRIS.
- Kategori tagihan: Sewa Kamar, Listrik, Air, dan Denda.
- Kategori pengeluaran: Listrik, Air, Perbaikan, Kebersihan, dan Internet.

### Status kamar

| Kamar | Status |
|---|---|
| 101 | Available |
| 102 | Occupied |
| 103 | Reserved |
| 104 | Available |
| 105 | Occupied |
| 201 | Occupied |
| 202 | Available |
| 203 | Available |
| 204 | Reserved |
| 205 | Occupied |

### Lifecycle dan finance

- 4 tenant aktif memiliki contract aktif, check-in, dan kamar occupied.
- 1 tenant checked out memiliki contract completed, check-in history, check-out history, dan kamar kembali available.
- Reservasi terdiri dari 1 confirmed, 1 paid/aktif, dan 1 cancelled.
- Tagihan terdiri dari 3 paid, 1 partial, dan 1 unpaid.
- Payment verified terhubung ke bill dan tenant yang sesuai.
- Deposit contract aktif berstatus held; deposit contract selesai berstatus fully refunded.
- Pengeluaran mencakup listrik, air, perbaikan, kebersihan, dan internet.
- Maintenance mencakup completed, in progress, dan scheduled.
- Inventory mencakup kasur, lemari, meja, kursi, AC, dan CCTV.
- Announcement mencakup pembayaran sewa, kebersihan, dan parkir.

Dataset menyediakan data untuk dashboard dan laporan occupancy, tenant, financial, payment, maintenance, serta inventory.

## 5. Account

- **Email:** `admin@kosmanager.test`
- **Role:** `superadmin`
- **Status:** aktif
- **Permission:** 132 permission tersedia melalui role superadmin
- **Password hash:** tersedia

Password tidak dicantumkan dalam report. Akun dibuat ulang melalui development `UserSeeder` dan mekanisme authentication tidak diubah.

## 6. Verification

### Migration result

- Seluruh migration berhasil dijalankan pada MySQL development.
- Tidak ada migration existing yang diubah.
- Tidak ada foreign key error selama migration atau seed.

### Seeder result

- `RolePermissionSeeder`: berhasil.
- `UserSeeder`: berhasil.
- `DemoDataSeeder`: berhasil.
- Rerun `DemoDataSeeder`: berhasil tanpa penambahan duplicate business records.
- `php artisan optimize:clear`: berhasil.

### Test result

Full Laravel test suite:

- **98 tests passed**
- **518 assertions passed**
- Duration sekitar 36.57 detik
- Test memakai SQLite in-memory berdasarkan `phpunit.xml`, sehingga database MySQL development hasil seed tidak di-reset oleh test.

Suite mencakup authentication, dashboard/resource page behavior, master data, tenant lifecycle, reservation, contract, check-in, check-out, finance, operation, reports, settings, documents, extension, dan transfer.

### Relationship validation

Seluruh pemeriksaan berikut menghasilkan **0 mismatch**:

- occupied room tanpa active contract;
- active contract dengan room yang bukan occupied;
- active contract dengan tenant yang bukan active;
- completed contract tanpa checkout;
- bill dengan `total_amount != paid_amount + remaining_amount`;
- payment tenant berbeda dari bill tenant;
- room property/building/floor hierarchy tidak konsisten.

### Status consistency

- Rooms: 4 occupied, 4 available, 2 reserved.
- Tenants: 4 active, 1 checked out.
- Contracts: 4 active, 1 completed.
- Reservations: 1 confirmed, 1 paid, 1 cancelled.
- Bills: 3 paid, 1 partial, 1 unpaid.
- Tidak ditemukan duplicate room business key atau duplicate bill number.

### Account validation

`admin@kosmanager.test` ditemukan, aktif, memiliki password hash, ber-role tepat `superadmin`, dan memperoleh seluruh 132 permission seeded.

## 7. Problems

1. Seeder demo lama menggunakan nomor tagihan yang dapat menggabungkan dua tagihan lunas saat memakai `updateOrCreate`. Masalah ditemukan pada verifikasi awal, nomor tagihan baru dibuat unik per kamar, kemudian database di-reset ulang dari awal. Hasil final memiliki 5 bill tanpa duplicate.
2. `DataDemoSeeder.php` lama masih berada di repository untuk menjaga histori/source existing, tetapi tidak lagi dipanggil oleh `DatabaseSeeder`. Dataset final menggunakan `DemoDataSeeder`.
3. Tidak ada kegagalan migration, seed, foreign key, enum, relationship, status consistency, atau automated test pada hasil akhir.

