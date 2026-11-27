# 05: Penyederhanaan Panel Samping, Penambahan Nama Personel di Alur Dokumen, dan Tautan Detail Template pada Pengajuan Mahasiswa

**What to build:** Merapikan halaman pengajuan dokumen **Mahasiswa** dengan menghapus kartu samping yang redundan (`Aturan template`, `Pemeriksa pertama`, dan `Diteruskan ke`), memperkaya komponen `Alur dokumen` dengan nama lengkap personel & unit pada tata letak dua baris (termasuk pembaruan langsung saat memilih `Dosen Tujuan`), serta mengarahkan tautan `Unduh template untuk jenis ini` langsung ke halaman detail template yang sesuai dengan **Jenis Dokumen** dan **Unit Akademik** **Mahasiswa**.

**Blocked by:** 01: Pemisahan Surat Pengantar Magang per Program Studi dan Perluasan Kewenangan Staff TU Jurusan

**Status:** done

- [x] Kartu `Aturan template` dihapus dari halaman pengajuan dokumen untuk seluruh **Jenis Dokumen** terpilih (termasuk `?type=4`).
- [x] Kartu `Pemeriksa pertama` (jalur pejabat) dan kartu `Diteruskan ke` (jalur langsung dosen) dihapus dari panel samping halaman pengajuan dokumen.
- [x] Komponen `Alur dokumen` menampilkan nama lengkap personel beserta unitnya pada setiap langkah: nama **Staff TU** pemeriksa awal dari data `staff`, serta nama **Verifikator** dan **Penandatangan** dari jabatan aktif unit terkait (dengan fallback ke `approval_routes`), tertata dalam layout dua baris agar muat rapi di lebar panel samping 400px tanpa terpotong.
- [x] Pada jalur `Langsung ke dosen` / `Lainnya`, langkah `Dosen Tujuan` di `Alur dokumen` diperbarui secara langsung di browser menampilkan nama **Dosen** yang dipilih begitu **Mahasiswa** memilih dari dropdown `DOSEN TUJUAN`.
- [x] Tautan `Unduh template untuk jenis ini` mengarah langsung ke halaman detail template (`/templates/{templateId}`) milik template aktif yang sesuai dengan **Jenis Dokumen** dan Prodi **Mahasiswa**, dan tidak ditampilkan ketika memilih `Lainnya` atau jenis tanpa template aktif.
- [x] Pengujian controller pengajuan **Mahasiswa** dan render view `/submissions/create` lolos.
