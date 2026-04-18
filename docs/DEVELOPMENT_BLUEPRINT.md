# 🏗️ DEVELOPMENT BLUEPRINT — ERP Konstruksi & Quarry

## PT. Setio Budi Putera

> **Versi:** 2.0.0 | **Tanggal:** April 2026 | **Status:** Development Complete - Priority 2 & 3 Features Implemented  
> **Stack:** Laravel 11 + PostgreSQL 15 + Flutter | **Scope:** 3 Proyek, 1 Quarry, 1 Borrow Pit

---

## 📋 DAFTAR ISI

1. [Overview Sistem](#1-overview-sistem)
2. [Arsitektur Teknologi](#2-arsitektur-teknologi)
3. [Database Schema](#3-database-schema)
4. [ERD Diagram](#4-erd-diagram)
5. [RAP Structure](#5-rap-structure)
6. [Laporan Harian](#6-laporan-harian)
7. [Quarry Management](#7-quarry-management)
8. [Keuangan Double Entry](#8-keuangan-double-entry)
9. [Approval Workflow](#9-approval-workflow)
10. [AI Predictions & Alerts](#10-ai-predictions--alerts)
11. [API Reference](#11-api-reference)
12. [Roadmap Implementasi](#12-roadmap-implementasi)

---

## 1. Overview Sistem

### 1.1 Tujuan

ERP terintegrasi untuk mengelola 3 proyek konstruksi, 1 quarry, 1 borrow pit, dengan keuangan double entry dan laporan harian mobile.

### 1.2 Prinsip Desain

| Prinsip                           | Penjelasan                                         |
| --------------------------------- | -------------------------------------------------- |
| Lapangan sederhana, kantor pintar | Input mobile minimal, analisis detail di dashboard |
| Single source of truth            | Satu data, semua modul terintegrasi                |
| Auto journal                      | Transaksi lapangan → jurnal otomatis               |
| Offline-first mobile              | Input tanpa internet, sync saat online             |

### 1.3 Entitas Operasional

```
┌─────────────────────────────────────────────────────┐
│                  PT. Setio Budi Putera               │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐          │
│  │ Proyek 1 │  │ Proyek 2 │  │ Proyek 3 │          │
│  └────┬─────┘  └────┬─────┘  └────┬─────┘          │
│       └──────────────┼──────────────┘               │
│               ┌──────┴──────┐                       │
│               │   QUARRY    │  ┌─────────────┐      │
│               │             │  │ BORROW PIT  │      │
│               └─────────────┘  └─────────────┘      │
│  ┌─────────────────────────────────────────────┐   │
│  │         KANTOR PUSAT (Overhead)             │   │
│  └─────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────┘
```

### 1.4 Role & User Level

| Role               | Deskripsi             | Akses                                      |
| ------------------ | --------------------- | ------------------------------------------ |
| **Admin**          | Administrator sistem  | Full access                                |
| **Manager**        | Direksi / GM          | Semua proyek, Approval tertinggi, Keuangan |
| **PM**             | Project Manager       | Approval level 3, Proyek assigned          |
| **Site Manager**   | Penanggung jawab site | Approval level 2, Validasi laporan         |
| **Mandor**         | Mandor lapangan       | Approval level 1, Input laporan            |
| **Operator**       | Operator alat         | Input HM alat, Foto                        |
| **Admin Quarry**   | Pengelola quarry      | Input produksi quarry                      |
| **Admin Keuangan** | Staff keuangan        | Input jurnal, Laporan                      |

---

## 2. Arsitektur Teknologi

| Layer            | Teknologi                 | Keterangan                     |
| ---------------- | ------------------------- | ------------------------------ |
| **Backend**      | Laravel 11                | PHP 8.2+, RESTful API          |
| **Database**     | PostgreSQL 15+            | JSON columns, Window functions |
| **Mobile**       | Flutter 3.x               | Android & iOS, offline-first   |
| **Frontend Web** | Blade + Livewire / Vue.js | Dashboard admin                |
| **Storage**      | Local / S3                | Upload foto, dokumen           |
| **Queue**        | Redis / Database          | Async jobs                     |

---

## 3. Database Schema

### 3.1 Naming Convention

| Elemen      | Convention         | Contoh          |
| ----------- | ------------------ | --------------- |
| Table       | snake_case, plural | `daily_reports` |
| Column      | snake_case         | `created_at`    |
| Primary Key | `id` (UUID)        | `id`            |
| Foreign Key | `{singular}_id`    | `project_id`    |

---

### 3.2 GROUP 1: Master / Core (12 tabel)

#### users

| Column      | Type         | Constraint       |
| ----------- | ------------ | ---------------- |
| id          | UUID         | PK               |
| username    | VARCHAR(50)  | UNIQUE, NOT NULL |
| email       | VARCHAR(100) | UNIQUE           |
| password    | VARCHAR(255) | NOT NULL         |
| full_name   | VARCHAR(100) | NOT NULL         |
| phone       | VARCHAR(20)  |                  |
| employee_id | VARCHAR(20)  | UNIQUE           |
| is_active   | BOOLEAN      | DEFAULT true     |
| created_at  | TIMESTAMP    |                  |
| updated_at  | TIMESTAMP    |                  |
| deleted_at  | TIMESTAMP    | SOFT DELETE      |

#### roles

| Column       | Type         | Constraint       |
| ------------ | ------------ | ---------------- |
| id           | UUID         | PK               |
| name         | VARCHAR(50)  | UNIQUE, NOT NULL |
| display_name | VARCHAR(100) | NOT NULL         |
| description  | TEXT         |                  |
| sort_order   | INTEGER      |                  |

#### user_roles (Pivot)

| Column     | Type | Constraint                  |
| ---------- | ---- | --------------------------- |
| id         | UUID | PK                          |
| user_id    | UUID | FK → users.id               |
| role_id    | UUID | FK → roles.id               |
| project_id | UUID | FK → projects.id (nullable) |

#### projects

| Column            | Type          | Constraint                                  |
| ----------------- | ------------- | ------------------------------------------- |
| id                | UUID          | PK                                          |
| code              | VARCHAR(20)   | UNIQUE                                      |
| name              | VARCHAR(200)  | NOT NULL                                    |
| location          | TEXT          |                                             |
| city              | VARCHAR(100)  |                                             |
| province          | VARCHAR(100)  |                                             |
| start_date        | DATE          |                                             |
| end_date          | DATE          |                                             |
| extended_end_date | DATE          |                                             |
| progress_planned  | DECIMAL(5,2)  | (%)                                         |
| progress_actual   | DECIMAL(5,2)  | (%)                                         |
| status            | ENUM          | planning/active/on-hold/completed/cancelled |
| owner_name        | VARCHAR(200)  |                                             |
| contract_value    | DECIMAL(16,2) |                                             |

#### quarries

| Column              | Type          | Constraint                |
| ------------------- | ------------- | ------------------------- |
| id                  | UUID          | PK                        |
| code                | VARCHAR(20)   | UNIQUE                    |
| name                | VARCHAR(200)  | NOT NULL                  |
| type                | ENUM          | quarry/borrow_pit         |
| location            | TEXT          |                           |
| capacity            | DECIMAL(14,2) | (m³ available)            |
| production_capacity | DECIMAL(10,2) | (m³/hari)                 |
| status              | ENUM          | active/inactive/exhausted |

#### materials

| Column      | Type         | Constraint                  |
| ----------- | ------------ | --------------------------- |
| id          | UUID         | PK                          |
| code        | VARCHAR(20)  | UNIQUE                      |
| name        | VARCHAR(100) | NOT NULL                    |
| category_id | UUID         | FK → material_categories.id |
| unit        | VARCHAR(20)  | m³/ton/sak/liter            |
| cost_method | ENUM         | fifo/average DEFAULT fifo   |
| is_active   | BOOLEAN      | DEFAULT true                |

#### material_categories

| Column    | Type        | Constraint                             |
| --------- | ----------- | -------------------------------------- |
| id        | UUID        | PK                                     |
| name      | VARCHAR(50) | NOT NULL                               |
| parent_id | UUID        | FK → material_categories.id (nullable) |

#### equipment

| Column      | Type          | Constraint                          |
| ----------- | ------------- | ----------------------------------- |
| id          | UUID          | PK                                  |
| code        | VARCHAR(20)   | UNIQUE                              |
| name        | VARCHAR(100)  | NOT NULL                            |
| category_id | UUID          | FK → equipment_categories.id        |
| type        | VARCHAR(50)   | excavator/grader/mixer              |
| ownership   | ENUM          | own/rent DEFAULT own                |
| hourly_rate | DECIMAL(12,2) | rate per jam                        |
| fuel_rate   | DECIMAL(10,2) | liter/jam                           |
| status      | ENUM          | available/in-use/maintenance/broken |

#### equipment_categories

| Column | Type        | Constraint |
| ------ | ----------- | ---------- |
| id     | UUID        | PK         |
| name   | VARCHAR(50) | NOT NULL   |

#### labor_types

| Column     | Type          | Constraint |
| ---------- | ------------- | ---------- |
| id         | UUID          | PK         |
| code       | VARCHAR(20)   | UNIQUE     |
| name       | VARCHAR(50)   | NOT NULL   |
| daily_rate | DECIMAL(10,2) | referensi  |

#### vendors

| Column    | Type         | Constraint                         |
| --------- | ------------ | ---------------------------------- |
| id        | UUID         | PK                                 |
| code      | VARCHAR(20)  | UNIQUE                             |
| name      | VARCHAR(200) | NOT NULL                           |
| type      | ENUM         | supplier/subcontractor/transporter |
| phone     | VARCHAR(20)  |                                    |
| is_active | BOOLEAN      | DEFAULT true                       |

#### coa (Chart of Accounts)

| Column         | Type         | Constraint                             |
| -------------- | ------------ | -------------------------------------- |
| id             | UUID         | PK                                     |
| code           | VARCHAR(10)  | UNIQUE                                 |
| name           | VARCHAR(200) | NOT NULL                               |
| parent_id      | UUID         | FK → coa.id (nullable)                 |
| type           | ENUM         | asset/liability/equity/revenue/expense |
| normal_balance | ENUM         | debit/credit                           |
| level          | INTEGER      | 1/2/3 depth                            |
| is_active      | BOOLEAN      | DEFAULT true                           |

---

### 3.3 GROUP 2: RAP (6 tabel)

#### rap_headers

| Column          | Type          | Constraint                              |
| --------------- | ------------- | --------------------------------------- |
| id              | UUID          | PK                                      |
| project_id      | UUID          | FK → projects.id                        |
| version         | INTEGER       | DEFAULT 1                               |
| revision_number | INTEGER       | DEFAULT 0                               |
| status          | ENUM          | draft/pending_approval/approved/revised |
| total_value     | DECIMAL(18,2) |                                         |
| created_by      | UUID          | FK → users.id                           |

#### rap_items

| Column         | Type          | Constraint                   |
| -------------- | ------------- | ---------------------------- |
| id             | UUID          | PK                           |
| rap_header_id  | UUID          | FK → rap_headers.id          |
| parent_id      | UUID          | FK → rap_items.id (nullable) |
| code           | VARCHAR(20)   | A.1.1, A.1.2                 |
| description    | TEXT          |                              |
| unit           | VARCHAR(20)   | m³/m²/ton/ls                 |
| volume_planned | DECIMAL(14,4) |                              |
| sort_order     | INTEGER       |                              |
| level          | INTEGER       | 1=group, 2=sub, 3=item       |

#### rap_materials

| Column            | Type          | Constraint           |
| ----------------- | ------------- | -------------------- |
| id                | UUID          | PK                   |
| rap_item_id       | UUID          | FK → rap_items.id    |
| material_id       | UUID          | FK → materials.id    |
| quantity_per_unit | DECIMAL(14,6) | kebutuhan per satuan |
| unit_price        | DECIMAL(14,2) | harga satuan         |
| total_quantity    | DECIMAL(14,6) | volume × qty         |
| total_cost        | DECIMAL(16,2) | total_qty × price    |
| waste_factor      | DECIMAL(5,2)  | %                    |

#### rap_equipment

| Column         | Type          | Constraint               |
| -------------- | ------------- | ------------------------ |
| id             | UUID          | PK                       |
| rap_item_id    | UUID          | FK → rap_items.id        |
| equipment_id   | UUID          | FK → equipment.id        |
| hours_per_unit | DECIMAL(10,4) | jam per satuan pekerjaan |
| hourly_rate    | DECIMAL(12,2) |                          |
| total_hours    | DECIMAL(14,4) | volume × hours           |
| total_cost     | DECIMAL(16,2) | total_hours × rate       |

#### rap_labor_rates

| Column        | Type          | Constraint               |
| ------------- | ------------- | ------------------------ |
| id            | UUID          | PK                       |
| rap_item_id   | UUID          | FK → rap_items.id        |
| labor_type_id | UUID          | FK → labor_types.id      |
| rate_per_unit | DECIMAL(14,2) | upah borongan per satuan |
| total_cost    | DECIMAL(16,2) | volume × rate            |

#### rap_overheads

| Column      | Type          | Constraint                          |
| ----------- | ------------- | ----------------------------------- |
| id          | UUID          | PK                                  |
| rap_item_id | UUID          | FK → rap_items.id (nullable=global) |
| description | VARCHAR(200)  |                                     |
| type        | ENUM          | percentage/fixed                    |
| value       | DECIMAL(10,4) | % atau nominal                      |
| apply_to    | ENUM          | material/labor/equipment/subtotal   |
| total_cost  | DECIMAL(16,2) |                                     |

---

### 3.4 GROUP 3: Laporan Harian Proyek (7 tabel)

#### daily_reports

| Column         | Type    | Constraint                        |
| -------------- | ------- | --------------------------------- |
| id             | UUID    | PK                                |
| project_id     | UUID    | FK → projects.id                  |
| report_date    | DATE    |                                   |
| shift          | ENUM    | day/night DEFAULT day             |
| weather        | ENUM    | clear/cloudy/rain/heavy_rain      |
| weather_impact | ENUM    | none/minor/major                  |
| created_by     | UUID    | FK → users.id                     |
| status         | ENUM    | draft/submitted/approved/rejected |
| approval_level | INTEGER | 0-4                               |

#### daily_report_work_items

| Column             | Type          | Constraint              |
| ------------------ | ------------- | ----------------------- |
| id                 | UUID          | PK                      |
| daily_report_id    | UUID          | FK → daily_reports.id   |
| rap_item_id        | UUID          | FK → rap_items.id       |
| volume_planned     | DECIMAL(14,4) |                         |
| volume_actual      | DECIMAL(14,4) |                         |
| deviation          | DECIMAL(14,4) | actual - planned        |
| cumulative_volume  | DECIMAL(14,4) | total s/d hari ini      |
| labor_count        | JSON          | {"tukang":10,"kenek":5} |
| calculation_result | JSON          | auto-calculated         |

#### daily_report_equipment

| Column          | Type          | Constraint              |
| --------------- | ------------- | ----------------------- |
| id              | UUID          | PK                      |
| daily_report_id | UUID          | FK → daily_reports.id   |
| equipment_id    | UUID          | FK → equipment.id       |
| hm_start        | DECIMAL(10,2) | HM awal                 |
| hm_end          | DECIMAL(10,2) | HM akhir                |
| hm_used         | DECIMAL(10,2) | end - start             |
| condition       | ENUM          | normal/warning/critical |
| operator_name   | VARCHAR(100)  |                         |
| fuel_filled     | DECIMAL(10,2) | liter BBM               |

> **Validasi:** hm_end >= hm_start, hm_used <= 24

#### daily_report_equipment_photos

| Column             | Type          | Constraint                     |
| ------------------ | ------------- | ------------------------------ |
| id                 | UUID          | PK                             |
| equipment_usage_id | UUID          | FK → daily_report_equipment.id |
| photo_type         | ENUM          | hm_start/hm_end/condition      |
| photo_path         | VARCHAR(500)  |                                |
| latitude           | DECIMAL(10,7) | GPS                            |
| longitude          | DECIMAL(10,7) | GPS                            |
| captured_at        | TIMESTAMP     |                                |

#### daily_report_labor

| Column          | Type    | Constraint            |
| --------------- | ------- | --------------------- |
| id              | UUID    | PK                    |
| daily_report_id | UUID    | FK → daily_reports.id |
| labor_type_id   | UUID    | FK → labor_types.id   |
| quantity        | INTEGER | jumlah pekerja        |

#### daily_report_material_usage

| Column          | Type          | Constraint            |
| --------------- | ------------- | --------------------- |
| id              | UUID          | PK                    |
| daily_report_id | UUID          | FK → daily_reports.id |
| material_id     | UUID          | FK → materials.id     |
| quantity        | DECIMAL(14,4) |                       |

#### daily_report_photos

| Column          | Type          | Constraint                    |
| --------------- | ------------- | ----------------------------- |
| id              | UUID          | PK                            |
| daily_report_id | UUID          | FK → daily_reports.id         |
| photo_type      | ENUM          | before/after/problem/progress |
| photo_path      | VARCHAR(500)  |                               |
| caption         | VARCHAR(500)  |                               |
| latitude        | DECIMAL(10,7) | GPS                           |
| longitude       | DECIMAL(10,7) | GPS                           |

---

### 3.5 GROUP 4: Quarry & Borrow Pit (6 tabel)

#### quarry_daily_reports

| Column      | Type | Constraint                        |
| ----------- | ---- | --------------------------------- |
| id          | UUID | PK                                |
| quarry_id   | UUID | FK → quarries.id                  |
| report_date | DATE |                                   |
| weather     | ENUM | clear/cloudy/rain/heavy_rain      |
| created_by  | UUID | FK → users.id                     |
| status      | ENUM | draft/submitted/approved/rejected |

#### quarry_production

| Column           | Type          | Constraint                   |
| ---------------- | ------------- | ---------------------------- |
| id               | UUID          | PK                           |
| quarry_report_id | UUID          | FK → quarry_daily_reports.id |
| material_id      | UUID          | FK → materials.id            |
| stock_pile_id    | UUID          | FK → stock_piles.id          |
| volume_produced  | DECIMAL(14,4) |                              |
| quality          | ENUM          | good/reject/substandard      |

#### quarry_equipment_usage

| Column           | Type          | Constraint                   |
| ---------------- | ------------- | ---------------------------- |
| id               | UUID          | PK                           |
| quarry_report_id | UUID          | FK → quarry_daily_reports.id |
| equipment_id     | UUID          | FK → equipment.id            |
| hm_start         | DECIMAL(10,2) |                              |
| hm_end           | DECIMAL(10,2) |                              |
| hm_used          | DECIMAL(10,2) | GENERATED                    |
| fuel_filled      | DECIMAL(10,2) |                              |

#### quarry_equipment_photos

| Column             | Type         | Constraint                     |
| ------------------ | ------------ | ------------------------------ |
| id                 | UUID         | PK                             |
| equipment_usage_id | UUID         | FK → quarry_equipment_usage.id |
| photo_type         | ENUM         | hm_start/hm_end/condition      |
| photo_path         | VARCHAR(500) |                                |

#### quarry_fuel_usage

| Column           | Type          | Constraint                   |
| ---------------- | ------------- | ---------------------------- |
| id               | UUID          | PK                           |
| quarry_report_id | UUID          | FK → quarry_daily_reports.id |
| equipment_id     | UUID          | FK → equipment.id            |
| fuel_type        | VARCHAR(50)   | solar/bensin                 |
| quantity         | DECIMAL(10,2) | liter                        |
| unit_cost        | DECIMAL(10,2) | harga/liter                  |
| total_cost       | DECIMAL(12,2) | qty × cost                   |

#### quarry_labor

| Column           | Type    | Constraint                   |
| ---------------- | ------- | ---------------------------- |
| id               | UUID    | PK                           |
| quarry_report_id | UUID    | FK → quarry_daily_reports.id |
| labor_type_id    | UUID    | FK → labor_types.id          |
| quantity         | INTEGER |                              |

---

### 3.6 GROUP 5: Material & Stock (8 tabel)

#### stock_piles

| Column     | Type          | Constraint                  |
| ---------- | ------------- | --------------------------- |
| id         | UUID          | PK                          |
| quarry_id  | UUID          | FK → quarries.id (nullable) |
| project_id | UUID          | FK → projects.id (nullable) |
| name       | VARCHAR(100)  | Stockpile A, B              |
| capacity   | DECIMAL(14,2) | m³                          |

#### stocks

| Column        | Type          | Constraint               |
| ------------- | ------------- | ------------------------ |
| id            | UUID          | PK                       |
| location_type | ENUM          | quarry/project/warehouse |
| location_id   | UUID          | FK polymorphic           |
| material_id   | UUID          | FK → materials.id        |
| quantity      | DECIMAL(14,4) |                          |
| unit_cost_avg | DECIMAL(12,2) |                          |

#### stock_batches

| Column        | Type          | Constraint                   |
| ------------- | ------------- | ---------------------------- |
| id            | UUID          | PK                           |
| stock_id      | UUID          | FK → stocks.id               |
| source_type   | ENUM          | production/purchase/transfer |
| quantity_in   | DECIMAL(14,4) |                              |
| quantity_out  | DECIMAL(14,4) | DEFAULT 0                    |
| remaining_qty | DECIMAL(14,4) | GENERATED                    |
| unit_cost     | DECIMAL(12,2) | FIFO cost                    |
| batch_date    | DATE          |                              |

#### material_requests

| Column       | Type        | Constraint                                  |
| ------------ | ----------- | ------------------------------------------- |
| id           | UUID        | PK                                          |
| project_id   | UUID        | FK → projects.id                            |
| request_code | VARCHAR(20) | UNIQUE                                      |
| request_date | DATE        |                                             |
| requested_by | UUID        | FK → users.id                               |
| priority     | ENUM        | normal/urgent/critical                      |
| status       | ENUM        | draft/submitted/approved/fulfilled/rejected |

#### material_request_items

| Column              | Type          | Constraint                |
| ------------------- | ------------- | ------------------------- |
| id                  | UUID          | PK                        |
| material_request_id | UUID          | FK → material_requests.id |
| material_id         | UUID          | FK → materials.id         |
| quantity_requested  | DECIMAL(14,4) |                           |
| quantity_approved   | DECIMAL(14,4) | DEFAULT 0                 |
| source              | ENUM          | quarry/supplier/transfer  |

#### deliveries

| Column                   | Type          | Constraint                            |
| ------------------------ | ------------- | ------------------------------------- |
| id                       | UUID          | PK                                    |
| delivery_code            | VARCHAR(20)   | UNIQUE SJ-20260401-001                |
| material_request_item_id | UUID          | FK → material_request_items.id        |
| delivery_date            | DATE          |                                       |
| source_type              | ENUM          | quarry/project/supplier               |
| destination_type         | ENUM          | project/warehouse                     |
| vehicle_number           | VARCHAR(20)   |                                       |
| driver_name              | VARCHAR(100)  |                                       |
| status                   | ENUM          | pending/in-transit/delivered/received |
| quantity_dispatched      | DECIMAL(14,4) |                                       |
| quantity_received        | DECIMAL(14,4) |                                       |

#### delivery_items

| Column      | Type          | Constraint         |
| ----------- | ------------- | ------------------ |
| id          | UUID          | PK                 |
| delivery_id | UUID          | FK → deliveries.id |
| material_id | UUID          | FK → materials.id  |
| quantity    | DECIMAL(14,4) |                    |
| unit_cost   | DECIMAL(12,2) |                    |

#### stock_mutations

| Column           | Type          | Constraint                 |
| ---------------- | ------------- | -------------------------- |
| id               | UUID          | PK                         |
| mutation_code    | VARCHAR(30)   | UNIQUE                     |
| mutation_date    | TIMESTAMP     |                            |
| source_type      | ENUM          | production/quarry/supplier |
| destination_type | ENUM          | project/quarry/warehouse   |
| material_id      | UUID          | FK → materials.id          |
| quantity         | DECIMAL(14,4) | +in / -out                 |
| reference_type   | VARCHAR(50)   | delivery/production        |
| reference_id     | UUID          |                            |
| unit_cost        | DECIMAL(12,2) |                            |
| created_by       | UUID          | FK → users.id              |

---

### 3.7 GROUP 6: Keuangan (8 tabel)

#### journal_entries

| Column         | Type        | Constraint                   |
| -------------- | ----------- | ---------------------------- |
| id             | UUID        | PK                           |
| journal_code   | VARCHAR(20) | UNIQUE JE-20260401-001       |
| journal_date   | DATE        |                              |
| description    | TEXT        |                              |
| reference_type | VARCHAR(50) | daily_report/advance/payment |
| reference_id   | UUID        |                              |
| source         | ENUM        | auto/manual                  |
| posted         | BOOLEAN     | DEFAULT false                |
| fiscal_month   | INTEGER     |                              |
| fiscal_year    | INTEGER     |                              |

#### journal_lines

| Column           | Type          | Constraint                     |
| ---------------- | ------------- | ------------------------------ |
| id               | UUID          | PK                             |
| journal_entry_id | UUID          | FK → journal_entries.id        |
| coa_id           | UUID          | FK → coa.id                    |
| dr_amount        | DECIMAL(16,2) | DEFAULT 0                      |
| cr_amount        | DECIMAL(16,2) | DEFAULT 0                      |
| project_id       | UUID          | FK → projects.id (cost center) |
| quarry_id        | UUID          | FK → quarries.id (cost center) |
| description      | TEXT          |                                |

> **Validasi:** SUM(dr) = SUM(cr) per journal_entry

#### advance_payments

| Column          | Type          | Constraint                 |
| --------------- | ------------- | -------------------------- |
| id              | UUID          | PK                         |
| project_id      | UUID          | FK → projects.id           |
| advance_number  | VARCHAR(30)   | UNIQUE                     |
| advance_date    | DATE          |                            |
| amount          | DECIMAL(16,2) |                            |
| status          | ENUM          | received/utilized/returned |
| utilized_amount | DECIMAL(16,2) | DEFAULT 0                  |

#### mandor_advances

| Column          | Type          | Constraint                       |
| --------------- | ------------- | -------------------------------- |
| id              | UUID          | PK                               |
| project_id      | UUID          | FK → projects.id                 |
| mandor_name     | VARCHAR(100)  |                                  |
| advance_number  | VARCHAR(30)   | UNIQUE                           |
| advance_date    | DATE          |                                  |
| amount          | DECIMAL(16,2) |                                  |
| status          | ENUM          | given/utilizing/settled/overpaid |
| utilized_amount | DECIMAL(16,2) | DEFAULT 0                        |

#### cash_bons

| Column              | Type          | Constraint                               |
| ------------------- | ------------- | ---------------------------------------- |
| id                  | UUID          | PK                                       |
| project_id          | UUID          | FK → projects.id                         |
| cashbon_number      | VARCHAR(30)   | UNIQUE                                   |
| request_date        | DATE          |                                          |
| requested_by        | UUID          | FK → users.id                            |
| amount              | DECIMAL(16,2) |                                          |
| purpose             | TEXT          |                                          |
| status              | ENUM          | requested/approved/given/settled/overdue |
| settlement_deadline | DATE          |                                          |

#### cashbon_settlements

| Column           | Type          | Constraint                  |
| ---------------- | ------------- | --------------------------- |
| id               | UUID          | PK                          |
| cashbon_id       | UUID          | FK → cash_bons.id           |
| settlement_date  | DATE          |                             |
| amount           | DECIMAL(16,2) |                             |
| expense_category | VARCHAR(50)   | bbm/konsumsi/material       |
| receipt_paths    | JSON          | array foto nota             |
| status           | ENUM          | submitted/approved/rejected |

#### intercompany_transactions

| Column           | Type          | Constraint              |
| ---------------- | ------------- | ----------------------- |
| id               | UUID          | PK                      |
| transaction_code | VARCHAR(30)   | UNIQUE                  |
| transaction_date | DATE          |                         |
| from_entity_type | ENUM          | project/quarry/office   |
| from_entity_id   | UUID          |                         |
| to_entity_type   | ENUM          | project/quarry/office   |
| to_entity_id     | UUID          |                         |
| amount           | DECIMAL(16,2) |                         |
| journal_entry_id | UUID          | FK → journal_entries.id |

#### intercompany_balances

| Column           | Type          | Constraint            |
| ---------------- | ------------- | --------------------- |
| id               | UUID          | PK                    |
| period_month     | INTEGER       |                       |
| period_year      | INTEGER       |                       |
| from_entity_type | ENUM          | project/quarry/office |
| from_entity_id   | UUID          |                       |
| to_entity_type   | ENUM          | project/quarry/office |
| to_entity_id     | UUID          |                       |
| opening_balance  | DECIMAL(16,2) |                       |
| debit            | DECIMAL(16,2) |                       |
| credit           | DECIMAL(16,2) |                       |
| closing_balance  | DECIMAL(16,2) | GENERATED             |

---

### 3.8 GROUP 7: Approval (3 tabel)

#### approval_flows

| Column    | Type         | Constraint                            |
| --------- | ------------ | ------------------------------------- |
| id        | UUID         | PK                                    |
| flow_name | VARCHAR(100) |                                       |
| module    | VARCHAR(50)  | daily_report/material_request/cashbon |
| levels    | JSON         | [{"level":1,"role":"mandor"},...]     |

#### approvals

| Column          | Type        | Constraint                |
| --------------- | ----------- | ------------------------- |
| id              | UUID        | PK                        |
| approvable_type | VARCHAR(50) | daily_reports/cash_bons   |
| approvable_id   | UUID        |                           |
| flow_id         | UUID        | FK → approval_flows.id    |
| current_level   | INTEGER     | DEFAULT 0                 |
| status          | ENUM        | pending/approved/rejected |

#### approval_history

| Column           | Type      | Constraint                  |
| ---------------- | --------- | --------------------------- |
| id               | UUID      | PK                          |
| approval_id      | UUID      | FK → approvals.id           |
| level            | INTEGER   |                             |
| approver_user_id | UUID      | FK → users.id               |
| action           | ENUM      | approved/rejected/delegated |
| action_at        | TIMESTAMP |                             |
| comments         | TEXT      |                             |

---

### 3.9 GROUP 8: AI Predictions & Alerts (5 tabel)

#### project_schedules

| Column           | Type         | Constraint            |
| ---------------- | ------------ | --------------------- |
| id               | UUID         | PK                    |
| project_id       | UUID         | FK → projects.id      |
| rap_item_id      | UUID         | FK → rap_items.id     |
| planned_start    | DATE         |                       |
| planned_end      | DATE         |                       |
| actual_start     | DATE         |                       |
| actual_end       | DATE         |                       |
| progress_planned | DECIMAL(5,2) |                       |
| progress_actual  | DECIMAL(5,2) |                       |
| predecessors     | JSON         | array of schedule IDs |
| is_critical      | BOOLEAN      | DEFAULT false         |

#### project_alerts

| Column       | Type         | Constraint                         |
| ------------ | ------------ | ---------------------------------- |
| id           | UUID         | PK                                 |
| project_id   | UUID         | FK → projects.id                   |
| alert_type   | ENUM         | over_budget/delay/shortage/anomaly |
| severity     | ENUM         | info/warning/critical              |
| title        | VARCHAR(200) |                                    |
| message      | TEXT         |                                    |
| triggered_by | VARCHAR(50)  | rule_id/ai_model                   |
| is_resolved  | BOOLEAN      | DEFAULT false                      |
| resolved_at  | TIMESTAMP    |                                    |

#### ai_model_configs

| Column         | Type         | Constraint                                 |
| -------------- | ------------ | ------------------------------------------ |
| id             | UUID         | PK                                         |
| model_name     | VARCHAR(100) |                                            |
| model_type     | ENUM         | rule_based/linear_regression/random_forest |
| parameters     | JSON         |                                            |
| is_active      | BOOLEAN      | DEFAULT true                               |
| accuracy_score | DECIMAL(5,4) |                                            |

#### ai_predictions

| Column          | Type         | Constraint                            |
| --------------- | ------------ | ------------------------------------- |
| id              | UUID         | PK                                    |
| project_id      | UUID         | FK → projects.id                      |
| prediction_type | ENUM         | profit_forecast/completion_date/delay |
| predicted_value | JSON         | {value, min, max}                     |
| confidence      | DECIMAL(5,2) | 0-100%                                |
| prediction_date | DATE         |                                       |
| actual_value    | JSON         | diisi saat realisasi                  |

#### prediction_metrics_cache

| Column      | Type          | Constraint                 |
| ----------- | ------------- | -------------------------- |
| id          | UUID          | PK                         |
| project_id  | UUID          | FK → projects.id           |
| metric_date | DATE          |                            |
| spi         | DECIMAL(6,4)  | Schedule Performance Index |
| cpi         | DECIMAL(6,4)  | Cost Performance Index     |
| ev          | DECIMAL(16,2) | Earned Value               |
| pv          | DECIMAL(16,2) | Planned Value              |
| ac          | DECIMAL(16,2) | Actual Cost                |
| eac         | DECIMAL(16,2) | Estimate at Completion     |
| etc         | DECIMAL(16,2) | Estimate to Complete       |
| computed_at | TIMESTAMP     |                            |

---

## 4. ERD Diagram

```mermaid
erDiagram
    users ||--o{ user_roles : has
    roles ||--o{ user_roles : has
    projects ||--o{ rap_headers : has
    projects ||--o{ daily_reports : has
    projects ||--o{ material_requests : has
    quarries ||--o{ quarry_daily_reports : has
    material_categories ||--o{ materials : has
    equipment_categories ||--o{ equipment : has
    rap_headers ||--o{ rap_items : contains
    rap_items ||--o{ rap_materials : has
    rap_items ||--o{ rap_equipment : has
    rap_items ||--o{ rap_labor_rates : has
    rap_items ||--o{ rap_overheads : has
    rap_materials }o--|| materials : uses
    rap_equipment }o--|| equipment : uses
    rap_labor_rates }o--|| labor_types : references
    daily_reports ||--o{ daily_report_work_items : has
    daily_reports ||--o{ daily_report_equipment : has
    daily_reports ||--o{ daily_report_labor : has
    daily_reports ||--o{ daily_report_material_usage : has
    daily_reports ||--o{ daily_report_photos : has
    daily_report_equipment ||--o{ daily_report_equipment_photos : has
    quarry_daily_reports ||--o{ quarry_production : has
    quarry_daily_reports ||--o{ quarry_equipment_usage : has
    quarry_daily_reports ||--o{ quarry_fuel_usage : has
    materials ||--o{ stocks : stored_as
    stocks ||--o{ stock_batches : has
    material_requests ||--o{ material_request_items : has
    material_request_items ||--o{ deliveries : fulfilled_by
    deliveries ||--o{ delivery_items : contains
    journal_entries ||--o{ journal_lines : contains
    journal_lines }o--|| coa : references
    coa ||--o{ coa : parent-child
    approval_flows ||--o{ approvals : uses
    approvals ||--o{ approval_history : has
    projects ||--o{ project_alerts : generates
    projects ||--o{ ai_predictions : has
    projects ||--o{ prediction_metrics_cache : has
    projects ||--o{ project_schedules : has
```

---

## 5. RAP Structure

### 5.1 Hierarki RAP

```
RAP PROYEK ABC (v1)
├── A. PEKERJAAN PERSIAPAN
│   ├── A.1 Mobilisasi (ls)
│   │   ├── Alat: Truck 10h, Crane 5h
│   │   └── Upah Borongan: Rp 5.000.000
│   └── A.2 Pembersihan (m²)
├── B. PEKERJAAN GALIAN
│   └── B.1 Galian Pondasi (m³)
│       ├── Alat: Excavator 0.5h/m³
│       ├── Upah: Rp 25.000/m³
│       └── Overhead: 10%
└── C. PEKERJAAN BETON
    └── C.1 Beton K-300 (m³)
        ├── Material: Semen 8sak, Pasir 0.5m³, Batu 0.8m³
        ├── Alat: Concrete Mixer 2h
        ├── Upah: Rp 350.000/m³
        └── Overhead: 10%
```

### 5.2 Contoh Perhitungan

```
ITEM: Beton K-300 | Volume: 50 m³

MATERIAL (per 1 m³):
  Semen:  8 × Rp 75.000  = Rp 600.000
  Pasir:  0.5 × Rp 150.000 = Rp 75.000
  Batu:   0.8 × Rp 200.000 = Rp 160.000
  Subtotal Material: Rp 835.000/m³

ALAT (per 1 m³):
  Concrete Mixer: 2h × Rp 150.000 = Rp 300.000
  Motor Grader:   0.5h × Rp 200.000 = Rp 100.000
  Subtotal Alat:   Rp 400.000/m³

UPAH BORONGAN: Rp 350.000/m³
SUBTOTAL LANGSUNG: Rp 1.585.000/m³
OVERHEAD (10%): Rp 158.500/m³
HARGA TOTAL: Rp 1.743.500/m³
TOTAL ITEM (50 m³): Rp 87.175.000
```

---

## 6. Laporan Harian

### 6.1 Flow Input

```
1. Mandor buka app → pilih proyek + tanggal
2. Input cuaca (cerah/hujan)
3. Input realisasi per item RAP → volume
4. Input tenaga kerja → jumlah per jenis
5. Input alat → HM awal + foto → HM akhir + foto
6. Submit → Pending Approval (Mandor → SM → PM → Manager)
```

### 6.2 Validasi

| Rule                    | Action            |
| ----------------------- | ----------------- |
| HM akhir >= HM awal     | Block submit      |
| HM used <= 24 jam       | Warning jika > 24 |
| Foto HM wajib           | Block tanpa foto  |
| GPS dalam radius proyek | Warning jika jauh |

---

## 7. Quarry Management

### 7.1 Quarry vs Borrow Pit

| Aspek       | Quarry               | Borrow Pit                    |
| ----------- | -------------------- | ----------------------------- |
| Kepemilikan | Milik sendiri        | Pinjam                        |
| Durasi      | Jangka panjang       | Sementara                     |
| Costing     | Full cost accounting | Biaya pengambilan + transport |

### 7.2 Flow Material → Proyek

```
1. Proyek buat Request → Approval
2. Quarry prepare → Cek stok
3. Delivery Created → SJ-20260415-001
4. Proyek terima → Upload foto
5. Auto Journal:
   Quarry: Dr. Piutang / Cr. Pendapatan
   Proyek: Dr. Persediaan / Cr. Hutang
```

---

## 8. Keuangan Double Entry

### 8.1 COA Structure

```
1. ASET
   1101 Kas Kecil
   1103 Bank BCA
   1111 Uang Muka Mandor
   1112 Cashbon Outstanding
   1121 Piutang Afiliasi
   1201 Persediaan Quarry
   1202 Persediaan Proyek

2. LIABILITAS
   2101 Hutang Usaha
   2102 Hutang Borongan
   2111 Hutang Afiliasi
   2121 Uang Muka Proyek

3. EKUITAS
   3101 Modal Disetor
   3301 Laba Periode Berjalan

4. PENDAPATAN
   4101 Pendapatan Proyek
   4201 Pendapatan Quarry
   4301 Pendapatan Internal

5. BEBAN
   5101 Beban Material Proyek
   5102 Beban Tenaga Kerja
   5103 Beban Peralatan
   5104 Beban Overhead
   5201 Beban Produksi Quarry
```

### 8.2 Journal Examples

**Produksi Quarry:**

```
Dr. Persediaan Quarry         Rp 44.869.000
    Cr. Beban Produksi               Rp 33.000.000
    Cr. Beban BBM                    Rp  5.800.000
    Cr. Beban Gaji                   Rp  1.990.000
    Cr. Accrued Overhead             Rp  4.079.000
```

**Kiriman ke Proyek (Rp 6.000.000):**

```
 Quarry:                        Proyek:
Dr. Piutang Proyek Rp 6M      Dr. Persediaan Rp 6M
    Cr. Pendapatan      Rp 6M      Cr. Hutang Quarry Rp 6M
```

**Realisasi Pekerjaan:**

```
Dr. Beban Material           Rp 83.500.000
Dr. Beban Peralatan           Rp 40.000.000
Dr. Beban Tenaga Kerja        Rp  3.500.000
Dr. Beban Overhead            Rp 12.700.000
    Cr. Persediaan Material          Rp 83.500.000
    Cr. Alokasi Peralatan            Rp 40.000.000
    Cr. Hutang Borongan              Rp  3.500.000
    Cr. Accrued Overhead             Rp 12.700.000
```

**Uang Muka Mandor:**

```
Berikan:                      Progres masuk:
Dr. UM Mandor  Rp 5M          Dr. Beban TK  Rp 10M
    Cr. Bank     Rp 5M            Cr. UM Mandor   Rp 5M
                                  Cr. Hutang      Rp 5M
```

---

## 9. Approval Workflow

### 9.1 Configuration

```json
{
  "daily_report": [
    { "level": 1, "role": "mandor" },
    { "level": 2, "role": "site_manager" },
    { "level": 3, "role": "project_manager" },
    { "level": 4, "role": "manager" }
  ],
  "cashbon": [
    { "level": 1, "role": "mandor" },
    { "level": 2, "role": "site_manager" },
    { "level": 3, "role": "manager" }
  ]
}
```

---

## 10. AI Predictions & Alerts

### 10.1 Phase 1: Rule-Based Alerts

| Alert             | Trigger            | Severity    |
| ----------------- | ------------------ | ----------- |
| Over Budget       | Cost > 110% RAP    | 🔴 Critical |
| Schedule Delay    | SPI < 0.90         | 🟡 Warning  |
| SPI < 0.75        |                    | 🔴 Critical |
| Material Shortage | Stok < 3 hari      | 🟡 Warning  |
| Mandor Overpaid   | Dibayar > progress | 🔴 Critical |

### 10.2 Phase 2: Earned Value (EVM)

```
SPI = EV / PV    (1.0 = on schedule)
CPI = EV / AC    (1.0 = on budget)
EAC = BAC / CPI  (Estimate at Completion)
ETC = EAC - AC   (Estimate to Complete)
```

### 10.3 Dashboard Example

```
SPI: 0.87 ⚠️ (Di bawah rencana)
CPI: 0.92 ⚠️ (Sedikit over budget)
Planned: ███████████████████░░░ 75%
Actual:  ████████████████░░░░░░ 65%
BAC:  Rp 1.000.000.000
EAC:  Rp 1.086.956.522 (+8.7%)
Prediksi Selesai: 18 Juli 2026 (+18 hari)
Confidence: 82%
```

---

## 11. API Reference

### 11.1 Auth

```
POST /api/v1/auth/login
Body: { "username": "...", "password": "..." }
Header: Authorization: Bearer {token}
```

### 11.2 Mobile Proyek Endpoints

```
GET     /api/v1/projects/{id}/daily-reports
POST    /api/v1/projects/{id}/daily-reports
POST    /api/v1/projects/{id}/daily-reports/{id}/submit
POST    /api/v1/projects/{id}/daily-reports/{id}/equipment
POST    /api/v1/projects/{id}/daily-reports/{id}/equipment/{id}/photo
POST    /api/v1/projects/{id}/daily-reports/{id}/work-items
POST    /api/v1/projects/{id}/daily-reports/{id}/labor
GET     /api/v1/projects/{id}/material-requests
POST    /api/v1/projects/{id}/material-requests
GET     /api/v1/projects/{id}/dashboard
GET     /api/v1/projects/{id}/alerts
```

### 11.3 Mobile Quarry Endpoints

```
GET     /api/v1/quarries/{id}/daily-reports
POST    /api/v1/quarries/{id}/daily-reports
POST    /api/v1/quarries/{id}/daily-reports/{id}/production
POST    /api/v1/quarries/{id}/daily-reports/{id}/equipment
POST    /api/v1/quarries/{id}/daily-reports/{id}/equipment/{id}/photo
POST    /api/v1/quarries/{id}/daily-reports/{id}/fuel
GET     /api/v1/quarries/{id}/stock
POST    /api/v1/quarries/{id}/deliveries
```

### 11.4 Web Dashboard Endpoints

```
GET     /api/v1/dashboard                    — Semua proyek
GET     /api/v1/projects                      — List proyek
POST    /api/v1/rap                           — Create RAP
GET     /api/v1/finance/journal               — Jurnal
POST    /api/v1/finance/journal               — Create manual
GET     /api/v1/finance/reports               — Laporan
GET     /api/v1/alerts                        — Semua alert
```

---

## 12. Roadmap Implementasi

### Phase 1 — MVP (Bulan 1-2)

| Prioritas | Fitur                                                         |
| --------- | ------------------------------------------------------------- |
| ✅        | Master Data (User, Role, Proyek, Quarry, Material, Alat, COA) |
| ✅        | RAP (create, edit, versioning)                                |
| ✅        | Laporan Harian Proyek Mobile (volume, alat, tenaga, foto)     |
| ✅        | Tracking Material Dasar (stok per lokasi)                     |
| ✅        | Auto Journal dari daily report                                |

### Phase 2 (Bulan 3-4)

| Prioritas | Fitur                                            |
| --------- | ------------------------------------------------ |
| ✅        | Mobile Quarry App (produksi, alat, BBM, foto HM) |
| ✅        | Material Request + Approval Workflow             |
| ✅        | Delivery & Surat Jalan Digital                   |
| ✅        | Borrow Pit Management                            |
| ✅        | Intercompany Accounting                          |

### Phase 3 (Bulan 5-6)

| Prioritas | Fitur                                   |
| --------- | --------------------------------------- |
| ✅        | Keuangan Proyek Full (Budget vs Actual) |
| ✅        | Advance & Cashbon Management            |
| ✅        | Dashboard Direksi, PM, Quarry           |
| ✅        | Earned Value Analysis (SPI/CPI)         |
| ✅        | Rule-Based Alerts                       |

### Phase 4 (Bulan 7-8)

| Prioritas | Fitur                               |
| --------- | ----------------------------------- |
| ✅        | Full ERP (Konsolidasi, GL, Laporan) |
| ✅        | AI Predictions (Linear Regression)  |
| ✅        | Machine Learning Pipeline (Phase 3) |
| ✅        | Advanced Reporting & Export         |
| ✅        | OCR Foto HM (Future)                |
