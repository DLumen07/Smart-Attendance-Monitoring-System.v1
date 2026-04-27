# Phase 1 Architecture and Domain Design

## 1. System Boundary

- Application type: Web application only.
- Deployment target: Local XAMPP machine (capstone defense environment).
- Roles: Admin, Instructor, Student.
- Attendance mode: Hybrid (QR-first with manual instructor fallback).

## 2. Layered Architecture

| Layer | Responsibilities | Key Artifacts |
|---|---|---|
| Client (React + Tailwind) | Role-aware routing, dashboards, forms, check-in UI, reports UI | Route guards, feature modules, API client |
| Service (PHP REST API) | Authentication, RBAC, validation, attendance rules, reporting, audit events | Controllers, services, middleware, repositories |
| Data (MySQL) | Relational persistence, constraints, indexing, reporting joins | Core domain tables, foreign keys, unique constraints |

## 3. Module Boundaries

### Frontend Modules

- `app/routes`: route groups and role guards.
- `features/admin`: user, role, class, and report management views.
- `features/instructor`: session management, live attendance, corrections.
- `features/student`: check-in, personal attendance history, enrollment view.
- `shared`: reusable components such as tables, badges, dialogs, filters.

### Backend Modules

- `Auth`: local login/logout/refresh/me and OAuth callback support.
- `Admin`: users, roles, departments, courses, classes, enrollments.
- `Attendance`: session lifecycle, check-in validation, manual overrides.
- `Reports`: class/student/date-range summaries and export generation.
- `Audit`: append-only logs for sensitive actions.

## 4. Role Capability Matrix

| Capability | Admin | Instructor | Student |
|---|---|---|---|
| Manage users and roles | Yes | No | No |
| Manage departments/courses/classes/schedules | Yes | No | No |
| Manage enrollments | Yes | No | No |
| Open and close attendance sessions | No | Yes (assigned classes only) | No |
| Mark attendance manually | No | Yes (with reason) | No |
| Check in to active session | No | No | Yes |
| View own class attendance history | No | Yes (assigned classes) | Yes (self only) |
| Generate operational attendance reports | Yes | Yes (assigned classes) | No |
| View audit trail | Yes | Limited (own actions only, optional) | No |

## 5. Role-Based Page Map

### Admin Routes

- `/admin/dashboard`
- `/admin/users`
- `/admin/roles`
- `/admin/courses`
- `/admin/classes`
- `/admin/enrollments`
- `/admin/reports`
- `/admin/audit-log`
- `/admin/settings`

### Instructor Routes

- `/instructor/dashboard`
- `/instructor/classes`
- `/instructor/sessions`
- `/instructor/attendance`
- `/instructor/history`
- `/instructor/corrections`

### Student Routes

- `/student/dashboard`
- `/student/check-in`
- `/student/history`
- `/student/classes`
- `/student/profile`

## 6. Attendance Workflow (Session-Centric)

1. Instructor selects an assigned class schedule slot.
1. Instructor opens attendance session with start/end window and policy (grace period, late threshold).
1. System creates session token and QR payload scoped to that session.
1. Student submits check-in request from QR flow within active window.
1. API validates student identity, enrollment, active session state, and duplicate status.
1. API writes attendance record once (idempotent behavior).
1. Instructor may apply manual overrides with mandatory reason logging.
1. Instructor closes session and reviews summary counts (Present, Late, Absent, Excused).

## 7. Authentication and Identity Strategy (MVP)

- Primary path: local credentials (admin-provisioned accounts).
- Optional path: OAuth provider login controlled by feature flag (`ENABLE_OAUTH`).
- Authorization model: RBAC with role checks at API middleware and route guard levels.
- Token model:
  - Access token: short-lived bearer token.
  - Refresh token: rotation-capable token (preferred in HTTP-only cookie).
- Password policy baseline: hashed passwords (Argon2id or bcrypt), no plaintext storage.

## 8. Non-Functional Requirements (Capstone Targets)

| Area | Target |
|---|---|
| API latency | p95 under 300 ms for core attendance endpoints on local deployment |
| Data integrity | No duplicate attendance records for the same student/session |
| Reliability | Recoverable temporary network failure path for check-in retries |
| Security | Parameterized SQL, token expiry, CORS allowlist, immutable audit events |
| Auditability | Sensitive write operations logged with actor and timestamp |

## 9. Security Baseline Controls

- Use parameterized SQL queries only.
- Enforce server-side role checks for all protected endpoints.
- Restrict CORS origin to frontend host (`http://localhost:5000`).
- Enforce session status/time-window checks at API side.
- Require explicit reason for manual attendance edits.
- Store audit events as append-only records.

## 10. Implementation Notes for Phase 2

- Freeze API version prefix to `/api/v1`.
- Build SQL schema around `attendance_sessions` and `attendance_records` as core transaction entities.
- Add report-oriented indexes after constraints are finalized.
