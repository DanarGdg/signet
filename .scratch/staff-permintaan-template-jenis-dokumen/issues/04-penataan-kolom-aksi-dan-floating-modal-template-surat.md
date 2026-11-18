# 04: Penataan Kolom Aksi Tabel dan Floating Modal Tambah Template Surat

**What to build:** Menyelaraskan tampilan kolom AKSI pada tabel katalog template surat sesuai Figma Frame `#276:414` (3 tombol proporsional), memperbaiki dialog modal "Tambah Template" agar melayang sebagai floating modal overlay standar SIGNET di tengah layar (bukan jatuh di bawah tabel), serta mengunci tombol pemicu di header kanan atas.

**Blocked by:** None

**Status:** done

- [x] Menuliskan aturan CSS terpusat pada `public/css/staff.css` untuk kelas-kelas tombol aksi:
  - `.btn-unduh-teal`: Background `#0C7D9E`, teks putih, padding `10px 12px`, border-radius `8px`, font 14px DM Sans.
  - `.btn-unggah-outline`: Background `#FFFFFF`, border `1px solid #0C7D9E`, teks `#0C7D9E`, padding `10px 12px`, border-radius `8px`.
  - `.btn-icon-square`: Dimensi `36x36px`, border `1px solid #DDE3EC`, background putih, border-radius `8px`, ikon riwayat jam abu-abu.
  - `.staff-actions-group`: Layout flex baris horizontal, alignment center, gap `8px`.
- [x] Memperbaiki struktur modal "Tambah Template" (`#modal-add-template`) dan "Unggah Versi Baru" (`#modal-upload-version`) agar menggunakan fixed floating backdrop (`position: fixed; inset: 0; z-index: 2000; background: rgba(11, 31, 58, 0.5); display: flex; align-items: center; justify-content: center;`).
- [x] Mengintegrasikan penutupan modal saat mengklik area backdrop luar atau menekan tombol `Esc`.
- [x] Memastikan tombol pemicu "Tambah Template" tetap berada di area header kanan atas (`.staff-header-actions`) sejajar dengan judul halaman pada semua resolusi layar desktop.
- [x] Memastikan seluruh alur unggah berkas DOCX, deteksi penanda sistem, pengunduhan berkas, dan histori versi berfungsi tanpa kendala.
