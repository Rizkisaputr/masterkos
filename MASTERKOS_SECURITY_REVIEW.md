# MasterKos Security Review

> Review date: 11 August 2026 (Asia/Jakarta)  
> Scope: static, read-only audit of authentication, roles/permissions, location ownership, tenant/contract/room access, and file/document access. No code, configuration, middleware, permission, migration, dependency, or database was changed. This review file is the only created artifact.

## Current Security Model

### Authentication

MasterKos uses Laravel's `web` guard with the Eloquent User provider and session authentication. Sessions default to the database driver with a 120-minute lifetime, JSON serialization, HTTP-only cookies, and SameSite `lax`. Secure-cookie behavior is controlled by environment configuration.

The Breeze authentication flow provides:

- Login with email/password through `Auth::attempt`.
- Five-attempt rate limiting keyed by normalized email and IP address.
- Session ID regeneration after successful login.
- Logout with guard logout, session invalidation, and CSRF-token regeneration.
- Password reset with a 60-minute token and request throttle.
- Password confirmation and email-verification routes.
- Hashed password cast on User; registration and UserService also explicitly hash passwords.
- Soft-deleted users are excluded by the normal Eloquent provider behavior.

Dashboard uses `auth + verified`, while most application resources use only `auth` plus resource permission middleware. Public registration is enabled and newly registered users are immediately logged in without a role.

### Role and permission

Spatie Laravel Permission is the main capability system. Middleware aliases for `role`, `permission`, and `role_or_permission` are registered. The seeded roles are:

- `superadmin` and `owner`: all seeded permissions.
- `admin`: broad management and user/role permissions.
- `branch_manager`: operational permissions intended to be limited to assigned properties.
- `staff`: mainly view and limited operational permissions.
- `tenant`: view own rental/financial information and create maintenance requests by product intent.

Most CRUD routes use action permissions such as `view rooms`, `create contracts`, and `delete tenants`. Custom extension, transfer, and deposit actions use explicit permissions. Report routes use view/export permissions.

This layer answers **what action a user may perform in general**. It does not currently answer **which record the user may perform it on**.

### Location ownership

The database has `user_locations(user_id, property_id)` with a unique pair. UserService attempts to maintain assignments. Room has a local `scopeAccessibleBy($user)` that filters `property_id` through `user_locations`.

However:

- User has no `locations()` relationship even though UserService calls `with('locations.property')` and `$user->locations()`.
- No Property-access global scope exists.
- No shared `wherePropertyAccessibleBy` scope/trait/service exists.
- The Room scope is not called by RoomService or controllers.
- Other property-linked models have no equivalent applied scope.

The schema therefore models ownership, but runtime query enforcement is effectively absent.

### Tenant, contract, and room access

Tenant has an optional `user_id` and relationships to contracts, bills, payments, deposits, documents, maintenance, meter readings, transfers, and check-in/out records. RentalContract directly has `tenant_id`, `property_id`, and `room_id`. Room directly has `property_id`.

Current services generally start with an unscoped `Model::query()` and retrieve individual records with global `findOrFail(id)`. Form Requests return true, and there are no Policies. Consequently:

- Staff/branch managers with an action permission can address records outside assigned locations.
- Tenant-role users with `view tenants`, `view contracts`, `view bills`, `view payments`, and `view deposits` can potentially enumerate or directly request other tenants' data.
- Dropdown queries expose global tenants, contracts, rooms, properties, buildings, floors, and staff.
- Reports and exports aggregate all properties.

### File and document access

Room images are deliberately stored on the public disk. Tenant documents are also stored on the public disk and accessed as `/storage/{file_path}`. The configured public disk maps `storage/app/public` to the public `/storage` link.

Other models contain paths for identity images, tenant photos, vehicle images, contract files, payment proofs, expense receipts, property covers, inventory images, maintenance attachments, and meter images. Validation exists for some files, but secure delivery/storage is not consistently implemented.

Tenant documents are the clearest current exposure: KTP, NPWP, family card, bank statement, salary slip, and similar documents can be downloaded as static public files without passing authentication, permission middleware, Policy, or tenant/location ownership checks.

