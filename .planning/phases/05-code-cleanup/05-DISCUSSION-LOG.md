# Phase 5: Code Cleanup - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-04-18
**Phase:** 05-code-cleanup
**Areas discussed:** All areas auto-selected via --auto flag

---

## Auto Resolution (--auto mode)

| Area | Description | Resolution |
|------|------------|-----------|
| QUAL-01 | Remove hardcoded fallbacks | Throw instead of fallback (recommended) |
| QUAL-02 | Risk level filter | Add to Admin ProjectController |
| QUAL-03 | UUID constraints | Route model binding |
| ARCH-01 | User hasRole conflict | Already resolved via trait alias |
| ARCH-02 | Approval flow validation | Validate before submit |
| ARCH-03 | COA error messages | Already clear |

**Selection method:** Auto-selected via --auto flag

---

## Claude's Discretion

All remaining implementation details deferred to planner/executor.

## Deferred Ideas

None — all requirements addressed in context.