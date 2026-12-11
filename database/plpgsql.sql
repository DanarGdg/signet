-- ============================================================================
-- SIGNET PL/pgSQL Objects (Functions, Procedures, Triggers)
-- ============================================================================
-- Berkas ini menyimpan seluruh objek prosedural PostgreSQL (PL/pgSQL) yang
-- dipisahkan dari DDL tabel utama (database/schema.sql) sesuai ADR-0012.
--
-- Urutan Inisialisasi Basis Data:
-- 1. database/schema.sql   (DDL tabel utama, indeks, constraint, & view dasar)
-- 2. database/plpgsql.sql  (Stored functions, stored procedures, & triggers)
-- 3. database/seeds.sql    (Data awal / seed)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1. fn_roman_month: Konversi angka bulan (1..12) ke angka Romawi
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_roman_month(p_month INT)
RETURNS TEXT
LANGUAGE plpgsql
IMMUTABLE
AS $$
DECLARE
    v_romans CONSTANT TEXT[] := ARRAY[
        'I', 'II', 'III', 'IV', 'V', 'VI',
        'VII', 'VIII', 'IX', 'X', 'XI', 'XII'
    ];
BEGIN
    IF p_month IS NULL OR p_month < 1 OR p_month > 12 THEN
        RAISE EXCEPTION 'Bulan tidak valid: %. Harus berada dalam rentang 1..12.', p_month
            USING ERRCODE = '22023';
    END IF;

    RETURN v_romans[p_month];
EXCEPTION
    WHEN invalid_parameter_value THEN
        RAISE;
END;
$$;

-- ----------------------------------------------------------------------------
-- 2. fn_format_letter_number: Pemformat Nomor Surat Resmi
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_format_letter_number(
    p_unit_code     TEXT,
    p_year          INT,
    p_sequence      INT,
    p_pattern       TEXT DEFAULT NULL,
    p_doc_type_code TEXT DEFAULT 'SRT',
    p_month         INT DEFAULT EXTRACT(MONTH FROM CURRENT_DATE)::INT
)
RETURNS TEXT
LANGUAGE plpgsql
STABLE
AS $$
DECLARE
    v_pattern   TEXT;
    v_doc_type  TEXT;
    v_seq_str   TEXT;
    v_roman     TEXT;
    v_result    TEXT;
BEGIN
    v_pattern := COALESCE(NULLIF(BTRIM(p_pattern), ''), '{urut}/{code}/{jenis}/{bulan}/{tahun}');
    v_doc_type := COALESCE(NULLIF(BTRIM(p_doc_type_code), ''), 'SRT');
    v_seq_str := LPAD(p_sequence::TEXT, 4, '0');
    v_roman := fn_roman_month(p_month);

    v_result := v_pattern;
    v_result := REPLACE(v_result, '{urut}', v_seq_str);
    v_result := REPLACE(v_result, '{code}', COALESCE(NULLIF(BTRIM(p_unit_code), ''), 'UNIT'));
    v_result := REPLACE(v_result, '{jenis}', v_doc_type);
    v_result := REPLACE(v_result, '{bulan}', v_roman);
    v_result := REPLACE(v_result, '{tahun}', p_year::TEXT);

    RETURN v_result;
END;
$$;

-- ----------------------------------------------------------------------------
-- 3. fn_applicant_display: Perangkai nama tampilan Subjek Pemohon
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_applicant_display(
    p_applicant_type TEXT,
    p_student_name   TEXT,
    p_lecturer_name  TEXT,
    p_unit_name      TEXT,
    p_creator_email  TEXT
)
RETURNS TEXT
LANGUAGE plpgsql
IMMUTABLE
AS $$
BEGIN
    RETURN CASE p_applicant_type
        WHEN 'mahasiswa' THEN p_student_name
        WHEN 'dosen' THEN p_lecturer_name
        WHEN 'unit_internal' THEN p_unit_name
        ELSE COALESCE(p_student_name, p_lecturer_name, p_creator_email)
    END;
END;
$$;

-- ----------------------------------------------------------------------------
-- 4. fn_applicant_identifier: Perangkai nomor induk Subjek Pemohon
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_applicant_identifier(
    p_applicant_type TEXT,
    p_student_nim    TEXT,
    p_lecturer_nip   TEXT
)
RETURNS TEXT
LANGUAGE plpgsql
IMMUTABLE
AS $$
BEGIN
    RETURN CASE p_applicant_type
        WHEN 'mahasiswa' THEN p_student_nim
        WHEN 'dosen' THEN p_lecturer_nip
        ELSE '-'
    END;
END;
$$;

