# MasterKos — Company / Tenant Architecture Design

> Design date: 16 August 2026 (Asia/Jakarta)  
> Status: Step 3B design only; no code, migration, database, seeder, authentication, permission, or dependency changes.  
> Baseline: current source/schema plus `SECURITY_DATA_OWNERSHIP_AUDIT.md` from Step 3A.

## Executive decision

MasterKos should use **Company** as its canonical tenant/ownership root.

```text
MasterKos Platform
  ├── Company Jumono
  │    ├── Memberships
  │    │    ├── Jumono — Company Owner
  │    │    └── MasterKos Operator A — Operator
  │    └── Properties
  │         └── Kos Melati → Buildings → Floors → Rooms
  └── Company Budi
       ├── Memberships
       │    ├── Budi — Company Owner
       │    └── MasterKos Operator A — Operator
       └── Properties
```

Core semantics:

- `company_id` answers **“data ini milik customer/company mana?”**
- `user_id`, `created_by`, `updated_by`, `approved_by`, dan field actor lain menjawab **“siapa yang melakukan aktivitas?”**
- Spatie Permission answers **“aksi apa yang boleh dilakukan?”**
- Company membership/assignment answers **“company mana yang boleh diakses?”**
- Policy answers **“bolehkah actor melakukan aksi terhadap record ini?”**
- Actor-aware Service scope answers **“dataset mana yang boleh muncul?”**

`user_id` must not become the primary ownership key. A company may have multiple owners/staff/operators, and one user may belong to multiple companies.

## 1. Business model

### Platform domain

MasterKos Platform owns platform identity and cross-company administration:

- global user account and authentication identity;
- platform super-admin access;
- permission/action definitions;
- platform settings;
- future plans/features/subscriptions;
- company onboarding and lifecycle;
- operator assignment to companies.

### Company domain

A Company represents one customer/business boundary. It owns:

- legal/business profile;
- one or many properties/kos;
- company-specific master data;
- tenants and rental lifecycle;
- finance and operations;
- company announcements and settings;
- company-level activity/reporting boundary.

“Owner” is a company-context role, not a global permission to all companies. Company Jumono and Company Budi may both contain room 101, tenant number 001, and category code `SEWA` without colliding.

### Property domain

Property is a physical location within one Company. Company Jumono may own Kos Melati and later Kos Anggrek. Building, floor, and room remain below Property.

### Non-goals for this phase

This design does not implement company schema, subscription, plan, feature management, landing pages, marketplace, or lead acquisition. It only defines safe integration boundaries for later phases.

## 2. Tenant hierarchy

Recommended hierarchy:

```text
Platform
  └── Company
       ├── Company Users / Memberships
       ├── Company Profile & Settings
       ├── Company-owned Master Data
       └── Property (one or many)
            ├── Building
            │    └── Floor
            │         └── Room
            ├── Prospective Tenant / Reservation
            ├── Tenant / Contract / Check-in / Check-out
            ├── Finance
            └── Operations
```

Terminology must be explicit:

- **Company tenant** means SaaS customer boundary.
- **Occupant tenant / penghuni** remains the existing `tenants` domain model.

To prevent ambiguity in code and documentation, prefer “Company” for SaaS tenancy and “Tenant/Occupant” for the renter domain. Do not rename the existing `tenants` table solely for this architecture.

### Invariants

1. Every Property belongs to exactly one Company.
2. Every company-owned master or aggregate root belongs to exactly one Company.
3. A child cannot cross its parent Company.
4. Actor identity never establishes ownership by itself.
5. Current Company context must be explicit and validated against active membership.
6. Switching Company changes query context but not login identity.
7. Platform cross-company access is explicit, least-privileged, and auditable.

## 3. User/company relationship

### Users remain global identities

Do not add a single required `company_id` to `users`. That would prevent a MasterKos Operator or consultant from accessing multiple companies and would encourage duplicate accounts.

Recommended relation:

```text
users 1 ─── * company_users * ─── 1 companies
```

### Proposed `companies`

Conceptual fields, not a migration in this phase:

| Field | Purpose |
|---|---|
| `id` | Internal key |
| `code` | Stable internal company code |
| `name` | Customer/business name |
| `slug` | Company-facing route/identifier if needed |
| `status` | onboarding, active, suspended, inactive; exact enum decided later |
| `owner_name` | Optional display/legal contact snapshot; not authorization |
| `email`, `phone`, `address` | Business contact |
| timestamps + soft delete | Lifecycle |

