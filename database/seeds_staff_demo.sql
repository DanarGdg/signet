

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Akun login (users)
INSERT INTO users (id, email, password, role, is_active) VALUES
(101, 'demo1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(102, 'demo2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(103, 'demo3@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1)
ON DUPLICATE KEY UPDATE
    email = VALUES(email),
    password = VALUES(password),
    role = VALUES(role),
    is_active = VALUES(is_active);

-- 2. Data mahasiswa (students) - Prodi Teknik Informatika (unit 2)
INSERT INTO students (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone) VALUES
(101, 101, '4332301101', 'Ahmad Fauzi', 2, 5, '5C', 2024, '081200000101'),
(102, 102, '4332301102', 'Dewi Lestari', 2, 5, '5C', 2024, '081200000102'),
(103, 103, '4332301103', 'Rizki Pratama', 2, 5, '5D', 2024, '081200000103')
ON DUPLICATE KEY UPDATE
    nim = VALUES(nim),
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    semester = VALUES(semester),
    class_name = VALUES(class_name),
    entry_year = VALUES(entry_year),
    phone = VALUES(phone);

SET FOREIGN_KEY_CHECKS = 1;
