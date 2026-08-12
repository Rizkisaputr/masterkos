# MasterKos Documentation Review

> Review date: 11 August 2026 (Asia/Jakarta)  
> Sources reviewed: `AGENTS.md`, `MVP.md`, `PLAN.md`, `database-schema.md`, `MASTERKOS_ANALYSIS.md`, and the existing migrations where required for schema comparison. This is a documentation review only. No source code, configuration, dependency, migration, authentication, middleware, permission, or database was changed; this review file is the only created artifact.

## 1. Project Intent

### Initial purpose

MasterKos, referred to as KosManager in the original documents, was intended as a multi-location boarding-house business management system owned by Rizki. It should replace manual operational records with one integrated application covering multiple properties, buildings, floors, rooms, room types, facilities, tenants, rental agreements, finance, operations, and reporting.

The business objective was not merely to provide independent CRUD screens. The documents describe an end-to-end operational workflow:

```text
Prospect
  -> Reservation and down payment
  -> Tenant conversion and rental contract
  -> Room inspection and check-in
  -> Periodic bills, utilities, payments, and late fees
  -> Extension or room transfer
  -> Final bill, deposit settlement, and check-out
```

The multi-location design is fundamental. Owners and central administrators should have broad access, while branch managers and staff should only see assigned properties through `user_locations`. Tenant accounts should only see their own contracts, bills, payments, deposits, announcements, and complaints.

### Scope defined by MVP.md

The MVP was intended to make the system usable for daily boarding-house operations. Its mandatory scope included:

- Breeze authentication, six roles, Spatie permission management, location restrictions, and role-filtered menus.
- Property hierarchy and reusable room/facility master data.
- Prospects, reservations, active tenants, rental contracts, check-in, check-out, and room transfer.
- Automatic and itemized bills, full/partial payments with verification, deposits, expenses, electricity/water readings, and automatic late fees.
- Maintenance, inventory, and targeted announcements.
- A filterable dashboard with occupancy and financial indicators.
- Six basic reports with web, PDF, and Excel output.
- Activity logs, business profile, soft delete/restore, responsive layout, dark mode, and toast notifications.

`MVP.md` placed tenant documents, contract extensions, contract/receipt templates, boarding rules, full profit/loss and cash-flow reports, real-time messaging, import, REST API, payment gateways, and several advanced capabilities in Post-MVP.

There is one planning inconsistency: `PLAN.md` includes Tenant Documents and Contract Extensions in Phase 4 core tenant/rental work and Boarding Rules in Phase 6, while `MVP.md` classifies those features as Post-MVP. Room Transfer is consistently an MVP feature in both documents.

### Implementation plan

`PLAN.md` defines eight phases:

1. Laravel/Breeze/Inertia foundation, packages, admin layout, shared UI, and Spatie roles.
2. Enums, 37 domain migrations, models, factories, and seeders.
3. Master-data CRUD following Controller + Service + Form Request + Policy + four Vue pages.
4. Tenant and rental lifecycle with orchestrated service methods.
5. Finance, automatic itemized billing, verification, and idempotent late fees.
6. Maintenance, attachments, announcements, rules, and inventory.
7. Dashboard and eight web/PDF/Excel reports.
8. Pest coverage, IDOR/permission/security tests, responsive review, and performance/index review.

The plan therefore describes a production-oriented transactional business application. A table or CRUD screen alone was never the intended definition of completion; workflow state changes, authorization, reports, exports, tests, and multi-location isolation were part of the original acceptance criteria.

## 2. Development Rules

### Coding convention

- Use English for identifiers, class/method/variable names, database columns, and routes.
- Use Indonesian for labels, buttons, messages, notifications, and other UI text.
- Follow conventional CRUD route names and `{resource}.{action}` for custom operations.
- Follow `{action} {resource}` permission names, for example `verify payments` and `export reports`.
- Use PHP 8.3+ backed enums for status fields.
- Use `decimal(15,2)` for money; never use floating-point database columns.
- Eager-load relationships, paginate list endpoints at 15–25 records, and avoid N+1 queries.

### Architecture rules

