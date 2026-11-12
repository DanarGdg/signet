-- =====================================================================
-- SIGNET - Sistem Tanda Tangan Elektronik Politeknik Negeri Jakarta
-- Skema database v2 (MySQL 8 / MariaDB 10.5+, InnoDB, utf8mb4)
--
-- Prinsip utama:
--  * Peran akun hanya 4: mahasiswa, dosen, staff_tu, master_admin.
--    Pejabat = dosen yang memegang jabatan (position_holders).
--  * Alur memakai JABATAN, bukan orang. Pemegang jabatan diresolusi saat langkah aktif.
--  * Alur default per jenis dokumen dibuat Koordinator TU, berversi.
--    Dokumen Staff TU membawa alur sendiri (document_steps).
--  * Nomor dokumen = kunci verifikasi publik.
--  * Tidak ada FK sirkular; "terkini" ditandai flag is_current, bukan pointer.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. ORGANISASI & PENGGUNA
-- ---------------------------------------------------------------------

CREATE TABLE academic_units (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type         ENUM('jurusan','prodi') NOT NULL,
  parent_id    INT UNSIGNED NULL COMMENT 'prodi -> jurusan',
  code         VARCHAR(20)  NOT NULL COMMENT 'dipakai di nomor surat, mis. TI',
  name         VARCHAR(150) NOT NULL,
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_unit_code (type, code),
  KEY ix_unit_parent (parent_id),
  CONSTRAINT fk_unit_parent FOREIGN KEY (parent_id) REFERENCES academic_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  identity_number      VARCHAR(30)  NOT NULL COMMENT 'NIM (mahasiswa) / NIP-NIDN (dosen, staf)',
  name                 VARCHAR(150) NOT NULL,
  email                VARCHAR(150) NOT NULL,
  password_hash        VARCHAR(255) NOT NULL,
  role                 ENUM('mahasiswa','dosen','staff_tu','master_admin') NOT NULL,
  academic_unit_id     INT UNSIGNED NULL COMMENT 'prodi (mahasiswa) / jurusan (dosen, staf); NULL untuk master_admin',
  is_active            TINYINT(1)   NOT NULL DEFAULT 1,
  pin_hash             VARCHAR(255) NULL COMMENT 'PIN tanda tangan 6 digit (hash)',
  pin_failed_attempts  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  pin_locked_until     DATETIME NULL,
  signature_image_path VARCHAR(255) NULL COMMENT 'gambar tanda tangan tersimpan',
  last_login_at        DATETIME NULL,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_identity (identity_number),
  UNIQUE KEY uq_user_email (email),
  KEY ix_user_role_unit (role, academic_unit_id),
  CONSTRAINT fk_user_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dosen hanya melihat/dipilih dari jurusannya sendiri + afiliasi tambahan
CREATE TABLE lecturer_affiliations (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL,
  academic_unit_id INT UNSIGNED NOT NULL COMMENT 'jurusan tambahan',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_affil (user_id, academic_unit_id),
  CONSTRAINT fk_affil_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_affil_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Penugasan Staff TU. Antrean per prodi; berbagi akun saat cuti (tanpa delegasi).
CREATE TABLE staff_assignments (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL,
  academic_unit_id INT UNSIGNED NOT NULL COMMENT 'prodi (admin_prodi) / jurusan (lainnya)',
  staff_role       ENUM('admin_prodi','admin_jurusan','admin_keuangan') NOT NULL,
  is_coordinator   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Koordinator TU: kelola alur & template jenis dokumen',
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_staff_assign (user_id, academic_unit_id, staff_role),
  KEY ix_staff_unit_role (academic_unit_id, staff_role),
  CONSTRAINT fk_sa_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_sa_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. JABATAN (tipe -> posisi per unit -> pemegang berperiode)
-- ---------------------------------------------------------------------

CREATE TABLE position_types (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code  VARCHAR(30)  NOT NULL,
  name  VARCHAR(100) NOT NULL,
  level ENUM('prodi','jurusan') NOT NULL COMMENT 'jabatan ini melekat pada unit tingkat apa',
  PRIMARY KEY (id),
  UNIQUE KEY uq_ptype_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE positions (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_type_id INT UNSIGNED NOT NULL,
  academic_unit_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_position (position_type_id, academic_unit_id),
  CONSTRAINT fk_pos_type FOREIGN KEY (position_type_id) REFERENCES position_types(id),
  CONSTRAINT fk_pos_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pemegang aktif = baris berlaku (end_date NULL/>= hari ini) dengan start_date terbaru.
CREATE TABLE position_holders (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_id INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL COMMENT 'harus berperan dosen',
  start_date  DATE NOT NULL,
  end_date    DATE NULL,
  is_acting   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Plt. / pelaksana tugas',
  decree_ref  VARCHAR(150) NULL COMMENT 'nomor SK, opsional',
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_holder_current (position_id, start_date, end_date),
  KEY ix_holder_user (user_id),
  CONSTRAINT fk_ph_position FOREIGN KEY (position_id) REFERENCES positions(id),
  CONSTRAINT fk_ph_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_ph_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. JENIS DOKUMEN, TEMPLATE, ALUR DEFAULT (berversi)
-- ---------------------------------------------------------------------

CREATE TABLE document_types (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  academic_unit_id INT UNSIGNED NULL COMMENT 'jurusan pemilik; NULL = bawaan sistem',
  name             VARCHAR(150) NOT NULL,
  description      TEXT NULL,
  category         VARCHAR(80)  NULL,
  usage_note       VARCHAR(255) NULL COMMENT 'kegunaan, ditampilkan ke mahasiswa',
  destination      ENUM('tu_queue','direct_to_lecturer') NOT NULL DEFAULT 'tu_queue',
  reviewer_type    ENUM('admin_prodi','admin_jurusan','admin_keuangan') NULL COMMENT 'pemeriksa; NULL jika direct_to_lecturer',
  editable_items   JSON NULL COMMENT 'bagian yang boleh diubah mahasiswa',
  locked_items     JSON NULL COMMENT 'bagian yang tidak boleh diubah',
  edit_rule        ENUM('allowed','locked','format_only') NOT NULL DEFAULT 'allowed',
  number_series    VARCHAR(10)  NOT NULL DEFAULT 'RESMI' COMMENT 'seri nomor: RESMI / DSN / TS (usulan)',
  is_system        TINYINT(1)   NOT NULL DEFAULT 0,
  system_key       VARCHAR(30)  NULL COMMENT "mis. 'other' untuk jenis Lainnya",
  is_active        TINYINT(1)   NOT NULL DEFAULT 1,
  created_by       INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dt_system (system_key),
  KEY ix_dt_unit (academic_unit_id, is_active),
  CONSTRAINT fk_dt_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
  CONSTRAINT fk_dt_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dua sumber template: terikat jenis dokumen mahasiswa, atau Template Surat internal (Staff TU)
CREATE TABLE templates (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  academic_unit_id INT UNSIGNED NOT NULL COMMENT 'jurusan pemilik',
  scope            ENUM('document_type','internal') NOT NULL,
  document_type_id INT UNSIGNED NULL COMMENT 'wajib bila scope=document_type',
  name             VARCHAR(150) NOT NULL,
  description      VARCHAR(255) NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_by       INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tpl_name (academic_unit_id, name),
  KEY ix_tpl_dt (document_type_id),
  CONSTRAINT fk_tpl_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
  CONSTRAINT fk_tpl_dt FOREIGN KEY (document_type_id) REFERENCES document_types(id),
  CONSTRAINT fk_tpl_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE template_versions (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id      INT UNSIGNED NOT NULL,
  version_seq      INT UNSIGNED NOT NULL,
  version_label    VARCHAR(20)  NOT NULL COMMENT 'mis. v2.1',
  file_path        VARCHAR(255) NOT NULL,
  file_hash        CHAR(64)     NULL,
  detected_markers JSON NULL COMMENT 'penanda terdeteksi, mis. ["nomor_surat","ttd_kaprodi"]',
  change_notes     VARCHAR(500) NOT NULL COMMENT 'catatan perubahan wajib',
  is_current       TINYINT(1)   NOT NULL DEFAULT 0,
  created_by       INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tv_seq (template_id, version_seq),
  KEY ix_tv_current (template_id, is_current),
  CONSTRAINT fk_tv_tpl FOREIGN KEY (template_id) REFERENCES templates(id),
  CONSTRAINT fk_tv_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Alur default dokumen mahasiswa (hanya mahasiswa). Staff TU tidak memakai tabel ini.
CREATE TABLE route_versions (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_type_id INT UNSIGNED NOT NULL,
  version_seq      INT UNSIGNED NOT NULL,
  is_current       TINYINT(1) NOT NULL DEFAULT 0,
  change_reason    VARCHAR(500) NULL,
  created_by       INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rv_seq (document_type_id, version_seq),
  KEY ix_rv_current (document_type_id, is_current),
  CONSTRAINT fk_rv_dt FOREIGN KEY (document_type_id) REFERENCES document_types(id),
  CONSTRAINT fk_rv_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Langkah Periksa (TU) bersifat implisit lewat document_types.reviewer_type.
-- Aturan aplikasi: minimal satu langkah 'sign'; jabatan tidak ganda dalam satu alur.
CREATE TABLE route_steps (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  route_version_id INT UNSIGNED NOT NULL,
  step_order       TINYINT UNSIGNED NOT NULL,
  action           ENUM('sign','approve') NOT NULL COMMENT 'Tanda Tangan / ACC',
  position_type_id INT UNSIGNED NOT NULL COMMENT 'jabatan berbasis tipe; unit mengikuti unit pemohon',
  marker_key       VARCHAR(40) NULL COMMENT 'penanda template, mis. ttd_kaprodi',
  PRIMARY KEY (id),
  UNIQUE KEY uq_rs_order (route_version_id, step_order),
  UNIQUE KEY uq_rs_pos (route_version_id, position_type_id),
  CONSTRAINT fk_rs_rv FOREIGN KEY (route_version_id) REFERENCES route_versions(id),
  CONSTRAINT fk_rs_ptype FOREIGN KEY (position_type_id) REFERENCES position_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. PENGAJUAN MASSAL & PERMINTAAN DOSEN
-- ---------------------------------------------------------------------

CREATE TABLE submission_batches (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code             VARCHAR(30) NOT NULL,
  academic_unit_id INT UNSIGNED NOT NULL,
  created_by       INT UNSIGNED NOT NULL COMMENT 'Staff TU',
  total_files      INT UNSIGNED NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_batch_code (code),
  CONSTRAINT fk_batch_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
  CONSTRAINT fk_batch_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dosen meminta surat ke admin prodi/jurusan (tanpa chat)
CREATE TABLE document_requests (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code               VARCHAR(30) NOT NULL COMMENT 'PMT-...',
  lecturer_id        INT UNSIGNED NOT NULL,
  academic_unit_id   INT UNSIGNED NOT NULL,
  addressed_to       ENUM('admin_prodi','admin_jurusan') NOT NULL,
  subject            VARCHAR(200) NOT NULL,
  description        TEXT NULL,
  status             ENUM('new','in_progress','completed','rejected') NOT NULL DEFAULT 'new',
  handled_by         INT UNSIGNED NULL,
  reject_reason      VARCHAR(500) NULL,
  completion_mode    ENUM('create_letter','direct_send') NULL COMMENT 'Buat Surat / Kirim Langsung (tanpa pejabat, nomor, QR)',
  direct_file_path   VARCHAR(255) NULL,
  direct_sent_at     DATETIME NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_req_code (code),
  KEY ix_req_queue (academic_unit_id, addressed_to, status),
  KEY ix_req_lecturer (lecturer_id),
  CONSTRAINT fk_req_lect FOREIGN KEY (lecturer_id) REFERENCES users(id),
  CONSTRAINT fk_req_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
  CONSTRAINT fk_req_handler FOREIGN KEY (handled_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_attachments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id  INT UNSIGNED NOT NULL,
  file_name   VARCHAR(200) NOT NULL,
  file_path   VARCHAR(255) NOT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_ra_req (request_id),
  CONSTRAINT fk_ra_req FOREIGN KEY (request_id) REFERENCES document_requests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. DOKUMEN
-- ---------------------------------------------------------------------

CREATE TABLE documents (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code                VARCHAR(30)  NOT NULL COMMENT 'PGJ-...',
  title               VARCHAR(200) NOT NULL,
  kind                ENUM('student_via_tu','student_direct','staff_submission','self_sign') NOT NULL,
  document_type_id    INT UNSIGNED NULL COMMENT 'NULL untuk staff_submission/self_sign bebas',
  template_version_id INT UNSIGNED NULL,
  route_version_id    INT UNSIGNED NULL COMMENT 'versi alur default saat diajukan (dokumen mahasiswa)',
  academic_unit_id    INT UNSIGNED NOT NULL COMMENT 'unit pemilik antrean',
  submitter_id        INT UNSIGNED NOT NULL COMMENT 'pengaju (mahasiswa / dosen / Staff TU)',
  on_behalf_type      ENUM('lecturer','student') NULL COMMENT 'diajukan Staff TU atas nama siapa',
  on_behalf_user_id   INT UNSIGNED NULL,
  target_lecturer_id  INT UNSIGNED NULL COMMENT 'untuk jalur langsung ke dosen',
  request_id          INT UNSIGNED NULL COMMENT 'dari Permintaan Dosen',
  batch_id            INT UNSIGNED NULL COMMENT 'dari Pengajuan Massal',
  resubmitted_from_id INT UNSIGNED NULL COMMENT 'hasil Tarik lalu ajukan ulang / revisi',
  status              ENUM('submitted','under_review','awaiting_approval','awaiting_signature','completed','rejected','withdrawn') NOT NULL DEFAULT 'submitted',
  redirected_to_tu    TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'indikator: Dialihkan ke TU',
  redirected_by       INT UNSIGNED NULL,
  redirected_at       DATETIME NULL,
  route_customized    TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'indikator: Alur disesuaikan',
  document_number     VARCHAR(60)  NULL COMMENT 'kunci verifikasi publik',
  final_file_hash     CHAR(64)     NULL COMMENT 'SHA-256 berkas final',
  reject_reason       VARCHAR(500) NULL,
  withdrawn_at        DATETIME NULL,
  withdrawn_reason    VARCHAR(500) NULL,
  submitted_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at        DATETIME NULL,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_doc_code (code),
  UNIQUE KEY uq_doc_number (document_number),
  KEY ix_doc_queue (academic_unit_id, status),
  KEY ix_doc_submitter (submitter_id, status),
  KEY ix_doc_target (target_lecturer_id, status),
  KEY ix_doc_batch (batch_id),
  CONSTRAINT fk_doc_type FOREIGN KEY (document_type_id) REFERENCES document_types(id),
  CONSTRAINT fk_doc_tv FOREIGN KEY (template_version_id) REFERENCES template_versions(id),
  CONSTRAINT fk_doc_rv FOREIGN KEY (route_version_id) REFERENCES route_versions(id),
  CONSTRAINT fk_doc_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
  CONSTRAINT fk_doc_submitter FOREIGN KEY (submitter_id) REFERENCES users(id),
  CONSTRAINT fk_doc_behalf FOREIGN KEY (on_behalf_user_id) REFERENCES users(id),
  CONSTRAINT fk_doc_target FOREIGN KEY (target_lecturer_id) REFERENCES users(id),
  CONSTRAINT fk_doc_request FOREIGN KEY (request_id) REFERENCES document_requests(id),
  CONSTRAINT fk_doc_batch FOREIGN KEY (batch_id) REFERENCES submission_batches(id),
  CONSTRAINT fk_doc_resub FOREIGN KEY (resubmitted_from_id) REFERENCES documents(id),
  CONSTRAINT fk_doc_redirector FOREIGN KEY (redirected_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE document_versions (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id  INT UNSIGNED NOT NULL,
  version_no   INT UNSIGNED NOT NULL,
  version_type ENUM('original','student_edit','tu_fix','signed','final') NOT NULL,
  file_path    VARCHAR(255) NOT NULL,
  file_hash    CHAR(64) NULL,
  note         VARCHAR(500) NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dv (document_id, version_no),
  CONSTRAINT fk_dv_doc FOREIGN KEY (document_id) REFERENCES documents(id),
  CONSTRAINT fk_dv_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Alur nyata satu dokumen (snapshot). Pemegang jabatan diresolusi dinamis lewat position_id.
CREATE TABLE document_steps (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id      INT UNSIGNED NOT NULL,
  step_order       TINYINT UNSIGNED NOT NULL,
  action           ENUM('review','sign','approve') NOT NULL,
  position_id      INT UNSIGNED NULL COMMENT 'untuk sign/approve',
  reviewer_type    ENUM('admin_prodi','admin_jurusan','admin_keuangan') NULL COMMENT 'untuk review',
  assigned_user_id INT UNSIGNED NULL COMMENT 'dosen langsung (jalur langsung ke dosen)',
  marker_key       VARCHAR(40) NULL,
  status           ENUM('pending','active','done','rejected','skipped','stopped') NOT NULL DEFAULT 'pending',
  actor_id         INT UNSIGNED NULL COMMENT 'siapa yang benar-benar bertindak',
  acting_as_holder_id INT UNSIGNED NULL COMMENT 'snapshot pemegang jabatan saat bertindak',
  acted_at         DATETIME NULL,
  note             VARCHAR(500) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ds_order (document_id, step_order),
  KEY ix_ds_inbox (status, position_id),
  KEY ix_ds_assigned (assigned_user_id, status),
  CONSTRAINT fk_ds_doc FOREIGN KEY (document_id) REFERENCES documents(id),
  CONSTRAINT fk_ds_pos FOREIGN KEY (position_id) REFERENCES positions(id),
  CONSTRAINT fk_ds_assigned FOREIGN KEY (assigned_user_id) REFERENCES users(id),
  CONSTRAINT fk_ds_actor FOREIGN KEY (actor_id) REFERENCES users(id),
  CONSTRAINT fk_ds_holder FOREIGN KEY (acting_as_holder_id) REFERENCES position_holders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE signatures (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id      INT UNSIGNED NOT NULL,
  document_step_id INT UNSIGNED NULL,
  signer_id        INT UNSIGNED NOT NULL,
  signature_type   ENUM('official','lecturer','self_sign') NOT NULL,
  placement        ENUM('marker','chosen_position') NOT NULL DEFAULT 'marker',
  marker_key       VARCHAR(40) NULL,
  page_no          SMALLINT UNSIGNED NULL,
  position_x       DECIMAL(6,2) NULL,
  position_y       DECIMAL(6,2) NULL,
  position_preset  ENUM('bottom_left','bottom_center','bottom_right') NULL,
  signature_image_path VARCHAR(255) NULL,
  doc_hash_at_sign CHAR(64) NOT NULL COMMENT 'SHA-256 berkas saat ditandatangani',
  batch_ref        CHAR(36) NULL COMMENT 'UUID untuk tanda tangan massal (satu PIN)',
  ip_address       VARCHAR(45) NULL,
  signed_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_sig_doc (document_id),
  KEY ix_sig_signer (signer_id),
  KEY ix_sig_batch (batch_ref),
  CONSTRAINT fk_sig_doc FOREIGN KEY (document_id) REFERENCES documents(id),
  CONSTRAINT fk_sig_step FOREIGN KEY (document_step_id) REFERENCES document_steps(id),
  CONSTRAINT fk_sig_signer FOREIGN KEY (signer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. PENOMORAN & ARSIP
-- ---------------------------------------------------------------------

-- Counter tanpa race: UPDATE ... SET last_number = LAST_INSERT_ID(last_number+1)
CREATE TABLE number_sequences (
  academic_unit_id INT UNSIGNED NOT NULL,
  series           VARCHAR(10)  NOT NULL,
  year             SMALLINT UNSIGNED NOT NULL,
  last_number      INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (academic_unit_id, series, year),
  CONSTRAINT fk_seq_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Setiap nomor tercatat, termasuk yang dibatalkan; nomor tidak dipakai ulang.
CREATE TABLE letter_numbers (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  academic_unit_id INT UNSIGNED NOT NULL,
  series           VARCHAR(10)  NOT NULL,
  year             SMALLINT UNSIGNED NOT NULL,
  sequence_no      INT UNSIGNED NOT NULL,
  formatted_number VARCHAR(60)  NOT NULL COMMENT 'mis. PNJ/TI/2026/0152',
  document_id      INT UNSIGNED NULL,
  status           ENUM('allocated','used','cancelled') NOT NULL DEFAULT 'allocated',
  cancel_reason    VARCHAR(255) NULL,
  allocated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ln_formatted (formatted_number),
  UNIQUE KEY uq_ln_seq (academic_unit_id, series, year, sequence_no),
  KEY ix_ln_doc (document_id),
  CONSTRAINT fk_ln_unit FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
  CONSTRAINT fk_ln_doc FOREIGN KEY (document_id) REFERENCES documents(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. AUDIT & NOTIFIKASI
-- ---------------------------------------------------------------------

CREATE TABLE audit_logs (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_id    INT UNSIGNED NULL,
  action      VARCHAR(60) NOT NULL COMMENT 'mis. route.changed, document.withdrawn, holder.assigned',
  entity_type VARCHAR(40) NOT NULL,
  entity_id   BIGINT UNSIGNED NULL,
  metadata    JSON NULL,
  ip_address  VARCHAR(45) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_audit_entity (entity_type, entity_id),
  KEY ix_audit_actor (actor_id, created_at),
  KEY ix_audit_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Immutable (opsional, aktifkan bila perlu):
-- CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW
--   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs bersifat append-only';
-- CREATE TRIGGER trg_audit_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW
--   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs bersifat append-only';

CREATE TABLE notifications (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  document_id INT UNSIGNED NULL,
  type        VARCHAR(40) NOT NULL,
  title       VARCHAR(150) NOT NULL,
  body        VARCHAR(500) NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_notif_doc FOREIGN KEY (document_id) REFERENCES documents(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. VIEW
-- ---------------------------------------------------------------------

-- Pemegang jabatan saat ini (baris berlaku dengan start_date terbaru per posisi)
CREATE OR REPLACE VIEW v_current_position_holders AS
SELECT ph.*
FROM position_holders ph
WHERE ph.start_date <= CURRENT_DATE()
  AND (ph.end_date IS NULL OR ph.end_date >= CURRENT_DATE())
  AND ph.id = (
    SELECT p2.id FROM position_holders p2
    WHERE p2.position_id = ph.position_id
      AND p2.start_date <= CURRENT_DATE()
      AND (p2.end_date IS NULL OR p2.end_date >= CURRENT_DATE())
    ORDER BY p2.start_date DESC, p2.id DESC LIMIT 1
  );

-- Arsip surat: dokumen selesai bernomor
CREATE OR REPLACE VIEW v_letter_archive AS
SELECT d.id AS document_id, d.document_number, d.title, d.kind, d.academic_unit_id,
       d.submitter_id, d.completed_at, d.final_file_hash
FROM documents d
WHERE d.status = 'completed' AND d.document_number IS NOT NULL;

-- ---------------------------------------------------------------------
-- 9. SEED (tanpa pengguna/kata sandi)
-- ---------------------------------------------------------------------

INSERT INTO position_types (code, name, level) VALUES
  ('kaprodi', 'Ketua Program Studi', 'prodi'),
  ('sekjur',  'Sekretaris Jurusan',  'jurusan'),   -- belum terkonfirmasi, hapus bila tidak dipakai
  ('kajur',   'Ketua Jurusan',       'jurusan');

INSERT INTO document_types
  (academic_unit_id, name, description, destination, number_series, is_system, system_key)
VALUES
  (NULL, 'Lainnya', 'Tanda tangan sendiri / langsung ke dosen. Selalu langsung ke dosen, tidak dapat diubah.',
   'direct_to_lecturer', 'DSN', 1, 'other');

SET FOREIGN_KEY_CHECKS = 1;
