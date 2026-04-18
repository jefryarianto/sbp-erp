---
phase: 08-webhook-events
plan: 02
subsystem: Webhook Configuration
tags: [webhook, config, admin-ui]
dependency_graph:
  requires: []
  provides: [WH-06, WH-07, WH-08, WH-09]
  affects: [Webhook model, API routes]
tech_stack:
  - Laravel migrations
  - Livewire
  - Tailwind CSS
patterns:
  - CRUD Pattern
  - Livewire Component
key_files:
  created:
    - sbp-api/database/migrations/2026_04_18_000002_create_webhooks_table.php
    - sbp-api/app/Domain/Master/Models/Webhook.php
    - sbp-api/app/Http/Controllers/Api/WebhookController.php
    - sbp-api/app/Http/Requests/Api/StoreWebhookRequest.php
    - sbp-api/app/Http/Controllers/Admin/WebhookController.php
    - sbp-api/app/Livewire/Admin/WebhookManager.php
    - sbp-api/resources/views/admin/webhooks/index.blade.php
    - sbp-api/resources/views/livewire/admin/webhook-manager.blade.php
  modified:
    - sbp-api/routes/api.php
    - sbp-api/routes/web.php
decisions: []
metrics:
  duration: N/A (completed in same session)
  completed_date: "2026-04-18"
---

# Phase 08 Plan 02: Webhook Configuration Summary

## Overview

Konfigurasi webhook infrastructure: database table, model, CRUD API, dan admin UI untuk manajemen webhook.

## Key Components

### Database Migration
- **webhooks table** dengan kolom:
  - `id` (UUID, primary key)
  - `url` (string, max 500)
  - `secret` (string, untuk HMAC signature)
  - `events` (JSON array)
  - `is_active` (boolean)
  - `name` (nullable)
  - `description` (nullable)
  - `created_by` (UUID, foreign key)
  - `created_at`, `updated_at` (timestamps)

### Webhook Model
- Extends BaseModel dengan UUID primary key
- Relationships: creator() → User
- Scopes: active()
- Helper methods:
  - getEventTypes(): array
  - subscribesToEvent($eventType): bool
  - generateSignature($payload): string
  - getAllowedEventTypes(): array

### API Endpoints (CRUD)
| Method | Endpoint | Deskripsi |
|-------|----------|-----------|
| GET | /api/v1/webhooks | List all webhooks |
| POST | /api/v1/webhooks | Create webhook |
| GET | /api/v1/webhooks/{id} | Show webhook |
| PUT | /api/v1/webhooks/{id} | Update webhook |
| DELETE | /api/v1/webhooks/{id} | Delete webhook |
| POST | /api/v1/webhooks/{id}/toggle | Toggle active status |

### Admin UI
- **Route**: `/admin/webhooks` (requires admin role)
- **Livewire Component**: `WebhookManager`
- Features:
  - List webhooks dengan filter status
  - Create/Edit webhook modal
  - Toggle active status
  - Delete confirmation
  - Generate secret button

## Dependencies

- WH-06: Webhooks table migration ✅
- WH-07: Webhook model ✅
- WH-08: Webhook CRUD API ✅
- WH-09: Admin UI ✅

## Threats Mitigated

| Threat ID | Component | Mitigation |
|-----------|-----------|------------|
| T-WH02-01 | Webhook URL | Validasi URL http/https only |
| T-WH02-02 | Webhook secret | Hash storage, tidak di-expose di API |
| T-WH02-03 | Config exposure | Secret exclude dari response |

## Status

**Complete** - All components implemented