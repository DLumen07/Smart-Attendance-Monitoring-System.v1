import StatusBadge from "./StatusBadge";

function AttendanceTable({ rows }) {
  return (
    <div className="overflow-hidden rounded-lg border border-gray-200">
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-gray-200">
          <thead className="bg-[#fcfdfd]">
            <tr>
              <th scope="col" className="table-th text-gray-500 font-semibold tracking-wider uppercase text-[11px] px-6 py-4">Student</th>
              <th scope="col" className="table-th text-gray-500 font-semibold tracking-wider uppercase text-[11px] px-6 py-4">Class</th>
              <th scope="col" className="table-th text-gray-500 font-semibold tracking-wider uppercase text-[11px] px-6 py-4">Time</th>
              <th scope="col" className="table-th text-gray-500 font-semibold tracking-wider uppercase text-[11px] px-6 py-4">Method</th>
              <th scope="col" className="table-th text-gray-500 font-semibold tracking-wider uppercase text-[11px] px-6 py-4">Status</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-50 bg-white">
            {rows.length === 0 ? (
              <tr>
                <td className="px-6 py-8 text-center text-[13px] text-gray-500" colSpan={5}>
                  No records to display.
                </td>
              </tr>
            ) : (
              rows.map((row) => (
                <tr key={row.id} className="hover:bg-gray-50/60 transition-colors">
                  <td className="px-6 py-4 whitespace-nowrap text-[13px] font-semibold text-gray-900">
                    <div className="flex items-center gap-3">
                      <div className="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-500 uppercase">
                        {row.student[0]}
                      </div>
                      {row.student}
                    </div>
                  </td>
                  <td className="px-6 py-4 whitespace-nowrap text-[13px] text-gray-500">{row.className}</td>
                  <td className="px-6 py-4 whitespace-nowrap text-[13px] font-mono text-gray-500">{row.checkedInAt}</td>
                  <td className="px-6 py-4 whitespace-nowrap text-[12px] font-medium text-gray-400 uppercase tracking-widest">{row.method}</td>
                  <td className="px-6 py-4 whitespace-nowrap">
                    <StatusBadge status={row.status} />
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}

export default AttendanceTable;
