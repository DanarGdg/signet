-- Expand class_name to store the Prodi code and optional collaboration path.
DO $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'students'
          AND column_name = 'class_name'
          AND (character_maximum_length IS NULL OR character_maximum_length < 50)
    ) THEN
        ALTER TABLE students ALTER COLUMN class_name TYPE VARCHAR(50);
    END IF;
END $$;

ALTER TABLE students ALTER COLUMN class_name SET DEFAULT '1A';
ALTER TABLE students ALTER COLUMN class_name SET NOT NULL;

COMMENT ON COLUMN students.class_name IS 'Kelas: kode Prodi, jalur kerja sama, semester, dan kelompok';
