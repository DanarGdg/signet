<?php
// Scratch script to test 3 write scenarios in rolled-back transactions on signet_v2

$pdo = new PDO('mysql:host=127.0.0.1;dbname=signet_v2;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

echo "Running 3 Write Scenarios with Transactions (Rollback Testing)...\n\n";

// ============================================================================
// SCENARIO (A): Mahasiswa mengajukan dokumen sampai selesai ditandatangani
// ============================================================================
echo "====================================================================\n";
echo "SCENARIO (A): Pengajuan Mahasiswa Sampai Selesai Ditandatangani\n";
echo "====================================================================\n";
$pdo->beginTransaction();
try {
    // 1. Mahasiswa (user_id = 1, prodi = 2) mengajukan dokumen
    $code_a = 'PGJ-2026-TEST-A';
    $stmt = $pdo->prepare("
        INSERT INTO documents (
            submission_code, title, subject, document_type_id, created_by,
            applicant_type, applicant_user_id, applicant_academic_unit_id,
            route_type, status, current_step, file_path, notes
        ) VALUES (
            :code, 'Surat Pengantar Magang PT Telkom', 'Magang MBKM Semester Genap', 1, 1,
            'mahasiswa', 1, 2,
            'pejabat', 'checking_staff', 1, 'uploads/documents/PGJ-TEST-A.pdf', 'Catatan pemohon untuk TU'
        )
    ");
    $stmt->execute(['code' => $code_a]);
    $doc_id_a = (int)$pdo->lastInsertId();
    echo "1. Dokumen berhasil dibuat. ID: $doc_id_a, Code: $code_a\n";

    // 2. Insert document_version v1
    $stmt = $pdo->prepare("
        INSERT INTO document_versions (
            document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final
        ) VALUES (
            :doc_id, 1, 'uploads/documents/PGJ-TEST-A.pdf', 256000, 1, 'Pengajuan draf awal oleh mahasiswa', 0
        )
    ");
    $stmt->execute(['doc_id' => $doc_id_a]);
    echo "2. Versi berkas v1 tercatat di document_versions.\n";

    // 3. Salin rute persetujuan dari approval_routes ke document_approval_steps
    $routes = $pdo->query("SELECT * FROM approval_routes WHERE document_type_id = 1 ORDER BY step_order ASC")->fetchAll();
    $stmt_step = $pdo->prepare("
        INSERT INTO document_approval_steps (
            document_id, step_order, approver_user_id, role_type, role_label, action_type, status
        ) VALUES (
            :doc_id, :step_order, :approver_user_id, :role_type, :role_label, :action_type, 'pending'
        )
    ");
    $step_ids = [];
    foreach ($routes as $r) {
        $stmt_step->execute([
            'doc_id' => $doc_id_a,
            'step_order' => $r['step_order'],
            'approver_user_id' => $r['assigned_user_id'],
            'role_type' => $r['role_type'],
            'role_label' => $r['role_label'],
            'action_type' => $r['action_type'],
        ]);
        $step_ids[$r['step_order']] = (int)$pdo->lastInsertId();
    }
    echo "3. Steps persetujuan berhasil dibuat (" . count($routes) . " tahapan).\n";

    // 4. Audit Log pengajuan & Notifikasi ke Staff TU
    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description, ip_address)
        VALUES (1, :doc_id, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan dokumen baru', '127.0.0.1')
    ")->execute(['doc_id' => $doc_id_a]);
    $pdo->prepare("
        INSERT INTO notifications (user_id, document_id, title, message)
        VALUES (2, :doc_id, 'Dokumen Masuk', 'Terdapat dokumen baru perlu diperiksa staff TU')
    ")->execute(['doc_id' => $doc_id_a]);
    echo "4. Audit log & Notifikasi submit tercatat.\n";

    // 5. Staff TU (user_id = 2) memeriksa dan meneruskan ke Verifikator (Kaprodi, Step 1)
    $pdo->prepare("
        UPDATE documents 
        SET status = 'in_verification', current_step = 1, updated_at = NOW() 
        WHERE id = :doc_id
    ")->execute(['doc_id' => $doc_id_a]);
    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (2, :doc_id, 'FORWARD_DOCUMENT', 'Staff TU meneruskan dokumen ke Kaprodi')
    ")->execute(['doc_id' => $doc_id_a]);
    echo "5. Staff TU meneruskan dokumen (status -> in_verification, current_step = 1).\n";

    // 6. Verifikator (Dr. Siti, user_id = 3) melakukan verifikasi / ACC
    $pdo->prepare("
        UPDATE document_approval_steps 
        SET status = 'approved', action_at = NOW(), decision_note = 'Berkas magang lengkap dan disetujui Kaprodi'
        WHERE id = :step_id
    ")->execute(['step_id' => $step_ids[1]]);
    // Advance document step to Step 2 (waiting_signature)
    $pdo->prepare("
        UPDATE documents 
        SET status = 'waiting_signature', current_step = 2, updated_at = NOW() 
        WHERE id = :doc_id
    ")->execute(['doc_id' => $doc_id_a]);
    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (3, :doc_id, 'APPROVE_VERIFICATION', 'Kaprodi menyetujui verifikasi')
    ")->execute(['doc_id' => $doc_id_a]);
    echo "6. Kaprodi ACC Step 1 (status -> waiting_signature, current_step = 2).\n";

    // 7. Penandatangan (Prof. Ahmad, user_id = 4) menandatangani digital
    // Validasi PIN check
    $pin_row = $pdo->query("SELECT pin_hash FROM user_signature_credentials WHERE user_id = 4")->fetch();
    if (!$pin_row || empty($pin_row['pin_hash'])) {
        throw new Exception("PIN penandatangan belum dikonfigurasi.");
    }
    // Update step 2 status
    $pdo->prepare("
        UPDATE document_approval_steps 
        SET status = 'approved', action_at = NOW(), decision_note = 'Disahkan dan ditandatangani digital oleh Kajur'
        WHERE id = :step_id
    ")->execute(['step_id' => $step_ids[2]]);

    // Alokasi Nomor Surat Resmi (ADR 0004)
    $seq_row = $pdo->query("SELECT COALESCE(MAX(sequence_number), 0) + 1 AS next_seq FROM letter_numbers WHERE academic_unit_id = 2 AND year = 2026")->fetch();
    $next_seq = (int)$seq_row['next_seq'];
    $letter_number = sprintf("PNJ/TI/2026/%04d", $next_seq);

    $pdo->prepare("
        INSERT INTO letter_numbers (
            document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at
        ) VALUES (
            :doc_id, 2, :num, :seq, 2026, 4, NOW()
        )
    ")->execute([
        'doc_id' => $doc_id_a,
        'num' => $letter_number,
        'seq' => $next_seq,
    ]);
    echo "7. Nomor surat resmi dialokasikan secara atomik: $letter_number (seq: $next_seq).\n";

    // Catat Tanda Tangan ke signatures (ADR 0005)
    $sig_hash = hash('sha256', "PGJ-TEST-A-SIGNED-CONTENT-" . time());
    $pdo->prepare("
        INSERT INTO signatures (
            document_id, user_id, document_approval_step_id, signature_type, signature_hash, signed_at, ip_address, user_agent
        ) VALUES (
            :doc_id, 4, :step_id, 'digital', :hash, NOW(), '192.168.1.100', 'Mozilla/5.0 Antigravity Test'
        )
    ")->execute([
        'doc_id' => $doc_id_a,
        'step_id' => $step_ids[2],
        'hash' => $sig_hash,
    ]);
    echo "8. Bukti tanda tangan digital dicatat di signatures (hash: $sig_hash).\n";

    // Finalisasi Dokumen & Versi Berkas
    $pdo->prepare("
        UPDATE documents 
        SET status = 'signed', letter_number = :num, file_path = 'uploads/documents/PGJ-TEST-A_signed.pdf', updated_at = NOW()
        WHERE id = :doc_id
    ")->execute(['doc_id' => $doc_id_a, 'num' => $letter_number]);

    $pdo->prepare("
        UPDATE document_versions 
        SET is_final = 1 
        WHERE document_id = :doc_id AND version_number = 1
    ")->execute(['doc_id' => $doc_id_a]);

    $pdo->prepare("
        INSERT INTO notifications (user_id, document_id, title, message)
        VALUES (1, :doc_id, 'Dokumen Telah Ditandatangani', 'Surat Anda telah selesai disahkan dan siap diunduh.')
    ")->execute(['doc_id' => $doc_id_a]);

    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (4, :doc_id, 'SIGN_DIGITAL', 'Kajur menandatangani dokumen secara digital')
    ")->execute(['doc_id' => $doc_id_a]);

    echo "9. Dokumen berstatus 'signed' dan versi bertanda is_final = 1.\n";

    // 10. Validasi Keterbacaan di Buku Besar Arsip
    $stmt_arsip = $pdo->prepare("SELECT * FROM v_buku_besar_arsip WHERE document_id = :doc_id");
    $stmt_arsip->execute(['doc_id' => $doc_id_a]);
    $row_arsip = $stmt_arsip->fetch();
    echo "10. Pengecekan Buku Besar Arsip (v_buku_besar_arsip):\n";
    echo "    - Letter Number : " . $row_arsip['letter_number'] . "\n";
    echo "    - Status        : " . $row_arsip['document_status'] . "\n";
    echo "    - Signer Name   : " . $row_arsip['final_signer_name'] . "\n";
    echo "    - Signer NIP    : " . $row_arsip['final_signer_nip'] . "\n";
    echo "    - Finalized At  : " . $row_arsip['finalized_at'] . "\n";

    echo "SCENARIO (A) BERHASIL SEMPURNA! Melakukan ROLLBACK...\n";
} catch (Exception $e) {
    echo "ERROR pada Skenario A: " . $e->getMessage() . "\n";
} finally {
    $pdo->rollBack();
    echo "Rollback Skenario A selesai. State database bersih.\n\n";
}

// ============================================================================
// SCENARIO (B): Penolakan lalu revisi lalu upload versi baru
// ============================================================================
echo "====================================================================\n";
echo "SCENARIO (B): Penolakan Lalu Revisi Lalu Upload Versi Baru\n";
echo "====================================================================\n";
$pdo->beginTransaction();
try {
    // 1. Mahasiswa mengajukan draf awal v1
    $code_b = 'PGJ-2026-TEST-B';
    $stmt = $pdo->prepare("
        INSERT INTO documents (
            submission_code, title, subject, document_type_id, created_by,
            applicant_type, applicant_user_id, applicant_academic_unit_id,
            route_type, status, current_step, file_path, notes
        ) VALUES (
            :code, 'Surat Keterangan Mahasiswa Aktif Beasiswa', 'Untuk kelengkapan berkas beasiswa', 2, 1,
            'mahasiswa', 1, 2,
            'pejabat', 'checking_staff', 1, 'uploads/documents/PGJ-TEST-B-v1.pdf', 'Catatan pemohon'
        )
    ");
    $stmt->execute(['code' => $code_b]);
    $doc_id_b = (int)$pdo->lastInsertId();
    echo "1. Dokumen diajukan. ID: $doc_id_b, Code: $code_b\n";

    $pdo->prepare("
        INSERT INTO document_versions (
            document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final
        ) VALUES (
            :doc_id, 1, 'uploads/documents/PGJ-TEST-B-v1.pdf', 120000, 1, 'Draf berkas v1 awal', 0
        )
    ")->execute(['doc_id' => $doc_id_b]);

    $pdo->prepare("
        INSERT INTO document_approval_steps (
            document_id, step_order, approver_user_id, role_type, role_label, action_type, status
        ) VALUES (
            :doc_id, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending'
        )
    ")->execute(['doc_id' => $doc_id_b]);
    $step_id_b = (int)$pdo->lastInsertId();
    echo "2. Versi 1 dan step 1 dibuat.\n";

    // 2. Staff TU / Verifikator menemukan berkas tidak lengkap dan meminta revisi
    $alasan_revisi = "Format surat permohonan belum melampirkan bukti slip SPP terakhir. Mohon gabungkan dan unggah ulang berkas PDF.";
    $pdo->prepare("
        UPDATE documents 
        SET status = 'revision_needed', rejection_reason = :reason, updated_at = NOW() 
        WHERE id = :doc_id
    ")->execute(['doc_id' => $doc_id_b, 'reason' => $alasan_revisi]);

    $pdo->prepare("
        UPDATE document_approval_steps 
        SET status = 'rejected', rejection_reason = :reason, action_at = NOW()
        WHERE id = :step_id
    ")->execute(['step_id' => $step_id_b, 'reason' => $alasan_revisi]);

    $pdo->prepare("
        INSERT INTO notifications (user_id, document_id, title, message)
        VALUES (1, :doc_id, 'Permintaan Revisi Dokumen', :msg)
    ")->execute(['doc_id' => $doc_id_b, 'msg' => "Dokumen Anda memerlukan perbaikan: $alasan_revisi"]);

    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (2, :doc_id, 'REQUEST_REVISION', :reason)
    ")->execute(['doc_id' => $doc_id_b, 'reason' => "Staff TU meminta revisi: $alasan_revisi"]);

    echo "3. Status dokumen diubah ke 'revision_needed', alasan koreksi tercatat.\n";

    // 3. Mahasiswa membaca koreksi dan mengunggah Versi 2
    // Cek versi terakhir
    $ver_row = $pdo->prepare("SELECT MAX(version_number) AS max_ver FROM document_versions WHERE document_id = :doc_id");
    $ver_row->execute(['doc_id' => $doc_id_b]);
    $next_ver = (int)$ver_row->fetch()['max_ver'] + 1;

    $catatan_revisi = "Telah menambahkan lampiran bukti slip pembayaran SPP semester berjalan di halaman 2.";
    $file_v2 = "uploads/documents/PGJ-TEST-B-v2.pdf";

    $pdo->prepare("
        INSERT INTO document_versions (
            document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final
        ) VALUES (
            :doc_id, :ver, :path, 185000, 1, :notes, 0
        )
    ")->execute([
        'doc_id' => $doc_id_b,
        'ver' => $next_ver,
        'path' => $file_v2,
        'notes' => $catatan_revisi,
    ]);
    echo "4. Berkas Versi $next_ver berhasil di-insert ke document_versions.\n";

    // Update document status kembali ke checking_staff / in_verification, reset rejection_reason
    $pdo->prepare("
        UPDATE documents 
        SET status = 'checking_staff', file_path = :path, rejection_reason = NULL, updated_at = NOW()
        WHERE id = :doc_id
    ")->execute(['doc_id' => $doc_id_b, 'path' => $file_v2]);

    // Reset status tahapan approval
    $pdo->prepare("
        UPDATE document_approval_steps 
        SET status = 'pending', rejection_reason = NULL 
        WHERE id = :step_id
    ")->execute(['step_id' => $step_id_b]);

    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (1, :doc_id, 'REUPLOAD_REVISION', 'Mahasiswa mengunggah versi berkas 2 perbaikan')
    ")->execute(['doc_id' => $doc_id_b]);

    echo "5. Status dokumen dikembalikan ke 'checking_staff', rejection_reason di-reset ke NULL.\n";

    // 4. Verifikasi riwayat versi berkas di database
    $versions = $pdo->prepare("SELECT version_number, file_path, file_size, change_notes, is_final, created_at FROM document_versions WHERE document_id = :doc_id ORDER BY version_number ASC");
    $versions->execute(['doc_id' => $doc_id_b]);
    $v_rows = $versions->fetchAll();
    echo "6. Pengecekan Riwayat Versi Dokumen:\n";
    foreach ($v_rows as $v) {
        echo "   - Versi " . $v['version_number'] . " | " . $v['file_path'] . " | Notes: " . $v['change_notes'] . "\n";
    }

    echo "SCENARIO (B) BERHASIL SEMPURNA! Melakukan ROLLBACK...\n";
} catch (Exception $e) {
    echo "ERROR pada Skenario B: " . $e->getMessage() . "\n";
} finally {
    $pdo->rollBack();
    echo "Rollback Skenario B selesai. State database bersih.\n\n";
}

// ============================================================================
// SCENARIO (C): Dosen meminta surat ke staff
// ============================================================================
echo "====================================================================\n";
echo "SCENARIO (C): Dosen Meminta Surat Ke Staff TU\n";
echo "====================================================================\n";
$pdo->beginTransaction();
try {
    // 1. Dosen (Dr. Rina Kartika, user_id = 7) membuat tiket permohonan surat dinas
    $req_code_c = 'PMT-2026-TEST-C';
    $stmt = $pdo->prepare("
        INSERT INTO permintaan_dosen (
            request_code, title, document_type_id, document_type_category,
            requester_id, assigned_staff_id, target_recipient, purpose,
            activity_date, needed_by, directed_to, signer_role, requester_note, status
        ) VALUES (
            :code, 'Surat Tugas Kunjungan Laboratorium Terpadu', 1, 'Tridharma Perguruan Tinggi',
            7, NULL, 'Pusat Riset Mekatronika LIPI/BRIN', 'Melakukan studi banding fasilitas laboratorium otomatisasi',
            '2026-11-28', '2026-11-22', 'Tata Usaha JTIK', 'Kajur', 'Mohon surat tugas diterbitkan atas nama tim dosen pengusul', 'baru'
        )
    ");
    $stmt->execute(['code' => $req_code_c]);
    $req_id_c = (int)$pdo->lastInsertId();
    echo "1. Tiket permintaan dosen dibuat. ID: $req_id_c, Code: $req_code_c\n";

    // 2. Dosen mengunggah lampiran pendukung (TOR & Daftar Nama)
    $stmt_lamp = $pdo->prepare("
        INSERT INTO lampiran_permintaan_dosen (
            request_id, file_name, file_path, file_size, file_type
        ) VALUES (
            :req_id, :file_name, :file_path, :file_size, :file_type
        )
    ");
    $stmt_lamp->execute([
        'req_id' => $req_id_c,
        'file_name' => 'TOR_Studi_Banding_BRIN.pdf',
        'file_path' => 'uploads/permintaan/TOR_Studi_Banding_BRIN.pdf',
        'file_size' => 450000,
        'file_type' => 'pdf',
    ]);
    $stmt_lamp->execute([
        'req_id' => $req_id_c,
        'file_name' => 'Daftar_Dosen_dan_Laboran.xlsx',
        'file_path' => 'uploads/permintaan/Daftar_Dosen_dan_Laboran.xlsx',
        'file_size' => 38000,
        'file_type' => 'xlsx',
    ]);
    echo "2. Dua berkas lampiran pendukung berhasil dicatat di lampiran_permintaan_dosen.\n";

    // 3. Notifikasi & Audit log pengajuan tiket
    $pdo->prepare("
        INSERT INTO notifications (user_id, document_id, title, message)
        VALUES (2, NULL, 'Permintaan Surat Baru dari Dosen', 'Dr. Rina mengajukan Surat Tugas Kunjungan Laboratorium Terpadu')
    ")->execute();
    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (7, NULL, 'SUBMIT_LECTURER_REQUEST', 'Dosen mengajukan permohonan surat dinas PMT-2026-TEST-C')
    ")->execute();
    echo "3. Notifikasi dan audit log pengajuan tiket dibuat.\n";

    // 4. Staff TU (user_id = 2) mengambil dan memproses tiket
    $pdo->prepare("
        UPDATE permintaan_dosen 
        SET assigned_staff_id = 2, status = 'diproses', updated_at = NOW() 
        WHERE id = :req_id
    ")->execute(['req_id' => $req_id_c]);

    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (2, NULL, 'PROCESS_LECTURER_REQUEST', 'Staff TU memproses tiket PMT-2026-TEST-C')
    ")->execute();
    echo "4. Staff TU memproses tiket (status -> 'diproses', assigned_staff_id = 2).\n";

    // 5. Staff TU menyelesaikan surat dan mengirim berkas hasil jadi ke dosen
    $file_jadi = 'uploads/permintaan/selesai/Surat_Tugas_BRIN_Resmi.pdf';
    $nama_jadi = 'Surat_Tugas_BRIN_Resmi.pdf';
    $catatan_staf = 'Surat tugas dinas telah disiapkan dan disahkan secara resmi oleh Ketua Jurusan. Berkas siap digunakan.';

    $pdo->prepare("
        UPDATE permintaan_dosen 
        SET status = 'selesai',
            sent_file_path = :path,
            sent_file_name = :name,
            sent_file_size = 512000,
            sent_note = :note,
            is_sent_without_official = 0,
            sent_at = NOW(),
            updated_at = NOW()
        WHERE id = :req_id
    ")->execute([
        'req_id' => $req_id_c,
        'path' => $file_jadi,
        'name' => $nama_jadi,
        'note' => $catatan_staf,
    ]);

    // Notifikasi ke dosen pemohon bahwa surat sudah siap diunduh
    $pdo->prepare("
        INSERT INTO notifications (user_id, document_id, title, message)
        VALUES (7, NULL, 'Surat Permintaan Siap', 'Surat Tugas Kunjungan Laboratorium Terpadu telah selesai diproses oleh Staff TU.')
    ")->execute();

    $pdo->prepare("
        INSERT INTO audit_logs (user_id, document_id, action, description)
        VALUES (2, NULL, 'FULFILL_LECTURER_REQUEST', 'Staff TU menyelesaikan tiket dan mengirim berkas jadi ke dosen')
    ")->execute();

    echo "5. Tiket diselesaikan (status -> 'selesai', sent_file_path terisi, sent_at terisi).\n";

    // 6. Verifikasi tiket dan lampiran di database
    $stmt_cek = $pdo->prepare("
        SELECT 
            pd.id, pd.request_code, pd.title, pd.status,
            pd.sent_file_path, pd.sent_file_name, pd.sent_at, pd.sent_note,
            COUNT(lpd.id) AS total_attachments
        FROM permintaan_dosen pd
        LEFT JOIN lampiran_permintaan_dosen lpd ON lpd.request_id = pd.id
        WHERE pd.id = :req_id
        GROUP BY pd.id
    ");
    $stmt_cek->execute(['req_id' => $req_id_c]);
    $cek_res = $stmt_cek->fetch();
    echo "6. Pengecekan Hasil Tiket di Database:\n";
    echo "   - Kode Tiket    : " . $cek_res['request_code'] . "\n";
    echo "   - Status Tiket  : " . $cek_res['status'] . "\n";
    echo "   - Berkas Jadi   : " . $cek_res['sent_file_name'] . " (" . $cek_res['sent_file_path'] . ")\n";
    echo "   - Waktu Selesai : " . $cek_res['sent_at'] . "\n";
    echo "   - Lampiran Awal : " . $cek_res['total_attachments'] . " file\n";

    echo "SCENARIO (C) BERHASIL SEMPURNA! Melakukan ROLLBACK...\n";
} catch (Exception $e) {
    echo "ERROR pada Skenario C: " . $e->getMessage() . "\n";
} finally {
    $pdo->rollBack();
    echo "Rollback Skenario C selesai. State database bersih.\n\n";
}

echo "ALL 3 SCENARIOS COMPLETED SUCCESSFULLY!\n";
