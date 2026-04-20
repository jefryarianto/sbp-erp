# Requirements

## v1.8 Purchasing Invoice & Accounts Payable

### Invoice Pembelian

- [x] **PINV-01**: User finance dapat membuat invoice pembelian dari purchase order yang sudah issued atau partially_received.
- [x] **PINV-02**: Invoice menyimpan vendor, nomor invoice vendor, tanggal invoice, tanggal jatuh tempo, dan referensi proyek.
- [x] **PINV-03**: Invoice mendukung item detail dengan quantity, harga satuan, diskon, pajak, dan subtotal per item.
- [x] **PINV-04**: Sistem mencegah duplikasi nomor invoice vendor untuk vendor yang sama.

### Three-Way Matching

- [ ] **MTCH-01**: Sistem melakukan validasi tiga arah antara PO, goods receipt, dan invoice sebelum invoice diposting.
- [ ] **MTCH-02**: Selisih quantity atau harga di atas toleransi ditandai sebagai mismatch dan memerlukan approval.
- [ ] **MTCH-03**: Invoice hanya bisa diposting jika status matching valid atau sudah ada override approval yang sah.
- [ ] **MTCH-04**: Riwayat hasil matching tersimpan dan dapat diaudit per dokumen invoice.

### Hutang Dagang (AP)

- [x] **AP-01**: Posting invoice membuat dokumen hutang dagang per vendor secara transaksional.
- [x] **AP-02**: Sistem melacak status hutang minimal open, partially_paid, paid, dan void.
- [x] **AP-03**: User finance dapat mencatat pembayaran parsial dan penuh terhadap hutang invoice.
- [x] **AP-04**: Sistem menolak pembayaran melebihi saldo hutang yang tersisa.

### Integrasi Jurnal dan Audit

- [ ] **JAP-01**: Setiap posting invoice membuat jurnal yang seimbang (debit persediaan/biaya, kredit hutang dagang).
- [ ] **JAP-02**: Setiap pembayaran hutang membuat jurnal kas/bank dan pelunasan AP yang seimbang.
- [ ] **JAP-03**: Semua write invoice, AP, pembayaran, dan jurnal berada dalam transaksi database yang sama.
- [ ] **JAP-04**: Audit linkage dari invoice ke PO, goods receipt, hutang, pembayaran, dan jurnal tersedia.

---

## Future Requirements

- Procurement non-material (jasa/peralatan) setelah alur AP material stabil.
- Monitoring operasional procurement dan AP (aging PR/PO/AP, lead time vendor, bottleneck alert).
- Supplier lead time dan evaluasi vendor.

## Out of Scope

- Otomasi rekonsiliasi bank.
- Integrasi e-faktur pihak ketiga.
- Multi-currency revaluation untuk hutang dagang.
