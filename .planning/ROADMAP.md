# Roadmap

## Milestones

- ✅ **v1.0 MVP** — Phases 1-5 (shipped 18 April 2026)
- ✅ **v1.1 Audit Trail** — Phase 6 (shipped 18 April 2026)
- ✅ **v1.2 API Versioning** — Phase 7 (shipped 18 April 2026)
- ✅ **v1.3 Webhook/Events** — Phase 8 (shipped 18 April 2026)
- 🔄 **v1.4 Data Management** — Phases 9-12 (in progress, includes inserted 9.1-12.1)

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
| 9 | Reporting Dashboard | Multi-project portfolio overview with charts and KPIs | RPT-01 to RPT-05 | 5 | 🔄 1 plan |
| 9.1 | Reporting Dashboard Gap Closure (INSERTED) | Close v1.4 dashboard requirement gaps and verify | RPT-01 to RPT-05 | 4 | 📋 Planned |
| 10 | Notifications | In-app and email notifications system | NOTIF-01 to NOTIF-08 | 8 | 🔄 3 plans |
| 10.1 | Notifications E2E (INSERTED) | Implement notifications end-to-end (DB, UI, email, triggers) | NOTIF-01 to NOTIF-04, NOTIF-06 to NOTIF-08 | 4 | 📋 Planned |
| 11 | Export | CSV/Excel export for reports and data | EXP-01 to EXP-07 | 7 | 🔄 In Progress |
| 11.1 | Export CSV/Excel E2E (INSERTED) | Implement export end-to-end (service, API, admin UI) | EXP-01 to EXP-07 | 4 | 📋 Planned |
| 12 | Import | CSV import for projects, materials, vendors | IMP-01 to IMP-08 | 8 | 🔄 4 plans |
| 12.1 | Import CSV E2E (INSERTED) | Implement import end-to-end (preview, commit, rollback) | IMP-01 to IMP-08 | 4 | 📋 Planned |

---

## Phase 9: Reporting Dashboard

**Goal**: Multi-project portfolio overview with charts and KPIs

**Requirements**: RPT-01 to RPT-05

---

## Phase 9.1: Reporting Dashboard Gap Closure (INSERTED)

**Goal**: Close v1.4 dashboard requirement gaps (charts + financial summary + KPI widgets) and add verification evidence

**Requirements**: RPT-01 to RPT-05

**Gap Closure**: Closes gaps from `.planning/v1.4-MILESTONE-AUDIT.md`

---

## Phase 10: Notifications

**Goal**: In-app and email notifications system

**Requirements**: NOTIF-01 to NOTIF-08

---

## Phase 10.1: Notifications E2E (INSERTED)

**Goal**: Implement notifications end-to-end (DB, service, Livewire UI, email, triggers from key events)

**Requirements**: NOTIF-01 to NOTIF-04, NOTIF-06 to NOTIF-08

**Gap Closure**: Closes gaps from `.planning/v1.4-MILESTONE-AUDIT.md` (NOTIF-05 remains future)

---

## Phase 11: Export

**Goal**: CSV/Excel export for reports and data

**Requirements**: EXP-01 to EXP-07

---

## Phase 11.1: Export CSV/Excel E2E (INSERTED)

**Goal**: Implement CSV/Excel export end-to-end (service layer, API endpoints, admin UI)

**Requirements**: EXP-01 to EXP-07

**Gap Closure**: Closes gaps from `.planning/v1.4-MILESTONE-AUDIT.md`

---

## Phase 12: Import

**Goal**: CSV import for projects, materials, vendors

**Requirements**: IMP-01 to IMP-08

---

## Phase 12.1: Import CSV E2E (INSERTED)

**Goal**: Implement CSV import end-to-end (validation, preview, transactional commit with rollback, admin UI/API)

**Requirements**: IMP-01 to IMP-08

**Gap Closure**: Closes gaps from `.planning/v1.4-MILESTONE-AUDIT.md`

---

*Roadmap updated: 19 April 2026 after v1.4 audit gaps planned*
*Total: 16 phases, 89 requirements*
