-- Expand class_name to store the Prodi code and optional collaboration path.
ALTER TABLE students
    ALTER COLUMN class_name TYPE VARCHAR(50),
    ALTER COLUMN class_name SET NOT NULL,
    ALTER COLUMN class_name SET DEFAULT '1A';

COMMENT ON COLUMN students.class_name IS 'Kelas: kode Prodi, jalur kerja sama, semester, dan kelompok';
