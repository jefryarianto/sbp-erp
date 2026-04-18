# Phase 9: Reporting Dashboard - Context

**Gathered:** 18 April 2026
**Status:** Ready for planning
**Source:** Auto-detected from existing codebase + requirements analysis

<domain>
## Phase Boundary

Build comprehensive portfolio reporting dashboard with charts and KPIs. Uses existing `PortfolioDashboardService` (already provides summary data) but requires new visualizations for status distribution, resource utilization, and financial metrics.

</domain>

<decisions>
## Implementation Decisions

### Data Source
- **D-01:** Use existing `PortfolioDashboardService::getPortfolioDashboard()` for base data
- **Rationale:** Already aggregates project data, SPI, CPI, health metrics
- **Files:** `sbp-api/app/Domain/Master/Services/PortfolioDashboardService.php`

### Charts Approach
- **D-02:** Use Chart.js (already loaded in project dashboard)
- **Rationale:** Proven, lightweight, works with existing PDF export pattern
- **Implementation:** Add canvas elements for new charts in existing dashboard

### Financial Data
- **D-03:** Calculate from existing journal entries via `JournalEntry` model
- **Rationale:** Financial data already captured in journal entries
- **Metrics:** Sum credit = revenue, Sum debit = expenses

### KPI Widgets
- **D-04:** Projects on track = health === 'excellent'
- **D-05:** Overdue tasks = calculated from daily report due dates
- **D-06:** Budget variance = (total_budget - total_actual_cost) / total_budget * 100

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Existing Dashboard
- `sbp-api/resources/views/admin/dashboard.blade.php` — Existing portfolio dashboard (KPI cards, project table)
- `sbp-api/app/Domain/Master/Services/PortfolioDashboardService.php` — Data service
- `sbp-api/app/Domain/Master/Services/DashboardService.php` — Per-project data

### Financial Data
- `sbp-api/app/Domain/Finance/Models/JournalEntry.php` — For revenue/expense calculations

### Project Models
- `sbp-api/app/Domain/Master/Models/Project.php` — For status data

</canonical_refs>

<specifics>
## Specific Requirements

From REQUIREMENTS.md:
- RPT-01: Portfolio overview with project count, total budget, completion % (EXISTING - KPI cards already present)
- RPT-02: Project status distribution chart (active, completed, on-hold) (NEW - needs chart)
- RPT-03: Financial summary (total revenue, expenses, profit margin) (NEW - needs service queries)
- RPT-04: Resource utilization chart (labor, equipment, materials) (NEW - needs chart)
- RPT-05: KPI widgets (projects on track, overdue tasks, budget variance) (NEW - needs widgets)

</specifics>

<deferred>
## Deferred Ideas

None — all 5 requirements should be addressable

</deferred>

---

*Phase: 09-reporting-dashboard*
*Context gathered: 18 April 2026 via codebase analysis*