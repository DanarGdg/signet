# 15: Revisi Code Review — Akses Master Admin, Scope Unit Endpoint Templat, dan Hapus Fallback Unit apiDetail (Ticket #09, #13)

**What to build:** Memperbaiki celah otorisasi dan lingkup unit **Staff TU** serta sisa fallback nama unit statis pada detail antrean API hasil *code review* kedua. **Delegasi revisi untuk agent pengerja Ticket #09 (dan #13 untuk fallback `apiDetail`).**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Penjaga akses pratinjau dan unduhan dokumen mengizinkan akun **Master Admin** mengakses berkas lintas unit sesuai ADR-0010 dan dokumentasi kontraknya, serta respons HTTP `403` tidak merender halaman `404`.
- [x] Seluruh endpoint pengelolaan versi dan unduhan templat surat **Staff TU** (daftar versi, unggah versi baru, aktivasi versi, unduh templat, dan unduh versi) memvalidasi bahwa templat berada dalam lingkup **Unit Akademik** akun **Staff TU** yang sedang login (ADR-0010), dan menolak akses lintas unit.
- [x] Endpoint JSON detail antrean dokumen menghapus fallback statis `'Teknik Informatika'` ketika unit **Subjek Pemohon** tidak ditemukan dan mengembalikan nilai aktual dari basis data (atau `null` / `'-'`).
- [x] Pengujian unit memverifikasi akses **Master Admin** diizinkan, akses lintas unit pada endpoint versi/unduhan templat ditolak, dan keluaran detail antrean bebas dari unit hardcoded.
