# Smart Attendance Monitoring System (SAMS)

SAMS is a role-based web application for campus attendance management with three user roles:
- Admin
- Instructor
- Student

The MVP follows an API-first approach with a React + Tailwind frontend and a PHP + MySQL backend running on local XAMPP for capstone defense.

## Runtime Contract

- Frontend development server: `http://localhost:5000`
- Backend API base: `http://localhost/SAMS/backend/public/index.php/api/v1`
- Health endpoint: `GET http://localhost/SAMS/backend/public/index.php/api/v1/health`

## Repository Structure

```text
SAMS/
  README.md
  docs/
    architecture.md
    erd.md
    api-spec.md
    frontend-architecture.md
    api-contract-checklist.md
  frontend/
    package.json
    src/
      app/
        routes/
      features/
  backend/
    public/
      index.php
    config/
      app.php
      database.php
    src/
      Middleware/
      Modules/
        Attendance/
        Reports/
  database/
    migrations/
      001_create_core_schema.sql
      002_add_reporting_indexes.sql
    seeds/
      001_baseline_seed.sql
```

## Phase Tracker

| Phase | Scope | Status | Updated |
|---|---|---|---|
| Phase 0 | Project framing and environment baseline | Completed | 2026-04-27 |
| Phase 1 | Target architecture and domain design | Completed | 2026-04-27 |
| Phase 2 | Data and API blueprint | Completed | 2026-04-27 |
| Phase 3 | Frontend architecture plan | Completed | 2026-04-27 |
| Phase 4 | Backend implementation and hybrid attendance APIs | Completed | 2026-04-27 |
| Phase 5 | Security, quality, and verification | Pending | - |
| Phase 6 | Delivery sequencing and milestones | Pending | - |
| Phase 7 | Scope boundaries and deferred items | Pending | - |

## Phase 1 Completion Summary

- Defined layered architecture boundaries for client, service, and data layers.
- Finalized role capabilities and role-based page map.
- Locked attendance workflow around attendance sessions (open -> QR/manual check-in -> close).
- Defined hybrid attendance mode: QR-first with instructor manual fallback.
- Set authentication strategy: local accounts + optional OAuth under feature flag.
- Documented baseline non-functional requirements and security controls.

See detailed phase output in:
- `docs/architecture.md`
- `docs/erd.md`
- `docs/api-contract-checklist.md`

## Phase 2 Completion Summary

- Added physical MySQL schema migration for core tables, constraints, and attendance integrity rules.
- Added report-oriented indexes for class, session date, student, and status query patterns.
- Added baseline seed data for roles, users, role mapping, and sample academic entities.
- Expanded API contract into a detailed module-level specification with standardized response and error models.
- Aligned backend config defaults to API prefix, CORS allowlist, token TTLs, and attendance policy defaults.

See detailed phase output in:
- `database/migrations/001_create_core_schema.sql`
- `database/migrations/002_add_reporting_indexes.sql`
- `database/seeds/001_baseline_seed.sql`
- `docs/api-spec.md`
- `docs/api-contract-checklist.md`

## Phase 3 Completion Summary

- Implemented React application runtime with Vite + Tailwind entry files.
- Implemented centralized auth/session management and token-aware API client scaffolding.
- Implemented role-based route groups with protected route guards and access-denied state.
- Implemented role dashboard shells for Admin, Instructor, and Student.
- Added reusable attendance UI building blocks (table, status badges, date filters, export controls, QR session card).
- Refined the frontend UI to a professional, modern dashboard style across login, shell, KPI cards, filters, and attendance tables.
- Added frontend architecture documentation for implementation handoff.

See detailed phase output in:
- `docs/frontend-architecture.md`
- `frontend/src/app/routes/AppRoutes.jsx`
- `frontend/src/app/context/AuthContext.jsx`
- `frontend/src/app/services/apiClient.js`
- `frontend/src/features/admin/AdminDashboardPage.jsx`
- `frontend/src/features/instructor/InstructorDashboardPage.jsx`
- `frontend/src/features/student/StudentDashboardPage.jsx`

## Phase 4 Completion Summary

- Implemented backend API runtime bootstrap with routing, CORS handling, request parsing, and standardized API response envelopes.
- Implemented token-based authentication service (`/auth/login`, `/auth/me`) with role enforcement for instructor and student endpoints.
- Added Phase 4 hybrid attendance database migration for session policy snapshots, remote presence tracking, prompts, and verification events.
- Implemented instructor attendance endpoints for session creation, dynamic QR retrieval, session close, attendance summary, and verification-event monitoring.
- Implemented student endpoints for QR check-in, remote join, heartbeat tracking, and prompt response verification.
- Implemented session auto-close behavior and deterministic late/absent classification at close time.
- Validated the full Phase 4 flow through live local smoke tests (health, login, open session, QR check-in, remote checks, prompt response, close, summary).
- Wired frontend live pages to Phase 4 APIs for instructor session operations and student check-in/remote verification flows.
- Wired Admin dashboard KPIs and attendance table to live backend reports endpoints with date-range filtering and export actions.

See detailed phase output in:
- `database/migrations/003_add_phase4_hybrid_attendance.sql`
- `backend/public/index.php`
- `backend/src/Support/ApiException.php`
- `backend/src/Support/ApiResponder.php`
- `backend/src/Support/Request.php`
- `backend/src/Support/Database.php`
- `backend/src/Support/AuthService.php`
- `backend/src/Modules/Attendance/AttendanceService.php`
- `frontend/src/features/shared/services/attendanceService.js`
- `frontend/src/features/shared/services/reportsService.js`
- `backend/src/Modules/Reports/ReportsService.php`
- `frontend/src/features/instructor/InstructorSessionsPage.jsx`
- `frontend/src/features/student/StudentCheckInPage.jsx`
- `frontend/src/features/admin/AdminDashboardPage.jsx`
- `frontend/src/app/routes/instructorRoutes.jsx`
- `frontend/src/app/routes/studentRoutes.jsx`

## Quick Start (Phase 2 Blueprint)

1. Start Apache and MySQL in XAMPP.
1. Create or select database `sams`.
1. Apply migrations:

```bash
mysql -u root sams < database/migrations/001_create_core_schema.sql
mysql -u root sams < database/migrations/002_add_reporting_indexes.sql
mysql -u root sams < database/migrations/003_add_phase4_hybrid_attendance.sql
```

1. Apply baseline seed:

```bash
mysql -u root sams < database/seeds/001_baseline_seed.sql
```

1. Check API health endpoint.
1. Start frontend:

```bash
cd frontend
npm install
npm run dev
```

## Known Current Limits

- SQL schema, API contracts, and frontend architecture scaffolding are complete.
- Backend endpoint/controller implementation is still pending and planned for Phase 4.
- Dashboard actions currently use scaffold behavior and must be wired to live APIs.
- OAuth path is feature-flagged and provider integration is planned for a later milestone.