Company authorization must rely on membership, not `owner_name`.

### Proposed `company_users`

This pivot is required even if Spatie Teams is later enabled. It is the authoritative company membership/assignment record.

| Field | Purpose |
|---|---|
| `id` | Stable membership key for audit/reference |
| `company_id` | Assigned Company |
| `user_id` | Global authenticated user |
| `membership_type` | `customer` or `operator`; provenance/context, not capability |
| `status` | invited, active, suspended, revoked |
| `is_default` | Default Company after login |
| `assigned_by` | Actor who assigned operator/staff |
| `joined_at`, `revoked_at` | Lifecycle/audit |
| timestamps | Audit |

Required unique key: `(company_id, user_id)`. A user can have many memberships across companies but only one membership row per company.

`membership_type` distinguishes a customer-side member from a MasterKos-side operator for audit and management UX. It must not replace permission checks.

### Role assignment per Company

A role must be evaluated inside a Company context. A global user role cannot represent these valid states:

- Jumono: Owner in Company Jumono only.
- Operator A: Operator in Company Jumono and Company Budi.
- A consultant: Admin in Company A, read-only Staff in Company B.

Recommended target: company-context role assignment associated with membership. Two viable technical options must be spiked before migration:

1. **Spatie Teams using `company_id` as team key** — preferred if the installed package version supports the desired global platform role plus company-scoped role behavior cleanly.
2. **Explicit `company_user_roles(company_user_id, role_id)`** — fallback if Spatie Teams semantics would require duplicated role definitions or ambiguous global-role handling.

Do not store only `role` string on `company_users`; it would bypass the existing role/permission model and make multi-role support difficult. If the product guarantees exactly one company role per membership, a `role_id` FK on `company_users` is acceptable, but the decision must be documented and enforced.

### Current Company context

The application needs a server-validated Company context, conceptually:

```text
authenticated user
  + requested/current company
  -> active company_users membership
  -> company-scoped role/permissions
  -> accessible property subset
```

The selected Company ID may be held in session or route context, but every request must resolve and validate it server-side. A client-provided `company_id` is never trusted on its own.

## 4. Role model

### Platform Super Admin

- Platform-level role, not tied to an ordinary company membership.
- Can manage Companies and controlled cross-company support actions.
- Cross-company access should require explicit platform context and be audited.
- Must not silently operate using whichever Company happens to be in session.

### Company Owner

- Active membership in one Company with owner capability set.
- Full business control only within that Company.
- Cannot view/manage another Company unless separately assigned there.
- Last active owner safeguards are required.

### Company Admin / Staff

- Active membership with company-scoped role and permissions.
- Company Admin may cover all properties or a subset, based on assignment policy.
- Staff may additionally be limited through property assignment.

### MasterKos Operator

- Global user account owned by the MasterKos workforce.
- Active `company_users` membership with `membership_type=operator` for each assigned customer.
- Receives company-context Operator role/capabilities.
- Never logs in as or impersonates the owner.
- Operator assignment, revocation, and sensitive actions are audited.
- Operator access ends when membership is suspended/revoked, without altering the owner account.

### Occupant/Tenant role

An occupant user may be linked to a `tenants` record. Its portal access is still company-bound through that tenant’s `company_id`. Tenant self-access does not require an administrative `company_users` membership unless the product intentionally exposes a company selector to occupants.

Recommended separation:

- administrative/company access: `company_users` membership;
- occupant self-service: `tenants.user_id` plus `tenants.company_id` and Policy;
- a user who is both employee and occupant can have both relationships, evaluated per route/context.

### Role definitions and permissions

- Permission names remain global action definitions, such as `edit rooms` and `verify payments`.
- Platform roles and company role templates are protected records.
- Company-context role assignments determine which permission set applies in the selected Company.
- Capability checks must never be used as proof of company membership.
- Company owners may eventually create custom roles, but custom roles must carry `company_id`; platform templates remain global/immutable.

## 5. Company assignment

### Assignment rules

1. Every company-scoped request requires an active membership, except explicit Platform Super Admin context.
2. Membership status is checked on every request or through a short-lived, safely invalidated context cache.
3. Operator assignment uses the same membership gate as customer staff.
4. A user may be assigned to many Companies.
5. Company switching is allowed only to IDs returned by the user’s active assignment query.
6. Revoking a membership invalidates current Company context and active sessions/tokens as policy requires.
7. Company suspension blocks all ordinary company access while preserving platform administration.

### Company vs property assignment

