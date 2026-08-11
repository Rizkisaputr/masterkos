# MasterKos System Analysis

> Audit date: 11 August 2026 (Asia/Jakarta)  
> Scope: static/read-only audit of the existing working tree. No application source, configuration, dependency, middleware, authentication, permission, migration, or database was changed. This report is the only file created. `php artisan route:list --except-vendor`, `composer show --direct`, and PHP syntax lint were used; migrations, seeders, tests, and frontend builds were not executed.

## 1. Project Overview

MasterKos/KosManager is a multi-property boarding-house management application. The implemented domain covers property hierarchy, tenant acquisition and rental lifecycle, finance, operations, notifications, reporting, users, roles, and permissions.

The application is a Laravel monolith with a Vue single-page UI delivered through Inertia. HTTP requests enter Laravel web routes, are authenticated by the session guard, checked by Spatie permission middleware, validated in Form Requests, handled by controllers, and normally delegated to a service that queries Eloquent models. Controllers return Inertia page props or redirects with session flash messages. Vue pages use shared Tailwind components and Ziggy route helpers.

Current runtime discovered locally:

- Laravel Framework `13.20.0`; project constraint `^13.0`.
- PHP CLI `8.3.13`; project constraint `^8.3`.
- 220 non-vendor routes; there is no `routes/api.php`.
- 50 database tables declared (including framework and Spatie tables), 43 application models, 29 concrete feature/auth/profile controllers plus base controller, 26 services, 54 Form Requests, and 19 backed enums.
- The Git worktree was already dirty before this audit. In particular, tenant-document, contract-extension, and room-transfer work is modified/untracked. Its presence is evidence of implementation, but not of a committed or released baseline.

## 2. Technology Stack

### Backend dependencies

| Package | Installed | Purpose |
|---|---:|---|
| `laravel/framework` | 13.20.0 | Core framework |
| `inertiajs/inertia-laravel` | 2.0.24 | Laravel–Vue bridge |
| `spatie/laravel-permission` | 8.3.0 | Roles and permissions |
| `laravel/sanctum` | 4.3.2 | Installed API-token package; no API route/flow found |
| `maatwebsite/excel` | 3.1.69 | Excel reports via `BaseExport` |
| `barryvdh/laravel-dompdf` | 3.1.2 | PDF reports |
| `tightenco/ziggy` | 2.6.3 | Named Laravel routes in Vue |
| `laravel/tinker` | 3.0.2 | REPL |
| `laravel/breeze` | 2.4.2 (dev) | Authentication scaffold |
| `phpunit/phpunit` | 12.5.31 (dev) | Test runner; tests use PHPUnit-style classes despite project guidance mentioning Pest |

### Frontend dependencies

- Vue 3 (`^3.4`) with Composition API and `<script setup>`.
- Inertia Vue 3 (`^2.0`), Vite 7, Tailwind CSS 3 plus Tailwind Vite plugin 4, PostCSS and Autoprefixer.
- Axios for dependent selects.
- ApexCharts 5 plus `vue3-apexcharts`.
- Icons use `@lucide/vue`, not the guideline's `lucide-vue-next` package name.
- No Vuex/Pinia store; page props and local refs/computed state are used.

### Infrastructure defaults

- Database is configured by environment; project target is MySQL/MariaDB. Session defaults to the database driver and `sessions` table.
- Queue tables and queue-capable notification infrastructure exist. No application Job class was found.
- Public uploaded files use Laravel's `public` filesystem disk.

## 3. Architecture

### Existing layers

```text
Browser / Vue page
    -> Inertia request + Ziggy named route
    -> web middleware (session, CSRF, HandleInertiaRequests)
    -> auth / verified / Spatie permission middleware
    -> Form Request validation
    -> thin-ish Controller
    -> Service class
    -> Eloquent Model / DB transaction / Storage / Notification
    -> redirect + flash or Inertia response
```

- **MVC:** Eloquent models are the domain/data layer, controllers are HTTP coordinators, Vue pages are the view layer. The only Blade application view is the Inertia root; PDF uses a Blade report template.
- **Service layer:** Present and consistently named (`PropertyService`, `TenantService`, etc.). Most CRUD controllers delegate to it. `ReportController`, several dropdown queries, and some auth/profile logic query models directly.
- **Repository pattern:** Not present. Services query Eloquent directly.
- **Policies:** No `app/Policies` directory or policy calls were found. Authorization is route-middleware based, not Policy + permission as prescribed by the project guideline.
- **Helpers/traits/custom libraries:** No project helper, trait, or library directories found. Framework/package traits are used (`SoftDeletes`, `HasRoles`, `Notifiable`). `BaseExport` is a small custom export adapter.
- **Events/listeners:** No custom Event or Listener classes. Breeze dispatches built-in `Registered`, `Verified`, `PasswordReset`, and `Lockout` events.
- **Queues/jobs:** Framework `jobs`, `job_batches`, and `failed_jobs` tables exist; notifications are standard Laravel Notifications. No custom Job or `ShouldQueue` implementation was found, so current notifications appear synchronous unless channel behavior is changed externally.
- **Commands:** `bills:generate` calls monthly bill generation; a notification-generation command sends bill/contract reminders. Only the default `inspire` command is scheduled in `routes/console.php`; automatic scheduling is not configured there.
- **Activity logging:** `BaseModelObserver` logs authenticated create/update/delete/restore events to `activity_logs`. It is registered for 22 models in `AppServiceProvider`, not all master/transaction models. Verify/reject/approve are recorded as generic `updated`, not semantic actions.

### Transaction and consistency pattern

