import { useState } from "react";
import AttendanceTable from "../shared/components/AttendanceTable";
import DateRangeFilter from "../shared/components/DateRangeFilter";
import KpiCard from "../shared/components/KpiCard";
import StatusBadge from "../shared/components/StatusBadge";

const personalRows = [
  {
    id: 21,
    student: "Sam Student",
    className: "BSCS 2026-1A",
    checkedInAt: "2026-04-27 09:02",
    method: "qr",
    status: "present",
  },
  {
    id: 22,
    student: "Sam Student",
    className: "MATH 220-2B",
    checkedInAt: "2026-04-26 13:14",
    method: "qr",
    status: "late",
  },
];

function StudentDashboardPage() {
  const [filters, setFilters] = useState({ fromDate: "2026-04-20", toDate: "2026-04-27" });

  return (
    <section className="space-y-5">
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <KpiCard label="Attendance Rate" value="94%" detail="Current term" tone="good" />
        <KpiCard label="Classes Today" value="2" detail="Next class at 13:00" />
        <KpiCard label="Checked-In" value="1" detail="Morning session" tone="good" />
        <KpiCard label="Late Marks" value="2" detail="This month" tone="warn" />
      </div>

      <section className="panel">
        <header className="panel-header">
          <h3 className="font-heading text-lg font-bold text-lumina-deep">Today's Check-In Window</h3>
          <p className="text-sm text-lumina-deep/70">
            Deadline visibility helps avoid late attendance submissions.
          </p>
        </header>
        <div className="panel-body space-y-3 text-sm text-lumina-deep/80">
          <p>
            <span className="font-semibold text-lumina-deep">Course:</span> BSCS 2026-1A
          </p>
          <p>
            <span className="font-semibold text-lumina-deep">Window:</span> 09:00 to 09:20
          </p>
          <div className="flex flex-wrap items-center gap-3">
            <StatusBadge status="open" />
            <span className="chip bg-lumina-warn/20 text-lumina-ink">Closes in 9 minutes</span>
          </div>
          <button
            className="btn-primary"
            type="button"
            onClick={() => window.alert("Phase 3 scaffold: wire to /student/check-in")}
          >
            Open Check-In Flow
          </button>
        </div>
      </section>

      <DateRangeFilter
        fromDate={filters.fromDate}
        toDate={filters.toDate}
        onChange={(field, value) => setFilters((current) => ({ ...current, [field]: value }))}
        onApply={() => window.alert("Phase 3 scaffold: connect to student history endpoint")}
      />

      <section className="panel">
        <header className="panel-header">
          <h3 className="font-heading text-lg font-bold text-lumina-deep">Personal Attendance History</h3>
          <p className="text-sm text-lumina-deep/70">
            Includes status trend visibility for advising and self-monitoring.
          </p>
        </header>
        <div className="panel-body">
          <AttendanceTable rows={personalRows} />
        </div>
      </section>
    </section>
  );
}

export default StudentDashboardPage;
