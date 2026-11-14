# Integrasi Skema Data Permintaan Surat Dosen dengan Antrean Staff TU

Modul *Minta Surat* sisi Dosen dirancang untuk mengajukan pembuatan surat dinas kepada Staff TU. Terdapat alternatif untuk membuat tabel pengajuan surat dosen secara independen terpisah dari antrean staff.

Kami memutuskan untuk mengintegrasikan modul *Minta Surat* langsung dengan tabel `permintaan_dosen` dan `lampiran_permintaan_dosen` yang telah didefinisikan pada modul Staff TU.

Alasannya:
1. Hubungan antara Dosen pemohon dan Staff TU pemeriksa adalah alur kerja dua arah yang sinkron.
2. Saat Dosen menekan "Kirim Permintaan", data otomatis masuk ke antrean `Staff\PermintaanDosenController` (`/staff/permintaan-dosen`).
3. Saat Staff TU mengunggah draf/surat bertanda tangan atau mengalihkan ke pimpinan, status pada halaman Dosen (`baru`, `diproses`, `menunggu_info`, `selesai`, `dialihkan`) langsung terbarui secara konsisten tanpa replikasi data atau webhook sinkronisasi.
