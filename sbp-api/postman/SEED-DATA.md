# Seed Data for Postman

Use these commands to create the minimum data needed for the Postman collection.

## 1. Open Tinker

```powershell
cd f:\Coding\sbp-erp\sbp-api
php artisan tinker
```

## 2. Create minimal records

Paste this into Tinker:

```php
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\User;

$user = User::query()->firstOrCreate(
    ['email' => 'test@example.com'],
    [
        'name' => 'Test User',
        'password' => 'password',
    ],
);

$projectId = (string) Str::uuid();
DB::table('projects')->insertOrIgnore([
    'id' => $projectId,
    'name' => 'Project Postman',
    'created_by' => $user->id,
    'created_at' => now(),
    'updated_at' => now(),
]);

$materialCategoryId = (string) Str::uuid();
DB::table('material_categories')->insertOrIgnore([
    'id' => $materialCategoryId,
    'name' => 'Material Postman',
]);

$materialId = (string) Str::uuid();
DB::table('materials')->insertOrIgnore([
    'id' => $materialId,
    'code' => 'MAT-POSTMAN-001',
    'name' => 'Semen Postman',
    'category_id' => $materialCategoryId,
    'unit' => 'sak',
    'cost_method' => 'fifo',
    'is_active' => true,
]);

$equipmentCategoryId = (string) Str::uuid();
DB::table('equipment_categories')->insertOrIgnore([
    'id' => $equipmentCategoryId,
    'name' => 'Equipment Postman',
]);

$equipmentId = (string) Str::uuid();
DB::table('equipment')->insertOrIgnore([
    'id' => $equipmentId,
    'code' => 'EQ-POSTMAN-001',
    'name' => 'Concrete Mixer Postman',
    'category_id' => $equipmentCategoryId,
    'type' => 'mixer',
    'ownership' => 'own',
    'hourly_rate' => 150000,
    'fuel_rate' => 10,
    'status' => 'available',
]);

$laborTypeId = (string) Str::uuid();
DB::table('labor_types')->insertOrIgnore([
    'id' => $laborTypeId,
    'code' => 'LAB-POSTMAN-001',
    'name' => 'Tukang Postman',
    'daily_rate' => 100000,
]);

[
    'userId' => $user->id,
    'projectId' => $projectId,
    'materialCategoryId' => $materialCategoryId,
    'materialId' => $materialId,
    'equipmentCategoryId' => $equipmentCategoryId,
    'equipmentId' => $equipmentId,
    'laborTypeId' => $laborTypeId,
];
```

## 3. Copy values into Postman environment

Fill these variables in `SBP ERP Local`:

- `email = test@example.com`
- `password = password`
- `userId = {output userId}`
- `projectId = {output projectId}`
- `materialCategoryId = {output materialCategoryId}`
- `materialId = {output materialId}`
- `equipmentCategoryId = {output equipmentCategoryId}`
- `equipmentId = {output equipmentId}`
- `laborTypeId = {output laborTypeId}`

## 4. Suggested Postman run order

1. `Auth / Login`
2. `RAP / Create RAP Header`
3. `RAP / Add Parent RAP Item`
4. `RAP / Add Child RAP Item`
5. `RAP / Add RAP Item With Material` or `RAP / Add Full RAP Item`
6. `RAP / Calculate RAP Header`
7. `RAP / Get RAP Header`
