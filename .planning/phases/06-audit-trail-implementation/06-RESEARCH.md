# Phase 6: Audit Trail Implementation - Research

**Gathered:** 18 April 2026

## Phase Overview

This phase implements an audit trail system for tracking all create/update/delete operations on construction project data. The implementation extends existing `activity_logs` infrastructure with old/new values storage.

## Key Requirements

| ID | Requirement |
|----|-------------|
| AUDIT-01 | Create audit_logs table with UUID, user_id, entity_type, entity_id, action, old_values, new_values, ip_address, user_agent |
| AUDIT-02 | Create AuditLog model with proper relationships |
| AUDIT-03 | Create AuditObserver to automatically log model changes |
| AUDIT-04 | Register observer for Project, DailyReport, JournalEntry models |
| AUDIT-05 | GET /api/audit-logs endpoint with pagination and filters |
| AUDIT-06 | GET /api/projects/{id}/audit-log endpoint for project-specific history |
| AUDIT-07 | Admin audit log viewer page with filters and search |
| AUDIT-08 | View detail of any audit log entry showing changes |

## Implementation Decisions (from CONTEXT.md)

1. **D-01**: Extend existing `activity_logs` table instead of creating new `audit_logs` table
2. **D-02**: Use JSON columns for `old_values` and `new_values`
3. **D-03**: Track: Project, DailyReport, JournalEntry, Vendor, Material, RAP (6 entities)
4. **D-04**: Create AuditObserver for automatic logging

## Technical Findings

### Existing Infrastructure

1. **ActivityLogService** (`sbp-api/app/Services/ActivityLogService.php`):
   - Has methods: log(), logCreate(), logUpdate(), logDelete(), logUpdateProgress(), logUpdateCost()
   - Uses Auth::id() for user_id
   - Returns ActivityLog model instances

2. **ActivityLog Model** (`sbp-api/app/Domain/Master/Models/ActivityLog.php`):
   - Extends BaseModel (UUID primary key)
   - Table: `activity_logs`
   - Current fillable: user_id, action, module, reference_id, description
   - BelongsTo relationship with User model

### Models to Observe

- `sbp-api/app/Domain/Master/Models/Project.php`
- `sbp-api/app/Domain/DailyReport/Models/DailyReport.php`
- `sbp-api/app/Domain/Finance/Models/JournalEntry.php`
- `sbp-api/app/Domain/Master/Models/Vendor.php`
- `sbp-api/app/Domain/Master/Models/Material.php`
- `sbp-api/app/Domain/RAP/Models/RAPHeader.php`

### Laravel Patterns

1. **Observers**: Use Laravel's model events (retrieved, created, updated, deleted)
2. **JSON columns**: Already used in other models for flexible data
3. **Observer registration**: Via AppServiceProvider

### Migration Schema

Need to add to `activity_logs` table:
- `old_values` (json, nullable)
- `new_values` (json, nullable)
- `ip_address` (string, nullable)
- `user_agent` (text, nullable)

Existing columns to use:
- `user_id` - for tracking which user
- `action` - create/update/delete
- `module` - entity type (Project, DailyReport, etc.)
- `reference_id` - entity ID (UUID)

### API Endpoints

Need to create:
1. `GET /api/audit-logs` - list with filters (entity_type, entity_id, user_id, date range)
2. `GET /api/projects/{id}/audit-log` - project-specific history

### Admin UI

Using Blade + Livewire (per AGENTS.md conventions):
- Audit log viewer page with filters
- Detail view for showing old/new values

## Integration Points

1. **ActivityLogService**: Extend with logWithOldNew() method to accept old/new values
2. **ActivityLog model**: Add old_values, new_values, ip_address, user_agent columns
3. **AppServiceProvider**: Register AuditObserver
4. **API routes**: Add audit-logs endpoints

## Validation Architecture

- Unit tests for observer events
- Feature tests for API endpoints
- Test that old/new values are correctly captured
- Test that filtering works correctly

---

## Next Steps

Proceed to planning with this research as foundation. The implementation is straightforward using Laravel's observer pattern and existing ActivityLog infrastructure.

*Research completed: 18 April 2026*