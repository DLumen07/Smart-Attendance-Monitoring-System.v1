# API Specification (Phase 2 Blueprint)

## 1. Base Contract

- Base path: `/api/v1`
- Content type: `application/json`
- Time standard: server-authoritative UTC timestamps in ISO-8601
- Authentication: Bearer access token for protected endpoints
- Authorization: role-based access controls on every protected route

## 2. Standard Response Envelope

### Success

```json
{
  "success": true,
  "message": "Request completed",
  "data": {}
}
```

### Validation Failure

```json
{
  "success": false,
  "message": "Validation failed",
  "code": "VALIDATION_ERROR",
  "errors": {
    "field": ["Error detail"]
  }
}
```

### Authorization or Domain Failure

```json
{
  "success": false,
  "message": "Operation not allowed",
  "code": "FORBIDDEN"
}
```

## 3. Common Error Codes

| Code | HTTP | Meaning |
|---|---|---|
| `UNAUTHENTICATED` | 401 | Missing or invalid auth token |
| `TOKEN_EXPIRED` | 401 | Access token is expired |
| `FORBIDDEN` | 403 | Role does not have access |
| `RESOURCE_NOT_FOUND` | 404 | Entity does not exist |
| `VALIDATION_ERROR` | 422 | Input contract mismatch |
| `DUPLICATE_CHECKIN` | 409 | Student already has attendance for session |
| `SESSION_NOT_ACTIVE` | 409 | Session is closed or outside check-in window |
| `NOT_ENROLLED` | 403 | Student is not enrolled in class |
| `QR_TOKEN_EXPIRED` | 409 | QR token is stale or no longer valid |
| `NETWORK_POLICY_FAILED` | 403 | On-site network/proximity policy failed |
| `PRESENCE_VERIFICATION_FAILED` | 403 | Remote participation verification failed |
| `PROMPT_EXPIRED` | 409 | Remote verification prompt response timed out |
| `CONFLICT` | 409 | Generic conflicting state |
| `INTERNAL_ERROR` | 500 | Unexpected server-side failure |

## 4. Auth Module

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| POST | `/auth/login` | Public | Local credential login |
| POST | `/auth/logout` | Any authenticated | Revoke refresh context |
| POST | `/auth/refresh` | Any authenticated | Rotate access token |
| GET | `/auth/me` | Any authenticated | Get current identity and roles |
| GET | `/auth/oauth/callback` | Public | OAuth provider callback exchange |

### POST /auth/login

Request:

```json
{
  "email": "student@sams.local",
  "password": "Password123!"
}
```

Response data:

```json
{
  "accessToken": "jwt-or-opaque-token",
  "refreshToken": "refresh-token",
  "expiresIn": 900,
  "user": {
    "userId": 3,
    "email": "student@sams.local",
    "firstName": "Sam",
    "lastName": "Student",
    "roles": ["student"]
  }
}
```

## 5. Admin Module

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| GET | `/admin/users` | Admin | Paginated user list |
| POST | `/admin/users` | Admin | Create local user |
| GET | `/admin/users/{userId}` | Admin | User detail |
| PUT | `/admin/users/{userId}` | Admin | Update user profile/status |
| DELETE | `/admin/users/{userId}` | Admin | Soft-delete or deactivate user |
| PUT | `/admin/users/{userId}/roles` | Admin | Replace role assignments |
| GET | `/admin/departments` | Admin | List departments |
| POST | `/admin/departments` | Admin | Create department |
| GET | `/admin/courses` | Admin | List courses |
| POST | `/admin/courses` | Admin | Create course |
| GET | `/admin/classes` | Admin | List classes |
| POST | `/admin/classes` | Admin | Create class |
| POST | `/admin/classes/{classId}/schedules` | Admin | Add schedule slot |
| GET | `/admin/classes/{classId}/enrollments` | Admin | List enrollments |
| POST | `/admin/classes/{classId}/enrollments` | Admin | Enroll student |
| DELETE | `/admin/classes/{classId}/enrollments/{enrollmentId}` | Admin | Remove enrollment |

