# SBP ERP

## What This Is

SBP ERP is a construction project management ERP system built with Laravel 13 and Livewire. It provides comprehensive project tracking, financial journal management, daily reporting, RAP (Rencana Anggaran Proyek / Project Budget Plan), inventory tracking, and approval workflows for construction companies.

## Core Value

Enable construction companies to manage projects end-to-end with integrated financial tracking, daily reporting, and budget management in a single system.

## Requirements

### Validated

- ✓ User authentication (API + Web) — existing
- ✓ Project CRUD with setup wizard — existing
- ✓ Role-based permissions (Spatie) — existing
- ✓ Daily report management — existing
- ✓ Financial journal entries with balance validation — existing
- ✓ RAP (Rencana Anggaran Proyek) management — existing
- ✓ Dashboard services (portfolio, project risk scoring) — existing
- ✓ PDF report generation (dompdf) — existing
- ✓ Approval workflow infrastructure — existing
- ✓ Authorization fixes (policy on Admin ProjectController, is_active checks) — v1.0
- ✓ Validation completeness (StoreProjectRequest, dashboard error handling) — v1.0
- ✓ Performance optimization (database indexes, eager loading) — v1.0
- ✓ Test coverage for core services — v1.0
- ✓ Code quality improvements — v1.0

### Active

- [ ] Add audit trail for project changes
- [ ] Implement API versioning
- [ ] Add webhook/event system for external integrations

### Out of Scope

- Multi-tenant functionality — not in current architecture
- Real-time collaboration features — not implemented
- Mobile app — separate sbp-mobile exists but not integrated

## Context

**Technical Environment:**
- Laravel 13.x with PHP 8.3
- PostgreSQL database (production) / SQLite (dev)
- Domain-driven design with bounded contexts
- Sanctum for API authentication
- Livewire 4.x for admin UI

**Codebase State:**
- DDD structure established in app/Domain/
- 6 bounded contexts: Approval, DailyReport, Finance, Inventory, Master, RAP
- UUID primary keys on all models
- Transactional writes with balance validation for journals
- Test infrastructure in place for AutoJournalService, ApprovalFlow, ProjectPolicy

**v1.0 Completed:**
- Authorization gaps addressed (policy enabled, ownership validation added)
- Security hardening (is_active checks, Sanctum token config)
- Validation completeness (request rules, error responses)
- Performance optimization (indexes, eager loading)
- Test coverage for critical paths
- Code quality improvements

## Constraints

- **Stack**: Laravel 13 + Livewire + Blade — do not change without strong rationale
- **Database**: PostgreSQL required for production, UUID primary keys mandatory
- **Transactions**: All financial writes must be transactional with balance validation
- **Authorization**: Must use Spatie permissions + ProjectAuthorization trait

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| DDD structure | Clear bounded contexts for construction domain | ✓ Good |
| UUID primary keys | Consistent IDs across distributed systems | ✓ Good |
| Livewire for admin UI | Fast development, server-rendered | ✓ Good |
| Journal balance validation | Critical for financial integrity | ✓ Good |
| Single-phase-per-milestone | Simpler execution, clearer ownership | ✓ Good |
| gsd-tools for milestone management | Automated archiving and ROADMAP updates | ✓ Good |

## Evolution

This document evolves at phase transitions and milestone boundaries.

**After each phase transition** (via `/gsd-transition`):
1. Requirements invalidated? → Move to Out of Scope with reason
2. Requirements validated? → Move to Validated with phase reference
3. New requirements emerged? → Add to Active
4. Decisions to log? → Add to Key Decisions
5. "What This Is" still accurate? → Update if drifted

**After each milestone** (via `/gsd-complete-milestone`):
1. Full review of all sections
2. Core Value check — still the right priority?
3. Audit Out of Scope — reasons still valid?
4. Update Context with current state

---

*Last updated: 18 April 2026 after v1.0 milestone*