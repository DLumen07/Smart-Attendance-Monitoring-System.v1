# Routes Module (Phase 3)

Implemented route architecture:
- `AppRoutes.jsx`: top-level router composition
- `ProtectedRoute.jsx`: auth and role guard middleware for UI routes
- `adminRoutes.jsx`: Admin route map and navigation labels
- `instructorRoutes.jsx`: Instructor route map and navigation labels
- `studentRoutes.jsx`: Student route map and navigation labels

Role access behavior:
- Unauthenticated users are redirected to `/login`
- Unauthorized role access redirects to `/access-denied`
