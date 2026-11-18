# 03: Integrasi Alur Tindakan "Buat Surat", "Kirim Langsung", dan Panel "Surat Terkait"

**What to build:** Mengintegrasikan seluruh tindakan di panel kanan halaman detail permintaan dosen (`/staff/permintaan-dosen/{id}`): tombol utama "Buat Surat" untuk meneruskan tiket menjadi dokumen resmi ber-TTD pejabat via pre-filled redirect form submission, tombol "Kirim Langsung ke Dosen" via modal pop-up, aksi penolakan resmi, serta panel dinamis "Surat Terkait" sesuai Figma Frame `#300:18069` dan ADR 0007.

**Blocked by:** 01, 02

**Status:** done

- [x] Menghubungkan tombol "Buat Surat" ke endpoint `staff/submissions/create?from_request={id}`.
- [x] Menyesuaikan `SubmissionController` pada aksi create agar mendeteksi parameter `from_request` dan melakukan pre-fill otomatis terhadap nama dosen pemohon, instansi tujuan, perihal surat, tanggal kegiatan, serta melampirkan berkas dari tiket permintaan dosen.
- [x] Menyempurnakan form modal "Kirim langsung ke dosen" (Figma Frame `#300:18378`) lengkap dengan input berkas PDF surat jadi, catatan untuk dosen, checkbox persetujuan pengiriman tanpa TTD pejabat, dan pengalihan status tiket menjadi `selesai`.
- [x] Menyediakan aksi penolakan tiket permintaan dengan dialog input alasan penolakan, memutasi status tiket menjadi `dialihkan`/`ditolak`, dan menerbitkan notifikasi in-app kepada dosen pemohon.
- [x] Mengimplementasikan panel "Surat Terkait" (Figma Frame `#300:18308`): jika belum dibuatkan dokumen resmi menampilkan empty state informatif; jika sudah dibuatkan dokumen resmi menampilkan nomor kode pengajuan, judul surat, dan status persetujuan terkini.