`company_users` grants entry to a Company. Existing `user_locations` can evolve into property-level assignment inside that Company.

Recommended future semantics:

- Company Owner: all properties in own Company.
- Company Admin: explicit decision—normally all Company properties, optionally restricted.
- Branch Manager/Staff: only assigned Properties.
- Operator: company membership plus all/subset property assignments according to contract.

`user_locations` currently stores `(user_id, property_id)`. It may remain technically valid because Property will establish Company, but adding `company_user_id` instead of plain `user_id` would make membership consistency enforceable and prevent assignments outside the membership’s Company. Migration impact is discussed later.

## 6. Property/location hierarchy

Recommended relation:

```text
Company 1 ─── * Property 1 ─── * Building 1 ─── * Floor 1 ─── * Room
```

`properties.company_id` is required and is the primary physical-location ownership anchor.

Building, Floor, and Room can derive Company through their parent chain. They do not all require a redundant direct `company_id` initially:

- Building → Property → Company.
- Floor → Building → Property → Company.
- Room already has `property_id`, plus building/floor; derive Company through Property.

All writes must validate hierarchy consistency:

- Building belongs to selected Property.
- Floor belongs to Building.
- Room’s Property equals Building’s Property.
- Room’s Floor belongs to Building.
- Company-specific Room Type/Facility belongs to the same Company as Room.

One Company can have one or many Properties without schema changes beyond the Company FK.

## 7. Data ownership matrix

Legend:

- **Direct required**: add/use direct `company_id` because the record is an aggregate root, can exist without a Property, or is company-wide.
- **Derived**: do not initially duplicate `company_id`; derive via the canonical parent relationship.
- **Platform global**: intentionally shared across Companies.
- “Property relation” describes the current/target path, not current enforcement.

| Table/domain | Direct `company_id`? | Ownership via relationship | Property/location relation | Decision and reason |
|---|---:|---|---|---|
| `companies` | Self | — | hasMany properties | New canonical tenant root |
| `company_users` | Yes | company + user | optional property subset separately | Required membership/assignment boundary |
| `users` | No | many Companies through memberships | indirect assignments | User is global identity and may access multiple Companies |
| `properties` | **Yes** | belongsTo Company | self/location root | Required ownership anchor; supports many properties/company |
| `buildings` | No | building → property → company | direct `property_id` | Derived; avoid redundant company key |
| `floors` | No | floor → building → property → company | indirect via building | Derived |
| `rooms` | No initially | room → property → company | direct `property_id` | Derived efficiently through existing property FK; hierarchy validation required |
| `room_types` | **Yes** | belongsTo Company | reusable across Company properties | Company-specific pricing/configuration |
| `facilities` | **Yes** | belongsTo Company | reusable across Company properties | Company-specific facility catalog/cost |
| `room_type_facilities` | No | room type and facility must share company | none direct | Derived through both parents; enforce same-company invariant |
| `room_facilities` | No | room → company; facility → company | room direct | Derived; enforce same-company invariant |
| `room_images` | No | image → room → property → company | through room | Derived; file Policy follows Room |
| `tenants` | **Yes** | belongsTo Company; optional user | may move across properties | Required: tenant may exist before/after a contract and without current property |
| `prospective_tenants` | No initially | prospect → property → company | direct `property_id` required currently | Derived; if future company-level lead has no property, then add direct company key or nullable property with company key |
| `reservations` | No | reservation → property → company | direct `property_id` | Derived; prospect/room/property must share Company |
| `rental_contracts` | No | contract → property → company; tenant company | direct `property_id` | Derived; tenant, room, reservation must share Company |
| `contract_extensions` | No | extension → contract → property → company | through contract | Derived |
| `room_transfers` | No | transfer → contract → company | old/new rooms through properties | Derived; both rooms must be same Company; cross-property policy explicit |
| `check_ins` | No | check-in → contract → company | room/contract | Derived; submitted tenant/room must match contract or be server-derived |
| `check_outs` | No | check-out → contract → company | room/contract | Derived |
| `check_in_items` | No | item → check-in → company | through check-in | Derived; facility must be same Company |
| `check_out_items` | No | item → check-out → company | through check-out | Derived |
| `tenant_documents` | No | document → tenant → company | tenant’s contract/property context | Derived; Tenant direct Company is authoritative |
| `bill_categories` | **Yes** | belongsTo Company | reusable across properties | Company-specific billing vocabulary |
| `bills` | No initially | bill → property → company | direct `property_id` | Derived; high-volume index through property; optional denormalization only after profiling |
| `bill_items` | No | item → bill → company; category company | through bill | Derived; category must be same Company |
| `payment_methods` | **Yes** | belongsTo Company | company-wide accounts | Bank/QRIS/account settings must not leak across Companies |
| `payments` | No | payment → bill → property → company | through bill | Derived; tenant/method must share Company |
| `deposits` | No | deposit → contract → company | room/contract | Derived; method and tenant must share Company |
| `meter_readings` | No | reading → property → company | direct `property_id` | Derived; room/tenant must share Company |
| `expense_categories` | **Yes** | belongsTo Company | reusable across properties | Company-specific accounting categories |
| `expenses` | No | expense → property → company | direct `property_id` | Derived; category/method same Company |
| `inventories` | No | inventory → property → company | direct `property_id` | Derived; optional room must be same property/company |
| `maintenance_requests` | No | request → property → company | direct `property_id` | Derived; tenant/room/assignee validation required |
| `maintenance_attachments` | No | attachment → request → company | through request | Derived; private file authorization via request |
| `announcements` | **Yes** | belongsTo Company | optional property/building/floor/room/tenant target | Required because target `all` has no Property; means all within Company |
| `boarding_rules` | No initially | rule → property → company | direct `property_id` | Derived; add Company direct only if company-wide rule with nullable property is introduced |
| `business_profiles` | **Yes** | one profile per Company | optional property branding separately | Company business/legal profile |
| `settings` | **Yes for company settings** | belongsTo Company | property settings separated | Existing global group cannot isolate customers |
| `activity_logs` | **Yes** for company actions, nullable for platform actions | actor + subject | optional `property_id` recommended | Needed for efficient company audit and subject deletion survival |
| `notifications` | No mandatory | notifiable user; payload references authorized record | context in payload/subject | User-owned delivery; include Company context for routing/audit where useful |
| reports | No table | scoped source queries | filter by Company then Property | Reports are query products, never a bypass |
| `roles` | Conditional | platform template or company-owned custom role | none | Platform roles global; custom company roles require Company ownership/team context |
| `permissions` | No | platform action definitions | none | Global canonical capability vocabulary |
| `settings` platform variant | No Company | platform-owned | none | Must be separated by type/table/namespace from company settings |

