# 10: Stored Procedure sp_log_audit serta Trigger Otomatis updated_at dan Audit Fallback Dokumen

**What to build:** Memusatkan pencatatan **Log Audit** ke dalam *stored procedure* PL/pgSQL `sp_log_audit` dan memasang trigger basis data untuk pembaruan otomatis kolom `updated_at` serta pencatatan **Log Audit** cadangan otomatis ketika status dokumen diubah langsung lewat SQL tanpa menimbulkan pencatatan ganda dari aplikasi.

**Blocked by:** 09 (Adaptasi Dasbor Dosen, Tiket Permintaan Dosen, Notifikasi, dan Verifikasi Dokumen Publik)

**Status:** done

- [x] Berkas objek PL/pgSQL memuat *stored procedure* `sp_log_audit` berkeamanan `SECURITY DEFINER` dengan `p_from_fallback`.
- [x] Seluruh pencarian teks **Log Audit** (baik pada model **Staff TU** maupun helper **Master Admin** `app/Helpers/AuditLog.php`) menggunakan `ILIKE`, dan seluruh penyisipan uji di `StaffActivityLogTest.php` menggunakan `RETURNING id` (tanpa sisa `lastInsertId()`).
- [x] Trigger `BEFORE UPDATE` pengisi `updated_at` dan trigger `AFTER` audit fallback dokumen berjalan akurat tanpa duplikasi log.
- [x] Pengujian otomatis `AuditLogProcedureAndTriggerTest` dan `StaffActivityLogTest` lulus 100%.

## Comments

### Hasil Code Review Putaran 2 & Cara Penyelesaian
`sp_log_audit`, koordinasi `set_config`, dan kedua suite pengujian telah lulus, namun masih tertinggal **2 detail kecil pemenuhan spesifikasi**:

1. **Pencarian `LIKE` pada Halaman Log Audit Master Admin (`app/Helpers/AuditLog.php` baris 88)**:
   - **Masalah**: Metode `AuditLog::getLogs()` pada `app/Helpers/AuditLog.php` baris 88 masih memakai `LIKE` peka huruf besar/kecil:
     `$sql .= " AND (al.action LIKE :s1 OR al.description LIKE :s2 OR s.name LIKE :s3 OR l.name LIKE :s4 OR st.name LIKE :s5 OR adm.name LIKE :s6 OR u.email LIKE :s7)";`
   - **Cara Penyelesaian**: Ubah ketujuh `LIKE` pada baris 88 tersebut menjadi `ILIKE`.

2. **5 Sisa `$this->db->lastInsertId()` pada `tests/Unit/StaffActivityLogTest.php` (baris 136, 281, 293, 302, dan 311)**:
   - **Masalah**: Merupakan 5 pemanggilan `lastInsertId()` terakhir yang masih tersisa di seluruh kode repositori.
   - **Cara Penyelesaian**: Tambahkan `RETURNING id` pada kelima query `INSERT INTO audit_logs` tersebut dan ganti `(int)$this->db->lastInsertId()` menjadi `(int)$stmt->fetchColumn()`.

3. **Verifikasi Wajib**:
   - Jalankan `php bin/run-single-test.php tests/Unit/StaffActivityLogTest.php` dan `php bin/run-single-test.php tests/Unit/AuditLogProcedureAndTriggerTest.php`, pastikan keduanya mencetak `>>> ALL TESTS PASSED!`, lalu set `**Status:** done`.
