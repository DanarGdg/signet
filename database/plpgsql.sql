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
CREATE OR REPLACE PROCEDURE sp_allocate_letter_number(
    IN  p_document_id      BIGINT,
    IN  p_academic_unit_id BIGINT,
    IN  p_allocated_by     BIGINT,
    OUT p_letter_number    TEXT,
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
    LIMIT 1;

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