## Security Gap

### Summary risk rating

| Area | Current control | Primary gap | Risk |
|---|---|---|---|
| Authentication | Breeze session auth, hashing, throttling | inactive users accepted; public registration; inconsistent verified requirement | High |
| Capability permission | Spatie route middleware | several routes missing permission; mutable privilege hierarchy | High |
| Record authorization | None | no Policies; global `findOrFail` | Critical |
| Location ownership | Schema + unused Room scope | no enforced query boundary | Critical |
| Tenant isolation | Optional User–Tenant link only | tenant can reach global resource routes | Critical |
| Contract/room access | Generic action permission | no ownership/property validation | Critical |
| Documents/files | Public static URLs | bypasses all application authorization | Critical |

### 1. User authentication gaps

1. **Inactive users can log in.** Login attempts only email/password and never requires `is_active = true` or rejects a disabled user after authentication.
2. **`last_login_at` is never updated.** The column and cast exist, but successful login does not record it. This weakens incident review and inactive-account monitoring.
3. **Public registration is enabled despite the application being an internal business system.** A visitor can create and auto-login an account. The user receives no role, but auth-only routes still become reachable.
4. **Publicly registered roleless users can mutate unprotected settings.** `expense-categories` and `payment-methods` are plain authenticated resource routes without permission middleware. This is a direct authorization vulnerability.
5. **Email verification is inconsistent.** Only dashboard requires `verified`; resource routes require `auth` and permission. For seeded users this may be operationally acceptable, but it is not a coherent verification policy.
6. **Production cookie guarantees are environment-dependent.** HTTP-only and SameSite are safe defaults, but `SESSION_SECURE_COOKIE` must be true under HTTPS. Session payload encryption defaults false; for server-side database sessions this is not automatically a flaw, but database access exposes session metadata/payload and should be included in infrastructure hardening.
7. **Authentication tests omit inactive-user rejection and public-registration policy.** Existing tests confirm the current permissive registration and normal login behavior.

### 2. Role and permission gaps

1. **There are no Policies.** `app/Policies` is absent and there are no Gate/authorize calls. This conflicts with AGENTS.md and leaves record-level decisions unimplemented.
2. **Middleware is necessary but insufficient.** `permission:view contracts` proves a general capability; it does not prove that contract ID 42 belongs to an assigned property or the current tenant.
3. **Some routes lack permission middleware:** expense-category CRUD, payment-method CRUD, notification routes, and dynamic building/floor JSON endpoints. Notification queries are user-owned internally, but the seeded `view notifications` permission is unused.
4. **Several seeded custom permissions have no action route:** payment verification, expense approval, contract approval, and bill generation. This creates a misleading authorization matrix.
5. **Sidebar authorization is ineffective.** Every navigation entry has `permission: null`. It also reads a permission prop path inconsistent with the server's `auth.user.all_permissions`. All authenticated users see admin menus, including links they cannot execute.
6. **Page action buttons generally do not check permissions.** Backend middleware may return 403, but unauthorized controls are exposed and encourage probing.
7. **Privilege hierarchy is not protected.** Admin is seeded with create/edit/delete users and roles. User requests accept any existing role name, and RoleService allows editing/renaming/syncing the superadmin role; only deletion by the literal name `superadmin` is blocked. An admin with those routes can potentially grant stronger permissions or assign a stronger role, depending on current permission state.
8. **System roles are mutable and name-based protection is fragile.** Renaming `superadmin` removes the only deletion guard. There is no protected-role policy or “cannot manage equal/higher privilege” rule.
9. **Seeder reruns use `givePermissionTo`, not a strict role reconciliation.** Removed permissions may remain on existing roles unless explicitly revoked/synchronized, making the documented role matrix drift from the database.
10. **No authorization regression tests exist.** No dedicated 403, role matrix, privilege escalation, or protected-role tests were found.

### 3. Location ownership gaps