Transactions are used in bill, payment, deposit, expense, announcement, inventory, maintenance, role, user, contract-extension, and room-transfer services. Important multi-entity lifecycle operations are not uniformly transactional: check-in/check-out create a record and update room status in separate statements; base contract/reservation creation does not orchestrate reservation → tenant → contract → check-in; room creation plus images is not transactional.

### Location restriction

The schema supports assignment through `user_locations`. `Room::scopeAccessibleBy($user)` exists, but audited services/controllers do not call it. No equivalent global scope or `wherePropertyAccessibleBy` implementation exists for properties, buildings, tenants, contracts, bills, payments, reports, or dependent-select endpoints. Tenant self-only data filtering is also absent. This is the largest architectural authorization gap.

## 4. Folder Structure

| Path | Responsibility |
|---|---|
| `app/Enums` | Backed domain status/type enums and UI labels |
| `app/Models` | Eloquent models and relationships |
| `app/Http/Controllers/Admin` | Admin CRUD, dashboard, reports, notifications |
| `app/Http/Controllers/Auth` | Breeze authentication flows |
| `app/Http/Requests` | Create/update validation grouped by module |
| `app/Services` | CRUD queries and business operations |
| `app/Observers` | Generic activity logger |
| `app/Notifications` | Bill, payment, contract, maintenance database notifications |
| `app/Console/Commands` | Bill and notification generation |
| `app/Exports` | Generic array-backed Excel export |
| `database/migrations` | Framework, authorization, and domain schema |
| `database/factories`, `seeders` | Test/demo data and role/permission bootstrap |
| `resources/js/Components` | Reusable form, table, modal, navigation, feedback components |
| `resources/js/Layouts` | Authenticated and guest shells |
| `resources/js/Pages` | Inertia pages organized by resource |
| `resources/views` | Inertia root and PDF report Blade template |
| `routes` | Web, auth, and console routes; no API route file |
| `tests/Feature` | Auth, master, tenant, finance, operation, extension/transfer/document tests |

No repository, policy, helper, custom trait, custom event/listener, or custom job layer exists.

## 5. Database Design

All monetary fields are generally `decimal(15,2)`. Meter values use `decimal(10,2)`, coordinates use decimal precision, and status values are strings rather than native DB enums. Most domain tables have `created_at`/`updated_at`; `activity_logs` intentionally has only `created_at`. Foreign-key deletion behavior is mostly cascade for owned records and null-on-delete for optional associations.

### Framework and authorization tables

| Table | Important structure, keys, and timestamps |
|---|---|
| `users` | Unique email; name, password, phone, avatar, active flag, verified/last-login timestamps, remember token, timestamps, soft delete |
| `password_reset_tokens` | Email PK, token, nullable created timestamp |
| `sessions` | String PK, nullable indexed user ID (not declared FK), IP, user agent, payload, indexed last activity |
| `cache`, `cache_locks` | String PK, values/owner, indexed expiration |
| `jobs`, `job_batches`, `failed_jobs` | Standard Laravel queue storage; queue/UUID indexes and job timestamps |
| `permissions`, `roles` | Unique `(name, guard_name)`, timestamps |
| `model_has_permissions`, `model_has_roles` | Polymorphic model pivots with composite PK/FK |
| `role_has_permissions` | Composite role/permission pivot with FKs |
| `notifications` | UUID PK, morph index, type/data/read timestamp, timestamps |

### Property and room master data

| Table | Important columns | Foreign keys / indexes / lifecycle |
|---|---|---|
| `properties` | Unique code/slug, address hierarchy, coordinates, contacts, manager, cover, active | timestamps + soft delete |
| `buildings` | property, unique code, name, floor count, active | property cascade; timestamps + soft delete |
| `floors` | building, floor number/name, active | building cascade; unique `(building_id,floor_number)`; timestamps + soft delete |
| `room_types` | unique code/slug, capacity/size, bathroom type, six cycle prices, deposit/admin fee, active | timestamps + soft delete |
| `facilities` | unique code, type, additional cost, active | timestamps + soft delete |
| `room_type_facilities` | quantity, notes | room type/facility cascade; unique pair; timestamps |
| `rooms` | property/building/floor/type, code/number, size/capacity, price/deposit, status/condition, active | all parent FKs cascade; unique `(property,code)` and `(building,floor,room_number)`; timestamps + soft delete |
| `room_facilities` | room/facility, quantity, condition, notes | cascade FKs; timestamps; no unique room/facility pair |
| `room_images` | room, image, caption, primary, sort | room cascade; timestamps |

### Tenant and rental lifecycle

| Table | Important columns | Foreign keys / indexes / lifecycle |
|---|---|---|
| `prospective_tenants` | property/type, contact and lead data, planned date, status | property cascade, room type null-on-delete; timestamps + soft delete |
| `reservations` | unique number, prospect/property/room, dates, cycle/duration, price/DP/deposit, deadline, status | main FKs cascade; creator FK; timestamps + soft delete |
| `tenants` | optional unique user, unique tenant number and identity number, identity/profile/vehicle files, personal/emergency data, status | user null-on-delete; timestamps + soft delete |
| `tenant_documents` | tenant, enum-like document type, number, required file path, expiry | tenant cascade; timestamps + soft delete |
| `rental_contracts` | unique number, tenant/property/room/reservation, dates/cycle/duration, price/deposit/admin/due/late fee, status/file, approval | tenant/property/room cascade; reservation/approver null-on-delete; timestamps + soft delete |
| `contract_extensions` | contract, old/new date and price, duration, status, creator/updater | contract cascade; timestamps + added soft delete |
| `room_transfers` | tenant/contract/from/to rooms, date, cost/refund, reason, status/approval | all core FKs cascade; approver/updater optional; timestamps + added soft delete |
| `check_ins` | contract/tenant/room, time, condition, initial meters, keys, deposit, handler | cascade core FKs; timestamps; no uniqueness on contract |
| `check_in_items` | check-in/facility, quantity/condition/image | cascade; timestamps |
| `check_outs` | contract/tenant/room, time, final meters, damage/unpaid/deposit calculations, handler | cascade core FKs; timestamps; no uniqueness on contract |
| `check_out_items` | check-out/facility, quantity/condition/damage/image | cascade; timestamps |