- Keep controllers thin and place business rules in Service classes.
- Use a Form Request for every create/update operation.
- Use Policies together with Spatie permissions; do not hardcode role checks in controllers.
- Wrap multi-table workflows such as reservation → contract → check-in in database transactions.
- Use SoftDeletes on master and transactional data.
- Use an observer or service to log create, update, delete, restore, verify, and reject with actor, module, record, old/new JSON, IP address, and user agent.
- Enforce assigned-property access for branch managers/staff with a reusable/global scope, and enforce tenant ownership.

### Technology decisions

- Laravel 13 on PHP 8.3+, MySQL/MariaDB 11.4.
- Vue 3 Composition API with `<script setup>`, Inertia.js, and Laravel Breeze.
- Tailwind CSS with responsive and dark-mode support.
- Spatie Laravel Permission for authorization.
- Lucide Vue Next for icons; ApexCharts for charts.
- Maatwebsite Excel and DomPDF for exports.
- Pest PHP for testing.
- Reusable Vue components under `resources/js/Components`, pages mirroring route structure under `resources/js/Pages`, and composables under `resources/js/Composables`.

### Change boundaries

- Do not modify `.env` except deliberate local configuration and never commit secrets.
- Explain the impact before changing `config/app.php` or `config/database.php`.
- Change `composer.json` or `package.json` only for genuinely required packages.
- Never rewrite historical migrations; add a new migration for schema changes.
- After future code changes, run the relevant migration/cache-clear, seed, test, and frontend build commands in an appropriate environment.

These rules describe the target standard. The current source follows some of them well, but the presence of a rule or an `[x]` in an early document must not be treated as evidence that it was fully implemented.

## 3. Planned Feature vs Current Implementation

Status terminology:

- **Implemented:** the main stack and user-facing flow exist.
- **Partial:** meaningful files exist, but required workflow, security, reporting, or state behavior is incomplete.
- **Schema only:** database/model support exists without an operational feature surface.
- **Dirty-tree implementation:** present locally but modified/untracked, so not yet a reliable committed baseline.

| Feature | Planned | Current Status | Notes |
|---|---|---|---|
| Dashboard | MVP: property/room/tenant/bill stats, income-expense and occupancy charts, upcoming bills/contracts/complaints, property/date filters | **Implemented, partial against plan** | Dashboard controller/service/page and chart stack exist. Core metrics are present, but planned filter breadth and strict property/tenant scope are not consistently enforced. |
| Penyewa | MVP: prospect tracking, reservation, tenant conversion, active tenant identity data, check-in/out | **Implemented CRUD; lifecycle partial** | Prospect, reservation, tenant, check-in/out full stacks exist. Reservation does not orchestrate room reservation or automatic conversion; check-in/out does not transactionally update all room/contract/tenant/reservation/deposit states. |
| Kamar | MVP: property hierarchy, type/facilities, images, price, capacity, status and condition | **Implemented CRUD** | Full pages/services/models exist with dependent selects and image upload. Location scope is unused; several models lack SoftDeletes despite migration columns; image ownership deletion has risk. |
| Kontrak/Sewa | MVP: automatic/manual contract, activation, lifecycle through check-in/out | **Partial** | Rental contract CRUD exists. Contract approval/activation permission is seeded but no action flow exists; reservation-to-contract automation and transactional status synchronization are missing. |
| Dokumen Penyewa | Post-MVP in MVP.md; Phase 4 in PLAN.md | **Dirty-tree implementation, needs stabilization** | Table existed from initial schema; enum/model/request/controller/service/routes/pages/factory/tests are now present locally. File-path nullability, storage ownership, authorization, and uncommitted status prevent declaring it stable. |
| Perpanjangan Sewa | Post-MVP in MVP.md; Phase 4 simple form in PLAN.md | **Dirty-tree implementation, needs stabilization** | Status enum, migration extension, CRUD, approve/reject/cancel service transactions, pages and tests exist locally. It fits the planned architecture but lacks location/tenant policy enforcement and a committed baseline. |
| Pindah Kamar | MVP and Phase 4 transactional service | **Dirty-tree implementation; domain workflow partial** | CRUD and approve/cancel exist; approval changes contract room. Planned validation and synchronization of old/new room status, destination availability, property/capacity, and transfer concurrency are incomplete. |
| Keuangan | MVP: automatic itemized bills, partial payments, verification, deposits, expenses and late fees | **Partial** | Bills/payments/deposits/expenses have CRUD; bill generator and payment verify/reject services exist. Verification routes/UI, expense approval, bill-item persistence, meter integration, late-fee automation, and scheduled execution are missing. |
| Meter listrik | MVP monthly reading and cost calculation | **Schema/model only** | `meter_readings`, `MeterReading`, `ReadingType::Electricity`, relations and seeded permissions exist. No service/controller/request/route/page or bill-item integration. |
| Meter air | MVP monthly reading and cost calculation | **Schema/model only** | Shares the same table/model with `ReadingType::Water`; the operational stack is absent. |
| Tunggakan | MVP dashboard/report/late-fee behavior; PLAN includes arrears report | **Data support only / missing feature** | Bills have due date, remaining amount, overdue enum and scopes. There is no arrears page/controller/route, scheduled overdue transition, or idempotent late-fee processor. |
| Laporan | MVP six core reports; PLAN eight reports, each web/PDF/Excel | **Partial** | Occupancy and financial pages exist. Tenant/maintenance routes and controller methods point to missing Vue pages. Payment, room, expense, profit/loss, and arrears report surfaces are absent or placeholders. Exports are generic and incomplete; financial queries use SQLite `strftime`, incompatible with target MySQL/MariaDB. |
| Pengaturan | MVP business profile/activity log; master payment methods/categories; Post-MVP templates/accounts/late-fee settings | **Partial / mostly schema only** | Role/permission and user CRUD are implemented. Payment methods and expense categories have CRUD but lack route permission middleware. Business profile, bill categories, activity-log viewer, contract template, account settings, and penalty settings lack full UI/backend stacks. |

