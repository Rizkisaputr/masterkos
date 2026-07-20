# KosManager — Database Schema

## Entity Relationship Overview

```
Properties 1─N→ Buildings 1─N→ Floors
Properties 1─N→ Rooms
Properties 1─N→ Expenses
Properties 1─N→ Inventories
Properties 1─N→ Announcements
Properties 1─N→ BoardingRules

RoomTypes 1─N→ Rooms
RoomTypes N─N→ Facilities (via room_type_facilities)

Rooms 1─N→ RoomFacilities
Rooms 1─N→ RoomImages
Rooms 1─N→ Reservations
Rooms 1─N→ RentalContracts
Rooms 1─N→ CheckIns
Rooms 1─N→ CheckOuts
Rooms 1─N→ MeterReadings
Rooms 1─N→ RoomTransfers (new_room / previous_room)

Tenants 1─N→ TenantDocuments
Tenants 1─N→ RentalContracts
Tenants 1─N→ Bills
Tenants 1─N→ Payments
Tenants 1─N→ Deposits
Tenants 1─N→ MeterReadings
Tenants 1─N→ MaintenanceRequests
Tenants 1─N→ Announcements (target)

Users N─N→ Properties (via user_locations)
```

---

## Table Definitions

### `properties` (Lokasi Kos)

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| code | varchar(20) | UNIQUE, NOT NULL |
| name | varchar(255) | NOT NULL |
| slug | varchar(255) | UNIQUE |
| address | text | NULLABLE |
| province | varchar(100) | NULLABLE |
| city | varchar(100) | NULLABLE |
| district | varchar(100) | NULLABLE |
| village | varchar(100) | NULLABLE |
| postal_code | varchar(10) | NULLABLE |
| latitude | decimal(10,7) | NULLABLE |
| longitude | decimal(10,7) | NULLABLE |
| phone | varchar(20) | NULLABLE |
| email | varchar(255) | NULLABLE |
| manager_name | varchar(255) | NULLABLE |
| description | text | NULLABLE |
| cover_image | varchar(255) | NULLABLE |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(city)`, `(is_active)`

---

### `buildings`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| property_id | bigint, unsigned | FK → properties.id, ON DELETE CASCADE |
| code | varchar(20) | UNIQUE |
| name | varchar(255) | NOT NULL |
| description | text | NULLABLE |
| total_floors | int | DEFAULT 0 |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(property_id)`, `(code)`

---

### `floors`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| building_id | bigint, unsigned | FK → buildings.id, ON DELETE CASCADE |
| floor_number | int | NOT NULL |
| name | varchar(255) | NULLABLE |
| description | text | NULLABLE |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(building_id, floor_number)` UNIQUE

---

### `room_types`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| code | varchar(20) | UNIQUE |
| name | varchar(255) | NOT NULL |
| slug | varchar(255) | UNIQUE |
| description | text | NULLABLE |
| default_capacity | int | DEFAULT 1 |
| default_size | decimal(8,2) | NULLABLE (m²) |
| bathroom_type | enum('private','shared','none') | DEFAULT 'private' |
| daily_price | decimal(15,2) | DEFAULT 0 |
| weekly_price | decimal(15,2) | DEFAULT 0 |
| monthly_price | decimal(15,2) | DEFAULT 0 |
| quarterly_price | decimal(15,2) | DEFAULT 0 |
| semiannual_price | decimal(15,2) | DEFAULT 0 |
| annual_price | decimal(15,2) | DEFAULT 0 |
| default_deposit | decimal(15,2) | DEFAULT 0 |
| administration_fee | decimal(15,2) | DEFAULT 0 |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `facilities`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| code | varchar(20) | UNIQUE |
| name | varchar(255) | NOT NULL |
| facility_type | enum('room','public','service') | DEFAULT 'room' |
| description | text | NULLABLE |
| additional_cost | decimal(15,2) | DEFAULT 0 |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `room_type_facilities`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| room_type_id | bigint, unsigned | FK → room_types.id, ON DELETE CASCADE |
| facility_id | bigint, unsigned | FK → facilities.id, ON DELETE CASCADE |
| quantity | int | DEFAULT 1 |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

Index: `(room_type_id, facility_id)` UNIQUE

---

### `rooms`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| property_id | bigint, unsigned | FK → properties.id |
| building_id | bigint, unsigned | FK → buildings.id |
| floor_id | bigint, unsigned | FK → floors.id |
| room_type_id | bigint, unsigned | FK → room_types.id |
| code | varchar(30) | UNIQUE within property |
| room_number | varchar(20) | NOT NULL |
| name | varchar(255) | NULLABLE |
| size | decimal(8,2) | NULLABLE |
| capacity | int | DEFAULT 1 |
| current_price | decimal(15,2) | NOT NULL |
| deposit_amount | decimal(15,2) | DEFAULT 0 |
| status | enum('available','reserved','occupied','will_be_available','maintenance','inactive') | DEFAULT 'available' |
| condition | enum('good','minor_damage','major_damage','renovation') | DEFAULT 'good' |
| description | text | NULLABLE |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(property_id, code)` UNIQUE, `(building_id, floor_id, room_number)` UNIQUE, `(status)`

