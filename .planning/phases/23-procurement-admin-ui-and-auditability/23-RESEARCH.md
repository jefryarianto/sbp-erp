# Phase 23: Procurement Admin UI and Auditability - Catatan Riset

**Gathered:** 20 April 2026

## Temuan Utama

- Web admin saat ini sudah konsisten memakai Blade controller-driven, belum ada halaman procurement khusus.
- API procurement untuk PR/PO/GR sudah tersedia dan stabil; UI admin sebaiknya memakai domain model langsung atau service query yang sejajar dengan API untuk menghindari duplikasi logic.
- Route admin sekarang memakai middleware permission granular, sehingga penambahan modul procurement web bisa mengikuti pola yang sama.
- Data audit stok sudah tersedia di `stock_mutations` dan dapat ditautkan ke goods receipt via `reference_type/reference_id`.

## Pola yang Harus Diikuti

### Blade-first admin pattern
- Tambah route web di `routes/web.php` dalam group `auth` + permission.
- Buat controller admin tipis untuk list/detail/filter.
- Gunakan view `resources/views/admin/...` dengan pattern tabel + filter form + pagination.

### Query pattern untuk operasional
- List page harus menyediakan filter:
  - `project_id`
  - `status`
  - `vendor_id` (PO/GR)
  - rentang tanggal dokumen
- Detail page eager load relasi utama agar tidak terkena N+1.

### Audit linkage
- Dari detail GR, tampilkan mutation yang cocok:
  - `reference_type = goods_receipt`
  - `reference_id = goods_receipt.id`
- Dari detail PO, tampilkan GR terkait beserta status penerimaan.
- Dari detail PR, tampilkan PO turunan dan ringkasan progress.

### Authorization dan keamanan
- Middleware permission memfilter level modul (`procurement.requisitions.view`, `procurement.orders.view`, `procurement.receipts.view`).
- Scope project tetap divalidasi di controller sebelum render detail.

## Risiko dan Mitigasi

- **N+1 query pada halaman detail/timeline**: lock eager loading relasi kunci dan gunakan pagination pada child list.
- **UI menampilkan data lintas proyek yang tidak berhak**: selalu enforce project scope setelah route model binding.
- **Status timeline membingungkan user**: standarkan label status PR/PO/GR di helper/view partial.
- **Audit mutation tidak sinkron**: tampilkan fallback empty-state jelas jika belum ada mutation untuk GR draft/cancelled.

## Implikasi ke Planning

- Plan 01 fokus fondasi web route, controller admin, dan halaman list/detail PR-PO.
- Plan 02 fokus halaman GR dan panel histori stock mutation yang terhubung ke dokumen.
- Plan 03 fokus filter operasional, timeline/audit linkage, dan test fitur web procurement.

## Validasi Minimum

- Admin bisa membuka daftar dan detail PR, PO, GR dari web admin.
- Filter status/proyek/vendor/tanggal berfungsi di halaman list.
- Detail GR menampilkan stock mutation terkait bila receipt sudah received.
- User tanpa scope project tidak bisa membuka detail procurement project lain.

---

*Research completed: 20 April 2026*