### Why not put `company_id` everywhere?

Redundant tenant keys can drift: a Payment could say Company A while its Bill belongs to Company B. Prefer direct Company on aggregate roots/company-wide records and derive child ownership through immutable parent FKs. Add redundant `company_id` only for demonstrated performance/reporting needs, with application consistency checks and database constraints where feasible.

## 8. Master data ownership

### Company-specific by default

The following should carry `company_id`:

- room types, because price, deposit, capacity, and naming differ;
- facilities, because availability and additional costs differ;
- payment methods, because bank accounts and QRIS are private company data;
- bill categories;
- expense categories;
- any future inventory/maintenance category when configurable.

Company Jumono can define `Premium`, `SEWA`, or its own bank account without affecting Company Budi.

### Platform global catalogs

Only stable taxonomy should be platform-global, for example enums/reference definitions such as province lists, supported payment channel types, document types, rental cycles, and status definitions. These define software behavior rather than customer data.

If templates are useful, use an explicit copy model:

```text
platform catalog template
  -> copied into company-owned master record during onboarding
```

Do not let Companies mutate the platform template directly. A `source_template_id` may be optional provenance, never ownership.

### Pivot validation

Pivots such as room-type facilities do not need Company directly if both parents carry Company. Writes must reject cross-company parent combinations.

## 9. Settings ownership

Settings need four distinct scopes:

| Scope | Owner/key | Examples |
|---|---|---|
| Platform setting | Platform/global | maintenance mode, supported features, platform email defaults |
| Company setting | `company_id` | business identity, contract defaults, late-fee defaults, invoice numbering |
| Property setting | `property_id` (Company derived) | local check-in time, parking rules, utility tariff, property contact |
| User setting | `user_id` | locale, theme, notification preferences, last selected Company |

Avoid a polymorphic “everything settings” table unless validation/type ownership is very disciplined. Preferred conceptual split:

- platform configuration remains code/config or a tightly controlled platform settings store;
- company settings keyed by `(company_id, group/key)`;
- property settings keyed by `(property_id, group/key)`;
- user preferences keyed by `(user_id, key)`.

Existing `settings.group` unique global must become company-scoped for company settings. Existing `business_profiles` should become one-to-one Company profile or be consolidated intentionally; do not keep two conflicting sources for company identity.

