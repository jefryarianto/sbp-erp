---
phase: 17-report-templates
goal: Pre-built report templates for construction projects
started: 2026-04-20
---

# Phase 17 Context: Report Templates

**Goal:** Create pre-built report templates for project management

## Decisions Made

### Report Format
- Use Blade templates with dompdf for PDF generation
- Use PhpSpreadsheet for Excel export
- CSV as fallback export format

### Report Storage
- Store generated reports in storage/app/reports/
- Use UUID for report filenames
- Keep report metadata in database (report_logs table)

### Report Types
1. **Project Summary** - Project details, progress, team members
2. **Financial Summary** - Journal entries, budget vs actual
3. **Daily Report Summary** - Daily reports aggregated by project/date

## Technical Approach

- ReportService as base class
- Individual report classes extend base
- Queue-able for large reports
- Email delivery integration ready

## Key Files to Create

- Report model and migration
- ReportService (base)
- Report templates (Blade)
- PDF generation service
- Excel export service

## Dependencies
- None - these are foundational report templates