# Phase 12: Import — Context

Dokumen ini dibuat saat `/gsd-plan-phase` dijalankan tanpa hasil `/gsd-discuss-phase` sebelumnya.

## Keputusan (operasional, untuk menghindari ambiguitas)

- CSV wajib memiliki **baris header** pada baris pertama.
- **Delimiter**: koma (`,`) dan mendukung nilai ber-quote (`"...")` sesuai standar CSV.
- Header field mengikuti **snake_case** sesuai requirement:
  - Project: `name,description,budget,start_date,end_date`
  - Material: `name,unit,category,unit_price`
  - Vendor: `name,address,phone,email`
- Format tanggal untuk impor: `YYYY-MM-DD` (contoh: `2026-04-18`).
- Mode impor:
  - **Preview**: parse + validasi, **tanpa** menulis ke database.
  - **Commit**: hanya berjalan bila preview **tanpa error**; penulisan dilakukan dalam **DB transaction** (all-or-nothing) sesuai IMP-08.

## Di luar scope

- Mapping header kustom/alias.
- Fuzzy matching kategori material/vendor.
- Update/Upsert data existing (impor = create baru; duplikasi mengikuti constraint DB/validasi yang ditetapkan).