Invoice/contract output should snapshot legal/company data used at issuance so later profile edits do not rewrite historical meaning.

## 10. Document ownership

Canonical authorization path:

```text
TenantDocument
  -> Tenant.company_id
  -> current Company context / occupant user
```

Property context may be derived from active/historical contract for location restriction, but Company ownership comes from Tenant directly. This remains valid after a tenant moves between Properties within one Company or checks out.

Rules:

1. Sensitive files live on private storage.
2. DB stores opaque/random path or object key; raw path is not a public URL.
3. Download/preview uses a named controller action.
4. Route requires authenticated identity, Company membership or owning occupant, capability, and Policy.
5. Policy verifies document → tenant → Company and optional Property restriction.
6. MasterKos Operator uses own account and assigned membership; download is audited as that operator.
7. Response uses safe MIME/content-disposition and cache-control.
8. Replace/delete remains rollback-aware; soft-delete semantics define file retention.

The same classification applies to contract PDFs, payment proofs, expense receipts, maintenance attachments, meter images, and private inventory evidence. Public property/room marketing images may remain public through an explicit public-file policy.

## 11. Authorization architecture

### Layer responsibilities

```text
Request
  -> authentication / active account
  -> resolve & validate Company context
  -> Spatie Permission capability
  -> property assignment when applicable
  -> Form Request authorized FK/domain validation
  -> Policy record/action check
  -> actor-aware Service query
  -> transaction/domain state rules
```

### Spatie Permission

Spatie remains the capability/action layer. Permission names remain resource-oriented. Company role assignment must be context-aware through Spatie Teams or the explicit membership-role bridge selected after a technical spike.

Platform Super Admin capability must be distinguishable from Company Owner. Never reuse a global `owner` role as a cross-company bypass.

### Company assignment

Membership is checked before permissions. A user with `edit rooms` but no active Company membership receives no access to that Company.

### Policy

Policies enforce record-level rules and domain actions:

- record belongs to current Company;
- actor has active membership or explicit platform context;
- actor has required property assignment when applicable;
- occupant is accessing own tenant aggregate;
- action-specific rules such as approve, verify, refund, download, or assign operator.

Policy uses the same access resolver as Service scope; it must not duplicate scattered role checks.

### Service scope

Services accept an explicit actor/access context and construct all list/find/dropdown/report/export queries from it. Example conceptual flow:

```php
$context->companyId();
$context->accessiblePropertyIds();
$context->ownTenantId();
```

Direct record access starts from the scoped query before `findOrFail`. Mandatory Company filtering is applied before optional UI filters.

### No blanket Global Scope initially

Do not add an auth-dependent Global Scope to every model. It risks:

- breaking queue/commands/seeding without a session;
- hiding records unpredictably in relations;
- accidental platform bypasses;
- owner lockout when context is missing;
- tests that pass under HTTP but fail under background execution.

Use explicit Service query scopes and Policies first. A narrow fail-closed Company scope may be reconsidered only after a robust Company/System execution context exists.

### System and background context

Commands/jobs must receive explicit Company ID or explicit platform system scope. Never infer full access merely because `auth()` is null.

## 12. Reporting scope

All reports and exports must start from the same scoped query source.

| Actor | Report boundary |
|---|---|
| Platform Super Admin | All Companies only in explicit platform report context; Company filter required for drill-down where practical |
| Company Owner | Current Company, optionally filtered to one/more Properties |
| Company Admin/Staff | Current Company plus accessible Property subset |
| MasterKos Operator | Only assigned Companies; within selected Company, assigned Property subset/capability |
| Occupant | Only own statements/documents, not admin aggregates |

Requirements:

- Count, sum, chart, pagination, Excel, and PDF use identical mandatory scope.
- Company is selected/resolved before date/status/property filters.
- Export permission is separate from view permission.
- Cache keys include Company ID, actor/access version, Property scope, filters, and permission-relevant context.
- Report URLs/jobs store Company context and re-authorize when executed/downloaded.
- Cross-company Platform reports must never be reachable merely by omitting `company_id`.

## 13. Future subscription integration point

No subscription tables are proposed for this phase. The integration point is Company:

```text
Company
  -> future Subscription
       -> future Plan
            -> future Feature Access
```

Future feature checks should occur **after Company authorization**, because subscription determines product entitlement, not data ownership.

```text
authenticated + assigned to Company
  -> authorized for record/action
  -> Company entitled to feature
```

