import { useState } from "react";
import AttendanceTable from "../shared/components/AttendanceTable";
import DateRangeFilter from "../shared/components/DateRangeFilter";
import ExportControls from "../shared/components/ExportControls";
import KpiCard from "../shared/components/KpiCard";

const mockRows = [
  {
    id: 1,
    student: "Sam Student",
    className: "BSCS 2026-1A",
    checkedInAt: "2026-04-27 09:02",
    method: "qr",
    status: "present",
  },
  {
    id: 2,
    student: "Nina Cruz",
    className: "BSCS 2026-1A",
    checkedInAt: "2026-04-27 09:11",
    method: "manual",
    status: "late",
  },
];

function AdminDashboardPage() {
  const [filters, setFilters] = useState({ fromDate: "2026-04-20", toDate: "2026-04-27" });

  const onFilterChange = (field, value) => {
    setFilters((current) => ({ ...current, [field]: value }));
  };

  return (
    <section className="space-y-6">
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <KpiCard label="Registered Users" value="132" detail="Across all roles" />
        <KpiCard label="Active Classes" value="18" detail="Current term" />
        <KpiCard label="Daily Attendance" value="91%" detail="Campus aggregate" tone="good" />
        <KpiCard label="Open Sessions" value="3" detail="Live right now" tone="warn" />
      </div>

      <DateRangeFilter
        fromDate={filters.fromDate}
        toDate={filters.toDate}
        onChange={onFilterChange}
        onApply={() => window.alert("Phase 3 scaffold: connect this to reports API in Phase 4.")}
      />

      <section className="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <header className="px-6 py-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white">
          <div>
            <h3 className="font-heading text-[16px] font-bold text-gray-900 flex items-center gap-2">
              <svg className="h-5 w-5 text-lumina-glow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
              </svg>
              Attendance Snapshot
            </h3>
            <p className="mt-1 text-[13px] text-gray-500">
              Live monitor for class and session activity across campus
            </p>
          </div>
          <ExportControls
            onExportCsv={() => window.alert("CSV export will be wired to /reports/attendance/export")}
            onExportXlsx={() => window.alert("Excel export will be wired to /reports/attendance/export")}
          />
        </header>
        <div className="p-0">
          <AttendanceTable rows={mockRows} />
        </div>
      </section>
    </section>
  );
}

export default AdminDashboardPage;
