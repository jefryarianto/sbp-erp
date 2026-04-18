# Phase 6: Audit Trail Implementation - UI Specification

**Phase:** 6
**Generated:** 18 April 2026

## Overview

Admin UI for viewing and searching audit logs in the SBP ERP system.

## Pages

### 1. Audit Log Viewer Page

**Route:** `/admin/audit-logs`

**Layout:**
- Header with page title "Log Aktivitas"
- Filter bar (entity_type, user_id, date range)
- Data table with pagination
- Click to view detail modal

**Components:**
- Filter dropdowns (entity_type, user_id)
- Date range picker
- Search input
- Table: columns (Tanggal, Pengguna, Modul, Aksi, Deskripsi)
- Pagination controls

### 2. Audit Log Detail Modal

**Trigger:** Click table row

**Content:**
- Full old_values JSON (formatted)
- Full new_values JSON (formatted)
- IP Address
- User Agent
- Timestamp

## Visual Design

Follow existing admin UI patterns in the codebase:
- Tailwind CSS 4.x
- Blue primary colors
- Consistent table styling with hover states

## Interaction Flows

1. User navigates to audit log page
2. Filters by entity type, user, or date range
3. Clicks row to see detailed changes
4. Modal shows old/new values side by side

## Notes

- Uses Livewire for interactivity
- Pagination: 20 items per page
- Date format: Indonesian (dd mmmm yyyy)

*UI-SPEC generated: 18 April 2026*