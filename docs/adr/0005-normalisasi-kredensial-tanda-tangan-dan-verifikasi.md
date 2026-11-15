# Normalisasi Kredensial Tanda Tangan dan Audit Verifikasi Publik

Menyatukan penyimpanan kredensial penandatanganan (gambar spesimen visual dan hash PIN 6 digit) ke tingkat pengguna (`users` / entitas kredensial terpadu). Sebelumnya, kolom kredensial diduplikasi pada tabel `students` dan `lecturers`, yang mengharuskan pembaruan ganda di kode model. Setiap pembubuhan tanda tangan (baik digital resmi maupun mandiri) wajib memvalidasi PIN dan dicatat ke tabel bukti tanda tangan (`signatures`) sebagai dasar hukum audit dan layanan verifikasi publik via pemindaian kode QR.
