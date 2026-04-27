import { useCallback, useEffect, useMemo, useState } from "react";
import AttendanceTable from "../shared/components/AttendanceTable";
import DateRangeFilter from "../shared/components/DateRangeFilter";
import ExportControls from "../shared/components/ExportControls";
import KpiCard from "../shared/components/KpiCard";
import { getAttendanceReport, getReportsOverview } from "../shared/services/reportsService";

function normalizeError(error, fallback) {
  if (error?.code) {
    return `${fallback} (${error.code})`;
  }

  return error?.message || fallback;
}

function formatDateInput(date) {
  return date.toISOString().slice(0, 10);
}

function formatTableDate(value) {
  if (!value || value === "-") {
    return "-";
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return String(value);
  }

  return date.toLocaleString();
}

function escapeCsv(value) {
  const text = String(value ?? "");
  const escaped = text.replace(/"/g, '""');
  return `"${escaped}"`;
}

function downloadBlobFile(content, fileName, mimeType) {
  const blob = new Blob([content], { type: mimeType });
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = url;
  anchor.download = fileName;
  anchor.click();
  URL.revokeObjectURL(url);
}

function toCsv(rows) {
  const header = ["Student", "Class", "Checked In", "Method", "Status"];
  const lines = rows.map((row) => [
    escapeCsv(row.student),
    escapeCsv(row.className),
    escapeCsv(row.checkedInAt),
    escapeCsv(row.method),
    escapeCsv(row.status),
  ]);

  return [header.map(escapeCsv).join(","), ...lines.map((line) => line.join(","))].join("\n");
}

function toSpreadsheetTsv(rows) {
  const header = ["Student", "Class", "Checked In", "Method", "Status"].join("\t");
  const lines = rows.map((row) =>
    [row.student, row.className, row.checkedInAt, row.method, row.status]
      .map((value) => String(value ?? "").replace(/\t/g, " "))
      .join("\t")
  );

  return [header, ...lines].join("\n");
}

function AdminDashboardPage() {
  const [filters, setFilters] = useState(() => {
    const endDate = new Date();
    const startDate = new Date();
    startDate.setDate(endDate.getDate() - 7);

    return {
      fromDate: formatDateInput(startDate),
      toDate: formatDateInput(endDate),
    };
  });

  const [overview, setOverview] = useState({
    registeredUsers: 0,
    activeClasses: 0,
    attendanceRatePercent: 0,
    openSessions: 0,
  });
  const [rows, setRows] = useState([]);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState("");
  const [infoMessage, setInfoMessage] = useState("");

  const onFilterChange = (field, value) => {
    setFilters((current) => ({ ...current, [field]: value }));
  };

  const loadDashboardData = useCallback(async () => {
    setErrorMessage("");
    setInfoMessage("");
    setIsLoading(true);

    try {
      const [overviewResult, attendanceResult] = await Promise.all([
        getReportsOverview({
          startDate: filters.fromDate,
          endDate: filters.toDate,
        }),
        getAttendanceReport({
          startDate: filters.fromDate,
          endDate: filters.toDate,
        }),
      ]);

      setOverview({
        registeredUsers: overviewResult?.registeredUsers ?? 0,
        activeClasses: overviewResult?.activeClasses ?? 0,
        attendanceRatePercent: overviewResult?.attendanceRatePercent ?? 0,
        openSessions: overviewResult?.openSessions ?? 0,
      });

      const nextRows = (attendanceResult?.items || []).map((item) => ({
        id: item.id,
        student: item.student,
        className: item.className,
        checkedInAt: formatTableDate(item.checkedInAt),
        method: item.method,
        status: item.status,
      }));

      setRows(nextRows);
    } catch (error) {
      setErrorMessage(normalizeError(error, "Unable to load report data"));
      setOverview({
        registeredUsers: 0,
        activeClasses: 0,
        attendanceRatePercent: 0,
        openSessions: 0,
      });
      setRows([]);
    } finally {
      setIsLoading(false);
    }
  }, [filters.fromDate, filters.toDate]);

  useEffect(() => {
    void loadDashboardData();
  }, [loadDashboardData]);

  const attendanceRateLabel = useMemo(
    () => `${overview.attendanceRatePercent}%`,
    [overview.attendanceRatePercent]
  );

  const onExportCsv = () => {
    if (rows.length === 0) {
      setInfoMessage("No attendance rows available for CSV export.");
      return;
    }

    const csv = toCsv(rows);
    downloadBlobFile(csv, `attendance-report-${filters.fromDate}-to-${filters.toDate}.csv`, "text/csv;charset=utf-8");
    setInfoMessage("CSV export generated.");
  };

  const onExportXlsx = () => {
    if (rows.length === 0) {
      setInfoMessage("No attendance rows available for spreadsheet export.");
      return;
    }

    const tsv = toSpreadsheetTsv(rows);
    downloadBlobFile(tsv, `attendance-report-${filters.fromDate}-to-${filters.toDate}.xls`, "application/vnd.ms-excel");
    setInfoMessage("Spreadsheet export generated.");
  };

  return (
    <section className="space-y-6">
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <KpiCard label="Registered Users" value={overview.registeredUsers} detail="Across all roles" />
        <KpiCard label="Active Classes" value={overview.activeClasses} detail="Current term" />
        <KpiCard label="Attendance Rate" value={attendanceRateLabel} detail="Filtered range" tone="good" />
        <KpiCard label="Open Sessions" value={overview.openSessions} detail="Live right now" tone="warn" />
      </div>

      {isLoading ? (
        <p className="rounded-md border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-700">
          Loading dashboard data...
        </p>
      ) : null}

      {errorMessage ? (
        <p className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
          {errorMessage}
        </p>
      ) : null}

      {infoMessage ? (
        <p className="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
          {infoMessage}
        </p>
      ) : null}

      <DateRangeFilter
        fromDate={filters.fromDate}
        toDate={filters.toDate}
        onChange={onFilterChange}
        onApply={() => {
          void loadDashboardData();
        }}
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
            onExportCsv={onExportCsv}
            onExportXlsx={onExportXlsx}
          />
        </header>
        <div className="p-0">
          <AttendanceTable rows={rows} />
        </div>
      </section>
    </section>
  );
}

export default AdminDashboardPage;
