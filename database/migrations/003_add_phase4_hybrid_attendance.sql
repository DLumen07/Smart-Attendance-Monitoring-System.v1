-- Phase 4 migration: hybrid attendance verification support.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

ALTER TABLE attendance_sessions
  ADD COLUMN attendance_mode ENUM('onsite_qr', 'remote', 'hybrid') NOT NULL DEFAULT 'hybrid' AFTER session_code,
  ADD COLUMN remote_join_code CHAR(36) NULL AFTER attendance_mode,
  ADD COLUMN attendance_window_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 5 AFTER closes_at,
  ADD COLUMN qr_rotate_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER attendance_window_minutes,
  ADD COLUMN policy_snapshot_json JSON NULL AFTER qr_rotate_seconds,
  ADD KEY idx_attendance_sessions_mode_status (attendance_mode, status),
  ADD UNIQUE KEY uq_attendance_sessions_remote_join_code (remote_join_code);

CREATE TABLE IF NOT EXISTS attendance_remote_presence (
  remote_presence_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  session_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  student_id BIGINT UNSIGNED NOT NULL,
  joined_at DATETIME NOT NULL,
  first_heartbeat_at DATETIME NULL,
  last_heartbeat_at DATETIME NULL,
  last_prompt_at DATETIME NULL,
  heartbeat_count INT UNSIGNED NOT NULL DEFAULT 0,
  connected_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  missed_prompts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('joined', 'verified', 'failed') NOT NULL DEFAULT 'joined',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (remote_presence_id),
  UNIQUE KEY uq_remote_presence_session_enrollment (session_id, enrollment_id),
  KEY idx_remote_presence_student (student_id),
  KEY idx_remote_presence_status (status),
  CONSTRAINT fk_remote_presence_session_class FOREIGN KEY (session_id, class_id)
    REFERENCES attendance_sessions (session_id, class_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_remote_presence_enrollment_class FOREIGN KEY (enrollment_id, class_id)
    REFERENCES enrollments (enrollment_id, class_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_remote_presence_student FOREIGN KEY (student_id)
    REFERENCES users (user_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance_remote_prompts (
  prompt_id CHAR(36) NOT NULL,
  session_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  student_id BIGINT UNSIGNED NOT NULL,
  question_text VARCHAR(191) NOT NULL,
  expected_answer VARCHAR(64) NOT NULL,
  issued_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  responded_at DATETIME NULL,
  submitted_answer VARCHAR(64) NULL,
  status ENUM('pending', 'answered', 'expired') NOT NULL DEFAULT 'pending',
  is_correct TINYINT(1) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (prompt_id),
  KEY idx_remote_prompts_session_student (session_id, student_id, issued_at),
  KEY idx_remote_prompts_status_expiry (status, expires_at),
  CONSTRAINT fk_remote_prompts_session_class FOREIGN KEY (session_id, class_id)
    REFERENCES attendance_sessions (session_id, class_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_remote_prompts_enrollment_class FOREIGN KEY (enrollment_id, class_id)
    REFERENCES enrollments (enrollment_id, class_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_remote_prompts_student FOREIGN KEY (student_id)
    REFERENCES users (user_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_remote_prompts_window CHECK (expires_at > issued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance_verification_events (
  verification_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  session_id BIGINT UNSIGNED NOT NULL,
  class_id BIGINT UNSIGNED NOT NULL,
  enrollment_id BIGINT UNSIGNED NULL,
  student_id BIGINT UNSIGNED NULL,
  event_type ENUM(
    'qr_scan',
    'remote_join',
    'remote_heartbeat',
    'prompt_issued',
    'prompt_response',
    'policy_failure',
    'session_auto_closed',
    'session_manual_closed'
  ) NOT NULL,
  outcome ENUM('success', 'failed', 'expired', 'info') NOT NULL DEFAULT 'info',
  prompt_id CHAR(36) NULL,
  details_json JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (verification_event_id),
  KEY idx_verification_events_session_created (session_id, created_at),
  KEY idx_verification_events_event_created (event_type, created_at),
  KEY idx_verification_events_student_created (student_id, created_at),
  CONSTRAINT fk_verification_events_session_class FOREIGN KEY (session_id, class_id)
    REFERENCES attendance_sessions (session_id, class_id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_verification_events_enrollment_class FOREIGN KEY (enrollment_id, class_id)
    REFERENCES enrollments (enrollment_id, class_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_verification_events_student FOREIGN KEY (student_id)
    REFERENCES users (user_id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
