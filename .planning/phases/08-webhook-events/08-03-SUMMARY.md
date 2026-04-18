---
phase: 08-webhook-events
plan: 03
subsystem: Webhook Delivery
tags: [webhook, delivery, queue, retry]
dependency_graph:
  requires: [08-01, 08-02]
  provides: [WH-10, WH-11, WH-12, WH-13]
  affects: [WebhookDispatcherService]
tech_stack:
  - Laravel Queue
  - Laravel HTTP Client
  - HMAC-SHA256
patterns:
  - Job with Retry
  - Delivery Logging
key_files:
  created:
    - sbp-api/database/migrations/2026_04_18_000003_create_webhook_delivery_logs_table.php
    - sbp-api/app/Domain/Master/Models/WebhookDeliveryLog.php
    - sbp-api/app/Jobs/DeliverWebhookJob.php
    - sbp-api/app/Http/Controllers/Api/WebhookDeliveryController.php
  modified:
    - sbp-api/app/Services/WebhookDispatcherService.php
    - sbp-api/routes/api.php
decisions: []
metrics:
  duration: N/A (completed in same session)
  completed_date: "2026-04-18"
---

# Phase 08 Plan 03: Webhook Delivery Summary

## Overview

Sistem delivery webhook dengan retry logic, signature verification, dan delivery logging.

## Key Components

### Database Migration
- **webhook_delivery_logs table** dengan kolom:
  - `id` (UUID, primary key)
  - `webhook_id` (UUID, foreign key)
  - `event_type` (string)
  - `payload` (JSON)
  - `response_status` (integer, nullable)
  - `response_body` (text, nullable)
  - `attempt_number` (integer)
  - `status` (enum: pending, success, failed)
  - `error_message` (text, nullable)
  - `http_code` (integer, nullable)
  - `delivered_at` (timestamp, nullable)

### WebhookDeliveryLog Model
- Extends BaseModel dengan UUID
- Relationships: webhook() → Webhook
- Scopes: successful(), failed(), pending()

### DeliverWebhookJob
- Implements ShouldQueue
- Retry strategy: 3 attempts dengan exponential backoff (10s, 60s, 300s)
- Timeout: 30 detik per attempt
- Features:
  - HMAC-SHA256 signature generation
  - Custom headers: X-Webhook-Signature, X-Webhook-Event, X-Webhook-Timestamp
  - POST ke webhook URL dengan JSON payload
  - Response logging
  - Auto-retry on failure

### API Endpoints
| Method | Endpoint | Deskripsi |
|-------|----------|-----------|
| GET | /api/v1/webhooks/{id}/deliveries | List delivery logs |
| GET | /api/v1/webhooks/deliveries/{id} | Show delivery log |
| POST | /api/v1/webhooks/deliveries/{id}/retry | Retry failed delivery |

## Payload Structure

```json
{
  "event": "project.created",
  "timestamp": "2026-04-18T12:00:00Z",
  "data": {
    "id": "uuid",
    "name": "Project Name",
    "code": "PRJ001",
    "status": "active"
  },
  "original_attributes": { ... }
}
```

## Dependencies

- WH-10: Webhook delivery job dengan retry ✅
- WH-11: Signature verification ✅
- WH-12: Webhook delivery log table ✅
- WH-13: Webhook delivery status API ✅

## Threats Mitigated

| Threat ID | Component | Mitigation |
|-----------|-----------|------------|
| T-WH03-01 | Delivery proof | Log semua delivery attempts |
| T-WH03-02 | Endpoint timeout | 30s timeout, 3 retries dengan backoff |
| T-WH03-03 | Signature tampering | HMAC-SHA256 |

## Status

**Complete** - All components implemented