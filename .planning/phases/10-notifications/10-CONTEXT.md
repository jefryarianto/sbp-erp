# Phase 10: Notifications - Context

## Phase Goal
Implement in-app and email notification system.

## Requirements (NOTIF-01 to NOTIF-08)
- [ ] NOTIF-01: Create notifications table (id, user_id, type, title, message, read_at, data)
- [ ] NOTIF-02: Create Notification model with relationships
- [ ] NOTIF-03: Create notification service for creating/reading notifications
- [ ] NOTIF-04: Create Livewire notification Bell component for header
- [ ] NOTIF-05: Add real-time notification via Laravel Echo/WebSocket
- [ ] NOTIF-06: Create email notification service with Mailable classes
- [ ] NOTIF-07: Add notification preferences (in-app, email, or both)
- [ ] NOTIF-08: Trigger notifications on key events (approval, status change, reminder)

## Decisions

### Architecture
- Use Domain-driven structure: app/Domain/Notification/
- Notification model extends BaseModel (inherits UUID primary key)
- User model already uses Illuminate\Notifications\Notifiable trait
- Use Observers pattern for event triggers (consistent with Audit Trail)

### Real-time (NOTIF-05)
- Deferred to future phase - requires WebSocket server
- Will add placeholder for later integration

### Notification Types
- approval.new, approval.approved, approval.rejected
- project.created, project.updated, project.on-hold, project.completed
- daily_report.submitted
- reminder.daily_report (for future implementation)

## Dependencies
- Phase 8: Webhook/Events (for event patterns)
- Phase 6: Audit Trail (for observer pattern in AppServiceProvider)

## Out of Scope
- NOTIF-05: Real-time WebSocket - future phase
- Push notifications (mobile)
- Slack/Teams integrations

---

*Created: 18 April 2026*