-- ----------------------------------------------------------------------------
-- 4b. v_buku_besar_arsip: Proyeksi View Buku Besar Arsip berbasis PL/pgSQL
-- ----------------------------------------------------------------------------
DROP VIEW IF EXISTS v_buku_besar_arsip CASCADE;
CREATE OR REPLACE VIEW v_buku_besar_arsip AS
SELECT
    d.id AS document_id,
    d.submission_code,
    COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
    ln.sequence_number,
    COALESCE(ln.year, EXTRACT(YEAR FROM d.created_at)::INT) AS letter_year,
    d.title AS document_title,
    d.subject AS document_subject,
    dt.name AS document_type_name,
    dt.category AS document_type_category,
    d.applicant_type,
    d.applicant_user_id,
    stu.class_name,
    stu.semester,
    fn_applicant_display(
        d.applicant_type,
        stu.name,
        lect.name,
        au_doc.name,
        creator.email
    ) AS applicant_name,
    fn_applicant_identifier(
        d.applicant_type,
        stu.nim,
        lect.nip
    ) AS applicant_identifier,
    au_doc.name AS academic_unit_name,
    au_doc.code AS academic_unit_code,
    d.route_type,
    d.status AS document_status,
    d.file_path,
    (
        SELECT COALESCE(stf.name, u.email, das.role_label)
        FROM document_approval_steps das
        LEFT JOIN users u ON das.approver_user_id = u.id
        LEFT JOIN staff stf ON das.approver_user_id = stf.user_id
        WHERE das.document_id = d.id AND (das.role_type = 'staff_tu' OR das.step_order = 0)
        LIMIT 1
    ) AS initial_checked_by,
    COALESCE(
        signer_u.name,
        (
            SELECT COALESCE(l2.name, das.role_label)
            FROM document_approval_steps das
            LEFT JOIN lecturers l2 ON das.approver_user_id = l2.user_id
            WHERE das.document_id = d.id AND das.action_type = 'sign'
            ORDER BY das.step_order DESC
            LIMIT 1
        )
    ) AS final_signer_name,
    COALESCE(
        signer_u.nip,
        (
            SELECT l2.nip
            FROM document_approval_steps das
            LEFT JOIN lecturers l2 ON das.approver_user_id = l2.user_id
            WHERE das.document_id = d.id AND das.action_type = 'sign'
            ORDER BY das.step_order DESC
            LIMIT 1
        )
    ) AS final_signer_nip,
    sig.signed_at AS finalized_at,
    ln.allocated_at,
    d.rejection_reason,
    d.created_at AS submitted_at,
    d.updated_at