1. **`user_locations` is never applied to ordinary queries.** Properties, buildings, floors, rooms, prospects, reservations, tenants, contracts, bills, payments, deposits, expenses, inventory, maintenance, announcements, transfers, extensions, reports, and exports are queried globally.
2. **Room's local scope is unused and incomplete.** It always restricts to assigned locations, with no owner/superadmin/admin bypass semantics. If called blindly it could hide all rooms from central roles without assignments.
3. **User's missing `locations()` relationship breaks the intended assignment service.** UserService loads and deletes this relationship, so user-management location behavior can fail at runtime.
4. **Dynamic selects leak global location hierarchy.** Authenticated `/api/buildings/by-property/{id}` and `/api/floors/by-building/{id}` routes have neither permission nor assignment checks.
5. **Create/update validation uses global `exists` rules.** A branch user assigned to property A can submit valid IDs from property B. UI filtering alone would not prevent forged requests.
6. **Nested hierarchy consistency is not checked.** A submitted room/building/floor/property combination can reference individually valid records from different hierarchies unless each feature adds its own validation.
7. **Dashboard, notifications to admins, and reports do not consistently respect branch assignments.** A branch-scoped report could expose totals even when detail screens are later filtered.

### 4. Tenant data access gaps

1. **Tenant role permissions are global in effect.** The tenant role receives general `view tenants`, `view contracts`, `view bills`, `view payments`, `view deposits`, `view properties`, and `view rooms`; services do not limit these to `tenant.user_id = auth.id`.
2. **User has no `tenant()` relationship.** Although Tenant belongs to User, authorization code lacks a canonical `user->tenant` path for ownership decisions.
3. **Tenant detail exposes high-sensitivity PII.** Identity number, address, emergency contacts, documents, and rental history are returned through globally scoped `findOrFail` when the user has `view tenants`.
4. **Tenant dropdowns are global.** Bills, payments, deposits, maintenance, documents, transfers, contracts, and other forms expose all tenants to permitted branch/staff users.
5. **Form Request authorization is unconditional.** Requests validate shape and existence, not whether the actor may access the referenced tenant.
6. **Related records can be mixed.** Tenant, contract, bill, room, and property IDs are often validated independently; a caller can submit cross-tenant or cross-property combinations.

### 5. Rental contract access gaps

1. RentalContractService list, detail, update, delete, and active dropdown queries are global.
2. Contract Extension and Room Transfer inherit the same global contract access.
3. Tenant users can request another tenant's contract by ID because no Policy checks `contract.tenant.user_id`.
4. Branch users can request contracts outside assigned properties because no scope checks `contract.property_id`.
5. Contract file access has no established authorized download pattern. Validation accepts a PDF path field, but any eventual public URL would repeat the tenant-document vulnerability.
6. Contract mutations do not systematically validate that submitted tenant, room, reservation, and property belong together and are visible to the actor.

### 6. Room access gaps

1. RoomService does not call the existing `accessibleBy` scope for lists, detail, mutation, or dropdown helpers.
2. Direct room access uses global `findOrFail`; knowing an ID bypasses intended location restrictions.
3. `getActiveList`, building/floor helpers, and transfer dropdowns expose rooms from all locations.
4. Room image deletion accepts image IDs without constraining them to the current room, enabling a permitted room editor to delete an image belonging to another room by submitting its ID.
5. Tenant role receives `view rooms`; the intended visibility is undefined. If tenants should see only their occupied room, current access is too broad. If available rooms are meant to be public/catalog data, sensitive room relations must still not be loaded.
6. Property/building/floor/room consistency is not enforced centrally, so cross-location foreign IDs can be combined in forged requests.

### 7. File and document access gaps

1. **Tenant documents are public static assets.** Authentication and authorization are bypassed completely.
2. Tenant Document validation uses `file|max` without a MIME/extension allowlist, allowing arbitrary content on a public origin.
3. Physical deletion occurs before/alongside soft deletion, so restore cannot restore the file. Replacement deletes the old file before the new storage and database update are safely complete.
4. Room image child IDs are not parent-scoped during deletion.
5. Sensitive file categories lack a documented classification. Identity documents, contract PDFs, payment proofs, receipts, maintenance evidence, and meter photos should not automatically share the same public policy as property covers and room marketing images.
6. File paths are exposed directly in Inertia props and rendered in URLs. Predictable directory names and long-lived URLs increase disclosure impact.
7. There is no authorized download controller using a private disk, no ownership Policy, no signed short-lived URL policy, and no access audit for downloads.
8. Antivirus/content scanning is absent. This may be an operational hardening item rather than an MVP blocker, but arbitrary document upload makes it relevant.

