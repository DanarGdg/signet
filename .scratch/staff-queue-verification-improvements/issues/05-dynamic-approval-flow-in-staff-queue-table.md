# 05: Alur Dinamis Tabel Antrean Dokumen (`/staff/queue/*`)

**What to build:**
Kolom "ALUR" pada tabel antrean dokumen Staff TU (pada tab `needs_review` dan `in_progress`) merender seluruh rantai tahapan persetujuan nyata dari tabel `document_approval_steps` secara dinamis dalam bentuk rangkaian pill horizontal responsif. Dokumen yang memiliki tahapan persetujuan kustom atau bertingkat (seperti dokumen #263 yang memiliki tahapan `Kaprodi` → `Dosen Pembimbing` → `Kajur`) menampilkan seluruh tahapan tersebut secara lengkap dengan status pill yang akurat (selesai, aktif, menunggu). Perilaku ini konsisten baik saat halaman dimuat (PHP server-side) maupun saat dilakukan pencarian/filter live (AJAX JavaScript).

**Blocked by:** 03: Pemisahan Metadata Jenis Dokumen dari Perihal pada Halaman Telaah

**Status:** done

- [x] Fungsi pengambilan data antrean staf memuat koleksi tahapan persetujuan konkret (`document_approval_steps`) untuk setiap dokumen yang ditampilkan.
- [x] Kolom ALUR pada tabel antrean merender seluruh rantai tahapan nyata dari data dokumen, bukan string kaku yang di-hardcode.
- [x] Dokumen transaksi pengujian #263 menampilkan pill tahapan "Dosen Pembimbing" di antara Kaprodi dan Kajur pada tabel antrean `in-progress`.
- [x] Komponen rendering JavaScript pada filter live/pencarian antrean mengonsumsi array langkah dari API dan merender pill dinamis yang serupa.