### Finance and operations

| Table | Important columns | Foreign keys / indexes / lifecycle |
|---|---|---|
| `bill_categories` | unique code, recurring/active | timestamps + soft delete |
| `bills` | unique number, tenant/contract/property/room, period/dates, subtotal/discount/late fee/total/paid/remaining, status | cascade FKs; unique contract+full period; timestamps + soft delete |
| `bill_items` | bill/category, description, quantity/unit/total | cascade FKs; timestamps |
| `payment_methods` | unique code, type/account/bank/instructions, active | timestamps + soft delete |
| `payments` | unique number, bill/tenant/method, date/amount/proof/reference/status, verification/rejection | cascade core FKs, verifier null-on-delete; timestamps + soft delete |
| `deposits` | unique number, tenant/contract/room/method, amount/date/status/deduction/refund | cascade FKs; timestamps + soft delete |
| `meter_readings` | property/room/tenant, electricity/water, YYYY-MM period, previous/current/usage/rate/cost/image/date/recorder | cascade FKs; unique `(room,type,period)`; timestamps + soft delete |
| `expense_categories` | unique code, name, active | timestamps + soft delete |
| `expenses` | unique number, property/category/method, date/amount/recipient/receipt/status/approval | cascade core FKs, approver null-on-delete; timestamps + soft delete |
| `inventories` | property/optional room, unique code, quantity/condition/purchase/warranty/image/status | property cascade, room null-on-delete; timestamps + soft delete |
| `maintenance_requests` | unique number, property/optional room/tenant, category/title/priority/status/timeline/assignee/cost/resolution | property cascade, optional links null-on-delete; timestamps + soft delete |
| `maintenance_attachments` | request, file/type/caption | request cascade; timestamps |
| `announcements` | target type plus optional property/building/floor/room/tenant, publish/expiry/active | optional targets null-on-delete; creator; timestamps + soft delete |
| `boarding_rules` | property, title/content/effective date/sanction/active/creator | property cascade; timestamps + soft delete |
| `business_profiles` | business identity, logo, tax, invoice prefix, payment instructions | timestamps; no soft delete |
| `user_locations` | user/property/primary | cascade FKs; unique user/property; timestamps |
| `activity_logs` | nullable user, action/module/record, old/new JSON, IP/UA | user null-on-delete; indexes on user, module+record, created_at |

### Status fields and enum coverage

Backed enums exist for room status/condition, contract, contract extension, room transfer, bill, payment, deposit, tenant, reservation, prospect, maintenance priority/status, rental cycle, bathroom/facility/target/reading/document type, and late-fee type. Several schema statuses have no enum/model cast: `expenses.status`, `inventories.status`, room/check item `condition`, and payment-method `type`. Migrations store strings and defaults, so enum integrity is application-only.

### Relationship overview

```text
User --< UserLocation >-- Property --< Building --< Floor
                                  \--< Room >-- RoomType >--< Facility
Property --< Prospect --< Reservation --0..1 RentalContract
User --0..1 Tenant --< RentalContract >-- Room
Tenant --< Documents, Bills, Payments, Deposits, MeterReadings, Maintenance
RentalContract --< Extensions, Transfers, Bills, Deposits
RentalContract --0..1 CheckIn / --0..1 CheckOut (model intent; DB does not enforce unique)
Bill --< BillItem >-- BillCategory
Bill --< Payment >-- PaymentMethod
Property --< Expense >-- ExpenseCategory
Property --< Inventory / Maintenance / Announcement / BoardingRule
```

## 6. Model Relationship

Unless overridden (none found), model table names follow Laravel plural conventions. “Soft” below reflects the model trait, not merely the migration.