---

### `room_facilities`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| room_id | bigint, unsigned | FK → rooms.id, ON DELETE CASCADE |
| facility_id | bigint, unsigned | FK → facilities.id |
| quantity | int | DEFAULT 1 |
| condition | varchar(50) | DEFAULT 'good' |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `room_images`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| room_id | bigint, unsigned | FK → rooms.id, ON DELETE CASCADE |
| image | varchar(255) | NOT NULL |
| caption | varchar(255) | NULLABLE |
| is_primary | tinyint(1) | DEFAULT 0 |
| sort_order | int | DEFAULT 0 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `prospective_tenants`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| property_id | bigint, unsigned | FK → properties.id |
| room_type_id | bigint, unsigned | NULLABLE, FK → room_types.id |
| name | varchar(255) | NOT NULL |
| phone | varchar(20) | NULLABLE |
| email | varchar(255) | NULLABLE |
| gender | enum('male','female') | NULLABLE |
| occupation | varchar(255) | NULLABLE |
| origin_city | varchar(100) | NULLABLE |
| planned_check_in_date | date | NULLABLE |
| lead_source | varchar(100) | NULLABLE |
| status | enum('new','contacted','survey','reserved','converted','cancelled','inactive') | DEFAULT 'new' |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `reservations`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| reservation_number | varchar(30) | UNIQUE, NOT NULL |
| prospective_tenant_id | bigint, unsigned | FK → prospective_tenants.id |
| property_id | bigint, unsigned | FK → properties.id |
| room_id | bigint, unsigned | FK → rooms.id |
| planned_check_in_date | date | NOT NULL |
| planned_check_out_date | date | NULLABLE |
| rental_cycle | enum('daily','weekly','monthly','quarterly','semiannual','annual') | DEFAULT 'monthly' |
| rental_duration | int | DEFAULT 1 |
| rental_price | decimal(15,2) | NOT NULL |
| down_payment | decimal(15,2) | DEFAULT 0 |
| deposit_amount | decimal(15,2) | DEFAULT 0 |
| payment_deadline | datetime | NULLABLE |
| status | enum('waiting_payment','paid','confirmed','checked_in','expired','cancelled') | DEFAULT 'waiting_payment' |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(reservation_number)` UNIQUE, `(room_id, status)`

---

### `tenants`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| user_id | bigint, unsigned | NULLABLE, UNIQUE, FK → users.id |
| tenant_number | varchar(30) | UNIQUE, NOT NULL |
| name | varchar(255) | NOT NULL |
| identity_number | varchar(50) | UNIQUE, NULLABLE |
| identity_card_image | varchar(255) | NULLABLE |
| profile_photo | varchar(255) | NULLABLE |
| birth_place | varchar(100) | NULLABLE |
| birth_date | date | NULLABLE |
| gender | enum('male','female') | NULLABLE |
| origin_address | text | NULLABLE |
| phone | varchar(20) | NOT NULL |
| email | varchar(255) | NULLABLE |
| occupation | varchar(255) | NULLABLE |
| institution | varchar(255) | NULLABLE |
| emergency_contact_name | varchar(255) | NULLABLE |
| emergency_contact_phone | varchar(20) | NULLABLE |
| vehicle_number | varchar(20) | NULLABLE |
| vehicle_image | varchar(255) | NULLABLE |
| status | enum('incoming','active','will_leave','checked_out','blocked','inactive') | DEFAULT 'incoming' |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `tenant_documents`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| tenant_id | bigint, unsigned | FK → tenants.id, ON DELETE CASCADE |
| document_type | varchar(50) | NOT NULL |
| document_number | varchar(100) | NULLABLE |
| file_path | varchar(255) | NOT NULL |
| expired_at | date | NULLABLE |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `rental_contracts`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| contract_number | varchar(30) | UNIQUE, NOT NULL |
| tenant_id | bigint, unsigned | FK → tenants.id |
| property_id | bigint, unsigned | FK → properties.id |
| room_id | bigint, unsigned | FK → rooms.id |
| reservation_id | bigint, unsigned | NULLABLE, FK → reservations.id |
| start_date | date | NOT NULL |
| end_date | date | NOT NULL |
| rental_cycle | enum('daily','weekly','monthly','quarterly','semiannual','annual') | NOT NULL |
| rental_duration | int | NOT NULL |
| rental_price | decimal(15,2) | NOT NULL |
| deposit_amount | decimal(15,2) | DEFAULT 0 |
| administration_fee | decimal(15,2) | DEFAULT 0 |
| due_day | int | DEFAULT 1 |
| late_fee_type | enum('none','fixed','daily','percentage') | DEFAULT 'none' |
| late_fee_amount | decimal(15,2) | DEFAULT 0 |
| status | enum('draft','active','expiring','extended','completed','cancelled') | DEFAULT 'draft' |
| contract_file | varchar(255) | NULLABLE |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| approved_by | bigint, unsigned | NULLABLE, FK → users.id |
| approved_at | datetime | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(contract_number)` UNIQUE, `(room_id, start_date, end_date, status)`

