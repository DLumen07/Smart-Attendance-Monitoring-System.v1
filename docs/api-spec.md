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
| POST | `/instructor/sessions/{sessionId}/close` | Instructor | Close session |
| GET | `/instructor/sessions/{sessionId}/attendance` | Instructor | Live/session attendance list |
| POST | `/instructor/sessions/{sessionId}/attendance/manual` | Instructor | Manual mark or override with reason |
| POST | `/instructor/sessions/{sessionId}/corrections` | Instructor | Submit correction request |

### POST /instructor/classes/{classId}/sessions

Request:

```json
{
  "scheduleId": 1,
  "opensAt": "2026-07-12T01:00:00Z",
  "closesAt": "2026-07-12T01:20:00Z",
  "graceMinutes": 10,
  "lateThresholdMinutes": 20
}
```

Response data:

```json
{
  "sessionId": 18,
  "sessionCode": "6d14501b-5eaf-455f-b3e6-431d58f6608c",
  "status": "open",
  "opensAt": "2026-07-12T01:00:00Z",
  "closesAt": "2026-07-12T01:20:00Z",
  "qrPayload": "opaque-token-or-url"
}
```

## 7. Student Module

| Method | Endpoint | Roles | Description |
|---|---|---|---|
| GET | `/student/classes` | Student | Enrolled classes |
| GET | `/student/attendance` | Student | Personal attendance history |
| POST | `/student/check-in` | Student | Check in to active session |

### POST /student/check-in

Request:

```json
{
  "sessionCode": "6d14501b-5eaf-455f-b3e6-431d58f6608c",
  "qrToken": "scan-derived-token"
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