### Interpretation of original checklists

The `[x]` marks in `MVP.md` describe intended MVP contents or an optimistic completion snapshot, not the current verified state. Several marked-complete capabilities are demonstrably absent or incomplete: property isolation, menu filtering, automatic reservation/contract/check-in flow, payment verification UI, meter readings, late fees, most reports, business profile, restore UI, and semantic activity logging. Future planning should use the source audit status rather than the old checkmarks.

## 4. Database Documentation Comparison

### Table coverage

All 37 domain tables listed in `PLAN.md` and documented in `database-schema.md` have corresponding migrations:

- Property/room: `properties`, `buildings`, `floors`, `room_types`, `facilities`, `room_type_facilities`, `rooms`, `room_facilities`, `room_images`.
- Tenant/rental: `prospective_tenants`, `reservations`, `tenants`, `tenant_documents`, `rental_contracts`, `contract_extensions`, `room_transfers`, `check_ins`, `check_in_items`, `check_outs`, `check_out_items`.
- Finance: `bill_categories`, `bills`, `bill_items`, `payment_methods`, `payments`, `deposits`, `meter_readings`, `expense_categories`, `expenses`.
- Operations/settings/audit: `inventories`, `maintenance_requests`, `maintenance_attachments`, `announcements`, `boarding_rules`, `business_profiles`, `user_locations`, `activity_logs`.

No documented domain table is wholly missing from migrations. Additional framework/package tables correctly exist outside the domain-schema list: users/password reset/sessions, cache/locks, jobs/batches/failures, five Spatie tables, and notifications. The base `users` table is extended with phone, avatar, active state, last login, and soft delete.

### Major structural differences