| Model | Fillable summary | Casts | Relationships / scopes / accessors |
|---|---|---|---|
| `User` | name, email, password, phone, active, last login (PHP attributes) | verified/password hashed/active/login | `HasRoles`, `Notifiable`, Soft; notably no explicit user-location or tenant relationship |
| `ActivityLog` | actor/action/module/record/JSON/request metadata | old/new JSON | belongsTo user |
| `Property` | identity, address/contact, coordinates, media, active | coordinates, active | hasMany buildings, rooms, reservations, contracts, expenses, inventories, announcements, rules, prospects, readings, maintenance, bills, userLocations; `active` scope; **model lacks SoftDeletes** |
| `Building` | property, code/name, floors, active | integer/boolean | belongsTo property; hasMany floors/rooms; **lacks SoftDeletes** |
| `Floor` | building, number/name, active | integer/boolean | belongsTo building; hasMany rooms; **lacks SoftDeletes** |
| `RoomType` | identity/spec/prices/deposit/fee/active | enum bathroom; decimals/boolean | hasMany rooms/prospects; belongsToMany facilities with pivot data; **lacks SoftDeletes** |
| `Facility` | identity/type/cost/active | enum type, decimal, boolean | belongsToMany roomTypes; **lacks SoftDeletes** |
| `RoomTypeFacility` | pair, quantity, notes | integer | belongsTo roomType/facility |
| `Room` | hierarchy/spec/price/status/condition/active | enums, decimals, integer, boolean | belongsTo hierarchy/type; hasMany facilities, images, reservations, contracts, check-in/out, readings, bills, inventory, maintenance, transfers; `accessibleBy`, `active`; **lacks SoftDeletes** |
| `RoomFacility` | room/facility/quantity/condition | integer | belongsTo room/facility |
| `RoomImage` | room/image/caption/primary/order | boolean/integer | belongsTo room; `image_url` accessor |
| `ProspectiveTenant` | property/type/contact/lead/status | date, ProspectStatus | belongsTo property/type; hasOne reservation; Soft |
| `Reservation` | number/parties/room/terms/status | dates, money, enum status/cycle | belongsTo prospect/property/room/creator; hasOne contract; Soft |
| `Tenant` | optional user, identity/contact/emergency/vehicle/status | date, TenantStatus | belongsTo user; hasMany documents/contracts/bills/payments/deposits/readings/maintenance/transfers/check-in/out; `active`; Soft |
| `TenantDocument` | tenant/type/number/file/expiry | DocumentType, date | belongsTo tenant; Soft |
| `RentalContract` | parties/room/terms/fees/status/approval | date/money and status/cycle/fee enums | belongsTo tenant/property/room/reservation/creator/approver; extensions/transfers/bills/deposits; hasOne check-in/out; `active`; Soft |
| `ContractExtension` | contract, old/new terms, status/audit users | dates/money/status enum | belongsTo contract/creator/updater; Soft |
| `RoomTransfer` | tenant/contract/from/to/date/cost/status/approval | date/money/status enum | belongsTo tenant/contract/fromRoom/toRoom/audit users; Soft |
| `CheckIn` | contract/tenant/room/time/meters/deposit/handler | datetime/money/integer | belongsTo contract/tenant/room/handler; hasMany items |
| `CheckInItem` | check-in/facility/quantity/condition/image | integer | belongsTo check-in/facility |
| `CheckOut` | contract/tenant/room/time/meters/damage/deposit/handler | datetime/money | belongsTo contract/tenant/room/handler; hasMany items |
| `CheckOutItem` | check-out/facility/condition/damage/image | integer/money | belongsTo check-out/facility |
| `BillCategory` | code/name/recurring/active | booleans | hasMany items; **lacks SoftDeletes** |
| `Bill` | parties/period/totals/status/creator | dates/money/BillStatus | belongsTo tenant/contract/property/room/creator; hasMany items/payments; `unpaid`, `overdue`; **lacks SoftDeletes** |
| `BillItem` | bill/category/description/quantity/prices | integer/money | belongsTo bill/category |
| `PaymentMethod` | identity/type/account/active | boolean | hasMany payments/deposits/expenses; Soft |
| `Payment` | bill/tenant/method/date/amount/proof/status/verification | date/datetime/money/PaymentStatus | belongsTo bill/tenant/method/verifier/creator; **lacks SoftDeletes** |
| `Deposit` | tenant/contract/room/method/amount/refund/status | dates/money/DepositStatus | belongsTo all parents/creator; Soft |
| `MeterReading` | property/room/tenant/type/period/values/image/recorder | money/date/ReadingType | belongsTo property/room/tenant/recorder; Soft |
| `ExpenseCategory` | code/name/active | boolean | hasMany expenses; Soft |
| `Expense` | property/category/method/date/amount/status/approval | date/datetime/money | belongsTo property/category/method/approver/creator; **lacks SoftDeletes** |
| `Inventory` | property/room/item/purchase/status | integer/date/money | belongsTo property/room; Soft |
| `MaintenanceRequest` | targets/details/status/timeline/cost/assignee | datetimes/money/priority+status enums | belongsTo property/room/tenant/assignee/creator; attachments; **lacks SoftDeletes** |
| `MaintenanceAttachment` | request/file/type/caption | none | belongsTo request |
| `Announcement` | content/target/timeline/creator | datetime/boolean/TargetType | belongsTo each optional target and creator; Soft |
| `BoardingRule` | property/content/date/active/creator | date/boolean | belongsTo property/creator; **lacks SoftDeletes** |
| `BusinessProfile` | business/tax/invoice/payment fields | none | none |
| `UserLocation` | user/property/primary | boolean | belongsTo user/property |

No modern `Attribute::make` accessors/mutators were found beyond `RoomImage::getImageUrlAttribute`. Model methods are primarily relationships and the listed scopes.

## 7. Controller Analysis

### Admin controllers