## 6. Instructor Module

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| GET | `/instructor/classes` | Instructor | Assigned classes |
| GET | `/instructor/classes/{classId}/sessions` | Instructor | Attendance sessions by class |
| POST | `/instructor/classes/{classId}/sessions` | Instructor | Open attendance session |
| GET | `/instructor/sessions/{sessionId}/qr/current` | Instructor | Get currently valid QR payload |
| POST | `/instructor/sessions/{sessionId}/close` | Instructor | Close session |
| GET | `/instructor/sessions/{sessionId}/attendance` | Instructor | Live/session attendance list |
| GET | `/instructor/sessions/{sessionId}/verification-events` | Instructor | Remote/onsite verification event log |
| POST | `/instructor/sessions/{sessionId}/attendance/manual` | Instructor | Manual mark or override with reason |
| POST | `/instructor/sessions/{sessionId}/corrections` | Instructor | Submit correction request |

### POST /instructor/classes/{classId}/sessions

Request:

```json
{
  "scheduleId": 1,
  "attendanceMode": "hybrid",
  "opensAt": "2026-07-12T01:00:00Z",
  "closesAt": "2026-07-12T01:20:00Z",
  "attendanceWindowMinutes": 5,
  "qrRotateSeconds": 30,
  "graceMinutes": 10,
  "lateThresholdMinutes": 20,
  "remoteVerificationPolicy": {
    "minConnectedSeconds": 180,
    "promptIntervalSeconds": 120,
    "maxMissedPrompts": 1
  },
  "onsiteVerificationPolicy": {
    "enforceNetworkMatch": true,
    "enforceGeofence": false,
    "geofenceRadiusMeters": null
  }
}
```

Response data:

```json
{
  "sessionId": 18,
  "sessionCode": "6d14501b-5eaf-455f-b3e6-431d58f6608c",
  "attendanceMode": "hybrid",
  "status": "open",
  "opensAt": "2026-07-12T01:00:00Z",
  "closesAt": "2026-07-12T01:20:00Z",
  "attendanceWindowMinutes": 5,
  "qrRotateSeconds": 30,
  "qrPayload": "opaque-token-or-url",
  "remoteJoinUrl": "https://sams.local/remote-join/6d14501b-5eaf-455f-b3e6-431d58f6608c"
}
```

### GET /instructor/sessions/{sessionId}/qr/current

Response data:

```json
{
  "sessionId": 18,
  "qrPayload": "opaque-token-or-url",
  "issuedAt": "2026-07-12T01:04:00Z",
  "expiresAt": "2026-07-12T01:04:30Z"
}
```

## 7. Student Module

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| GET | `/student/classes` | Student | Enrolled classes |
| GET | `/student/attendance` | Student | Personal attendance history |
| POST | `/student/check-in` | Student | Check in to active session |
| POST | `/student/remote-sessions/{sessionId}/join` | Student | Join active remote verification flow |
| POST | `/student/remote-sessions/{sessionId}/heartbeat` | Student | Send remote presence heartbeat |
| POST | `/student/remote-sessions/{sessionId}/prompts/{promptId}/response` | Student | Submit verification prompt response |

### POST /student/check-in

Request:

```json
{
  "sessionCode": "6d14501b-5eaf-455f-b3e6-431d58f6608c",
  "checkInMode": "onsite_qr",
  "qrToken": "scan-derived-token",
  "verificationContext": {
    "networkFingerprint": "campus-wifi-fp-01",
    "location": {
      "lat": 14.5995,
      "lng": 120.9842,
      "accuracyMeters": 35
    }
  }
}
```

Response data:

```json
{
  "attendanceRecordId": 77,
  "sessionId": 18,
  "status": "present",
  "recordedAt": "2026-07-12T01:03:25Z"
}
```

Domain failures:
- Duplicate check-in -> `409 DUPLICATE_CHECKIN`
- Session closed/invalid window -> `409 SESSION_NOT_ACTIVE`
- Student not enrolled -> `403 NOT_ENROLLED`
- QR token stale -> `409 QR_TOKEN_EXPIRED`
- On-site policy mismatch -> `403 NETWORK_POLICY_FAILED`
- Remote verification failed -> `403 PRESENCE_VERIFICATION_FAILED`

