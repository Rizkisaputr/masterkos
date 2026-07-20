# KosManager — Implementation Plan

## Prerequisites

- [ ] Switch PHP to 8.3.13 via Laragon (Menu > PHP > Version > php-8.3.13-nts-Win32-vs16-x64)
- [ ] Create MySQL database `masterkos` via Laragon or CLI
- [ ] Ensure `npm.cmd` execution works (bypass restricted policy if needed)
- [ ] Point document root `C:\laragon\www\masterkos\public`

---

## Phase 1: Foundation

### Step 1.1 — Create Laravel Project

```bash
# Already in C:\laragon\www\masterkos (empty directory)
composer create-project laravel/laravel:^13.0 . --prefer-dist
```

### Step 1.2 — Install Backend Packages

```bash
composer require laravel/breeze --dev
php artisan breeze:install vue

composer require spatie/laravel-permission
composer require maatwebsite/laravel-excel
composer require barryvdh/laravel-dompdf
```

### Step 1.3 — Install Frontend Packages

```bash
npm.cmd install lucide-vue-next
npm.cmd install apexcharts vue3-apexcharts
npm.cmd install @vueuse/core
npm.cmd install lodash-es
```

### Step 1.4 — Configure Environment

- Set `DB_DATABASE=masterkos` in `.env`
- Set `DB_USERNAME=root`, `DB_PASSWORD=` (Laragon default)
- Configure `SESSION_DRIVER=file` or `database`

### Step 1.5 — Create Layout & UI Components

| File | Description |
|------|-------------|
| `resources/js/Layouts/AuthenticatedLayout.vue` | Sidebar + Header + Breadcrumb + Main slot |
| `resources/js/Layouts/GuestLayout.vue` | Minimal layout for login/register |
| `resources/js/Components/Sidebar.vue` | Responsive sidebar with submenu dropdowns, active route detection, Lucide icons |
| `resources/js/Components/Header.vue` | Top bar with breadcrumb, notification bell, profile dropdown |
| `resources/js/Components/Breadcrumb.vue` | Dynamic breadcrumb from route meta |
| `resources/js/Components/DataTable.vue` | Reusable table with search, filter, sort, pagination, slots |
| `resources/js/Components/Modal.vue` | Reusable modal (confirmation, form) |
| `resources/js/Components/Badge.vue` | Status badge with consistent colors |
| `resources/js/Components/Card.vue` | Stat card with icon, label, value, trend |
| `resources/js/Components/Toast.vue` | Toast notification system |
| `resources/js/Components/Skeleton.vue` | Skeleton loading placeholder |
| `resources/js/Components/EmptyState.vue` | Empty state with icon + message + action |
| `resources/js/Components/FormInput.vue` | Wrapper for input with label + error |
| `resources/js/Components/FormSelect.vue` | Wrapper for select with label + error |
| `resources/js/Components/Pagination.vue` | Pagination links component |
| `resources/js/Components/ConfirmDialog.vue` | Confirmation dialog before destructive actions |

### Step 1.6 — Setup Spatie Permission

- Run `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`
- Run migration
- Create `database/seeders/RolePermissionSeeder.php`
  - Roles: `superadmin`, `owner`, `admin`, `branch_manager`, `staff`, `tenant`
  - Permissions for all CRUD actions + custom actions (verify, export, etc.)
  - Assign full permissions to superadmin and owner
  - Assign limited permissions to lower roles

### Step 1.7 — Setup Auth

- Customize Breeze login/register to redirect based on role
- Add `is_active` check during login (inactive users cannot login)
- Track `last_login_at` timestamp

---

## Phase 2: Database

### Step 2.1 — Create Enum Classes (app/Enums/)

| Enum | Values |
|------|--------|
| `RoomStatus` | available, reserved, occupied, will_be_available, maintenance, inactive |
| `RoomCondition` | good, minor_damage, major_damage, renovation |
| `ContractStatus` | draft, active, expiring, extended, completed, cancelled |
| `BillStatus` | draft, unpaid, partial, paid, overdue, cancelled |
| `PaymentStatus` | pending, verified, rejected, cancelled |
| `TenantStatus` | incoming, active, will_leave, checked_out, blocked, inactive |
| `ReservationStatus` | waiting_payment, paid, confirmed, checked_in, expired, cancelled |
| `ProspectStatus` | new, contacted, survey, reserved, converted, cancelled, inactive |
| `DepositStatus` | unpaid, paid, held, partially_refunded, fully_refunded, forfeited |
| `MaintenancePriority` | low, medium, high, urgent |
| `MaintenanceStatus` | reported, scheduled, in_progress, waiting_material, completed, cancelled |
| `RentalCycle` | daily, weekly, monthly, quarterly, semiannual, annual |
| `BathroomType` | private, shared, none |
| `FacilityType` | room, public, service |
| `TargetType` | all, property, building, floor, room, tenant |
| `ReadingType` | electricity, water |

