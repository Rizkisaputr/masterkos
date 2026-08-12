# OpenCode Feature Review

> Review scope: dirty-working-tree implementation for Tenant Document, Contract Extension, and Room Transfer, including the specified models, services, frontend integrations, routes, and permission seeder plus their supporting controllers, Form Requests, migrations, enums, pages, factories, and tests. Review method was static/read-only; no migration, test suite, frontend build, or application code change was performed. This review file is the only created artifact.

## Tenant Document

**Status: Need Fix**

### What is already good

- The database relationship is structurally correct: `tenant_documents.tenant_id` references tenants with cascade delete; Tenant has `hasMany(TenantDocument)` and TenantDocument has `belongsTo(Tenant)`.
- TenantDocument uses SoftDeletes, casts `document_type` to the new backed `DocumentType` enum, casts expiry to date, and defines appropriate fillable fields.
- Store and Update Form Requests exist. They validate tenant existence, enum membership, document number length, expiry date, file presence on create, optional replacement on update, and a 10 MB limit.
- Controller/service/page organization follows the existing Controller → Service → Eloquent and Inertia resource pattern.
- Standard index/create/store/show/edit/update/destroy routes exist and are protected by matching Spatie permissions.
- Index pagination, search, tenant/type filters in the service, file upload, soft delete, Vue `useForm`, reusable form components, DataTable, Card, Badge, ConfirmDialog, and dark-mode styling are consistent with the project.
- Feature tests cover basic create/list/show/update/soft-delete/search behavior as a superadmin.

### Blocking findings

1. **Sensitive identity documents are stored on the public disk and opened through `/storage/{path}`.** KTP, NPWP, family-card, bank-statement, and salary documents become directly addressable static files. Route permission and tenant ownership checks are bypassed once the URL is known. This is a critical confidentiality issue.
2. **There is no record-level authorization or location/tenant ownership enforcement.** Both Form Requests return true, services query all documents, `findOrFail(id)` is global, tenant dropdowns include all active tenants, and tenant users are not restricted to their own records. A user with broad route permission can access cross-location documents; a guessed public file URL requires no application permission at all.
3. **File validation has no MIME/extension allowlist.** `file|max:10240` accepts arbitrary file types. For a public disk this also creates a content-hosting/security risk. The UI does not set an `accept` list either.
4. **Physical file deletion conflicts with SoftDeletes.** `delete()` removes the physical file and then soft-deletes the database row, so a future restore produces a record pointing to a missing document. This contradicts the project's restore intent.
5. **Replacement is not failure-safe.** The controller deletes the old file before storing the new file and before the database update succeeds. A storage or DB failure can lose the only valid file. File lifecycle logic is also split between controller and service instead of being owned by one service transaction/workflow.
6. **Dead/inconsistent delete-file behavior can violate the schema.** TenantDocumentService supports `delete_file` and assigns `file_path = null`, but neither Update Form Request nor UI submits that field, and the database column is non-nullable. If called from another path it can fail at the database layer after deleting the file.
7. **The UI expects `document_type_label`, but the model does not append or define it.** `DocumentType::label()` exists, but no model accessor/resource maps it. Index, detail, and Tenant Show labels therefore render blank/fallback rather than the intended Indonesian label.
8. **The Index row mapping drops `document_type`.** The Badge slot passes `row.document_type`, but mapped rows only contain `document_type_label`; the badge receives undefined.
9. **Show page calls `router.delete` without importing `router`.** The current template does not expose a working delete trigger despite importing Trash2 and defining confirmation state, so the bug is partly hidden. If the handler is wired, it throws a frontend reference error.
10. **CRUD navigation is incomplete.** Edit routes/pages exist, but Index and Show do not expose an Edit link. Show has no reachable Delete button. On Tenant Show, the entire documents Card—including “Tambah Dokumen”—only renders when documents already exist, so the first document cannot be added from the tenant detail page.
11. **The tenant preselection query is not consumed.** Tenant Show builds `tenant-documents.create?tenant_id={id}`, but Create initializes `tenant_id` to an empty string and the controller does not pass the query value. The user must select the tenant again.
12. **Sort controls are misleading.** Tenant Document Index emits `sort_field` and `sort_direction`, but the controller does not accept them and the service does not sort by them.

