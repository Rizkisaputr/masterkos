# KosManager — MVP Scope

## Tujuan MVP

Aplikasi dapat digunakan untuk operasional dasar bisnis kos-kosan:
mengelola properti, kamar, penghuni, tagihan, pembayaran, dan pelaporan inti.

Fokus pada fitur yang **benar-benar dibutuhkan** untuk menggantikan pencatatan manual.
Semua fitur tambahan (non-kritis) ditunda ke fase Post-MVP.

---

## ✅ Fitur MVP (Prioritas 1 — Wajib)

### Autentikasi & Role

- [x] Login / Logout
- [x] Role: `superadmin`, `owner`, `admin`, `branch_manager`, `staff`, `tenant`
- [x] Permission CRUD via Spatie (dari halaman admin)
- [x] Pembatasan data per lokasi (branch manager hanya lihat lokasi assigned)
- [x] Filter menu berdasarkan role

### Master Data

- [x] **Lokasi Kos** — CRUD + soft delete + search
- [x] **Bangunan** — CRUD per lokasi
- [x] **Lantai** — CRUD per bangunan
- [x] **Tipe Kamar** — CRUD + fasilitas default
- [x] **Fasilitas** — CRUD reusable (room / public / service)
- [x] **Kamar** — CRUD + status kamar + kondisi + harga
- [x] **Metode Pembayaran** — CRUD (tunai, transfer, QRIS, e-wallet)
- [x] **Kategori Pengeluaran** — CRUD

### Manajemen Penyewa

- [x] **Calon Penghuni** — CRUD + tracking status (new → contacted → survey → reserved → converted)
- [x] **Reservasi** — Buat reservasi, pilih kamar, bayar uang muka, verifikasi
- [x] **Penghuni Aktif** — Data penghuni + identitas + kontak darurat
- [x] **Kontrak Sewa** — Buat kontrak (otomatis dari reservasi atau manual)
- [x] **Check-In** — Wizard: pilih kontrak → periksa kamar → catat meter awal → konfirmasi
- [x] **Check-Out** — Wizard: periksa kamar → meter akhir → hitung tagihan akhir → deposit → selesai
- [x] **Pindah Kamar** — Pilih kamar baru → catat selisih harga → update status

### Keuangan

- [x] **Tagihan Otomatis** — `php artisan bills:generate` (cari kontrak aktif, buat tagihan per periode, cegah duplikat)
- [x] **Item Tagihan** — Sewa, listrik, air, internet, parkir, kebersihan, denda, dll.
- [x] **Pembayaran** — Full & partial, upload bukti, verifikasi oleh admin
- [x] **Deposit** — Penerimaan, pencatatan, potongan, pengembalian
- [x] **Pengeluaran** — Catat pengeluaran operasional per lokasi
- [x] **Meter Listrik & Air** — Catat pemakaian bulanan, hitung biaya
- [x] **Denda Keterlambatan** — Otomatis di tagihan yang lewat jatuh tempo

### Operasional Dasar

- [x] **Keluhan & Perawatan** — Tenant lapor → admin kelola → prioritas → status → selesai
- [x] **Inventaris** — Catat barang per kamar / per properti
- [x] **Pengumuman** — Buat pengumuman, target ke lokasi / bangunan / tenant tertentu

### Dashboard

- [x] Kartu statistik: total lokasi, total kamar, kamar terisi, tersedia, tunggakan
- [x] Grafik: pendapatan & pengeluaran bulan berjalan
- [x] Grafik: tingkat hunian
- [x] Daftar: tagihan jatuh tempo, kontrak akan berakhir, keluhan pending
- [x] Filter dashboard: per lokasi, bulan, tahun

### Laporan Dasar

- [x] **Laporan Kamar** — web + PDF + Excel
- [x] **Laporan Penghuni** — web + PDF + Excel
- [x] **Laporan Pembayaran** — web + PDF + Excel
- [x] **Laporan Pendapatan** — per bulan / per lokasi
- [x] **Laporan Tingkat Hunian** — per lokasi / per bulan
- [x] **Laporan Pengeluaran** — per bulan / per kategori

### Utility

- [x] Activity Log (catat aktivitas penting pengguna)
- [x] Profil Bisnis (nama bisnis, alamat, logo, dll.)
- [x] Soft delete + Restore data
- [x] Responsive UI (mobile, tablet, desktop)
- [x] Dark mode support
- [x] Toast notification (sukses, error, warning)

---

## 🔄 Fitur Post-MVP (Prioritas 2 — Menyusul)

- [ ] Manajemen Dokumen Penghuni (KTP, KK, kontrak lama)
- [ ] Perpanjangan Sewa (dengan kenaikan harga)
- [ ] Template Kontrak Cetak (download PDF kontrak)
- [ ] Template Kuitansi Cetak
- [ ] Manajemen Rekening Pembayaran Perusahaan
- [ ] Inspeksi Kamar Berkala (checklist kondisi)
- [ ] Peraturan Kos (dokumen yang bisa diakses tenant)
- [ ] Laporan Laba Rugi Lengkap
- [ ] Laporan Arus Kas
- [ ] Notifikasi Real-time (email / WhatsApp)
- [ ] Import Data dari Excel (tenant, kamar, tagihan)
- [ ] Export Laporan dalam format DOCX
- [ ] Multi-bahasa (i18n — Indonesia + Inggris)
- [ ] API REST untuk pengembangan mobile app
- [ ] Role & Permission yang lebih granular
- [ ] Manajemen beberapa rekening pembayaran
- [ ] Virtual Account untuk pembayaran otomatis
- [ ] Public website / landing page untuk calon penghuni
- [ ] Payment gateway integration (Midtrans / Xendit)

---

## 📅 Estimasi Pengerjaan

| Fase | Estimasi | Output |
|------|----------|--------|
| Foundation | 2–3 hari | Project siap, layout, komponen UI |
| Database | 3–4 hari | 35+ tabel, model, enum, seeder |
| Master Data | 5–7 hari | 10 modul CRUD |
| Tenant & Sewa | 7–10 hari | Reservasi → kontrak → check-in → check-out |
| Keuangan | 5–7 hari | Tagihan otomatis, pembayaran, deposit, denda |
| Operasional | 3–4 hari | Keluhan, inventaris, pengumuman |
| Dashboard & Laporan | 5–7 hari | Dashboard + 6 laporan + export |
| Testing & Final | 3–5 hari | Pest test, security, responsive |

**Total**: ~6–8 minggu pengerjaan penuh  
**Database**: ~25 tabel inti di MVP (dari total 38)  
**Halaman**: ~50+ halaman (CRUD + dashboard + laporan)

---

## Akun Default (Development Only)

| Role | Email | Password |
|------|-------|----------|
| Owner | `owner@kosmanager.test` | `password` |
| Superadmin | `superadmin@kosmanager.test` | `password` |
| Admin | `admin@kosmanager.test` | `password` |
| Branch Manager | `manager@kosmanager.test` | `password` |
| Tenant | `tenant@kosmanager.test` | `password` |

> **⚠️ Jangan gunakan akun default ini pada production!**
