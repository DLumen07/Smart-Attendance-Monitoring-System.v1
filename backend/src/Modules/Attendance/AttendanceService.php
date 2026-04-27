<?php

declare(strict_types=1);

final class AttendanceService
{
    private PDO $pdo;

    /** @var array<string, mixed> */
    private array $appConfig;

    /**
     * @param array<string, mixed> $appConfig
     */
    public function __construct(PDO $pdo, array $appConfig)
    {
        $this->pdo = $pdo;
        $this->appConfig = $appConfig;
    }

    public function autoCloseExpiredSessions(): void
    {
        $stmt = $this->pdo->query(
            "SELECT session_id
             FROM attendance_sessions
             WHERE status = 'open'
               AND closes_at <= UTC_TIMESTAMP()"
        );

        while (($row = $stmt->fetch()) !== false) {
            if (!is_array($row)) {
                continue;
            }

            $sessionId = (int) ($row['session_id'] ?? 0);
            if ($sessionId <= 0) {
                continue;
            }

            $this->closeSessionInternal($sessionId, null, true);
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function openSession(int $instructorId, int $classId, array $payload): array
    {
        $class = $this->findInstructorClass($classId, $instructorId);
        if ($class === null) {
            throw new ApiException(403, 'Class is not assigned to this instructor', 'FORBIDDEN');
        }

        $existingStmt = $this->pdo->prepare(
            "SELECT session_id
             FROM attendance_sessions
             WHERE class_id = :classId
               AND status = 'open'
             LIMIT 1"
        );
        $existingStmt->execute(['classId' => $classId]);
        $existing = $existingStmt->fetch();
        if (is_array($existing)) {
            throw new ApiException(409, 'Class already has an open session', 'CONFLICT');
        }

        $scheduleId = isset($payload['scheduleId']) ? (int) $payload['scheduleId'] : null;
        if ($scheduleId !== null && $scheduleId > 0) {
            $scheduleStmt = $this->pdo->prepare(
                'SELECT schedule_id FROM class_schedules WHERE schedule_id = :scheduleId AND class_id = :classId LIMIT 1'
            );
            $scheduleStmt->execute([
                'scheduleId' => $scheduleId,
                'classId' => $classId,
            ]);
            if (!is_array($scheduleStmt->fetch())) {
                throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                    'scheduleId' => ['Schedule does not belong to class.'],
                ]);
            }
        }

        $attendanceMode = (string) ($payload['attendanceMode'] ?? 'hybrid');
        if (!in_array($attendanceMode, ['onsite_qr', 'remote', 'hybrid'], true)) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'attendanceMode' => ['attendanceMode must be one of onsite_qr, remote, hybrid.'],
            ]);
        }

        $attendanceWindowMinutes = isset($payload['attendanceWindowMinutes'])
            ? (int) $payload['attendanceWindowMinutes']
            : 5;
        if ($attendanceWindowMinutes < 1 || $attendanceWindowMinutes > 180) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'attendanceWindowMinutes' => ['attendanceWindowMinutes must be between 1 and 180.'],
            ]);
        }

        $opensAt = isset($payload['opensAt']) ? $this->parseDateTime((string) $payload['opensAt']) : new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $closesAt = isset($payload['closesAt'])
            ? $this->parseDateTime((string) $payload['closesAt'])
            : $opensAt->add(new DateInterval('PT' . $attendanceWindowMinutes . 'M'));

        if ($closesAt <= $opensAt) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'closesAt' => ['closesAt must be later than opensAt.'],
            ]);
        }

        $graceMinutes = isset($payload['graceMinutes'])
            ? (int) $payload['graceMinutes']
            : (int) ($class['attendance_grace_minutes'] ?? 10);
        $lateThresholdMinutes = isset($payload['lateThresholdMinutes'])
            ? (int) $payload['lateThresholdMinutes']
            : (int) ($class['late_threshold_minutes'] ?? 20);

        if ($graceMinutes < 0 || $graceMinutes > 120) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'graceMinutes' => ['graceMinutes must be between 0 and 120.'],
            ]);
        }

        if ($lateThresholdMinutes < 0 || $lateThresholdMinutes > 360) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'lateThresholdMinutes' => ['lateThresholdMinutes must be between 0 and 360.'],
            ]);
        }

        $qrRotateSeconds = isset($payload['qrRotateSeconds']) ? (int) $payload['qrRotateSeconds'] : 30;
        if ($qrRotateSeconds < 10 || $qrRotateSeconds > 600) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'qrRotateSeconds' => ['qrRotateSeconds must be between 10 and 600.'],
            ]);
        }

        $remotePolicyInput = isset($payload['remoteVerificationPolicy']) && is_array($payload['remoteVerificationPolicy'])
            ? $payload['remoteVerificationPolicy']
            : [];
        $onsitePolicyInput = isset($payload['onsiteVerificationPolicy']) && is_array($payload['onsiteVerificationPolicy'])
            ? $payload['onsiteVerificationPolicy']
            : [];

        $remotePolicy = $this->normalizeRemotePolicy($remotePolicyInput);
        $onsitePolicy = $this->normalizeOnsitePolicy($onsitePolicyInput);

        $sessionCode = $this->uuidV4();
        $remoteJoinCode = $this->uuidV4();
        $qrSeed = bin2hex(random_bytes(32));

        $policySnapshot = [
            'remoteVerificationPolicy' => $remotePolicy,
            'onsiteVerificationPolicy' => $onsitePolicy,
        ];

        $stmt = $this->pdo->prepare(
            "INSERT INTO attendance_sessions (
                class_id,
                schedule_id,
                instructor_id,
                session_code,
                attendance_mode,
                remote_join_code,
                qr_nonce_hash,
                status,
                opens_at,
                closes_at,
                attendance_window_minutes,
                qr_rotate_seconds,
                grace_minutes,
                late_threshold_minutes,
                opened_by,
                policy_snapshot_json,
                notes
            ) VALUES (
                :classId,
                :scheduleId,
                :instructorId,
                :sessionCode,
                :attendanceMode,
                :remoteJoinCode,
                :qrSeed,
                'open',
                :opensAt,
                :closesAt,
                :attendanceWindowMinutes,
                :qrRotateSeconds,
                :graceMinutes,
                :lateThresholdMinutes,
                :openedBy,
                :policySnapshot,
                :notes
            )"
        );

        $stmt->execute([
            'classId' => $classId,
            'scheduleId' => $scheduleId,
            'instructorId' => $instructorId,
            'sessionCode' => $sessionCode,
            'attendanceMode' => $attendanceMode,
            'remoteJoinCode' => $remoteJoinCode,
            'qrSeed' => $qrSeed,
            'opensAt' => $opensAt->format('Y-m-d H:i:s'),
            'closesAt' => $closesAt->format('Y-m-d H:i:s'),
            'attendanceWindowMinutes' => $attendanceWindowMinutes,
            'qrRotateSeconds' => $qrRotateSeconds,
            'graceMinutes' => $graceMinutes,
            'lateThresholdMinutes' => $lateThresholdMinutes,
            'openedBy' => $instructorId,
            'policySnapshot' => json_encode($policySnapshot, JSON_UNESCAPED_SLASHES),
            'notes' => isset($payload['notes']) ? (string) $payload['notes'] : null,
        ]);

        $sessionId = (int) $this->pdo->lastInsertId();
        $qr = $this->buildCurrentQrPayload($sessionCode, $qrSeed, $qrRotateSeconds);
        $frontendOrigin = (string) ($this->appConfig['frontend_origin'] ?? 'http://localhost:5000');

        return [
            'sessionId' => $sessionId,
            'sessionCode' => $sessionCode,
            'attendanceMode' => $attendanceMode,
            'status' => 'open',
            'opensAt' => $opensAt->format(DateTimeInterface::ATOM),
            'closesAt' => $closesAt->format(DateTimeInterface::ATOM),
            'attendanceWindowMinutes' => $attendanceWindowMinutes,
            'qrRotateSeconds' => $qrRotateSeconds,
            'qrPayload' => $qr['qrPayload'],
            'remoteJoinUrl' => rtrim($frontendOrigin, '/') . '/remote-join/' . $remoteJoinCode,
            'remoteVerificationPolicy' => $remotePolicy,
            'onsiteVerificationPolicy' => $onsitePolicy,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCurrentQr(int $instructorId, int $sessionId): array
    {
        $session = $this->findInstructorSession($sessionId, $instructorId);
        if ($session === null) {
            throw new ApiException(404, 'Session not found', 'RESOURCE_NOT_FOUND');
        }

        if ((string) $session['status'] !== 'open') {
            throw new ApiException(409, 'Session is not active', 'SESSION_NOT_ACTIVE');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $closesAt = new DateTimeImmutable((string) $session['closes_at'], new DateTimeZone('UTC'));
        if ($now > $closesAt) {
            throw new ApiException(409, 'Session is not active', 'SESSION_NOT_ACTIVE');
        }

        $qrRotateSeconds = (int) $session['qr_rotate_seconds'];
        $payload = $this->buildCurrentQrPayload(
            (string) $session['session_code'],
            (string) $session['qr_nonce_hash'],
            $qrRotateSeconds
        );

        return [
            'sessionId' => (int) $session['session_id'],
            'sessionCode' => (string) $session['session_code'],
            'qrPayload' => $payload['qrPayload'],
            'issuedAt' => $payload['issuedAt'],
            'expiresAt' => $payload['expiresAt'],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function closeSession(int $instructorId, int $sessionId, array $payload = []): array
    {
        $session = $this->findInstructorSession($sessionId, $instructorId);
        if ($session === null) {
            throw new ApiException(404, 'Session not found', 'RESOURCE_NOT_FOUND');
        }

        if ((string) $session['status'] !== 'open') {
            return $this->getSessionAttendance($instructorId, $sessionId);
        }

        $this->closeSessionInternal($sessionId, $instructorId, false, isset($payload['notes']) ? (string) $payload['notes'] : null);

        return $this->getSessionAttendance($instructorId, $sessionId);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSessionAttendance(int $instructorId, int $sessionId): array
    {
        $session = $this->findInstructorSession($sessionId, $instructorId);
        if ($session === null) {
            throw new ApiException(404, 'Session not found', 'RESOURCE_NOT_FOUND');
        }

        $rowsStmt = $this->pdo->prepare(
            "SELECT
                ar.attendance_record_id,
                ar.enrollment_id,
                ar.attendance_status,
                ar.check_in_method,
                ar.check_in_at,
                u.user_id AS student_id,
                u.first_name,
                u.last_name,
                u.email
             FROM attendance_records ar
             INNER JOIN enrollments e ON e.enrollment_id = ar.enrollment_id
             INNER JOIN users u ON u.user_id = e.student_id
             WHERE ar.session_id = :sessionId
             ORDER BY u.last_name, u.first_name"
        );
        $rowsStmt->execute(['sessionId' => $sessionId]);

        $items = [];
        while (($row = $rowsStmt->fetch()) !== false) {
            if (!is_array($row)) {
                continue;
            }

            $items[] = [
                'attendanceRecordId' => (int) $row['attendance_record_id'],
                'enrollmentId' => (int) $row['enrollment_id'],
                'studentId' => (int) $row['student_id'],
                'student' => trim((string) $row['first_name'] . ' ' . (string) $row['last_name']),
                'studentEmail' => (string) $row['email'],
                'status' => (string) $row['attendance_status'],
                'checkInMethod' => (string) $row['check_in_method'],
                'checkInAt' => $this->formatDateTimeNullable($row['check_in_at']),
            ];
        }

        $summary = $this->fetchSessionSummary($sessionId);

        return [
            'session' => [
                'sessionId' => (int) $session['session_id'],
                'sessionCode' => (string) $session['session_code'],
                'status' => (string) $session['status'],
                'attendanceMode' => (string) $session['attendance_mode'],
                'opensAt' => $this->formatDateTime((string) $session['opens_at']),
                'closesAt' => $this->formatDateTime((string) $session['closes_at']),
                'closedAt' => $this->formatDateTimeNullable($session['closed_at']),
            ],
            'summary' => $summary,
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getVerificationEvents(int $instructorId, int $sessionId): array
    {
        $session = $this->findInstructorSession($sessionId, $instructorId);
        if ($session === null) {
            throw new ApiException(404, 'Session not found', 'RESOURCE_NOT_FOUND');
        }

        $stmt = $this->pdo->prepare(
            "SELECT
                verification_event_id,
                session_id,
                enrollment_id,
                student_id,
                event_type,
                outcome,
                prompt_id,
                details_json,
                created_at
             FROM attendance_verification_events
             WHERE session_id = :sessionId
             ORDER BY verification_event_id DESC
             LIMIT 500"
        );
        $stmt->execute(['sessionId' => $sessionId]);

        $items = [];
        while (($row = $stmt->fetch()) !== false) {
            if (!is_array($row)) {
                continue;
            }

            $details = null;
            if (isset($row['details_json']) && is_string($row['details_json']) && $row['details_json'] !== '') {
                $decoded = json_decode($row['details_json'], true);
                if (is_array($decoded)) {
                    $details = $decoded;
                }
            }

            $items[] = [
                'verificationEventId' => (int) $row['verification_event_id'],
                'sessionId' => (int) $row['session_id'],
                'enrollmentId' => isset($row['enrollment_id']) ? (int) $row['enrollment_id'] : null,
                'studentId' => isset($row['student_id']) ? (int) $row['student_id'] : null,
                'eventType' => (string) $row['event_type'],
                'outcome' => (string) $row['outcome'],
                'promptId' => $row['prompt_id'] !== null ? (string) $row['prompt_id'] : null,
                'details' => $details,
                'createdAt' => $this->formatDateTime((string) $row['created_at']),
            ];
        }

        return [
            'sessionId' => $sessionId,
            'items' => $items,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function studentCheckIn(int $studentId, array $payload): array
    {
        $sessionCode = trim((string) ($payload['sessionCode'] ?? ''));
        $qrToken = trim((string) ($payload['qrToken'] ?? ($payload['qrPayload'] ?? '')));
        $checkInMode = trim((string) ($payload['checkInMode'] ?? 'onsite_qr'));

        $errors = [];
        if ($sessionCode === '') {
            $errors['sessionCode'] = ['sessionCode is required.'];
        }
        if ($qrToken === '') {
            $errors['qrToken'] = ['qrToken is required.'];
        }
        if ($checkInMode !== 'onsite_qr') {
            $errors['checkInMode'] = ['checkInMode must be onsite_qr for this endpoint.'];
        }
        if ($errors !== []) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', $errors);
        }

        $session = $this->findSessionByCode($sessionCode);
        if ($session === null) {
            throw new ApiException(409, 'Session is not active', 'SESSION_NOT_ACTIVE');
        }

        $this->assertSessionIsOpen($session);

        if ((string) $session['attendance_mode'] === 'remote') {
            throw new ApiException(403, 'Session only accepts remote check-ins', 'FORBIDDEN');
        }

        $enrollment = $this->findEnrollment((int) $session['class_id'], $studentId);
        if ($enrollment === null) {
            throw new ApiException(403, 'Student is not enrolled in class', 'NOT_ENROLLED');
        }

        $existing = $this->findAttendanceRecord((int) $session['session_id'], (int) $enrollment['enrollment_id']);
        if ($existing !== null) {
            return $existing;
        }

        if (!$this->validateQrToken($session, $qrToken)) {
            throw new ApiException(409, 'QR token is stale or invalid', 'QR_TOKEN_EXPIRED');
        }

        $verificationContext = isset($payload['verificationContext']) && is_array($payload['verificationContext'])
            ? $payload['verificationContext']
            : [];

        $this->enforceOnsitePolicyOrFail($session, $verificationContext, $studentId, (int) $enrollment['enrollment_id']);

        $checkInAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $status = $this->resolveAttendanceStatusForCheckIn($session, $checkInAt);

        $insertStmt = $this->pdo->prepare(
            "INSERT INTO attendance_records (
                session_id,
                class_id,
                enrollment_id,
                attendance_status,
                check_in_method,
                check_in_at,
                created_by
            ) VALUES (
                :sessionId,
                :classId,
                :enrollmentId,
                :attendanceStatus,
                'qr',
                :checkInAt,
                :createdBy
            )"
        );

        try {
            $insertStmt->execute([
                'sessionId' => (int) $session['session_id'],
                'classId' => (int) $session['class_id'],
                'enrollmentId' => (int) $enrollment['enrollment_id'],
                'attendanceStatus' => $status,
                'checkInAt' => $checkInAt->format('Y-m-d H:i:s'),
                'createdBy' => $studentId,
            ]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ApiException(409, 'Student already has attendance for this session', 'DUPLICATE_CHECKIN');
            }

            throw $exception;
        }

        $attendanceRecordId = (int) $this->pdo->lastInsertId();

        $this->insertVerificationEvent(
            (int) $session['session_id'],
            (int) $session['class_id'],
            (int) $enrollment['enrollment_id'],
            $studentId,
            'qr_scan',
            'success',
            null,
            [
                'status' => $status,
                'checkInMode' => 'onsite_qr',
            ]
        );

        return [
            'attendanceRecordId' => $attendanceRecordId,
            'sessionId' => (int) $session['session_id'],
            'status' => $status,
            'recordedAt' => $checkInAt->format(DateTimeInterface::ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function remoteJoin(int $studentId, int $sessionId): array
    {
        $session = $this->findSessionById($sessionId);
        if ($session === null) {
            throw new ApiException(404, 'Session not found', 'RESOURCE_NOT_FOUND');
        }

        $this->assertSessionIsOpen($session);

        if ((string) $session['attendance_mode'] === 'onsite_qr') {
            throw new ApiException(403, 'Session only accepts on-site QR check-ins', 'FORBIDDEN');
        }

        $enrollment = $this->findEnrollment((int) $session['class_id'], $studentId);
        if ($enrollment === null) {
            throw new ApiException(403, 'Student is not enrolled in class', 'NOT_ENROLLED');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        $this->pdo->beginTransaction();
        try {
            $presence = $this->findRemotePresence((int) $session['session_id'], (int) $enrollment['enrollment_id'], true);
            if ($presence === null) {
                $insertPresence = $this->pdo->prepare(
                    "INSERT INTO attendance_remote_presence (
                        session_id,
                        class_id,
                        enrollment_id,
                        student_id,
                        joined_at,
                        status
                    ) VALUES (
                        :sessionId,
                        :classId,
                        :enrollmentId,
                        :studentId,
                        :joinedAt,
                        'joined'
                    )"
                );
                $insertPresence->execute([
                    'sessionId' => (int) $session['session_id'],
                    'classId' => (int) $session['class_id'],
                    'enrollmentId' => (int) $enrollment['enrollment_id'],
                    'studentId' => $studentId,
                    'joinedAt' => $now->format('Y-m-d H:i:s'),
                ]);
            }

            $prompt = $this->issuePrompt(
                $session,
                (int) $enrollment['enrollment_id'],
                $studentId,
                $now
            );

            $this->insertVerificationEvent(
                (int) $session['session_id'],
                (int) $session['class_id'],
                (int) $enrollment['enrollment_id'],
                $studentId,
                'remote_join',
                'success',
                $prompt['promptId'],
                ['joinedAt' => $now->format(DateTimeInterface::ATOM)]
            );

            $this->pdo->commit();

            return [
                'sessionId' => (int) $session['session_id'],
                'joinedAt' => $now->format(DateTimeInterface::ATOM),
                'prompt' => $prompt,
                'remoteVerificationPolicy' => $this->policySnapshot($session)['remoteVerificationPolicy'],
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function remoteHeartbeat(int $studentId, int $sessionId): array
    {
        $session = $this->findSessionById($sessionId);
        if ($session === null) {
            throw new ApiException(404, 'Session not found', 'RESOURCE_NOT_FOUND');
        }

        $this->assertSessionIsOpen($session);

        if ((string) $session['attendance_mode'] === 'onsite_qr') {
            throw new ApiException(403, 'Session only accepts on-site QR check-ins', 'FORBIDDEN');
        }

        $enrollment = $this->findEnrollment((int) $session['class_id'], $studentId);
        if ($enrollment === null) {
            throw new ApiException(403, 'Student is not enrolled in class', 'NOT_ENROLLED');
        }

        $policy = $this->policySnapshot($session);
        $remotePolicy = $policy['remoteVerificationPolicy'];
        $maxMissed = (int) ($remotePolicy['maxMissedPrompts'] ?? 1);
        $minConnected = (int) ($remotePolicy['minConnectedSeconds'] ?? 180);
        $promptIntervalSeconds = (int) ($remotePolicy['promptIntervalSeconds'] ?? 120);

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $newPrompt = null;

        $this->pdo->beginTransaction();
        try {
            $presence = $this->findRemotePresence((int) $session['session_id'], (int) $enrollment['enrollment_id'], true);
            if ($presence === null) {
                throw new ApiException(409, 'Join remote session first', 'CONFLICT');
            }

            $missedFromExpiry = $this->expirePendingPrompts(
                (int) $session['session_id'],
                (int) $enrollment['enrollment_id'],
                $studentId,
                $now
            );

            $previousStamp = $presence['last_heartbeat_at'] ?? $presence['joined_at'];
            $previous = new DateTimeImmutable((string) $previousStamp, new DateTimeZone('UTC'));
            $delta = max(0, min(120, $now->getTimestamp() - $previous->getTimestamp()));

            $connectedSeconds = (int) $presence['connected_seconds'] + $delta;
            $heartbeatCount = (int) $presence['heartbeat_count'] + 1;
            $missedPrompts = (int) $presence['missed_prompts'] + $missedFromExpiry;

            $lastPromptAt = null;
            if (isset($presence['last_prompt_at']) && is_string($presence['last_prompt_at']) && $presence['last_prompt_at'] !== '') {
                $lastPromptAt = new DateTimeImmutable($presence['last_prompt_at'], new DateTimeZone('UTC'));
            }

            if ($lastPromptAt === null || ($now->getTimestamp() - $lastPromptAt->getTimestamp()) >= $promptIntervalSeconds) {
                $newPrompt = $this->issuePrompt($session, (int) $enrollment['enrollment_id'], $studentId, $now);
            }

            $isFailed = $missedPrompts > $maxMissed;
            $isVerified = !$isFailed && $connectedSeconds >= $minConnected;
            $status = $isFailed ? 'failed' : ($isVerified ? 'verified' : 'joined');

            $update = $this->pdo->prepare(
                "UPDATE attendance_remote_presence
                 SET first_heartbeat_at = COALESCE(first_heartbeat_at, :firstHeartbeat),
                     last_heartbeat_at = :lastHeartbeat,
                     heartbeat_count = :heartbeatCount,
                     connected_seconds = :connectedSeconds,
                     missed_prompts = :missedPrompts,
                     status = :status
                 WHERE session_id = :sessionId
                   AND enrollment_id = :enrollmentId"
            );
            $update->execute([
                'firstHeartbeat' => $now->format('Y-m-d H:i:s'),
                'lastHeartbeat' => $now->format('Y-m-d H:i:s'),
                'heartbeatCount' => $heartbeatCount,
                'connectedSeconds' => $connectedSeconds,
                'missedPrompts' => $missedPrompts,
                'status' => $status,
                'sessionId' => (int) $session['session_id'],
                'enrollmentId' => (int) $enrollment['enrollment_id'],
            ]);

            if ($isVerified) {
                $this->ensureRemoteAttendanceRecord($session, (int) $enrollment['enrollment_id'], $studentId, $now);
            }

            $this->insertVerificationEvent(
                (int) $session['session_id'],
                (int) $session['class_id'],
                (int) $enrollment['enrollment_id'],
                $studentId,
                'remote_heartbeat',
                $isFailed ? 'failed' : 'success',
                $newPrompt['promptId'] ?? null,
                [
                    'connectedSeconds' => $connectedSeconds,
                    'missedPrompts' => $missedPrompts,
                    'status' => $status,
                ]
            );

            if ($isFailed) {
                $this->insertVerificationEvent(
                    (int) $session['session_id'],
                    (int) $session['class_id'],
                    (int) $enrollment['enrollment_id'],
                    $studentId,
                    'policy_failure',
                    'failed',
                    null,
                    ['reason' => 'max_missed_prompts_exceeded']
                );
            }

            $this->pdo->commit();

            if ($isFailed) {
                throw new ApiException(403, 'Remote participation verification failed', 'PRESENCE_VERIFICATION_FAILED');
            }

            return [
                'sessionId' => (int) $session['session_id'],
                'connectedSeconds' => $connectedSeconds,
                'missedPrompts' => $missedPrompts,
                'isVerified' => $isVerified,
                'prompt' => $newPrompt,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function respondPrompt(int $studentId, int $sessionId, string $promptId, array $payload): array
    {
        $session = $this->findSessionById($sessionId);
        if ($session === null) {
            throw new ApiException(404, 'Session not found', 'RESOURCE_NOT_FOUND');
        }

        $this->assertSessionIsOpen($session);

        $enrollment = $this->findEnrollment((int) $session['class_id'], $studentId);
        if ($enrollment === null) {
            throw new ApiException(403, 'Student is not enrolled in class', 'NOT_ENROLLED');
        }

        $answer = trim((string) ($payload['answer'] ?? ''));
        if ($answer === '') {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'answer' => ['answer is required.'],
            ]);
        }

        $policy = $this->policySnapshot($session);
        $remotePolicy = $policy['remoteVerificationPolicy'];
        $maxMissed = (int) ($remotePolicy['maxMissedPrompts'] ?? 1);
        $minConnected = (int) ($remotePolicy['minConnectedSeconds'] ?? 180);

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        $this->pdo->beginTransaction();
        try {
            $promptStmt = $this->pdo->prepare(
                "SELECT *
                 FROM attendance_remote_prompts
                 WHERE prompt_id = :promptId
                   AND session_id = :sessionId
                   AND enrollment_id = :enrollmentId
                   AND student_id = :studentId
                 FOR UPDATE"
            );
            $promptStmt->execute([
                'promptId' => $promptId,
                'sessionId' => (int) $session['session_id'],
                'enrollmentId' => (int) $enrollment['enrollment_id'],
                'studentId' => $studentId,
            ]);
            $promptRow = $promptStmt->fetch();
            if (!is_array($promptRow)) {
                throw new ApiException(404, 'Prompt not found', 'RESOURCE_NOT_FOUND');
            }

            $presence = $this->findRemotePresence((int) $session['session_id'], (int) $enrollment['enrollment_id'], true);
            if ($presence === null) {
                throw new ApiException(409, 'Join remote session first', 'CONFLICT');
            }

            if ((string) $promptRow['status'] !== 'pending') {
                throw new ApiException(409, 'Prompt is no longer pending', 'CONFLICT');
            }

            $expiresAt = new DateTimeImmutable((string) $promptRow['expires_at'], new DateTimeZone('UTC'));
            if ($now > $expiresAt) {
                $this->expirePrompt((string) $promptRow['prompt_id']);
                $missedPrompts = (int) $presence['missed_prompts'] + 1;
                $status = $missedPrompts > $maxMissed ? 'failed' : (string) $presence['status'];
                $this->updatePresenceMissedPrompts((int) $session['session_id'], (int) $enrollment['enrollment_id'], $missedPrompts, $status);

                $this->insertVerificationEvent(
                    (int) $session['session_id'],
                    (int) $session['class_id'],
                    (int) $enrollment['enrollment_id'],
                    $studentId,
                    'prompt_response',
                    'expired',
                    (string) $promptRow['prompt_id'],
                    ['reason' => 'prompt_timeout']
                );

                $this->pdo->commit();
                throw new ApiException(409, 'Prompt response timed out', 'PROMPT_EXPIRED');
            }

            $isCorrect = hash_equals((string) $promptRow['expected_answer'], $answer);
            $missedPrompts = (int) $presence['missed_prompts'];
            if (!$isCorrect) {
                $missedPrompts++;
            }

            $status = (string) $presence['status'];
            if ($missedPrompts > $maxMissed) {
                $status = 'failed';
            } elseif ((int) $presence['connected_seconds'] >= $minConnected) {
                $status = 'verified';
            } else {
                $status = 'joined';
            }

            $updatePrompt = $this->pdo->prepare(
                "UPDATE attendance_remote_prompts
                 SET status = 'answered',
                     responded_at = :respondedAt,
                     submitted_answer = :submittedAnswer,
                     is_correct = :isCorrect
                 WHERE prompt_id = :promptId"
            );
            $updatePrompt->execute([
                'respondedAt' => $now->format('Y-m-d H:i:s'),
                'submittedAnswer' => $answer,
                'isCorrect' => $isCorrect ? 1 : 0,
                'promptId' => (string) $promptRow['prompt_id'],
            ]);

            $this->updatePresenceMissedPrompts(
                (int) $session['session_id'],
                (int) $enrollment['enrollment_id'],
                $missedPrompts,
                $status
            );

            if ($status === 'verified') {
                $this->ensureRemoteAttendanceRecord($session, (int) $enrollment['enrollment_id'], $studentId, $now);
            }

            $this->insertVerificationEvent(
                (int) $session['session_id'],
                (int) $session['class_id'],
                (int) $enrollment['enrollment_id'],
                $studentId,
                'prompt_response',
                $isCorrect ? 'success' : 'failed',
                (string) $promptRow['prompt_id'],
                [
                    'isCorrect' => $isCorrect,
                    'missedPrompts' => $missedPrompts,
                    'status' => $status,
                ]
            );

            if ($status === 'failed') {
                $this->insertVerificationEvent(
                    (int) $session['session_id'],
                    (int) $session['class_id'],
                    (int) $enrollment['enrollment_id'],
                    $studentId,
                    'policy_failure',
                    'failed',
                    (string) $promptRow['prompt_id'],
                    ['reason' => 'max_missed_prompts_exceeded']
                );
            }

            $this->pdo->commit();

            if ($status === 'failed') {
                throw new ApiException(403, 'Remote participation verification failed', 'PRESENCE_VERIFICATION_FAILED');
            }

            return [
                'promptId' => (string) $promptRow['prompt_id'],
                'isCorrect' => $isCorrect,
                'isVerified' => $status === 'verified',
                'missedPrompts' => $missedPrompts,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function closeSessionInternal(int $sessionId, ?int $closedByUserId, bool $isAutomatic, ?string $notes = null): void
    {
        $session = $this->findSessionById($sessionId);
        if ($session === null || (string) $session['status'] !== 'open') {
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $update = $this->pdo->prepare(
                "UPDATE attendance_sessions
                 SET status = 'closed',
                     closed_at = UTC_TIMESTAMP(),
                     closed_by = :closedBy,
                     notes = COALESCE(:notes, notes)
                 WHERE session_id = :sessionId
                   AND status = 'open'"
            );
            $update->execute([
                'closedBy' => $closedByUserId,
                'notes' => $notes,
                'sessionId' => $sessionId,
            ]);

            if ($update->rowCount() < 1) {
                $this->pdo->rollBack();
                return;
            }

            $sessionAfter = $this->findSessionById($sessionId);
            if ($sessionAfter === null) {
                $this->pdo->rollBack();
                return;
            }

            $actorUserId = $closedByUserId ?? (int) ($sessionAfter['opened_by'] ?? 1);
            $this->finalizeSessionAttendance($sessionAfter, $actorUserId);

            $this->insertVerificationEvent(
                (int) $sessionAfter['session_id'],
                (int) $sessionAfter['class_id'],
                null,
                null,
                $isAutomatic ? 'session_auto_closed' : 'session_manual_closed',
                'info',
                null,
                [
                    'closedBy' => $closedByUserId,
                    'closedAt' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DateTimeInterface::ATOM),
                ]
            );

            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $session
     */
    private function finalizeSessionAttendance(array $session, int $actorUserId): void
    {
        $policy = $this->policySnapshot($session);
        $minConnected = (int) ($policy['remoteVerificationPolicy']['minConnectedSeconds'] ?? 180);
        $maxMissed = (int) ($policy['remoteVerificationPolicy']['maxMissedPrompts'] ?? 1);

        $enrollmentStmt = $this->pdo->prepare(
            "SELECT enrollment_id, student_id
             FROM enrollments
             WHERE class_id = :classId
               AND enrollment_status = 'enrolled'"
        );
        $enrollmentStmt->execute(['classId' => (int) $session['class_id']]);

        $attendanceStmt = $this->pdo->prepare(
            'SELECT enrollment_id FROM attendance_records WHERE session_id = :sessionId'
        );
        $attendanceStmt->execute(['sessionId' => (int) $session['session_id']]);
        $existingByEnrollment = [];
        while (($row = $attendanceStmt->fetch()) !== false) {
            if (is_array($row)) {
                $existingByEnrollment[(int) $row['enrollment_id']] = true;
            }
        }

        $presenceStmt = $this->pdo->prepare(
            "SELECT enrollment_id, joined_at, last_heartbeat_at, connected_seconds, missed_prompts, status
             FROM attendance_remote_presence
             WHERE session_id = :sessionId"
        );
        $presenceStmt->execute(['sessionId' => (int) $session['session_id']]);
        $presenceByEnrollment = [];
        while (($row = $presenceStmt->fetch()) !== false) {
            if (is_array($row)) {
                $presenceByEnrollment[(int) $row['enrollment_id']] = $row;
            }
        }

        $insertStmt = $this->pdo->prepare(
            "INSERT INTO attendance_records (
                session_id,
                class_id,
                enrollment_id,
                attendance_status,
                check_in_method,
                check_in_at,
                created_by
            ) VALUES (
                :sessionId,
                :classId,
                :enrollmentId,
                :attendanceStatus,
                :checkInMethod,
                :checkInAt,
                :createdBy
            )"
        );

        while (($row = $enrollmentStmt->fetch()) !== false) {
            if (!is_array($row)) {
                continue;
            }

            $enrollmentId = (int) $row['enrollment_id'];
            if (isset($existingByEnrollment[$enrollmentId])) {
                continue;
            }

            $presence = $presenceByEnrollment[$enrollmentId] ?? null;
            $shouldMarkPresent = false;
            $checkInAt = null;

            if (is_array($presence)) {
                $connectedSeconds = (int) ($presence['connected_seconds'] ?? 0);
                $missedPrompts = (int) ($presence['missed_prompts'] ?? 0);
                $status = (string) ($presence['status'] ?? 'joined');

                if ($status === 'verified' && $connectedSeconds >= $minConnected && $missedPrompts <= $maxMissed) {
                    $shouldMarkPresent = true;
                    $checkInAt = $presence['last_heartbeat_at'] ?? $presence['joined_at'] ?? null;
                }
            }

            if ($shouldMarkPresent) {
                $checkInDate = $checkInAt !== null
                    ? new DateTimeImmutable((string) $checkInAt, new DateTimeZone('UTC'))
                    : new DateTimeImmutable((string) $session['closes_at'], new DateTimeZone('UTC'));
                $status = $this->resolveAttendanceStatusForCheckIn($session, $checkInDate);
                $insertStmt->execute([
                    'sessionId' => (int) $session['session_id'],
                    'classId' => (int) $session['class_id'],
                    'enrollmentId' => $enrollmentId,
                    'attendanceStatus' => $status,
                    'checkInMethod' => 'system',
                    'checkInAt' => $checkInDate->format('Y-m-d H:i:s'),
                    'createdBy' => $actorUserId,
                ]);
            } else {
                $insertStmt->execute([
                    'sessionId' => (int) $session['session_id'],
                    'classId' => (int) $session['class_id'],
                    'enrollmentId' => $enrollmentId,
                    'attendanceStatus' => 'absent',
                    'checkInMethod' => 'system',
                    'checkInAt' => null,
                    'createdBy' => $actorUserId,
                ]);
            }
        }
    }

    /**
     * @param array<string, mixed> $session
     * @param array<string, mixed> $verificationContext
     */
    private function enforceOnsitePolicyOrFail(array $session, array $verificationContext, int $studentId, int $enrollmentId): void
    {
        $policy = $this->policySnapshot($session)['onsiteVerificationPolicy'];
        $networkRequired = (bool) ($policy['enforceNetworkMatch'] ?? false);
        $expectedNetwork = $policy['expectedNetworkFingerprint'] ?? null;

        if ($networkRequired) {
            $actualNetwork = $verificationContext['networkFingerprint'] ?? null;
            if (!is_string($actualNetwork) || trim($actualNetwork) === '') {
                $this->insertVerificationEvent(
                    (int) $session['session_id'],
                    (int) $session['class_id'],
                    $enrollmentId,
                    $studentId,
                    'policy_failure',
                    'failed',
                    null,
                    ['reason' => 'missing_network_fingerprint']
                );
                throw new ApiException(403, 'On-site network policy validation failed', 'NETWORK_POLICY_FAILED');
            }

            if (is_string($expectedNetwork) && $expectedNetwork !== '' && !hash_equals($expectedNetwork, $actualNetwork)) {
                $this->insertVerificationEvent(
                    (int) $session['session_id'],
                    (int) $session['class_id'],
                    $enrollmentId,
                    $studentId,
                    'policy_failure',
                    'failed',
                    null,
                    ['reason' => 'network_mismatch']
                );
                throw new ApiException(403, 'On-site network policy validation failed', 'NETWORK_POLICY_FAILED');
            }
        }

        $geoRequired = (bool) ($policy['enforceGeofence'] ?? false);
        if ($geoRequired) {
            $radius = (int) ($policy['geofenceRadiusMeters'] ?? 0);
            $center = $policy['geofenceCenter'] ?? null;
            $location = $verificationContext['location'] ?? null;

            if (!is_array($center) || !isset($center['lat'], $center['lng']) || !is_array($location)) {
                $this->insertVerificationEvent(
                    (int) $session['session_id'],
                    (int) $session['class_id'],
                    $enrollmentId,
                    $studentId,
                    'policy_failure',
                    'failed',
                    null,
                    ['reason' => 'missing_geofence_context']
                );
                throw new ApiException(403, 'On-site location policy validation failed', 'NETWORK_POLICY_FAILED');
            }

            $distance = $this->distanceMeters(
                (float) $center['lat'],
                (float) $center['lng'],
                (float) ($location['lat'] ?? 0.0),
                (float) ($location['lng'] ?? 0.0)
            );

            if ($radius <= 0 || $distance > $radius) {
                $this->insertVerificationEvent(
                    (int) $session['session_id'],
                    (int) $session['class_id'],
                    $enrollmentId,
                    $studentId,
                    'policy_failure',
                    'failed',
                    null,
                    ['reason' => 'geofence_out_of_range', 'distanceMeters' => $distance]
                );
                throw new ApiException(403, 'On-site location policy validation failed', 'NETWORK_POLICY_FAILED');
            }
        }
    }

    /**
     * @param array<string, mixed> $session
     */
    private function validateQrToken(array $session, string $qrToken): bool
    {
        $decoded = $this->base64UrlDecode($qrToken);
        if ($decoded === null) {
            return false;
        }

        $payload = json_decode($decoded, true);
        if (!is_array($payload)) {
            return false;
        }

        $sessionCode = (string) ($payload['sessionCode'] ?? '');
        $slot = isset($payload['slot']) ? (int) $payload['slot'] : -1;
        $sig = (string) ($payload['sig'] ?? '');

        if ($sessionCode !== (string) $session['session_code'] || $slot < 0 || $sig === '') {
            return false;
        }

        $rotate = max(10, (int) $session['qr_rotate_seconds']);
        $currentSlot = (int) floor(time() / $rotate);
        if ($slot < ($currentSlot - 1) || $slot > ($currentSlot + 1)) {
            return false;
        }

        $expected = hash_hmac('sha256', $sessionCode . '|' . $slot, (string) $session['qr_nonce_hash']);
        return hash_equals($expected, $sig);
    }

    /**
     * @param array<string, mixed> $session
     * @return array<string, mixed>
     */
    private function buildCurrentQrPayload(string $sessionCode, string $qrSeed, int $rotateSeconds): array
    {
        $nowTs = time();
        $slot = (int) floor($nowTs / $rotateSeconds);
        $issuedTs = $slot * $rotateSeconds;
        $expiresTs = $issuedTs + $rotateSeconds;

        $tokenPayload = [
            'sessionCode' => $sessionCode,
            'slot' => $slot,
            'sig' => hash_hmac('sha256', $sessionCode . '|' . $slot, $qrSeed),
        ];

        return [
            'qrPayload' => $this->base64UrlEncode((string) json_encode($tokenPayload, JSON_UNESCAPED_SLASHES)),
            'issuedAt' => gmdate('c', $issuedTs),
            'expiresAt' => gmdate('c', $expiresTs),
        ];
    }

    /**
     * @param array<string, mixed> $session
     */
    private function assertSessionIsOpen(array $session): void
    {
        if ((string) ($session['status'] ?? '') !== 'open') {
            throw new ApiException(409, 'Session is not active', 'SESSION_NOT_ACTIVE');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $opensAt = new DateTimeImmutable((string) $session['opens_at'], new DateTimeZone('UTC'));
        $closesAt = new DateTimeImmutable((string) $session['closes_at'], new DateTimeZone('UTC'));
        if ($now < $opensAt || $now > $closesAt) {
            throw new ApiException(409, 'Session is closed or outside check-in window', 'SESSION_NOT_ACTIVE');
        }
    }

    /**
     * @param array<string, mixed> $session
     * @return array{remoteVerificationPolicy: array<string, mixed>, onsiteVerificationPolicy: array<string, mixed>}
     */
    private function policySnapshot(array $session): array
    {
        $defaults = [
            'remoteVerificationPolicy' => $this->normalizeRemotePolicy([]),
            'onsiteVerificationPolicy' => $this->normalizeOnsitePolicy([]),
        ];

        if (!isset($session['policy_snapshot_json']) || !is_string($session['policy_snapshot_json']) || $session['policy_snapshot_json'] === '') {
            return $defaults;
        }

        $decoded = json_decode($session['policy_snapshot_json'], true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        $remote = isset($decoded['remoteVerificationPolicy']) && is_array($decoded['remoteVerificationPolicy'])
            ? $this->normalizeRemotePolicy($decoded['remoteVerificationPolicy'])
            : $defaults['remoteVerificationPolicy'];

        $onsite = isset($decoded['onsiteVerificationPolicy']) && is_array($decoded['onsiteVerificationPolicy'])
            ? $this->normalizeOnsitePolicy($decoded['onsiteVerificationPolicy'])
            : $defaults['onsiteVerificationPolicy'];

        return [
            'remoteVerificationPolicy' => $remote,
            'onsiteVerificationPolicy' => $onsite,
        ];
    }

    /**
     * @param array<string, mixed> $policy
     * @return array<string, mixed>
     */
    private function normalizeRemotePolicy(array $policy): array
    {
        $minConnectedSeconds = isset($policy['minConnectedSeconds']) ? (int) $policy['minConnectedSeconds'] : 180;
        $promptIntervalSeconds = isset($policy['promptIntervalSeconds']) ? (int) $policy['promptIntervalSeconds'] : 120;
        $maxMissedPrompts = isset($policy['maxMissedPrompts']) ? (int) $policy['maxMissedPrompts'] : 1;
        $promptTimeoutSeconds = isset($policy['promptTimeoutSeconds']) ? (int) $policy['promptTimeoutSeconds'] : 60;

        return [
            'minConnectedSeconds' => max(30, min(7200, $minConnectedSeconds)),
            'promptIntervalSeconds' => max(30, min(1800, $promptIntervalSeconds)),
            'maxMissedPrompts' => max(0, min(10, $maxMissedPrompts)),
            'promptTimeoutSeconds' => max(15, min(300, $promptTimeoutSeconds)),
        ];
    }

    /**
     * @param array<string, mixed> $policy
     * @return array<string, mixed>
     */
    private function normalizeOnsitePolicy(array $policy): array
    {
        $center = null;
        if (isset($policy['geofenceCenter']) && is_array($policy['geofenceCenter']) && isset($policy['geofenceCenter']['lat'], $policy['geofenceCenter']['lng'])) {
            $center = [
                'lat' => (float) $policy['geofenceCenter']['lat'],
                'lng' => (float) $policy['geofenceCenter']['lng'],
            ];
        }

        return [
            'enforceNetworkMatch' => (bool) ($policy['enforceNetworkMatch'] ?? false),
            'expectedNetworkFingerprint' => isset($policy['expectedNetworkFingerprint'])
                ? (string) $policy['expectedNetworkFingerprint']
                : null,
            'enforceGeofence' => (bool) ($policy['enforceGeofence'] ?? false),
            'geofenceRadiusMeters' => isset($policy['geofenceRadiusMeters'])
                ? max(1, (int) $policy['geofenceRadiusMeters'])
                : null,
            'geofenceCenter' => $center,
        ];
    }

    /**
     * @param array<string, mixed> $session
     */
    private function resolveAttendanceStatusForCheckIn(array $session, DateTimeImmutable $checkInAt): string
    {
        $opensAt = new DateTimeImmutable((string) $session['opens_at'], new DateTimeZone('UTC'));
        $graceMinutes = (int) ($session['grace_minutes'] ?? 10);

        $graceCutoff = $opensAt->add(new DateInterval('PT' . max(0, $graceMinutes) . 'M'));
        return $checkInAt <= $graceCutoff ? 'present' : 'late';
    }

    /**
     * @return array<string, int>
     */
    private function fetchSessionSummary(int $sessionId): array
    {
        $summary = [
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'excused' => 0,
            'total' => 0,
        ];

        $stmt = $this->pdo->prepare(
            "SELECT attendance_status, COUNT(*) AS total_count
             FROM attendance_records
             WHERE session_id = :sessionId
             GROUP BY attendance_status"
        );
        $stmt->execute(['sessionId' => $sessionId]);

        while (($row = $stmt->fetch()) !== false) {
            if (!is_array($row)) {
                continue;
            }

            $status = (string) ($row['attendance_status'] ?? '');
            $count = (int) ($row['total_count'] ?? 0);
            if (array_key_exists($status, $summary)) {
                $summary[$status] = $count;
                $summary['total'] += $count;
            }
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findInstructorClass(int $classId, int $instructorId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT class_id, instructor_id, attendance_grace_minutes, late_threshold_minutes
             FROM classes
             WHERE class_id = :classId
               AND instructor_id = :instructorId
               AND is_active = 1
             LIMIT 1"
        );
        $stmt->execute([
            'classId' => $classId,
            'instructorId' => $instructorId,
        ]);

        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findInstructorSession(int $sessionId, int $instructorId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT s.*
             FROM attendance_sessions s
             INNER JOIN classes c ON c.class_id = s.class_id
             WHERE s.session_id = :sessionId
               AND c.instructor_id = :instructorId
             LIMIT 1"
        );
        $stmt->execute([
            'sessionId' => $sessionId,
            'instructorId' => $instructorId,
        ]);

        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findSessionByCode(string $sessionCode): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM attendance_sessions WHERE session_code = :sessionCode LIMIT 1');
        $stmt->execute(['sessionCode' => $sessionCode]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findSessionById(int $sessionId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM attendance_sessions WHERE session_id = :sessionId LIMIT 1');
        $stmt->execute(['sessionId' => $sessionId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findEnrollment(int $classId, int $studentId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT enrollment_id, class_id, student_id
             FROM enrollments
             WHERE class_id = :classId
               AND student_id = :studentId
               AND enrollment_status = 'enrolled'
             LIMIT 1"
        );
        $stmt->execute([
            'classId' => $classId,
            'studentId' => $studentId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findAttendanceRecord(int $sessionId, int $enrollmentId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT attendance_record_id, session_id, attendance_status, check_in_at
             FROM attendance_records
             WHERE session_id = :sessionId
               AND enrollment_id = :enrollmentId
             LIMIT 1"
        );
        $stmt->execute([
            'sessionId' => $sessionId,
            'enrollmentId' => $enrollmentId,
        ]);

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return [
            'attendanceRecordId' => (int) $row['attendance_record_id'],
            'sessionId' => (int) $row['session_id'],
            'status' => (string) $row['attendance_status'],
            'recordedAt' => $this->formatDateTimeNullable($row['check_in_at']),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRemotePresence(int $sessionId, int $enrollmentId, bool $forUpdate): ?array
    {
        $sql =
            "SELECT *
             FROM attendance_remote_presence
             WHERE session_id = :sessionId
               AND enrollment_id = :enrollmentId";

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'sessionId' => $sessionId,
            'enrollmentId' => $enrollmentId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $session
     * @return array<string, mixed>
     */
    private function issuePrompt(array $session, int $enrollmentId, int $studentId, DateTimeImmutable $issuedAt): array
    {
        $policy = $this->policySnapshot($session);
        $timeoutSeconds = (int) ($policy['remoteVerificationPolicy']['promptTimeoutSeconds'] ?? 60);

        $a = random_int(2, 9);
        $b = random_int(2, 9);
        $question = 'What is ' . $a . ' + ' . $b . '?';
        $answer = (string) ($a + $b);

        $promptId = $this->uuidV4();
        $expiresAt = $issuedAt->add(new DateInterval('PT' . $timeoutSeconds . 'S'));

        $insert = $this->pdo->prepare(
            "INSERT INTO attendance_remote_prompts (
                prompt_id,
                session_id,
                class_id,
                enrollment_id,
                student_id,
                question_text,
                expected_answer,
                issued_at,
                expires_at,
                status
            ) VALUES (
                :promptId,
                :sessionId,
                :classId,
                :enrollmentId,
                :studentId,
                :questionText,
                :expectedAnswer,
                :issuedAt,
                :expiresAt,
                'pending'
            )"
        );
        $insert->execute([
            'promptId' => $promptId,
            'sessionId' => (int) $session['session_id'],
            'classId' => (int) $session['class_id'],
            'enrollmentId' => $enrollmentId,
            'studentId' => $studentId,
            'questionText' => $question,
            'expectedAnswer' => $answer,
            'issuedAt' => $issuedAt->format('Y-m-d H:i:s'),
            'expiresAt' => $expiresAt->format('Y-m-d H:i:s'),
        ]);

        $this->pdo->prepare(
            "UPDATE attendance_remote_presence
             SET last_prompt_at = :lastPromptAt
             WHERE session_id = :sessionId
               AND enrollment_id = :enrollmentId"
        )->execute([
            'lastPromptAt' => $issuedAt->format('Y-m-d H:i:s'),
            'sessionId' => (int) $session['session_id'],
            'enrollmentId' => $enrollmentId,
        ]);

        $this->insertVerificationEvent(
            (int) $session['session_id'],
            (int) $session['class_id'],
            $enrollmentId,
            $studentId,
            'prompt_issued',
            'info',
            $promptId,
            [
                'question' => $question,
                'expiresAt' => $expiresAt->format(DateTimeInterface::ATOM),
            ]
        );

        return [
            'promptId' => $promptId,
            'question' => $question,
            'expiresAt' => $expiresAt->format(DateTimeInterface::ATOM),
        ];
    }

    private function expirePendingPrompts(int $sessionId, int $enrollmentId, int $studentId, DateTimeImmutable $now): int
    {
        $expiredStmt = $this->pdo->prepare(
            "SELECT prompt_id
             FROM attendance_remote_prompts
             WHERE session_id = :sessionId
               AND enrollment_id = :enrollmentId
               AND status = 'pending'
               AND expires_at < :now"
        );
        $expiredStmt->execute([
            'sessionId' => $sessionId,
            'enrollmentId' => $enrollmentId,
            'now' => $now->format('Y-m-d H:i:s'),
        ]);

        $expiredPromptIds = [];
        while (($row = $expiredStmt->fetch()) !== false) {
            if (is_array($row) && isset($row['prompt_id']) && is_string($row['prompt_id'])) {
                $expiredPromptIds[] = $row['prompt_id'];
            }
        }

        if ($expiredPromptIds === []) {
            return 0;
        }

        $update = $this->pdo->prepare(
            "UPDATE attendance_remote_prompts
             SET status = 'expired'
             WHERE session_id = :sessionId
               AND enrollment_id = :enrollmentId
               AND status = 'pending'
               AND expires_at < :now"
        );
        $update->execute([
            'sessionId' => $sessionId,
            'enrollmentId' => $enrollmentId,
            'now' => $now->format('Y-m-d H:i:s'),
        ]);

        foreach ($expiredPromptIds as $promptId) {
            $this->insertVerificationEvent(
                $sessionId,
                $this->findSessionClassId($sessionId),
                $enrollmentId,
                $studentId,
                'prompt_response',
                'expired',
                $promptId,
                ['reason' => 'prompt_timeout_heartbeat']
            );
        }

        return count($expiredPromptIds);
    }

    private function expirePrompt(string $promptId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE attendance_remote_prompts
             SET status = 'expired'
             WHERE prompt_id = :promptId
               AND status = 'pending'"
        );
        $stmt->execute(['promptId' => $promptId]);
    }

    private function updatePresenceMissedPrompts(int $sessionId, int $enrollmentId, int $missedPrompts, string $status): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE attendance_remote_presence
             SET missed_prompts = :missedPrompts,
                 status = :status
             WHERE session_id = :sessionId
               AND enrollment_id = :enrollmentId"
        );
        $stmt->execute([
            'missedPrompts' => $missedPrompts,
            'status' => $status,
            'sessionId' => $sessionId,
            'enrollmentId' => $enrollmentId,
        ]);
    }

    /**
     * @param array<string, mixed> $session
     */
    private function ensureRemoteAttendanceRecord(array $session, int $enrollmentId, int $studentId, DateTimeImmutable $checkInAt): void
    {
        $existing = $this->findAttendanceRecord((int) $session['session_id'], $enrollmentId);
        if ($existing !== null) {
            return;
        }

        $status = $this->resolveAttendanceStatusForCheckIn($session, $checkInAt);

        $insertStmt = $this->pdo->prepare(
            "INSERT INTO attendance_records (
                session_id,
                class_id,
                enrollment_id,
                attendance_status,
                check_in_method,
                check_in_at,
                created_by
            ) VALUES (
                :sessionId,
                :classId,
                :enrollmentId,
                :attendanceStatus,
                'system',
                :checkInAt,
                :createdBy
            )"
        );
        $insertStmt->execute([
            'sessionId' => (int) $session['session_id'],
            'classId' => (int) $session['class_id'],
            'enrollmentId' => $enrollmentId,
            'attendanceStatus' => $status,
            'checkInAt' => $checkInAt->format('Y-m-d H:i:s'),
            'createdBy' => $studentId,
        ]);
    }

    /**
     * @param array<string, mixed>|null $details
     */
    private function insertVerificationEvent(
        int $sessionId,
        int $classId,
        ?int $enrollmentId,
        ?int $studentId,
        string $eventType,
        string $outcome,
        ?string $promptId,
        ?array $details
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO attendance_verification_events (
                session_id,
                class_id,
                enrollment_id,
                student_id,
                event_type,
                outcome,
                prompt_id,
                details_json
            ) VALUES (
                :sessionId,
                :classId,
                :enrollmentId,
                :studentId,
                :eventType,
                :outcome,
                :promptId,
                :details
            )"
        );
        $stmt->execute([
            'sessionId' => $sessionId,
            'classId' => $classId,
            'enrollmentId' => $enrollmentId,
            'studentId' => $studentId,
            'eventType' => $eventType,
            'outcome' => $outcome,
            'promptId' => $promptId,
            'details' => $details !== null ? json_encode($details, JSON_UNESCAPED_SLASHES) : null,
        ]);
    }

    private function findSessionClassId(int $sessionId): int
    {
        $stmt = $this->pdo->prepare('SELECT class_id FROM attendance_sessions WHERE session_id = :sessionId LIMIT 1');
        $stmt->execute(['sessionId' => $sessionId]);
        $row = $stmt->fetch();
        return is_array($row) ? (int) $row['class_id'] : 0;
    }

    private function parseDateTime(string $value): DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $value, new DateTimeZone('UTC'));
        if ($dt instanceof DateTimeImmutable) {
            return $dt;
        }

        $timestamp = strtotime($value);
        if ($timestamp === false) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'datetime' => ['Invalid datetime format. Use ISO-8601.'],
            ]);
        }

        return (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone('UTC'));
    }

    private function formatDateTime(string $value): string
    {
        return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->format(DateTimeInterface::ATOM);
    }

    private function formatDateTimeNullable($value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        return $this->formatDateTime($value);
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        $padding = 4 - (strlen($value) % 4);
        if ($padding < 4) {
            $value .= str_repeat('=', $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        return is_string($decoded) ? $decoded : null;
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