A Platform Super Admin may manage subscription metadata, but subscription state must not silently grant access to Company data. Billing/suspension policy must distinguish read-only retention, exports, operator access, and legal data retention.

## 14. Future landing page integration point

No landing/public schema is implemented now. Target flow:

```text
Company
  -> Property
       -> Public Profile
       -> Public Rooms / Availability projection
       -> Lead (Prospective Tenant)
       -> Reservation
```

Design principles:

- Public profile belongs to Property, Company derived.
- Public slug/domain routing resolves Company + Property safely.
- Public room response is an allowlisted projection; internal room/tenant/finance fields never leak.
- Lead/reservation writes resolve Property server-side from public identifier; callers do not choose arbitrary Company IDs.
- Company-specific branding and contact come from Company/Property profile.
- Public availability is derived carefully to avoid exposing occupant identity or operational detail.
- Future custom domains require globally unique verified domain records, independent of internal company-scoped slugs.

## 15. Migration impact

This section describes future migrations only. No migration is created in Step 3B.

### New tables likely required

1. `companies`
2. `company_users`
3. Company-context role assignment support:
   - Spatie Teams columns/tables, or
   - `company_user_roles`
4. Optional later tables after separate decisions:
   - property/company/user settings split;
   - public property profiles;
   - operator assignment audit/invitations.

### Required direct foreign keys

Recommended first set:

- `properties.company_id`
- `tenants.company_id`
- `room_types.company_id`
- `facilities.company_id`
- `payment_methods.company_id`
- `bill_categories.company_id`
- `expense_categories.company_id`
- `announcements.company_id`
- `business_profiles.company_id`
- company-scoped `settings.company_id`
- `activity_logs.company_id` nullable for platform events; optional `property_id`

Conditional:

- `roles.company_id` only for custom company roles if not using Spatie Teams/templates.
- `prospective_tenants.company_id` only if prospects may exist without Property.
- redundant Company keys on high-volume child tables only after performance evidence.

### Pivot/assignment impact

- New `(company_id, user_id)` membership.
- Evolve `user_locations` toward `(company_user_id, property_id)` or enforce that `(user_id, property_id)` resolves to active membership in Property’s Company.
- Add company-context role assignment.
- Validate room/facility pivots share Company.

### Foreign-key delete behavior

Avoid broad cascade deletion from Company to financial/history records. Company lifecycle should normally suspend/soft-delete and retain legally relevant data. Property and transaction FKs require a deliberate retention review before changing cascades.

## 16. Existing data migration strategy

Target transformation:

```text
Existing data
  owner user: Jumono
  property: Kos Melati

becomes

Company Jumono
  ├── company_users
  │    ├── Jumono — owner/customer membership
  │    ├── admin@kosmanager.test — explicit development/platform assignment as decided
  │    └── existing staff/operator assignments
  └── Property Kos Melati
       └── all existing demo business data
```

### Safe staged plan

1. **Preflight inventory:** count all rows, null/orphan relations, unique collisions, users, roles, locations, files, and transactions.
2. **Create Company nullable stage:** create Company Jumono with stable code/slug; do not delete existing data.
3. **Create memberships:** map Jumono as Company Owner; map current admin/staff/operator accounts explicitly. Do not infer owner solely from `created_by`.
4. **Backfill Property:** set Kos Melati `company_id` to Company Jumono.
5. **Backfill direct roots:** tenant and company-specific masters derive Company Jumono from their current demo/property context.
6. **Backfill company-wide records:** announcements `all`, settings, profile, and logs receive Company Jumono where evidence is clear; ambiguous logs may remain platform/null with migration report.
7. **Validate indirect graph:** every building/floor/room/lifecycle/finance/operation row resolves to exactly one Company through parent.
8. **Backfill memberships/locations:** ensure each property assignment user has matching Company membership.
9. **Detect collisions before constraint changes:** company-scoped codes/numbers/slugs and role assignments.
10. **Dual-read/validation window if necessary:** application checks old and new paths while backfill is verified.
11. **Make mandatory Company FKs non-null only after zero unresolved rows.**
12. **Add indexes/unique constraints, then switch authorization queries.**
13. **Post-migration reconciliation:** compare counts, monetary totals, status distribution, FK graph, and file inventory.

### Ambiguous historical data

Never guess Company from actor fields (`created_by`, `handled_by`, `approved_by`) because an Operator can act for multiple Companies. Derive from Property/Contract/Tenant aggregate. Produce an exception report for records that resolve to zero or multiple Companies.

### Rollback and backup

