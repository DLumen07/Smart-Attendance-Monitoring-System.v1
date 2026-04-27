import { useMemo, useState } from "react";
import AttendanceTable from "../shared/components/AttendanceTable";
import DateRangeFilter from "../shared/components/DateRangeFilter";
import ExportControls from "../shared/components/ExportControls";
import KpiCard from "../shared/components/KpiCard";
import QRSessionCard from "../shared/components/QRSessionCard";

const classRows = [
  {
    id: 11,
    student: "Sam Student",
    className: "BSCS 2026-1A",
    checkedInAt: "2026-04-27 09:02",
    method: "qr",
    status: "present",
  },
  {
    id: 12,
    student: "Lia Ramos",
    className: "BSCS 2026-1A",
    checkedInAt: "2026-04-27 09:15",
    method: "manual",
    status: "late",
  },
  {
    id: 13,
    student: "Jules Tan",
    className: "BSCS 2026-1A",
    checkedInAt: "-",
    method: "system",
    status: "absent",
  },
];

function InstructorDashboardPage() {
  const [filters, setFilters] = useState({ fromDate: "2026-04-20", toDate: "2026-04-27" });
  const [manualForm, setManualForm] = useState({
    studentId: "",
    status: "present",
    method: "manual",
    reason: "",
  });
  const [formError, setFormError] = useState("");

  const sessionWindow = useMemo(() => {
    return {
      opensAt: "2026-04-27 09:00",
      closesAt: "2026-04-27 09:20",
    };
  }, []);

  const onManualSubmit = (event) => {
    event.preventDefault();

    if (manualForm.method === "manual" && !manualForm.reason.trim()) {
      setFormError("Manual attendance edits require a reason.");
      return;
    }

    setFormError("");
    window.alert("Phase 3 scaffold: this form will call /instructor/sessions/{id}/attendance/manual");
  };

  return (
    <section className="space-y-5">
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <KpiCard label="Today's Classes" value="3" detail="Next class at 13:00" />
        <KpiCard label="Open Sessions" value="1" detail="BSCS 2026-1A" tone="warn" />
        <KpiCard label="Checked-In" value="29" detail="Current session" tone="good" />
        <KpiCard label="Unmarked" value="4" detail="Needs follow-up" />
      </div>

      <div className="grid gap-5 xl:grid-cols-[1.2fr_1fr]">
        <QRSessionCard
          sessionCode="6d14501b-5eaf-455f-b3e6-431d58f6608c"
          status="open"
          opensAt={sessionWindow.opensAt}
          closesAt={sessionWindow.closesAt}
        />

        <form className="panel" onSubmit={onManualSubmit}>
          <header className="panel-header">
            <h3 className="font-heading text-lg font-bold text-lumina-deep">Manual Attendance Override</h3>
            <p className="text-sm text-lumina-deep/70">
              Require reason text for compliance and audit traceability.
            </p>
          </header>
          <div className="panel-body space-y-3">
            <label>
              <span className="label">Student ID</span>
              <input
                className="input"
                value={manualForm.studentId}
                onChange={(event) =>
                  setManualForm((current) => ({ ...current, studentId: event.target.value }))
                }
                placeholder="Enter student number"
                required
              />
            </label>

            <label>
              <span className="label">Status</span>
              <select
                className="input"
                value={manualForm.status}
                onChange={(event) =>
                  setManualForm((current) => ({ ...current, status: event.target.value }))
                }
              >
                <option value="present">Present</option>
                <option value="late">Late</option>
                <option value="absent">Absent</option>
                <option value="excused">Excused</option>
              </select>
            </label>

            <label>
              <span className="label">Method</span>
              <select
                className="input"
                value={manualForm.method}
                onChange={(event) =>
                  setManualForm((current) => ({ ...current, method: event.target.value }))
                }
              >
                <option value="manual">Manual</option>
                <option value="system">System</option>
              </select>
            </label>

            <label>
              <span className="label">Reason (required for manual edits)</span>
              <textarea
                className="input min-h-24"
                value={manualForm.reason}
                onChange={(event) =>
                  setManualForm((current) => ({ ...current, reason: event.target.value }))
                }
                required={manualForm.method === "manual"}
                placeholder="Explain why this record was adjusted"
              />
            </label>

            {formError ? <p className="text-sm font-semibold text-lumina-bad">{formError}</p> : null}

            <button className="btn-primary" type="submit">
              Save Attendance Update
            </button>
          </div>
        </form>
      </div>

      <DateRangeFilter
        fromDate={filters.fromDate}
        toDate={filters.toDate}
        onChange={(field, value) => setFilters((current) => ({ ...current, [field]: value }))}
        onApply={() => window.alert("Phase 3 scaffold: connect this to class history API.")}
      />

      <section className="panel">
        <header className="panel-header flex flex-wrap items-center justify-between gap-3">
          <div>
            <h3 className="font-heading text-lg font-bold text-lumina-deep">Live Class Attendance</h3>
            <p className="text-sm text-lumina-deep/70">
              Includes QR check-ins and manual corrections in one stream.
            </p>
          </div>
          <ExportControls
            onExportCsv={() => window.alert("CSV export pending backend endpoint wiring")}
            onExportXlsx={() => window.alert("Excel export pending backend endpoint wiring")}
          />
        </header>
        <div className="panel-body">
          <AttendanceTable rows={classRows} />
        </div>
      </section>
    </section>
  );
}

export default InstructorDashboardPage;