## Recommended Architecture

### Security layers

The recommended design fits the existing Controller → Service → Eloquent architecture and keeps responsibilities distinct:

```text
Request
  -> auth / verified middleware                     identity/session
  -> Spatie permission middleware                  general capability
  -> Form Request                                  input shape + authorized FK rules
  -> Policy                                        may actor act on this record?
  -> Service with actor-aware scoped query         which records are visible?
  -> transaction/domain validation                 consistent state changes
  -> private file response where applicable        protected content delivery
```

Spatie permissions and Policies are complementary:

- Spatie answers: “May this user generally edit contracts?”
- The Policy answers: “May this user edit this particular contract?”
- The query scope answers: “Which contracts should appear in lists/dropdowns/reports?”

### Where location filtering should live

Use **explicit reusable local scopes at the Eloquent/query boundary, invoked by Services**, supported by Policies for individual records. This is safer for the current application than a blanket global scope.

Recommended pattern:

1. Give User canonical `locations()` and `tenant()` relationships plus clear helpers for central-access roles.
2. Define one reusable access component—such as a model concern/local scope or dedicated `PropertyAccessService`—that knows the actor's accessible property IDs.
3. Add `scopeAccessibleBy(User $user)` or the documented `scopeWherePropertyAccessibleBy(User $user)` to directly property-owned models.
4. For indirect models, scope through relationships:
   - Building → `property_id`.
   - Floor → `building.property_id`.
   - Tenant → contracts/reservations associated with accessible properties, with a carefully defined rule for tenants without contracts.
   - Payment → bill/property or tenant ownership.
   - TenantDocument → tenant → contract/property or own tenant user.
   - ContractExtension/RoomTransfer → rentalContract.property_id.
5. Every Service list, lookup, dropdown, report, export, update, delete, and custom action accepts the authenticated actor and begins from the accessible query.
6. Individual Policies use the same access component to avoid duplicating role/location logic.
7. Form Requests constrain foreign IDs using `Rule::exists()->where(...)` or post-validation domain checks against the actor's accessible query. Never rely on frontend dropdown filtering.

### Why not make location filtering only middleware or only a global scope?

- Route middleware has no record context for arbitrary IDs and cannot safely filter query collections.
- A blanket global scope can accidentally affect CLI billing, queues, seeders, owner/admin views, internal relationships, and maintenance scripts where no authenticated request exists.
- Explicit service-level scopes make background/system context deliberate and testable, while Policies protect direct model operations.
- A global scope could be introduced later only if its bypass/system semantics are rigorously designed. It is not the best first repair for this codebase.

### Recommended access matrix

| Actor | Data boundary |
|---|---|
| Superadmin / Owner | All properties and records; protected system-role rules still apply |
| Admin | Define explicitly: all properties or assigned properties; do not infer ambiguously |
| Branch Manager / Staff | Only records whose property is in `user_locations` |
| Tenant | Only Tenant where `tenants.user_id = user.id` and its contracts, bills, payments, deposits, documents, maintenance, announcements, and occupied room as product policy defines |
| System command / queue | Explicit system context; no implicit `auth()` dependency; operate on intended full or parameterized scope |

### Policy design

Create Policies for at least Property, Building, Floor, Room, Tenant, TenantDocument, RentalContract, ContractExtension, RoomTransfer, Bill, Payment, Deposit, Expense, MaintenanceRequest, Inventory, Announcement, User, Role, and protected files.

Policy methods should map to `viewAny`, `view`, `create`, `update`, `delete`, `restore`, and domain actions such as `approve`, `verify`, `refund`, `download`, `reject`, and `cancel`. They should combine permission checks with the shared location/ownership resolver. Avoid hardcoded role checks in controllers; a central-access rule can be encapsulated in the Policy/access service.

### Authentication hardening

