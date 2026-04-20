# Roadmap

## Milestones

- [x] **v1.0 MVP** - Phases 1-5 (shipped 18 April 2026)
- [x] **v1.1 Audit Trail** - Phase 6 (shipped 18 April 2026)
- [x] **v1.2 API Versioning** - Phase 7 (shipped 18 April 2026)
- [x] **v1.3 Webhook/Events** - Phase 8 (shipped 18 April 2026)
- [x] **v1.4 Data Management** - Phases 9.1-12.1 (shipped 19 April 2026)
- [x] **v1.5 User Management** - Phases 13-16 (shipped 19 April 2026) [[details]](.planning/milestones/v1.5-ROADMAP.md)
- [x] **v1.7 Procurement & Purchasing** - Phases 20-23 (shipped 20 April 2026) [[details]](.planning/milestones/v1.7-ROADMAP.md)
- [ ] **v1.8 Purchasing Invoice & Accounts Payable** - Phases 24-27 (in progress)

## Phase Summary

| # | Phase | Goal | Requirements | Success Criteria | Status |
|---|-------|------|--------------|------------------|--------|
| 1 | Authorization Fixes | Secure all endpoints with proper authorization | AUTH-01 to AUTH-05 | 5 | Complete |
| 2 | Validation & Security | Complete validation and error handling | VAL-01 to VAL-02 | 3 | Complete |
| 3 | Performance | Optimize queries and add database indexes | PERF-01 to PERF-02 | 2 | Complete |
| 4 | Test Coverage | Achieve comprehensive test coverage | TEST-01 to TEST-03 | 3 | Complete |
| 5 | Code Cleanup | Address remaining code quality issues | QUAL-01 to QUAL-03, ARCH-01 to ARCH-03 | 6 | Complete |
| 6 | Audit Trail Implementation | Implement audit logging for projects, daily reports, journals | AUDIT-01 to AUDIT-08 | 8 | Complete |
| 7 | API Versioning | Add versioned API routes with backward compatibility | APIVER-01 to APIVER-12 | 12 | Complete |
| 8 | Webhook/Events | Implement event system and webhook delivery | WH-01 to WH-15 | 15 | Complete |
| 9 | Reporting Dashboard | Multi-project portfolio overview with charts and KPIs | RPT-01 to RPT-05 | 5 | Complete |
| 9.1 | Reporting Dashboard Gap Closure | Close v1.4 dashboard requirement gaps and verify | RPT-01 to RPT-05 | 4 | Complete |
| 10 | Notifications | In-app and email notifications system | NOTIF-01 to NOTIF-08 | 8 | Complete |
| 10.1 | Notifications E2E | Implement notifications end-to-end | NOTIF-01 to NOTIF-04, NOTIF-06 to NOTIF-08 | 4 | Complete |
| 11 | Export | CSV/Excel export for reports and data | EXP-01 to EXP-07 | 4 | Complete |
| 11.1 | Export CSV/Excel E2E | Implement CSV/Excel export end-to-end | EXP-01 to EXP-07 | 4 | Complete |
| 12 | Import | CSV import for projects, materials, vendors | IMP-01 to IMP-08 | 4 | Complete |
| 12.1 | Import CSV E2E | Implement CSV import end-to-end | IMP-01 to IMP-08 | 5 | Complete |
| 13 | User Management | User CRUD, role assignment, team/group management | USER-01 to USER-08 | 6 | Complete |
| 14 | Team/Group Management | Group users into teams, team-based permissions | TEAM-01 to TEAM-04 | 4 | Complete |
| 15 | Permission Matrix UI | Admin UI for managing permissions | PERM-01 to PERM-05 | 4 | Complete |
| 16 | User Activity Log | Track user login and activity | ACT-01 to ACT-04 | 4 | Complete |
| 20 | Purchase Requisition Foundation | Menyediakan fondasi data dan workflow PR per proyek | PR-01 to PR-04 | 4 | Complete |
| 21 | Purchase Order Management | Mengubah PR approved menjadi PO vendor dengan kontrol quantity | PO-01 to PO-04 | 4 | Complete |
| 22 | Goods Receipt and Stock Integration | Mencatat penerimaan barang dan update stok secara transaksional | GR-01 to GR-03, STK-01 to STK-03 | 5 | Complete |
| 23 | Procurement Admin UI and Auditability | Menyediakan UI operasional procurement dan histori audit | PR-02 to PR-03, PO-03, GR-02, STK-02 | 4 | Complete |
| 24 | Purchase Invoice Foundation | Menyediakan model data invoice pembelian dan relasi PO/receipt/vendor | PINV-01 to PINV-04 | 4 | Complete |
| 25 | Three-Way Matching Workflow | Membangun validasi PO, receipt, invoice dengan tolerance dan approval | MTCH-01 to MTCH-04 | 4 | Not Started |
| 26 | AP Posting and Payment Integration | Membuat dokumen hutang dagang, pembayaran, dan status lifecycle AP | AP-01 to AP-04 | 4 | Planned |

**Plans:**
- [x] 26-01-PLAN.md - Model AP payable, ledger movement, dan status lifecycle
- [x] 26-02-PLAN.md - Service posting AP dari invoice dan update saldo outstanding
- [x] 26-03-PLAN.md - Service pembayaran AP parsial/penuh dengan validasi saldo

---

## Phase 27: Journal and Audit Linkage for AP

**Goal**: Memastikan seluruh transaksi AP menghasilkan jurnal seimbang dan jejak audit lengkap.

**Requirements**: JAP-01 to JAP-04

**Success Criteria:**
1. Posting invoice menghasilkan jurnal debit/kredit yang seimbang.
2. Pembayaran AP menghasilkan jurnal kas/bank dan pengurang hutang yang seimbang.
3. Kegagalan sebagian proses memicu rollback penuh lintas invoice, AP, pembayaran, dan jurnal.
4. Audit linkage invoice ke jurnal dan pembayaran dapat ditelusuri di API/UI admin.

**Plans:**
- [ ] 27-01-PLAN.md - Integrasi auto-journal untuk posting invoice AP
- [ ] 27-02-PLAN.md - Integrasi auto-journal untuk pembayaran AP
- [ ] 27-03-PLAN.md - Audit linkage dan validasi transaksi end-to-end AP

*Roadmap updated: 20 April 2026 after v1.8 milestone initialized*
*Total: 24 phases, 105 requirements*