| Area | `database-schema.md` | Existing migrations | Review |
|---|---|---|---|
| Status/type columns | Described mostly as native database `enum(...)` | Implemented as `string`/varchar columns with defaults | Application enums/casts provide some safety, but DB-level value enforcement differs from documentation. Several status strings have no backed enum/cast. |
| Contract extensions | Base dates/prices/duration/notes/creator only | Later migration adds `status`, nullable `updated_by`, and soft delete | Intentional workflow evolution beyond the original schema; documentation is stale. |
| Room transfers | Base transfer/cost/reason/creator only | Later migration adds `status`, approver, approval timestamp, updater, and soft delete | Intentional workflow/audit evolution beyond the original schema; documentation is stale. |
| Prospective tenants | No `source` column; includes `lead_source` | Migration includes both `source` and `lead_source` | Duplicate/ambiguous source semantics; model fillable uses `lead_source` but not `source`. |
| String lengths | Commonly code 20/30, names 255, phone 20 | Often code 50, several names 100, phone 30, postal code 20 | Mostly non-breaking implementation divergence, but documentation cannot be used to generate exact validation/schema assumptions. |
| Foreign-key delete behavior | Often unspecified or selective cascade | Many core relationships use `cascadeOnDelete`; optional links often `nullOnDelete` | Migration behavior is more destructive than the conceptual history-retention intent, especially combined with model SoftDeletes mismatches. |
| Check-in/check-out cardinality | Conceptually one lifecycle record per contract | No unique index on `rental_contract_id` | Model `hasOne` intent is not enforced by DB; duplicates remain possible. |
| Soft delete | Documented for master/transaction tables | Columns generally exist as planned | Multiple models do not use the trait, so runtime behavior does not match the schema/documentation even though columns exist. |
| Notifications | Not in original domain schema | Laravel notifications table added | Reasonable later infrastructure addition. |

### Index comparison

The migration set contains the strongest uniqueness constraints on floor number, room codes/number placement, room-type facilities, bill periods, meter periods, user locations, and natural transaction numbers. However, several indexes explicitly documented in `database-schema.md` are absent as standalone migration indexes:

- `properties(city)` and `properties(is_active)`.
- `rooms(status)`.
- `reservations(room_id, status)`.
- `rental_contracts(room_id, start_date, end_date, status)` or the shorter summary variant.
- `bills(status)`.

Foreign-key columns normally receive indexes through Laravel/MySQL behavior, but this does not replace the documented composite/filter indexes. The schema summary also contains a naming inconsistency for bill periods (`period_start/period_end` in one place versus actual `billing_period_start/billing_period_end`). Migrations use the latter and add a correctly named composite unique constraint.

### Column and lifecycle observations

- Money precision follows the plan well: core monetary values are `decimal(15,2)`; meter quantities/rates use `decimal(10,2)`.
- Timestamps and nullable rules are broadly aligned.
- Optional relations are often improved with `nullOnDelete`, such as reservation, room type, room, tenant, approver, and assignee references.
- The documented schema has tables for several unimplemented features. Database readiness therefore overstates application readiness: `meter_readings`, `boarding_rules`, `business_profiles`, `bill_categories`, `activity_logs`, and maintenance attachments lack complete feature surfaces.
- Existing migrations should remain immutable per AGENTS.md. Any future reconciliation must use new migrations after a deliberate source-of-truth decision; documentation should then be updated to reflect actual schema.

## 5. Architecture Consistency

| Concern | Initial documentation | Current implementation | Assessment |
|---|---|---|---|
| Laravel architecture | Laravel 13, MVC, thin controllers, services, Form Requests, policies | Laravel 13.20; MVC + services + 54 Form Requests; no repository; no Policies | **Mostly aligned structurally, materially incomplete in authorization.** Controllers are usually thin, though reports and dropdown data query models directly. |
| Vue/Inertia | Vue 3 `<script setup>`, Inertia, reusable components, mirrored pages, Tailwind/dark mode | Matches strongly: Inertia root, layouts, shared table/form/modal/toast components and resource pages | **Aligned.** Missing Breadcrumb/composables, some English text/encoding artifacts, and permission-aware UI. |
| Service pattern | Business workflows and multi-table transactions in services | 26 services exist and CRUD delegation is consistent | **Partially aligned.** Complex rental lifecycle is split into shallow CRUD methods; check-in/out and base reservation/contract flows are not atomic/orchestrated as planned. |
| Repository pattern | Not required | None | **Consistent.** Services directly use Eloquent as intended by the practical codebase. |
| Permission | Policy + Spatie, granular route/action checks, location scope, tenant ownership, filtered menu | Spatie and route permissions exist; no Policies; unprotected settings routes; unused location scope; tenant ownership missing; sidebar permission data/path broken | **Not aligned with the most important security requirements.** |
| Soft delete | All master/transaction data uses SoftDeletes | Migration columns exist broadly, but 12 documented master/transaction models lack the trait | **Schema aligned, runtime inconsistent.** |
| Enums | Backed enums for all statuses | 19 enums exist, including three later workflow/document enums | **Good coverage but incomplete.** Expense/inventory and several item/type fields remain strings; one service uses incorrect enum case capitalization. |
| Activity log | Semantic create/update/delete/restore/verify/reject logging | Generic observer for 22 selected models; authenticated actions only; custom actions appear as updates | **Partial.** Data shape matches, coverage and action semantics do not. |
| Queue/scheduling | Automatic billing and reminders scheduled daily | Command and queue tables exist; no application Jobs and no schedule entries | **Partial infrastructure, missing automatic operation.** |
| Testing | Pest and security/lifecycle test matrix | PHPUnit-style feature tests exist; no dedicated permission/location/IDOR suite; current dirty tree not freshly tested in this review | **Partial and not sufficient evidence of production readiness.** |

