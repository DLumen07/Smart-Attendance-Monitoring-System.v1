# API Contract Checklist (Phase 2)

This checklist tracks API contract design completeness. Endpoint implementation is still pending.

## 1. Versioning and Base Path

- [x] Use versioned prefix: `/api/v1`
- [x] Keep backward-compatible evolution policy for minor changes
- [x] Define deprecation workflow for future endpoint versions

## 2. Response Envelope

### Success Envelope

```json
{
  "success": true,
  "message": "Request completed",
  "data": {}
}
```

### Error Envelope

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "field": ["Error message"]
  },
  "code": "VALIDATION_ERROR"
}
```

## 3. Auth Module Checklist

- [x] `POST /auth/login`
- [x] `POST /auth/logout`
- [x] `POST /auth/refresh`
- [x] `GET /auth/me`
- [x] `GET /auth/oauth/callback`

## 4. Admin Module Checklist

- [x] Users CRUD
- [x] Roles assignment
- [x] Departments/Courses/Classes CRUD
- [x] Enrollments management

## 5. Instructor Module Checklist

- [x] List assigned classes
- [x] Open attendance session
- [x] Close attendance session
- [x] Manual attendance marking with reason
- [x] Correction request submission

## 6. Student Module Checklist

- [x] Submit check-in
- [x] Get personal attendance history
- [x] List enrolled classes

## 7. Reports Module Checklist

- [x] Class summary report
- [x] Student summary report
- [x] Date-range report
- [x] CSV export
- [x] Excel export

## 8. Audit Module Checklist

- [x] Append-only event creation on sensitive operations
- [x] Role-restricted audit log retrieval

## 9. Validation and Error Conventions

- [x] Standardized `code` values for major error classes
- [x] Field-level validation errors under `errors`
- [x] Authorization failures return consistent shape and HTTP status
- [x] Enumerate full error code catalog

## 10. Security Controls in Contract

- [x] Require bearer token for protected endpoints
- [x] Enforce RBAC checks in middleware
- [x] Restrict CORS to frontend origin
- [x] Block duplicate student check-in per session
- [x] Require active session window for check-in

Reference: see `docs/api-spec.md` for endpoint catalog and request/response details.