### CRUD and flow verdict

Backend CRUD endpoints exist, but secure download, authorization, restore-safe storage, label serialization, and discoverable edit/delete UI are incomplete. This feature should not enter the baseline in its current form.

## Contract Extension

**Status: Need Fix**

### What is already good

- The additive migration correctly avoids modifying the original migration and adds status, updater, and SoftDeletes.
- Model fillable/casts and relationships are coherent. The status is a backed enum.
- Create, update, approve, reject, and cancel are placed in a dedicated service and wrapped in database transactions.
- Only active/expiring contracts are accepted on create, new end date must be after the submitted previous end date, and only pending records can be edited/approved/rejected/cancelled.
- Custom action routes use matching `approve/reject/cancel contract extensions` permissions and conventional route names.
- Controller remains thin; resource pages use the existing Inertia/component pattern.
- Tests cover basic CRUD/status actions, invalid contract status, date ordering, and search.

### Blocking business and lifecycle findings

1. **The client controls the historical truth.** `previous_end_date` and `previous_price` are accepted from the request and never compared with the selected contract's current `end_date` and `rental_price`. A request can falsify the old terms.
2. **Approval can shorten or corrupt a contract.** Validation only requires `new_end_date > submitted previous_end_date`; it does not require `previous_end_date == contract.end_date` or `new_end_date > contract.end_date`. For a contract ending in 2027, a request with previous 2025/new 2026 passes and approval moves the contract backwards.
3. **Duration is not calculated or cross-validated.** `extension_duration` is user-entered, labeled as months, and only checked as integer ≥ 1. It can disagree with the date interval and rental cycle. Price change is similarly independent of duration/cycle.
4. **Duplicate pending extensions are allowed.** Overlap detection considers only approved records. Identical or conflicting pending requests can coexist.
5. **Approval does not revalidate overlap or contract state.** Two pending extensions can be approved sequentially. Each approval overwrites end date and price; the later approval can move the contract backwards or replace newer terms.
6. **No concurrency lock or DB constraint protects approval.** The contract and extension are read without `lockForUpdate`; simultaneous approvals can both pass the pending check and race to update the contract.
7. **Future extension is blocked by the chosen lifecycle.** Approval sets the contract to `extended`, but creation and `RentalContractService::getActiveList()` only accept Active and Expiring. An already extended but still-running contract cannot be extended again.
8. **Approved extension deletion is allowed.** The generic destroy action can soft-delete an approved extension without reverting or otherwise preserving the reason for the contract's changed date/price. Rejected/cancelled history can also be deleted. There is no state restriction.
9. **Editing rechecks neither contract truth nor overlap.** Update validates field shapes but the service only checks Pending status. It does not repeat date/price/duration/overlap rules after edits.
10. **Billing effects are undefined.** Approval changes contract end date and rental price, but it does not define the effective date, preserve a price timeline, update future draft bills, or protect already issued bills. A single `rental_price` overwrite loses which periods use old/new prices.
11. **Location and tenant ownership are absent.** Lists, dropdowns, detail lookups, and actions are global. Route permission alone does not implement assigned-property access.
12. **Domain exceptions are not converted to validation/user feedback.** `InvalidArgumentException` can become a 500 response rather than an Inertia validation/flash error.

### Frontend integration defects

13. **Create contract options have the wrong data shape.** `RentalContractService::getActiveList()` returns an associative `id => label` array, while ContractExtensions/Create declares `contracts: Array` and maps each entry as a contract object (`c.id`, `c.contract_number`, `c.tenant`). The selector cannot produce valid labeled options as written.
14. **Relationship property names are inconsistent with Eloquent serialization.** Show uses `createdBy` and `updatedBy`; Eloquent serializes loaded camelCase relationship method names to snake_case keys (`created_by`, `updated_by`) unless transformed. The history panel will not display those users.
15. **Action buttons ignore frontend permissions.** Any user who can view the page sees approve/reject/cancel/delete actions; unauthorized clicks end in a 403. Backend custom route permissions are present, but UX authorization is missing.
16. **No confirmation exists for approval/rejection/cancellation.** High-impact changes are executed immediately; only delete uses ConfirmDialog.
17. **Enum/service mismatch.** `ContractExtensionService::getStatuses()` calls `$status->label()`, but ContractExtensionStatus defines no `label()` method. The method will fail if used.

