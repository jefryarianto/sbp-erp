# Project Retrospective

*Dokumen hidup yang diperbarui setiap milestone agar pembelajaran bisa dipakai ulang di milestone berikutnya.*

## Milestone: v1.7 - Procurement & Purchasing

**Shipped:** 20 April 2026  
**Phases:** 4 | **Plans:** 12 | **Sessions:** 1

### What Was Built
- Workflow procurement material end-to-end dari PR -> PO -> goods receipt.
- Integrasi goods receipt ke stock dan stock mutation secara transaksional.
- Admin UI procurement untuk daftar/detail PR, PO, dan GR dengan filter operasional.

### What Worked
- Pemecahan fase 20-23 menjaga scope tetap terukur dan mudah diverifikasi.
- Reuse domain inventory mengurangi duplikasi logic stok dan mempercepat delivery.

### What Was Inefficient
- Sebagian konteks git milestone belum rapi karena banyak perubahan lokal belum ter-commit.
- Verifikasi web test terhambat issue permission Blade cache pada environment saat ini.

### Patterns Established
- Business rule procurement dipusatkan di service/action backend, controller tetap tipis.
- Setiap write procurement yang menyentuh stok dijaga dalam transaksi yang sama.

### Key Lessons
1. Dependensi environment test web perlu distabilkan lebih awal agar validasi UI tidak tertunda.
2. Alur procurement lebih aman saat validasi quantity ditempatkan berlapis (request + service).

### Cost Observations
- Model mix: N/A (tidak terekam otomatis di repo ini)
- Sessions: 1
- Notable: Eksekusi fase cepat karena fondasi authorization dan inventory sudah matang dari milestone sebelumnya.

---

## Cross-Milestone Trends

### Process Evolution

| Milestone | Sessions | Phases | Key Change |
|-----------|----------|--------|------------|
| v1.7 | 1 | 4 | Menambahkan alur procurement end-to-end dengan validasi kuantitas dan integrasi stok |

### Cumulative Quality

| Milestone | Tests | Coverage | Zero-Dep Additions |
|-----------|-------|----------|-------------------|
| v1.7 | 25 test procurement regression + test API PR/PO | N/A | 0 |

### Top Lessons (Verified Across Milestones)

1. Service layer untuk business rule kritikal menjaga konsistensi domain dan mempermudah regression test.
2. Integrasi lintas domain (procurement ke inventory) harus dibangun transaksional sejak awal, bukan belakangan.