### Technology deviations

- The installed icon dependency is `@lucide/vue`, while documents specify `lucide-vue-next`.
- Planned `@vueuse/core` and `lodash-es` are not installed; this is not itself a defect because the current implementation does not require them.
- The plan expected a `Breadcrumb.vue`; it is absent. It expected composables, but no `resources/js/Composables` directory exists.
- The target is MySQL/MariaDB, but financial report SQL uses SQLite `strftime`, a direct inconsistency with the documented technology decision.
- Sanctum is installed although no API route or token flow exists; the REST API was Post-MVP.
- The test dependency/run style is PHPUnit rather than the documented Pest-oriented convention.

Overall, the application skeleton follows the planned stack and visual/component architecture well. The largest inconsistencies are not stylistic: they are authorization scope, lifecycle transactions, database portability, and the gap between schema/CRUD presence and complete business behavior.

## 6. OpenCode Previous Work Impact

The current Git working tree shows TenantDocument, ContractExtension, and RoomTransfer-related files as modified or untracked. This indicates active previous work rather than a clean, released feature baseline. The review must therefore assess their architectural fit separately from their completion status.

### TenantDocument

- **Fit with MVP/PLAN:** Classified Post-MVP by `MVP.md`, but explicitly included in Phase 4 by `PLAN.md`; supported from the start by `tenant_documents` schema.
- **Architecture fit:** Uses a backed `DocumentType`, SoftDeletes model, Store/Update Form Requests, service, controller, standard resource routes, four Vue pages, factory, and feature tests. This closely matches the project's normal resource pattern.
- **Impact:** Positive domain extension with low architectural disruption. It adds file-storage lifecycle concerns not fully resolved by generic CRUD.
- **Open concerns:** File authorization and tenant/location scope are absent; deletion responsibilities are split; update may set a required `file_path` to null; physical file deletion is not transactionally coordinated; current files are not committed.

### ContractExtension

- **Fit with MVP/PLAN:** Post-MVP in `MVP.md`, explicitly planned in Phase 4 as a simple form. The base table was part of the original 37-table schema.
- **Architecture fit:** Adds a status enum and a corrective migration instead of rewriting the original migration, which follows AGENTS.md. Controller delegates to a transactional service; custom approve/reject/cancel routes follow naming and permission conventions; Vue resource pages and tests exist.
- **Impact:** It evolves the original passive history table into an auditable approval workflow by adding status/updater/soft-delete fields. This is a reasonable enhancement but makes `database-schema.md` obsolete for this table.
- **Open concerns:** No Policy/location scope; approval changes contract dates/pricing/status but does not clearly reconcile billing schedules; concurrency/overlap protection relies on application queries; dirty-tree state means it should be reviewed and committed as one coherent unit before further features.

### RoomTransfer

- **Fit with MVP/PLAN:** Explicit MVP functionality and Phase 4 business logic. The original plan required target-room validation, both-room status changes, history, and a transaction.
- **Architecture fit:** Adds enum, audit/approval fields through a new migration, service transaction, Form Requests, controller, custom permission routes, pages, factory, and tests. Its shape follows the current service/resource pattern.
- **Impact:** It provides the missing user-facing workflow and history record but implements only part of the planned domain transition.
- **Open concerns:** Approval updates only the contract's room. It does not prove destination availability, same-location hierarchy, capacity, date conflicts, or active-contract consistency; it does not free/occupy the two rooms; status transition options are incomplete; location/tenant policy is absent. These are core correctness issues rather than refactoring preferences.

