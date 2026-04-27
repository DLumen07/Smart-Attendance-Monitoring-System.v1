# ERD and Schema Blueprint (Phase 2)

This document now reflects the implemented SQL blueprint in:
- `database/migrations/001_create_core_schema.sql`
- `database/migrations/002_add_reporting_indexes.sql`

## 1. Core Entities

| Entity | Primary Key | Key Constraints |
|---|---|---|
| users | user_id | unique email |
| roles | role_id | unique role_key |
| user_roles | user_role_id | unique (user_id, role_id) |
| departments | department_id | unique department_code |
| courses | course_id | unique (department_id, course_code) |
| classes | class_id | unique (course_id, term_code, section_code) |
| class_schedules | schedule_id | unique (class_id, day_of_week, start_time, end_time) |
| enrollments | enrollment_id | unique (class_id, student_id) |
| attendance_sessions | session_id | unique session_code |
| attendance_records | attendance_record_id | unique (session_id, enrollment_id) |
| audit_logs | audit_id | append-only log table |
| oauth_accounts | oauth_account_id | unique (provider, provider_user_id), unique (user_id, provider) |

## 2. Relationship Model

- `users` <-> `roles` via `user_roles`.
- `departments` -> `courses` -> `classes`.
- `classes` -> `class_schedules` and `enrollments`.
- `class_schedules` (optional source) -> `attendance_sessions`.
- `attendance_sessions` + `enrollments` -> `attendance_records`.
- `users` -> `audit_logs` as actor.
- `users` -> `oauth_accounts` for external identity link.

## 3. Integrity Enforcement in SQL

- Duplicate attendance prevention:
  - `UNIQUE (session_id, enrollment_id)` on `attendance_records`.
- Enrollment requirement for attendance:
  - `attendance_records.enrollment_id` must reference an existing enrollment.
- Session/class consistency:
  - Composite FK `(session_id, class_id)` to `attendance_sessions`.
  - Composite FK `(enrollment_id, class_id)` to `enrollments`.
- Manual edit accountability:
  - `CHECK (check_in_method <> 'manual' OR manual_reason IS NOT NULL)`.

## 4. Attendance Status Domain

`attendance_status` enum values:
- `present`
- `late`
- `absent`
- `excused`

Status policy is still controlled by service layer rules with server-time authority.

## 5. Reporting Indexes

Implemented indexes support filtering by:
- class and time window
- session status and close window
- student and enrollment status
- attendance status and check-in time
- audit action/entity/actor timelines

## 6. Mermaid Diagram

```mermaid
erDiagram
  USERS ||--o{ USER_ROLES : has
  ROLES ||--o{ USER_ROLES : assigned
  DEPARTMENTS ||--o{ COURSES : owns
  COURSES ||--o{ CLASSES : offered_as
  CLASSES ||--o{ CLASS_SCHEDULES : scheduled_by
  CLASSES ||--o{ ENROLLMENTS : has
  USERS ||--o{ ENROLLMENTS : enrolls
  CLASS_SCHEDULES ||--o{ ATTENDANCE_SESSIONS : opens
  ATTENDANCE_SESSIONS ||--o{ ATTENDANCE_RECORDS : captures
  USERS ||--o{ ATTENDANCE_RECORDS : receives
  USERS ||--o{ AUDIT_LOGS : acts_in
  USERS ||--o{ OAUTH_ACCOUNTS : links
```
