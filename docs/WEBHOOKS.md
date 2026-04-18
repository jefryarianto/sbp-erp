# Webhook Documentation

SBP ERP menggunakan sistem webhook untuk memberitahu sistem eksternal tentang event yang terjadi di dalam sistem.

## Event Types

Berikut adalah semua event yang didukung:

### Project Events
| Event | Deskripsi |
|-------|-----------|
| `project.created` | Project baru dibuat |
| `project.updated` | Project diperbarui |
| `project.deleted` | Project dihapus |

### Daily Report Events
| Event | Deskripsi |
|-------|-----------|
| `daily_report.created` | Laporan harian baru dibuat |
| `daily_report.updated` | Laporan harian diperbarui |
| `daily_report.deleted` | Laporan harian dihapus |

### Journal Entry Events
| Event | Deskripsi |
|-------|-----------|
| `journal_entry.created` | Entri jurnal baru dibuat |
| `journal_entry.updated` | Entri jurnal diperbarui |
| `journal_entry.deleted` | Entri jurnal dihapus |

### Test Event
| Event | Deskripsi |
|-------|-----------|
| `webhook.test` | Event test dari endpoint ping |

## Payload Structure

Setiap webhook payload memiliki struktur berikut:

```json
{
  "event": "project.created",
  "timestamp": "2026-04-18T12:00:00Z",
  "data": {
    "id": "uuid-project",
    "name": "Nama Project",
    "code": "PRJ001",
    "status": "active"
  },
  "original_attributes": {
    "id": "uuid-project",
    "name": "Nama Lama",
    "code": "PRJ001",
    "status": "draft"
  }
}
```

### Keterangan Field:
- `event`: Nama event type
- `timestamp`: Waktu event terjadi (ISO 8601)
- `data`: Data entity terkait
- `original_attributes`: Data sebelum perubahan (hanya untuk event update)

## Signature Verification

Setiap request webhook menyertakan signature untuk verifikasi keaslian payload.

### Headers

| Header | Deskripsi |
|--------|-----------|
| `X-Webhook-Signature` | HMAC-SHA256 signature |
| `X-Webhook-Event` | Nama event |
| `X-Webhook-Timestamp` | Timestamp untuk replay protection |

### Verifikasi Signature (PHP)

```php
$payload = file_get_contents('php://input');
$signature = hash_hmac('sha256', $payload, $webhook_secret);

if (hash_equals($expectedSignature, $signature)) {
    // Payload valid
}
```

### Verifikasi Signature (JavaScript/Node.js)

```javascript
const crypto = require('crypto');
const signature = crypto
  .createHmac('sha256', webhookSecret)
  .update(JSON.stringify(payload))
  .digest('hex');

if (signature === expectedSignature) {
  // Payload valid
}
```

### Verifikasi Signature (Python)

```python
import hmac
import hashlib

signature = hmac.new(
    webhook_secret.encode(),
    json.dumps(payload).encode(),
    hashlib.sha256
).hexdigest()

if signature == expected_signature:
    # Payload valid
```

## Testing

### Endpoint Test

Gunakan endpoint berikut untuk menguji konfigurasi webhook:

```
POST /api/v1/webhooks/{webhook_id}/test
Authorization: Bearer {token}
```

**Response Berhasil:**
```json
{
  "message": "Test webhook dispatched successfully",
  "webhook_id": "uuid",
  "event_type": "webhook.test"
}
```

### Response Logs

Lihat delivery logs di:
```
GET /api/v1/webhooks/{webhook_id}/deliveries
```

## Error Codes

| HTTP Code | Deskripsi |
|-----------|-----------|
| 200 | Berhasil |
| 400 | Request tidak valid |
| 401 | Signature tidak valid |
| 404 | Webhook tidak ditemukan |
| 429 | Rate limit exceeded |
| 500 | Server error |

## Best Practices

1. **Verify Signature**: Selalu verifikasi signature sebelum memproses payload
2. **Replay Protection**: Gunakan timestamp header untuk mencegah replay attack
3. **Timeout**: Endpoint harus merespon dalam 30 detik
4. **Retry**: Jika endpoint tidak tersedia, sistem akan retry sampai 3 kali dengan interval 10s, 60s, 300s