### Overall assessment of previous work

The OpenCode-era changes are directionally consistent with the existing architecture and mostly respect naming, Form Request, Service, enum, migration, route, Vue-page, and test patterns. They should not be discarded or rewritten wholesale. They also should not be treated as complete merely because all layers exist. Their primary debt comes from inheriting the application's broader missing authorization boundary and from implementing workflow records without all required cross-entity invariants.

## 7. Recommendation

### Preserve

- Laravel 13 + Vue 3 + Inertia monolith and the existing Controller → Service → Eloquent flow.
- Resource folder/naming conventions, Form Requests, route names, Spatie permission vocabulary, Indonesian UI, reusable Vue components, Lucide icons, Tailwind dark mode, paginator shape, and flash/toast pattern.
- The existing 37-table domain model as a strong conceptual foundation.
- Backed enums, decimal money fields, eager-loading habits, and transactions already present in finance/extension/transfer services.
- The three OpenCode-era modules as work to stabilize, not rebuild from scratch.
- The rule that historical migrations remain untouched; future schema corrections must be new migrations.

### Improve before adding broad new scope

1. Establish a clean, reviewed Git baseline for TenantDocument, ContractExtension, and RoomTransfer. Separate what is implemented from what is verified.
2. Make the source audit—not old `[x]` marks—the current delivery baseline. Update planning/status documentation after decisions are approved.
3. Implement one authoritative location and tenant-ownership access pattern across list queries, direct IDs, dropdown endpoints, reports, exports, and mutations. Add Policies as originally required, with Spatie permissions for action capability.
4. Reconcile runtime SoftDeletes with migration intent and expand semantic activity logging through deliberate follow-up work.
5. Complete transactional lifecycle invariants before expanding features: reservation, contract approval, check-in/out, extension billing effects, transfer room states, final bills, deposits, and tenant states.
6. Complete existing finance workflows before creating new reporting/settings modules: payment verification/rejection, expense approval, itemized bills, meter integration, arrears and late-fee scheduling.
7. Make reports compatible with MySQL/MariaDB and ensure every declared route has a real page and every promised export has supported data.
8. Add focused tests for IDOR, property scope, tenant self-access, inactive login, permission denial, lifecycle transitions, duplicate/concurrent operations, uploads, and MySQL-specific reports.
9. Reconcile `database-schema.md` with actual migrations, especially string-vs-enum decisions, added workflow columns, index reality, delete rules, and lengths. Treat migrations/database inspection as the operational source of truth until documentation is updated.

### Do not do

- Do not begin a large refactor, repository rewrite, SPA framework replacement, or architecture migration. The existing stack is coherent enough to continue.
- Do not rewrite original migrations or collapse corrective migrations into history.
- Do not add packages merely because they appeared in `PLAN.md`; install only when an implemented requirement needs them.
- Do not implement meter, reports, settings, or optional modules by copying current authorization gaps.
- Do not rely on sidebar hiding as security; frontend visibility is only UX, while policies/scopes/middleware must enforce access.
- Do not mark a feature complete from table/model/controller/page existence alone. Completion must include business transitions, authorization, validation, error behavior, tests, and database compatibility.
- Do not discard the OpenCode changes without first preserving and reviewing them; also do not merge them as “done” until their domain and security gaps are addressed.
- Do not use the stale MVP checkboxes as release evidence.

### Recommended documentation baseline

Use the documents in this order of authority for future development decisions:

1. Actual migrations and current source for factual present-state behavior.
2. `MASTERKOS_ANALYSIS.md` and this review for known gaps and current status.
3. `AGENTS.md` for mandatory engineering rules and technology boundaries.
4. `PLAN.md` for intended sequencing and acceptance behavior.
5. `MVP.md` for product priority, after its outdated completion marks are re-baselined.
6. `database-schema.md` for conceptual relationships, with exact types/indexes checked against migrations until the document is synchronized.

The recommended next phase is stabilization, not new feature expansion: secure location/tenant boundaries, restore data/lifecycle consistency, finalize the three in-progress modules, and only then continue finance, meters, reports, and settings in that order.