- Take verified database and private/public file backup.
- Use additive migrations first; do not drop old constraints/columns in the same deployment as backfill.
- Backfill in resumable chunks with counts/checkpoints.
- Keep rollback mapping from row ID to assigned Company.
- Do not delete Kos Melati/demo data.

## 17. Index & unique constraint strategy

### General indexing

Add indexes matching mandatory scope plus common filters:

- `properties(company_id, is_active)`
- `company_users(user_id, status)` and unique `(company_id, user_id)`
- company masters `(company_id, is_active)`
- `tenants(company_id, status)`
- `announcements(company_id, is_active, published_at)`
- `activity_logs(company_id, created_at)` and optionally `(company_id, property_id, created_at)`

Existing child indexes on Property/parent FKs remain useful. Query plans on MySQL/MariaDB must be tested after scope propagation.

### Existing global unique constraints to review

| Current key | Target strategy | Reason |
|---|---|---|
| `properties.code` global | unique `(company_id, code)` | Two Companies may use `KOS-01` |
| `properties.slug` global | company-scoped internal slug; separate global public slug/domain if required | Internal names may repeat; public routing may require global uniqueness |
| `buildings.code` global | unique `(property_id, code)` | Building A may exist at every Property |
| `room_types.code` global | unique `(company_id, code)` | Company-specific master |
| `room_types.slug` global | unique `(company_id, slug)` | Same label across Companies |
| `facilities.code` global | unique `(company_id, code)` | Company-specific catalog |
| room code `(property_id, code)` | retain | Correctly allows room 101 across Properties/Companies |
| room number `(building_id, floor_id, room_number)` | retain or simplify after domain review | Already physical-location scoped |
| `prospective_tenants` fields | no global business key currently | Add scoped dedup policy only if product requires |
| `reservations.reservation_number` global | unique `(company_id-derived strategy, reservation_number)` or globally generated opaque ID | Customer numbering may repeat; direct Company may be needed solely for DB constraint, or number remains platform-global |
| `tenants.tenant_number` global | unique `(company_id, tenant_number)` | Same numbering per Company |
| `tenants.identity_number` global | decide privacy/business policy; normally unique `(company_id, identity_number)` | Same person may interact with multiple Companies; platform-wide PII uniqueness has privacy implications |
| `rental_contracts.contract_number` global | company-scoped number | Company numbering independent |
| bill/payment/deposit/expense/request numbers global | company-scoped number | Company document sequences independent |
| `inventories.code` global | unique `(company_id or property_id, code)` | Inventory catalog is customer/location-specific |
| category/payment-method codes global | unique `(company_id, code)` | Company-specific master |
| `settings.group` global | unique `(company_id, group)` for company settings | Prevent Company A overwriting Company B |
| `user_locations(user_id, property_id)` | retain plus membership integrity, or unique `(company_user_id, property_id)` | Property assignment must be within Company membership |
| bills contract-period unique | retain | Contract already resolves Company; prevents duplicate period |
| meter room/type/period unique | retain | Room already resolves Company |

### Transaction number design choice

For transaction numbers, choose one of two explicit policies:

1. Globally unique opaque/internal number while displaying a company-scoped document number; or
2. Store direct `company_id` on transaction roots to enforce composite unique `(company_id, number)`.

Do not depend on an indirect FK for a database composite unique constraint that MySQL cannot enforce across a join. This is one justified reason to add `company_id` redundantly to selected transaction aggregate roots, provided consistency is enforced. Make this decision before migrations, not table-by-table ad hoc.

### Soft-delete uniqueness

Current unique constraints often remain occupied after soft delete. Decide per resource whether codes/numbers may be reused. MySQL nullable/generated-column strategies or immutable numbers may be required; do not simply append `deleted_at` without understanding MySQL null uniqueness behavior.

## 18. Security risks

