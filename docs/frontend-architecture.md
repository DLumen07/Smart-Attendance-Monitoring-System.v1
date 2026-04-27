# Frontend Architecture (Phase 3)

## 1. Scope Delivered

Phase 3 delivers frontend architecture scaffolding for:
- role-based route groups
- protected navigation and unauthorized state handling
- dashboard shells by role
- reusable attendance UI components
- centralized API client and auth token handling

## 2. React Application Structure

```text
frontend/src/
  app/
    App.jsx
    components/
      AppShell.jsx
    context/
      AuthContext.jsx
    pages/
      LoginPage.jsx
      AccessDeniedPage.jsx
      NotFoundPage.jsx
      RolePlaceholderPage.jsx
    routes/
      AppRoutes.jsx
      ProtectedRoute.jsx
      adminRoutes.jsx
      instructorRoutes.jsx
      studentRoutes.jsx
    services/
      apiClient.js
      authService.js
      tokenStore.js
  features/
    admin/
      AdminDashboardPage.jsx
    instructor/
      InstructorDashboardPage.jsx
    student/
      StudentDashboardPage.jsx
    shared/
      components/
      utils/
```

## 3. Routing and RBAC Strategy

- Route maps are separated by role for maintainability.
- `ProtectedRoute` enforces authentication and role checks.
- Unauthorized users are redirected to `/access-denied`.
- Unauthenticated users are redirected to `/login`.
- Root path redirects to role landing route based on role priority:
  - admin
  - instructor
  - student

## 4. Auth and API Client Design

- `AuthContext` is the single source of auth state for UI routes.
- Token and user session are persisted in local storage for continuity.
- `apiClient` injects bearer access tokens automatically.
- API base URL is environment-driven through `VITE_API_BASE_URL` with fallback:
  - `http://localhost/SAMS/backend/public/index.php/api/v1`
- Demo role entry is available until backend auth endpoints are fully implemented.

## 5. Dashboard Blueprints

### Admin Dashboard

- KPI cards for user count, active classes, attendance rate, and open sessions.
- Date-range filter for reporting views.
- Attendance snapshot table and CSV/XLSX export controls.

### Instructor Dashboard

- Active session QR block with check-in deadline visibility.
- Manual attendance override form with required reason validation.
- Session attendance table and export controls.

### Student Dashboard

- Attendance percentage and daily class summary KPIs.
- Active check-in window panel.
- Personal attendance history table with date filtering.

## 6. Reusable UI Components

- `KpiCard`
- `StatusBadge`
- `AttendanceTable`
- `DateRangeFilter`
- `ExportControls`
- `QRSessionCard`

## 7. UX Safeguards Implemented

- Check-in window and deadline indicators are visible in dashboard cards.
- Manual attendance updates require reason text.
- Unauthorized route access is explicitly handled via dedicated access-denied page.

## 8. Integration Notes for Phase 4

- Replace alert-based actions with API service calls.
- Bind dashboard widgets to live endpoints in `docs/api-spec.md`.
- Add API error boundary and retry states for production-ready UX.
