# Testing

**Analysis Date:** 2026-04-17

## Test Framework

**Primary:** PHPUnit 12.x

**Configuration:** `phpunit.xml`

**Base Test Class:** `Tests\TestCase`

## Test Structure

**Location:** `tests/`

```
tests/
  Feature/
    Auth/
    DailyReport/
    Finance/
    Master/
    Permission/
    ProjectSetup/
    RAP/
  Unit/
    Services/
```

## Test Categories

### Feature Tests

**Purpose:** Integration testing across layers

**Examples:**
- `tests/Feature/DailyReport/DailyReportModuleTest.php`
- `tests/Feature/Master/CreateProjectTest.php`
- `tests/Feature/Finance/JournalApiTest.php`

**Coverage Areas:**
- API endpoints
- Controller flow
- Service integration
- Permission enforcement

### Unit Tests

**Purpose:** Isolated business logic testing

**Examples:**
- `tests/Unit/ProjectRiskScoringServiceTest.php`
- `tests/Unit/PortfolioSummaryServiceTest.php`
- `tests/Unit/ProjectRecommendationServiceTest.php`

**Coverage Areas:**
- Service logic
- Calculations
- Risk scoring algorithms

## Running Tests

**Command:**
```bash
composer test
# or
php artisan test
```

**Individual Test:**
```bash
php artisan test --filter=ProjectTest
```

## Test Coverage

**Current Coverage Status:** Partial

**Well Covered:**
- Project CRUD operations
- Journal balance validation
- Permission checks
- Dashboard services

**Less Covered:**
- Auto-journal from daily reports
- Approval flows
- Authorization policies (Policy classes)
- Complex transactions

## Test Data

**Factories:** `database/factories/`

**Seeders:** `database/seeders/`

**In-Memory:** SQLite for testing

## Best Practices

### Principle

**Arrange-Act-Assert (AAA):**

```php
public function test_it_creates_project()
{
    // Arrange
    $user = User::factory()->create();
    
    // Act
    $response = $this->actingAs($user)
        ->post('/api/projects', ['name' => 'Test']);
    
    // Assert
    $response->assertStatus(201);
}
```

### Isolation

- Each test should be independent
- Use factories for setup
- Clean up after tests

### Assertions

**Common Assertions:**
- `$response->assertStatus(200)`
- `$response->assertJsonStructure()`
- `$this->assertDatabaseHas()`

## Mocking

**Pattern:** Mock external services where needed

**Tools:** PHP Mockery

## Notes

- Tests use `RefreshDatabase` or `InMemoryDatabase` trait
- API tests use Sanctum token authentication
- Permission tests verify Spatie permissions
- Transaction tests verify balance (debit === credit)

---

*Testing analysis: 2026-04-17*