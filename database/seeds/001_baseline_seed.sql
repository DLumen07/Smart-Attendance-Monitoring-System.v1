-- Phase 2 seed: baseline roles, users, and sample academic data.
-- Default password for seeded users: Password123!

START TRANSACTION;

INSERT INTO roles (role_id, role_key, role_name)
VALUES
  (1, 'admin', 'Administrator'),
  (2, 'instructor', 'Instructor'),
  (3, 'student', 'Student')
ON DUPLICATE KEY UPDATE
  role_name = VALUES(role_name);

INSERT INTO users (user_id, email, password_hash, first_name, last_name, status)
VALUES
  (1, 'admin@sams.local', '$2y$12$qtmmkS9PxCOPgoUZBspZnenvo8uly5rlNVHcas.2Fw2rh1cCoaJTG', 'System', 'Admin', 'active'),
  (2, 'instructor@sams.local', '$2y$12$qtmmkS9PxCOPgoUZBspZnenvo8uly5rlNVHcas.2Fw2rh1cCoaJTG', 'Iris', 'Instructor', 'active'),
  (3, 'student@sams.local', '$2y$12$qtmmkS9PxCOPgoUZBspZnenvo8uly5rlNVHcas.2Fw2rh1cCoaJTG', 'Sam', 'Student', 'active')
ON DUPLICATE KEY UPDATE
  password_hash = VALUES(password_hash),
  first_name = VALUES(first_name),
  last_name = VALUES(last_name),
  status = VALUES(status);

INSERT INTO user_roles (user_role_id, user_id, role_id, assigned_by)
VALUES
  (1, 1, 1, 1),
  (2, 2, 2, 1),
  (3, 3, 3, 1)
ON DUPLICATE KEY UPDATE
  assigned_by = VALUES(assigned_by);

INSERT INTO departments (department_id, department_code, department_name)
VALUES
  (1, 'CICS', 'College of Information and Computing Sciences')
ON DUPLICATE KEY UPDATE
  department_name = VALUES(department_name);

INSERT INTO courses (course_id, department_id, course_code, course_name, description, is_active)
VALUES
  (1, 1, 'BSCS', 'Bachelor of Science in Computer Science', 'Core computing program for SAMS demo.', 1)
ON DUPLICATE KEY UPDATE
  course_name = VALUES(course_name),
  description = VALUES(description),
  is_active = VALUES(is_active);

INSERT INTO classes (
  class_id,
  course_id,
  instructor_id,
  term_code,
  section_code,
  room_label,
  capacity,
  attendance_grace_minutes,
  late_threshold_minutes,
  is_active
)
VALUES
  (1, 1, 2, '2026-1', 'A', 'LAB-201', 40, 10, 20, 1)
ON DUPLICATE KEY UPDATE
  instructor_id = VALUES(instructor_id),
  room_label = VALUES(room_label),
  capacity = VALUES(capacity),
  attendance_grace_minutes = VALUES(attendance_grace_minutes),
  late_threshold_minutes = VALUES(late_threshold_minutes),
  is_active = VALUES(is_active);

INSERT INTO class_schedules (
  schedule_id,
  class_id,
  day_of_week,
  start_time,
  end_time,
  timezone_name,
  valid_from,
  valid_to,
  is_active
)
VALUES
  (1, 1, 1, '09:00:00', '10:30:00', 'Asia/Manila', '2026-06-01', '2026-10-31', 1)
ON DUPLICATE KEY UPDATE
  day_of_week = VALUES(day_of_week),
  start_time = VALUES(start_time),
  end_time = VALUES(end_time),
  timezone_name = VALUES(timezone_name),
  valid_from = VALUES(valid_from),
  valid_to = VALUES(valid_to),
  is_active = VALUES(is_active);

INSERT INTO enrollments (enrollment_id, class_id, student_id, enrollment_status)
VALUES
  (1, 1, 3, 'enrolled')
ON DUPLICATE KEY UPDATE
  enrollment_status = VALUES(enrollment_status);

COMMIT;
