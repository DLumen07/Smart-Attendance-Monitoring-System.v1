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

## 11. Proposed Approach: Hybrid QR Code Attendance with Remote Verification (Planned)

### Objective

Implement a hybrid attendance strategy that keeps in-person check-in fast while improving trust and participation validation for remote classes.

### Instructor Workflow (One-Step Start)

1. Instructor clicks `Start Class`.
1. System creates a unique active attendance session and starts the attendance window (default: 5 minutes, configurable).
1. System generates a time-sensitive QR token/payload for the session and displays it in the instructor dashboard.
1. Session transitions automatically after timeout to support status classification (`present`, `late`, `absent`).

### Face-to-Face Verification Path

1. Student scans the active QR code using mobile device.
1. Student submits check-in token to the API.
1. System validates:
  - authenticated identity,
  - class enrollment,
  - active session window,
  - duplicate prevention,
  - optional location/network policy checks.
1. To reduce proxy check-in risk, QR payloads should rotate periodically during active session.
1. Optional hardening controls for on-site validation:
  - same Wi-Fi/BSSID policy,
  - coarse geofence proximity check,
  - device binding/rate-limit controls.

### Remote Verification Path

1. Student joins using secure session link or session code.
1. Check-in is accepted only after remote verification conditions are met (policy configurable per class/session), such as:
  - minimum connected duration,
  - prompt/challenge response,
  - periodic presence confirmation checks.
1. Verification events are logged for audit and instructor review.

### Attendance Window and Live Monitoring

1. Attendance window closes automatically at configured end time.
1. System classifies records and applies policy thresholds for `late` and `absent` states.
1. Instructor dashboard shows real-time counters and list state updates for `present`, `late`, and `absent`.

### Delivery Plan (Incremental)

1. MVP: one-step `Start Class`, static session QR, server-side session/enrollment/duplicate validation, auto-close window.
1. Phase 2 hardening: rotating QR tokens + anti-replay + rate limits.
1. Phase 3 remote assurance: minimum session dwell + interactive prompt checks.
1. Phase 4 contextual controls: network/geofence checks with privacy-compliant configuration and fallback logic.

### Feasibility Notes

- This approach is feasible in the current SAMS architecture and can be implemented incrementally without breaking existing role-based flow.
- Network/geofence checks should be treated as policy options (not mandatory globally) due to device permissions, VPN/proxy behavior, and privacy/legal constraints.
- Remote verification should prioritize low-friction checks first, then add stricter controls per institution policy.