FROM documents d
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN academic_units au_doc ON d.applicant_academic_unit_id = au_doc.id
LEFT JOIN users creator ON d.created_by = creator.id
LEFT JOIN students stu ON d.applicant_user_id = stu.user_id
LEFT JOIN lecturers lect ON d.applicant_user_id = lect.user_id
LEFT JOIN letter_numbers ln ON ln.document_id = d.id
LEFT JOIN (
    SELECT s1.document_id, s1.user_id, s1.signed_at, l.name, l.nip
    FROM signatures s1
    JOIN lecturers l ON s1.user_id = l.user_id
    WHERE s1.id = (
        SELECT MAX(s2.id)
        FROM signatures s2
        WHERE s2.document_id = s1.document_id
    )
) signer_u ON signer_u.document_id = d.id
LEFT JOIN (
    SELECT s3.document_id, s3.signed_at
    FROM signatures s3
    WHERE s3.id = (
        SELECT MAX(s4.id)
        FROM signatures s4
        WHERE s4.document_id = s3.document_id
          AND s4.signature_type = 'digital'
    )
) sig ON sig.document_id = d.id
WHERE d.status IN ('signed', 'rejected', 'withdrawn', 'waiting_signature')
  AND COALESCE(d.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen');

-- ----------------------------------------------------------------------------
-- 5. sp_normalize_letter_pattern: Normalisasi pola format nomor surat (INOUT)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE sp_normalize_letter_pattern(
    INOUT p_pattern     TEXT,
    IN    p_default     TEXT DEFAULT '{urut}/{code}/{jenis}/{bulan}/{tahun}'
)
LANGUAGE plpgsql
AS $$
BEGIN
    p_pattern := COALESCE(NULLIF(BTRIM(p_pattern), ''), p_default);
    IF POSITION('{urut}' IN p_pattern) = 0 THEN
        RAISE EXCEPTION 'Pola nomor surat wajib memuat token {urut}: %', p_pattern
            USING ERRCODE = '22023';
    END IF;
END;
$$;

-- ----------------------------------------------------------------------------
-- 6. sp_allocate_letter_number: Alokasi atomik Nomor Surat Resmi
-- ----------------------------------------------------------------------------
-- Mengunci kombinasi Unit Akademik dan tahun kalender secara atomik
-- menggunakan pg_advisory_xact_lock (menghindari larangan FOR UPDATE pada
-- fungsi agregat di PostgreSQL), memanggil fn_format_letter_number dengan
-- named notation (=>), menyisipkan catatan ke letter_numbers, dan
-- memperbarui kolom letter_number pada documents.
-- ----------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_allocate_letter_number(BIGINT, BIGINT, BIGINT, INT, INT);

CREATE OR REPLACE PROCEDURE sp_allocate_letter_number(
    IN  p_document_id      BIGINT,
    IN  p_academic_unit_id BIGINT,
    IN  p_allocated_by     BIGINT,
    OUT p_letter_number    TEXT,
    OUT p_sequence_number  INT,
    IN  p_year             INT DEFAULT EXTRACT(YEAR FROM CURRENT_DATE)::INT,
    IN  p_month            INT DEFAULT EXTRACT(MONTH FROM CURRENT_DATE)::INT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_unit_code     TEXT;
    v_letter_format TEXT;
    v_doc_type_code TEXT;
    v_next_seq      INT;
BEGIN
    -- Kunci transaksi berdasarkan (academic_unit_id, year) agar bebas race condition
    PERFORM pg_advisory_xact_lock(p_academic_unit_id::INT, p_year);

    SELECT COALESCE(NULLIF(BTRIM(code), ''), 'UNIT'), letter_format
    INTO v_unit_code, v_letter_format
    FROM academic_units
    WHERE id = p_academic_unit_id
    LIMIT 1
    FOR UPDATE;

    IF v_unit_code IS NULL THEN
        v_unit_code := 'UNIT';
    END IF;

    CALL sp_normalize_letter_pattern(p_pattern => v_letter_format);

    SELECT COALESCE(NULLIF(BTRIM(dt.code), ''), 'SRT')
    INTO v_doc_type_code
    FROM documents d
    JOIN document_types dt ON dt.id = d.document_type_id
    WHERE d.id = p_document_id
    LIMIT 1;

    IF v_doc_type_code IS NULL THEN
        v_doc_type_code := 'SRT';
    END IF;

    SELECT COALESCE(MAX(sequence_number), 0) + 1
    INTO v_next_seq
    FROM letter_numbers
    WHERE academic_unit_id = p_academic_unit_id
      AND year = p_year;

    p_sequence_number := v_next_seq;
    p_letter_number := fn_format_letter_number(
        p_unit_code     => v_unit_code,
        p_year          => p_year,
        p_sequence      => v_next_seq,
        p_pattern       => v_letter_format,
        p_doc_type_code => v_doc_type_code,
        p_month         => p_month
    );

    INSERT INTO letter_numbers (
        document_id,
        academic_unit_id,
        letter_number,
        sequence_number,
        year,
        allocated_by,
        allocated_at
    ) VALUES (
        p_document_id,
        p_academic_unit_id,
        p_letter_number,
        v_next_seq,
        p_year,
        p_allocated_by,
        NOW()
    );

    UPDATE documents
    SET letter_number = p_letter_number,
        updated_at = NOW()
    WHERE id = p_document_id;
END;
$$;

-- ----------------------------------------------------------------------------
-- 6. sp_update_position_with_history: Suksesi Jabatan Struktural & Riwayat
-- ----------------------------------------------------------------------------
CREATE OR REPLACE PROCEDURE sp_update_position_with_history(
    IN  p_position_id      INT,
    IN  p_name             TEXT,
    IN  p_academic_unit_id INT,
    IN  p_lecturer_id      INT DEFAULT NULL,
    IN  p_status           TEXT DEFAULT 'definitif',
    IN  p_start_date       DATE DEFAULT NULL,
    IN  p_end_date         DATE DEFAULT NULL,
    IN  p_notes            TEXT DEFAULT 'Perubahan pejabat penugasan oleh Master Admin.',
    IN  p_changed_by       INT DEFAULT NULL,
    INOUT p_affected_count INT DEFAULT 0
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_previous_lecturer_id INT;
    v_current_unit_id      INT;
    v_current_name         TEXT;
    v_target_unit_id       INT;
    v_target_pos_name      TEXT;
    v_target_status        TEXT;
    v_old_user_id          INT;
    v_new_user_id          INT;
    v_unit_type            TEXT;
    v_unit_ids             INT[];
    v_lower_name           TEXT;
    v_role_patterns        TEXT[];
BEGIN
    SELECT lecturer_id, academic_unit_id, name
    INTO v_previous_lecturer_id, v_current_unit_id, v_current_name
    FROM positions
    WHERE id = p_position_id
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Jabatan tidak ditemukan: %', p_position_id
            USING ERRCODE = 'P0002';
    END IF;

    v_target_unit_id := COALESCE(p_academic_unit_id, v_current_unit_id, 0);
    v_target_pos_name := COALESCE(NULLIF(BTRIM(p_name), ''), v_current_name, '');
    v_target_status := COALESCE(NULLIF(BTRIM(p_status), ''), 'definitif');

    IF v_previous_lecturer_id IS NOT NULL THEN
        SELECT user_id INTO v_old_user_id
        FROM lecturers
        WHERE id = v_previous_lecturer_id
        LIMIT 1;
    END IF;

    IF p_lecturer_id IS NOT NULL THEN
        SELECT user_id INTO v_new_user_id
        FROM lecturers
        WHERE id = p_lecturer_id
        LIMIT 1;
    END IF;

    IF v_target_unit_id > 0 THEN
        SELECT type INTO v_unit_type
        FROM academic_units
        WHERE id = v_target_unit_id
        LIMIT 1;

        IF v_unit_type = 'jurusan' THEN
            SELECT ARRAY[v_target_unit_id] || COALESCE(ARRAY(
                SELECT id FROM academic_units WHERE parent_id = v_target_unit_id
            ), ARRAY[]::INT[])
            INTO v_unit_ids;
        ELSE
            v_unit_ids := ARRAY[v_target_unit_id];
        END IF;
    ELSE
        v_unit_ids := ARRAY[]::INT[];
    END IF;

    v_lower_name := LOWER(v_target_pos_name);
    v_role_patterns := ARRAY[]::TEXT[];
    IF v_target_pos_name <> '' THEN
        v_role_patterns := array_append(v_role_patterns, '%' || v_target_pos_name || '%');
    END IF;

    IF v_lower_name LIKE '%kaprodi%' OR v_lower_name LIKE '%ketua prodi%' OR v_lower_name LIKE '%ketua program studi%' THEN
        v_role_patterns := v_role_patterns || ARRAY['%Kaprodi%', '%Ketua Prodi%', '%Ketua Program Studi%'];
    ELSIF v_lower_name LIKE '%kajur%' OR v_lower_name LIKE '%ketua jurusan%' THEN
        v_role_patterns := v_role_patterns || ARRAY['%Kajur%', '%Ketua Jurusan%'];
    ELSIF v_lower_name LIKE '%sekjur%' OR v_lower_name LIKE '%sekretaris jurusan%' THEN
        v_role_patterns := v_role_patterns || ARRAY['%Sekjur%', '%Sekretaris Jurusan%'];
    END IF;

    UPDATE positions
    SET name             = v_target_pos_name,
        academic_unit_id = v_target_unit_id,
        lecturer_id      = p_lecturer_id,
        status           = v_target_status,
        start_date       = p_start_date,
        end_date         = p_end_date,
        updated_at       = NOW()
    WHERE id = p_position_id;

    p_affected_count := 0;

    IF v_new_user_id IS NOT NULL AND v_old_user_id IS NOT NULL AND v_new_user_id <> v_old_user_id THEN
        UPDATE document_approval_steps das
        SET approver_user_id = v_new_user_id
        FROM documents d
        WHERE d.id = das.document_id
          AND das.approver_user_id = v_old_user_id
          AND das.status = 'pending'
          AND (COALESCE(array_length(v_unit_ids, 1), 0) = 0 OR d.applicant_academic_unit_id = ANY(v_unit_ids))
          AND (COALESCE(array_length(v_role_patterns, 1), 0) = 0 OR das.role_label ILIKE ANY(v_role_patterns));

        GET DIAGNOSTICS p_affected_count = ROW_COUNT;
    ELSIF v_new_user_id IS NOT NULL AND v_old_user_id IS NULL THEN
        UPDATE document_approval_steps das
        SET approver_user_id = v_new_user_id
        FROM documents d
        WHERE d.id = das.document_id
          AND das.approver_user_id IS NULL
          AND das.status = 'pending'
          AND (COALESCE(array_length(v_unit_ids, 1), 0) = 0 OR d.applicant_academic_unit_id = ANY(v_unit_ids))
          AND (COALESCE(array_length(v_role_patterns, 1), 0) = 0 OR das.role_label ILIKE ANY(v_role_patterns));

        GET DIAGNOSTICS p_affected_count = ROW_COUNT;
    END IF;

    INSERT INTO position_history (
        position_id,
        previous_lecturer_id,
        new_lecturer_id,
        status,
        start_date,
        end_date,
        affected_documents_count,
        notes,
        changed_by
    ) VALUES (
        p_position_id,
        v_previous_lecturer_id,
        p_lecturer_id,
        v_target_status,
        p_start_date,
        p_end_date,
        COALESCE(p_affected_count, 0),
        COALESCE(NULLIF(BTRIM(p_notes), ''), 'Perubahan pejabat penugasan oleh Master Admin.'),
        p_changed_by
    );
END;
$$;

-- ============================================================================
-- 8. Stored Procedure Log Audit Terpusat (sp_log_audit)
-- ============================================================================
DROP PROCEDURE IF EXISTS sp_log_audit(VARCHAR, TEXT, INT, INT, VARCHAR, INT, TEXT);
DROP PROCEDURE IF EXISTS sp_log_audit(VARCHAR, INT, TEXT, INT, INT, VARCHAR, INT, TEXT);

CREATE OR REPLACE PROCEDURE sp_log_audit(
    IN p_action VARCHAR(100),
    OUT p_audit_id INT,
    IN p_description TEXT DEFAULT NULL,
    IN p_document_id INT DEFAULT NULL,
    IN p_user_id INT DEFAULT NULL,
    IN p_ip_address VARCHAR(45) DEFAULT NULL,
    IN p_academic_unit_id INT DEFAULT NULL,
    IN p_changes_json TEXT DEFAULT NULL,
    IN p_user_agent VARCHAR(255) DEFAULT NULL,
    IN p_object_label VARCHAR(255) DEFAULT NULL,
    IN p_from_fallback BOOLEAN DEFAULT FALSE
)
LANGUAGE plpgsql
SECURITY DEFINER
AS $$
BEGIN
    INSERT INTO audit_logs (
        user_id,
        document_id,
        action,
        description,
        ip_address,
        user_agent,
        academic_unit_id,
        object_label,
        changes_json,
        created_at
    ) VALUES (
        p_user_id,
        p_document_id,
        p_action,
        p_description,
        LEFT(COALESCE(p_ip_address, ''), 45),
        LEFT(COALESCE(p_user_agent, ''), 255),
        p_academic_unit_id,
        LEFT(COALESCE(p_object_label, ''), 255),
        p_changes_json,
        CURRENT_TIMESTAMP
    )
    RETURNING id INTO p_audit_id;

    -- Tandai sesi transaksi aktif hanya jika dipanggil dari aplikasi (bukan fallback multi-baris)
    IF NOT COALESCE(p_from_fallback, FALSE) THEN
        PERFORM set_config('signet.audit_logged', '1', true);
    END IF;
END;
$$;

-- ============================================================================
-- 9. Trigger Otomatis updated_at untuk Seluruh Tabel Terkait
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_set_updated_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_academic_units_updated_at ON academic_units;
CREATE TRIGGER trg_academic_units_updated_at
    BEFORE UPDATE ON academic_units
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_users_updated_at ON users;
CREATE TRIGGER trg_users_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_user_signature_credentials_updated_at ON user_signature_credentials;
CREATE TRIGGER trg_user_signature_credentials_updated_at
    BEFORE UPDATE ON user_signature_credentials
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_students_updated_at ON students;
CREATE TRIGGER trg_students_updated_at
    BEFORE UPDATE ON students
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_lecturers_updated_at ON lecturers;
CREATE TRIGGER trg_lecturers_updated_at
    BEFORE UPDATE ON lecturers
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_staff_updated_at ON staff;
CREATE TRIGGER trg_staff_updated_at
    BEFORE UPDATE ON staff
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_admins_updated_at ON admins;
CREATE TRIGGER trg_admins_updated_at
    BEFORE UPDATE ON admins
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_positions_updated_at ON positions;
CREATE TRIGGER trg_positions_updated_at
    BEFORE UPDATE ON positions
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_document_types_updated_at ON document_types;
CREATE TRIGGER trg_document_types_updated_at
    BEFORE UPDATE ON document_types
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_document_templates_updated_at ON document_templates;
CREATE TRIGGER trg_document_templates_updated_at
    BEFORE UPDATE ON document_templates
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_documents_updated_at ON documents;
CREATE TRIGGER trg_documents_updated_at
    BEFORE UPDATE ON documents
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_document_approval_steps_updated_at ON document_approval_steps;
CREATE TRIGGER trg_document_approval_steps_updated_at
    BEFORE UPDATE ON document_approval_steps
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

DROP TRIGGER IF EXISTS trg_permintaan_dosen_updated_at ON permintaan_dosen;
CREATE TRIGGER trg_permintaan_dosen_updated_at
    BEFORE UPDATE ON permintaan_dosen
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

-- ============================================================================
-- 10. Trigger Audit Fallback untuk Mutasi Langsung Tabel documents
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_audit_documents_fallback()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
AS $$
DECLARE
    v_audit_id INT;
BEGIN
    IF COALESCE(current_setting('signet.audit_logged', true), '') = '1' THEN
        RETURN COALESCE(NEW, OLD);
    END IF;

    IF TG_OP = 'INSERT' THEN
        CALL sp_log_audit(
            p_action           => 'DB_INSERT_DOCUMENT',
            p_audit_id         => v_audit_id,
            p_description      => 'Mutasi SQL langsung: dokumen baru dibuat (status: ' || COALESCE(NEW.status::TEXT, '') || ')',
            p_document_id      => NEW.id,
            p_user_id          => NEW.applicant_user_id,
            p_ip_address       => NULL,
            p_academic_unit_id => NEW.applicant_academic_unit_id,
            p_changes_json     => json_build_object('status', NEW.status)::TEXT,
            p_from_fallback    => TRUE
        );
    ELSIF TG_OP = 'UPDATE' THEN
        IF OLD.status IS DISTINCT FROM NEW.status THEN
            CALL sp_log_audit(
                p_action           => 'DB_UPDATE_DOCUMENT_STATUS',
                p_audit_id         => v_audit_id,
                p_description      => 'Mutasi SQL langsung: status dokumen berubah dari ' || COALESCE(OLD.status::TEXT, '') || ' ke ' || COALESCE(NEW.status::TEXT, ''),
                p_document_id      => NEW.id,
                p_user_id          => NEW.applicant_user_id,
                p_ip_address       => NULL,
                p_academic_unit_id => NEW.applicant_academic_unit_id,
                p_changes_json     => json_build_object('old_status', OLD.status, 'new_status', NEW.status)::TEXT,
                p_from_fallback    => TRUE
            );
        END IF;
    ELSIF TG_OP = 'DELETE' THEN
        CALL sp_log_audit(
            p_action           => 'DB_DELETE_DOCUMENT',
            p_audit_id         => v_audit_id,
            p_description      => 'Mutasi SQL langsung: dokumen #' || OLD.id || ' dihapus (status terakhir: ' || COALESCE(OLD.status::TEXT, '') || ')',
            p_document_id      => NULL,
            p_user_id          => OLD.applicant_user_id,
            p_ip_address       => NULL,
            p_academic_unit_id => OLD.applicant_academic_unit_id,
            p_changes_json     => json_build_object('deleted_document_id', OLD.id, 'status', OLD.status)::TEXT,
            p_from_fallback    => TRUE
        );
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_documents_audit_fallback ON documents;
CREATE TRIGGER trg_documents_audit_fallback
    AFTER INSERT OR UPDATE OF status OR DELETE ON documents
    FOR EACH ROW EXECUTE FUNCTION fn_audit_documents_fallback();

-- ============================================================================
-- 11. Trigger Immutability Versi Berkas Final (document_versions)
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_prevent_final_document_version_mutation()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF COALESCE(current_setting('signet.allow_maintenance', true), '') = 'on' THEN
        RETURN COALESCE(NEW, OLD);
    END IF;

    RAISE EXCEPTION 'Versi berkas final (id=%, document_id=%) bersifat immutable dan tidak dapat diubah atau dihapus.',
        OLD.id, OLD.document_id;
END;
$$;

DROP TRIGGER IF EXISTS trg_document_versions_immutable_final ON document_versions;
CREATE TRIGGER trg_document_versions_immutable_final
    BEFORE UPDATE OR DELETE ON document_versions
    FOR EACH ROW
    WHEN (OLD.is_final = 1)
    EXECUTE FUNCTION fn_prevent_final_document_version_mutation();

-- ============================================================================
-- 12. Trigger Immutability Append-Only Log Audit (audit_logs)
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_prevent_audit_log_mutation()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF COALESCE(current_setting('signet.allow_maintenance', true), '') = 'on' THEN
        RETURN COALESCE(NEW, OLD);
    END IF;

    IF TG_OP = 'UPDATE' THEN
        -- Izinkan pengosongan kolom referensi akibat ON DELETE SET NULL
        IF NEW.id IS NOT DISTINCT FROM OLD.id
           AND NEW.action IS NOT DISTINCT FROM OLD.action
           AND NEW.description IS NOT DISTINCT FROM OLD.description
           AND NEW.ip_address IS NOT DISTINCT FROM OLD.ip_address
           AND NEW.user_agent IS NOT DISTINCT FROM OLD.user_agent
           AND NEW.object_label IS NOT DISTINCT FROM OLD.object_label
           AND NEW.changes_json IS NOT DISTINCT FROM OLD.changes_json
           AND NEW.created_at IS NOT DISTINCT FROM OLD.created_at
           AND (NEW.user_id IS NOT DISTINCT FROM OLD.user_id OR NEW.user_id IS NULL)
           AND (NEW.document_id IS NOT DISTINCT FROM OLD.document_id OR NEW.document_id IS NULL)
           AND (NEW.academic_unit_id IS NOT DISTINCT FROM OLD.academic_unit_id OR NEW.academic_unit_id IS NULL)
        THEN
            RETURN NEW;
        END IF;

        RAISE EXCEPTION 'Log audit (id=%) bersifat append-only dan tidak dapat diubah.', OLD.id;
    END IF;

    RAISE EXCEPTION 'Log audit (id=%) bersifat append-only dan tidak dapat dihapus.', OLD.id;
END;
$$;

DROP TRIGGER IF EXISTS trg_audit_logs_append_only ON audit_logs;
CREATE TRIGGER trg_audit_logs_append_only
    BEFORE UPDATE OR DELETE ON audit_logs
    FOR EACH ROW
    EXECUTE FUNCTION fn_prevent_audit_log_mutation();

-- ============================================================================
-- 13. Trigger Immutability Status Terminal Dokumen (documents)
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_prevent_terminal_document_reopen()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF COALESCE(current_setting('signet.allow_maintenance', true), '') = 'on' THEN
        RETURN NEW;
    END IF;

    RAISE EXCEPTION 'Dokumen (id=%) dengan status terminal (%) tidak dapat dibuka ulang ke status (%).',
        OLD.id, OLD.status, NEW.status;
END;
$$;

DROP TRIGGER IF EXISTS trg_documents_terminal_status_immutable ON documents;
CREATE TRIGGER trg_documents_terminal_status_immutable
    BEFORE UPDATE OF status ON documents
    FOR EACH ROW
    WHEN (OLD.status IN ('signed', 'rejected', 'withdrawn') AND NEW.status IS DISTINCT FROM OLD.status)
    EXECUTE FUNCTION fn_prevent_terminal_document_reopen();

-- ============================================================================
-- 14. Hak Akses Eksekusi Subprogram PL/pgSQL
-- ============================================================================
GRANT EXECUTE ON FUNCTION fn_roman_month TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_format_letter_number TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_applicant_display TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_applicant_identifier TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_set_updated_at TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_audit_documents_fallback TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_prevent_final_document_version_mutation TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_prevent_audit_log_mutation TO PUBLIC;
GRANT EXECUTE ON FUNCTION fn_prevent_terminal_document_reopen TO PUBLIC;

GRANT EXECUTE ON PROCEDURE sp_normalize_letter_pattern TO PUBLIC;
GRANT EXECUTE ON PROCEDURE sp_allocate_letter_number TO PUBLIC;
GRANT EXECUTE ON PROCEDURE sp_update_position_with_history TO PUBLIC;
GRANT EXECUTE ON PROCEDURE sp_log_audit TO PUBLIC;

-- ============================================================================
-- 15. View Inspeksi Katalog Subprogram dan Trigger PL/pgSQL
-- ============================================================================
DROP VIEW IF EXISTS v_signet_plpgsql_routines;
CREATE OR REPLACE VIEW v_signet_plpgsql_routines AS
SELECT DISTINCT ON (n.nspname, p.proname)
    n.nspname AS schema_name,
    p.proname AS routine_name,
    CASE p.prokind
        WHEN 'f' THEN 'FUNCTION'
        WHEN 'p' THEN 'PROCEDURE'
        ELSE p.prokind::TEXT
    END AS routine_type,
    pg_get_function_identity_arguments(p.oid) AS arguments,
    CASE
        WHEN p.prokind = 'f' THEN pg_get_function_result(p.oid)
        ELSE NULL
    END AS return_type,
    p.prosecdef AS security_definer
FROM pg_proc p
JOIN pg_namespace n ON n.oid = p.pronamespace
WHERE n.nspname = 'public'
  AND (p.proname LIKE 'fn_%' OR p.proname LIKE 'sp_%')
ORDER BY n.nspname, p.proname, p.oid;

DROP VIEW IF EXISTS v_signet_plpgsql_triggers;
CREATE OR REPLACE VIEW v_signet_plpgsql_triggers AS
SELECT
    n.nspname AS schema_name,
    c.relname AS table_name,
    t.tgname AS trigger_name,
    p.proname AS function_name,
    CASE t.tgenabled
        WHEN 'O' THEN 'ORIGIN'
        WHEN 'D' THEN 'DISABLED'
        WHEN 'R' THEN 'REPLICA'
        WHEN 'A' THEN 'ALWAYS'
        ELSE t.tgenabled::TEXT
    END AS trigger_state,
    STRING_AGG(DISTINCT it.event_manipulation, ', ' ORDER BY it.event_manipulation) AS event_manipulation,
    MAX(it.action_timing) AS action_timing
FROM pg_trigger t
JOIN pg_class c ON c.oid = t.tgrelid
JOIN pg_namespace n ON n.oid = c.relnamespace
JOIN pg_proc p ON p.oid = t.tgfoid
LEFT JOIN information_schema.triggers it
    ON it.trigger_schema = n.nspname
   AND it.event_object_table = c.relname
   AND it.trigger_name = t.tgname
WHERE n.nspname = 'public'
  AND NOT t.tgisinternal
GROUP BY n.nspname, c.relname, t.tgname, p.proname, t.tgenabled;

GRANT SELECT ON v_signet_plpgsql_routines TO PUBLIC;
GRANT SELECT ON v_signet_plpgsql_triggers TO PUBLIC;


-- ----------------------------------------------------------------------------
-- 7. v_buku_besar_arsip: Proyeksi Kueri Transaksional Buku Besar Arsip
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW v_buku_besar_arsip AS
SELECT
    d.id AS document_id,
    d.submission_code,
    COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
    ln.sequence_number,
    COALESCE(ln.year, EXTRACT(YEAR FROM d.created_at)::INT) AS letter_year,
    d.title AS document_title,
    d.subject AS document_subject,
    dt.name AS document_type_name,
    dt.category AS document_type_category,
    d.applicant_type,
    d.applicant_user_id,
    stu.class_name,
    stu.semester,
    fn_applicant_display(
        d.applicant_type,
        stu.name,
        lect.name,
        au_doc.name,
        creator.email
    ) AS applicant_name,
    fn_applicant_identifier(
        d.applicant_type,
        stu.nim,
        lect.nip
    ) AS applicant_identifier,
    au_doc.name AS academic_unit_name,
    au_doc.code AS academic_unit_code,
    d.route_type,
    d.status AS document_status,
    d.file_path,
    (
        SELECT COALESCE(stf.name, u.email, das.role_label)
        FROM document_approval_steps das
        LEFT JOIN users u ON das.approver_user_id = u.id
        LEFT JOIN staff stf ON das.approver_user_id = stf.user_id
        WHERE das.document_id = d.id AND (das.role_type = 'staff_tu' OR das.step_order = 0)
        LIMIT 1
    ) AS initial_checked_by,
    COALESCE(
        signer_u.name,
        (
            SELECT COALESCE(l2.name, das.role_label)
            FROM document_approval_steps das
            LEFT JOIN lecturers l2 ON das.approver_user_id = l2.user_id
            WHERE das.document_id = d.id AND das.action_type = 'sign'
            ORDER BY das.step_order DESC
            LIMIT 1
        )
    ) AS final_signer_name,
    COALESCE(
        signer_u.nip,
        (
            SELECT l2.nip
            FROM document_approval_steps das
            LEFT JOIN lecturers l2 ON das.approver_user_id = l2.user_id
            WHERE das.document_id = d.id AND das.action_type = 'sign'
            ORDER BY das.step_order DESC
            LIMIT 1
        )
    ) AS final_signer_nip,
    sig.signed_at AS finalized_at,
    ln.allocated_at,
    d.rejection_reason,
    d.created_at AS submitted_at,
    d.updated_at
FROM documents d
JOIN document_types dt ON d.document_type_id = dt.id
LEFT JOIN academic_units au_doc ON d.applicant_academic_unit_id = au_doc.id
LEFT JOIN users creator ON d.created_by = creator.id
LEFT JOIN students stu ON d.applicant_user_id = stu.user_id
LEFT JOIN lecturers lect ON d.applicant_user_id = lect.user_id
LEFT JOIN letter_numbers ln ON ln.document_id = d.id
LEFT JOIN (
    SELECT s1.document_id, s1.user_id, s1.signed_at, l.name, l.nip
    FROM signatures s1
    JOIN lecturers l ON s1.user_id = l.user_id
    WHERE s1.id = (
        SELECT MAX(s2.id)
        FROM signatures s2
        WHERE s2.document_id = s1.document_id
    )
) signer_u ON signer_u.document_id = d.id
LEFT JOIN (
    SELECT s3.document_id, s3.signed_at
    FROM signatures s3
    WHERE s3.id = (
        SELECT MAX(s4.id)
        FROM signatures s4
        WHERE s4.document_id = s3.document_id
          AND s4.signature_type = 'digital'
    )
) sig ON sig.document_id = d.id
WHERE d.status IN ('signed', 'rejected', 'withdrawn', 'waiting_signature')
  AND COALESCE(d.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen');

-- ============================================================================
-- 14. Penegakan Invariant Dosen Wajib Tingkat Jurusan (ADR 0017)
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_enforce_lecturer_jurusan_only()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_unit_type VARCHAR(20);
BEGIN
    IF NEW.academic_unit_id IS NULL THEN
        RETURN NEW;
    END IF;

    SELECT type INTO v_unit_type
    FROM academic_units
    WHERE id = NEW.academic_unit_id;

    IF v_unit_type IS DISTINCT FROM 'jurusan' THEN
        RAISE EXCEPTION 'Unit akademik dosen wajib bertipe jurusan (unit_id=%, type=%).',
            NEW.academic_unit_id, COALESCE(v_unit_type, 'NULL')
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_lecturers_jurusan_only ON lecturers;
CREATE TRIGGER trg_lecturers_jurusan_only
    BEFORE INSERT OR UPDATE OF academic_unit_id ON lecturers
    FOR EACH ROW EXECUTE FUNCTION fn_enforce_lecturer_jurusan_only();

DROP TRIGGER IF EXISTS trg_lecturer_affiliations_jurusan_only ON lecturer_affiliations;
CREATE TRIGGER trg_lecturer_affiliations_jurusan_only
    BEFORE INSERT OR UPDATE OF academic_unit_id ON lecturer_affiliations
    FOR EACH ROW EXECUTE FUNCTION fn_enforce_lecturer_jurusan_only();
