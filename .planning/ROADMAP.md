# Roadmap

## Milestones

- ✅ **v1.0 MVP** — Phases 1-5 (shipped 18 April 2026)
- ✅ **v1.1 Audit Trail** — Phase 6 (shipped 18 April 2026)
- ✅ **v1.2 API Versioning** — Phase 7 (shipped 18 April 2026)
- ✅ **v1.3 Webhook/Events** — Phase 8 (shipped 18 April 2026)
- ✅ **v1.4 Data Management** — Phases 9.1-12.1 (shipped 19 April 2026)
- ✅ **v1.5 User Management** — Phases 13-16 (shipped 19 April 2026) [[details]](.planning/milestones/v1.5-ROADMAP.md)

## Phase Summary

| # | Phase | Goal | Requirements | Success Criteria | Status |
|---|-------|------|---------------|------------------|--------|
| 1 | Authorization Fixes | Secure all endpoints with proper authorization | AUTH-01 to AUTH-05 | 5 | ✅ Complete |
| 2 | Validation & Security | Complete validation and error handling | VAL-01 to VAL-02 | 3 | ✅ Complete |
| 3 | Performance | Optimize queries and add database indexes | PERF-01 to PERF-02 | 2 | ✅ Complete |
| 4 | Test Coverage | Achieve comprehensive test coverage | TEST-01 to TEST-03 | 3 | ✅ Complete |
| 5 | Code Cleanup | Address remaining code quality issues | QUAL-01 to QUAL-03, ARCH-01 to ARCH-03 | 6 | ✅ Complete |
| 6 | Audit Trail Implementation | Implement audit logging for projects, daily reports, journals | AUDIT-01 to AUDIT-08 | 8 | ✅ Complete |
| 7 | API Versioning | Add versioned API routes with backward compatibility | APIVER-01 to APIVER-12 | 12 | ✅ Complete |
| 8 | Webhook/Events | Implement event system and webhook delivery | WH-01 to WH-15 | 15 | ✅ Complete |
| 9 | Reporting Dashboard | Multi-project portfolio overview with charts and KPIs | RPT-01 to RPT-05 | 5 | ✅ Complete |
| 9.1 | Reporting Dashboard Gap Closure (INSERTED) | Close v1.4 dashboard requirement gaps and verify | RPT-01 to RPT-05 | 4 | ✅ Complete |
| 10 | Notifications | In-app and email notifications system | NOTIF-01 to NOTIF-08 | 8 | ✅ Complete |
| 10.1 | Notifications E2E (INSERTED) | Implement notifications end-to-end (DB, UI, email, triggers) | NOTIF-01 to NOTIF-04, NOTIF-06 to NOTIF-08 | 4 | ✅ Complete |

---

## Phase 10.1: Notifications E2E (INSERTED)

**Goal**: Implement notifications end-to-end (DB, service, Livewire UI, email, triggers from key events)

**Requirements**: NOTIF-01 to NOTIF-04, NOTIF-06 to NOTIF-08

**Gap Closure**: Closes gaps from `.planning/v1.4-MILESTONE-AUDIT.md` (NOTIF-05 remains future)

**Plans:**
- [ ] 10.1-01-PLAN.md — Notification infrastructure (migration, model, service)
- [ ] 10.1-02-PLAN.md — Notification UI (bell component, email)
- [ ] 10.1-03-PLAN.md — Event wiring and user preferences

---

## Phase 11: Export

**Goal**: CSV/Excel export for reports and data

**Requirements**: EXP-01 to EXP-07

---

## Phase 11.1: Export CSV/Excel E2E (INSERTED)

**Goal**: Implement CSV/Excel export end-to-end (service layer, API endpoints, admin UI)

**Requirements**: EXP-01 to EXP-07

**Gap Closure**: Closes gaps from `.planning/v1.4-MILESTONE-AUDIT.md`

**Plans:**
- [ ] 11.1-01-PLAN.md — Export services (base + Excel + CSV)
- [ ] 11.1-02-PLAN.md — Entity exports (Project, DailyReport, JournalEntry)
- [ ] 11.1-03-PLAN.md — Export API endpoint
- [ ] 11.1-04-PLAN.md — Export admin UI

---

## Phase 12: Import

**Goal**: CSV import for projects, materials, vendors

**Requirements**: IMP-01 to IMP-08

---

## Phase 12.1: Import CSV E2E (INSERTED)

**Goal**: Implement CSV import end-to-end (validation, preview, transactional commit with rollback, admin UI/API)

**Requirements**: IMP-01 to IMP-08

**Gap Closure**: Closes gaps from `.planning/v1.4-MILESTONE-AUDIT.md`

**Plans:**
- [ ] 12.1-01-PLAN.md — Import service infrastructure (ImportService, ImportResult)
- [ ] 12.1-02-PLAN.md — Entity import services (Project, Material, Vendor)
- [ ] 12.1-03-PLAN.md — Import preview page (Livewire component)
- [ ] 12.1-04-PLAN.md — Import API endpoint
- [ ] 12.1-05-PLAN.md — Import admin UI (Import buttons on list pages)

---

*Roadmap updated: 19 April 2026 after Phase 12.1 planning*
*Total: 16 phases, 89 requirements*

---

## Phase 13: User Management

**Goal**: User CRUD, role assignment, team/group management

**Requirements**: USER-01 to USER-08

**Plans:**
- [x] 13-01-PLAN.md — User model enhancements (migration, fields)
- [x] 13-02-PLAN.md — User CRUD with admin UI (controller, routes, views)

---

## Phase 14: Team/Group Management

**Goal**: Group users into teams, team-based permissions

**Requirements**: TEAM-01 to TEAM-04

**Plans:**
- [ ] 14-01-PLAN.md — Team infrastructure (migration, model)
- [ ] 14-02-PLAN.md — Team CRUD admin UI
- [ ] 14-03-PLAN.md — Team members management dan dashboard
- [ ] 14-04-PLAN.md — Team-based permissions middleware

---

## Phase 15: Permission Matrix UI

**Goal**: Admin UI for managing permissions

**Requirements**: PERM-01 to PERM-05

**Plans:**
- [x] 15-01-PLAN.md — Permission matrix UI (controller, view, routes)

---

## Phase 16: User Activity Log

**Goal**: Track user login and activity

**Requirements**: ACT-01 to ACT-04