### Contract validity verdict

The service uses transactions, but transactions alone do not make the workflow valid. Because previous terms, duration, duplicate requests, approval races, repeat extensions, and billing-effective price are unresolved, this feature can create invalid contract history and should not enter the baseline yet.

## Room Transfer

**Status: Need Fix**

### What is already good

- The additive migration adds workflow status, approval metadata, updater, and SoftDeletes without rewriting history.
- Model relationships clearly distinguish `fromRoom` and `toRoom`, and status/date/money casts are appropriate.
- Controller is thin and delegates creation/update/approval/cancellation to a dedicated service.
- Mutations are wrapped in transactions.
- Store validation ensures referenced IDs exist and old/new room IDs differ. The service repeats the same-room check.
- Custom approval/cancellation routes have matching permission middleware.
- Vue pages follow existing layout/form/table/badge/dialog conventions, and tests cover basic CRUD, cancel, and approval status.

### Blocking consistency and concurrency findings

1. **Tenant, contract, and old room are not required to belong together.** Validation independently checks that each ID exists. It does not prove the contract belongs to the submitted tenant or that `previous_room_id` equals the contract's current room. A transfer can join unrelated records.
2. **Destination availability is never checked.** `RoomService::getActiveList()` returns every active room, including occupied, reserved, maintenance, or inactive-status rooms. The service does not verify `RoomStatus::Available`, property, building, capacity, or date conflicts.
3. **Approval only changes the contract's room ID.** It does not set the old room to available or the new room to occupied, does not update check-in/current occupancy records, and does not address bills, deposits, inventory, meter baseline, or tenant state. The database becomes internally inconsistent immediately after a successful approval.
4. **No row locks protect rooms or contract.** Approval reads the transfer and contract without locking. Two transfers can target the same available room or two pending transfers for one contract can both complete.
5. **No duplicate/pending transfer constraint exists.** Multiple draft/pending transfers for the same contract or destination can coexist; neither application queries nor DB indexes prevent it.
6. **The status flow is unreachable through normal UI.** Creation defaults to Draft. Approval requires Pending. Create does not submit status; Edit does not expose status; there is no submit/mark-pending action route. Tests manufacture Pending records directly, masking the broken workflow.
7. **Cancellation UI and service disagree.** Show displays Cancel for Draft or Pending, but service only permits Draft cancellation. Clicking Cancel on Pending raises an uncaught domain exception.
8. **Update can bypass intended transition control.** Update Request accepts arbitrary enum status when manually submitted. The service permits editing both Draft and Pending and mass-updates supplied status, so an edit request can directly mark a transfer Completed without executing approval side effects, or Cancelled without using cancel logic.
9. **Approved/completed transfer deletion is allowed.** Generic destroy has no state guard. Deleting history does not revert the contract or room states and weakens auditability.
10. **Costs are not handled end to end.** Schema/service support `additional_cost` and `refund_amount`, but Create/Edit pages do not capture them, Show does not display/process them, and no bill/refund/deposit integration exists.
11. **Transfer date is not validated against contract dates or the current date.** Backdated, pre-contract, or post-contract transfers are accepted.
12. **Location and tenant ownership are absent.** Contract, room, tenant lists and all record lookups are global.
13. **Domain exceptions are not translated to a user-safe validation response.** Invalid state operations can produce 500 responses.

### Frontend integration defects

