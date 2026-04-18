# Phase 5: Code Cleanup - Plan

**Status:** Draft
**Wave:** 1

## Tasks

### T-01: Remove Hardcoded Fallbacks (QUAL-01)

**Description:** Replace hardcoded fallback values in AutoJournalFromDailyReportService with proper validation

**Implementation:**
1. Remove LABOR_RATE_FALLBACK constant, throw ValidationException if rate is missing
2. Remove MATERIAL_UNIT_COST_FALLBACK constant, use RAP pricing or throw
3. Keep detailed error messages explaining the issue

**Success Criteria:**
- Service throws on missing labor rate instead of using fallback
- Service throws on missing material cost instead of using fallback
- Error messages explain what data is missing

**Files:**
- `app/Domain/Finance/Services/AutoJournalFromDailyReportService.php`

---

### T-02: Implement Risk Level Filter (QUAL-02)

**Description:** Add risk_level filtering to Admin ProjectController

**Implementation:**
1. Add risk_level parameter to index() method
2. Support filtering by: low, medium, high, critical
3. Add filter dropdown in Blade view

**Success Criteria:**
- Projects can be filtered by risk level
- Default shows all risk levels

**Files:**
- `app/Http/Controllers/Admin/ProjectController.php`

---

### T-03: UUID Constraints on API Routes (QUAL-03)

**Description:** Add proper UUID validation to API routes

**Implementation:**
1. Use Laravel route model binding
2. Return 404 for invalid UUID format
3. Add UUID validation middleware

**Success Criteria:**
- Invalid UUIDs return 404 (not 500)
- Proper error messages

**Files:**
- `routes/api.php`

---

### T-04: Approval Flow Validation (ARCH-02)

**Description:** Validate approval flow exists before allowing submit

**Implementation:**
1. Check approval flow exists before daily report submit
2. Return clear error if no flow configured

**Success Criteria:**
- Submit fails with clear message if no approval flow

**Files:**
- `app/Domain/Approval/Services/DailyReportApprovalService.php`

---

## Verification

- [x] T-01: Service throws on missing data instead of fallback
- [x] T-02: Risk level filter works in ProjectController
- [x] T-03: Invalid UUIDs return 404
- [x] T-04: Approval flow validation works

---

*Plan created: 18 April 2026*
*Plan executed: 18 April 2026*