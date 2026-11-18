-- Expand class_name to store the Prodi code and optional collaboration path.
ALTER TABLE students
    MODIFY class_name VARCHAR(50) NOT NULL DEFAULT '1A'
    COMMENT 'Kelas: kode Prodi, jalur kerja sama, semester, dan kelompok';
