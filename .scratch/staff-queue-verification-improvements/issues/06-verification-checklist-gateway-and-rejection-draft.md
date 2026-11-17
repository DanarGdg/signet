# 06: Kriteria Kelayakan Berkas Awal (Checklist Gateway) & Otomasi Draf Penolakan

**What to build:**
Tiga butir Kriteria Kelayakan Berkas Awal pada panel telaah verifikasi berfungsi sebagai gerbang validasi aktif:
1. Format & isi surat sesuai template institusi
2. Data pemohon & perihal surat valid
3. Penanda sistem terdeteksi lengkap

Tombol "Teruskan ke Pejabat" di bilah keputusan bawah berada dalam status dinonaktifkan (`disabled`) hingga ketiga kriteria dicentang oleh Staff TU. Apabila ada butir yang tidak dicentang dan Staff TU memilih tombol "Kembalikan / Tolak", formulir alasan penolakan pada modal secara otomatis terisi draf poin kriteria yang tidak lolos, mempercepat proses administrasi. Hasil centang kelayakan dicatat ke dalam catatan keputusan alur saat berkas diteruskan.

**Blocked by:** 01: Eliminasi Lag Modal Ubah Alur & Isolasi Iframe Pratinjau, 02: Resolusi Ukuran Berkas Dinamis & Penonaktifan Tab Versi v2 Kosong

**Status:** resolved

- [x] Ketiga checkbox kriteria kelayakan berkas awal terhubung dengan status aktif/nonaktif tombol "Teruskan" di bilah bawah.
- [x] Tombol "Teruskan" terkunci (disabled) selama masih ada kriteria yang belum tercentang, dan menjadi aktif saat 3/3 terpenuhi.
- [x] Memilih opsi "Kembalikan / Tolak" saat kriteria tidak terpenuhi secara otomatis mengisi bidang alasan penolakan dengan draf butir yang gagal.
- [x] Catatan evaluasi kelayakan berkas awal tersimpan ke atribut catatan alur (`decision_note`) saat aksi diteruskan diproses.

