<?php

declare(strict_types=1);

final class ReportsService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function getOverview(?string $startDateRaw, ?string $endDateRaw, array $actor): array
    {
        [$startDate, $endDate] = $this->resolveDateRange($startDateRaw, $endDateRaw);
        [$startAt, $endExclusive] = $this->dateRangeBoundaries($startDate, $endDate);

        $scope = $this->buildActorScope($actor);

        $registeredUsers = (int) $this->pdo->query('SELECT COUNT(*) AS total_count FROM users WHERE status = \'active\'')
            ->fetchColumn();

        $activeClassesSql = 'SELECT COUNT(*) AS total_count FROM classes c WHERE c.is_active = 1';
        $openSessionsSql = 'SELECT COUNT(*) AS total_count FROM attendance_sessions s WHERE s.status = \'open\'';

        $activeClassesParams = [];
        $openSessionsParams = [];

        if ($scope['restrictToInstructor']) {
            $activeClassesSql .= ' AND c.instructor_id = :actorUserId';
            $openSessionsSql .= ' AND s.instructor_id = :actorUserId';
            $activeClassesParams['actorUserId'] = $scope['actorUserId'];
            $openSessionsParams['actorUserId'] = $scope['actorUserId'];
        }

        $activeClasses = $this->scalarQuery($activeClassesSql, $activeClassesParams);
        $openSessions = $this->scalarQuery($openSessionsSql, $openSessionsParams);

        $attendanceRateSql =
            "SELECT
                SUM(CASE WHEN ar.attendance_status IN ('present', 'late', 'excused') THEN 1 ELSE 0 END) AS attended_count,
                COUNT(*) AS total_count
             FROM attendance_records ar
             INNER JOIN attendance_sessions s ON s.session_id = ar.session_id
             INNER JOIN classes c ON c.class_id = s.class_id
             WHERE s.opens_at >= :startAt
               AND s.opens_at < :endExclusive";

        $attendanceRateParams = [
            'startAt' => $startAt,
            'endExclusive' => $endExclusive,
        ];

        if ($scope['restrictToInstructor']) {
            $attendanceRateSql .= ' AND c.instructor_id = :actorUserId';
            $attendanceRateParams['actorUserId'] = $scope['actorUserId'];
        }

        $attendanceRateStmt = $this->pdo->prepare($attendanceRateSql);
        $attendanceRateStmt->execute($attendanceRateParams);
        $attendanceRateRow = $attendanceRateStmt->fetch();

        $attendedCount = 0;
        $totalAttendanceCount = 0;

        if (is_array($attendanceRateRow)) {
            $attendedCount = (int) ($attendanceRateRow['attended_count'] ?? 0);
            $totalAttendanceCount = (int) ($attendanceRateRow['total_count'] ?? 0);
        }

        $attendanceRatePercent = $totalAttendanceCount > 0
            ? (int) round(($attendedCount / $totalAttendanceCount) * 100)
            : 0;

        return [
            'registeredUsers' => $registeredUsers,
            'activeClasses' => $activeClasses,
            'openSessions' => $openSessions,
            'attendanceRatePercent' => $attendanceRatePercent,
            'dateRange' => [
                'startDate' => $startDate,
                'endDate' => $endDate,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $actor
     * @return array<string, mixed>
     */
    public function getAttendanceReport(?string $startDateRaw, ?string $endDateRaw, ?int $classId, array $actor): array
    {
        [$startDate, $endDate] = $this->resolveDateRange($startDateRaw, $endDateRaw);
        [$startAt, $endExclusive] = $this->dateRangeBoundaries($startDate, $endDate);

        $scope = $this->buildActorScope($actor);

        $sql =
            "SELECT
                ar.attendance_record_id,
                ar.attendance_status,
                ar.check_in_method,
                ar.check_in_at,
                u.first_name,
                u.last_name,
                c.class_id,
                c.term_code,
                c.section_code,
                co.course_code
             FROM attendance_records ar
             INNER JOIN attendance_sessions s ON s.session_id = ar.session_id
             INNER JOIN classes c ON c.class_id = s.class_id
             INNER JOIN courses co ON co.course_id = c.course_id
             INNER JOIN enrollments e ON e.enrollment_id = ar.enrollment_id
             INNER JOIN users u ON u.user_id = e.student_id
             WHERE s.opens_at >= :startAt
               AND s.opens_at < :endExclusive";

        $params = [
            'startAt' => $startAt,
            'endExclusive' => $endExclusive,
        ];

        if ($classId !== null && $classId > 0) {
            $sql .= ' AND c.class_id = :classId';
            $params['classId'] = $classId;
        }

        if ($scope['restrictToInstructor']) {
            $sql .= ' AND c.instructor_id = :actorUserId';
            $params['actorUserId'] = $scope['actorUserId'];
        }

        $sql .= ' ORDER BY COALESCE(ar.check_in_at, s.opens_at) DESC LIMIT 250';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $items = [];
        $summary = [
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'excused' => 0,
            'total' => 0,
        ];

        while (($row = $stmt->fetch()) !== false) {
            if (!is_array($row)) {
                continue;
            }

            $status = (string) ($row['attendance_status'] ?? 'absent');
            if (!array_key_exists($status, $summary)) {
                $status = 'absent';
            }

            $summary[$status]++;
            $summary['total']++;

            $items[] = [
                'id' => (int) ($row['attendance_record_id'] ?? 0),
                'student' => trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? '')),
                'className' => trim((string) ($row['course_code'] ?? '') . ' ' . (string) ($row['term_code'] ?? '') . '-' . (string) ($row['section_code'] ?? '')),
                'checkedInAt' => $this->formatDateTimeNullable($row['check_in_at'] ?? null),
                'method' => (string) ($row['check_in_method'] ?? 'system'),
                'status' => $status,
                'classId' => (int) ($row['class_id'] ?? 0),
            ];
        }

        return [
            'items' => $items,
            'summary' => $summary,
            'dateRange' => [
                'startDate' => $startDate,
                'endDate' => $endDate,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $actor
     * @return array{restrictToInstructor: bool, actorUserId: int}
     */
    private function buildActorScope(array $actor): array
    {
        $roles = $actor['roles'] ?? [];
        if (!is_array($roles)) {
            $roles = [];
        }

        $isAdmin = in_array('admin', $roles, true);
        $isInstructor = in_array('instructor', $roles, true);

        return [
            'restrictToInstructor' => !$isAdmin && $isInstructor,
            'actorUserId' => (int) ($actor['userId'] ?? 0),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDateRange(?string $startDateRaw, ?string $endDateRaw): array
    {
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));

        $startDate = $startDateRaw !== null && $startDateRaw !== ''
            ? $this->parseDate($startDateRaw, 'startDate')
            : $today->sub(new DateInterval('P7D'));

        $endDate = $endDateRaw !== null && $endDateRaw !== ''
            ? $this->parseDate($endDateRaw, 'endDate')
            : $today;

        if ($endDate < $startDate) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                'endDate' => ['endDate must be on or after startDate.'],
            ]);
        }

        return [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function dateRangeBoundaries(string $startDate, string $endDate): array
    {
        $startAt = new DateTimeImmutable($startDate . ' 00:00:00', new DateTimeZone('UTC'));
        $endDay = new DateTimeImmutable($endDate . ' 00:00:00', new DateTimeZone('UTC'));
        $endExclusive = $endDay->add(new DateInterval('P1D'));

        return [$startAt->format('Y-m-d H:i:s'), $endExclusive->format('Y-m-d H:i:s')];
    }

    private function parseDate(string $value, string $fieldName): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value, new DateTimeZone('UTC'));
        $errors = DateTimeImmutable::getLastErrors();
        $hasError = is_array($errors)
            && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);

        if (!$date instanceof DateTimeImmutable || $hasError) {
            throw new ApiException(422, 'Validation failed', 'VALIDATION_ERROR', [
                $fieldName => [$fieldName . ' must follow YYYY-MM-DD format.'],
            ]);
        }

        return $date;
    }

    /**
     * @param array<string, scalar|null> $params
     */
    private function scalarQuery(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param mixed $value
     */
    private function formatDateTimeNullable($value): string
    {
        if (!is_string($value) || $value === '') {
            return '-';
        }

        $dt = new DateTimeImmutable($value, new DateTimeZone('UTC'));
        return $dt->format(DateTimeInterface::ATOM);
    }
}