14. **Edit uses raw numeric room IDs.** It does not receive room options from the controller and renders From/To as number inputs, enabling arbitrary cross-location room IDs and providing poor usability.
15. **Relationship property names are inconsistent.** Show uses `createdBy`, `updatedBy`, and `approvedBy`; normal Eloquent JSON keys are snake_case. Audit-user information will not render without an explicit resource/transform.
16. **Page actions are not permission-aware.** View permission is enough to see controls that will later receive 403 responses.
17. **Enum/service mismatch.** `RoomTransferService::getStatuses()` calls a missing enum `label()` method.

### Race/transaction verdict

The transaction around approval is necessary but insufficient. It atomically marks the transfer and changes the contract, yet omits the room-state updates that define a transfer and uses no locking to serialize competing approvals. The feature is not safe for concurrent or even ordinary production use.

## Service Layer Review

### RentalContractService

The added `getActiveList()` is correctly placed in a service, eager-loads tenant/room, and avoids controller business queries. However:

- It returns an associative array, while Contract Extension Create expects an array of model-like objects. Room Transfer Create correctly treats it as an object/map, so the two consumers are inconsistent.
- It includes only Active and Expiring. After extension approval changes a contract to Extended, that contract disappears from later extension/transfer choices even if it is still operational.
- It applies no user-location or tenant scope.
- It does not filter out contracts that already have a pending extension/transfer.
- The loaded room relation is unused in its label.

**Assessment:** architecturally placed correctly, but its API contract and lifecycle criteria need correction before baseline.

### RoomService

The added `getActiveList()` is also appropriately placed and eager-loads display hierarchy. It is suitable as a generic list of enabled room master records, but not as a room-transfer destination selector:

- `is_active = true` is not equivalent to `status = available`.
- It includes the current room and all occupied/reserved/maintenance rooms.
- It applies no accessible-property scope.
- It returns a map, not structured metadata, so the frontend cannot evaluate status/property/capacity.
- Existing RoomService also contains the runtime-risk enum reference `RoomStatus::available` instead of declared `RoomStatus::Available`; this predates/overlaps the dirty file and can fail when defaulting room status.

**Assessment:** generic helper is consistent with existing architecture, but reusing it for transfers is a business-logic error. Selection eligibility must be decided authoritatively in the service/database transaction, never only in the UI.

### Transaction and controller placement

The three new feature controllers are mostly thin. Contract Extension and Room Transfer correctly move state mutations into services and use DB transactions. Tenant Document still performs significant file replacement logic in the controller, splitting ownership with the service. Across all three modules, authorization, storage ownership, domain exception handling, and cross-record validation remain absent from the service/policy boundary.

## Permission Review

### Seeder and route alignment

- New CRUD permissions for tenant documents, contract extensions, and room transfers match resource route middleware names.
- Contract Extension approve/reject/cancel permissions match custom routes.
- Room Transfer approve/cancel permissions match custom routes.
- Superadmin and owner receive all permissions. Admin receives all new actions. Branch Manager receives create/edit/view plus extension approve/reject and transfer approve, but not delete/cancel. Staff receives view-only. Tenant receives none of the three new feature permissions.
- The assignments are syntactically coherent with the route permission vocabulary.

### Permission blockers

1. Sidebar entries all use `permission: null`, including the three new links. Therefore every authenticated user sees them regardless of permissions.
2. Sidebar reads a shared permission path that does not match the current Inertia share structure, so simply adding permission strings without fixing that integration would still not reliably filter menus.
3. Index/detail action buttons do not check permissions. Users can see create/edit/delete/approve/reject/cancel controls they cannot execute.
4. Route middleware is action-level only; no Policy or property/tenant ownership check exists. A branch manager assigned to property A can address records from property B if they know IDs.
5. Tenant Document storage bypasses route authorization entirely because download is a public static URL.

**Assessment:** permission names and route wiring are broadly correct, but authorization is not complete. The features cannot be considered baseline-ready until record-level access and secure document delivery are enforced.

## Frontend Review

### Pattern compliance

- Pages use Vue 3 `<script setup>`, Inertia `useForm`/router, existing AuthenticatedLayout, Card, DataTable, Badge, FormInput/FormSelect, ConfirmDialog, Lucide icons, Tailwind utilities, and dark variants.
- Forms correctly bind server validation messages and disable submit buttons while processing.
- List pages use Laravel pagination metadata and existing table slots.
- No unnecessary global state library was introduced; local refs/computed state are consistent with the application.