| Controller | Purpose and methods | Service/models and business logic |
|---|---|---|
| `DashboardController` | `index` | DashboardService aggregates room, finance, maintenance, contract, payment, property metrics |
| `PropertyController` | full CRUD | PropertyService; slug generation in service |
| `BuildingController` | full CRUD | BuildingService + PropertyService dropdown |
| `FloorController` | full CRUD | FloorService + building selection |
| `RoomTypeController` | full CRUD | RoomTypeService + FacilityService; facility pivot synchronization |
| `FacilityController` | full CRUD | FacilityService |
| `RoomController` | full CRUD | RoomService + property/building/floor/type services; image upload/delete |
| `ProspectiveTenantController` | full CRUD | prospect/property/room-type services |
| `ReservationController` | full CRUD | ReservationService; direct prospect query and property/room dropdowns |
| `TenantController` | full CRUD | TenantService |
| `TenantDocumentController` | full CRUD | TenantDocumentService; upload handling is split between controller/service |
| `RentalContractController` | full CRUD | RentalContractService; no approve/activate lifecycle action exposed |
| `ContractExtensionController` | CRUD + approve/reject/cancel | transactionally changes extension and contract end date/price/status |
| `RoomTransferController` | CRUD + approve/cancel | approval changes contract room; does not update old/new room statuses |
| `CheckInController` | full CRUD | CheckInService; create sets room occupied |
| `CheckOutController` | full CRUD | CheckOutService; create sets room available |
| `BillController` | full CRUD | BillService calculates totals; bill items are loaded but create/update logic does not persist items |
| `PaymentController` | full CRUD | PaymentService exists with verify/reject, but controller/routes do not expose them |
| `DepositController` | CRUD + refund | DepositService transaction and status/refund calculation |
| `ExpenseController` | full CRUD | ExpenseService has approve, but controller/routes do not expose it |
| `ExpenseCategoryController` | full CRUD | ExpenseCategoryService; routes lack permission middleware |
| `PaymentMethodController` | full CRUD | PaymentMethodService; routes lack permission middleware |
| `InventoryController` | full CRUD | InventoryService |
| `MaintenanceRequestController` | full CRUD | Maintenance service; status change notifications |
| `AnnouncementController` | full CRUD | AnnouncementService; target fields |
| `NotificationController` | index/latest/read/read-all | Current authenticated user's notifications |
| `UserController` | full CRUD | UserService; hashes passwords, syncs role and location rows in transaction |
| `RoleController` | full CRUD | RoleService; syncs permissions; prevents deleting superadmin role |
| `ReportController` | occupancy, financial, tenants, maintenance, Excel/PDF | Direct Eloquent aggregation/export; bypasses service/location scoping |

### Auth/profile controllers

- `AuthenticatedSessionController`: login form, authentication, session regeneration, logout/invalidate/token regeneration.
- `RegisteredUserController`: public registration, built-in password rules, explicit hashing, auto-login.
- Password reset, password update, confirmation, email verification, and resend controllers are standard Breeze flows.
- `ProfileController`: profile edit/update/delete; account deletion requires password confirmation.

CRUD patterns are structurally complete for many resources, but controller completeness must not be confused with lifecycle completeness. Verification, approval, status transitions, cross-table consistency, and location isolation remain uneven.

## 8. Route Analysis

- `/` is public and renders `Welcome`.
- `/dashboard` uses `auth` + `verified` only.
- Profile, all admin resources, settings, reports, notifications, and two JSON dependent-select endpoints are in an `auth` group.
- A resource loop builds conventional named CRUD routes and attaches `view/create/edit/delete {module}` Spatie permission middleware per action.
- Custom permission routes exist for deposit refund, contract-extension approve/reject/cancel, and room-transfer approve/cancel.
- Reports require `view reports` or `export reports`.
- `expense-categories` and `payment-methods` use plain `Route::resource` inside `auth` and have **no permission middleware**, despite matching seeded permissions.
- Notification endpoints require auth but not the seeded `view notifications` permission.
- Dynamic `/api/buildings/by-property/{id}` and `/api/floors/by-building/{id}` are web/session routes, not Sanctum/API routes; they have auth but no view permission or location ownership check.
- `routes/api.php` is absent and Sanctum is currently unused by routes.
- Auth routes retain public registration, login, password reset, and email verification routes.
- Naming is mostly standard `{resource}.{action}`. Parameters use generic `{id}` rather than implicit model binding. Custom routes follow the requested naming style.

Notable absent routes: meter readings, arrears, boarding rules, bill categories, business profiles, activity logs, payment verify/reject, expense approve, contract approve/activate, and bill manual generation. Routes for reports/tenants and reports/maintenance exist, but their Vue page components do not.

## 9. Authentication

- Default guard: `web`; driver: session; provider: Eloquent `App\Models\User`.
- Default session driver: database, lifetime 120 minutes, JSON serialization, HTTP-only cookie, SameSite `lax`; secure-cookie behavior is environment-controlled.
- Login validates email/password, throttles to five attempts by normalized email + IP, uses `Auth::attempt`, clears limiter, and regenerates the session.
- Logout uses the web guard, invalidates the session, and regenerates the CSRF token.
- Passwords are protected twice in practice: registration explicitly calls `Hash::make`, and User casts `password` as `hashed`. UserService also uses `Hash::make`. Password reset uses Laravel's broker and built-in events.
- Email verification routes exist and dashboard requires `verified`; most admin routes require only `auth`, so an unverified user can reach a permitted resource URL if assigned permissions.
- Login does not include `is_active = true`; disabled users can authenticate if credentials are valid.
- Successful login does not update `last_login_at` although the column/cast exists.
- Public self-registration is enabled. New users receive no role in `RegisteredUserController`, but are immediately logged in and can access auth-only routes such as profile/notifications and the unprotected settings resources.
- User uses `SoftDeletes`, `Notifiable`, and Spatie `HasRoles`, but has no tenant/location relationship methods.

## 10. Authorization

Spatie Laravel Permission 8.3.0 is configured for the `web` guard. Middleware aliases `role`, `permission`, and `role_or_permission` are registered in `bootstrap/app.php`. Seeded roles are `superadmin`, `owner`, `admin`, `branch_manager`, `staff`, and `tenant`. Permissions follow `{action} {resource}` and include CRUD plus actions such as approve, verify, refund, generate, export, and settings/log access.

Existing enforcement pattern:

1. Route middleware is the main backend authorization control.
2. Form Requests all authorize unconditionally; no record-level policy check occurs.
3. Controllers/services use `findOrFail(id)` without checking property assignment or tenant ownership.
4. Inertia shares `auth.user.roles` and `auth.user.all_permissions`.
5. Sidebar attempts permission filtering but every menu entry currently has `permission: null`. It also reads `page.props.auth.permissions` although the server shares permissions under `auth.user.all_permissions`; the computed role assumes role objects, while the server shares role-name strings.

