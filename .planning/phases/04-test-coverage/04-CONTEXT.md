# Phase 4: Test Coverage - Context

**Gathered:** 2026-04-18
**Status:** Ready for planning

<domain>
## Phase Boundary

Achieve comprehensive test coverage for critical business logic:
- AutoJournalFromDailyReportService balance checking
- Approval flow edge cases
- ProjectPolicy permission combinations

</domain>

<decisions>
## Implementation Decisions

### TEST-01: AutoJournalFromDailyReportService Tests
- **D-01:** Test structure = Unit tests in tests/Unit/ (following existing pattern)
- **D-02:** Mock strategy = Mock external dependencies (DailyReport, Coa, JournalEntry models)
- **D-03:** Balance checking tests should verify: total_cost=0 throws, debit!=credit throws, successful journal creation
- **D-04:** Test data approach = Use factories where available, inline data for edge cases

### TEST-02: Approval Flow Tests
- **D-05:** Test structure = Feature tests (existing pattern in tests/Feature/)
- **D-06:** Edge cases to cover: missing approval flow, duplicate approval, status transitions
- **D-07:** Test data approach = Factories for Approval, ApprovalFlow models

### TEST-03: ProjectPolicy Tests
- **D-08:** Test structure = Unit tests (existing pattern)
- **D-09:** Permission combinations: viewAny, view, create, update, delete with various role combinations
- **D-10:** Mock strategy = Mock User with Spatie permissions

### Testing Standards (Application-wide)
- **D-11:** Follow existing naming: `<Module><Component>Test.php`
- **D-12:** Use refreshDatabase or transactions for DB tests
- **D-13:** Assertion style: expectException for error cases, assertDatabaseHas for persistence

### Claude's Discretion
- Test file naming convention details
- Exact assertion message matching
- Whether to add integration tests alongside unit tests

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Existing Test Structure
- `tests/TestCase.php` — Base test class
- `tests/Feature/Master/CreateProjectTest.php` — Example feature test pattern
- `tests/Unit/ProjectRiskScoringServiceTest.php` — Example unit test pattern

### Target Services (for test coverage)
- `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php` — Needs TEST-01
- `app/Domain/Approval/Services/DailyReportApprovalService.php` — Needs TEST-02
- `app/Policies/ProjectPolicy.php` — Needs TEST-03

### Models for Factories
- `app/Domain/Approval/Models/Approval.php`
- `app/Domain/Approval/Models/ApprovalFlow.php`
- `app/Domain/Finance/Models/JournalEntry.php`

</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- Base TestCase exists in tests/TestCase.php
- Existing unit tests in tests/Unit/ follow consistent pattern
- Existing feature tests in tests/Feature/ follow consistent pattern

### Established Patterns
- Naming: `<Module><Component>Test.php`
- Base: extends TestCase, uses CreatesApplication
- DB: refreshDatabase() for persistence tests

### Integration Points
- Tests connect to existing service layer
- Factories available for many models

</code_context>

<specifics>
## Specific Ideas

All tests should follow the existing test file structure patterns already established in the codebase.

No additional specific requirements — open to standard Laravel/PHPUnit approaches.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope

</deferred>

---

*Phase: 04-test-coverage*
*Context gathered: 2026-04-18*