# KPI Test Project Seed + Postman Payloads

This dataset is isolated to one dedicated project:

- `project_id`: `9c27fa51-0e5a-44ab-bf22-3d6e9c95d301`
- `project_name`: `Project KPI Test Dedicated`

## 1) Seed using Laravel seeder

```bash
cd /f/Coding/sbp-erp/sbp-api
php artisan db:seed --class=Database\\Seeders\\KpiTestProjectSeeder
```

> Or run full seed: `php artisan db:seed`

## 2) Optional raw SQL inserts (PostgreSQL)

```sql
-- Use only if you want SQL-based seeding instead of Laravel seeder.
-- IDs and values are same as KpiTestProjectSeeder.

INSERT INTO projects (id, name, created_by, created_at, updated_at)
VALUES ('9c27fa51-0e5a-44ab-bf22-3d6e9c95d301', 'Project KPI Test Dedicated', (SELECT id FROM users ORDER BY created_at ASC LIMIT 1), NOW(), NOW())
ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, updated_at = NOW();

INSERT INTO rap_headers (id, project_id, version, revision_number, status, total_value, created_by, created_at, updated_at)
VALUES (
  '9c27fa51-0e5a-44ab-bf22-3d6e9c95d307',
  '9c27fa51-0e5a-44ab-bf22-3d6e9c95d301',
  1,
  0,
  'approved',
  81520000,
  (SELECT id FROM users ORDER BY created_at ASC LIMIT 1),
  NOW(),
  NOW()
)
ON CONFLICT (id) DO UPDATE SET total_value = EXCLUDED.total_value, updated_at = NOW();

INSERT INTO rap_items (id, rap_header_id, parent_id, code, description, unit, volume_planned, sort_order, level, created_at, updated_at)
VALUES
('9c27fa51-0e5a-44ab-bf22-3d6e9c95d308','9c27fa51-0e5a-44ab-bf22-3d6e9c95d307',NULL,'A.1','Pekerjaan Timbunan Zona A','m3',30,1,1,NOW(),NOW()),
('9c27fa51-0e5a-44ab-bf22-3d6e9c95d309','9c27fa51-0e5a-44ab-bf22-3d6e9c95d307',NULL,'A.2','Pekerjaan Timbunan Zona B','m3',28,2,1,NOW(),NOW()),
('9c27fa51-0e5a-44ab-bf22-3d6e9c95d30a','9c27fa51-0e5a-44ab-bf22-3d6e9c95d307',NULL,'A.3','Pekerjaan Timbunan Zona C','m3',30,3,1,NOW(),NOW())
ON CONFLICT (id) DO UPDATE SET volume_planned = EXCLUDED.volume_planned, updated_at = NOW();

INSERT INTO daily_reports (id, project_id, report_date, shift, weather, weather_impact, created_by, status, approval_level, created_at, updated_at)
VALUES (
  '9c27fa51-0e5a-44ab-bf22-3d6e9c95d30b',
  '9c27fa51-0e5a-44ab-bf22-3d6e9c95d301',
  '2026-04-12',
  'day',
  'clear',
  'none',
  (SELECT id FROM users ORDER BY created_at ASC LIMIT 1),
  'approved',
  4,
  NOW(),
  NOW()
)
ON CONFLICT (id) DO UPDATE SET status = EXCLUDED.status, updated_at = NOW();

INSERT INTO daily_report_work_items (id, daily_report_id, rap_item_id, volume_planned, volume_actual, deviation, cumulative_volume, labor_count, calculation_result, created_at, updated_at)
VALUES
('9c27fa51-0e5a-44ab-bf22-3d6e9c95d501','9c27fa51-0e5a-44ab-bf22-3d6e9c95d30b','9c27fa51-0e5a-44ab-bf22-3d6e9c95d308',30,4.5,-25.5,4.5,'{"crew_a":4}','{"note":"KPI test seed item A"}',NOW(),NOW()),
('9c27fa51-0e5a-44ab-bf22-3d6e9c95d502','9c27fa51-0e5a-44ab-bf22-3d6e9c95d30b','9c27fa51-0e5a-44ab-bf22-3d6e9c95d309',28,3.9,-24.1,3.9,'{"crew_b":3}','{"note":"KPI test seed item B"}',NOW(),NOW()),
('9c27fa51-0e5a-44ab-bf22-3d6e9c95d503','9c27fa51-0e5a-44ab-bf22-3d6e9c95d30b','9c27fa51-0e5a-44ab-bf22-3d6e9c95d30a',30,4.8,-25.2,4.8,'{"crew_c":3}','{"note":"KPI test seed item C"}',NOW(),NOW())
ON CONFLICT (id) DO UPDATE SET volume_actual = EXCLUDED.volume_actual, cumulative_volume = EXCLUDED.cumulative_volume, updated_at = NOW();
```

## 3) Sample Postman API payloads

Use base URL: `{{baseUrl}}`

### A. Create RAP Header

`POST {{baseUrl}}/api/rap`