- Decide whether public registration is a real product requirement. For an internal management application, default to administrator-created accounts or a controlled invitation flow.
- Require `is_active` during authentication and invalidate existing sessions when an account is disabled if operationally required.
- Update `last_login_at` after a successful login.
- Apply `verified` consistently according to policy rather than dashboard-only.
- Require password confirmation for high-risk operations such as changing privileged roles, deleting an account with business ownership, or exporting highly sensitive data where appropriate.
- In production, require HTTPS and secure cookies; confirm proxy trust and APP_URL configuration.

### Role hierarchy hardening

- Treat seeded system roles as protected identifiers or immutable records.
- Only owner/superadmin should manage roles/users at equal or higher privilege; prevent self-promotion, self-deactivation, deletion of the last owner/superadmin, and assignment of roles the actor cannot manage.
- Prefer strict `syncPermissions` behavior when reconciling seeded role definitions, with change review and tests.
- Use frontend permission checks for UX, but never as the enforcement layer.

### Secure file architecture

Classify files:

- **Public:** property cover and room marketing images, after image-only validation.
- **Private:** identity documents, tenant documents, rental contracts, payment proofs, expense receipts, maintenance evidence tied to tenant/room, and meter evidence unless explicitly public.

Private-file pattern:

1. Store on the private/local disk with randomized generated paths; do not expose raw storage links.
2. Add named download/preview routes protected by auth, permission, Policy, tenant/location ownership, and optional signed expiry.
3. Stream/download through Laravel with safe content headers and a user-friendly filename.
4. Validate MIME, extension, and size; optionally scan uploads before making them available.
5. Keep database and storage lifecycle coordinated. Define restore and retention rules before deleting physical files.
6. Log sensitive downloads and destructive file operations.

## File yang Kemungkinan Perlu Diperbaiki

This is an impact map, not an instruction to modify all files at once.

### Authentication and session boundary

- `app/Http/Requests/Auth/LoginRequest.php` — active-account condition.
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — last-login tracking and post-login policy.
- `app/Http/Controllers/Auth/RegisteredUserController.php`, `routes/auth.php` — registration/invitation decision.
- `routes/web.php` — consistent verified/permission middleware and protected download routes.
- `config/session.php` and deployment environment — production cookie/HTTPS review; change only after impact approval.

### User, role, and permission boundary

- `app/Models/User.php` — `locations()` and `tenant()` relationships and access helpers.
- `app/Models/UserLocation.php` — existing assignment relationship remains the base.
- `app/Services/UserService.php`, `UserController`, Store/UpdateUserRequest — scoped assignment, role hierarchy, self/last-admin protection.
- `app/Services/RoleService.php`, RoleController, Store/UpdateRoleRequest — protected roles and manageable-permission boundary.
- `database/seeders/RolePermissionSeeder.php` — authoritative role reconciliation and reviewed matrix.
- `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/Components/Sidebar.vue`, resource pages — correct shared permission shape and UX visibility.
- New `app/Policies/*` plus policy registration/discovery as required by Laravel 13.

### Location-aware models and services

- Models with direct `property_id`: Property, Building, Room, ProspectiveTenant, Reservation, RentalContract, Bill, MeterReading, Expense, Inventory, MaintenanceRequest, Announcement, BoardingRule.
- Indirect models: Floor, Tenant, TenantDocument, Payment, Deposit, CheckIn, CheckOut, ContractExtension, RoomTransfer, attachments/items.
- All corresponding services, particularly PropertyService, BuildingService, FloorService, RoomService, TenantService, TenantDocumentService, RentalContractService, ContractExtensionService, RoomTransferService, BillService, PaymentService, DepositService, ExpenseService, InventoryService, MaintenanceRequestService, AnnouncementService, and DashboardService.
- `ReportController` and export paths, because direct aggregate queries bypass services.
- Admin controllers with direct dropdown queries: Bill, Payment, Deposit, Expense, MaintenanceRequest, Inventory, Floor, Announcement, Room, Reservation, Contract, Extension, Transfer, and User controllers.
- Dynamic building/floor routes in `routes/web.php`.

### Tenant, contract, and room authorization

