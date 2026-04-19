# Testing Patterns

**Analysis Date:** 2026-04-19

## Test Framework

**Primary Runner:** PHPUnit 12.5.12

**Configuration:** `phpunit.xml`

**Base Test Class:** `Tests\TestCase` (extends Laravel's `TestCase`)

```php
// tests/TestCase.php
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;
}
```

## Test Dependencies

**Mocking Library:** Mockery 1.6

**Faker:** FakerPHP 1.23

**Assertion:** PHPUnit Framework assertions

## Test Directory Structure

```
tests/
├── TestCase.php                 # Base test class
├── Feature/                     # Integration tests
│   ├── Auth/
│   │   └── LoginTest.php
│   ├── DailyReport/
│   ├── Finance/
│   ├── Master/
│   │   ├── CreateProjectTest.php
│   │   ├── CreateMaterialTest.php
│   │   ├── ProjectDashboardApiTest.php
│   │   ├── PortfolioDashboardApiTest.php
│   │   └── MasterLookupApiTest.php
│   ├── Permission/
│   ├── RAP/
│   └── ExampleTest.php          # Sample/placeholder test
├── Unit/                        # Unit tests
│   ├── Services/
│   │   └── PortfolioDashboardReportingServiceTest.php
│   ├── ExecutiveSummaryServiceTest.php
│   ├── PortfolioSnapshotServiceTest.php
│   ├── PortfolioSummaryServiceTest.php
│   ├── PortfolioTrendServiceTest.php
│   ├── ProjectActionPlanServiceTest.php
│   ├── ProjectPriorityServiceTest.php
│   ├── ProjectRecommendationServiceTest.php
│   ├── ProjectRiskScoringServiceTest.php
│   ├── ProjectRiskSnapshotServiceTest.php
│   ├── ProjectRiskTrendServiceTest.php
│   ├── Approval/
│   ├── NotificationBellTest.php
│   ├── UserNotificationRelationTest.php
│   ├── ExampleTest.php
│   └── Middleware/
└── TestCase.php                  # Base class
```

## Test Organization

### Location Pattern

**Co-located:** Tests are organized alongside feature areas, not by test type only

**Primary Categories:**
- Feature (integration tests): API endpoints, controller flow, permission enforcement
- Unit (isolated tests): Service logic, calculations, risk scoring

### Test File Naming

- Classes: `[Name]Test.php`
- Methods: `test_it_[description]()`

```php
// tests/Feature/Master/CreateProjectTest.php
class CreateProjectTest extends TestCase
{
    public function test_project_can_be_created_via_api(): void
    {
        // test implementation
    }
}
```

## Test Configuration

**File:** `phpunit.xml`

```xml
<testsuite name="Unit">
    <directory>tests/Unit</directory>
</testsuite>
<testsuite name="Feature">
    <directory>tests/Feature</directory>
</testsuite>
```

### Environment Variables

```xml
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="sbp_erp_test"/>
<env name="CACHE_STORE" value="array"/>
<env name="QUEUE_CONNECTION" value="sync"/>
<env name="SESSION_DRIVER" value="array"/>
```

## Test Data Management

### Factories

**Location:** `database/factories/`

**Available Factories:**
- `UserFactory.php`
- `ProjectFactory.php`
- `CoaFactory.php`
- `DailyReportFactory.php`
- `EquipmentFactory.php`
- `LaborTypeFactory.php`
- `ApprovalFlowFactory.php`

**Usage:**
```php
// Create a user
$user = User::factory()->create();

// Create with specific attributes
$project = Project::factory()->create([
    'name' => 'Test Project',
]);
```

### Database Trait

**Trait:** `RefreshDatabase`

```php
// tests/TestCase.php
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;
}
```

**Behavior:** Automatically migrates and rolls back database for each test

## Running Tests

### Run All Tests

```bash
composer test
# or
php artisan test
```

### Run Specific Suite

```bash
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

### Run Specific Test File

```bash
php artisan test --filter=CreateProjectTest
```

### Run Tests with Coverage

```bash
php artisan test --coverage
```

## Test Structure Patterns

### Feature Test Pattern

```php
// tests/Feature/Master/CreateProjectTest.php
class CreateProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_can_be_created_via_api(): void
    {
        // Arrange
        $user = User::query()->create([
            'name' => 'Project Creator',
            'email' => sprintf('creator-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        // Act
        $response = $this->postJson('/api/projects', [
            'name' => 'Project Postman Flow',
            'created_by' => $user->id,
        ]);

        // Assert
        $response->assertCreated()
            ->assertJsonPath('name', 'Project Postman Flow')
            ->assertJsonPath('created_by', $user->id);

        $this->assertDatabaseHas('projects', [
            'name' => 'Project Postman Flow',
            'created_by' => $user->id,
        ]);
    }
}
```

### Unit Test Pattern

```php
// tests/Unit/ExecutiveSummaryServiceTest.php
class ExecutiveSummaryServiceTest extends TestCase
{
    public function test_it_generates_two_paragraph_executive_summary(): void
    {
        // Arrange
        $service = new ExecutiveSummaryService();

        // Act
        $summary = $service->generate([
            'progress_percent' => 76.5,
            'spi' => 1.02,
            'cpi' => 0.98,
            'variance' => 12000,
            'delay_risk' => 'medium',
        ]);

        // Assert
        $this->assertIsString($summary);
        $this->assertStringContainsString("\n\n", $summary);
        $this->assertStringContainsString('Project completion is at 76.50%', $summary);
    }
}
```

## Common Assertions

### Response Assertions

```php
$response->assertStatus(201);
$response->assertCreated();
$response->assertJsonPath('name', 'Test Project');
$response->assertJsonStructure(['data' => ['id', 'name']]);
$response->assertSessionHas('message');
```

### Database Assertions

```php
$this->assertDatabaseHas('projects', ['name' => 'Test Project']);
$this->assertDatabaseMissing('projects', ['name' => 'Deleted Project']);
$this->assertDatabaseCount('projects', 5);
```

### Session Assertions

```php
$this->assertSessionHas('success');
$this->assertSessionHasErrors('email');
```

## Mocking

### Using Mockery

```php
$mock = $this->createMock(ServiceClass::class);
$mock->method('methodName')->willReturn($value);

$this->instance(ServiceClass::class, $mock);
```

### Stubbing Services

```php
// In service container binding
$this->app->bind(ServiceInterface::class, function () {
    return new MockService();
});
```

## Test Coverage

### Well Covered Areas

- Project CRUD operations via API
- Journal balance validation
- Dashboard service logic
- Permission checks
- Portfolio/summary services
- Risk scoring algorithms
- Executive summary generation
- Portfolio trend calculations

### Coverage Gaps

- Auto-journal from daily reports
- Approval flows
- Authorization policies
- Complex transaction scenarios
- Livewire components
- Import services

### Running Coverage Report

```bash
php artisan test --coverage-html=coverage
```

## Best Practices

### AAA Pattern

1. **Arrange** - Set up test data and conditions
2. **Act** - Execute the action being tested
3. **Assert** - Verify the expected outcome

### Test Isolation

- Each test should be independent
- Use factories for test data creation
- Avoid shared state between tests
- Clean up after tests (handled by RefreshDatabase)

### Descriptive Test Names

```php
// Good
public function test_project_can_be_created_via_api(): void

// Bad
public function test_create(): void
```

### Single Assertion Focus

- Each test should verify one behavior
- Use separate tests for different scenarios

### Use RefreshDatabase

- Always use for database tests
- Ensures clean state per test

---

*Testing analysis: 2026-04-19*