### Step 2.2 — Create Migrations (in order)

1. `create_properties_table`
2. `create_buildings_table`
3. `create_floors_table`
4. `create_room_types_table`
5. `create_facilities_table`
6. `create_room_type_facilities_table`
7. `create_rooms_table`
8. `create_room_facilities_table`
9. `create_room_images_table`
10. `create_prospective_tenants_table`
11. `create_reservations_table`
12. `create_tenants_table`
13. `create_tenant_documents_table`
14. `create_rental_contracts_table`
15. `create_contract_extensions_table`
16. `create_room_transfers_table`
17. `create_check_ins_table`
18. `create_check_in_items_table`
19. `create_check_outs_table`
20. `create_check_out_items_table`
21. `create_bill_categories_table`
22. `create_bills_table`
23. `create_bill_items_table`
24. `create_payment_methods_table`
25. `create_payments_table`
26. `create_deposits_table`
27. `create_meter_readings_table`
28. `create_expense_categories_table`
29. `create_expenses_table`
30. `create_inventories_table`
31. `create_maintenance_requests_table`
32. `create_maintenance_attachments_table`
33. `create_announcements_table`
34. `create_boarding_rules_table`
35. `create_business_profiles_table`
36. `create_user_locations_table`
37. `create_activity_logs_table`

**Note**: Spatie already creates `permissions`, `roles`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.

### Step 2.3 — Create Models

Create Eloquent models with:
- `$fillable` / `$guarded`
- `$casts` (enums, dates, JSON)
- Relationships (`belongsTo`, `hasMany`, `belongsToMany`, `morphMany`)
- `SoftDeletes` trait where applicable
- Query scopes for location restriction

### Step 2.4 — Create Factories & Seeders

| Seeder | Data |
|--------|------|
| `RolePermissionSeeder` | All roles + permissions |
| `UserSeeder` | 1 superadmin, 1 owner (`owner@kosmanager.test` / `password`), 2 admin, 3 branch manager |
| `PropertySeeder` | 3 lokasi kos |
| `BuildingSeeder` | 5 bangunan |
| `FloorSeeder` | Multiple lantai per bangunan |
| `RoomTypeSeeder` | 5+ tipe kamar (Kos Eksklusif, Kos Standar, dll) |
| `FacilitySeeder` | 15+ fasilitas |
| `RoomSeeder` | 50+ kamar |
| `TenantSeeder` | 30 tenant |
| `ProspectSeeder` | 10 calon tenant |
| `ReservationSeeder` | 10 reservasi |
| `ContractSeeder` | 25 kontrak |
| `BillSeeder` | Tagihan beberapa bulan |
| `PaymentSeeder` | Pembayaran penuh & sebagian |
| `ExpenseSeeder` | Pengeluaran |
| `MaintenanceSeeder` | Keluhan/perawatan |
| `InventorySeeder` | Inventaris |
| `AnnouncementSeeder` | Pengumuman |

---

## Phase 3: Master Data CRUD

Each module follows the same pattern:

| Layer | File |
|-------|------|
| Controller | `app/Http/Controllers/{Resource}Controller.php` |
| Service | `app/Services/{Resource}Service.php` |
| Form Request | `app/Http/Requests/{Store|Update}{Resource}Request.php` |
| Policy | `app/Policies/{Resource}Policy.php` |
| Vue Index | `resources/js/Pages/{Resource}/Index.vue` |
| Vue Create | `resources/js/Pages/{Resource}/Create.vue` |
| Vue Edit | `resources/js/Pages/{Resource}/Edit.vue` |
| Vue Show | `resources/js/Pages/{Resource}/Show.vue` |

### Modules (in order):
1. **Properties** — Lokasi kos
2. **Buildings** — Bangunan dalam lokasi
3. **Floors** — Lantai dalam bangunan
4. **Room Types** — Tipe kamar
5. **Facilities** — Fasilitas
6. **Rooms** — Kamar (paling kompleks di master data)
7. **Payment Methods** — Metode pembayaran
8. **Expense Categories** — Kategori pengeluaran
9. **Bill Categories** — Kategori tagihan
10. **Inventories** — Inventaris

---

## Phase 4: Tenant & Rental Management

| Feature | Files |
|---------|-------|
| Prospective Tenants | Controller, Service, Request, Policy, Vue pages |
| Reservations | Controller, Service, Request, Policy, Vue pages (wizard flow) |
| Tenants | Controller, Service, Request, Policy, Vue pages |
| Tenant Documents | Controller, Vue pages |
| Rental Contracts | Controller, Service, Request, Policy, Vue pages |
| Check-In | Wizard: Step 1 Select Contract → Step 2 Inspect Room → Step 3 Confirm |
| Check-Out | Wizard: Step 1 Select Contract → Step 2 Inspect → Step 3 Final Bill → Step 4 Deposit → Step 5 Confirm |
| Contract Extensions | Simple form |
| Room Transfers | Simple form with transaction |

