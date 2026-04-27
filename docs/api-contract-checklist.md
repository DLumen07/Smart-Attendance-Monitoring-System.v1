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

## 11. Hybrid Attendance Verification (Phase 4 Execution Checklist)

### Endpoint tasks

- [ ] Extend `POST /instructor/classes/{classId}/sessions` with attendance mode and verification policy fields
- [ ] Add `GET /instructor/sessions/{sessionId}/qr/current` for rotating QR retrieval
- [ ] Extend `POST /student/check-in` with check-in mode and verification context
- [ ] Add `POST /student/remote-sessions/{sessionId}/join`
- [ ] Add `POST /student/remote-sessions/{sessionId}/heartbeat`
- [ ] Add `POST /student/remote-sessions/{sessionId}/prompts/{promptId}/response`
- [ ] Add `GET /instructor/sessions/{sessionId}/verification-events`

### Acceptance criteria

- [ ] Expired or replayed QR token returns `409 QR_TOKEN_EXPIRED`
- [ ] On-site network/proximity policy mismatch returns `403 NETWORK_POLICY_FAILED`
- [ ] Remote participation failure returns `403 PRESENCE_VERIFICATION_FAILED`
- [ ] Prompt timeout returns `409 PROMPT_EXPIRED`
- [ ] Session auto-close enforces late/absent classification by configured thresholds
- [ ] Verification events are append-only and visible to instructor in near real time

Reference: see `docs/api-spec.md` for endpoint catalog and request/response details.