Consequences: route-level CRUD permission generally works, but menu visibility is not authorization-aware, tenant self-only rules are not implemented, and branch/staff location isolation is not enforced. Direct ID access is therefore a high-risk IDOR/cross-location exposure vector. The absence of Policies also conflicts with the stated project standard.

## 11. Admin UI Pattern

- **Layout:** `AuthenticatedLayout` provides responsive left sidebar, top header, content container, footer, global toast, and dark-mode Tailwind classes. `GuestLayout` handles auth pages.
- **Sidebar/navbar:** navigation is grouped into Master Data, Penyewa, Sewa, Keuangan, Operasional, Laporan, and Pengaturan. Lucide components are used. Several unfinished links are literal `#` placeholders.
- **Forms:** `useForm` from Inertia, reusable `FormInput`, `FormSelect`, `InputLabel`, `InputError`, buttons, responsive grid/card structure, Indonesian labels, and `form.processing` disable state. File previews use object URLs. Dependent property → building → floor selects use Axios endpoints.
- **Validation errors:** server-side Form Request errors are surfaced through `form.errors` into form components. Validation is primarily backend-driven.
- **Tables:** shared `DataTable` supports search, sortable column events, filters/slots, loading/empty states, actions, optional selection/export, and pagination. Pages map Eloquent paginator data into display rows.
- **Search/filter:** pages issue Inertia GET requests with `preserveState`, `replace`, and usually page/search query parameters. Search is fired on each input event; no debounce found. Some handlers drop existing filters when changing search/page/sort.
- **Pagination:** custom compact page window based on Laravel paginator metadata.
- **Modal/delete:** reusable `Modal` and `ConfirmDialog`; destructive actions call Inertia `router.delete` and close on success.
- **Flash:** middleware lazily shares success/error/warning/info. `Toast` watches flash and auto-dismisses after five seconds.
- **Dark mode:** broadly implemented with `dark:` utilities. Modal and Toast contain small scoped CSS blocks; otherwise Tailwind utilities dominate.
- **Inconsistencies:** many page-level actions are shown without permission checks; `AuthenticatedLayout` accepts a `title` in callers but does not declare/use it; mixed English UI remains (`Export`, footer text); some source text displays encoding artifacts (`mÂ²`, corrupted box-drawing comment).

Future UI work should mirror the existing `Pages/{Resource}/{Index,Create,Edit,Show}.vue` structure, `AuthenticatedLayout`, Card/DataTable/Form components, Inertia `useForm`, server validation, ConfirmDialog, flash/toast, Lucide, and dark-mode variants—while correcting authorization rather than copying its current gap.

## 12. Existing Features

Status scale: **Implemented** = route/controller/service/model/UI present; **Partial** = significant lifecycle, page, authorization, or correctness gap; **Schema only** = table/model exists without feature surface.

| Module | Status | Evidence / qualification |
|---|---|---|
| Admin dashboard | Implemented, needs isolation review | Dashboard service and Vue/ApexCharts page; no location/tenant scoping |
| Properties/buildings/floors | Implemented CRUD | Full stack, tests present; soft-delete model mismatch and location gap |
| Room types/facilities/rooms | Implemented CRUD | Full stack, image upload and dependent selects; authorization and delete consistency risks |
| Prospects/reservations/tenants | Implemented CRUD | Full stack; lifecycle transitions and tenant self-scope absent |
| Tenant documents | Implemented in dirty tree, not release-stable | Table/model/request/controller/service/routes/UI/factory/tests exist; uncommitted; file update can set required DB path null |
| Rental contracts | Partial | CRUD exists; approval permission is seeded but no approval action/route; creation does not reserve/occupy room |
| Contract extensions | Implemented in dirty tree, needs hardening | CRUD + approve/reject/cancel, transaction, UI/tests; uncommitted and no location checks |
| Room transfers | Implemented in dirty tree, incomplete lifecycle | CRUD + approve/cancel and contract room update; room statuses/availability not synchronized; uncommitted |
| Check-in/check-out | Partial | CRUD and room status update; no transaction, uniqueness, contract/tenant status transition, item persistence orchestration |
| Bills | Partial | CRUD and generator; no exposed generate route, bill-item persistence, overdue transition, or meter integration |
| Payments | Partial | CRUD; service verify/reject exists but no controller/route/UI action; verification permission unused |
| Deposits | Implemented CRUD/refund | Transactional refund action; needs state/location checks review |
| Expenses/categories/methods | CRUD implemented, auth gaps | Expense approve service not exposed; settings CRUD lacks permission middleware |
| Maintenance | Implemented CRUD | Status notifications; attachments table/model not wired to upload UI/service |
| Inventory | Implemented CRUD | Full stack; status is not enum-cast |
| Announcements/notifications | Implemented | Target announcements and database notifications; no queue job, schedule incomplete |
| Role & permission/users | Implemented CRUD | Spatie syncing and user locations; enforcement/UI gaps remain |
| Occupancy report | Implemented | UI + export routes; global rather than location-scoped |
| Financial report | Partial/broken on target DB | UI exists, but SQL uses SQLite `strftime`, incompatible with MySQL/MariaDB |
| Tenant/maintenance reports | Backend route only | Controller methods/routes exist; Vue pages are missing |

## 13. Missing Features