### Key Business Logic (in Services):
- `ReservationService::createReservation()` — creates reservation, updates room status to `reserved`
- `ReservationService::convertToTenant()` — converts prospect → tenant, creates contract
- `CheckInService::processCheckIn()` — creates check-in record, updates room to `occupied`, contract to `active`
- `CheckOutService::processCheckOut()` — calculates final bill, deposit deduction, updates room/contract/tenant status
- `RoomTransferService::transfer()` — validates target room, updates both rooms, logs history

---

## Phase 5: Financial Management

### Auto Billing
- `app/Console/Commands/GenerateBillsCommand.php`
  - Finds active contracts
  - Checks if bill for period already exists (prevents duplicates)
  - Creates bill with items (rent + utilities + fees)
  - Applies late fees to overdue bills
  - Logs results
  - Configurable in `app/Console/Kernel.php` via `$schedule->daily()`

### Payment Flow
1. Tenant/Admin submits payment (amount, method, proof image)
2. Status: `pending`
3. Admin verifies → adds paid_amount to bill, recalculates remaining
4. If remaining = 0 → `paid`, else `partial`
5. If rejected → status `rejected`, bill unchanged

### Late Fee
- Configurable per contract or via `Settings`:
  - `none` — no late fee
  - `fixed` — flat amount (e.g., Rp 50.000)
  - `daily` — amount per day overdue
  - `percentage` — % of total bill per day/month
- Late fee only applied once per bill when command runs (idempotent)

---

## Phase 6: Operational Management

| Feature | Description |
|---------|-------------|
| Maintenance Requests | Reported by tenant, managed by admin/staff. Priority + status workflow. |
| Maintenance Attachments | Upload photos/documents per request |
| Announcements | Targeted to all / property / building / floor / room / individual tenant |
| Boarding Rules | Per-property rules with sanctions |
| Inventories | Room or property inventory tracking |

---

## Phase 7: Dashboard & Reports

### Dashboard
- Stats cards (total properties, rooms, tenants, occupancy rate, pending bills, etc.)
- Charts: revenue vs expense (monthly), occupancy rate, room status distribution
- Tables: upcoming due bills, expiring contracts, recent reservations, pending complaints
- Filters: property, month, year, date range

### Reports
| Report | Web | PDF | Excel |
|--------|:---:|:---:|:----:|
| Room Report | ✅ | ✅ | ✅ |
| Tenant Report | ✅ | ✅ | ✅ |
| Occupancy Report | ✅ | ✅ | ✅ |
| Payment Report | ✅ | ✅ | ✅ |
| Revenue Report | ✅ | ✅ | ✅ |
| Expense Report | ✅ | ✅ | ✅ |
| Profit/Loss Report | ✅ | ✅ | ✅ |
| Arrears Report | ✅ | ✅ | ✅ |

### Export Classes (app/Exports/)
- Each report has a dedicated `Maatwebsite\Excel\Concerns\*` export class
- PDF uses DomPDF with consistent styling

---

## Phase 8: Testing & Finalization

### Pest Tests
- `tests/Feature/Auth/` — login, logout, registration, inactive user blocked
- `tests/Feature/Permissions/` — role CRUD, permission checks
- `tests/Feature/Property/` — CRUD + scope restriction
- `tests/Feature/Room/` — CRUD + unique validation per property
- `tests/Feature/Reservation/` — full flow + room status change
- `tests/Feature/Contract/` — create, activate, complete
- `tests/Feature/CheckIn/` — full flow
- `tests/Feature/CheckOut/` — full flow + deposit calculation
- `tests/Feature/Bill/` — auto-generate, duplicate prevention
- `tests/Feature/Payment/` — full payment, partial payment
- `tests/Feature/LateFee/` — correct calculation, no double-charge
- `tests/Feature/RoomTransfer/` — validations + status updates
- `tests/Feature/Deposit/` — refund, deduction
- `tests/Feature/Report/` — report generation

### Security Review
- [ ] IDOR test — user A cannot access user B's data
- [ ] Permission test — unauthorized routes return 403
- [ ] XSS protection — Blade escaped by default, Vue `v-text` / `{{ }}`
- [ ] CSRF — Inertia handles this
- [ ] Rate limiting on login endpoint
- [ ] File upload validation (type + size)
- [ ] SQL injection — prevented by Eloquent

### Final Tasks
- [ ] Responsive review (mobile 375px, tablet 768px, desktop 1440px)
- [ ] Dark mode toggle verification
- [ ] Empty states on all list pages
- [ ] Loading states on all async operations
- [ ] Consistent error messages
- [ ] Optimize slow queries with `explain` / index review
- [ ] Final `composer.json` + `package.json` audit
