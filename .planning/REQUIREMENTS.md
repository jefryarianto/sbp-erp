# Requirements

## v1.4 Data Management

**Coverage**: 0/28 (0.00%)

### Reporting Dashboard

- [ ] **RPT-01**: Create portfolio overview with project count, total budget, completion %
- [ ] **RPT-02**: Add project status distribution chart (active, completed, on-hold)
- [ ] **RPT-03**: Add financial summary (total revenue, expenses, profit margin)
- [ ] **RPT-04**: Add resource utilization chart (labor, equipment, materials)
- [ ] **RPT-05**: Create KPI widgets (projects on track, overdue tasks, budget variance)

### Notifications

- [ ] **NOTIF-01**: Create notifications table (id, user_id, type, title, message, read_at, data)
- [ ] **NOTIF-02**: Create Notification model with relationships
- [ ] **NOTIF-03**: Create notification service for creating/reading notifications
- [ ] **NOTIF-04**: Create Livewire notification Bell component for header
- [ ] **NOTIF-05**: Add real-time notification via Laravel Echo/WebSocket (future phase)
- [ ] **NOTIF-06**: Create email notification service with Mailable classes
- [ ] **NOTIF-07**: Add notification preferences (in-app, email, or both)
- [ ] **NOTIF-08**: Trigger notifications on key events (approval, status change, reminder)

### Export

- [ ] **EXP-01**: Create Excel export service using PhpSpreadsheet
- [ ] **EXP-02**: Create CSV export service for simple data
- [ ] **EXP-03**: Add Project export (name, status, budget, dates, progress)
- [ ] **EXP-04**: Add Daily Report export (date, work items, labor, materials, equipment)
- [ ] **EXP-05**: Add Journal Entry export (date, description, debit, credit, balance)
- [ ] **EXP-06**: Create export API endpoint with filters
- [ ] **EXP-07**: Add export to admin UI (Export button on list pages)

### Import

- [ ] **IMP-01**: Create CSV import service with validation
- [ ] **IMP-02**: Add Project import (name, description, budget, start_date, end_date)
- [ ] **IMP-03**: Add Material import (name, unit, category, unit_price)
- [ ] **IMP-04**: Add Vendor import (name, address, phone, email)
- [ ] **IMP-05**: Create import preview page with validation results
- [ ] **IMP-06**: Add import API endpoint
- [ ] **IMP-07**: Add import UI to admin (Import button on list pages)
- [ ] **IMP-08**: Support batch insert with error rollback

---

## Traceability (v1.4)

| REQ-ID | Deskripsi | Phase (gap closure) | Status |
|--------|----------|---------------------|--------|
| RPT-01 | Portfolio overview (count, budget, completion %) | 9.1 | Pending |
| RPT-02 | Status distribution chart | 9.1 | Pending |
| RPT-03 | Financial summary (revenue, expenses, profit margin) | 9.1 | Pending |
| RPT-04 | Resource utilization chart | 9.1 | Pending |
| RPT-05 | KPI widgets (on track, overdue, variance) | 9.1 | Pending |
| NOTIF-01 | Notifications table | 10.1 | Pending |
| NOTIF-02 | Notification model | 10.1 | Pending |
| NOTIF-03 | Notification service (create/read) | 10.1 | Pending |
| NOTIF-04 | Livewire notification bell | 10.1 | Pending |
| NOTIF-05 | Real-time via Echo/WebSocket | - | Deferred (future) |
| NOTIF-06 | Email notification (Mailable) | 10.1 | Pending |
| NOTIF-07 | Preferences (in-app/email/both) | 10.1 | Pending |
| NOTIF-08 | Trigger on key events | 10.1 | Pending |
| EXP-01 | Excel export service (PhpSpreadsheet) | 11.1 | Pending |
| EXP-02 | CSV export service | 11.1 | Pending |
| EXP-03 | Project export | 11.1 | Pending |
| EXP-04 | Daily Report export | 11.1 | Pending |
| EXP-05 | Journal Entry export | 11.1 | Pending |
| EXP-06 | Export API endpoint + filters | 11.1 | Pending |
| EXP-07 | Export admin UI | 11.1 | Pending |
| IMP-01 | CSV import service + validation | 12.1 | Pending |
| IMP-02 | Project import | 12.1 | Pending |
| IMP-03 | Material import | 12.1 | Pending |
| IMP-04 | Vendor import | 12.1 | Pending |
| IMP-05 | Import preview page + validation results | 12.1 | Pending |
| IMP-06 | Import API endpoint | 12.1 | Pending |
| IMP-07 | Import admin UI | 12.1 | Pending |
| IMP-08 | Batch insert + rollback on error | 12.1 | Pending |

---

## Future Requirements

- Advanced analytics and forecasting
- Mobile app integration
- Third-party integrations (QuickBooks, etc.)

## Out of Scope

- Real-time collaboration — future phase
- Complex BI/OLAP — future phase
- Machine learning predictions — future phase
