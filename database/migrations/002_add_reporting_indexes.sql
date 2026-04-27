-- Phase 2 migration: additional report-oriented indexes.

ALTER TABLE attendance_sessions
  ADD INDEX idx_attendance_sessions_class_status_closes (class_id, status, closes_at);

ALTER TABLE attendance_records
  ADD INDEX idx_attendance_records_status_checkin (attendance_status, check_in_at),
  ADD INDEX idx_attendance_records_class_checkin (class_id, check_in_at);

ALTER TABLE enrollments
  ADD INDEX idx_enrollments_student_status_class (student_id, enrollment_status, class_id);

ALTER TABLE class_schedules
  ADD INDEX idx_class_schedules_day_start (day_of_week, start_time);

ALTER TABLE audit_logs
  ADD INDEX idx_audit_logs_created (created_at);