```json
{
  "project_id": "9c27fa51-0e5a-44ab-bf22-3d6e9c95d301",
  "version": 1,
  "revision_number": 0,
  "status": "approved",
  "created_by": "{{userId}}"
}
```

### B. Add RAP Item A

`POST {{baseUrl}}/api/rap/{{rapHeaderId}}/items`

```json
{
  "code": "A.1",
  "description": "Pekerjaan Timbunan Zona A",
  "unit": "m3",
  "volume_planned": 30,
  "sort_order": 1,
  "level": 1,
  "materials": [
    {
      "material_id": "{{materialId}}",
      "quantity_per_unit": 0.45,
      "unit_price": 500000,
      "waste_factor": 0
    }
  ]
}
```

### C. Add RAP Item B

`POST {{baseUrl}}/api/rap/{{rapHeaderId}}/items`

```json
{
  "code": "A.2",
  "description": "Pekerjaan Timbunan Zona B",
  "unit": "m3",
  "volume_planned": 28,
  "sort_order": 2,
  "level": 1,
  "materials": [
    {
      "material_id": "{{materialId}}",
      "quantity_per_unit": 0.40,
      "unit_price": 500000,
      "waste_factor": 0
    }
  ]
}
```

### D. Add RAP Item C

`POST {{baseUrl}}/api/rap/{{rapHeaderId}}/items`

```json
{
  "code": "A.3",
  "description": "Pekerjaan Timbunan Zona C",
  "unit": "m3",
  "volume_planned": 30,
  "sort_order": 3,
  "level": 1,
  "materials": [
    {
      "material_id": "{{materialId}}",
      "quantity_per_unit": 0.42,
      "unit_price": 500000,
      "waste_factor": 0
    }
  ]
}
```

### E. Create Daily Report

`POST {{baseUrl}}/api/projects/{{projectId}}/daily-reports`

```json
{
  "report_date": "2026-04-12",
  "shift": "day",
  "weather": "clear",
  "weather_impact": "none",
  "created_by": "{{userId}}",
  "approval_level": 4
}
```

### F. Add Daily Report Work Item entries

`POST {{baseUrl}}/api/projects/{{projectId}}/daily-reports/{{dailyReportId}}/work-items`

Item A:

```json
{
  "rap_item_id": "{{rapItemAId}}",
  "volume_planned": 30,
  "volume_actual": 4.5,
  "deviation": -25.5,
  "cumulative_volume": 4.5,
  "labor_count": { "crew_a": 4 },
  "calculation_result": { "note": "KPI test seed item A" }
}
```

Item B:

```json
{
  "rap_item_id": "{{rapItemBId}}",
  "volume_planned": 28,
  "volume_actual": 3.9,
  "deviation": -24.1,
  "cumulative_volume": 3.9,
  "labor_count": { "crew_b": 3 },
  "calculation_result": { "note": "KPI test seed item B" }
}
```

Item C:

```json
{
  "rap_item_id": "{{rapItemCId}}",
  "volume_planned": 30,
  "volume_actual": 4.8,
  "deviation": -25.2,
  "cumulative_volume": 4.8,
  "labor_count": { "crew_c": 3 },
  "calculation_result": { "note": "KPI test seed item C" }
}
```

### G. Add Equipment usage

`POST {{baseUrl}}/api/projects/{{projectId}}/daily-reports/{{dailyReportId}}/equipment`

```json
{
  "equipment_id": "{{equipmentId}}",
  "hm_start": 100,
  "hm_end": 110.2,
  "condition": "normal",
  "operator_name": "Operator KPI",
  "fuel_filled": 75
}
```

### H. Add Labor

`POST {{baseUrl}}/api/projects/{{projectId}}/daily-reports/{{dailyReportId}}/labor`

```json
{
  "labor_type_id": "{{laborTypeId}}",
  "quantity": 10
}
```

### I. Add Material usage

`POST {{baseUrl}}/api/projects/{{projectId}}/daily-reports/{{dailyReportId}}/material-usage`

```json
{
  "material_id": "{{materialId}}",
  "quantity": 13
}
```

### J. Create auto journal

`POST {{baseUrl}}/api/projects/{{projectId}}/daily-reports/{{dailyReportId}}/auto-journal`

No body required.

### K. Check dashboard KPI

`GET {{baseUrl}}/api/projects/{{projectId}}/dashboard`

Expected (approx):

- `rap_total`: `81520000`
- `actual_cost`: `11050000`
- `progress_percent`: `15`
- `cpi`: `1.1066`

## 4) Formula check

- Planned volume = `30 + 28 + 30 = 88`
- Actual volume = `4.5 + 3.9 + 4.8 = 13.2`
- Progress = `13.2 / 88 = 15%`
- Earned Value = `81,520,000 x 15% = 12,228,000`
- Actual Cost = `2,550,000 + 2,000,000 + 6,500,000 = 11,050,000`
- CPI = `12,228,000 / 11,050,000 = 1.1066`
