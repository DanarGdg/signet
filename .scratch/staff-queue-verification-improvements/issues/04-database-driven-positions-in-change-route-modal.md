# 04: Integrasi Dropdown Posisi & Pejabat Definitif pada Modal Ubah Alur

**What to build:**
Pilihan posisi pada pembangun alur interaktif di modal ubah alur dibaca secara dinamis dari tabel basis data `positions` untuk unit akademik terkait. Saat Staff TU memilih posisi struktural (Kaprodi, Kajur, Sekretaris Jurusan), sistem secara otomatis mengunci verifikator ke pejabat definitif pemegang jabatan tersebut. Jika memilih peran fungsional institusi (seperti Dosen Pembimbing), sistem menyediakan pilihan bebas dari daftar seluruh dosen aktif, menghapus array mock `availableRoles` yang sebelumnya di-hardcode di script.

**Blocked by:** 01: Eliminasi Lag Modal Ubah Alur & Isolasi Iframe Pratinjau

**Status:** done

- [x] Kontroller telaah mengambil data master posisi dari tabel `positions` yang terhubung dengan unit akademik dan data dosen definitif.
- [x] Dropdown opsi "Posisi" pada modal ubah alur diisi secara dinamis dari data database tersebut, tanpa ada array hardcode di JavaScript.
- [x] Pemilihan posisi struktural (misal "Kaprodi" atau "Kajur") otomatis memetakan `verifier_id` ke dosen definitif yang menjabat.
- [x] Pemilihan peran penugasan fungsional (misal "Dosen Pembimbing") memungkinkan pemilihan verifikator dari daftar dosen aktif.
- [x] Perubahan alur berhasil diserialisasi dan disimpan ke endpoint pengubahan rute alur dokumen.