| Risk | Impact | Required mitigation |
|---|---|---|
| Company context supplied but not membership-validated | Cross-company IDOR | Server resolver, active membership, fail closed |
| Global Company Owner role | Owner A sees Company B | Company-context role assignment; no owner global bypass |
| Operator uses owner login/impersonation | No attribution, excessive privilege | Own account + operator membership + audit |
| Stale Company session after revocation | Continued unauthorized access | Membership check/version and session invalidation |
| Scope applied to list but not direct ID/action | IDOR remains | Scoped find + Policy for every action |
| Dropdown/report/export left global | Silent data leakage | Shared actor-aware source queries |
| Redundant company keys drift | Cross-company inconsistent records | Prefer derived ownership; validate redundant keys |
| Company master IDs forged | Cross-company FK injection | Authorized exists/domain validation and same-company invariants |
| Platform Super Admin implicit bypass | Accidental broad access | Explicit platform context and audit |
| Company switching CSRF/confusion | Action executes in wrong Company | CSRF, visible context, server validation, confirm high-risk actions |
| Cache omits Company key | Cross-company cached data leak | Company/access-aware cache keys and invalidation |
| Queue/job loses Company context | Wrong-company processing | Serialize/revalidate explicit Company/system context |
| Notification URL points to other Company | Cross-company navigation/data exposure | Include context safely and re-authorize destination |
| Private file URL reused across Companies | PII exposure | Private controller delivery + Company Policy |
| Role/permission escalation | Staff becomes owner/platform admin | Protected roles, assignment ceiling, last-owner rules |
| Company soft delete cascades history | Legal/financial data loss | Suspend/retain; deliberate retention policy |

### Fail-closed principle

If Company context is absent or ambiguous on a company-owned route, return no data/deny access. Do not fall back to “all companies”. Only explicit platform endpoints may operate cross-company.

## 19. Recommended implementation phases

### Phase 0 — decisions and characterization

1. Approve terminology, Company lifecycle, role matrix, and property-assignment semantics.
2. Decide Spatie Teams vs explicit company membership-role bridge through a small technical spike.
3. Decide transaction numbering and which redundant Company keys are justified.
4. Add read-only preflight/characterization tests with Company Jumono/Kos Melati baseline.

**Exit:** written decisions and negative test matrix exist; no ambiguous owner/operator behavior.

### Phase 1 — additive Company foundation

1. Add Company and company membership schema/models in future migrations.
2. Add nullable Company FKs to selected aggregate roots/master/settings.
3. Create Company Jumono and backfill Kos Melati/demo graph.
4. Validate counts, relations, totals, and collisions before non-null constraints.

**Exit:** every existing business record resolves to exactly one Company; no data deleted.

### Phase 2 — identity, roles, and context

1. Implement active membership and selected Company resolver.
2. Implement Company switcher/context UI and safe session behavior.
3. Move company roles to context-aware assignment.
4. Protect Platform Super Admin, Company Owner, last owner, and Operator assignment.

**Exit:** same user can access two assigned Companies with distinct roles; unassigned Company denied.

### Phase 3 — authorization boundary

1. Implement shared access resolver.
2. Add explicit Company/property query scopes to Services.
3. Add Policies and authorized Form Request foreign-key validation.
4. Cover list, ID, custom action, dropdown, search, dashboard, report, and export.

**Exit:** full two-company IDOR matrix passes for Super Admin, Owner, Admin/Staff, Operator, and occupant.

### Phase 4 — documents and audit

1. Move sensitive files to private storage using staged migration.
2. Add authorized download/preview Policies.
3. Add Company context to activity logs and immutable/retention policy.
4. Audit operator and platform cross-company access.

**Exit:** no private file is reachable statically; all sensitive access attributable to real actor and Company.

### Phase 5 — hardening and rollout

1. Make mandatory Company FKs non-null.
2. Replace global unique constraints with approved scoped constraints.
3. Test MySQL/MariaDB query plans, queues, commands, cache, exports, and concurrency.
4. Run backup/restore and rollback rehearsal.
5. Remove transitional fallback paths only after reconciliation.

**Exit:** Company A and Company B isolation is enforced on every surface, existing Kos Melati data remains intact, and system/background execution is explicit.

### Future phases—not part of Company foundation implementation

- Subscription/Plan/Feature Access attaches to Company after authorization foundation.
- Public profiles/landing/lead/reservation attach to Property under Company.
- Neither future phase may redefine or bypass Company ownership.

## Final recommendation

Adopt **Company + company_users membership** as the canonical ownership model. Keep users global, make roles company-contextual, add `properties.company_id`, give Company-wide aggregate roots/master data direct Company ownership, and derive child ownership through canonical parents. Preserve the existing Controller → Service → Eloquent architecture, use Spatie for capability, Policy for record authorization, and explicit actor-aware Service scopes for all query surfaces.

Before any migration is written, approve three decisions:

1. Spatie Teams versus explicit company membership-role bridge.
2. Whether Company Admin and Operator default to all Properties or require property assignments.
3. Transaction number strategy: globally unique internal number versus company-scoped composite number.

No blanket Global Scope should be introduced during the first implementation phase.