## 8. Reports Module

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| GET | `/reports/classes/{classId}/summary` | Admin, Instructor | Class attendance summary |
| GET | `/reports/students/{studentId}/summary` | Admin, Instructor, Student(self) | Student attendance summary |
| GET | `/reports/attendance` | Admin, Instructor | Date-range records |
| GET | `/reports/attendance/export` | Admin, Instructor | Export CSV or XLSX |

### GET /reports/attendance/export

Query parameters:
- `format`: `csv` or `xlsx`
- `classId` (optional)
- `startDate` (required)
- `endDate` (required)

Response:
- File stream with content type based on `format`
- `400 VALIDATION_ERROR` when format/date filters are invalid

## 9. Audit Module

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| GET | `/audit/logs` | Admin | Read append-only audit events |
| POST | `/audit/events` | Internal service only | Persist sensitive action events |

Audit event minimum fields:
- actorUserId
- action
- entityType
- entityId
- routePath
- metadata
- createdAt

## 10. Pagination and Filtering Contract

For list endpoints, use:
- `page` (default 1)
- `pageSize` (default 20, max 100)
- `sortBy` and `sortOrder` (`asc` or `desc`)

Paginated response data shape:

```json
{
  "items": [],
  "page": 1,
  "pageSize": 20,
  "totalItems": 120,
  "totalPages": 6
}
```

## 11. Security and Validation Conventions

- Parameterized SQL only in repository/data access layer.
- CORS allowlist includes frontend origin only (`http://localhost:5000`).
- Access tokens are short-lived and refresh tokens are rotated.
- Server clock is the source of truth for attendance timestamps.
- Manual attendance modifications require a non-empty reason.
- Attendance insert flow must be idempotent by `(session_id, enrollment_id)` uniqueness.

## 12. Phase 4 Hybrid Attendance Endpoint Tasks and Acceptance Criteria

### Task 1: Session bootstrap and policy lock

Endpoints:
- `POST /instructor/classes/{classId}/sessions`

Acceptance criteria:
- Session is created with immutable verification policy snapshot for that run.
- Response contains session code, QR rotation interval, and remote join URL.
- Invalid policy combinations return `422 VALIDATION_ERROR`.

### Task 2: Dynamic QR issuance and validation

Endpoints:
- `GET /instructor/sessions/{sessionId}/qr/current`
- `POST /student/check-in`

Acceptance criteria:
- QR payload expires at configured rotation interval.
- Replayed or expired QR payload returns `409 QR_TOKEN_EXPIRED`.
- Successful on-site check-in is idempotent per session+enrollment.

### Task 3: Remote participation verification

Endpoints:
- `POST /student/remote-sessions/{sessionId}/join`
- `POST /student/remote-sessions/{sessionId}/heartbeat`
- `POST /student/remote-sessions/{sessionId}/prompts/{promptId}/response`

Acceptance criteria:
- Student must satisfy minimum connected duration before final status becomes `present`.
- Missed prompt threshold transitions status to `late` or `absent` by policy.
- Prompt timeout returns `409 PROMPT_EXPIRED` and is logged as verification failure event.

### Task 4: Session close and classification

Endpoints:
- `POST /instructor/sessions/{sessionId}/close`
- `GET /instructor/sessions/{sessionId}/attendance`

Acceptance criteria:
- Session auto-closes when attendance window ends even without manual action.
- Students not checked in are classified according to policy (`late`/`absent`).
- Manual close produces deterministic final counts for present/late/absent/excused.

### Task 5: Verification audit visibility

Endpoints:
- `GET /instructor/sessions/{sessionId}/verification-events`

Acceptance criteria:
- Instructor can view timestamped verification events (join, heartbeat, prompt outcome, policy failure).
- Events are append-only and linked to actor/session identifiers.
- Dashboard can poll this endpoint for near real-time monitoring without duplicate event creation.
