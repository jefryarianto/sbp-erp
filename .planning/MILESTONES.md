# Milestones

## v1.8 Purchasing Invoice & Accounts Payable (Shipped: 20 April 2026)

**Phases completed:** 4 phases, 10 plans

**Key accomplishments:**

- Phase 24: Purchase Invoice Foundation - model invoice purchase dengan relasi ke PO, GR, vendor
- Phase 25: Three-Way Matching Workflow - matching engine dengan tolerance rules dan override workflow
- Phase 26: AP Posting and Payment Integration - dokumen hutang dagang dengan lifecycle open/partially_paid/paid/void
- Phase 27: Journal and Audit Linkage for AP - auto-journal untuk invoice dan payment, audit linkage API
- Regressi procurement invoice dan AP lulus (atau terblokir issue migrasi test DB baseline)

---

## v1.7 Procurement & Purchasing (Shipped: 20 April 2026)

**Phases completed:** 4 phases, 12 plans

**Key accomplishments:**

- Phase 20: Purchase Requisition Foundation implemented dengan workflow draft, submit, approve, reject
- Phase 21: Purchase Order Management implemented dari PR approved dengan kontrol quantity
- Phase 22: Goods Receipt + stock integration implemented secara transaksional dengan rollback teruji
- Phase 23: Procurement admin UI untuk PR/PO/GR dan audit linkage ke stock mutation tersedia
- Filter operasional (`status`, `project`, `vendor`, `date range`) reusable lintas halaman procurement
- Regression test procurement untuk PR/PO/GR lulus; web UI test masih terdampak issue permission Blade cache environment

---

## v1.3 Webhook/Events (Shipped: 18 April 2026)

**Phases completed:** 1 phase, 4 plans

**Key accomplishments:**

- Phase 8: Webhook/Events implemented — 9 event classes for Project, DailyReport, JournalEntry
- WebhookDispatcherService with queue dispatch
- Webhook configuration via API and admin UI (Livewire)
- DeliverWebhookJob with 3 retries + exponential backoff
- HMAC-SHA256 signature verification
- Delivery logging and status tracking
- Test endpoint and documentation

---

## v1.2 API Versioning (Shipped: 18 April 2026)

**Phases completed:** 1 phase, 2 plans

**Key accomplishments:**

- Phase 7: API Versioning implemented — /api/v1/ and /api/v2/ route groups with backward compatibility
- ResolveApiVersion middleware for version detection
- AddDeprecationHeaders middleware (RFC 8594 compliant)
- Rate limiting per version (v1: 60/min, v2: 120/min)
- Version documentation endpoints (/api/versions, /api/versions/changelog)

---

## v1.1 Audit Trail (Shipped: 18 April 2026)

**Phases completed:** 1 phase, 3 plans

**Key accomplishments:**

- Phase 6: Audit Trail implemented — extends ActivityLog with old/new values, creates AuditObserver for automatic change tracking on 6 entities (Project, DailyReport, JournalEntry, Vendor, Material, RAPHeader)
- API endpoints added: /api/audit-logs with filters, /api/projects/{id}/audit-log
- Admin UI added: audit log list with filters and detail view

---

## v1.0 MVP (Shipped: 18 April 2026)

**Phases completed:** 5 phases, 5 plans

**Key accomplishments:**

- Phase 1: Authorization fixes implemented — policy active, is_active checks added, Sanctum configured
- Phase 2: Validation & security — StoreProjectRequest complete, dashboard error handling improved
- Phase 3: Performance — database indexes added, N+1 queries fixed with eager loading
- Phase 4: Test coverage — test files created for AutoJournalService, ApprovalFlow, ProjectPolicy
- Phase 5: Code cleanup — hardcoded fallbacks removed, risk level filter implemented

---

*Last updated: 18 April 2026 after v1.1 milestone*
