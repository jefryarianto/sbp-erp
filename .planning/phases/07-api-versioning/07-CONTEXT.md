# Phase 7: API Versioning - Context

**Gathered:** 18 April 2026
**Status:** Ready for planning

<domain>
## Phase Boundary

Implement API versioning with URL path-based structure (/api/v1/, /api/v2/) using Laravel route groups and middleware for backward compatibility.

</domain>

<decisions>
## Implementation Decisions

### Versioning Strategy
- **D-01:** URL path-based versioning (/api/v1/, /api/v2/)
- **Rationale:** Simpler to debug, visible in every request, industry standard

### Route Structure
- **D-02:** Use Laravel route groups with prefix for versioning
- **D-03:** Migrate existing /api/* routes to /api/v1/* as baseline
- **D-04:** Create /api/v2/ for future breaking changes

### Deprecation Headers
- **D-05:** Implement Deprecation header (RFC 8594)
- **D-06:** Implement Sunset header pointing to v2 replacement
- **D-07:** Add X-API-Deprecated custom header for additional context
- **D-08:** Add X-API-Successor header for replacement endpoint

### Implementation Pattern
- **D-09:** Use controller inheritance pattern for V2 to avoid code duplication
- **D-10:** Create V2 resources for response transformation when needed

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Existing API Routes
- `sbp-api/routes/api.php` — Current API routes to be versioned
- `sbp-api/app/Http/Controllers/Api/` — Existing API controllers

### Research Findings
- `.planning/phases/07-api-versioning/07-RESEARCH.md` — Domain research

</canonical_refs>

<codebase_context>
## Existing Code Insights

### Reusable Assets
- Existing API controllers in app/Http/Controllers/Api/
- Laravel middleware infrastructure
- Route groups with prefix support
- Sanctum for API authentication

### Established Patterns
- RESTful controller pattern
- API Resources for response transformation
- Middleware for cross-cutting concerns

### Integration Points
- api.php routes file: Add version prefix
- AppServiceProvider: Register middleware
- Create new controllers or extend existing for V2

</codebase_context>

<specifics>
## Specific Ideas

- Migration strategy: Keep v1 as-is, add v2 for new/changed endpoints
- Deprecation timeline: v1 deprecated after v2 is stable (configurable)
- Rate limiting: Different limits per version via throttle middleware

</specifics>

<deferred>
## Deferred Ideas

- GraphQL API — future consideration
- API analytics/monitoring — future phase
- Webhook/event system — separate milestone

</deferred>

---

*Phase: 07-api-versioning*
*Context gathered: 18 April 2026*