---

### `contract_extensions`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| rental_contract_id | bigint, unsigned | FK → rental_contracts.id, ON DELETE CASCADE |
| previous_end_date | date | NOT NULL |
| new_end_date | date | NOT NULL |
| previous_price | decimal(15,2) | NOT NULL |
| new_price | decimal(15,2) | NOT NULL |
| extension_duration | int | NOT NULL |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `room_transfers`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| tenant_id | bigint, unsigned | FK → tenants.id |
| rental_contract_id | bigint, unsigned | FK → rental_contracts.id |
| previous_room_id | bigint, unsigned | FK → rooms.id |
| new_room_id | bigint, unsigned | FK → rooms.id |
| transfer_date | date | NOT NULL |
| additional_cost | decimal(15,2) | DEFAULT 0 |
| refund_amount | decimal(15,2) | DEFAULT 0 |
| reason | text | NULLABLE |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `check_ins`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| rental_contract_id | bigint, unsigned | FK → rental_contracts.id |
| tenant_id | bigint, unsigned | FK → tenants.id |
| room_id | bigint, unsigned | FK → rooms.id |
| check_in_at | datetime | NOT NULL |
| room_condition | text | NULLABLE |
| initial_electricity_meter | decimal(10,2) | DEFAULT 0 |
| initial_water_meter | decimal(10,2) | DEFAULT 0 |
| key_quantity | int | DEFAULT 0 |
| deposit_received | decimal(15,2) | DEFAULT 0 |
| inspection_notes | text | NULLABLE |
| handled_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `check_in_items`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| check_in_id | bigint, unsigned | FK → check_ins.id, ON DELETE CASCADE |
| facility_id | bigint, unsigned | FK → facilities.id |
| quantity | int | DEFAULT 1 |
| condition | varchar(50) | DEFAULT 'good' |
| image | varchar(255) | NULLABLE |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `check_outs`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| rental_contract_id | bigint, unsigned | FK → rental_contracts.id |
| tenant_id | bigint, unsigned | FK → tenants.id |
| room_id | bigint, unsigned | FK → rooms.id |
| check_out_at | datetime | NOT NULL |
| room_condition | text | NULLABLE |
| final_electricity_meter | decimal(10,2) | DEFAULT 0 |
| final_water_meter | decimal(10,2) | DEFAULT 0 |
| damage_cost | decimal(15,2) | DEFAULT 0 |
| unpaid_bill_amount | decimal(15,2) | DEFAULT 0 |
| deposit_amount | decimal(15,2) | DEFAULT 0 |
| deposit_deduction | decimal(15,2) | DEFAULT 0 |
| deposit_refund | decimal(15,2) | DEFAULT 0 |
| inspection_notes | text | NULLABLE |
| handled_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `check_out_items`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| check_out_id | bigint, unsigned | FK → check_outs.id, ON DELETE CASCADE |
| facility_id | bigint, unsigned | FK → facilities.id |
| quantity | int | DEFAULT 1 |
| condition | varchar(50) | DEFAULT 'good' |
| damage_cost | decimal(15,2) | DEFAULT 0 |
| image | varchar(255) | NULLABLE |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `bill_categories`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| code | varchar(20) | UNIQUE |
| name | varchar(255) | NOT NULL |
| description | text | NULLABLE |
| is_recurring | tinyint(1) | DEFAULT 1 |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `bills`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| bill_number | varchar(30) | UNIQUE, NOT NULL |
| tenant_id | bigint, unsigned | FK → tenants.id |
| rental_contract_id | bigint, unsigned | FK → rental_contracts.id |
| property_id | bigint, unsigned | FK → properties.id |
| room_id | bigint, unsigned | FK → rooms.id |
| billing_period_start | date | NOT NULL |
| billing_period_end | date | NOT NULL |
| bill_date | date | NOT NULL |
| due_date | date | NOT NULL |
| subtotal | decimal(15,2) | DEFAULT 0 |
| discount | decimal(15,2) | DEFAULT 0 |
| late_fee | decimal(15,2) | DEFAULT 0 |
| total_amount | decimal(15,2) | DEFAULT 0 |
| paid_amount | decimal(15,2) | DEFAULT 0 |
| remaining_amount | decimal(15,2) | DEFAULT 0 |
| status | enum('draft','unpaid','partial','paid','overdue','cancelled') | DEFAULT 'unpaid' |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(bill_number)` UNIQUE, `(rental_contract_id, billing_period_start, billing_period_end)` UNIQUE (prevent duplicate), `(status)`

---

### `bill_items`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| bill_id | bigint, unsigned | FK → bills.id, ON DELETE CASCADE |
| bill_category_id | bigint, unsigned | FK → bill_categories.id |
| description | varchar(255) | NOT NULL |
| quantity | int | DEFAULT 1 |
| unit_price | decimal(15,2) | DEFAULT 0 |
| total_price | decimal(15,2) | DEFAULT 0 |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `payment_methods`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| code | varchar(20) | UNIQUE |
| name | varchar(255) | NOT NULL |
| type | enum('cash','bank_transfer','qris','ewallet','virtual_account') | NOT NULL |
| account_name | varchar(255) | NULLABLE |
| account_number | varchar(50) | NULLABLE |
| bank_name | varchar(100) | NULLABLE |
| instructions | text | NULLABLE |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `payments`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| payment_number | varchar(30) | UNIQUE, NOT NULL |
| bill_id | bigint, unsigned | FK → bills.id |
| tenant_id | bigint, unsigned | FK → tenants.id |
| payment_method_id | bigint, unsigned | FK → payment_methods.id |
| payment_date | date | NOT NULL |
| amount | decimal(15,2) | NOT NULL |
| proof_image | varchar(255) | NULLABLE |
| reference_number | varchar(100) | NULLABLE |
| status | enum('pending','verified','rejected','cancelled') | DEFAULT 'pending' |
| verified_by | bigint, unsigned | NULLABLE, FK → users.id |
| verified_at | datetime | NULLABLE |
| rejection_reason | text | NULLABLE |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `deposits`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| deposit_number | varchar(30) | UNIQUE, NOT NULL |
| tenant_id | bigint, unsigned | FK → tenants.id |
| rental_contract_id | bigint, unsigned | FK → rental_contracts.id |
| room_id | bigint, unsigned | FK → rooms.id |
| amount | decimal(15,2) | NOT NULL |
| received_date | date | NOT NULL |
| payment_method_id | bigint, unsigned | FK → payment_methods.id |
| status | enum('unpaid','paid','held','partially_refunded','fully_refunded','forfeited') | DEFAULT 'unpaid' |
| deduction_amount | decimal(15,2) | DEFAULT 0 |
| refund_amount | decimal(15,2) | DEFAULT 0 |
| refund_date | date | NULLABLE |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `meter_readings`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| property_id | bigint, unsigned | FK → properties.id |
| room_id | bigint, unsigned | FK → rooms.id |
| tenant_id | bigint, unsigned | FK → tenants.id |
| reading_type | enum('electricity','water') | NOT NULL |
| period | varchar(7) | NOT NULL (YYYY-MM) |
| previous_reading | decimal(10,2) | DEFAULT 0 |
| current_reading | decimal(10,2) | DEFAULT 0 |
| usage | decimal(10,2) | DEFAULT 0 |
| rate | decimal(10,2) | DEFAULT 0 |
| total_cost | decimal(15,2) | DEFAULT 0 |
| meter_image | varchar(255) | NULLABLE |
| reading_date | date | NOT NULL |
| recorded_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

Index: `(room_id, reading_type, period)` UNIQUE

---

### `expense_categories`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| code | varchar(20) | UNIQUE |
| name | varchar(255) | NOT NULL |
| description | text | NULLABLE |
| is_active | tinyint(1) | DEFAULT 1 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `expenses`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| expense_number | varchar(30) | UNIQUE, NOT NULL |
| property_id | bigint, unsigned | FK → properties.id |
| expense_category_id | bigint, unsigned | FK → expense_categories.id |
| expense_date | date | NOT NULL |
| description | text | NOT NULL |
| amount | decimal(15,2) | NOT NULL |
| payment_method_id | bigint, unsigned | FK → payment_methods.id |
| recipient | varchar(255) | NULLABLE |
| receipt_file | varchar(255) | NULLABLE |
| status | enum('draft','paid','cancelled') | DEFAULT 'draft' |
| approved_by | bigint, unsigned | NULLABLE, FK → users.id |
| approved_at | datetime | NULLABLE |
| notes | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `inventories`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| property_id | bigint, unsigned | FK → properties.id |
| room_id | bigint, unsigned | NULLABLE, FK → rooms.id |
| code | varchar(30) | UNIQUE |
| name | varchar(255) | NOT NULL |
| category | varchar(100) | NULLABLE |
| quantity | int | DEFAULT 1 |
| unit | varchar(50) | NULLABLE |
| condition | varchar(50) | DEFAULT 'good' |
| purchase_date | date | NULLABLE |
| purchase_price | decimal(15,2) | DEFAULT 0 |
| warranty_expired_at | date | NULLABLE |
| image | varchar(255) | NULLABLE |
| status | enum('available','in_use','damaged','disposed') | DEFAULT 'available' |
| notes | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `maintenance_requests`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| request_number | varchar(30) | UNIQUE, NOT NULL |
| property_id | bigint, unsigned | FK → properties.id |
| room_id | bigint, unsigned | NULLABLE, FK → rooms.id |
| tenant_id | bigint, unsigned | NULLABLE, FK → tenants.id |
| category | varchar(100) | NULLABLE |
| title | varchar(255) | NOT NULL |
| description | text | NULLABLE |
| priority | enum('low','medium','high','urgent') | DEFAULT 'medium' |
| status | enum('reported','scheduled','in_progress','waiting_material','completed','cancelled') | DEFAULT 'reported' |
| reported_at | datetime | NOT NULL |
| scheduled_at | datetime | NULLABLE |
| started_at | datetime | NULLABLE |
| completed_at | datetime | NULLABLE |
| assigned_to | bigint, unsigned | NULLABLE, FK → users.id |
| estimated_cost | decimal(15,2) | DEFAULT 0 |
| actual_cost | decimal(15,2) | DEFAULT 0 |
| resolution | text | NULLABLE |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `maintenance_attachments`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| maintenance_request_id | bigint, unsigned | FK → maintenance_requests.id, ON DELETE CASCADE |
| file_path | varchar(255) | NOT NULL |
| file_type | varchar(50) | NULLABLE |
| caption | varchar(255) | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `announcements`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| title | varchar(255) | NOT NULL |
| content | text | NOT NULL |
| target_type | enum('all','property','building','floor','room','tenant') | DEFAULT 'all' |
| property_id | bigint, unsigned | NULLABLE, FK → properties.id |
| building_id | bigint, unsigned | NULLABLE, FK → buildings.id |
| floor_id | bigint, unsigned | NULLABLE, FK → floors.id |
| room_id | bigint, unsigned | NULLABLE, FK → rooms.id |
| tenant_id | bigint, unsigned | NULLABLE, FK → tenants.id |
| published_at | datetime | NULLABLE |
| expired_at | datetime | NULLABLE |
| is_active | tinyint(1) | DEFAULT 1 |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `boarding_rules`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| property_id | bigint, unsigned | FK → properties.id |
| title | varchar(255) | NOT NULL |
| content | text | NOT NULL |
| effective_date | date | NULLABLE |
| sanction | text | NULLABLE |
| is_active | tinyint(1) | DEFAULT 1 |
| created_by | bigint, unsigned | FK → users.id |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |
| deleted_at | timestamp | NULLABLE |

---

### `business_profiles`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| business_name | varchar(255) | NULLABLE |
| owner_name | varchar(255) | NULLABLE |
| address | text | NULLABLE |
| phone | varchar(20) | NULLABLE |
| email | varchar(255) | NULLABLE |
| logo | varchar(255) | NULLABLE |
| tax_number | varchar(50) | NULLABLE |
| invoice_prefix | varchar(20) | NULLABLE |
| payment_instructions | text | NULLABLE |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

---

### `user_locations`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| user_id | bigint, unsigned | FK → users.id, ON DELETE CASCADE |
| property_id | bigint, unsigned | FK → properties.id, ON DELETE CASCADE |
| is_primary | tinyint(1) | DEFAULT 0 |
| created_at | timestamp | NULLABLE |
| updated_at | timestamp | NULLABLE |

Index: `(user_id, property_id)` UNIQUE

---

### `activity_logs`

| Column | Type | Constraints |
|--------|------|-------------|
| id | bigint, unsigned, auto_increment | PK |
| user_id | bigint, unsigned | NULLABLE, FK → users.id, ON DELETE SET NULL |
| action | varchar(50) | NOT NULL (created, updated, deleted, restored, verified, rejected, etc.) |
| module | varchar(50) | NOT NULL |
| record_id | bigint, unsigned | NULLABLE |
| old_values | json | NULLABLE |
| new_values | json | NULLABLE |
| ip_address | varchar(45) | NULLABLE |
| user_agent | text | NULLABLE |
| created_at | timestamp | NULLABLE |

Index: `(user_id)`, `(module, record_id)`, `(created_at)`

---

## Spatie Permission Tables (auto-generated)

- `permissions` — id, name, guard_name, created_at, updated_at
- `roles` — id, name, guard_name, created_at, updated_at
- `model_has_roles` — role_id, model_type, model_id
- `model_has_permissions` — permission_id, model_type, model_id
- `role_has_permissions` — permission_id, role_id

---

## Index Summary

| Table | Index |
|-------|-------|
| properties | `(city)`, `(is_active)` |
| buildings | `(property_id)`, `(code)` |
| floors | `(building_id, floor_number)` UNIQUE |
| room_type_facilities | `(room_type_id, facility_id)` UNIQUE |
| rooms | `(property_id, code)` UNIQUE, `(building_id, floor_id, room_number)` UNIQUE, `(status)` |
| reservations | `(reservation_number)` UNIQUE, `(room_id, status)` |
| tenants | `(tenant_number)` UNIQUE, `(identity_number)` UNIQUE |
| rental_contracts | `(contract_number)` UNIQUE, `(room_id, status)` |
| bills | `(bill_number)` UNIQUE, `(rental_contract_id, period_start, period_end)` UNIQUE, `(status)` |
| payments | `(payment_number)` UNIQUE |
| deposits | `(deposit_number)` UNIQUE |
| meter_readings | `(room_id, reading_type, period)` UNIQUE |
| expenses | `(expense_number)` UNIQUE |
| maintenance_requests | `(request_number)` UNIQUE |
| activity_logs | `(user_id)`, `(module, record_id)`, `(created_at)` |
| user_locations | `(user_id, property_id)` UNIQUE |