- `app/Models/Tenant.php`, `RentalContract.php`, `Room.php` and their Policies/scopes.
- Tenant, RentalContract, Room controllers/services and every related transaction service.
- All related Form Requests so foreign IDs must be accessible and mutually consistent.
- Tenant-facing routes/pages, potentially separated from admin resource routes if their response shape and allowed actions differ substantially.

### File security

- `app/Http/Controllers/Admin/TenantDocumentController.php`.
- `app/Services/TenantDocumentService.php`.
- Store/UpdateTenantDocumentRequest.
- `resources/js/Pages/Tenants/Documents/*` and `resources/js/Pages/Tenants/Show.vue`.
- RoomService image deletion ownership check.
- Tenant, RentalContract, Payment, Expense, Maintenance, Meter, Inventory, Property upload/download flows as they become operational.
- `config/filesystems.php` only if a deliberate disk policy change is required; the existing private local disk can already support protected files.

### Tests

- New authorization tests by role and property assignment.
- Tenant self-only tests for every granted resource.
- Direct-ID IDOR tests for view/edit/delete/custom actions.
- Dropdown/report/export scope tests.
- Public/private file and unauthorized download tests.
- Inactive login, registration policy, protected-role, self-promotion, and last-superadmin tests.

## Urutan Implementasi

### Phase 1 — Stop immediate exposure

1. Decide and enforce public-registration policy.
2. Add permission middleware to expense-category and payment-method routes and review all auth-only endpoints.
3. Prevent inactive login and record successful login time.
4. Move sensitive tenant documents behind authenticated, authorized private download; restrict upload types.
5. Add focused regression tests for these immediate issues.

### Phase 2 — Establish one authorization foundation

1. Add canonical User–locations and User–tenant relationships.
2. Define the central-role and accessible-property rules explicitly.
3. Implement the reusable actor-aware property-access query mechanism.
4. Introduce Policies and a common test matrix.
5. Correct Inertia permission sharing/Sidebar usage for UX after backend enforcement exists.

### Phase 3 — Protect core records

1. Property/building/floor/room lists, IDs, mutations, and dependent selects.
2. Tenant list/detail/mutation and strict tenant self-only behavior.
3. Rental contract list/detail/mutation and all related dropdowns.
4. Tenant documents, extensions, transfers, check-in/out, and their custom actions.
5. Validate all submitted foreign IDs against both access rights and domain hierarchy.

### Phase 4 — Propagate scope through finance and operations

1. Bills, payments, deposits, expenses, and future meter readings.
2. Maintenance, inventory, announcements, and notifications targeting.
3. Dashboard aggregates, reports, Excel exports, and PDF exports.
4. Background commands/notifications with explicit system or property context.

### Phase 5 — Harden privileged administration

1. Protected system roles and manageable-role hierarchy.
2. Self-promotion, self-deactivation, last-owner/superadmin safeguards.
3. Permission-seeder reconciliation behavior.
4. Sensitive action and download activity logging.

### Phase 6 — Verification before feature expansion

1. Run role × action × location × ownership authorization tests on an isolated database.
2. Add negative direct-ID and forged-foreign-ID tests.
3. Verify private files cannot be fetched through `/storage` or guessed URLs.
4. Test sessions, inactive accounts, password reset, verification, CSRF, and rate limiting.
5. Review logs for PII/secrets and validate production HTTPS/cookie/storage configuration.
6. Only then resume meters, arrears, reports, and settings development.

## Final Assessment

MasterKos has a sound authentication scaffold and a useful Spatie capability matrix, but its current authorization model is not production-safe for a multi-location, multi-tenant system. There are no Policies or effective global/local ownership scopes, and middleware alone cannot prevent cross-record access. The dominant risk is IDOR across locations and tenants, followed by public exposure of identity documents and privilege-management weaknesses.

The best architectural repair is not a controller-by-controller role check and not an indiscriminate global scope. Preserve the existing Service architecture, add a shared actor-aware property/tenant access resolver, invoke explicit query scopes in every service/query surface, and enforce individual records/actions through Policies. This provides one consistent rule for web pages, dropdowns, reports, exports, files, and future API endpoints while keeping system commands deliberate and testable.