| Requested feature | Existing support | Missing surface / pattern to follow |
|---|---|---|
| Penyewa – CRUD Dokumen | Full table/model/enum/request/controller/service/routes/pages/factory/tests are present in the current dirty tree | Treat as integration/review work, not greenfield. Follow Tenant CRUD + file upload/Storage + permission route pattern; first resolve required `file_path`, authorization, and commit baseline |
| Sewa – Perpanjangan | Full supporting implementation exists in dirty tree | Harden workflow/permissions/location and test against production DB. Follow existing extension transaction + custom action routes + status enum |
| Sewa – Pindah kamar | Full supporting implementation exists in dirty tree | Add domain consistency later: available destination, same property rules, room status updates, collision/active transfer constraints. Follow extension custom-action/status pattern |
| Meter listrik | `meter_readings` table, `MeterReading` model, `ReadingType`, relations, permission seeds | No controller/service/Form Request/route/pages/command. Follow Bill/Inventory CRUD; use transaction and generate bill item/category integration |
| Meter air | Same shared support as electricity | Same missing stack; one resource filtered by `reading_type` is consistent with schema |
| Tunggakan | Bills already contain due date, remaining amount, overdue status; Bill scopes exist | No dedicated controller/route/page, no scheduled overdue updater or late-fee workflow. Follow Bills index/report filter pattern and notification command |
| Peraturan kos | `boarding_rules` table/model, Property relation, seeded permissions | No controller/service/request/route/pages. Follow Announcement CRUD (property target, publish/effective state) |
| Additional reports | Controller/routes for financial, tenants, maintenance; export engine exists | Tenant and maintenance Vue pages missing; payment/profit-loss/inventory are sidebar placeholders. Follow Occupancy/Financial page + `BaseExport`/PDF template, but use DB-portable date grouping and scoped queries |
| Settings beyond roles | `BusinessProfile` table/model; payment methods and expense categories exist; activity log table/model exists | No profile-business, bill-category, activity-log, contract-template, late-fee, or general settings controllers/routes/pages. No contract-template schema. Follow resource service/request/controller/page pattern and permission middleware |

## 14. Error Findings

### Critical

1. **Cross-location and tenant IDOR risk.** Resource queries and `findOrFail` calls do not enforce `user_locations` or tenant ownership. The lone `Room::accessibleBy` scope is unused. Reports and dependent-select endpoints expose global data.
2. **Financial report SQL is database-specific to SQLite.** `strftime(...)` is used in `ReportController`, while the target is MySQL/MariaDB; financial page and financial Excel/PDF exports will fail on the intended database.
3. **Soft-delete schema/model mismatch.** Migrations add soft deletes, but models Property, Building, Floor, RoomType, Facility, Room, BillCategory, Bill, Payment, Expense, MaintenanceRequest, and BoardingRule do not use `SoftDeletes`. Their `delete()` calls will hard-delete rows, contradicting schema/design and potentially activate cascade deletion.
4. **Unprotected settings routes.** Authenticated users can access expense-category and payment-method CRUD routes without Spatie permission middleware. Public registration makes this more serious, even if a new user has no other permissions.

### High

5. **Lifecycle operations are incomplete/non-atomic.** Check-in/out record creation and room status update are not transactional; contract/tenant/reservation statuses are not coordinated. Failures can leave contradictory occupancy state.
6. **Room transfer approval updates only `rental_contracts.room_id`.** It does not validate destination availability/active/property/capacity, update room statuses, or protect against concurrent transfer/occupancy.
7. **Controller/service capability gaps.** Payment verify/reject, expense approve, contract approve, and bill generation have permissions or service methods but no complete route/controller/UI flow.
8. **Report routes render missing components.** `Reports/Tenants.vue` and `Reports/Maintenance.vue` do not exist, causing Inertia component-resolution errors.
9. **Login ignores `is_active`.** Disabled accounts can authenticate; `last_login_at` is never updated.
10. **Public registration remains enabled.** Any visitor can create and auto-login an account. Whether intentional must be decided before production.
11. **File deletion is not rollback-safe.** Tenant-document and room-image files can be deleted before/without a successful database update; deleting room records does not visibly clean all files. Room image deletion query is not constrained to the current room, allowing an submitted image ID from another room to be deleted.

### Medium

12. Tenant document update may assign `file_path = null` when `delete_file` is sent even though the DB column is non-nullable; controller and service both contain file deletion concerns.
13. Check-in/check-out model relationships say `hasOne`, but DB lacks unique constraints on `rental_contract_id`; duplicates are possible. Services also do not persist/check item arrays or validate contract/tenant/room consistency at the domain layer.
14. Bill CRUD loads `billItems`, but BillService only creates/updates the bill header. Meter readings are not converted into bill items. Overdue scope exists but no status scheduler is present.
15. Bill generator loops contracts outside one encompassing transaction and uses `uniqid`; uniqueness is DB-backed but collision/error recovery and partial-run behavior are weak. It also uses only period-start existence despite a fuller unique key.
16. Arbitrary `sort_field` request values are passed directly to `orderBy` in several services without an allowlist. Query bindings mitigate value injection, but identifiers should be restricted to known columns to prevent SQL errors/abuse.
17. Many foreign keys use `cascadeOnDelete` even where historical finance/contracts should usually survive master deletion. Combined with missing model SoftDeletes, a hard delete can erase history.
18. Observer coverage is incomplete and semantic audit actions are missing. User, payment method/category, bill category/items, meter readings, boarding rules, business profile, check items/attachments/images/pivots are not all registered. System/CLI changes are skipped when no authenticated user exists.
19. Sidebar permission implementation is ineffective: permission fields are null, shared prop path does not match, role shape is misread, and page action buttons generally lack permission guards. Backend middleware remains the only protection where present.
20. Dashboard only requires `auth + verified`, not a dashboard permission; other admin routes generally do not require `verified`.
21. Status consistency is only partial: several string statuses/types lack enums/casts, and migrations cannot enforce backed-enum values.
22. `User` lacks `locations` and `tenant` relationships even though UserService/UI expect location-shaped data through manual loading; this increases ad-hoc query patterns.
23. `RoomService` references `RoomStatus::available` with different case from declared `Available`. PHP enum case names are case-sensitive, so the default path can raise an undefined enum case error when no status is supplied.
24. Report PDF uses a generic blank template and only handles occupancy/financial data; unsupported types produce a mostly empty report. Maintenance export is not implemented.
25. No schedule entries were found for bill generation, overdue calculation, or notification generation, so “automatic” commands require external manual scheduling.

