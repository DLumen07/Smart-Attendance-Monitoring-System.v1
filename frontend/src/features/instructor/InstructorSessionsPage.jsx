import { useMemo, useState } from "react";
import AttendanceTable from "../shared/components/AttendanceTable";
import StatusBadge from "../shared/components/StatusBadge";
import {
  closeInstructorSession,
  createInstructorSession,
  getCurrentSessionQr,
  getInstructorSessionAttendance,
  getInstructorVerificationEvents,
} from "../shared/services/attendanceService";

function normalizeError(error, fallback) {
  if (error?.code) {
    return `${fallback} (${error.code})`;
  }

  return error?.message || fallback;
}

function formatDateTime(value) {
  if (!value) {
    return "-";
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return String(value);
  }

  return date.toLocaleString();
}

function mapAttendanceRows(items = []) {
  return items.map((item) => ({
    id: item.attendanceRecordId,
    student: item.student,
    className: item.studentEmail,
    checkedInAt: item.checkInAt ? formatDateTime(item.checkInAt) : "-",
    method: item.checkInMethod,
    status: item.status,
  }));
}

function InstructorSessionsPage() {
  const [classId, setClassId] = useState("1");
  const [isCreating, setIsCreating] = useState(false);
  const [activeSession, setActiveSession] = useState(null);
  const [sessionState, setSessionState] = useState(null);
  const [verificationEvents, setVerificationEvents] = useState([]);
  const [isClosing, setIsClosing] = useState(false);
  const [isLoadingSessionState, setIsLoadingSessionState] = useState(false);
  const [message, setMessage] = useState("");
  const [errorMessage, setErrorMessage] = useState("");

  const attendanceRows = useMemo(
    () => mapAttendanceRows(sessionState?.items || []),
    [sessionState]
  );

  const summary = sessionState?.summary || {
    present: 0,
    late: 0,
    absent: 0,
    excused: 0,
    total: 0,
  };

  const onOpenSession = async () => {
    setErrorMessage("");
    setMessage("");
    setIsCreating(true);

    try {
      const now = new Date();
      const request = {
        attendanceMode: "hybrid",
        attendanceWindowMinutes: 5,
        qrRotateSeconds: 30,
        opensAt: now.toISOString(),
      };

      const created = await createInstructorSession(Number(classId), request);
      const qr = await getCurrentSessionQr(created.sessionId);
      const attendance = await getInstructorSessionAttendance(created.sessionId);
      const events = await getInstructorVerificationEvents(created.sessionId);

      setActiveSession({
        ...created,
        qrPayload: qr?.qrPayload || created?.qrPayload || "",
        qrIssuedAt: qr?.issuedAt || null,
        qrExpiresAt: qr?.expiresAt || null,
      });
      setSessionState(attendance);
      setVerificationEvents(events?.items || []);
      setMessage("Session opened successfully.");
    } catch (error) {
      setErrorMessage(normalizeError(error, "Unable to open session"));
    } finally {
      setIsCreating(false);
    }
  };

  const onRefreshSession = async () => {
    if (!activeSession?.sessionId) {
      return;
    }

    setErrorMessage("");
    setMessage("");
    setIsLoadingSessionState(true);

    try {
      const qr = await getCurrentSessionQr(activeSession.sessionId);
      const attendance = await getInstructorSessionAttendance(activeSession.sessionId);
      const events = await getInstructorVerificationEvents(activeSession.sessionId);

      setActiveSession((current) => ({
        ...current,
        qrPayload: qr?.qrPayload || "",
        qrIssuedAt: qr?.issuedAt || null,
        qrExpiresAt: qr?.expiresAt || null,
      }));
      setSessionState(attendance);
      setVerificationEvents(events?.items || []);
      setMessage("Session data refreshed.");
    } catch (error) {
      setErrorMessage(normalizeError(error, "Unable to refresh session data"));
    } finally {
      setIsLoadingSessionState(false);
    }
  };

  const onCloseSession = async () => {
    if (!activeSession?.sessionId) {
      return;
    }

    setErrorMessage("");
    setMessage("");
    setIsClosing(true);

    try {
      const closed = await closeInstructorSession(activeSession.sessionId, {});
      const events = await getInstructorVerificationEvents(activeSession.sessionId);

      setSessionState(closed);
      setVerificationEvents(events?.items || []);
      setActiveSession((current) =>
        current
          ? {
              ...current,
              status: closed?.session?.status || "closed",
              closesAt: closed?.session?.closesAt || current.closesAt,
            }
          : current
      );
      setMessage("Session closed.");
    } catch (error) {
      setErrorMessage(normalizeError(error, "Unable to close session"));
    } finally {
      setIsClosing(false);
    }
  };

  return (
    <section className="space-y-6">
      <section className="panel">
        <header className="panel-header">
          <h2 className="font-heading text-lg font-bold text-lumina-deep">Live Session Control</h2>
          <p className="mt-1 text-sm text-lumina-deep/70">
            Open hybrid attendance sessions, refresh rotating QR payloads, and close sessions.
          </p>
        </header>
        <div className="panel-body space-y-4">
          <div className="grid gap-3 md:grid-cols-[200px_auto_auto_auto] md:items-end">
            <label>
              <span className="label">Class ID</span>
              <input
                type="number"
                min="1"
                className="input"
                value={classId}
                onChange={(event) => setClassId(event.target.value)}
              />
            </label>
            <button
              type="button"
              className="btn-primary"
              onClick={onOpenSession}
              disabled={isCreating}
            >
              {isCreating ? "Opening..." : "Open Session"}
            </button>
            <button
              type="button"
              className="btn-secondary"
              onClick={onRefreshSession}
              disabled={!activeSession?.sessionId || isLoadingSessionState}
            >
              {isLoadingSessionState ? "Refreshing..." : "Refresh"}
            </button>
            <button
              type="button"
              className="btn-secondary"
              onClick={onCloseSession}
              disabled={!activeSession?.sessionId || isClosing || activeSession?.status === "closed"}
            >
              {isClosing ? "Closing..." : "Close Session"}
            </button>
          </div>

          {message ? (
            <p className="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
              {message}
            </p>
          ) : null}

          {errorMessage ? (
            <p className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
              {errorMessage}
            </p>
          ) : null}

          {activeSession ? (
            <div className="grid gap-4 lg:grid-cols-[1.2fr_1fr]">
              <article className="rounded-lg border border-gray-200 bg-white p-4">
                <div className="flex items-center justify-between gap-3">
                  <h3 className="text-sm font-semibold text-gray-800">Session Metadata</h3>
                  <StatusBadge status={activeSession.status || "open"} />
                </div>
                <dl className="mt-3 grid gap-2 text-sm text-gray-600">
                  <div className="flex justify-between gap-3">
                    <dt className="font-semibold text-gray-800">Session ID</dt>
                    <dd>{activeSession.sessionId}</dd>
                  </div>
                  <div className="flex justify-between gap-3">
                    <dt className="font-semibold text-gray-800">Session Code</dt>
                    <dd className="font-mono text-xs">{activeSession.sessionCode}</dd>
                  </div>
                  <div className="flex justify-between gap-3">
                    <dt className="font-semibold text-gray-800">Open Time</dt>
                    <dd>{formatDateTime(activeSession.opensAt)}</dd>
                  </div>
                  <div className="flex justify-between gap-3">
                    <dt className="font-semibold text-gray-800">Close Time</dt>
                    <dd>{formatDateTime(activeSession.closesAt)}</dd>
                  </div>
                  <div className="flex justify-between gap-3">
                    <dt className="font-semibold text-gray-800">QR Rotate</dt>
                    <dd>{activeSession.qrRotateSeconds || 30}s</dd>
                  </div>
                </dl>
              </article>

              <article className="rounded-lg border border-gray-200 bg-white p-4">
                <h3 className="text-sm font-semibold text-gray-800">Current QR Payload</h3>
                <p className="mt-1 text-xs text-gray-500">
                  Use this payload to emulate the scanner flow in Student Check-In page.
                </p>
                <p className="mt-3 rounded bg-gray-50 p-2 font-mono text-[11px] text-gray-700 break-all">
                  {activeSession.qrPayload || "No payload yet"}
                </p>
                <p className="mt-2 text-xs text-gray-500">
                  Issued: {formatDateTime(activeSession.qrIssuedAt)}
                </p>
                <p className="text-xs text-gray-500">
                  Expires: {formatDateTime(activeSession.qrExpiresAt)}
                </p>
              </article>
            </div>
          ) : null}
        </div>
      </section>

      <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <article className="panel p-4">
          <p className="text-xs uppercase tracking-wide text-gray-500">Present</p>
          <p className="mt-2 text-2xl font-bold text-gray-900">{summary.present ?? 0}</p>
        </article>
        <article className="panel p-4">
          <p className="text-xs uppercase tracking-wide text-gray-500">Late</p>
          <p className="mt-2 text-2xl font-bold text-gray-900">{summary.late ?? 0}</p>
        </article>
        <article className="panel p-4">
          <p className="text-xs uppercase tracking-wide text-gray-500">Absent</p>
          <p className="mt-2 text-2xl font-bold text-gray-900">{summary.absent ?? 0}</p>
        </article>
        <article className="panel p-4">
          <p className="text-xs uppercase tracking-wide text-gray-500">Excused</p>
          <p className="mt-2 text-2xl font-bold text-gray-900">{summary.excused ?? 0}</p>
        </article>
        <article className="panel p-4">
          <p className="text-xs uppercase tracking-wide text-gray-500">Total</p>
          <p className="mt-2 text-2xl font-bold text-gray-900">{summary.total ?? 0}</p>
        </article>
      </section>

      <section className="panel">
        <header className="panel-header">
          <h3 className="font-heading text-lg font-bold text-lumina-deep">Attendance Stream</h3>
          <p className="mt-1 text-sm text-lumina-deep/70">
            Live attendance rows for the selected active session.
          </p>
        </header>
        <div className="panel-body">
          <AttendanceTable rows={attendanceRows} />
        </div>
      </section>

      <section className="panel">
        <header className="panel-header">
          <h3 className="font-heading text-lg font-bold text-lumina-deep">Verification Events</h3>
          <p className="mt-1 text-sm text-lumina-deep/70">
            Recent QR and remote verification events for this session.
          </p>
        </header>
        <div className="panel-body">
          {verificationEvents.length === 0 ? (
            <p className="text-sm text-gray-500">No verification events yet.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="min-w-full divide-y divide-gray-200 text-sm">
                <thead className="bg-gray-50">
                  <tr>
                    <th className="table-th">Time</th>
                    <th className="table-th">Type</th>
                    <th className="table-th">Outcome</th>
                    <th className="table-th">Student</th>
                    <th className="table-th">Details</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-100 bg-white">
                  {verificationEvents.map((event) => (
                    <tr key={event.verificationEventId}>
                      <td className="table-td">{formatDateTime(event.createdAt)}</td>
                      <td className="table-td uppercase text-xs tracking-wide">{event.eventType}</td>
                      <td className="table-td">
                        <StatusBadge status={event.outcome} />
                      </td>
                      <td className="table-td">{event.studentId || "-"}</td>
                      <td className="table-td">
                        <pre className="max-w-[320px] whitespace-pre-wrap break-words text-xs text-gray-500">
                          {event.details ? JSON.stringify(event.details) : "-"}
                        </pre>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </section>
    </section>
  );
}

export default InstructorSessionsPage;
