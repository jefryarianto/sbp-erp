# Phase 25: Three-Way Matching Workflow - Catatan Riset

**Gathered:** 20 April 2026

## Temuan Utama

- Fondasi invoice phase 24 sudah menyediakan relasi PO item dan GR item yang cukup untuk matching tanpa redesign schema besar.
- Risiko mismatch terbesar muncul pada:
  - quantity invoice melebihi received atau ordered
  - harga invoice menyimpang dari PO price
  - invoice item tidak punya referensi GR yang valid
- Three-way matching paling aman dipisah menjadi:
  1. kalkulasi hasil matching
  2. keputusan status invoice
  3. approval override untuk mismatch

## Pola yang Harus Diikuti

### Matching engine pattern
- Buat service khusus (mis. `PurchaseInvoiceMatchingService`) yang:
  - membaca invoice + item + dokumen sumber
  - menghitung variance quantity dan price per item
  - menghasilkan status item-level dan header-level
- Simpan hasil per item agar audit bisa ditelusuri.

### Tolerance handling
- Tolerance default harus jelas (mis. persen atau nilai absolut).
- Tolerance check dilakukan konsisten untuk:
  - quantity variance
  - unit price variance
- Seluruh tolerance decision ditulis ke match result.

### Approval override
- Buat endpoint/action override approval terpisah.
- Simpan alasan override sebagai mandatory field.
- Guard permission + project scope harus ketat karena override memengaruhi kewajiban pembayaran.

### Posting gate
- Integrasi ke `PurchaseInvoiceService::post`:
  - blok post jika `matching_status = mismatch`
  - izinkan post jika `matching_status = matched` atau `overridden`

## Risiko dan Mitigasi

- **False positive mismatch karena rounding desimal**:
  Mitigasi: standardisasi skala komparasi (`quantity` 4 desimal, `price` 2 desimal).
- **Bypass approval mismatch via direct API post**:
  Mitigasi: gate di service posting, bukan hanya controller/request.
- **Histori matching berubah setelah override**:
  Mitigasi: append-only history record + timestamp actor.
- **Deadlock saat matching dan update invoice bersamaan**:
  Mitigasi: lock invoice header dan item sebelum kalkulasi lalu update atomik.

## Implikasi ke Planning

- Plan 25-01: schema + model + matching engine.
- Plan 25-02: workflow mismatch approval + permission + posting gate.
- Plan 25-03: audit/history endpoint + regression tests.

## Validasi Minimum

- Invoice dengan variance dalam tolerance => status `matched`.
- Invoice dengan variance di luar tolerance => status `mismatch`.
- Invoice mismatch tidak bisa diposting sebelum override approval.
- Override approval yang valid mengubah status ke `overridden`.
- Histori matching/override tersimpan dan dapat diquery per invoice.

---

*Research completed: 20 April 2026*
