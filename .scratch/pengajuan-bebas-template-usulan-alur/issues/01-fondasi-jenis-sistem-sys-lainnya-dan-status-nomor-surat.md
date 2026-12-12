# 01: Fondasi Jenis Sistem `SYS-LAINNYA` & Status Deteksi Nomor Surat per Dokumen

**What to build:** Menyediakan jenis sistem tersembunyi `SYS-LAINNYA` (`pejabat`, lingkup pemeriksaan `prodi`, unit akademik global/`NULL`, tanpa kewajiban nomor surat statis) secara idempoten di skema/seeder dan modul **Jenis Dokumen** berdampingan dengan `SYS-LAINNYA-DOSEN` tanpa memutus perilaku eksisting, memastikan `SYS-LAINNYA` disembunyikan dari katalog **Jenis Dokumen** publik maupun kelolaan, serta menyediakan atribut tingkat dokumen untuk merekam status deteksi penanda `{{nomor_surat}}` pada berkas PDF aktif sehingga alur pemeriksaan **Staff TU** dan finalisasi dapat membacanya secara konsisten.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Jenis sistem `SYS-LAINNYA` tersedia secara idempoten pada skema/seeder dan dapat ditemukan/diprovisikan otomatis melalui model **Jenis Dokumen** dengan `category = 'pejabat'`, `review_scope = 'prodi'`, `academic_unit_id = NULL`, `requires_letter_number = 0`, dan `is_active = 1`.
- [x] `SYS-LAINNYA` tidak pernah muncul pada daftar katalog **Jenis Dokumen** bagi **Mahasiswa**, daftar kelolaan master **Jenis Dokumen** bagi **Staff TU**, maupun filter dropdown jenis dokumen yang tidak seharusnya menampilkan jenis sistem tersembunyi (termasuk dropdown filter **Tiket Permintaan Dosen**).
- [x] Jenis sistem lama `SYS-LAINNYA-DOSEN` tetap dibiarkan utuh pada tiket ini agar seluruh pengujian eksisting tetap lulus tanpa regresi.
- [x] Skema tabel dokumen memiliki atribut boolean/flag per-dokumen (default tidak aktif / `0` atau `false`) untuk menyimpan status deteksi penanda `{{nomor_surat}}` pada berkas PDF aktif, beserta dukungan migrasi/seeder idempoten yang aman dijalankan ulang.
- [x] Penyimpanan dokumen baru melalui layanan alur dokumen dapat menerima dan menyimpan status deteksi `{{nomor_surat}}` per dokumen tanpa mengganggu pembuatan dokumen jenis lain.
- [x] Pengujian terisolasi memverifikasi provisi idempoten `SYS-LAINNYA`, ketersembunyiannya dari katalog **Jenis Dokumen** dan filter **Tiket Permintaan Dosen**, serta persistensi flag deteksi `{{nomor_surat}}` pada dokumen baru, dan seluruh suite pengujian eksisting tetap lulus.

## Comments

### Code Review Revision Required (2026-12-12)
- **[Spec — Missing/Partial]** `SYS-LAINNYA` bocor ke dropdown filter **Tiket Permintaan Dosen** (`app/Models/PermintaanDosen.php:80`, `getAvailableDocumentTypes()`). Query saat ini hanya mengecualikan `COALESCE(dt.category, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')`, padahal `SYS-LAINNYA` sekarang ber-`category = 'pejabat'`.
  - **Perbaikan yang diperlukan:** Kecualikan `DocumentType::HIDDEN_SYSTEM_CODES` pada klausa `WHERE` di `PermintaanDosen::getAvailableDocumentTypes()` (tetap izinkan fallback `EXISTS` jika memang ada baris historis `permintaan_dosen`), lalu tambahkan asersi pada pengujian fondasi `SYS-LAINNYA` yang memastikan `SYS-LAINNYA` tidak muncul pada `PermintaanDosen::getAvailableDocumentTypes()`.