### Low / maintainability

26. No literal `TODO` or `FIXME` markers were found; incompleteness is represented mainly by `href: "#"` placeholders and missing layers.
27. UI search sends a request on every keystroke without debounce; filter/sort/page handlers sometimes discard other query filters.
28. Source contains text-encoding artifacts and some untranslated English UI.
29. Tailwind v3 package and v4 Vite plugin coexist; this deserves compatibility verification before frontend upgrades.
30. `Modal.vue` imports unused `ref`/`watch`; `AuthenticatedLayout` imports unused `Modal`; several pages duplicate formatting/status options. These are non-blocking cleanup items, not audit-stage changes.

### Verification notes

- All audited PHP files passed `php -l`.
- Route discovery succeeded and reported 220 non-vendor routes.
- No fresh test suite was executed to honor the no-change/read-only audit boundary. Existing `.phpunit.result.cache` contains prior timing/defect metadata and is not reliable evidence of the current dirty tree's pass/fail state.

## 15. Development Guidelines

### Existing coding pattern to preserve

- English identifiers and route/resource names; Indonesian labels, validation messages, and flash messages.
- Resource-organized Form Requests for store/update; pass only `$request->validated()` plus server-owned audit fields.
- Controller coordinates HTTP/Inertia; service owns queries, storage, calculations, transitions, and transactions.
- Eloquent eager loading plus 15-item pagination for indexes; list filters via explicit `$request->only(...)`.
- Conventional `index/create/store/show/edit/update/destroy`, generic integer IDs, named routes, and custom POST action routes.
- Vue 3 `<script setup>`, page folders mirroring resources, shared layout/Card/DataTable/Form/Modal/Toast/Pagination components, Lucide icons, Tailwind dark mode.
- Redirect after mutation with an Indonesian flash message.

### Required guardrails before feature expansion

1. Establish and commit a known baseline for the currently dirty tenant-document/extension/transfer work; run its tests in an isolated testing database.
2. Define one reusable authorization mechanism for property access and tenant ownership, then apply it to indexes, direct IDs, dropdowns, reports, exports, and JSON endpoints. Add Policies as required by project standards while retaining Spatie action permissions.
3. Reconcile every migration soft-delete column with its model trait and Observer coverage through new corrective work only; never edit historical migrations.
4. Make rental lifecycle state transitions transactional and explicit: reservation → tenant/contract → check-in → extension/transfer → check-out, including room, tenant, contract, bill, and deposit states.
5. Use enum cases consistently (`RoomStatus::Available`, etc.), allowlist sortable columns, validate cross-resource foreign-key ownership, and add DB uniqueness where the domain expects one-to-one behavior.
6. Correct DB-portable reporting for MySQL/MariaDB and test exports separately from SQLite test assumptions.
7. Align route permission names, seeded permissions, sidebar visibility, and page action visibility; frontend hiding is UX only, backend policy/middleware remains authoritative.
8. For file workflows, validate MIME/size, constrain child IDs to their parent, store/delete transaction-aware where possible, and keep required DB columns valid.

### Recommended next development order

1. **Security foundation:** location restriction, tenant self-scope, policy coverage, active-login enforcement, public-registration decision, and permission gaps.
2. **Data integrity foundation:** SoftDeletes mismatches, enum case bug, transactional lifecycle, one-to-one/availability constraints, file ownership.
3. **Stabilize the three dirty-tree modules:** tenant documents, extensions, transfers; commit a reviewed baseline and execute focused tests.
4. **Close existing finance flows:** payment verification/rejection, expense approval, bill generation/items, overdue scheduler and late fees.
5. **Implement meter readings:** shared electricity/water CRUD and billing integration, then arrears view/notifications.
6. **Repair and finish reports:** MySQL-compatible financial query; tenant/maintenance pages; payment, profit/loss, and inventory reports; scoped Excel/PDF.
7. **Settings/optional operations:** boarding rules, business profile, bill categories, activity-log viewer, then contract templates and configurable penalties.
8. **Finalization:** full Pest/PHPUnit suite on isolated MySQL/MariaDB, authorization matrix tests, concurrency/state tests, frontend build, responsive/dark-mode review, and production scheduler/queue setup.

### Stability assessment

- **Most mature structurally:** master-data CRUD, base tenant CRUD, admin layout/components, Spatie role/permission management, dashboard, occupancy report.
- **Functional but not yet production-stable:** tenant documents, contract extensions, room transfers, check-in/out, bills/payments/deposits/expenses, reporting.
- **Schema-only or absent UI:** meter readings, boarding rules, business profile, bill categories, activity logs, arrears, several reports/settings.
- **Primary project risk:** authorization boundary failure across locations/tenants, followed by destructive data behavior caused by SoftDeletes mismatch and incomplete transactional lifecycle logic.
