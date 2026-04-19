# Phase 12: Import — Catatan Riset Singkat

## Prinsip implementasi

- Tidak menambah dependency CSV baru: gunakan `SplFileObject` + `fgetcsv` agar ringan dan sesuai pola repo.
- Tangani kasus umum file dari Excel:
  - BOM UTF-8 di header pertama.
  - Baris kosong di akhir file.
  - Spasi di sekitar header/values.

## Risiko & mitigasi

- File upload besar: proses **streaming** (iterasi per baris), hindari load seluruh file ke memory.
- Validasi per-baris: simpan hasil error per row untuk preview.
- Commit harus transactional (IMP-08): jika ada error / exception, rollback penuh.
