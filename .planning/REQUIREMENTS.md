# Requirements

## v1.4 Data Management

### Reporting Dashboard

- [ ] **RPT-01**: Create portfolio overview with project count, total budget, completion %
- [ ] **RPT-02**: Add project status distribution chart (active, completed, on-hold)
- [ ] **RPT-03**: Add financial summary (total revenue, expenses, profit margin)
- [ ] **RPT-04**: Add resource utilization chart (labor, equipment, materials)
- [ ] **RPT-05**: Create KPI widgets (projects on track, overdue tasks, budget variance)

### Notifications

- [x] **NOTIF-01**: Create notifications table (id, user_id, type, title, message, read_at, data)
- [x] **NOTIF-02**: Create Notification model with relationships
- [x] **NOTIF-03**: Create notification service for creating/reading notifications
- [x] **NOTIF-04**: Create Livewire notification Bell component for header
- [ ] **NOTIF-05**: Add real-time notification via Laravel Echo/WebSocket (future phase)
- [x] **NOTIF-06**: Create email notification service with Mailable classes
- [x] **NOTIF-07**: Add notification preferences (in-app, email, or both)
- [x] **NOTIF-08**: Trigger notifications on key events (approval, status change, reminder)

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

## Future Requirements

- Advanced analytics and forecasting
- Mobile app integration
- Third-party integrations (QuickBooks, etc.)

## Out of Scope

- Real-time collaboration — future phase
- Complex BI/OLAP — future phase
- Machine learning predictions — future phase