### Quality gaps

- The Contract Extension selector data-shape mismatch makes its Create UI functionally broken.
- Tenant Document label and Badge mappings use missing/dropped fields.
- Tenant Document Show has a missing router import and incomplete CRUD navigation.
- Room Transfer has no reachable Draft → Pending transition and Edit uses raw IDs.
- Relationship names use camelCase where Inertia receives snake_case Eloquent serialization.
- All three modules lack permission-aware controls.
- Destructive/high-impact approve/reject/cancel operations mostly lack confirmation and error handling.
- Search requests are not debounced and sort events are emitted where backend sorting is absent, following but also repeating existing UI weaknesses.

**Assessment:** visual structure follows the project, but multiple data-contract and workflow defects prevent acceptance based on UI completeness.

## Required Fix Before Commit

The following are baseline blockers, ordered by priority. They describe required outcomes, not an instruction to refactor architecture.

1. Move tenant documents out of publicly addressable storage and deliver downloads through an authorized controller/policy that verifies action permission, property access, and tenant ownership.
2. Add strict document MIME/extension validation, parent ownership checks, and a restore-safe/failure-safe file lifecycle. Decide whether soft-deleted documents retain their physical file or whether restore is unsupported.
3. Implement record-level Policies/scopes for all three modules, including list, detail, mutation, dropdown, and tenant self-access. Route permission alone is insufficient.
4. Make extension previous end date/price server-derived from a locked contract; calculate or validate duration; require new end date after the actual current end date; define effective pricing and repeat-extension lifecycle.
5. Prevent duplicate/conflicting pending extensions and revalidate/lock at approval. Restrict deletion by status and preserve approved history.
6. Make transfer tenant/contract/from-room consistency mandatory; select and lock an actually available destination; prevent duplicate pending transfers and destination races.
7. On transfer approval, atomically update contract and both room statuses plus any explicitly required occupancy/meter/billing records. Define transfer-date and financial handling.
8. Add an explicit Draft → Pending transition or change the workflow consistently. Do not allow generic update to set Completed/Cancelled and bypass action side effects. Align cancellation UI with service rules.
9. Fix frontend/backend data contracts: contract option shape, enum labels, document label serialization, Badge row data, relationship snake_case, rooms on transfer edit, tenant preselection, and missing router/Edit/Delete controls.
10. Make sidebar entries and page controls use the actual shared permission list, while keeping backend policies/middleware authoritative.
11. Convert domain-rule failures into predictable validation/flash responses rather than uncaught 500 errors.
12. Expand tests beyond superadmin happy paths: unauthorized 403, cross-location/tenant IDOR, secure download, invalid MIME, file replacement rollback, real contract terms, duplicate/concurrent extension approval, repeat extension, mismatched tenant/contract/room, occupied destination, competing transfers, room-status updates, and forbidden status bypass.
13. Run the focused feature suite and frontend build in an isolated environment after fixes; existing tests do not exercise the identified blockers and do not establish UI correctness.

## Recommendation

**Do not merge these changes into the baseline as currently written.** All three features are **Need Fix**.

The implementation is valuable and should be retained as a working branch: naming, migrations, models, Form Requests, services, routes, Vue structure, and initial tests are directionally consistent with MasterKos. A rewrite is unnecessary. The correct next step is a focused stabilization pass that closes security and domain-integrity blockers before commit.

Suggested acceptance order:

1. Tenant Document secure storage/download and record authorization.
2. Contract Extension truth derivation, locking, duplicate prevention, and lifecycle/pricing rules.
3. Room Transfer eligibility, explicit workflow, row locking, and atomic old/new room consistency.
4. Shared permission-aware frontend integration and data-contract corrections.
5. Negative, authorization, concurrency, and UI/build verification.

Only after those outcomes pass review and tests should the three modules enter the project baseline, preferably as coherent feature commits rather than one opaque dirty-tree snapshot.
