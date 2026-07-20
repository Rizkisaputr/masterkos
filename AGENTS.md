# KosManager — Agent Guidelines

## Project Overview

Aplikasi manajemen bisnis kos-kosan multi-lokasi milik **Rizki**.  
Mengelola properti kos di beberapa lokasi, masing-masing dengan banyak bangunan, lantai, kamar, tipe kamar, dan fasilitas berbeda.

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | Laravel 13 (PHP 8.3+) |
| Frontend | Vue 3 (Composition API, `<script setup>`) |
| Bridge | Inertia.js |
| Styling | Tailwind CSS |
| Database | MySQL / MariaDB 11.4 |
| Auth | Laravel Breeze (Inertia Vue stack) |
| Authorization | Spatie Laravel Permission |
| Icons | Lucide Vue Next |
| Charts | ApexCharts + vue3-apexcharts |
| Export Excel | Maatwebsite Laravel Excel |
| Export PDF | Barryvdh DomPDF |
| Testing | Pest PHP |

---

## Coding Standards

### General
- **English** for all code identifiers (classes, methods, variables, DB columns, routes)
- **Indonesian** for all UI text (labels, messages, notifications, buttons)
- Keep controllers **thin** → delegate business logic to **Service classes**
- Use **Form Request** classes for every create/update validation
- Use **Policy** + **Spatie permissions** for authorization (never hardcode role checks in controllers)

### Database
- PHP 8.3+ **backed enums** in `app/Enums/` for all status fields
- **Soft delete** (`SoftDeletes` trait) on all master/transactional data
- **`decimal(15,2)`** for all money columns (never float)
- **Eager loading** to prevent N+1 queries
- **Paginate** all list endpoints (15–25 per page)
- **Database transactions** for multi-table operations (reservasi → contract → check-in)

### Frontend
- Vue 3 Composition API with `<script setup>` and `<template>`
- Reusable components in `resources/js/Components/`
- Page components in `resources/js/Pages/` mirroring route structure
- Composables in `resources/js/Composables/`
- Lucide icons only — **no emoji as icons**
- Tailwind CSS utility classes — avoid custom CSS unless unavoidable
- Support **dark mode** via Tailwind `dark:` variant

### Activity Log
- Use **Observers** or **Service layer** to auto-log: create, update, delete, restore, verify, reject
- Store: `user_id`, `action`, `module`, `record_id`, `old_values` (JSON), `new_values` (JSON), `ip_address`, `user_agent`

---

## Route Naming Convention

```
Standard CRUD:
  {resource}.index   GET    /{resource}
  {resource}.create  GET    /{resource}/create
  {resource}.store   POST   /{resource}
  {resource}.show    GET    /{resource}/{id}
  {resource}.edit    GET    /{resource}/{id}/edit
  {resource}.update  PUT    /{resource}/{id}
  {resource}.destroy DELETE /{resource}/{id}

Custom actions:
  {resource}.{action}  GET|POST  /{resource}/{id}/{action}
  e.g. rooms.check-in, contracts.extend, payments.verify
```

---

## Permission Naming Convention

```
{action} {resource}
Examples:
  create properties
  edit rooms
  delete contracts
  verify payments
  export reports
```

---

## Status Enums (app/Enums/)

```php
RoomStatus:     available, reserved, occupied, will_be_available, maintenance, inactive
RoomCondition:  good, minor_damage, major_damage, renovation
ContractStatus: draft, active, expiring, extended, completed, cancelled
BillStatus:     draft, unpaid, partial, paid, overdue, cancelled
PaymentStatus:  pending, verified, rejected, cancelled
TenantStatus:   incoming, active, will_leave, checked_out, blocked, inactive
ReservationStatus: waiting_payment, paid, confirmed, checked_in, expired, cancelled
ProspectStatus: new, contacted, survey, reserved, converted, cancelled, inactive
DepositStatus:  unpaid, paid, held, partially_refunded, fully_refunded, forfeited
MaintenancePriority: low, medium, high, urgent
MaintenanceStatus: reported, scheduled, in_progress, waiting_material, completed, cancelled
RentalCycle:    daily, weekly, monthly, quarterly, semiannual, annual
BathroomType:   private, shared, none
FacilityType:   room, public, service
TargetType:     all, property, building, floor, room, tenant
ReadingType:    electricity, water
```

---

## Query Scope — Location Restriction

- `Branch managers` and `staff` can only access properties assigned via `user_locations` table.
- Use a global scope or a reusable query scope method: `->wherePropertyAccessibleBy($user)`
- `Tenants` can only see **their own** data (contracts, bills, payments, complaints).

---

## Important Commands

```bash
# After code changes (migrations, models, etc.)
php artisan migrate
php artisan optimize:clear

# Seed database
php artisan db:seed

# Auto bill generation
php artisan bills:generate

# Run tests
php artisan test
./vendor/bin/pest

# Frontend dev/build
npm.cmd run dev
npm.cmd run build
```

---

## Build Order

| Phase | Description |
|-------|-------------|
| 1 | Preparation & Foundation (Laravel install, Breeze, packages, layout, UI components) |
| 2 | Database (migrations, models, enums, factories, seeders) |
| 3 | Master Data CRUD (Properties, Buildings, Floors, RoomTypes, Facilities, Rooms, etc.) |
| 4 | Tenant & Rental Management (Prospects, Reservations, Tenants, Contracts, Check-in/out) |
| 5 | Financial Management (Bills, Payments, Deposits, Expenses, Late Fees) |
| 6 | Operational Management (Maintenance, Announcements, Inventory) |
| 7 | Dashboard & Reports (Stats, charts, PDF/Excel exports) |
| 8 | Testing & Finalization (Pest tests, security review, responsive review) |

---

## Files to Never Modify Without Reason

- `.env` — only configure, never commit secrets
- `config/app.php`, `config/database.php` — explain impact before changing
- `composer.json` / `package.json` — only add required packages
- Existing migrations — write new migrations instead of modifying old ones
