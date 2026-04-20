# SBP ERP

## What This Is

SBP ERP is a construction project management ERP system built with Laravel 13 and Livewire. It provides comprehensive project tracking, financial journal management, daily reporting, RAP (Rencana Anggaran Proyek / Project Budget Plan), inventory tracking, and approval workflows for construction companies.

## Core Value

Enable construction companies to manage projects end-to-end with integrated financial tracking, daily reporting, and budget management in a single system.

## Current Milestone: v1.9 (待启动)

**Goal:** (待讨论确定)

## Last Completed Milestone: v1.8 Purchasing Invoice & Accounts Payable

**Goal:** Membangun integrasi invoice pembelian dan hutang dagang berbasis three-way matching PO, goods receipt, dan invoice dengan pencatatan jurnal yang seimbang.

**Target features (已完成):**
- Invoice pembelian dari referensi PO dan receipt
- Three-way matching dengan tolerance dan approval mismatch
- Posting AP, pembayaran parsial/penuh, dan jurnal terintegrasi

## Requirements

### Validated

- [x] User authentication (API + Web) - existing
- [x] Project CRUD with setup wizard - existing
- [x] Role-based permissions (Spatie) - existing
- [x] Daily report management - existing
- [x] Financial journal entries with balance validation - existing
- [x] RAP (Rencana Anggaran Proyek) management - existing
- [x] Dashboard services (portfolio, project risk scoring) - existing
- [x] PDF report generation (dompdf) - existing
- [x] Approval workflow infrastructure - existing
- [x] Authorization fixes (policy on Admin ProjectController, is_active checks) - v1.0
- [x] Validation completeness (StoreProjectRequest, dashboard error handling) - v1.0
- [x] Performance optimization (database indexes, eager loading) - v1.0
- [x] Test coverage for core services - v1.0
- [x] Code quality improvements - v1.0
- [x] Audit trail for project changes (ActivityLog + AuditObserver) - v1.1
- [x] API Versioning - v1.2
- [x] Webhook/Event system - v1.3
- [x] Multi-project reporting dashboards - v1.4
- [x] Notifications (in-app + email) - v1.4
- [x] Export (CSV/Excel) - v1.4
- [x] Import Data - v1.4
- [x] User, team, permission, dan activity management - v1.5
- [x] Procurement workflow material proyek dari PR -> PO -> goods receipt - v1.7
- [x] Approval pengadaan berbasis akses proyek dan role - v1.7
- [x] Integrasi penerimaan barang ke stok secara transaksional dan audit-friendly - v1.7
- [x] Fondasi invoice pembelian (schema, service, API draft/post) - phase 24 v1.8
- [x] Three-way matching, tolerance, dan mismatch override workflow - phase 25 v1.8
- [x] Posting AP dan pembayaran parsial/penuh dengan jurnal terintegrasi - phase 26 v1.8
- [x] Audit linkage invoice -> AP -> pembayaran -> jurnal yang streamline - phase 27 v1.8

### Active

- (待讨论确定下一个里程碑)

### Out of Scope

- Multi-tenant functionality - not in current architecture
- Real-time collaboration features - not implemented
- Mobile app - separate sbp-mobile exists but not integrated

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
- Stock and stock mutation foundations already exist in Inventory domain
- Test infrastructure in place for critical service and feature coverage

**v1.5 Completed:**
- User management, team management, permission matrix, dan user activity log
- Field is_active, last_login, invited_by, dan preferences pada user
- Team-user dan project-team relationship siap dipakai untuk pembatasan procurement

**v1.7 Completed:**
- Workflow procurement end-to-end untuk material: PR -> PO -> goods receipt
- Integrasi goods receipt ke stock + stock mutation secara transaksional
- UI admin procurement berbasis Blade untuk daftar/detail PR, PO, GR
- Filter operasional (`status`, `project`, `vendor`, `date range`) dan timeline audit linkage
- Catatan environment: test web procurement masih terdampak issue permission Blade cache rename

**v1.8 Completed:**
- Purchase Invoice Foundation (purchase_invoices table dengan relasi ke purchase_orders, goods_receipts, vendors)
- Three-Way Matching Engine dengan tolerance rules dan mismatch override workflow
- AP Posting dan Payment Integration dengan lifecycle open/partially_paid/paid/void
- Auto-journal untuk invoice AP dan pembayaran dengan balance validation
- Audit linkage lengkap: invoice -> AP -> payment -> journal dapat ditelusuri
- Regression test procurement invoice dan AP lulus (atau terblokir issue migrasi test DB baseline)

**v1.4 Completed:**
- Reporting dashboard gap closure, notifications, export, dan import end-to-end
- Data management workflows untuk operasi admin sudah tersedia

**v1.3 Completed:**
- Webhook/event system implemented
- WebhookDispatcherService with queue dispatch
- Delivery logging and status tracking

**v1.2 Completed:**
- API versioning implemented (/api/v1/, /api/v2/ route groups)
- ResolveApiVersion middleware for version detection
- AddDeprecationHeaders middleware

**v1.1 Completed:**
- Audit trail implemented
- AuditObserver created for automatic logging on key entities
- API endpoints and admin UI for audit logs

**v1.0 Completed:**
- Authorization gaps addressed
- Security hardening
- Validation completeness
- Performance optimization
- Test coverage for critical paths
- Code quality improvements

## Constraints

- **Stack**: Laravel 13 + Livewire + Blade - do not change without strong rationale
- **Database**: PostgreSQL required for production, UUID primary keys mandatory
- **Transactions**: All financial writes must be transactional with balance validation
- **Authorization**: Must use Spatie permissions + ProjectAuthorization trait

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| DDD structure | Clear bounded contexts for construction domain | Good |
| UUID primary keys | Consistent IDs across distributed systems | Good |
| Livewire for admin UI | Fast development, server-rendered | Good |
| Journal balance validation | Critical for financial integrity | Good |
| Procurement masuk setelah user/team foundation | Approval dan otorisasi proyek sudah siap dipakai ulang | Good |
| Gunakan inventory domain yang sudah ada | Mengurangi duplikasi logika stok dan mutasi | Good |
| Reuse service/action backend untuk aturan bisnis procurement | Menjaga controller tetap tipis dan rule tetap terpusat | Good |
| Pengaitan audit linkage PR -> PO -> GR -> stock mutation di UI | Traceability operasional penting untuk pembelian proyek konstruksi | Good |
| Three-way matching diwajibkan sebelum posting invoice | Menjaga akurasi kuantitas, harga, dan kewajiban hutang dagang | Good |

## Evolution

This document evolves at phase transitions and milestone boundaries.

**After each phase transition** (via `/gsd-transition`):
1. Requirements invalidated? -> Move to Out of Scope with reason
2. Requirements validated? -> Move to Validated with phase reference
3. New requirements emerged? -> Add to Active
4. Decisions to log? -> Add to Key Decisions
5. "What This Is" still accurate? -> Update if drifted

**After each milestone** (via `/gsd-complete-milestone`):
1. Full review of all sections
2. Core Value check - still the right priority?
3. Audit Out of Scope - reasons still valid?
4. Update Context with current state

---

*Last updated: 20 April 2026 after v1.8 milestone completed*
