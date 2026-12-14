# 02: Pembukaan Lainnya (Bebas Template) Reguler dan Penyembunyian Input Template di Ajukan Dokumen Staff TU

**What to build:** Membuka opsi **`Lainnya (Bebas Template)`** (`SYS-LAINNYA`) secara permanen pada dropdown **Jenis Dokumen** di formulir **Ajukan Dokumen** satuan **Staff TU**—baik untuk pengajuan reguler seluruh tipe **Subjek Pemohon** (**Surat internal jurusan**, **Mahasiswa**, maupun **Dosen**) maupun tindak lanjut **Tiket Permintaan Dosen**—sambil tetap mempertahankan isolasi **Jenis Dokumen** bertemplate resmi sesuai **ADR-0013** dan menjaga **Pengajuan Massal** tetap khusus jenis dokumen bertemplate. Sekaligus menyembunyikan seluruh blok field **Template (opsional)** (dropdown, tautan unduh template, dan teks petunjuk) serta mereset nilainya setiap kali **`Lainnya (Bebas Template)`** dipilih.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Dropdown **Jenis Dokumen** pada **Ajukan Dokumen** satuan **Staff TU** selalu menyertakan **`Lainnya (Bebas Template)`** di bagian akhir daftar bagi **Staff TU Program Studi** maupun **Staff TU Jurusan**, tanpa mengubah pemilihan awal otomatis jenis dokumen resmi saat formulir dibuka secara reguler.
- [x] Isolasi **Jenis Dokumen** resmi berkategori `pejabat` tetap patuh **ADR-0013** (**Staff TU Program Studi**: prodi sendiri + jurusan induk + global; **Staff TU Jurusan**: jurusan + seluruh prodi di bawahnya + global; kategori non-TU seperti `langsung_dosen` dan `tanda_tangan_mandiri` tetap dikecualikan), dan **Pengajuan Massal** tetap tidak menampilkan maupun menerima `SYS-LAINNYA`.
- [x] **Staff TU** dapat memvalidasi PDF dan menyimpan pengajuan reguler **`Lainnya (Bebas Template)`** untuk **Subjek Pemohon** **Surat internal jurusan**, **Mahasiswa**, maupun **Dosen** tanpa memerlukan **Tiket Permintaan Dosen**: alur awal dimulai kosong, wajib memiliki minimal satu langkah **Penandatangan**, menegakkan kecocokan ketat 1-ke-1 **Penanda Sistem** bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.), tidak mewajibkan `{{nomor_surat}}`, dan mengalokasikan **Nomor Surat Resmi** secara kondisional bila `{{nomor_surat}}` terdeteksi pada PDF.
- [x] Alur tindak lanjut **Tiket Permintaan Dosen** bertipe `Lainnya` tetap memilih otomatis **`Lainnya (Bebas Template)`** dan berfungsi normal tanpa regresi.
- [x] Seluruh blok field **Template (opsional)**—termasuk dropdown pilih template, tautan *"Unduh template untuk jenis ini"*, dan teks *"Daftar template mengikuti jenis dokumen."*—tersembunyi dan nilainya direset setiap kali **`Lainnya (Bebas Template)`** terpilih (saat muatan awal halaman, saat berpindah dropdown, maupun saat reload akibat error validasi), serta tampil kembali normal ketika **Jenis Dokumen** resmi lainnya dipilih.
- [x] Pengujian terarah (termasuk pembaruan pengujian `SYS-LAINNYA` dari tiket yang sebelumnya menegaskan penolakan di luar tiket) memverifikasi seluruh skenario reguler, tiket, isolasi unit, dan visibilitas blok template serta lulus seluruhnya.

## Comments

- Resolved on integration branch `feat/pembenahan-breadcrumb-dan-pengajuan-staff-tu` (commits `f4c1a03`, merge `895fa2c`). All targeted tests pass.
