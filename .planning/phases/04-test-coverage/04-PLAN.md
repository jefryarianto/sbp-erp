# Phase 4: Test Coverage - Plan

**Status:** Draft
**Phase:** 4 (Test Coverage)
**Goal:** Achieve comprehensive test coverage for critical business logic

---

## Implementation

### TEST-01: AutoJournalFromDailyReportService Tests

Create unit tests in `tests/Unit/Finance/AutoJournalFromDailyReportServiceTest.php`:

**Tests to implement:**
1. `test_execute_throws_when_total_cost_is_zero` - Verify ValidationException when total cost = 0
2. `test_execute_throws_when_debit_not_equal_credit` - Verify balance validation
3. `test_execute_creates_journal_with_correct_lines` - Verify journal creation with all cost types
4. `test_execute_throws_for_duplicate_auto_journal` - Verify duplicate prevention
5. `test_calculate_equipment_cost_uses_hourly_rate` - Equipment cost calculation
6. `test_calculate_labor_cost_uses_daily_rate` - Labor cost calculation
7. `test_calculate_material_cost_resolves_from_rap` - Material cost calculation with RAP fallback
8. `test_execute_throws_when_required_coa_missing` - Missing COA error handling

### TEST-02: Approval Flow Tests

Create feature tests in `tests/Feature/Approval/ApprovalFlowTest.php`:

**Tests to implement:**
1. `test_cannot_submit_without_approval_flow` - Missing approval flow validation
2. `test_cannot_duplicate_approval` - Duplicate approval prevention
3. `test_approval_status_transitions_correctly` - Status: pending -> approved/rejected
4. `test_approval_respects_hierarchy` - Multi-level approval flow

### TEST-03: ProjectPolicy Tests

Create unit tests in `tests/Unit/Policies/ProjectPolicyTest.php`:

**Tests to implement:**
1. `test_view_any_allowed_for_admin` - Super admin can view all
2. `test_view_allowed_for_project_member` - Project member can view own
3. `test_update_requires_proper_permission` - Update permission check
4. `test_delete_restricted_to_admin` - Delete restricted to admin
5. `test_view_other_project_requires_global_permission` - Cross-project access

---

## Verification

- [ ] Run: `./vendor/bin/phpunit tests/Unit/Finance/AutoJournalFromDailyReportServiceTest.php`
- [ ] Run: `./vendor/bin/phpunit tests/Feature/Approval/ApprovalFlowTest.php`
- [ ] Run: `./vendor/bin/phpunit tests/Unit/Policies/ProjectPolicyTest.php`
- [ ] All tests pass: ✓

---

## Dependencies

- Phase 1: Authorization Fixes (must complete first for policy tests)

---

*Planned: 2026-04-18*
*Auto-generated from --auto mode discuss-phase*